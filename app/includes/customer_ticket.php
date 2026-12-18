<?php
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

function ticketEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function customerTicket(PDO $pdo, string $code, int $userId): ?array
{
    $stmt = $pdo->prepare("
        SELECT b.*, u.full_name AS customer_name, u.email AS customer_email,
               m.title AS movie_title, r.name AS room_name, st.show_date, st.start_time
        FROM bookings b
        LEFT JOIN users u ON u.id = b.user_id
        LEFT JOIN showtimes st ON st.id = b.showtime_id
        LEFT JOIN movies m ON m.id = st.movie_id
        LEFT JOIN rooms r ON r.id = st.room_id
        WHERE b.ticket_code = ? AND b.user_id = ? AND b.status = 'confirmed'
        LIMIT 1
    ");
    $stmt->execute([$code, $userId]);
    $ticket = $stmt->fetch();
    if (!$ticket) {
        return null;
    }
    $seats = $pdo->prepare("
        SELECT s.seat_row, s.seat_number FROM booking_details bd
        LEFT JOIN seats s ON s.id = bd.seat_id
        WHERE bd.booking_id = ? ORDER BY s.seat_row, s.seat_number
    ");
    $seats->execute([(int)$ticket['id']]);
    $labels = [];
    foreach ($seats->fetchAll() as $seat) {
        if ($seat['seat_row'] !== null && $seat['seat_number'] !== null) {
            $labels[] = $seat['seat_row'] . $seat['seat_number'];
        }
    }
    $ticket['seats_text'] = implode(', ', $labels) ?: 'Chưa có thông tin';
    return $ticket;
}

function ticketQrData(string $code): string
{
    return 'data:image/png;base64,' . base64_encode(ticketQrPng($code));
}

function ticketQrPng(string $code): string
{
    if (!class_exists(\BaconQrCode\Writer::class)) {
        throw new RuntimeException('Chưa cài thư viện tạo QR. Chạy Composer trong thư mục app.');
    }
    $renderer = new \BaconQrCode\Renderer\GDLibRenderer(400, 4);
    return (new \BaconQrCode\Writer($renderer))->writeString($code);
}

function ticketHtml(array $ticket, string $qr): string
{
    ob_start();
    require __DIR__ . '/templates/customer_ticket.php';
    return ob_get_clean();
}

function ticketPdf(array $ticket): string
{
    if (!class_exists(\Dompdf\Dompdf::class)) {
        throw new RuntimeException('Chưa cài Dompdf. Chạy Composer trong thư mục app.');
    }
    $pdfMode = true;
    $qr = ticketQrData($ticket['ticket_code']);
    ob_start();
    require __DIR__ . '/templates/customer_ticket.php';
    $html = ob_get_clean();
    $pdf = new \Dompdf\Dompdf();
    $pdf->loadHtml($html, 'UTF-8');
    $pdf->setPaper('A5');
    $pdf->render();
    return $pdf->output();
}
