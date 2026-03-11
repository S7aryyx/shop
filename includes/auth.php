<?php
function requireLogin() {
    if (!isLoggedIn()) {
        addFlashMessage('error', 'Необходимо войти в систему');
        redirect('/shop/login.php');
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        die('Доступ запрещён');
    }
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
?>