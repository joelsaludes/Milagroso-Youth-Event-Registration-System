<?php
$pageTitle = "Manage Residency Applications";
require_once 'admin_header.php';

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$orgSenderName = 'Milagroso Youth Event Registration System';

function resolve_residency_avatar($profilePicture): string
{
    $clean = trim((string)($profilePicture ?? ''));
    if ($clean === '') {
        return '';
    }
    if (preg_match('/^https?:\/\//i', $clean)) {
        return $clean;
    }
    $rel = ltrim(str_replace('\\', '/', $clean), '/');
    $candidates = [
        $rel,
        preg_replace('#^(\./|\../)+#', '', $rel),
        'uploads/' . ltrim(preg_replace('#^uploads/#i', '', $rel), '/'),
        'src/' . ltrim(preg_replace('#^src/#i', '', $rel), '/'),
    ];
    foreach ($candidates as $cand) {
        if ($cand !== '' && is_file(__DIR__ . '/../../' . $cand)) {
            return '../../' . $cand;
        }
    }
    return '';
}

if (isset($_GET['action'], $_GET['id'])) {
    $action = $_GET['action'];
    $userId = intval($_GET['id']);

    $fetchQ = $conn->prepare("SELECT user_id, first_name, last_name, email, purok, barangay_address, account_status FROM users WHERE user_id = ? LIMIT 1");
    $fetchQ->bind_param("i", $userId);
    $fetchQ->execute();
    $userData = $fetchQ->get_result()->fetch_assoc();
    $fetchQ->close();

    if ($userData) {
        $newStatus = '';
        $alertTitle = '';
        $alertText = '';
        $swalIcon = 'success';
        $emailSubject = '';
        $emailBodyText = '';
        $redirectStatus = 'Pending';

        if ($action === 'approve_residency') {
            $newStatus = 'Active';
            $alertTitle = 'Residency Approved!';
            $alertText = 'The residency has been approved. The account can now log in and has been moved to Youth Members.';
            $swalIcon = 'success';
            $emailSubject = 'Residency Approved: ' . $orgSenderName;
            $emailBodyText = 'Your residency registration for Barangay Milagroso has been reviewed and approved by ' . $orgSenderName . '. Your youth account is now active, and you can log in anytime to browse upcoming youth programs and register for community events.';
            $redirectStatus = 'Pending';
        } elseif ($action === 'decline_residency') {
            $newStatus = 'Declined';
            $alertTitle = 'Residency Declined';
            $alertText = 'The residency status is now Declined. Only View Full Profile and Approve Residency remain in the action menu.';
            $swalIcon = 'warning';
            $emailSubject = 'Residency Update (Declined): ' . $orgSenderName;
            $emailBodyText = 'Thank you for registering with ' . $orgSenderName . '. After reviewing your residency details, our team could not complete your residency approval at this time. Please visit the Barangay Milagroso Hall with a valid ID or proof of residency so our team can assist you with your registration.';
            $redirectStatus = 'Declined';
        }

        if (!empty($newStatus)) {
            $colCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'account_status'");
            if ($colCheck && ($colRow = $colCheck->fetch_assoc())) {
                $colType = $colRow['Type'] ?? '';
                if (stripos($colType, 'enum(') === 0 && stripos($colType, "'Declined'") === false) {
                    $conn->query("ALTER TABLE users MODIFY COLUMN account_status ENUM('Pending','Active','Declined','Inactive') NOT NULL DEFAULT 'Pending'");
                }
            }

            $upd = $conn->prepare("UPDATE users SET account_status = ? WHERE user_id = ?");
            $upd->bind_param("si", $newStatus, $userId);
            $updOk = $upd->execute();
            $upd->close();

            $verifyQ = $conn->prepare("SELECT account_status FROM users WHERE user_id = ? LIMIT 1");
            $verifyQ->bind_param("i", $userId);
            $verifyQ->execute();
            $savedRow = $verifyQ->get_result()->fetch_assoc();
            $verifyQ->close();
            $actualSavedStatus = $savedRow['account_status'] ?? $newStatus;

            if (!$updOk || strcasecmp((string)$actualSavedStatus, $newStatus) !== 0) {
                $alertTitle = 'Status Update Issue';
                $alertText = 'Could not save status as ' . $newStatus . ' (current DB value: ' . ($actualSavedStatus ?: 'empty') . '). Check users.account_status column type.';
                $swalIcon = 'error';
                $redirectStatus = 'Pending';
            }

            $recipientEmail = trim((string)($userData['email'] ?? ''));

            if ($updOk && strcasecmp((string)$actualSavedStatus, $newStatus) === 0 && !empty($recipientEmail) && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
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
                    $mail->CharSet = 'UTF-8';
                    $mail->setFrom('milagrosoeventregistration@gmail.com', $orgSenderName);
                    $mail->isHTML(true);

                    $fullApplicantName = trim((string)($userData['first_name'] ?? '') . ' ' . (string)($userData['last_name'] ?? ''));
                    if ($fullApplicantName === '') {
                        $fullApplicantName = (string)($userData['first_name'] ?? 'Applicant');
                    }

                    $addressLine = trim((string)($userData['purok'] ?? '') . ', ' . (string)($userData['barangay_address'] ?? 'Barangay Milagroso'));
                    $addressLine = trim($addressLine, ', ');
                    if ($addressLine === '') {
                        $addressLine = 'Barangay Milagroso, Sogod, Southern Leyte';
                    }

                    $isApprovedResidency = ($newStatus === 'Active');
                    $decisionLabel = $isApprovedResidency ? 'Approved' : 'Declined';

                    $safeName = htmlspecialchars($fullApplicantName, ENT_QUOTES, 'UTF-8');
                    $safeAddress = htmlspecialchars($addressLine, ENT_QUOTES, 'UTF-8');
                    $safeSubject = htmlspecialchars($emailSubject, ENT_QUOTES, 'UTF-8');
                    $safeOrgName = htmlspecialchars($orgSenderName, ENT_QUOTES, 'UTF-8');

                    $bannerGradient = $isApprovedResidency
                        ? 'linear-gradient(135deg, #059669 0%, #10b981 55%, #f59e0b 100%)'
                        : 'linear-gradient(135deg, #dc2626 0%, #f25c43 55%, #f59e0b 100%)';
                    $badgeText = $isApprovedResidency ? 'RESIDENCY APPROVED' : 'RESIDENCY DECLINED';
                    $heroHeading = $isApprovedResidency ? 'Welcome! Your Residency Is Confirmed' : 'Residency Application Decision Update';
                    $heroSub = $isApprovedResidency
                        ? $safeOrgName . ' has approved your Barangay Milagroso residency.'
                        : 'Thank you for registering with ' . $safeOrgName . '.';
                    $statusPillBg = $isApprovedResidency ? '#dcfce7' : '#fee2e2';
                    $statusPillColor = $isApprovedResidency ? '#166534' : '#991b1b';
                    $statusPillBorder = $isApprovedResidency ? '#86efac' : '#fca5a5';
                    $boxBg = $isApprovedResidency ? '#fffbeb' : '#fff7ed';
                    $boxBorder = $isApprovedResidency ? '#f59e0b' : '#f25c43';
                    $tagBg = $isApprovedResidency ? '#059669' : '#dc2626';

                    $decisionParagraph = $isApprovedResidency
                        ? 'We are pleased to inform you that your residency registration for <strong>Barangay Milagroso</strong> has been officially <strong style="color: #059669;">APPROVED</strong> by <strong>' . $safeOrgName . '</strong>. Your account is now active, and we look forward to your participation in our upcoming youth initiatives!'
                        : 'After careful review by <strong>' . $safeOrgName . '</strong>, we regret to inform you that your residency registration for <strong>Barangay Milagroso</strong> has been <strong style="color: #dc2626;">DECLINED</strong> at this time because your residency details could not yet be matched with our barangay records.';

                    $closingParagraph = $isApprovedResidency
                        ? 'You can now sign in using your registered email address (' . htmlspecialchars($recipientEmail, ENT_QUOTES, 'UTF-8') . ') to browse open events and submit applications.'
                        : 'Please visit the Barangay Milagroso Hall at your convenience with a valid ID or proof of residency so our team can assist you with your registration.';

                    $plainMsg = "Hello " . $fullApplicantName . ",\n\n"
                        . $emailBodyText . "\n\n"
                        . "Applicant: " . $fullApplicantName . "\n"
                        . "Address: " . $addressLine . "\n"
                        . "Decision Status: " . $decisionLabel . "\n\n"
                        . strip_tags($closingParagraph) . "\n\n"
                        . "Warm regards,\n"
                        . $orgSenderName;

                    $mail->clearAddresses();
                    $mail->addAddress($recipientEmail, $fullApplicantName);
                    $mail->Subject = $emailSubject;
                    $mail->AltBody = $plainMsg;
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
                                    <div style="display: inline-block; background-color: #fef08a; color: #0f172a; font-size: 11px; font-weight: 800; letter-spacing: 0.9px; text-transform: uppercase; padding: 5px 12px; border-radius: 999px; margin-bottom: 12px; border: 1px solid #0f172a;">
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
                                                <td class="app-mail-text app-mail-row" style="padding: 9px 8px 9px 0; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 600; color: #0f172a; width: 36%;">Applicant</td>
                                                <td class="app-mail-text app-mail-row" style="padding: 9px 0 9px 8px; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 700; color: #0f172a; text-align: right;">' . $safeName . '</td>
                                            </tr>
                                            <tr>
                                                <td class="app-mail-text app-mail-row" style="padding: 9px 8px 9px 0; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 600; color: #0f172a; width: 36%;">Address</td>
                                                <td class="app-mail-text app-mail-row" style="padding: 9px 0 9px 8px; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 700; color: #0f172a; text-align: right;">' . $safeAddress . '</td>
                                            </tr>
                                            <tr>
                                                <td class="app-mail-text" style="padding: 9px 8px 9px 0; font-size: 13px; font-weight: 600; color: #0f172a; width: 36%;">Decision Status</td>
                                                <td style="padding: 9px 0 9px 8px; text-align: right;">
                                                    <span style="display: inline-block; background-color: ' . $statusPillBg . '; color: ' . $statusPillColor . '; border: 1px solid ' . $statusPillBorder . '; font-size: 12px; font-weight: 800; padding: 4px 12px; border-radius: 999px;">
                                                        ' . htmlspecialchars($decisionLabel, ENT_QUOTES, 'UTF-8') . '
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
                                        <strong class="app-mail-text" style="color: #0f172a;">' . $safeOrgName . '</strong>
                                    </p>
                                </div>

                                <div class="app-mail-footer" style="padding: 14px 28px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #0f172a; text-align: center;">
                                    ' . $safeOrgName . ' &bull; Sogod, Southern Leyte
                                </div>
                            </div>
                        </body>
                        </html>';
                    $mail->send();

                    $log = $conn->prepare("INSERT INTO email_logs (user_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, 'Announcement', ?, ?, 'Sent')");
                    $log->bind_param("isss", $userData['user_id'], $recipientEmail, $emailSubject, $plainMsg);
                    $log->execute();
                    $log->close();
                } catch (Exception $e) {}
            }

            $nextUrl = 'residency_applications.php?status=' . urlencode($redirectStatus);
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: " . json_encode($alertTitle) . ",
                        text: " . json_encode($alertText) . ",
                        icon: " . json_encode($swalIcon) . ",
                        confirmButtonColor: '#ea580c',
                        allowOutsideClick: false
                    }).then(() => {
                        window.location.replace(" . json_encode($nextUrl) . ");
                    });
                });
            </script>";
        }
    }
}

$limit = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? 'Pending');

$whereSql = "";
$params = [];
$types = "";

if ($statusFilter === 'Pending') {
    $whereSql = " WHERE (account_status = 'Pending' OR account_status IS NULL OR account_status = '')";
} elseif ($statusFilter === 'Declined') {
    $whereSql = " WHERE account_status = 'Declined'";
} else {
    $whereSql = " WHERE account_status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

if (!empty($search)) {
    $whereSql .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR contact_number LIKE ?)";
    $searchTerm = "%" . $search . "%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ssss";
}

$countQuery = "SELECT COUNT(*) AS total FROM users" . $whereSql;
$countStmt = $conn->prepare($countQuery);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalRecords = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = max(1, (int)ceil($totalRecords / $limit));
$countStmt->close();

$queryStr = "
    SELECT user_id, first_name, last_name, gender, birthday, barangay_address, purok, contact_number, email, youth_classification, sk_voter, account_status, created_at, profile_picture 
    FROM users 
    " . $whereSql . " 
    ORDER BY created_at DESC 
    LIMIT ?, ?
";

$params[] = $offset;
$params[] = $limit;
$types .= "ii";

$stmt = $conn->prepare($queryStr);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$applicationsResult = $stmt->get_result();

$pendingCountQ = $conn->query("SELECT COUNT(*) AS cnt FROM users WHERE (account_status = 'Pending' OR account_status IS NULL OR account_status = '')");
$pendingCount = $pendingCountQ ? $pendingCountQ->fetch_assoc()['cnt'] : 0;

$declinedCountQ = $conn->query("SELECT COUNT(*) AS cnt FROM users WHERE account_status = 'Declined'");
$declinedCount = $declinedCountQ ? $declinedCountQ->fetch_assoc()['cnt'] : 0;

$applicantRecords = [];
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

.badge-status.status-declined {
    background-color: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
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
    min-width: 220px;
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

.ra-pagination-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 20px;
    border-top: 1px solid #fed7aa;
    background: #fffaf5;
    flex-wrap: wrap;
    gap: 10px;
    border-bottom-left-radius: 16px;
    border-bottom-right-radius: 16px;
}

.ra-pagination-info {
    font-size: 13px;
    font-weight: 700;
    color: #193653;
}

.ra-pagination-links {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    align-items: center;
}

.ra-page-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 34px;
    height: 34px;
    padding: 0 11px;
    border-radius: 9px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    border: 1px solid #fdba74;
    background: #ffffff;
    color: #112335;
    transition: all 0.15s ease;
}

.ra-page-btn:hover:not(.is-active) {
    background: #fff7ed;
    border-color: #f25c43;
    color: #c2410c;
}

.ra-page-btn.is-active {
    background: linear-gradient(135deg, #f25c43 0%, #ea580c 100%);
    color: #ffffff;
    border-color: transparent;
    box-shadow: 0 4px 10px rgba(234, 88, 12, 0.25);
}
</style>

<div class="applications-page-container">
    <div class="page-header-actions">
        <div>
            <h2>Manage Residency Applications</h2>
            <p>Verify newly registered youth members. Approved accounts automatically transition to Youth Members.</p>
        </div>
        <div class="filter-badges-group">
            <a href="residency_applications.php?status=Pending" class="filter-tab <?= ($statusFilter === 'Pending') ? 'active' : '' ?>">
                Pending <span class="counter-bubble"><?= $pendingCount ?></span>
            </a>
            <a href="residency_applications.php?status=Declined" class="filter-tab <?= ($statusFilter === 'Declined') ? 'active' : '' ?>">
                Declined <span class="counter-bubble"><?= $declinedCount ?></span>
            </a>
        </div>
    </div>

    <div class="toolbar-card">
        <form method="GET" action="residency_applications.php" class="toolbar-form" id="filterForm">
            <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter, ENT_QUOTES, 'UTF-8') ?>">
            
            <div class="search-input-wrapper" style="width: 100%;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" id="searchInput" placeholder="Live search applicant name, email, or contact..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
            </div>
        </form>
    </div>

    <div class="applications-content-card" id="applicantsCard">
        <div class="table-responsive">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>Applicant Name</th>
                        <th>Address / Purok</th>
                        <th>Classification</th>
                        <th>Contact Number</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="applicantTableBody">
                    <?php if ($applicationsResult && $applicationsResult->num_rows > 0): ?>
                        <?php while ($app = $applicationsResult->fetch_assoc()): ?>
                            <?php 
                                $uid = (int)$app['user_id'];
                                $displayStatus = empty($app['account_status']) ? 'Pending' : $app['account_status'];
                                $isDeclinedRow = (strcasecmp($displayStatus, 'Declined') === 0);
                                $statusBadgeClass = $isDeclinedRow ? 'status-declined' : 'status-pending';
                                $resolvedPic = resolve_residency_avatar($app['profile_picture'] ?? '');
                                $app['resolved_avatar'] = $resolvedPic;
                                $applicantRecords[$uid] = $app;
                            ?>
                            <tr>
                                <td>
                                    <div class="participant-info-cell" style="display: flex; align-items: center; gap: 12px;">
                                        <?php if ($resolvedPic !== ''): ?>
                                            <img src="<?= htmlspecialchars($resolvedPic, ENT_QUOTES, 'UTF-8') ?>" alt="Avatar" class="applicant-avatar" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="applicant-avatar-svg" style="width: 40px; height: 40px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                                    <circle cx="12" cy="7" r="4"></circle>
                                                </svg>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <button type="button" data-user-id="<?= $uid ?>" class="applicant-name-link js-open-profile" style="background: none; border: none; padding: 0; color: #ea580c; cursor: pointer; font-weight: 700; text-align: left;">
                                                <strong><?= htmlspecialchars($app['first_name'] . ' ' . $app['last_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            </button>
                                            <span style="display: block; font-size: 12px; color: #64748b;"><?= htmlspecialchars($app['email'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><strong><?= htmlspecialchars($app['purok'] . ', ' . $app['barangay_address'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><span class="badge-classification"><?= htmlspecialchars($app['youth_classification'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= htmlspecialchars($app['contact_number'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="badge-status <?= $statusBadgeClass ?>">
                                        <?= htmlspecialchars(strtoupper($displayStatus), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="text-right">
                                    <div class="dropdown-container">
                                        <button type="button" class="btn-burger-toggle" aria-label="Row actions">
                                            <i class="fa-solid fa-bars"></i>
                                        </button>
                                        <div class="dropdown-menu-custom">
                                            <button type="button" data-user-id="<?= $uid ?>" class="dropdown-item js-open-profile">
                                                <i class="fa-solid fa-eye" style="color: #0284c7;"></i> View Full Profile
                                            </button>
                                            <a href="residency_applications.php?action=approve_residency&id=<?= $uid ?>" class="dropdown-item">
                                                <i class="fa-solid fa-check" style="color: #16a34a;"></i> Approve Residency
                                            </a>
                                            <?php if (!$isDeclinedRow): ?>
                                                <a href="residency_applications.php?action=decline_residency&id=<?= $uid ?>" class="dropdown-item">
                                                    <i class="fa-solid fa-xmark" style="color: #dc2626;"></i> Decline Residency
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-table-state">
                                <i class="fa-regular fa-folder-open"></i>
                                <p>No residency applications found matching your criteria.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <?php
                $basePagUrl = function($p) use ($statusFilter, $search) {
                    $q = ['status' => $statusFilter, 'page' => $p];
                    if ($search !== '') {
                        $q['search'] = $search;
                    }
                    return 'residency_applications.php?' . http_build_query($q);
                };
            ?>
            <div class="ra-pagination-container" id="paginationContainer">
                <span class="ra-pagination-info">Page <?= $page ?> of <?= $totalPages ?> (Total: <?= $totalRecords ?>)</span>
                <div class="ra-pagination-links">
                    <?php if ($page > 1): ?>
                        <a href="<?= htmlspecialchars($basePagUrl($page - 1), ENT_QUOTES, 'UTF-8') ?>" class="ra-page-btn">Previous</a>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a href="<?= htmlspecialchars($basePagUrl($p), ENT_QUOTES, 'UTF-8') ?>" class="ra-page-btn <?= ($p === $page) ? 'is-active' : '' ?>"><?= $p ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= htmlspecialchars($basePagUrl($page + 1), ENT_QUOTES, 'UTF-8') ?>" class="ra-page-btn">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="applicantModal" class="custom-modal-overlay" style="display: none;">
    <div class="custom-modal-card">
        <div class="modal-header">
            <h3>Applicant Profile & Recognitions</h3>
            <button type="button" class="modal-close-btn" id="closeModalBtn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body" id="modalBodyContent"></div>
    </div>
</div>

<script>
let applicantsMap = <?= json_encode($applicantRecords, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
let searchTimeout = null;
let activeSearchController = null;

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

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

function openProfileModal(userId) {
    const data = applicantsMap[userId];
    if (!data) return;

    let picHtml = '';
    const avatarSrc = data.resolved_avatar || (data.profile_picture && String(data.profile_picture).trim() !== '' ? '../../' + String(data.profile_picture).replace(/^\/+/, '') : '');
    if (avatarSrc) {
        picHtml = `<img src="${escapeHtml(avatarSrc)}" alt="Profile" class="modal-profile-img" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; margin: 0 auto 12px auto; display: block; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">`;
    } else {
        picHtml = `
            <div style="width: 100px; height: 100px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px auto; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
        `;
    }

    const age = calculateAge(data.birthday);
    const displayStatus = data.account_status ? String(data.account_status) : 'Pending';
    const statusColor = (displayStatus.toLowerCase() === 'declined') ? '#dc2626' : '#ea580c';

    const html = `
        <div class="profile-modal-grid">
            <div class="profile-sidebar" style="text-align: center; padding-right: 20px; border-right: 1px solid #e2e8f0;">
                ${picHtml}
                <h4 style="margin: 0 0 6px 0; color: #0f172a; font-size: 18px;">${escapeHtml(data.first_name)} ${escapeHtml(data.last_name)}</h4>
                <span class="badge-classification" style="background: #fff7ed; color: #ea580c; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; border: 1px solid #ffedd5;">${escapeHtml(data.youth_classification)}</span>
            </div>
            <div class="profile-details-list" style="padding-left: 10px; display: flex; flex-direction: column; gap: 8px;">
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Email:</span> <strong style="color: #0f172a;">${escapeHtml(data.email)}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Contact Number:</span> <strong style="color: #0f172a;">${escapeHtml(data.contact_number)}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Gender:</span> <strong style="color: #0f172a;">${escapeHtml(data.gender)}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Birthday:</span> <strong style="color: #0f172a;">${escapeHtml(data.birthday)} (Age: ${escapeHtml(age)})</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Address:</span> <strong style="color: #0f172a;">${escapeHtml(data.purok)}, ${escapeHtml(data.barangay_address)}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>SK Voter:</span> <strong style="color: #0f172a;">${escapeHtml(data.sk_voter)}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Account Status:</span> <strong style="color: ${statusColor};">${escapeHtml(displayStatus)}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569; margin-top: 8px; border-top: 1px solid #f1f5f9; padding-top: 8px;">
                    <span>Profile Recognition & Badges:</span>
                    <p style="margin: 4px 0 0 0; color: #64748b; font-style: italic;">No specific community badges or recognitions awarded yet.</p>
                </div>
            </div>
        </div>
    `;
    document.getElementById('modalBodyContent').innerHTML = html;
    document.getElementById('applicantModal').style.display = 'flex';
}

function closeProfileModal() {
    document.getElementById('applicantModal').style.display = 'none';
}

document.addEventListener('click', function(e) {
    const burgerBtn = e.target.closest('.btn-burger-toggle');
    if (burgerBtn) {
        e.stopPropagation();
        const container = burgerBtn.closest('.dropdown-container');
        document.querySelectorAll('.dropdown-container').forEach(c => {
            if (c !== container) c.classList.remove('active');
        });
        if (container) container.classList.toggle('active');
        return;
    }

    const openProfileBtn = e.target.closest('.js-open-profile');
    if (openProfileBtn) {
        e.preventDefault();
        const uid = parseInt(openProfileBtn.getAttribute('data-user-id'), 10);
        document.querySelectorAll('.dropdown-container').forEach(c => c.classList.remove('active'));
        openProfileModal(uid);
        return;
    }

    if (e.target.id === 'closeModalBtn' || e.target.closest('#closeModalBtn') || e.target.id === 'applicantModal') {
        closeProfileModal();
        return;
    }

    if (!e.target.closest('.dropdown-container')) {
        document.querySelectorAll('.dropdown-container').forEach(c => c.classList.remove('active'));
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeProfileModal();
        document.querySelectorAll('.dropdown-container').forEach(c => c.classList.remove('active'));
    }
});

const searchInput = document.getElementById('searchInput');
const filterForm = document.getElementById('filterForm');

if (filterForm) {
    filterForm.addEventListener('submit', function(e) {
        e.preventDefault();
    });
}

if (searchInput) {
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value;
        const urlParams = new URLSearchParams(window.location.search);
        const status = urlParams.get('status') || '<?= htmlspecialchars($statusFilter, ENT_QUOTES, 'UTF-8') ?>';

        searchTimeout = setTimeout(() => {
            if (activeSearchController) {
                activeSearchController.abort();
            }
            activeSearchController = new AbortController();

            const targetUrl = `residency_applications.php?search=${encodeURIComponent(query)}&status=${encodeURIComponent(status)}`;
            window.history.replaceState({}, '', targetUrl);

            fetch(targetUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeSearchController.signal
            })
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newTbody = doc.getElementById('applicantTableBody');
                const newPagination = doc.getElementById('paginationContainer');
                const currentTbody = document.getElementById('applicantTableBody');
                const currentPagination = document.getElementById('paginationContainer');

                if (newTbody && currentTbody) {
                    currentTbody.innerHTML = newTbody.innerHTML;
                }
                if (currentPagination) {
                    if (newPagination) {
                        currentPagination.innerHTML = newPagination.innerHTML;
                    } else {
                        currentPagination.innerHTML = '';
                    }
                }

                const scriptTags = doc.querySelectorAll('script');
                for (const tag of scriptTags) {
                    const match = tag.textContent.match(/let applicantsMap\s*=\s*(\{[\s\S]*?\});/);
                    if (match && match[1]) {
                        try {
                            applicantsMap = JSON.parse(match[1]);
                        } catch (err) {}
                        break;
                    }
                }
            })
            .catch(err => {
                if (err.name !== 'AbortError') {
                    console.error('Live search error:', err);
                }
            });
        }, 250);
    });
}
</script>

        </main>
    </div>
</body>
</html>