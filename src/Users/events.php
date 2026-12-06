<?php
session_start();
date_default_timezone_set('Asia/Manila');

require_once '../../Database/db_connection.php';
require_once '../system_settings.php';
require_once 'eval_middleware.php';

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

$rawTab = (isset($_GET['tab']) && is_string($_GET['tab'])) ? $_GET['tab'] : 'all';
$allowedTabs = ['all', 'joined'];
$activeTab = in_array($rawTab, $allowedTabs, true) ? $rawTab : 'all';

$selectedCategory = (isset($_GET['category']) && is_string($_GET['category'])) ? $_GET['category'] : 'all';
$selectedParticipation = (isset($_GET['participation']) && is_string($_GET['participation'])) ? $_GET['participation'] : 'all';
$selectedRegStatus = (isset($_GET['reg_status']) && is_string($_GET['reg_status'])) ? $_GET['reg_status'] : 'all';
$selectedEventStatus = (isset($_GET['event_status']) && is_string($_GET['event_status'])) ? $_GET['event_status'] : 'all';
$searchQuery = (isset($_GET['search']) && is_string($_GET['search'])) ? trim($_GET['search']) : '';
$sortOrder = (isset($_GET['sort']) && is_string($_GET['sort'])) ? $_GET['sort'] : 'newest';

$allowedParticipation = ['Individual', 'Team-Based', 'Hybrid'];
$allowedRegStatuses = ['Open', 'Not Yet Open', 'Full', 'Closed'];
$allowedEventStatuses = ['Upcoming', 'Ongoing', 'Completed', 'Cancelled'];
$allowedSorts = ['newest', 'event_date', 'oldest'];

if (!in_array($selectedParticipation, $allowedParticipation, true)) {
    $selectedParticipation = 'all';
}
if (!in_array($selectedRegStatus, $allowedRegStatuses, true)) {
    $selectedRegStatus = 'all';
}
if (!in_array($selectedEventStatus, $allowedEventStatuses, true)) {
    $selectedEventStatus = 'all';
}
if (!in_array($sortOrder, $allowedSorts, true)) {
    $sortOrder = 'newest';
}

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

function resolve_effective_registration_status(array $event, int $approvedCount, ?int $nowTs = null): string {
    $now = $nowTs ?? time();
    $regStatus = trim((string)($event['registration_status'] ?? 'Open'));
    $evStatus = trim((string)($event['event_status'] ?? 'Upcoming'));
    $maxParticipants = (int)($event['maximum_participants'] ?? 0);

    $regDeadlineRaw = trim((string)($event['registration_deadline'] ?? ''));
    $regDeadlineTs = $regDeadlineRaw !== '' ? strtotime($regDeadlineRaw) : false;
    $isDeadlinePassed = ($regDeadlineTs !== false && $now > $regDeadlineTs);

    $isEventUnavailable = in_array($evStatus, ['Cancelled', 'Completed'], true);
    $isRegistrationClosed = $isEventUnavailable
        || $isDeadlinePassed
        || in_array(strtolower($regStatus), ['closed', 'ended', 'expired'], true);

    if ($isRegistrationClosed) {
        return 'Closed';
    }

    if (strtolower($regStatus) === 'open' && $maxParticipants > 0 && $approvedCount >= $maxParticipants) {
        return 'Full';
    }

    return $regStatus !== '' ? $regStatus : 'Open';
}

$systemLogo = asset_path(setting('system_logo'));
$favicon = asset_path(setting('favicon'));

$categories = [];
$catRes = $conn->query("SELECT category_id, category_name FROM event_categories WHERE is_active = 1 ORDER BY category_name ASC");
if ($catRes) {
    while ($row = $catRes->fetch_assoc()) {
        $categories[] = $row;
    }
}

$userAppsByEvent = [];
$myAppStmt = $conn->prepare("SELECT event_id, application_status FROM event_applications WHERE user_id = ?");
if ($myAppStmt) {
    $myAppStmt->bind_param("i", $userId);
    $myAppStmt->execute();
    $myAppRes = $myAppStmt->get_result();
    while ($appRow = $myAppRes->fetch_assoc()) {
        $eid = (int)$appRow['event_id'];
        if (!isset($userAppsByEvent[$eid])) {
            $userAppsByEvent[$eid] = $appRow['application_status'];
        }
    }
    $myAppStmt->close();
}

$events = [];
$filterError = '';

$sql = "
    SELECT
        e.*,
        c.category_name,
        COUNT(CASE WHEN ea.application_status = 'Approved' THEN 1 END) AS approved_count,
        COUNT(CASE WHEN ea.application_status IN ('Pending', 'Approved') THEN 1 END) AS active_count
    FROM events e
    LEFT JOIN event_categories c ON c.category_id = e.category_id
    LEFT JOIN event_applications ea ON ea.event_id = e.event_id
    WHERE e.is_published = 1
";

$params = [];
$types = "";

if ($selectedCategory !== 'all' && ctype_digit($selectedCategory)) {
    $sql .= " AND e.category_id = ?";
    $params[] = (int)$selectedCategory;
    $types .= "i";
}

if ($selectedParticipation !== 'all') {
    $sql .= " AND e.participation_type = ?";
    $params[] = $selectedParticipation;
    $types .= "s";
}

if ($selectedEventStatus !== 'all') {
    $sql .= " AND e.event_status = ?";
    $params[] = $selectedEventStatus;
    $types .= "s";
}

if ($searchQuery !== '') {
    $sql .= " AND (e.event_title LIKE ? OR e.short_description LIKE ? OR e.event_description LIKE ? OR e.location LIKE ? OR c.category_name LIKE ?)";
    $likeQuery = "%" . $searchQuery . "%";
    $params[] = $likeQuery;
    $params[] = $likeQuery;
    $params[] = $likeQuery;
    $params[] = $likeQuery;
    $params[] = $likeQuery;
    $types .= "sssss";
}

$sql .= " GROUP BY e.event_id, c.category_name ";

if ($sortOrder === 'oldest') {
    $sql .= " ORDER BY e.event_id ASC";
} elseif ($sortOrder === 'event_date') {
    $sql .= " ORDER BY e.event_date ASC, e.start_time ASC, e.event_id DESC";
} else {
    $sql .= " ORDER BY e.event_id DESC";
}

$nowTs = time();
$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $rowApproved = (int)($row['approved_count'] ?? 0);
            $effectiveReg = resolve_effective_registration_status($row, $rowApproved, $nowTs);
            $row['effective_reg_status'] = $effectiveReg;

            if ($selectedRegStatus !== 'all' && strcasecmp($effectiveReg, $selectedRegStatus) !== 0) {
                continue;
            }
            $events[] = $row;
        }
    } else {
        $filterError = "Unable to load filtered events right now. Please try again.";
    }
    $stmt->close();
} else {
    $filterError = "Database query could not be prepared.";
}

$joinedEvents = [];
$joinedStmt = $conn->prepare("
    SELECT e.*, c.category_name, ea.application_status, ea.applied_at
    FROM event_applications ea
    JOIN events e ON e.event_id = ea.event_id
    LEFT JOIN event_categories c ON c.category_id = e.category_id
    WHERE ea.user_id = ?
    ORDER BY ea.applied_at DESC
");
if ($joinedStmt) {
    $joinedStmt->bind_param("i", $userId);
    $joinedStmt->execute();
    $joinedRes = $joinedStmt->get_result();
    while ($row = $joinedRes->fetch_assoc()) {
        $joinedEvents[] = $row;
    }
    $joinedStmt->close();
}

$unreadNotifCount = 0;
$notifStmt = $conn->prepare("SELECT COUNT(*) AS unread FROM notification_recipients WHERE user_id = ? AND is_read = 0");
if ($notifStmt) {
    $notifStmt->bind_param("i", $userId);
    $notifStmt->execute();
    if ($notifRow = $notifStmt->get_result()->fetch_assoc()) {
        $unreadNotifCount = (int) $notifRow['unread'];
    }
    $notifStmt->close();
}

$hasActiveFilters = (
    $searchQuery !== '' ||
    ($selectedCategory !== 'all' && ctype_digit($selectedCategory)) ||
    $selectedParticipation !== 'all' ||
    $selectedRegStatus !== 'all' ||
    $selectedEventStatus !== 'all' ||
    $sortOrder !== 'newest'
);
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
    <style>
        .clean-filter-bar {
            display: grid;
            grid-template-columns: minmax(220px, 1.8fr) repeat(3, minmax(150px, 1fr));
            gap: 12px;
            align-items: center;
        }
        .clean-filter-bar .search-input-wrapper,
        .clean-filter-bar .filter-dropdown-wrapper {
            width: 100%;
            min-width: 0;
        }
        .clean-filter-bar .filter-dropdown-wrapper select {
            width: 100%;
        }
        @media (max-width: 900px) {
            .clean-filter-bar {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .clean-filter-bar .search-input-wrapper {
                grid-column: 1 / -1;
            }
        }
        @media (max-width: 540px) {
            .clean-filter-bar {
                grid-template-columns: 1fr;
            }
        }
        .filter-meta-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin: 12px 0 18px;
            font-size: 0.86rem;
            color: #475569;
        }
        .reset-filters-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 8px;
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #c2410c;
            font-weight: 700;
            text-decoration: none;
            font-size: 0.82rem;
        }
        .reset-filters-link:hover {
            background: #ffedd5;
        }
        .card-decision-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .decision-pill {
            padding: 3px 8px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #334155;
        }
        .decision-pill.open-slot {
            background: #dcfce7;
            color: #15803d;
        }
        .decision-pill.applied {
            background: #ffedd5;
            color: #c2410c;
        }
        .decision-pill.cancelled-ev {
            background: #fee2e2;
            color: #b91c1c;
        }

        .card-img-wrapper .badge-status {
            opacity: 1 !important;
            visibility: visible !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            padding: 5px 11px !important;
            border-radius: 999px !important;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.25) !important;
            border: 1.5px solid rgba(255, 255, 255, 0.85) !important;
            z-index: 3 !important;
        }
        .card-img-wrapper .badge-status.open,
        .card-img-wrapper .badge-status.approved {
            background: #16a34a !important;
            background-color: #16a34a !important;
        }
        .card-img-wrapper .badge-status.not-yet-open {
            background: #0284c7 !important;
            background-color: #0284c7 !important;
            color: #ffffff !important;
        }
        .card-img-wrapper .badge-status.full,
        .card-img-wrapper .badge-status.pending {
            background: #d97706 !important;
            background-color: #d97706 !important;
            color: #ffffff !important;
        }
        .card-img-wrapper .badge-status.closed,
        .card-img-wrapper .badge-status.ended,
        .card-img-wrapper .badge-status.expired,
        .card-img-wrapper .badge-status.rejected,
        .card-img-wrapper .badge-status.cancelled {
            background: #dc2626 !important;
            background-color: #dc2626 !important;
            color: #ffffff !important;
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

    <main class="main-events-container">
        <div class="events-page-header">
            <h1>Events</h1>
            <p>Discover youth programs, check open slots and schedules, and join events that fit you.</p>
        </div>

        <div class="events-main-tabs-row">
            <button type="button" class="tab-btn <?= $activeTab === 'all' ? 'active' : '' ?>" onclick="switchTab('all')">
                <i class="fa-solid fa-calendar-days"></i> All Events (<?= count($events) ?>)
            </button>
            <button type="button" class="tab-btn <?= $activeTab === 'joined' ? 'active' : '' ?>" onclick="switchTab('joined')">
                <i class="fa-solid fa-user-check"></i> My Joined Events (<?= count($joinedEvents) ?>)
            </button>
        </div>

        <div id="section-all-events" class="tab-content-section" style="display: <?= $activeTab === 'all' ? 'block' : 'none' ?>;">
            <form action="events.php" method="GET" class="filter-search-bar-form clean-filter-bar" id="eventFilterForm">
                <input type="hidden" name="tab" value="all">
                <div class="search-input-wrapper">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="search" placeholder="Search title, venue, category..." value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="filter-dropdown-wrapper">
                    <select name="category" aria-label="Filter by category" onchange="this.form.submit()">
                        <option value="all">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['category_id'] ?>" <?= $selectedCategory === (string)$cat['category_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-dropdown-wrapper">
                    <select name="reg_status" aria-label="Filter by registration status" onchange="this.form.submit()">
                        <option value="all">All Registration</option>
                        <?php foreach ($allowedRegStatuses as $rs): ?>
                            <option value="<?= $rs ?>" <?= $selectedRegStatus === $rs ? 'selected' : '' ?>><?= $rs ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-dropdown-wrapper">
                    <select name="sort" aria-label="Sort events" onchange="this.form.submit()">
                        <option value="newest" <?= $sortOrder === 'newest' ? 'selected' : '' ?>>Newest Events</option>
                        <option value="event_date" <?= $sortOrder === 'event_date' ? 'selected' : '' ?>>Upcoming Date</option>
                        <option value="oldest" <?= $sortOrder === 'oldest' ? 'selected' : '' ?>>Oldest Events</option>
                    </select>
                </div>
            </form>

            <div class="filter-meta-bar">
                <span>Showing <strong><?= count($events) ?></strong> matching published event(s).</span>
                <?php if ($hasActiveFilters): ?>
                    <a href="events.php?tab=all" class="reset-filters-link">
                        <i class="fa-solid fa-rotate-left"></i> Reset Filters
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!empty($filterError)): ?>
                <div class="empty-state-card" style="grid-column: 1/-1; margin-bottom: 16px;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <h3>Filter Error</h3>
                    <p><?= htmlspecialchars($filterError, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php endif; ?>

            <div class="events-directory-grid">
                <?php if (!empty($events)): ?>
                    <?php foreach ($events as $ev): ?>
                        <?php
                            $eid = (int)$ev['event_id'];
                            $evImg = asset_path($ev['event_image'] ?? '');
                            $approved = (int)($ev['approved_count'] ?? 0);
                            $activeCount = (int)($ev['active_count'] ?? 0);
                            $max = (int)($ev['maximum_participants'] ?? 0);
                            $remainingSlots = max(0, $max - $activeCount);
                            $participationType = $ev['participation_type'] ?? 'Individual';
                            $regStatus = (string)($ev['effective_reg_status'] ?? ($ev['registration_status'] ?? 'Open'));
                            $evStatus = $ev['event_status'] ?? 'Upcoming';
                            $userAppStatus = $userAppsByEvent[$eid] ?? null;
                            $descText = trim((string)($ev['short_description'] ?? '')) !== ''
                                ? (string)$ev['short_description']
                                : (string)($ev['event_description'] ?? '');
                        ?>
                        <div class="event-directory-card" onclick="window.location.href='event-details.php?id=<?= $eid ?>'">
                            <div class="card-img-wrapper">
                                <?php if (!empty($evImg)): ?>
                                    <img src="<?= htmlspecialchars($evImg, ENT_QUOTES, 'UTF-8') ?>" alt="Event">
                                <?php endif; ?>
                                <span class="badge-status <?= slugStatusClass($regStatus) ?>">
                                    <?= htmlspecialchars($regStatus, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                            <div class="card-body-content">
                                <h3><?= htmlspecialchars($ev['event_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p><?= htmlspecialchars($descText, ENT_QUOTES, 'UTF-8') ?></p>
                                <div class="card-meta-list">
                                    <span><i class="fa-regular fa-calendar"></i> <?= date('F d, Y (D)', strtotime($ev['event_date'])) ?></span>
                                    <span><i class="fa-regular fa-clock"></i> <?= date('g:i A', strtotime($ev['start_time'])) ?></span>
                                    <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($ev['location'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><i class="fa-solid fa-users"></i> <?= htmlspecialchars($participationType, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="card-decision-pills">
                                    <span class="decision-pill <?= $evStatus === 'Cancelled' ? 'cancelled-ev' : '' ?>">
                                        Event: <?= htmlspecialchars($evStatus, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if ($regStatus === 'Open' && $evStatus !== 'Cancelled' && $evStatus !== 'Completed'): ?>
                                        <span class="decision-pill open-slot">
                                            <?= $max > 0 ? "{$remainingSlots} slot(s) left" : "Open" ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($userAppStatus !== null): ?>
                                        <span class="decision-pill applied">
                                            Joined (<?= htmlspecialchars($userAppStatus, ENT_QUOTES, 'UTF-8') ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer-slots">
                                    <span><?= number_format($approved) ?> approved / <?= number_format($max) ?> max slots</span>
                                    <div class="progress-bar-track">
                                        <div class="progress-bar-fill" style="width: <?= min(100, ($max > 0 ? ($approved / $max) * 100 : 0)) ?>%;"></div>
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
                        <p>No published events match your current search or filter criteria.</p>
                        <?php if ($hasActiveFilters): ?>
                            <a href="events.php?tab=all" class="reset-filters-link" style="margin-top: 10px;">
                                <i class="fa-solid fa-rotate-left"></i> Clear All Filters
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="section-joined-events" class="tab-content-section" style="display: <?= $activeTab === 'joined' ? 'block' : 'none' ?>;">
            <div class="events-directory-grid">
                <?php if (!empty($joinedEvents)): ?>
                    <?php foreach ($joinedEvents as $jev): ?>
                        <?php
                            $jevImg = asset_path($jev['event_image'] ?? '');
                            $statusClass = slugStatusClass($jev['application_status'] ?? 'pending');
                            $jevParticipation = $jev['participation_type'] ?? 'Individual';
                            $jevDesc = trim((string)($jev['short_description'] ?? '')) !== ''
                                ? (string)$jev['short_description']
                                : (string)($jev['event_description'] ?? '');
                        ?>
                        <div class="event-directory-card" onclick="window.location.href='event-details.php?id=<?= (int)$jev['event_id'] ?>'">
                            <div class="card-img-wrapper">
                                <?php if (!empty($jevImg)): ?>
                                    <img src="<?= htmlspecialchars($jevImg, ENT_QUOTES, 'UTF-8') ?>" alt="Event">
                                <?php endif; ?>
                                <span class="badge-status <?= $statusClass ?>">
                                    <?= htmlspecialchars($jev['application_status'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                            <div class="card-body-content">
                                <h3><?= htmlspecialchars($jev['event_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p><?= htmlspecialchars($jevDesc, ENT_QUOTES, 'UTF-8') ?></p>
                                <div class="card-meta-list">
                                    <span><i class="fa-regular fa-calendar"></i> <?= date('F d, Y (D)', strtotime($jev['event_date'])) ?></span>
                                    <span><i class="fa-regular fa-clock"></i> <?= date('g:i A', strtotime($jev['start_time'])) ?></span>
                                    <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($jev['location'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><i class="fa-solid fa-users"></i> <?= htmlspecialchars($jevParticipation, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="card-footer-slots" style="margin-top: 10px;">
                                    <span style="font-weight: 700; color: var(--accent-orange);">
                                        <i class="fa-solid fa-circle-check"></i> Application: <?= htmlspecialchars($jev['application_status'], ENT_QUOTES, 'UTF-8') ?> &bull; Event: <?= htmlspecialchars($jev['event_status'] ?? 'Upcoming', ENT_QUOTES, 'UTF-8') ?>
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
        function applyTabVisibility(tabName) {
            const isAll = tabName !== 'joined';
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            const buttons = document.querySelectorAll('.events-main-tabs-row .tab-btn');
            if (buttons.length >= 2) {
                buttons[isAll ? 0 : 1].classList.add('active');
            }
            const allSec = document.getElementById('section-all-events');
            const joinedSec = document.getElementById('section-joined-events');
            if (allSec) allSec.style.display = isAll ? 'block' : 'none';
            if (joinedSec) joinedSec.style.display = isAll ? 'none' : 'block';
        }

        function switchTab(tabName) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tabName);
            window.history.pushState({ tab: tabName }, '', url);
            applyTabVisibility(tabName);
        }

        window.addEventListener('popstate', function () {
            const params = new URLSearchParams(window.location.search);
            applyTabVisibility(params.get('tab') || 'all');
        });
    </script>
</body>
</html>