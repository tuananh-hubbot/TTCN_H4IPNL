<?php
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
    die('Bạn không có quyền truy cập chức năng in vé.');
}

$ticketCode = strtoupper(trim($_GET['ticket_code'] ?? ''));
$booking = $ticketCode !== '' ? findBookingByTicketCode($pdo, $ticketCode) : null;

if (!$booking || $booking['status'] !== 'confirmed') {
    http_response_code(404);
    die('Không tìm thấy vé hợp lệ (chỉ in vé đã thanh toán confirmed).');
}

$seatsText = implode(', ', $booking['seats_list'] ?? []);
$showTimeShort = substr((string)$booking['start_time'], 0, 5);
$autoPrint = !empty($_GET['auto']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vé Xem Phim - <?= htmlspecialchars($booking['ticket_code']) ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            margin: 0;
            padding: 20px;
            color: #111827;
        }
        .ticket-sheet {
            max-width: 360px;
            margin: 0 auto;
            background: #fff;
            border: 1px dashed #374151;
            border-radius: 8px;
            padding: 18px;
        }
        .ticket-header {
            text-align: center;
            border-bottom: 1px dashed #9ca3af;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .ticket-title {
            font-size: 18px;
            font-weight: 700;
            margin: 0;
        }
        .ticket-sub {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
        }
        .movie-name {
            font-size: 16px;
            font-weight: 700;
            margin: 8px 0;
            text-align: center;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            font-size: 13px;
            margin: 6px 0;
        }
        .info-label { color: #4b5563; }
        .info-val { font-weight: 700; text-align: right; }
        .code-box {
            margin: 12px 0;
            padding: 8px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            text-align: center;
            font-family: monospace;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        #qrCanvas {
            display: flex;
            justify-content: center;
            margin: 10px 0 6px;
        }
        .ticket-note {
            text-align: center;
            font-size: 11px;
            color: #6b7280;
            border-top: 1px dashed #9ca3af;
            padding-top: 10px;
            margin-top: 10px;
        }
        .print-toolbar {
            max-width: 360px;
            margin: 14px auto 0;
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        .btn-p {
            padding: 8px 14px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
        }
        .btn-p-primary { background: #2563eb; color: #fff; }
        .btn-p-light { background: #fff; color: #374151; border: 1px solid #9ca3af; }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .ticket-sheet {
                max-width: 100%;
                width: 100%;
                border: none;
                border-radius: 0;
                padding: 6px;
            }
            .print-toolbar {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="ticket-sheet">
        <div class="ticket-header">
            <div class="ticket-title">CINEMA TICKET</div>
            <div class="ticket-sub">Phiếu vào phòng chiếu — Vui lòng xuất trình khi soát vé</div>
        </div>

        <div class="movie-name"><?= htmlspecialchars($booking['movie_title']) ?></div>

        <div class="info-row">
            <span class="info-label">Phòng chiếu:</span>
            <span class="info-val"><?= htmlspecialchars($booking['room_name']) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Suất chiếu:</span>
            <span class="info-val"><?= htmlspecialchars($booking['show_date']) ?> — <?= htmlspecialchars($showTimeShort) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Ghế:</span>
            <span class="info-val"><?= htmlspecialchars($seatsText) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Thành tiền:</span>
            <span class="info-val"><?= number_format((float)$booking['total_amount'], 0, ',', '.') ?> đ</span>
        </div>

        <div class="code-box"><?= htmlspecialchars($booking['ticket_code']) ?></div>
        <div id="qrCanvas"></div>

        <div class="ticket-note">
            Quét mã QR hoặc đọc mã vé tại cửa phòng chiếu.<br>
            Mỗi mã vé chỉ có hiệu lực soát 1 lần.
        </div>
    </div>

    <div class="print-toolbar">
        <button type="button" class="btn-p btn-p-primary" onclick="window.print()">In ngay</button>
        <a href="pos.php" class="btn-p btn-p-light">Quay lại bán vé</a>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        (function () {
            const box = document.getElementById('qrCanvas');
            if (box && typeof QRCode !== 'undefined') {
                new QRCode(box, {
                    text: <?= json_encode($booking['ticket_code']) ?>,
                    width: 130,
                    height: 130
                });
            }
            <?php if ($autoPrint): ?>
            window.addEventListener('load', function () {
                setTimeout(function () {
                    window.print();
                }, 300);
            });
            <?php endif; ?>
        })();
    </script>
</body>
</html>