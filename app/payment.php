<?php
$pageTitle = 'Chuyển khoản - Cinema';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/ticket_helper.php';
require_once __DIR__ . '/includes/customer_ticket.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
cleanupExpiredPendingBookings($pdo);
$code = is_string($_GET['code'] ?? null) ? trim($_GET['code']) : '';
$stmt = $pdo->prepare("
    SELECT b.ticket_code, b.total_amount, b.status,
           GREATEST(0, 600 - TIMESTAMPDIFF(SECOND, b.created_at, NOW())) AS seconds_left,
           m.title AS movie_title
    FROM bookings b
    LEFT JOIN showtimes st ON st.id = b.showtime_id
    LEFT JOIN movies m ON m.id = st.movie_id
    WHERE b.user_id = ? AND b.ticket_code = ? AND b.status IN ('pending', 'confirmed')
    LIMIT 1
");
$stmt->execute([(int)$_SESSION['user_id'], $code]);
$booking = $stmt->fetch();
if (($_GET['status'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['status' => $booking ? $booking['status'] : 'expired']);
    exit;
}
if ($booking && $booking['status'] === 'confirmed') {
    header('Location: ticket.php?code=' . rawurlencode($booking['ticket_code']));
    exit;
}
if (!$booking) {
    header('Location: my_tickets.php?tab=pending');
    exit;
}
$bank = getenv('VIETQR_BANK_BIN') ?: '';
$account = getenv('VIETQR_ACCOUNT_NO') ?: '';
$ready = ctype_digit($bank) && ctype_digit($account);
$amount = (int)$booking['total_amount'];
$qrUrl = $ready ? 'https://img.vietqr.io/image/' . $bank . '-' . $account .
    '-compact2.png?' . http_build_query(['amount' => $amount, 'addInfo' => $booking['ticket_code']]) : '';
require_once __DIR__ . '/includes/header.php';
?>
<main style="max-width:580px;margin:32px auto;padding:20px;background:white;border-radius:12px;color:#172033">
<h2>Chuyển khoản thanh toán</h2>
<p><?= ticketEscape($booking['movie_title'] ?: 'Cinema') ?></p>
<p>Số tiền <strong><?= number_format($amount, 0, ',', '.') ?> đ</strong></p>
<p>Nội dung chuyển khoản <strong><?= ticketEscape($booking['ticket_code']) ?></strong></p>
<?php if ($ready): ?>
<img src="<?= ticketEscape($qrUrl) ?>" alt="QR chuyển khoản VietQR" width="300" style="max-width:100%">
<p>Ngân hàng BIN <?= ticketEscape($bank) ?> · Tài khoản <?= ticketEscape($account) ?></p>
<?php else: ?><p>Chưa cấu hình tài khoản VietQR. Vui lòng liên hệ rạp.</p><?php endif; ?>
<p>Đơn còn <strong id="payment-time" data-seconds="<?= (int)$booking['seconds_left'] ?>"></strong>.</p>
<p>Vé chỉ hiển thị sau khi đơn được xác nhận. Trang này chưa tự đối soát tiền về.</p>
<a href="my_tickets.php?tab=pending">Quay lại</a>
</main>
<script>
(function () {
    const el = document.getElementById('payment-time');
    const end = Date.now() + Number(el.dataset.seconds) * 1000;
    function update() {
        const s = Math.max(0, Math.ceil((end - Date.now()) / 1000));
        el.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
        if (!s) location.href = 'my_tickets.php?tab=history';
    }
    update();
    setInterval(update, 1000);
    async function checkPayment() {
        const url = new URL(window.location.href);
        url.searchParams.set('status', '1');
        try {
            const response = await fetch(url, {cache: 'no-store'});
            const result = await response.json();
            if (result.status === 'confirmed') {
                window.location.href = 'ticket.php?code=' + encodeURIComponent(<?= json_encode($booking['ticket_code'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
            } else if (result.status === 'expired') {
                window.location.href = 'my_tickets.php?tab=history';
            }
        } catch (error) {
            // Thử lại ở lần kiểm tra tiếp theo.
        }
    }
    setInterval(checkPayment, 8000);
})();
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
