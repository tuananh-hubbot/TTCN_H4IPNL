<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/ticket_helper.php';
require_once __DIR__ . '/../includes/customer_ticket.php';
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
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
    if (($_POST['received'] ?? '') !== 'yes') {
        $error = 'Vui lòng xác nhận đã đối chiếu tiền về.';
    } else {
        $stmt = $pdo->prepare("
            UPDATE bookings SET status = 'confirmed', confirmed_at = NOW(), confirmed_by = ?
            WHERE id = ? AND status = 'pending' AND created_at > NOW() - INTERVAL 10 MINUTE
        ");
        $stmt->execute([(int)$_SESSION['user_id'], $id]);
        if ($stmt->rowCount() === 1) {
            $mailResult = 'error';
            try {
                require_once __DIR__ . '/../includes/ticket_mail.php';
                $lookup = $pdo->prepare("SELECT user_id, ticket_code FROM bookings WHERE id = ?");
                $lookup->execute([$id]);
                $confirmed = $lookup->fetch();
                $ticket = $confirmed ? customerTicket($pdo, (string)$confirmed['ticket_code'], (int)$confirmed['user_id']) : null;
                if ($ticket && !empty($ticket['customer_email'])) {
                    sendCustomerTicket($ticket);
                    $mark = $pdo->prepare("UPDATE bookings SET emailed_at = NOW() WHERE id = ?");
                    $mark->execute([$id]);
                    $mailResult = 'sent';
                }
            } catch (Throwable $e) {
                error_log('Confirmed ticket email failed: ' . $e->getMessage());
            }
            header('Location: pending_payments.php?confirmed=1&mail=' . $mailResult);
            exit;
        }
        $error = 'Đơn đã hết hạn hoặc không còn ở trạng thái chờ.';
    }
}
$stmt = $pdo->prepare("
    SELECT b.*, u.full_name, u.email, m.title AS movie_title, r.name AS room_name,
           st.show_date, st.start_time
    FROM bookings b LEFT JOIN users u ON u.id = b.user_id
    LEFT JOIN showtimes st ON st.id = b.showtime_id
    LEFT JOIN movies m ON m.id = st.movie_id LEFT JOIN rooms r ON r.id = st.room_id
    WHERE b.id = ? AND b.status = 'pending'
");
$stmt->execute([$id]);
$booking = $stmt->fetch();
if (!$booking) {
    http_response_code(404);
    exit('Không tìm thấy đơn chờ. <a href="pending_payments.php">Về danh sách</a>');
}
$stmt = $pdo->prepare("
    SELECT s.seat_row, s.seat_number FROM booking_details bd
    LEFT JOIN seats s ON s.id = bd.seat_id WHERE bd.booking_id = ?
    ORDER BY s.seat_row, s.seat_number
");
$stmt->execute([$id]);
$seats = [];
foreach ($stmt->fetchAll() as $seat) {
    if ($seat['seat_row'] !== null && $seat['seat_number'] !== null) {
        $seats[] = $seat['seat_row'] . $seat['seat_number'];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Chi tiết đối soát</title>
<style>
body{font-family:Arial,sans-serif;background:#f1f5f9;color:#172033;padding:24px}
main{max-width:580px;margin:auto;background:white;padding:22px;border-radius:10px}
button{margin-top:16px;padding:10px 16px;background:#166534;color:white;border:0;border-radius:6px;cursor:pointer}
</style></head><body><main>
<a href="pending_payments.php">Về danh sách</a>
<h1>Chi tiết đối soát</h1>
<?php if ($error): ?><p><?= ticketEscape($error) ?></p><?php endif; ?>
<p>Mã đơn và nội dung chuyển khoản <strong><?= ticketEscape($booking['ticket_code'] ?: '—') ?></strong></p>
<p>Khách hàng <strong><?= ticketEscape($booking['full_name'] ?: '—') ?></strong> · <?= ticketEscape($booking['email']) ?></p>
<p>Phim <?= ticketEscape($booking['movie_title'] ?: '—') ?></p>
<p>Phòng / suất <?= ticketEscape($booking['room_name'] ?: '—') ?> · <?= ticketEscape($booking['show_date']) ?> <?= ticketEscape(substr((string)$booking['start_time'], 0, 5)) ?></p>
<p>Ghế <?= ticketEscape(implode(', ', $seats) ?: '—') ?></p>
<p>Số tiền cần nhận <strong><?= number_format((float)$booking['total_amount'], 0, ',', '.') ?> đ</strong></p>
<form method="post">
<input type="hidden" name="id" value="<?= $id ?>">
<label><input type="checkbox" name="received" value="yes" required> Tôi đã đối chiếu đúng số tiền và nội dung trong giao dịch tiền về.</label><br>
<button type="submit">Xác nhận thanh toán</button>
</form>
</main></body></html>
