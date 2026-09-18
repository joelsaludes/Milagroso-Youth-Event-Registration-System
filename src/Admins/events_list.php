<?php
$pageTitle = "Events Management";
require_once 'admin_header.php';

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_GET['delete_id'])) {
    $deleteId = intval($_GET['delete_id']);

    $participantsQ = $conn->prepare("SELECT u.user_id, u.email, u.first_name, e.event_title FROM event_applications ea INNER JOIN users u ON u.user_id = ea.user_id INNER JOIN events e ON e.event_id = ea.event_id WHERE ea.event_id = ? AND ea.application_status = 'Approved'");
    $participantsQ->bind_param("i", $deleteId);
    $participantsQ->execute();
    $partsRes = $participantsQ->get_result();

    if ($partsRes->num_rows > 0) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'milagrosoeventregistration@gmail.com';
            $mail->Password   = 'xmcxzymummieddsj';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->SMTPOptions = array('ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true));
            $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
            $mail->isHTML(true);

            while ($p = $partsRes->fetch_assoc()) {
                $recipientEmail = $p['email'];
                $subject = "Event Cancelled: " . $p['event_title'];
                $plainMessage = "Hello " . $p['first_name'] . ",\n\nWe regret to inform you that the event '" . $p['event_title'] . "' has been cancelled.";

                $mail->clearAddresses();
                $mail->addAddress($recipientEmail, $p['first_name']);
                $mail->Subject = $subject;
                $mail->Body = '
                <!DOCTYPE html>
                <html>
                <body style="margin: 0; padding: 0; background-color: #f4f7f6; font-family: sans-serif;">
                    <div style="max-width: 600px; margin: 40px auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                        <div style="background-color: #dc2626; padding: 20px; text-align: center;">
                            <h2 style="color: #ffffff; margin: 0;">Notice of Cancellation</h2>
                        </div>
                        <div style="padding: 30px; color: #334155; line-height: 1.6;">
                            <p>Hello <strong>' . htmlspecialchars($p['first_name']) . '</strong>,</p>
                            <p>We regret to inform you that the upcoming event <strong>' . htmlspecialchars($p['event_title']) . '</strong> has been officially cancelled by the administration.</p>
                            <p>We apologize for any inconvenience this may cause and thank you for your understanding.</p>
                            <p style="margin-top: 30px; font-size: 14px; color: #64748b;">Best regards,<br><strong>Milagroso Youth Event Registration Team</strong></p>
                        </div>
                    </div>
                </body>
                </html>';

                $mail->send();

                $logStmt = $conn->prepare("INSERT INTO email_logs (user_id, event_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, ?, 'Event Cancelled', ?, ?, 'Sent')");
                $logStmt->bind_param("iisss", $p['user_id'], $deleteId, $recipientEmail, $subject, $plainMessage);
                $logStmt->execute();
                $logStmt->close();
            }
        } catch (Exception $e) {}
    }
    $participantsQ->close();

    $delStmt = $conn->prepare("DELETE FROM events WHERE event_id = ?");
    $delStmt->bind_param("i", $deleteId);
    $delStmt->execute();
    $delStmt->close();
    
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Deleted!',
                text: 'Event removed and participants notified of cancellation.',
                icon: 'success',
                confirmButtonColor: '#f25c43'
            }).then(() => {
                window.location.href = 'events_list.php';
            });
        });
    </script>";
}

$categoriesQuery = $conn->query("SELECT * FROM event_categories WHERE is_active = 1");

$search = trim($_GET['search'] ?? '');
$categoryFilter = intval($_GET['category'] ?? 0);

$queryStr = "SELECT e.*, c.category_name, 
             (SELECT COUNT(*) FROM event_applications ea WHERE ea.event_id = e.event_id AND ea.application_status = 'Approved') AS total_approved 
             FROM events e 
             LEFT JOIN event_categories c ON c.category_id = e.category_id 
             WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $queryStr .= " AND (e.event_title LIKE ? OR e.location LIKE ?)";
    $searchTerm = "%{$search}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

if ($categoryFilter > 0) {
    $queryStr .= " AND e.category_id = ?";
    $params[] = $categoryFilter;
    $types .= "i";
}

$queryStr .= " ORDER BY e.event_date DESC";

$stmt = $conn->prepare($queryStr);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$eventsResult = $stmt->get_result();
?>

<link rel="stylesheet" href="../../CSS/Admins/events.css">
<style>
/* Strict responsive safety rules to prevent right-side overflows and cutouts */
html, body {
    max-width: 100%;
    overflow-x: hidden !important;
}

.events-page-container, 
.toolbar-card, 
.events-content-card {
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
}

.table-responsive {
    width: 100% !important;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
</style>

<div class="events-page-container">
    <div class="page-header-actions">
        <div>
            <h2>Manage Events</h2>
            <p>Create, publish, and track community events, schedules, and team assignments.</p>
        </div>
        <a href="create_event.php" class="btn-primary-action">
            <i class="fa-solid fa-plus"></i> Create New Event
        </a>
    </div>

    <div class="toolbar-card">
        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="liveSearchInput" placeholder="Live search by event title or venue..." value="<?= htmlspecialchars($search) ?>">
        </div>

        <div class="filter-group">
            <select id="categoryFilter" onchange="filterEvents()">
                <option value="0">All Categories</option>
                <?php while ($cat = $categoriesQuery->fetch_assoc()): ?>
                    <option value="<?= $cat['category_id'] ?>" <?= ($categoryFilter == $cat['category_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>

    <div class="events-content-card">
        <div class="table-responsive">
            <table class="admin-data-table" id="eventsTable">
                <thead>
                    <tr>
                        <th>Event Info</th>
                        <th>Category</th>
                        <th>Date & Time</th>
                        <th>Venue</th>
                        <th>Slots / Capacity</th>
                        <th>Participation</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($eventsResult && $eventsResult->num_rows > 0): ?>
                        <?php while ($event = $eventsResult->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="event-title-cell">
                                        <strong><?= htmlspecialchars($event['event_title']) ?></strong>
                                        <span><?= htmlspecialchars($event['short_description'] ?? 'No description provided.') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-category"><?= htmlspecialchars($event['category_name'] ?? 'General') ?></span>
                                </td>
                                <td>
                                    <div class="date-time-cell">
                                        <span><i class="fa-regular fa-calendar"></i> <?= date('M d, Y', strtotime($event['event_date'])) ?></span>
                                        <span><i class="fa-regular fa-clock"></i> <?= date('h:i A', strtotime($event['start_time'])) ?></span>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($event['location']) ?></td>
                                <td>
                                    <div class="slots-cell">
                                        <strong><?= $event['total_approved'] ?> / <?= $event['maximum_participants'] ?></strong>
                                        <div class="progress-bar-bg">
                                            <?php 
                                                $percent = ($event['maximum_participants'] > 0) ? min(100, ($event['total_approved'] / $event['maximum_participants']) * 100) : 0;
                                            ?>
                                            <div class="progress-bar-fill" style="width: <?= $percent ?>%;"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                        $pType = ($event['participation_type'] === '0' || empty($event['participation_type'])) ? 'Individual' : $event['participation_type'];
                                    ?>
                                    <span class="badge-type <?= strtolower($pType) ?>">
                                        <?= htmlspecialchars($pType) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-status status-<?= strtolower($event['event_status']) ?>">
                                        <?= htmlspecialchars($event['event_status']) ?>
                                    </span>
                                </td>
                                <td class="text-right">
                                    <div class="action-buttons-group">
                                        <a href="manage_event.php?id=<?= $event['event_id'] ?>" class="btn-icon manage" title="Manage Event">
                                            <i class="fa-solid fa-gear"></i>
                                        </a>
                                        <a href="edit_event.php?id=<?= $event['event_id'] ?>" class="btn-icon edit" title="Edit Event">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <button type="button" class="btn-icon delete delete-event-btn" data-id="<?= $event['event_id'] ?>" title="Delete Event">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty-table-state">
                                <i class="fa-regular fa-calendar-xmark"></i>
                                <p>No events found matching your criteria.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const searchInput = document.getElementById('liveSearchInput');
    const categorySelect = document.getElementById('categoryFilter');

    function filterEvents() {
        const query = searchInput.value;
        const catId = categorySelect.value;
        window.location.href = `events_list.php?search=${encodeURIComponent(query)}&category=${catId}`;
    }

    let searchTimer;
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            filterEvents();
        }, 400);
    });

    document.querySelectorAll('.delete-event-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const eventId = this.getAttribute('data-id');
            Swal.fire({
                title: 'Delete Event?',
                text: 'This will permanently remove the event and automatically email all registered participants regarding the cancellation.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, Delete',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `events_list.php?delete_id=${eventId}`;
                }
            });
        });
    });
</script>