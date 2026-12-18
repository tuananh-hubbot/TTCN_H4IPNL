<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/ticket_mail.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
$code = is_string($_POST['code'] ?? null) ? trim($_POST['code']) : '';
$ticket = $code !== '' ? customerTicket($pdo, $code, (int)$_SESSION['user_id']) : null;
if (!$ticket || empty($ticket['customer_email']) || empty($ticket['ticket_code'])) {
    header('Location: my_tickets.php?tab=tickets&mail=error');
    exit;
}
try {
    $stmt = $pdo->prepare("SELECT emailed_at FROM bookings WHERE id = ?");
    $stmt->execute([(int)$ticket['id']]);
    $last = $stmt->fetchColumn();
    if ($last && strtotime($last) > time() - 60) {
        header('Location: my_tickets.php?tab=tickets&mail=recent');
        exit;
    }
    sendCustomerTicket($ticket);
    $stmt = $pdo->prepare("UPDATE bookings SET emailed_at = NOW() WHERE id = ?");
    $stmt->execute([(int)$ticket['id']]);
    header('Location: my_tickets.php?tab=tickets&mail=sent');
} catch (Throwable $e) {
    error_log('Ticket email failed: ' . $e->getMessage());
    header('Location: my_tickets.php?tab=tickets&mail=error');
}
exit;
