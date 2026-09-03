<?php
$pageTitle = "Edit Event";
require_once 'admin_header.php';

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$eventId = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ?");
$stmt->bind_param("i", $eventId);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    echo "<script>window.location.href='events_list.php';</script>";
    exit();
}

$error = '';
$categories = $conn->query("SELECT * FROM event_categories WHERE is_active = 1");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['event_title'] ?? '');
    $categoryId = intval($_POST['category_id'] ?? 0);
    $shortDesc = trim($_POST['short_description'] ?? '');
    $description = trim($_POST['event_description'] ?? '');
    $eventDate = $_POST['event_date'] ?? '';
    $startTime = $_POST['start_time'] ?? '';
    $endTime = $_POST['end_time'] ?? null;
    $location = trim($_POST['location'] ?? '');
    $regStart = $_POST['registration_start'] ?? '';
    $regDeadline = $_POST['registration_deadline'] ?? '';
    $maxParticipants = intval($_POST['maximum_participants'] ?? 0);
    
    $participationType = isset($_POST['participation_type']) ? trim($_POST['participation_type']) : 'Individual';

    $regMethod = $_POST['registration_method'] ?? 'Requires Approval';
    $eventStatus = $_POST['event_status'] ?? 'Upcoming';
    $registrationStatus = $_POST['registration_status'] ?? 'Open';
    $organizerName = trim($_POST['organizer_name'] ?? 'Milagroso Youth Council');
    $minAge = intval($_POST['minimum_age'] ?? 12);
    $maxAge = intval($_POST['maximum_age'] ?? 30);
    $dressCode = trim($_POST['dress_code'] ?? 'Casual / Comfortable');
    $whatToBring = trim($_POST['what_to_bring'] ?? 'Valid ID, Water Bottle');
    $contactPerson = trim($_POST['contact_person'] ?? 'SK Chairperson');
    $isPublished = isset($_POST['is_published']) ? 1 : 0;

    if (empty($title) || empty($eventDate) || empty($startTime) || empty($location) || $maxParticipants <= 0) {
        $error = "Please fill in all required fields.";
    } else {
        $updateStmt = $conn->prepare("UPDATE events SET category_id = ?, event_title = ?, short_description = ?, event_description = ?, event_date = ?, start_time = ?, end_time = ?, location = ?, registration_start = ?, registration_deadline = ?, maximum_participants = ?, participation_type = ?, registration_method = ?, event_status = ?, registration_status = ?, organizer_name = ?, minimum_age = ?, maximum_age = ?, dress_code = ?, what_to_bring = ?, contact_person = ?, is_published = ? WHERE event_id = ?");
        
        $updateStmt->bind_param("isssssssssisssssiisssii", 
            $categoryId,        // i
            $title,              // s
            $shortDesc,          // s
            $description,        // s
            $eventDate,           // s
            $startTime,           // s
            $endTime,             // s
            $location,            // s
            $regStart,            // s
            $regDeadline,         // s
            $maxParticipants,     // i
            $participationType,   // s  <-- this is the one that was broken
            $regMethod,           // s
            $eventStatus,         // s
            $registrationStatus,  // s
            $organizerName,       // s
            $minAge,              // i
            $maxAge,              // i
            $dressCode,           // s
            $whatToBring,         // s
            $contactPerson,       // s
            $isPublished,         // i
            $eventId              // i
        );

        if ($updateStmt->execute()) {
            $updateStmt->close();

            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Updated!',
                        text: 'Event successfully saved as " . $participationType . "!',
                        icon: 'success',
                        confirmButtonColor: '#f25c43'
                    }).then(() => {
                        window.location.href = 'events_list.php';
                    });
                });
            </script>";
        } else {
            $error = "Failed to update event: " . $conn->error;
            $updateStmt->close();
        }
    }
}
?>

<link rel="stylesheet" href="../../CSS/Admins/events.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="form-container-card">
    <div class="form-header">
        <h2>Edit Event: <?= htmlspecialchars($event['event_title']) ?></h2>
        <p>Update parameters and status for this community activity.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert-box error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="edit_event.php?id=<?= $eventId ?>" method="POST" class="admin-form">
        <div class="form-row">
            <div class="form-group span-2">
                <label for="event_title">Event Title *</label>
                <input type="text" id="event_title" name="event_title" required value="<?= htmlspecialchars($event['event_title']) ?>">
            </div>
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= $cat['category_id'] ?>" <?= ($event['category_id'] == $cat['category_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['category_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="short_description">Short Description</label>
            <input type="text" id="short_description" name="short_description" value="<?= htmlspecialchars($event['short_description'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="event_description">Full Description *</label>
            <textarea id="event_description" name="event_description" rows="5" required><?= htmlspecialchars($event['event_description']) ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="event_date">Event Date *</label>
                <div class="input-with-icon">
                    <input type="date" id="event_date" name="event_date" required value="<?= $event['event_date'] ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="start_time">Start Time *</label>
                <div class="input-with-icon">
                    <input type="time" id="start_time" name="start_time" required value="<?= $event['start_time'] ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="end_time">End Time</label>
                <div class="input-with-icon">
                    <input type="time" id="end_time" name="end_time" value="<?= $event['end_time'] ?? '' ?>">
                </div>
            </div>
        </div>

        <div class="form-group">
            <label for="location">Venue / Location *</label>
            <input type="text" id="location" name="location" required value="<?= htmlspecialchars($event['location']) ?>">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="registration_start">Registration Start *</label>
                <div class="input-with-icon">
                    <input type="datetime-local" id="registration_start" name="registration_start" required value="<?= !empty($event['registration_start']) ? date('Y-m-d\TH:i', strtotime($event['registration_start'])) : '' ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="registration_deadline">Registration Deadline *</label>
                <div class="input-with-icon">
                    <input type="datetime-local" id="registration_deadline" name="registration_deadline" required value="<?= !empty($event['registration_deadline']) ? date('Y-m-d\TH:i', strtotime($event['registration_deadline'])) : '' ?>">
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="organizer_name">Organizer</label>
                <input type="text" id="organizer_name" name="organizer_name" value="<?= htmlspecialchars(!empty($event['organizer_name']) ? $event['organizer_name'] : 'Milagroso Youth Council') ?>">
            </div>
            <div class="form-group">
                <label for="minimum_age">Minimum Age</label>
                <input type="number" id="minimum_age" name="minimum_age" value="<?= intval($event['minimum_age'] ?? 12) ?>">
            </div>
            <div class="form-group">
                <label for="maximum_age">Maximum Age</label>
                <input type="number" id="maximum_age" name="maximum_age" value="<?= intval($event['maximum_age'] ?? 30) ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="dress_code">Dress Code</label>
                <input type="text" id="dress_code" name="dress_code" value="<?= htmlspecialchars(!empty($event['dress_code']) ? $event['dress_code'] : 'Casual / Comfortable') ?>">
            </div>
            <div class="form-group">
                <label for="what_to_bring">What to Bring</label>
                <input type="text" id="what_to_bring" name="what_to_bring" value="<?= htmlspecialchars(!empty($event['what_to_bring']) ? $event['what_to_bring'] : 'Valid ID, Water Bottle') ?>">
            </div>
            <div class="form-group">
                <label for="contact_person">Contact Person</label>
                <input type="text" id="contact_person" name="contact_person" value="<?= htmlspecialchars(!empty($event['contact_person']) ? $event['contact_person'] : 'SK Chairperson') ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="maximum_participants">Maximum Slots *</label>
                <input type="number" id="maximum_participants" name="maximum_participants" min="1" required value="<?= $event['maximum_participants'] ?>">
            </div>
            <div class="form-group">
                <label for="event_status">Event Status</label>
                <select id="event_status" name="event_status">
                    <option value="Upcoming" <?= (($event['event_status'] ?? '') === 'Upcoming') ? 'selected' : '' ?>>Upcoming</option>
                    <option value="Ongoing" <?= (($event['event_status'] ?? '') === 'Ongoing') ? 'selected' : '' ?>>Ongoing</option>
                    <option value="Completed" <?= (($event['event_status'] ?? '') === 'Completed') ? 'selected' : '' ?>>Completed</option>
                    <option value="Cancelled" <?= (($event['event_status'] ?? '') === 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="form-group">
                <label for="registration_status">Registration Status</label>
                <select id="registration_status" name="registration_status">
                    <option value="Open" <?= (($event['registration_status'] ?? '') === 'Open') ? 'selected' : '' ?>>Open</option>
                    <option value="Not Yet Open" <?= (($event['registration_status'] ?? '') === 'Not Yet Open') ? 'selected' : '' ?>>Not Yet Open</option>
                    <option value="Full" <?= (($event['registration_status'] ?? '') === 'Full') ? 'selected' : '' ?>>Full</option>
                    <option value="Closed" <?= (($event['registration_status'] ?? '') === 'Closed') ? 'selected' : '' ?>>Closed</option>
                </select>
            </div>
        </div>
   
        <div class="form-row">
            <div class="form-group">
                <label for="registration_method">Registration Method</label>
                <select id="registration_method" name="registration_method">
                    <option value="Requires Approval" <?= (($event['registration_method'] ?? '') === 'Requires Approval') ? 'selected' : '' ?>>Requires Approval</option>
                    <option value="Instant Registration" <?= (($event['registration_method'] ?? '') === 'Instant Registration') ? 'selected' : '' ?>>Instant Registration</option>
                </select>
            </div>
            <div class="form-group">
                <label for="participation_type">Participation Type</label>
                <select id="participation_type" name="participation_type">
                    <option value="Individual" <?= ($event['participation_type'] === 'Individual') ? 'selected' : '' ?>>Individual</option>
                    <option value="Team-Based" <?= ($event['participation_type'] === 'Team-Based') ? 'selected' : '' ?>>Team-Based</option>
                </select>
            </div>
            <div class="form-group checkbox-group" style="display: flex; align-items: center; padding-top: 25px;">
                <label>
                    <input type="checkbox" name="is_published" value="1" <?= (($event['is_published'] ?? 0) == 1) ? 'checked' : '' ?>> Published on user portal
                </label>
            </div>
        </div>

        <div class="form-actions">
            <a href="events_list.php" class="btn-cancel">Cancel</a>
            <button type="submit" class="btn-submit">Save Changes</button>
        </div>
    </form>
</div>

        </main>
    </div>
</body>
</html>