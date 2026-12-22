<?php

use Bitrix\Main\Loader;
use Bitrix\Main\EventManager;

// регистрируем автозагрузку класса сервиса синхронизации
Loader::registerAutoLoadClasses('deal.list', [
    'DealList\\SyncService' => 'lib/SyncService.php',
]);

// получаем менеджер событий
$eventManager = EventManager::getInstance();

// обработчики событий инфоблока "заявки"
$eventManager->addEventHandlerCompatible('iblock', 'OnAfterIBlockElementAdd', [
    'DealList\\SyncService', 'onIblockAfterAdd'
]);
$eventManager->addEventHandlerCompatible('iblock', 'OnAfterIBlockElementUpdate', [
    'DealList\\SyncService', 'onIblockAfterUpdate'
]);
$eventManager->addEventHandlerCompatible('iblock', 'OnBeforeIBlockElementDelete', [
    'DealList\\SyncService', 'onIblockBeforeDelete'
]);
$eventManager->addEventHandlerCompatible('iblock', 'OnAfterIBlockElementDelete', [
    'DealList\\SyncService', 'onIblockAfterDelete'
]);

// обработчики событий crm сделок
$eventManager->addEventHandlerCompatible('crm', 'OnAfterCrmDealAdd', [
    'DealList\\SyncService', 'onDealAfterAdd'
]);
$eventManager->addEventHandlerCompatible('crm', 'OnAfterCrmDealUpdate', [
    'DealList\\SyncService', 'onDealAfterUpdate'
]);
$eventManager->addEventHandlerCompatible('crm', 'OnAfterCrmDealDelete', [
    'DealList\\SyncService', 'onDealAfterDelete'
]);