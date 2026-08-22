<?php
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com'; 
    $mail->SMTPAuth   = true;
    $mail->Username   = 'milagrosoeventregistration@gmail.com';
    $mail->Password   = 'xmcxzymummieddsj';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );

    $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
    $mail->addAddress('recipient@example.com', 'Recipient Name');

    $mail->isHTML(true);
    $mail->Subject = 'Test Email - Milagroso Youth Event Registration';
    $mail->Body    = '
    <div style="font-family: Arial, sans-serif; padding: 20px; color: #334155;">
        <h2 style="color: #0284c7;">Email System Test Successful!</h2>
        <p>This is a test email sent manually using <b>PHPMailer</b> and your configured SMTP credentials.</p>
        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">
        <p style="font-size: 12px; color: #94a3b8;">Milagroso Youth Event Registration System</p>
    </div>';
    $mail->AltBody = 'This is a test email sent manually using PHPMailer.';

    $mail->send();
    echo '<div style="font-family: sans-serif; max-width: 500px; margin: 40px auto; padding: 20px; color: #16a34a; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; text-align: center;">';
    echo '<strong>Success:</strong> Message has been sent successfully using your password!';
    echo '</div>';

} catch (Exception $e) {
    echo '<div style="font-family: sans-serif; max-width: 500px; margin: 40px auto; padding: 20px; color: #dc2626; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; text-align: center;">';
    echo "<strong>Error:</strong> Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
    echo '</div>';
}
?>