<?php
session_start();
date_default_timezone_set('Asia/Manila');

require_once '../../Database/db_connection.php';
require_once '../system_settings.php';
require_once 'eval_middleware.php';

$isAjaxSubmit = (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    (
        (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
        (isset($_POST['ajax_submit']) && $_POST['ajax_submit'] === '1')
    )
);

if (!isset($_SESSION['user_id'])) {
    if ($isAjaxSubmit) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'redirect' => 'login.php', 'error' => 'Session expired. Please log in again.']);
        exit();
    }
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
    }
    if ($isAjaxSubmit) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'redirect' => 'login.php', 'error' => 'Account inactive.']);
        exit();
    }
    header("Location: login.php");
    exit();
}
$userCheckStmt->close();

$eventId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

function asset_path($path) {
    if (empty($path)) return '';
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return '../../' . ltrim($path, '/');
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
    if ($isAjaxSubmit) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'redirect' => 'events.php', 'error' => 'Event not found.']);
        exit();
    }
    header("Location: events.php");
    exit();
}

$user = null;
$uStmt = $conn->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
$uStmt->bind_param("i", $userId);
$uStmt->execute();
$uRes = $uStmt->get_result();
if ($uRes->num_rows === 1) {
    $user = $uRes->fetch_assoc();
}
$uStmt->close();

$existingApp = null;
$appStmt = $conn->prepare("SELECT * FROM event_applications WHERE event_id = ? AND user_id = ? LIMIT 1");
$appStmt->bind_param("ii", $eventId, $userId);
$appStmt->execute();
$appRes = $appStmt->get_result();
if ($appRes->num_rows === 1) {
    $existingApp = $appRes->fetch_assoc();
}
$appStmt->close();

$error = '';
$submittedOk = false;
$finalStatus = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($event['registration_status'] !== 'Open') {
        $error = "Registration for this event is currently " . strtolower($event['registration_status']) . ".";
    } elseif ($existingApp) {
        $error = "You have already applied for this event.";
    } else {
        $emergencyName = trim(preg_replace('/\s+/', ' ', $_POST['emergency_contact_name'] ?? ''));
        $emergencyNumber = trim($_POST['emergency_contact_number'] ?? '');
        $shirtSize = trim($_POST['shirt_size'] ?? 'Not Applicable');
        $joinedBefore = trim($_POST['joined_event_before'] ?? 'No');
        $reason = trim($_POST['reason_for_joining'] ?? '');
        $termsAgreed = isset($_POST['terms_agreed']) ? 1 : 0;

        $initialStatus = ($event['registration_method'] === 'Instant Registration') ? 'Approved' : 'Pending';

        if (empty($emergencyName) || !preg_match('/^[A-Za-zÀ-ÖØ-öø-ÿ\s.\'-]{2,100}$/', $emergencyName)) {
            $error = "Emergency Contact Name must contain letters and valid name characters only.";
        } elseif (!preg_match('/^09\d{9}$/', $emergencyNumber)) {
            $error = "Emergency Contact Number must be an 11-digit number starting with 09 (numbers only).";
        } elseif ($reason !== '' && !preg_match('/^[A-Za-zÀ-ÖØ-öø-ÿ0-9\s.,!?\'"()\-:;\/]+$/', $reason)) {
            $error = "Motivation note may only contain letters, numbers, spaces, and standard punctuation.";
        } elseif (!$termsAgreed) {
            $error = "You must agree to the event terms and conditions.";
        } else {
            $reviewedAtValue = ($initialStatus === 'Approved') ? date('Y-m-d H:i:s') : null;

            $insStmt = $conn->prepare("
                INSERT INTO event_applications (
                    event_id,
                    user_id,
                    application_status,
                    emergency_contact_name,
                    emergency_contact_number,
                    shirt_size,
                    joined_event_before,
                    reason_for_joining,
                    terms_agreed,
                    reviewed_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
            ");
            $insStmt->bind_param("iisssssss", $eventId, $userId, $initialStatus, $emergencyName, $emergencyNumber, $shirtSize, $joinedBefore, $reason, $reviewedAtValue);

            if ($insStmt->execute()) {
                $appId = $conn->insert_id;

                $notifTitle = ($initialStatus === 'Approved') ? "Registration Successful" : "Application Submitted";
                $notifMsg = ($initialStatus === 'Approved')
                    ? "Your registration for \"" . $event['event_title'] . "\" has been approved instantly."
                    : "Your application for \"" . $event['event_title'] . "\" has been submitted and is waiting for review from the organizer.";

                $nStmt = $conn->prepare("INSERT INTO notifications (notification_type, title, message, event_id, application_id, created_by) VALUES (?, ?, ?, ?, ?, 1)");
                $notifTypeVal = ($initialStatus === 'Approved') ? 'Application Approved' : 'Application Submitted';
                $nStmt->bind_param("sssii", $notifTypeVal, $notifTitle, $notifMsg, $eventId, $appId);
                $nStmt->execute();
                $notifId = $nStmt->insert_id;
                $nStmt->close();

                $nrStmt = $conn->prepare("INSERT INTO notification_recipients (notification_id, user_id, delivery_status, is_read) VALUES (?, ?, 'Delivered', 0)");
                $nrStmt->bind_param("ii", $notifId, $userId);
                $nrStmt->execute();
                $nrStmt->close();

                $submittedOk = true;
                $finalStatus = $initialStatus;
                $existingApp = ['application_status' => $initialStatus];
            } else {
                $error = "Failed to submit application. Please try again.";
            }
            $insStmt->close();
        }
    }

    if ($isAjaxSubmit) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'ok' => $submittedOk,
            'status' => $finalStatus,
            'error' => $error,
            'redirect' => "event-details.php?id=" . $eventId
        ]);
        exit();
    }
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
$remainingSlots = max(0, $maxParticipants - $approvedCount);
$fillPercent = $maxParticipants > 0 ? min(100, round(($approvedCount / $maxParticipants) * 100)) : 0;
$dateObj = strtotime($event['event_date']);
$categoryLabel = !empty($event['category_name']) ? $event['category_name'] : 'Youth Event';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply to Join | <?= setting_html('system_name') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (!empty($favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="../../CSS/Users/apply-event.css">
    <style>
        html.submission-locked,
        body.submission-locked {
            overflow: hidden !important;
        }
        body.submission-locked .page-lock-blur-target {
            filter: blur(6px);
            pointer-events: none !important;
            transition: filter 0.2s ease;
        }

        /* Simple Done Confirmation Modal */
        .done-confirmation-overlay {
            position: fixed;
            inset: 0;
            z-index: 99998;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: rgba(15, 23, 42, 0.52);
            backdrop-filter: blur(6px);
        }
        .done-confirmation-overlay.active {
            display: flex;
            animation: fadeDoneIn 0.2s ease;
        }
        .done-confirmation-card {
            width: 100%;
            max-width: 400px;
            background: #ffffff;
            border: 1px solid #bbf7d0;
            border-radius: 24px;
            padding: 32px 26px 26px;
            box-shadow: 0 24px 54px rgba(22, 163, 74, 0.22);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 10px;
        }
        .done-check-circle {
            width: 70px;
            height: 70px;
            border-radius: 999px;
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            box-shadow: 0 12px 24px rgba(22, 163, 74, 0.28);
            animation: popCheck 0.34s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .done-pill-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 4px 14px;
            border-radius: 999px;
            background: #dcfce7;
            color: #15803d;
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }
        .done-confirmation-title {
            margin: 2px 0 0;
            font-size: 1.2rem;
            font-weight: 800;
            color: #15803d;
            text-align: center;
        }
        .done-confirmation-text {
            margin: 0;
            font-size: 0.88rem;
            font-weight: 600;
            color: #475569;
            line-height: 1.45;
            text-align: center;
            max-width: 320px;
        }
        .done-summary-box {
            width: 100%;
            margin-top: 4px;
            padding: 12px 14px;
            border-radius: 14px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 0.82rem;
            color: #166534;
        }
        .done-summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .done-summary-label {
            font-weight: 700;
            color: #15803d;
        }
        .done-summary-val {
            font-weight: 800;
            color: #0f172a;
            text-align: right;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 215px;
        }
        .btn-done-back-details {
            width: 100%;
            margin-top: 8px;
            padding: 13px 18px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            color: #ffffff;
            font-size: 0.92rem;
            font-weight: 800;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 10px 22px rgba(22, 163, 74, 0.26);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .btn-done-back-details:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 26px rgba(22, 163, 74, 0.34);
        }
        @keyframes fadeDoneIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes popCheck {
            from { transform: scale(0.5); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        /* Youth Event Pass Header */
        .event-pass-banner {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            overflow: hidden;
            margin-bottom: 22px;
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.06);
        }
        .event-pass-topbar {
            background: #0f172a;
            padding: 11px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            border-bottom: 3px solid #ea580c;
        }
        .pass-category-tag {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #ea580c;
            color: #ffffff;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .pass-reg-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.12);
            color: #f8fafc;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .event-pass-body {
            padding: 22px 24px;
        }
        .event-pass-body h1 {
            margin: 0 0 6px;
            font-size: 1.52rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
        }
        .event-pass-desc {
            margin: 0 0 16px;
            font-size: 0.9rem;
            color: #475569;
            line-height: 1.5;
            max-width: 720px;
        }
        .event-pass-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
            gap: 10px;
        }
        .pass-meta-tile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .pass-meta-icon {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        .tile-date .pass-meta-icon { background: #ffedd5; color: #ea580c; }
        .tile-time .pass-meta-icon { background: #e0f2fe; color: #0284c7; }
        .tile-place .pass-meta-icon { background: #fef3c7; color: #d97706; }
        .tile-slots .pass-meta-icon { background: #dcfce7; color: #16a34a; }
        .pass-meta-label {
            display: block;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
        }
        .pass-meta-val {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: #0f172a;
        }

        .form-step-pill-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 18px 0 12px;
        }
        .form-step-pill-row:first-of-type {
            margin-top: 6px;
        }
        .step-pill-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 11px;
            border-radius: 999px;
            background: #0f172a;
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .step-pill-line {
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }

        .slots-progress-box {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .slots-progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.78rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 7px;
        }
        .slots-bar-bg {
            width: 100%;
            height: 8px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
        }
        .slots-bar-value {
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #ea580c, #0284c7);
        }
        .perk-tip-card {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #7c2d12;
            font-size: 0.8rem;
            line-height: 1.5;
            display: flex;
            align-items: flex-start;
            gap: 9px;
        }
        .perk-tip-card i {
            margin-top: 2px;
            color: #ea580c;
        }

        .live-field-feedback {
            display: none;
            align-items: center;
            gap: 6px;
            margin-top: 5px;
            font-size: 0.76rem;
            font-weight: 600;
        }
        .live-field-feedback.error {
            display: flex;
            color: #dc2626;
        }
        .live-field-feedback.valid {
            display: flex;
            color: #16a34a;
        }
        .form-group input.input-invalid,
        .form-group textarea.input-invalid {
            border-color: #dc2626 !important;
            background-color: #fef2f2 !important;
        }
        .form-group input.input-valid,
        .form-group textarea.input-valid {
            border-color: #16a34a !important;
        }
        .btn-submit-application.submit-btn-blurred {
            filter: blur(1px);
            opacity: 0.5;
            cursor: not-allowed;
        }
        .btn-submit-application.submit-btn-ready {
            filter: none;
            opacity: 1;
            cursor: pointer;
            background: linear-gradient(135deg, #ea580c 0%, #f25c43 100%) !important;
            box-shadow: 0 8px 18px rgba(234, 88, 12, 0.24);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .btn-submit-application.submit-btn-ready:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 22px rgba(234, 88, 12, 0.3);
        }
    </style>
</head>
<body>
    <div id="doneConfirmationOverlay" class="done-confirmation-overlay" role="dialog" aria-modal="true" aria-labelledby="doneOverlayTitle" aria-hidden="true">
        <div class="done-confirmation-card">
            <div class="done-check-circle">
                <i class="fa-solid fa-check"></i>
            </div>
            <span class="done-pill-badge"><i class="fa-solid fa-circle-check"></i> Done</span>
            <h2 id="doneOverlayTitle" class="done-confirmation-title">Application Submitted</h2>
            <p id="doneOverlayText" class="done-confirmation-text">Sent to the organization for approval.</p>
            <div class="done-summary-box">
                <div class="done-summary-row">
                    <span class="done-summary-label">Event</span>
                    <span class="done-summary-val"><?= htmlspecialchars($event['event_title']) ?></span>
                </div>
                <div class="done-summary-row">
                    <span class="done-summary-label">Status</span>
                    <span id="doneStatusBadgeText" class="done-summary-val">Waiting for Approval</span>
                </div>
            </div>
            <a id="doneBackDetailsBtn" href="event-details.php?id=<?= $eventId ?>" class="btn-done-back-details">
                <i class="fa-solid fa-arrow-left"></i> Back to Event Details
            </a>
        </div>
    </div>

    <div class="page-lock-blur-target" id="pageLockBlurTarget">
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

        <main class="main-apply-container">
            <div class="back-link-wrapper">
                <a href="event-details.php?id=<?= $eventId ?>"><i class="fa-solid fa-arrow-left"></i> Back to Event Details</a>
            </div>

            <section class="event-pass-banner">
                <div class="event-pass-topbar">
                    <span class="pass-category-tag">
                        <i class="fa-solid fa-tag"></i> <?= htmlspecialchars($categoryLabel) ?>
                    </span>
                    <span class="pass-reg-badge">
                        <i class="fa-solid fa-bolt"></i> <?= htmlspecialchars($event['registration_method']) ?>
                    </span>
                </div>
                <div class="event-pass-body">
                    <h1>Join <?= htmlspecialchars($event['event_title']) ?></h1>
                    <p class="event-pass-desc">
                        <?= !empty($event['short_description']) ? htmlspecialchars($event['short_description']) : 'Reserve your spot today and be part of an exciting youth community experience!' ?>
                    </p>
                    <div class="event-pass-grid">
                        <div class="pass-meta-tile tile-date">
                            <span class="pass-meta-icon"><i class="fa-regular fa-calendar"></i></span>
                            <div>
                                <span class="pass-meta-label">Date</span>
                                <span class="pass-meta-val"><?= date('M d, Y (D)', $dateObj) ?></span>
                            </div>
                        </div>
                        <div class="pass-meta-tile tile-time">
                            <span class="pass-meta-icon"><i class="fa-regular fa-clock"></i></span>
                            <div>
                                <span class="pass-meta-label">Time</span>
                                <span class="pass-meta-val"><?= date('g:i A', strtotime($event['start_time'])) ?></span>
                            </div>
                        </div>
                        <div class="pass-meta-tile tile-place">
                            <span class="pass-meta-icon"><i class="fa-solid fa-location-dot"></i></span>
                            <div>
                                <span class="pass-meta-label">Venue</span>
                                <span class="pass-meta-val"><?= htmlspecialchars($event['location']) ?></span>
                            </div>
                        </div>
                        <div class="pass-meta-tile tile-slots">
                            <span class="pass-meta-icon"><i class="fa-solid fa-ticket"></i></span>
                            <div>
                                <span class="pass-meta-label">Availability</span>
                                <span class="pass-meta-val"><?= number_format($remainingSlots) ?> slots left</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div id="clientErrorBanner" class="alert-message error" style="<?= empty($error) ? 'display:none;' : '' ?>">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span id="clientErrorText"><?= htmlspecialchars($error) ?></span>
            </div>

            <div class="apply-grid-layout">
                <div class="left-form-content">
                    <div class="form-section-card">
                        <h2><i class="fa-solid fa-clipboard-check"></i> Participant Registration Form</h2>
                        <p class="section-desc">Complete the quick details below to lock in your spot.</p>

                        <?php if ($event['registration_status'] !== 'Open'): ?>
                            <div class="already-applied-banner" style="background: #fef2f2; border-color: #fecaca; color: #991b1b;">
                                <i class="fa-solid fa-triangle-exclamation" style="color: #dc2626;"></i>
                                <div>
                                    <h3>Registration is <?= htmlspecialchars($event['registration_status']) ?></h3>
                                    <p>You cannot submit an application at this time.</p>
                                </div>
                            </div>
                        <?php elseif ($existingApp && !$submittedOk): ?>
                            <div class="already-applied-banner">
                                <i class="fa-solid fa-circle-check"></i>
                                <div>
                                    <h3>Application Already Submitted</h3>
                                    <p>Your status is currently: <strong><?= htmlspecialchars($existingApp['application_status']) ?></strong></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <form action="apply-event.php?id=<?= $eventId ?>" method="POST" id="applyForm" novalidate>
                                <div class="form-step-pill-row">
                                    <span class="step-pill-tag"><i class="fa-solid fa-user"></i> Step 1 · Profile</span>
                                    <span class="step-pill-line"></span>
                                </div>

                                <div class="form-row-grid">
                                    <div class="form-group">
                                        <label>First Name</label>
                                        <input type="text" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" readonly class="readonly-input">
                                    </div>
                                    <div class="form-group">
                                        <label>Last Name</label>
                                        <input type="text" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" readonly class="readonly-input">
                                    </div>
                                </div>

                                <div class="form-step-pill-row">
                                    <span class="step-pill-tag"><i class="fa-solid fa-phone"></i> Step 2 · Emergency</span>
                                    <span class="step-pill-line"></span>
                                </div>

                                <div class="form-row-grid">
                                    <div class="form-group">
                                        <label for="emergency_contact_name">Emergency Contact Name *</label>
                                        <input
                                            type="text"
                                            id="emergency_contact_name"
                                            name="emergency_contact_name"
                                            placeholder="Letters only (e.g., Maria Santos)"
                                            maxlength="100"
                                            autocomplete="name"
                                            value="<?= htmlspecialchars($_POST['emergency_contact_name'] ?? '') ?>"
                                            required
                                        >
                                        <div id="emergencyNameFeedback" class="live-field-feedback" aria-live="polite"></div>
                                    </div>
                                    <div class="form-group">
                                        <label for="emergency_contact_number">Emergency Contact Number *</label>
                                        <input
                                            type="text"
                                            id="emergency_contact_number"
                                            name="emergency_contact_number"
                                            inputmode="numeric"
                                            pattern="09[0-9]{9}"
                                            placeholder="09XXXXXXXXX (Numbers only)"
                                            maxlength="11"
                                            autocomplete="tel"
                                            value="<?= htmlspecialchars($_POST['emergency_contact_number'] ?? '') ?>"
                                            required
                                        >
                                        <div id="emergencyNumberFeedback" class="live-field-feedback" aria-live="polite"></div>
                                    </div>
                                </div>

                                <div class="form-step-pill-row">
                                    <span class="step-pill-tag"><i class="fa-solid fa-sliders"></i> Step 3 · Preferences</span>
                                    <span class="step-pill-line"></span>
                                </div>

                                <div class="form-row-grid">
                                    <div class="form-group">
                                        <label>Shirt Size</label>
                                        <select name="shirt_size">
                                            <option value="Not Applicable">Not Applicable</option>
                                            <option value="XS">XS</option>
                                            <option value="S">Small (S)</option>
                                            <option value="M" selected>Medium (M)</option>
                                            <option value="L">Large (L)</option>
                                            <option value="XL">XL</option>
                                            <option value="XXL">XXL</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>Have you joined this event before?</label>
                                        <select name="joined_event_before">
                                            <option value="No">No, this is my first time</option>
                                            <option value="Yes">Yes, I joined before</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group full-span" style="margin-top: 0.9rem;">
                                    <label for="reason_for_joining">What excites you most about joining? (Optional)</label>
                                    <textarea
                                        id="reason_for_joining"
                                        name="reason_for_joining"
                                        rows="2"
                                        maxlength="500"
                                        placeholder="Share a quick note with the organizers (optional)..."
                                    ><?= htmlspecialchars($_POST['reason_for_joining'] ?? '') ?></textarea>
                                    <div id="reasonFeedback" class="live-field-feedback" aria-live="polite"></div>
                                </div>

                                <div class="terms-checkbox-group" style="margin-top: 1.1rem;">
                                    <input type="checkbox" id="terms_agreed" name="terms_agreed" value="1" required>
                                    <label for="terms_agreed">I agree to the event <a href="terms.php" target="_self">terms and conditions</a>.</label>
                                </div>

                                <button type="submit" id="submitApplicationBtn" class="btn-submit-application submit-btn-blurred" disabled>
                                    <i class="fa-solid fa-paper-plane"></i> <?= ($event['registration_method'] === 'Instant Registration') ? 'Claim My Spot Now' : 'Submit My Application' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="right-summary-content">
                    <div class="summary-card">
                        <h3>Event Snapshot</h3>
                        <?php if (!empty($evImg)): ?>
                            <div class="summary-img"><img src="<?= htmlspecialchars($evImg, ENT_QUOTES, 'UTF-8') ?>" alt="Event"></div>
                        <?php endif; ?>
                        <h4><?= htmlspecialchars($event['event_title']) ?></h4>
                        <ul class="summary-meta-list">
                            <li><i class="fa-regular fa-calendar"></i> <?= date('F d, Y (D)', $dateObj) ?></li>
                            <li><i class="fa-regular fa-clock"></i> <?= date('g:i A', strtotime($event['start_time'])) ?></li>
                            <li><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($event['location']) ?></li>
                            <?php if (!empty($event['dress_code'])): ?>
                                <li><i class="fa-solid fa-shirt"></i> Dress Code: <?= htmlspecialchars($event['dress_code']) ?></li>
                            <?php endif; ?>
                        </ul>

                        <div class="slots-progress-box">
                            <div class="slots-progress-header">
                                <span>Slots Reserved</span>
                                <span><?= number_format($approvedCount) ?> / <?= number_format($maxParticipants) ?></span>
                            </div>
                            <div class="slots-bar-bg">
                                <div class="slots-bar-value" style="width: <?= $fillPercent ?>%;"></div>
                            </div>
                        </div>

                        <div class="perk-tip-card">
                            <i class="fa-solid fa-circle-info"></i>
                            <span>
                                <?= ($event['registration_method'] === 'Instant Registration')
                                    ? 'Instant confirmation! Your slot is secured right after submitting.'
                                    : 'You can track your approval status or withdraw anytime on the Event Details page.' ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const applyForm = document.getElementById('applyForm');
            const submitBtn = document.getElementById('submitApplicationBtn');
            const termsCheckbox = document.getElementById('terms_agreed');
            const nameInput = document.getElementById('emergency_contact_name');
            const numberInput = document.getElementById('emergency_contact_number');
            const reasonInput = document.getElementById('reason_for_joining');
            const nameFeedback = document.getElementById('emergencyNameFeedback');
            const numberFeedback = document.getElementById('emergencyNumberFeedback');
            const reasonFeedback = document.getElementById('reasonFeedback');
            const doneOverlay = document.getElementById('doneConfirmationOverlay');
            const doneTitleEl = document.getElementById('doneOverlayTitle');
            const doneTextEl = document.getElementById('doneOverlayText');
            const doneStatusBadgeText = document.getElementById('doneStatusBadgeText');
            const doneBackDetailsBtn = document.getElementById('doneBackDetailsBtn');
            const errorBanner = document.getElementById('clientErrorBanner');
            const errorText = document.getElementById('clientErrorText');
            const defaultDetailsUrl = "event-details.php?id=<?= $eventId ?>";
            let isSubmitting = false;

            function showErrorBanner(msg) {
                if (errorBanner && errorText) {
                    errorText.textContent = msg;
                    errorBanner.style.display = '';
                }
            }

            function hideErrorBanner() {
                if (errorBanner) {
                    errorBanner.style.display = 'none';
                }
            }

            function handlePopStateLock() {
                if (!isSubmitting) return;
                history.pushState(null, '', window.location.href);
            }

            function showGreenDoneModal(isApproved, targetUrl) {
                isSubmitting = true;
                document.documentElement.classList.add('submission-locked');
                document.body.classList.add('submission-locked');

                if (doneTitleEl) {
                    doneTitleEl.textContent = isApproved ? 'Registration Confirmed' : 'Application Submitted';
                }
                if (doneTextEl) {
                    doneTextEl.textContent = isApproved
                        ? 'Your spot is secured.'
                        : 'Sent to the organization for approval.';
                }
                if (doneStatusBadgeText) {
                    doneStatusBadgeText.textContent = isApproved ? 'Approved' : 'Waiting for Approval';
                }
                if (doneBackDetailsBtn) {
                    doneBackDetailsBtn.href = targetUrl || defaultDetailsUrl;
                }
                if (doneOverlay) {
                    doneOverlay.classList.add('active');
                    doneOverlay.setAttribute('aria-hidden', 'false');
                }

                history.pushState(null, '', window.location.href);
                window.addEventListener('popstate', handlePopStateLock);
            }

            function releaseSubmissionLock() {
                isSubmitting = false;
                document.documentElement.classList.remove('submission-locked');
                document.body.classList.remove('submission-locked');
                if (doneOverlay) {
                    doneOverlay.classList.remove('active');
                    doneOverlay.setAttribute('aria-hidden', 'true');
                }
                window.removeEventListener('popstate', handlePopStateLock);
            }

            function setFeedback(el, inputEl, type, msg) {
                if (!el || !inputEl) return;
                el.className = 'live-field-feedback' + (type ? ' ' + type : '');
                if (type === 'error') {
                    el.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> <span>' + msg + '</span>';
                    inputEl.classList.add('input-invalid');
                    inputEl.classList.remove('input-valid');
                } else if (type === 'valid') {
                    el.innerHTML = '<i class="fa-solid fa-circle-check"></i> <span>' + msg + '</span>';
                    inputEl.classList.remove('input-invalid');
                    inputEl.classList.add('input-valid');
                } else {
                    el.innerHTML = '';
                    inputEl.classList.remove('input-invalid', 'input-valid');
                }
            }

            function validateEmergencyName(enforceFilter) {
                if (!nameInput) return false;
                const raw = nameInput.value;
                const cleaned = raw.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ\s.'-]/g, '');
                const hadBlockedChars = raw !== cleaned;

                if (enforceFilter && hadBlockedChars) {
                    nameInput.value = cleaned;
                }

                const trimmed = nameInput.value.trim();
                if (hadBlockedChars) {
                    setFeedback(nameFeedback, nameInput, 'error', 'Letters only.');
                    return trimmed.length >= 2;
                }
                if (trimmed === '') {
                    setFeedback(nameFeedback, nameInput, '', '');
                    return false;
                }
                if (trimmed.length < 2) {
                    setFeedback(nameFeedback, nameInput, 'error', 'At least 2 letters required.');
                    return false;
                }
                setFeedback(nameFeedback, nameInput, 'valid', 'Valid name.');
                return true;
            }

            function validateEmergencyNumber(enforceFilter) {
                if (!numberInput) return false;
                const raw = numberInput.value;
                const digitsOnly = raw.replace(/\D/g, '').slice(0, 11);
                const hadNonDigits = raw !== digitsOnly && raw.length <= 11;

                if (enforceFilter && raw !== digitsOnly) {
                    numberInput.value = digitsOnly;
                }

                const val = numberInput.value;
                if (hadNonDigits) {
                    setFeedback(numberFeedback, numberInput, 'error', 'Numbers only (0–9).');
                    return /^09\d{9}$/.test(val);
                }
                if (val === '') {
                    setFeedback(numberFeedback, numberInput, '', '');
                    return false;
                }
                if (!val.startsWith('09')) {
                    setFeedback(numberFeedback, numberInput, 'error', 'Must start with 09.');
                    return false;
                }
                if (val.length < 11) {
                    setFeedback(numberFeedback, numberInput, 'error', val.length + '/11 digits.');
                    return false;
                }
                setFeedback(numberFeedback, numberInput, 'valid', 'Valid number.');
                return true;
            }

            function validateReasonField(enforceFilter) {
                if (!reasonInput) return true;
                const raw = reasonInput.value;
                const cleaned = raw.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ0-9\s.,!?'"()\-:;/]/g, '');
                const hadDisallowed = raw !== cleaned;

                if (enforceFilter && hadDisallowed) {
                    reasonInput.value = cleaned;
                }

                if (hadDisallowed) {
                    setFeedback(reasonFeedback, reasonInput, 'error', 'Standard characters only.');
                    return true;
                }
                if (reasonInput.value.trim() === '') {
                    setFeedback(reasonFeedback, reasonInput, '', '');
                    return true;
                }
                setFeedback(reasonFeedback, reasonInput, 'valid', 'Looks good.');
                return true;
            }

            if (applyForm && submitBtn && termsCheckbox) {
                function syncButton() {
                    if (isSubmitting) return;
                    const ready = validateEmergencyName(false) && validateEmergencyNumber(false) && validateReasonField(false) && termsCheckbox.checked;
                    submitBtn.disabled = !ready;
                    submitBtn.classList.toggle('submit-btn-ready', ready);
                    submitBtn.classList.toggle('submit-btn-blurred', !ready);
                }

                if (nameInput) nameInput.addEventListener('input', () => { validateEmergencyName(true); syncButton(); });
                if (numberInput) numberInput.addEventListener('input', () => { validateEmergencyNumber(true); syncButton(); });
                if (reasonInput) reasonInput.addEventListener('input', () => { validateReasonField(true); syncButton(); });
                termsCheckbox.addEventListener('change', syncButton);

                applyForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    if (isSubmitting) return;

                    validateEmergencyName(true);
                    validateEmergencyNumber(true);
                    validateReasonField(true);
                    syncButton();

                    if (submitBtn.disabled) return;

                    hideErrorBanner();
                    submitBtn.disabled = true;

                    const formData = new FormData(applyForm);
                    formData.append('ajax_submit', '1');

                    fetch(applyForm.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    })
                    .then(function (response) {
                        return response.text().then(function (txt) {
                            try {
                                return JSON.parse(txt);
                            } catch (parseErr) {
                                throw new Error('Invalid server response.');
                            }
                        });
                    })
                    .then(function (data) {
                        if (data && data.ok) {
                            const isApproved = data.status === 'Approved';
                            showGreenDoneModal(isApproved, data.redirect || defaultDetailsUrl);
                        } else {
                            releaseSubmissionLock();
                            if (data && data.redirect && !data.error) {
                                window.location.href = data.redirect;
                                return;
                            }
                            showErrorBanner((data && data.error) ? data.error : 'Unable to submit application.');
                            syncButton();
                        }
                    })
                    .catch(function () {
                        releaseSubmissionLock();
                        showErrorBanner('Network error while submitting. Please try again.');
                        syncButton();
                    });
                });

                syncButton();
            }
        });
    </script>
</body>
</html>