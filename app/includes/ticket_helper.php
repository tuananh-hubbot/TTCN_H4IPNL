<?php
// includes/ticket_helper.php

function generateTicketCode(): string
{
    return 'DC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

// Archive pending bookings before deleting them. Reuse the caller's transaction
// when booking is already in progress.
function archivePendingBookings(PDO $pdo, ?int $bookingId = null, ?int $userId = null): int
{
    $ownTransaction = !$pdo->inTransaction();
    if ($ownTransaction) {
        $pdo->beginTransaction();
    }
    try {
        $condition = $bookingId === null
            ? "b.created_at <= NOW() - INTERVAL 10 MINUTE"
            : "b.id = ? AND b.user_id = ?";
        $stmt = $pdo->prepare("
            SELECT b.id, b.user_id, b.ticket_code, b.total_amount,
                   m.title AS movie_title, r.name AS room_name, st.show_date, st.start_time
            FROM bookings b
            LEFT JOIN showtimes st ON st.id = b.showtime_id
            LEFT JOIN movies m ON m.id = st.movie_id
            LEFT JOIN rooms r ON r.id = st.room_id
            WHERE b.status = 'pending' AND $condition
            FOR UPDATE
        ");
        $stmt->execute($bookingId === null ? [] : [$bookingId, $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $archive = $pdo->prepare("
            INSERT INTO booking_history
                (booking_id, user_id, ticket_code, movie_title, room_name,
                 show_date, start_time, total_amount, reason)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $delete = $pdo->prepare("DELETE FROM bookings WHERE id = ? AND status = 'pending'");
        $count = 0;
        foreach ($rows as $row) {
            $archive->execute([
                $row['id'], $row['user_id'], $row['ticket_code'], $row['movie_title'],
                $row['room_name'], $row['show_date'], $row['start_time'],
                $row['total_amount'], $bookingId === null ? 'expired' : 'cancelled'
            ]);
            $delete->execute([$row['id']]);
            $count += $delete->rowCount();
        }
        if ($ownTransaction) {
            $pdo->commit();
        }
        return $count;
    } catch (Throwable $e) {
        if ($ownTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function cleanupExpiredPendingBookings(PDO $pdo): void
{
    archivePendingBookings($pdo);
}

/**
 * Thanh toán giả lập: chuyển đơn pending của user thành confirmed
 */
function payPendingBooking(PDO $pdo, int $bookingId, int $userId): bool
{
    cleanupExpiredPendingBookings($pdo);

    $stmt = $pdo->prepare("
        UPDATE bookings
        SET status = 'confirmed'
        WHERE id = ?
          AND user_id = ?
          AND status = 'pending'
          AND created_at > (NOW() - INTERVAL 10 MINUTE)
    ");
    $stmt->execute([$bookingId, $userId]);

    return $stmt->rowCount() > 0;
}

/**
 * Hủy ngay đơn pending của user (xóa đơn -> ON DELETE CASCADE tự nhả ghế)
 */
function cancelPendingBooking(PDO $pdo, int $bookingId, int $userId): bool
{
    cleanupExpiredPendingBookings($pdo);
    return archivePendingBookings($pdo, $bookingId, $userId) > 0;
}

/**
 * Admin: chỉ xóa đơn vé đã thanh toán (status = 'confirmed')
 */
function adminDeletePaidBooking(PDO $pdo, int $bookingId): bool
{
    $stmt = $pdo->prepare("
        DELETE FROM bookings
        WHERE id = ?
          AND status = 'confirmed'
    ");
    $stmt->execute([$bookingId]);

    return $stmt->rowCount() > 0;
}

/**
 * Nhân viên / Admin: tra cứu chi tiết đơn/vé theo ticket_code
 */
function findBookingByTicketCode(PDO $pdo, string $ticketCode): ?array
{
    cleanupExpiredPendingBookings($pdo);

    $code = strtoupper(trim($ticketCode));
    if ($code === '') {
        return null;
    }

    $sql = "
        SELECT
            b.*,
            u.full_name AS customer_name,
            u.email AS customer_email,
            m.title AS movie_title,
            r.name AS room_name,
            st.show_date,
            st.start_time
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN showtimes st ON b.showtime_id = st.id
        JOIN movies m ON st.movie_id = m.id
        JOIN rooms r ON st.room_id = r.id
        WHERE UPPER(b.ticket_code) = ?
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$code]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        return null;
    }

    $stmtSeats = $pdo->prepare("
        SELECT s.seat_row, s.seat_number
        FROM booking_details bd
        JOIN seats s ON bd.seat_id = s.id
        WHERE bd.booking_id = ?
        ORDER BY s.seat_row ASC, s.seat_number ASC
    ");
    $stmtSeats->execute([(int)$booking['id']]);
    $seats = [];
    foreach ($stmtSeats->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $seats[] = $row['seat_row'] . $row['seat_number'];
    }

    $booking['seats_list'] = $seats;
    return $booking;
}

/**
 * Nhân viên / Admin: xác nhận soát vé cho đơn đã thanh toán (confirmed) và chưa soát
 */
function checkInPaidTicket(PDO $pdo, string $ticketCode): array
{
    cleanupExpiredPendingBookings($pdo);

    $code = strtoupper(trim($ticketCode));
    if ($code === '') {
        return ['ok' => false, 'msg' => 'Vui lòng nhập hoặc quét mã vé.'];
    }

    $booking = findBookingByTicketCode($pdo, $code);
    if (!$booking) {
        return ['ok' => false, 'msg' => 'Không tìm thấy mã vé hoặc đơn chờ thanh toán đã hết hạn.'];
    }

    if ($booking['status'] !== 'confirmed') {
        return ['ok' => false, 'msg' => 'Đơn chưa thanh toán (trạng thái: ' . $booking['status'] . ').'];
    }

    if (!empty($booking['checked_in_at'])) {
        return ['ok' => false, 'msg' => 'Vé đã được soát lúc ' . $booking['checked_in_at'] . '.'];
    }

    $stmt = $pdo->prepare("
        UPDATE bookings
        SET checked_in_at = NOW()
        WHERE id = ?
          AND status = 'confirmed'
          AND checked_in_at IS NULL
    ");
    $stmt->execute([(int)$booking['id']]);

    if ($stmt->rowCount() > 0) {
        return ['ok' => true, 'msg' => 'Soát vé thành công! Khách có thể vào phòng chiếu.'];
    }

    return ['ok' => false, 'msg' => 'Không thể cập nhật trạng thái soát vé.'];
}
