<?php
require_once '../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$error = '';
$product = [
        'id' => 0,
        'name' => '',
        'description' => '',
        'price' => '',
        'stock' => '',
        'image_url' => ''
];

// Если передан ID на редактирование
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        $error = 'Товар не найден';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $product_id = (int)($_POST['product_id'] ?? 0);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        die('Недействительный CSRF токен');
    }

    if (empty($name) || $price <= 0) {
        $error = 'Название и корректная цена обязательны';
    } else {
        $image_url = $product['image_url'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['image']['tmp_name']);
            finfo_close($finfo);
            $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($mime, $allowed)) {
                $error = 'Допустимы только изображения (JPEG, PNG, GIF, WebP)';
            } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                $error = 'Размер файла не должен превышать 2 МБ';
            } else {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '.' . $ext;
                $dest = UPLOAD_DIR . $filename;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    if ($product['image_url'] && $product['image_url'] !== 'no-image.png' && file_exists(UPLOAD_DIR . $product['image_url'])) {
                        unlink(UPLOAD_DIR . $product['image_url']);
                    }
                    $image_url = $filename;
                } else {
                    $error = 'Ошибка загрузки изображения';
                }
            }
        }

        if (!$error) {
            if ($product_id > 0) {
                // Обновление
                $stmt = $pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, stock = ?, image_url = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$name, $description, $price, $stock, $image_url, $product_id]);
                $action = 'edit';
                $details = "ID товара: $product_id";
            } else {
                // Добавление
                $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?) RETURNING id");
                $stmt->execute([$name, $description, $price, $stock, $image_url]);
                $product_id = $stmt->fetchColumn();
                $action = 'add';
                $details = "Название: $name";
            }

            // Логирование действия администратора
            $log = $pdo->prepare("INSERT INTO product_logs (admin_id, product_id, action, details) VALUES (?, ?, ?, ?)");
            $log->execute([$_SESSION['user_id'], $product_id ?: null, $action, $details]);

            addFlashMessage('success', 'Товар успешно сохранён');
            header('Location: /shop/admin/products.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $product['id'] ? 'Редактирование' : 'Добавление' ?> товара</title>
    <link rel="stylesheet" href="/shop/assets/css/style.css">
</head>
<body>
<?php include '../includes/header.php'; ?>
<main class="container">
    <h1><?= $product['id'] ? 'Редактировать товар' : 'Добавить товар' ?></h1>

    <?php if ($error): ?>
        <p class="flash error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="product-form" id="productForm">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

        <div class="form-group">
            <label>Название товара:</label>
            <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required>
        </div>

        <div class="form-group">
            <label>Описание:</label>
            <textarea name="description" rows="5"><?= htmlspecialchars($product['description']) ?></textarea>
        </div>

        <div class="form-group">
            <label>Цена (руб.):</label>
            <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($product['price']) ?>" required>
        </div>

        <div class="form-group">
            <label>Количество на складе:</label>
            <input type="number" name="stock" value="<?= htmlspecialchars($product['stock']) ?>" required>
        </div>

        <div class="form-group">
            <label>Изображение:</label>
            <?php if ($product['image_url']): ?>
                <p>Текущее: <img src="/shop/assets/images/<?= htmlspecialchars($product['image_url']) ?>" width="100"></p>
            <?php endif; ?>
            <div class="file-upload-wrapper">
                <input type="file" name="image" id="image" accept="image/*" class="file-upload-input">
                <label for="image" class="btn btn-secondary file-upload-label">Выбрать файл</label>
                <span class="file-upload-filename" id="file-name">Файл не выбран</span>
            </div>
            <img id="image-preview" class="image-preview" src="#" alt="Предпросмотр">
        </div>

        <button type="submit" class="btn btn-primary">Сохранить товар</button>
        <a href="/shop/admin/products.php" class="btn btn-secondary">Отмена</a>
    </form>
</main>
<?php include '../includes/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('image');
        const fileNameSpan = document.getElementById('file-name');
        const preview = document.getElementById('image-preview');

        if (fileInput) {
            fileInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    fileNameSpan.textContent = this.files[0].name;
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.src = e.target.result;
                        preview.classList.add('show');
                    };
                    reader.readAsDataURL(this.files[0]);
                } else {
                    fileNameSpan.textContent = 'Файл не выбран';
                    preview.src = '#';
                    preview.classList.remove('show');
                }
            });
        }
    });
</script>
</body>
</html>