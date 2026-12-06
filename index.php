<?php
if (!isset($conn) || !($conn instanceof mysqli)) {
    $dbPath = __DIR__ . '/Database/db_connection.php';
    if (file_exists($dbPath)) {
        require_once $dbPath;
    }
}

require_once __DIR__ . '/src/system_settings.php';

function asset_path($path)
{
    if (empty($path)) {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return ltrim($path, '/');
}

function format_event_date_safe($dateVal)
{
    if (empty($dateVal)) {
        return 'Date TBA';
    }
    $ts = strtotime((string) $dateVal);
    return $ts ? date('F d, Y', $ts) : htmlspecialchars((string) $dateVal, ENT_QUOTES, 'UTF-8');
}

function event_status_badge_meta($statusVal)
{
    $s = trim((string) $statusVal);
    switch (strtolower($s)) {
        case 'completed':
            return ['label' => 'Completed', 'class' => 'badge-completed', 'icon' => 'fa-circle-check'];
        case 'ongoing':
            return ['label' => 'Ongoing', 'class' => 'badge-ongoing', 'icon' => 'fa-tower-broadcast'];
        case 'cancelled':
            return ['label' => 'Cancelled', 'class' => 'badge-cancelled', 'icon' => 'fa-ban'];
        default:
            return ['label' => ($s !== '' ? $s : 'Upcoming'), 'class' => 'badge-upcoming', 'icon' => 'fa-bolt'];
    }
}

$systemLogo = asset_path(setting('system_logo'));
$favicon = asset_path(setting('favicon'));

$totalYouth = 0;
$totalEvents = 0;
$totalApprovedRegistrations = 0;
$events = [];

if (isset($conn) && $conn instanceof mysqli) {
    try {
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM users
            WHERE account_status = 'Active'
        ");
        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $totalYouth = (int) $row['total'];
            }
            $stmt->close();
        }

        $stmt = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM events
            WHERE is_published = 1
        ");
        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $totalEvents = (int) $row['total'];
            }
            $stmt->close();
        }

        $stmt = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM event_applications
            WHERE application_status = 'Approved'
        ");
        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $totalApprovedRegistrations = (int) $row['total'];
            }
            $stmt->close();
        }

        $stmt = $conn->prepare("
            SELECT
                e.event_id,
                e.event_title,
                e.short_description,
                e.event_description,
                e.event_image,
                e.event_date,
                e.location,
                e.maximum_participants,
                e.event_status,
                e.created_at,
                c.category_name,
                (
                    SELECT COUNT(*)
                    FROM event_applications ea
                    WHERE ea.event_id = e.event_id
                    AND ea.application_status = 'Approved'
                ) AS approved_count
            FROM events e
            LEFT JOIN event_categories c
                ON c.category_id = e.category_id
            WHERE e.is_published = 1
            ORDER BY e.created_at DESC, e.event_id DESC
            LIMIT 3
        ");
        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $events[] = $row;
            }
            $stmt->close();
        }
    } catch (Throwable $e) {
    }
}

$slotLabels = ['Latest Created', 'Recent Created', 'Earlier Created'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= setting_html('system_name') ?></title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <?php if (!empty($favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>

    <link rel="stylesheet" href="CSS/Users/index.css">
    <link rel="stylesheet" href="CSS/Users/footer.css">

    <style>
        :root {
            --neo-orange: #f25c43;
            --neo-orange-dark: #d9462d;
            --neo-orange-soft: #fff7ed;
            --neo-blue: #0284c7;
            --neo-blue-soft: #f0f9ff;
            --neo-emerald: #059669;
            --neo-emerald-soft: #ecfdf5;
            --neo-violet: #7c3aed;
            --neo-violet-soft: #f5f3ff;
            --neo-navy: #0f172a;
            --neo-slate: #475569;
            --neo-border: #e2e8f0;
        }

        .scroll-progress-track {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: rgba(15, 23, 42, 0.08);
            z-index: 9999;
            pointer-events: none;
        }

        .scroll-progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #f25c43, #fb923c, #0284c7, #10b981);
            transition: width 0.12s linear;
        }

        .reveal-item {
            opacity: 0;
            transform: scale(0.95) translateY(20px);
            transform-origin: center top;
            transition:
                opacity 0.65s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.65s cubic-bezier(0.16, 1, 0.3, 1);
            transition-delay: var(--reveal-delay, 0ms);
            will-change: transform, opacity;
        }

        .reveal-item.is-visible {
            opacity: 1;
            transform: scale(1) translateY(0);
        }

        .section-unfold-panel {
            opacity: 0;
            transform: scaleY(0.92) translateY(14px);
            transform-origin: top center;
            transition:
                opacity 0.65s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.65s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .section-unfold-panel.is-visible {
            opacity: 1;
            transform: scaleY(1) translateY(0);
        }

        @media (prefers-reduced-motion: reduce) {
            .reveal-item,
            .section-unfold-panel {
                opacity: 1;
                transform: none;
                transition: none;
            }
            .scroll-progress-bar {
                transition: none;
            }
        }

        .events-section {
            padding: 58px 16px;
            background:
                radial-gradient(circle at 8% 12%, rgba(242, 92, 67, 0.08), transparent 36%),
                radial-gradient(circle at 92% 88%, rgba(2, 132, 199, 0.08), transparent 38%),
                #ffffff;
        }

        .events-section .events-container {
            max-width: 1120px;
            margin: 0 auto;
            padding: 0 12px;
        }

        .events-section .events-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 345px));
            justify-content: center;
            gap: 20px;
            align-items: stretch;
        }

        @media (max-width: 980px) {
            .events-section .events-grid {
                grid-template-columns: repeat(2, minmax(0, 340px));
            }
        }

        @media (max-width: 660px) {
            .events-section .events-grid {
                grid-template-columns: minmax(0, 360px);
            }
        }

        .events-section .event-card {
            width: 100%;
            max-width: 345px;
            display: flex;
            flex-direction: column;
            border-radius: 16px;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid var(--neo-border);
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }

        .events-section .event-card:nth-child(1) {
            border-top: 3.5px solid #f25c43;
        }

        .events-section .event-card:nth-child(2) {
            border-top: 3.5px solid #0284c7;
        }

        .events-section .event-card:nth-child(3) {
            border-top: 3.5px solid #059669;
        }

        .events-section .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 28px rgba(15, 23, 42, 0.11);
            border-color: #cbd5e1;
        }

        .events-section .event-card-image {
            position: relative;
            width: 100%;
            height: 152px;
            overflow: hidden;
            background: linear-gradient(135deg, #0f172a, #1e293b);
        }

        .events-section .event-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.35s ease;
        }

        .events-section .event-card:hover .event-card-image img {
            transform: scale(1.04);
        }

        .events-section .event-card-body {
            display: flex;
            flex-direction: column;
            flex: 1;
            padding: 16px;
            gap: 8px;
        }

        .events-section .event-date {
            font-size: 0.75rem;
            font-weight: 600;
            color: #64748b;
        }

        .events-section .event-title {
            font-size: 1rem;
            line-height: 1.32;
            margin: 0;
            font-weight: 800;
            color: #0f172a;
        }

        .events-section .event-description {
            font-size: 0.8rem;
            line-height: 1.45;
            margin: 0;
            color: #475569;
        }

        .card-top-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            flex-wrap: wrap;
        }

        .recency-chip {
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #7c3aed;
            background: #f5f3ff;
            border: 1px solid #ddd6fe;
            padding: 2px 8px;
            border-radius: 999px;
        }

        .status-badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 700;
        }

        .badge-upcoming {
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fed7aa;
        }

        .badge-ongoing {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        .badge-completed {
            background: #f0f9ff;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }

        .badge-cancelled {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .teaser-slot-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 10px;
            border-radius: 9px;
            background: #ecfdf5;
            border: 1px solid #d1fae5;
            color: #065f46;
            font-size: 0.75rem;
            font-weight: 700;
            width: fit-content;
        }

        .teaser-slot-pill i {
            color: #059669;
        }

        .teaser-locked-hint {
            font-size: 0.73rem;
            color: #64748b;
            font-style: italic;
            margin-top: 2px;
        }

        .events-section .event-card-actions {
            margin-top: auto;
            padding-top: 8px;
        }

        .events-section .btn-card-details {
            padding: 9px 12px;
            font-size: 0.78rem;
            border-radius: 10px;
        }

        .futuristic-hub {
            padding: 76px 20px;
            background:
                radial-gradient(circle at 12% 18%, rgba(242, 92, 67, 0.12), transparent 38%),
                radial-gradient(circle at 88% 82%, rgba(2, 132, 199, 0.12), transparent 40%),
                radial-gradient(circle at 50% 50%, rgba(16, 185, 129, 0.06), transparent 48%),
                #f8fafc;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }

        .futuristic-hub-inner {
            max-width: 1180px;
            margin: 0 auto;
        }

        .futuristic-heading {
            text-align: center;
            max-width: 740px;
            margin: 0 auto 36px;
        }

        .futuristic-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: linear-gradient(135deg, #0f172a, #1e293b);
            color: #ffffff;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .futuristic-pill i {
            color: #fb923c;
        }

        .futuristic-heading h2 {
            margin: 0 0 10px;
            font-size: clamp(1.65rem, 3vw, 2.25rem);
            font-weight: 800;
            color: var(--neo-navy);
        }

        .futuristic-heading p {
            margin: 0;
            color: var(--neo-slate);
            font-size: 0.96rem;
            line-height: 1.6;
        }

        .system-tab-bar {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 28px;
        }

        .system-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .system-tab-btn:hover {
            border-color: #f25c43;
            color: #c2410c;
        }

        .system-tab-btn.active {
            background: linear-gradient(135deg, #f25c43, #ea580c);
            color: #ffffff;
            border-color: #ea580c;
            box-shadow: 0 8px 20px rgba(242, 92, 67, 0.28);
        }

        .system-tab-panel {
            display: none;
            opacity: 0;
            transform: scale(0.96) translateY(10px);
            transform-origin: top center;
            transition: opacity 0.35s ease, transform 0.35s ease;
        }

        .system-tab-panel.active {
            display: block;
            opacity: 1;
            transform: scale(1) translateY(0);
        }

        .modules-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(255px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .module-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.05);
            transition: transform 0.22s ease, border-color 0.22s ease;
        }

        .module-card:hover {
            transform: translateY(-4px);
            border-color: #fdba74;
        }

        .module-card:nth-child(1) .module-icon {
            background: #fff7ed;
            color: #ea580c;
        }
        .module-card:nth-child(2) .module-icon {
            background: #f0f9ff;
            color: #0284c7;
        }
        .module-card:nth-child(3) .module-icon {
            background: #ecfdf5;
            color: #059669;
        }

        .module-icon {
            width: 46px;
            height: 46px;
            border-radius: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            margin-bottom: 14px;
        }

        .module-card h3 {
            margin: 0 0 8px;
            font-size: 1.04rem;
            font-weight: 700;
            color: var(--neo-navy);
        }

        .module-card p {
            margin: 0;
            font-size: 0.88rem;
            color: var(--neo-slate);
            line-height: 1.55;
        }

        .journey-rail {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 60%, #172554 100%);
            color: #ffffff;
            border-radius: 22px;
            padding: 28px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 20px;
            box-shadow: 0 18px 36px rgba(15, 23, 42, 0.16);
        }

        .journey-node-tag {
            display: inline-block;
            font-size: 0.74rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #fb923c;
            margin-bottom: 6px;
        }

        .journey-node:nth-child(2) .journey-node-tag { color: #38bdf8; }
        .journey-node:nth-child(3) .journey-node-tag { color: #34d399; }
        .journey-node:nth-child(4) .journey-node-tag { color: #c4b5fd; }

        .journey-node h4 {
            margin: 0 0 6px;
            font-size: 1rem;
            font-weight: 700;
            color: #ffffff;
        }

        .journey-node p {
            margin: 0;
            font-size: 0.84rem;
            color: #cbd5e1;
            line-height: 1.5;
        }
    </style>
</head>

<body>

<div class="scroll-progress-track" aria-hidden="true">
    <div class="scroll-progress-bar" id="scrollProgressBar"></div>
</div>

<div class="landing-page-container">

    <header class="main-header">
        <div class="logo-section">
            <a href="#home" class="logo-brand-link">
                <?php if (!empty($systemLogo)): ?>
                    <img
                        src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= setting_html('system_short_name') ?>"
                        class="site-logo"
                    >
                <?php endif; ?>

                <div class="logo-text-group">
                    <span class="logo-stacked">
                        <strong><?= strtoupper(setting_html('system_short_name')) ?></strong>
                    </span>
                    <span class="logo-divider">|</span>
                    <span class="logo-subtitle">Event Registration</span>
                </div>
            </a>
        </div>

        <button class="mobile-menu-toggle" aria-label="Toggle navigation">
            <i class="fa-solid fa-bars"></i>
        </button>

        <nav class="header-nav">
            <ul>
                <li><a href="#home" class="nav-link active" data-scroll="home">Home</a></li>
                <li><a href="#events" class="nav-link" data-scroll="events">Events</a></li>
                <li><a href="#system-hub" class="nav-link" data-scroll="system-hub">System</a></li>
                <li><a href="#about" class="nav-link" data-scroll="about">About</a></li>
                <li><a href="#contact-footer" class="nav-link" data-scroll="contact-footer">Contact</a></li>
                <li><a href="src/Users/login.php" class="nav-btn-link">Login</a></li>

                <?php if ((int) setting('allow_user_registration') === 1): ?>
                    <li><a href="src/Users/register.php" class="nav-btn-link highlight">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main class="main-content" id="home">
        <div class="content-inner">
            <section class="text-section reveal-item" style="--reveal-delay: 40ms;">
                <h1 class="hero-title"><?= setting_html('hero_title') ?></h1>

                <p class="hero-subtitle">
                    <?= setting_html('barangay_name') ?>
                    <?php if (setting('municipality')): ?>, <?= setting_html('municipality') ?><?php endif; ?>
                    <?php if (setting('province')): ?>, <?= setting_html('province') ?><?php endif; ?>
                </p>

                <p class="hero-description"><?= setting_html('hero_subtitle') ?></p>

                <div class="action-buttons">
                    <a href="#events" class="btn-secondary" id="btn-view-events" data-scroll="events">
                        <i class="fa-solid fa-calendar-days"></i>
                        View Events
                    </a>

                    <?php if ((int) setting('allow_user_registration') === 1): ?>
                        <a href="src/Users/register.php" class="btn-primary">
                            <i class="fa-solid fa-user-plus"></i>
                            Register Now
                        </a>
                    <?php endif; ?>
                </div>
            </section>

            <section class="illustration-section reveal-item" style="--reveal-delay: 140ms;">
                <div class="hero-graphic-stage">
                    <div class="star-burst top-star">✦</div>
                    <div class="star-burst bottom-star">★</div>
                    <div class="sporty-card">
                        <img
                            src="public/VectorCharacter .png"
                            alt="Youth Event Illustration"
                            class="sporty-character-img"
                        >
                    </div>
                </div>
            </section>
        </div>
    </main>

    <section class="events-section section-unfold-panel" id="events">
        <div class="events-container">
            <div class="section-title-group reveal-item">
                <h2 class="section-title">Upcoming Community Events</h2>
                <p class="section-subtitle">
                    A quick sneak peek at the 3 latest created events—sign in or create an account to view full details.
                </p>
            </div>

            <div class="events-grid">
                <?php if (!empty($events)): ?>
                    <?php foreach ($events as $idx => $event): ?>
                        <?php
                        $eventImage = asset_path($event['event_image'] ?? '');
                        $description = !empty($event['short_description'])
                            ? (string) $event['short_description']
                            : (string) ($event['event_description'] ?? '');

                        if (mb_strlen($description) > 78) {
                            $description = mb_substr($description, 0, 75) . '...';
                        }

                        $approvedCount = (int) ($event['approved_count'] ?? 0);
                        $maximumParticipants = max((int) ($event['maximum_participants'] ?? 0), 0);
                        $remainingSlots = max($maximumParticipants - $approvedCount, 0);

                        $badgeMeta = event_status_badge_meta($event['event_status'] ?? '');
                        $recencyLabel = $slotLabels[$idx] ?? ('Created #' . ($idx + 1));
                        $loginRedirect = 'src/Users/login.php?redirect=' . urlencode('event-details.php?id=' . (int) $event['event_id']);
                        $delayMs = ($idx + 1) * 95;
                        ?>

                        <div class="event-card reveal-item" style="--reveal-delay: <?= $delayMs ?>ms;">
                            <div class="event-card-image">
                                <?php if (!empty($eventImage)): ?>
                                    <img
                                        src="<?= htmlspecialchars($eventImage, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($event['event_title'] ?? 'Event', ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                <?php elseif (!empty($systemLogo)): ?>
                                    <img
                                        src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($event['event_title'] ?? 'Event', ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                <?php endif; ?>

                                <?php if (!empty($event['category_name'])): ?>
                                    <span class="event-category">
                                        <?= htmlspecialchars($event['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="event-card-body">
                                <div class="card-top-meta">
                                    <span class="status-badge-pill <?= $badgeMeta['class'] ?>">
                                        <i class="fa-solid <?= $badgeMeta['icon'] ?>"></i>
                                        <?= htmlspecialchars($badgeMeta['label'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="recency-chip"><?= htmlspecialchars($recencyLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>

                                <div class="event-date">
                                    <i class="fa-regular fa-calendar"></i>
                                    <?= format_event_date_safe($event['event_date'] ?? '') ?>
                                </div>

                                <h3 class="event-title">
                                    <?= htmlspecialchars($event['event_title'] ?? 'Untitled Event', ENT_QUOTES, 'UTF-8') ?>
                                </h3>

                                <p class="event-description">
                                    <?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <div class="teaser-slot-pill">
                                    <i class="fa-solid fa-ticket"></i>
                                    <span><?= number_format($remainingSlots) ?> Slots Left</span>
                                </div>

                                <div class="teaser-locked-hint">
                                    Full schedule, venue &amp; registration info available after login.
                                </div>

                                <div class="event-card-actions">
                                    <a
                                        href="<?= htmlspecialchars($loginRedirect, ENT_QUOTES, 'UTF-8') ?>"
                                        class="btn-card-details"
                                        style="width: 100%;"
                                    >
                                        <i class="fa-solid fa-right-to-bracket"></i>
                                        Login to View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="event-card reveal-item" style="grid-column: 1 / -1;">
                        <div class="event-card-body">
                            <h3 class="event-title">No Published Events Yet</h3>
                            <p class="event-description">
                                Sign in or register to check announcements and member updates.
                            </p>
                            <div class="event-card-actions">
                                <a href="src/Users/login.php" class="btn-card-details" style="width: 100%;">
                                    <i class="fa-solid fa-right-to-bracket"></i>
                                    Go to Login
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="futuristic-hub section-unfold-panel" id="system-hub">
        <div class="futuristic-hub-inner">
            <div class="futuristic-heading reveal-item">
                <span class="futuristic-pill">
                    <i class="fa-solid fa-sparkles"></i>
                    Interactive System Guide
                </span>
                <h2>Built for Youth Participation &amp; Smart Event Management</h2>
                <p>
                    Explore how the platform connects youth members, event registration, approvals, badges, and live updates in one organized portal.
                </p>
            </div>

            <div class="system-tab-bar reveal-item">
                <button type="button" class="system-tab-btn active" data-system-tab="youth-tab">
                    <i class="fa-solid fa-user-graduate"></i> Youth Portal
                </button>
                <button type="button" class="system-tab-btn" data-system-tab="workflow-tab">
                    <i class="fa-solid fa-gears"></i> Registration &amp; Approvals
                </button>
                <button type="button" class="system-tab-btn" data-system-tab="recognition-tab">
                    <i class="fa-solid fa-award"></i> Badges &amp; Alerts
                </button>
            </div>

            <div class="system-tab-panel active" id="youth-tab">
                <div class="modules-grid">
                    <div class="module-card reveal-item" style="--reveal-delay: 40ms;">
                        <div class="module-icon"><i class="fa-solid fa-calendar-check"></i></div>
                        <h3>Event Catalog &amp; Live Slots</h3>
                        <p>Browse youth programs, check remaining slots, review schedules, and pick individual or team-based formats.</p>
                    </div>
                    <div class="module-card reveal-item" style="--reveal-delay: 100ms;">
                        <div class="module-icon"><i class="fa-solid fa-id-card"></i></div>
                        <h3>Youth Profile &amp; Residency</h3>
                        <p>Maintain personal details, emergency contacts, and residency verification for seamless event eligibility.</p>
                    </div>
                    <div class="module-card reveal-item" style="--reveal-delay: 160ms;">
                        <div class="module-icon"><i class="fa-solid fa-clipboard-check"></i></div>
                        <h3>Application Tracker</h3>
                        <p>Monitor whether your event application is pending review, approved, or instantly confirmed.</p>
                    </div>
                </div>
            </div>

            <div class="system-tab-panel" id="workflow-tab">
                <div class="modules-grid">
                    <div class="module-card">
                        <div class="module-icon"><i class="fa-solid fa-shield-halved"></i></div>
                        <h3>Emergency &amp; Terms Validation</h3>
                        <p>Every application validates emergency contact details, slot limits, and terms agreement before submission.</p>
                    </div>
                    <div class="module-card">
                        <div class="module-icon"><i class="fa-solid fa-user-check"></i></div>
                        <h3>Admin &amp; Council Review</h3>
                        <p>Organizers review applications, manage event schedules, handle urgent cancellations, and track attendance.</p>
                    </div>
                    <div class="module-card">
                        <div class="module-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                        <h3>Schedule-Aware Statuses</h3>
                        <p>Event and registration statuses stay aligned with event schedules, slot capacity, and urgent updates.</p>
                    </div>
                </div>
            </div>

            <div class="system-tab-panel" id="recognition-tab">
                <div class="modules-grid">
                    <div class="module-card">
                        <div class="module-icon"><i class="fa-solid fa-award"></i></div>
                        <h3>Badges &amp; Recognition</h3>
                        <p>Earn digital badges and event milestones as you participate in community and youth activities.</p>
                    </div>
                    <div class="module-card">
                        <div class="module-icon"><i class="fa-solid fa-bell"></i></div>
                        <h3>In-App &amp; Email Notifications</h3>
                        <p>Get notified promptly when new events go live, applications are reviewed, or schedules change.</p>
                    </div>
                    <div class="module-card">
                        <div class="module-icon"><i class="fa-solid fa-comment-dots"></i></div>
                        <h3>Post-Event Evaluations</h3>
                        <p>Share feedback after events to help improve future youth initiatives and barangay programs.</p>
                    </div>
                </div>
            </div>

            <div class="journey-rail reveal-item">
                <div class="journey-node">
                    <span class="journey-node-tag">01 &bull; Account</span>
                    <h4>Register or Sign In</h4>
                    <p>Access your youth account to unlock full event details and application forms.</p>
                </div>
                <div class="journey-node">
                    <span class="journey-node-tag">02 &bull; Apply</span>
                    <h4>Submit Details</h4>
                    <p>Provide emergency contact info, confirm terms, and submit your registration.</p>
                </div>
                <div class="journey-node">
                    <span class="journey-node-tag">03 &bull; Track</span>
                    <h4>Receive Updates</h4>
                    <p>Follow approval status, schedule notices, and announcements in real time.</p>
                </div>
                <div class="journey-node">
                    <span class="journey-node-tag">04 &bull; Grow</span>
                    <h4>Join &amp; Earn Badges</h4>
                    <p>Take part in community events and build your youth participation record.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="about-section section-unfold-panel" id="about">
        <div class="about-container">
            <div class="about-grid">
                <div class="about-visuals reveal-item" style="--reveal-delay: 50ms;">
                    <div class="badge-card card-primary">
                        <div class="badge-icon"><i class="fa-solid fa-users"></i></div>
                        <div class="badge-content">
                            <h3 class="counter-value" data-target="<?= (int) $totalYouth ?>"><?= number_format($totalYouth) ?></h3>
                            <p>Youth Members Connected</p>
                        </div>
                    </div>

                    <div class="badge-card card-secondary">
                        <div class="badge-icon"><i class="fa-solid fa-trophy"></i></div>
                        <div class="badge-content">
                            <h3 class="counter-value" data-target="<?= (int) $totalEvents ?>"><?= number_format($totalEvents) ?></h3>
                            <p>Community Events</p>
                        </div>
                    </div>

                    <div class="badge-card card-accent">
                        <div class="badge-icon"><i class="fa-solid fa-handshake"></i></div>
                        <div class="badge-content">
                            <h3 class="counter-value" data-target="<?= (int) $totalApprovedRegistrations ?>"><?= number_format($totalApprovedRegistrations) ?></h3>
                            <p>Approved Event Registrations</p>
                        </div>
                    </div>
                </div>

                <div class="about-text-content reveal-item" style="--reveal-delay: 140ms;">
                    <span class="about-tag">WHO WE ARE</span>
                    <h2 class="about-title"><?= setting_html('about_title') ?></h2>
                    <p class="about-lead"><strong><?= setting_html('system_name') ?></strong></p>
                    <p class="about-description"><?= setting_html('about_description') ?></p>

                    <div class="about-pillars">
                        <div class="pillar-item">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>Easy Online Event Registration</span>
                        </div>
                        <div class="pillar-item">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>Event Application Management</span>
                        </div>
                        <div class="pillar-item">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>Real-Time Event Updates &amp; Notifications</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/footer.php'; ?>

</div>

<script src="JS/main.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const progressBar = document.getElementById('scrollProgressBar');
        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function updateScrollProgress() {
            if (!progressBar) return;
            const docEl = document.documentElement;
            const scrollable = docEl.scrollHeight - docEl.clientHeight;
            const pct = scrollable > 0 ? Math.min(100, Math.max(0, (window.scrollY / scrollable) * 100)) : 0;
            progressBar.style.width = pct.toFixed(2) + '%';
        }

        updateScrollProgress();
        window.addEventListener('scroll', updateScrollProgress, { passive: true });
        window.addEventListener('resize', updateScrollProgress, { passive: true });

        const revealElements = document.querySelectorAll('.reveal-item, .section-unfold-panel');
        if (prefersReduced || !('IntersectionObserver' in window)) {
            revealElements.forEach(el => el.classList.add('is-visible'));
        } else {
            const revealObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                    } else {
                        const rect = entry.boundingClientRect;
                        if (rect.top > window.innerHeight * 0.92) {
                            entry.target.classList.remove('is-visible');
                        }
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -24px 0px' });

            revealElements.forEach(el => revealObserver.observe(el));
        }

        const tabButtons = document.querySelectorAll('.system-tab-btn');
        const tabPanels = document.querySelectorAll('.system-tab-panel');
        tabButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                const targetId = this.getAttribute('data-system-tab');
                tabButtons.forEach(b => b.classList.remove('active'));
                tabPanels.forEach(p => p.classList.remove('active'));

                this.classList.add('active');
                const targetPanel = document.getElementById(targetId);
                if (targetPanel) {
                    targetPanel.classList.add('active');
                    targetPanel.querySelectorAll('.reveal-item').forEach(item => item.classList.add('is-visible'));
                }
            });
        });

        const counters = document.querySelectorAll('.counter-value');
        function animateCounter(el) {
            const target = parseInt(el.getAttribute('data-target') || '0', 10);
            if (prefersReduced || target <= 0) {
                el.textContent = target.toLocaleString();
                return;
            }
            const duration = 700;
            const start = performance.now();
            function tick(now) {
                const progress = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = Math.round(target * eased).toLocaleString();
                if (progress < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = target.toLocaleString();
                }
            }
            requestAnimationFrame(tick);
        }

        if (!prefersReduced && 'IntersectionObserver' in window) {
            const counterObs = new IntersectionObserver((entries, obs) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateCounter(entry.target);
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.3 });
            counters.forEach(c => counterObs.observe(c));
        }
    });
</script>

</body>

</html>