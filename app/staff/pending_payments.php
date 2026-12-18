<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/ticket_helper.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
$role = strtolower((string)($_SESSION['role'] ?? $_SESSION['user_role'] ?? ''));
if (!in_array($role, ['staff', 'admin'], true)) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập trang này.');
}
cleanupExpiredPendingBookings($pdo);
$pending = $pdo->query("
    SELECT b.id, b.ticket_code, b.total_amount, b.created_at,
           GREATEST(0, 600 - TIMESTAMPDIFF(SECOND, b.created_at, NOW())) AS seconds_left,
           u.full_name, m.title AS movie_title, r.name AS room_name, st.show_date, st.start_time
    FROM bookings b
    LEFT JOIN users u ON u.id = b.user_id
    LEFT JOIN showtimes st ON st.id = b.showtime_id
    LEFT JOIN movies m ON m.id = st.movie_id
    LEFT JOIN rooms r ON r.id = st.room_id
    WHERE b.status = 'pending'
    ORDER BY b.created_at ASC
")->fetchAll();
$recent = $pdo->query("
    SELECT b.ticket_code, b.total_amount, b.confirmed_at, u.full_name AS staff_name
    FROM bookings b LEFT JOIN users u ON u.id = b.confirmed_by
    WHERE b.confirmed_at IS NOT NULL
    ORDER BY b.confirmed_at DESC LIMIT 20
")->fetchAll();
function paymentListText($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đối soát thanh toán</title>
<style>
body{font-family:Arial,sans-serif;background:#f1f5f9;color:#172033;margin:0;padding:24px}
main{max-width:1050px;margin:auto} section{background:white;padding:18px;border-radius:10px;margin:16px 0;overflow:auto}
table{border-collapse:collapse;width:100%;font-size:14px}th,td{padding:10px;text-align:left;border-bottom:1px solid #cbd5e1}
a{color:#1d4ed8} .notice{background:#e0f2fe;padding:12px;border-radius:8px}
</style>
</head>
<body><main>
<a href="index.php">Về khu vực nhân viên</a>
<h1>Đối soát thanh toán</h1>
<p class="notice">Kiểm tra tiền thực nhận và nội dung chuyển khoản trước khi xác nhận đơn.</p>
<?php if (isset($_GET['confirmed'])): ?><p class="notice">Đã xác nhận thanh toán.</p><?php endif; ?>
<?php if (($_GET['mail'] ?? '') === 'sent'): ?><p class="notice">Đã gửi email vé cho khách.</p>
<?php elseif (($_GET['mail'] ?? '') === 'error'): ?><p class="notice">Đơn đã xác nhận nhưng email chưa gửi được. Khách có thể gửi lại từ Vé của tôi.</p><?php endif; ?>
<section><h2>Đơn chờ thanh toán</h2>
<?php if (!$pending): ?><p>Không có đơn đang chờ.</p><?php else: ?>
<table><thead><tr><th>Mã đơn</th><th>Khách</th><th>Phim / suất</th><th>Số tiền</th><th>Còn lại</th><th></th></tr></thead>
<tbody><?php foreach ($pending as $b): ?><tr>
<td><?= paymentListText($b['ticket_code'] ?: '—') ?></td>
<td><?= paymentListText($b['full_name'] ?: '—') ?></td>
<td><?= paymentListText($b['movie_title'] ?: '—') ?><br><?= paymentListText($b['room_name'] ?: '—') ?> · <?= paymentListText($b['show_date']) ?> <?= paymentListText(substr((string)$b['start_time'], 0, 5)) ?></td>
<td><?= number_format((float)$b['total_amount'], 0, ',', '.') ?> đ</td>
<td><?= intdiv((int)$b['seconds_left'], 60) ?> phút <?= (int)$b['seconds_left'] % 60 ?> giây</td>
<td><a href="confirm_payment.php?id=<?= (int)$b['id'] ?>">Xem đối soát</a></td>
</tr><?php endforeach; ?></tbody></table>
<?php endif; ?>
</section>
<section><h2>Xác nhận gần đây</h2>
<?php if (!$recent): ?><p>Chưa có lượt đối soát thủ công.</p><?php else: ?>
<table><thead><tr><th>Mã đơn</th><th>Số tiền</th><th>Thời điểm</th><th>Nhân viên</th></tr></thead>
<tbody><?php foreach ($recent as $b): ?><tr>
<td><?= paymentListText($b['ticket_code']) ?></td><td><?= number_format((float)$b['total_amount'], 0, ',', '.') ?> đ</td>
<td><?= paymentListText($b['confirmed_at']) ?></td><td><?= paymentListText($b['staff_name'] ?: '—') ?></td>
</tr><?php endforeach; ?></tbody></table>
<?php endif; ?></section>
</main></body></html>
