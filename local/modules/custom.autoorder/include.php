<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\EventManager;
use Bitrix\Main\EventResult;

EventManager::getInstance()->addEventHandler(
    'crm',
    'onEntityDetailsTabsInitialized',
    ['CustomAutoorderTabs', 'onEntityDetailsTabsInitialized']
);

class CustomAutoorderTabs
{
    public static function onEntityDetailsTabsInitialized(\Bitrix\Main\Event $event)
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

        $tabs[] = [
            'id'      => 'tab_custom_drafts',
            'name'    => 'Автозаказ',
            'title'   => 'История автозаказов',
            'content' => self::getTabContent(
                $event->getParameter('entityID'),
                $event->getParameter('entityTypeID')
            ),
        ];

        return new EventResult(EventResult::SUCCESS, ['tabs' => $tabs]);
    }

    private static function getTabContent($entityId, $entityTypeId)
    {
        global $APPLICATION;
        ob_start();

        $APPLICATION->IncludeComponent(
            'custom:autoorder.grid',
            '',
            [
                'ENTITY_ID'      => $entityId,
                'ENTITY_TYPE_ID' => $entityTypeId,
                'CACHE_TYPE'     => 'N',
            ],
            false
        );

        return ob_get_clean();
    }
}