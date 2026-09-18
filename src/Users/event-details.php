<?php
session_start();
require_once '../../Database/db_connection.php';
require_once '../system_settings.php';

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
    header("Location: users_logout.php");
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
    header("Location: events.php");
    exit();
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
$dateObj = strtotime($event['event_date']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($event['event_title']) ?> | <?= setting_html('system_name') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (!empty($favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="../../CSS/Users/event-details.css">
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

        <div class="event-hero-title-row">
            <div>
                <span class="category-tag"><?= htmlspecialchars($event['category_name'] ?? 'Community Activity') ?></span>
                <h1><?= htmlspecialchars($event['event_title']) ?></h1>
                <p><?= htmlspecialchars($event['short_description'] ?? '') ?></p>
            </div>
            <div class="hero-action-box">
                <?php 
                $regStatus = trim($event['registration_status']); 
                ?>
                <span class="badge-status <?= strtolower(str_replace(' ', '-', $regStatus)) ?>">
                    <?= htmlspecialchars($regStatus) ?>
                </span>

                <?php if ($userApplication): ?>
                    <button type="button" class="btn-action-main applied" disabled>
                        <i class="fa-solid fa-check"></i> Status: <?= htmlspecialchars($userApplication['application_status']) ?>
                    </button>
                <?php elseif ($regStatus === 'Open'): ?>
                    <a href="apply-event.php?id=<?= $eventId ?>" class="btn-action-main">
                        <i class="fa-solid fa-user-plus"></i> Apply to Join
                    </a>
                <?php elseif ($regStatus === 'Not Yet Open' || $regStatus === 'Upcoming'): ?>
                    <button type="button" class="btn-action-main not-yet-open" disabled>Registration Not Yet Open</button>
                <?php else: ?>
                    <button type="button" class="btn-action-main closed" disabled>Registration Closed</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="event-details-grid-layout">
            <div class="left-details-content">
                <div class="event-banner-image-box">
                    <?php if (!empty($evImg)): ?>
                        <img src="<?= htmlspecialchars($evImg, ENT_QUOTES, 'UTF-8') ?>" alt="Event Banner">
                    <?php endif; ?>
                </div>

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
                            <strong><?= date('g:i A', strtotime($event['start_time'])) ?></strong>
                        </div>
                    </div>
                    <div class="meta-box">
                        <i class="fa-solid fa-location-dot"></i>
                        <div>
                            <span>Location</span>
                            <strong><?= htmlspecialchars($event['location']) ?></strong>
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
                    <p style="white-space: pre-line; line-height: 1.6; color: var(--text-sub);"><?= htmlspecialchars($event['event_description']) ?></p>
                </div>

                <?php if (!empty($highlights)): ?>
                    <div class="content-section-box">
                        <h2>Event Highlights</h2>
                        <ul class="highlights-list">
                            <?php foreach ($highlights as $hl): ?>
                                <li><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($hl['highlight_text']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="content-section-box">
                    <h2>Event Details</h2>
                    <div class="details-table-grid">
                        <div class="dt-row"><span>Organizer</span> <strong><?= htmlspecialchars($event['organizer_name'] ?? 'Milagroso Youth Council') ?></strong></div>
                        <div class="dt-row"><span>Event Type</span> <strong><?= htmlspecialchars($event['participation_type']) ?></strong></div>
                        <div class="dt-row"><span>Age Requirement</span> <strong><?= ($event['minimum_age'] ? $event['minimum_age'] : 12) ?> – <?= ($event['maximum_age'] ? $event['maximum_age'] : 30) ?> years old</strong></div>
                        <div class="dt-row"><span>Dress Code</span> <strong><?= htmlspecialchars($event['dress_code'] ?? 'Casual / Comfortable') ?></strong></div>
                        <div class="dt-row"><span>What to Bring</span> <strong><?= htmlspecialchars($event['what_to_bring'] ?? 'Valid ID, Water Bottle') ?></strong></div>
                        <div class="dt-row"><span>Contact Person</span> <strong><?= htmlspecialchars($event['contact_person'] ?? 'SK Chairperson') ?> <?= htmlspecialchars($event['contact_number'] ?? '') ?></strong></div>
                    </div>
                </div>

                <div class="content-section-box">
                    <h2>How to Join</h2>
                    <div class="steps-grid-row">
                        <div class="step-card">
                            <div class="step-num">1</div>
                            <h3>Apply</h3>
                            <p>Click "Apply to Join" and fill out the registration form.</p>
                        </div>
                        <div class="step-card">
                            <div class="step-num">2</div>
                            <h3>Review</h3>
                            <p>Your application will be reviewed by the admin.</p>
                        </div>
                        <div class="step-card">
                            <div class="step-num">3</div>
                            <h3>Get Notified</h3>
                            <p>You will be notified once your application is approved.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="right-sidebar-content">
                <div class="sidebar-info-card">
                    <h3>Registration Status</h3>
                    <?php if ($userApplication): ?>
                        <div class="status-alert-box applied">
                            <i class="fa-solid fa-circle-info"></i>
                            <p>You have already applied. Application Status: <strong><?= htmlspecialchars($userApplication['application_status']) ?></strong></p>
                        </div>
                    <?php else: ?>
                        <div class="status-alert-box not-applied">
                            <i class="fa-solid fa-user-clock"></i>
                            <p>You haven't applied yet. Apply now to join this event!</p>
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
                        <div class="progress-bar-fill" style="width: <?= min(100, ($maxParticipants > 0 ? ($approvedCount/$maxParticipants)*100 : 0)) ?>%;"></div>
                    </div>
                </div>

                <div class="sidebar-info-card">
                    <h3>Important Dates</h3>
                    <ul class="important-dates-list">
                        <li>
                            <i class="fa-regular fa-calendar"></i>
                            <div>
                                <span>Registration Start</span>
                                <strong><?= date('F d, Y', strtotime($event['registration_start'])) ?></strong>
                            </div>
                        </li>
                        <li>
                            <i class="fa-regular fa-calendar"></i>
                            <div>
                                <span>Registration Deadline</span>
                                <strong><?= date('F d, Y', strtotime($event['registration_deadline'])) ?></strong>
                            </div>
                        </li>
                        <li>
                            <i class="fa-regular fa-calendar"></i>
                            <div>
                                <span>Event Date</span>
                                <strong><?= date('F d, Y', $dateObj) ?></strong>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="sidebar-info-card">
                    <h3>Reminders</h3>
                    <ul class="reminders-bullet-list">
                        <li><i class="fa-solid fa-circle-check"></i> Registration is on a first-come, first-served basis.</li>
                        <li><i class="fa-solid fa-circle-check"></i> Make sure to provide accurate personal and emergency information.</li>
                        <li><i class="fa-solid fa-circle-check"></i> You will be notified once your application is approved.</li>
                    </ul>
                </div>
            </div>
        </div>
    </main>

    <nav class="user-bottom-nav">
        <a href="home.php" class="nav-item">
            <i class="fa-solid fa-house"></i>
            <span>Home</span>
        </a>
        <a href="events.php" class="nav-item active">
            <i class="fa-solid fa-calendar-days"></i>
            <span>Events</span>
        </a>
        <a href="badges.php" class="nav-item">
            <i class="fa-solid fa-award"></i>
            <span>Badges</span>
        </a>
        <a href="notifications.php" class="nav-item">
            <i class="fa-solid fa-bell"></i>
            <?php if ($unreadNotifCount > 0): ?>
                <span class="badge-dot"><?= $unreadNotifCount ?></span>
            <?php endif; ?>
            <span>Notifications</span>
        </a>
        <a href="profile.php" class="nav-item">
            <i class="fa-solid fa-user"></i>
            <span>Profile</span>
        </a>
    </nav>
</body>
</html>