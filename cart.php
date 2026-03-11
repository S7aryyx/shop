<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

requireLogin();

$action = $_POST['action'] ?? '';
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
$csrf_token = $_POST['csrf_token'] ?? '';

if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
    die('Недействительный CSRF токен');
}

$user_id = $_SESSION['user_id'];

switch ($action) {
    case 'add':
        if ($product_id > 0 && $quantity > 0) {
            // Проверим наличие товара
            $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $stock = $stmt->fetchColumn();
            if ($stock >= $quantity) {
                $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)
                                       ON CONFLICT (user_id, product_id) DO UPDATE SET quantity = cart.quantity + ?");
                $stmt->execute([$user_id, $product_id, $quantity, $quantity]);
                addFlashMessage('success', 'Товар добавлен в корзину');
            } else {
                addFlashMessage('error', 'Недостаточно товара на складе');
            }
        }
        break;

    case 'update':
        // Обновление количества конкретной позиции
        foreach ($_POST['quantities'] as $cart_id => $qty) {
            $qty = (int)$qty;
            if ($qty <= 0) {
                $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                $stmt->execute([$cart_id, $user_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$qty, $cart_id, $user_id]);
            }
        }
        addFlashMessage('success', 'Корзина обновлена');
        break;

    case 'remove':
        $cart_id = isset($_POST['cart_id']) ? (int)$_POST['cart_id'] : (int)$_GET['cart_id'] ?? 0;
        if ($cart_id) {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $user_id]);
            addFlashMessage('success', 'Товар удалён из корзины');
        }
        break;

    default:
        // Неизвестное действие
        break;
}

$redirect = $_SERVER['HTTP_REFERER'] ?? '/shop/user/cart.php';
header("Location: $redirect");
exit;