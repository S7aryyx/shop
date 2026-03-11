<?php
require 'includes/db.php';
echo "Подключение к БД успешно! | ";
$stmt = $pdo->query("SELECT 1");
var_dump($stmt->fetch());