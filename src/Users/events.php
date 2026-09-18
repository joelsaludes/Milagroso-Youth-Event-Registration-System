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

$activeTab = $_GET['tab'] ?? 'all';
$selectedCategory = $_GET['category'] ?? 'all';
$searchQuery = trim($_GET['search'] ?? '');
$sortOrder = $_GET['sort'] ?? 'newest';

function asset_path($path) {
    if (empty($path)) return '';
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return '../../' . ltrim($path, '/');
}

$systemLogo = asset_path(setting('system_logo'));
$favicon = asset_path(setting('favicon'));

$categories = [];
$catRes = $conn->query("SELECT * FROM event_categories WHERE is_active = 1");
while ($row = $catRes->fetch_assoc()) {
    $categories[] = $row;
}

$events = [];
$sql = "
    SELECT e.*, c.category_name,
    (SELECT COUNT(*) FROM event_applications ea WHERE ea.event_id = e.event_id AND ea.application_status = 'Approved') AS approved_count
    FROM events e
    LEFT JOIN event_categories c ON c.category_id = e.category_id
    WHERE e.is_published = 1
";

$params = [];
$types = "";

if ($selectedCategory !== 'all' && is_numeric($selectedCategory)) {
    $sql .= " AND e.category_id = ?";
    $params[] = (int)$selectedCategory;
    $types .= "i";
}

if (!empty($searchQuery)) {
    $sql .= " AND (e.event_title LIKE ? OR e.event_description LIKE ? OR e.location LIKE ?)";
    $likeQuery = "%" . $searchQuery . "%";
    $params[] = $likeQuery;
    $params[] = $likeQuery;
    $params[] = $likeQuery;
    $types .= "sss";
}

if ($sortOrder === 'oldest') {
    $sql .= " ORDER BY e.event_date ASC, e.start_time ASC";
} else {
    $sql .= " ORDER BY e.event_date DESC, e.start_time DESC";
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $events[] = $row;
}
$stmt->close();

$joinedEvents = [];
$joinedStmt = $conn->prepare("
    SELECT e.*, c.category_name, ea.application_status, ea.applied_at
    FROM event_applications ea
    JOIN events e ON e.event_id = ea.event_id
    LEFT JOIN event_categories c ON c.category_id = e.category_id
    WHERE ea.user_id = ?
    ORDER BY ea.applied_at DESC
");
$joinedStmt->bind_param("i", $userId);
$joinedStmt->execute();
$joinedRes = $joinedStmt->get_result();
while ($row = $joinedRes->fetch_assoc()) {
    $joinedEvents[] = $row;
}
$joinedStmt->close();

$unreadNotifCount = 0;
$notifStmt = $conn->prepare("SELECT COUNT(*) AS unread FROM notification_recipients WHERE user_id = ? AND is_read = 0");
$notifStmt->bind_param("i", $userId);
$notifStmt->execute();
if ($notifRow = $notifStmt->get_result()->fetch_assoc()) {
    $unreadNotifCount = (int) $notifRow['unread'];
}
$notifStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events | <?= setting_html('system_name') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (!empty($favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="../../CSS/Users/events.css">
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

    <main class="main-events-container">
        <div class="events-page-header">
            <h1>Events</h1>
            <p>Discover exciting events and join to get involved!</p>
        </div>

        <div class="events-main-tabs-row">
            <button type="button" class="tab-btn <?= $activeTab === 'all' ? 'active' : '' ?>" onclick="switchTab('all')">
                <i class="fa-solid fa-calendar-days"></i> All Events
            </button>
            <button type="button" class="tab-btn <?= $activeTab === 'joined' ? 'active' : '' ?>" onclick="switchTab('joined')">
                <i class="fa-solid fa-user-check"></i> My Joined Events
            </button>
        </div>

        <div id="section-all-events" class="tab-content-section" style="display: <?= $activeTab === 'all' ? 'block' : 'none' ?>;">
            <form action="events.php" method="GET" class="filter-search-bar-form">
                <input type="hidden" name="tab" value="all">
                <div class="search-input-wrapper">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="search" placeholder="Search events..." value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
                
                <div class="filter-dropdown-wrapper">
                    <select name="category" onchange="this.form.submit()">
                        <option value="all">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['category_id'] ?>" <?= $selectedCategory == $cat['category_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-dropdown-wrapper">
                    <select name="sort" onchange="this.form.submit()">
                        <option value="newest" <?= $sortOrder === 'newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="oldest" <?= $sortOrder === 'oldest' ? 'selected' : '' ?>>Oldest</option>
                    </select>
                </div>
            </form>

            <div class="events-directory-grid">
                <?php if (!empty($events)): ?>
                    <?php foreach ($events as $ev): ?>
                        <?php 
                            $evImg = asset_path($ev['event_image']);
                            $approved = (int)$ev['approved_count'];
                            $max = (int)$ev['maximum_participants'];
                        ?>
                        <div class="event-directory-card" onclick="window.location.href='event-details.php?id=<?= (int)$ev['event_id'] ?>'">
                            <div class="card-img-wrapper">
                                <?php if (!empty($evImg)): ?>
                                    <img src="<?= htmlspecialchars($evImg, ENT_QUOTES, 'UTF-8') ?>" alt="Event">
                                <?php endif; ?>
                                <span class="badge-status <?= strtolower($ev['registration_status']) ?>">
                                    <?= htmlspecialchars($ev['registration_status']) ?>
                                </span>
                            </div>
                            <div class="card-body-content">
                                <h3><?= htmlspecialchars($ev['event_title']) ?></h3>
                                <p><?= htmlspecialchars($ev['short_description'] ?? $ev['event_description']) ?></p>
                                <div class="card-meta-list">
                                    <span><i class="fa-regular fa-calendar"></i> <?= date('F d, Y (D)', strtotime($ev['event_date'])) ?></span>
                                    <span><i class="fa-regular fa-clock"></i> <?= date('g:i A', strtotime($ev['start_time'])) ?></span>
                                    <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($ev['location']) ?></span>
                                </div>
                                <div class="card-footer-slots">
                                    <span><?= number_format($approved) ?> / <?= number_format($max) ?> slots filled</span>
                                    <div class="progress-bar-track">
                                        <div class="progress-bar-fill" style="width: <?= min(100, ($max > 0 ? ($approved/$max)*100 : 0)) ?>%;"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-arrow-action">
                                <i class="fa-solid fa-chevron-right"></i>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state-card" style="grid-column: 1/-1;">
                        <i class="fa-regular fa-calendar-xmark"></i>
                        <h3>No Events Found</h3>
                        <p>No published events match your search or filter criteria.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="section-joined-events" class="tab-content-section" style="display: <?= $activeTab === 'joined' ? 'block' : 'none' ?>;">
            <div class="events-directory-grid">
                <?php if (!empty($joinedEvents)): ?>
                    <?php foreach ($joinedEvents as $jev): ?>
                        <?php 
                            $jevImg = asset_path($jev['event_image']);
                            $statusClass = strtolower($jev['application_status']);
                        ?>
                        <div class="event-directory-card" onclick="window.location.href='event-details.php?id=<?= (int)$jev['event_id'] ?>'">
                            <div class="card-img-wrapper">
                                <?php if (!empty($jevImg)): ?>
                                    <img src="<?= htmlspecialchars($jevImg, ENT_QUOTES, 'UTF-8') ?>" alt="Event">
                                <?php endif; ?>
                                <span class="badge-status <?= $statusClass ?>">
                                    <?= htmlspecialchars($jev['application_status']) ?>
                                </span>
                            </div>
                            <div class="card-body-content">
                                <h3><?= htmlspecialchars($jev['event_title']) ?></h3>
                                <p><?= htmlspecialchars($jev['short_description'] ?? $jev['event_description']) ?></p>
                                <div class="card-meta-list">
                                    <span><i class="fa-regular fa-calendar"></i> <?= date('F d, Y (D)', strtotime($jev['event_date'])) ?></span>
                                    <span><i class="fa-regular fa-clock"></i> <?= date('g:i A', strtotime($jev['start_time'])) ?></span>
                                    <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($jev['location']) ?></span>
                                </div>
                                <div class="card-footer-slots" style="margin-top: 10px;">
                                    <span style="font-weight: 700; color: var(--accent-orange);">
                                        <i class="fa-solid fa-circle-check"></i> Status: <?= htmlspecialchars($jev['application_status']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-arrow-action">
                                <i class="fa-solid fa-chevron-right"></i>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state-card" style="grid-column: 1/-1;">
                        <i class="fa-regular fa-folder-open"></i>
                        <h3>No Joined Events</h3>
                        <p>You haven't applied or registered for any events yet.</p>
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

    <script>
        function switchTab(tabName) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tabName);
            window.history.pushState({}, '', url);

            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            if (tabName === 'all') {
                document.querySelector('.events-main-tabs-row button:nth-child(1)').classList.add('active');
                document.getElementById('section-all-events').style.display = 'block';
                document.getElementById('section-joined-events').style.display = 'none';
            } else {
                document.querySelector('.events-main-tabs-row button:nth-child(2)').classList.add('active');
                document.getElementById('section-all-events').style.display = 'none';
                document.getElementById('section-joined-events').style.display = 'block';
            }
        }
    </script>
</body>
</html>