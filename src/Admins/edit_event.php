<?php
$pageTitle = "Edit Event";
require_once 'admin_header.php';

date_default_timezone_set('Asia/Manila');

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function normalizeTimeHM(string $timeStr): string
{
    $t = trim($timeStr);
    if ($t === '') {
        return '';
    }
    if (preg_match('/^(\d{1,2}:\d{2})/', $t, $m)) {
        $parts = explode(':', $m[1]);
        return str_pad((string)intval($parts[0]), 2, '0', STR_PAD_LEFT) . ':' . $parts[1];
    }
    return substr($t, 0, 5);
}

function normalizeDateTimeMinute(string $dtStr): string
{
    $clean = trim(str_replace(' ', 'T', $dtStr));
    if ($clean === '') {
        return '';
    }
    if (preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{1,2}:\d{2})/', $clean, $m)) {
        $tParts = explode(':', $m[2]);
        $hm = str_pad((string)intval($tParts[0]), 2, '0', STR_PAD_LEFT) . ':' . $tParts[1];
        return $m[1] . 'T' . $hm;
    }
    return substr($clean, 0, 16);
}

function computeManilaEventStatus(
    string $eventDate,
    string $startTime,
    string $endTime = '',
    string $forcedStatus = '',
    ?DateTime $manilaNow = null
): string {
    $allowedForced = ['Upcoming', 'Ongoing', 'Completed', 'Cancelled'];
    if (in_array($forcedStatus, $allowedForced, true)) {
        return $forcedStatus;
    }

    $now = $manilaNow ?: new DateTime('now', new DateTimeZone('Asia/Manila'));
    $todayStr = $now->format('Y-m-d');
    $nowTimeStr = $now->format('H:i');

    $dateNorm = trim($eventDate);
    $startNorm = normalizeTimeHM($startTime);
    $endNorm = normalizeTimeHM($endTime);

    if ($dateNorm === '') {
        return 'Upcoming';
    }

    if ($dateNorm > $todayStr) {
        return 'Upcoming';
    }

    if ($dateNorm < $todayStr) {
        return 'Completed';
    }

    if ($startNorm !== '' && $nowTimeStr < $startNorm) {
        return 'Upcoming';
    }

    if ($endNorm !== '' && $nowTimeStr > $endNorm) {
        return 'Completed';
    }

    return 'Ongoing';
}

function computeManilaRegistrationStatus(
    string $regStart,
    string $regDeadline,
    string $eventStatus,
    int $maxParticipants,
    int $activeApplicants = 0,
    bool $emergencyOverride = false,
    string $forcedRegStatus = '',
    ?DateTime $manilaNow = null
): string {
    if ($emergencyOverride || $eventStatus === 'Cancelled' || $eventStatus === 'Completed') {
        return 'Closed';
    }

    $now = $manilaNow ?: new DateTime('now', new DateTimeZone('Asia/Manila'));
    $nowComparable = $now->format('Y-m-d\TH:i');

    $startNorm = normalizeDateTimeMinute($regStart);
    $deadlineNorm = normalizeDateTimeMinute($regDeadline);

    if ($deadlineNorm !== '' && $nowComparable > $deadlineNorm) {
        return 'Closed';
    }

    if ($startNorm !== '' && $nowComparable < $startNorm) {
        return 'Not Yet Open';
    }

    if ($maxParticipants > 0 && $activeApplicants >= $maxParticipants) {
        return 'Full';
    }

    if (in_array($forcedRegStatus, ['Open', 'Closed'], true)) {
        return $forcedRegStatus;
    }

    return 'Open';
}

function syncEventAndRegistrationStatuses(mysqli $conn): void
{
    $manilaNow = new DateTime('now', new DateTimeZone('Asia/Manila'));
    $res = $conn->query("
        SELECT
            e.event_id,
            e.event_date,
            e.start_time,
            e.end_time,
            e.event_status,
            e.registration_start,
            e.registration_deadline,
            e.maximum_participants,
            e.registration_status,
            COUNT(CASE WHEN ea.application_status IN ('Pending', 'Approved') THEN 1 END) AS active_count
        FROM events e
        LEFT JOIN event_applications ea ON ea.event_id = e.event_id
        GROUP BY
            e.event_id,
            e.event_date,
            e.start_time,
            e.end_time,
            e.event_status,
            e.registration_start,
            e.registration_deadline,
            e.maximum_participants,
            e.registration_status
    ");

    if (!$res || $res->num_rows === 0) {
        return;
    }

    $upd = $conn->prepare("UPDATE events SET event_status = ?, registration_status = ? WHERE event_id = ?");
    if (!$upd) {
        return;
    }

    while ($row = $res->fetch_assoc()) {
        $dbEventStatus = (string)($row['event_status'] ?? 'Upcoming');
        $dbRegStatus = (string)($row['registration_status'] ?? 'Open');

        $forcedEv = ($dbEventStatus === 'Cancelled') ? 'Cancelled' : '';
        $nextEventStatus = computeManilaEventStatus(
            (string)($row['event_date'] ?? ''),
            (string)($row['start_time'] ?? ''),
            (string)($row['end_time'] ?? ''),
            $forcedEv,
            $manilaNow
        );

        $isEmergency = ($nextEventStatus === 'Cancelled');
        $nextRegStatus = computeManilaRegistrationStatus(
            (string)($row['registration_start'] ?? ''),
            (string)($row['registration_deadline'] ?? ''),
            $nextEventStatus,
            intval($row['maximum_participants'] ?? 0),
            intval($row['active_count'] ?? 0),
            $isEmergency,
            '',
            $manilaNow
        );

        if ($nextEventStatus !== $dbEventStatus || $nextRegStatus !== $dbRegStatus) {
            $eid = intval($row['event_id']);
            $upd->bind_param("ssi", $nextEventStatus, $nextRegStatus, $eid);
            $upd->execute();
        }
    }

    $upd->close();
}

function resolveValidAdminCreatorId(mysqli $conn, int $preferredAdminId = 0): ?int
{
    $candidates = [];
    if ($preferredAdminId > 0) {
        $candidates[] = $preferredAdminId;
    }
    if (isset($_SESSION['admin_id']) && intval($_SESSION['admin_id']) > 0) {
        $candidates[] = intval($_SESSION['admin_id']);
    }

    foreach ($candidates as $cid) {
        $chk = $conn->prepare("SELECT admin_id FROM admins WHERE admin_id = ? LIMIT 1");
        if ($chk) {
            $chk->bind_param("i", $cid);
            $chk->execute();
            $res = $chk->get_result();
            if ($row = $res->fetch_assoc()) {
                $chk->close();
                return intval($row['admin_id']);
            }
            $chk->close();
        }
    }

    $anyAdmin = $conn->query("SELECT admin_id FROM admins ORDER BY admin_id ASC LIMIT 1");
    if ($anyAdmin && ($row = $anyAdmin->fetch_assoc())) {
        return intval($row['admin_id']);
    }

    return null;
}

function createMailerInstance(): PHPMailer
{
    $mail = new PHPMailer(true);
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
    $mail->isHTML(true);
    return $mail;
}

function createInAppNotification(mysqli $conn, string $title, string $message, string $notifType, ?int $createdBy, array $userIds): void
{
    $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $userIds), fn($id) => $id > 0)));
    if (empty($uniqueIds)) {
        return;
    }

    $validAdminId = resolveValidAdminCreatorId($conn, $createdBy ?? 0);

    try {
        if ($validAdminId !== null) {
            $stmt = $conn->prepare("INSERT INTO notifications (title, message, notification_type, created_by) VALUES (?, ?, ?, ?)");
            if (!$stmt) {
                return;
            }
            $stmt->bind_param("sssi", $title, $message, $notifType, $validAdminId);
        } else {
            $stmt = $conn->prepare("INSERT INTO notifications (title, message, notification_type, created_by) VALUES (?, ?, ?, NULL)");
            if (!$stmt) {
                return;
            }
            $stmt->bind_param("sss", $title, $message, $notifType);
        }

        if (!$stmt->execute()) {
            $stmt->close();
            return;
        }
        $notifId = intval($conn->insert_id);
        $stmt->close();

        if ($notifId <= 0) {
            return;
        }

        $recStmt = $conn->prepare("INSERT IGNORE INTO notification_recipients (notification_id, user_id, is_read) VALUES (?, ?, 0)");
        if ($recStmt) {
            foreach ($uniqueIds as $uid) {
                $recStmt->bind_param("ii", $notifId, $uid);
                $recStmt->execute();
            }
            $recStmt->close();
        }
    } catch (Throwable $e) {
    }
}

function logSentEmail(mysqli $conn, int $userId, int $eventId, string $recipientEmail, string $emailType, string $subject, string $plainText): void
{
    try {
        $logStmt = $conn->prepare("INSERT INTO email_logs (user_id, event_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, ?, ?, ?, ?, 'Sent')");
        if ($logStmt) {
            $logStmt->bind_param("iissss", $userId, $eventId, $recipientEmail, $emailType, $subject, $plainText);
            $logStmt->execute();
            $logStmt->close();
        }
    } catch (Throwable $e) {
    }
}

function buildOrangeRegistrationEmailHtml(
    string $subject,
    string $badgeText,
    string $heroTitle,
    string $heroSubtitle,
    string $recipientName,
    string $introHtml,
    string $summaryBoxTitle,
    array $rows,
    string $extraNoteHtml,
    string $footerClosingHtml,
    string $accentHex = '#ea580c',
    string $bannerGradient = 'linear-gradient(135deg, #c2410c 0%, #ea580c 52%, #f97316 100%)',
    string $summaryBg = '#fff7ed',
    string $summaryBorder = '#fb923c'
): string {
    $safeSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
    $safeBadge = htmlspecialchars($badgeText, ENT_QUOTES, 'UTF-8');
    $safeHeroTitle = htmlspecialchars($heroTitle, ENT_QUOTES, 'UTF-8');
    $safeHeroSubtitle = htmlspecialchars($heroSubtitle, ENT_QUOTES, 'UTF-8');
    $safeRecipient = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
    $safeSummaryTitle = htmlspecialchars($summaryBoxTitle, ENT_QUOTES, 'UTF-8');
    $safeAccent = htmlspecialchars($accentHex, ENT_QUOTES, 'UTF-8');
    $safeGradient = htmlspecialchars($bannerGradient, ENT_QUOTES, 'UTF-8');
    $safeSummaryBg = htmlspecialchars($summaryBg, ENT_QUOTES, 'UTF-8');
    $safeSummaryBorder = htmlspecialchars($summaryBorder, ENT_QUOTES, 'UTF-8');

    $rowsHtml = '';
    $totalRows = count($rows);
    foreach ($rows as $idx => $r) {
        $label = htmlspecialchars((string)($r['label'] ?? ''), ENT_QUOTES, 'UTF-8');
        $val = htmlspecialchars((string)($r['value'] ?? ''), ENT_QUOTES, 'UTF-8');
        $valColor = htmlspecialchars((string)($r['color'] ?? '#0f172a'), ENT_QUOTES, 'UTF-8');
        $isLast = ($idx === $totalRows - 1);
        $borderStyle = $isLast ? '' : 'border-bottom: 1px solid #fed7aa;';
        $rowClass = $isLast ? 'ev-mail-text' : 'ev-mail-text ev-mail-row';
        $rowsHtml .= '
            <tr>
                <td class="' . $rowClass . '" style="padding: 9px 8px 9px 0; ' . $borderStyle . ' font-size: 13px; font-weight: 600; color: #0f172a; width: 38%;">' . $label . '</td>
                <td class="' . $rowClass . '" style="padding: 9px 0 9px 8px; ' . $borderStyle . ' font-size: 13px; font-weight: 700; color: ' . $valColor . '; text-align: right;">' . $val . '</td>
            </tr>';
    }

    return '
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
                .ev-mail-outer {
                    background-color: #111317 !important;
                    color: #ffffff !important;
                }
                .ev-mail-card {
                    background-color: #181a1f !important;
                    border-color: #2f3542 !important;
                }
                .ev-mail-body {
                    background-color: #181a1f !important;
                    color: #ffffff !important;
                }
                .ev-mail-text {
                    color: #ffffff !important;
                }
                .ev-mail-summary {
                    background-color: #26160d !important;
                    border-color: #ea580c !important;
                }
                .ev-mail-row {
                    border-bottom-color: rgba(251, 146, 60, 0.28) !important;
                }
                .ev-mail-footer {
                    background-color: #121418 !important;
                    border-top-color: #2f3542 !important;
                    color: #ffffff !important;
                }
            }
        </style>
    </head>
    <body class="ev-mail-outer" style="margin: 0; padding: 24px 14px; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
        <div class="ev-mail-card" style="max-width: 580px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.10);">
            <div style="background: ' . $safeGradient . '; padding: 26px 28px;">
                <div style="display: inline-block; background-color: #ffedd5; color: #7c2d12; font-size: 11px; font-weight: 800; letter-spacing: 0.9px; text-transform: uppercase; padding: 5px 12px; border-radius: 999px; margin-bottom: 12px; border: 1px solid #fdba74;">
                    ' . $safeBadge . '
                </div>
                <h2 style="margin: 0; font-size: 23px; line-height: 1.25; font-weight: 800; color: #ffffff;">
                    ' . $safeHeroTitle . '
                </h2>
                <p style="margin: 8px 0 0 0; font-size: 14px; line-height: 1.45; font-weight: 600; color: #ffffff;">
                    ' . $safeHeroSubtitle . '
                </p>
            </div>

            <div class="ev-mail-body" style="padding: 28px; background-color: #ffffff; color: #0f172a; line-height: 1.65;">
                <p class="ev-mail-text" style="margin: 0 0 14px 0; font-size: 15px; color: #0f172a;">
                    Hello <strong class="ev-mail-text" style="color: #0f172a;">' . $safeRecipient . '</strong>,
                </p>
                <p class="ev-mail-text" style="margin: 0 0 22px 0; font-size: 14.5px; color: #0f172a;">
                    ' . $introHtml . '
                </p>

                <div class="ev-mail-summary" style="background-color: ' . $safeSummaryBg . '; border: 1.5px solid ' . $safeSummaryBorder . '; border-radius: 14px; padding: 18px 20px; margin-bottom: 22px;">
                    <div style="display: inline-block; background-color: ' . $safeAccent . '; color: #ffffff; font-size: 11px; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; padding: 4px 10px; border-radius: 6px; margin-bottom: 12px;">
                        ' . $safeSummaryTitle . '
                    </div>
                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
                        ' . $rowsHtml . '
                    </table>
                </div>

                <p class="ev-mail-text" style="margin: 0 0 18px 0; font-size: 14px; color: #0f172a;">
                    ' . $extraNoteHtml . '
                </p>

                <p class="ev-mail-text" style="margin: 0; font-size: 14px; color: #0f172a;">
                    ' . $footerClosingHtml . '
                </p>
            </div>

            <div class="ev-mail-footer" style="padding: 14px 28px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #0f172a; text-align: center;">
                Milagroso Youth Event Registration System &bull; Sogod, Southern Leyte
            </div>
        </div>
    </body>
    </html>';
}

function notifyYouthOfPublishedEvent(
    mysqli $conn,
    int $eventId,
    string $title,
    string $shortDesc,
    string $eventDate,
    string $startTime,
    string $endTime,
    string $location,
    string $regStatus,
    string $participationType
): int {
    $usersQ = $conn->query("
        SELECT user_id, email, first_name
        FROM users
        WHERE account_status = 'Active'
          AND email IS NOT NULL
          AND TRIM(email) != ''
    ");

    if (!$usersQ || $usersQ->num_rows === 0) {
        return 0;
    }

    $formattedDate = !empty($eventDate) ? date('F j, Y', strtotime($eventDate)) : 'TBA';
    $formattedTime = !empty($startTime) ? date('g:i A', strtotime($startTime)) : 'TBA';
    if (!empty($endTime)) {
        $formattedTime .= ' - ' . date('g:i A', strtotime($endTime));
    }

    $sentCount = 0;

    try {
        $mail = createMailerInstance();
        $subject = "New Event Published: " . $title;

        while ($u = $usersQ->fetch_assoc()) {
            $recipientEmail = trim((string)$u['email']);
            $firstName = trim((string)($u['first_name'] ?? 'Youth Member'));
            $uid = intval($u['user_id']);

            if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $plainMessage = "Hello {$firstName},\n\n"
                . "Good news! The event '{$title}' is now published and available on your Milagroso Youth dashboard, where you can view full details and submit your application.\n\n"
                . "Date: {$formattedDate}\n"
                . "Time: {$formattedTime}\n"
                . "Venue: {$location}\n"
                . "Participation Type: {$participationType}\n"
                . "Registration Status: {$regStatus}\n\n"
                . "Log in to your dashboard to check availability and apply.";

            $introHtml = 'We are excited to share that <strong>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</strong> is now <strong>published</strong> and open for viewing on your <strong>Milagroso Youth Event Registration</strong> dashboard.'
                . (!empty($shortDesc) ? ' <span>' . htmlspecialchars($shortDesc, ENT_QUOTES, 'UTF-8') . '</span>' : '');

            $regColor = ($regStatus === 'Open') ? '#ea580c' : '#0f172a';
            $rows = [
                ['label' => 'Event', 'value' => $title, 'color' => '#0f172a'],
                ['label' => 'Date', 'value' => $formattedDate, 'color' => '#0f172a'],
                ['label' => 'Time (PHT)', 'value' => $formattedTime, 'color' => '#0f172a'],
                ['label' => 'Venue', 'value' => $location, 'color' => '#0f172a'],
                ['label' => 'Participation', 'value' => $participationType, 'color' => '#0f172a'],
                ['label' => 'Registration Status', 'value' => $regStatus, 'color' => $regColor]
            ];

            $mail->clearAddresses();
            $mail->addAddress($recipientEmail, $firstName);
            $mail->Subject = $subject;
            $mail->Body = buildOrangeRegistrationEmailHtml(
                $subject,
                'NEW EVENT PUBLISHED',
                $title,
                'Explore event details and reserve your registration slot on the portal.',
                $firstName,
                $introHtml,
                'EVENT REGISTRATION DETAILS',
                $rows,
                'Please log in to your account dashboard to check slot availability, review guidelines, and submit your registration early.',
                'Warm regards,<br><strong class="ev-mail-text" style="color: #0f172a;">Milagroso Youth Event Registration Team</strong>',
                '#ea580c',
                'linear-gradient(135deg, #c2410c 0%, #ea580c 52%, #fb923c 100%)',
                '#fff7ed',
                '#fb923c'
            );

            $mail->send();
            $sentCount++;
            logSentEmail($conn, $uid, $eventId, $recipientEmail, 'Event Published', $subject, $plainMessage);
        }
    } catch (Exception $e) {
    }

    return $sentCount;
}

function notifyUsersOfEventOrRegistrationUpdates(
    mysqli $conn,
    int $eventId,
    string $title,
    string $eventDate,
    string $startTime,
    string $endTime,
    string $location,
    string $prevEventStatus,
    string $newEventStatus,
    string $prevRegStatus,
    string $newRegStatus,
    bool $scheduleChanged,
    ?int $adminUserId
): array {
    $summary = [
        'approved_notified' => 0,
        'joined_notified' => 0,
        'active_youth_notified' => 0,
        'emails_sent' => 0
    ];

    $eventStatusChanged = ($prevEventStatus !== $newEventStatus);
    $regStatusChanged = ($prevRegStatus !== $newRegStatus);
    $isCancelledNow = ($newEventStatus === 'Cancelled' && $prevEventStatus !== 'Cancelled');

    if (!$eventStatusChanged && !$regStatusChanged && !$scheduleChanged) {
        return $summary;
    }

    $formattedDate = !empty($eventDate) ? date('F j, Y', strtotime($eventDate)) : 'TBA';
    $formattedTime = !empty($startTime) ? date('g:i A', strtotime($startTime)) : 'TBA';
    if (!empty($endTime)) {
        $formattedTime .= ' - ' . date('g:i A', strtotime($endTime));
    }

    $appStmt = $conn->prepare("
        SELECT DISTINCT u.user_id, u.email, u.first_name, ea.application_status
        FROM event_applications ea
        INNER JOIN users u ON u.user_id = ea.user_id
        WHERE ea.event_id = ?
          AND u.account_status = 'Active'
        ORDER BY FIELD(ea.application_status, 'Approved', 'Pending'), ea.application_id DESC
    ");

    $approvedUsers = [];
    $pendingJoinedUsers = [];
    $applicantById = [];

    if ($appStmt) {
        $appStmt->bind_param("i", $eventId);
        $appStmt->execute();
        $appRes = $appStmt->get_result();
        while ($row = $appRes->fetch_assoc()) {
            $uid = intval($row['user_id']);
            if ($uid <= 0 || isset($applicantById[$uid])) {
                continue;
            }
            $appStatus = (string)($row['application_status'] ?? 'Pending');
            $entry = [
                'user_id' => $uid,
                'email' => trim((string)($row['email'] ?? '')),
                'first_name' => trim((string)($row['first_name'] ?? 'Youth Member')),
                'app_status' => $appStatus
            ];
            $applicantById[$uid] = $entry;
            if ($appStatus === 'Approved') {
                $approvedUsers[] = $entry;
            } elseif (in_array($appStatus, ['Pending', 'Approved'], true)) {
                $pendingJoinedUsers[] = $entry;
            }
        }
        $appStmt->close();
    }

    $activeUsers = [];
    $activeQ = $conn->query("
        SELECT user_id, email, first_name
        FROM users
        WHERE account_status = 'Active'
    ");
    if ($activeQ) {
        while ($u = $activeQ->fetch_assoc()) {
            $uid = intval($u['user_id']);
            if ($uid > 0) {
                $activeUsers[$uid] = [
                    'user_id' => $uid,
                    'email' => trim((string)($u['email'] ?? '')),
                    'first_name' => trim((string)($u['first_name'] ?? 'Youth Member'))
                ];
            }
        }
    }

    if ($isCancelledNow) {
        $allTargetIds = array_keys($activeUsers);
        $cancelMsg = "Notice: The event \"{$title}\" ({$formattedDate} at {$location}) has been CANCELLED due to an urgent/emergency update. Registration is now Closed.";
        createInAppNotification($conn, "Event Cancelled: {$title}", $cancelMsg, "Alert", $adminUserId, $allTargetIds);
        $summary['approved_notified'] = count($approvedUsers);
        $summary['joined_notified'] = count($pendingJoinedUsers);
        $summary['active_youth_notified'] = count($activeUsers);
    } else {
        $participantIds = array_keys($applicantById);
        if (!empty($participantIds) && ($eventStatusChanged || $scheduleChanged)) {
            $pTitle = "Event Update: {$title}";
            $pMsg = "\"{$title}\" is now {$newEventStatus} (Registration: {$newRegStatus}) on {$formattedDate} ({$formattedTime}) at {$location}.";
            createInAppNotification($conn, $pTitle, $pMsg, "Update", $adminUserId, $participantIds);
            $summary['approved_notified'] = count($approvedUsers);
            $summary['joined_notified'] = count($pendingJoinedUsers);
        }

        if ($regStatusChanged && !empty($activeUsers)) {
            $rTitle = "Registration {$newRegStatus}: {$title}";
            $rMsg = "Registration for \"{$title}\" is now {$newRegStatus} (Event Status: {$newEventStatus}, Date: {$formattedDate}).";
            createInAppNotification($conn, $rTitle, $rMsg, "Update", $adminUserId, array_keys($activeUsers));
            $summary['active_youth_notified'] = count($activeUsers);
        }
    }

    $emailRecipients = [];
    foreach ($approvedUsers as $u) {
        $emailRecipients[$u['user_id']] = array_merge($u, ['priority' => 'Approved Participant']);
    }
    foreach ($pendingJoinedUsers as $u) {
        if (!isset($emailRecipients[$u['user_id']])) {
            $emailRecipients[$u['user_id']] = array_merge($u, ['priority' => 'Joined Participant']);
        }
    }
    if ($isCancelledNow || $regStatusChanged) {
        foreach ($activeUsers as $uid => $u) {
            if (!isset($emailRecipients[$uid])) {
                $emailRecipients[$uid] = array_merge($u, ['priority' => 'Active Youth Member']);
            }
        }
    }

    if (empty($emailRecipients)) {
        return $summary;
    }

    if ($isCancelledNow) {
        $subject = "Event Cancelled: " . $title;
        $emailType = "Event Cancelled";
        $headlineBadge = "EVENT CANCELLED";
        $heroSubtitle = "Important registration and schedule update regarding this event.";
        $accentColor = "#d97706";
        $bannerGrad = "linear-gradient(135deg, #9a3412 0%, #ea580c 55%, #f59e0b 100%)";
    } elseif ($regStatusChanged && !$eventStatusChanged && !$scheduleChanged) {
        $subject = "Registration Status Updated ({$newRegStatus}): " . $title;
        $emailType = "Registration Status Update";
        $headlineBadge = "REGISTRATION {$newRegStatus}";
        $heroSubtitle = "The registration status for this event has been updated.";
        $accentColor = "#ea580c";
        $bannerGrad = "linear-gradient(135deg, #c2410c 0%, #ea580c 52%, #fb923c 100%)";
    } else {
        $subject = "Event Status Update ({$newEventStatus}): " . $title;
        $emailType = "Event Status Update";
        $headlineBadge = "EVENT {$newEventStatus}";
        $heroSubtitle = "Stay informed with the latest schedule and registration updates.";
        $accentColor = "#ea580c";
        $bannerGrad = "linear-gradient(135deg, #c2410c 0%, #ea580c 52%, #f97316 100%)";
    }

    try {
        $mail = createMailerInstance();

        foreach ($emailRecipients as $rcp) {
            $recipientEmail = $rcp['email'];
            $firstName = $rcp['first_name'];
            $uid = intval($rcp['user_id']);
            $roleTag = $rcp['priority'];

            if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            if ($isCancelledNow) {
                $leadText = "We sincerely apologize for the inconvenience, " . htmlspecialchars($roleTag, ENT_QUOTES, 'UTF-8') . ". Please be informed that <strong>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</strong> has been <strong>CANCELLED</strong> and registration is now <strong>Closed</strong>.";
                $plainLead = "We are writing to inform you ({$roleTag}) that '{$title}' has been CANCELLED and registration is now Closed.";
                $nextNote = "Thank you for your understanding and patience. Please keep an eye on your dashboard and notifications for future youth programs and events.";
            } else {
                $changesList = [];
                if ($eventStatusChanged) {
                    $changesList[] = "Event Status changed from {$prevEventStatus} to {$newEventStatus}";
                }
                if ($regStatusChanged) {
                    $changesList[] = "Registration Status changed from {$prevRegStatus} to {$newRegStatus}";
                }
                if ($scheduleChanged) {
                    $changesList[] = "Schedule/Time updated ({$formattedDate}, {$formattedTime} at {$location})";
                }
                $summaryLine = implode("; ", $changesList);
                $leadText = "Thank you for staying connected with our registration portal. Here is an update for <strong>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</strong>: <strong>" . htmlspecialchars($summaryLine, ENT_QUOTES, 'UTF-8') . "</strong>.";
                $plainLead = "Update for '{$title}': {$summaryLine}.";
                $nextNote = "Please review the updated details below and check your dashboard or notifications anytime for any additional announcements.";
            }

            $plainMessage = "Hello {$firstName},\n\n"
                . $plainLead . "\n\n"
                . "Event Status: {$newEventStatus}\n"
                . "Registration Status: {$newRegStatus}\n"
                . "Date: {$formattedDate}\n"
                . "Time (PHT): {$formattedTime}\n"
                . "Venue: {$location}\n\n"
                . "Please check your notifications or dashboard for any further announcements.";

            $rows = [
                ['label' => 'Event Status', 'value' => $newEventStatus, 'color' => ($newEventStatus === 'Cancelled' ? '#b45309' : '#0f172a')],
                ['label' => 'Registration Status', 'value' => $newRegStatus, 'color' => ($newRegStatus === 'Open' ? '#ea580c' : '#0f172a')],
                ['label' => 'Date', 'value' => $formattedDate, 'color' => '#0f172a'],
                ['label' => 'Time (PHT)', 'value' => $formattedTime, 'color' => '#0f172a'],
                ['label' => 'Venue', 'value' => $location, 'color' => '#0f172a']
            ];

            $mail->clearAddresses();
            $mail->addAddress($recipientEmail, $firstName);
            $mail->Subject = $subject;
            $mail->Body = buildOrangeRegistrationEmailHtml(
                $subject,
                strtoupper($headlineBadge),
                $title,
                $heroSubtitle,
                $firstName,
                $leadText,
                'UPDATED EVENT & REGISTRATION SUMMARY',
                $rows,
                $nextNote,
                'Warm regards,<br><strong class="ev-mail-text" style="color: #0f172a;">Milagroso Youth Event Registration Team</strong>',
                $accentColor,
                $bannerGrad,
                '#fff7ed',
                '#fb923c'
            );

            $mail->send();
            $summary['emails_sent']++;
            logSentEmail($conn, $uid, $eventId, $recipientEmail, $emailType, $subject, $plainMessage);
        }
    } catch (Exception $e) {
    }

    return $summary;
}

syncEventAndRegistrationStatuses($conn);

$eventId = intval($_GET['id'] ?? $_POST['event_id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ?");
$stmt->bind_param("i", $eventId);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    echo "<script>window.location.href='events_list.php';</script>";
    exit();
}

$activeApplicantsCount = 0;
$countStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM event_applications WHERE event_id = ? AND application_status IN ('Pending', 'Approved')");
if ($countStmt) {
    $countStmt->bind_param("i", $eventId);
    $countStmt->execute();
    $countRow = $countStmt->get_result()->fetch_assoc();
    $activeApplicantsCount = intval($countRow['cnt'] ?? 0);
    $countStmt->close();
}

$error = '';
$categories = $conn->query("SELECT * FROM event_categories WHERE is_active = 1");

$initialEmergencyCancelled = (((string)($event['event_status'] ?? '')) === 'Cancelled');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['event_title'] ?? '');
    $categoryId = intval($_POST['category_id'] ?? 0);
    $shortDesc = trim($_POST['short_description'] ?? '');
    $description = trim($_POST['event_description'] ?? '');
    $eventDate = trim($_POST['event_date'] ?? '');
    $startTime = trim($_POST['start_time'] ?? '');
    $endTime = trim($_POST['end_time'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $regStart = trim($_POST['registration_start'] ?? '');
    $regDeadline = trim($_POST['registration_deadline'] ?? '');
    $maxParticipants = intval($_POST['maximum_participants'] ?? 0);
    $participationType = trim($_POST['participation_type'] ?? 'Individual');
    $regMethod = trim($_POST['registration_method'] ?? 'Requires Approval');
    $emergencyCloseCancel = isset($_POST['emergency_close_cancel']) && $_POST['emergency_close_cancel'] === '1';
    $organizerName = trim($_POST['organizer_name'] ?? 'Milagroso Youth Council');
    $minAge = intval($_POST['minimum_age'] ?? 12);
    $maxAge = intval($_POST['maximum_age'] ?? 30);
    $dressCode = trim($_POST['dress_code'] ?? 'Casual / Comfortable');
    $whatToBring = trim($_POST['what_to_bring'] ?? 'Valid ID, Water Bottle');
    $contactPerson = trim($_POST['contact_person'] ?? 'SK Chairperson');
    $isPublished = isset($_POST['is_published']) ? 1 : 0;
    $wasPublished = intval($event['is_published'] ?? 0);

    $prevEventStatus = (string)($event['event_status'] ?? 'Upcoming');
    $prevRegStatus = (string)($event['registration_status'] ?? 'Open');

    $manilaCheckNow = new DateTime('now', new DateTimeZone('Asia/Manila'));
    $startNorm = normalizeTimeHM($startTime);
    $endNorm = normalizeTimeHM($endTime);
    $regStartNorm = normalizeDateTimeMinute($regStart);
    $regDeadlineNorm = normalizeDateTimeMinute($regDeadline);

    $eventStartDt = ($eventDate !== '' && $startNorm !== '') ? ($eventDate . 'T' . $startNorm) : '';
    $eventEndDt = ($eventDate !== '' && $endNorm !== '') ? ($eventDate . 'T' . $endNorm) : '';

    $storedDate = trim((string)($event['event_date'] ?? ''));
    $storedStart = normalizeTimeHM((string)($event['start_time'] ?? ''));
    $storedEnd = normalizeTimeHM((string)($event['end_time'] ?? ''));
    $storedLocation = trim((string)($event['location'] ?? ''));

    $scheduleChanged = ($eventDate !== $storedDate || $startNorm !== $storedStart || $endNorm !== $storedEnd || $location !== $storedLocation);

    $forcedEvPost = $emergencyCloseCancel ? 'Cancelled' : '';
    $finalEventStatus = computeManilaEventStatus($eventDate, $startTime, $endTime, $forcedEvPost, $manilaCheckNow);
    $finalRegStatus = computeManilaRegistrationStatus(
        $regStart,
        $regDeadline,
        $finalEventStatus,
        $maxParticipants,
        $activeApplicantsCount,
        $emergencyCloseCancel,
        '',
        $manilaCheckNow
    );

    if (empty($title) || empty($eventDate) || empty($startTime) || empty($location) || $maxParticipants <= 0) {
        $error = "Please fill in all required fields.";
    } elseif ($endNorm !== '' && $startNorm !== '' && $endNorm < $startNorm) {
        $error = "End time cannot be earlier than the start time.";
    } elseif ($regStartNorm !== '' && $regDeadlineNorm !== '' && $regDeadlineNorm < $regStartNorm) {
        $error = "Registration deadline cannot be earlier than the registration start date/time.";
    } elseif ($regStartNorm !== '' && $eventEndDt !== '' && $regStartNorm > $eventEndDt) {
        $error = "Registration start cannot be set after the event ends.";
    } elseif ($regDeadlineNorm !== '' && $eventEndDt !== '' && $regDeadlineNorm > $eventEndDt) {
        $error = "Registration deadline cannot exceed the event schedule.";
    } elseif ($maxAge < $minAge) {
        $error = "Maximum age cannot be lower than minimum age.";
    } elseif ($maxParticipants < $activeApplicantsCount) {
        $error = "Maximum slots cannot be lower than current active/pending applicants ({$activeApplicantsCount}).";
    } else {
        $endTimeDb = ($endTime !== '') ? $endTime : null;

        $updateStmt = $conn->prepare("UPDATE events SET category_id = ?, event_title = ?, short_description = ?, event_description = ?, event_date = ?, start_time = ?, end_time = ?, location = ?, registration_start = ?, registration_deadline = ?, maximum_participants = ?, participation_type = ?, registration_method = ?, event_status = ?, registration_status = ?, organizer_name = ?, minimum_age = ?, maximum_age = ?, dress_code = ?, what_to_bring = ?, contact_person = ?, is_published = ? WHERE event_id = ?");

        $updateStmt->bind_param(
            "isssssssssisssssiisssii",
            $categoryId,
            $title,
            $shortDesc,
            $description,
            $eventDate,
            $startTime,
            $endTimeDb,
            $location,
            $regStart,
            $regDeadline,
            $maxParticipants,
            $participationType,
            $regMethod,
            $finalEventStatus,
            $finalRegStatus,
            $organizerName,
            $minAge,
            $maxAge,
            $dressCode,
            $whatToBring,
            $contactPerson,
            $isPublished,
            $eventId
        );

        if ($updateStmt->execute()) {
            $updateStmt->close();

            $adminCreatorId = resolveValidAdminCreatorId($conn, intval($_SESSION['admin_id'] ?? 0));
            $alertSummary = notifyUsersOfEventOrRegistrationUpdates(
                $conn,
                $eventId,
                $title,
                $eventDate,
                $startTime,
                $endTime,
                $location,
                $prevEventStatus,
                $finalEventStatus,
                $prevRegStatus,
                $finalRegStatus,
                $scheduleChanged,
                $adminCreatorId
            );

            $notifiedCount = 0;
            if ($wasPublished === 0 && $isPublished === 1) {
                $notifiedCount = notifyYouthOfPublishedEvent(
                    $conn,
                    $eventId,
                    $title,
                    $shortDesc,
                    $eventDate,
                    $startTime,
                    $endTime,
                    $location,
                    $finalRegStatus,
                    $participationType
                );
            }

            $extraNotes = [];
            if ($wasPublished === 0 && $isPublished === 1) {
                $extraNotes[] = "Publish email sent to {$notifiedCount} active youth member(s).";
            }
            if ($alertSummary['emails_sent'] > 0) {
                $extraNotes[] = "Status alert email sent to {$alertSummary['emails_sent']} recipient(s) ({$alertSummary['approved_notified']} approved, {$alertSummary['active_youth_notified']} active youth alerted).";
            }
            $notifyNote = !empty($extraNotes) ? " " . implode(" ", $extraNotes) : "";

            $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
            $safeType = htmlspecialchars($participationType, ENT_QUOTES, 'UTF-8');
            $safeNote = htmlspecialchars($notifyNote, ENT_QUOTES, 'UTF-8');

            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Updated!',
                        text: '{$safeTitle} saved as {$safeType} ({$finalEventStatus} / {$finalRegStatus}).{$safeNote}',
                        icon: 'success',
                        confirmButtonColor: '#f25c43'
                    }).then(() => {
                        window.location.href = 'events_list.php';
                    });
                });
            </script>";
        } else {
            $error = "Failed to update event: " . $conn->error;
            $updateStmt->close();
        }
    }
}
?>

<link rel="stylesheet" href="../../CSS/Admins/events.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
.edit-top-nav-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
}
.btn-back-prev {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 9px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    font-size: 0.84rem;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s ease;
}
.btn-back-prev:hover {
    background: #f1f5f9;
}
.smart-sync-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 16px;
    margin-bottom: 18px;
    font-size: 0.85rem;
    color: #334155;
}
.smart-sync-pill {
    background: #fff7ed;
    color: #c2410c;
    border: 1px solid #fed7aa;
    padding: 4px 10px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.78rem;
}
.smart-status-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}
.smart-status-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 14px;
}
.smart-status-label {
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    color: #64748b;
    letter-spacing: 0.4px;
}
.smart-status-value {
    margin-top: 4px;
    font-size: 1rem;
    font-weight: 800;
    color: #0f172a;
}
.smart-status-sub {
    margin-top: 2px;
    font-size: 0.76rem;
    color: #475569;
}
.emergency-override-card {
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-radius: 10px;
    padding: 12px 14px;
    margin-bottom: 16px;
}
.emergency-override-label {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.86rem;
    font-weight: 700;
    color: #991b1b;
    cursor: pointer;
    margin: 0;
}
.emergency-override-sub {
    margin: 4px 0 0 26px;
    font-size: 0.76rem;
    color: #b91c1c;
}
.picker-done-row {
    display: flex;
    align-items: center;
    gap: 8px;
}
.picker-done-row .input-with-icon {
    flex: 1;
}
.btn-picker-done {
    padding: 9px 12px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #f1f5f9;
    color: #0f172a;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}
.btn-picker-done.confirmed {
    background: #fff7ed;
    border-color: #fdba74;
    color: #c2410c;
}
.field-helper-hint {
    display: block;
    margin-top: 5px;
    font-size: 0.76rem;
    color: #64748b;
}
.smart-validation-alert {
    display: none;
    align-items: center;
    gap: 8px;
    margin-top: -8px;
    margin-bottom: 16px;
    padding: 10px 14px;
    border-radius: 10px;
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
    font-size: 0.84rem;
    font-weight: 600;
}
.smart-validation-alert.visible {
    display: flex;
}
#saveEditEventBtn.save-btn-blurred {
    filter: blur(1.2px);
    opacity: 0.5;
    cursor: not-allowed;
}
#saveEditEventBtn.save-btn-active {
    filter: none;
    opacity: 1;
    cursor: pointer;
}
</style>

<div class="form-container-card">
    <div class="edit-top-nav-row">
        <button type="button" class="btn-back-prev" onclick="goBackPreviousPage()">
            <i class="fa-solid fa-arrow-left"></i> Back
        </button>
    </div>

    <div class="form-header">
        <h2>Edit Event: <?= htmlspecialchars($event['event_title']) ?></h2>
        <p>Event and registration statuses automatically follow Philippine time and schedule windows, with emergency cancellation &amp; registration closure support.</p>
    </div>

    <div class="smart-sync-banner">
        <span>Active / Pending Applicants: <strong><?= $activeApplicantsCount ?></strong> &bull; Automatic PH Schedule &amp; Registration Window Sync</span>
        <span class="smart-sync-pill" id="manilaLiveClockBadge">PHT Sync Active</span>
    </div>

    <div class="smart-status-grid">
        <div class="smart-status-box">
            <div class="smart-status-label">Computed Event Status</div>
            <div class="smart-status-value" id="computedEventStatusText"><?= htmlspecialchars($event['event_status'] ?? 'Upcoming') ?></div>
            <div class="smart-status-sub" id="computedEventStatusReason">Synced with Event Date &amp; PH Time</div>
        </div>
        <div class="smart-status-box">
            <div class="smart-status-label">Computed Registration Status</div>
            <div class="smart-status-value" id="computedRegStatusText"><?= htmlspecialchars($event['registration_status'] ?? 'Open') ?></div>
            <div class="smart-status-sub" id="computedRegStatusReason">Synced with Registration Start, Deadline &amp; Slots</div>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert-box error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="edit_event.php?id=<?= $eventId ?>" method="POST" class="admin-form" id="editEventForm">
        <input type="hidden" name="event_id" value="<?= $eventId ?>">

        <div class="form-row">
            <div class="form-group span-2">
                <label for="event_title">Event Title *</label>
                <input type="text" id="event_title" name="event_title" required value="<?= htmlspecialchars($event['event_title']) ?>">
            </div>
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= $cat['category_id'] ?>" <?= ($event['category_id'] == $cat['category_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['category_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="short_description">Short Description</label>
            <input type="text" id="short_description" name="short_description" value="<?= htmlspecialchars($event['short_description'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="event_description">Full Description *</label>
            <textarea id="event_description" name="event_description" rows="5" required><?= htmlspecialchars($event['event_description']) ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="event_date">Event Date * (PH Calendar)</label>
                <div class="picker-done-row">
                    <div class="input-with-icon">
                        <input type="date" id="event_date" name="event_date" required value="<?= htmlspecialchars($event['event_date']) ?>">
                    </div>
                    <button type="button" class="btn-picker-done" id="doneEventDateBtn" onclick="confirmEditPicker('event_date', this)">Done</button>
                </div>
            </div>
            <div class="form-group">
                <label for="start_time">Start Time * (PH Time)</label>
                <div class="picker-done-row">
                    <div class="input-with-icon">
                        <input type="time" id="start_time" name="start_time" required value="<?= htmlspecialchars(substr((string)$event['start_time'], 0, 5)) ?>">
                    </div>
                    <button type="button" class="btn-picker-done" id="doneStartTimeBtn" onclick="confirmEditPicker('start_time', this)">Done</button>
                </div>
            </div>
            <div class="form-group">
                <label for="end_time">End Time (PH Time)</label>
                <div class="picker-done-row">
                    <div class="input-with-icon">
                        <input type="time" id="end_time" name="end_time" value="<?= htmlspecialchars(!empty($event['end_time']) ? substr((string)$event['end_time'], 0, 5) : '') ?>">
                    </div>
                    <button type="button" class="btn-picker-done" id="doneEndTimeBtn" onclick="confirmEditPicker('end_time', this)">Done</button>
                </div>
            </div>
        </div>

        <div class="smart-validation-alert" id="editScheduleAlert" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span id="editScheduleAlertText"></span>
        </div>

        <div class="form-group">
            <label for="location">Venue / Location *</label>
            <input type="text" id="location" name="location" required value="<?= htmlspecialchars($event['location']) ?>">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="registration_start">Registration Start * (PH Calendar &amp; Time)</label>
                <div class="picker-done-row">
                    <div class="input-with-icon">
                        <input type="datetime-local" id="registration_start" name="registration_start" required value="<?= !empty($event['registration_start']) ? date('Y-m-d\TH:i', strtotime($event['registration_start'])) : '' ?>">
                    </div>
                    <button type="button" class="btn-picker-done" id="doneRegStartBtn" onclick="confirmEditPicker('registration_start', this)">Done</button>
                </div>
            </div>
            <div class="form-group">
                <label for="registration_deadline">Registration Deadline * (PH Calendar &amp; Time)</label>
                <div class="picker-done-row">
                    <div class="input-with-icon">
                        <input type="datetime-local" id="registration_deadline" name="registration_deadline" required value="<?= !empty($event['registration_deadline']) ? date('Y-m-d\TH:i', strtotime($event['registration_deadline'])) : '' ?>">
                    </div>
                    <button type="button" class="btn-picker-done" id="doneRegDeadlineBtn" onclick="confirmEditPicker('registration_deadline', this)">Done</button>
                </div>
            </div>
        </div>

        <div class="smart-validation-alert" id="editRegScheduleAlert" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span id="editRegScheduleAlertText"></span>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="organizer_name">Organizer</label>
                <input type="text" id="organizer_name" name="organizer_name" value="<?= htmlspecialchars(!empty($event['organizer_name']) ? $event['organizer_name'] : 'Milagroso Youth Council') ?>">
            </div>
            <div class="form-group">
                <label for="minimum_age">Minimum Age</label>
                <input type="number" id="minimum_age" name="minimum_age" value="<?= intval($event['minimum_age'] ?? 12) ?>">
            </div>
            <div class="form-group">
                <label for="maximum_age">Maximum Age</label>
                <input type="number" id="maximum_age" name="maximum_age" value="<?= intval($event['maximum_age'] ?? 30) ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="dress_code">Dress Code</label>
                <input type="text" id="dress_code" name="dress_code" value="<?= htmlspecialchars(!empty($event['dress_code']) ? $event['dress_code'] : 'Casual / Comfortable') ?>">
            </div>
            <div class="form-group">
                <label for="what_to_bring">What to Bring</label>
                <input type="text" id="what_to_bring" name="what_to_bring" value="<?= htmlspecialchars(!empty($event['what_to_bring']) ? $event['what_to_bring'] : 'Valid ID, Water Bottle') ?>">
            </div>
            <div class="form-group">
                <label for="contact_person">Contact Person</label>
                <input type="text" id="contact_person" name="contact_person" value="<?= htmlspecialchars(!empty($event['contact_person']) ? $event['contact_person'] : 'SK Chairperson') ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="maximum_participants">Maximum Slots *</label>
                <input type="number" id="maximum_participants" name="maximum_participants" min="1" required value="<?= intval($event['maximum_participants']) ?>">
                <small class="field-helper-hint" id="slotCapacityHint">Current active/pending applicants: <?= $activeApplicantsCount ?>.</small>
            </div>
            <div class="form-group">
                <label for="registration_method">Registration Method</label>
                <select id="registration_method" name="registration_method">
                    <option value="Requires Approval" <?= (($event['registration_method'] ?? '') === 'Requires Approval') ? 'selected' : '' ?>>Requires Approval</option>
                    <option value="Instant Registration" <?= (($event['registration_method'] ?? '') === 'Instant Registration') ? 'selected' : '' ?>>Instant Registration</option>
                </select>
            </div>
            <div class="form-group">
                <label for="participation_type">Participation Type</label>
                <select id="participation_type" name="participation_type">
                    <option value="Individual" <?= (($event['participation_type'] ?? '') === 'Individual') ? 'selected' : '' ?>>Individual</option>
                    <option value="Team-Based" <?= (($event['participation_type'] ?? '') === 'Team-Based') ? 'selected' : '' ?>>Team-Based</option>
                </select>
            </div>
        </div>

        <div class="emergency-override-card">
            <label class="emergency-override-label" for="emergency_close_cancel">
                <input type="checkbox" id="emergency_close_cancel" name="emergency_close_cancel" value="1" <?= $initialEmergencyCancelled ? 'checked' : '' ?> onchange="refreshSmartEditState(this)">
                <span>Emergency Cancel Event &amp; Force Close Registration</span>
            </label>
            <p class="emergency-override-sub">Use only for emergencies or urgent cancellations. Forces Event Status to Cancelled and Registration Status to Closed, and notifies youth/participants.</p>
        </div>

        <div class="form-group checkbox-group" style="display: flex; align-items: center;">
            <label>
                <input type="checkbox" name="is_published" value="1" <?= (($event['is_published'] ?? 0) == 1) ? 'checked' : '' ?>> Published on user portal
            </label>
        </div>

        <div class="form-actions">
            <button type="button" class="btn-cancel" onclick="goBackPreviousPage()">Back</button>
            <button type="submit" class="btn-submit save-btn-blurred" id="saveEditEventBtn" disabled>Save Changes</button>
        </div>
    </form>
</div>

<script>
const activeApplicantsCount = <?= intval($activeApplicantsCount) ?>;
let initialFormSnapshot = null;

function goBackPreviousPage() {
    if (window.history.length > 1 && document.referrer) {
        window.history.back();
    } else {
        window.location.href = 'events_list.php';
    }
}

function getManilaParts() {
    const now = new Date();
    const fmt = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false
    });
    const dispFmt = new Intl.DateTimeFormat('en-US', {
        timeZone: 'Asia/Manila',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    });
    const map = {};
    fmt.formatToParts(now).forEach(p => {
        if (p.type !== 'literal') map[p.type] = p.value;
    });
    const hr = map.hour === '24' ? '00' : map.hour;
    const dateStr = `${map.year}-${map.month}-${map.day}`;
    const timeStr = `${hr}:${map.minute}`;
    return {
        date: dateStr,
        time: timeStr,
        dtLocal: `${dateStr}T${timeStr}`,
        display: dispFmt.format(now)
    };
}

function isFullDatetime(val) {
    return /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(val.trim());
}

function computeExpectedEventStatus(manila, isEmergency) {
    if (isEmergency) return 'Cancelled';
    const d = document.getElementById('event_date').value;
    const s = document.getElementById('start_time').value;
    const e = document.getElementById('end_time').value;

    if (!d) return 'Upcoming';
    if (d > manila.date) return 'Upcoming';
    if (d < manila.date) return 'Completed';

    const sNorm = s ? s.slice(0, 5) : '';
    const eNorm = e ? e.slice(0, 5) : '';

    if (sNorm && manila.time < sNorm) return 'Upcoming';
    if (eNorm && manila.time > eNorm) return 'Completed';
    return 'Ongoing';
}

function computeExpectedRegStatus(manila, effectiveEventStatus, isEmergency) {
    if (isEmergency || effectiveEventStatus === 'Cancelled' || effectiveEventStatus === 'Completed') {
        return 'Closed';
    }

    const rs = document.getElementById('registration_start').value.trim();
    const rd = document.getElementById('registration_deadline').value.trim();
    const maxSlots = parseInt(document.getElementById('maximum_participants').value, 10);

    const startNorm = isFullDatetime(rs) ? rs.slice(0, 16) : '';
    const deadlineNorm = isFullDatetime(rd) ? rd.slice(0, 16) : '';

    if (deadlineNorm && manila.dtLocal > deadlineNorm) {
        return 'Closed';
    }

    if (startNorm && manila.dtLocal < startNorm) {
        return 'Not Yet Open';
    }

    if (!Number.isNaN(maxSlots) && maxSlots > 0 && activeApplicantsCount >= maxSlots) {
        return 'Full';
    }

    return 'Open';
}

function syncDoneButtons() {
    const items = [
        { inp: 'event_date', btn: 'doneEventDateBtn' },
        { inp: 'start_time', btn: 'doneStartTimeBtn' },
        { inp: 'end_time', btn: 'doneEndTimeBtn' },
        { inp: 'registration_start', btn: 'doneRegStartBtn' },
        { inp: 'registration_deadline', btn: 'doneRegDeadlineBtn' }
    ];
    items.forEach(({ inp, btn }) => {
        const iEl = document.getElementById(inp);
        const bEl = document.getElementById(btn);
        if (iEl && bEl) {
            bEl.classList.toggle('confirmed', iEl.value.trim() !== '');
        }
    });
}

function confirmEditPicker(inputId, btnEl) {
    const el = document.getElementById(inputId);
    if (!el) return;
    if (typeof el.blur === 'function') el.blur();
    if (!el.value || el.value.trim() === '') {
        if (btnEl) btnEl.classList.remove('confirmed');
        return;
    }
    refreshSmartEditState(el);
}

function hasScheduleValidationError() {
    const eventDate = document.getElementById('event_date').value;
    const startVal = document.getElementById('start_time').value;
    const endVal = document.getElementById('end_time').value;
    const rs = document.getElementById('registration_start').value.trim();
    const rd = document.getElementById('registration_deadline').value.trim();
    const minA = parseInt(document.getElementById('minimum_age').value, 10);
    const maxA = parseInt(document.getElementById('maximum_age').value, 10);
    const maxSlots = parseInt(document.getElementById('maximum_participants').value, 10);

    const sNorm = startVal ? startVal.slice(0, 5) : '';
    const eNorm = endVal ? endVal.slice(0, 5) : '';
    const eventEndDt = (eventDate && eNorm) ? `${eventDate}T${eNorm}` : '';

    if (sNorm && eNorm && eNorm < sNorm) return true;
    if (isFullDatetime(rs) && isFullDatetime(rd) && rd.slice(0, 16) < rs.slice(0, 16)) return true;
    if (eventEndDt && isFullDatetime(rs) && rs.slice(0, 16) > eventEndDt) return true;
    if (eventEndDt && isFullDatetime(rd) && rd.slice(0, 16) > eventEndDt) return true;
    if (!Number.isNaN(minA) && !Number.isNaN(maxA) && maxA < minA) return true;
    if (!Number.isNaN(maxSlots) && maxSlots > 0 && activeApplicantsCount > maxSlots) return true;
    return false;
}

function enforceScheduleLogic() {
    const eventDate = document.getElementById('event_date').value;
    const startInput = document.getElementById('start_time');
    const endInput = document.getElementById('end_time');
    const regStartInput = document.getElementById('registration_start');
    const regDeadlineInput = document.getElementById('registration_deadline');

    const regStartVal = regStartInput.value.trim();
    const regDeadlineVal = regDeadlineInput.value.trim();
    const startNorm = startInput.value ? startInput.value.slice(0, 5) : '';
    const endNorm = endInput.value ? endInput.value.slice(0, 5) : '';
    const eventEndDt = (eventDate && endNorm) ? `${eventDate}T${endNorm}` : '';

    const evBox = document.getElementById('editScheduleAlert');
    const evTxt = document.getElementById('editScheduleAlertText');
    if (endNorm && startNorm && endNorm < startNorm) {
        evTxt.textContent = `End time (${endNorm}) cannot be earlier than Start time (${startNorm}).`;
        evBox.classList.add('visible');
    } else {
        evTxt.textContent = '';
        evBox.classList.remove('visible');
    }

    const regBox = document.getElementById('editRegScheduleAlert');
    const regTxt = document.getElementById('editRegScheduleAlertText');
    const maxSlots = parseInt(document.getElementById('maximum_participants').value, 10);

    if (isFullDatetime(regStartVal) && isFullDatetime(regDeadlineVal) && regDeadlineVal.slice(0, 16) < regStartVal.slice(0, 16)) {
        regTxt.textContent = `Registration deadline (${regDeadlineVal.replace('T', ' ')}) cannot be earlier than Registration start (${regStartVal.replace('T', ' ')}).`;
        regBox.classList.add('visible');
    } else if (eventEndDt && isFullDatetime(regStartVal) && regStartVal.slice(0, 16) > eventEndDt) {
        regTxt.textContent = `Registration start (${regStartVal.replace('T', ' ')}) cannot be after the event ends (${eventEndDt.replace('T', ' ')}).`;
        regBox.classList.add('visible');
    } else if (eventEndDt && isFullDatetime(regDeadlineVal) && regDeadlineVal.slice(0, 16) > eventEndDt) {
        regTxt.textContent = `Registration deadline (${regDeadlineVal.replace('T', ' ')}) cannot be after the event ends (${eventEndDt.replace('T', ' ')}).`;
        regBox.classList.add('visible');
    } else if (!Number.isNaN(maxSlots) && maxSlots > 0 && activeApplicantsCount > maxSlots) {
        regTxt.textContent = `Maximum slots (${maxSlots}) is lower than current active/pending applicants (${activeApplicantsCount}).`;
        regBox.classList.add('visible');
    } else {
        regTxt.textContent = '';
        regBox.classList.remove('visible');
    }
}

function captureFormValues() {
    const form = document.getElementById('editEventForm');
    if (!form) return {};
    const snap = {};
    Array.from(form.elements).forEach(el => {
        if (!el.name || el.type === 'submit' || el.type === 'button') return;
        snap[el.name] = (el.type === 'checkbox') ? el.checked : el.value;
    });
    return snap;
}

function hasFormChanged() {
    if (!initialFormSnapshot) return false;
    const current = captureFormValues();
    return Object.keys(initialFormSnapshot).some(k => initialFormSnapshot[k] !== current[k]);
}

function updateSaveButtonState() {
    const btn = document.getElementById('saveEditEventBtn');
    const form = document.getElementById('editEventForm');
    if (!btn || !form) return;

    const reqEls = Array.from(form.querySelectorAll('input[required], select[required], textarea[required]'));
    const allRequiredFilled = reqEls.every(el => el.value.trim() !== '');
    const canSave = allRequiredFilled && hasFormChanged() && !hasScheduleValidationError();

    btn.disabled = !canSave;
    btn.classList.toggle('save-btn-active', canSave);
    btn.classList.toggle('save-btn-blurred', !canSave);
}

function refreshSmartEditState() {
    const manila = getManilaParts();
    const badge = document.getElementById('manilaLiveClockBadge');
    if (badge) {
        badge.textContent = `PHT: ${manila.display}`;
    }

    enforceScheduleLogic();

    const emergencyCb = document.getElementById('emergency_close_cancel');
    const isEmergency = emergencyCb ? emergencyCb.checked : false;

    const effectiveEventStatus = computeExpectedEventStatus(manila, isEmergency);
    const effectiveRegStatus = computeExpectedRegStatus(manila, effectiveEventStatus, isEmergency);

    const evValEl = document.getElementById('computedEventStatusText');
    const evReasonEl = document.getElementById('computedEventStatusReason');
    const regValEl = document.getElementById('computedRegStatusText');
    const regReasonEl = document.getElementById('computedRegStatusReason');

    if (evValEl) evValEl.textContent = effectiveEventStatus;
    if (evReasonEl) {
        evReasonEl.textContent = isEmergency
            ? 'Emergency override active: event forced to Cancelled'
            : 'Automatically calculated from Event Date, Start/End Time & PHT';
    }

    if (regValEl) regValEl.textContent = effectiveRegStatus;
    if (regReasonEl) {
        if (isEmergency) {
            regReasonEl.textContent = 'Forced Closed due to emergency cancellation';
        } else if (effectiveEventStatus === 'Completed') {
            regReasonEl.textContent = 'Closed automatically because event has ended';
        } else {
            regReasonEl.textContent = 'Automatically calculated from Registration Start, Deadline & Slot Count';
        }
    }

    const maxSlots = parseInt(document.getElementById('maximum_participants').value, 10);
    const slotHint = document.getElementById('slotCapacityHint');
    if (slotHint && !Number.isNaN(maxSlots) && maxSlots > 0) {
        const remaining = Math.max(0, maxSlots - activeApplicantsCount);
        slotHint.textContent = `Active/pending applicants: ${activeApplicantsCount} of ${maxSlots} (${remaining} slot(s) remaining).`;
    }

    syncDoneButtons();
    updateSaveButtonState();
}

document.addEventListener('DOMContentLoaded', function() {
    refreshSmartEditState();
    initialFormSnapshot = captureFormValues();
    updateSaveButtonState();

    const form = document.getElementById('editEventForm');
    if (form) {
        form.addEventListener('input', () => refreshSmartEditState());
        form.addEventListener('change', () => refreshSmartEditState());
        form.addEventListener('submit', function(e) {
            refreshSmartEditState();
            const btn = document.getElementById('saveEditEventBtn');
            if (btn && btn.disabled) {
                e.preventDefault();
                return;
            }

            if (hasScheduleValidationError()) {
                e.preventDefault();
                Swal.fire({
                    title: 'Schedule Check Required',
                    text: 'Please review your event time, registration window, age limits, or slot capacity.',
                    icon: 'warning',
                    confirmButtonColor: '#f25c43'
                });
            }
        });
    }

    setInterval(() => refreshSmartEditState(), 30000);
});
</script>

        </main>
    </div>
</body>
</html>