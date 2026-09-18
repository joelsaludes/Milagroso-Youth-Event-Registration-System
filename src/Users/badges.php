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

$unreadNotifCount = 0;
$notifStmt = $conn->prepare("SELECT COUNT(*) AS unread FROM notification_recipients WHERE user_id = ? AND is_read = 0");
$notifStmt->bind_param("i", $userId);
$notifStmt->execute();
if ($notifRow = $notifStmt->get_result()->fetch_assoc()) {
    $unreadNotifCount = (int) $notifRow['unread'];
}
$notifStmt->close();

$attCountStmt = $conn->prepare("SELECT COUNT(DISTINCT event_id) AS cnt FROM attendance WHERE user_id = ? AND attendance_status = 'Present'");
$attCountStmt->bind_param("i", $userId);
$attCountStmt->execute();
$attendedTotal = (int)($attCountStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
$attCountStmt->close();

$allBadgesQuery = "
    SELECT b.*, 
    (SELECT ub.earned_at FROM user_badges ub WHERE ub.badge_id = b.badge_id AND ub.user_id = ?) AS earned_at
    FROM badges b
";
$abStmt = $conn->prepare($allBadgesQuery);
$abStmt->bind_param("i", $userId);
$abStmt->execute();
$allBadgesRes = $abStmt->get_result();

$earnedList = [];
$lockedList = [];

while ($row = $allBadgesRes->fetch_assoc()) {
    if (!empty($row['earned_at'])) {
        $earnedList[] = $row;
    } else {
        if ($row['badge_code'] === 'active_youth') {
            $rem = max(0, 3 - $attendedTotal);
            $row['lock_note'] = "Attend {$rem} more event(s)";
        } elseif ($row['badge_code'] === 'community_supporter') {
            $rem = max(0, 5 - $attendedTotal);
            $row['lock_note'] = "Attend {$rem} more event(s)";
        } elseif ($row['badge_code'] === 'youth_champion') {
            $rem = max(0, 10 - $attendedTotal);
            $row['lock_note'] = "Attend {$rem} more event(s)";
        } else {
            $row['lock_note'] = $row['description'];
        }
        $lockedList[] = $row;
    }
}
$abStmt->close();

$certQuery = $conn->prepare("
    SELECT pc.*, e.event_title, e.event_date, e.location, c.category_name 
    FROM participant_certificates pc 
    JOIN events e ON pc.event_id = e.event_id 
    LEFT JOIN event_categories c ON e.category_id = c.category_id
    WHERE pc.user_id = ?
");
$certQuery->bind_param("i", $userId);
$certQuery->execute();
$certificatesRes = $certQuery->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Badges & Certificates | <?= setting_html('system_name') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (!empty($favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="../../CSS/Users/home.css">
    <link rel="stylesheet" href="../../CSS/Users/badges.css">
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

    <main class="main-badges-container" style="padding-bottom: 100px; max-width: 1200px; margin: 0 auto; padding-left: 20px; padding-right: 20px;">
        <div class="badges-page-header">
            <h1><i class="fa-solid fa-medal" style="color: #f25c43;"></i> Badges & Certificates</h1>
            <p>Track your milestones, participation streaks, and unlocked community awards.</p>
        </div>

        <div class="badge-section-wrapper">
            <h2>Earned Badges (<?= count($earnedList) ?>)</h2>
            <div class="badges-grid-layout">
                <?php if (!empty($earnedList)): ?>
                    <?php foreach ($earnedList as $eb): ?>
                        <div class="badge-card-item earned">
                            <span class="badge-card-emoji"><?= htmlspecialchars($eb['icon_emoji']) ?></span>
                            <div class="badge-card-content">
                                <h3><?= htmlspecialchars($eb['badge_name']) ?></h3>
                                <p><?= htmlspecialchars($eb['description']) ?></p>
                                <span class="earned-date">Unlocked on: <?= date('M d, Y', strtotime($eb['earned_at'])) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-badges-card">
                        <p>No badges earned yet. Mark your attendance at community events to start unlocking rewards!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="badge-section-wrapper" style="margin-top: 2.5rem;">
            <h2>Locked Badges</h2>
            <div class="badges-grid-layout">
                <?php foreach ($lockedList as $lb): ?>
                    <div class="badge-card-item locked">
                        <span class="badge-card-emoji">🔒</span>
                        <div class="badge-card-content">
                            <h3><?= htmlspecialchars($lb['badge_name']) ?></h3>
                            <p><?= htmlspecialchars($lb['lock_note']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="badge-section-wrapper" style="margin-top: 2.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h2 style="margin: 0;"><i class="fa-solid fa-certificate" style="color: #0284c7;"></i> My Official Event Certificates</h2>
                <span style="background: #f0f9ff; color: #0284c7; padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 700;"><?= $certificatesRes->num_rows ?> Certificate(s)</span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; margin-top: 1rem;">
                <?php if ($certificatesRes->num_rows > 0): ?>
                    <?php while ($c = $certificatesRes->fetch_assoc()): ?>
                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02); transition: all 0.2s ease;">
                            <div style="height: 120px; background: #f8fafc; position: relative; overflow: hidden; border-bottom: 1px solid #e2e8f0;">
                                <iframe src="../../<?= htmlspecialchars($c['certificate_pdf']) ?>#toolbar=0&view=FitH" width="100%" height="200px" style="border: none; pointer-events: none; transform: scale(0.45); transform-origin: top left; width: 222%; height: 266%;"></iframe>
                                <div style="position: absolute; top: 8px; right: 8px; background: rgba(15, 23, 42, 0.8); color: #fff; padding: 2px 8px; border-radius: 20px; font-size: 0.68rem; font-weight: 700; backdrop-filter: blur(4px);">
                                    <i class="fa-solid fa-file-pdf" style="color: #ef4444;"></i> PDF
                                </div>
                            </div>
                            <div style="padding: 14px;">
                                <span style="background: #fff7ed; color: #c2410c; padding: 2px 6px; border-radius: 4px; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; display: inline-block; margin-bottom: 4px;"><?= htmlspecialchars($c['category_name'] ?? 'General Event') ?></span>
                                <h4 style="margin: 0 0 4px 0; font-size: 0.95rem; color: #0f172a; font-weight: 800; line-height: 1.25;"><?= htmlspecialchars($c['event_title']) ?></h4>
                                <p style="margin: 0 0 12px 0; font-size: 0.78rem; color: #64748b; display: flex; align-items: center; gap: 6px;">
                                    <span><i class="fa-regular fa-calendar" style="color: #0284c7;"></i> <?= date('M d, Y', strtotime($c['event_date'])) ?></span>
                                </p>
                                <a href="../../<?= htmlspecialchars($c['certificate_pdf']) ?>" target="_blank" style="display: flex; align-items: center; justify-content: center; gap: 6px; text-align: center; background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #fff; padding: 8px 12px; border-radius: 8px; text-decoration: none; font-size: 0.82rem; font-weight: 700; box-shadow: 0 2px 6px rgba(2, 132, 199, 0.2); transition: all 0.2s;">
                                    <i class="fa-solid fa-eye"></i> View Certificate
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 30px; background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e1;">
                        <i class="fa-solid fa-award" style="font-size: 2rem; color: #94a3b8; margin-bottom: 8px;"></i>
                        <p style="color: #64748b; font-size: 0.9rem; font-style: italic; margin: 0;">No official participation certificates have been uploaded for you yet.</p>
                    </div>
                <?php endif; ?>
            </div>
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
        <a href="badges.php" class="nav-item active">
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