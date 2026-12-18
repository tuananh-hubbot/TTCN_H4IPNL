<?php
$pageTitle = 'Vé của tôi - Cinema Booking';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/ticket_helper.php';
require_once __DIR__ . '/includes/customer_ticket.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$userId = (int)$_SESSION['user_id'];
cleanupExpiredPendingBookings($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_pending') {
    if (cancelPendingBooking($pdo, (int)($_POST['booking_id'] ?? 0), $userId)) {
        header('Location: my_tickets.php?tab=history&cancelled=1');
        exit;
    }
    header('Location: my_tickets.php?tab=pending&cancel_error=1');
    exit;
}
$tab = $_GET['tab'] ?? (isset($_GET['created']) ? 'pending' : 'tickets');
if (!in_array($tab, ['pending', 'tickets', 'history'], true)) {
    $tab = 'tickets';
}
$stmt = $pdo->prepare("
    SELECT b.id, b.ticket_code, b.total_amount, b.status, b.created_at,
           GREATEST(0, 600 - TIMESTAMPDIFF(SECOND, b.created_at, NOW())) AS seconds_left,
           m.title AS movie_title, r.name AS room_name, st.show_date, st.start_time
    FROM bookings b
    LEFT JOIN showtimes st ON st.id = b.showtime_id
    LEFT JOIN movies m ON m.id = st.movie_id
    LEFT JOIN rooms r ON r.id = st.room_id
    WHERE b.user_id = ?
    ORDER BY b.id DESC
");
$stmt->execute([$userId]);
$bookings = $stmt->fetchAll();
$seats = [];
if ($bookings) {
    $ids = array_map(fn($b) => (int)$b['id'], $bookings);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("
        SELECT bd.booking_id, s.seat_row, s.seat_number
        FROM booking_details bd LEFT JOIN seats s ON s.id = bd.seat_id
        WHERE bd.booking_id IN ($marks) ORDER BY s.seat_row, s.seat_number
    ");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $seat) {
        if ($seat['seat_row'] !== null && $seat['seat_number'] !== null) {
            $seats[(int)$seat['booking_id']][] = $seat['seat_row'] . $seat['seat_number'];
        }
    }
}
$history = [];
if ($tab === 'history') {
    $stmt = $pdo->prepare("SELECT * FROM booking_history WHERE user_id = ? ORDER BY archived_at DESC, id DESC");
    $stmt->execute([$userId]);
    $history = $stmt->fetchAll();
}
$notices = [
    'sent' => 'Đã gửi email vé.',
    'recent' => 'Vé vừa được gửi. Vui lòng chờ một phút trước khi gửi lại.',
    'error' => 'Chưa gửi được email. Vui lòng kiểm tra cấu hình SMTP và thư viện PDF.'
];
require_once __DIR__ . '/includes/header.php';
?>
<style>
.customer-tickets {max-width:900px;margin:32px auto;padding:0 16px;color:#172033}
.ticket-tabs,.ticket-actions {display:flex;gap:8px;flex-wrap:wrap;margin:14px 0}
.ticket-tabs a,.ticket-actions a,.ticket-actions button {display:inline-block;padding:9px 13px;border:1px solid #cbd5e1;border-radius:7px;background:white;color:#1e293b;text-decoration:none;cursor:pointer;font:inherit}
.ticket-tabs a[aria-current="page"],.ticket-actions .primary {background:#1d4ed8;color:white;border-color:#1d4ed8}
.customer-card {display:flex;justify-content:space-between;gap:18px;background:white;border:1px solid #cbd5e1;border-radius:12px;padding:20px;margin:14px 0}
.customer-card h3 {margin:0 0 10px}
.customer-card p {margin:6px 0}
.customer-card .qr {min-width:145px;text-align:center;border-left:1px dashed #cbd5e1;padding-left:18px}
.customer-card .qr img {width:136px;height:136px}
.ticket-note {padding:10px;background:#e0f2fe;border-radius:7px}
@media(max-width:600px){.customer-card{flex-direction:column}.customer-card .qr{border-left:0;border-top:1px dashed #cbd5e1;padding:12px 0 0}}
.tickets-container { max-width: 820px; margin: 32px auto; padding: 0 16px; }
.ticket-item {
    background: #fff;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    padding: 18px;
    margin-bottom: 16px;
    display: flex;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}
.ticket-info { flex: 1 1 360px; }
.ticket-qr-col {
    min-width: 170px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border-left: 1px dashed #d1d5db;
    padding-left: 18px;
}
.badge-pending {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 4px;
    background: #fef3c7;
    color: #92400e;
    font-size: 13px;
    font-weight: 600;
}
.badge-confirmed {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 4px;
    background: #dcfce7;
    color: #166534;
    font-size: 13px;
    font-weight: 600;
}
.pending-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
}
.btn-fake-pay {
    padding: 9px 16px;
    border: none;
    border-radius: 6px;
    background: #16a34a;
    color: #fff;
    font-weight: 600;
    cursor: pointer;
}
.btn-cancel-ticket {
    padding: 9px 14px;
    border: 1px solid #dc2626;
    border-radius: 6px;
    background: #fff;
    color: #dc2626;
    font-weight: 600;
    cursor: pointer;
}
.btn-cancel-ticket:hover {
    background: #fee2e2;
}
.notice-msg { padding: 12px; border-radius: 6px; margin-bottom: 16px; }
.notice-ok { background: #dcfce7; color: #166534; }
.notice-err { background: #fee2e2; color: #991b1b; }
.site-wrapper {
max-width: 1140px;
margin: 0 auto;
background: var(--bg-page);
color: black;
box-shadow: 0 0 30px rgba(0, 0, 0, 0.45);
overflow-x: hidden;
}
</style>
<main class="customer-tickets">
<h2>Vé của tôi</h2>
<nav class="ticket-tabs" aria-label="Trạng thái vé">
<?php foreach (['pending' => 'Chờ thanh toán', 'tickets' => 'Vé của tôi', 'history' => 'Lịch sử'] as $key => $label): ?>
<a href="?tab=<?= $key ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
<?php endforeach; ?>
</nav>
<?php if (isset($_GET['created'])): ?><p class="ticket-note">Đã giữ ghế trong 10 phút.</p><?php endif; ?>
<?php if (isset($_GET['cancelled'])): ?><p class="ticket-note">Đã hủy đơn và nhả ghế.</p><?php endif; ?>
<?php if (isset($_GET['cancel_error'])): ?><p class="ticket-note">Không thể hủy đơn. Đơn có thể đã hết hạn.</p><?php endif; ?>
<?php if (is_string($_GET['mail'] ?? null) && isset($notices[$_GET['mail']])): ?>
<p class="ticket-note"><?= ticketEscape($notices[$_GET['mail']]) ?></p>
<?php endif; ?>
<?php $shown = 0; foreach ($bookings as $b):
    $id = (int)$b['id'];
    if (($tab === 'pending' && $b['status'] !== 'pending') ||
        ($tab === 'tickets' && $b['status'] !== 'confirmed') ||
        ($tab === 'history' && $b['status'] !== 'cancelled')) continue;
    $shown++;
?>
<article class="customer-card">
<div>
<h3><?= ticketEscape($b['movie_title'] ?: 'Chưa có tên phim') ?></h3>
<p><strong>Mã đơn</strong> <?= ticketEscape($b['ticket_code'] ?: 'Chưa có mã') ?></p>
<p><strong>Phòng</strong> <?= ticketEscape($b['room_name'] ?: 'Chưa có thông tin') ?></p>
<p><strong>Suất</strong> <?= ticketEscape($b['show_date'] ?: '—') ?> <?= ticketEscape(substr((string)($b['start_time'] ?? ''), 0, 5)) ?></p>
<p><strong>Ghế</strong> <?= ticketEscape(implode(', ', $seats[$id] ?? []) ?: 'Chưa có thông tin') ?></p>
<p><strong>Tổng tiền</strong> <?= number_format((float)$b['total_amount'], 0, ',', '.') ?> đ</p>
<?php if ($tab === 'pending'): ?>
<p>Còn lại <strong class="pending-timer" data-sec="<?= (int)$b['seconds_left'] ?>"><?= sprintf('%02d:%02d', intdiv((int)$b['seconds_left'], 60), (int)$b['seconds_left'] % 60) ?></strong></p>
<div class="ticket-actions">
<?php if (!empty($b['ticket_code'])): ?><a class="primary" href="payment.php?code=<?= rawurlencode($b['ticket_code']) ?>">Thanh toán ngay</a><?php endif; ?>
<form method="post"><input type="hidden" name="booking_id" value="<?= $id ?>">
<button name="action" value="cancel_pending" onclick="return confirm('Hủy đơn và nhả ghế?')">Hủy đơn</button></form>
</div>
<?php elseif ($tab === 'tickets' && !empty($b['ticket_code'])): ?>
<div class="ticket-actions">
<a class="primary" href="ticket.php?code=<?= rawurlencode($b['ticket_code']) ?>">Xem / In vé</a>
<a href="ticket.php?format=pdf&amp;code=<?= rawurlencode($b['ticket_code']) ?>">Tải PDF</a>
<form method="post" action="send_ticket.php"><input type="hidden" name="code" value="<?= ticketEscape($b['ticket_code']) ?>"><button>Gửi lại email</button></form>
</div>
<?php elseif ($tab === 'history'): ?><p>Đã hủy</p><?php endif; ?>
</div>
<?php if ($tab === 'tickets' && !empty($b['ticket_code'])): ?>
<div class="qr">
<?php try { $qr = ticketQrData($b['ticket_code']); ?>
<img src="<?= ticketEscape($qr) ?>" alt="Mã QR vé">
<?php } catch (Throwable $e) { ?><p>Chưa tạo được QR. Vui lòng kiểm tra thư viện.</p><?php } ?>
<p>QR vé</p>
</div>
<?php endif; ?>
</article>
<?php endforeach; ?>
<?php if ($tab === 'history'): foreach ($history as $item): $shown++; ?>
<article class="customer-card"><div>
<h3><?= ticketEscape($item['movie_title'] ?: 'Chưa có tên phim') ?></h3>
<p><?= ticketEscape($item['ticket_code'] ?: 'Chưa có mã') ?> · <?= $item['reason'] === 'expired' ? 'Hết hạn' : 'Đã hủy' ?></p>
<p><?= ticketEscape($item['room_name'] ?: '—') ?> · <?= ticketEscape($item['show_date'] ?: '—') ?> <?= ticketEscape($item['start_time'] ?: '') ?></p>
<p><?= number_format((float)$item['total_amount'], 0, ',', '.') ?> đ</p>
</div></article>
<?php endforeach; endif; ?>
<?php if (!$shown): ?><p>Chưa có đơn hoặc vé trong mục này. <a href="index.php">Xem phim</a></p><?php endif; ?>
</main>
<script>
document.querySelectorAll('.pending-timer').forEach(function (el) {
    const deadline = Date.now() + Number(el.dataset.sec) * 1000;
    const update = function () {
        const left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        el.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
        if (!left) location.reload();
    };
    setInterval(update, 1000);
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
