console.log('!!! СКРИПТ ZAKAZY_INN ЗАГРУЖЕН !!!'); // проверка загрузки скрипта

document.addEventListener('click', function(e) { // ловим все клики
    // --- ПОИСК КОМПАНИИ ---
    var btnSearch = e.target.closest('#btn-search-dadata'); // ищем кнопку среди родителей элемента
    if (btnSearch) { // если кликнули на кнопку поиска
        e.preventDefault(); // отменяем действие по умолчанию
        console.log('Кнопка поиска нажата!'); // проверка в консоли
        
        var inn = document.getElementById('customer-inn').value.trim(); // берем ИНН
        var resultDiv = document.getElementById('company-result'); // блок результата
        var companyIdInput = document.getElementById('company-id'); // скрытое поле
        
        if (!inn) { alert('Введите ИНН!'); return; } // проверка пустоты
        
        resultDiv.innerHTML = 'Поиск...'; // статус
        resultDiv.style.color = 'gray'; // цвет
        
        var formData = new FormData(); // объект для данных
        formData.append('action', 'find_company'); // действие
        formData.append('inn', inn); // инн
        
        fetch('/local/components/custom/zakazy_inn/ajax.php', { method: 'POST', body: formData }) // запрос
        .then(response => response.json()) // парсим json
        .then(res => { // обрабатываем
            if (res.status === 'success') { // если успех
                resultDiv.innerHTML = 'Компания: <a href="' + res.company_url + '" target="_blank" style="color: green; text-decoration: underline; font-weight: bold;">' + res.company_name + '</a> (ID: ' + res.company_id + ')'; // выводим ссылку
                resultDiv.style.color = 'green'; // цвет
                companyIdInput.value = res.company_id; // сохраняем id
            } else { // если ошибка
                resultDiv.innerHTML = res.message; // выводим ошибку
                resultDiv.style.color = 'red'; // цвет
                companyIdInput.value = ''; // очищаем id
            }
        })
        .catch(error => { // если ошибка сети
            resultDiv.innerHTML = 'Ошибка сервера. См. консоль.'; // текст
            resultDiv.style.color = 'red'; // цвет
            console.error(error); // в консоль
        });
    }

    // --- СОХРАНЕНИЕ ЗАКАЗА ---
    var btnSave = e.target.closest('#btn-save-order'); // ищем кнопку сохранения
    if (btnSave) { // если кликнули на кнопку сохранения
        e.preventDefault(); // отменяем действие
        console.log('Кнопка сохранения нажата!'); // проверка
        
        var amount = document.getElementById('order-amount').value; // сумма
        var workType = document.getElementById('order-work-type').value; // вид работ
        var inn = document.getElementById('customer-inn').value; // инн
        var companyId = document.getElementById('company-id').value; // id компании
        var saveResult = document.getElementById('save-result'); // блок результата
        
        if (!companyId) { alert('Сначала найдите компанию по ИНН!'); return; } // проверка
        
        saveResult.innerHTML = 'Сохранение...'; // статус
        saveResult.style.color = 'gray'; // цвет
        
        var formData = new FormData(); // объект данных
        formData.append('action', 'save_order'); // действие
        formData.append('amount', amount); // сумма
        formData.append('workType', workType); // вид работ
        formData.append('inn', inn); // инн
        formData.append('companyId', companyId); // id компании
        
        fetch('/local/components/custom/zakazy_inn/ajax.php', { method: 'POST', body: formData }) // запрос
        .then(response => response.json()) // парсим json
        .then(res => { // обрабатываем
            if (res.status === 'success') { // если успех
                saveResult.innerHTML = '<b>Заказ создан!</b><br>' + 'ID заказа: ' + res.order_id + '<br>' + 'ID сделки: ' + res.deal_id + '<br><br>' + '<a href="' + res.deal_url + '" target="_blank" style="margin-right: 15px; color: blue; text-decoration: underline;">Перейти к сделке</a>' + '<a href="' + res.company_url + '" target="_blank" style="color: blue; text-decoration: underline;">Перейти к компании</a>'; // выводим ID и ссылки
                saveResult.style.color = 'green'; // цвет
                document.getElementById('order-amount').value = ''; // очищаем сумму
            } else { // если ошибка
                saveResult.innerHTML = res.message; // выводим ошибку
                saveResult.style.color = 'red'; // цвет
            }
        })
        .catch(error => { // ошибка сети
            saveResult.innerHTML = 'Ошибка сервера. См. консоль.'; // текст
            saveResult.style.color = 'red'; // цвет
            console.error(error); // в консоль
        });
    }
});