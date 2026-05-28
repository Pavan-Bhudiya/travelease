<?php 

require_once __DIR__ . '/../env/env.php';

loadEnv(__DIR__ . '/../env/.env');

$host = $_ENV['DB_HOST'];
$dbname = $_ENV['DB_NAME'];
$username = $_ENV['DB_USER'];
$password = $_ENV['DB_PASS'];


try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_PERSISTENT => true,           
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION wait_timeout=28800",
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}