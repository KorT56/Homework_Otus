<?php

namespace DealList;

use Bitrix\Main\Loader;

// подключаем модули инфоблоков и crm
Loader::includeModule('iblock');
Loader::includeModule('crm');

class SyncService
{
    // id инфоблока заявок
    public const IBLOCK_ID = 33;
    // код свойства привязки к сделке
    public const PROP_DEAL = 'SDKELKA_ZAYAVKI';
    // код свойства суммы заявки
    public const PROP_SUM  = 'SUMMA_ZAYVKI';
    // код свойства ответственного заявки
    public const PROP_RESP = 'OTVETSTVENNYY_ZAYAVKI';

    // флаг защиты от рекурсии при синхронизации
    private static bool $isSyncing = false;
    // временный кэш связей при удалении элементов
    private static array $deleteCache = [];

    // обработчик добавления элемента инфоблока
    public static function onIblockAfterAdd(&$arFields): void
    {
        // проверяем принадлежность к нужному инфоблоку
        if ((int)($arFields['IBLOCK_ID'] ?? 0) !== self::IBLOCK_ID) {
            return;
        }
        // передаем данные из заявки в сделку
        self::syncIblockToDeal((int)$arFields['ID']);
    }

    // обработчик обновления элемента инфоблока
    public static function onIblockAfterUpdate(&$arFields): void
    {
        // проверяем принадлежность к нужному инфоблоку
        if ((int)($arFields['IBLOCK_ID'] ?? 0) !== self::IBLOCK_ID) {
            return;
        }
        // передаем данные из заявки в сделку
        self::syncIblockToDeal((int)$arFields['ID']);
    }

    // обработчик перед удалением элемента инфоблока
    public static function onIblockBeforeDelete($elementId): void
    {
        // получаем данные элемента до удаления
        $element = self::getIblockElementData((int)$elementId);
        // запоминаем id сделки для последующей синхронизации
        if ($element && !empty($element['DEAL_ID'])) {
            self::$deleteCache[(int)$elementId] = (int)$element['DEAL_ID'];
        }
    }

    // обработчик после удаления элемента инфоблока
    public static function onIblockAfterDelete(&$arFields): void
    {
        // проверяем принадлежность к нужному инфоблоку
        if ((int)($arFields['IBLOCK_ID'] ?? 0) !== self::IBLOCK_ID) {
            return;
        }

        // получаем id удаленного элемента
        $elementId = (int)($arFields['ID'] ?? 0);
        // проверяем наличие сохраненной сделки в кэше
        if (empty(self::$deleteCache[$elementId])) {
            return;
        }

        // извлекаем id сделки и очищаем кэш
        $dealId = self::$deleteCache[$elementId];
        unset(self::$deleteCache[$elementId]);

        // пересчитываем сумму сделки после удаления заявки
        self::syncDealAfterIblockDelete($dealId);
    }

    // обработчик добавления сделки в crm
    public static function onDealAfterAdd(&$arFields): void
    {
        // если id сделки существует, обновляем заявки
        if (!empty($arFields['ID'])) {
            self::syncDealToIblock((int)$arFields['ID']);
        }
    }

    // обработчик обновления сделки в crm
    public static function onDealAfterUpdate(&$arFields): void
    {
        // если id сделки существует, обновляем заявки
        if (!empty($arFields['ID'])) {
            self::syncDealToIblock((int)$arFields['ID']);
        }
    }

    // обработчик удаления сделки в crm
    public static function onDealAfterDelete($deal): void
    {
        // определяем id удаленной сделки
        $dealId = is_array($deal) ? (int)($deal['ID'] ?? 0) : (int)$deal;
        // если id корректен, очищаем привязки в заявках
        if ($dealId > 0) {
            self::clearIblockLinksAfterDealDelete($dealId);
        }
    }

    // синхронизация данных из инфоблока заявок в сделку
    public static function syncIblockToDeal(int $elementId): void
    {
        // прерываем выполнение при активной синхронизации
        if (self::$isSyncing) {
            return;
        }

        // получаем данные элемента инфоблока
        $element = self::getIblockElementData($elementId);
        // проверяем наличие данных и привязки к сделке
        if (!$element || empty($element['DEAL_ID'])) {
            return;
        }

        // получаем id сделки и данные сделки
        $dealId = (int)$element['DEAL_ID'];
        $deal = \CCrmDeal::GetByID($dealId, false);
        // если сделка не найдена, выходим
        if (!$deal) {
            return;
        }

        // массив полей для обновления сделки
        $updateFields = [];

        // получаем новую сумму из заявки
        $newSum = (float)$element['SUM'];
        // сравниваем с текущей суммой сделки
        if (abs((float)$deal['OPPORTUNITY'] - $newSum) > 0.001) {
            // записываем новую сумму и включаем ручной режим суммы
            $updateFields['OPPORTUNITY'] = $newSum;
            $updateFields['IS_MANUAL_OPPORTUNITY'] = 'Y';
            // устанавливаем валюту сделки, если она не задана
            $updateFields['CURRENCY_ID'] = !empty($deal['CURRENCY_ID']) ? $deal['CURRENCY_ID'] : 'RUB';
        }

        // получаем нового ответственного из заявки
        $newResp = (int)$element['RESP'];
        // сравниваем с текущим ответственным сделки
        if ($newResp > 0 && (int)$deal['ASSIGNED_BY_ID'] !== $newResp) {
            $updateFields['ASSIGNED_BY_ID'] = $newResp;
        }

        // если изменений нет, выходим
        if (empty($updateFields)) {
            return;
        }

        // включаем защиту от рекурсии и обновляем сделку
        self::$isSyncing = true;
        try {
            $dealEntity = new \CCrmDeal(false);
            $dealEntity->Update($dealId, $updateFields, ['DISABLE_USER_FIELD_CHECK' => true]);
        } finally {
            // снимаем защиту от рекурсии
            self::$isSyncing = false;
        }
    }

    // синхронизация данных из сделки в инфоблок заявок
    public static function syncDealToIblock(int $dealId): void
    {
        // прерываем выполнение при активной синхронизации
        if (self::$isSyncing) {
            return;
        }

        // получаем данные сделки
        $deal = \CCrmDeal::GetByID($dealId, false);
        // если сделка не найдена, выходим
        if (!$deal) {
            return;
        }

        // получаем список заявок, привязанных к сделке
        $elements = self::getIblockElementsByDealId($dealId);
        // если заявок нет, выходим
        if (empty($elements)) {
            return;
        }

        // берем сумму и ответственного из сделки
        $dealSum  = (float)$deal['OPPORTUNITY'];
        $dealResp = (int)$deal['ASSIGNED_BY_ID'];
        // берем валюту сделки или ставим рубль по умолчанию
        $dealCurrency = !empty($deal['CURRENCY_ID']) ? $deal['CURRENCY_ID'] : 'RUB';

        // включаем защиту от рекурсии и обновляем заявки
        self::$isSyncing = true;
        try {
            // перебираем все привязанные заявки
            foreach ($elements as $element) {
                $updateProps = [];

                // обновляем сумму, если отличается
                if (abs((float)$element['SUM'] - $dealSum) > 0.001) {
                    // передаем сумму и валюту для свойства типа деньги
                    $updateProps[self::PROP_SUM] = [
                        'VALUE' => $dealSum,
                        'DESCRIPTION' => $dealCurrency,
                    ];
                }

                // обновляем ответственного, если отличается
                if ($dealResp > 0 && (int)$element['RESP'] !== $dealResp) {
                    $updateProps[self::PROP_RESP] = $dealResp;
                }

                // если свойств для обновления нет, пропускаем
                if (empty($updateProps)) {
                    continue;
                }

                // сохраняем новые значения свойств элемента
                \CIBlockElement::SetPropertyValuesEx(
                    $element['ID'],
                    self::IBLOCK_ID,
                    $updateProps
                );
            }
        } finally {
            // снимаем защиту от рекурсии
            self::$isSyncing = false;
        }
    }

    // пересчет суммы сделки после удаления заявки
    private static function syncDealAfterIblockDelete(int $dealId): void
    {
        // прерываем выполнение при активной синхронизации
        if (self::$isSyncing) {
            return;
        }

        // получаем сделку по id
        $deal = \CCrmDeal::GetByID($dealId, false);
        // если сделка не найдена, выходим
        if (!$deal) {
            return;
        }

        // получаем оставшиеся заявки по сделке
        $remaining = self::getIblockElementsByDealId($dealId);
        // считаем общую сумму оставшихся заявок
        $newSum = 0.0;
        foreach ($remaining as $item) {
            $newSum += (float)$item['SUM'];
        }

        // если сумма не изменилась, выходим
        if (abs((float)$deal['OPPORTUNITY'] - $newSum) <= 0.001) {
            return;
        }

        // включаем защиту и обновляем сумму сделки
        self::$isSyncing = true;
        try {
            $dealEntity = new \CCrmDeal(false);
            $dealEntity->Update(
                $dealId,
                [
                    'OPPORTUNITY' => $newSum,
                    'IS_MANUAL_OPPORTUNITY' => 'Y',
                    'CURRENCY_ID' => !empty($deal['CURRENCY_ID']) ? $deal['CURRENCY_ID'] : 'RUB',
                ],
                ['DISABLE_USER_FIELD_CHECK' => true]
            );
        } finally {
            // снимаем защиту от рекурсии
            self::$isSyncing = false;
        }
    }

    // очистка привязки к сделке в заявках после удаления сделки
    private static function clearIblockLinksAfterDealDelete(int $dealId): void
    {
        // прерываем выполнение при активной синхронизации
        if (self::$isSyncing) {
            return;
        }

        // находим заявки, привязанные к удаленной сделке
        $elements = self::getIblockElementsByDealId($dealId);
        // если привязанных заявок нет, выходим
        if (empty($elements)) {
            return;
        }

        // включаем защиту и очищаем свойство привязки
        self::$isSyncing = true;
        try {
            foreach ($elements as $element) {
                \CIBlockElement::SetPropertyValuesEx(
                    $element['ID'],
                    self::IBLOCK_ID,
                    [self::PROP_DEAL => false]
                );
            }
        } finally {
            // снимаем защиту от рекурсии
            self::$isSyncing = false;
        }
    }

    // получение данных элемента инфоблока заявок
    private static function getIblockElementData(int $elementId): ?array
    {
        // запрашиваем элемент по id и инфоблоку
        $res = \CIBlockElement::GetList(
            [],
            ['ID' => $elementId, 'IBLOCK_ID' => self::IBLOCK_ID],
            false,
            false,
            [
                'ID',
                'IBLOCK_ID',
                'PROPERTY_' . self::PROP_DEAL,
                'PROPERTY_' . self::PROP_SUM,
                'PROPERTY_' . self::PROP_RESP,
            ]
        );

        // если элемент найден, возвращаем нормализованные данные
        if ($ob = $res->GetNext()) {
            return [
                'ID'      => (int)$ob['ID'],
                'DEAL_ID' => self::extractScalar($ob['PROPERTY_' . self::PROP_DEAL . '_VALUE']),
                'SUM'     => self::extractMoney($ob['PROPERTY_' . self::PROP_SUM . '_VALUE']),
                'RESP'    => self::extractScalar($ob['PROPERTY_' . self::PROP_RESP . '_VALUE']),
            ];
        }
        // если не найден, возвращаем null
        return null;
    }

    // получение списка заявок по id сделки
    private static function getIblockElementsByDealId(int $dealId): array
    {
        // инициализируем результирующий массив
        $result = [];
        // запрашиваем элементы с фильтром по свойству сделки
        $res = \CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID' => self::IBLOCK_ID,
                'PROPERTY_' . self::PROP_DEAL => $dealId,
            ],
            false,
            false,
            ['ID', 'PROPERTY_' . self::PROP_SUM, 'PROPERTY_' . self::PROP_RESP]
        );

        // собираем найденные элементы в массив
        while ($ob = $res->GetNext()) {
            $result[] = [
                'ID'   => (int)$ob['ID'],
                'SUM'  => self::extractMoney($ob['PROPERTY_' . self::PROP_SUM . '_VALUE']),
                'RESP' => self::extractScalar($ob['PROPERTY_' . self::PROP_RESP . '_VALUE']),
            ];
        }
        // возвращаем список заявок
        return $result;
    }

    // извлечение скалярного значения из свойства
    private static function extractScalar($value): int
    {
        // если значение пришло массивом, берем первый элемент
        if (is_array($value)) {
            $value = $value['VALUE'] ?? reset($value);
        }
        // приводим к целому числу и возвращаем
        return (int)$value;
    }

    // извлечение числового значения суммы
    private static function extractMoney($value): float
    {
        // если значение пришло массивом, берем элемент value или первый
        if (is_array($value)) {
            $value = $value['VALUE'] ?? reset($value);
            if (is_array($value)) {
                $value = $value['VALUE'] ?? reset($value);
            }
        }
        // если значение строковое, удаляем все кроме цифр, точки, запятой и минуса
        if (is_string($value)) {
            $value = preg_replace('/[^\d.,\-]/u', '', $value);
            // меняем запятую на точку для приведения к float
            $value = str_replace(',', '.', $value);
        }
        // приводим к числу с плавающей точкой и возвращаем
        return (float)$value;
    }
}