<?php
$pageTitle = 'Đăng Ký - Cinema Booking';
require_once 'config/db.php';

$error = '';
$emailInput = '';
$fullNameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = trim($_POST['email'] ?? '');
    $fullNameInput = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $agreed = isset($_POST['agree_terms']);

    if (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
        $error = 'Vui lòng nhập địa chỉ email hợp lệ.';
    } elseif ($fullNameInput === '') {
        $error = 'Vui lòng nhập Họ Và Tên.';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Xác nhận lại mật khẩu không khớp.';
    } elseif (!$agreed) {
        $error = 'Vui lòng tích chọn cam kết tuân theo chính sách bảo mật và điều khoản sử dụng.';
    } else {
        $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmtCheck->execute([$emailInput]);

        if ($stmtCheck->fetch()) {
            $error = 'Email này đã tồn tại trong hệ thống.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmtIns = $pdo->prepare("
                INSERT INTO users (full_name, email, password, role)
                VALUES (?, ?, ?, 'user')
            ");
            $stmtIns->execute([$fullNameInput, $emailInput, $hashed]);

            header('Location: login.php?registered=1');
            exit;
        }
    }
}

require_once 'includes/header.php';
?>

<main class="auth-section">
    <div class="auth-card">
        <div class="auth-tabs">
            <a href="login.php" class="auth-tab">Đăng Nhập</a>
            <a href="register.php" class="auth-tab active">Đăng Ký</a>
        </div>

        <div class="auth-panel">
            <?php if ($error !== ''): ?>
                <div class="auth-alert error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php" novalidate>
                <div class="auth-group">
                    <label for="email" class="auth-label">Email</label>
                    <input type="email"
                           id="email"
                           name="email"
                           class="auth-input"
                           placeholder="email"
                           value="<?= htmlspecialchars($emailInput) ?>"
                           required>
                </div>

                <div class="auth-group">
                    <label for="full_name" class="auth-label">Họ Và Tên</label>
                    <input type="text"
                           id="full_name"
                           name="full_name"
                           class="auth-input"
                           placeholder="họ tên"
                           value="<?= htmlspecialchars($fullNameInput) ?>"
                           required>
                </div>

                <div class="auth-group">
                    <label for="password" class="auth-label">Mật Khẩu</label>
                    <input type="password"
                           id="password"
                           name="password"
                           class="auth-input"
                           placeholder="mật khẩu"
                           required>
                </div>

                <div class="auth-group">
                    <label for="confirm_password" class="auth-label">Xác Nhận Lại Mật Khẩu</label>
                    <input type="password"
                           id="confirm_password"
                           name="confirm_password"
                           class="auth-input"
                           placeholder="xác nhận lại mật khẩu"
                           required>
                </div>

                <label class="auth-checkbox">
                    <input type="checkbox" name="agree_terms" value="1" <?= isset($_POST['agree_terms']) ? 'checked' : '' ?>>
                    <span>Tôi cam kết tuân theo chính sách bảo mật và điều khoản sử dụng</span>
                </label>

                <div class="auth-btn-wrap">
                    <button type="submit" class="auth-submit">Đăng Ký</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>