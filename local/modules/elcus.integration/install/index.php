<?php // открываем тег php
// защита от прямого доступа к файлу
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

// подключаем классы битрикса для работы с модулями и базой
use Bitrix\Main\ModuleManager;
use Bitrix\Main\Application;

// объявляем класс установки (имя класса должно совпадать с именем папки модуля)
class elcus_integration extends CModule {
    
    // уникальный код модуля (совпадает с названием папки)
    public $MODULE_ID = 'elcus.integration';
    // версия модуля (заполняется из version.php)
    public $MODULE_VERSION;
    // дата версии (заполняется из version.php)
    public $MODULE_VERSION_DATE;
    // название модуля для отображения в списке решений
    public $MODULE_NAME;
    // краткое описание модуля
    public $MODULE_DESCRIPTION;
    
    // конструктор класса срабатывает при создании объекта
    function __construct() {
        // создаем пустой массив для версии
        $arModuleVersion = [];
        // подключаем файл с версией который лежит в этой же папке
        include __DIR__ . '/version.php';
        
        // записываем версию из файла в свойство класса
        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        // записываем дату версии из файла в свойство класса
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        // задаем человеческое название модуля
        $this->MODULE_NAME = 'Интеграция Элкус';
        // задаем описание модуля
        $this->MODULE_DESCRIPTION = 'Модуль для выгрузки каталога и работы с S3';
    }
    
    // метод установки модуля (вызывается при нажатии кнопки установить)
    function DoInstall() {
        // проверяем что текущий пользователь является администратором
        global $USER;
        // если это не админ прерываем установку
        if (!is_object($USER) || !$USER->IsAdmin()) return;
        
        // регистрируем модуль в системе битрикса
        ModuleManager::registerModule($this->MODULE_ID);
        
        // вызываем метод для создания таблиц в базе данных
        $this->InstallDB();
        
        // вызываем метод для регистрации фонового агента
        $this->InstallAgents();
    }
    
    // метод удаления модуля (вызывается при нажатии кнопки удалить)
    function DoUninstall() {
        // проверяем что текущий пользователь является администратором
        global $USER;
        // если это не админ прерываем удаление
        if (!is_object($USER) || !$USER->IsAdmin()) return;
        
        // вызываем метод для удаления таблиц из базы данных
        $this->UnInstallDB();
        
        // вызываем метод для удаления фонового агента
        $this->UnInstallAgents();
        
        // снимаем регистрацию модуля в системе битрикса
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }
    
    // метод создания таблиц в базе данных
    function InstallDB() {
        // проверяем существует ли класс таблицы логов
        if (class_exists('Elcus\Integration\SyncLogTable')) {
            // создаем физическую таблицу в базе данных через orm
            \Elcus\Integration\SyncLogTable::getEntity()->createDbTable();
        }
    }
    
    // метод удаления таблиц из базы данных
    function UnInstallDB() {
        // получаем подключение к базе данных
        $connection = Application::getConnection();
        // проверяем существует ли таблица логов
        if ($connection->isTableExists('elcus_sync_log')) {
            // удаляем таблицу логов из базы данных
            $connection->dropTable('elcus_sync_log');
        }
    }
    
    // метод регистрации фонового агента
    function InstallAgents() {
        // добавляем агента в планировщик битрикса
        \CAgent::AddAgent(
            // имя функции которую нужно запускать
            "\\Elcus\\Integration\\RetryWebhookAgent::run();", 
            // привязываем агент к нашему модулю
            "elcus.integration", 
            // периодичность (N значит задается вручную через интервал)
            "N", 
            // интервал запуска в секундах (900 секунд это 15 минут)
            900, 
            // дата первого запуска (пусто значит запустить сразу)
            "", 
            // статус активности (Y значит агент включен)
            "Y", 
            // дата создания агента (оставляем пустым, битрикс заполнит сам)
            "", 
            // приоритет выполнения (30 это стандартный)
            30 
        );
    }
    
    // метод удаления фонового агента
    function UnInstallAgents() {
        // удаляем всех агентов привязанных к нашему модулю
        \CAgent::RemoveModuleAgents("elcus.integration");
    }
}