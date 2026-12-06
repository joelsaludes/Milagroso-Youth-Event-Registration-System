<?php
session_start();
date_default_timezone_set('Asia/Manila');

require_once '../../Database/db_connection.php';
require_once '../system_settings.php';
require_once 'eval_middleware.php';
require_once __DIR__ . '/google_calendar_helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = (int) $_SESSION['user_id'];

$userCheckStmt = $conn->prepare("SELECT user_id FROM users WHERE user_id = ? AND account_status = 'Active' LIMIT 1");
$userCheckStmt->bind_param("i", $userId);
$userCheckStmt->execute();
$userCheckResult = $userCheckStmt->get_result();

if ($userCheckResult->num_rows === 0) {
    $userCheckStmt->close();
    if (file_exists(__DIR__ . '/users_logout.php')) {
        header("Location: users_logout.php");
    } else {
        session_unset();
        session_destroy();
        header("Location: login.php");
    }
    exit();
}
$userCheckStmt->close();

$eventId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

function asset_path($path) {
    if (empty($path)) return '';
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return '../../' . ltrim($path, '/');
}

function slugStatusClass(?string $status): string {
    $clean = strtolower(trim((string)$status));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $clean);
    return trim((string)$slug, '-') ?: 'open';
}

$systemLogo = asset_path(setting('system_logo'));
$favicon = asset_path(setting('favicon'));

$event = null;
if ($eventId > 0) {
    $stmt = $conn->prepare("
        SELECT e.*, c.category_name,
        (SELECT COUNT(*) FROM event_applications ea WHERE ea.event_id = e.event_id AND ea.application_status = 'Approved') AS approved_count
        FROM events e
        LEFT JOIN event_categories c ON c.category_id = e.category_id
        WHERE e.event_id = ? AND e.is_published = 1
    ");
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 1) {
        $event = $res->fetch_assoc();
    }
    $stmt->close();
}

if (!$event) {
    header("Location: events.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_calendar_added') {
    header('Content-Type: application/json');
    $postEventId = isset($_POST['event_id']) ? (int) $_POST['event_id'] : 0;
    if ($postEventId <= 0 || $postEventId !== $eventId) {
        http_response_code(400);
        echo json_encode(['ok' => false]);
        exit();
    }
    $calStmt = $conn->prepare("
        INSERT IGNORE INTO calendar_saved_events (user_id, event_id, saved_at)
        VALUES (?, ?, NOW())
    ");
    $calStmt->bind_param("ii", $userId, $postEventId);
    $ok = $calStmt->execute();
    $calStmt->close();

    $appSyncStmt = $conn->prepare("
        UPDATE event_applications
        SET added_to_calendar = 1,
            added_to_calendar_at = COALESCE(added_to_calendar_at, NOW())
        WHERE event_id = ? AND user_id = ?
    ");
    $appSyncStmt->bind_param("ii", $postEventId, $userId);
    $appSyncStmt->execute();
    $appSyncStmt->close();

    echo json_encode(['ok' => (bool) $ok]);
    exit();
}

$withdrawSuccess = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'withdraw') {
    $withdrawStmt = $conn->prepare("DELETE FROM event_applications WHERE event_id = ? AND user_id = ? AND application_status = 'Pending'");
    $withdrawStmt->bind_param("ii", $eventId, $userId);
    if ($withdrawStmt->execute() && $withdrawStmt->affected_rows > 0) {
        $withdrawSuccess = true;
    }
    $withdrawStmt->close();
}

$highlights = [];
$hStmt = $conn->prepare("SELECT * FROM event_highlights WHERE event_id = ? ORDER BY display_order ASC");
$hStmt->bind_param("i", $eventId);
$hStmt->execute();
$hRes = $hStmt->get_result();
while ($row = $hRes->fetch_assoc()) {
    $highlights[] = $row;
}
$hStmt->close();

$userApplication = null;
$appStmt = $conn->prepare("SELECT * FROM event_applications WHERE event_id = ? AND user_id = ? LIMIT 1");
$appStmt->bind_param("ii", $eventId, $userId);
$appStmt->execute();
$appRes = $appStmt->get_result();
if ($appRes->num_rows === 1) {
    $userApplication = $appRes->fetch_assoc();
}
$appStmt->close();

$isAddedToCalendar = false;
$calCheckStmt = $conn->prepare("SELECT 1 FROM calendar_saved_events WHERE user_id = ? AND event_id = ? LIMIT 1");
$calCheckStmt->bind_param("ii", $userId, $eventId);
$calCheckStmt->execute();
if ($calCheckStmt->get_result()->num_rows > 0) {
    $isAddedToCalendar = true;
}
$calCheckStmt->close();

if (!$isAddedToCalendar && $userApplication && ((int)($userApplication['added_to_calendar'] ?? 0) === 1)) {
    $isAddedToCalendar = true;
}

$unreadNotifCount = 0;
$notifStmt = $conn->prepare("SELECT COUNT(*) AS unread FROM notification_recipients WHERE user_id = ? AND is_read = 0");
$notifStmt->bind_param("i", $userId);
$notifStmt->execute();
if ($notifRow = $notifStmt->get_result()->fetch_assoc()) {
    $unreadNotifCount = (int) $notifRow['unread'];
}
$notifStmt->close();

$evImg = asset_path($event['event_image']);
$approvedCount = (int) $event['approved_count'];
$maxParticipants = (int) $event['maximum_participants'];
$remainingSlots = max($maxParticipants - $approvedCount, 0);
$fillPercent = min(100, ($maxParticipants > 0 ? ($approvedCount / $maxParticipants) * 100 : 0));
$dateObj = strtotime($event['event_date']);
$timeDisplay = date('g:i A', strtotime($event['start_time']));
if (!empty($event['end_time'])) {
    $timeDisplay .= ' – ' . date('g:i A', strtotime($event['end_time']));
}

$nowTs = time();
$regDeadlineTs = !empty($event['registration_deadline']) ? strtotime($event['registration_deadline']) : false;
$isDeadlinePassed = ($regDeadlineTs !== false && $nowTs > $regDeadlineTs);

$regStatus = trim((string)($event['registration_status'] ?? 'Open'));
$evStatus = trim((string)($event['event_status'] ?? 'Upcoming'));

$isEventUnavailable = in_array($evStatus, ['Cancelled', 'Completed'], true);
$isRegistrationClosed = $isEventUnavailable
    || $isDeadlinePassed
    || in_array(strtolower($regStatus), ['closed', 'ended', 'expired'], true);

$displayRegStatus = $regStatus;
if ($isRegistrationClosed && in_array(strtolower($regStatus), ['open', 'not yet open', 'upcoming'], true)) {
    $displayRegStatus = 'Closed';
}

$appStatusRaw = $userApplication ? trim((string)($userApplication['application_status'] ?? 'Pending')) : '';
$appStatusLower = strtolower($appStatusRaw);
$isDecisionMade = $userApplication && in_array($appStatusLower, ['approved', 'rejected', 'disapproved', 'declined'], true);
$isDeclinedDecision = $userApplication && in_array($appStatusLower, ['rejected', 'disapproved', 'declined'], true);

$calendarAppStatus = $userApplication ? $appStatusRaw : null;
$showCalendarBtn = canShowGoogleCalendarButton($event, $calendarAppStatus);
$isCalendarConfirmed = isConfirmedForGoogleCalendar($event, $calendarAppStatus);
$googleCalendarUrl = $showCalendarBtn ? buildGoogleCalendarUrl($event) : '';
$calendarBtnText = $isAddedToCalendar
    ? 'Added to Calendar (Add Again)'
    : ($isCalendarConfirmed ? 'Add to Google Calendar' : 'Save Date to Google Calendar');

$showProgressSection = (bool)$userApplication || !$isRegistrationClosed;

$step1State = $userApplication ? 'done' : 'upcoming';
$step2State = 'upcoming';
$step3State = 'upcoming';

$step1Desc = $userApplication
    ? 'Your application has been submitted.'
    : 'Submit the registration form to start.';
$step2Desc = 'Waiting for admin or organization review.';
$step3Title = 'Admin Decision';
$step3Desc = 'Approval or disapproval from the organization.';

if ($userApplication) {
    if ($appStatusLower === 'pending') {
        $step2State = 'active';
        $step2Desc = 'Currently being reviewed by the admin.';
        $step3Title = 'Admin Decision';
        $step3Desc = 'Pending approval or disapproval.';
    } elseif ($appStatusLower === 'approved') {
        $step2State = 'done';
        $step2Desc = 'Review completed by the admin.';
        $step3State = 'done';
        $step3Title = 'Approved';
        $step3Desc = 'Approved by the organization.';
    } elseif (in_array($appStatusLower, ['rejected', 'disapproved', 'declined'], true)) {
        $step2State = 'done';
        $step2Desc = 'Review completed by the admin.';
        $step3State = 'rejected';
        $step3Title = htmlspecialchars($appStatusRaw !== '' ? $appStatusRaw : 'Disapproved', ENT_QUOTES, 'UTF-8');
        $step3Desc = 'Not approved by the organization.';
    } else {
        $step2State = 'done';
        $step2Desc = 'Review completed.';
        $step3State = 'active';
        $step3Title = htmlspecialchars($appStatusRaw !== '' ? $appStatusRaw : 'Decision', ENT_QUOTES, 'UTF-8');
        $step3Desc = 'Updated status from the organization.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($event['event_title'], ENT_QUOTES, 'UTF-8') ?> | <?= setting_html('system_name') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (!empty($favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="../../CSS/Users/event-details.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .main-details-container {
            max-width: 1180px;
            margin: 0 auto;
            padding-bottom: 48px;
        }

        .event-hero-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 24px 28px;
            margin-bottom: 18px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
        }
        .event-hero-info {
            flex: 1 1 520px;
            min-width: 0;
        }
        .hero-badges-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 10px;
        }
        .event-hero-info .category-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 0;
        }
        .event-phase-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 800;
            background: #f1f5f9;
            color: #334155;
        }
        .event-phase-pill.is-cancelled {
            background: #fee2e2;
            color: #b91c1c;
        }
        .event-hero-info h1 {
            margin: 0 0 8px;
            font-size: 1.72rem;
            line-height: 1.25;
            font-weight: 800;
            color: #0f172a;
        }
        .event-hero-info p {
            margin: 0;
            font-size: 0.95rem;
            line-height: 1.55;
            color: #475569;
        }
        .event-hero-actions {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 10px;
            flex-shrink: 0;
        }
        .event-hero-actions .badge-status {
            opacity: 1 !important;
            visibility: visible !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            padding: 5px 13px !important;
            border-radius: 999px !important;
        }
        .event-hero-actions .badge-status.open {
            background: #16a34a !important;
        }
        .event-hero-actions .badge-status.not-yet-open,
        .event-hero-actions .badge-status.upcoming {
            background: #0284c7 !important;
        }
        .event-hero-actions .badge-status.full {
            background: #d97706 !important;
        }
        .event-hero-actions .badge-status.closed,
        .event-hero-actions .badge-status.ended,
        .event-hero-actions .badge-status.expired {
            background: #dc2626 !important;
        }
        .event-hero-actions .btn-action-main {
            min-width: 195px;
            justify-content: center;
            border-radius: 12px;
            font-weight: 700;
            padding: 12px 20px;
        }
        .event-hero-actions .btn-action-main.declined-red-btn {
            background: #dc2626 !important;
            border-color: #dc2626 !important;
            color: #ffffff !important;
            opacity: 1 !important;
        }

        .btn-gcal-action {
            min-width: 195px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 18px;
            border-radius: 12px;
            font-size: 0.88rem;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.18s ease;
            box-sizing: border-box;
        }
        .btn-gcal-action.is-confirmed {
            background: #193653;
            color: #ffffff;
            border: 1.5px solid #193653;
            box-shadow: 0 4px 12px rgba(25, 54, 83, 0.18);
        }
        .btn-gcal-action.is-confirmed:hover {
            background: #112335;
            border-color: #112335;
            color: #ffffff;
        }
        .btn-gcal-action.is-secondary {
            background: #fff7ed;
            color: #193653;
            border: 1.5px solid #e67e22;
        }
        .btn-gcal-action.is-secondary:hover {
            background: #e67e22;
            color: #ffffff;
        }
        .btn-gcal-action.is-added {
            background: #f1f5f9;
            color: #334155;
            border: 1.5px solid #cbd5e1;
            box-shadow: none;
        }
        .btn-gcal-action.is-added:hover {
            background: #e2e8f0;
            border-color: #94a3b8;
            color: #0f172a;
        }

        .app-progress-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 22px 28px;
            margin-bottom: 22px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        }
        .app-progress-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 22px;
            padding-bottom: 14px;
            border-bottom: 1px solid #f1f5f9;
        }
        .app-progress-title-group h2 {
            margin: 0;
            font-size: 1.08rem;
            font-weight: 800;
            color: #0f172a;
            display: inline-flex;
            align-items: center;
            gap: 9px;
        }
        .app-progress-title-group h2 i {
            color: #ea580c;
        }
        .app-progress-title-group p {
            margin: 4px 0 0;
            font-size: 0.82rem;
            color: #64748b;
        }
        .app-progress-header-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .app-progress-badge {
            padding: 5px 14px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 800;
            background: #f1f5f9;
            color: #475569;
        }
        .app-progress-badge.is-pending {
            background: #ffedd5;
            color: #c2410c;
        }
        .app-progress-badge.is-approved {
            background: #dcfce7;
            color: #15803d;
        }
        .app-progress-badge.is-rejected {
            background: #fee2e2;
            color: #b91c1c;
        }

        .stepper-track-wrap {
            position: relative;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }
        .stepper-node-item {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        .stepper-node-item:not(:last-child)::after {
            content: "";
            position: absolute;
            top: 22px;
            left: calc(50% + 28px);
            width: calc(100% - 42px);
            height: 3px;
            background: #cbd5e1;
            border-radius: 999px;
            z-index: 1;
        }
        .stepper-node-item.line-filled:not(:last-child)::after {
            background: linear-gradient(90deg, #ea580c 0%, #f97316 100%);
        }
        .stepper-circle-btn {
            position: relative;
            z-index: 2;
            width: 46px;
            height: 46px;
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.98rem;
            font-weight: 800;
            background: #ffffff;
            color: #64748b;
            border: 2.5px solid #cbd5e1;
            margin-bottom: 10px;
            transition: all 0.2s ease;
        }
        .stepper-node-item.state-done .stepper-circle-btn {
            background: linear-gradient(135deg, #ea580c 0%, #f25c43 100%);
            border-color: #ea580c;
            color: #ffffff;
            box-shadow: 0 6px 14px rgba(234, 88, 12, 0.25);
        }
        .stepper-node-item.state-active .stepper-circle-btn {
            background: #fff7ed;
            border-color: #ea580c;
            color: #c2410c;
            box-shadow: 0 0 0 4px rgba(234, 88, 12, 0.14);
        }
        .stepper-node-item.state-rejected .stepper-circle-btn {
            background: #dc2626;
            border-color: #dc2626;
            color: #ffffff;
            box-shadow: 0 6px 14px rgba(220, 38, 38, 0.22);
        }
        .stepper-step-tag {
            font-size: 0.71rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 2px;
        }
        .stepper-step-title {
            margin: 0 0 4px;
            font-size: 0.94rem;
            font-weight: 800;
            color: #0f172a;
        }
        .stepper-step-desc {
            margin: 0;
            font-size: 0.8rem;
            line-height: 1.45;
            color: #475569;
            max-width: 230px;
        }

        .withdraw-strip {
            margin-top: 20px;
            padding: 13px 16px;
            border-radius: 12px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .withdraw-strip-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.83rem;
            color: #78350f;
            line-height: 1.45;
        }
        .withdraw-strip-info i {
            color: #d97706;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .btn-withdraw-clean {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 15px;
            border-radius: 10px;
            border: 1.5px solid #fca5a5;
            background: #ffffff;
            color: #dc2626;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.18s ease;
        }
        .btn-withdraw-clean:hover {
            background: #dc2626;
            border-color: #dc2626;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.22);
        }

        .event-details-grid-layout {
            align-items: start;
            gap: 22px;
        }
        .event-banner-image-box {
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.05);
        }
        .meta-icon-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 16px 18px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        }
        .content-section-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 22px 24px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        }
        .content-section-box h2 {
            font-size: 1.12rem;
            font-weight: 800;
            color: #0f172a;
            margin-top: 0;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1f5f9;
        }
        .details-spec-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .spec-tile {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 13px 14px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .spec-tile-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: #fff7ed;
            color: #ea580c;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        .spec-tile-text span {
            display: block;
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 2px;
        }
        .spec-tile-text strong {
            display: block;
            font-size: 0.9rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.4;
        }

        .right-sidebar-content {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        .sidebar-info-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
            margin-bottom: 0;
        }
        .sidebar-info-card h3 {
            margin-top: 0;
            margin-bottom: 14px;
            font-size: 1rem;
            font-weight: 800;
            color: #0f172a;
        }
        .your-app-note-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 0.85rem;
            line-height: 1.5;
            font-weight: 600;
        }
        .your-app-note-banner i {
            margin-top: 2px;
            font-size: 0.95rem;
            flex-shrink: 0;
        }
        .your-app-note-banner p {
            margin: 0;
        }
        .your-app-note-banner.applied-open {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        .your-app-note-banner.applied-open i {
            color: #16a34a;
        }
        .your-app-note-banner.applied-closed {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
        }
        .your-app-note-banner.applied-closed i {
            color: #2563eb;
        }
        .your-app-note-banner.not-applied-closed {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .your-app-note-banner.not-applied-closed i {
            color: #dc2626;
        }
        .your-app-note-banner.not-applied-open {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #9a3412;
        }
        .your-app-note-banner.not-applied-open i {
            color: #ea580c;
        }
        .sidebar-note-box {
            margin-top: 12px;
            padding: 11px 13px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 0.8rem;
            line-height: 1.5;
            color: #475569;
        }

        @media (max-width: 768px) {
            .event-hero-card {
                padding: 20px;
            }
            .event-hero-actions {
                width: 100%;
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
            }
            .details-spec-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 640px) {
            .stepper-track-wrap {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            .stepper-node-item {
                flex-direction: row;
                text-align: left;
                align-items: flex-start;
                gap: 12px;
                padding: 11px 13px;
                border-radius: 12px;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
            }
            .stepper-node-item:not(:last-child)::after {
                display: none;
            }
            .stepper-circle-btn {
                width: 38px;
                height: 38px;
                margin-bottom: 0;
                flex-shrink: 0;
            }
            .stepper-step-desc {
                max-width: none;
            }
            .event-hero-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .event-hero-actions .btn-action-main,
            .btn-gcal-action {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header class="main-header">
        <div class="logo-section">
            <a href="home.php" class="logo-brand-link">
                <?php if (!empty($systemLogo)): ?>
                    <img src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" class="site-logo">
                <?php endif; ?>
                <div class="logo-text-group">
                    <span class="logo-stacked"><strong><?= strtoupper(setting_html('system_short_name')) ?></strong></span>
                    <span class="logo-divider">|</span>
                    <span class="logo-subtitle">Event Registration System</span>
                </div>
            </a>
        </div>
        <div class="header-right-actions">
            <a href="notifications.php" class="notification-bell-btn">
                <i class="fa-solid fa-bell"></i>
                <?php if ($unreadNotifCount > 0): ?>
                    <span class="notification-badge"><?= $unreadNotifCount ?></span>
                <?php endif; ?>
            </a>
        </div>
    </header>

    <main class="main-details-container">
        <div class="back-link-wrapper">
            <a href="events.php"><i class="fa-solid fa-arrow-left"></i> Back to Events</a>
        </div>

        <section class="event-hero-card">
            <div class="event-hero-info">
                <div class="hero-badges-row">
                    <span class="category-tag"><?= htmlspecialchars($event['category_name'] ?? 'Community Activity', ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="event-phase-pill <?= $evStatus === 'Cancelled' ? 'is-cancelled' : '' ?>">
                        <i class="fa-regular fa-calendar-check"></i> Event: <?= htmlspecialchars($evStatus, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <h1><?= htmlspecialchars($event['event_title'], ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if (!empty(trim((string)($event['short_description'] ?? '')))): ?>
                    <p><?= htmlspecialchars($event['short_description'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>

            <div class="event-hero-actions">
                <span class="badge-status <?= slugStatusClass($displayRegStatus) ?>">
                    Registration: <?= htmlspecialchars($displayRegStatus, ENT_QUOTES, 'UTF-8') ?>
                </span>

                <?php if ($userApplication): ?>
                    <?php if (!$isDecisionMade): ?>
                        <button type="button" class="btn-action-main applied" disabled>
                            <i class="fa-solid fa-circle-check"></i> Status: <?= htmlspecialchars($appStatusRaw, ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    <?php endif; ?>
                <?php elseif (!$isRegistrationClosed && $regStatus === 'Open'): ?>
                    <a href="apply-event.php?id=<?= $eventId ?>" class="btn-action-main">
                        <i class="fa-solid fa-user-plus"></i> Apply to Join
                    </a>
                <?php elseif (!$isRegistrationClosed && ($regStatus === 'Not Yet Open' || $regStatus === 'Upcoming')): ?>
                    <button type="button" class="btn-action-main not-yet-open" disabled>
                        <i class="fa-regular fa-clock"></i> Not Yet Open
                    </button>
                <?php else: ?>
                    <button type="button" class="btn-action-main closed" disabled>
                        <i class="fa-solid fa-lock"></i> Registration Closed
                    </button>
                <?php endif; ?>

                <?php if ($showCalendarBtn): ?>
                    <a href="<?= htmlspecialchars($googleCalendarUrl, ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       id="googleCalendarBtn"
                       data-event-id="<?= $eventId ?>"
                       class="btn-gcal-action <?= $isAddedToCalendar ? 'is-added' : ($isCalendarConfirmed ? 'is-confirmed' : 'is-secondary') ?>">
                        <i class="fa-regular <?= $isAddedToCalendar ? 'fa-calendar-check' : 'fa-calendar-plus' ?>"></i>
                        <span id="googleCalendarBtnLabel"><?= htmlspecialchars($calendarBtnText, ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($showProgressSection): ?>
            <section class="app-progress-card" aria-label="Application Progress">
                <div class="app-progress-header">
                    <div class="app-progress-title-group">
                        <h2><i class="fa-solid fa-list-check"></i> Application Progress</h2>
                        <p>Track your registration status from submission to admin decision.</p>
                    </div>
                    <div class="app-progress-header-right">
                        <?php if (!$userApplication): ?>
                            <span class="app-progress-badge">Not Yet Applied</span>
                        <?php elseif ($appStatusLower === 'approved'): ?>
                            <span class="app-progress-badge is-approved"><i class="fa-solid fa-circle-check"></i> Approved</span>
                        <?php elseif (in_array($appStatusLower, ['rejected', 'disapproved', 'declined'], true)): ?>
                            <span class="app-progress-badge is-rejected"><i class="fa-solid fa-circle-xmark"></i> <?= htmlspecialchars($appStatusRaw, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php else: ?>
                            <span class="app-progress-badge is-pending"><i class="fa-solid fa-hourglass-half"></i> <?= htmlspecialchars($appStatusRaw, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="stepper-track-wrap">
                    <div class="stepper-node-item state-<?= $step1State ?> <?= $step1State === 'done' ? 'line-filled' : '' ?>">
                        <div class="stepper-circle-btn">
                            <?php if ($step1State === 'done'): ?>
                                <i class="fa-solid fa-check"></i>
                            <?php else: ?>
                                1
                            <?php endif; ?>
                        </div>
                        <div>
                            <div class="stepper-step-tag">Step 1</div>
                            <h3 class="stepper-step-title">Submitted</h3>
                            <p class="stepper-step-desc"><?= htmlspecialchars($step1Desc, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <div class="stepper-node-item state-<?= $step2State ?> <?= $step2State === 'done' ? 'line-filled' : '' ?>">
                        <div class="stepper-circle-btn">
                            <?php if ($step2State === 'done'): ?>
                                <i class="fa-solid fa-check"></i>
                            <?php else: ?>
                                2
                            <?php endif; ?>
                        </div>
                        <div>
                            <div class="stepper-step-tag">Step 2</div>
                            <h3 class="stepper-step-title">Under Review</h3>
                            <p class="stepper-step-desc"><?= htmlspecialchars($step2Desc, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>

                    <div class="stepper-node-item state-<?= $step3State ?>">
                        <div class="stepper-circle-btn">
                            <?php if ($step3State === 'done'): ?>
                                <i class="fa-solid fa-check"></i>
                            <?php elseif ($step3State === 'rejected'): ?>
                                <i class="fa-solid fa-xmark"></i>
                            <?php else: ?>
                                3
                            <?php endif; ?>
                        </div>
                        <div>
                            <div class="stepper-step-tag">Step 3</div>
                            <h3 class="stepper-step-title"><?= $step3Title ?></h3>
                            <p class="stepper-step-desc"><?= htmlspecialchars($step3Desc, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    </div>
                </div>

                <?php if ($userApplication && $appStatusLower === 'pending'): ?>
                    <div class="withdraw-strip">
                        <div class="withdraw-strip-info">
                            <i class="fa-solid fa-circle-info"></i>
                            <span>Your application is still awaiting admin review. Changed your mind? You may withdraw your submission before a decision is made.</span>
                        </div>
                        <form action="event-details.php?id=<?= $eventId ?>" method="POST" id="withdrawForm" style="margin: 0;">
                            <input type="hidden" name="action" value="withdraw">
                            <button type="button" class="btn-withdraw-clean" onclick="confirmWithdraw()">
                                <i class="fa-solid fa-rotate-left"></i> Withdraw Application
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <div class="event-details-grid-layout">
            <div class="left-details-content">
                <?php if (!empty($evImg)): ?>
                    <div class="event-banner-image-box">
                        <img src="<?= htmlspecialchars($evImg, ENT_QUOTES, 'UTF-8') ?>" alt="Event Banner">
                    </div>
                <?php endif; ?>

                <div class="meta-icon-bar">
                    <div class="meta-box">
                        <i class="fa-regular fa-calendar"></i>
                        <div>
                            <span>Date</span>
                            <strong><?= date('F d, Y (D)', $dateObj) ?></strong>
                        </div>
                    </div>
                    <div class="meta-box">
                        <i class="fa-regular fa-clock"></i>
                        <div>
                            <span>Time</span>
                            <strong><?= htmlspecialchars($timeDisplay, ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    </div>
                    <div class="meta-box">
                        <i class="fa-solid fa-location-dot"></i>
                        <div>
                            <span>Location</span>
                            <strong><?= htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    </div>
                    <div class="meta-box">
                        <i class="fa-solid fa-users"></i>
                        <div>
                            <span>Slots</span>
                            <strong><?= number_format($approvedCount) ?> / <?= number_format($maxParticipants) ?> filled</strong>
                        </div>
                    </div>
                </div>

                <div class="content-section-box">
                    <h2>About the Event</h2>
                    <p style="white-space: pre-line; line-height: 1.65; color: var(--text-sub); margin: 0;"><?= htmlspecialchars($event['event_description'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <?php if (!empty($highlights)): ?>
                    <div class="content-section-box">
                        <h2>Event Highlights</h2>
                        <ul class="highlights-list">
                            <?php foreach ($highlights as $hl): ?>
                                <li><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($hl['highlight_text'], ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="content-section-box">
                    <h2>Event Details &amp; Guidelines</h2>
                    <div class="details-spec-grid">
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="fa-solid fa-building-user"></i></div>
                            <div class="spec-tile-text">
                                <span>Organizer</span>
                                <strong><?= htmlspecialchars($event['organizer_name'] ?? 'Milagroso Youth Council', ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </div>
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="fa-solid fa-people-group"></i></div>
                            <div class="spec-tile-text">
                                <span>Event Type</span>
                                <strong><?= htmlspecialchars($event['participation_type'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </div>
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="fa-solid fa-id-card"></i></div>
                            <div class="spec-tile-text">
                                <span>Age Requirement</span>
                                <strong><?= ($event['minimum_age'] ? (int)$event['minimum_age'] : 12) ?> – <?= ($event['maximum_age'] ? (int)$event['maximum_age'] : 30) ?> years old</strong>
                            </div>
                        </div>
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="fa-solid fa-shirt"></i></div>
                            <div class="spec-tile-text">
                                <span>Dress Code</span>
                                <strong><?= htmlspecialchars($event['dress_code'] ?? 'Casual / Comfortable', ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </div>
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="fa-solid fa-bag-shopping"></i></div>
                            <div class="spec-tile-text">
                                <span>What to Bring</span>
                                <strong><?= htmlspecialchars($event['what_to_bring'] ?? 'Valid ID, Water Bottle', ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </div>
                        <div class="spec-tile">
                            <div class="spec-tile-icon"><i class="fa-solid fa-phone-volume"></i></div>
                            <div class="spec-tile-text">
                                <span>Contact Person</span>
                                <strong><?= htmlspecialchars(trim(($event['contact_person'] ?? 'SK Chairperson') . ' ' . ($event['contact_number'] ?? '')), ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <aside class="right-sidebar-content">
                <div class="sidebar-info-card">
                    <h3>Your Application</h3>
                    <?php if ($userApplication && $isRegistrationClosed): ?>
                        <div class="your-app-note-banner applied-closed">
                            <i class="fa-solid fa-circle-check"></i>
                            <p>You applied for this event (Status: <strong><?= htmlspecialchars($appStatusRaw, ENT_QUOTES, 'UTF-8') ?></strong>). Registration is now closed, so new applications are no longer accepted, while your existing application remains on record.</p>
                        </div>
                        <?php if ($appStatusLower === 'approved'): ?>
                            <div class="sidebar-note-box">
                                Your slot is confirmed. To request a cancellation, please message the <strong>SK Page of Barangay Milagroso</strong>.
                            </div>
                        <?php endif; ?>
                    <?php elseif ($userApplication): ?>
                        <div class="your-app-note-banner applied-open">
                            <i class="fa-solid fa-circle-check"></i>
                            <p>You applied for this event. Current status: <strong><?= htmlspecialchars($appStatusRaw, ENT_QUOTES, 'UTF-8') ?></strong>.</p>
                        </div>
                        <?php if ($appStatusLower === 'pending'): ?>
                            <div class="sidebar-note-box">
                                Need to cancel your pending request? Use the <strong>Withdraw Application</strong> button in the Application Progress bar above.
                            </div>
                        <?php elseif ($appStatusLower === 'approved'): ?>
                            <div class="sidebar-note-box">
                                Your slot is confirmed. To request a cancellation, please message the <strong>SK Page of Barangay Milagroso</strong>.
                            </div>
                        <?php endif; ?>
                    <?php elseif ($isRegistrationClosed): ?>
                        <div class="your-app-note-banner not-applied-closed">
                            <i class="fa-solid fa-lock"></i>
                            <p>You have not applied for this event. Because registration is already closed, you are not able to submit an application for this event.</p>
                        </div>
                    <?php else: ?>
                        <div class="your-app-note-banner not-applied-open">
                            <i class="fa-solid fa-circle-info"></i>
                            <p>You have not applied for this event yet. Click <strong>Apply to Join</strong> above to submit your application.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sidebar-info-card">
                    <h3>Slots Availability</h3>
                    <div class="slot-number-display">
                        <strong><?= number_format($approvedCount) ?> / <?= number_format($maxParticipants) ?> slots filled</strong>
                        <span><?= number_format($remainingSlots) ?> slots remaining</span>
                    </div>
                    <div class="progress-bar-track">
                        <div class="progress-bar-fill" style="width: <?= $fillPercent ?>%;"></div>
                    </div>
                </div>

                <div class="sidebar-info-card">
                    <h3>Important Dates</h3>
                    <ul class="important-dates-list">
                        <li>
                            <i class="fa-regular fa-calendar"></i>
                            <div>
                                <span>Registration Start</span>
                                <strong><?= date('F d, Y', strtotime($event['registration_start'])) ?> &bull; <?= date('g:i A', strtotime($event['registration_start'])) ?></strong>
                            </div>
                        </li>
                        <li>
                            <i class="fa-regular fa-calendar"></i>
                            <div>
                                <span>Registration Deadline</span>
                                <strong><?= date('F d, Y', strtotime($event['registration_deadline'])) ?> &bull; <?= date('g:i A', strtotime($event['registration_deadline'])) ?></strong>
                            </div>
                        </li>
                        <li>
                            <i class="fa-regular fa-calendar"></i>
                            <div>
                                <span>Event Date</span>
                                <strong><?= date('F d, Y', $dateObj) ?> &bull; <?= date('g:i A', strtotime($event['start_time'])) ?></strong>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="sidebar-info-card">
                    <h3>Reminders</h3>
                    <ul class="reminders-bullet-list">
                        <li><i class="fa-solid fa-circle-check"></i> Registration is on a first-come, first-served basis.</li>
                        <li><i class="fa-solid fa-circle-check"></i> Make sure to provide accurate personal and emergency information.</li>
                        <li><i class="fa-solid fa-circle-check"></i> You will be notified once your application is reviewed.</li>
                    </ul>
                </div>
            </aside>
        </div>
    </main>

    <script>
    const calBtn = document.getElementById('googleCalendarBtn');
    if (calBtn) {
        calBtn.addEventListener('click', function () {
            const evId = this.getAttribute('data-event-id');
            const label = document.getElementById('googleCalendarBtnLabel');
            const icon = this.querySelector('i');

            if (label) {
                label.textContent = 'Added to Calendar (Add Again)';
            }
            this.classList.remove('is-confirmed', 'is-secondary');
            this.classList.add('is-added');
            if (icon) {
                icon.classList.remove('fa-calendar-plus');
                icon.classList.add('fa-calendar-check');
            }

            if (evId) {
                const payload = new URLSearchParams();
                payload.append('action', 'mark_calendar_added');
                payload.append('event_id', evId);

                fetch('event-details.php?id=' + encodeURIComponent(evId), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: payload.toString(),
                    keepalive: true
                }).catch(function () {});
            }
        });
    }

    function confirmWithdraw() {
        Swal.fire({
            title: "Withdraw Application?",
            text: "Your pending application will be removed, and you can re-apply while registration remains open.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#dc2626",
            cancelButtonColor: "#64748b",
            confirmButtonText: "Yes, withdraw",
            cancelButtonText: "Keep application"
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('withdrawForm').submit();
            }
        });
    }

    <?php if ($withdrawSuccess): ?>
    Swal.fire({
        title: "Application Withdrawn",
        text: "Your pending event application has been withdrawn.",
        icon: "success",
        confirmButtonColor: "#ea580c",
        confirmButtonText: "OK"
    }).then(() => {
        window.location.href = "event-details.php?id=<?= $eventId ?>";
    });
    <?php endif; ?>
    </script>
</body>
</html>