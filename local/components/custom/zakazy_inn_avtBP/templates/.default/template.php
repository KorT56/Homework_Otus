<?if(!defined("B_PROLOG_INCLUDED")||B_PROLOG_INCLUDED!==true)die(); // защита от доступа
\CJSCore::Init(["jquery"]); // подключаем jQuery
?>

<!-- === визуальное описание для пользователя на странице === -->
<div class="module-description" style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 5px;">
    <details style="margin-bottom: 10px; cursor: pointer;">
        <summary style="font-weight: bold; color: #0056b3;">Описание для пользователя (нажмите, чтобы развернуть)</summary>
        <div style="margin-top: 10px; line-height: 1.6;">
            - введите сумму заказа в соответствующее поле,<br>
            - выберите нужный вид работ из выпадающего списка,<br>
            - введите инн компании заказчика в текстовое поле,<br>
            - нажмите кнопку "найти/создать компанию" для поиска по инн,<br>
            - проверьте результат в зеленом тексте (название и id компании),<br>
            - если компания найдена, скрытое поле автоматически заполнится её id,<br>
            - нажмите кнопку "создать заказ" для сохранения данных,<br>
            - после успешного создания вы увидите ссылки на сделку и компанию в битриксе.
        </div>
    </details>

    <details style="margin-bottom: 10px; cursor: pointer;">
        <summary style="font-weight: bold; color: #0056b3;">Описание по реализации (нажмите, чтобы развернуть)</summary>
        <div style="margin-top: 10px; line-height: 1.6;">
            - в файле template.php верстается сама форма, поля ввода и кнопки,<br>
            - в файле template.php подключается библиотека jquery через cjscore::init,<br>
            - в файле template.php через цикл выводятся услуги из массива arresult["services"],<br>
            - в файле script.js обрабатываются нажатия на кнопки и отправляются ajax-запросы,<br>
            - в файле script.js отправляется action "find_company" для поиска по инн,<br>
            - в файле script.js отправляется action "save_order" для сохранения заказа,<br>
            - в скрытое поле company-id в template.php записывается найденный id компании,<br>
            - обработчик ajax находится в отдельном php-файле, подключается через prolog_before,<br>
            - в файле template.php находится html-код формы, стили спойлера и подключение скрипта,<br>
            - в файле script.js находится js-код для обработки кликов и отправки ajax-запросов,<br>
            - в файле ajax.php  находится серверная логика для dadata и битрикса.
        </div>
    </details>
</div>

<div class="order-form"> <!-- контейнер формы -->
    <h3>Сумма:</h3> <!-- заголовок суммы -->
    <input type="number" id="order-amount" placeholder="Введите сумму"> <!-- поле суммы -->
    
    <h3>Вид работ:</h3> <!-- заголовок списка -->
    <select id="order-work-type"> <!-- выпадающий список из инфоблока 28 -->
        <?foreach($arResult["SERVICES"] as $service):?> <!-- цикл по полученным услугам -->
            <option value="<?=$service['ID']?>"><?=$service['NAME']?></option> <!-- выводим название услуги -->
        <?endforeach;?> <!-- конец цикла -->
    </select> <!-- конец селекта -->

    <h3>Заказчик ИНН:</h3> <!-- заголовок блока заказчика -->
    <input type="text" id="customer-inn" placeholder="Введите ИНН"> <!-- поле для ввода ИНН -->
    <button id="btn-search-dadata">Найти/Создать компанию</button> <!-- кнопка поиска и создания компании -->
    <div id="company-result" style="margin-top:10px; color:green;"></div> <!-- блок для вывода результата -->
    <input type="hidden" id="company-id" value=""> <!-- скрытое поле для ID компании -->
    
    <br><br> <!-- отступ -->
    <button id="btn-save-order" style="background:#28a745; color:white; padding:10px 20px; border:none; cursor:pointer;">Создать заказ</button> <!-- кнопка сохранения -->
    <div id="save-result" style="margin-top:10px;"></div> <!-- блок для результата сохранения -->
</div> <!-- конец контейнера -->
<script src="<?=$templateFolder?>/script.js"></script> <!-- подключаем JS скрипт -->