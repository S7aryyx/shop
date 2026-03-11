<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

// Подгружаем аватар и баланс в сессию, если их нет
if (isLoggedIn() && (!isset($_SESSION['avatar']) || !isset($_SESSION['balance']))) {
    require_once __DIR__ . '/db.php';
    $stmt = $pdo->prepare("SELECT avatar, balance FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $data = $stmt->fetch();
    $_SESSION['avatar'] = $data['avatar'] ?? null;
    $_SESSION['balance'] = $data['balance'] ?? 0;
}
?>
<header class="site-header">
    <div class="container header-container">
        <a href="/shop/" class="logo">Спокойные Орешки</a>
        <button class="burger" aria-label="Меню">
            <span></span><span></span><span></span>
        </button>
        <nav class="main-nav">
            <ul class="nav-links">
                <li><a href="/shop/">Главная</a></li>
                <?php if (isLoggedIn()): ?>
                    <li><a href="/shop/user/cart.php">Корзина</a></li>
                    <li><a href="/shop/user/wishlist.php">Избранное</a></li>
                    <li><a href="/shop/user/orders.php">Заказы</a></li>
                    <li class="user-menu">
                        <a href="/shop/user/profile.php" class="user-link">
                            <?php if (!empty($_SESSION['avatar'])): ?>
                                <img src="/shop/assets/images/<?= $_SESSION['avatar'] ?>" alt="Avatar" class="avatar">
                            <?php else: ?>
                                <div class="avatar-placeholder"><?= strtoupper(mb_substr($_SESSION['username'], 0, 1)) ?></div>
                            <?php endif; ?>
                            <span class="username"><?= htmlspecialchars($_SESSION['username']) ?></span>
                            <span class="balance"><?= number_format($_SESSION['balance'] ?? 0, 2) ?> ₽</span>
                        </a>
                    </li>
                    <?php if (isAdmin()): ?>
                        <li><a href="/shop/admin/index.php">Админка</a></li>
                    <?php endif; ?>
                <?php else: ?>
                    <li><a href="/shop/login.php">Вход</a></li>
                    <li><a href="/shop/register.php">Регистрация</a></li>
                <?php endif; ?>

                <!-- Переключатель тем (виден всем) -->
                <li class="theme-selector">
                    <select id="theme-select" class="theme-select">
                        <option value="default">Light (Classic)</option>
                        <option value="dark">Darcula</option>
                        <option value="forest">Oceanic</option>
                        <option value="ocean">Deep Ocean</option>
                        <option value="sunset">Solarized Dark</option>
                        <option value="minimal">Arctic Light</option>
                        <option value="vintage">Solarized Light</option>
                        <option value="tech">High Contrast</option>
                        <option value="night">Material Dark</option>
                    </select>
                </li>

                <?php if (isLoggedIn()): ?>
                    <li><a href="/shop/logout.php">Выйти</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>
<div class="container flash-container">
    <?php displayFlashMessages(); ?>
</div>