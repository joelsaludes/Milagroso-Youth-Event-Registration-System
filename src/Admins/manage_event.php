<?php
$pageTitle = "Manage Event Hub";
require_once 'admin_header.php';

require_once '../../PHPMailer/src/Exception.php';
require_once '../../PHPMailer/src/PHPMailer.php';
require_once '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$eventId = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT e.*, c.category_name FROM events e LEFT JOIN event_categories c ON c.category_id = e.category_id WHERE e.event_id = ?");
$stmt->bind_param("i", $eventId);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    echo "<script>window.location.href='events_list.php';</script>";
    exit();
}

function buildConfiguredMailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'milagrosoeventregistration@gmail.com';
    $mail->Password   = 'xmcxzymummieddsj';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;
    $mail->CharSet    = PHPMailer::CHARSET_UTF8;
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );
    $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
    $mail->addReplyTo('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
    $mail->isHTML(true);
    return $mail;
}

$successMsg = '';
$errorMsg = '';
$currentDate = date('Y-m-d');
$isEventPassed = ($currentDate > $event['event_date']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send_participant_broadcast'])) {
        $broadcastSubject = trim($_POST['broadcast_subject'] ?? '');
        $broadcastMessage = trim($_POST['broadcast_message'] ?? '');
        $selectedUserIdsRaw = $_POST['recipient_user_ids'] ?? [];

        $selectedUserIds = [];
        if (is_array($selectedUserIdsRaw)) {
            foreach ($selectedUserIdsRaw as $uidVal) {
                $uidInt = intval($uidVal);
                if ($uidInt > 0 && !in_array($uidInt, $selectedUserIds, true)) {
                    $selectedUserIds[] = $uidInt;
                }
            }
        }

        if ($broadcastSubject === '' || $broadcastMessage === '') {
            $errorMsg = "Please enter both a subject and a message before sending the broadcast email.";
        } elseif (empty($selectedUserIds)) {
            $errorMsg = "Please select at least one participant to receive the broadcast email.";
        } else {
            $placeholders = implode(',', array_fill(0, count($selectedUserIds), '?'));
            $types = 'i' . str_repeat('i', count($selectedUserIds));
            $recSql = "
                SELECT DISTINCT u.user_id, u.first_name, u.last_name, u.email
                FROM event_applications ea
                JOIN users u ON ea.user_id = u.user_id
                WHERE ea.event_id = ?
                  AND ea.application_status IN ('Approved', 'Pending')
                  AND u.user_id IN ($placeholders)
                  AND u.email IS NOT NULL
                  AND TRIM(u.email) != ''
            ";
            $recStmt = $conn->prepare($recSql);
            $bindParams = array_merge([$eventId], $selectedUserIds);
            $recStmt->bind_param($types, ...$bindParams);
            $recStmt->execute();
            $recRes = $recStmt->get_result();

            $recipients = [];
            while ($rRow = $recRes->fetch_assoc()) {
                $cleanEmail = trim((string)$rRow['email']);
                if (filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
                    $rRow['email'] = $cleanEmail;
                    $recipients[] = $rRow;
                }
            }
            $recStmt->close();

            if (empty($recipients)) {
                $errorMsg = "No valid event participants with active email addresses were found for your selection.";
            } else {
                $formattedEventDate = !empty($event['event_date']) ? date('F j, Y', strtotime($event['event_date'])) : 'TBA';
                $formattedEventTime = !empty($event['start_time']) ? date('g:i A', strtotime($event['start_time'])) : '';
                if (!empty($event['end_time'])) {
                    $formattedEventTime .= ($formattedEventTime !== '' ? ' – ' : '') . date('g:i A', strtotime($event['end_time']));
                }
                $eventVenue = (string)($event['location'] ?? 'TBA');
                $eventTitleStr = (string)($event['event_title'] ?? 'Community Event');
                $systemNameSafe = setting_html('system_name');

                $sentCount = 0;
                $failedEmails = [];

                foreach ($recipients as $rcp) {
                    $rEmail = trim((string)$rcp['email']);
                    $rFirst = trim((string)($rcp['first_name'] ?? 'Youth Member'));
                    $rFullName = trim((string)(($rcp['first_name'] ?? '') . ' ' . ($rcp['last_name'] ?? '')));
                    if ($rFullName === '') {
                        $rFullName = $rFirst;
                    }
                    $rUid = intval($rcp['user_id']);

                    $safeFullName = htmlspecialchars($rFullName, ENT_QUOTES, 'UTF-8');
                    $safeSubject = htmlspecialchars($broadcastSubject, ENT_QUOTES, 'UTF-8');
                    $safeMessageHtml = nl2br(htmlspecialchars($broadcastMessage, ENT_QUOTES, 'UTF-8'));
                    $safeEventTitle = htmlspecialchars($eventTitleStr, ENT_QUOTES, 'UTF-8');
                    $safeSchedule = htmlspecialchars($formattedEventDate . ($formattedEventTime !== '' ? ' • ' . $formattedEventTime : ''), ENT_QUOTES, 'UTF-8');
                    $safeVenue = htmlspecialchars($eventVenue, ENT_QUOTES, 'UTF-8');

                    $plainBody = "Hello {$rFullName},\n\n"
                        . "Milagroso Youth Event Update: {$eventTitleStr}\n"
                        . "Date & Time: {$formattedEventDate}" . ($formattedEventTime !== '' ? " ({$formattedEventTime})" : "") . "\n"
                        . "Venue: {$eventVenue}\n\n"
                        . "{$broadcastMessage}\n\n"
                        . "Thank you for being an active part of our youth community. We look forward to seeing you!\n\n"
                        . "Warm regards,\nMilagroso Youth Event Registration Team";

                    try {
                        $mail = buildConfiguredMailer();
                        $mail->addAddress($rEmail, $rFullName);
                        $mail->Subject = $broadcastSubject;
                        $mail->AltBody = $plainBody;
                        $mail->Body = '
                        <!DOCTYPE html>
                        <html lang="en">
                        <head>
                            <meta charset="UTF-8">
                            <meta name="viewport" content="width=device-width, initial-scale=1.0">
                            <meta name="color-scheme" content="light dark">
                            <meta name="supported-color-schemes" content="light dark">
                            <title>' . $safeSubject . '</title>
                            <style>
                                :root {
                                    color-scheme: light dark;
                                    supported-color-schemes: light dark;
                                }
                                @media (prefers-color-scheme: dark) {
                                    .me-mail-outer { background-color: #111317 !important; color: #ffffff !important; }
                                    .me-mail-card { background-color: #181a1f !important; border-color: #2f3542 !important; }
                                    .me-mail-body { background-color: #181a1f !important; color: #ffffff !important; }
                                    .me-mail-text { color: #ffffff !important; }
                                    .me-mail-callout { background-color: #26160d !important; border-color: #ea580c !important; }
                                    .me-mail-meta { background-color: #121418 !important; border-color: #2f3542 !important; }
                                    .me-mail-footer { background-color: #121418 !important; border-top-color: #2f3542 !important; color: #ffffff !important; }
                                }
                            </style>
                        </head>
                        <body class="me-mail-outer" style="margin: 0; padding: 24px 14px; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
                            <div class="me-mail-card" style="max-width: 580px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.10);">
                                <div style="background: linear-gradient(135deg, #c2410c 0%, #ea580c 55%, #f97316 100%); padding: 26px 28px;">
                                    <div style="display: inline-block; background-color: #ffedd5; color: #7c2d12; font-size: 11px; font-weight: 800; letter-spacing: 0.9px; text-transform: uppercase; padding: 5px 12px; border-radius: 999px; margin-bottom: 12px; border: 1px solid #fdba74;">
                                        MILAGROSO YOUTH &bull; EVENT ANNOUNCEMENT
                                    </div>
                                    <h2 style="margin: 0; font-size: 22px; line-height: 1.28; font-weight: 800; color: #ffffff;">
                                        ' . $safeSubject . '
                                    </h2>
                                    <p style="margin: 8px 0 0 0; font-size: 13.5px; line-height: 1.45; font-weight: 600; color: #ffffff;">
                                        ' . $safeEventTitle . '
                                    </p>
                                </div>

                                <div class="me-mail-body" style="padding: 28px; background-color: #ffffff; color: #0f172a; line-height: 1.65;">
                                    <p class="me-mail-text" style="margin: 0 0 14px 0; font-size: 15px; color: #0f172a;">
                                        Hello <strong class="me-mail-text" style="color: #0f172a;">' . $safeFullName . '</strong>,
                                    </p>
                                    <p class="me-mail-text" style="margin: 0 0 18px 0; font-size: 14.5px; color: #0f172a;">
                                        We are pleased to share an important update regarding <strong style="color: #ea580c;">' . $safeEventTitle . '</strong>. Please review the announcement details below:
                                    </p>

                                    <div class="me-mail-callout" style="background-color: #fff7ed; border: 1.5px solid #fb923c; border-left: 5px solid #ea580c; border-radius: 14px; padding: 16px 18px; margin-bottom: 20px; color: #0f172a; font-size: 14.5px;">
                                        <div style="display: inline-block; background-color: #ea580c; color: #ffffff; font-size: 10.5px; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; padding: 3px 9px; border-radius: 6px; margin-bottom: 10px;">
                                            ANNOUNCEMENT &amp; HIGHLIGHTS
                                        </div>
                                        <div class="me-mail-text" style="color: #0f172a;">
                                            ' . $safeMessageHtml . '
                                        </div>
                                    </div>

                                    <table class="me-mail-meta" width="100%" cellpadding="8" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 20px; font-size: 13px;">
                                        <tr>
                                            <td class="me-mail-text" style="color: #475569; font-weight: 700; width: 28%;">Event</td>
                                            <td class="me-mail-text" style="color: #0f172a; font-weight: 700;">' . $safeEventTitle . '</td>
                                        </tr>
                                        <tr>
                                            <td class="me-mail-text" style="color: #475569; font-weight: 700;">Schedule</td>
                                            <td class="me-mail-text" style="color: #0f172a; font-weight: 700;">' . $safeSchedule . '</td>
                                        </tr>
                                        <tr>
                                            <td class="me-mail-text" style="color: #475569; font-weight: 700;">Venue</td>
                                            <td class="me-mail-text" style="color: #0f172a; font-weight: 700;">' . $safeVenue . '</td>
                                        </tr>
                                    </table>

                                    <p class="me-mail-text" style="margin: 0 0 18px 0; font-size: 14px; color: #0f172a;">
                                        Thank you for your continued support and participation. We look forward to seeing you there!
                                    </p>

                                    <p class="me-mail-text" style="margin: 0; font-size: 14px; color: #0f172a;">
                                        Warm regards,<br><strong class="me-mail-text" style="color: #0f172a;">' . $systemNameSafe . ' Team</strong>
                                    </p>
                                </div>

                                <div class="me-mail-footer" style="padding: 14px 28px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #0f172a; text-align: center;">
                                    Milagroso Youth Event Registration System &bull; Barangay Milagroso, Sogod, Southern Leyte
                                </div>
                            </div>
                        </body>
                        </html>';

                        $mail->send();
                        $sentCount++;

                        $logStmt = $conn->prepare("INSERT INTO email_logs (user_id, event_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, ?, 'Event Broadcast', ?, ?, 'Sent')");
                        if ($logStmt) {
                            $logStmt->bind_param("iisss", $rUid, $eventId, $rEmail, $broadcastSubject, $plainBody);
                            $logStmt->execute();
                            $logStmt->close();
                        }
                    } catch (Exception $e) {
                        $errDetail = isset($mail) && !empty($mail->ErrorInfo) ? $mail->ErrorInfo : $e->getMessage();
                        $failedEmails[] = $rEmail . ' (' . $errDetail . ')';
                        $logStmt = $conn->prepare("INSERT INTO email_logs (user_id, event_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, ?, 'Event Broadcast', ?, ?, 'Failed')");
                        if ($logStmt) {
                            $logStmt->bind_param("iisss", $rUid, $eventId, $rEmail, $broadcastSubject, $plainBody);
                            $logStmt->execute();
                            $logStmt->close();
                        }
                    }
                }

                if ($sentCount > 0 && empty($failedEmails)) {
                    $successMsg = "Broadcast email successfully delivered to {$sentCount} selected participant(s).";
                } elseif ($sentCount > 0 && !empty($failedEmails)) {
                    $successMsg = "Delivered to {$sentCount} participant(s), but failed for: " . implode(', ', $failedEmails);
                } else {
                    $errorMsg = "Broadcast email could not be sent: " . (!empty($failedEmails) ? implode('; ', $failedEmails) : 'SMTP delivery failed.');
                }
            }
        }
    } elseif (isset($_POST['upload_individual_cert'])) {
        $targetUserId = intval($_POST['target_user_id'] ?? 0);
        $fileKey = 'cert_file_' . $targetUserId;

        if ($targetUserId > 0 && isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES[$fileKey]['tmp_name'];
            $fileName = $_FILES[$fileKey]['name'];
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if ($fileExt === 'pdf') {
                $newPdfName = 'cert_user_' . $targetUserId . '_event_' . $eventId . '_' . time() . '.pdf';
                $uploadDir = __DIR__ . '/../../uploads/certificates/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $destination = $uploadDir . $newPdfName;

                if (move_uploaded_file($fileTmp, $destination)) {
                    $pdfDbPath = 'uploads/certificates/' . $newPdfName;

                    $checkExisting = $conn->prepare("SELECT certificate_pdf FROM participant_certificates WHERE event_id = ? AND user_id = ?");
                    $checkExisting->bind_param("ii", $eventId, $targetUserId);
                    $checkExisting->execute();
                    $exRes = $checkExisting->get_result()->fetch_assoc();
                    $checkExisting->close();

                    if ($exRes) {
                        $oldPath = __DIR__ . '/../../' . $exRes['certificate_pdf'];
                        if (file_exists($oldPath)) { @unlink($oldPath); }
                        $upStmt = $conn->prepare("UPDATE participant_certificates SET certificate_pdf = ? WHERE event_id = ? AND user_id = ?");
                        $upStmt->bind_param("sii", $pdfDbPath, $eventId, $targetUserId);
                        $upStmt->execute();
                        $upStmt->close();
                    } else {
                        $insStmt = $conn->prepare("INSERT INTO participant_certificates (event_id, user_id, certificate_pdf) VALUES (?, ?, ?)");
                        $insStmt->bind_param("iis", $eventId, $targetUserId, $pdfDbPath);
                        $insStmt->execute();
                        $insStmt->close();
                    }

                    $successMsg = "Participant certificate uploaded successfully!";

                    $notifTitle = "Certificate Available!";
                    $notifMsg = "Your official participation certificate for " . $event['event_title'] . " is now available. You can view and download it in your Badges & Certificates page.";
                    $notifType = "certificate";

                    $insNotif = $conn->prepare("INSERT INTO notifications (title, message, notification_type, created_at) VALUES (?, ?, ?, NOW())");
                    $insNotif->bind_param("sss", $notifTitle, $notifMsg, $notifType);
                    $insNotif->execute();
                    $newNotifId = $conn->insert_id;
                    $insNotif->close();

                    $insRecip = $conn->prepare("INSERT INTO notification_recipients (notification_id, user_id, is_read) VALUES (?, ?, 0)");
                    $insRecip->bind_param("ii", $newNotifId, $targetUserId);
                    $insRecip->execute();
                    $insRecip->close();

                    $uQuery = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE user_id = ?");
                    $uQuery->bind_param("i", $targetUserId);
                    $uQuery->execute();
                    $pUser = $uQuery->get_result()->fetch_assoc();
                    $uQuery->close();

                    if ($pUser && filter_var(trim((string)$pUser['email']), FILTER_VALIDATE_EMAIL)) {
                        $pEmail = trim((string)$pUser['email']);
                        $pFirst = trim((string)($pUser['first_name'] ?? 'Youth Member'));
                        $pFullName = trim((string)(($pUser['first_name'] ?? '') . ' ' . ($pUser['last_name'] ?? '')));
                        if ($pFullName === '') {
                            $pFullName = $pFirst;
                        }

                        $safeFullName = htmlspecialchars($pFullName, ENT_QUOTES, 'UTF-8');
                        $safeEventTitle = htmlspecialchars((string)$event['event_title'], ENT_QUOTES, 'UTF-8');
                        $safeEventDate = !empty($event['event_date']) ? htmlspecialchars(date('F j, Y', strtotime($event['event_date'])), ENT_QUOTES, 'UTF-8') : 'TBA';
                        $safeVenue = htmlspecialchars((string)($event['location'] ?? 'TBA'), ENT_QUOTES, 'UTF-8');
                        $systemNameSafe = setting_html('system_name');
                        $certSubject = 'Your Official Certificate for ' . $event['event_title'] . ' - ' . setting('system_short_name');
                        $safeCertSubject = htmlspecialchars($certSubject, ENT_QUOTES, 'UTF-8');

                        $certPlainBody = "Hello {$pFullName},\n\n"
                            . "Congratulations! Your official participation certificate for '{$event['event_title']}' is now ready and uploaded to your Milagroso Youth Event Registration account.\n\n"
                            . "Event: {$event['event_title']}\n"
                            . "Date: " . (!empty($event['event_date']) ? date('F j, Y', strtotime($event['event_date'])) : 'TBA') . "\n"
                            . "Venue: " . ($event['location'] ?? 'TBA') . "\n\n"
                            . "Log in to your youth portal and visit the Badges & Certificates section to view and download your PDF certificate.\n\n"
                            . "Warm regards,\nMilagroso Youth Event Registration Team";

                        try {
                            $mail = buildConfiguredMailer();
                            $mail->addAddress($pEmail, $pFullName);
                            $mail->Subject = $certSubject;
                            $mail->AltBody = $certPlainBody;
                            $mail->Body = '
                            <!DOCTYPE html>
                            <html lang="en">
                            <head>
                                <meta charset="UTF-8">
                                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                                <meta name="color-scheme" content="light dark">
                                <meta name="supported-color-schemes" content="light dark">
                                <title>' . $safeCertSubject . '</title>
                                <style>
                                    :root {
                                        color-scheme: light dark;
                                        supported-color-schemes: light dark;
                                    }
                                    @media (prefers-color-scheme: dark) {
                                        .cert-mail-outer { background-color: #111317 !important; color: #ffffff !important; }
                                        .cert-mail-card { background-color: #181a1f !important; border-color: #2f3542 !important; }
                                        .cert-mail-body { background-color: #181a1f !important; color: #ffffff !important; }
                                        .cert-mail-text { color: #ffffff !important; }
                                        .cert-mail-badge-box { background-color: #26160d !important; border-color: #ea580c !important; }
                                        .cert-mail-meta { background-color: #121418 !important; border-color: #2f3542 !important; }
                                        .cert-mail-footer { background-color: #121418 !important; border-top-color: #2f3542 !important; color: #ffffff !important; }
                                    }
                                </style>
                            </head>
                            <body class="cert-mail-outer" style="margin: 0; padding: 24px 14px; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
                                <div class="cert-mail-card" style="max-width: 580px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.10);">
                                    <div style="background: linear-gradient(135deg, #9a3412 0%, #ea580c 52%, #f59e0b 100%); padding: 28px 28px;">
                                        <div style="display: inline-block; background-color: #fef3c7; color: #78350f; font-size: 11px; font-weight: 800; letter-spacing: 0.9px; text-transform: uppercase; padding: 5px 12px; border-radius: 999px; margin-bottom: 12px; border: 1px solid #fcd34d;">
                                            MILAGROSO YOUTH &bull; CERTIFICATE ISSUED
                                        </div>
                                        <h2 style="margin: 0; font-size: 22px; line-height: 1.28; font-weight: 800; color: #ffffff;">
                                            Your Official Certificate Is Ready!
                                        </h2>
                                        <p style="margin: 8px 0 0 0; font-size: 13.5px; line-height: 1.45; font-weight: 600; color: #ffffff;">
                                            ' . $safeEventTitle . '
                                        </p>
                                    </div>

                                    <div class="cert-mail-body" style="padding: 28px; background-color: #ffffff; color: #0f172a; line-height: 1.65;">
                                        <p class="cert-mail-text" style="margin: 0 0 14px 0; font-size: 15px; color: #0f172a;">
                                            Warm greetings, <strong class="cert-mail-text" style="color: #0f172a;">' . $safeFullName . '</strong>!
                                        </p>
                                        <p class="cert-mail-text" style="margin: 0 0 18px 0; font-size: 14.5px; color: #0f172a;">
                                            Thank you for your active participation and contribution in <strong style="color: #ea580c;">' . $safeEventTitle . '</strong>. Your official certificate has been uploaded and is now available in your portal account.
                                        </p>

                                        <div class="cert-mail-badge-box" style="background-color: #fff7ed; border: 1.5px solid #fb923c; border-left: 5px solid #d97706; border-radius: 14px; padding: 16px 18px; margin-bottom: 20px; color: #0f172a; font-size: 14px;">
                                            <div style="display: inline-block; background-color: #d97706; color: #ffffff; font-size: 10.5px; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; padding: 3px 9px; border-radius: 6px; margin-bottom: 8px;">
                                                HOW TO ACCESS YOUR CERTIFICATE
                                            </div>
                                            <div class="cert-mail-text" style="color: #0f172a;">
                                                Log in to your <strong>Milagroso Youth Event Registration</strong> account and open <strong>Badges &amp; Certificates</strong> to view and download your PDF copy anytime.
                                            </div>
                                        </div>

                                        <table class="cert-mail-meta" width="100%" cellpadding="8" cellspacing="0" border="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 20px; font-size: 13px;">
                                            <tr>
                                                <td class="cert-mail-text" style="color: #475569; font-weight: 700; width: 28%;">Event</td>
                                                <td class="cert-mail-text" style="color: #0f172a; font-weight: 700;">' . $safeEventTitle . '</td>
                                            </tr>
                                            <tr>
                                                <td class="cert-mail-text" style="color: #475569; font-weight: 700;">Event Date</td>
                                                <td class="cert-mail-text" style="color: #0f172a; font-weight: 700;">' . $safeEventDate . '</td>
                                            </tr>
                                            <tr>
                                                <td class="cert-mail-text" style="color: #475569; font-weight: 700;">Venue</td>
                                                <td class="cert-mail-text" style="color: #0f172a; font-weight: 700;">' . $safeVenue . '</td>
                                            </tr>
                                        </table>

                                        <p class="cert-mail-text" style="margin: 0 0 18px 0; font-size: 14px; color: #0f172a;">
                                            We appreciate your time, effort, and commitment to our youth programs. Keep shining and inspiring our community!
                                        </p>

                                        <p class="cert-mail-text" style="margin: 0; font-size: 14px; color: #0f172a;">
                                            With gratitude,<br><strong class="cert-mail-text" style="color: #0f172a;">' . $systemNameSafe . ' Team</strong>
                                        </p>
                                    </div>

                                    <div class="cert-mail-footer" style="padding: 14px 28px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #0f172a; text-align: center;">
                                        Milagroso Youth Event Registration System &bull; Barangay Milagroso, Sogod, Southern Leyte
                                    </div>
                                </div>
                            </body>
                            </html>';

                            $mail->send();
                            $logStmt = $conn->prepare("INSERT INTO email_logs (user_id, event_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, ?, 'Certificate Issued', ?, ?, 'Sent')");
                            if ($logStmt) {
                                $logStmt->bind_param("iisss", $targetUserId, $eventId, $pEmail, $certSubject, $certPlainBody);
                                $logStmt->execute();
                                $logStmt->close();
                            }
                        } catch (Exception $e) {
                            $logStmt = $conn->prepare("INSERT INTO email_logs (user_id, event_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, ?, 'Certificate Issued', ?, ?, 'Failed')");
                            if ($logStmt) {
                                $logStmt->bind_param("iisss", $targetUserId, $eventId, $pEmail, $certSubject, $certPlainBody);
                                $logStmt->execute();
                                $logStmt->close();
                            }
                        }
                    }
                } else {
                    $errorMsg = "Failed to move uploaded PDF file.";
                }
            } else {
                $errorMsg = "Only PDF files are permitted.";
            }
        } else {
            $errorMsg = "Please choose a valid PDF file.";
        }
    } elseif (isset($_POST['delete_individual_cert'])) {
        $targetUserId = intval($_POST['target_user_id'] ?? 0);
        $getCert = $conn->prepare("SELECT certificate_pdf FROM participant_certificates WHERE event_id = ? AND user_id = ?");
        $getCert->bind_param("ii", $eventId, $targetUserId);
        $getCert->execute();
        $cRes = $getCert->get_result()->fetch_assoc();
        $getCert->close();

        if ($cRes) {
            $fullPath = __DIR__ . '/../../' . $cRes['certificate_pdf'];
            if (file_exists($fullPath)) { @unlink($fullPath); }
            $delStmt = $conn->prepare("DELETE FROM participant_certificates WHERE event_id = ? AND user_id = ?");
            $delStmt->bind_param("ii", $eventId, $targetUserId);
            $delStmt->execute();
            $delStmt->close();
            $successMsg = "Certificate deleted successfully.";
        }
    }
}

$countsQ = $conn->query("SELECT 
    SUM(CASE WHEN application_status = 'Pending' THEN 1 ELSE 0 END) AS pending_count,
    SUM(CASE WHEN application_status = 'Approved' THEN 1 ELSE 0 END) AS approved_count,
    SUM(CASE WHEN application_status = 'Declined' THEN 1 ELSE 0 END) AS declined_count
    FROM event_applications WHERE event_id = $eventId");
$stats = $countsQ->fetch_assoc();

$allApprovedStmt = $conn->prepare("
    SELECT DISTINCT u.user_id, u.first_name, u.last_name, u.email, ea.application_status
    FROM event_applications ea
    JOIN users u ON ea.user_id = u.user_id
    WHERE ea.event_id = ? AND ea.application_status IN ('Approved', 'Pending')
    ORDER BY u.first_name ASC, u.last_name ASC
");
$allApprovedStmt->bind_param("i", $eventId);
$allApprovedStmt->execute();
$allApprovedParticipants = $allApprovedStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$allApprovedStmt->close();

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$searchQuery = trim($_GET['search'] ?? '');
$searchParam = "%{$searchQuery}%";

$partListStmt = $conn->prepare("
    SELECT u.*, 
           (SELECT attendance_status FROM attendance a WHERE a.user_id = u.user_id AND a.event_id = ? LIMIT 1) AS attendance_status,
           (SELECT certificate_pdf FROM participant_certificates pc WHERE pc.event_id = ? AND pc.user_id = u.user_id LIMIT 1) AS cert_pdf
    FROM event_applications ea
    JOIN users u ON ea.user_id = u.user_id
    WHERE ea.event_id = ? AND ea.application_status = 'Approved'
    AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)
    LIMIT ? OFFSET ?
");
$partListStmt->bind_param("iiissiii", $eventId, $eventId, $eventId, $searchParam, $searchParam, $searchParam, $limit, $offset);
$partListStmt->execute();
$participantsRes = $partListStmt->get_result();

$countTotalStmt = $conn->prepare("
    SELECT COUNT(*) AS cnt
    FROM event_applications ea
    JOIN users u ON ea.user_id = u.user_id
    WHERE ea.event_id = ? AND ea.application_status = 'Approved'
    AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)
");
$countTotalStmt->bind_param("iiss", $eventId, $searchParam, $searchParam, $searchParam);
$countTotalStmt->execute();
$totalParticipants = (int)$countTotalStmt->get_result()->fetch_assoc()['cnt'];
$countTotalStmt->close();
$totalPages = ceil($totalParticipants / $limit);
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="../../CSS/Admins/manage_event.css">

<style>
    .btn-hub.back {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
    }
    .btn-hub.back:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .custom-file-upload {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f1f5f9;
        color: #334155;
        padding: 6px 12px;
        border-radius: 6px;
        border: 1px dashed #cbd5e1;
        cursor: pointer;
        font-size: 0.78rem;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    .custom-file-upload:hover {
        background: #e2e8f0;
        border-color: #94a3b8;
    }
    .participant-name-link {
        color: #0f172a;
        text-decoration: none;
        font-weight: 700;
        cursor: pointer;
        transition: color 0.2s ease;
    }
    .participant-name-link:hover {
        color: #0284c7;
        text-decoration: underline;
    }
    .participants-toolbar-controls {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .btn-broadcast-trigger {
        background: #0f172a;
        color: #ffffff;
        border: none;
        padding: 10px 14px;
        border-radius: 8px;
        font-size: 0.86rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.2s ease;
    }
    .btn-broadcast-trigger:hover {
        background: #f25c43;
    }
    .broadcast-field-group {
        margin-bottom: 14px;
        text-align: left;
    }
    .broadcast-field-group label {
        display: block;
        font-size: 0.82rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 6px;
    }
    .broadcast-input,
    .broadcast-textarea {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.88rem;
        font-family: inherit;
        color: #0f172a;
        background: #f8fafc;
    }
    .broadcast-input:focus,
    .broadcast-textarea:focus {
        outline: none;
        border-color: #f25c43;
        background: #ffffff;
    }
    .recipient-selector-box {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
        padding: 10px 12px;
        max-height: 170px;
        overflow-y: auto;
    }
    .recipient-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 8px;
        font-size: 0.78rem;
        color: #475569;
    }
    .recipient-mini-btn {
        background: #e2e8f0;
        color: #0f172a;
        border: none;
        border-radius: 6px;
        padding: 3px 8px;
        font-size: 0.74rem;
        font-weight: 700;
        cursor: pointer;
    }
    .recipient-option-row {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 4px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 0.84rem;
        color: #1e293b;
        cursor: pointer;
    }
    .recipient-option-row:last-child {
        border-bottom: none;
    }
    .btn-broadcast-submit {
        width: 100%;
        background: #f25c43;
        color: #ffffff;
        border: none;
        padding: 11px 16px;
        border-radius: 8px;
        font-size: 0.9rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s ease;
    }
    .btn-broadcast-submit.is-blurred-disabled,
    .btn-broadcast-submit:disabled {
        filter: blur(1.2px);
        opacity: 0.45;
        cursor: not-allowed;
        pointer-events: none;
    }
    .modal-overlay-custom {
        display: none;
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(15, 23, 42, 0.6);
        z-index: 9999;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }
    .modal-card-custom {
        background: #ffffff;
        border-radius: 16px;
        width: 100%;
        max-width: 500px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        overflow: hidden;
        animation: modalScaleUp 0.25s ease;
    }
    @keyframes modalScaleUp {
        from { transform: scale(0.95); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    .modal-header-custom {
        background: #0f172a;
        color: #ffffff;
        padding: 16px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .modal-body-custom {
        padding: 24px;
        max-height: 75vh;
        overflow-y: auto;
    }
</style>

<div class="manage-hub-container">
    <div class="hub-header-card">
        <div>
            <span class="badge-cat"><?= htmlspecialchars($event['category_name'] ?? 'General') ?></span>
            <h2><?= htmlspecialchars($event['event_title']) ?></h2>
            <p><i class="fa-regular fa-calendar"></i> <?= date('M d, Y', strtotime($event['event_date'])) ?> | <i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($event['location']) ?></p>
        </div>
        <div class="hub-actions">
            <a href="events_list.php" class="btn-hub back">
                <i class="fa-solid fa-arrow-left"></i> Back to Events
            </a>
            <?php if ($event['participation_type'] === 'Team-Based'): ?>
                <a href="manage_teams.php?event_id=<?= $eventId ?>" class="btn-hub team">
                    <i class="fa-solid fa-people-group"></i> Manage Teams
                </a>
            <?php endif; ?>
            <a href="attendance.php?event_id=<?= $eventId ?>" class="btn-hub attendance">
                <i class="fa-solid fa-clipboard-user"></i> Attendance Sheet
            </a>
            <a href="edit_event.php?id=<?= $eventId ?>" class="btn-hub edit">
                <i class="fa-solid fa-pen"></i> Edit Event
            </a>
        </div>
    </div>

    <div class="hub-stats-grid">
        <div class="h-stat-card">
            <h3><?= $stats['approved_count'] ?? 0 ?> / <?= $event['maximum_participants'] ?></h3>
            <p>Approved Participants</p>
        </div>
        <div class="h-stat-card">
            <h3 class="text-warning"><?= $stats['pending_count'] ?? 0 ?></h3>
            <p>Pending Applications</p>
        </div>
        <div class="h-stat-card">
            <h3 class="text-danger"><?= $stats['declined_count'] ?? 0 ?></h3>
            <p>Declined Applications</p>
        </div>
        <div class="h-stat-card">
            <?php 
                $displayMode = ($event['participation_type'] === '0' || empty($event['participation_type'])) ? 'Individual' : $event['participation_type'];
            ?>
            <h3><?= htmlspecialchars($displayMode) ?></h3>
            <p>Participation Mode</p>
        </div>
    </div>

    <div class="hub-section-card" style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 24px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); margin-bottom: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 20px;">
            <h3 style="font-size: 1.1rem; font-weight: 700; color: #0f172a; margin: 0;"><i class="fa-solid fa-users" style="color: #0284c7;"></i> Approved Participants & Certificates (<?= $totalParticipants ?>)</h3>
            
            <div class="participants-toolbar-controls">
                <div style="position: relative; width: 260px;">
                    <i class="fa-solid fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                    <input type="text" id="liveSearchInput" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search participant name..." style="width: 100%; padding: 10px 14px 10px 38px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; outline: none; background: #f8fafc;">
                </div>
                <button type="button" class="btn-broadcast-trigger" onclick="openBroadcastModal()">
                    <i class="fa-solid fa-bullhorn"></i> Broadcast Email
                </button>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="border-bottom: 2px solid #e2e8f0; color: #64748b; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px;">
                        <th style="padding: 12px 10px;">Participant</th>
                        <th style="padding: 12px 10px;">Age & Gender</th>
                        <th style="padding: 12px 10px;">Attendance Status</th>
                        <th style="padding: 12px 10px;">Individual Certificate (PDF)</th>
                    </tr>
                </thead>
                <tbody id="participantsTableBody">
                    <?php if ($participantsRes->num_rows > 0): ?>
                        <?php while ($p = $participantsRes->fetch_assoc()): ?>
                            <?php
                                $age = 'N/A';
                                if (!empty($p['birthday'])) {
                                    $dob = new DateTime($p['birthday']);
                                    $now = new DateTime();
                                    $age = $dob->diff($now)->y;
                                }
                                $pPic = !empty($p['profile_picture']) ? '../../' . ltrim($p['profile_picture'], '/') : '';
                                $status = $p['attendance_status'];
                                $certPdf = $p['cert_pdf'];
                            ?>
                            <tr style="border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; color: #1e293b;">
                                <td style="padding: 14px 10px; display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 42px; height: 42px; border-radius: 50%; background: #e2e8f0; overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid #cbd5e1;">
                                        <?php if (!empty($pPic) && file_exists(__DIR__ . '/../../' . str_replace('../../', '', $pPic))): ?>
                                            <img src="<?= htmlspecialchars($pPic, ENT_QUOTES, 'UTF-8') ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php else: ?>
                                            <i class="fa-solid fa-user" style="color: #64748b;"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <a href="javascript:void(0);" class="participant-name-link" onclick='openParticipantModal(<?= json_encode($p) ?>, "<?= $age ?>", "<?= $pPic ?>")'>
                                            <?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?>
                                        </a>
                                        <span style="display: block; font-size: 0.78rem; color: #64748b;"><?= htmlspecialchars($p['email']) ?></span>
                                    </div>
                                </td>
                                <td style="padding: 14px 10px; color: #475569;">
                                    <?= $age !== 'N/A' ? $age . ' yrs old' : 'N/A' ?> &bull; <?= htmlspecialchars($p['gender'] ?? 'N/A') ?>
                                </td>
                                <td style="padding: 14px 10px;">
                                    <?php if ($status === 'Present'): ?>
                                        <span style="background: #dcfce7; color: #16a34a; padding: 4px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 700;">Present</span>
                                    <?php elseif ($status === 'Absent'): ?>
                                        <span style="background: #fee2e2; color: #dc2626; padding: 4px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 700;">Absent</span>
                                    <?php else: ?>
                                        <span style="background: #f1f5f9; color: #64748b; padding: 4px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 700;">Not Marked</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 14px 10px;">
                                    <?php if (!empty($certPdf)): ?>
                                        <div style="display: flex; gap: 8px; align-items: center;">
                                            <a href="../../<?= htmlspecialchars($certPdf) ?>" target="_blank" style="background: #0284c7; color: #fff; padding: 6px 10px; border-radius: 6px; text-decoration: none; font-size: 0.78rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fa-solid fa-eye"></i> View PDF
                                            </a>
                                            <form action="manage_event.php?id=<?= $eventId ?>" method="POST" id="delCert_<?= $p['user_id'] ?>" style="margin: 0;">
                                                <input type="hidden" name="target_user_id" value="<?= $p['user_id'] ?>">
                                                <input type="hidden" name="delete_individual_cert" value="1">
                                                <button type="button" onclick="confirmDeleteIndividualCert(<?= $p['user_id'] ?>)" style="background: #fee2e2; color: #dc2626; border: none; padding: 6px 10px; border-radius: 6px; font-size: 0.78rem; font-weight: 600; cursor: pointer;">
                                                    <i class="fa-solid fa-trash"></i> Remove
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <form action="manage_event.php?id=<?= $eventId ?>" method="POST" enctype="multipart/form-data" style="display: flex; gap: 6px; align-items: center; margin: 0;">
                                            <input type="hidden" name="target_user_id" value="<?= $p['user_id'] ?>">
                                            <label class="custom-file-upload">
                                                <i class="fa-solid fa-file-arrow-up"></i> <span id="fileName_<?= $p['user_id'] ?>">Choose PDF</span>
                                                <input type="file" name="cert_file_<?= $p['user_id'] ?>" accept=".pdf" required style="display: none;" onchange="updateFileName(this, <?= $p['user_id'] ?>)">
                                            </label>
                                            <button type="submit" name="upload_individual_cert" style="background: #f25c43; color: #fff; border: none; padding: 7px 12px; border-radius: 6px; font-size: 0.78rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;" title="Upload PDF Certificate">
                                                <i class="fa-solid fa-upload"></i> Upload
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 30px; color: #64748b; font-style: italic;">No approved participants found for this event.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div style="display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 20px;">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="manage_event.php?id=<?= $eventId ?>&page=<?= $i ?>&search=<?= urlencode($searchQuery) ?>" style="padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 0.85rem; font-weight: 600; background: <?= $page == $i ? '#0f172a' : '#f1f5f9' ?>; color: <?= $page == $i ? '#ffffff' : '#475569' ?>;">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="hub-section-card">
        <div class="section-title">
            <h3>Quick Actions & Shortcuts</h3>
        </div>
        <div class="shortcuts-grid">
            <a href="applications_list.php?event_id=<?= $eventId ?>" class="shortcut-box">
                <i class="fa-solid fa-file-signature"></i>
                <div>
                    <h4>Review Applications</h4>
                    <p>Approve or decline pending youth registrations for this specific event.</p>
                </div>
            </a>
            <a href="attendance.php?event_id=<?= $eventId ?>" class="shortcut-box">
                <i class="fa-solid fa-user-check"></i>
                <div>
                    <h4>Record Attendance</h4>
                    <p>Mark participant presence or export sign-in sheets for printing.</p>
                </div>
            </a>
            <?php if ($event['participation_type'] === 'Team-Based'): ?>
                <a href="manage_teams.php?event_id=<?= $eventId ?>" class="shortcut-box">
                    <i class="fa-solid fa-shield-halved"></i>
                    <div>
                        <h4>Organize Teams</h4>
                        <p>Group approved participants into competing teams and assign team leaders.</p>
                    </div>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="broadcastEmailModal" class="modal-overlay-custom">
    <div class="modal-card-custom">
        <div class="modal-header-custom">
            <h3 style="margin: 0; font-size: 1.05rem;"><i class="fa-solid fa-bullhorn"></i> Promotional Event Broadcast</h3>
            <button type="button" onclick="closeBroadcastModal()" style="background: none; border: none; color: #fff; font-size: 1.2rem; cursor: pointer;"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body-custom">
            <form action="manage_event.php?id=<?= $eventId ?>" method="POST" id="broadcastEmailForm">
                <div class="broadcast-field-group">
                    <label>Select Recipients (Approved / Pending Participants)</label>
                    <div class="recipient-toolbar">
                        <span id="selectedRecipientCountText">0 selected</span>
                        <div style="display: flex; gap: 6px;">
                            <button type="button" class="recipient-mini-btn" onclick="toggleAllRecipients(true)">Select All</button>
                            <button type="button" class="recipient-mini-btn" onclick="toggleAllRecipients(false)">Clear</button>
                        </div>
                    </div>
                    <div class="recipient-selector-box">
                        <?php if (!empty($allApprovedParticipants)): ?>
                            <?php foreach ($allApprovedParticipants as $ap): ?>
                                <?php $apId = intval($ap['user_id']); ?>
                                <label class="recipient-option-row">
                                    <input type="checkbox" name="recipient_user_ids[]" value="<?= $apId ?>" class="broadcast-recipient-checkbox" onchange="updateBroadcastButtonState()">
                                    <span>
                                        <strong><?= htmlspecialchars(trim(($ap['first_name'] ?? '') . ' ' . ($ap['last_name'] ?? '')), ENT_QUOTES, 'UTF-8') ?></strong>
                                        <small style="color: #64748b;">(<?= htmlspecialchars($ap['email'] ?? '', ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($ap['application_status'] ?? 'Approved', ENT_QUOTES, 'UTF-8') ?>)</small>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="font-size: 0.82rem; color: #64748b; padding: 6px 0;">No participants available for this event.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="broadcast-field-group">
                    <label for="broadcastSubjectInput">Email Subject *</label>
                    <input type="text" id="broadcastSubjectInput" name="broadcast_subject" class="broadcast-input" placeholder="e.g., Don't Miss Out: Tournament Brackets & Call Time" oninput="updateBroadcastButtonState()">
                </div>

                <div class="broadcast-field-group">
                    <label for="broadcastMessageInput">Promotional / Event Message *</label>
                    <textarea id="broadcastMessageInput" name="broadcast_message" rows="4" class="broadcast-textarea" placeholder="Write your event highlight, reminder, or announcement..." oninput="updateBroadcastButtonState()"></textarea>
                </div>

                <button type="submit" name="send_participant_broadcast" id="broadcastSubmitBtn" class="btn-broadcast-submit is-blurred-disabled" disabled>
                    <i class="fa-solid fa-paper-plane"></i> Broadcast Email
                </button>
            </form>
        </div>
    </div>
</div>

<div id="participantModal" class="modal-overlay-custom">
    <div class="modal-card-custom">
        <div class="modal-header-custom">
            <h3 style="margin: 0; font-size: 1.1rem;"><i class="fa-solid fa-user-gear"></i> Participant Profile Details</h3>
            <button type="button" onclick="closeParticipantModal()" style="background: none; border: none; color: #fff; font-size: 1.2rem; cursor: pointer;"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body-custom" style="text-align: center;">
            <div id="modalAvatarContainer" style="width: 90px; height: 90px; border-radius: 50%; background: #e2e8f0; margin: 0 auto 15px auto; overflow: hidden; display: flex; align-items: center; justify-content: center; border: 2px solid #cbd5e1;">
                <i class="fa-solid fa-user" style="font-size: 2.5rem; color: #64748b;"></i>
            </div>
            <h2 id="modalFullName" style="margin: 0 0 5px 0; color: #0f172a; font-size: 1.3rem;">-</h2>
            <p id="modalEmail" style="margin: 0 0 20px 0; color: #64748b; font-size: 0.9rem;">-</p>

            <div style="text-align: left; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 15px; display: grid; gap: 10px;">
                <div><strong>Age & Gender:</strong> <span id="modalAgeGender">-</span></div>
                <div><strong>Contact Number:</strong> <span id="modalContact">-</span></div>
                <div><strong>Birthday:</strong> <span id="modalBirthday">-</span></div>
                <div><strong>Address:</strong> <span id="modalAddress">-</span></div>
                <div><strong>Civil Status:</strong> <span id="modalCivilStatus">-</span></div>
                <div><strong>Youth Classification:</strong> <span id="modalClassification">-</span></div>
                <div><strong>SK Voter:</strong> <span id="modalSkVoter">-</span></div>
            </div>
        </div>
    </div>
</div>

<script>
    function openBroadcastModal() {
        const modal = document.getElementById('broadcastEmailModal');
        if (modal) {
            modal.style.display = 'flex';
            updateBroadcastButtonState();
        }
    }

    function closeBroadcastModal() {
        const modal = document.getElementById('broadcastEmailModal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    function toggleAllRecipients(checked) {
        document.querySelectorAll('.broadcast-recipient-checkbox').forEach(cb => {
            cb.checked = checked;
        });
        updateBroadcastButtonState();
    }

    function updateBroadcastButtonState() {
        const subjectEl = document.getElementById('broadcastSubjectInput');
        const messageEl = document.getElementById('broadcastMessageInput');
        const submitBtn = document.getElementById('broadcastSubmitBtn');
        const countLabel = document.getElementById('selectedRecipientCountText');
        const checkedBoxes = document.querySelectorAll('.broadcast-recipient-checkbox:checked');

        const selectedCount = checkedBoxes ? checkedBoxes.length : 0;
        if (countLabel) {
            countLabel.textContent = selectedCount + ' selected';
        }

        const hasSubject = subjectEl && subjectEl.value.trim().length > 0;
        const hasMessage = messageEl && messageEl.value.trim().length > 0;
        const hasRecipients = selectedCount > 0;

        const isReady = hasSubject && hasMessage && hasRecipients;
        if (submitBtn) {
            submitBtn.disabled = !isReady;
            submitBtn.classList.toggle('is-blurred-disabled', !isReady);
        }
    }

    function updateFileName(input, userId) {
        const span = document.getElementById('fileName_' + userId);
        if (input.files && input.files[0]) {
            span.textContent = input.files[0].name;
            span.style.color = '#0284c7';
            span.style.fontWeight = '700';
        } else {
            span.textContent = 'Choose PDF';
            span.style.color = 'inherit';
            span.style.fontWeight = '600';
        }
    }

    function openParticipantModal(p, ageStr, picUrl) {
        document.getElementById('modalFullName').textContent = (p.first_name || '') + ' ' + (p.last_name || '');
        document.getElementById('modalEmail').textContent = p.email || 'N/A';
        document.getElementById('modalAgeGender').textContent = (ageStr !== 'N/A' ? ageStr + ' yrs old' : 'N/A') + ' • ' + (p.gender || 'N/A');
        document.getElementById('modalContact').textContent = p.contact_number || 'N/A';
        document.getElementById('modalBirthday').textContent = p.birthday || 'N/A';
        document.getElementById('modalAddress').textContent = (p.barangay_address || '') + (p.purok ? ', ' + p.purok : '');
        document.getElementById('modalCivilStatus').textContent = p.civil_status || 'N/A';
        document.getElementById('modalClassification').textContent = p.youth_classification || 'N/A';
        document.getElementById('modalSkVoter').textContent = p.sk_voter || 'N/A';

        const avatarContainer = document.getElementById('modalAvatarContainer');
        if (picUrl && picUrl.trim() !== '') {
            avatarContainer.innerHTML = '<img src="' + picUrl + '" alt="" style="width: 100%; height: 100%; object-fit: cover;">';
        } else {
            avatarContainer.innerHTML = '<i class="fa-solid fa-user" style="font-size: 2.5rem; color: #64748b;"></i>';
        }

        document.getElementById('participantModal').style.display = 'flex';
    }

    function closeParticipantModal() {
        document.getElementById('participantModal').style.display = 'none';
    }

    window.onclick = function(event) {
        const modal = document.getElementById('participantModal');
        const broadcastModal = document.getElementById('broadcastEmailModal');
        if (event.target === modal) {
            closeParticipantModal();
        }
        if (event.target === broadcastModal) {
            closeBroadcastModal();
        }
    }

    function confirmDeleteIndividualCert(userId) {
        Swal.fire({
            title: 'Remove Certificate?',
            text: "This will permanently delete the participant's certificate file.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, remove it!'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delCert_' + userId).submit();
            }
        });
    }

    const searchInput = document.getElementById('liveSearchInput');
    let searchTimer;
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                const query = this.value.trim();
                const url = new URL(window.location.href);
                url.searchParams.set('search', query);
                url.searchParams.set('page', '1');
                window.location.href = url.toString();
            }, 400);
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateBroadcastButtonState();
    });

    <?php if (!empty($successMsg)): ?>
        Swal.fire({ 
            icon: 'success', 
            title: 'Success!', 
            text: '<?= htmlspecialchars($successMsg, ENT_QUOTES) ?>', 
            timer: 2500, 
            showConfirmButton: false 
        });
    <?php endif; ?>

    <?php if (!empty($errorMsg)): ?>
        Swal.fire({ 
            icon: 'error', 
            title: 'Error', 
            text: '<?= htmlspecialchars($errorMsg, ENT_QUOTES) ?>' 
        });
    <?php endif; ?>
</script>

        </main>
    </div>
</body>
</html>