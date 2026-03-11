<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

// Получаем все товары
$stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Управление товарами</title>
    <link rel="stylesheet" href="/shop/assets/css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<main class="container">
    <h1>Товары</h1>
    <p><a href="/shop/admin/add_product.php" class="btn">Добавить товар</a></p>

    <div class="table-responsive">
        <table class="admin-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>Изображение</th>
                <th>Название</th>
                <th>Цена</th>
                <th>Остаток</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td><img src="/shop/assets/images/<?= htmlspecialchars($p['image_url'] ?: 'no-image.png') ?>" width="50"></td>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= number_format($p['price'], 0, '', ' ') ?> руб.</td>
                    <td><?= $p['stock'] ?></td>
                    <td>
                        <a href="/shop/admin/add_product.php?edit=<?= $p['id'] ?>" class="btn btn-small">Редактировать</a>
                        <a href="/shop/admin/delete_product.php?id=<?= $p['id'] ?>" class="btn btn-small btn-danger" onclick="return confirm('Удалить товар?')">Удалить</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
<?php include '../includes/footer.php'; ?>
</body>
</html>