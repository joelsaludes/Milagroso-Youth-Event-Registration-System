<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../Users/login.php");
    exit();
}

require_once '../../Database/db_connection.php';
require_once '../system_settings.php';

function setting_asset($path, $default = '')
{
    if (empty($path)) {
        $path = $default;
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return '../../' . ltrim($path, '/');
}

function tableExistsInCurrentDb(mysqli $conn, string $tableName): bool
{
    try {
        $stmt = $conn->prepare(
            "SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1"
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("s", $tableName);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = ($res && $res->num_rows > 0);
        $stmt->close();
        return $exists;
    } catch (Throwable $e) {
        return false;
    }
}

function tableHasColumn(mysqli $conn, string $tableName, string $columnName): bool
{
    if (!tableExistsInCurrentDb($conn, $tableName)) {
        return false;
    }
    try {
        $stmt = $conn->prepare(
            "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1"
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("ss", $tableName, $columnName);
        $stmt->execute();
        $res = $stmt->get_result();
        $hasCol = ($res && $res->num_rows > 0);
        $stmt->close();
        return $hasCol;
    } catch (Throwable $e) {
        return false;
    }
}

function getActionablePendingApplicationsCount(mysqli $conn): int
{
    try {
        if (tableExistsInCurrentDb($conn, 'event_applications')) {
            if (tableExistsInCurrentDb($conn, 'users') && tableExistsInCurrentDb($conn, 'events')) {
                $sql = "
                    SELECT COUNT(*) AS cnt
                    FROM event_applications ea
                    INNER JOIN users u ON u.user_id = ea.user_id
                    INNER JOIN events e ON e.event_id = ea.event_id
                    WHERE ea.application_status = 'Pending'
                ";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->execute();
                    $row = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                    return (int)($row['cnt'] ?? 0);
                }
            }

            $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM event_applications WHERE application_status = 'Pending'");
            if ($stmt) {
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                return (int)($row['cnt'] ?? 0);
            }
        }
    } catch (Throwable $e) {
        return 0;
    }

    return 0;
}

function getActionablePendingResidencyCount(mysqli $conn): int
{
    try {
        if (tableHasColumn($conn, 'users', 'account_status')) {
            $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM users WHERE (account_status = 'Pending' OR account_status IS NULL OR account_status = '')");
            if ($stmt) {
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                return (int)($row['cnt'] ?? 0);
            }
        }
    } catch (Throwable $e) {
        return 0;
    }

    return 0;
}

function formatBadgeNumber(int $count): string
{
    return $count > 99 ? '99+' : (string)$count;
}

$systemLogo = setting_asset(setting('system_logo'), 'public/MYER_Logo.png');
$favicon = setting_asset(setting('favicon'), 'public/MYER_Logo.png');
$currentPage = basename($_SERVER['PHP_SELF']);

$header_admin_id = (int)($_SESSION['admin_id'] ?? 1);
$headerAdmin = null;
try {
    $adminStmt = $conn->prepare("SELECT first_name, last_name, position, profile_picture FROM admins WHERE admin_id = ? LIMIT 1");
    if ($adminStmt) {
        $adminStmt->bind_param("i", $header_admin_id);
        $adminStmt->execute();
        $headerAdmin = $adminStmt->get_result()->fetch_assoc();
        $adminStmt->close();
    }
} catch (Throwable $e) {
    $headerAdmin = null;
}

$h_fname = htmlspecialchars($headerAdmin['first_name'] ?? $_SESSION['first_name'] ?? 'System', ENT_QUOTES, 'UTF-8');
$h_lname = htmlspecialchars($headerAdmin['last_name'] ?? $_SESSION['last_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
$h_position = htmlspecialchars($headerAdmin['position'] ?? $_SESSION['position'] ?? 'Administrator', ENT_QUOTES, 'UTF-8');
$h_avatar = trim($headerAdmin['profile_picture'] ?? '');

$adminName = $h_fname . ' ' . $h_lname;

$normPos = trim($h_position);
$isSystemDev  = (strcasecmp($normPos, 'System Developer') === 0 || $header_admin_id === 1);
$isChairperson= (strcasecmp($normPos, 'SK Chairperson') === 0);
$isMasterAdmin= ($isSystemDev || $isChairperson);
$isKagawad    = (strcasecmp($normPos, 'SK Kagawad') === 0);
$isSecretary  = (strcasecmp($normPos, 'SK Secretary') === 0);
$isTreasurer  = (strcasecmp($normPos, 'SK Treasurer') === 0);

$canManageEvents      = ($isMasterAdmin || $isKagawad || $isTreasurer);
$canReviewApps        = ($isMasterAdmin || $isKagawad || $isSecretary);
$canReviewResidency   = ($isMasterAdmin || $isKagawad || $isSecretary);
$canManageYouth       = true;
$canManageBadges      = true;
$canViewReports       = true;
$canAccessBackup      = $isMasterAdmin;
$canAccessSettings    = $isMasterAdmin;

$pendingAppsCount = ($canReviewApps && isset($conn) && $conn instanceof mysqli)
    ? getActionablePendingApplicationsCount($conn)
    : 0;

$pendingResidencyCount = ($canReviewResidency && isset($conn) && $conn instanceof mysqli)
    ? getActionablePendingResidencyCount($conn)
    : 0;

$smartDecisionTotal = $pendingAppsCount + $pendingResidencyCount;

if ($pendingAppsCount > 0 && $pendingResidencyCount === 0) {
    $smartDecisionHref = 'applications_list.php';
} elseif ($pendingResidencyCount > 0 && $pendingAppsCount === 0) {
    $smartDecisionHref = 'residency_applications.php';
} else {
    $smartDecisionHref = 'applications_list.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') . ' | ' : '' ?><?= setting_html('system_short_name') ?> Admin</title>
    <link rel="icon" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>" type="image/png">
    
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../CSS/Admins/admin_header.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .admin-sidebar,
        .admin-sidebar a,
        .admin-sidebar button,
        .admin-sidebar span,
        .admin-sidebar i,
        .admin-topbar a,
        .admin-topbar button {
            outline: none !important;
            box-shadow: none;
        }
        .admin-sidebar a:focus,
        .admin-sidebar a:active,
        .admin-sidebar button:focus,
        .admin-sidebar button:active,
        .admin-sidebar span:focus,
        .admin-sidebar span:active {
            outline: none !important;
            border-color: transparent;
        }
        .admin-sidebar .sidebar-menu li a.active {
            box-shadow: 0 4px 12px rgba(242, 92, 67, 0.25);
        }
        .admin-sidebar,
        .admin-main-wrapper {
            transition: width 0.25s ease, margin-left 0.25s ease, transform 0.25s ease;
        }
        .sidebar-brand .brand-inner span,
        .admin-sidebar .sidebar-menu li a,
        .admin-sidebar .sidebar-menu li a span {
            transition: color 0.15s ease, background-color 0.15s ease, opacity 0.15s ease;
        }
        .admin-sidebar .sidebar-menu li a {
            display: flex !important;
            align-items: center !important;
        }
        .admin-sidebar .sidebar-menu li a i,
        .admin-sidebar .sidebar-menu li a .sidebar-nav-left,
        .admin-sidebar .sidebar-menu li a .sidebar-nav-left i {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            visibility: visible !important;
            opacity: 1 !important;
        }
        .admin-sidebar.collapsed .sidebar-menu li a {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            gap: 0 !important;
        }
        .admin-sidebar.collapsed .sidebar-menu li a .sidebar-nav-left {
            gap: 0 !important;
        }
        .admin-sidebar.collapsed .sidebar-menu li a > span:not(.sidebar-nav-left):not(.orange-count-badge),
        .admin-sidebar.collapsed .sidebar-menu li a .sidebar-nav-left > span:not(.orange-count-badge) {
            display: none !important;
        }
        .mobile-admin-toggle {
            display: none;
            background: #f1f5f9;
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--text-dark, #0f172a);
            font-size: 1.1rem;
            margin-right: 12px;
            flex-shrink: 0;
            transition: background 0.15s ease;
        }
        .mobile-admin-toggle:hover {
            background: #e2e8f0;
        }
        @media (max-width: 992px) {
            .mobile-admin-toggle {
                display: flex;
            }
        }
        .admin-sidebar .sidebar-menu li a.has-count-badge {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .sidebar-nav-left {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }
        .orange-count-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 22px;
            height: 22px;
            padding: 0 7px;
            border-radius: 999px;
            background-color: #f25c43;
            color: #ffffff;
            font-size: 0.75rem;
            font-weight: 800;
            line-height: 1;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(242, 92, 67, 0.35);
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .admin-sidebar .sidebar-menu li a.active .orange-count-badge {
            background-color: #ffffff;
            color: #f25c43;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.16);
        }
        .admin-sidebar.collapsed .sidebar-menu li a.has-count-badge .orange-count-badge {
            position: absolute;
            top: 4px;
            right: 6px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            font-size: 0.65rem;
        }
        .topbar-orange-alert {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 12px;
            border-radius: 10px;
            background-color: #fff7ed;
            border: 1px solid #fed7aa;
            color: #c2410c;
            font-size: 0.8rem;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }
        .topbar-orange-alert:hover {
            background-color: #ffedd5;
        }
        .topbar-orange-alert .orange-count-badge {
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            font-size: 0.72rem;
        }
    </style>
</head>
<body>

    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <div class="brand-inner">
                <img src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>" alt="System Logo">
                <span><?= setting_html('system_short_name') ?></span>
            </div>
            <button type="button" class="sidebar-toggle-btn" id="sidebarToggle" title="Toggle Sidebar">
                <i class="fa-solid fa-bars-staggered"></i>
            </button>
        </div>

        <ul class="sidebar-menu">
            <li class="menu-category">Overview</li>
            <li>
                <a href="dashboard.php" class="<?= ($currentPage === 'dashboard.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="menu-category">Management</li>
            <?php if ($canManageEvents): ?>
            <li>
                <a href="events_list.php" class="<?= (in_array($currentPage, ['events_list.php', 'create_event.php', 'edit_event.php', 'manage_event.php', 'manage_teams.php', 'attendance.php'])) ? 'active' : '' ?>">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Events</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if ($canReviewApps): ?>
            <li>
                <a href="applications_list.php" class="has-count-badge <?= (in_array($currentPage, ['applications_list.php', 'review_application.php'])) ? 'active' : '' ?>">
                    <span class="sidebar-nav-left">
                        <i class="fa-solid fa-file-signature"></i>
                        <span>Applications</span>
                    </span>
                    <?php if ($pendingAppsCount > 0): ?>
                        <span class="orange-count-badge" title="<?= $pendingAppsCount ?> pending application(s) waiting for decision">
                            <?= htmlspecialchars(formatBadgeNumber($pendingAppsCount), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if ($canReviewResidency): ?>
            <li>
                <a href="residency_applications.php" class="has-count-badge <?= ($currentPage === 'residency_applications.php') ? 'active' : '' ?>">
                    <span class="sidebar-nav-left">
                        <i class="fa-solid fa-user-check"></i>
                        <span>Residency Approvals</span>
                    </span>
                    <?php if ($pendingResidencyCount > 0): ?>
                        <span class="orange-count-badge" title="<?= $pendingResidencyCount ?> pending residency approval(s) waiting for decision">
                            <?= htmlspecialchars(formatBadgeNumber($pendingResidencyCount), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endif; ?>

            <?php if ($canManageYouth): ?>
            <li>
                <a href="youth_members.php" class="<?= (in_array($currentPage, ['youth_members.php', 'view_youth_profile.php'])) ? 'active' : '' ?>">
                    <i class="fa-solid fa-users"></i>
                    <span>Youth Members</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if ($canManageBadges): ?>
            <li>
                <a href="manage_badges.php" class="<?= (in_array($currentPage, ['manage_badges.php', 'view_user_badges.php'])) ? 'active' : '' ?>">
                    <i class="fa-solid fa-award"></i>
                    <span>Badges & Certificates</span>
                </a>
            </li>
            <?php endif; ?>

            <li class="menu-category">System & Utilities</li>
            <?php if ($canViewReports): ?>
            <li>
                <a href="reports.php" class="<?= ($currentPage === 'reports.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span>Reports</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if ($canAccessBackup): ?>
            <li>
                <a href="backup_recovery.php" class="<?= ($currentPage === 'backup_recovery.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-database"></i>
                    <span>Backup & Recovery</span>
                </a>
            </li>
            <?php endif; ?>

            <li>
                <a href="admin_profile.php" class="<?= ($currentPage === 'admin_profile.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-user-shield"></i>
                    <span>Admin Profile</span>
                </a>
            </li>
        </ul>
    </aside>

    <div class="admin-main-wrapper" id="mainWrapper">
        <header class="admin-topbar">
            <div style="display: flex; align-items: center;">
                <button type="button" class="mobile-admin-toggle" id="mobileSidebarToggle" title="Open Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="topbar-page-title">
                    <?= isset($pageTitle) ? htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') . '' : setting_html('system_short_name') . ' Admin' ?>
                </div>
            </div>

            <div class="topbar-right">
                <?php if ($smartDecisionTotal > 0): ?>
                    <a href="<?= htmlspecialchars($smartDecisionHref, ENT_QUOTES, 'UTF-8') ?>"
                       class="topbar-orange-alert"
                       title="Waiting for decision: <?= $pendingAppsCount ?> application(s), <?= $pendingResidencyCount ?> residency approval(s)">
                        <i class="fa-solid fa-bell"></i>
                        <span>For Approval</span>
                        <span class="orange-count-badge"><?= htmlspecialchars(formatBadgeNumber($smartDecisionTotal), ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endif; ?>

                <a href="admin_profile.php" class="admin-profile-badge">
                    <div class="admin-avatar">
                        <?php if (!empty($h_avatar)): ?>
                            <img src="../../<?= htmlspecialchars($h_avatar, ENT_QUOTES, 'UTF-8') ?>" alt="Profile">
                        <?php else: ?>
                            <i class="fa-solid fa-user"></i>
                        <?php endif; ?>
                    </div>
                    <div class="admin-info">
                        <span class="name"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="role"><?= $h_position ?></span>
                    </div>
                </a>

                <button type="button" class="btn-logout" id="sweetLogoutBtn">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </button>
            </div>
        </header>

        <main class="admin-content-area">

    <script>
        (function() {
            const sidebar = document.getElementById('adminSidebar');
            const toggleBtn = document.getElementById('sidebarToggle');
            const mobileToggleBtn = document.getElementById('mobileSidebarToggle');

            document.addEventListener('mousedown', function(e) {
                const target = e.target.closest('a, button');
                if (target && (target.closest('#adminSidebar') || target.closest('.admin-topbar'))) {
                    target.blur();
                }
            }, true);

            if (toggleBtn && sidebar) {
                toggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    sidebar.classList.toggle('collapsed');
                    this.blur();
                });
            }

            if (mobileToggleBtn && sidebar) {
                mobileToggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    sidebar.classList.toggle('mobile-show');
                    this.blur();
                });

                document.addEventListener('click', function(e) {
                    if (window.innerWidth <= 992) {
                        if (!sidebar.contains(e.target) && !mobileToggleBtn.contains(e.target)) {
                            sidebar.classList.remove('mobile-show');
                        }
                    }
                });
            }

            const logoutBtn = document.getElementById('sweetLogoutBtn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    this.blur();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Sign Out?',
                            text: 'Are you sure you want to end your administrative session?',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#f25c43',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Yes, Logout',
                            cancelButtonText: 'Cancel'
                        }).then(function(result) {
                            if (result.isConfirmed) {
                                window.location.href = 'admin_logout.php';
                            }
                        });
                    } else {
                        window.location.href = 'admin_logout.php';
                    }
                });
            }
        })();
    </script>