<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Получаем текущие данные пользователя
$stmt = $pdo->prepare("SELECT avatar, balance FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$userData = $stmt->fetch();

// Статистика заказов
$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
$stmt->execute([$user_id]);
$totalOrders = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE user_id = ?");
$stmt->execute([$user_id]);
$totalSpent = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'completed'");
$stmt->execute([$user_id]);
$completedOrders = $stmt->fetchColumn();

// Обработка загрузки аватара
if (isset($_POST['upload_avatar'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        die('Недействительный CSRF токен');
    }

    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['avatar']['tmp_name']);
        finfo_close($finfo);
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mime, $allowed)) {
            $error = 'Допустимы только изображения (JPEG, PNG, GIF, WebP)';
        } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
            $error = 'Размер файла не должен превышать 2 МБ';
        } else {
            $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $filename = 'avatar_' . $user_id . '_' . uniqid() . '.' . $ext;
            $dest = UPLOAD_DIR . $filename;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                if ($userData['avatar'] && file_exists(UPLOAD_DIR . $userData['avatar'])) {
                    unlink(UPLOAD_DIR . $userData['avatar']);
                }
                $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->execute([$filename, $user_id]);
                $success = 'Аватар успешно обновлён';
                $_SESSION['avatar'] = $filename;
            } else {
                $error = 'Ошибка загрузки файла';
            }
        }
    }
}

// Обработка пополнения баланса
if (isset($_POST['add_balance'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        die('Недействительный CSRF токен');
    }

    $amount = (float)($_POST['amount'] ?? 0);
    if ($amount > 0) {
        $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
        $stmt->execute([$amount, $user_id]);
        $success = 'Баланс пополнен на ' . number_format($amount, 2) . ' руб.';
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $_SESSION['balance'] = $stmt->fetchColumn();
    } else {
        $error = 'Введите корректную сумму';
    }
}

// Получаем обновлённые данные
$stmt = $pdo->prepare("SELECT avatar, balance FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$userData = $stmt->fetch();
$_SESSION['avatar'] = $userData['avatar'];
$_SESSION['balance'] = $userData['balance'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Профиль</title>
    <link rel="stylesheet" href="/shop/assets/css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<main class="container">
    <h1>Профиль пользователя <?= htmlspecialchars($_SESSION['username']) ?></h1>

    <?php if ($error): ?>
        <p class="flash error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <?php if ($success): ?>
        <p class="flash success"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <div class="stats" style="margin-top: 30px;">
        <div class="stat-card">
            <h3>Всего заказов</h3>
            <p><?= $totalOrders ?></p>
        </div>
        <div class="stat-card">
            <h3>Выполнено заказов</h3>
            <p><?= $completedOrders ?></p>
        </div>
        <div class="stat-card">
            <h3>Суммарный выкуп</h3>
            <p><?= number_format($totalSpent, 2) ?> ₽</p>
        </div>
        <div class="stat-card">
            <h3>Текущий баланс</h3>
            <p><?= number_format($userData['balance'] ?? 0, 2) ?> ₽</p>
        </div>
    </div>

    <h2>Аватар</h2>
    <form method="post" enctype="multipart/form-data" class="profile-form">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="form-group">
            <?php if ($userData['avatar']): ?>
                <img src="/shop/assets/images/<?= $userData['avatar'] ?>" alt="Аватар" style="max-width: 150px; border-radius: 50%; margin-bottom: 10px;">
            <?php endif; ?>
            <div class="file-upload-wrapper">
                <input type="file" name="avatar" id="avatar" accept="image/*" class="file-upload-input">
                <label for="avatar" class="btn btn-secondary file-upload-label">Выбрать аватар</label>
                <span class="file-upload-filename" id="avatar-file-name">Файл не выбран</span>
            </div>
            <img id="avatar-preview" class="image-preview" src="#" alt="Предпросмотр аватара">
        </div>
        <button type="submit" name="upload_avatar" class="btn btn-primary">Загрузить аватар</button>
    </form>

    <h2>Баланс</h2>
    <p>Текущий баланс: <strong><?= number_format($userData['balance'] ?? 0, 2) ?> руб.</strong></p>
    <form method="post" class="profile-form">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="form-group">
            <label for="amount">Пополнить на сумму (руб.):</label>
            <input type="number" step="0.01" name="amount" id="amount" required>
        </div>
        <button type="submit" name="add_balance" class="btn btn-success">Пополнить</button>
    </form>
</main>
<?php include '../includes/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const avatarInput = document.getElementById('avatar');
        const avatarFileName = document.getElementById('avatar-file-name');
        const avatarPreview = document.getElementById('avatar-preview');

        if (avatarInput) {
            avatarInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    avatarFileName.textContent = this.files[0].name;
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        avatarPreview.src = e.target.result;
                        avatarPreview.classList.add('show');
                    };
                    reader.readAsDataURL(this.files[0]);
                } else {
                    avatarFileName.textContent = 'Файл не выбран';
                    avatarPreview.src = '#';
                    avatarPreview.classList.remove('show');
                }
            });
        }
    });
</script>
</body>
</html>