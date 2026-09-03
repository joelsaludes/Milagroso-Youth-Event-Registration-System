<?php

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

$systemLogo = asset_path(setting('system_logo'));
$favicon = asset_path(setting('favicon'));

$totalYouth = 0;
$totalEvents = 0;
$totalApprovedRegistrations = 0;

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM users
    WHERE account_status = 'Active'
");

$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $totalYouth = (int) $row['total'];
}

$stmt->close();


$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM events
    WHERE is_published = 1
");

$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $totalEvents = (int) $row['total'];
}

$stmt->close();


$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM event_applications
    WHERE application_status = 'Approved'
");

$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $totalApprovedRegistrations = (int) $row['total'];
}

$stmt->close();


$events = [];

$stmt = $conn->prepare("
    SELECT
        e.event_id,
        e.event_title,
        e.short_description,
        e.event_description,
        e.event_image,
        e.event_date,
        e.start_time,
        e.end_time,
        e.location,
        e.registration_start,
        e.registration_deadline,
        e.maximum_participants,
        e.participation_type,
        e.registration_method,
        e.registration_status,
        e.event_status,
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
    AND e.event_status = 'Upcoming'
    AND e.event_date >= CURDATE()
    ORDER BY e.event_date ASC, e.start_time ASC
    LIMIT 3
");

$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $events[] = $row;
}

$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title><?= setting_html('system_name') ?></title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >

    <?php if (!empty($favicon)): ?>

        <link
            rel="icon"
            type="image/png"
            href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>"
        >

    <?php endif; ?>

    <link
        rel="stylesheet"
        href="CSS/Users/index.css"
    >

    <link
        rel="stylesheet"
        href="CSS/Users/footer.css"
    >

</head>

<body>

<div class="landing-page-container">


    <header class="main-header">

        <div class="logo-section">

            <a
                href="#home"
                class="logo-brand-link"
            >

                <?php if (!empty($systemLogo)): ?>

                    <img
                        src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= setting_html('system_short_name') ?>"
                        class="site-logo"
                    >

                <?php endif; ?>


                <div class="logo-text-group">

                    <span class="logo-stacked">

                        <strong>
                            <?= strtoupper(setting_html('system_short_name')) ?>
                        </strong>

                    </span>

                    <span class="logo-divider">
                        |
                    </span>

                    <span class="logo-subtitle">
                        Event Registration
                    </span>

                </div>

            </a>

        </div>

        <button class="mobile-menu-toggle" aria-label="Toggle navigation">
            <i class="fa-solid fa-bars"></i>
        </button>

        <nav class="header-nav">

            <ul>

                <li>
                    <a
                        href="#home"
                        class="nav-link active"
                        data-scroll="home"
                    >
                        Home
                    </a>
                </li>

                <li>
                    <a
                        href="#events"
                        class="nav-link"
                        data-scroll="events"
                    >
                        Events
                    </a>
                </li>

                <li>
                    <a
                        href="#about"
                        class="nav-link"
                        data-scroll="about"
                    >
                        About
                    </a>
                </li>

                <li>
                    <a
                        href="#contact-footer"
                        class="nav-link"
                        data-scroll="contact-footer"
                    >
                        Contact
                    </a>
                </li>

                <li>
                    <a
                        href="src/Users/login.php"
                        class="nav-btn-link"
                    >
                        Login
                    </a>
                </li>

                <?php if ((int) setting('allow_user_registration') === 1): ?>

                    <li>
                        <a
                            href="src/Users/register.php"
                            class="nav-btn-link highlight"
                        >
                            Register
                        </a>
                    </li>

                <?php endif; ?>

            </ul>

        </nav>

    </header>


    <main
        class="main-content"
        id="home"
    >

        <div class="content-inner">


            <section class="text-section">

                <h1 class="hero-title">
                    <?= setting_html('hero_title') ?>
                </h1>

                <p class="hero-subtitle">

                    <?= setting_html('barangay_name') ?>

                    <?php if (setting('municipality')): ?>
                        ,
                        <?= setting_html('municipality') ?>
                    <?php endif; ?>

                    <?php if (setting('province')): ?>
                        ,
                        <?= setting_html('province') ?>
                    <?php endif; ?>

                </p>

                <p class="hero-description">
                    <?= setting_html('hero_subtitle') ?>
                </p>


                <div class="action-buttons">

                    <a
                        href="#events"
                        class="btn-secondary"
                        id="btn-view-events"
                        data-scroll="events"
                    >

                        <i class="fa-solid fa-calendar-days"></i>

                        View Events

                    </a>


                    <?php if ((int) setting('allow_user_registration') === 1): ?>

                        <a
                            href="src/Users/register.php"
                            class="btn-primary"
                        >

                            <i class="fa-solid fa-user-plus"></i>

                            Register Now

                        </a>

                    <?php endif; ?>

                </div>

            </section>


            <section class="illustration-section">

                <div class="hero-graphic-stage">

                    <div class="star-burst top-star">
                        ✦
                    </div>

                    <div class="star-burst bottom-star">
                        ★
                    </div>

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


    <section
        class="events-section"
        id="events"
    >

        <div class="events-container">

            <div class="section-title-group">

                <h2 class="section-title">
                    Upcoming Community Events
                </h2>

                <p class="section-subtitle">
                    View upcoming activities and discover opportunities to participate.
                </p>

            </div>


            <div class="events-grid">


                <?php if (!empty($events)): ?>


                    <?php foreach ($events as $event): ?>


                        <?php

                        $eventImage = asset_path($event['event_image']);

                        $description = !empty($event['short_description'])
                            ? $event['short_description']
                            : $event['event_description'];

                        if (mb_strlen($description) > 150) {
                            $description =
                                mb_substr($description, 0, 147) . '...';
                        }

                        $approvedCount =
                            (int) $event['approved_count'];

                        $maximumParticipants =
                            (int) $event['maximum_participants'];

                        $remainingSlots =
                            max(
                                $maximumParticipants - $approvedCount,
                                0
                            );

                        ?>


                        <div class="event-card">


                            <div class="event-card-image">


                                <?php if (!empty($eventImage)): ?>

                                    <img
                                        src="<?= htmlspecialchars($eventImage, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($event['event_title'], ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                <?php elseif (!empty($systemLogo)): ?>

                                    <img
                                        src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($event['event_title'], ENT_QUOTES, 'UTF-8') ?>"
                                    >

                                <?php endif; ?>


                                <span class="event-category">

                                    <?= htmlspecialchars(
                                        $event['category_name'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </span>

                            </div>


                            <div class="event-card-body">


                                <div class="event-date">

                                    <i class="fa-regular fa-calendar"></i>

                                    <?= date(
                                        'F d, Y',
                                        strtotime($event['event_date'])
                                    ) ?>

                                </div>


                                <h3 class="event-title">

                                    <?= htmlspecialchars(
                                        $event['event_title'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </h3>


                                <p class="event-description">

                                    <?= htmlspecialchars(
                                        $description,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </p>


                                <div class="event-location">

                                    <i class="fa-solid fa-location-dot"></i>

                                    <?= htmlspecialchars(
                                        $event['location'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>


                                <div class="event-location">

                                    <i class="fa-solid fa-users"></i>

                                    <?= number_format($approvedCount) ?>

                                    /

                                    <?= number_format($maximumParticipants) ?>

                                    Participants

                                </div>


                                <div class="event-location">

                                    <i class="fa-solid fa-ticket"></i>

                                    <?= number_format($remainingSlots) ?>

                                    Slots Remaining

                                </div>


                                <div class="event-location">

                                    <i class="fa-solid fa-user-group"></i>

                                    <?= htmlspecialchars(
                                        $event['participation_type'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>


                                <div class="event-card-actions">

                                    <a
                                        href="event-details.php?id=<?= (int) $event['event_id'] ?>"
                                        class="btn-card-details"
                                        style="width: 100%;"
                                    >

                                        <i class="fa-solid fa-circle-info"></i>

                                        View Details

                                    </a>

                                </div>


                            </div>

                        </div>


                    <?php endforeach; ?>


                <?php else: ?>


                    <div
                        class="event-card"
                        style="grid-column: 1 / -1;"
                    >

                        <div class="event-card-body">

                            <h3 class="event-title">
                                No Upcoming Events
                            </h3>

                            <p class="event-description">
                                No published upcoming events are currently available.
                            </p>

                        </div>

                    </div>


                <?php endif; ?>


            </div>

        </div>

    </section>


    <section
        class="about-section"
        id="about"
    >

        <div class="about-container">

            <div class="about-grid">


                <div class="about-visuals">


                    <div class="badge-card card-primary">

                        <div class="badge-icon">

                            <i class="fa-solid fa-users"></i>

                        </div>

                        <div class="badge-content">

                            <h3>
                                <?= number_format($totalYouth) ?>
                            </h3>

                            <p>
                                Youth Members Connected
                            </p>

                        </div>

                    </div>


                    <div class="badge-card card-secondary">

                        <div class="badge-icon">

                            <i class="fa-solid fa-trophy"></i>

                        </div>

                        <div class="badge-content">

                            <h3>
                                <?= number_format($totalEvents) ?>
                            </h3>

                            <p>
                                Community Events
                            </p>

                        </div>

                    </div>


                    <div class="badge-card card-accent">

                        <div class="badge-icon">

                            <i class="fa-solid fa-handshake"></i>

                        </div>

                        <div class="badge-content">

                            <h3>
                                <?= number_format($totalApprovedRegistrations) ?>
                            </h3>

                            <p>
                                Approved Event Registrations
                            </p>

                        </div>

                    </div>


                </div>


                <div class="about-text-content">

                    <span class="about-tag">
                        WHO WE ARE
                    </span>


                    <h2 class="about-title">
                        <?= setting_html('about_title') ?>
                    </h2>


                    <p class="about-lead">

                        <strong>
                            <?= setting_html('system_name') ?>
                        </strong>

                    </p>


                    <p class="about-description">
                        <?= setting_html('about_description') ?>
                    </p>


                    <div class="about-pillars">

                        <div class="pillar-item">

                            <i class="fa-solid fa-circle-check"></i>

                            <span>
                                Easy Online Event Registration
                            </span>

                        </div>


                        <div class="pillar-item">

                            <i class="fa-solid fa-circle-check"></i>

                            <span>
                                Event Application Management
                            </span>

                        </div>


                        <div class="pillar-item">

                            <i class="fa-solid fa-circle-check"></i>

                            <span>
                                Real-Time Event Updates & Notifications
                            </span>

                        </div>

                    </div>

                </div>


            </div>

        </div>

    </section>


    <?php include __DIR__ . '/footer.php'; ?>


</div>


<script src="JS/main.js"></script>

</body>

</html>