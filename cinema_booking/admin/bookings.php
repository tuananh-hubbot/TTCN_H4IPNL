<?php

$pageTitle = 'Quản Lý Vé Đã Thanh Toán - Admin';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/ticket_helper.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$role = strtolower((string)($_SESSION['role'] ?? $_SESSION['user_role'] ?? ''));
if ($role !== 'admin') {
    http_response_code(403);
    die('Bạn không có quyền truy cập trang quản trị viên.');
}

$message = '';
$error = '';

cleanupExpiredPendingBookings($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bookingId = (int)($_POST['booking_id'] ?? 0);

    if ($action === 'admin_delete_paid_booking') {
        if ($bookingId > 0 && adminDeletePaidBooking($pdo, $bookingId)) {
            header('Location: bookings.php?deleted=1');
            exit;
        }
        $error = 'Chỉ có thể xóa vé đã thanh toán hoặc đơn vé không tồn tại.';
    }
}

if (isset($_GET['deleted'])) {
    $message = 'Đã xóa vé đã thanh toán và nhả ghế tương ứng.';
}

$sql = "
    SELECT
        b.id,
        b.ticket_code,
        b.total_amount,
        b.status,
        b.created_at,
        u.full_name,
        u.email,
        m.title AS movie_title,
        r.name AS room_name,
        st.show_date,
        st.start_time
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN showtimes st ON b.showtime_id = st.id
    JOIN movies m ON st.movie_id = m.id
    JOIN rooms r ON st.room_id = r.id
    ORDER BY b.id DESC
";
$bookings = $pdo->query($sql)->fetchAll();

$seatsByBooking = [];
if (!empty($bookings)) {
    $ids = array_map(fn($b) => (int)$b['id'], $bookings);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmtSeats = $pdo->prepare("
        SELECT bd.booking_id, s.seat_row, s.seat_number
        FROM booking_details bd
        JOIN seats s ON bd.seat_id = s.id
        WHERE bd.booking_id IN ($placeholders)
        ORDER BY s.seat_row ASC, s.seat_number ASC
    ");
    $stmtSeats->execute($ids);
    foreach ($stmtSeats->fetchAll() as $row) {
        $seatsByBooking[(int)$row['booking_id']][] = $row['seat_row'] . $row['seat_number'];
    }
}
?>

<style>
    .admin-bookings-wrap { max-width: 1080px; margin: 32px auto; padding: 0 16px; }
    .admin-table { width: 100%; border-collapse: collapse; background: #fff; }
    .admin-table th, .admin-table td {
        border: 1px solid #d1d5db;
        padding: 10px 12px;
        text-align: left;
        vertical-align: middle;
        font-size: 14px;
    }
    .admin-table th { background: #f3f4f6; font-weight: 700; }
    .status-pending {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 4px;
        background: #fef3c7;
        color: #92400e;
        font-weight: 600;
    }
    .status-confirmed {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 4px;
        background: #dcfce7;
        color: #166534;
        font-weight: 600;
    }
    .btn-del-sm {
        padding: 6px 10px;
        border: 1px solid #dc2626;
        border-radius: 4px;
        background: #fff;
        color: #dc2626;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-del-sm:hover { background: #fee2e2; }
    .notice-box { padding: 12px; border-radius: 6px; margin-bottom: 16px; }
    .notice-ok { background: #dcfce7; color: #166534; }
    .notice-err { background: #fee2e2; color: #991b1b; }
    .nav-admin { display: flex; gap: 16px; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #374151; }
    .nav-admin a { color: #000000; text-decoration: none; font-weight: bold; }
</style>

<main class="admin-bookings-wrap">
    <h2>Quản Lý Vé Đặt</h2>

    <?php if ($message !== ''): ?>
        <div class="notice-box notice-ok"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="notice-box notice-err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div style="overflow-x: auto;">
        <div class="nav-admin">
            <a href="dashboard.php">Tổng quan</a>
            <a href="movies.php">Quản lý Phim</a>
            <a href="showtimes.php">Quản lý Suất chiếu</a>
            <a href="bookings.php">Quản lý vé</a>
            <a href="../index.php">Xem trang khách</a>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Mã vé</th>
                    <th>Khách hàng</th>
                    <th>Phim / Suất</th>
                    <th>Ghế</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bookings)): ?>
                    <tr><td colspan="8">Chưa có đơn đặt vé nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($bookings as $b): ?>
                        <?php
                            $bid = (int)$b['id'];
                            $seatText = implode(', ', $seatsByBooking[$bid] ?? []);
                        ?>
                        <tr>
                            <td>#<?= $bid ?></td>
                            <td><code><?= htmlspecialchars($b['ticket_code'] ?? '') ?></code></td>
                            <td>
                                <div><strong><?= htmlspecialchars($b['username']) ?></strong></div>
                                <div style="font-size: 12px; color: #6b7280;"><?= htmlspecialchars($b['email']) ?></div>
                            </td>
                            <td>
                                <div><strong><?= htmlspecialchars($b['movie_title']) ?></strong></div>
                                <div style="font-size: 12px; color: #4b5563;">
                                    <?= htmlspecialchars($b['room_name']) ?> — <?= htmlspecialchars($b['show_date']) ?> <?= htmlspecialchars(substr($b['start_time'], 0, 5)) ?>
                                </div>
                            </td>
                            <td><strong><?= htmlspecialchars($seatText) ?></strong></td>
                            <td><?= number_format((float)$b['total_amount'], 0, ',', '.') ?> đ</td>
                            <td>
                                <?php if ($b['status'] === 'confirmed'): ?>
                                    <span class="status-confirmed">Đã thanh toán</span>
                                <?php else: ?>
                                    <span class="status-pending">Chờ thanh toán</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($b['status'] === 'confirmed'): ?>
                                    <form method="POST" action="bookings.php" style="margin: 0;">
                                        <input type="hidden" name="booking_id" value="<?= $bid ?>">
                                        <button type="submit" name="action" value="admin_delete_paid_booking" class="btn-del-sm" onclick="return confirm('Xóa vé đã thanh toán này và nhả ghế?');">
                                            Xóa vé
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size: 12px; color: #6b7280;">Chờ thanh toán</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
