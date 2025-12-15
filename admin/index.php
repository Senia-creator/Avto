<?php
// Запуск или возобновление сессии для работы с сессионными переменными
// Сессия позволяет хранить данные пользователя между запросами
session_start();

// Подключение файла конфигурации с настройками базы данных
// Обычно содержит определение $connection - подключение к MySQL
require_once '../config.php';

// ПРОВЕРКА ДОСТУПА: ПРОСТАЯ АУТЕНТИФИКАЦИЯ АДМИНИСТРАТОРА
// Проверяем два условия:
// 1. Существует ли сессионная переменная 'username'
// 2. Равен ли username значению 'adminka' (хардкод-логин администратора)
if (!isset($_SESSION['username']) || $_SESSION['username'] != 'adminka') {
    // Если пользователь не авторизован как администратор,
    // перенаправляем на страницу входа
    header("Location: ./login.php");
    // Немедленно завершаем выполнение скрипта для безопасности
    exit();
}

// РАЗДЕЛ: ПОЛУЧЕНИЕ СТАТИСТИЧЕСКИХ ДАННЫХ ДЛЯ АДМИН-ПАНЕЛИ

// Получаем общее количество заказов в системе
// Выполняем SQL-запрос COUNT(*) для подсчета всех записей в таблице orders
$total_orders = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) as total FROM orders"))['total'];
// Разбор конструкции:
// 1. mysqli_query() - выполняет SQL-запрос
// 2. mysqli_fetch_assoc() - получает результат в виде ассоциативного массива
// 3. ['total'] - обращается к полю 'total' из результата запроса

// Получаем общее количество автомобилей в системе
// Аналогичный запрос для таблицы cars
$total_cars = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) as total FROM cars"))['total'];

// РАЗДЕЛ: ПОЛУЧЕНИЕ ПОДРОБНОЙ ИНФОРМАЦИИ О ВСЕХ ЗАКАЗАХ

// Формируем сложный SQL-запрос с JOIN для получения полной информации о заказах
$all_orders_sql = "SELECT 
    orders.*,           -- Все поля из таблицы заказов
    users.username,    -- Имя пользователя из таблицы users
    cars.brand,         -- Марка автомобиля
    cars.model          -- Модель автомобиля
FROM orders
-- Соединяем таблицу заказов с таблицей пользователей по user_id
JOIN users ON orders.user_id = users.id
-- Соединяем таблицу заказов с таблицей автомобилей по car_id
JOIN cars ON orders.car_id = cars.id
-- Сортируем результаты по дате создания заказа в порядке убывания (новые сверху)
ORDER BY orders.created_at DESC";

// Выполняем SQL-запрос и сохраняем результат
$all_orders_result = mysqli_query($connection, $all_orders_sql);
// Результат можно использовать в цикле для отображения данных

?>

<!-- ВЫВОД ТАБЛИЦЫ ЗАКАЗОВ -->

<!-- Начало цикла foreach для перебора всех заказов -->
<!-- Каждая итерация цикла обрабатывает один заказ как ассоциативный массив $order -->
<?php foreach ($all_orders_result as $order): ?>

<!-- Создаем строку таблицы (table row) -->
<!-- Класс status--<?php echo $order['status']; ?> позволяет стилизовать строку в зависимости от статуса -->
<!-- Например: status--new, status--confirmed и т.д. -->
<tr class="status--<?php echo $order['status']; ?>">
    <!-- Ячейка с ID заказа -->
    <td><?php echo $order['id']; ?></td>
    
    <!-- Ячейка с полным именем клиента -->
    <td><?php echo $order['full_name']; ?></td>
    
    <!-- Ячейка с телефоном клиента -->
    <td><?php echo $order['phone']; ?></td>
    
    <!-- Ячейка с информацией об автомобиле -->
    <!-- Объединяем бренд и модель через пробел -->
    <td><?php echo $order['brand'] . ' ' . $order['model']; ?></td>
    
    <!-- Ячейка с датами аренды -->
    <td>
        <!-- Дата начала аренды -->
        <!-- strtotime() преобразует строку даты в timestamp -->
        <!-- date() форматирует timestamp в читаемый вид (день.месяц.год) -->
        <?php echo date('d.m.Y', strtotime($order['start_date'])); ?><br>
        
        <!-- Дата окончания аренды -->
        <?php echo date('d.m.Y', strtotime($order['end_date'])); ?>
    </td>
    
    <!-- Ячейка с текущим статусом заказа -->
    <td><?php echo $order['status']; ?></td>
    
    <!-- Ячейка с формой для изменения статуса -->
    <td>
        <!-- Форма для отправки POST-запроса на update_order.php -->
        <!-- style="display: inline;" позволяет форме быть в строке с другими элементами -->
        <form method="POST" action="update_order.php" style="display: inline;">
            
            <!-- Скрытое поле для передачи ID заказа -->
            <!-- Не отображается пользователю, но передается при отправке формы -->
            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
            
            <!-- Выпадающий список для выбора статуса -->
            <!-- onchange="this.form.submit()" автоматически отправляет форму при изменении выбора -->
            <select name="status" onchange="this.form.submit()">
                
                <!-- Опция "Новый" -->
                <!-- Тернарный оператор проверяет текущий статус и добавляет атрибут selected если совпадает -->
                <option value="new" <?php echo $order['status']=='new'?'selected':''; ?>>Новый</option>
                
                <!-- Опция "Подтвержден" -->
                <option value="confirmed" <?php echo $order['status']=='confirmed'?'selected':''; ?>>Подтвержден</option>
                
                <!-- Опция "В процессе" -->
                <option value="in_process" <?php echo $order['status']=='in_process'?'selected':''; ?>>В процессе</option>
                
                <!-- Опция "Завершен" -->
                <option value="completed" <?php echo $order['status']=='completed'?'selected':''; ?>>Завершен</option>
                
                <!-- Опция "Отменен" -->
                <option value="canceled" <?php echo $order['status']=='canceled'?'selected':''; ?>>Отменен</option>
                
            </select>
        </form>
    </td>
</tr>

<!-- Конец цикла foreach -->
<?php endforeach; ?>
