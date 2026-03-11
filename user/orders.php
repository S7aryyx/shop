<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мои заказы</title>
    <link rel="stylesheet" href="/shop/assets/css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<main class="container">
    <h1>Мои заказы</h1>

    <?php if (empty($orders)): ?>
        <p>У вас пока нет заказов.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="orders-table">
                <thead>
                <tr>
                    <th>№ заказа</th>
                    <th>Дата и время</th>
                    <th>Сумма</th>
                    <th>Статус</th>
                    <th>Адрес доставки</th>
                    <th>Детали</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?= $order['id'] ?></td>
                        <td><?= formatOrderDate($order['order_date']) ?></td>
                        <td><?= number_format($order['total_amount'], 0, '', ' ') ?> руб.</td>
                        <td><?= $order['status'] ?></td>
                        <td><?= htmlspecialchars($order['shipping_address']) ?></td>
                        <td><a href="/shop/user/order_details.php?id=<?= $order['id'] ?>" class="btn btn-small">Подробнее</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php include '../includes/footer.php'; ?>
</body>
</html>