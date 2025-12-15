<?php
session_start();
require_once 'config.php'; //require_once - подключает файл только один раз, выдает ошибку если файл не найден

if (!isset($_SESSION['username'])) {
    header("Location: auth/login_form.php");
    exit();
}
$user_id = $_SESSION['username']; //Сохранение ID пользователя в переменную для удобства использования

$query = "SELECT orders.*, cars.brand, cars.model, cars.image_url 
FROM orders
JOIN cars ON orders.car_id = cars.id  
WHERE orders.user_id = $user_id 
ORDER BY orders.created_at DESC";  //сортировка по дате создания (сначала новые)
$orders = mysqli_query($connection, $query); //mysqli_query() - выполнение SQL-запроса
?>

<!DOCTYPE html>
<html>
<head>
    <title>Мои заявки на аренду</title>
</head>
<body>
<h1>Мои заявки на аренду</h1> 
<a href="index.php">На главную</a> | 

<?php if (isset($_SESSION['success'])): ?> <!--Проверка: существует ли сообщение об успехе в сессии -->
<div style="color: green; margin: 15px 0;"> <!--Отображение: зеленый блок с сообщением -->
    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?> <!-- unset($_SESSION['success']) - удаление сообщения после показа 
    (Предотвращает повторное отображение при обновлении страницы)-->
    <!-- Альтернативный синтаксис: if(): ... endif; вместо if { ... } -->
</div>
<?php endif; ?>

<div class="orders-container">
<?php if (mysqli_num_rows($orders) > 0): ?> <!-- mysqli_num_rows() - возвращает количество строк в результате запроса
    (Проверка: есть ли хотя бы один заказ)-->
    <?php foreach($orders as $order): ?> <!-- foreach($orders as $order) - итерация по результатам запроса
$orders - объект результата MySQL           $order - ассоциативный массив с данными одной строки
    -->

    <div class="order-card status-<?php echo $order['status']; ?>"> <!-- status-< ?php echo $order['status']; ?> - динамический класс по статусу-->
        <?php if (!empty($order['image_url'])): ?> <!-- !empty() - проверка что строка не пустая-->
            <img src="<?= $order['image_url']; ?>" alt="<?= $order['brand'] ?> <?= $order['model']; ?>" style="max-width: 200px;">
        <?php else: ?>
            <img src="images/no-image.jpg" alt="Нет изображения" style="max-width: 200px;">
        <?php endif; ?>
        
        <h3><?= $order['brand']; ?> <?= $order['model']; ?></h3> <!-- Название автомобиля-->
        <p><strong>Период аренды:</strong> <?= date('d.m.Y', strtotime($order['start_date'])); ?> - <?= date('d.m.Y', strtotime($order['end_date'])); ?></p>
        <!-- date('d.m.Y', strtotime(...)) - форматирование даты
            strtotime() - преобразует строку даты в Unix timestamp
            date() - форматирует timestamp по шаблону
            'd.m.Y' - день.месяц.год (01.12.2023)
        -->
        <p><strong>Место получения:</strong> <?= $order['pickup_location']; ?></p> 
        <p><strong>Место возврата:</strong> <?= $order['return_location']; ?></p> 
        <p><strong>Дополнительные услуги:</strong> <?= $order['adeditional_services'] ?: 'НЕТ'; ?></p> 
        <!-- ?: - оператор Elvis (тернарный оператор сокращения) -->
        <p><strong>Общая стоимость:</strong> <?= number_format($order['total_price'], 0, ',', ' '); ?> Р</p> 
        <!-- $order['total_price'] - число для форматирования(15000 - 15 000 p) -->
        <p><strong>Статус:</strong> <?= $order['status']; ?></p> 
        <p><strong>Дата создания:</strong> <?= date('d.m.Y H:i', strtotime($order['created_at'])); ?></p> 
    </div>
    <?php endforeach; ?>
<?php else: ?> <!-- else - выполняется если mysqli_num_rows($orders) == 0 -->
    <p>У вас пока нет заявок на аренду.</p> 
    <a href="cars.php" class="btn">Выбрать автомобиль</a>
<?php endif; ?>
</div>

</body>
</html>