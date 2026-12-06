<?php
$pageTitle = "Youth Members";
require_once 'admin_header.php';

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
    $userId = intval($_GET['id']);
    
    $delStmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $delStmt->bind_param("i", $userId);
    if ($delStmt->execute()) {
        $delStmt->close();
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Deleted!',
                    text: 'Youth member account has been removed successfully.',
                    icon: 'success',
                    confirmButtonColor: '#f25c43'
                }).then(() => {
                    window.location.href = 'youth_members.php';
                });
            });
        </script>";
    } else {
        $delStmt->close();
    }
}

$bulkEmailSent = false;
$bulkEmailCount = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_bulk_email') {
    $mailSubject = trim($_POST['email_subject'] ?? '');
    $mailBodyText = trim($_POST['email_message'] ?? '');
    $sendType = $_POST['send_type'] ?? 'filter';
    $recipientQuery = "";
    $params = [];
    $types = "";

    if ($sendType === 'selected') {
        $selectedIds = $_POST['selected_users'] ?? [];
        if (!empty($selectedIds)) {
            $idsInt = array_map('intval', $selectedIds);
            $placeholders = implode(',', array_fill(0, count($idsInt), '?'));
            $recipientQuery = "SELECT user_id, email, first_name, last_name FROM users WHERE account_status IN ('Active', 'active', 'Approved', 'approved') AND user_id IN ($placeholders)";
            $params = $idsInt;
            $types = str_repeat('i', count($idsInt));
        } else {
            $recipientQuery = "SELECT user_id, email, first_name, last_name FROM users WHERE 1=0";
        }
    } else {
        $targetSk = trim($_POST['target_sk'] ?? '');
        $targetClass = trim($_POST['target_classification'] ?? '');
        $targetPurok = trim($_POST['target_purok'] ?? '');

        $queryWhere = " WHERE account_status IN ('Active', 'active', 'Approved', 'approved')";
        if (!empty($targetSk)) {
            $queryWhere .= " AND sk_voter = ?";
            $params[] = $targetSk;
            $types .= "s";
        }
        if (!empty($targetClass)) {
            $queryWhere .= " AND youth_classification = ?";
            $params[] = $targetClass;
            $types .= "s";
        }
        if (!empty($targetPurok)) {
            $queryWhere .= " AND purok = ?";
            $params[] = $targetPurok;
            $types .= "s";
        }
        $recipientQuery = "SELECT user_id, email, first_name, last_name FROM users" . $queryWhere;
    }

    $recStmt = $conn->prepare($recipientQuery);
    if (!empty($params)) {
        $recStmt->bind_param($types, ...$params);
    }
    $recStmt->execute();
    $recResult = $recStmt->get_result();

    if ($recResult && $recResult->num_rows > 0 && !empty($mailSubject) && !empty($mailBodyText)) {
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
            $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Council');
            $mail->isHTML(true);

            $safeSubject = htmlspecialchars($mailSubject, ENT_QUOTES, 'UTF-8');

            while ($rec = $recResult->fetch_assoc()) {
                $recipientEmail = $rec['email'];
                $fullMemberName = trim((string)($rec['first_name'] ?? '') . ' ' . (string)($rec['last_name'] ?? ''));
                if ($fullMemberName === '') {
                    $fullMemberName = (string)($rec['first_name'] ?? 'Youth Member');
                }
                $safeMemberName = htmlspecialchars($fullMemberName, ENT_QUOTES, 'UTF-8');
                $personalizedMsg = nl2br(htmlspecialchars($mailBodyText, ENT_QUOTES, 'UTF-8'));

                $mail->clearAddresses();
                $mail->addAddress($recipientEmail, $fullMemberName);
                $mail->Subject = $mailSubject;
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
                            .ym-mail-outer {
                                background-color: #111317 !important;
                                color: #ffffff !important;
                            }
                            .ym-mail-card {
                                background-color: #181a1f !important;
                                border-color: #2f3542 !important;
                            }
                            .ym-mail-body {
                                background-color: #181a1f !important;
                                color: #ffffff !important;
                            }
                            .ym-mail-text {
                                color: #ffffff !important;
                            }
                            .ym-mail-summary {
                                background-color: #241911 !important;
                                border-color: #f59e0b !important;
                            }
                            .ym-mail-row {
                                border-bottom-color: rgba(251, 191, 36, 0.25) !important;
                            }
                            .ym-mail-footer {
                                background-color: #121418 !important;
                                border-top-color: #2f3542 !important;
                                color: #ffffff !important;
                            }
                        }
                    </style>
                </head>
                <body class="ym-mail-outer" style="margin: 0; padding: 24px 14px; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
                    <div class="ym-mail-card" style="max-width: 580px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.10);">
                        <div style="background: linear-gradient(135deg, #059669 0%, #10b981 55%, #f59e0b 100%); padding: 26px 28px;">
                            <div style="display: inline-block; background-color: #fef08a; color: #0f172a; font-size: 11px; font-weight: 800; letter-spacing: 0.9px; text-transform: uppercase; padding: 5px 12px; border-radius: 999px; margin-bottom: 12px; border: 1px solid #0f172a;">
                                YOUTH COUNCIL ANNOUNCEMENT
                            </div>
                            <h2 style="margin: 0; font-size: 23px; line-height: 1.25; font-weight: 800; color: #ffffff;">
                                ' . $safeSubject . '
                            </h2>
                            <p style="margin: 8px 0 0 0; font-size: 14px; line-height: 1.45; font-weight: 600; color: #ffffff;">
                                Official community update from the Barangay Milagroso Youth Council.
                            </p>
                        </div>

                        <div class="ym-mail-body" style="padding: 28px; background-color: #ffffff; color: #0f172a; line-height: 1.65;">
                            <p class="ym-mail-text" style="margin: 0 0 14px 0; font-size: 15px; color: #0f172a;">
                                Dear <strong class="ym-mail-text" style="color: #0f172a;">' . $safeMemberName . '</strong>,
                            </p>
                            <p class="ym-mail-text" style="margin: 0 0 20px 0; font-size: 14.5px; color: #0f172a;">
                                Thank you for being an active and valued youth member of Barangay Milagroso. Please find our official message below:
                            </p>

                            <div class="ym-mail-summary" style="background-color: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 14px; padding: 18px 20px; margin-bottom: 22px;">
                                <div style="display: inline-block; background-color: #059669; color: #ffffff; font-size: 11px; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; padding: 4px 10px; border-radius: 6px; margin-bottom: 12px;">
                                    OFFICIAL NOTICE DETAILS
                                </div>
                                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse; margin-bottom: 12px;">
                                    <tr>
                                        <td class="ym-mail-text ym-mail-row" style="padding: 8px 8px 8px 0; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 600; color: #0f172a; width: 32%;">Recipient</td>
                                        <td class="ym-mail-text ym-mail-row" style="padding: 8px 0 8px 8px; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 700; color: #0f172a; text-align: right;">' . $safeMemberName . '</td>
                                    </tr>
                                    <tr>
                                        <td class="ym-mail-text ym-mail-row" style="padding: 8px 8px 8px 0; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 600; color: #0f172a; width: 32%;">Topic</td>
                                        <td class="ym-mail-text ym-mail-row" style="padding: 8px 0 8px 8px; border-bottom: 1px solid #fde68a; font-size: 13px; font-weight: 700; color: #0f172a; text-align: right;">' . $safeSubject . '</td>
                                    </tr>
                                </table>
                                <div class="ym-mail-text" style="font-size: 14px; line-height: 1.65; color: #0f172a;">
                                    ' . $personalizedMsg . '
                                </div>
                            </div>

                            <p class="ym-mail-text" style="margin: 0 0 18px 0; font-size: 14px; color: #0f172a;">
                                We appreciate your continued involvement and support in building a vibrant, engaged youth community in Barangay Milagroso.
                            </p>

                            <p class="ym-mail-text" style="margin: 0; font-size: 14px; color: #0f172a;">
                                Respectfully yours,<br>
                                <strong class="ym-mail-text" style="color: #0f172a;">Milagroso Youth Council Administration</strong>
                            </p>
                        </div>

                        <div class="ym-mail-footer" style="padding: 14px 28px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #0f172a; text-align: center;">
                            Milagroso Youth Event Registration System &bull; Sogod, Southern Leyte
                        </div>
                    </div>
                </body>
                </html>';
                $mail->send();
                $bulkEmailCount++;

                $logStmt = $conn->prepare("INSERT INTO email_logs (user_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, 'Email Broadcast', ?, ?, 'Sent')");
                $logStmt->bind_param("isss", $rec['user_id'], $recipientEmail, $mailSubject, $mailBodyText);
                $logStmt->execute();
                $logStmt->close();
            }
            $bulkEmailSent = true;
        } catch (Exception $e) {}
    }
    $recStmt->close();

    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Broadcast Complete!',
                text: 'Formal email successfully dispatched to " . $bulkEmailCount . " recipient(s).',
                icon: 'success',
                confirmButtonColor: '#f25c43'
            }).then(() => {
                window.location.href = 'youth_members.php';
            });
        });
    </script>";
}

$limit = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$skVoterFilter = trim($_GET['sk_voter'] ?? '');
$classificationFilter = trim($_GET['classification'] ?? '');
$purokFilter = trim($_GET['purok'] ?? '');

$whereClause = " WHERE account_status IN ('Active', 'active', 'Approved', 'approved')";
$params = [];
$types = "";

if (!empty($search)) {
    $whereClause .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR contact_number LIKE ?)";
    $searchTerm = "%" . $search . "%";
    $params[] = $searchTerm;
    $params[] =$searchTerm;
    $params[] =$searchTerm;
    $params[] =$searchTerm;
    $types .= "ssss";
}

if (!empty($skVoterFilter)) {$whereClause .= " AND sk_voter = ?";
    $params[] =$skVoterFilter;
    $types .= "s";
}

if (!empty($classificationFilter)) {$whereClause .= " AND youth_classification = ?";
    $params[] =$classificationFilter;
    $types .= "s";
}

if (!empty($purokFilter)) {$whereClause .= " AND purok = ?";
    $params[] =$purokFilter;
    $types .= "s";
}

$countQuery = "SELECT COUNT(*) AS total FROM users" . $whereClause;
$countStmt = $conn->prepare($countQuery);
if (!empty($params)) {$countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalRecords =$countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $limit);$countStmt->close();

$queryStr = "SELECT * FROM users" . $whereClause . " ORDER BY created_at DESC LIMIT ?, ?";
$params[] =$offset;
$params[] =$limit;
$types .= "ii";

$stmt =$conn->prepare($queryStr);$stmt->bind_param($types, ...$params);
$stmt->execute();$youthResult = $stmt->get_result();$stmt->close();
?>

<link rel="stylesheet" href="../../CSS/Admins/youth_members.css">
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

.ym-pagination-container {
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

.ym-pagination-info {
    font-size: 0.84rem;
    font-weight: 700;
    color: #193653;
}

.ym-pagination-buttons {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.ym-page-btn {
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

.ym-page-btn:hover:not(.active) {
    background: #fff7ed;
    border-color: #f25c43;
    color: #c2410c;
}

.ym-page-btn.active {
    background: linear-gradient(135deg, #f25c43 0%, #e67e22 100%);
    color: #ffffff;
    border-color: transparent;
    box-shadow: 0 4px 10px rgba(242, 92, 67, 0.25);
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

.btn-email-broadcast {
    background: #0f172a;
    color: #ffffff;
    border: none;
    padding: 0.6rem 1.1rem;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    transition: background 0.2s;
    text-decoration: none;
}
.btn-email-broadcast:hover {
    background: #f25c43;
}
.modal-overlay-email {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(15, 23, 42, 0.6);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}
.modal-card-email {
    background: #ffffff;
    width: 100%;
    max-width: 550px;
    border-radius: 16px;
    padding: 2rem;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}
.modal-card-email h3 {
    margin-bottom: 0.5rem;
    color: #0f172a;
    font-size: 1.25rem;
}
.modal-card-email p {
    color: #64748b;
    font-size: 0.88rem;
    margin-bottom: 1.25rem;
}
.modal-card-email label {
    display: block;
    font-size: 0.82rem;
    font-weight: 700;
    color: #334155;
    margin-bottom: 6px;
}
.modal-card-email input[type="text"],
.modal-card-email select,
.modal-card-email textarea {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font-size: 0.88rem;
    margin-bottom: 1rem;
    outline: none;
    background: #f8fafc;
    color: #0f172a;
}
.modal-card-email textarea {
    resize: vertical;
    min-height: 120px;
}
.modal-buttons-group {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}
.btn-modal-cancel {
    background: #e2e8f0;
    color: #334155;
    border: none;
    padding: 0.6rem 1.2rem;
    border-radius: 10px;
    font-weight: 700;
    cursor: pointer;
}
.btn-modal-send {
    background: #cbd5e1;
    color: #64748b;
    border: none;
    padding: 0.6rem 1.2rem;
    border-radius: 10px;
    font-weight: 700;
    cursor: not-allowed;
    opacity: 0.85;
    transition: background 0.2s, color 0.2s, opacity 0.2s;
}
.btn-modal-send.is-ready {
    background: #f25c43;
    color: #ffffff;
    cursor: pointer;
    opacity: 1;
}
.table-checkbox {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: #f25c43;
}
.youth-avatar-svg {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
</style>

<div class="youth-page-container">
    <div class="page-header-actions">
        <div>
            <h2>Registered Youth Members</h2>
            <p>Manage community youth profiles, view demographic information, and monitor accounts.</p>
        </div>
        <div style="display: flex; gap: 10px;">
            <button type="button" class="btn-email-broadcast" onclick="openEmailModal('filter')">
                <i class="fa-solid fa-filter"></i> Email Filtered Group
            </button>
            <button type="button" class="btn-email-broadcast" id="selectedEmailBtn" onclick="openEmailModal('selected')" style="background: #1e293b; display: none;">
                <i class="fa-solid fa-envelope-circle-check"></i> Email Selected (<span id="selectedCount">0</span>)
            </button>
        </div>
    </div>

    <div class="search-toolbar-card">
        <form method="GET" action="youth_members.php" class="filter-toolbar-form" id="filterForm">
            <div class="search-input-wrapper">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" id="searchInput" placeholder="Live search name, email, contact..." value="<?= htmlspecialchars($search) ?>">
            </div>
            
            <div class="filters-row-group">
                <select name="sk_voter" onchange="this.form.submit()">
                    <option value="">All SK Voters</option>
                    <option value="Yes" <?= ($skVoterFilter === 'Yes') ? 'selected' : '' ?>>SK Voter: Yes</option>
                    <option value="No" <?= ($skVoterFilter === 'No') ? 'selected' : '' ?>>SK Voter: No</option>
                </select>

                <select name="classification" onchange="this.form.submit()">
                    <option value="">All Classifications</option>
                    <option value="In-School Youth" <?= ($classificationFilter === 'In-School Youth') ? 'selected' : '' ?>>In-School Youth</option>
                    <option value="Out-of-School Youth" <?= ($classificationFilter === 'Out-of-School Youth') ? 'selected' : '' ?>>Out-of-School Youth</option>
                    <option value="Working Student" <?= ($classificationFilter === 'Working Student') ? 'selected' : '' ?>>Working Student</option>
                    <option value="Employed Youth" <?= ($classificationFilter === 'Employed Youth') ? 'selected' : '' ?>>Employed Youth</option>
                </select>

                <select name="purok" onchange="this.form.submit()">
                    <option value="">All Puroks</option>
                    <option value="Purok 1" <?= ($purokFilter === 'Purok 1') ? 'selected' : '' ?>>Purok 1</option>
                    <option value="Purok 2" <?= ($purokFilter === 'Purok 2') ? 'selected' : '' ?>>Purok 2</option>
                    <option value="Purok 3" <?= ($purokFilter === 'Purok 3') ? 'selected' : '' ?>>Purok 3</option>
                    <option value="Purok 4" <?= ($purokFilter === 'Purok 4') ? 'selected' : '' ?>>Purok 4</option>
                    <option value="Purok 5" <?= ($purokFilter === 'Purok 5') ? 'selected' : '' ?>>Purok 5</option>
                </select>

                <?php if (!empty($search) || !empty($skVoterFilter) || !empty($classificationFilter) || !empty($purokFilter)): ?>
                    <a href="youth_members.php" class="btn-clear-filters">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <form id="bulkEmailForm" action="youth_members.php" method="POST">
        <input type="hidden" name="action" value="send_bulk_email">
        <input type="hidden" name="send_type" id="formSendType" value="filter">
        <input type="hidden" name="target_sk" value="<?= htmlspecialchars($skVoterFilter) ?>">
        <input type="hidden" name="target_classification" value="<?= htmlspecialchars($classificationFilter) ?>">
        <input type="hidden" name="target_purok" value="<?= htmlspecialchars($purokFilter) ?>">
        <div id="selectedIdsContainer"></div>

        <div class="youth-content-card">
            <div class="table-responsive">
                <table class="admin-data-table">
                    <thead>
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" id="selectAllCheckbox" class="table-checkbox" onclick="toggleSelectAll(this)"></th>
                            <th>Youth Member</th>
                            <th>Classification</th>
                            <th>Contact Number</th>
                            <th>Purok</th>
                            <th>SK Voter</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($youthResult &&$youthResult->num_rows > 0): ?>
                            <?php while ($youth =$youthResult->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_users[]" value="<?= $youth['user_id'] ?>" class="table-checkbox user-checkbox" onclick="updateSelectedCount()">
                                    </td>
                                    <td>
                                        <div class="youth-info-cell" style="display: flex; align-items: center; gap: 12px;">
                                            <?php 
                                                $hasPic = !empty($youth['profile_picture']) && file_exists('../../' . ltrim($youth['profile_picture'], '/'));
                                                if ($hasPic):
                                            ?>
                                                <img src="../../<?= htmlspecialchars(ltrim($youth['profile_picture'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="Avatar" class="youth-avatar" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover;" onerror="this.replaceWith(createAvatarFallback())">
                                            <?php else: ?>
                                                <div class="youth-avatar-svg">
                                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                                        <circle cx="12" cy="7" r="4"></circle>
                                                    </svg>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <a href="javascript:void(0);" onclick="openProfileModal(<?= htmlspecialchars(json_encode($youth), ENT_QUOTES, 'UTF-8') ?>)" class="youth-name-link">
                                                    <strong><?= htmlspecialchars($youth['first_name'] . ' ' .$youth['last_name']) ?></strong>
                                                </a>
                                                <span><?= htmlspecialchars($youth['email']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge-classification"><?= htmlspecialchars($youth['youth_classification']) ?></span></td>
                                    <td><?= htmlspecialchars($youth['contact_number']) ?></td>
                                    <td><?= htmlspecialchars($youth['purok']) ?></td>
                                    <td><strong><?= htmlspecialchars($youth['sk_voter']) ?></strong></td>
                                    <td>
                                        <span class="badge-status status-approved">
                                            Approved
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <div class="dropdown-container">
                                            <button type="button" class="btn-burger-toggle" onclick="toggleDropdown(event, this)">
                                                <i class="fa-solid fa-bars"></i>
                                            </button>
                                            <div class="dropdown-menu-custom">
                                                <a href="javascript:void(0);" class="dropdown-item" onclick="openProfileModal(<?= htmlspecialchars(json_encode($youth), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="fa-solid fa-eye" style="color: #0284c7;"></i> View Full Profile
                                                </a>
                                                <button type="button" class="dropdown-item" onclick="confirmDelete(<?= $youth['user_id'] ?>)">
                                                    <i class="fa-solid fa-trash-can" style="color: #dc2626;"></i> Delete Account
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="empty-table-state">
                                    <i class="fa-regular fa-user-slash"></i>
                                    <p>No registered youth members found matching your filters.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <?php 
                    $queryParams =$_GET;
                    unset($queryParams['page']);$queryString = http_build_query($queryParams);$queryPrefix = !empty($queryString) ? '&' .$queryString : '';
                ?>
                <div class="ym-pagination-container">
                    <span class="ym-pagination-info">Showing page <?= $page ?> of <?= $totalPages ?> (Total: <?= $totalRecords ?> members)</span>
                    <div class="ym-pagination-buttons">
                        <?php if ($page > 1): ?>
                            <a href="youth_members.php?page=<?= ($page - 1) ?><?=$queryPrefix ?>" class="ym-page-btn">Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="youth_members.php?page=<?= $i ?><?= $queryPrefix ?>" class="ym-page-btn <?= ($page == $i) ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>

                        <?php if ($page <$totalPages): ?>
                            <a href="youth_members.php?page=<?= ($page + 1) ?><?=$queryPrefix ?>" class="ym-page-btn">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div id="emailBroadcastModal" class="modal-overlay-email">
            <div class="modal-card-email">
                <h3 id="modalTitleText">Send Filtered Email Broadcast</h3>
                <p id="modalDescText">This message will be sent to all youth members matching your currently active filters.</p>
                
                <input type="hidden" name="action" value="send_bulk_email">
                
                <label for="email_subject">Email Subject *</label>
                <input type="text" id="email_subject" name="email_subject" required placeholder="e.g. Important Announcement for Barangay Youth">

                <label for="email_message">Formal Message Body *</label>
                <textarea id="email_message" name="email_message" required placeholder="Write your formal notification here..."></textarea>

                <div class="modal-buttons-group">
                    <button type="button" class="btn-modal-cancel" onclick="closeEmailModal()">Cancel</button>
                    <button type="submit" id="sendBroadcastBtn" class="btn-modal-send" disabled>Send Broadcast</button>
                </div>
            </div>
        </div>
    </form>
</div>

<div id="youthModal" class="custom-modal-overlay" style="display: none;">
    <div class="custom-modal-card">
        <div class="modal-header">
            <h3>Youth Member Profile</h3>
            <button type="button" class="modal-close-btn" onclick="closeProfileModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body" id="modalBodyContent"></div>
    </div>
</div>

<script>
let searchTimeout;
document.getElementById('searchInput').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const form = document.getElementById('filterForm');
    searchTimeout = setTimeout(() => {
        form.submit();
    }, 400);
});

function syncBroadcastButton() {
    const subjEl = document.getElementById('email_subject');
    const msgEl = document.getElementById('email_message');
    const sendBtn = document.getElementById('sendBroadcastBtn');
    const sendType = document.getElementById('formSendType').value;

    if (!subjEl || !msgEl || !sendBtn) return;

    const hasSubject = subjEl.value.trim().length > 0;
    const hasMessage = msgEl.value.trim().length > 0;
    const hasRecipients = (sendType === 'selected')
        ? document.querySelectorAll('.user-checkbox:checked').length > 0
        : true;

    const canSend = hasSubject && hasMessage && hasRecipients;
    sendBtn.disabled = !canSend;
    sendBtn.classList.toggle('is-ready', canSend);
}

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

function createAvatarFallback() {
    const div = document.createElement('div');
    div.className = 'youth-avatar-svg';
    div.innerHTML = `
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
        </svg>
    `;
    return div;
}

function toggleSelectAll(master) {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    checkboxes.forEach(cb => cb.checked = master.checked);
    updateSelectedCount();
}

function updateSelectedCount() {
    const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
    const count = checkedBoxes.length;
    document.getElementById('selectedCount').innerText = count;
    const btn = document.getElementById('selectedEmailBtn');
    if (count > 0) {
        btn.style.display = 'inline-flex';
    } else {
        btn.style.display = 'none';
    }
    syncBroadcastButton();
}

function openEmailModal(type) {
    document.getElementById('formSendType').value = type;
    const modalTitle = document.getElementById('modalTitleText');
    const modalDesc = document.getElementById('modalDescText');
    const container = document.getElementById('selectedIdsContainer');
    container.innerHTML = '';

    if (type === 'selected') {
        const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
        if (checkedBoxes.length === 0) {
            Swal.fire('No Selection', 'Please check at least one user row from the table.', 'info');
            return;
        }
        modalTitle.innerText = 'Send Email to Selected Accounts';
        modalDesc.innerText = 'This message will be sent to the ' + checkedBoxes.length + ' specifically selected youth member(s).';
        
        checkedBoxes.forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'selected_users[]';
            input.value = cb.value;
            container.appendChild(input);
        });
    } else {
        modalTitle.innerText = 'Send Filtered Email Broadcast';
        modalDesc.innerText = 'This message will be sent to all youth members matching your currently active filters and live search.';
    }

    syncBroadcastButton();
    document.getElementById('emailBroadcastModal').style.display = 'flex';
}

function closeEmailModal() {
    document.getElementById('emailBroadcastModal').style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function() {
    const subjEl = document.getElementById('email_subject');
    const msgEl = document.getElementById('email_message');
    const bulkForm = document.getElementById('bulkEmailForm');
    const sendBtn = document.getElementById('sendBroadcastBtn');

    if (subjEl) {
        subjEl.addEventListener('input', syncBroadcastButton);
        subjEl.addEventListener('change', syncBroadcastButton);
    }
    if (msgEl) {
        msgEl.addEventListener('input', syncBroadcastButton);
        msgEl.addEventListener('change', syncBroadcastButton);
    }
    if (bulkForm) {
        bulkForm.addEventListener('submit', function(e) {
            syncBroadcastButton();
            if (sendBtn && sendBtn.disabled) {
                e.preventDefault();
            }
        });
    }
    syncBroadcastButton();
});

function calculateAge(birthday) {
    if (!birthday) return 'N/A';
    const birthDate = new Date(birthday);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const m = today.getMonth() - birthDate.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }
    return age;
}

function openProfileModal(data) {
    let picHtml = '';
    if (data.profile_picture && data.profile_picture.trim() !== '') {
        const pic = '../../' + data.profile_picture.replace(/^\/+/, '');
        picHtml = `<img src="${pic}" alt="Profile" class="modal-profile-img" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; margin-bottom: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);" onerror="this.onerror=null;this.parentNode.innerHTML='<div style=\'width: 100px; height: 100px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px auto; box-shadow: 0 4px 10px rgba(0,0,0,0.1);\'><svg width=\'48\' height=\'48\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'#64748b\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'><path d=\'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2\'></path><circle cx=\'12\' cy=\'7\' r=\'4\'></circle></svg></div>';">`;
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

    const calculatedAge = calculateAge(data.birthday);
    const html = `
        <div class="profile-modal-grid">
            <div class="profile-sidebar" style="text-align: center; padding-right: 20px; border-right: 1px solid #e2e8f0;">
                ${picHtml}
                <h4 style="margin: 0 0 6px 0; color: #0f172a; font-size: 18px;">${data.first_name} ${data.last_name}</h4>
                <span class="badge-classification" style="background: #fff7ed; color: #ea580c; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; border: 1px solid #ffedd5;">${data.youth_classification}</span>
            </div>
            <div class="profile-details-list" style="padding-left: 10px; display: flex; flex-direction: column; gap: 8px;">
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Email:</span> <strong style="color: #0f172a;">${data.email}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Contact Number:</span> <strong style="color: #0f172a;">${data.contact_number}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Gender:</span> <strong style="color: #0f172a;">${data.gender}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Birthday:</span> <strong style="color: #0f172a;">${data.birthday} (Age: ${calculatedAge})</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Address:</span> <strong style="color: #0f172a;">${data.purok}, ${data.barangay_address}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Civil Status:</span> <strong style="color: #0f172a;">${data.civil_status}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>SK Voter:</span> <strong style="color: #0f172a;">${data.sk_voter}</strong></div>
                <div class="p-item" style="font-size: 13px; color: #475569;"><span>Account Status:</span> <strong style="color: #ea580c;">${data.account_status}</strong></div>
            </div>
        </div>
    `;
    document.getElementById('modalBodyContent').innerHTML = html;
    document.getElementById('youthModal').style.display = 'flex';
}

function closeProfileModal() {
    document.getElementById('youthModal').style.display = 'none';
}

function confirmDelete(userId) {
    Swal.fire({
        title: 'Delete Youth Member?',
        text: 'This action will permanently delete this member account.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Delete'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `youth_members.php?action=delete&id=${userId}`;
        }
    });
}
</script>