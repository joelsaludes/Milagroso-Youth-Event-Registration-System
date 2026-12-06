<?php
session_start();
date_default_timezone_set('Asia/Manila');

require_once '../../Database/db_connection.php';
require_once '../system_settings.php';
require_once 'eval_middleware.php';
require_once __DIR__ . '/../badge_helper.php';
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
    header("Location: users_logout.php");
    exit();
}
$userCheckStmt->close();

function asset_path($path) {
    if (empty($path)) return '';
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return '../../' . ltrim($path, '/');
}

function is_event_ended_pht($eventDate, $endTime, DateTime $manilaNow) {
    $dateStr = trim((string)($eventDate ?? ''));
    if ($dateStr === '') {
        return false;
    }

    $timeStr = trim((string)($endTime ?? ''));
    if ($timeStr === '') {
        $endDateTime = DateTime::createFromFormat('Y-m-d H:i:s', $dateStr . ' 23:59:59', new DateTimeZone('Asia/Manila'));
    } else {
        if (strlen($timeStr) === 5) {
            $timeStr .= ':00';
        }
        $endDateTime = DateTime::createFromFormat('Y-m-d H:i:s', $dateStr . ' ' . $timeStr, new DateTimeZone('Asia/Manila'));
        if (!$endDateTime) {
            $ts = strtotime($dateStr . ' ' . $timeStr);
            if ($ts === false) {
                return false;
            }
            $endDateTime = (new DateTime('@' . $ts))->setTimezone(new DateTimeZone('Asia/Manila'));
        }
    }

    if (!$endDateTime) {
        return false;
    }

    return $manilaNow >= $endDateTime;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_calendar_added') {
    header('Content-Type: application/json');
    $postEventId = isset($_POST['event_id']) ? (int) $_POST['event_id'] : 0;
    if ($postEventId <= 0) {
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

$firstName = $_SESSION['first_name'] ?? 'Member';
$systemLogo = asset_path(setting('system_logo'));
$favicon = asset_path(setting('favicon'));

$totalYouth = 0;
$totalEvents = 0;
$totalApprovedRegistrations = 0;

$res = $conn->query("SELECT COUNT(*) AS total FROM users WHERE account_status = 'Active'");
if ($res && ($row = $res->fetch_assoc())) $totalYouth = (int) $row['total'];

$res = $conn->query("SELECT COUNT(*) AS total FROM events WHERE is_published = 1");
if ($res && ($row = $res->fetch_assoc())) $totalEvents = (int) $row['total'];

$res = $conn->query("SELECT COUNT(*) AS total FROM event_applications WHERE application_status = 'Approved'");
if ($res && ($row = $res->fetch_assoc())) $totalApprovedRegistrations = (int) $row['total'];

$registeredEventsCount = 0;
$upcomingEventsCount = 0;
$completedEventsCount = 0;

$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM event_applications WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
if ($row = $stmt->get_result()->fetch_assoc()) $registeredEventsCount = (int) $row['total'];
$stmt->close();

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total FROM event_applications ea 
    JOIN events e ON ea.event_id = e.event_id 
    WHERE ea.user_id = ?
      AND e.event_status = 'Upcoming'
      AND (
          e.event_date > CURDATE()
          OR (e.event_date = CURDATE() AND (e.start_time IS NULL OR e.start_time = '' OR e.start_time >= CURTIME()))
      )
");
$stmt->bind_param("i", $userId);
$stmt->execute();
if ($row = $stmt->get_result()->fetch_assoc()) $upcomingEventsCount = (int) $row['total'];
$stmt->close();

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total FROM event_applications ea 
    JOIN events e ON ea.event_id = e.event_id 
    WHERE ea.user_id = ?
      AND (
          e.event_status = 'Completed'
          OR (
              e.event_status != 'Cancelled'
              AND (
                  e.event_date < CURDATE()
                  OR (e.event_date = CURDATE() AND e.end_time IS NOT NULL AND e.end_time != '' AND e.end_time < CURTIME())
              )
          )
      )
");
$stmt->bind_param("i", $userId);
$stmt->execute();
if ($row = $stmt->get_result()->fetch_assoc()) $completedEventsCount = (int) $row['total'];
$stmt->close();

$upcomingEvents = [];
$stmt = $conn->prepare("
    SELECT e.*, c.category_name, ea.application_status, ea.added_to_calendar,
    CASE WHEN cse.event_id IS NOT NULL THEN 1 ELSE 0 END AS cal_saved_flag,
    (SELECT COUNT(*) FROM event_applications ea2 WHERE ea2.event_id = e.event_id AND ea2.application_status = 'Approved') AS approved_count
    FROM events e
    LEFT JOIN event_categories c ON c.category_id = e.category_id
    LEFT JOIN event_applications ea ON ea.event_id = e.event_id AND ea.user_id = ?
    LEFT JOIN calendar_saved_events cse ON cse.event_id = e.event_id AND cse.user_id = ?
    WHERE e.is_published = 1
      AND e.event_status = 'Upcoming'
      AND (
          e.event_date > CURDATE()
          OR (e.event_date = CURDATE() AND (e.start_time IS NULL OR e.start_time = '' OR e.start_time >= CURTIME()))
      )
    ORDER BY e.event_date ASC, e.start_time ASC LIMIT 4
");
$stmt->bind_param("ii", $userId, $userId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $upcomingEvents[] = $row;
$stmt->close();

$notifications = [];
$unreadNotifCount = 0;
$stmt = $conn->prepare("
    SELECT n.*, nr.is_read FROM notifications n
    JOIN notification_recipients nr ON nr.notification_id = n.notification_id
    WHERE nr.user_id = ?
    ORDER BY n.created_at DESC LIMIT 3
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $notifications[] = $row;
}
$stmt->close();

$stmt = $conn->prepare("
    SELECT COUNT(*) AS unread FROM notification_recipients
    WHERE user_id = ? AND is_read = 0
");
$stmt->bind_param("i", $userId);
$stmt->execute();
if ($row = $stmt->get_result()->fetch_assoc()) {
    $unreadNotifCount = (int) $row['unread'];
}
$stmt->close();

$badgePreviewStmt = $conn->prepare("
    SELECT b.badge_name, b.icon_emoji 
    FROM user_badges ub 
    JOIN badges b ON b.badge_id = ub.badge_id 
    WHERE ub.user_id = ? 
    ORDER BY ub.earned_at DESC 
    LIMIT 3
");
$badgePreviewStmt->bind_param("i", $userId);
$badgePreviewStmt->execute();
$previewBadges = $badgePreviewStmt->get_result();
$badgePreviewStmt->close();

$manilaNow = new DateTime('now', new DateTimeZone('Asia/Manila'));
$pendingEvaluations = [];

$evalStmt = $conn->prepare("
    SELECT e.event_id, e.event_title, e.event_date, e.end_time, e.event_status, e.event_image, e.location 
    FROM events e 
    JOIN attendance a ON e.event_id = a.event_id 
    WHERE a.user_id = ?
      AND a.attendance_status = 'Present'
      AND e.event_status != 'Cancelled'
    ORDER BY e.event_date DESC
");
$evalStmt->bind_param("i", $userId);
$evalStmt->execute();
$evalRes = $evalStmt->get_result();
while ($ev = $evalRes->fetch_assoc()) {
    if (!is_event_ended_pht($ev['event_date'] ?? '', $ev['end_time'] ?? '', $manilaNow)) {
        continue;
    }

    $evId = (int)$ev['event_id'];
    $checkEval = $conn->prepare("SELECT evaluation_id FROM event_evaluations WHERE event_id = ? AND user_id = ?");
    $checkEval->bind_param("ii", $evId, $userId);
    $checkEval->execute();
    if ($checkEval->get_result()->num_rows === 0) {
        $pendingEvaluations[] = $ev;
    }
    $checkEval->close();
}
$evalStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | <?= setting_html('system_name') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (!empty($favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="../../CSS/Users/home.css">
    <style>
        .event-row-card {
            align-items: center;
        }
        .event-row-details {
            min-width: 0;
            flex: 1 1 auto;
        }
        .event-row-details h3 {
            overflow-wrap: anywhere;
            line-height: 1.3;
        }
        .event-row-details p {
            overflow-wrap: anywhere;
        }
        .event-row-action {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 8px;
            flex-shrink: 0;
            min-width: 148px;
        }
        .event-row-action .btn-view-details {
            text-align: center;
            white-space: nowrap;
        }
        .home-gcal-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 0;
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.18s ease;
            box-sizing: border-box;
        }
        .home-gcal-link.is-confirmed {
            background: #193653;
            color: #ffffff;
        }
        .home-gcal-link.is-confirmed:hover {
            background: #112335;
            color: #ffffff;
        }
        .home-gcal-link.is-secondary {
            background: #fff7ed;
            color: #193653;
            border: 1px solid #e67e22;
        }
        .home-gcal-link.is-secondary:hover {
            background: #e67e22;
            color: #ffffff;
        }
        .home-gcal-link.is-added {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .home-gcal-link.is-added:hover {
            background: #e2e8f0;
            color: #0f172a;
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

    <main class="main-dashboard-container">
        <div class="welcome-banner">
            <div class="welcome-text-side">
                <h2>Hello, <?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>! 👋</h2>
                <h1>Welcome back!<br>Let's get involved in amazing events.</h1>
                <p>Discover, join, and be part of exciting community events and opportunities.</p>
            </div>
            <div class="welcome-graphic-side">
                <img src="../../public/VectorCharacter .png" alt="Community Graphic" class="welcome-hero-img">
            </div>
        </div>

        <div class="dashboard-grid-content">
            <div class="left-column-content">
                <div class="section-header-flex">
                    <h2>Upcoming Events</h2>
                    <a href="events.php">View All &gt;</a>
                </div>

                <div class="events-list-stack">
                    <?php if (!empty($upcomingEvents)): ?>
                        <?php foreach ($upcomingEvents as $ev): ?>
                            <?php 
                                $evImg = asset_path($ev['event_image']);
                                $dateObj = strtotime($ev['event_date']);
                                $evAppStatus = !empty($ev['application_status']) ? trim((string)$ev['application_status']) : null;
                                $showEvCal = canShowGoogleCalendarButton($ev, $evAppStatus);
                                $confirmedEvCal = isConfirmedForGoogleCalendar($ev, $evAppStatus);
                                $evCalUrl = $showEvCal ? buildGoogleCalendarUrl($ev) : '';
                                $evAddedCal = ((int)($ev['cal_saved_flag'] ?? 0) === 1) || ((int)($ev['added_to_calendar'] ?? 0) === 1);
                                $evCalText = $evAddedCal
                                    ? 'Added (Add Again)'
                                    : ($confirmedEvCal ? 'Add to Calendar' : 'Save Date');
                            ?>
                            <div class="event-row-card">
                                <div class="event-date-box">
                                    <span class="month"><?= strtoupper(date('M', $dateObj)) ?></span>
                                    <span class="day"><?= date('d', $dateObj) ?></span>
                                    <span class="year"><?= date('Y', $dateObj) ?></span>
                                </div>
                                <div class="event-row-image">
                                    <?php if (!empty($evImg)): ?>
                                        <img src="<?= htmlspecialchars($evImg, ENT_QUOTES, 'UTF-8') ?>" alt="Event">
                                    <?php endif; ?>
                                </div>
                                <div class="event-row-details">
                                    <span class="category-pill"><?= htmlspecialchars($ev['category_name'] ?? 'Activity', ENT_QUOTES, 'UTF-8') ?></span>
                                    <h3><?= htmlspecialchars($ev['event_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p><?= htmlspecialchars($ev['short_description'] ?? $ev['event_description'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <div class="event-meta-info">
                                        <span><i class="fa-regular fa-calendar"></i> <?= date('F d, Y (D)', $dateObj) ?></span>
                                        <span><i class="fa-regular fa-clock"></i> <?= !empty($ev['start_time']) ? date('g:i A', strtotime($ev['start_time'])) : 'TBA' ?></span>
                                        <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($ev['location'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </div>
                                <div class="event-row-action">
                                    <a href="event-details.php?id=<?= (int)$ev['event_id'] ?>" class="btn-view-details">View Details</a>
                                    <?php if ($showEvCal): ?>
                                        <a href="<?= htmlspecialchars($evCalUrl, ENT_QUOTES, 'UTF-8') ?>"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           data-event-id="<?= (int)$ev['event_id'] ?>"
                                           class="home-gcal-link js-home-gcal-link <?= $evAddedCal ? 'is-added' : ($confirmedEvCal ? 'is-confirmed' : 'is-secondary') ?>">
                                            <i class="fa-regular <?= $evAddedCal ? 'fa-calendar-check' : 'fa-calendar-plus' ?>"></i>
                                            <span class="js-home-gcal-label"><?= htmlspecialchars($evCalText, ENT_QUOTES, 'UTF-8') ?></span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state-card">
                            <i class="fa-regular fa-calendar-xmark"></i>
                            <h3>No Upcoming Events</h3>
                            <p>There are currently no published upcoming events in the database.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($pendingEvaluations)): ?>
                    <div class="section-header-flex" style="margin-top: 2.5rem;">
                        <h2>Events Pending Evaluation</h2>
                        <span style="font-size: 13px; color: #64748b;">Feedback Required</span>
                    </div>

                    <div class="events-list-stack">
                        <?php foreach ($pendingEvaluations as $pev): ?>
                            <?php 
                                $pevImg = asset_path($pev['event_image']);
                                $pDateObj = strtotime($pev['event_date']);
                            ?>
                            <div class="event-row-card" style="border-left: 4px solid #ea580c;">
                                <div class="event-date-box">
                                    <span class="month"><?= strtoupper(date('M', $pDateObj)) ?></span>
                                    <span class="day"><?= date('d', $pDateObj) ?></span>
                                    <span class="year"><?= date('Y', $pDateObj) ?></span>
                                </div>
                                <div class="event-row-image">
                                    <?php if (!empty($pevImg)): ?>
                                        <img src="<?= htmlspecialchars($pevImg, ENT_QUOTES, 'UTF-8') ?>" alt="Event">
                                    <?php endif; ?>
                                </div>
                                <div class="event-row-details">
                                    <span class="category-pill" style="background: #ffedd5; color: #c2410c;">Needs Feedback</span>
                                    <h3><?= htmlspecialchars($pev['event_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($pev['location'], ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                                <div class="event-row-action">
                                    <a href="event_evaluation.php?event_id=<?= (int)$pev['event_id'] ?>" class="btn-view-details" style="background: #ea580c; color: #fff;">Evaluate Event</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="section-header-flex" style="margin-top: 2.5rem;">
                    <h2>Latest Notifications</h2>
                    <a href="notifications.php">View All &gt;</a>
                </div>

                <div class="notifications-preview-grid">
                    <?php if (!empty($notifications)): ?>
                        <?php foreach ($notifications as $notif): ?>
                            <div class="notification-mini-card">
                                <div class="notif-icon-box"><i class="fa-solid fa-bell"></i></div>
                                <div class="notif-text-box">
                                    <h4><?= htmlspecialchars($notif['title'], ENT_QUOTES, 'UTF-8') ?></h4>
                                    <p><?= htmlspecialchars($notif['message'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <span class="time-ago"><?= date('M d, Y g:i A', strtotime($notif['created_at'])) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state-card" style="padding: 1.5rem;">
                            <p class="no-data-text">No recent notifications found in the database.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="call-to-action-banner">
                    <div class="cta-text">
                        <h3>Be Part of the Change!</h3>
                        <p>Your participation today builds a stronger and more vibrant Milagroso tomorrow.</p>
                    </div>
                    <a href="events.php" class="btn-browse-action">Browse Events &gt;</a>
                </div>
            </div>

            <div class="right-column-content">
                <div class="sidebar-card achievements-preview-sidebar-card">
                    <h2><i class="fa-solid fa-medal" style="color: #f25c43;"></i> My Achievements</h2>
                    <div class="achievements-preview-list">
                        <?php if ($previewBadges && $previewBadges->num_rows > 0): ?>
                            <?php while ($pb = $previewBadges->fetch_assoc()): ?>
                                <div class="achievement-preview-pill">
                                    <span class="achievement-emoji"><?= htmlspecialchars($pb['icon_emoji'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="achievement-name"><?= htmlspecialchars($pb['badge_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="empty-achievements-text">Attend your first event to start unlocking badges!</p>
                        <?php endif; ?>
                    </div>
                    <a href="badges.php" class="view-all-badges-link">View All Badges &gt;</a>
                </div>

                <div class="sidebar-card">
                    <h2>Quick Stats</h2>
                    <div class="stat-item-row">
                        <div class="stat-icon bg-blue"><i class="fa-solid fa-users"></i></div>
                        <div class="stat-data">
                            <h3><?= number_format($totalYouth) ?>+</h3>
                            <p>Youth Members Connected</p>
                        </div>
                    </div>
                    <div class="stat-item-row">
                        <div class="stat-icon bg-yellow"><i class="fa-solid fa-trophy"></i></div>
                        <div class="stat-data">
                            <h3><?= number_format($totalEvents) ?>+</h3>
                            <p>Barangay Community Events</p>
                        </div>
                    </div>
                    <div class="stat-item-row">
                        <div class="stat-icon bg-orange"><i class="fa-solid fa-bullhorn"></i></div>
                        <div class="stat-data">
                            <h3>100%</h3>
                            <p>Youth-Led Initiatives</p>
                        </div>
                    </div>
                </div>

                <div class="sidebar-card">
                    <h2>My Activities</h2>
                    <div class="activity-row-link" onclick="window.location.href='events.php?tab=joined'">
                        <div class="act-label"><span><?= $registeredEventsCount ?></span> Registered Events</div>
                        <i class="fa-solid fa-chevron-right"></i>
                    </div>
                    <div class="activity-row-link" onclick="window.location.href='events.php?tab=upcoming'">
                        <div class="act-label"><span><?= $upcomingEventsCount ?></span> Upcoming Events</div>
                        <i class="fa-solid fa-chevron-right"></i>
                    </div>
                    <div class="activity-row-link" onclick="window.location.href='events.php?tab=completed'">
                        <div class="act-label"><span><?= $completedEventsCount ?></span> Completed Events</div>
                        <i class="fa-solid fa-chevron-right"></i>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <nav class="user-bottom-nav">
        <a href="home.php" class="nav-item active">
            <i class="fa-solid fa-house"></i>
            <span>Home</span>
        </a>
        <a href="events.php" class="nav-item">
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

    <script>
    document.addEventListener('click', function (e) {
        const calLink = e.target.closest('.js-home-gcal-link');
        if (!calLink) return;

        const evId = calLink.getAttribute('data-event-id');
        const label = calLink.querySelector('.js-home-gcal-label');
        const icon = calLink.querySelector('i');

        if (label) {
            label.textContent = 'Added (Add Again)';
        }
        calLink.classList.remove('is-confirmed', 'is-secondary');
        calLink.classList.add('is-added');
        if (icon) {
            icon.classList.remove('fa-calendar-plus');
            icon.classList.add('fa-calendar-check');
        }

        if (evId) {
            const payload = new URLSearchParams();
            payload.append('action', 'mark_calendar_added');
            payload.append('event_id', evId);

            fetch('home.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: payload.toString(),
                keepalive: true
            }).catch(function () {});
        }
    });
    </script>
</body>
</html>