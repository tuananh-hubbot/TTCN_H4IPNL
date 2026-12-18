<?php
$pageTitle = 'Trang Nhân Viên';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/ticket_helper.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$role = strtolower((string)($_SESSION['role'] ?? $_SESSION['user_role'] ?? ''));
if (!in_array($role, ['staff', 'admin'], true)) {
    http_response_code(403);
    die('Bạn không có quyền truy cập khu vực nhân viên.');
}

if (function_exists('cleanupExpiredPendingBookings')) {
    cleanupExpiredPendingBookings($pdo);
}

$stats = [
    'confirmed_today' => 0,
    'checked_in_today' => 0,
    'pending_now' => 0,
];

$stmtStats = $pdo->query("
    SELECT
        SUM(CASE WHEN status = 'confirmed' AND DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) AS confirmed_today,
        SUM(CASE WHEN status = 'confirmed' AND checked_in_at IS NOT NULL AND DATE(checked_in_at) = CURDATE() THEN 1 ELSE 0 END) AS checked_in_today,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_now
    FROM bookings
");
if ($row = $stmtStats->fetch(PDO::FETCH_ASSOC)) {
    $stats['confirmed_today'] = (int)($row['confirmed_today'] ?? 0);
    $stats['checked_in_today'] = (int)($row['checked_in_today'] ?? 0);
    $stats['pending_now'] = (int)($row['pending_now'] ?? 0);
}

$recentChecked = $pdo->query("
    SELECT
        b.id,
        b.ticket_code,
        b.checked_in_at,
        u.full_name AS customer_name,
        m.title AS movie_title,
        r.name AS room_name,
        st.show_date,
        st.start_time
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN showtimes st ON b.showtime_id = st.id
    JOIN movies m ON st.movie_id = m.id
    JOIN rooms r ON st.room_id = r.id
    WHERE b.checked_in_at IS NOT NULL
    ORDER BY b.checked_in_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$seatsByBooking = [];
if (!empty($recentChecked)) {
    $ids = array_map(fn($item) => (int)$item['id'], $recentChecked);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmtSeats = $pdo->prepare("
        SELECT bd.booking_id, s.seat_row, s.seat_number
        FROM booking_details bd
        JOIN seats s ON bd.seat_id = s.id
        WHERE bd.booking_id IN ($placeholders)
        ORDER BY s.seat_row ASC, s.seat_number ASC
    ");
    $stmtSeats->execute($ids);
    foreach ($stmtSeats->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
        $seatsByBooking[(int)$sRow['booking_id']][] = $sRow['seat_row'] . $sRow['seat_number'];
    }
}


?>

<style>
    .staff-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    .btn-home-link { display: inline-block; padding: 10px 16px; background: #fff; color: #374151; border: 1px solid #9ca3af; text-decoration: none; border-radius: 6px; font-weight: 600; }
    .btn-home-link:hover { background: #f9fafb; }
    .staff-wrap { max-width: 960px; margin: 32px auto; padding: 0 16px; }
    .staff-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
    .btn-scan-link { display: inline-block; padding: 10px 18px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 600; }
    .btn-scan-link:hover { background: #1d4ed8; }
    .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 24px; }
    .stat-box { background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 16px; }
    .stat-label { font-size: 13px; color: #6b7280; margin-bottom: 6px; }
    .stat-num { font-size: 26px; font-weight: 700; color: #111827; }
    .panel-box { background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 16px; }
    .tbl { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .tbl th, .tbl td { border: 1px solid #e5e7eb; padding: 9px 11px; text-align: left; font-size: 14px; }
    .tbl th { background: #f3f4f6; }
</style>

<main class="staff-wrap">
    <div class="staff-actions">
            <a href="../index.php" class="btn-home-link">← Trang chính</a>
            <a href="showtimes.php" class="btn-home-link">Vé theo suất chiếu</a>
            <a href="pos.php" class="btn-home-link">Bán vé tại quầy</a>
            <a href="pending_payments.php" class="btn-home-link">Đối soát thanh toán</a>
        </div>
    <div class="staff-top">
        <div>
            <h2 style="margin: 0;">Giao Diện Nhân Viên</h2>
            <div style="font-size: 14px; color: #6b7280; margin-top: 4px;">
                Xin chào, <?= htmlspecialchars($_SESSION['full_name'] ?? 'Nhân viên') ?> — Theo dõi lượt soát vé và trạng thái đơn
            </div>
        </div>
        <a href="check_ticket.php" class="btn-scan-link">Soát Vé (QR / Mã Vé)</a>
    </div>

    <div class="stat-grid">
        <div class="stat-box">
            <div class="stat-label">Vé đã soát hôm nay</div>
            <div class="stat-num" style="color: #16a34a;"><?= $stats['checked_in_today'] ?></div>
        </div>
        <div class="stat-box">
            <div class="stat-label">Đơn đã thanh toán hôm nay</div>
            <div class="stat-num"><?= $stats['confirmed_today'] ?></div>
        </div>
        <div class="stat-box">
            <div class="stat-label">Đơn đang giữ chỗ (pending)</div>
            <div class="stat-num" style="color: #d97706;"><?= $stats['pending_now'] ?></div>
        </div>
    </div>

    <div class="panel-box">
        <h3 style="margin: 0 0 8px; font-size: 16px;">Vé đã soát gần đây</h3>
        <div style="overflow-x: auto;">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Mã vé</th>
                        <th>Khách hàng</th>
                        <th>Phim / Suất</th>
                        <th>Ghế</th>
                        <th>Thời gian soát</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentChecked)): ?>
                        <tr><td colspan="5">Chưa có vé nào được soát.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentChecked as $item): ?>
                            <?php $seatText = implode(', ', $seatsByBooking[(int)$item['id']] ?? []); ?>
                            <tr>
                                <td><code><?= htmlspecialchars($item['ticket_code']) ?></code></td>
                                <td><?= htmlspecialchars($item['customer_name']) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($item['movie_title']) ?></strong><br>
                                    <span style="font-size: 12px; color: #4b5563;">
                                        <?= htmlspecialchars($item['room_name']) ?> — <?= htmlspecialchars($item['show_date']) ?> <?= htmlspecialchars(substr($item['start_time'], 0, 5)) ?>
                                    </span>
                                </td>
                                <td><strong><?= htmlspecialchars($seatText) ?></strong></td>
                                <td><?= htmlspecialchars($item['checked_in_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

