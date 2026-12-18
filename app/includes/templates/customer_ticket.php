<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vé xem phim</title>
<style>
body { font-family: DejaVu Sans, Arial, sans-serif; color: #172033; background: #f1f5f9; padding: 20px; }
.sheet { max-width: 560px; margin: auto; background: white; border: 1px solid #cbd5e1; padding: 24px; }
h1 { font-size: 24px; margin: 8px 0 16px; }
.kicker { color: #334155; font-size: 13px; font-weight: bold; }
.details { border-top: 1px dashed #94a3b8; padding-top: 12px; }
.details p { margin: 8px 0; font-size: 13px; }
.qr { text-align: center; border-top: 1px dashed #94a3b8; margin-top: 16px; padding-top: 14px; }
.qr img { width: 140px; height: 140px; }
.toolbar { max-width: 560px; margin: 16px auto; }
.toolbar a, .toolbar button { padding: 9px 14px; margin-right: 6px; cursor: pointer; }
@media print {
 body { background: white; padding: 0; }
 .sheet { border: 0; max-width: none; }
 .toolbar { display: none; }
}
</style>
</head>
<body>
<article class="sheet">
<div class="kicker">CINEMA · VÉ XEM PHIM</div>
<h1><?= ticketEscape($ticket['movie_title'] ?: 'Chưa có tên phim') ?></h1>
<div class="details">
<p><strong>Khách hàng</strong> <?= ticketEscape($ticket['customer_name'] ?: 'Chưa có thông tin') ?></p>
<p><strong>Phòng</strong> <?= ticketEscape($ticket['room_name'] ?: 'Chưa có thông tin') ?></p>
<p><strong>Suất chiếu</strong> <?= ticketEscape($ticket['show_date'] ?: '—') ?> <?= ticketEscape(substr((string)($ticket['start_time'] ?? ''), 0, 5)) ?></p>
<p><strong>Ghế</strong> <?= ticketEscape($ticket['seats_text']) ?></p>
<p><strong>Thành tiền</strong> <?= number_format((float)$ticket['total_amount'], 0, ',', '.') ?> đ</p>
</div>
<div class="qr">
<?php if ($qr !== ''): ?><img src="<?= ticketEscape($qr) ?>" alt="Mã QR vé"><?php endif; ?>
<p><?= ticketEscape($ticket['ticket_code']) ?></p>
</div>
</article>
<?php if (empty($pdfMode)): ?>
<div class="toolbar">
<button type="button" onclick="window.print()">In vé</button>
<a href="ticket.php?code=<?= rawurlencode($ticket['ticket_code']) ?>&amp;format=pdf">Tải PDF</a>
<a href="my_tickets.php?tab=tickets">Về vé của tôi</a>
</div>
<?php endif; ?>
</body>
</html>
