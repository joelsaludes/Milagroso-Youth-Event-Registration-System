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

$filter = $_GET['filter'] ?? 'all';

function asset_path($path) {
    if (empty($path)) return '';
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return '../../' . ltrim($path, '/');
}

$systemLogo = asset_path(setting('system_logo'));
$favicon = asset_path(setting('favicon'));

if (isset($_GET['mark_read']) && $_GET['mark_read'] === 'all') {
    $upStmt = $conn->prepare("UPDATE notification_recipients SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0");
    $upStmt->bind_param("i", $userId);
    $upStmt->execute();
    $upStmt->close();
    header("Location: notifications.php");
    exit();
}

$sql = "
    SELECT n.*, nr.is_read, nr.recipient_id 
    FROM notifications n
    JOIN notification_recipients nr ON nr.notification_id = n.notification_id
    WHERE nr.user_id = ?
";

if ($filter === 'updates') {
    $sql .= " AND (n.notification_type IN ('Event Updated', 'Announcement', 'Team Updated', 'certificate'))";
} elseif ($filter === 'events') {
    $sql .= " AND n.notification_type IN ('New Event', 'Application Submitted', 'Application Approved', 'Application Declined', 'Application Cancelled')";
} elseif ($filter === 'reminders') {
    $sql .= " AND n.notification_type = 'Event Reminder'";
} elseif ($filter === 'system') {
    $sql .= " AND n.notification_type = 'General'";
}

$sql .= " ORDER BY n.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
$notifications = [];
while ($row = $res->fetch_assoc()) {
    $notifications[] = $row;
}
$stmt->close();

$counts = [
    'all' => 0,
    'updates' => 0,
    'events' => 0,
    'reminders' => 0,
    'system' => 0
];

$cStmt = $conn->prepare("
    SELECT n.notification_type, COUNT(*) as cnt, nr.is_read
    FROM notifications n
    JOIN notification_recipients nr ON nr.notification_id = n.notification_id
    WHERE nr.user_id = ?
    GROUP BY n.notification_type, nr.is_read
");
$cStmt->bind_param("i", $userId);
$cStmt->execute();
$cRes = $cStmt->get_result();
$unreadNotifCount = 0;
while ($crow = $cRes->fetch_assoc()) {
    if ((int)$crow['is_read'] === 0) {
        $unreadNotifCount += (int)$crow['cnt'];
        $counts['all'] += (int)$crow['cnt'];
        
        $type = $crow['notification_type'];
        if (in_array($type, ['Event Updated', 'Announcement', 'Team Updated', 'certificate'])) $counts['updates'] += (int)$crow['cnt'];
        elseif (in_array($type, ['New Event', 'Application Submitted', 'Application Approved', 'Application Declined', 'Application Cancelled'])) $counts['events'] += (int)$crow['cnt'];
        elseif ($type === 'Event Reminder') $counts['reminders'] += (int)$crow['cnt'];
        elseif ($type === 'General') $counts['system'] += (int)$crow['cnt'];
    }
}
$cStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | <?= setting_html('system_name') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (!empty($favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="../../CSS/Users/notifications.css">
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

    <main class="main-notif-container">
        <div class="notif-page-header-row">
            <div>
                <h1>Notifications</h1>
                <p>Stay updated with your events and important announcements.</p>
            </div>
            <a href="notifications.php?mark_read=all" class="btn-mark-all-read">
                <i class="fa-solid fa-check-double"></i> Mark all as read
            </a>
        </div>

        <div class="notif-category-filter-bar">
            <a href="notifications.php?filter=all" class="filter-chip <?= $filter === 'all' ? 'active' : '' ?>">
                <i class="fa-solid fa-bell"></i> All <span><?= $counts['all'] ?></span>
            </a>
            <a href="notifications.php?filter=updates" class="filter-chip <?= $filter === 'updates' ? 'active' : '' ?>">
                <i class="fa-solid fa-bullhorn"></i> Updates <span><?= $counts['updates'] ?></span>
            </a>
            <a href="notifications.php?filter=events" class="filter-chip <?= $filter === 'events' ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-days"></i> Events <span><?= $counts['events'] ?></span>
            </a>
            <a href="notifications.php?filter=reminders" class="filter-chip <?= $filter === 'reminders' ? 'active' : '' ?>">
                <i class="fa-regular fa-clock"></i> Reminders <span><?= $counts['reminders'] ?></span>
            </a>
            <a href="notifications.php?filter=system" class="filter-chip <?= $filter === 'system' ? 'active' : '' ?>">
                <i class="fa-solid fa-gear"></i> System <span><?= $counts['system'] ?></span>
            </a>
        </div>

        <div class="notifications-list-wrapper">
            <?php if (!empty($notifications)): ?>
                <?php foreach ($notifications as $n): ?>
                    <?php 
                        $isUnread = ((int)$n['is_read'] === 0);
                        $type = $n['notification_type'];
                        $badgeLabel = 'General';
                        
                        $targetLink = 'javascript:void(0);';
                        if ($type === 'certificate') {
                            $badgeLabel = 'Certificate';
                            $targetLink = 'badges.php';
                        } elseif (in_array($type, ['New Event', 'Application Submitted', 'Application Approved', 'Application Declined'])) {
                            $badgeLabel = 'Event';
                            $targetLink = 'events.php';
                        } elseif (in_array($type, ['Event Updated', 'Announcement', 'Team Updated'])) {
                            $badgeLabel = 'Updates';
                        } elseif ($type === 'Event Reminder') {
                            $badgeLabel = 'Reminder';
                            $targetLink = 'events.php';
                        } elseif ($type === 'General') {
                            $badgeLabel = 'System';
                        }
                    ?>
                    <a href="<?= $targetLink ?>" class="notification-item-card <?= $isUnread ? 'unread' : '' ?>" style="text-decoration: none; color: inherit; display: flex; align-items: flex-start; position: relative;">
                        <?php if ($isUnread): ?>
                            <span class="unread-dot"></span>
                        <?php endif; ?>
                        
                        <div class="notif-type-icon-box" style="background: <?= $type === 'certificate' ? '#e0f2fe' : '#f1f5f9' ?>; color: <?= $type === 'certificate' ? '#0284c7' : '#64748b' ?>;">
                            <?php if ($type === 'certificate'): ?>
                                <i class="fa-solid fa-certificate"></i>
                            <?php else: ?>
                                <i class="fa-solid fa-bell"></i>
                            <?php endif; ?>
                        </div>

                        <div class="notif-content-box">
                            <h3><?= htmlspecialchars($n['title']) ?></h3>
                            <p><?= htmlspecialchars($n['message']) ?></p>
                            <span class="notif-timestamp"><?= date('F d, Y g:i A', strtotime($n['created_at'])) ?></span>
                        </div>

                        <div class="notif-badge-tag <?= strtolower($badgeLabel) ?>">
                            <?= $badgeLabel ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state-card">
                    <i class="fa-regular fa-bell-slash"></i>
                    <h3>No Notifications</h3>
                    <p>You have no notifications in this category at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <nav class="user-bottom-nav">
        <a href="home.php" class="nav-item">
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
        <a href="notifications.php" class="nav-item active">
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