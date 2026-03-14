<?php
// Простое подключение к MySQL через PDO

$dbHost = 'localhost';
$dbName = 'blog_db';
$dbUser = 'root';
$dbPass = '';

$dsn = "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Ошибка подключения к БД: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

session_start();

