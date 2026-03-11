<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Получаем все товары
$stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
$products = $stmt->fetchAll();
?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title>Интернет-магазин</title>
        <link rel="stylesheet" href="/shop/assets/css/style.css">
    </head>
<body>
<?php include 'includes/header.php'; ?>
    <main class="container">
        <h1>Каталог товаров</h1>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="/shop/assets/images/<?= htmlspecialchars($product['image_url'] ?: 'no-image.png') ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                    </div>
                    <h3><a href="/shop/product.php?id=<?= $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a></h3>
                    <p class="product-price"><?= number_format($product['price'], 0, '', ' ') ?> руб.</p>
                    <p class="product-stock">В наличии: <?= $product['stock'] ?></p>
                    <?php if (isLoggedIn()): ?>
                        <form action="/shop/cart.php" method="post" class="add-to-cart-form">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>" class="quantity-input">
                            <button type="submit" class="btn btn-primary btn-block">В корзину</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
<?php include 'includes/footer.php'; ?>