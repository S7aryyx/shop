<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';

// Получаем товары в корзине
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    header('Location: /shop/user/cart.php');
    exit;
}

// Подсчёт общей суммы
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim($_POST['address'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        die('Недействительный CSRF токен');
    }

    if (empty($address)) {
        $error = 'Введите адрес доставки';
    } else {
        // Начинаем транзакцию
        $pdo->beginTransaction();
        try {
            // Создаём заказ
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address) VALUES (?, ?, ?) RETURNING id");
            $stmt->execute([$user_id, $total, $address]);
            $order_id = $stmt->fetchColumn();

            // Добавляем позиции заказа и уменьшаем остатки
            $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_time) VALUES (?, ?, ?, ?)");
            $stmt_update_stock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

            foreach ($cart_items as $item) {
                $stmt_item->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
                $stmt_update_stock->execute([$item['quantity'], $item['product_id']]);
            }

            // Очищаем корзину
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);

            $pdo->commit();
            addFlashMessage('success', 'Заказ успешно оформлен! Номер заказа: ' . $order_id);
            header('Location: /shop/user/orders.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Ошибка при оформлении заказа: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Оформление заказа</title>
    <link rel="stylesheet" href="/shop/assets/css/style.css">
</head>
<body>
<?php include 'includes/header.php'; ?>
<main class="container">
    <h1>Оформление заказа</h1>

    <?php if ($error): ?>
        <p class="flash error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <h2>Ваш заказ</h2>
    <div class="table-responsive">
        <table class="cart-table">
            <thead>
            <tr>
                <th>Товар</th>
                <th>Цена</th>
                <th>Количество</th>
                <th>Сумма</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($cart_items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= number_format($item['price'], 0, '', ' ') ?> руб.</td>
                    <td><?= $item['quantity'] ?></td>
                    <td><?= number_format($item['price'] * $item['quantity'], 0, '', ' ') ?> руб.</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr>
                <td colspan="3" align="right"><strong>Итого:</strong></td>
                <td><strong><?= number_format($total, 0, '', ' ') ?> руб.</strong></td>
            </tr>
            </tfoot>
        </table>
    </div>

    <form method="post" class="checkout-form">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="form-group">
            <label for="address">Адрес доставки:</label>
            <textarea name="address" id="address" required rows="3"></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Подтвердить заказ</button>
    </form>
</main>
<?php include 'includes/footer.php'; ?>
</body>
</html>