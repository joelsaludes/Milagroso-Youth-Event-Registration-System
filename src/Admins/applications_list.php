<?php
$pageTitle = "Manage Applications";
require_once 'admin_header.php';

require_once __DIR__ . '/../../PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$systemSenderName = 'Milagroso Youth Event Registration System';
$warmRegardsTeam  = 'Milagroso Youth Event Registration Team';
$smtpEmailUser    = 'milagrosoeventregistration@gmail.com';
$smtpEmailPass    = 'xmcxzymummieddsj';

$defaultAvatarDataUri = 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 80 80"><rect width="80" height="80" rx="40" fill="#e2e8f0"/><circle cx="40" cy="31" r="13" fill="#94a3b8"/><path d="M16 68c3.5-12 13-18 24-18s20.5 6 24 18" fill="#94a3b8"/></svg>');

function resolve_applicant_avatar($profilePicture, $fallbackDataUri) {
    $clean = trim((string)($profilePicture ?? ''));
    if ($clean === '') {
        return $fallbackDataUri;
    }
    if (preg_match('/^https?:\/\//i', $clean)) {
        return $clean;
    }
    $relPath = ltrim(str_replace('\\', '/', $clean), '/');
    $diskPath = __DIR__ . '/../../' . $relPath;
    if (!is_file($diskPath)) {
        return $fallbackDataUri;
    }
    return '../../' . $relPath;
}

function resolve_application_menu_actions(?string $status): array {
    $normalized = strtolower(trim((string)$status));

    if ($normalized === 'cancelled' || $normalized === 'canceled') {
        return [
            'can_approve' => true,
            'can_decline' => true,
            'can_remove'  => false,
        ];
    }

    if ($normalized === 'declined') {
        return [
            'can_approve' => true,
            'can_decline' => false,
            'can_remove'  => true,
        ];
    }

    if ($normalized === 'approved') {
        return [
            'can_approve' => false,
            'can_decline' => true,
            'can_remove'  => true,
        ];
    }

    return [
        'can_approve' => true,
        'can_decline' => true,
        'can_remove'  => true,
    ];
}

$folderEventId = isset($_GET['folder_event_id']) ? intval($_GET['folder_event_id']) : 0;
$statusFilter  = trim($_GET['status'] ?? '');
$search        = trim($_GET['search'] ?? '');

$returnUrlParams = [];
if ($folderEventId > 0) $returnUrlParams['folder_event_id'] = $folderEventId;
if (!empty($statusFilter)) $returnUrlParams['status'] = $statusFilter;
if (!empty($search)) $returnUrlParams['search'] = $search;
$baseReturnUrl = 'applications_list.php' . (!empty($returnUrlParams) ? '?' . http_build_query($returnUrlParams) : '');

if (isset($_GET['action'], $_GET['id'])) {
    $action = $_GET['action'];
    $appId = intval($_GET['id']);
    $adminId = (int)($_SESSION['admin_id'] ?? 1);

    $fetchQ = $conn->prepare("
        SELECT ea.*, u.email, u.first_name, u.last_name,
               e.event_title, e.event_date, e.start_time, e.end_time, e.location,
               e.short_description, e.event_description, e.organizer_name,
               e.dress_code, e.what_to_bring, e.event_status, e.registration_method
        FROM event_applications ea 
        INNER JOIN users u ON u.user_id = ea.user_id 
        INNER JOIN events e ON e.event_id = ea.event_id 
        WHERE ea.application_id = ?
        LIMIT 1
    ");
    $fetchQ->bind_param("i", $appId);
    $fetchQ->execute();
    $appData = $fetchQ->get_result()->fetch_assoc();
    $fetchQ->close();

    if ($appData) {
        $newStatus = '';
        $alertTitle = '';
        $alertText = '';
        $emailType = '';

        if ($action === 'approve') {
            $newStatus = 'Approved';
            $alertTitle = 'Application Approved!';
            $alertText = 'The participant has been approved and notified.';
            $emailType = 'Application Approved';
        } elseif ($action === 'decline') {
            $newStatus = 'Declined';
            $alertTitle = 'Application Declined';
            $alertText = 'The participant has been declined.';
            $emailType = 'Application Declined';
        } elseif ($action === 'remove' || $action === 'cancel') {
            $newStatus = 'Cancelled';
            $alertTitle = 'Application Removed';
            $alertText = 'The application has been cancelled/removed.';
            $emailType = 'Application Cancelled';
        }

        if (!empty($newStatus)) {
            $oldStatus = (string)($appData['application_status'] ?? '');

            $upd = $conn->prepare("UPDATE event_applications SET application_status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE application_id = ?");
            $upd->bind_param("sii", $newStatus, $adminId, $appId);
            $upd->execute();
            $upd->close();

            $hist = $conn->prepare("INSERT INTO application_status_history (application_id, old_status, new_status, changed_by) VALUES (?, ?, ?, ?)");
            $hist->bind_param("issi", $appId, $oldStatus, $newStatus, $adminId);
            $hist->execute();
            $hist->close();

            $setQ = $conn->query("SELECT email_notifications_enabled, notify_application_approved, notify_application_declined FROM system_settings WHERE setting_id = 1 LIMIT 1");
            $sys = $setQ ? $setQ->fetch_assoc() : null;

            $sendEmailFlag = false;
            if ($sys && (int)($sys['email_notifications_enabled'] ?? 0) === 1) {
                if ($newStatus === 'Approved' && (int)($sys['notify_application_approved'] ?? 0) === 1) $sendEmailFlag = true;
                if ($newStatus === 'Declined' && (int)($sys['notify_application_declined'] ?? 0) === 1) $sendEmailFlag = true;
            }

            $recipientEmail = trim((string)($appData['email'] ?? ''));

            if ($sendEmailFlag && !empty($recipientEmail) && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = $smtpEmailUser;
                    $mail->Password   = $smtpEmailPass;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;
                    $mail->SMTPOptions = array(
                        'ssl' => array(
                            'verify_peer' => false,
                            'verify_peer_name' => false,
                            'allow_self_signed' => true
                        )
                    );
                    $mail->CharSet = 'UTF-8';
                    $mail->Encoding = 'quoted-printable';
                    $mail->Sender = $smtpEmailUser;
                    $mail->setFrom($smtpEmailUser, $systemSenderName);
                    $mail->addReplyTo($smtpEmailUser, $warmRegardsTeam);
                    $mail->MessageID = '<' . bin2hex(random_bytes(16)) . '@milagrosoregistration.local>';
                    $mail->addCustomHeader('Auto-Submitted', 'auto-replied');
                    $mail->addCustomHeader('X-Auto-Response-Suppress', 'All');
                    $mail->isHTML(true);

                    $fullApplicantName = trim((string)($appData['first_name'] ?? '') . ' ' . (string)($appData['last_name'] ?? ''));
                    if ($fullApplicantName === '') {
                        $fullApplicantName = (string)($appData['first_name'] ?? 'Participant');
                    }
                    $eventTitleStr = trim((string)($appData['event_title'] ?? 'Youth Event'));
                    $safeName = htmlspecialchars($fullApplicantName, ENT_QUOTES, 'UTF-8');
                    $safeEventTitle = htmlspecialchars($eventTitleStr, ENT_QUOTES, 'UTF-8');
                    $safeStatus = htmlspecialchars($newStatus, ENT_QUOTES, 'UTF-8');
                    $safeSystemName = htmlspecialchars($systemSenderName, ENT_QUOTES, 'UTF-8');
                    $safeRegardsTeam = htmlspecialchars($warmRegardsTeam, ENT_QUOTES, 'UTF-8');

                    $isApprovedEmail = ($newStatus === 'Approved');

                    $bannerGradient = $isApprovedEmail
                        ? 'linear-gradient(135deg, #059669 0%, #10b981 55%, #f59e0b 100%)'
                        : 'linear-gradient(135deg, #b91c1c 0%, #ea580c 55%, #f59e0b 100%)';
                    $badgeBg = '#fef08a';
                    $badgeText = $isApprovedEmail ? 'APPLICATION APPROVED' : 'APPLICATION DECLINED';
                    $heroHeading = $isApprovedEmail ? 'Your Event Slot Is Confirmed' : 'Event Registration Status Update';
                    $heroSub = $isApprovedEmail
                        ? 'Your registration for this youth event has been approved.'
                        : 'Here is the latest status of your registration for this youth event.';
                    $statusPillBg = $isApprovedEmail ? '#dcfce7' : '#fee2e2';
                    $statusPillColor = $isApprovedEmail ? '#166534' : '#991b1b';
                    $statusPillBorder = $isApprovedEmail ? '#86efac' : '#fca5a5';
                    $boxBg = $isApprovedEmail ? '#fffbeb' : '#fff7ed';
                    $boxBorder = $isApprovedEmail ? '#f59e0b' : '#ea580c';
                    $tagBg = $isApprovedEmail ? '#059669' : '#b91c1c';
                    $decisionParagraph = $isApprovedEmail
                        ? 'Your application for <strong>' . $safeEventTitle . '</strong> has been <strong>APPROVED</strong>. Your slot is reserved for the upcoming activity.'
                        : 'Your application for <strong>' . $safeEventTitle . '</strong> was marked as <strong>DECLINED</strong> for this event schedule as available slots were filled or criteria were not met.';
                    $closingParagraph = $isApprovedEmail
                        ? 'Please arrive on time at the scheduled venue and check for any updates from our team.'
                        : 'You are welcome to submit an application for future activities organized by our team.';

                    $subject = $isApprovedEmail
                        ? "Event Registration Approved: " . $eventTitleStr
                        : "Event Registration Update: " . $eventTitleStr;
                    $plainMsg = "Hello " . $fullApplicantName . ",\n\n"
                        . "Event: " . $eventTitleStr . "\n"
                        . "Status: " . $newStatus . "\n\n"
                        . strip_tags($decisionParagraph) . "\n"
                        . $closingParagraph . "\n\n"
                        . "Warm regards,\n"
                        . $warmRegardsTeam;

                    $mail->clearAddresses();
                    $mail->addAddress($recipientEmail, $fullApplicantName);
                    $mail->Subject = $subject;
                    $mail->AltBody = $plainMsg;
                    $mail->Body = '
                        <!DOCTYPE html>
                        <html lang="en">
                        <head>
                            <meta charset="UTF-8">
                            <meta name="viewport" content="width=device-width, initial-scale=1.0">
                            <meta name="color-scheme" content="light dark">
                            <meta name="supported-color-schemes" content="light dark">
                            <title>' . $safeEventTitle . '</title>
                            <style>
                                :root {
                                    color-scheme: light dark;
                                    supported-color-schemes: light dark;
                                }
                                @media (prefers-color-scheme: dark) {
                                    .app-mail-outer {
                                        background-color: #111317 !important;
                                        color: #ffffff !important;
                                    }
                                    .app-mail-card {
                                        background-color: #181a1f !important;
                                        border-color: #2f3542 !important;
                                    }
                                    .app-mail-body {
                                        background-color: #181a1f !important;
                                        color: #ffffff !important;
                                    }
                                    .app-mail-text {
                                        color: #ffffff !important;
                                    }
                                    .app-mail-summary {
                                        background-color: #241911 !important;
                                        border-color: #f59e0b !important;
                                    }
                                    .app-mail-row {
                                        border-bottom-color: rgba(251, 191, 36, 0.25) !important;
                                    }
                                    .app-mail-footer {
                                        background-color: #121418 !important;
                                        border-top-color: #2f3542 !important;
                                        color: #ffffff !important;
                                    }
                                }
                            </style>
                        </head>
                        <body class="app-mail-outer" style="margin: 0; padding: 24px 14px; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
                            <div class="app-mail-card" style="max-width: 580px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.10);">
                                <div style="background: ' . $bannerGradient . '; padding: 26px 28px;">
                                    <div style="display: inline-block; background-color: ' . $badgeBg . '; color: #0f172a; font-size: 11px; font-weight: 800; letter-spacing: 0.9px; text-transform: uppercase; padding: 5px 12px; border-radius: 999px; margin-bottom: 12px; border: 1px solid #0f172a;">
                                        ' . $badgeText . '
                                    </div>
                                    <h2 style="margin: 0; font-size: 23px; line-height: 1.25; font-weight: 800; color: #ffffff;">
                                        ' . $heroHeading . '
                                    </h2>
                                    <p style="margin: 8px 0 0 0; font-size: 14px; line-height: 1.45; font-weight: 600; color: #ffffff;">
                                        ' . $heroSub . '
                                    </p>
                                </div>

                                <div class="app-mail-body" style="padding: 28px; background-color: #ffffff; color: #0f172a; line-height: 1.65;">
                                    <p class="app-mail-text" style="margin: 0 0 14px 0; font-size: 15px; color: #0f172a;">
                                        Hello <strong class="app-mail-text" style="color: #0f172a;">' . $safeName . '</strong>,
                                    </p>
                                    <p class="app-mail-text" style="margin: 0 0 22px 0; font-size: 14.5px; color: #0f172a;">
                                        ' . $decisionParagraph . '
                                    </p>

                                    <div class="app-mail-summary" style="background-color: ' . $boxBg . '; border: 1.5px solid ' . $boxBorder . '; border-radius: 14px; padding: 18px 20px; margin-bottom: 22px;">
                                        <div style="display: inline-block; background-color: ' . $tagBg . '; color: #ffffff; font-size: 11px; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; padding: 4px 10px; border-radius: 6px; margin-bottom: 12px;">
                                            OFFICIAL DECISION SUMMARY
                                        </div>
                                        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
                                            <tr>
                                                <td class="app-mail-text app-mail-row" style="padding: 9px 8px 9px 0; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 600; color: #0f172a; width: 36%;">Event Name</td>
                                                <td class="app-mail-text app-mail-row" style="padding: 9px 0 9px 8px; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 700; color: #0f172a; text-align: right;">' . $safeEventTitle . '</td>
                                            </tr>
                                            <tr>
                                                <td class="app-mail-text app-mail-row" style="padding: 9px 8px 9px 0; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 600; color: #0f172a; width: 36%;">Applicant</td>
                                                <td class="app-mail-text app-mail-row" style="padding: 9px 0 9px 8px; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 700; color: #0f172a; text-align: right;">' . $safeName . '</td>
                                            </tr>
                                            <tr>
                                                <td class="app-mail-text" style="padding: 9px 8px 9px 0; font-size: 13px; font-weight: 600; color: #0f172a; width: 36%;">Decision Status</td>
                                                <td style="padding: 9px 0 9px 8px; text-align: right;">
                                                    <span style="display: inline-block; background-color: ' . $statusPillBg . '; color: ' . $statusPillColor . '; border: 1px solid ' . $statusPillBorder . '; font-size: 12px; font-weight: 800; padding: 4px 12px; border-radius: 999px;">
                                                        ' . $safeStatus . '
                                                    </span>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>

                                    <p class="app-mail-text" style="margin: 0 0 18px 0; font-size: 14px; color: #0f172a;">
                                        ' . $closingParagraph . '
                                    </p>

                                    <p class="app-mail-text" style="margin: 0; font-size: 14px; color: #0f172a;">
                                        Warm regards,<br>
                                        <strong class="app-mail-text" style="color: #0f172a;">' . $safeRegardsTeam . '</strong>
                                    </p>
                                </div>

                                <div class="app-mail-footer" style="padding: 14px 28px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #0f172a; text-align: center;">
                                    ' . $safeSystemName . ' &bull; Sogod, Southern Leyte
                                </div>
                            </div>
                        </body>
                        </html>';
                    $mail->send();

                    $log = $conn->prepare("INSERT INTO email_logs (user_id, event_id, application_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Sent')");
                    $log->bind_param("iiissss", $appData['user_id'], $appData['event_id'], $appId, $recipientEmail, $emailType, $subject, $plainMsg);
                    $log->execute();
                    $log->close();
                } catch (Exception $e) {}
            }

            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: " . json_encode($alertTitle) . ",
                        text: " . json_encode($alertText) . ",
                        icon: 'success',
                        confirmButtonColor: '#f25c43'
                    }).then(() => {
                        window.location.href = " . json_encode($baseReturnUrl) . ";
                    });
                });
            </script>";
        }
    }
}

$pendingCountQ = $conn->query("SELECT COUNT(*) AS cnt FROM event_applications WHERE application_status = 'Pending'");
$pendingCount = $pendingCountQ ? (int)$pendingCountQ->fetch_assoc()['cnt'] : 0;

$foldersResult = null;
$activeFolderInfo = null;
$applicationsResult = null;
$totalRecords = 0;
$totalPages = 1;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

if ($folderEventId <= 0) {
    $folderSql = "
        SELECT 
            e.event_id,
            e.event_title,
            e.event_date,
            e.location,
            e.event_status,
            COUNT(ea.application_id) AS total_applicants,
            SUM(CASE WHEN ea.application_status = 'Pending' THEN 1 ELSE 0 END) AS pending_applicants,
            SUM(CASE WHEN ea.application_status = 'Approved' THEN 1 ELSE 0 END) AS approved_applicants,
            MAX(ea.applied_at) AS latest_application
        FROM events e
        INNER JOIN event_applications ea ON ea.event_id = e.event_id
        INNER JOIN users u ON u.user_id = ea.user_id
        WHERE 1=1
    ";
    $fParams = [];
    $fTypes = "";

    if (!empty($statusFilter)) {
        $folderSql .= " AND ea.application_status = ?";
        $fParams[] = $statusFilter;
        $fTypes .= "s";
    }

    if (!empty($search)) {
        $folderSql .= " AND (e.event_title LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
        $term = "%" . $search . "%";
        $fParams = array_merge($fParams, [$term, $term, $term, $term]);
        $fTypes .= "ssss";
    }

    $folderSql .= " GROUP BY e.event_id, e.event_title, e.event_date, e.location, e.event_status HAVING COUNT(ea.application_id) > 0 ORDER BY latest_application DESC, e.event_date DESC";

    $fStmt = $conn->prepare($folderSql);
    if (!empty($fParams)) {
        $fStmt->bind_param($fTypes, ...$fParams);
    }
    $fStmt->execute();
    $foldersResult = $fStmt->get_result();
} else {
    $evCheck = $conn->prepare("SELECT event_id, event_title, event_date, location, event_status FROM events WHERE event_id = ? LIMIT 1");
    $evCheck->bind_param("i", $folderEventId);
    $evCheck->execute();
    $activeFolderInfo = $evCheck->get_result()->fetch_assoc();
    $evCheck->close();

    if (!$activeFolderInfo) {
        $folderEventId = 0;
    } else {
        $whereSql = " WHERE ea.event_id = ?";
        $params = [$folderEventId];
        $types = "i";

        if (!empty($search)) {
            $whereSql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.contact_number LIKE ?)";
            $searchTerm = "%" . $search . "%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
            $types .= "ssss";
        }

        if (!empty($statusFilter)) {
            $whereSql .= " AND ea.application_status = ?";
            $params[] = $statusFilter;
            $types .= "s";
        }

        $countQuery = "SELECT COUNT(*) AS total FROM event_applications ea INNER JOIN users u ON u.user_id = ea.user_id" . $whereSql;
        $countStmt = $conn->prepare($countQuery);
        $countStmt->bind_param($types, ...$params);
        $countStmt->execute();
        $totalRecords = (int)$countStmt->get_result()->fetch_assoc()['total'];
        $totalPages = max(1, ceil($totalRecords / $limit));
        $countStmt->close();

        $queryStr = "
            SELECT ea.*, u.first_name, u.last_name, u.gender, u.birthday, u.barangay_address, u.purok, u.contact_number, u.email, u.profile_picture, u.youth_classification, u.sk_voter, e.event_title 
            FROM event_applications ea 
            INNER JOIN users u ON u.user_id = ea.user_id 
            INNER JOIN events e ON e.event_id = ea.event_id 
            " . $whereSql . " 
            ORDER BY ea.applied_at DESC 
            LIMIT ?, ?
        ";

        $listParams = $params;
        $listParams[] = $offset;
        $listParams[] = $limit;
        $listTypes = $types . "ii";

        $stmt = $conn->prepare($queryStr);
        $stmt->bind_param($listTypes, ...$listParams);
        $stmt->execute();
        $applicationsResult = $stmt->get_result();
    }
}

$tabBaseParams = [];
if ($folderEventId > 0) $tabBaseParams['folder_event_id'] = $folderEventId;
if (!empty($search)) $tabBaseParams['search'] = $search;
$tabPrefix = !empty($tabBaseParams) ? http_build_query($tabBaseParams) . '&' : '';
?>

<link rel="stylesheet" href="../../CSS/Admins/applications.css">
<style>
.table-responsive {
    overflow-x: visible !important;
}

.admin-data-table thead th {
    background: linear-gradient(180deg, #ffffff 0%, #fff7ed 100%) !important;
    color: #0f172a !important;
    font-weight: 800 !important;
    font-size: 11.5px !important;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 15px 18px !important;
    border-bottom: 2.5px solid #f25c43 !important;
    vertical-align: middle;
    line-height: 1.3;
}

.admin-data-table thead th:last-child,
.admin-data-table tbody td:last-child {
    padding-right: 22px !important;
}

.al-pagination-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 16px 20px;
    background: #fffaf5;
    border-top: 1px solid #fed7aa;
    border-bottom-left-radius: 16px;
    border-bottom-right-radius: 16px;
}

.al-pagination-info {
    font-size: 0.84rem;
    font-weight: 700;
    color: #193653;
}

.al-pagination-buttons {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.al-page-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 34px;
    height: 34px;
    padding: 0 11px;
    border-radius: 9px;
    border: 1px solid #fdba74;
    background: #ffffff;
    color: #112335;
    font-size: 0.84rem;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.15s ease;
}

.al-page-btn:hover:not(.is-active) {
    background: #fff7ed;
    border-color: #f25c43;
    color: #c2410c;
}

.al-page-btn.is-active {
    background: linear-gradient(135deg, #f25c43 0%, #e67e22 100%);
    color: #ffffff;
    border-color: transparent;
    box-shadow: 0 4px 10px rgba(242, 92, 67, 0.25);
}

.applicant-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
    background: #e2e8f0;
    display: block;
}

.modal-profile-img {
    width: 96px;
    height: 96px;
    border-radius: 50%;
    object-fit: cover;
    background: #e2e8f0;
    display: block;
    margin: 0 auto 12px auto;
}

.event-folders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
    gap: 18px;
}

.event-folder-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 18px;
    text-decoration: none;
    color: inherit;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}

.event-folder-card:hover {
    transform: translateY(-3px);
    border-color: #f97316;
    box-shadow: 0 10px 22px rgba(15, 23, 42, 0.08);
}

.folder-card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
}

.folder-icon-badge {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    background: #fff7ed;
    border: 1px solid #ffedd5;
    color: #ea580c;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
}

.folder-title {
    margin: 0 0 6px 0;
    font-size: 1rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.35;
}

.folder-meta {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 0.82rem;
    color: #64748b;
}

.folder-meta span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.folder-card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-top: 16px;
    padding-top: 12px;
    border-top: 1px solid #f1f5f9;
    font-size: 0.85rem;
}

.folder-applicant-count {
    font-weight: 700;
    color: #0f172a;
}

.folder-pending-pill {
    background: #fff7ed;
    color: #c2410c;
    border: 1px solid #fed7aa;
    padding: 3px 9px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
}

.folder-breadcrumb-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px 18px;
    margin-bottom: 16px;
}

.btn-back-folders {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 8px;
    background: #f1f5f9;
    color: #0f172a;
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 600;
    border: 1px solid #cbd5e1;
    transition: background 0.15s ease;
}

.btn-back-folders:hover {
    background: #e2e8f0;
}

.dropdown-container {
    position: relative;
    display: inline-block;
    text-align: left;
}

.btn-burger-toggle {
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    color: #334155;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.btn-burger-toggle:hover {
    background: #e2e8f0;
}

.dropdown-menu-custom {
    display: none;
    position: absolute;
    right: 0;
    top: 100%;
    margin-top: 4px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    min-width: 200px;
    z-index: 9999;
    padding: 6px;
}

.dropdown-container.active .dropdown-menu-custom {
    display: block;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    color: #334155;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    border-radius: 6px;
    transition: background 0.15s;
    background: transparent;
    border: none;
    width: 100%;
    text-align: left;
    cursor: pointer;
    box-sizing: border-box;
}

.dropdown-item:hover {
    background: #f8fafc;
    color: #0f172a;
}
</style>

<div class="applications-page-container">
    <div class="page-header-actions">
        <div>
            <h2>Manage Event Applications</h2>
            <p><?= $folderEventId > 0 ? 'Review applicants for ' . htmlspecialchars($activeFolderInfo['event_title'], ENT_QUOTES, 'UTF-8') . '.' : 'Select an event folder with applicants to review registrations and approvals.' ?></p>
        </div>
        <div class="filter-badges-group">
            <a href="applications_list.php?<?= htmlspecialchars($tabPrefix, ENT_QUOTES, 'UTF-8') ?>" class="filter-tab <?= empty($statusFilter) ? 'active' : '' ?>">All</a>
            <a href="applications_list.php?<?= htmlspecialchars($tabPrefix, ENT_QUOTES, 'UTF-8') ?>status=Pending" class="filter-tab <?= ($statusFilter === 'Pending') ? 'active' : '' ?>">
                Pending <span class="counter-bubble"><?= $pendingCount ?></span>
            </a>
            <a href="applications_list.php?<?= htmlspecialchars($tabPrefix, ENT_QUOTES, 'UTF-8') ?>status=Approved" class="filter-tab <?= ($statusFilter === 'Approved') ? 'active' : '' ?>">Approved</a>
            <a href="applications_list.php?<?= htmlspecialchars($tabPrefix, ENT_QUOTES, 'UTF-8') ?>status=Declined" class="filter-tab <?= ($statusFilter === 'Declined') ? 'active' : '' ?>">Declined</a>
        </div>
    </div>

    <?php if ($folderEventId > 0 && $activeFolderInfo): ?>
        <div class="folder-breadcrumb-bar">
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <a href="applications_list.php<?= !empty($statusFilter) ? '?status=' . urlencode($statusFilter) : '' ?>" class="btn-back-folders">
                    <i class="fa-solid fa-arrow-left"></i> Back to Event Folders
                </a>
                <div>
                    <strong style="color: #0f172a; font-size: 0.98rem;">
                        <i class="fa-solid fa-folder-open" style="color: #ea580c; margin-right: 6px;"></i>
                        <?= htmlspecialchars($activeFolderInfo['event_title'], ENT_QUOTES, 'UTF-8') ?>
                    </strong>
                    <div style="font-size: 0.8rem; color: #64748b;">
                        <?= date('M d, Y', strtotime($activeFolderInfo['event_date'])) ?> &bull; <?= htmlspecialchars($activeFolderInfo['location'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>
            </div>
            <span class="folder-applicant-count"><?= $totalRecords ?> Applicant<?= $totalRecords === 1 ? '' : 's' ?></span>
        </div>
    <?php endif; ?>

    <div class="toolbar-card">
        <form method="GET" action="applications_list.php" class="toolbar-form" id="filterForm">
            <?php if ($folderEventId > 0): ?>
                <input type="hidden" name="folder_event_id" value="<?= $folderEventId ?>">
            <?php endif; ?>
            <?php if (!empty($statusFilter)): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            
            <div class="search-input-wrapper">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" id="searchInput" placeholder="<?= $folderEventId > 0 ? 'Live search applicant name, email, or contact...' : 'Live search event folder or applicant...' ?>" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </form>
    </div>

    <?php if ($folderEventId <= 0): ?>
        <?php if ($foldersResult && $foldersResult->num_rows > 0): ?>
            <div class="event-folders-grid">
                <?php while ($folder = $foldersResult->fetch_assoc()): ?>
                    <?php 
                        $folderLinkParams = ['folder_event_id' => (int)$folder['event_id']];
                        if (!empty($statusFilter)) $folderLinkParams['status'] = $statusFilter;
                        if (!empty($search)) $folderLinkParams['search'] = $search;
                        $folderHref = 'applications_list.php?' . http_build_query($folderLinkParams);
                    ?>
                    <a href="<?= htmlspecialchars($folderHref, ENT_QUOTES, 'UTF-8') ?>" class="event-folder-card">
                        <div>
                            <div class="folder-card-top">
                                <div class="folder-icon-badge">
                                    <i class="fa-solid fa-folder"></i>
                                </div>
                                <span class="badge-status status-<?= htmlspecialchars(strtolower((string)($folder['event_status'] ?? 'upcoming')), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($folder['event_status'] ?? 'Event', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                            <h3 class="folder-title"><?= htmlspecialchars($folder['event_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <div class="folder-meta">
                                <span><i class="fa-regular fa-calendar"></i> <?= date('M d, Y', strtotime($folder['event_date'])) ?></span>
                                <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($folder['location'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <div class="folder-card-footer">
                            <span class="folder-applicant-count">
                                <i class="fa-solid fa-users" style="color: #64748b; margin-right: 4px;"></i>
                                <?= (int)$folder['total_applicants'] ?> Applicant<?= (int)$folder['total_applicants'] === 1 ? '' : 's' ?>
                            </span>
                            <?php if ((int)$folder['pending_applicants'] > 0): ?>
                                <span class="folder-pending-pill"><?= (int)$folder['pending_applicants'] ?> Pending</span>
                            <?php else: ?>
                                <span style="color: #16a34a; font-weight: 600; font-size: 0.78rem;">Reviewed</span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="applications-content-card">
                <div class="empty-table-state">
                    <i class="fa-regular fa-folder-open"></i>
                    <p>No event folders with applicants found matching your criteria.</p>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="applications-content-card">
            <div class="table-responsive">
                <table class="admin-data-table">
                    <thead>
                        <tr>
                            <th>Participant</th>
                            <th>Classification</th>
                            <th>Emergency Contact</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($applicationsResult && $applicationsResult->num_rows > 0): ?>
                            <?php while ($app = $applicationsResult->fetch_assoc()): ?>
                                <?php 
                                    $actionParams = ['folder_event_id' => $folderEventId];
                                    if (!empty($statusFilter)) $actionParams['status'] = $statusFilter;
                                    if (!empty($search)) $actionParams['search'] = $search;
                                    $actionPrefix = 'applications_list.php?' . http_build_query($actionParams);
                                    $profPic = resolve_applicant_avatar($app['profile_picture'] ?? '', $defaultAvatarDataUri);
                                    $appPayload = $app;
                                    $appPayload['resolved_avatar'] = $profPic;
                                    $menuActions = resolve_application_menu_actions($app['application_status'] ?? '');
                                ?>
                                <tr>
                                    <td>
                                        <div class="participant-info-cell">
                                            <img src="<?= htmlspecialchars($profPic, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar" class="applicant-avatar">
                                            <div>
                                                <a href="javascript:void(0);" onclick="openProfileModal(<?= htmlspecialchars((string)json_encode($appPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>)" class="applicant-name-link">
                                                    <strong><?= htmlspecialchars(trim(($app['first_name'] ?? '') . ' ' . ($app['last_name'] ?? '')), ENT_QUOTES, 'UTF-8') ?></strong>
                                                </a>
                                                <span><?= htmlspecialchars(trim(($app['purok'] ?? '') . ', ' . ($app['barangay_address'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge-classification"><?= htmlspecialchars($app['youth_classification'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td>
                                        <div class="emergency-cell">
                                            <strong><?= htmlspecialchars($app['emergency_contact_name'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?></strong>
                                            <span><?= htmlspecialchars($app['emergency_contact_number'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge-status status-<?= htmlspecialchars(strtolower((string)($app['application_status'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($app['application_status'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <div class="dropdown-container">
                                            <button type="button" class="btn-burger-toggle" onclick="toggleDropdown(event, this)">
                                                <i class="fa-solid fa-bars"></i>
                                            </button>
                                            <div class="dropdown-menu-custom">
                                                <a href="javascript:void(0);" class="dropdown-item" onclick="openProfileModal(<?= htmlspecialchars((string)json_encode($appPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="fa-solid fa-eye" style="color: #0284c7;"></i> View Profile
                                                </a>
                                                <?php if ($menuActions['can_approve']): ?>
                                                    <a href="<?= htmlspecialchars($actionPrefix . '&action=approve&id=' . (int)$app['application_id'], ENT_QUOTES, 'UTF-8') ?>" class="dropdown-item">
                                                        <i class="fa-solid fa-check" style="color: #16a34a;"></i> Approve
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($menuActions['can_decline']): ?>
                                                    <a href="<?= htmlspecialchars($actionPrefix . '&action=decline&id=' . (int)$app['application_id'], ENT_QUOTES, 'UTF-8') ?>" class="dropdown-item">
                                                        <i class="fa-solid fa-xmark" style="color: #ca8a04;"></i> Decline
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($menuActions['can_remove']): ?>
                                                    <button type="button" class="dropdown-item" onclick="confirmRemoval(<?= (int)$app['application_id'] ?>)">
                                                        <i class="fa-solid fa-trash-can" style="color: #dc2626;"></i> Remove
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-table-state">
                                    <i class="fa-regular fa-folder-open"></i>
                                    <p>No applications found in this event folder matching your criteria.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <?php 
                    $queryParams = $_GET;
                    unset($queryParams['page']);
                    $queryString = http_build_query($queryParams);
                    $queryPrefix = !empty($queryString) ? '&' . $queryString : '';
                ?>
                <div class="al-pagination-container">
                    <span class="al-pagination-info">Showing page <?= $page ?> of <?= $totalPages ?> (Total: <?= $totalRecords ?> applicants)</span>
                    <div class="al-pagination-buttons">
                        <?php if ($page > 1): ?>
                            <a href="applications_list.php?page=<?= ($page - 1) ?><?= htmlspecialchars($queryPrefix, ENT_QUOTES, 'UTF-8') ?>" class="al-page-btn">Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="applications_list.php?page=<?= $i ?><?= htmlspecialchars($queryPrefix, ENT_QUOTES, 'UTF-8') ?>" class="al-page-btn <?= ($page == $i) ? 'is-active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="applications_list.php?page=<?= ($page + 1) ?><?= htmlspecialchars($queryPrefix, ENT_QUOTES, 'UTF-8') ?>" class="al-page-btn">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<div id="applicantModal" class="custom-modal-overlay" style="display: none;">
    <div class="custom-modal-card">
        <div class="modal-header">
            <h3>Participant Information</h3>
            <button type="button" class="modal-close-btn" onclick="closeProfileModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body" id="modalBodyContent"></div>
    </div>
</div>

<script>
const removeBaseUrl = <?= json_encode($baseReturnUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const defaultAvatarSrc = <?= json_encode($defaultAvatarDataUri, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

let searchTimeout;
document.getElementById('searchInput').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const form = document.getElementById('filterForm');
    searchTimeout = setTimeout(() => {
        form.submit();
    }, 400);
});

function toggleDropdown(event, button) {
    event.stopPropagation();
    const container = button.closest('.dropdown-container');
    document.querySelectorAll('.dropdown-container').forEach(c => {
        if (c !== container) c.classList.remove('active');
    });
    container.classList.toggle('active');
}

window.addEventListener('click', function() {
    document.querySelectorAll('.dropdown-container').forEach(c => {
        c.classList.remove('active');
    });
});

function calculateAge(birthday) {
    if (!birthday) return 'N/A';
    const birthDate = new Date(birthday);
    if (Number.isNaN(birthDate.getTime())) return 'N/A';
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const m = today.getMonth() - birthDate.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }
    return age;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function openProfileModal(data) {
    const pic = data.resolved_avatar || defaultAvatarSrc;
    const age = calculateAge(data.birthday);
    const fullName = `${data.first_name || ''} ${data.last_name || ''}`.trim();
    const address = `${data.purok || ''}, ${data.barangay_address || ''}`.replace(/^,\s*|,\s*$/g, '');
    const html = `
        <div class="profile-modal-grid">
            <div class="profile-sidebar">
                <img src="${escapeHtml(pic)}" alt="Profile" class="modal-profile-img">
                <h4>${escapeHtml(fullName)}</h4>
                <span class="badge-classification">${escapeHtml(data.youth_classification || 'N/A')}</span>
            </div>
            <div class="profile-details-list">
                <div class="p-item"><span>Email:</span> <strong>${escapeHtml(data.email || 'N/A')}</strong></div>
                <div class="p-item"><span>Contact Number:</span> <strong>${escapeHtml(data.contact_number || 'N/A')}</strong></div>
                <div class="p-item"><span>Gender:</span> <strong>${escapeHtml(data.gender || 'N/A')}</strong></div>
                <div class="p-item"><span>Birthday:</span> <strong>${escapeHtml(data.birthday || 'N/A')}</strong></div>
                <div class="p-item"><span>Age:</span> <strong>${escapeHtml(age)}</strong></div>
                <div class="p-item"><span>Address:</span> <strong>${escapeHtml(address || 'N/A')}</strong></div>
                <div class="p-item"><span>SK Voter:</span> <strong>${escapeHtml(data.sk_voter || 'N/A')}</strong></div>
                <div class="p-item"><span>Emergency Contact:</span> <strong>${escapeHtml(data.emergency_contact_name || 'N/A')} (${escapeHtml(data.emergency_contact_number || 'N/A')})</strong></div>
                <div class="p-item"><span>Shirt Size:</span> <strong>${escapeHtml(data.shirt_size || 'N/A')}</strong></div>
                <div class="p-item"><span>Reason for Joining:</span> <p>${escapeHtml(data.reason_for_joining || 'None provided.')}</p></div>
            </div>
        </div>
    `;
    document.getElementById('modalBodyContent').innerHTML = html;
    document.getElementById('applicantModal').style.display = 'flex';
}

function closeProfileModal() {
    document.getElementById('applicantModal').style.display = 'none';
}

function confirmRemoval(appId) {
    const safeId = Number(appId) || 0;
    Swal.fire({
        title: 'Remove Application?',
        text: 'This will permanently remove this application record.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Remove'
    }).then((result) => {
        if (result.isConfirmed && safeId > 0) {
            const sep = removeBaseUrl.includes('?') ? '&' : '?';
            window.location.href = `${removeBaseUrl}${sep}action=remove&id=${encodeURIComponent(safeId)}`;
        }
    });
}
</script>