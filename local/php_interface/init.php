<?php

// Защита от гостей
AddEventHandler("main", "OnProlog", "CloseAccessForUnauthorized");

function CloseAccessForUnauthorized()
{
    global $USER, $APPLICATION;

    // Админку не трогаем
    if (defined('ADMIN_SECTION') && ADMIN_SECTION === true) {
        return;
    }

    // Авторизованных не трогаем, страницу /auth/ тоже
    if (!$USER->IsAuthorized() && !in_array($APPLICATION->GetCurPage(), array("/auth/"))) {
        $uri = new \Bitrix\Main\Web\Uri("/auth/");
        $uri->addParams(["back_url" => $APPLICATION->GetCurPage()]);
        LocalRedirect($uri->getUri());
        die;
    }
}

// Подключаем обработчик ошибок
$exceptionHandlerPath = $_SERVER['DOCUMENT_ROOT'] . '/local/App/Debug/ExceptionHandler.php';
if (file_exists($exceptionHandlerPath)) {
    require_once $exceptionHandlerPath;
}

// Автозагрузка утилит
\Bitrix\Main\Loader::registerAutoLoadClasses(
    null,
    ['Custom\\Uslugi\\ServiceTable' => '/local/modules/custom.uslugi/lib/ServiceTable.php']
);

// Подключение модулей
use Bitrix\Main\Loader;

// Модуль заказов автозаказ
if (Loader::includeModule('custom.autoorder')) {
    // обработчики вкладки "Автозаказ" регистрируются в include.php модуля
}

// Модуль вкладок в сделках
if (Loader::includeModule('custom.dealtabs')) {
    // вкладки в CRM
}

// Модуль записи/бронирование
if (Loader::includeModule('custom.booking')) {
    \CJSCore::Init(['custom.booking']);
}

// Модуль гаражей (вкладка "Гараж" в карточке сделки)
if (Loader::includeModule('custom.garage')) {
    // обработчики вкладки "Гараж" регистрируются в include.php модуля
}

// Подключаем перехватчик (пока отключен, позже удалить)
  if (file_exists(__DIR__ . '/event_new.php')) {
      require_once __DIR__ . '/event_new.php';
  }

// Подключаем общие JS/CSS
  \Bitrix\Main\EventManager::getInstance()->addEventHandler(
      'main',
      'OnProlog',
      function () {
          $asset = \Bitrix\Main\Page\Asset::getInstance();
          $asset->addString('<script src="/local/additional/main.js?v=' . time() . '"></script>');
          $asset->addString('<link rel="stylesheet" href="/local/additional/main.css?v=' . time() . '">');
      }
  );


  // Подключаем модуль интеграции с сайтом (S3 и выгрузка)
if (Loader::includeModule('elcus.integration')) {
    // обработчики событий, rest api и работа с s3 регистрируются в include.php модуля
}