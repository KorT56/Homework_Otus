<?php // открываем тег php
// защита от прямого доступа к файлу
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

// подключаем классы битрикса
use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;
use Elcus\Integration\SyncLogTable;

// подключаем наш модуль чтобы работала таблица логов
Loader::includeModule('elcus.integration');

// проверяем нажата ли кнопка повторить в журнале
if (isset($_GET['action']) && $_GET['action'] === 'retry' && !empty($_GET['id'])) {
    // берем id записи лога
    $logId = (int)$_GET['id'];
    // сбрасываем статус на ожидание чтобы агент снова попробовал отправить
    SyncLogTable::update($logId, ['STATUS' => 'PENDING', 'ATTEMPTS' => 0]);
    // перезагружаем страницу чтобы обновить таблицу
    LocalRedirect($APPLICATION->GetCurPage() . '?mid=' . urlencode($mid) . '&lang=' . LANGUAGE_ID . '&tab=log');
}

// проверяем нажата ли кнопка сохранить настройки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_bitrix_sessid() && isset($_POST['save'])) {
    // список полей которые нужно сохранить в базу
    $fields = ['s3_endpoint', 's3_key', 's3_secret', 's3_bucket', 'webhook_url', 'webhook_secret'];
    // перебираем каждое поле
    foreach ($fields as $field) {
        // получаем значение из формы
        $value = $_POST[$field] ?? '';
        // сохраняем настройку в базу битрикса
        Option::set('elcus.integration', $field, $value);
    }
}

// получаем текущие настройки из базы чтобы вывести их в полях ввода
$s3Endpoint = Option::get('elcus.integration', 's3_endpoint', '');
$s3Key      = Option::get('elcus.integration', 's3_key', '');
$s3Secret   = Option::get('elcus.integration', 's3_secret', '');
$s3Bucket   = Option::get('elcus.integration', 's3_bucket', '');
$webhookUrl = Option::get('elcus.integration', 'webhook_url', '');
$webhookSecret = Option::get('elcus.integration', 'webhook_secret', '');

// создаем четыре вкладки для админки
$tabControl = new CAdminTabControl("tabControl", [
    // первая вкладка с настройками
    ["DIV" => "edit1", "TAB" => "Настройки", "TITLE" => "Настройки интеграции S3 и Сайта"],
    // вторая вкладка с журналом логов
    ["DIV" => "edit2", "TAB" => "Журнал синхронизации", "TITLE" => "Журнал отправки данных на сайт"],
    // третья вкладка с инструкцией для менеджеров
    ["DIV" => "edit3", "TAB" => "Описание для пользователя", "TITLE" => "Инструкция для пользователя"],
    // четвертая вкладка с инструкцией для программистов
    ["DIV" => "edit4", "TAB" => "Описание для разработчика", "TITLE" => "Инструкция для разработчика"],
]);

// начинаем вывод формы
$tabControl->Begin();
?>
<form method="post" action="<?= $APPLICATION->GetCurPage() ?>?mid=<?= urlencode($mid) ?>&amp;lang=<?= LANGUAGE_ID ?>" name="elcus_settings">
    <?= bitrix_sessid_post() ?> <!-- защита формы от подделки -->

    <? $tabControl->BeginNextTab(); ?> <!-- начинаем первую вкладку -->
    <tr>
        <td width="40%">Адрес S3 (Endpoint):</td>
        <td width="60%"><input type="text" name="s3_endpoint" value="<?= htmlspecialchars($s3Endpoint) ?>" size="50" placeholder="https://storage.yandexcloud.net"></td>
    </tr>
    <tr>
        <td>Access Key (Ключ доступа):</td>
        <td><input type="text" name="s3_key" value="<?= htmlspecialchars($s3Key) ?>" size="50"></td>
    </tr>
    <tr>
        <td>Secret Key (Секретный ключ):</td>
        <td><input type="password" name="s3_secret" value="<?= htmlspecialchars($s3Secret) ?>" size="50"></td>
    </tr>
    <tr>
        <td>Имя бакета (Bucket):</td>
        <td><input type="text" name="s3_bucket" value="<?= htmlspecialchars($s3Bucket) ?>" size="50" placeholder="elcus-files"></td>
    </tr>
    <tr>
        <td>URL сайта для вебхуков:</td>
        <td><input type="text" name="webhook_url" value="<?= htmlspecialchars($webhookUrl) ?>" size="50" placeholder="https://site.ru/api/webhook"></td>
    </tr>
    <tr>
        <td>Секретный ключ вебхука:</td>
        <td><input type="text" name="webhook_secret" value="<?= htmlspecialchars($webhookSecret) ?>" size="50"></td>
    </tr>

    <? $tabControl->BeginNextTab(); ?> <!-- начинаем вторую вкладку с логами -->
    <tr>
        <td colspan="2">
            <div class="adm-info-message">Здесь отображаются последние 100 записей об отправке данных на сайт. Если видите красную строку — нажмите повторить.</div>
            <?php
            // получаем логи из базы сортируя по дате
            $logs = SyncLogTable::getList([
                'order' => ['DATE_CREATE' => 'DESC'],
                'limit' => 100
            ])->fetchAll();
            ?>
            <table class="adm-list-table" style="width: 100%;">
                <thead>
                    <tr class="adm-list-table-header">
                        <td class="adm-list-table-cell">Дата</td>
                        <td class="adm-list-table-cell">Объект (ID)</td>
                        <td class="adm-list-table-cell">Действие</td>
                        <td class="adm-list-table-cell">Статус</td>
                        <td class="adm-list-table-cell">Код</td>
                        <td class="adm-list-table-cell">Попытки</td>
                        <td class="adm-list-table-cell">Действия</td>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr class="adm-list-table-row">
                        <td class="adm-list-table-cell"><?= $log['DATE_CREATE'] ? $log['DATE_CREATE']->toString() : '' ?></td>
                        <td class="adm-list-table-cell"><?= $log['OBJECT_ID'] ?></td>
                        <td class="adm-list-table-cell"><?= htmlspecialchars($log['ACTION_TYPE']) ?></td>
                        <td class="adm-list-table-cell">
                            <?php if ($log['STATUS'] === 'SUCCESS'): ?>
                                <span style="color: green; font-weight: bold;">Успешно</span>
                            <?php elseif ($log['STATUS'] === 'ERROR'): ?>
                                <span style="color: red; font-weight: bold;">Ошибка</span>
                            <?php else: ?>
                                <span style="color: orange;">В ожидании</span>
                            <?php endif; ?>
                        </td>
                        <td class="adm-list-table-cell"><?= $log['HTTP_CODE'] ?></td>
                        <td class="adm-list-table-cell"><?= $log['ATTEMPTS'] ?></td>
                        <td class="adm-list-table-cell">
                            <?php if ($log['STATUS'] === 'ERROR'): ?>
                                <a href="<?= $APPLICATION->GetCurPage() ?>?mid=<?= urlencode($mid) ?>&amp;lang=<?= LANGUAGE_ID ?>&amp;action=retry&amp;id=<?= $log['ID'] ?>&amp;tab=log" class="adm-btn adm-btn-green">Повторить</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($logs)): ?>
                    <tr><td colspan="7" align="center">Записей пока нет</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </td>
    </tr>

    <? $tabControl->BeginNextTab(); ?> <!-- начинаем третью вкладку с инструкцией для пользователя -->
    <tr>
        <td colspan="2">
            <div style="padding: 20px; font-size: 14px; line-height: 1.6;">
                <h3 style="color: #000;">Описание для пользователя</h3>
                <p>Этот модуль нужен для автоматической передачи вашего каталога товаров и тяжелых файлов (документации, ПО, прошивок) на ваш сайт, работающий на платформе Laravel.</p>
                <p><b>Как заполнить первую вкладку:</b></p>
                <ul>
                    <li>Данные для S3 (Endpoint, Ключи, Бакет) вам должен выдать программист или системный администратор, который настраивал облачное хранилище.</li>
                    <li>URL сайта и Секретный ключ нужны для того, чтобы сайт мгновенно узнавал, если вы сняли файл с публикации (чтобы закрыть к нему доступ).</li>
                </ul>
                <p><b>Что делать на второй вкладке (Журнал):</b></p>
                <ul>
                    <li>Если вы видите зеленый статус <b>«Успешно»</b> — данные и файлы успешно улетели на сайт.</li>
                    <li>Если вы видите красный статус <b>«Ошибка»</b> — значит, сайт временно недоступен или упал. Нажмите кнопку <b>«Повторить»</b>. Модуль сам попробует отправить данные еще раз.</li>
                </ul>
            </div>
        </td>
    </tr>

    <? $tabControl->BeginNextTab(); ?> <!-- начинаем четвертую вкладку с инструкцией для разработчика -->
    <tr>
        <td colspan="2">
            <div style="padding: 20px; font-size: 14px; line-height: 1.6; font-family: monospace; background: #f8f9fa; border: 1px solid #dee2e6;">
                <h3 style="color: #000; font-family: sans-serif;">Описание по реализации для разработчика</h3>
                <ul style="list-style-type: none; padding-left: 0;">
                    <li><b>- файл lib/Logic.php</b> содержит все 5 классов (обработчик, сервис S3, контроллер, таблица логов, агент).</li>
                    <li><b>- класс FileEventHandler</b> ловит событие OnAfterIBlockElementUpdate и проверяет стадию. Если стадия "PUBLISHED", вызывается S3Service.</li>
                    <li><b>- класс S3Service</b> подключается к облаку через AWS SDK (putObject). Генерирует уникальный ключ (с хэшем sha256) и делает файл приватным (ACL => private).</li>
                    <li><b>- класс CatalogExportController</b> реализует REST API метод elcus.catalog.export. Использует ElementCatalogTable для постраничной выдачи данных.</li>
                    <li><b>- класс SyncLogTable</b> описывает ORM-таблицу elcus_sync_log для хранения истории отправок (статусы, ошибки, попытки).</li>
                    <li><b>- класс RetryWebhookAgent</b> запускается по крону каждые 15 минут, ищет записи со статусом ERROR и пытается отправить вебхуки повторно.</li>
                    <li><b>- вкладка логов</b> реализована через вывод таблицы в options.php с кнопкой сброса статуса на PENDING (чтобы агент снова подхватил запись).</li>
                    <li><b>- структура файлов модуля:</b> include.php (автозагрузка), options.php (настройки и логи), install/index.php (создание таблиц), lib/Logic.php (вся логика).</li>
                </ul>
            </div>
        </td>
    </tr>

    <? $tabControl->Buttons(); ?> <!-- выводим кнопки сохранения внизу формы -->
    <input type="submit" name="save" value="Сохранить настройки" class="adm-btn-save">

</form>
<? $tabControl->End(); ?> <!-- завершаем работу с вкладками -->