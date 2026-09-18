<?php
session_start();
require_once '../../Database/db_connection.php';
require_once '../system_settings.php';
require_once __DIR__ . '/../badge_helper.php';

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

$firstName = $_SESSION['first_name'] ?? 'Member';

function asset_path($path) {
    if (empty($path)) return '';
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return '../../' . ltrim($path, '/');
}

$systemLogo = asset_path(setting('system_logo'));
$favicon = asset_path(setting('favicon'));

$totalYouth = 0;
$totalEvents = 0;
$totalApprovedRegistrations = 0;

$res = $conn->query("SELECT COUNT(*) AS total FROM users WHERE account_status = 'Active'");
if ($row = $res->fetch_assoc()) $totalYouth = (int) $row['total'];

$res = $conn->query("SELECT COUNT(*) AS total FROM events WHERE is_published = 1");
if ($row = $res->fetch_assoc()) $totalEvents = (int) $row['total'];

$res = $conn->query("SELECT COUNT(*) AS total FROM event_applications WHERE application_status = 'Approved'");
if ($row = $res->fetch_assoc()) $totalApprovedRegistrations = (int) $row['total'];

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
    WHERE ea.user_id = ? AND e.event_status = 'Upcoming'
");
$stmt->bind_param("i", $userId);
$stmt->execute();
if ($row = $stmt->get_result()->fetch_assoc()) $upcomingEventsCount = (int) $row['total'];
$stmt->close();

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total FROM event_applications ea 
    JOIN events e ON ea.event_id = e.event_id 
    WHERE ea.user_id = ? AND e.event_status = 'Completed'
");
$stmt->bind_param("i", $userId);
$stmt->execute();
if ($row = $stmt->get_result()->fetch_assoc()) $completedEventsCount = (int) $row['total'];
$stmt->close();

$upcomingEvents = [];
$stmt = $conn->prepare("
    SELECT e.*, c.category_name,
    (SELECT COUNT(*) FROM event_applications ea WHERE ea.event_id = e.event_id AND ea.application_status = 'Approved') AS approved_count
    FROM events e
    LEFT JOIN event_categories c ON c.category_id = e.category_id
    WHERE e.is_published = 1 AND e.event_status = 'Upcoming' AND e.event_date >= CURDATE()
    ORDER BY e.event_date ASC LIMIT 4
");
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
                <h2>Hello, <?= htmlspecialchars($firstName) ?>! 👋</h2>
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
                                    <span class="category-pill"><?= htmlspecialchars($ev['category_name'] ?? 'Activity') ?></span>
                                    <h3><?= htmlspecialchars($ev['event_title']) ?></h3>
                                    <p><?= htmlspecialchars($ev['short_description'] ?? $ev['event_description']) ?></p>
                                    <div class="event-meta-info">
                                        <span><i class="fa-regular fa-calendar"></i> <?= date('F d, Y (D)', $dateObj) ?></span>
                                        <span><i class="fa-regular fa-clock"></i> <?= date('g:i A', strtotime($ev['start_time'])) ?></span>
                                        <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($ev['location']) ?></span>
                                    </div>
                                </div>
                                <div class="event-row-action">
                                    <a href="event-details.php?id=<?= (int)$ev['event_id'] ?>" class="btn-view-details">View Details</a>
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
                                    <h4><?= htmlspecialchars($notif['title']) ?></h4>
                                    <p><?= htmlspecialchars($notif['message']) ?></p>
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
                                    <span class="achievement-emoji"><?= htmlspecialchars($pb['icon_emoji']) ?></span>
                                    <span class="achievement-name"><?= htmlspecialchars($pb['badge_name']) ?></span>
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
</body>
</html>