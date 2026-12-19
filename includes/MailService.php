<?php
/**
 * MailService: Sends HTML booking confirmation emails via PHPMailer.
 * Failures are logged with error_log() and never break or roll back a booking.
 */

use PHPMailer\PHPMailer\PHPMailer;

class MailService
{
    public static function sendBookingConfirmation(array $booking, string $toEmail, string $paymentSummary): bool
    {
        $cfg = require dirname(__DIR__) . '/config/mail.php';

        if (empty($cfg['user']) || empty($cfg['pass']) || !class_exists(PHPMailer::class)) {
            error_log('MailService skipped: SMTP credentials not configured or PHPMailer missing.');
            return false;
        }

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $cfg['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $cfg['user'];
            $mail->Password   = $cfg['pass'];
            $mail->SMTPSecure = $cfg['port'] === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $cfg['port'];

            $mail->setFrom($cfg['from'], $cfg['from_name']);
            $mail->addAddress($toEmail, $booking['guest_name']);

            $mail->isHTML(true);
            $mail->Subject = 'STAYSAFE Booking Confirmed - ' . $booking['booking_ref'];

            $ref = e($booking['booking_ref']);
            $hotel = e($booking['hotel_name']);
            $room = e($booking['room_name']);
            $checkIn = e(formatDate($booking['check_in']));
            $checkOut = e(formatDate($booking['check_out']));
            $guests = (int)$booking['guests'];
            $total = e(formatBDT($booking['total_amount']));
            $payText = e($paymentSummary);

            $mail->Body = "
                <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;'>
                    <div style='background:#0B6E6E;color:#ffffff;padding:20px 24px;'>
                        <h2 style='margin:0;letter-spacing:1px;'>STAYSAFE</h2>
                        <p style='margin:4px 0 0;font-size:13px;opacity:0.9;'>Travel Bangladesh. Stay safe.</p>
                    </div>
                    <div style='padding:24px;color:#12304A;'>
                        <h3 style='margin-top:0;'>Booking Confirmed!</h3>
                        <p>Dear " . e($booking['guest_name']) . ",</p>
                        <p>Your reservation has been confirmed. Here are your booking details:</p>
                        <table style='width:100%;border-collapse:collapse;margin:16px 0;'>
                            <tr><td style='padding:8px 0;border-bottom:1px solid #eee;'><strong>Booking Ref</strong></td><td style='padding:8px 0;border-bottom:1px solid #eee;'>{$ref}</td></tr>
                            <tr><td style='padding:8px 0;border-bottom:1px solid #eee;'><strong>Hotel</strong></td><td style='padding:8px 0;border-bottom:1px solid #eee;'>{$hotel}</td></tr>
                            <tr><td style='padding:8px 0;border-bottom:1px solid #eee;'><strong>Room</strong></td><td style='padding:8px 0;border-bottom:1px solid #eee;'>{$room}</td></tr>
                            <tr><td style='padding:8px 0;border-bottom:1px solid #eee;'><strong>Dates</strong></td><td style='padding:8px 0;border-bottom:1px solid #eee;'>{$checkIn} – {$checkOut}</td></tr>
                            <tr><td style='padding:8px 0;border-bottom:1px solid #eee;'><strong>Guests</strong></td><td style='padding:8px 0;border-bottom:1px solid #eee;'>{$guests}</td></tr>
                            <tr><td style='padding:8px 0;border-bottom:1px solid #eee;'><strong>Amount Paid</strong></td><td style='padding:8px 0;border-bottom:1px solid #eee;'>{$total}</td></tr>
                            <tr><td style='padding:8px 0;'><strong>Payment Method</strong></td><td style='padding:8px 0;'>{$payText}</td></tr>
                        </table>
                        <p style='font-size:13px;color:#555;'>Need to cancel? Visit <strong>My Bookings</strong> on STAYSAFE before your check-in date.</p>
                    </div>
                </div>
            ";
            $mail->AltBody = "STAYSAFE Booking Confirmed ({$booking['booking_ref']}) at {$booking['hotel_name']} ({$booking['room_name']}) from {$booking['check_in']} to {$booking['check_out']}. Total: {$booking['total_amount']} BDT.";

            $mail->send();
            return true;
        } catch (Throwable $e) {
            error_log('MailService error: ' . $e->getMessage());
            return false;
        }
    }
}
