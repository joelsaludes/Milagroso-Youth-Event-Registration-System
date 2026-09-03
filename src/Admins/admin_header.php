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

$systemLogo = setting_asset(setting('system_logo'), 'public/MYER_Logo.png');
$favicon = setting_asset(setting('favicon'), 'public/MYER_Logo.png');
$currentPage = basename($_SERVER['PHP_SELF']);

$header_admin_id = $_SESSION['admin_id'] ?? 1;
$headerAdminQuery = mysqli_query($conn, "SELECT first_name, last_name, position, profile_picture FROM admins WHERE admin_id = '$header_admin_id'");
$headerAdmin = mysqli_fetch_assoc($headerAdminQuery);

$h_fname = htmlspecialchars($headerAdmin['first_name'] ?? $_SESSION['first_name'] ?? 'System');
$h_lname = htmlspecialchars($headerAdmin['last_name'] ?? $_SESSION['last_name'] ?? 'Admin');
$h_position = htmlspecialchars($headerAdmin['position'] ?? $_SESSION['position'] ?? 'Administrator');
$h_avatar = trim($headerAdmin['profile_picture'] ?? '');

$adminName = $h_fname . ' ' . $h_lname;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | ' : '' ?><?= setting_html('system_short_name') ?> Admin</title>
    <link rel="icon" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>" type="image/png">
    
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../CSS/Admins/admin_header.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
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
            transition: background 0.2s;
        }
        .mobile-admin-toggle:hover {
            background: #e2e8f0;
        }
        @media (max-width: 992px) {
            .mobile-admin-toggle {
                display: flex;
            }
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
            <button class="sidebar-toggle-btn" id="sidebarToggle" title="Toggle Sidebar">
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
            <li>
                <a href="events_list.php" class="<?= (in_array($currentPage, ['events_list.php', 'create_event.php', 'edit_event.php', 'manage_event.php', 'manage_teams.php', 'attendance.php'])) ? 'active' : '' ?>">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Events</span>
                </a>
            </li>
            <li>
                <a href="applications_list.php" class="<?= (in_array($currentPage, ['applications_list.php', 'review_application.php'])) ? 'active' : '' ?>">
                    <i class="fa-solid fa-file-signature"></i>
                    <span>Applications</span>
                </a>
            </li>
            <li>
                <a href="youth_members.php" class="<?= (in_array($currentPage, ['youth_members.php', 'view_youth_profile.php'])) ? 'active' : '' ?>">
                    <i class="fa-solid fa-users"></i>
                    <span>Youth Members</span>
                </a>
            </li>
            <li>
                <a href="manage_badges.php" class="<?= (in_array($currentPage, ['manage_badges.php', 'view_user_badges.php'])) ? 'active' : '' ?>">
                    <i class="fa-solid fa-award"></i>
                    <span>Badges & Certificates</span>
                </a>
            </li>

            <li class="menu-category">System & Utilities</li>
            <li>
                <a href="reports.php" class="<?= ($currentPage === 'reports.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li>
                <a href="backup_recovery.php" class="<?= ($currentPage === 'backup_recovery.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-database"></i>
                    <span>Backup & Recovery</span>
                </a>
            </li>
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
                    <?= isset($pageTitle) ? htmlspecialchars($pageTitle) : setting_html('system_short_name') . ' Admin' ?>
                </div>
            </div>

            <div class="topbar-right">
                <a href="admin_profile.php" class="admin-profile-badge">
                    <div class="admin-avatar">
                        <?php if (!empty($h_avatar)): ?>
                            <img src="../../<?= htmlspecialchars($h_avatar, ENT_QUOTES, 'UTF-8') ?>" alt="Profile">
                        <?php else: ?>
                            <i class="fa-solid fa-user"></i>
                        <?php endif; ?>
                    </div>
                    <div class="admin-info">
                        <span class="name"><?= htmlspecialchars($adminName) ?></span>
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
        const sidebar = document.getElementById('adminSidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        const mobileToggleBtn = document.getElementById('mobileSidebarToggle');

        if (toggleBtn && sidebar) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
            });
        }

        if (mobileToggleBtn && sidebar) {
            mobileToggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('mobile-show');
            });

            document.addEventListener('click', (e) => {
                if (window.innerWidth <= 992) {
                    if (!sidebar.contains(e.target) && !mobileToggleBtn.contains(e.target)) {
                        sidebar.classList.remove('mobile-show');
                    }
                }
            });
        }

        const logoutBtn = document.getElementById('sweetLogoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', (e) => {
                e.preventDefault();
                Swal.fire({
                    title: 'Sign Out?',
                    text: 'Are you sure you want to end your administrative session?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#f25c43',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Yes, Logout',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'admin_logout.php';
                    }
                });
            });
        }
    </script>