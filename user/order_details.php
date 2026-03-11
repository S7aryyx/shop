<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    die('Заказ не найден');
}

// Получаем позиции заказа
$stmt = $pdo->prepare("
    SELECT oi.*, p.name 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Заказ №<?= $order_id ?></title>
    <link rel="stylesheet" href="/shop/assets/css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<main class="container">
    <h1>Заказ №<?= $order_id ?></h1>
    <p>Дата: <?= formatOrderDate($order['order_date']) ?></p>
    <p>Статус: <?= $order['status'] ?></p>
    <p>Адрес доставки: <?= htmlspecialchars($order['shipping_address']) ?></p>

    <h2>Состав заказа</h2>
    <div class="table-responsive">
        <table class="cart-table">
            <thead>
            <tr>
                <th>Товар</th>
                <th>Цена за ед.</th>
                <th>Количество</th>
                <th>Сумма</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= number_format($item['price_at_time'], 0, '', ' ') ?> руб.</td>
                    <td><?= $item['quantity'] ?></td>
                    <td><?= number_format($item['price_at_time'] * $item['quantity'], 0, '', ' ') ?> руб.</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr>
                <td colspan="3" align="right"><strong>Итого:</strong></td>
                <td><strong><?= number_format($order['total_amount'], 0, '', ' ') ?> руб.</strong></td>
            </tr>
            </tfoot>
        </table>
    </div>

    <p><a href="/shop/user/orders.php" class="btn">Назад к списку заказов</a></p>
</main>
<?php include '../includes/footer.php'; ?>
</body>
</html>