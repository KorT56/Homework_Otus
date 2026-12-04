<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\EventManager;
use Bitrix\Main\EventResult;

EventManager::getInstance()->addEventHandler(
    'crm',
    'onEntityDetailsTabsInitialized',
    'myOnEntityDetailsTabsInitialized_Garage'
);

function myOnEntityDetailsTabsInitialized_Garage($event)
{
    $tabs = $event->getParameter('tabs');

    // Подхватываем вкладки, которые уже добавили предыдущие обработчики
    foreach ($event->getResults() as $result) {
        if ($result->getType() === EventResult::SUCCESS) {
            $params = $result->getParameters();
            if (isset($params['tabs']) && is_array($params['tabs'])) {
                $tabs = $params['tabs'];
            }
        }
    }

    $entityID     = $event->getParameter('entityID');
    $entityTypeID = $event->getParameter('entityTypeID');

    // Только для карточки Сделки
    if ($entityTypeID == \CCrmOwnerType::Deal) {
        ob_start();
        $GLOBALS['APPLICATION']->IncludeComponent(
            'custom:garagtabs',
            '',
            ['ENTITY_ID' => $entityID],
            false
        );
        $html = ob_get_clean();

        $tabs[] = [
            'id'   => 'garage_tab',
            'name' => 'Гараж',
            'html' => $html,
        ];
    }

    return new EventResult(EventResult::SUCCESS, ['tabs' => $tabs]);
}