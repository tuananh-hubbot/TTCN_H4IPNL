<?php
$pageTitle = 'Xác Nhận Tài Khoản - Cinema Booking';
require_once __DIR__ . '/config/db.php';

$token = trim($_GET['token'] ?? '');
$status = 'error';
$message = 'Liên kết xác nhận không hợp lệ.';

if ($token !== '' && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = $pdo->prepare("
        SELECT id, is_verified, verify_expires_at
        FROM users
        WHERE verify_token = ?
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        $message = 'Liên kết xác nhận không tồn tại hoặc đã được sử dụng.';
    } elseif ((int)$user['is_verified'] === 1) {
        $status = 'success';
        $message = 'Tài khoản của bạn đã được xác nhận trước đó. Bạn có thể đăng nhập ngay.';
    } elseif (!empty($user['verify_expires_at']) && strtotime($user['verify_expires_at']) < time()) {
        $message = 'Liên kết xác nhận đã hết hạn sau 24 giờ.';
    } else {
        $update = $pdo->prepare("
            UPDATE users
            SET is_verified = 1, verify_token = NULL, verify_expires_at = NULL
            WHERE id = ?
        ");
        $update->execute([(int)$user['id']]);

        $status = 'success';
        $message = 'Xác nhận tài khoản thành công! Bây giờ bạn có thể đăng nhập để đặt vé.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<main class="auth-section">
    <div class="auth-card">
        <div class="auth-tabs">
            <a href="login.php" class="auth-tab">Đăng Nhập</a>
            <a href="register.php" class="auth-tab">Đăng Ký</a>
        </div>

        <div class="auth-panel">
            <div class="auth-alert <?= $status === 'success' ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>

            <div class="auth-btn-wrap">
                <a href="login.php" class="auth-submit" style="display:inline-block;text-decoration:none;text-align:center;">
                    Đi tới Đăng Nhập
                </a>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
