<?php
$pageTitle = "Create Event";
require_once 'admin_header.php';

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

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
    $participationType = $_POST['participation_type'] ?? 'Individual';
    $regMethod = $_POST['registration_method'] ?? 'Requires Approval';
    $registrationStatus = $_POST['registration_status'] ?? 'Open';
    $organizerName = trim($_POST['organizer_name'] ?? 'Milagroso Youth Council');
    $minAge = intval($_POST['minimum_age'] ?? 12);
    $maxAge = intval($_POST['maximum_age'] ?? 30);
    $dressCode = trim($_POST['dress_code'] ?? 'Casual / Comfortable');
    $whatToBring = trim($_POST['what_to_bring'] ?? 'Valid ID, Water Bottle');
    $contactPerson = trim($_POST['contact_person'] ?? 'SK Chairperson');
    $isPublished = isset($_POST['is_published']) ? 1 : 0;
    $adminId = $_SESSION['admin_id'] ?? 1;

    $imagePath = null;
    if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['event_image']['tmp_name'];
        $fileName = time() . '_' . preg_replace("/[^a-zA-Z0-9._]/", "_", $_FILES['event_image']['name']);
        $uploadDir = '../../uploads/events/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        if (move_uploaded_file($fileTmp, $uploadDir . $fileName)) {
            $imagePath = 'uploads/events/' . $fileName;
        }
    }

    if (empty($title) || empty($eventDate) || empty($startTime) || empty($location) || $maxParticipants <= 0) {
        $error = "Please fill in all required fields properly.";
    } else {
        // Prevent duplicate events on the exact same date and start time
        $check_sql = "SELECT event_id FROM events WHERE event_date = ? AND start_time = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ss", $eventDate, $startTime);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error = "An event is already scheduled on this exact date and start time. Duplicate time slots are not allowed.";
            $check_stmt->close();
        } else {
            $check_stmt->close();

            $stmt = $conn->prepare("INSERT INTO events (category_id, event_title, short_description, event_description, event_image, event_date, start_time, end_time, location, organizer_name, contact_person, minimum_age, maximum_age, dress_code, what_to_bring, registration_start, registration_deadline, maximum_participants, participation_type, registration_method, registration_status, event_status, is_published, published_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Upcoming', ?, NOW(), ?)");
            
            $stmt->bind_param("issssssssssiissssisssii", $categoryId, $title, $shortDesc, $description, $imagePath, $eventDate, $startTime, $endTime, $location, $organizerName, $contactPerson, $minAge, $maxAge, $dressCode, $whatToBring, $regStart, $regDeadline, $maxParticipants, $participationType, $regMethod, $registrationStatus, $isPublished, $adminId);

            if ($stmt->execute()) {
                $newEventId = $stmt->insert_id;
                $stmt->close();

                $settingsQ = $conn->query("SELECT email_notifications_enabled, notify_new_event FROM system_settings WHERE setting_id = 1");
                $sysSet = $settingsQ ? $settingsQ->fetch_assoc() : null;

                if ($sysSet && $sysSet['email_notifications_enabled'] == 1 && $sysSet['notify_new_event'] == 1 && $isPublished == 1) {
                    $usersQ = $conn->query("SELECT user_id, email, first_name, last_name FROM users WHERE account_status = 'Active'");
                    if ($usersQ && $usersQ->num_rows > 0) {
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

                            while ($u = $usersQ->fetch_assoc()) {
                                $recipientEmail = $u['email'];
                                $subject = "Official Invitation: New Community Event - " . $title;
                                $plainMessage = "Dear " . $u['first_name'] . " " . $u['last_name'] . ",\n\nYou are cordially invited to participate in our newly launched community event: '" . $title . "'.\n\nDate: " . date('F j, Y', strtotime($eventDate)) . "\nVenue: " . $location . "\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council";

                                $mail->clearAddresses();
                                $mail->addAddress($recipientEmail, $u['first_name']);
                                $mail->Subject = $subject;
                                $mail->Body = '
                                <!DOCTYPE html>
                                <html>
                                <body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: Arial, sans-serif;">
                                    <div style="max-width: 600px; margin: 40px auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
                                        <div style="background-color: #0f172a; padding: 24px; text-align: center;">
                                            <h2 style="color: #ffffff; margin: 0; font-size: 20px;">Barangay Milagroso Youth Council</h2>
                                        </div>
                                        <div style="padding: 32px; color: #334155; line-height: 1.8;">
                                            <p style="font-size: 16px; margin-top: 0;">Dear <strong>' . htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) . '</strong>,</p>
                                            <p>We are pleased to formally announce and invite you to participate in our newly scheduled community activity: <strong>' . htmlspecialchars($title) . '</strong>.</p>
                                            <div style="background-color: #f1f5f9; padding: 16px; border-radius: 8px; border-left: 4px solid #f25c43; margin: 20px 0;">
                                                <p style="margin: 4px 0;"><strong>Event Date:</strong> ' . date('F j, Y', strtotime($eventDate)) . '</p>
                                                <p style="margin: 4px 0;"><strong>Venue / Location:</strong> ' . htmlspecialchars($location) . '</p>
                                                <p style="margin: 4px 0;"><strong>Registration Deadline:</strong> ' . date('F j, Y g:i A', strtotime($regDeadline)) . '</p>
                                            </div>
                                            <p>You may now log in to your youth portal account to review complete information and secure your registration slot.</p>
                                            <p style="margin-top: 32px; font-size: 14px; color: #64748b;">Respectfully yours,</p>
                                            <p style="font-size: 15px; font-weight: bold; color: #0f172a; margin: 0;">Milagroso Youth Council Administration</p>
                                        </div>
                                    </div>
                                </body>
                                </html>';
                                $mail->send();

                                $logStmt = $conn->prepare("INSERT INTO email_logs (user_id, event_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, ?, 'New Event', ?, ?, 'Sent')");
                                $logStmt->bind_param("iisss", $u['user_id'], $newEventId, $recipientEmail, $subject, $plainMessage);
                                $logStmt->execute();
                                $logStmt->close();
                            }
                        } catch (Exception $e) {}
                    }
                }

                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            title: 'Success!',
                            text: 'Event created and official announcements sent to all members.',
                            icon: 'success',
                            confirmButtonColor: '#f25c43'
                        }).then(() => {
                            window.location.href = 'events_list.php';
                        });
                    });
                </script>";
            } else {
                $error = "Database error: " . $conn->error;
                $stmt->close();
            }
        }
    }
}
?>

<link rel="stylesheet" href="../../CSS/Admins/events.css">
<style>
/* Defensive layout safety override to ensure full width without cutouts */
.form-container-card {
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
    margin: 0 auto;
}
</style>

<div class="form-container-card">
    <div class="form-header">
        <h2>Create New Community Event</h2>
        <p>Fill out parameters for new event under Barangay Milagroso Youth Council</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert-box error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="create_event.php" method="POST" enctype="multipart/form-data" class="admin-form">
        <div class="form-row">
            <div class="form-group span-2">
                <label for="event_title">Event Title *</label>
                <input type="text" id="event_title" name="event_title" required placeholder="e.g. Youth Leadership Summit 2026">
            </div>
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id">
                    <option value="">Select Category</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="short_description">Short Description (Card Subtitle)</label>
            <input type="text" id="short_description" name="short_description" placeholder="Brief summary...">
        </div>

        <div class="form-group">
            <label for="event_description">Full Description *</label>
            <textarea id="event_description" name="event_description" rows="5" required placeholder="Detailed overview..."></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="event_date">Event Date *</label>
                <div class="input-with-icon"><input type="date" id="event_date" name="event_date" required></div>
            </div>
            <div class="form-group">
                <label for="start_time">Start Time *</label>
                <div class="input-with-icon"><input type="time" id="start_time" name="start_time" required></div>
            </div>
            <div class="form-group">
                <label for="end_time">End Time</label>
                <div class="input-with-icon"><input type="time" id="end_time" name="end_time"></div>
            </div>
        </div>

        <div class="form-group">
            <label for="location">Venue / Location *</label>
            <input type="text" id="location" name="location" required placeholder="e.g. Barangay Hall">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="registration_start">Registration Start *</label>
                <div class="input-with-icon"><input type="datetime-local" id="registration_start" name="registration_start" required></div>
            </div>
            <div class="form-group">
                <label for="registration_deadline">Registration Deadline *</label>
                <div class="input-with-icon"><input type="datetime-local" id="registration_deadline" name="registration_deadline" required></div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="organizer_name">Organizer</label>
                <input type="text" id="organizer_name" name="organizer_name" value="Milagroso Youth Council">
            </div>
            <div class="form-group">
                <label for="minimum_age">Minimum Age</label>
                <input type="number" id="minimum_age" name="minimum_age" value="12">
            </div>
            <div class="form-group">
                <label for="maximum_age">Maximum Age</label>
                <input type="number" id="maximum_age" name="maximum_age" value="30">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="dress_code">Dress Code</label>
                <input type="text" id="dress_code" name="dress_code" value="Casual / Comfortable">
            </div>
            <div class="form-group">
                <label for="what_to_bring">What to Bring</label>
                <input type="text" id="what_to_bring" name="what_to_bring" value="Valid ID, Water Bottle">
            </div>
            <div class="form-group">
                <label for="contact_person">Contact Person</label>
                <input type="text" id="contact_person" name="contact_person" value="SK Chairperson">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="maximum_participants">Maximum Slots *</label>
                <input type="number" id="maximum_participants" name="maximum_participants" min="1" required value="50">
            </div>
            <div class="form-group">
                <label for="registration_status">Registration Status</label>
                <select id="registration_status" name="registration_status">
                    <option value="Open" selected>Open</option>
                    <option value="Not Yet Open">Not Yet Open</option>
                    <option value="Closed">Closed</option>
                </select>
            </div>
            <div class="form-group">
                <label for="registration_method">Registration Method</label>
                <select id="registration_method" name="registration_method">
                    <option value="Requires Approval" selected>Requires Approval</option>
                    <option value="Instant Registration">Instant Registration (Open)</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="participation_type">Participation Type</label>
                <select id="participation_type" name="participation_type">
                    <option value="Individual">Individual</option>
                    <option value="Team-Based">Team-Based</option>
                </select>
            </div>
            <div class="form-group checkbox-group">
                <label><input type="checkbox" name="is_published" value="1" checked> Publish immediately to users view</label>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group span-2">
                <label for="event_image">Event Banner Image</label>
                <div class="file-upload-wrapper">
                    <input type="file" id="event_image" name="event_image" accept="image/*" class="file-upload-input" onchange="updateFileName(this)">
                    <div class="file-upload-btn"><i class="fa-solid fa-cloud-arrow-up"></i> Browse File</div>
                    <span class="file-upload-name" id="fileNameDisplay">No file chosen</span>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <a href="events_list.php" class="btn-cancel">Cancel</a>
            <button type="submit" class="btn-submit">Publish Event</button>
        </div>
    </form>
</div>

<script>
function updateFileName(input) {
    const fileNameDisplay = document.getElementById('fileNameDisplay');
    if (input.files && input.files.length > 0) {
        fileNameDisplay.textContent = input.files[0].name;
    } else {
        fileNameDisplay.textContent = 'No file chosen';
    }
}
</script>