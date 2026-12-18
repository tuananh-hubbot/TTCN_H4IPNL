<?php
$pageTitle = 'Vé Của Tôi - Cinema Booking';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/ticket_helper.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$message = '';
$error = '';

cleanupExpiredPendingBookings($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bookingId = (int)($_POST['booking_id'] ?? 0);

    if ($action === 'fake_pay') {
        if ($bookingId > 0 && payPendingBooking($pdo, $bookingId, $userId)) {
            header('Location: my_tickets.php?paid=' . $bookingId);
            exit;
        }
        $error = 'Vé đã hết hạn 10 phút hoặc không thể thanh toán.';
    } elseif ($action === 'cancel_pending') {
        if ($bookingId > 0 && cancelPendingBooking($pdo, $bookingId, $userId)) {
            header('Location: my_tickets.php?cancelled=1');
            exit;
        }
        $error = 'Không thể hủy vé này (có thể vé đã thanh toán hoặc đã hết hạn).';
    }
}

if (isset($_GET['created'])) {
    $message = 'Đã giữ ghế trong 10 phút. Bấm "Thanh toán" để nhận mã QR hoặc "Hủy vé" để nhả ghế.';
}
if (isset($_GET['paid'])) {
    $message = 'Thanh toán thành công! Mã QR vé đã hiển thị.';
}
if (isset($_GET['cancelled'])) {
    $message = 'Đã hủy vé và nhả ghế thành công.';
}

$sql = "
    SELECT
        b.id,
        b.ticket_code,
        b.total_amount,
        b.status,
        b.created_at,
        GREATEST(0, 600 - TIMESTAMPDIFF(SECOND, b.created_at, NOW())) AS seconds_left,
        m.title AS movie_title,
        r.name AS room_name,
        st.show_date,
        st.start_time
    FROM bookings b
    JOIN showtimes st ON b.showtime_id = st.id
    JOIN movies m ON st.movie_id = m.id
    JOIN rooms r ON st.room_id = r.id
    WHERE b.user_id = ?
      AND b.status IN ('pending', 'confirmed')
    ORDER BY b.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$bookings = $stmt->fetchAll();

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

require_once __DIR__ . '/includes/header.php';
?>

<style>
    .tickets-container { max-width: 820px; margin: 32px auto; padding: 0 16px; }
    .ticket-item {
        background: #fff;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        padding: 18px;
        margin-bottom: 16px;
        display: flex;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }
    .ticket-info { flex: 1 1 360px; }
    .ticket-qr-col {
        min-width: 170px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        border-left: 1px dashed #d1d5db;
        padding-left: 18px;
    }
    .badge-pending {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 4px;
        background: #fef3c7;
        color: #92400e;
        font-size: 13px;
        font-weight: 600;
    }
    .badge-confirmed {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 4px;
        background: #dcfce7;
        color: #166534;
        font-size: 13px;
        font-weight: 600;
    }
    .pending-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }
    .btn-fake-pay {
        padding: 9px 16px;
        border: none;
        border-radius: 6px;
        background: #16a34a;
        color: #fff;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-cancel-ticket {
        padding: 9px 14px;
        border: 1px solid #dc2626;
        border-radius: 6px;
        background: #fff;
        color: #dc2626;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-cancel-ticket:hover {
        background: #fee2e2;
    }
    .notice-msg { padding: 12px; border-radius: 6px; margin-bottom: 16px; }
    .notice-ok { background: #dcfce7; color: #166534; }
    .notice-err { background: #fee2e2; color: #991b1b; }
    .site-wrapper {
    max-width: 1140px;
    margin: 0 auto;
    background: var(--bg-page);
    color: black;
    box-shadow: 0 0 30px rgba(0, 0, 0, 0.45);
    overflow-x: hidden;
}
</style>

<main class="tickets-container">
    <h2>Vé Của Tôi</h2>

    <?php if ($message !== ''): ?>
        <div class="notice-msg notice-ok"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="notice-msg notice-err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($bookings)): ?>
        <p>Bạn chưa có vé nào. <a href="index.php">Đặt vé ngay</a></p>
    <?php else: ?>
        <?php foreach ($bookings as $b): ?>
            <?php
                $bid = (int)$b['id'];
                $isPaid = ($b['status'] === 'confirmed');
                $seatText = implode(', ', $seatsByBooking[$bid] ?? []);
                $secLeft = (int)$b['seconds_left'];
            ?>
            <div class="ticket-item">
                <div class="ticket-info">
                    <h3 style="margin: 0 0 8px;"><?= htmlspecialchars($b['movie_title']) ?></h3>
                    <div><strong>Mã vé:</strong> <code><?= htmlspecialchars($b['ticket_code']) ?></code></div>
                    <div><strong>Phòng / Suất:</strong> <?= htmlspecialchars($b['room_name']) ?> — <?= htmlspecialchars($b['show_date']) ?> <?= htmlspecialchars(substr($b['start_time'], 0, 5)) ?></div>
                    <div><strong>Ghế đã khóa:</strong> <strong><?= htmlspecialchars($seatText) ?></strong></div>
                    <div><strong>Tổng tiền:</strong> <?= number_format((float)$b['total_amount'], 0, ',', '.') ?> đ</div>
                    <div style="margin-top: 6px;">
                        <?php if ($isPaid): ?>
                            <span class="badge-confirmed">Đã thanh toán</span>
                        <?php else: ?>
                            <span class="badge-pending">Chờ thanh toán</span>
                            <span style="margin-left: 8px; font-size: 13px; color: #b91c1c;">
                                Tự hủy sau: <strong class="pending-timer" data-sec="<?= $secLeft ?>"><?= sprintf('%02d:%02d', floor($secLeft / 60), $secLeft % 60) ?></strong>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (!$isPaid): ?>
                        <form method="POST" action="my_tickets.php" class="pending-actions">
                            <input type="hidden" name="booking_id" value="<?= $bid ?>">
                            <button type="submit" name="action" value="fake_pay" class="btn-fake-pay">
                                Thanh toán
                            </button>
                            <button type="submit" name="action" value="cancel_pending" class="btn-cancel-ticket" onclick="return confirm('Hủy vé và nhả ghế này ngay?');">
                                Hủy vé
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="ticket-qr-col">
                    <?php if ($isPaid && !empty($b['ticket_code'])): ?>
                        <div class="qr-target" data-code="<?= htmlspecialchars($b['ticket_code'], ENT_QUOTES, 'UTF-8') ?>"></div>
                        <div style="font-size: 12px; color: #4b5563; margin-top: 6px;">Mã QR vé</div>
                    <?php else: ?>
                        <span style="font-size: 13px; color: #6b7280; text-align: center;">
                            Thanh toán để hiển thị mã QR
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
    document.querySelectorAll('.qr-target').forEach(function (el) {
        const code = el.getAttribute('data-code');
        if (code) {
            new QRCode(el, {
                text: code,
                width: 136,
                height: 136,
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    });

    const timers = document.querySelectorAll('.pending-timer');
    if (timers.length > 0) {
        setInterval(function () {
            let anyExpired = false;
            timers.forEach(function (el) {
                let s = parseInt(el.getAttribute('data-sec'), 10) || 0;
                s--;
                if (s <= 0) {
                    anyExpired = true;
                    s = 0;
                }
                el.setAttribute('data-sec', s);
                const mm = String(Math.floor(s / 60)).padStart(2, '0');
                const ss = String(s % 60).padStart(2, '0');
                el.textContent = `${mm}:${ss}`;
            });
            if (anyExpired) {
                location.reload();
            }
        }, 1000);
    }
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
