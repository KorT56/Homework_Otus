<?php
// проверяем доступ
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();
// отдаем массив с названием и описанием модуля
$arModuleDescription = [
    "NAME" => "Интеграция Элкус",
    "DESCRIPTION" => "Модуль для выгрузки каталога и работы с S3",
];