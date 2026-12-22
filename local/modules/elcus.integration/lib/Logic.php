<?php // открываем тег php
// задаем общее пространство имен для всех классов в этом файле
namespace Elcus\Integration;

// подключаем классы битрикса и aws sdk для работы
use Aws\S3\S3Client;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\Loader;
use Bitrix\Iblock\Elements\ElementCatalogTable;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\DatetimeField;

// класс перехватчик событий срабатывает когда менеджер жмет сохранить
class FileEventHandler {
    
    // этот метод вызывается битриксом автоматически после сохранения элемента
    public static function onElementUpdate(&$arFields) {
        // проверяем что это именно тот инфоблок где лежат файлы (id 150)
        if ($arFields['IBLOCK_ID'] != 150) return;
        
        // получаем текущую стадию элемента (например черновик или на сайте)
        $stage = $arFields['PROPERTY_VALUES']['STAGE'] ?? '';
        
        // проверяем что менеджер перевел файл в статус опубликовано на сайте
        if ($stage === 'PUBLISHED') {
            // создаем объект нашего сервиса для работы с облаком
            $s3 = new S3Service();
            // даем команду загрузить файл в облако передавая id элемента
            $s3->uploadFile($arFields['ID']);
        }
    }
}

// класс для работы с облаком s3 (самая важная часть для файлов)
class S3Service {
    
    // тут будет храниться объект подключения к облаку
    private $client;
    // тут будет храниться имя нашей папки в облаке (бакета)
    private $bucket;
    
    // конструктор срабатывает при создании класса
    public function __construct() {
        // достаем из базы настроек (вкладка в админке) адрес сервера s3
        $endpoint = Option::get('elcus.integration', 's3_endpoint', '');
        // достаем логин (ключ доступа) который выдал провайдер облака
        $key = Option::get('elcus.integration', 's3_key', '');
        // достаем пароль (секретный ключ) который выдал провайдер облака
        $secret = Option::get('elcus.integration', 's3_secret', '');
        // достаем имя бакета (папки) куда будем складывать файлы
        $this->bucket = Option::get('elcus.integration', 's3_bucket', '');
        
        // создаем клиент подключения к s3 через библиотеку aws sdk
        $this->client = new S3Client([
            // используем последнюю версию api s3
            'version' => 'latest', 
            // регион (для yandex cloud обычно ru-central1)
            'region'  => 'ru-central1', 
            // адрес сервера (например https://storage.yandexcloud.net)
            'endpoint' => $endpoint, 
            // передаем логин и пароль для авторизации в облаке
            'credentials' => [ 
                'key'    => $key,
                'secret' => $secret,
            ],
            // важный параметр для некоторых облаков (selectel, minio) чтобы не было ошибок путей
            'use_path_style_endpoint' => true, 
        ]);
    }
    
    // метод физической загрузки файла в облако
    public function uploadFile($itemId) {
        // получаем информацию о файле из базы битрикса по id элемента
        $fileArray = \CFile::GetFileArray($itemId); 
        // формируем полный физический путь к файлу на нашем сервере
        $filePath = $_SERVER['DOCUMENT_ROOT'] . $fileArray['SRC'];
        
        // если файла по такому пути нет прерываем работу
        if (!file_exists($filePath)) return false;
        
        // считаем уникальный хэш файла (контрольную сумму)
        // если файл изменят хоть на байт хэш будет другим
        $hash = hash_file('sha256', $filePath);
        
        // формируем ключ (путь) для файла внутри облака
        // например files/1520/3f9a...e1/manual.pdf
        $s3Key = "files/{$itemId}/{$hash}/" . basename($filePath);
        
        try {
            // отправляем файл в облако через команду putObject
            $this->client->putObject([
                // в какую папку облака кладем
                'Bucket' => $this->bucket, 
                // под каким именем и путем сохраняем
                'Key'    => $s3Key, 
                // откуда берем файл на нашем сервере
                'SourceFile' => $filePath, 
                // делаем файл приватным (никто не откроет его по прямой ссылке)
                'ACL'    => 'private', 
            ]);
            
            // после успешной загрузки сохраняем этот путь в базу битрикса
            // чтобы сайт потом знал где искать этот файл в облаке
            \CIBlockElement::SetPropertyValuesEx($itemId, 150, ['S3_KEY' => $s3Key]);
            
            // возвращаем успех
            return true;
            
        } catch (\Exception $e) {
            // если облако вернуло ошибку (нет связи неверный пароль)
            // пишем ошибку в лог-файл на сервере
            \Bitrix\Main\Diag\Debug::writeToFile($e->getMessage(), "S3 Error", "/s3_errors.log");
            // возвращаем ложь чтобы откатить сохранение элемента (он не опубликуется)
            return false; 
        }
    }
}

// класс для отдачи данных сайту по rest api (метод для laravel)
class CatalogExportController extends Controller {
    
    // метод выгрузки каталога вызывается сайтом по расписанию
    public function exportAction($changedSince = null, $start = 0) {
        // подключаем модуль инфоблоков чтобы делать запросы к базе
        Loader::includeModule('iblock');
        
        // задаем лимит на одну страницу (чтобы не перегружать сервер)
        $limit = 50;
        
        // делаем запрос к базе битрикса через orm
        $query = ElementCatalogTable::query()
            // выбираем только нужные поля
            ->setSelect(['ID', 'NAME', 'CODE'])
            // сортируем по id
            ->setOrder(['ID' => 'ASC'])
            // берем только 50 штук
            ->setLimit($limit)
            // смещаемся на нужную страницу
            ->setOffset($start);
        
        // если сайт передал дату то ищем только то что изменилось после нее
        if ($changedSince) {
            $query->where('TIMESTAMP_X', '>=', $changedSince);
        }
        
        // получаем данные из базы
        $models = $query->fetchAll();
        
        // формируем массив данных для ответа
        $result = ['models' => $models, 'deleted' => [], 'warnings' => []];
        
        // проверяем есть ли еще записи для следующей страницы
        $next = (count($models) === $limit) ? $start + $limit : null;
        
        // отдаем данные сайту в формате json
        return new AjaxJson([
            'result' => $result, // сами данные
            'next' => $next, // ссылка на следующую страницу (если есть)
            'total' => 120, // общее количество (пример)
        ]);
    }
}

// класс таблица в базе данных для хранения логов отправки
class SyncLogTable extends DataManager {
    
    // указываем название таблицы в базе данных
    public static function getTableName() {
        return 'elcus_sync_log';
    }
    
    // описываем какие колонки будут в этой таблице
    public static function getMap() {
        return [
            // колонка id (главный ключ автоувеличивается)
            new IntegerField('ID', ['primary' => true, 'autocomplete' => true]),
            // колонка даты создания записи
            new DatetimeField('DATE_CREATE', ['required' => true]),
            // id объекта (файла или товара) к которому относится лог
            new IntegerField('OBJECT_ID'),
            // тип действия (например вебхук или выгрузка)
            new StringField('ACTION_TYPE'),
            // статус (успешно или ошибка)
            new StringField('STATUS'),
            // код ответа от сайта (например 200 или 500)
            new IntegerField('HTTP_CODE'),
            // сколько раз пытались отправить данные
            new IntegerField('ATTEMPTS'),
        ];
    }
}

// класс фоновый агент для повторной отправки при ошибках
class RetryWebhookAgent {
    
    // этот метод битрикс запускает по расписанию (например каждые 15 минут)
    public static function run() {
        // ищем в базе все записи где статус ошибка и попыток было меньше 10
        $logs = SyncLogTable::getList([
            'filter' => ['=STATUS' => 'ERROR', '<ATTEMPTS' => 10],
            // берем не больше 50 записей за один раз
            'limit' => 50,
        ])->fetchAll();
        
        // перебираем все найденные ошибки
        foreach ($logs as $log) {
            // тут должна быть логика повторной отправки на сайт
            // для примера просто ставим заглушку что отправка успешна
            $success = true; 
            
            // если отправка прошла успешно
            if ($success) {
                // обновляем запись в базе ставим статус успешно
                SyncLogTable::update($log['ID'], ['STATUS' => 'SUCCESS']);
            } else {
                // если опять ошибка увеличиваем счетчик попыток на 1
                SyncLogTable::update($log['ID'], ['ATTEMPTS' => $log['ATTEMPTS'] + 1]);
            }
        }
        
        // возвращаем строку чтобы битрикс запустил этот агент снова через 15 минут
        return "\\Elcus\\Integration\\RetryWebhookAgent::run();";
    }
}