<?php
$pageTitle = "Dashboard";
require_once 'admin_header.php';

$totalYouthQuery = $conn->query("SELECT COUNT(*) AS count FROM users");
$totalYouth = $totalYouthQuery->fetch_assoc()['count'] ?? 0;

$totalEventsQuery = $conn->query("SELECT COUNT(*) AS count FROM events");
$totalEvents = $totalEventsQuery->fetch_assoc()['count'] ?? 0;

$upcomingEventsQuery = $conn->query("SELECT COUNT(*) AS count FROM events WHERE event_status = 'Upcoming'");
$upcomingEvents = $upcomingEventsQuery->fetch_assoc()['count'] ?? 0;

$completedEventsQuery = $conn->query("SELECT COUNT(*) AS count FROM events WHERE event_status = 'Completed'");
$completedEvents = $completedEventsQuery->fetch_assoc()['count'] ?? 0;

$pendingAppsQuery = $conn->query("SELECT COUNT(*) AS count FROM event_applications WHERE application_status = 'Pending'");
$pendingApps = $pendingAppsQuery->fetch_assoc()['count'] ?? 0;

$approvedAppsQuery = $conn->query("SELECT COUNT(*) AS count FROM event_applications WHERE application_status = 'Approved'");
$approvedApps = $approvedAppsQuery->fetch_assoc()['count'] ?? 0;

$recentAppsQuery = $conn->query("SELECT ea.*, u.first_name, u.last_name, e.event_title FROM event_applications ea INNER JOIN users u ON u.user_id = ea.user_id INNER JOIN events e ON e.event_id = ea.event_id ORDER BY ea.applied_at DESC LIMIT 5");

$recentEventsQuery = $conn->query("SELECT * FROM events ORDER BY created_at DESC LIMIT 5");
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../CSS/Admins/dashboard.css">

<div class="dashboard-container">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon youth">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="stat-details">
                <h3 data-count="<?= (int)$totalYouth ?>">0</h3>
                <p>Total Youth Members</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon events">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
            <div class="stat-details">
                <h3 data-count="<?= (int)$totalEvents ?>">0</h3>
                <p>Total Events</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon upcoming">
                <i class="fa-solid fa-clock"></i>
            </div>
            <div class="stat-details">
                <h3 data-count="<?= (int)$upcomingEvents ?>">0</h3>
                <p>Upcoming Events</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon pending">
                <i class="fa-solid fa-file-waveform"></i>
            </div>
            <div class="stat-details">
                <h3 data-count="<?= (int)$pendingApps ?>">0</h3>
                <p>Pending Applications</p>
            </div>
        </div>
    </div>

    <div class="dashboard-tables-grid">
        <div class="dash-card">
            <div class="dash-card-header">
                <h3>Recent Applications</h3>
                <a href="applications_list.php">View All</a>
            </div>
            <div class="table-responsive">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>Applicant</th>
                            <th>Event</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentAppsQuery && $recentAppsQuery->num_rows > 0): ?>
                            <?php while ($row = $recentAppsQuery->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                    <td><?= htmlspecialchars($row['event_title']) ?></td>
                                    <td>
                                        <span class="badge status-<?= strtolower($row['application_status']) ?>">
                                            <?= htmlspecialchars($row['application_status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($row['applied_at'])) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">No recent applications found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="dash-card">
            <div class="dash-card-header">
                <h3>Recent Events</h3>
                <a href="events_list.php">View All</a>
            </div>
            <div class="table-responsive">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th>Event Title</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentEventsQuery && $recentEventsQuery->num_rows > 0): ?>
                            <?php while ($row = $recentEventsQuery->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['event_title']) ?></td>
                                    <td><?= date('M d, Y', strtotime($row['event_date'])) ?></td>
                                    <td>
                                        <span class="badge status-<?= strtolower($row['event_status']) ?>">
                                            <?= htmlspecialchars($row['event_status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="manage_event.php?id=<?= $row['event_id'] ?>" class="btn-action">Manage</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">No events found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('[data-count]').forEach(function(el) {
    var target = parseInt(el.getAttribute('data-count'), 10) || 0;
    var duration = 1200;
    var start = null;
    function step(timestamp) {
        if (!start) start = timestamp;
        var progress = Math.min((timestamp - start) / duration, 1);
        var eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = Math.floor(eased * target).toLocaleString();
        if (progress < 1) {
            requestAnimationFrame(step);
        } else {
            el.textContent = target.toLocaleString();
        }
    }
    requestAnimationFrame(step);
});
</script>

        </main>
    </div>
</body>
</html>