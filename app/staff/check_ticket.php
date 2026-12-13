<?php
$pageTitle = 'Soát Vé - Nhân Viên';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/ticket_helper.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$role = strtolower((string)($_SESSION['role'] ?? $_SESSION['user_role'] ?? ''));
if (!in_array($role, ['staff', 'admin'], true)) {
    http_response_code(403);
    die('Bạn không có quyền truy cập chức năng soát vé.');
}

$message = '';
$error = '';
$ticketCodeInput = strtoupper(trim($_REQUEST['ticket_code'] ?? ''));
$ticketInfo = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'lookup';
    if ($action === 'checkin') {
        $res = checkInPaidTicket($pdo, $ticketCodeInput);
        if ($res['ok']) {
            $message = $res['msg'];
        } else {
            $error = $res['msg'];
        }
        $ticketInfo = findBookingByTicketCode($pdo, $ticketCodeInput);
    } else {
        $ticketInfo = findBookingByTicketCode($pdo, $ticketCodeInput);
        if (!$ticketInfo && $ticketCodeInput !== '') {
            $error = 'Không tìm thấy vé với mã: ' . $ticketCodeInput;
        }
    }
} elseif ($ticketCodeInput !== '') {
    $ticketInfo = findBookingByTicketCode($pdo, $ticketCodeInput);
}


?>

<style>
    .scan-wrap { max-width: 760px; margin: 32px auto; padding: 0 16px; }
    .card-box { background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 18px; margin-bottom: 18px; }
    .form-row { display: flex; gap: 8px; flex-wrap: wrap; }
    .code-input { flex: 1 1 240px; padding: 10px 12px; border: 1px solid #9ca3af; border-radius: 6px; font-size: 15px; text-transform: uppercase; }
    .btn-blue { padding: 10px 16px; border: none; border-radius: 6px; background: #2563eb; color: #fff; font-weight: 600; cursor: pointer; }
    .btn-green { padding: 10px 18px; border: none; border-radius: 6px; background: #16a34a; color: #fff; font-weight: 600; cursor: pointer; }
    .btn-light { padding: 8px 14px; border: 1px solid #6b7280; border-radius: 6px; background: #fff; color: #374151; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; }
    .alert-box { padding: 12px; border-radius: 6px; margin-bottom: 16px; }
    .alert-ok { background: #dcfce7; color: #166534; }
    .alert-err { background: #fee2e2; color: #991b1b; }
    #qr-reader { width: 100%; max-width: 360px; margin-top: 12px; display: none; }
</style>

<main class="scan-wrap">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;">
        <h2 style="margin: 0;">Soát Vé Bằng Mã QR / Mã Vé</h2>
        <a href="index.php" class="btn-light">← Trang nhân viên</a>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert-box alert-ok"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert-box alert-err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card-box">
        <form method="POST" action="check_ticket.php" id="scanForm">
            <label for="ticketCodeInput" style="display: block; font-weight: 600; margin-bottom: 6px;">
                Mã vé (nhập tay, máy quét USB hoặc camera QR)
            </label>
            <div class="form-row">
                <input
                    type="text"
                    id="ticketCodeInput"
                    name="ticket_code"
                    class="code-input"
                    value="<?= htmlspecialchars($ticketCodeInput) ?>"
                    placeholder="Nhập hoặc quét mã vé..."
                    autofocus
                >
                <button type="submit" name="action" value="lookup" class="btn-blue">Kiểm tra</button>
                <button type="button" id="toggleCamBtn" class="btn-light">Quét Camera</button>
            </div>
        </form>
        <div id="qr-reader"></div>
    </div>

    <?php if ($ticketInfo): ?>
        <?php
            $isConfirmed = ($ticketInfo['status'] === 'confirmed');
            $isChecked = !empty($ticketInfo['checked_in_at']);
            $seatStr = implode(', ', $ticketInfo['seats_list'] ?? []);
        ?>
        <div class="card-box">
            <h3 style="margin: 0 0 10px;">Mã vé: <code><?= htmlspecialchars($ticketInfo['ticket_code']) ?></code></h3>
            <div><strong>Khách hàng:</strong> <?= htmlspecialchars($ticketInfo['customer_name']) ?> (<?= htmlspecialchars($ticketInfo['customer_email']) ?>)</div>
            <div><strong>Phim:</strong> <?= htmlspecialchars($ticketInfo['movie_title']) ?></div>
            <div><strong>Phòng / Suất:</strong> <?= htmlspecialchars($ticketInfo['room_name']) ?> — <?= htmlspecialchars($ticketInfo['show_date']) ?> <?= htmlspecialchars(substr($ticketInfo['start_time'], 0, 5)) ?></div>
            <div><strong>Ghế:</strong> <strong><?= htmlspecialchars($seatStr) ?></strong></div>
            <div><strong>Tổng tiền:</strong> <?= number_format((float)$ticketInfo['total_amount'], 0, ',', '.') ?> đ</div>
            <div><strong>Trạng thái đơn:</strong> <?= htmlspecialchars($ticketInfo['status']) ?></div>
            <div>
                <strong>Tình trạng soát vé:</strong>
                <?php if ($isChecked): ?>
                    <span style="color: #16a34a; font-weight: 600;">Đã soát (<?= htmlspecialchars($ticketInfo['checked_in_at']) ?>)</span>
                <?php else: ?>
                    <span style="color: #b45309; font-weight: 600;">Chưa soát</span>
                <?php endif; ?>
            </div>

            <?php if ($isConfirmed && !$isChecked): ?>
                <form method="POST" action="check_ticket.php" style="margin-top: 14px;">
                    <input type="hidden" name="ticket_code" value="<?= htmlspecialchars($ticketInfo['ticket_code']) ?>">
                    <button type="submit" name="action" value="checkin" class="btn-green">
                        Xác nhận soát vé
                    </button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<script src="https://unpkg.com/html5-qrcode"></script>
<script>
(function () {
    const toggleBtn = document.getElementById('toggleCamBtn');
    const readerEl = document.getElementById('qr-reader');
    const inputEl = document.getElementById('ticketCodeInput');
    const formEl = document.getElementById('scanForm');
    let scanner = null;
    let running = false;

    if (!toggleBtn || typeof Html5Qrcode === 'undefined') return;

    toggleBtn.addEventListener('click', function () {
        if (!running) {
            readerEl.style.display = 'block';
            scanner = new Html5Qrcode('qr-reader');
            scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                function (decodedText) {
                    inputEl.value = decodedText.trim();
                    scanner.stop().catch(function () {});
                    running = false;
                    formEl.submit();
                },
                function () {}
            ).then(function () {
                running = true;
                toggleBtn.textContent = 'Tắt Camera';
            }).catch(function () {
                alert('Không mở được camera. Bạn vẫn có thể nhập hoặc quét mã vé trực tiếp.');
            });
        } else if (scanner) {
            scanner.stop().then(function () {
                readerEl.style.display = 'none';
                running = false;
                toggleBtn.textContent = 'Quét Camera';
            }).catch(function () {});
        }
    });
})();
</script>

