<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header('HTTP/1.0 404 Not Found');
    die('Товар не найден');
}

// Проверка, есть ли товар в избранном у текущего пользователя
$inWishlist = false;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $id]);
    $inWishlist = $stmt->fetch() ? true : false;
}
?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title><?= htmlspecialchars($product['name']) ?></title>
        <link rel="stylesheet" href="/shop/assets/css/style.css">
    </head>
<body>
<?php include 'includes/header.php'; ?>
    <main class="container">
        <div class="product-detail">
            <div class="product-image">
                <img src="/shop/assets/images/<?= htmlspecialchars($product['image_url'] ?: 'no-image.png') ?>" alt="<?= htmlspecialchars($product['name']) ?>">
            </div>
            <div class="product-info">
                <h1><?= htmlspecialchars($product['name']) ?></h1>
                <p class="price"><?= number_format($product['price'], 0, '', ' ') ?> руб.</p>
                <p class="stock">Наличие: <?= $product['stock'] ?> шт.</p>
                <div class="description">
                    <?= nl2br(htmlspecialchars($product['description'])) ?>
                </div>

                <?php if (isLoggedIn()): ?>
                    <div class="product-actions">
                        <form action="/shop/cart.php" method="post" class="inline-form">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <label for="quantity">Количество:</label>
                            <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>" class="quantity-input">
                            <button type="submit" class="btn btn-primary">В корзину</button>
                        </form>

                        <form action="/shop/wishlist.php" method="post" class="inline-form">
                            <input type="hidden" name="action" value="<?= $inWishlist ? 'remove' : 'add' ?>">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <button type="submit" class="btn btn-secondary">
                                <?= $inWishlist ? 'Удалить из избранного' : 'В избранное' ?>
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <p><a href="/shop/login.php">Войдите</a>, чтобы добавить товар в корзину или избранное.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
<?php include 'includes/footer.php'; ?>