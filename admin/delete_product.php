<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // Логируем удаление
    $stmt = $pdo->prepare("INSERT INTO product_logs (admin_id, product_id, action, details) VALUES (?, ?, 'delete', ?)");
    $stmt->execute([$_SESSION['user_id'], $id, "ID товара: $id"]);

    // Удаляем товар
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);

    addFlashMessage('success', 'Товар удалён');
}

header('Location: /shop/admin/products.php');
exit;