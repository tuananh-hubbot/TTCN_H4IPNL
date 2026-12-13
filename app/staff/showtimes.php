<?php
$pageTitle = 'Danh Sách Vé Theo Suất Chiếu - Nhân Viên';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/ticket_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$role = strtolower((string)($_SESSION['role'] ?? $_SESSION['user_role'] ?? ''));
if (!in_array($role, ['staff', 'admin'], true)) {
    http_response_code(403);
    die('Bạn không có quyền truy cập chức năng này.');
}

if (function_exists('cleanupExpiredPendingBookings')) {
    cleanupExpiredPendingBookings($pdo);
}

$selectedShowtimeId = (int)($_GET['showtime_id'] ?? 0);

$showtimes = $pdo->query("
    SELECT
        st.id,
        st.show_date,
        st.start_time,
        st.base_price,
        m.title AS movie_title,
        r.id AS room_id,
        r.name AS room_name,
        r.total_rows,
        r.seats_per_row
    FROM showtimes st
    JOIN movies m ON st.movie_id = m.id
    JOIN rooms r ON st.room_id = r.id
    ORDER BY st.show_date DESC, st.start_time DESC, st.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

if ($selectedShowtimeId <= 0 && !empty($showtimes)) {
    $selectedShowtimeId = (int)$showtimes[0]['id'];
}

$currentShowtime = null;
foreach ($showtimes as $stItem) {
    if ((int)$stItem['id'] === $selectedShowtimeId) {
        $currentShowtime = $stItem;
        break;
    }
}

$bookingsList = [];
$summary = [
    'total_seats' => 0,
    'booked_seats' => 0,
    'confirmed_orders' => 0,
    'checked_in_orders' => 0,
];

if ($currentShowtime) {
    $stmtTotalSeats = $pdo->prepare("SELECT COUNT(*) FROM seats WHERE room_id = ?");
    $stmtTotalSeats->execute([(int)$currentShowtime['room_id']]);
    $summary['total_seats'] = (int)$stmtTotalSeats->fetchColumn();

    $stmtBookings = $pdo->prepare("
        SELECT
            b.id,
            b.ticket_code,
            b.total_amount,
            b.status,
            b.checked_in_at,
            b.created_at,
            u.full_name AS customer_name,
            u.email AS customer_email
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        WHERE b.showtime_id = ?
        ORDER BY b.id DESC
    ");
    $stmtBookings->execute([$selectedShowtimeId]);
    $rawBookings = $stmtBookings->fetchAll(PDO::FETCH_ASSOC);

    $seatsMap = [];
    if (!empty($rawBookings)) {
        $bIds = array_map(fn($b) => (int)$b['id'], $rawBookings);
        $placeholders = implode(',', array_fill(0, count($bIds), '?'));
        $stmtSeats = $pdo->prepare("
            SELECT bd.booking_id, s.seat_row, s.seat_number
            FROM booking_details bd
            JOIN seats s ON bd.seat_id = s.id
            WHERE bd.booking_id IN ($placeholders)
            ORDER BY s.seat_row ASC, CAST(s.seat_number AS UNSIGNED) ASC, s.seat_number ASC
        ");
        $stmtSeats->execute($bIds);
        foreach ($stmtSeats->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
            $seatsMap[(int)$sRow['booking_id']][] = $sRow['seat_row'] . $sRow['seat_number'];
        }
    }

    foreach ($rawBookings as $bRow) {
        $bId = (int)$bRow['id'];
        $seatCodes = $seatsMap[$bId] ?? [];
        $bRow['seats_list'] = $seatCodes;

        if (in_array($bRow['status'], ['pending', 'confirmed'], true)) {
            $summary['booked_seats'] += count($seatCodes);
        }
        if ($bRow['status'] === 'confirmed') {
            $summary['confirmed_orders']++;
            if (!empty($bRow['checked_in_at'])) {
                $summary['checked_in_orders']++;
            }
        }

        $bookingsList[] = $bRow;
    }
}


?>

<style>
    .st-wrap { max-width: 1020px; margin: 32px auto; padding: 0 16px; }
    .st-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
    .st-nav { display: flex; gap: 8px; flex-wrap: wrap; }
    .btn-outline { display: inline-block; padding: 8px 14px; border: 1px solid #9ca3af; border-radius: 6px; background: #fff; color: #374151; text-decoration: none; font-weight: 600; font-size: 14px; }
    .btn-outline:hover { background: #f9fafb; }
    .btn-primary { display: inline-block; padding: 8px 14px; border-radius: 6px; background: #2563eb; color: #fff; text-decoration: none; font-weight: 600; font-size: 14px; }
    .btn-primary:hover { background: #1d4ed8; }
    .filter-card { background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 14px 16px; margin-bottom: 18px; }
    .filter-form { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    .st-select { flex: 1 1 360px; padding: 9px 12px; border: 1px solid #9ca3af; border-radius: 6px; font-size: 14px; }
    .mini-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 18px; }
    .mini-box { background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 14px; }
    .mini-label { font-size: 12px; color: #6b7280; margin-bottom: 4px; }
    .mini-val { font-size: 22px; font-weight: 700; color: #111827; }
    .table-card { background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 16px; }
    .st-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .st-table th, .st-table td { border: 1px solid #e5e7eb; padding: 9px 10px; text-align: left; font-size: 14px; }
    .st-table th { background: #f3f4f6; }
    .badge-ok { color: #166534; background: #dcfce7; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
    .badge-warn { color: #92400e; background: #fef3c7; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
    .badge-muted { color: #374151; background: #e5e7eb; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
    .action-link { color: #2563eb; text-decoration: none; font-weight: 600; font-size: 13px; margin-right: 8px; }
    .action-link:hover { text-decoration: underline; }
</style>

<main class="st-wrap">
    <div class="st-top">
        <div>
            <h2 style="margin: 0;">Danh Sách Vé Theo Suất Chiếu</h2>
            <div style="font-size: 14px; color: #6b7280; margin-top: 4px;">
                Tra cứu ghế đã giữ/bán và tình trạng soát vé của từng suất chiếu
            </div>
        </div>
        <div class="st-nav">
            <a href="index.php" class="btn-outline">← Trang nhân viên</a>
            <a href="pos.php?showtime_id=<?= (int)$selectedShowtimeId ?>" class="btn-outline">Bán vé quầy</a>
            <a href="check_ticket.php" class="btn-primary">Soát Vé (QR / Mã Vé)</a>
        </div>
    </div>

    <div class="filter-card">
        <form method="GET" action="showtimes.php" class="filter-form">
            <label for="showtimeSelect" style="font-weight: 600;">Chọn suất chiếu:</label>
            <select name="showtime_id" id="showtimeSelect" class="st-select" onchange="this.form.submit()">
                <?php if (empty($showtimes)): ?>
                    <option value="0">Chưa có suất chiếu nào</option>
                <?php else: ?>
                    <?php foreach ($showtimes as $stItem): ?>
                        <?php $isSel = ((int)$stItem['id'] === $selectedShowtimeId); ?>
                        <option value="<?= (int)$stItem['id'] ?>" <?= $isSel ? 'selected' : '' ?>>
                            <?= htmlspecialchars($stItem['movie_title']) ?> — <?= htmlspecialchars($stItem['room_name']) ?> (<?= htmlspecialchars($stItem['show_date']) ?> <?= htmlspecialchars(substr($stItem['start_time'], 0, 5)) ?>)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <button type="submit" class="btn-primary" style="border: none; cursor: pointer;">Xem</button>
        </form>
    </div>

    <?php if ($currentShowtime): ?>
        <div class="mini-stats">
            <div class="mini-box">
                <div class="mini-label">Ghế đã giữ / bán</div>
                <div class="mini-val"><?= $summary['booked_seats'] ?> / <?= $summary['total_seats'] ?></div>
            </div>
            <div class="mini-box">
                <div class="mini-label">Đơn đã thanh toán</div>
                <div class="mini-val" style="color: #2563eb;"><?= $summary['confirmed_orders'] ?></div>
            </div>
            <div class="mini-box">
                <div class="mini-label">Đơn đã soát vé</div>
                <div class="mini-val" style="color: #16a34a;"><?= $summary['checked_in_orders'] ?></div>
            </div>
        </div>

        <div class="table-card">
            <h3 style="margin: 0 0 6px; font-size: 16px;">
                <?= htmlspecialchars($currentShowtime['movie_title']) ?>
                <span style="font-weight: 400; font-size: 14px; color: #4b5563;">
                    — <?= htmlspecialchars($currentShowtime['room_name']) ?> | <?= htmlspecialchars($currentShowtime['show_date']) ?> <?= htmlspecialchars(substr($currentShowtime['start_time'], 0, 5)) ?>
                </span>
            </h3>

            <div style="overflow-x: auto;">
                <table class="st-table">
                    <thead>
                        <tr>
                            <th>Mã vé</th>
                            <th>Khách hàng</th>
                            <th>Ghế</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái đơn</th>
                            <th>Soát vé</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($bookingsList)): ?>
                            <tr><td colspan="7">Suất chiếu này chưa có đơn đặt vé nào.</td></tr>
                        <?php else: ?>
                            <?php foreach ($bookingsList as $b): ?>
                                <?php
                                    $seatStr = implode(', ', $b['seats_list'] ?? []);
                                    $status = $b['status'];
                                    $isChecked = !empty($b['checked_in_at']);
                                ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($b['ticket_code'] ?: ('#' . $b['id'])) ?></code></td>
                                    <td>
                                        <?= htmlspecialchars($b['customer_name']) ?><br>
                                        <span style="font-size: 12px; color: #6b7280;"><?= htmlspecialchars($b['customer_email']) ?></span>
                                    </td>
                                    <td><strong><?= htmlspecialchars($seatStr) ?></strong></td>
                                    <td><?= number_format((float)$b['total_amount'], 0, ',', '.') ?> đ</td>
                                    <td>
                                        <?php if ($status === 'confirmed'): ?>
                                            <span class="badge-ok">confirmed</span>
                                        <?php elseif ($status === 'pending'): ?>
                                            <span class="badge-warn">pending</span>
                                        <?php else: ?>
                                            <span class="badge-muted"><?= htmlspecialchars($status) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($isChecked): ?>
                                            <span style="color: #16a34a; font-weight: 600;">Đã soát</span><br>
                                            <span style="font-size: 12px; color: #4b5563;"><?= htmlspecialchars($b['checked_in_at']) ?></span>
                                        <?php else: ?>
                                            <span style="color: #6b7280;">Chưa soát</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($status === 'confirmed' && !empty($b['ticket_code'])): ?>
                                            <a href="check_ticket.php?ticket_code=<?= urlencode($b['ticket_code']) ?>" class="action-link">
                                                <?= $isChecked ? 'Xem vé' : 'Soát ngay' ?>
                                            </a>
                                            <a href="print_ticket.php?ticket_code=<?= urlencode($b['ticket_code']) ?>" target="_blank" class="action-link">
                                                In vé
                                            </a>
                                        <?php else: ?>
                                            <span style="color: #9ca3af; font-size: 13px;">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="table-card">Không tìm thấy suất chiếu nào trong hệ thống.</div>
    <?php endif; ?>
</main>

