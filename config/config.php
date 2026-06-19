<?php
$host     = 'localhost';
$dbname   = 'chatapp_db';
$username = 'root';
$password = '';          

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die(json_encode(['success' => false, 'message' => 'DB connection failed']));
}
?>