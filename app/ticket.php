<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/customer_ticket.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$code = is_string($_GET['code'] ?? null) ? trim($_GET['code']) : '';
$ticket = $code !== '' ? customerTicket($pdo, $code, (int)$_SESSION['user_id']) : null;
if (!$ticket || empty($ticket['ticket_code'])) {
    http_response_code(404);
    exit('Không tìm thấy vé đã xác nhận.');
}
try {
    if (($_GET['format'] ?? '') === 'pdf') {
        $bytes = ticketPdf($ticket);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="cinema-ticket.pdf"');
        echo $bytes;
    } else {
        $qr = ticketQrData($ticket['ticket_code']);
        echo ticketHtml($ticket, $qr);
    }
} catch (Throwable $e) {
    error_log('Ticket rendering failed: ' . $e->getMessage());
    http_response_code(503);
    echo 'Chưa thể tạo vé. Vui lòng kiểm tra thư viện PDF/QR hoặc thử lại sau.';
}
