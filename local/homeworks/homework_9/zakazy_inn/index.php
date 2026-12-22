<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php"); // подключаем шапку сайта ?>

<?$APPLICATION->SetTitle("Создание заказа"); // устанавливаем заголовок ?>

<?$APPLICATION->IncludeComponent("custom:zakazy_inn", ".default", []); // вызываем ваш компонент ?>

<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php"); // подключаем подвал сайта ?>