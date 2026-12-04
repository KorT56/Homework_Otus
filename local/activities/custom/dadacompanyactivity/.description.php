<?php
// проверяем доступ к файлу
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

// формируем массив с описанием действия
$arActivityDescription = [
    'NAME' => 'DaData: компания по ИНН', // название действия
    'DESCRIPTION' => 'Ищет компанию в CRM по ИНН. Если нет — создаёт и привязывает к документу.', // описание
    'TYPE' => 'activity', // тип
    'CLASS' => 'dadacompanyactivity', // имя класса
    'JSCLASS' => 'BizProcActivity', // js класс
    'CATEGORY' => [
        'ID' => 'crm', // категория
    ],
    'RETURN' => [
        'CompanyId' => [
            'NAME' => 'ID компании', // название возвращаемого поля
            'TYPE' => 'int', // тип возвращаемого значения
        ],
    ],
];
