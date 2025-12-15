<!DOCTYPE html>
<html>
<head>
    <title>Автомобили</title>
</head>
<body>
<?php
session_start();
require_once 'config.php'; //подключение файла с настройками базы данных
if (!isset($_SESSION['username'])) { // проверка, авторизован ли пользователь
    header("Location: auth/login_form.php"); // перенаправление на страницу входа если не авторизован
    exit(); //прекращение выполнения скрипта
}

$brand_filter = $_GET['brand'] ?? ''; //$_GET - суперглобальный массив для получения данных из URL-параметров
$type_filter = $_GET['type'] ?? ''; //?? '' - оператор объединения с null, возвращает пустую строку если параметр не установлен
$price_min = $_GET['price_min'] ?? '';
$price_max = $_GET['price_max'] ?? '';

$query = "SELECT * FROM cars WHERE 1=1"; //запрос
if (!empty($brand_filter)){ //!empty() - проверка что переменная не пустая
    $query .= " AND brand = '$brand_filter'"; //.= - оператор конкатенации строк
}
if (!empty($type_filter)){
    $query .= " AND type = '$type_filter'"; //фильтр по типу
}
switch (true) { //switch (true) - нестандартное использование switch для проверки нескольких условий
    case !empty($price_min) && !empty($price_max):
        $query .= " AND price_per_day BETWEEN $price_min AND $price_max"; //BETWEEN - SQL оператор для диапазона значений
        break; 
    case !empty($price_min):
        $query .= " AND price_per_day >= $price_min";  //>= и <= - операторы "больше или равно" и "меньше или равно"
        break;
    case !empty($price_max):
        $query .= " AND price_per_day <= $price_max";
        break;
}

$cars = mysqli_query($connection, $query); //mysqli_query() - выполнение SQL-запроса
$brands_query = "SELECT DISTINCT brand FROM cars ORDER BY brand"; //DISTINCT - получение уникальных значений
$types_query = "SELECT DISTINCT type FROM cars ORDER BY type"; //ORDER BY - сортировка результатов
$brands_result = mysqli_query($connection, $brands_query); //$cars - результат основного запроса с фильтрами, $brands_result - список всех марок для выпадающего списка
$types_result = mysqli_query($connection, $types_query);
?>

<h3>Фильтры</h3>
<form method="GET" action="cars.php"> <!-- method="GET" - отправка данных через URL-параметры 
    action="cars.php" - обработка формы на этой же странице -->
<div class="filter-group">
<label>Марка:</label> 
<select name="brand">
<option value="">Все марки</option>
<?php foreach($brands_result as $brand): ?> <!-- foreach - цикл по результатам запроса  < ?= - короткий синтаксис echo-->
<option value="<?= $brand['brand']; ?>" 
<?php if ($brand['brand'] == $brand_filter) echo 'selected'; ?>> <!-- if ($brand['brand'] == $brand_filter) - проверка для сохранения выбранного фильтра -->
<?php echo $brand['brand']; ?> 
</option>
<?php endforeach; ?> 
</select>
</div>

<div class="filter-group">
<label>Тип:</label> 
<select name="type">
<option value="">Все типы</option>
<?php foreach($types_result as $type): ?> <!-- value="< ?= $price_min; ?>" - сохранение введенных значений -->
<option value="<?= $type['type']; ?>"
<?php if ($type['type'] == $type_filter) echo 'selected'; ?>>
<?php echo $type['type']; ?> 
</option>
<?php endforeach; ?> 
</select>
</div>

<div class="filter-group">
<label>Цена за день: </label> 
<input type="number" name="price_min" placeholder="0" value="<?= $price_min; ?>" min="0">
<input type="number" name="price_max" placeholder="До" value="<?= $price_max; ?>" min="0">
</div>
<button type="submit">Применить фильтры</button>
<a href="cars.php">Сбросить</a>
</form>

<?php if (mysqli_num_rows($cars) > 0): ?>  <!-- mysqli_num_rows() - проверка количества строк в результате -->
<?php foreach($cars as $car): ?> <!-- foreach($cars as $car) - цикл по всем найденным автомобилям -->
<div class="car-card">
<?php if (!empty($car['image_url'])): ?> <!-- Проверка наличия изображения - если нет, показывается заглушка -->
<img src="<?= $car['image_url']; ?>" width='100' alt="<?= $car['brand'] ?> <?=$car['model']; ?>">
 <?php else: ?>
<img src="/no-image.jpg" alt="Нет изображения">
 <?php endif; ?>

<h3><?=$car['brand'];?> <?=$car['model'];?> </h3>
<p>Год: <?= $car['year']; ?></p> 
<p>Тип: <?= $car['type']; ?></p> 
<p>Коробка: <?= $car['transmission']; ?></p> 
<p>Топливо: <?= $car['fuel_type']; ?></p> 
<p>Мест: <?= $car['seats']; ?></p> 
<p class="price"><?= number_format($car['price_per_day'], 0, ',',' '); ?> Р/день</p> <!-- number_format() - форматирование числа (цена с пробелами тысяч) -->
<p><?= $car['description']; ?></p>

<form method="POST" action="order_form.php"> <!-- method="POST" - отправка данных без отображения в URL -->
<input type="hidden" name="car_id" value="<?= $car['id']; ?>"> <!-- type="hidden" - скрытое поле для передачи ID автомобиля-->
<button type="submit">Арендовать</button> 
</form>
</div>
<?php endforeach; ?>
<?php else: ?>
<p>Автомобили по вашему запросу не найдены.</p>
<?php endif; ?>

</body>
</html>