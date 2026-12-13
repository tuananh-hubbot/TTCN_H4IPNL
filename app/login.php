<?php
$pageTitle = 'Đăng Nhập - Cinema Booking';
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function redirectByRole(string $role): void
{
    $normalized = strtolower(trim($role));
    if ($normalized === 'admin') {
        header('Location: admin/dashboard.php');
    } elseif ($normalized === 'staff') {
        header('Location: staff/index.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

if (!empty($_SESSION['user_id'])) {
    redirectByRole((string)($_SESSION['role'] ?? 'user'));
}

$error = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($emailInput, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Vui lòng nhập email hợp lệ và mật khẩu.';
    } else {
        $stmt = $pdo->prepare("SELECT id, full_name, password, role, is_verified FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$emailInput]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            if ((int)($user['is_verified'] ?? 0) !== 1) {
                $error = 'Tài khoản chưa được xác nhận qua email. Vui lòng kiểm tra hộp thư (kể cả mục Spam) để kích hoạt trước khi đăng nhập.';
            } else {
                $role = strtolower((string)($user['role'] ?? 'user'));
                if (!in_array($role, ['user', 'staff', 'admin'], true)) {
                    $role = 'user';
                }

                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $role;

                redirectByRole($role);
            }
        } else {
            $error = 'Email hoặc mật khẩu không chính xác.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<main class="auth-section">
    <div class="auth-card">
        <div class="auth-tabs">
            <a href="login.php" class="auth-tab active">Đăng Nhập</a>
            <a href="register.php" class="auth-tab">Đăng Ký</a>
        </div>

        <div class="auth-panel">
            <?php if ($error !== ''): ?>
                <div class="auth-alert error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['registered'])): ?>
                <div class="auth-alert success">Đăng ký thành công! Vui lòng kiểm tra email để xác nhận tài khoản trước khi đăng nhập.</div>
            <?php endif; ?>

            <form method="POST" action="login.php" novalidate>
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
                    <label for="password" class="auth-label">Mật Khẩu</label>
                    <input type="password"
                           id="password"
                           name="password"
                           class="auth-input"
                           placeholder="mật khẩu"
                           required>
                </div>

                <a href="register.php" class="auth-forgot">Quên mật khẩu?</a>

                <div class="auth-btn-wrap">
                    <button type="submit" class="auth-submit">Đăng Nhập</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>