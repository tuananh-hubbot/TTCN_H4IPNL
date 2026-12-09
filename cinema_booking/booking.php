<?php
require_once 'config/db.php';

// Tạm thời gán user_id = 2 để test nhanh nếu chưa login (khi làm login.php sẽ bỏ dòng này)
//if (!isset($_SESSION['user_id'])) {
//    $_SESSION['user_id'] = 2;
//}

$showtime_id = isset($_GET['showtime_id']) ? (int)$_GET['showtime_id'] : 1;

// 1. Lấy thông tin suất chiếu + phim + phòng
$stmt = $pdo->prepare("
    SELECT s.*, m.title AS movie_title, m.duration, r.name AS room_name
    FROM showtimes s
    JOIN movies m ON s.movie_id = m.id
    JOIN rooms r ON s.room_id = r.id
    WHERE s.id = ?
");
$stmt->execute([$showtime_id]);
$showtime = $stmt->fetch();

if (!$showtime) {
    die("Suất chiếu không tồn tại!");
}

// 2. Lấy toàn bộ ghế của phòng và trạng thái đã đặt của suất chiếu này
$stmtSeats = $pdo->prepare("
    SELECT seats.*,
           CASE WHEN bd.id IS NOT NULL THEN 1 ELSE 0 END AS is_booked
    FROM seats
    LEFT JOIN booking_details bd
           ON seats.id = bd.seat_id AND bd.showtime_id = ?
    WHERE seats.room_id = ?
    ORDER BY seats.seat_row ASC, seats.seat_number ASC
");
$stmtSeats->execute([$showtime_id, $showtime['room_id']]);
$seats = $stmtSeats->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chọn ghế - <?= htmlspecialchars($showtime['movie_title']) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="movie-detail-top-bar">
    <a href="index.php" class="btn-exit-page" onclick="if (history.length > 1) { history.back(); return false; }">
        ✕ Thoát
    </a>
</div>
<div class="container">
    <h2><?= htmlspecialchars($showtime['movie_title']) ?></h2>
    <p class="meta">
        Phòng: <strong><?= htmlspecialchars($showtime['room_name']) ?></strong> |
        Ngày: <strong><?= htmlspecialchars($showtime['show_date']) ?></strong> |
        Giờ: <strong><?= htmlspecialchars(substr($showtime['start_time'], 0, 5)) ?></strong> |
        Giá vé gốc: <strong><?= number_format($showtime['base_price'], 0, ',', '.') ?> đ</strong>
    </p>

    <div class="legend">
        <span><i class="box available"></i> Ghế thường</span>
        <span><i class="box vip"></i> Ghế VIP (+20.000đ)</span>
        <span><i class="box selected"></i> Đang chọn</span>
        <span><i class="box booked"></i> Đã bán</span>
    </div>

    <div class="screen">MÀN HÌNH CHIẾU</div>

    <form action="process_booking.php" method="POST" id="bookingForm">
        <input type="hidden" name="showtime_id" value="<?= $showtime_id ?>">
        <input type="hidden" name="selected_seats" id="selectedSeatsInput">

        <div class="seat-map">
            <?php
            $currentRow = '';
            foreach ($seats as $seat):
                if ($currentRow !== $seat['seat_row']) {
                    if ($currentRow !== '') {
                        echo '</div>';
                    }
                    $currentRow = $seat['seat_row'];
                    echo '<div class="seat-row"><span class="row-label">' . htmlspecialchars($currentRow) . '</span>';
                }

                $seatCode = $seat['seat_row'] . $seat['seat_number'];
                $price = ($seat['seat_type'] === 'vip')
                    ? (int)$showtime['base_price'] + 20000
                    : (int)$showtime['base_price'];

                $statusClass = $seat['is_booked'] ? 'booked' : 'available';
            ?>
                <button type="button"
                        class="seat <?= $statusClass ?> <?= htmlspecialchars($seat['seat_type']) ?>"
                        data-id="<?= (int)$seat['id'] ?>"
                        data-code="<?= htmlspecialchars($seatCode) ?>"
                        data-price="<?= $price ?>"
                        <?= $seat['is_booked'] ? 'disabled' : '' ?>>
                    <?= htmlspecialchars($seatCode) ?>
                </button>
            <?php
            endforeach;
            if ($currentRow !== '') {
                echo '</div>';
            }
            ?>
        </div>

        <div class="summary-bar">
            <div class="summary-info">
                <div>Ghế đã chọn: <strong id="displaySeats">Chưa chọn</strong></div>
                <div>Tổng tiền: <strong id="displayTotal">0 đ</strong></div>
            </div>
            <button type="submit" class="btn-submit" id="btnSubmit" disabled>Xác nhận đặt vé</button>
        </div>
    </form>
</div>

<script src="assets/js/seat_booking.js"></script>
</body>
</html>