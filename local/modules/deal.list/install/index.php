<?php

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Bitrix\Main\EventManager;

// загружаем языковые сообщения для модуля
Loc::loadMessages(__FILE__);

class deal_list extends CModule
{
    // идентификатор модуля
    public $MODULE_ID = 'deal.list';
    // версия модуля
    public $MODULE_VERSION;
    // дата версии модуля
    public $MODULE_VERSION_DATE;
    // название модуля
    public $MODULE_NAME;
    // описание модуля
    public $MODULE_DESCRIPTION;

    // конструктор класса модуля
    public function __construct()
    {
        // массив для подключения версии
        $arModuleVersion = [];
        // подключаем файл с версией
        include __DIR__ . '/version.php';

        // заполняем свойства модуля из файла версии
        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = 'Синхронизация Заявок (ИБ 33) и Сделок CRM';
        $this->MODULE_DESCRIPTION = 'Двусторонняя синхронизация суммы и ответственного между ИБ 33 и Сделками CRM';
    }

    // метод установки модуля
    public function DoInstall(): void
    {
        // регистрируем модуль в системе
        ModuleManager::registerModule($this->MODULE_ID);
        // регистрируем обработчики событий
        $this->InstallEvents();
    }

    // метод удаления модуля
    public function DoUninstall(): void
    {
        // удаляем обработчики событий
        $this->UnInstallEvents();
        // снимаем модуль с регистрации
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    // возвращает список событий для регистрации
    protected function getEventsArray(): array
    {
        return [
            ['iblock', 'OnAfterIBlockElementAdd',     'DealList\\SyncService', 'onIblockAfterAdd'],
            ['iblock', 'OnAfterIBlockElementUpdate',  'DealList\\SyncService', 'onIblockAfterUpdate'],
            ['iblock', 'OnBeforeIBlockElementDelete', 'DealList\\SyncService', 'onIblockBeforeDelete'],
            ['iblock', 'OnAfterIBlockElementDelete',  'DealList\\SyncService', 'onIblockAfterDelete'],
            ['crm',    'OnAfterCrmDealAdd',           'DealList\\SyncService', 'onDealAfterAdd'],
            ['crm',    'OnAfterCrmDealUpdate',        'DealList\\SyncService', 'onDealAfterUpdate'],
            ['crm',    'OnAfterCrmDealDelete',        'DealList\\SyncService', 'onDealAfterDelete'],
        ];
    }

    // регистрация всех обработчиков событий
    public function InstallEvents(): bool
    {
        // получаем менеджер событий
        $eventManager = EventManager::getInstance();
        // перебираем массив событий и регистрируем каждое
        foreach ($this->getEventsArray() as $row) {
            [$module, $eventName, $class, $function] = $row;
            $eventManager->RegisterEventHandlerCompatible(
                $module,
                $eventName,
                $this->MODULE_ID,
                $class,
                $function
            );
        }
        // возвращаем успешный результат
        return true;
    }

    // удаление всех обработчиков событий
    public function UnInstallEvents(): bool
    {
        // получаем менеджер событий
        $eventManager = EventManager::getInstance();
        // перебираем массив событий и удаляем каждое
        foreach ($this->getEventsArray() as $row) {
            [$module, $eventName, $class, $function] = $row;
            $eventManager->UnRegisterEventHandler(
                $module,
                $eventName,
                $this->MODULE_ID,
                $class,
                $function
            );
        }
        // возвращаем успешный результат
        return true;
    }
}