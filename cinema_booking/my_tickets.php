<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$msg = '';
$error = '';

// Xử lý xóa vé của người dùng hiện tại
if (isset($_GET['delete'])) {
    $bookingId = (int)$_GET['delete'];

    if ($bookingId > 0) {
        try {
            $pdo->beginTransaction();

            // Kiểm tra vé có thuộc về user hiện tại không
            $stmtCheck = $pdo->prepare("
                SELECT id FROM bookings
                WHERE id = ? AND user_id = ?
                LIMIT 1
            ");
            $stmtCheck->execute([$bookingId, $user_id]);
            $booking = $stmtCheck->fetch();

            if (!$booking) {
                throw new Exception('Không tìm thấy vé hoặc bạn không có quyền xóa vé này.');
            }

            // 1. Xóa chi tiết ghế để nhả ghế cho suất chiếu
            $stmtDelDetails = $pdo->prepare("DELETE FROM booking_details WHERE booking_id = ?");
            $stmtDelDetails->execute([$bookingId]);

            // 2. Xóa đơn đặt vé
            $stmtDelBooking = $pdo->prepare("DELETE FROM bookings WHERE id = ? AND user_id = ?");
            $stmtDelBooking->execute([$bookingId, $user_id]);

            $pdo->commit();
            header('Location: my_tickets.php?deleted=1');
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}

if (isset($_GET['deleted'])) {
    $msg = 'Đã xóa vé thành công và ghế đã được mở lại!';
}

$stmt = $pdo->prepare("
    SELECT b.id AS booking_id, b.total_amount, b.status, b.created_at,
           s.show_date, s.start_time,
           m.title AS movie_title, r.name AS room_name,
           GROUP_CONCAT(CONCAT(se.seat_row, se.seat_number) ORDER BY se.seat_row, se.seat_number SEPARATOR ', ') AS seat_codes
    FROM bookings b
    JOIN showtimes s ON b.showtime_id = s.id
    JOIN movies m ON s.movie_id = m.id
    JOIN rooms r ON s.room_id = r.id
    LEFT JOIN booking_details bd ON b.id = bd.booking_id
    LEFT JOIN seats se ON bd.seat_id = se.id
    WHERE b.user_id = ?
    GROUP BY b.id
    ORDER BY b.created_at DESC
");
$stmt->execute([$user_id]);
$tickets = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vé của tôi</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .ticket-card { background: #374151; padding: 16px; border-radius: 8px; margin-bottom: 14px; }
        .ticket-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .btn-del-ticket {
            color: #fca5a5;
            background: #7f1d1d;
            border: 1px solid #ef4444;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            text-decoration: none;
        }
        .btn-del-ticket:hover { background: #991b1b; color: #fff; }
        .alert-ok { background: #14532d; border: 1px solid #22c55e; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; }
        .alert-err { background: #7f1d1d; border: 1px solid #ef4444; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; }
        a { color: #93c5fd; text-decoration: none; }
    </style>
</head>
<body>
<?php require_once 'includes/header.php';?>

<div class="container">
    <p><a href="index.php">← Về trang chủ</a></p>
    <h2>Vé đã đặt</h2>

    <?php if (isset($_GET['booked'])): ?>
        <div class="alert-ok">Đặt vé thành công! Thông tin vé của bạn đã được lưu.</div>
    <?php endif; ?>

    <?php if ($msg !== ''): ?>
        <div class="alert-ok"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert-err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($tickets)): ?>
        <p class="meta">Bạn chưa đặt vé nào.</p>
    <?php else: ?>
        <?php foreach ($tickets as $t): ?>
            <div class="ticket-card">
                <div class="ticket-top">
                    <div><strong><?= htmlspecialchars($t['movie_title']) ?></strong> (#<?= (int)$t['booking_id'] ?>)</div>
                    <a href="my_tickets.php?delete=<?= (int)$t['booking_id'] ?>"
                       class="btn-del-ticket"
                       onclick="return confirm('Bạn có chắc muốn xóa vé #<?= (int)$t['booking_id'] ?> không?')">
                        Xóa vé
                    </a>
                </div>
                <div class="meta" style="margin: 6px 0;">
                    Phòng: <strong><?= htmlspecialchars($t['room_name']) ?></strong> |
                    Suất: <strong><?= htmlspecialchars($t['show_date']) ?> <?= htmlspecialchars(substr($t['start_time'], 0, 5)) ?></strong>
                </div>
                <div>Ghế: <strong><?= htmlspecialchars($t['seat_codes'] ?? '') ?></strong></div>
                <div>Tổng tiền: <strong style="color:#4ade80;"><?= number_format($t['total_amount'], 0, ',', '.') ?> đ</strong></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>

</body>
</html>