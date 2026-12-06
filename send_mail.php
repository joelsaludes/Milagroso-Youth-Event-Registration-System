<?php
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/src/Users/google_calendar_helper.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_event_calendar_email(
    string $recipientEmail,
    string $recipientName,
    string $subject,
    string $headline,
    string $messageHtml,
    array $event = [],
    ?string $applicationStatus = 'Approved'
): bool {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'milagrosoeventregistration@gmail.com';
        $mail->Password = 'xmcxzymummieddsj';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ];

        $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
        $mail->addAddress($recipientEmail, $recipientName);

        $calendarButtonHtml = '';
        $calendarTextLine = '';

        if (!empty($event) && canShowGoogleCalendarButton($event, $applicationStatus)) {
            $calendarUrl = buildGoogleCalendarUrl($event);
            $safeUrl = htmlspecialchars($calendarUrl, ENT_QUOTES, 'UTF-8');
            $eventTitle = htmlspecialchars((string)($event['event_title'] ?? 'Event'), ENT_QUOTES, 'UTF-8');
            $calendarButtonHtml = '
            <div style="margin: 22px 0;">
                <a href="' . $safeUrl . '" target="_blank" rel="noopener noreferrer" style="display: inline-block; background: #193653; color: #ffffff; text-decoration: none; font-weight: bold; padding: 12px 20px; border-radius: 8px; font-size: 14px;">
                    Add to Google Calendar
                </a>
                <p style="font-size: 12px; color: #64748b; margin-top: 8px;">Save ' . $eventTitle . ' to your Google Calendar so you get notified before the event starts.</p>
            </div>';
            $calendarTextLine = "\nAdd to Google Calendar: " . $calendarUrl;
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = '
        <div style="font-family: Arial, sans-serif; padding: 20px; color: #334155; max-width: 600px;">
            <h2 style="color: #193653; margin-top: 0;">' . htmlspecialchars($headline, ENT_QUOTES, 'UTF-8') . '</h2>
            <p>Hello ' . htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8') . ',</p>
            <div>' . $messageHtml . '</div>
            ' . $calendarButtonHtml . '
            <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">
            <p style="font-size: 12px; color: #94a3b8; margin: 0;">Milagroso Youth Event Registration System</p>
        </div>';

        $plainBody = strip_tags($headline . "\n\nHello " . $recipientName . ",\n\n" . str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $messageHtml)) . $calendarTextLine . "\n\nMilagroso Youth Event Registration System";
        $mail->AltBody = trim($plainBody);

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'milagrosoeventregistration@gmail.com';
        $mail->Password = 'xmcxzymummieddsj';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ];

        $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
        $mail->addAddress('recipient@example.com', 'Recipient Name');

        $mail->isHTML(true);
        $mail->Subject = 'Test Email - Milagroso Youth Event Registration';
        $mail->Body = '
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
}