<?php
session_start();

// Генерация CSRF-токена, если его нет
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Сохраняем flash-сообщения для вывода после редиректа
if (!isset($_SESSION['flash_messages'])) {
    $_SESSION['flash_messages'] = [];
}

function addFlashMessage($type, $text) {
    $_SESSION['flash_messages'][] = ['type' => $type, 'text' => $text];
}

function displayFlashMessages() {
    if (!empty($_SESSION['flash_messages'])) {
        foreach ($_SESSION['flash_messages'] as $msg) {
            echo "<div class='flash {$msg['type']}'>" . htmlspecialchars($msg['text']) . "</div>";
        }
        $_SESSION['flash_messages'] = [];
    }
}
?>