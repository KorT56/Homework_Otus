<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

class ZakazyInnComponent extends CBitrixComponent
{
    public function executeComponent()
    {
        // подключаем модуль инфоблоков
        if (!CModule::IncludeModule('iblock')) {
            ShowError('модуль iblock не установлен');
            return;
        }

        // получаем список услуг из инфоблока 28
        $arResult['SERVICES'] = [];
        $rsElements = CIBlockElement::GetList(
            ['SORT' => 'ASC'],
            ['IBLOCK_ID' => 28, 'ACTIVE' => 'Y'],
            false,
            false,
            ['ID', 'NAME']
        );
        
        while ($arElement = $rsElements->Fetch()) {
            $arResult['SERVICES'][] = $arElement;
        }

        $this->arResult = $arResult;
        $this->includeComponentTemplate();
    }
}