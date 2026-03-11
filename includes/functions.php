<?php
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function redirect($url) {
    header("Location: $url");
    exit;
}

// Функция для проверки, авторизован ли пользователь
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Форматирует дату в русском формате: "19 февраля 2026г в 15:29"
 * @param string $dateString Дата в формате, который понимает DateTime
 * @return string
 */
function formatOrderDate($dateString) {
    $months = [
        1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля',
        5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа',
        9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря'
    ];

    $timestamp = strtotime($dateString);
    $day = date('j', $timestamp);
    $monthNum = date('n', $timestamp);
    $month = $months[$monthNum];
    $year = date('Y', $timestamp);
    $time = date('H:i', $timestamp);

    return "{$day} {$month} {$year}г в {$time}";
}
?>