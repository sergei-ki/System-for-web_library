<?php
$host = 'MySQL-8.0';
$db   = 'library_db';  // Имя твоей базы
$user = 'root';
$pass = '';  // Пустой в OpenServer
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    echo "Успешно подключено";
} catch (\PDOException $e) {
    die("Ошибка подключения: " . $e->getMessage());
}
