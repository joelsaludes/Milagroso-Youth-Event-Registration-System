<?php
$pageTitle = "Events Management";
require_once 'admin_header.php';

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

date_default_timezone_set('Asia/Manila');

function resolveEventCurrentStatus(array $event, int $nowTs): string
{
    $dbStatus = trim((string)($event['event_status'] ?? ''));

    if (strcasecmp($dbStatus, 'Cancelled') === 0) {
        return 'Cancelled';
    }

    $eventDate = trim((string)($event['event_date'] ?? ''));
    if ($eventDate === '') {
        return $dbStatus !== '' ? $dbStatus : 'Upcoming';
    }

    $startTime = trim((string)($event['start_time'] ?? '00:00:00'));
    if ($startTime === '') {
        $startTime = '00:00:00';
    }

    $startTs = strtotime($eventDate . ' ' . $startTime);
    if ($startTs === false) {
        $startTs = strtotime($eventDate . ' 00:00:00');
    }

    $hasEndTime = array_key_exists('end_time', $event) && !empty($event['end_time']);
    if ($hasEndTime) {
        $endTs = strtotime($eventDate . ' ' . trim((string)$event['end_time']));
        if ($endTs === false) {
            $endTs = strtotime($eventDate . ' 23:59:59');
        }
    } else {
        $endTs = strtotime($eventDate . ' 23:59:59');
    }

    if ($nowTs < $startTs) {
        $computedStatus = 'Upcoming';
    } elseif ($nowTs >= $startTs && $nowTs <= $endTs) {
        $computedStatus = 'Ongoing';
    } else {
        $computedStatus = 'Completed';
    }

    if (strcasecmp($dbStatus, 'Completed') === 0) {
        return 'Completed';
    }

    return $computedStatus;
}

function resolveRegistrationStatus(array $event, string $resolvedEventStatus, int $nowTs): string
{
    if (strcasecmp($resolvedEventStatus, 'Cancelled') === 0 || strcasecmp($resolvedEventStatus, 'Completed') === 0) {
        return 'Closed';
    }

    if (array_key_exists('registration_open', $event) && $event['registration_open'] !== null && $event['registration_open'] !== '') {
        $regOpenVal = $event['registration_open'];
        if (is_numeric($regOpenVal) && (int)$regOpenVal === 0) {
            return 'Closed';
        }
        if (is_string($regOpenVal) && in_array(strtolower(trim($regOpenVal)), ['0', 'false', 'closed', 'no'], true)) {
            return 'Closed';
        }
    }

    $maxSlots = isset($event['maximum_participants']) ? (int)$event['maximum_participants'] : 0;
    $approvedCount = isset($event['total_approved']) ? (int)$event['total_approved'] : 0;
    if ($maxSlots > 0 && $approvedCount >= $maxSlots) {
        return 'Full';
    }

    $regStartRaw = trim((string)($event['registration_start'] ?? ''));
    $regDeadlineRaw = trim((string)($event['registration_deadline'] ?? ''));

    $regStartTs = ($regStartRaw !== '') ? strtotime($regStartRaw) : false;
    $regDeadlineTs = ($regDeadlineRaw !== '') ? strtotime($regDeadlineRaw) : false;

    if ($regStartTs !== false && $nowTs < $regStartTs) {
        return 'Upcoming';
    }

    if ($regDeadlineTs !== false && $nowTs > $regDeadlineTs) {
        return 'Closed';
    }

    if (strcasecmp($resolvedEventStatus, 'Ongoing') === 0 && ($regStartTs === false && $regDeadlineTs === false)) {
        return 'Closed';
    }

    return 'Open';
}

if (isset($_GET['delete_id'])) {
    $deleteId = intval($_GET['delete_id']);
    $nowDeleteTs = time();
    $shouldNotifyCancellation = false;
    $notifiedCount = 0;

    $eventLookup = $conn->prepare("SELECT event_title, event_date, start_time, end_time, location, event_status FROM events WHERE event_id = ?");
    if ($eventLookup) {
        $eventLookup->bind_param("i", $deleteId);
        $eventLookup->execute();
        $eventLookupRes = $eventLookup->get_result();
        if ($eventLookupRow = $eventLookupRes->fetch_assoc()) {
            $resolvedBeforeDelete = resolveEventCurrentStatus($eventLookupRow, $nowDeleteTs);
            if (strcasecmp($resolvedBeforeDelete, 'Upcoming') === 0 || strcasecmp($resolvedBeforeDelete, 'Ongoing') === 0) {
                $shouldNotifyCancellation = true;
            }
        }
        $eventLookup->close();
    }

    if ($shouldNotifyCancellation) {
        $participantsQ = $conn->prepare("SELECT u.user_id, u.email, u.first_name, u.last_name, e.event_title, e.event_date, e.start_time, e.location FROM event_applications ea INNER JOIN users u ON u.user_id = ea.user_id INNER JOIN events e ON e.event_id = ea.event_id WHERE ea.event_id = ? AND ea.application_status = 'Approved'");
        $participantsQ->bind_param("i", $deleteId);
        $participantsQ->execute();
        $partsRes = $participantsQ->get_result();

        if ($partsRes->num_rows > 0) {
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

                while ($p = $partsRes->fetch_assoc()) {
                    $recipientEmail = $p['email'];
                    $fullRecipientName = trim((string)($p['first_name'] ?? '') . ' ' . (string)($p['last_name'] ?? ''));
                    if ($fullRecipientName === '') {
                        $fullRecipientName = 'Participant';
                    }
                    $formattedEventDate = !empty($p['event_date']) ? date('F j, Y', strtotime((string)$p['event_date'])) : 'TBA';
                    $formattedEventTime = !empty($p['start_time']) ? date('g:i A', strtotime((string)$p['start_time'])) : 'TBA';
                    $eventVenue = !empty($p['location']) ? (string)$p['location'] : 'TBA';

                    $subject = "Official Notice of Event Cancellation: " . $p['event_title'];
                    $plainMessage = "Hello " . $fullRecipientName . ",\n\nWe regret to inform you that the scheduled event '" . $p['event_title'] . "' (" . $formattedEventDate . " at " . $formattedEventTime . ", " . $eventVenue . ") has been officially cancelled and removed by the administration.\n\nThank you for your understanding.";

                    $safeName = htmlspecialchars($fullRecipientName, ENT_QUOTES, 'UTF-8');
                    $safeTitle = htmlspecialchars((string)$p['event_title'], ENT_QUOTES, 'UTF-8');
                    $safeDate = htmlspecialchars($formattedEventDate, ENT_QUOTES, 'UTF-8');
                    $safeTime = htmlspecialchars($formattedEventTime, ENT_QUOTES, 'UTF-8');
                    $safeVenue = htmlspecialchars($eventVenue, ENT_QUOTES, 'UTF-8');

                    $mail->clearAddresses();
                    $mail->addAddress($recipientEmail, $fullRecipientName);
                    $mail->Subject = $subject;
                    $mail->Body = '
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
                                .cancel-outer-bg {
                                    background-color: #111317 !important;
                                    color: #ffffff !important;
                                }
                                .cancel-card-surface {
                                    background-color: #181a1f !important;
                                    border-color: #2e3440 !important;
                                }
                                .cancel-body-surface {
                                    background-color: #181a1f !important;
                                    color: #ffffff !important;
                                }
                                .cancel-text-white {
                                    color: #ffffff !important;
                                }
                                .cancel-summary-box {
                                    background-color: #241911 !important;
                                    border-color: #f97316 !important;
                                }
                                .cancel-row-border {
                                    border-bottom-color: rgba(251, 146, 60, 0.25) !important;
                                }
                                .cancel-footer-box {
                                    background-color: #121418 !important;
                                    border-top-color: #2e3440 !important;
                                    color: #ffffff !important;
                                }
                            }
                        </style>
                    </head>
                    <body class="cancel-outer-bg" style="margin: 0; padding: 24px 14px; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
                        <div class="cancel-card-surface" style="max-width: 560px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 28px rgba(15, 23, 42, 0.08);">
                            <div style="background: linear-gradient(135deg, #dc2626 0%, #f25c43 60%, #f97316 100%); padding: 24px 26px;">
                                <div style="display: inline-block; background-color: #fef08a; color: #0f172a; font-size: 11px; font-weight: 800; letter-spacing: 0.9px; text-transform: uppercase; padding: 5px 12px; border-radius: 999px; margin-bottom: 12px; border: 1px solid #0f172a;">
                                    OFFICIAL CANCELLATION NOTICE
                                </div>
                                <h2 style="margin: 0; font-size: 23px; line-height: 1.25; font-weight: 800; color: #ffffff;">
                                    Event Cancelled
                                </h2>
                                <p style="margin: 8px 0 0 0; font-size: 14px; line-height: 1.45; font-weight: 600; color: #ffffff;">
                                    ' . $safeTitle . '
                                </p>
                            </div>

                            <div class="cancel-body-surface" style="padding: 26px; background-color: #ffffff; color: #0f172a; line-height: 1.65;">
                                <p class="cancel-text-white" style="margin: 0 0 14px 0; font-size: 15px; color: #0f172a;">
                                    Hello <strong class="cancel-text-white" style="color: #0f172a;">' . $safeName . '</strong>,
                                </p>
                                <p class="cancel-text-white" style="margin: 0 0 20px 0; font-size: 14.5px; color: #0f172a;">
                                    Please be informed that the following scheduled youth event has been officially cancelled and removed from our calendar by the administration. Your approved slot for this session is no longer active.
                                </p>

                                <div class="cancel-summary-box" style="background-color: #fff7ed; border: 1.5px solid #f25c43; border-radius: 12px; padding: 16px 18px; margin-bottom: 20px;">
                                    <div style="display: inline-block; background-color: #f97316; color: #ffffff; font-size: 11px; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; padding: 4px 10px; border-radius: 6px; margin-bottom: 12px;">
                                        CANCELLED EVENT SUMMARY
                                    </div>
                                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
                                        <tr>
                                            <td class="cancel-text-white cancel-row-border" style="padding: 8px 8px 8px 0; border-bottom: 1px solid #fed7aa; font-size: 13px; font-weight: 600; color: #0f172a; width: 34%;">Event</td>
                                            <td class="cancel-text-white cancel-row-border" style="padding: 8px 0 8px 8px; border-bottom: 1px solid #fed7aa; font-size: 13px; font-weight: 700; color: #0f172a; text-align: right;">' . $safeTitle . '</td>
                                        </tr>
                                        <tr>
                                            <td class="cancel-text-white cancel-row-border" style="padding: 8px 8px 8px 0; border-bottom: 1px solid #fed7aa; font-size: 13px; font-weight: 600; color: #0f172a; width: 34%;">Scheduled Date</td>
                                            <td class="cancel-text-white cancel-row-border" style="padding: 8px 0 8px 8px; border-bottom: 1px solid #fed7aa; font-size: 13px; font-weight: 700; color: #0f172a; text-align: right;">' . $safeDate . '</td>
                                        </tr>
                                        <tr>
                                            <td class="cancel-text-white cancel-row-border" style="padding: 8px 8px 8px 0; border-bottom: 1px solid #fed7aa; font-size: 13px; font-weight: 600; color: #0f172a; width: 34%;">Start Time</td>
                                            <td class="cancel-text-white cancel-row-border" style="padding: 8px 0 8px 8px; border-bottom: 1px solid #fed7aa; font-size: 13px; font-weight: 700; color: #0f172a; text-align: right;">' . $safeTime . '</td>
                                        </tr>
                                        <tr>
                                            <td class="cancel-text-white" style="padding: 8px 8px 8px 0; font-size: 13px; font-weight: 600; color: #0f172a; width: 34%;">Venue</td>
                                            <td class="cancel-text-white" style="padding: 8px 0 8px 8px; font-size: 13px; font-weight: 700; color: #0f172a; text-align: right;">' . $safeVenue . '</td>
                                        </tr>
                                    </table>
                                </div>

                                <p class="cancel-text-white" style="margin: 0 0 18px 0; font-size: 14px; color: #0f172a;">
                                    We sincerely apologize for any inconvenience this may cause and appreciate your continued participation in our community programs.
                                </p>

                                <p class="cancel-text-white" style="margin: 0; font-size: 14px; color: #0f172a;">
                                    Best regards,<br>
                                    <strong class="cancel-text-white" style="color: #0f172a;">Milagroso Youth Event Registration Team</strong>
                                </p>
                            </div>

                            <div class="cancel-footer-box" style="padding: 14px 26px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #0f172a; text-align: center;">
                                Milagroso Youth Event Registration System &bull; Sogod, Southern Leyte
                            </div>
                        </div>
                    </body>
                    </html>';

                    $mail->send();
                    $notifiedCount++;

                    $logStmt = $conn->prepare("INSERT INTO email_logs (user_id, event_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, ?, 'Event Cancelled', ?, ?, 'Sent')");
                    $logStmt->bind_param("iisss", $p['user_id'], $deleteId, $recipientEmail, $subject, $plainMessage);
                    $logStmt->execute();
                    $logStmt->close();
                }
            } catch (Exception $e) {}
        }
        $participantsQ->close();
    }

    $delStmt = $conn->prepare("DELETE FROM events WHERE event_id = ?");
    $delStmt->bind_param("i", $deleteId);
    $delStmt->execute();
    $delStmt->close();

    $swalText = ($shouldNotifyCancellation && $notifiedCount > 0)
        ? 'Event removed and participants notified of cancellation.'
        : 'Event removed successfully. No cancellation notice was sent because the event was not upcoming or ongoing.';

    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Deleted!',
                text: " . json_encode($swalText) . ",
                icon: 'success',
                confirmButtonColor: '#f25c43'
            }).then(() => {
                window.location.href = 'events_list.php';
            });
        });
    </script>";
}

$categoriesQuery = $conn->query("SELECT * FROM event_categories WHERE is_active = 1");

$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$categoryFilter = intval($_GET['category'] ?? 0);

$whereSql = " WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $whereSql .= " AND (e.event_title LIKE ? OR e.location LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

if ($categoryFilter > 0) {
    $whereSql .= " AND e.category_id = ?";
    $params[] = $categoryFilter;
    $types .= "i";
}

$countQuery = "SELECT COUNT(*) AS total FROM events e" . $whereSql;
$countStmt = $conn->prepare($countQuery);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalRecords = (int)$countStmt->get_result()->fetch_assoc()['total'];
$totalPages = max(1, (int)ceil($totalRecords / $limit));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $limit;
}
$countStmt->close();

$queryStr = "SELECT e.*, c.category_name, 
             (SELECT COUNT(*) FROM event_applications ea WHERE ea.event_id = e.event_id AND ea.application_status = 'Approved') AS total_approved 
             FROM events e 
             LEFT JOIN event_categories c ON c.category_id = e.category_id"
             . $whereSql .
             " ORDER BY e.event_date DESC LIMIT ?, ?";

$listParams = $params;
$listParams[] = $offset;
$listParams[] = $limit;
$listTypes = $types . "ii";

$stmt = $conn->prepare($queryStr);
if (!empty($listParams)) {
    $stmt->bind_param($listTypes, ...$listParams);
}
$stmt->execute();
$eventsResult = $stmt->get_result();

$syncStatusStmt = $conn->prepare("UPDATE events SET event_status = ? WHERE event_id = ?");
$nowTimestamp = time();
?>

<link rel="stylesheet" href="../../CSS/Admins/events.css">
<style>
html, body {
    max-width: 100%;
    overflow-x: hidden !important;
}

.events-page-container, 
.toolbar-card, 
.events-content-card {
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
}

.table-responsive {
    width: 100% !important;
    overflow-x: auto !important;
    overflow-y: visible !important;
    border-radius: 12px;
}

.events-content-card {
    overflow: hidden !important;
    border-radius: 14px;
}

.admin-data-table {
    width: 100%;
    border-collapse: collapse;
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

.th-two-line {
    display: inline-flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 2px;
    line-height: 1.25;
}

.th-two-line span:last-child {
    color: #c2410c;
    font-size: 11px;
    font-weight: 800;
}

.slots-cell {
    max-width: 96px;
}

.slots-cell strong {
    font-size: 12.5px;
}

.slots-cell .progress-bar-bg {
    width: 82px;
    height: 6px;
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
    position: fixed;
    top: 0;
    left: 0;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 14px 32px rgba(15, 23, 42, 0.2);
    min-width: 225px;
    max-width: calc(100vw - 24px);
    max-height: calc(100vh - 24px);
    overflow-y: auto;
    z-index: 99999;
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

.dropdown-submenu-wrapper {
    position: relative;
}

.dropdown-submenu {
    display: none;
    padding-left: 14px;
    background: #f8fafc;
    border-radius: 6px;
    margin: 2px 0;
}

.dropdown-submenu-wrapper.active .dropdown-submenu {
    display: block;
}

.submenu-arrow {
    margin-left: auto;
    font-size: 10px;
    transition: transform 0.2s;
}

.dropdown-submenu-wrapper.active .submenu-arrow {
    transform: rotate(90deg);
}

.status-badge-pill {
    display: inline-flex;
    align-items: center;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.badge-status.status-completed {
    background-color: #dcfce7 !important;
    color: #15803d !important;
    border: 1px solid #86efac !important;
}

.badge-status.status-cancelled {
    background-color: #fee2e2 !important;
    color: #b91c1c !important;
    border: 1px solid #fca5a5 !important;
}

.badge-status.status-ongoing {
    background-color: #ffedd5 !important;
    color: #c2410c !important;
    border: 1px solid #fdba74 !important;
}

.badge-status.status-upcoming {
    background-color: #dbeafe !important;
    color: #1d4ed8 !important;
    border: 1px solid #93c5fd !important;
}

.reg-status.reg-open {
    background-color: #dcfce7;
    color: #15803d;
    border: 1px solid #86efac;
}

.reg-status.reg-upcoming {
    background-color: #dbeafe;
    color: #1d4ed8;
    border: 1px solid #93c5fd;
}

.reg-status.reg-full {
    background-color: #fef3c7;
    color: #b45309;
    border: 1px solid #fcd34d;
}

.reg-status.reg-closed {
    background-color: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fca5a5;
}

.el-pagination-container {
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

.el-pagination-info {
    font-size: 0.84rem;
    font-weight: 700;
    color: #193653;
}

.el-pagination-buttons {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.el-page-btn {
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

.el-page-btn:hover:not(.is-active) {
    background: #fff7ed;
    border-color: #f25c43;
    color: #c2410c;
}

.el-page-btn.is-active {
    background: linear-gradient(135deg, #f25c43 0%, #e67e22 100%);
    color: #ffffff;
    border-color: transparent;
    box-shadow: 0 4px 10px rgba(242, 92, 67, 0.25);
}
</style>

<div class="events-page-container">
    <div class="page-header-actions">
        <div>
            <h2>Manage Events</h2>
            <p>Create, publish, and track community events, schedules, and team assignments.</p>
        </div>
        <a href="create_event.php" class="btn-primary-action">
            <i class="fa-solid fa-plus"></i> Create New Event
        </a>
    </div>

    <div class="toolbar-card">
        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="liveSearchInput" placeholder="Live search by event title or venue..." value="<?= htmlspecialchars($search) ?>">
        </div>

        <div class="filter-group">
            <select id="categoryFilter" onchange="filterEvents()">
                <option value="0">All Categories</option>
                <?php while ($cat = $categoriesQuery->fetch_assoc()): ?>
                    <option value="<?= $cat['category_id'] ?>" <?= ($categoryFilter == $cat['category_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>

    <div class="events-content-card">
        <div class="table-responsive">
            <table class="admin-data-table" id="eventsTable">
                <thead>
                    <tr>
                        <th><span class="th-two-line"><span>Event</span><span>Title</span></span></th>
                        <th>Category</th>
                        <th><span class="th-two-line"><span>Date &amp;</span><span>Time</span></span></th>
                        <th>Venue</th>
                        <th>Slots</th>
                        <th>Participation</th>
                        <th><span class="th-two-line"><span>Event</span><span>Status</span></span></th>
                        <th><span class="th-two-line"><span>Registration</span><span>Status</span></span></th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($eventsResult && $eventsResult->num_rows > 0): ?>
                        <?php while ($event = $eventsResult->fetch_assoc()): ?>
                            <?php
                                $dbStatus = trim((string)($event['event_status'] ?? ''));
                                $displayStatus = resolveEventCurrentStatus($event, $nowTimestamp);
                                $regStatus = resolveRegistrationStatus($event, $displayStatus, $nowTimestamp);
                                $eventIdInt = (int)$event['event_id'];

                                if ($syncStatusStmt && $displayStatus !== $dbStatus) {
                                    $syncStatusStmt->bind_param("si", $displayStatus, $eventIdInt);
                                    $syncStatusStmt->execute();
                                }

                                $pType = ($event['participation_type'] === '0' || empty($event['participation_type'])) ? 'Individual' : $event['participation_type'];
                                $isTeamBased = (strcasecmp($pType, 'Team-Based') === 0);
                            ?>
                            <tr class="event-data-row">
                                <td>
                                    <div class="event-title-cell">
                                        <strong><?= htmlspecialchars($event['event_title']) ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-category"><?= htmlspecialchars($event['category_name'] ?? 'General') ?></span>
                                </td>
                                <td>
                                    <div class="date-time-cell">
                                        <span><i class="fa-regular fa-calendar"></i> <?= date('M d, Y', strtotime($event['event_date'])) ?></span>
                                        <span><i class="fa-regular fa-clock"></i> <?= date('h:i A', strtotime($event['start_time'])) ?></span>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($event['location']) ?></td>
                                <td>
                                    <div class="slots-cell">
                                        <strong><?= $event['total_approved'] ?> / <?= $event['maximum_participants'] ?></strong>
                                        <div class="progress-bar-bg">
                                            <?php
                                                $percent = ($event['maximum_participants'] > 0) ? min(100, ($event['total_approved'] / $event['maximum_participants']) * 100) : 0;
                                            ?>
                                            <div class="progress-bar-fill" style="width: <?= $percent ?>%;"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-type <?= strtolower($pType) ?>">
                                        <?= htmlspecialchars($pType) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-status status-badge-pill status-<?= strtolower($displayStatus) ?>">
                                        <?= htmlspecialchars($displayStatus) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="reg-status status-badge-pill reg-<?= strtolower($regStatus) ?>">
                                        <?= htmlspecialchars($regStatus) ?>
                                    </span>
                                </td>
                                <td class="text-right">
                                    <div class="dropdown-container">
                                        <button type="button" class="btn-burger-toggle" onclick="toggleDropdown(event, this)">
                                            <i class="fa-solid fa-bars"></i>
                                        </button>
                                        <div class="dropdown-menu-custom">
                                            <a href="event_evaluation_results.php?event_id=<?= $eventIdInt ?>" class="dropdown-item">
                                                <i class="fa-solid fa-chart-bar" style="color: #ea580c;"></i> View Evaluation Results
                                            </a>
                                            <div class="dropdown-submenu-wrapper">
                                                <a href="#" class="dropdown-item has-submenu" onclick="toggleSubmenu(event, this)">
                                                    <span style="display: flex; align-items: center; gap: 10px;">
                                                        <i class="fa-solid fa-gear" style="color: #475569;"></i> Event Setting
                                                    </span>
                                                    <i class="fa-solid fa-chevron-right submenu-arrow"></i>
                                                </a>
                                                <div class="dropdown-submenu">
                                                    <a href="manage_event.php?id=<?= $eventIdInt ?>" class="dropdown-item">
                                                        <i class="fa-solid fa-gauge" style="color: #0284c7;"></i> Manage Event
                                                    </a>
                                                    <a href="attendance.php?event_id=<?= $eventIdInt ?>" class="dropdown-item">
                                                        <i class="fa-solid fa-clipboard-user" style="color: #16a34a;"></i> Attendance
                                                    </a>
                                                    <?php if ($isTeamBased): ?>
                                                    <a href="manage_teams.php?event_id=<?= $eventIdInt ?>" class="dropdown-item">
                                                        <i class="fa-solid fa-people-group" style="color: #ea580c;"></i> Manage Teams
                                                    </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <a href="edit_event.php?id=<?= $eventIdInt ?>" class="dropdown-item">
                                                <i class="fa-solid fa-pen-to-square" style="color: #ca8a04;"></i> Edit Event
                                            </a>
                                            <button type="button" class="dropdown-item delete-event-btn" data-id="<?= $eventIdInt ?>">
                                                <i class="fa-solid fa-trash-can" style="color: #dc2626;"></i> Delete Event
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="empty-table-state">
                                <i class="fa-regular fa-calendar-xmark"></i>
                                <p>No events found matching your criteria.</p>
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
            <div class="el-pagination-container">
                <span class="el-pagination-info">Showing page <?= $page ?> of <?= $totalPages ?> (Total: <?= $totalRecords ?> events)</span>
                <div class="el-pagination-buttons">
                    <?php if ($page > 1): ?>
                        <a href="events_list.php?page=<?= ($page - 1) ?><?= htmlspecialchars($queryPrefix, ENT_QUOTES, 'UTF-8') ?>" class="el-page-btn">Previous</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="events_list.php?page=<?= $i ?><?= htmlspecialchars($queryPrefix, ENT_QUOTES, 'UTF-8') ?>" class="el-page-btn <?= ($page == $i) ? 'is-active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="events_list.php?page=<?= ($page + 1) ?><?= htmlspecialchars($queryPrefix, ENT_QUOTES, 'UTF-8') ?>" class="el-page-btn">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php if ($syncStatusStmt) { $syncStatusStmt->close(); } ?>

<script>
    const searchInput = document.getElementById('liveSearchInput');
    const categorySelect = document.getElementById('categoryFilter');

    function filterEvents() {
        const query = searchInput.value;
        const catId = categorySelect.value;
        window.location.href = `events_list.php?search=${encodeURIComponent(query)}&category=${catId}`;
    }

    let searchTimer;
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            filterEvents();
        }, 400);
    });

    function positionActiveDropdown(container) {
        if (!container || !container.classList.contains('active')) return;
        const button = container.querySelector('.btn-burger-toggle');
        const menu = container.querySelector('.dropdown-menu-custom');
        if (!button || !menu) return;

        const margin = 12;
        const gap = 6;
        const btnRect = button.getBoundingClientRect();
        const menuRect = menu.getBoundingClientRect();
        const menuW = menuRect.width || 225;
        const menuH = menuRect.height || 220;

        let left = btnRect.right - menuW;
        if (left < margin) left = margin;
        if (left + menuW > window.innerWidth - margin) {
            left = Math.max(margin, window.innerWidth - margin - menuW);
        }

        let top = btnRect.bottom + gap;
        if (top + menuH > window.innerHeight - margin) {
            const aboveTop = btnRect.top - menuH - gap;
            if (aboveTop >= margin) {
                top = aboveTop;
            } else {
                top = Math.max(margin, window.innerHeight - margin - menuH);
            }
        }

        menu.style.left = `${Math.round(left)}px`;
        menu.style.top = `${Math.round(top)}px`;
    }

    function toggleDropdown(event, button) {
        event.stopPropagation();
        const container = button.closest('.dropdown-container');
        const wasActive = container.classList.contains('active');

        document.querySelectorAll('.dropdown-container').forEach(c => {
            c.classList.remove('active');
            c.querySelectorAll('.dropdown-submenu-wrapper').forEach(w => w.classList.remove('active'));
        });

        if (!wasActive) {
            container.classList.add('active');
            requestAnimationFrame(() => positionActiveDropdown(container));
        }
    }

    function toggleSubmenu(event, element) {
        event.preventDefault();
        event.stopPropagation();
        const wrapper = element.closest('.dropdown-submenu-wrapper');
        const container = element.closest('.dropdown-container');
        wrapper.classList.toggle('active');
        requestAnimationFrame(() => positionActiveDropdown(container));
    }

    window.addEventListener('click', function() {
        document.querySelectorAll('.dropdown-container.active').forEach(c => {
            c.classList.remove('active');
        });
    });

    window.addEventListener('resize', function() {
        const activeContainer = document.querySelector('.dropdown-container.active');
        if (activeContainer) positionActiveDropdown(activeContainer);
    });

    document.addEventListener('scroll', function() {
        const activeContainer = document.querySelector('.dropdown-container.active');
        if (activeContainer) positionActiveDropdown(activeContainer);
    }, true);

    document.querySelectorAll('.delete-event-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const eventId = this.getAttribute('data-id');
            Swal.fire({
                title: 'Delete Event?',
                text: 'This will permanently remove the event and automatically email all registered participants regarding the cancellation.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Delete',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `events_list.php?delete_id=${eventId}`;
                }
            });
        });
    });
</script>