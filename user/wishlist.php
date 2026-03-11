<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT w.*, p.name, p.price, p.image_url 
    FROM wishlist w 
    JOIN products p ON w.product_id = p.id 
    WHERE w.user_id = ?
");
$stmt->execute([$user_id]);
$wishlist_items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Избранное</title>
    <link rel="stylesheet" href="/shop/assets/css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<main class="container">
    <h1>Избранное</h1>

    <?php if (empty($wishlist_items)): ?>
        <p>В избранном пока нет товаров.</p>
    <?php else: ?>
        <div class="wishlist-grid">
            <?php foreach ($wishlist_items as $item): ?>
                <div class="wishlist-item">
                    <div class="product-image">
                        <img src="/shop/assets/images/<?= htmlspecialchars($item['image_url'] ?: 'no-image.png') ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                    </div>
                    <h3><a href="/shop/product.php?id=<?= $item['product_id'] ?>"><?= htmlspecialchars($item['name']) ?></a></h3>
                    <p class="product-price"><?= number_format($item['price'], 0, '', ' ') ?> руб.</p>
                    <form action="/shop/wishlist.php" method="post">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <button type="submit" class="btn btn-small btn-danger">Удалить</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php include '../includes/footer.php'; ?>
</body>
</html>