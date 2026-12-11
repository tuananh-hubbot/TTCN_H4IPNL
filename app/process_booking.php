<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/ticket_helper.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: booking.php?showtime_id=1');
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$showtime_id = isset($_POST['showtime_id']) ? (int)$_POST['showtime_id'] : 0;
$raw_seats = trim($_POST['selected_seats'] ?? '');

$seat_ids = array_values(array_unique(array_filter(
    array_map('intval', explode(',', $raw_seats)),
    fn($id) => $id > 0
)));

if ($showtime_id <= 0 || empty($seat_ids)) {
    die('Dữ liệu đặt vé không hợp lệ hoặc bạn chưa chọn ghế! <a href="booking.php?showtime_id=' . max(1, $showtime_id) . '">Quay lại</a>');
}

try {
    $pdo->beginTransaction();

    cleanupExpiredPendingBookings($pdo);

    $stmtShow = $pdo->prepare("SELECT id, room_id, base_price FROM showtimes WHERE id = ? LIMIT 1");
    $stmtShow->execute([$showtime_id]);
    $showtime = $stmtShow->fetch();

    if (!$showtime) {
        throw new Exception('Suất chiếu không tồn tại!');
    }

    $placeholders = implode(',', array_fill(0, count($seat_ids), '?'));
    $params = array_merge([(int)$showtime['room_id']], $seat_ids);

    $stmtSeats = $pdo->prepare("
        SELECT id, seat_type
        FROM seats
        WHERE room_id = ? AND id IN ($placeholders)
    ");
    $stmtSeats->execute($params);
    $validSeats = $stmtSeats->fetchAll();

    if (count($validSeats) !== count($seat_ids)) {
        throw new Exception('Có ghế không hợp lệ hoặc không thuộc phòng chiếu này!');
    }

    $base_price = (float)$showtime['base_price'];
    $total_amount = 0.0;
    $seatPrices = [];

    foreach ($validSeats as $seat) {
        $price = ($seat['seat_type'] === 'vip') ? ($base_price + 20000) : $base_price;
        $seatPrices[(int)$seat['id']] = $price;
        $total_amount += $price;
    }

    $ticket_code = generateTicketCode();
    $stmtBooking = $pdo->prepare("
        INSERT INTO bookings (user_id, ticket_code, showtime_id, total_amount, status)
        VALUES (?, ?, ?, ?, 'pending')
    ");
    $stmtBooking->execute([$user_id, $ticket_code, $showtime_id, $total_amount]);
    $booking_id = (int)$pdo->lastInsertId();

    $stmtDetail = $pdo->prepare("
        INSERT INTO booking_details (booking_id, showtime_id, seat_id, price)
        VALUES (?, ?, ?, ?)
    ");

    foreach ($seat_ids as $seatId) {
        $stmtDetail->execute([$booking_id, $showtime_id, $seatId, $seatPrices[$seatId]]);
    }

    $pdo->commit();
    header('Location: my_tickets.php?created=1');
    exit;

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        die('Ghế bạn chọn vừa có người khác đặt. <a href="booking.php?showtime_id=' . $showtime_id . '">Quay lại chọn ghế khác</a>');
    }
    die('Lỗi cơ sở dữ liệu khi đặt vé: ' . htmlspecialchars($e->getMessage()));
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die('Lỗi đặt vé: ' . htmlspecialchars($e->getMessage()) . ' <a href="booking.php?showtime_id=' . $showtime_id . '">Quay lại</a>');
}
