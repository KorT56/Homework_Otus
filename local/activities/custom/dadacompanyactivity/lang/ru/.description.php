<?php
// проверяем доступ к файлу
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

// задаем текстовые переменные
$MESS['DADACOMPANY_DESCR_NAME'] = 'DaData: компания по ИНН';
$MESS['DADACOMPANY_DESCR_DESCR'] = 'Ищет компанию по ИНН, создает в CRM и привязывает к документу';