<?php
/*
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dockerHost = getenv('DB_HOST');
if ($dockerHost !== false && $dockerHost !== '') {
    $host = $dockerHost;
    $port = getenv('DB_PORT') ?: '3306';
    $dbname = getenv('DB_NAME') ?: 'if0_43657132_cinema_db';
    $username = getenv('DB_USER') ?: 'cinema';
    $password = getenv('DB_PASSWORD') ?: '';
} else {
    $configPath = getenv('HOSTING_DB_CONFIG') ?: dirname(__DIR__, 2) . '/secrets/hosting-db.php';
    if (!is_file($configPath)) {
        error_log('Hosting DB config file is missing.');
        http_response_code(500);
        die('Thiếu file cấu hình cơ sở dữ liệu của hosting.');
    }
    $dbConfig = require $configPath;
    $host = $dbConfig['host'];
    $port = $dbConfig['port'] ?? '3306';
    $dbname = $dbConfig['dbname'];
    $username = $dbConfig['username'];
    $password = $dbConfig['password'];
}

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
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra cấu hình.');
}
*/


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'sql307.infinityfree.com';
$port = '3306';
$dbname = 'if0_43657132_cinema_db';
$username = 'if0_43657132';
$password = 'Xr1D3MetQmwj'; // Thay bằng mật khẩu vPanel thực tế

if (getenv('DB_HOST')) {
    $host = getenv('DB_HOST');
    $port = getenv('DB_PORT') ?: '3306';
    $dbname = getenv('DB_NAME') ?: $dbname;
    $username = getenv('DB_USER') ?: $username;
    $password = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : $password;
}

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
