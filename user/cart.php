<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];

// Получаем содержимое корзины
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, p.* 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

// Подсчёт общей суммы
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title>Корзина</title>
        <link rel="stylesheet" href="/shop/assets/css/style.css">
    </head>
<body>
<?php include '../includes/header.php'; ?>
    <main class="container">
        <h1>Корзина</h1>

        <?php if (empty($cart_items)): ?>
            <p>Корзина пуста. <a href="/shop/">Перейти к покупкам</a></p>
        <?php else: ?>
            <form action="/shop/cart.php" method="post" id="cart-update-form">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <div class="table-responsive">
                    <table class="cart-table">
                        <thead>
                        <tr>
                            <th>Товар</th>
                            <th>Цена</th>
                            <th>Количество</th>
                            <th>Сумма</th>
                            <th>Действие</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <tr>
                                <td>
                                    <img src="/shop/assets/images/<?= htmlspecialchars($item['image_url'] ?: 'no-image.png') ?>" width="50">
                                    <a href="/shop/product.php?id=<?= $item['id'] ?>"><?= htmlspecialchars($item['name']) ?></a>
                                </td>
                                <td><?= number_format($item['price'], 0, '', ' ') ?> руб.</td>
                                <td>
                                    <input type="number" name="quantities[<?= $item['cart_id'] ?>]" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>" class="quantity-input">
                                </td>
                                <td><?= number_format($item['price'] * $item['quantity'], 0, '', ' ') ?> руб.</td>
                                <td>
                                    <a href="/shop/cart.php?action=remove&cart_id=<?= $item['cart_id'] ?>&csrf_token=<?= $_SESSION['csrf_token'] ?>" class="btn btn-small btn-danger" onclick="return confirm('Удалить товар?')">Удалить</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="3" align="right"><strong>Итого:</strong></td>
                            <td><strong><?= number_format($total, 0, '', ' ') ?> руб.</strong></td>
                            <td></td>
                        </tr>
                        </tfoot>
                    </table>
                </div>

                <button type="submit" class="btn">Обновить корзину</button>
                <a href="/shop/checkout.php" class="btn btn-primary">Оформить заказ</a>
            </form>
        <?php endif; ?>
    </main>
<?php include '../includes/footer.php'; ?>