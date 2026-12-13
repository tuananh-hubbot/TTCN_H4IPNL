<?php
$pageTitle = 'Bán Vé Tại Quầy (POS) - Nhân Viên';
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
    die('Bạn không có quyền truy cập chức năng bán vé tại quầy.');
}

if (function_exists('cleanupExpiredPendingBookings')) {
    cleanupExpiredPendingBookings($pdo);
}

$staffUserId = (int)$_SESSION['user_id'];
$message = '';
$error = '';
$createdBooking = null;

$selectedShowtimeId = (int)($_REQUEST['showtime_id'] ?? 0);

$showtimes = $pdo->query("
    SELECT
        st.id,
        st.movie_id,
        st.room_id,
        st.show_date,
        st.start_time,
        st.base_price,
        m.title AS movie_title,
        r.name AS room_name,
        r.total_rows,
        r.seats_per_row
    FROM showtimes st
    JOIN movies m ON st.movie_id = m.id
    JOIN rooms r ON st.room_id = r.id
    ORDER BY st.show_date ASC, st.start_time ASC, st.id ASC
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

/**
 * Tính giá từng ghế theo suất chiếu (chỉnh thêm tại đây nếu ghế VIP có phụ thu riêng)
 */
if (!function_exists('calculateSeatPrice')) {
    function calculateSeatPrice(array $showtime, string $seatType): float
    {
        return (float)($showtime['base_price'] ?? 0);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_pos_booking') {
    $seatIdsRaw = $_POST['seat_ids'] ?? [];
    $seatIds = [];
    if (is_array($seatIdsRaw)) {
        foreach ($seatIdsRaw as $sid) {
            $idInt = (int)$sid;
            if ($idInt > 0 && !in_array($idInt, $seatIds, true)) {
                $seatIds[] = $idInt;
            }
        }
    }

    if (!$currentShowtime) {
        $error = 'Vui lòng chọn suất chiếu hợp lệ.';
    } elseif (empty($seatIds)) {
        $error = 'Vui lòng chọn ít nhất 1 ghế trống.';
    } else {
        try {
            $pdo->beginTransaction();

            cleanupExpiredPendingBookings($pdo);

            $roomId = (int)$currentShowtime['room_id'];
            $showtimeId = (int)$currentShowtime['id'];

            $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
            $stmtSeats = $pdo->prepare("
                SELECT id, seat_row, seat_number, seat_type
                FROM seats
                WHERE room_id = ?
                  AND id IN ($placeholders)
            ");
            $paramsSeats = array_merge([$roomId], $seatIds);
            $stmtSeats->execute($paramsSeats);
            $validSeats = $stmtSeats->fetchAll(PDO::FETCH_ASSOC);

            if (count($validSeats) !== count($seatIds)) {
                throw new RuntimeException('Một số ghế đã chọn không thuộc phòng của suất chiếu này.');
            }

            $stmtTaken = $pdo->prepare("
                SELECT bd.seat_id
                FROM booking_details bd
                JOIN bookings b ON bd.booking_id = b.id
                WHERE bd.showtime_id = ?
                  AND bd.seat_id IN ($placeholders)
                  AND b.status IN ('pending', 'confirmed')
                FOR UPDATE
            ");
            $paramsTaken = array_merge([$showtimeId], $seatIds);
            $stmtTaken->execute($paramsTaken);
            if ($stmtTaken->fetch()) {
                throw new RuntimeException('Một hoặc nhiều ghế vừa chọn đã có người đặt/giữ. Vui lòng tải lại sơ đồ ghế.');
            }

            $totalAmount = 0.0;
            $seatPriceMap = [];
            $seatLabels = [];
            foreach ($validSeats as $vs) {
                $p = calculateSeatPrice($currentShowtime, (string)$vs['seat_type']);
                $seatPriceMap[(int)$vs['id']] = $p;
                $totalAmount += $p;
                $seatLabels[] = $vs['seat_row'] . $vs['seat_number'];
            }
            sort($seatLabels, SORT_NATURAL);

            $ticketCode = generateTicketCode();
            $stmtInsertBooking = $pdo->prepare("
                INSERT INTO bookings (user_id, ticket_code, showtime_id, total_amount, status)
                VALUES (?, ?, ?, ?, 'confirmed')
            ");
            $stmtInsertBooking->execute([
                $staffUserId,
                $ticketCode,
                $showtimeId,
                $totalAmount,
            ]);
            $bookingId = (int)$pdo->lastInsertId();

            $stmtDetail = $pdo->prepare("
                INSERT INTO booking_details (booking_id, showtime_id, seat_id, price)
                VALUES (?, ?, ?, ?)
            ");
            foreach ($seatIds as $sId) {
                $stmtDetail->execute([
                    $bookingId,
                    $showtimeId,
                    $sId,
                    $seatPriceMap[$sId],
                ]);
            }

            $pdo->commit();

            $message = 'Xuất vé tại quầy thành công! Mã vé: ' . $ticketCode;
            $createdBooking = [
                'id' => $bookingId,
                'ticket_code' => $ticketCode,
                'movie_title' => $currentShowtime['movie_title'],
                'room_name' => $currentShowtime['room_name'],
                'show_date' => $currentShowtime['show_date'],
                'start_time' => $currentShowtime['start_time'],
                'seats' => $seatLabels,
                'total_amount' => $totalAmount,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}

$roomSeats = [];
$occupiedSeatIds = [];

if ($currentShowtime) {
    $stmtAllSeats = $pdo->prepare("
        SELECT id, seat_row, seat_number, seat_type
        FROM seats
        WHERE room_id = ?
        ORDER BY seat_row ASC, CAST(seat_number AS UNSIGNED) ASC, seat_number ASC
    ");
    $stmtAllSeats->execute([(int)$currentShowtime['room_id']]);
    $roomSeats = $stmtAllSeats->fetchAll(PDO::FETCH_ASSOC);

    $stmtOcc = $pdo->prepare("
        SELECT DISTINCT bd.seat_id
        FROM booking_details bd
        JOIN bookings b ON bd.booking_id = b.id
        WHERE bd.showtime_id = ?
          AND b.status IN ('pending', 'confirmed')
    ");
    $stmtOcc->execute([(int)$currentShowtime['id']]);
    foreach ($stmtOcc->fetchAll(PDO::FETCH_ASSOC) as $occRow) {
        $occupiedSeatIds[] = (int)$occRow['seat_id'];
    }
}

$seatsByRow = [];
foreach ($roomSeats as $rs) {
    $seatsByRow[$rs['seat_row']][] = $rs;
}
foreach ($seatsByRow as $rKey => &$rList) {
    usort($rList, static function (array $a, array $b): int {
        return ((int)$a['seat_number']) <=> ((int)$b['seat_number']);
    });
}
unset($rList);


?>

<style>
    .pos-wrap { max-width: 1020px; margin: 32px auto; padding: 0 16px; }
    .pos-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
    .pos-nav { display: flex; gap: 8px; flex-wrap: wrap; }
    .btn-outline { display: inline-block; padding: 8px 14px; border: 1px solid #9ca3af; border-radius: 6px; background: #fff; color: #374151; text-decoration: none; font-weight: 600; font-size: 14px; }
    .btn-outline:hover { background: #f9fafb; }
    .btn-primary { display: inline-block; padding: 9px 16px; border: none; border-radius: 6px; background: #2563eb; color: #fff; text-decoration: none; font-weight: 600; font-size: 14px; cursor: pointer; }
    .btn-primary:hover { background: #1d4ed8; }
    .btn-success { display: inline-block; padding: 10px 18px; border: none; border-radius: 6px; background: #16a34a; color: #fff; font-weight: 600; font-size: 15px; cursor: pointer; }
    .btn-success:hover { background: #15803d; }
    .pos-card { background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 18px; margin-bottom: 18px; }
    .pos-select { flex: 1 1 360px; padding: 9px 12px; border: 1px solid #9ca3af; border-radius: 6px; font-size: 14px; }
    .screen-bar { background: #e5e7eb; color: #374151; text-align: center; padding: 7px; border-radius: 6px; font-size: 13px; font-weight: 600; margin: 12px 0 18px; }
    .seat-row { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; flex-wrap: wrap; }
    .row-label { width: 24px; font-weight: 700; color: #374151; }
    .seat-item { display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 38px; border-radius: 6px; font-size: 13px; font-weight: 600; border: 1px solid #9ca3af; user-select: none; }
    .seat-free { background: #f9fafb; color: #111827; cursor: pointer; }
    .seat-free:hover { background: #eff6ff; border-color: #2563eb; }
    .seat-vip-free { border-color: #d97706; background: #fffbeb; }
    .seat-taken { background: #e5e7eb; color: #9ca3af; cursor: not-allowed; text-decoration: line-through; }
    .seat-checkbox { display: none; }
    .seat-checkbox:checked + .seat-item { background: #2563eb; color: #fff; border-color: #1d4ed8; }
    .legend { display: flex; gap: 16px; flex-wrap: wrap; font-size: 13px; color: #4b5563; margin-bottom: 14px; }
    .legend span { display: inline-flex; align-items: center; gap: 6px; }
    .dot { width: 14px; height: 14px; border-radius: 4px; display: inline-block; border: 1px solid #9ca3af; }
    .alert-ok { background: #dcfce7; color: #166534; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
    .alert-err { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
    .summary-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-top: 16px; padding-top: 14px; border-top: 1px solid #e5e7eb; }
    #posQrBox { margin-top: 12px; }
</style>

<main class="pos-wrap">
    <div class="pos-top">
        <div>
            <h2 style="margin: 0;">Bán Vé Trực Tiếp Tại Quầy</h2>
            <div style="font-size: 14px; color: #6b7280; margin-top: 4px;">
                Chọn suất chiếu và ghế trống để xuất vé thanh toán ngay (<code>confirmed</code>)
            </div>
        </div>
        <div class="pos-nav">
            <a href="index.php" class="btn-outline">← Trang nhân viên</a>
            <a href="showtimes.php" class="btn-outline">Vé theo suất chiếu</a>
            <a href="check_ticket.php" class="btn-outline">Soát Vé</a>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert-ok"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert-err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($createdBooking): ?>
        <div class="pos-card" style="border-color: #16a34a;">
            <h3 style="margin: 0 0 8px; color: #166534;">Vé Đã Xuất Thành Công</h3>
            <div><strong>Mã vé:</strong> <code><?= htmlspecialchars($createdBooking['ticket_code']) ?></code></div>
            <div><strong>Phim:</strong> <?= htmlspecialchars($createdBooking['movie_title']) ?></div>
            <div><strong>Phòng / Suất:</strong> <?= htmlspecialchars($createdBooking['room_name']) ?> — <?= htmlspecialchars($createdBooking['show_date']) ?> <?= htmlspecialchars(substr($createdBooking['start_time'], 0, 5)) ?></div>
            <div><strong>Ghế:</strong> <strong><?= htmlspecialchars(implode(', ', $createdBooking['seats'])) ?></strong></div>
            <div><strong>Tổng tiền:</strong> <strong><?= number_format((float)$createdBooking['total_amount'], 0, ',', '.') ?> đ</strong></div>
            <div id="posQrBox"></div>
            <div style="margin-top: 12px; display: flex; gap: 8px; flex-wrap: wrap;">
                <a href="check_ticket.php?ticket_code=<?= urlencode($createdBooking['ticket_code']) ?>" class="btn-primary">Mở trang soát vé mã này</a>
                <a href="print_ticket.php?ticket_code=<?= urlencode($createdBooking['ticket_code']) ?>&auto=1" target="_blank" class="btn-outline">In phiếu vé</a>
            </div>
        </div>
    <?php endif; ?>

    <div class="pos-card">
        <form method="GET" action="pos.php" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <label for="posShowtimeSelect" style="font-weight: 600;">Chọn suất chiếu:</label>
            <select name="showtime_id" id="posShowtimeSelect" class="pos-select" onchange="this.form.submit()">
                <?php if (empty($showtimes)): ?>
                    <option value="0">Chưa có suất chiếu nào</option>
                <?php else: ?>
                    <?php foreach ($showtimes as $stItem): ?>
                        <?php $sel = ((int)$stItem['id'] === $selectedShowtimeId); ?>
                        <option value="<?= (int)$stItem['id'] ?>" <?= $sel ? 'selected' : '' ?>>
                            <?= htmlspecialchars($stItem['movie_title']) ?> — <?= htmlspecialchars($stItem['room_name']) ?> (<?= htmlspecialchars($stItem['show_date']) ?> <?= htmlspecialchars(substr($stItem['start_time'], 0, 5)) ?> — <?= number_format((float)$stItem['base_price'], 0, ',', '.') ?> đ)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <button type="submit" class="btn-primary">Tải ghế</button>
        </form>
    </div>

    <?php if ($currentShowtime): ?>
        <div class="pos-card">
            <h3 style="margin: 0 0 6px;">
                Sơ đồ ghế — <?= htmlspecialchars($currentShowtime['movie_title']) ?> (<?= htmlspecialchars($currentShowtime['room_name']) ?>)
            </h3>
            <div style="font-size: 13px; color: #6b7280; margin-bottom: 10px;">
                Giá vé cơ bản: <strong><?= number_format((float)$currentShowtime['base_price'], 0, ',', '.') ?> đ</strong> / ghế
            </div>

            <div class="legend">
                <span><i class="dot" style="background: #f9fafb;"></i> Ghế trống</span>
                <span><i class="dot" style="background: #fffbeb; border-color: #d97706;"></i> Ghế VIP trống</span>
                <span><i class="dot" style="background: #2563eb; border-color: #1d4ed8;"></i> Đang chọn</span>
                <span><i class="dot" style="background: #e5e7eb;"></i> Đã đặt / giữ</span>
            </div>

            <div class="screen-bar">MÀN HÌNH CHIẾU</div>

            <form method="POST" action="pos.php?showtime_id=<?= (int)$currentShowtime['id'] ?>" id="posForm">
                <input type="hidden" name="action" value="create_pos_booking">
                <input type="hidden" name="showtime_id" value="<?= (int)$currentShowtime['id'] ?>">

                <?php foreach ($seatsByRow as $rowLetter => $rowSeats): ?>
                    <div class="seat-row">
                        <span class="row-label"><?= htmlspecialchars($rowLetter) ?></span>
                        <?php foreach ($rowSeats as $seat): ?>
                            <?php
                                $sId = (int)$seat['id'];
                                $isOccupied = in_array($sId, $occupiedSeatIds, true);
                                $seatCode = $seat['seat_row'] . $seat['seat_number'];
                                $seatPrice = calculateSeatPrice($currentShowtime, (string)$seat['seat_type']);
                                $isVip = (($seat['seat_type'] ?? 'standard') === 'vip');
                            ?>
                            <?php if ($isOccupied): ?>
                                <span class="seat-item seat-taken" title="Ghế <?= htmlspecialchars($seatCode) ?> đã có người đặt"><?= htmlspecialchars($seatCode) ?></span>
                            <?php else: ?>
                                <input
                                    type="checkbox"
                                    id="seat_<?= $sId ?>"
                                    name="seat_ids[]"
                                    value="<?= $sId ?>"
                                    data-code="<?= htmlspecialchars($seatCode) ?>"
                                    data-price="<?= htmlspecialchars((string)$seatPrice) ?>"
                                    class="seat-checkbox pos-seat-cb"
                                >
                                <label
                                    for="seat_<?= $sId ?>"
                                    class="seat-item seat-free <?= $isVip ? 'seat-vip-free' : '' ?>"
                                    title="Ghế <?= htmlspecialchars($seatCode) ?> (<?= htmlspecialchars($seat['seat_type']) ?>) - <?= number_format($seatPrice, 0, ',', '.') ?> đ"
                                ><?= htmlspecialchars($seatCode) ?></label>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>

                <div class="summary-bar">
                    <div>
                        <div>Ghế đã chọn: <strong id="selectedSeatsText">Chưa chọn</strong></div>
                        <div>Thành tiền: <strong id="totalAmountText" style="color: #16a34a; font-size: 17px;">0 đ</strong></div>
                    </div>
                    <button type="submit" class="btn-success">Thanh Toán &amp; Xuất Vé</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
    const checkboxes = Array.from(document.querySelectorAll('.pos-seat-cb'));
    const seatsTextEl = document.getElementById('selectedSeatsText');
    const totalTextEl = document.getElementById('totalAmountText');

    function formatVnd(num) {
        return Number(num || 0).toLocaleString('vi-VN') + ' đ';
    }

    function updateSummary() {
        const picked = checkboxes.filter(cb => cb.checked);
        if (!seatsTextEl || !totalTextEl) return;

        if (picked.length === 0) {
            seatsTextEl.textContent = 'Chưa chọn';
            totalTextEl.textContent = '0 đ';
            return;
        }

        const codes = picked.map(cb => cb.dataset.code);
        const sum = picked.reduce((acc, cb) => acc + parseFloat(cb.dataset.price || '0'), 0);
        seatsTextEl.textContent = codes.join(', ');
        totalTextEl.textContent = formatVnd(sum);
    }

    checkboxes.forEach(cb => cb.addEventListener('change', updateSummary));

    <?php if ($createdBooking): ?>
    const qrTarget = document.getElementById('posQrBox');
    if (qrTarget && typeof QRCode !== 'undefined') {
        new QRCode(qrTarget, {
            text: <?= json_encode($createdBooking['ticket_code']) ?>,
            width: 140,
            height: 140
        });
    }
    <?php endif; ?>
})();
</script>

