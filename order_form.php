<?php
session_start();
require_once 'config.php'; //require_once 'config.php' - однократно подключает файл с настройками базы данных (обычно содержит данные для подключения к MySQL)

if (!isset($_SESSION['username'])) { //$_SESSION['user_id'] - проверка, авторизован ли пользователь (ID обычно сохраняется при входе)
    header("Location: auth/login_form.php");
    exit();
}

$error = ''; //переменная для сообщения об ошибке
$car = null; // переменная для хранения данных выбранного авто
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['car_id'])) { //$_SERVER['REQUEST_METHOD'] - проверка метода HTTP-запроса (POST/GET) ////isset($_POST['car_id']) - проверка, был ли отправлен ID автомобиля
    $car_id = intval($_POST['car_id']); //intval() - преобразует значение в целое число, защита от SQL-инъекций
    $car_query = "SELECT * FROM cars WHERE id = $car_id"; 
    $car_query = "SELECT * FROM cars WHERE id = $car_id"; 
    $car_result = mysqli_query($connection, $car_query); //mysqli_query() - выполнение запроса к базе данных
    
    if (mysqli_num_rows($car_result) == 0) { //mysqli_num_rows() - проверка количества найденных записей
        $_SESSION['error'] = "Автомобиль не найден или недоступен"; //$_SESSION['error'] - сохранение сообщения об ошибке в сессии
        header("Location: cars.php");
        exit();
    }
    
    $car = mysqli_fetch_assoc($car_result); //mysqli_fetch_assoc() - извлечение строки результата как ассоциативного массива
    $_SESSION['selected_car'] = $car; //$_SESSION['selected_car'] - сохранение данных автомобиля в сессии
}

if (isset($_SESSION['selected_car'])) { //Восстанавливает выбранный автомобиль при обновлении страницы
    $car = $_SESSION['selected_car'];
}

if (!$car) {
    $_SESSION['error'] = "Сначала выберите автомобиль"; //Проверка, что автомобиль был выбран
    header("Location: cars.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_order'])) {
     //Проверка, что форма заказа была отправлена
     //$_SERVER - это суперглобальный массив PHP, содержащий информацию о сервере и среде выполнения
     //'REQUEST_METHOD' - ключ, который содержит метод HTTP-запроса
     //'GET' - данные передаются в URL ( Если пользователь просто открыл страницу в браузере)
     //'POST' - данные передаются в теле запроса(Если пользователь отправил форму методом POST)
     //POST (Выполняется только когда форма отправлена, а не когда страница просто открыта в браузере)
     //submit_order - Это имя кнопки отправки формы 
     //if (условие1 && условие2) { Выполнится только если ОБА условия истинны ЛОГИЧЕСКОЕ И
     //в нашем слуае 1. Запрос меетодом POST 2. Была нажата кнопка "submit_order
     //
    $user_id = $_SESSION['username']; //Получение ID пользователя и автомобиля
    $car_id = $car['id'];
    $start_date = mysqli_real_escape_string($connection, $_POST['start_date']); //mysqli_real_escape_string() - экранирование специальных символов для защиты от SQL-инъекций
    $end_date = mysqli_real_escape_string($connection, $_POST['end_date']);
    $pickup_location = mysqli_real_escape_string($connection, $_POST['pickup_location']);
    $return_location = mysqli_real_escape_string($connection, $_POST['return_location']);
    
    $services_text = '';
    $service_cost = 0;

    $days = ceil((strtotime($end_date) - strtotime($start_date)) / 86400); //strtotime() - преобразование даты в Unix timestamp (секунды с 1.01.1970)
    //Разность timestamp - вычисление разницы в секундах
    //Деление на 86400 - преобразование секунд в дни (24 × 60 × 60 = 86400)
    //ceil() - округление вверх до целого числа дней
    
    if ($days <= 0) { //Валидация: дата окончания должна быть после даты начала
        $error = "Дата окончания должна быть позже даты начала";
    } else {
        $base_price = $car['price_per_day'] * $days; //Базовая стоимость = цена за день × количество дней

        if (isset($_POST['gps'])) { //isset($_POST['gps']) - проверка, отмечен ли чекбокс
            $services_text .= 'GPS-навигатор, '; //.= - оператор конкатенации с присваиванием
            $service_cost += 500 * $days; //Расчет стоимости услуги с учетом количества дней
        }
        if (isset($_POST['child_seat'])) {
            $services_text .= 'Детское кресло, ';
            $service_cost += 300 * $days;
        }
        if (isset($_POST['additional_driver'])) { 
            $services_text .= 'Дополнительный водитель, '; 
            $service_cost += 1000 * $days;
        }

        $services_text = rtrim($services_text, ', '); //rtrim() - удаление запятой и пробела в конце строки

        $total_price = $base_price + $service_cost; //Итоговая стоимость = базовая стоимость + стоимость услуг

        // Вставка заказа в базу данных
        $insert_query = "INSERT INTO orders (user_id, car_id, start_date, end_date, pickup_location, return_location, adeditional_services, total_price) 
                        VALUES ($user_id, $car_id, '$start_date', '$end_date', '$pickup_location', '$return_location', '$services_text', $total_price)";

        if (mysqli_query($connection, $insert_query)) { //mysqli_query() - выполнение INSERT-запроса
            $_SESSION['success'] = "Заявка на аренду успешно оформлена!"; //При успехе: сохранение сообщения, очистка сессии, перенаправление
            unset($_SESSION['selected_car']);
            header("Location: orders.php");
            exit();
        } else {
            $error = "Ошибка при оформлении заявки: " . mysqli_error($connection); //mysqli_error() - получение текста ошибки MySQL при неудаче
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Оформление заказа</title>
</head>
<body>
    <h1>Оформление заказа на аренду</h1>
    
    <?php if ($error): ?>
        <div style="color: red; margin: 15px 0;"><?php echo $error; ?></div> <!-- Условный вывод блока с ошибкой, если переменная $error не пустая -->
    <?php endif; ?>

    <div class="car-info">
        <h2>Выбранный автомобиль</h2>
        <?php if (!empty($car['image_url'])): ?>
            <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" style="max-width: 300px;">
        <?php endif; ?>
        <h3><?php echo $car['brand'] . ' ' . $car['model']; ?></h3>
        <p>Год: <?php echo $car['year']; ?></p> 
        <p>Тип: <?php echo $car['type']; ?></p> 
        <p>Коробка: <?php echo $car['transmission']; ?></p> 
        <p>Топливо: <?php echo $car['fuel_type']; ?></p>
        <p>Мест: <?php echo $car['seats']; ?></p> 
        <p class="price">Цена: <?php echo number_format($car['price_per_day'], 0, ',', ' '); ?> Р/день</p>
        <!--number_format() - форматирование числа (разделитель тысяч - пробел) -->
    </div>

    <h2>Данные для аренды</h2>
    <form method="POST" action="">
        <div class="form-group">
            <label>Дата начала аренды:</label> 
            <input type="date" name="start_date" required min="<?php echo date('Y-m-d'); ?>"> <!--required - обязательное поле
            min="< ?php echo date('Y-m-d'); ?>" - минимальная дата (сегодня) -->
        </div>

        <div class="form-group">
            <label>Дата окончания аренды:</label> 
            <input type="date" name="end_date" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
        <!--min="< ?php echo date('Y-m-d'); ?>" - минимальная дата (сегодня) -->
        </div>

        <div class="form-group">
            <label>Место получения:</label>
            <input type="text" name="pickup_location" required>
        </div>

        <div class="form-group">
            <label>Место возврата:</label>
            <input type="text" name="return_location" required>
        </div>

        <div class="form-group">
            <label>Дополнительные услуги:</label> 
            <div>
                <input type="checkbox" name="gps" id="gps">
                <label for="gps" style="display: inline;">GPS-навигатор (500 Р/день)</label> 
        <!--id="gps" и for="gps" - связь label с input для доступности -->
            </div>

            <div>
                <input type="checkbox" name="child_seat" id="child_seat">
                <label for="child_seat" style="display: inline;">Детское кресло (300 Р/день)</label>
            </div>

            <div>
                <input type="checkbox" name="additional_driver" id="additional_driver">
                <label for="additional_driver" style="display: inline;">Дополнительный водитель (1000 Р/день)</label> <!-- Исправлено: было "р" -->
            </div>
        </div>

        <button type="submit" name="submit_order">Оформить заказ</button>
        <!--name="submit_order" - идентификатор для проверки отправки формы в PHP -->
    </form>

    <p><a href="cars.php">Вернуться к выбору автомобиля</a></p>
</body>
</html>