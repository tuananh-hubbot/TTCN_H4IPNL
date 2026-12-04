<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'sql212.infinityfree.com';
$port = '3306';
$dbname = 'if0_43613667_cinema_db';
$username = 'if0_43613667';
$password = 'NTD6MA5LwV1ZKI'; // Thay bằng mật khẩu vPanel thực tế

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("Lỗi kết nối CSDL: " . htmlspecialchars($e->getMessage()));
}