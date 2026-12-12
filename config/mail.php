<?php
// SMTP settings for PHPMailer (update with your Gmail or Mailtrap credentials)
define("MAIL_HOST", "smtp.mailtrap.io");
define("MAIL_PORT", 2525);
define("MAIL_USER", "your_smtp_username");
define("MAIL_PASS", "your_smtp_password");
define("MAIL_FROM", "no-reply@staysafe.bd");
define("MAIL_FROM_NAME", "StaySafe Bangladesh");

function sendBookingConfirmation($toEmail, $toName, $booking) {
    $autoload = __DIR__ . "/../vendor/autoload.php";
    if (!file_exists($autoload)) {
        return false;
    }

    require_once $autoload;

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = MAIL_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USER;
        $mail->Password = MAIL_PASS;
        $mail->Port = MAIL_PORT;

        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = "Booking Confirmed - " . $booking["hotel_name"] . " (#" . $booking["id"] . ")";
        $mail->Body = "
            <h3>Booking Confirmed</h3>
            <p>Hi " . htmlspecialchars($toName) . ",</p>
            <p>Your stay at <strong>" . htmlspecialchars($booking["hotel_name"]) . "</strong> is confirmed.</p>
            <ul>
                <li>Room: " . htmlspecialchars($booking["room_type"]) . "</li>
                <li>Check-in: " . htmlspecialchars($booking["check_in"]) . "</li>
                <li>Check-out: " . htmlspecialchars($booking["check_out"]) . "</li>
                <li>Total Paid: BDT " . number_format($booking["total_price"], 0) . "</li>
            </ul>
            <p>Thanks for booking with StaySafe.</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
