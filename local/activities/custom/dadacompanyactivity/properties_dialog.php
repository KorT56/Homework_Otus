<?php
// проверяем доступ к файлу
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();
?>

<!-- выводим стили для табов -->
<style>
    /* стили для контейнера табов */
    .bp-custom-tabs { display: flex; border-bottom: 1px solid #ccc; margin-bottom: 10px; width: 100%; box-sizing: border-box; }
    /* стили для кнопок табов */
    .bp-custom-tab-btn { padding: 8px 15px; cursor: pointer; background: #f5f5f5; border: 1px solid #ccc; border-bottom: none; margin-right: 2px; border-radius: 4px 4px 0 0; font-size: 13px; }
    /* стили для активной кнопки */
    .bp-custom-tab-btn.active { background: #fff; font-weight: bold; border-bottom: 1px solid #fff; margin-bottom: -1px; }
    /* стили для контента табов */
    .bp-custom-tab-content { display: none; padding: 15px; border: 1px solid #ccc; border-top: none; margin-bottom: 15px; background: #fff; border-radius: 0 0 4px 4px; }
    /* стили для активного контента */
    .bp-custom-tab-content.active { display: block; }
    /* стили для списков */
    .bp-custom-list { margin: 0; padding-left: 20px; font-size: 13px; line-height: 1.5; }
    /* стили для элементов списка */
    .bp-custom-list li { margin-bottom: 5px; }
</style>

<!-- выводим контейнер для табов на всю ширину таблицы -->
<tr>
    <td colspan="2">
        <!-- блок с кнопками табов -->
        <div class="bp-custom-tabs">
            <!-- кнопка таба для пользователя -->
            <div class="bp-custom-tab-btn active" onclick="showBpCustomTab('bp-tab-user', this)">Описание для пользователя</div>
            <!-- кнопка таба для разработчика -->
            <div class="bp-custom-tab-btn" onclick="showBpCustomTab('bp-tab-dev', this)">Описание по реализации</div>
        </div>

        <!-- контент таба для пользователя -->
        <div id="bp-tab-user" class="bp-custom-tab-content active">
            <!-- список инструкций для пользователя -->
            <ul class="bp-custom-list">
                <li>- выберите поле сделки или документа, в котором хранится инн,</li>
                <li>- выберите поле, в которое нужно записать id найденной или созданной компании,</li>
                <li>- если компания с таким инн уже есть в crm, она будет найдена и привязана к документу,</li>
                <li>- если компании с таким инн нет, она будет создана в crm вместе с реквизитами и привязана к документу,</li>
            </ul>
        </div>

        <!-- контент таба для разработчика -->
        <div id="bp-tab-dev" class="bp-custom-tab-content">
            <!-- список инструкций для разработчика -->
            <ul class="bp-custom-list">
                <li>- файл .description.php регистрирует действие в системе и задает его название и категорию,</li>
                <li>- файл lang/ru/.description.php хранит перевод названия и описания действия на русский язык,</li>
                <li>- файл config.php возвращает массив с api-ключом и секретным ключом для работы с dadata,</li>
                <li>- файл dadacompanyactivity.php содержит класс cbp dadacompanyactivity, который наследуется от cbp activity,</li>
                <li>- в конструкторе класса задаются свойства по умолчанию, такие как поле для инн, поле привязки и возвращаемый id компании,</li>
                <li>- метод getpropertiesdialog подключает файл properties_dialog.php для отображения настроек в интерфейсе бизнес-процесса,</li>
                <li>- метод getpropertiesdialogvalues получает введенные значения из формы, проверяет их на ошибки и сохраняет в свойства действия,</li>
                <li>- метод execute является главным методом и выполняется при запуске действия в бизнес-процессе,</li>
                <li>- в начале метода execute происходит получение значения инн и проверка наличия модуля crm,</li>
                <li>- далее подключается файл config.php и проверяется наличие api-ключа,</li>
                <li>- затем выполняется поиск компании в базе данных по инн через таблицу реквизитов requisitetable,</li>
                <li>- если компания найдена, ее идентификатор сохраняется в переменную и действие переходит к привязке,</li>
                <li>- если компания не найдена, формируется и отправляется http-запрос к api dadata через curl,</li>
                <li>- после получения ответа проверяется http-код и наличие данных в ответе,</li>
                <li>- если данные получены, извлекается полное наименование, огрн и кпп компании,</li>
                <li>- создается новая компания в crm с помощью класса ccrmcompany,</li>
                <li>- после создания компании формируются и сохраняются ее реквизиты через класс entityrequisite,</li>
                <li>- обязательно передаются параметры preset_id (шаблон рф) и requisite_type (юрлицо) для корректного сохранения инн,</li>
                <li>- после создания или поиска компании вызывается сервис документов для обновления текущей сделки,</li>
                <li>- метод updatedocument записывает id компании в указанное в настройках поле документа,</li>
                <li>- в файле properties_dialog.php реализованы html-вкладки для разделения инструкций для пользователя и разработчика,</li>
                <li>- форма настроек использует метод cbpdocument::showparameterfield для вывода полей ввода инн и привязки,</li>
            </ul>
        </div>
    </td>
</tr>

<!-- скрытое поле для передачи заголовка -->
<input type="hidden" name="title" value="<?= htmlspecialcharsbx($arCurrentValues['Title'] ?? 'DaData: компания по ИНН') ?>">

<!-- строка для поля с инн -->
<tr>
    <!-- заголовок поля -->
    <td align="right" width="40%"><b>Поле с ИНН:</b></td>
    <!-- контейнер для ввода -->
    <td width="60%">
        <!-- выводим поле ввода -->
        <?= CBPDocument::ShowParameterField("string", "inn", $arCurrentValues["Inn"] ?? "", ["size" => 50]) ?>
        <!-- подсказка -->
        <br><small>Вставьте переменную из документа (например, {=Document:INN})</small>
    </td>
</tr>
<!-- строка для поля привязки компании -->
<tr>
    <!-- заголовок поля -->
    <td align="right" width="40%"><b>Поле для привязки компании:</b></td>
    <!-- контейнер для ввода -->
    <td width="60%">
        <!-- выводим поле ввода -->
        <?= CBPDocument::ShowParameterField("string", "target_field", $arCurrentValues["TargetField"] ?? "COMPANY_ID", ["size" => 50]) ?>
        <!-- подсказка -->
        <br><small>По умолчанию COMPANY_ID</small>
    </td>
</tr>

<!-- скрипт для переключения табов -->
<script>
    // функция переключения табов
    function showBpCustomTab(tabId, btn) {
        // получаем все контенты табов и скрываем их
        document.querySelectorAll('.bp-custom-tab-content').forEach(el => el.classList.remove('active'));
        // получаем все кнопки табов и убираем активный класс
        document.querySelectorAll('.bp-custom-tab-btn').forEach(el => el.classList.remove('active'));
        // показываем нужный контент
        document.getElementById(tabId).classList.add('active');
        // делаем кнопку активной
        btn.classList.add('active');
    }
</script>