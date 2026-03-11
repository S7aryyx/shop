<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

requireLogin();

$action = $_POST['action'] ?? '';
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$csrf_token = $_POST['csrf_token'] ?? '';

if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
    die('Недействительный CSRF токен');
}

$user_id = $_SESSION['user_id'];

if ($product_id > 0) {
    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?) ON CONFLICT DO NOTHING");
        $stmt->execute([$user_id, $product_id]);
        addFlashMessage('success', 'Товар добавлен в избранное');
    } elseif ($action === 'remove') {
        $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        addFlashMessage('success', 'Товар удалён из избранного');
    }
}

$redirect = $_SERVER['HTTP_REFERER'] ?? '/shop/user/wishlist.php';
header("Location: $redirect");
exit;