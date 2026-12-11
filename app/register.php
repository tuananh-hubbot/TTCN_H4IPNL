<?php
$pageTitle = 'Đăng Ký - Cinema Booking';
require_once __DIR__ . '/config/db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/libs/PHPMailer/src/SMTP.php';

$error = '';
$success = '';
$emailInput = '';
$fullNameInput = '';

function sendVerificationEmail(string $toEmail, string $toName, string $verifyUrl): array
{
    $mailConfig = require __DIR__ . '/config/mail.php';
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $mailConfig['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $mailConfig['username'];
        $mail->Password   = $mailConfig['password'];
        $mail->Port       = (int)$mailConfig['port'];
        $mail->CharSet    = 'UTF-8';

        if (($mailConfig['encryption'] ?? 'tls') === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
        $mail->addAddress($toEmail, $toName);

        $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
        $safeUrl  = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');

        $mail->isHTML(true);
        $mail->Subject = 'Xác nhận tài khoản - Cinema Booking';
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; line-height: 1.6; color: #222;'>
                <h2>Xác nhận tài khoản Cinema Booking</h2>
                <p>Xin chào <strong>{$safeName}</strong>,</p>
                <p>Cảm ơn bạn đã đăng ký tài khoản. Vui lòng bấm vào nút dưới đây để kích hoạt tài khoản (liên kết có hiệu lực trong 24 giờ):</p>
                <p style='margin: 24px 0;'>
                    <a href='{$safeUrl}' style='background:#1d4ed8;color:#fff;padding:12px 20px;text-decoration:none;border-radius:4px;display:inline-block;'>
                        Xác nhận tài khoản
                    </a>
                </p>
                <p>Hoặc sao chép liên kết này vào trình duyệt:<br>
                <a href='{$safeUrl}'>{$safeUrl}</a></p>
                <p style='font-size:12px;color:#666;'>Nếu bạn không thực hiện đăng ký này, vui lòng bỏ qua email.</p>
            </div>
        ";
        $mail->AltBody = "Xin chào {$toName},\n\n"
                       . "Vui lòng mở liên kết sau để xác nhận tài khoản (hiệu lực 24 giờ):\n"
                       . "{$verifyUrl}\n\n"
                       . "Nếu bạn không đăng ký tài khoản này, hãy bỏ qua email.";

        $mail->send();
        return ['ok' => true, 'error' => ''];
    } catch (Exception $e) {
        error_log('PHPMailer Error: ' . $mail->ErrorInfo);
        return ['ok' => false, 'error' => $mail->ErrorInfo];
    }
}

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
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', time() + 86400);

            $stmtIns = $pdo->prepare("
                INSERT INTO users (full_name, email, password, role, is_verified, verify_token, verify_expires_at)
                VALUES (?, ?, ?, 'user', 0, ?, ?)
            ");
            $stmtIns->execute([$fullNameInput, $emailInput, $hashed, $token, $expiresAt]);

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
            $verifyUrl = "{$scheme}://{$host}{$basePath}/verify.php?token=" . urlencode($token);

            $mailResult = sendVerificationEmail($emailInput, $fullNameInput, $verifyUrl);

            if ($mailResult['ok']) {
                $success = 'Đăng ký thành công! Link xác nhận đã được gửi tới email <strong>'
                         . htmlspecialchars($emailInput)
                         . '</strong>. Vui lòng kiểm tra hộp thư (cả mục Spam/Quảng cáo) và bấm vào link để kích hoạt tài khoản.';
            } else {
                $success = 'Tài khoản đã được tạo nhưng gửi email qua SMTP chưa thành công ('
                         . htmlspecialchars($mailResult['error'])
                         . '). Bạn có thể kiểm tra lại cấu hình <code>config/mail.php</code> hoặc dùng tạm link test: '
                         . '<a href="' . htmlspecialchars($verifyUrl) . '">' . htmlspecialchars($verifyUrl) . '</a>';
            }

            $emailInput = '';
            $fullNameInput = '';
            $_POST = [];
        }
    }
}

require_once __DIR__ . '/includes/header.php';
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

            <?php if ($success !== ''): ?>
                <div class="auth-alert success"><?= $success ?></div>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
