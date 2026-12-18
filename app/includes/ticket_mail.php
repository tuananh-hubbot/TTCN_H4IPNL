<?php
require_once __DIR__ . '/customer_ticket.php';
require_once dirname(__DIR__) . '/libs/PHPMailer/src/Exception.php';
require_once dirname(__DIR__) . '/libs/PHPMailer/src/PHPMailer.php';
require_once dirname(__DIR__) . '/libs/PHPMailer/src/SMTP.php';

function sendCustomerTicket(array $ticket): void
{
    $pdf = ticketPdf($ticket);
    $qr = ticketQrData($ticket['ticket_code']);
    $config = require dirname(__DIR__) . '/config/mail.php';
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->CharSet = 'UTF-8';
    $mail->isSMTP();
    $mail->Host = $config['host'];
    $mail->Port = (int)$config['port'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['username'];
    $mail->Password = $config['password'];
    $mail->SMTPSecure = ($config['encryption'] ?? 'tls') === 'ssl'
        ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->setFrom($config['from_email'], $config['from_name']);
    $mail->addAddress($ticket['customer_email'], $ticket['customer_name'] ?? '');
    $mail->Subject = 'Vé xem phim ' . $ticket['ticket_code'];
    $mail->isHTML(true);
    $mail->Body = '<h2>Vé xem phim</h2><p>' . ticketEscape($ticket['movie_title'] ?: 'Cinema') .
        ' · ' . ticketEscape($ticket['show_date']) . ' ' . ticketEscape($ticket['start_time']) .
        '</p><p>Phòng ' . ticketEscape($ticket['room_name']) . ' · Ghế ' .
        ticketEscape($ticket['seats_text']) . '</p><p>Mã vé ' . ticketEscape($ticket['ticket_code']) .
        '</p><img width="140" height="140" src="cid:ticketqr" alt="QR vé"><p>Vé PDF được đính kèm.</p>';
    // Embed a PNG for mail clients that do not display SVG.
    $png = ticketQrPng($ticket['ticket_code']);
    $mail->addStringEmbeddedImage($png, 'ticketqr', 'ticket.png', 'base64', 'image/png');
    $mail->addStringAttachment($pdf, 'cinema-ticket.pdf', 'base64', 'application/pdf');
    $mail->AltBody = 'Vé ' . $ticket['ticket_code'] . ' — ' . ($ticket['movie_title'] ?? 'Cinema') .
        ' — Ghế ' . $ticket['seats_text'];
    $mail->send();
}
