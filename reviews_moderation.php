<?php
session_start();

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

require_once 'config/db.php';

$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $review_id = intval($_POST['review_id']);
    $action = $_POST['action'];
    $admin_comment = mysqli_real_escape_string($conn, trim($_POST['admin_comment'] ?? ''));
    
    switch ($action) {
        case 'approve':
            $query = "UPDATE reviews SET status = 'approved', admin_comment = '$admin_comment' WHERE id = $review_id";
            break;
        case 'reject':
            $query = "UPDATE reviews SET status = 'rejected', admin_comment = '$admin_comment' WHERE id = $review_id";
            break;
        case 'delete':
            $query = "DELETE FROM reviews WHERE id = $review_id";
            break;
        default:
            $error = "Неизвестное действие";
            break;
    }
    
    if (empty($error) && mysqli_query($connection, $query)) {
        $message = "Действие успешно выполнено";
    } elseif (empty($error)) {
        $error = "Ошибка: " . mysqli_error($connection);
    }
}

$pending_query = "SELECT r.*, u.username, c.brand, c.model, c.year 
                 FROM reviews r 
                 JOIN users u ON r.user_id = u.id 
                 JOIN cars c ON r.car_id = c.id 
                 WHERE r.status = 'pending' 
                 ORDER BY r.created_at DESC";
$pending_result = mysqli_query($connection, $pending_query);

$all_reviews_query = "SELECT r.*, u.username, c.brand, c.model, c.year 
                     FROM reviews r 
                     JOIN users u ON r.user_id = u.id 
                     JOIN cars c ON r.car_id = c.id 
                     ORDER BY r.created_at DESC 
                     LIMIT 50";
$all_reviews_result = mysqli_query($connection, $all_reviews_query);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Модерация отзывов</title>
    <style>
        .alert { padding: 15px; margin: 10px 0; border-radius: 4px; }
        .alert-success { background-color: #d4edda; color: #155724; }
        .alert-error { background-color: #f8d7da; color: #721c24; }
        .review-card { border: 1px solid #ddd; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .review-card.pending { background-color: #fff3cd; }
        .review-meta { color: #666; font-size: 0.9em; margin-bottom: 10px; }
        .admin-comment { background-color: #f8f9fa; padding: 10px; margin-top: 10px; border-left: 3px solid #007bff; }
        .action-form { display: inline-block; margin-right: 10px; }
        .status-approved { color: green; }
        .status-rejected { color: red; }
        .status-pending { color: orange; font-weight: bold; }
    </style>
    <script>
        function confirmDelete() {
            return confirm("Вы уверены, что хотите удалить этот отзыв?");
        }
    </script>
</head>
<body>
    <h1>Модерация отзывов</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <h2>Отзывы на модерации</h2>
    <?php if (mysqli_num_rows($pending_result) > 0): ?>
        <?php while ($review = mysqli_fetch_assoc($pending_result)): ?>
            <div class="review-card pending">
                <h3><?php echo htmlspecialchars($review['brand'] . ' ' . $review['model'] . ' (' . $review['year'] . ')'); ?></h3>
                <div class="review-meta">
                    Оценка: <strong><?php echo $review['rating']; ?>/5</strong> | 
                    Пользователь: <?php echo htmlspecialchars($review['username']); ?> | 
                    Дата: <?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?>
                </div>
                <p><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                
                <div class="actions">
                    <form method="POST" class="action-form">
                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                        <input type="hidden" name="action" value="approve">
                        <label for="approve_comment_<?php echo $review['id']; ?>">Комментарий (необязательно):</label><br>
                        <textarea name="admin_comment" id="approve_comment_<?php echo $review['id']; ?>" rows="2"></textarea><br>
                        <button type="submit">Одобрить</button>
                    </form>
                    
                    <form method="POST" class="action-form">
                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                        <input type="hidden" name="action" value="reject">
                        <label for="reject_comment_<?php echo $review['id']; ?>">Причина отклонения:</label><br>
                        <textarea name="admin_comment" id="reject_comment_<?php echo $review['id']; ?>" rows="2" required></textarea><br>
                        <button type="submit">Отклонить</button>
                    </form>
                    
                    <form method="POST" class="action-form" onsubmit="return confirmDelete();">
                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit">Удалить</button>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>Нет отзывов, ожидающих модерации.</p>
    <?php endif; ?>
    </div>