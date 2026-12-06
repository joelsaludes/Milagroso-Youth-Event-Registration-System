<?php
$pageTitle = "Create Event";
require_once 'admin_header.php';

date_default_timezone_set('Asia/Manila');

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function seedDefaultEvaluationQuestions(mysqli $conn, int $eventId): void
{
    if ($eventId <= 0) {
        return;
    }

    $defaultQuestions = [
        ['Was the event well-organized, clear, and easy to follow?', 'yes_no'],
        ['Were the venue, schedule, and event materials appropriate for the activity?', 'yes_no'],
        ['How relevant and engaging was this event to your interests and needs?', 'star_rating'],
        ['How would you rate the overall facilitation and event experience?', 'star_rating'],
        ['What part of the event stood out most, and what could be improved?', 'text_comment'],
    ];

    $checkStmt = $conn->prepare("SELECT question_id FROM evaluation_questions WHERE event_id = ? AND question_text = ? AND question_type = ? LIMIT 1");
    $insertStmt = $conn->prepare("INSERT INTO evaluation_questions (event_id, question_text, question_type, is_active) VALUES (?, ?, ?, 1)");

    if (!$checkStmt || !$insertStmt) {
        if ($checkStmt) {
            $checkStmt->close();
        }
        if ($insertStmt) {
            $insertStmt->close();
        }
        return;
    }

    foreach ($defaultQuestions as [$qText, $qType]) {
        $checkStmt->bind_param("iss", $eventId, $qText, $qType);
        $checkStmt->execute();
        $exists = $checkStmt->get_result()->num_rows > 0;

        if (!$exists) {
            $insertStmt->bind_param("iss", $eventId, $qText, $qType);
            $insertStmt->execute();
        }
    }

    $checkStmt->close();
    $insertStmt->close();
}

function computeManilaEventStatus(
    string $eventDate,
    string $startTime,
    string $endTime = '',
    string $currentStatus = '',
    ?DateTime $manilaNow = null
): string {
    if ($currentStatus === 'Cancelled') {
        return 'Cancelled';
    }

    $now = $manilaNow ?: new DateTime('now', new DateTimeZone('Asia/Manila'));
    $todayStr = $now->format('Y-m-d');
    $nowTimeStr = $now->format('H:i');

    $startNorm = substr(trim($startTime), 0, 5);
    $endNorm = substr(trim($endTime), 0, 5);

    if ($eventDate > $todayStr) {
        return 'Upcoming';
    }

    if ($eventDate < $todayStr) {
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
    string $currentRegStatus = '',
    ?DateTime $manilaNow = null
): string {
    if ($eventStatus === 'Cancelled' || $eventStatus === 'Completed') {
        return 'Closed';
    }

    $now = $manilaNow ?: new DateTime('now', new DateTimeZone('Asia/Manila'));
    $nowComparable = $now->format('Y-m-d\TH:i');

    $startNorm = substr(str_replace(' ', 'T', trim($regStart)), 0, 16);
    $deadlineNorm = substr(str_replace(' ', 'T', trim($regDeadline)), 0, 16);

    if ($deadlineNorm !== '' && $nowComparable > $deadlineNorm) {
        return 'Closed';
    }

    if ($currentRegStatus === 'Closed' && $deadlineNorm !== '' && $nowComparable <= $deadlineNorm) {
        return 'Closed';
    }

    if ($startNorm !== '' && $nowComparable < $startNorm) {
        return 'Not Yet Open';
    }

    if ($maxParticipants > 0 && $activeApplicants >= $maxParticipants) {
        return 'Full';
    }

    return 'Open';
}

function syncEventAndRegistrationStatuses(mysqli $conn): void {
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
        $nextEventStatus = computeManilaEventStatus(
            (string) ($row['event_date'] ?? ''),
            (string) ($row['start_time'] ?? ''),
            (string) ($row['end_time'] ?? ''),
            (string) ($row['event_status'] ?? ''),
            $manilaNow
        );

        $nextRegStatus = computeManilaRegistrationStatus(
            (string) ($row['registration_start'] ?? ''),
            (string) ($row['registration_deadline'] ?? ''),
            $nextEventStatus,
            intval($row['maximum_participants'] ?? 0),
            intval($row['active_count'] ?? 0),
            (string) ($row['registration_status'] ?? ''),
            $manilaNow
        );

        if ($nextEventStatus !== $row['event_status'] || $nextRegStatus !== $row['registration_status']) {
            $eid = intval($row['event_id']);
            $upd->bind_param("ssi", $nextEventStatus, $nextRegStatus, $eid);
            $upd->execute();
        }
    }

    $upd->close();
}

function buildEventInvitationEmailHtml(
    string $recipientName,
    string $organizerName,
    string $eventTitle,
    string $shortDesc,
    string $eventDate,
    string $startTime,
    string $endTime,
    string $location,
    string $participationType,
    int $minAge,
    int $maxAge,
    string $dressCode,
    string $whatToBring,
    string $regDeadline
): string {
    $dateTimestamp = strtotime($eventDate);
    $formattedDate = $dateTimestamp
        ? date('F j, Y', $dateTimestamp) . ' (' . date('l', $dateTimestamp) . ')'
        : htmlspecialchars($eventDate, ENT_QUOTES, 'UTF-8');

    $formattedStart = !empty($startTime) ? date('g:i A', strtotime($startTime)) : 'TBA';
    $formattedEnd = !empty($endTime) ? date('g:i A', strtotime($endTime)) : '';
    $formattedTime = $formattedEnd !== '' ? ($formattedStart . ' &ndash; ' . $formattedEnd) : $formattedStart;

    $deadlineText = !empty($regDeadline) ? date('F j, Y \a\t g:i A', strtotime($regDeadline)) : 'TBA';
    $formatAndAge = trim($participationType) . ' &middot; Ages ' . intval($minAge) . '&ndash;' . intval($maxAge);

    $safeRecipient = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
    $safeOrganizer = htmlspecialchars($organizerName !== '' ? $organizerName : 'Milagroso Youth Council', ENT_QUOTES, 'UTF-8');
    $safeTitle = htmlspecialchars($eventTitle, ENT_QUOTES, 'UTF-8');
    $safeSubtitle = htmlspecialchars($shortDesc, ENT_QUOTES, 'UTF-8');
    $safeVenue = htmlspecialchars($location, ENT_QUOTES, 'UTF-8');
    $safeDressCode = htmlspecialchars($dressCode, ENT_QUOTES, 'UTF-8');
    $safeWhatToBring = htmlspecialchars($whatToBring, ENT_QUOTES, 'UTF-8');

    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="color-scheme" content="light dark">
        <meta name="supported-color-schemes" content="light dark">
        <title>' . $safeTitle . '</title>
        <style>
            :root {
                color-scheme: light dark;
                supported-color-schemes: light dark;
            }
            @media (prefers-color-scheme: dark) {
                .email-outer-bg,
                .email-card-surface,
                .email-body-surface {
                    background-color: #111317 !important;
                    color: #ffffff !important;
                }
                .email-card-surface {
                    background-color: #181a1f !important;
                    border-color: #2b303a !important;
                }
                .email-body-surface {
                    background-color: #181a1f !important;
                }
                .email-text-primary,
                .email-detail-value {
                    color: #ffffff !important;
                }
                .email-text-secondary,
                .email-detail-label {
                    color: #cbd5e1 !important;
                }
                .email-details-box {
                    background-color: #241911 !important;
                    border-color: #f97316 !important;
                }
                .email-detail-row {
                    border-bottom-color: rgba(251, 146, 60, 0.22) !important;
                }
                .email-footer-text {
                    color: #e2e8f0 !important;
                }
            }
        </style>
    </head>
    <body class="email-outer-bg" style="margin: 0; padding: 18px 12px; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
        <div class="email-card-surface" style="max-width: 440px; margin: 0 auto; border-radius: 22px; overflow: hidden; background-color: #ffffff; border: 1px solid #e2e8f0; box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);">

            <!-- Top Orange/Yellow Highlight Banner -->
            <div style="background: linear-gradient(135deg, #f25c43 0%, #f97316 55%, #facc15 100%); padding: 26px 24px 24px 24px;">
                <div style="display: inline-block; background-color: #fef08a; color: #0f172a; font-size: 10.5px; font-weight: 800; letter-spacing: 1.1px; text-transform: uppercase; padding: 6px 13px; border-radius: 999px; margin-bottom: 14px; border: 1px solid #0f172a;">
                    YOUTH EVENT INVITATION
                </div>
                <h1 style="margin: 0; font-size: 27px; line-height: 1.16; font-weight: 800; color: #0f172a; letter-spacing: -0.02em;">
                    ' . $safeTitle . '
                </h1>
                ' . ($safeSubtitle !== '' ? '<p style="margin: 10px 0 0 0; font-size: 13.5px; line-height: 1.45; font-weight: 700; color: #0f172a;">' . $safeSubtitle . '</p>' : '') . '
            </div>

            <!-- White in Light Mode (Black Text) / Dark in Dark Mode (White Text) -->
            <div class="email-body-surface" style="padding: 24px 22px 26px 22px; background-color: #ffffff; color: #0f172a;">
                <p class="email-text-primary" style="margin: 0 0 14px 0; font-size: 15.5px; line-height: 1.5; color: #0f172a;">
                    Hello, <strong class="email-text-primary" style="color: #0f172a; font-weight: 800;">' . $safeRecipient . '</strong>!
                </p>

                <p class="email-text-secondary" style="margin: 0 0 22px 0; font-size: 14.5px; line-height: 1.62; color: #0f172a;">
                    The <strong class="email-text-primary" style="color: #0f172a; font-weight: 800;">' . $safeOrganizer . '</strong> warmly invites you to join our upcoming youth event. Review the schedule and guidelines below, then log in to your portal to reserve your slot.
                </p>

                <!-- Orange/Yellow Highlighted Schedule & Details Box -->
                <div class="email-details-box" style="background-color: #fff7ed; border: 1.5px solid #f25c43; border-radius: 16px; padding: 18px 18px 8px 18px;">
                    <div style="display: inline-block; background-color: #f97316; color: #ffffff; font-size: 10.5px; font-weight: 800; letter-spacing: 1.15px; text-transform: uppercase; padding: 4px 10px; border-radius: 6px; margin-bottom: 12px;">
                        EVENT SCHEDULE &amp; DETAILS
                    </div>

                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
                        <tr>
                            <td class="email-detail-label email-detail-row" style="padding: 10px 8px 10px 0; border-bottom: 1px solid #fed7aa; vertical-align: top; width: 36%; font-size: 12.5px; font-weight: 600; color: #0f172a;">
                                Date
                            </td>
                            <td class="email-detail-value email-detail-row" style="padding: 10px 0 10px 8px; border-bottom: 1px solid #fed7aa; vertical-align: top; text-align: right; font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.4;">
                                ' . $formattedDate . '
                            </td>
                        </tr>
                        <tr>
                            <td class="email-detail-label email-detail-row" style="padding: 10px 8px 10px 0; border-bottom: 1px solid #fed7aa; vertical-align: top; width: 36%; font-size: 12.5px; font-weight: 600; color: #0f172a;">
                                Time
                            </td>
                            <td class="email-detail-value email-detail-row" style="padding: 10px 0 10px 8px; border-bottom: 1px solid #fed7aa; vertical-align: top; text-align: right; font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.4;">
                                ' . $formattedTime . '
                            </td>
                        </tr>
                        <tr>
                            <td class="email-detail-label email-detail-row" style="padding: 10px 8px 10px 0; border-bottom: 1px solid #fed7aa; vertical-align: top; width: 36%; font-size: 12.5px; font-weight: 600; color: #0f172a;">
                                Venue
                            </td>
                            <td class="email-detail-value email-detail-row" style="padding: 10px 0 10px 8px; border-bottom: 1px solid #fed7aa; vertical-align: top; text-align: right; font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.4;">
                                ' . $safeVenue . '
                            </td>
                        </tr>
                        <tr>
                            <td class="email-detail-label email-detail-row" style="padding: 10px 8px 10px 0; border-bottom: 1px solid #fed7aa; vertical-align: top; width: 36%; font-size: 12.5px; font-weight: 600; color: #0f172a;">
                                Format &amp; Age
                            </td>
                            <td class="email-detail-value email-detail-row" style="padding: 10px 0 10px 8px; border-bottom: 1px solid #fed7aa; vertical-align: top; text-align: right; font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.4;">
                                ' . $formatAndAge . '
                            </td>
                        </tr>
                        <tr>
                            <td class="email-detail-label email-detail-row" style="padding: 10px 8px 10px 0; border-bottom: 1px solid #fed7aa; vertical-align: top; width: 36%; font-size: 12.5px; font-weight: 600; color: #0f172a;">
                                Dress Code
                            </td>
                            <td class="email-detail-value email-detail-row" style="padding: 10px 0 10px 8px; border-bottom: 1px solid #fed7aa; vertical-align: top; text-align: right; font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.4;">
                                ' . $safeDressCode . '
                            </td>
                        </tr>
                        <tr>
                            <td class="email-detail-label email-detail-row" style="padding: 10px 8px 10px 0; border-bottom: 1px solid #fed7aa; vertical-align: top; width: 36%; font-size: 12.5px; font-weight: 600; color: #0f172a;">
                                What to Bring
                            </td>
                            <td class="email-detail-value email-detail-row" style="padding: 10px 0 10px 8px; border-bottom: 1px solid #fed7aa; vertical-align: top; text-align: right; font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.4;">
                                ' . $safeWhatToBring . '
                            </td>
                        </tr>
                        <tr>
                            <td class="email-detail-label" style="padding: 10px 8px 10px 0; vertical-align: top; width: 36%; font-size: 12.5px; font-weight: 600; color: #0f172a;">
                                Reg. Deadline
                            </td>
                            <td class="email-detail-value" style="padding: 10px 0 10px 8px; vertical-align: top; text-align: right; font-size: 12.5px; font-weight: 800; color: #0f172a; line-height: 1.4;">
                                ' . htmlspecialchars($deadlineText, ENT_QUOTES, 'UTF-8') . '
                            </td>
                        </tr>
                    </table>
                </div>

                <p class="email-footer-text" style="margin: 18px 0 0 0; font-size: 11.5px; line-height: 1.5; color: #0f172a; text-align: center;">
                    Milagroso Youth Event Registration System &bull; Sogod, Southern Leyte
                </p>
            </div>
        </div>
    </body>
    </html>';
}

syncEventAndRegistrationStatuses($conn);

$error = '';
$categories = $conn->query("SELECT * FROM event_categories WHERE is_active = 1");

$manilaNow = new DateTime('now', new DateTimeZone('Asia/Manila'));
$manilaTodayDate = $manilaNow->format('Y-m-d');
$manilaCurrentTime = $manilaNow->format('H:i');
$manilaMinDatetimeLocal = $manilaNow->format('Y-m-d\TH:i');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['event_title'] ?? '');
    $categoryId = intval($_POST['category_id'] ?? 0);
    $shortDesc = trim($_POST['short_description'] ?? '');
    $description = trim($_POST['event_description'] ?? '');
    $eventDate = $_POST['event_date'] ?? '';
    $startTime = $_POST['start_time'] ?? '';
    $endTime = trim($_POST['end_time'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $regStart = $_POST['registration_start'] ?? '';
    $regDeadline = $_POST['registration_deadline'] ?? '';
    $maxParticipants = intval($_POST['maximum_participants'] ?? 0);
    $participationType = trim($_POST['participation_type'] ?? '');
    $regMethod = trim($_POST['registration_method'] ?? '');
    $requestedRegStatus = trim($_POST['registration_status'] ?? 'Open');
    $requestedEventStatus = trim($_POST['event_status'] ?? 'Upcoming');
    $organizerName = trim($_POST['organizer_name'] ?? '');
    $minAge = trim($_POST['minimum_age'] ?? '');
    $maxAge = trim($_POST['maximum_age'] ?? '');
    $dressCode = trim($_POST['dress_code'] ?? '');
    $whatToBring = trim($_POST['what_to_bring'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $isPublished = isset($_POST['is_published']) ? 1 : 0;
    $adminId = $_SESSION['admin_id'] ?? 1;

    $manilaCheckNow = new DateTime('now', new DateTimeZone('Asia/Manila'));
    $currentManilaDate = $manilaCheckNow->format('Y-m-d');
    $currentManilaTime = $manilaCheckNow->format('H:i');
    $currentManilaDatetime = $manilaCheckNow->format('Y-m-d\TH:i');

    $expectedEventStatus = computeManilaEventStatus($eventDate, $startTime, $endTime, '', $manilaCheckNow);
    $finalEventStatus = ($requestedEventStatus === 'Cancelled') ? 'Cancelled' : $expectedEventStatus;

    $expectedRegStatus = computeManilaRegistrationStatus(
        $regStart,
        $regDeadline,
        $finalEventStatus,
        $maxParticipants,
        0,
        '',
        $manilaCheckNow
    );

    $imagePath = null;
    $hasValidImage = false;
    if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['event_image']['tmp_name'];
        $fileName = time() . '_' . preg_replace("/[^a-zA-Z0-9._]/", "_", $_FILES['event_image']['name']);
        $uploadDir = '../../uploads/events/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        if (move_uploaded_file($fileTmp, $uploadDir . $fileName)) {
            $imagePath = 'uploads/events/' . $fileName;
            $hasValidImage = true;
        }
    }

    if (
        empty($title) ||
        $categoryId <= 0 ||
        empty($shortDesc) ||
        empty($description) ||
        empty($eventDate) ||
        empty($startTime) ||
        empty($endTime) ||
        empty($location) ||
        empty($regStart) ||
        empty($regDeadline) ||
        empty($organizerName) ||
        $minAge === '' ||
        $maxAge === '' ||
        empty($dressCode) ||
        empty($whatToBring) ||
        empty($contactPerson) ||
        $maxParticipants <= 0 ||
        empty($requestedEventStatus) ||
        empty($requestedRegStatus) ||
        empty($regMethod) ||
        empty($participationType) ||
        !$hasValidImage
    ) {
        $error = "Please complete all fields—including the event banner image—before publishing the event.";
    } elseif ($eventDate < $currentManilaDate) {
        $error = "You cannot select a past event date based on Manila time ({$currentManilaDate}).";
    } elseif ($eventDate === $currentManilaDate && substr($startTime, 0, 5) < $currentManilaTime) {
        $error = "You cannot select a start time that has already passed in Manila time ({$manilaCheckNow->format('g:i A')} PHT).";
    } elseif ($requestedEventStatus !== 'Cancelled' && $requestedEventStatus !== $expectedEventStatus) {
        $error = "Selected Event Status ('{$requestedEventStatus}') does not match the Manila schedule ({$expectedEventStatus}).";
    } elseif (substr($regStart, 0, 16) < $currentManilaDatetime) {
        $error = "Registration start date/time cannot be in the past based on Manila time ({$manilaCheckNow->format('M j, Y g:i A')} PHT).";
    } elseif (substr($regDeadline, 0, 16) < $currentManilaDatetime) {
        $error = "Registration deadline cannot be in the past based on Manila time ({$manilaCheckNow->format('M j, Y g:i A')} PHT).";
    } elseif (strtotime($regDeadline) < strtotime($regStart)) {
        $error = "Registration deadline cannot be earlier than the registration start date/time.";
    } elseif ($requestedRegStatus !== 'Closed' && $requestedRegStatus !== $expectedRegStatus) {
        $error = "Selected Registration Status ('{$requestedRegStatus}') does not match the Manila registration schedule ({$expectedRegStatus}).";
    } elseif ($requestedRegStatus === 'Closed' && $finalEventStatus !== 'Cancelled' && $finalEventStatus !== 'Completed' && substr($regDeadline, 0, 16) < $currentManilaDatetime) {
        $error = "Registration deadline has already passed in Manila time; registration status must remain Closed.";
    } elseif (intval($maxAge) < intval($minAge)) {
        $error = "Maximum age cannot be lower than minimum age.";
    } elseif (strtotime($endTime) < strtotime($startTime)) {
        $error = "End time cannot be earlier than the start time.";
    } else {
        $check_sql = "SELECT event_id FROM events WHERE event_date = ? AND start_time = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ss", $eventDate, $startTime);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error = "An event is already scheduled on this exact date and start time. Duplicate time slots are not allowed.";
            $check_stmt->close();
        } else {
            $check_stmt->close();

            $eventStatus = $finalEventStatus;
            $registrationStatus = ($requestedRegStatus === 'Closed') ? 'Closed' : $expectedRegStatus;
            $minAgeInt = intval($minAge);
            $maxAgeInt = intval($maxAge);

            $stmt = $conn->prepare("INSERT INTO events (category_id, event_title, short_description, event_description, event_image, event_date, start_time, end_time, location, organizer_name, contact_person, minimum_age, maximum_age, dress_code, what_to_bring, registration_start, registration_deadline, maximum_participants, participation_type, registration_method, registration_status, event_status, is_published, published_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)");
            
            $stmt->bind_param("issssssssssiissssissssii", $categoryId, $title, $shortDesc, $description, $imagePath, $eventDate, $startTime, $endTime, $location, $organizerName, $contactPerson, $minAgeInt, $maxAgeInt, $dressCode, $whatToBring, $regStart, $regDeadline, $maxParticipants, $participationType, $regMethod, $registrationStatus, $eventStatus, $isPublished, $adminId);

            if ($stmt->execute()) {
                $newEventId = (int)$stmt->insert_id;
                $stmt->close();

                seedDefaultEvaluationQuestions($conn, $newEventId);
                syncEventAndRegistrationStatuses($conn);

                $settingsQ = $conn->query("SELECT email_notifications_enabled, notify_new_event FROM system_settings WHERE setting_id = 1");
                $sysSet = $settingsQ ? $settingsQ->fetch_assoc() : null;

                if ($sysSet && $sysSet['email_notifications_enabled'] == 1 && $sysSet['notify_new_event'] == 1 && $isPublished == 1) {
                    $usersQ = $conn->query("SELECT user_id, email, first_name, last_name FROM users WHERE account_status = 'Active'");
                    if ($usersQ && $usersQ->num_rows > 0) {
                        $mail = new PHPMailer(true);
                        try {
                            $mail->isSMTP();
                            $mail->Host       = 'smtp.gmail.com';
                            $mail->SMTPAuth   = true;
                            $mail->Username   = 'milagrosoeventregistration@gmail.com';
                            $mail->Password   = 'xmcxzymummieddsj';
                            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                            $mail->Port       = 587;
                            $mail->SMTPOptions = array('ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true));
                            $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
                            $mail->isHTML(true);

                            while ($u = $usersQ->fetch_assoc()) {
                                $recipientEmail = $u['email'];
                                $fullName = trim($u['first_name'] . ' ' . $u['last_name']);
                                $subject = "Official Invitation: New Community Event - " . $title;
                                $plainMessage = "Hello, " . $fullName . "!\n\nThe " . $organizerName . " warmly invites you to join our upcoming youth event: " . $title . ".\n\nDate: " . date('F j, Y', strtotime($eventDate)) . "\nTime: " . date('g:i A', strtotime($startTime)) . " - " . date('g:i A', strtotime($endTime)) . "\nVenue: " . $location . "\nFormat & Age: " . $participationType . " · Ages " . $minAgeInt . "-" . $maxAgeInt . "\nDress Code: " . $dressCode . "\nWhat to Bring: " . $whatToBring . "\nRegistration Deadline: " . date('F j, Y g:i A', strtotime($regDeadline)) . "\n\nLog in to your portal to reserve your slot.";

                                $mail->clearAddresses();
                                $mail->addAddress($recipientEmail, $fullName);
                                $mail->Subject = $subject;
                                $mail->Body = buildEventInvitationEmailHtml(
                                    $fullName,
                                    $organizerName,
                                    $title,
                                    $shortDesc,
                                    $eventDate,
                                    $startTime,
                                    $endTime,
                                    $location,
                                    $participationType,
                                    $minAgeInt,
                                    $maxAgeInt,
                                    $dressCode,
                                    $whatToBring,
                                    $regDeadline
                                );
                                $mail->send();

                                $logStmt = $conn->prepare("INSERT INTO email_logs (user_id, event_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, ?, 'New Event', ?, ?, 'Sent')");
                                $logStmt->bind_param("iisss", $u['user_id'], $newEventId, $recipientEmail, $subject, $plainMessage);
                                $logStmt->execute();
                                $logStmt->close();
                            }
                        } catch (Exception $e) {}
                    }
                }

                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            title: 'Success!',
                            text: 'Event created and official announcements sent to all members.',
                            icon: 'success',
                            confirmButtonColor: '#f25c43'
                        }).then(() => {
                            window.location.href = 'events_list.php';
                        });
                    });
                </script>";
            } else {
                $error = "Database error: " . $conn->error;
                $stmt->close();
            }
        }
    }
}
?>

<link rel="stylesheet" href="../../CSS/Admins/events.css">
<style>
.form-container-card {
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    margin: 0 auto;
}

.completion-status-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px 18px;
    margin-bottom: 20px;
}

.completion-status-text {
    font-size: 0.86rem;
    color: #334155;
}

.completion-counter-pill {
    padding: 5px 12px;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 700;
    background: #e2e8f0;
    color: #475569;
}

.completion-counter-pill.is-ready {
    background: #ffedd5;
    color: #c2410c;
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
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.btn-picker-done:hover {
    background: #e2e8f0;
}

.btn-picker-done.confirmed {
    background: #fff7ed;
    border-color: #fdba74;
    color: #c2410c;
}

.time-restriction-alert {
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

.time-restriction-alert.visible {
    display: flex;
}

.field-helper-hint {
    display: block;
    margin-top: 5px;
    font-size: 0.76rem;
    color: #64748b;
}

.btn-publish-gated {
    background-color: #cbd5e1 !important;
    color: #64748b !important;
    border: none !important;
    cursor: not-allowed !important;
    opacity: 0.85;
    transition: background-color 0.2s ease, color 0.2s ease, transform 0.15s ease;
}

.btn-publish-gated.ready-orange {
    background-color: #f25c43 !important;
    color: #ffffff !important;
    cursor: pointer !important;
    opacity: 1;
}

.btn-publish-gated.ready-orange:hover {
    background-color: #dc4c34 !important;
}
</style>

<div class="form-container-card">
    <div class="form-header">
        <h2>Create New Community Event</h2>
        <p>Complete every field below to enable the Publish Event button (Manila Time / PHT enforced)</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert-box error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="completion-status-bar">
        <div class="completion-status-text" id="formCompletionMessage">
            Fill out all fields—including title, category, descriptions, dates, times, venue, age, logistics, slots, and banner image—to unlock the orange Publish Event button.
        </div>
        <span class="completion-counter-pill" id="formCompletionCounter">0 / 22 Completed</span>
    </div>

    <form action="create_event.php" method="POST" enctype="multipart/form-data" class="admin-form" id="createEventForm">
        <div class="form-row">
            <div class="form-group span-2">
                <label for="event_title">Event Title *</label>
                <input type="text" id="event_title" name="event_title" required placeholder="e.g. Youth Leadership Summit 2026">
            </div>
            <div class="form-group">
                <label for="category_id">Category *</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Select Category</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="short_description">Short Description (Card Subtitle) *</label>
            <input type="text" id="short_description" name="short_description" required placeholder="Brief summary...">
        </div>

        <div class="form-group">
            <label for="event_description">Full Description *</label>
            <textarea id="event_description" name="event_description" rows="5" required placeholder="Detailed overview..."></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="event_date">Event Date * (Manila Time)</label>
                <div class="picker-done-row">
                    <div class="input-with-icon"><input type="date" id="event_date" name="event_date" min="<?= htmlspecialchars($manilaTodayDate) ?>" required></div>
                    <button type="button" class="btn-picker-done" id="doneEventDateBtn" onclick="confirmDateTimeSelection('event_date', this)">Done</button>
                </div>
            </div>
            <div class="form-group">
                <label for="start_time">Start Time * (Manila Time)</label>
                <div class="picker-done-row">
                    <div class="input-with-icon"><input type="time" id="start_time" name="start_time" required></div>
                    <button type="button" class="btn-picker-done" id="doneStartTimeBtn" onclick="confirmDateTimeSelection('start_time', this)">Done</button>
                </div>
            </div>
            <div class="form-group">
                <label for="end_time">End Time *</label>
                <div class="picker-done-row">
                    <div class="input-with-icon"><input type="time" id="end_time" name="end_time" required></div>
                    <button type="button" class="btn-picker-done" id="doneEndTimeBtn" onclick="confirmDateTimeSelection('end_time', this)">Done</button>
                </div>
            </div>
        </div>

        <div class="time-restriction-alert" id="timeRestrictionAlert" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span id="timeRestrictionAlertText"></span>
        </div>

        <div class="form-group">
            <label for="location">Venue / Location *</label>
            <input type="text" id="location" name="location" required placeholder="e.g. Barangay Hall">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="registration_start">Registration Start * (Manila Time)</label>
                <div class="picker-done-row">
                    <div class="input-with-icon"><input type="datetime-local" id="registration_start" name="registration_start" min="<?= htmlspecialchars($manilaMinDatetimeLocal) ?>" required></div>
                    <button type="button" class="btn-picker-done" id="doneRegStartBtn" onclick="confirmDateTimeSelection('registration_start', this)">Done</button>
                </div>
            </div>
            <div class="form-group">
                <label for="registration_deadline">Registration Deadline * (Manila Time)</label>
                <div class="picker-done-row">
                    <div class="input-with-icon"><input type="datetime-local" id="registration_deadline" name="registration_deadline" min="<?= htmlspecialchars($manilaMinDatetimeLocal) ?>" required></div>
                    <button type="button" class="btn-picker-done" id="doneRegDeadlineBtn" onclick="confirmDateTimeSelection('registration_deadline', this)">Done</button>
                </div>
            </div>
        </div>

        <div class="time-restriction-alert" id="regTimeRestrictionAlert" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span id="regTimeRestrictionAlertText"></span>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="organizer_name">Organizer *</label>
                <input type="text" id="organizer_name" name="organizer_name" required value="Milagroso Youth Council">
            </div>
            <div class="form-group">
                <label for="minimum_age">Minimum Age *</label>
                <input type="number" id="minimum_age" name="minimum_age" required value="12">
            </div>
            <div class="form-group">
                <label for="maximum_age">Maximum Age *</label>
                <input type="number" id="maximum_age" name="maximum_age" required value="30">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="dress_code">Dress Code *</label>
                <input type="text" id="dress_code" name="dress_code" required value="Casual / Comfortable">
            </div>
            <div class="form-group">
                <label for="what_to_bring">What to Bring *</label>
                <input type="text" id="what_to_bring" name="what_to_bring" required value="Valid ID, Water Bottle">
            </div>
            <div class="form-group">
                <label for="contact_person">Contact Person *</label>
                <input type="text" id="contact_person" name="contact_person" required value="SK Chairperson">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="maximum_participants">Maximum Slots *</label>
                <input type="number" id="maximum_participants" name="maximum_participants" min="1" required value="50">
            </div>
            <div class="form-group">
                <label for="event_status">Event Status * (Auto-synced with Manila Time)</label>
                <select id="event_status" name="event_status" required onchange="validateEventStatusSelection()">
                    <option value="Upcoming" selected>Upcoming</option>
                    <option value="Ongoing">Ongoing</option>
                    <option value="Completed">Completed</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
                <small class="field-helper-hint" id="eventStatusScheduleHint">Follows Manila date &amp; time automatically; also auto-updates in the database as time passes.</small>
            </div>
            <div class="form-group">
                <label for="registration_status">Registration Status * (Auto-synced with Manila Time)</label>
                <select id="registration_status" name="registration_status" required onchange="validateRegistrationStatusSelection()">
                    <option value="Open" selected>Open</option>
                    <option value="Not Yet Open">Not Yet Open</option>
                    <option value="Full">Full</option>
                    <option value="Closed">Closed</option>
                </select>
                <small class="field-helper-hint" id="regStatusScheduleHint">Follows registration start, deadline, slots, and event status in Manila time; also auto-updates in the database.</small>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="registration_method">Registration Method *</label>
                <select id="registration_method" name="registration_method" required>
                    <option value="Requires Approval" selected>Requires Approval</option>
                    <option value="Instant Registration">Instant Registration</option>
                </select>
            </div>
            <div class="form-group">
                <label for="participation_type">Participation Type *</label>
                <select id="participation_type" name="participation_type" required>
                    <option value="Individual">Individual</option>
                    <option value="Team-Based">Team-Based</option>
                </select>
            </div>
            <div class="form-group checkbox-group" style="display: flex; align-items: center; padding-top: 25px;">
                <label><input type="checkbox" name="is_published" value="1" checked> Publish immediately to users view</label>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group span-2">
                <label for="event_image">Event Banner Image *</label>
                <div class="file-upload-wrapper">
                    <input type="file" id="event_image" name="event_image" accept="image/*" required class="file-upload-input" onchange="updateFileName(this)">
                    <div class="file-upload-btn"><i class="fa-solid fa-cloud-arrow-up"></i> Browse File</div>
                    <span class="file-upload-name" id="fileNameDisplay">No file chosen</span>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <a href="events_list.php" class="btn-cancel">Cancel</a>
            <button type="submit" class="btn-submit btn-publish-gated" id="publishEventBtn" disabled>Publish Event</button>
        </div>
    </form>
</div>

<script>
const requiredAllFields = [
    { el: document.getElementById('event_title'), label: 'Event Title' },
    { el: document.getElementById('category_id'), label: 'Category' },
    { el: document.getElementById('short_description'), label: 'Short Description' },
    { el: document.getElementById('event_description'), label: 'Full Description' },
    { el: document.getElementById('event_date'), label: 'Event Date' },
    { el: document.getElementById('start_time'), label: 'Start Time' },
    { el: document.getElementById('end_time'), label: 'End Time' },
    { el: document.getElementById('location'), label: 'Venue / Location' },
    { el: document.getElementById('registration_start'), label: 'Registration Start' },
    { el: document.getElementById('registration_deadline'), label: 'Registration Deadline' },
    { el: document.getElementById('organizer_name'), label: 'Organizer' },
    { el: document.getElementById('minimum_age'), label: 'Minimum Age' },
    { el: document.getElementById('maximum_age'), label: 'Maximum Age' },
    { el: document.getElementById('dress_code'), label: 'Dress Code' },
    { el: document.getElementById('what_to_bring'), label: 'What to Bring' },
    { el: document.getElementById('contact_person'), label: 'Contact Person' },
    { el: document.getElementById('maximum_participants'), label: 'Maximum Slots' },
    { el: document.getElementById('event_status'), label: 'Event Status' },
    { el: document.getElementById('registration_status'), label: 'Registration Status' },
    { el: document.getElementById('registration_method'), label: 'Registration Method' },
    { el: document.getElementById('participation_type'), label: 'Participation Type' },
    { el: document.getElementById('event_image'), label: 'Event Banner Image' }
];

let lastPassedTimeAlertKey = '';
let lastRegAlertKey = '';
let lastStatusAlertKey = '';
let lastRegStatusAlertKey = '';
let userManuallyChoseEventStatus = false;
let userManuallyForcedRegClosed = false;

function getManilaDateTimeParts() {
    const now = new Date();
    const formatter = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false
    });
    const displayFormatter = new Intl.DateTimeFormat('en-US', {
        timeZone: 'Asia/Manila',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    });
    const parts = formatter.formatToParts(now);
    const map = {};
    parts.forEach(p => {
        if (p.type !== 'literal') map[p.type] = p.value;
    });
    const hour = map.hour === '24' ? '00' : map.hour;
    const dateStr = `${map.year}-${map.month}-${map.day}`;
    const timeStr = `${hour}:${map.minute}`;
    return {
        date: dateStr,
        time: timeStr,
        datetimeLocal: `${dateStr}T${timeStr}`,
        displayNow: displayFormatter.format(now)
    };
}

function computeExpectedClientEventStatus(manilaNow) {
    const dateVal = document.getElementById('event_date').value;
    const startVal = document.getElementById('start_time').value;
    const endVal = document.getElementById('end_time').value;

    if (!dateVal) return 'Upcoming';
    if (dateVal > manilaNow.date) return 'Upcoming';
    if (dateVal < manilaNow.date) return 'Completed';

    const startNorm = startVal ? startVal.slice(0, 5) : '';
    const endNorm = endVal ? endVal.slice(0, 5) : '';

    if (startNorm && manilaNow.time < startNorm) return 'Upcoming';
    if (endNorm && manilaNow.time > endNorm) return 'Completed';
    return 'Ongoing';
}

function computeExpectedClientRegStatus(manilaNow, effectiveEventStatus) {
    if (effectiveEventStatus === 'Cancelled' || effectiveEventStatus === 'Completed') {
        return 'Closed';
    }

    const regStartVal = document.getElementById('registration_start').value.trim();
    const regDeadlineVal = document.getElementById('registration_deadline').value.trim();
    const maxSlots = parseInt(document.getElementById('maximum_participants').value, 10);

    const startNorm = isCompleteDatetimeLocal(regStartVal) ? regStartVal.slice(0, 16) : '';
    const deadlineNorm = isCompleteDatetimeLocal(regDeadlineVal) ? regDeadlineVal.slice(0, 16) : '';

    if (deadlineNorm && manilaNow.datetimeLocal > deadlineNorm) {
        return 'Closed';
    }

    if (userManuallyForcedRegClosed) {
        return 'Closed';
    }

    if (startNorm && manilaNow.datetimeLocal < startNorm) {
        return 'Not Yet Open';
    }

    if (!Number.isNaN(maxSlots) && maxSlots <= 0) {
        return 'Full';
    }

    return 'Open';
}

function syncEventStatusWithSchedule(notifyIfMismatch = false) {
    const statusSelect = document.getElementById('event_status');
    const hintEl = document.getElementById('eventStatusScheduleHint');
    const manilaNow = getManilaDateTimeParts();
    const expectedStatus = computeExpectedClientEventStatus(manilaNow);

    if (!userManuallyChoseEventStatus) {
        statusSelect.value = expectedStatus;
    }

    const currentVal = statusSelect.value;
    if (currentVal === 'Cancelled') {
        hintEl.textContent = `Set to Cancelled manually (overrides Manila schedule; expected schedule status: ${expectedStatus}).`;
        return true;
    }

    if (currentVal !== expectedStatus) {
        hintEl.textContent = `Schedule restriction: Based on Manila time (${manilaNow.displayNow} PHT), status must be "${expectedStatus}" or "Cancelled".`;
        if (notifyIfMismatch) {
            const key = `${expectedStatus}-${currentVal}-${manilaNow.date}-${manilaNow.time}`;
            if (key !== lastStatusAlertKey && typeof Swal !== 'undefined') {
                lastStatusAlertKey = key;
                Swal.fire({
                    title: 'Event Status Restriction',
                    text: `Based on the selected date/time in Manila time, this event should be "${expectedStatus}" unless marked "Cancelled".`,
                    icon: 'warning',
                    confirmButtonColor: '#f25c43'
                });
            }
        }
        return false;
    }

    lastStatusAlertKey = '';
    hintEl.textContent = `Synced with Manila schedule: "${expectedStatus}". Once saved in the database, status automatically updates as time passes.`;
    return true;
}

function syncRegStatusWithSchedule(notifyIfMismatch = false) {
    const regSelect = document.getElementById('registration_status');
    const hintEl = document.getElementById('regStatusScheduleHint');
    const manilaNow = getManilaDateTimeParts();
    const effectiveEventStatus = document.getElementById('event_status').value === 'Cancelled'
        ? 'Cancelled'
        : computeExpectedClientEventStatus(manilaNow);

    const expectedRegStatus = computeExpectedClientRegStatus(manilaNow, effectiveEventStatus);

    if (effectiveEventStatus === 'Cancelled' || effectiveEventStatus === 'Completed') {
        userManuallyForcedRegClosed = false;
        regSelect.value = 'Closed';
        hintEl.textContent = `Forced to Closed because event status is ${effectiveEventStatus}.`;
        return true;
    }

    if (!userManuallyForcedRegClosed) {
        regSelect.value = expectedRegStatus;
    }

    const currentVal = regSelect.value;
    if (currentVal === 'Closed' && expectedRegStatus !== 'Closed') {
        hintEl.textContent = `Forced to Closed manually (overrides open window; schedule status would be "${expectedRegStatus}").`;
        return true;
    }

    if (currentVal !== expectedRegStatus) {
        hintEl.textContent = `Schedule restriction: Based on Manila time (${manilaNow.displayNow} PHT), registration status should be "${expectedRegStatus}" (or forced "Closed").`;
        if (notifyIfMismatch) {
            const key = `${expectedRegStatus}-${currentVal}-${manilaNow.datetimeLocal}`;
            if (key !== lastRegStatusAlertKey && typeof Swal !== 'undefined') {
                lastRegStatusAlertKey = key;
                Swal.fire({
                    title: 'Registration Status Restriction',
                    text: `Based on Manila time and registration dates, registration status should be "${expectedRegStatus}" unless forced to "Closed".`,
                    icon: 'warning',
                    confirmButtonColor: '#f25c43'
                });
            }
        }
        return false;
    }

    lastRegStatusAlertKey = '';
    hintEl.textContent = `Synced with Manila registration window: "${expectedRegStatus}". Auto-updates in the database as time passes.`;
    return true;
}

function validateEventStatusSelection() {
    const statusSelect = document.getElementById('event_status');
    userManuallyChoseEventStatus = (statusSelect.value === 'Cancelled');
    const valid = syncEventStatusWithSchedule(true);
    if (!valid) {
        const manilaNow = getManilaDateTimeParts();
        statusSelect.value = computeExpectedClientEventStatus(manilaNow);
        userManuallyChoseEventStatus = false;
        syncEventStatusWithSchedule(false);
    }
    syncRegStatusWithSchedule(false);
    updatePublishButtonState();
}

function validateRegistrationStatusSelection() {
    const regSelect = document.getElementById('registration_status');
    const manilaNow = getManilaDateTimeParts();
    const effectiveEventStatus = document.getElementById('event_status').value === 'Cancelled'
        ? 'Cancelled'
        : computeExpectedClientEventStatus(manilaNow);

    if (regSelect.value === 'Closed') {
        userManuallyForcedRegClosed = true;
        syncRegStatusWithSchedule(false);
        updatePublishButtonState();
        return;
    }

    userManuallyForcedRegClosed = false;
    const valid = syncRegStatusWithSchedule(true);
    if (!valid) {
        regSelect.value = computeExpectedClientRegStatus(manilaNow, effectiveEventStatus);
        syncRegStatusWithSchedule(false);
    }
    updatePublishButtonState();
}

function showTimeRestrictionNotice(message, alertKey) {
    const alertBox = document.getElementById('timeRestrictionAlert');
    const alertText = document.getElementById('timeRestrictionAlertText');
    alertText.textContent = message;
    alertBox.classList.add('visible');

    if (alertKey && alertKey !== lastPassedTimeAlertKey && typeof Swal !== 'undefined') {
        lastPassedTimeAlertKey = alertKey;
        Swal.fire({
            title: 'Time Already Passed',
            text: message,
            icon: 'warning',
            confirmButtonColor: '#f25c43'
        });
    }
}

function clearTimeRestrictionNotice() {
    const alertBox = document.getElementById('timeRestrictionAlert');
    const alertText = document.getElementById('timeRestrictionAlertText');
    alertText.textContent = '';
    alertBox.classList.remove('visible');
    lastPassedTimeAlertKey = '';
}

function showRegRestrictionNotice(message, alertKey) {
    const alertBox = document.getElementById('regTimeRestrictionAlert');
    const alertText = document.getElementById('regTimeRestrictionAlertText');
    alertText.textContent = message;
    alertBox.classList.add('visible');

    if (alertKey && alertKey !== lastRegAlertKey && typeof Swal !== 'undefined') {
        lastRegAlertKey = alertKey;
        Swal.fire({
            title: 'Invalid Registration Date/Time',
            text: message,
            icon: 'warning',
            confirmButtonColor: '#f25c43'
        });
    }
}

function clearRegRestrictionNotice() {
    const alertBox = document.getElementById('regTimeRestrictionAlert');
    const alertText = document.getElementById('regTimeRestrictionAlertText');
    alertText.textContent = '';
    alertBox.classList.remove('visible');
    lastRegAlertKey = '';
}

function syncDoneButtonStates() {
    const pairs = [
        { inputId: 'event_date', btnId: 'doneEventDateBtn' },
        { inputId: 'start_time', btnId: 'doneStartTimeBtn' },
        { inputId: 'end_time', btnId: 'doneEndTimeBtn' },
        { inputId: 'registration_start', btnId: 'doneRegStartBtn' },
        { inputId: 'registration_deadline', btnId: 'doneRegDeadlineBtn' }
    ];
    pairs.forEach(({ inputId, btnId }) => {
        const inp = document.getElementById(inputId);
        const btn = document.getElementById(btnId);
        if (!inp || !btn) return;
        btn.classList.toggle('confirmed', inp.value.trim() !== '');
    });
}

function confirmDateTimeSelection(inputId, btnEl) {
    const inputEl = document.getElementById(inputId);
    if (!inputEl) return;

    if (typeof inputEl.blur === 'function') {
        inputEl.blur();
    }

    if (!inputEl.value || inputEl.value.trim() === '') {
        if (btnEl) btnEl.classList.remove('confirmed');
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'No Selection Yet',
                text: 'Please enter or select a date/time first before clicking Done.',
                icon: 'info',
                confirmButtonColor: '#f25c43'
            });
        }
        updatePublishButtonState();
        return;
    }

    handleDateOrTimeSelection(inputEl);
    syncDoneButtonStates();
}

function isCompleteDatetimeLocal(val) {
    return /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(val);
}

function handleDateOrTimeSelection(sourceEl) {
    const manilaNow = getManilaDateTimeParts();
    const dateInput = document.getElementById('event_date');
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const regStartInput = document.getElementById('registration_start');
    const regDeadlineInput = document.getElementById('registration_deadline');

    dateInput.min = manilaNow.date;
    regStartInput.min = manilaNow.datetimeLocal;
    regDeadlineInput.min = regStartInput.value && isCompleteDatetimeLocal(regStartInput.value) && regStartInput.value > manilaNow.datetimeLocal
        ? regStartInput.value
        : manilaNow.datetimeLocal;

    if (dateInput.value && dateInput.value < manilaNow.date) {
        const pastDateChosen = dateInput.value;
        dateInput.value = manilaNow.date;
        showTimeRestrictionNotice(
            `Cannot select past date (${pastDateChosen}). Switched to today's Manila date (${manilaNow.date})—times earlier than ${manilaNow.displayNow} PHT cannot be selected.`,
            `past-date-${pastDateChosen}-${manilaNow.time}`
        );
    }

    if (dateInput.value === manilaNow.date) {
        startTimeInput.min = manilaNow.time;

        if (startTimeInput.value && startTimeInput.value.length >= 5 && startTimeInput.value.slice(0, 5) < manilaNow.time) {
            const pickedStart = startTimeInput.value;
            startTimeInput.value = '';
            showTimeRestrictionNotice(
                `You cannot select ${pickedStart} because that time has already passed for ${manilaNow.date} in Manila time (${manilaNow.displayNow} PHT).`,
                `start-${manilaNow.date}-${pickedStart}-${manilaNow.time}`
            );
        } else if (endTimeInput.value && endTimeInput.value.length >= 5 && endTimeInput.value.slice(0, 5) < manilaNow.time) {
            const pickedEnd = endTimeInput.value;
            endTimeInput.value = '';
            showTimeRestrictionNotice(
                `You cannot select ${pickedEnd} for End Time because that time has already passed for ${manilaNow.date} in Manila time (${manilaNow.displayNow} PHT).`,
                `end-${manilaNow.date}-${pickedEnd}-${manilaNow.time}`
            );
        } else if (sourceEl === startTimeInput || sourceEl === dateInput) {
            clearTimeRestrictionNotice();
        }
    } else {
        startTimeInput.removeAttribute('min');
        if (sourceEl === dateInput || sourceEl === startTimeInput) {
            clearTimeRestrictionNotice();
        }
    }

    if (startTimeInput.value) {
        endTimeInput.min = startTimeInput.value;
        if (endTimeInput.value && endTimeInput.value < startTimeInput.value) {
            const pickedEndBeforeStart = endTimeInput.value;
            endTimeInput.value = '';
            showTimeRestrictionNotice(
                `End Time (${pickedEndBeforeStart}) cannot be earlier than Start Time (${startTimeInput.value}).`,
                `end-before-start-${startTimeInput.value}-${pickedEndBeforeStart}`
            );
        }
    } else {
        endTimeInput.removeAttribute('min');
    }

    const regStartVal = regStartInput.value.trim();
    const regDeadlineVal = regDeadlineInput.value.trim();
    let regHasInvalid = false;

    if (regStartVal && isCompleteDatetimeLocal(regStartVal) && regStartVal.slice(0, 16) < manilaNow.datetimeLocal) {
        regStartInput.value = '';
        regHasInvalid = true;
        showRegRestrictionNotice(
            `Registration Start (${regStartVal.replace('T', ' ')}) has already passed in Manila time (${manilaNow.displayNow} PHT). Please enter a current or future date/time.`,
            `reg-start-past-${regStartVal}-${manilaNow.datetimeLocal}`
        );
    }

    const updatedRegStart = regStartInput.value.trim();
    if (regDeadlineVal && isCompleteDatetimeLocal(regDeadlineVal)) {
        if (regDeadlineVal.slice(0, 16) < manilaNow.datetimeLocal) {
            regDeadlineInput.value = '';
            regHasInvalid = true;
            showRegRestrictionNotice(
                `Registration Deadline (${regDeadlineVal.replace('T', ' ')}) has already passed in Manila time (${manilaNow.displayNow} PHT).`,
                `reg-deadline-past-${regDeadlineVal}-${manilaNow.datetimeLocal}`
            );
        } else if (updatedRegStart && isCompleteDatetimeLocal(updatedRegStart) && regDeadlineVal < updatedRegStart) {
            regDeadlineInput.value = '';
            regHasInvalid = true;
            showRegRestrictionNotice(
                `Registration Deadline (${regDeadlineVal.replace('T', ' ')}) cannot be earlier than Registration Start (${updatedRegStart.replace('T', ' ')}).`,
                `reg-deadline-before-start-${updatedRegStart}-${regDeadlineVal}`
            );
        }
    }

    if (!regHasInvalid && (sourceEl === regStartInput || sourceEl === regDeadlineInput)) {
        clearRegRestrictionNotice();
    }

    if (sourceEl === dateInput || sourceEl === startTimeInput || sourceEl === endTimeInput) {
        userManuallyChoseEventStatus = false;
    }

    if (sourceEl === regStartInput || sourceEl === regDeadlineInput) {
        userManuallyForcedRegClosed = false;
    }

    syncEventStatusWithSchedule(false);
    syncRegStatusWithSchedule(false);
    syncDoneButtonStates();
    updatePublishButtonState();
}

function isFieldComplete(el) {
    if (!el) return false;
    if (el.type === 'file') {
        return !!(el.files && el.files.length > 0);
    }
    if (el.id === 'maximum_participants') {
        return parseInt(el.value, 10) > 0;
    }
    if (el.type === 'number') {
        return el.value.trim() !== '' && !Number.isNaN(Number(el.value));
    }
    return el.value.trim() !== '';
}

function updatePublishButtonState() {
    const btn = document.getElementById('publishEventBtn');
    const msgEl = document.getElementById('formCompletionMessage');
    const counterEl = document.getElementById('formCompletionCounter');
    const manilaNow = getManilaDateTimeParts();

    const missing = requiredAllFields
        .filter(item => !isFieldComplete(item.el))
        .map(item => item.label);

    const completedCount = requiredAllFields.length - missing.length;
    counterEl.textContent = `${completedCount} / ${requiredAllFields.length} Completed`;

    const eventDateVal = document.getElementById('event_date').value;
    const startTimeVal = document.getElementById('start_time').value;
    const endTimeVal = document.getElementById('end_time').value;
    const minAge = parseInt(document.getElementById('minimum_age').value, 10);
    const maxAge = parseInt(document.getElementById('maximum_age').value, 10);
    const regStart = document.getElementById('registration_start').value;
    const regDeadline = document.getElementById('registration_deadline').value;
    const selectedEventStatus = document.getElementById('event_status').value;
    const expectedEventStatus = computeExpectedClientEventStatus(manilaNow);
    const effectiveEventStatus = selectedEventStatus === 'Cancelled' ? 'Cancelled' : expectedEventStatus;
    const selectedRegStatus = document.getElementById('registration_status').value;
    const expectedRegStatus = computeExpectedClientRegStatus(manilaNow, effectiveEventStatus);

    let rangeError = '';
    if (eventDateVal && eventDateVal < manilaNow.date) {
        rangeError = `Event Date cannot be earlier than today's Manila date (${manilaNow.date}).`;
    } else if (eventDateVal === manilaNow.date && startTimeVal && startTimeVal < manilaNow.time) {
        rangeError = `Start Time cannot be earlier than the current Manila time (${manilaNow.displayNow} PHT).`;
    } else if (selectedEventStatus !== 'Cancelled' && selectedEventStatus !== expectedEventStatus) {
        rangeError = `Event Status "${selectedEventStatus}" does not match the Manila schedule ("${expectedEventStatus}").`;
    } else if (regStart && regStart.slice(0, 16) < manilaNow.datetimeLocal) {
        rangeError = `Registration Start cannot be earlier than Manila time (${manilaNow.displayNow} PHT).`;
    } else if (regDeadline && regDeadline.slice(0, 16) < manilaNow.datetimeLocal) {
        rangeError = `Registration Deadline cannot be earlier than Manila time (${manilaNow.displayNow} PHT).`;
    } else if (selectedRegStatus !== 'Closed' && selectedRegStatus !== expectedRegStatus) {
        rangeError = `Registration Status "${selectedRegStatus}" does not match the Manila registration window ("${expectedRegStatus}").`;
    } else if (!Number.isNaN(minAge) && !Number.isNaN(maxAge) && maxAge < minAge) {
        rangeError = 'Maximum Age must be greater than or equal to Minimum Age.';
    } else if (regStart && regDeadline && new Date(regDeadline) < new Date(regStart)) {
        rangeError = 'Registration Deadline cannot be earlier than Registration Start.';
    } else if (startTimeVal && endTimeVal && endTimeVal < startTimeVal) {
        rangeError = 'End Time cannot be earlier than Start Time.';
    }

    const allReady = (missing.length === 0) && (rangeError === '');

    btn.disabled = !allReady;
    if (allReady) {
        btn.classList.add('ready-orange');
        counterEl.classList.add('is-ready');
        msgEl.innerHTML = '<strong>All fields completed!</strong> The Publish Event button is now active and ready to submit.';
    } else {
        btn.classList.remove('ready-orange');
        counterEl.classList.remove('is-ready');
        if (rangeError) {
            msgEl.innerHTML = `<strong>Manila Time / Input Check:</strong> ${rangeError}`;
        } else {
            msgEl.innerHTML = `<strong>Incomplete Fields (${missing.length}):</strong> ${missing.join(', ')}.`;
        }
    }
}

function updateFileName(input) {
    const fileNameDisplay = document.getElementById('fileNameDisplay');
    if (input.files && input.files.length > 0) {
        fileNameDisplay.textContent = input.files[0].name;
    } else {
        fileNameDisplay.textContent = 'No file chosen';
    }
    updatePublishButtonState();
}

document.addEventListener('DOMContentLoaded', function() {
    const dateInput = document.getElementById('event_date');
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const regStartInput = document.getElementById('registration_start');
    const regDeadlineInput = document.getElementById('registration_deadline');

    [dateInput, startTimeInput, endTimeInput, regStartInput, regDeadlineInput].forEach(el => {
        el.addEventListener('input', () => handleDateOrTimeSelection(el));
        el.addEventListener('change', () => handleDateOrTimeSelection(el));
        el.addEventListener('blur', () => handleDateOrTimeSelection(el));
    });

    requiredAllFields.forEach(item => {
        if (
            !item.el ||
            item.el === dateInput ||
            item.el === startTimeInput ||
            item.el === endTimeInput ||
            item.el === regStartInput ||
            item.el === regDeadlineInput ||
            item.el.id === 'event_status' ||
            item.el.id === 'registration_status'
        ) return;
        item.el.addEventListener('input', updatePublishButtonState);
        item.el.addEventListener('change', updatePublishButtonState);
    });

    document.getElementById('createEventForm').addEventListener('submit', function(e) {
        handleDateOrTimeSelection(null);
        updatePublishButtonState();
        if (document.getElementById('publishEventBtn').disabled) {
            e.preventDefault();
            Swal.fire({
                title: 'Cannot Publish Yet',
                text: 'Please complete all fields and select valid Manila dates, times, and statuses.',
                icon: 'warning',
                confirmButtonColor: '#f25c43'
            });
        }
    });

    handleDateOrTimeSelection(null);
    setInterval(() => handleDateOrTimeSelection(null), 30000);
});
</script>