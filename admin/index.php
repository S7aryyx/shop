<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

// Получаем статистику
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Панель администратора</title>
    <link rel="stylesheet" href="/shop/assets/css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<main class="container">
    <h1>Панель администратора</h1>
    <div class="stats">
        <div class="stat-card">
            <h3>Товаров</h3>
            <p><?= $total_products ?></p>
            <a href="/shop/admin/products.php" class="btn">Управление</a>
        </div>
        <div class="stat-card">
            <h3>Всего заказов</h3>
            <p><?= $total_orders ?></p>
            <a href="/shop/admin/orders.php" class="btn">Просмотр</a>
        </div>
        <div class="stat-card">
            <h3>Ожидают обработки</h3>
            <p><?= $pending_orders ?></p>
        </div>
        <div class="stat-card">
            <h3>Пользователей</h3>
            <p><?= $total_users ?></p>
        </div>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
</body>
</html>