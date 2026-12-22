<?php // открываем тег php
// проверяем доступ к файлу
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

// подключаем автозагрузчик composer (он лежит в папке vendor)
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    // подключаем файл автозагрузки сторонних библиотек
    require_once __DIR__ . '/vendor/autoload.php';
}

// подключаем наш единый файл со всеми классами логики
if (file_exists(__DIR__ . '/lib/Logic.php')) {
    // подключаем файл с классами (обработчик, s3, контроллер, логи, агент)
    require_once __DIR__ . '/lib/Logic.php';
}

// получаем менеджер событий битрикса
$eventManager = \Bitrix\Main\EventManager::getInstance();
// вешаем обработчик на событие после сохранения элемента инфоблока
$eventManager->addEventHandler('iblock', 'OnAfterIBlockElementUpdate', [
    // указываем класс обработчика из нашего файла логики
    'Elcus\Integration\FileEventHandler',
    // указываем метод который нужно вызвать
    'onElementUpdate'
]);