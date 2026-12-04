<?php
// проверяем доступ к файлу
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

// объявляем класс действия
class CBPdadacompanyactivity extends CBPActivity
{
    // конструктор класса
    public function __construct($name)
    {
        // вызываем родительский конструктор
        parent::__construct($name);
        // задаем свойства действия по умолчанию
        $this->arProperties = [
            'Title' => '', // заголовок действия
            'Inn' => '', // поле с инн
            'TargetField' => 'COMPANY_ID', // поле для привязки компании
            'CompanyId' => 0, // возвращаемое значение id компании
        ];
    }

    // метод выполнения действия
    public function Execute()
    {
        // получаем значение инн из документа
        $parsedInn = $this->ParseValue($this->Inn);
        // проверяем, не является ли массивом и очищаем от пробелов
        $inn = is_array($parsedInn) ? '' : trim($parsedInn);
        
        // проверяем заполнено ли поле инн
        if (empty($inn)) {
            // пишем в лог об ошибке
            $this->WriteToTrackingService('Ошибка: не удалось получить ИНН.');
            // завершаем действие
            return CBPActivityExecutionStatus::Closed;
        }

        // подключаем модуль crm
        if (!CModule::IncludeModule('crm')) {
            // пишем в лог об ошибке
            $this->WriteToTrackingService('Ошибка: модуль CRM не установлен.');
            // завершаем действие
            return CBPActivityExecutionStatus::Closed;
        }

        // формируем путь к файлу конфигурации
        $configPath = __DIR__ . '/config.php';
        // проверяем существует ли файл
        if (!file_exists($configPath)) {
            // пишем в лог об ошибке
            $this->WriteToTrackingService('Критическая ошибка: не найден файл config.php с ключами DaData.');
            // завершаем действие
            return CBPActivityExecutionStatus::Closed;
        }
        // подключаем файл конфигурации
        $config = include $configPath;
        // получаем api ключ
        $apiKey = $config['API_KEY'] ?? '';

        // проверяем наличие ключа
        if (empty($apiKey)) {
            // пишем в лог об ошибке
            $this->WriteToTrackingService('Критическая ошибка: не указан API-ключ DaData в config.php.');
            // завершаем действие
            return CBPActivityExecutionStatus::Closed;
        }

        // инициализируем переменную для id компании
        $companyId = 0;

        // ищем компанию в crm по инн в таблице реквизитов
        $dbRes = \Bitrix\Crm\RequisiteTable::getList([
            // задаем фильтр по инн и типу сущности
            'filter' => [
                '=RQ_INN' => $inn,
                '=ENTITY_TYPE_ID' => \CCrmOwnerType::Company,
            ],
            // выбираем только id сущности
            'select' => ['ENTITY_ID']
        ]);
        
        // проверяем есть ли результаты
        if ($arRes = $dbRes->fetch()) {
            // сохраняем найденный id
            $companyId = $arRes['ENTITY_ID'];
            // пишем в лог об успехе
            $this->WriteToTrackingService('Инфо: компания найдена в CRM по реквизитам (ID: ' . $companyId . ').');
        } else {
            // проверяем наличие расширения curl
            if (!function_exists('curl_init')) {
                // пишем в лог об ошибке
                $this->WriteToTrackingService('Ошибка: нет расширения cURL.');
                // завершаем действие
                return CBPActivityExecutionStatus::Closed;
            }

            // задаем url для запроса
            $url = 'https://suggestions.dadata.ru/suggestions/api/4_1/rs/findById/party';
            // формируем тело запроса
            $data = json_encode(['query' => $inn]);

            // инициализируем curl
            $ch = curl_init($url);
            // указываем метод post
            curl_setopt($ch, CURLOPT_POST, true);
            // передаем данные
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            // указываем на необходимость возврата ответа
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            // задаем заголовки
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Token ' . $apiKey,
            ]);
            // задаем таймаут
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            // выполняем запрос
            $response = curl_exec($ch);
            // получаем http код ответа
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            // закрываем соединение
            curl_close($ch);

            // проверяем код ответа
            if ($httpCode !== 200) {
                // пишем в лог об ошибке
                $this->WriteToTrackingService('Ошибка DaData: HTTP ' . $httpCode);
                // завершаем действие
                return CBPActivityExecutionStatus::Closed;
            }

            // декодируем ответ
            $result = json_decode($response, true);
            // проверяем есть ли данные
            if (empty($result['suggestions'][0])) {
                // пишем в лог об ошибке
                $this->WriteToTrackingService('Компания с ИНН ' . $inn . ' не найдена в DaData.');
                // завершаем действие
                return CBPActivityExecutionStatus::Closed;
            }

            // извлекаем данные компании
            $companyData = $result['suggestions'][0]['data'];
            // формируем полное название
            $fullName = $companyData['name']['full_with_opf'] ?? $result['suggestions'][0]['value'];

            // формируем поля для создания компании
            $arFields = [
                'TITLE' => $fullName,
                'COMPANY_TYPE' => 'CUSTOMER',
            ];

            // создаем объект компании
            $CCrmCompany = new CCrmCompany();
            // добавляем компанию
            $companyId = $CCrmCompany->Add($arFields);

            // проверяем успешность создания
            if (!$companyId) {
                // пишем в лог об ошибке
                $this->WriteToTrackingService('Ошибка создания компании: ' . $CCrmCompany->LAST_ERROR);
                // завершаем действие
                return CBPActivityExecutionStatus::Closed;
            }

            // создаем объект реквизита
            $requisite = new \Bitrix\Crm\EntityRequisite();
            // формируем поля реквизита
            $requisiteFields = [
                'ENTITY_TYPE_ID' => \CCrmOwnerType::Company,
                'ENTITY_ID' => $companyId,
                'PRESET_ID' => 1, // шаблон для рф
                'REQUISITE_TYPE' => 1, // тип юрлицо
                'NAME' => $fullName,
                'RQ_INN' => $inn,
                'RQ_OGRN' => $companyData['ogrn'] ?? '',
                'RQ_KPP' => $companyData['kpp'] ?? '',
                'RQ_COMPANY_NAME' => $companyData['name']['short_with_opf'] ?? $fullName,
            ];
            
            // обрабатываем возможные исключения при создании реквизита
            try {
                // добавляем реквизит
                $requisiteId = $requisite->add($requisiteFields);
                // проверяем успешность добавления
                if (!$requisiteId) {
                     // пишем в лог об ошибке
                     $this->WriteToTrackingService('Предупреждение: компания создана, но реквизит не добавлен.');
                }
            } catch (\Exception $e) {
                 // пишем в лог об ошибке
                 $this->WriteToTrackingService('Ошибка при создании реквизита: ' . $e->getMessage());
            }

            // пишем в лог об успехе
            $this->WriteToTrackingService('Успешно: создана новая компания "' . $fullName . '" (ID: ' . $companyId . ') и добавлен реквизит с ИНН.');
        }

        // сохраняем id компании для возврата
        $this->CompanyId = $companyId;

        // обрабатываем возможные исключения при обновлении документа
        try {
            // получаем id документа
            $documentId = $this->GetDocumentId();
            // получаем сервис документов
            $documentService = $this->workflow->GetService('DocumentService');

            // получаем название поля для привязки
            $targetField = $this->ParseValue($this->TargetField);
            // проверяем заполнено ли поле
            if (empty($targetField)) {
                // ставим значение по умолчанию
                $targetField = 'COMPANY_ID';
            }

            // формируем массив для обновления
            $updateFields = [$targetField => $companyId];

            // обновляем документ
            $result = $documentService->UpdateDocument($documentId, $updateFields);
            // проверяем результат обновления
            if ($result) {
                // пишем в лог об успехе
                $this->WriteToTrackingService('Успешно: компания (ID: ' . $companyId . ') привязана к документу (поле: ' . $targetField . ').');
            } else {
                // пишем в лог об ошибке
                $this->WriteToTrackingService('ОШИБКА: Не удалось обновить документ. Проверьте права и название поля: ' . $targetField);
            }
        } catch (Exception $e) {
            // пишем в лог об ошибке
            $this->WriteToTrackingService('Ошибка обновления документа: ' . $e->getMessage());
        }

        // завершаем действие
        return CBPActivityExecutionStatus::Closed;
    }

    // метод получения настроек для диалога
    public static function GetPropertiesDialog($documentType, $activityName, $arWorkflowTemplate, $arWorkflowParameters, $arWorkflowVariables, $arCurrentValues = null, $formName = "")
    {
        // получаем среду выполнения
        $runtime = CBPRuntime::GetRuntime();
        // проверяем переданы ли текущие значения
        if (!is_array($arCurrentValues)) {
            // инициализируем массив
            $arCurrentValues = [];
            // находим текущее действие
            $arCurrentActivity = &CBPWorkflowTemplateLoader::FindActivityByName($arWorkflowTemplate, $activityName);
            // проверяем есть ли свойства
            if (is_array($arCurrentActivity['Properties'])) {
                // сохраняем свойства
                $arCurrentValues = $arCurrentActivity['Properties'];
            }
        }

        // подключаем файл с формой настроек
        return $runtime->ExecuteResourceFile(
            __FILE__,
            'properties_dialog.php',
            [
                'arCurrentValues' => $arCurrentValues,
                'formName' => $formName,
            ]
        );
    }

    // метод сохранения настроек из диалога
    public static function GetPropertiesDialogValues($documentType, $activityName, &$arWorkflowTemplate, &$arWorkflowParameters, &$arWorkflowVariables, $arCurrentValues, &$errors)
    {
        // инициализируем массив ошибок
        $errors = [];
        // проверяем заполнено ли поле инн
        if (empty($arCurrentValues['inn'])) {
            // добавляем ошибку
            $errors[] = 'Не заполнено поле "Поле с ИНН".';
            // возвращаем false
            return false;
        }

        // формируем массив свойств
        $arProperties = [
            'Title' => $arCurrentValues['title'] ?? 'DaData: компания по ИНН',
            'Inn' => $arCurrentValues['inn'],
            'TargetField' => $arCurrentValues['target_field'] ?: 'COMPANY_ID',
        ];

        // находим текущее действие
        $arCurrentActivity = &CBPWorkflowTemplateLoader::FindActivityByName($arWorkflowTemplate, $activityName);
        // сохраняем свойства
        $arCurrentActivity['Properties'] = $arProperties;

        // возвращаем true
        return true;
    }

    // метод обработки ошибок
    public function HandleFault(Exception $exception)
    {
        // пишем в лог об ошибке
        $this->WriteToTrackingService('Критическая ошибка: ' . $exception->getMessage());
    }

    // метод отмены действия
    public function Cancel() {}
}