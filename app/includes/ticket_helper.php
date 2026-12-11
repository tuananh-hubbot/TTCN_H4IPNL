<?php
// includes/ticket_helper.php

function generateTicketCode(): string
{
    return 'DC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

/**
 * Xóa các đơn pending quá 10 phút -> ON DELETE CASCADE tự nhả ghế ở booking_details
 */
function cleanupExpiredPendingBookings(PDO $pdo): void
{
    $stmt = $pdo->prepare("
        DELETE FROM bookings
        WHERE status = 'pending'
          AND created_at <= (NOW() - INTERVAL 10 MINUTE)
    ");
    $stmt->execute();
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

    $stmt = $pdo->prepare("
        DELETE FROM bookings
        WHERE id = ?
          AND user_id = ?
          AND status = 'pending'
    ");
    $stmt->execute([$bookingId, $userId]);

    return $stmt->rowCount() > 0;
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