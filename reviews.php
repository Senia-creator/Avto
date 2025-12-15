<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

require_once 'config.php';

$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_review'])) {
    $user_id = $_SESSION['username'];
    $car_id = intval($_POST['car_id']);
    $rating = intval($_POST['rating']);
    $comment = mysqli_real_escape_string($connection, trim($_POST['comment']));
    
    if ($rating < 1 || $rating > 5) {
        $error = "Оценка должна быть от 1 до 5";
    } elseif (empty($comment)) {
        $error = "Пожалуйста, введите текст отзыва";
    } else {
        $check_query = "SELECT * FROM reviews WHERE user_id = $user_id AND car_id = $car_id";
        $check_result = mysqli_query($connection, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Вы уже оставляли отзыв на этот автомобиль";
        } else {
            $insert_query = "INSERT INTO reviews (user_id, car_id, rating, comment, status, created_at) 
                            VALUES ($user_id, $car_id, $rating, '$comment', 'pending', NOW())";
            
            if (mysqli_query($conn, $insert_query)) {
                $message = "Отзыв успешно отправлен на модерацию";
            } else {
                $error = "Ошибка при отправке отзыва: " . mysqli_error($connection);
            }
        }
    }
}

$cars_query = "SELECT id, brand, model FROM cars ORDER BY brand, model";
$cars_result = mysqli_query($connection, $cars_query);

$reviews_query = "SELECT r.*, u.username, c.brand, c.model, c.year 
                 FROM reviews r 
                 JOIN users u ON r.user_id = u.id 
                 JOIN cars c ON r.car_id = c.id 
                 WHERE r.status = 'approved' 
                 ORDER BY r.created_at DESC";
$reviews_result = mysqli_query($connection, $reviews_query);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Отзывы</title>
    <style>
        .alert { padding: 15px; margin: 10px 0; border-radius: 4px; }
        .alert-success { background-color: #d4edda; color: #155724; }
        .alert-error { background-color: #f8d7da; color: #721c24; }
        .review-card { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .review-card.pending { background-color: #fff3cd; }
        .review-meta { color: #666; font-size: 0.9em; margin-bottom: 10px; }
        .admin-comment { background-color: #f8f9fa; padding: 10px; margin-top: 10px; border-left: 3px solid #007bff; }
    </style>
</head>
<body>
    <h1>Отзывы о автомобилях</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <h2>Добавить отзыв</h2>
    <form method="POST" action="">
        <div>
            <label for="car_id">Автомобиль:</label>
            <select name="car_id" id="car_id" required>
                <option value="">Выберите автомобиль</option>
                <?php while ($car = mysqli_fetch_assoc($cars_result)): ?>
                    <option value="<?php echo $car['id']; ?>">
                        <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model'] . ' (' . $car['year'] . ')'); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div>
            <label for="rating">Оценка (1-5):</label>
            <input type="number" name="rating" id="rating" min="1" max="5" required>
        </div>
        
        <div>
            <label for="comment">Отзыв:</label>
            <textarea name="comment" id="comment" rows="5" required></textarea>
        </div>
        
        <button type="submit" name="submit_review">Отправить отзыв</button>
    </form>
    
    <h2>Одобренные отзывы</h2>
    <?php if (mysqli_num_rows($reviews_result) > 0): ?>
        <?php while ($review = mysqli_fetch_assoc($reviews_result)): ?>
            <div class="review-card">
                <h3><?php echo htmlspecialchars($review['brand'] . ' ' . $review['model']); ?> 
                    (<?php echo $review['rating']; ?>/5)</h3>
                <div class="review-meta">
                    <?php echo htmlspecialchars($review['username']); ?> | 
                    <?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?>
                </div>
                <p><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                
                <?php if (!empty($review['admin_comment'])): ?>
                    <div class="admin-comment">
                        <strong>Комментарий модератора:</strong><br>
                        <?php echo nl2br(htmlspecialchars($review['admin_comment'])); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>Пока нет одобренных отзывов.</p>
    <?php endif; ?>
</body>
</html>