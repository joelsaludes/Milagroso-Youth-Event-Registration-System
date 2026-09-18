<?php
session_start();
require_once '../../Database/db_connection.php';
require_once '../system_settings.php';

require_once '../../PHPMailer/src/Exception.php';
require_once '../../PHPMailer/src/PHPMailer.php';
require_once '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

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

$eventId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

function asset_path($path) {
    if (empty($path)) return '';
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return '../../' . ltrim($path, '/');
}

$systemLogo = asset_path(setting('system_logo'));
$favicon = asset_path(setting('favicon'));

$event = null;
if ($eventId > 0) {
    $stmt = $conn->prepare("
        SELECT e.*, c.category_name,
        (SELECT COUNT(*) FROM event_applications ea WHERE ea.event_id = e.event_id AND ea.application_status = 'Approved') AS approved_count
        FROM events e
        LEFT JOIN event_categories c ON c.category_id = e.category_id
        WHERE e.event_id = ? AND e.is_published = 1
    ");
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 1) {
        $event = $res->fetch_assoc();
    }
    $stmt->close();
}

if (!$event) {
    header("Location: events.php");
    exit();
}

$user = null;
$uStmt = $conn->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
$uStmt->bind_param("i", $userId);
$uStmt->execute();
$uRes = $uStmt->get_result();
if ($uRes->num_rows === 1) {
    $user = $uRes->fetch_assoc();
}
$uStmt->close();

$existingApp = null;
$appStmt = $conn->prepare("SELECT * FROM event_applications WHERE event_id = ? AND user_id = ? LIMIT 1");
$appStmt->bind_param("ii", $eventId, $userId);
$appStmt->execute();
$appRes = $appStmt->get_result();
if ($appRes->num_rows === 1) {
    $existingApp = $appRes->fetch_assoc();
}
$appStmt->close();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($event['registration_status'] !== 'Open') {
        $error = "Registration for this event is currently " . strtolower($event['registration_status']) . ".";
    } elseif ($existingApp) {
        $error = "You have already applied for this event.";
    } else {
        $emergencyName = trim($_POST['emergency_contact_name'] ?? '');
        $emergencyNumber = trim($_POST['emergency_contact_number'] ?? '');
        $shirtSize = trim($_POST['shirt_size'] ?? 'Not Applicable');
        $joinedBefore = trim($_POST['joined_event_before'] ?? 'No');
        $reason = trim($_POST['reason_for_joining'] ?? '');
        $termsAgreed = isset($_POST['terms_agreed']) ? 1 : 0;

        $initialStatus = ($event['registration_method'] === 'Instant Registration') ? 'Approved' : 'Pending';

        if (empty($emergencyName) || empty($emergencyNumber)) {
            $error = "Please provide emergency contact details.";
        } elseif (!$termsAgreed) {
            $error = "You must agree to the event terms and conditions.";
        } else {
            $reviewedAtValue = ($initialStatus === 'Approved') ? date('Y-m-d H:i:s') : null;

            $insStmt = $conn->prepare("
                INSERT INTO event_applications (
                    event_id,
                    user_id,
                    application_status,
                    emergency_contact_name,
                    emergency_contact_number,
                    shirt_size,
                    joined_event_before,
                    reason_for_joining,
                    terms_agreed,
                    reviewed_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
            ");
            $insStmt->bind_param("iisssssss", $eventId, $userId, $initialStatus, $emergencyName, $emergencyNumber, $shirtSize, $joinedBefore, $reason, $reviewedAtValue);

            if ($insStmt->execute()) {
                $appId = $conn->insert_id;
                
                $notifTitle = ($initialStatus === 'Approved') ? "Registration Successful" : "Application Submitted";
                $notifMsg = ($initialStatus === 'Approved') 
                    ? "Your registration for \"" . $event['event_title'] . "\" has been approved instantly." 
                    : "Your application for \"" . $event['event_title'] . "\" has been submitted and is pending review.";
                
                $nStmt = $conn->prepare("INSERT INTO notifications (notification_type, title, message, event_id, application_id, created_by) VALUES (?, ?, ?, ?, ?, 1)");
                $notifTypeVal = ($initialStatus === 'Approved') ? 'Application Approved' : 'Application Submitted';
                $nStmt->bind_param("sssii", $notifTypeVal, $notifTitle, $notifMsg, $eventId, $appId);
                $nStmt->execute();
                $notifId = $conn->insert_id;
                $nStmt->close();

                $nrStmt = $conn->prepare("INSERT INTO notification_recipients (notification_id, user_id, delivery_status, is_read) VALUES (?, ?, 'Delivered', 0)");
                $nrStmt->bind_param("ii", $notifId, $userId);
                $nrStmt->execute();
                $nrStmt->close();

                if ($initialStatus === 'Pending') {
                    $adminQuery = mysqli_query($conn, "SELECT email, first_name FROM admins WHERE account_status = 'Active'");
                    if ($adminQuery && mysqli_num_rows($adminQuery) > 0) {
                        $systemName = setting('system_name') ?? 'Milagroso Youth System';
                        $applicantFullName = htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                        $eventTitle = htmlspecialchars($event['event_title']);
                        $submissionDate = date('F d, Y g:i A');

                        while ($admin = mysqli_fetch_assoc($adminQuery)) {
                            $mail = new PHPMailer(true);
                            try {
                                $mail->isSMTP();
                                $mail->Host       = 'smtp.gmail.com';
                                $mail->SMTPAuth   = true;
                                $mail->Username   = 'milagrosoeventregistration@gmail.com';
                                $mail->Password   = 'xmcxzymummieddsj';
                                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                                $mail->Port       = 587;
                                $mail->SMTPOptions = array(
                                    'ssl' => array(
                                        'verify_peer' => false,
                                        'verify_peer_name' => false,
                                        'allow_self_signed' => true
                                    )
                                );

                                $mail->setFrom('milagrosoeventregistration@gmail.com', $systemName);
                                $mail->addAddress($admin['email'], $admin['first_name']);

                                $mail->isHTML(true);
                                $mail->Subject = '[Action Required] New Event Registration Pending Review - ' . $event['event_title'];
                                $mail->Body    = '
                                <!DOCTYPE html>
                                <html>
                                <head><meta charset="UTF-8"><title>Administrative Review Notice</title></head>
                                <body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: \'Segoe UI\', Helvetica, Arial, sans-serif;">
                                    <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 640px; background-color: #ffffff; margin: 40px auto; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08); border: 1px solid #e2e8f0;">
                                        <tr>
                                            <td style="background-color: #0f172a; padding: 32px 40px; text-align: left;">
                                                <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 1.5px; color: #38bdf8; font-weight: 700; display: block; margin-bottom: 6px;">Administrative Briefing</span>
                                                <h1 style="color: #ffffff; margin: 0; font-size: 20px; font-weight: 600;">New Application Pending Review</h1>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td style="padding: 40px; color: #334155;">
                                                <p style="margin-top: 0; font-size: 15px; color: #1e293b; font-weight: 600;">Dear ' . htmlspecialchars($admin['first_name']) . ',</p>
                                                <p style="line-height: 1.6; font-size: 14px; color: #475569; margin-bottom: 24px;">
                                                    A new participant registration application has been formally submitted and is awaiting review within the <strong>' . htmlspecialchars($systemName) . '</strong> portal.
                                                </p>
                                                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 24px;">
                                                    <tr>
                                                        <td style="padding: 20px;">
                                                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                                                <tr>
                                                                    <td style="padding: 6px 0; font-size: 13px; color: #64748b; width: 140px; font-weight: 600;">Applicant Name:</td>
                                                                    <td style="padding: 6px 0; font-size: 13px; color: #0f172a; font-weight: 700;">' . $applicantFullName . '</td>
                                                                </tr>
                                                                <tr>
                                                                    <td style="padding: 6px 0; font-size: 13px; color: #64748b; font-weight: 600;">Target Event:</td>
                                                                    <td style="padding: 6px 0; font-size: 13px; color: #0f172a; font-weight: 700;">' . $eventTitle . '</td>
                                                                </tr>
                                                                <tr>
                                                                    <td style="padding: 6px 0; font-size: 13px; color: #64748b; font-weight: 600;">Submission Date:</td>
                                                                    <td style="padding: 6px 0; font-size: 13px; color: #0f172a; font-weight: 600;">' . $submissionDate . '</td>
                                                                </tr>
                                                            </table>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </td>
                                        </tr>
                                    </table>
                                </body>
                                </html>';
                                $mail->send();
                            } catch (Exception $e) {}
                        }
                    }
                }

                $success = ($initialStatus === 'Approved') ? "Successfully registered for the event!" : "Application submitted successfully!";
                $existingApp = ['application_status' => $initialStatus];
            } else {
                $error = "Failed to submit application. Please try again.";
            }
            $insStmt->close();
        }
    }
}

$unreadNotifCount = 0;
$notifStmt = $conn->prepare("SELECT COUNT(*) AS unread FROM notification_recipients WHERE user_id = ? AND is_read = 0");
$notifStmt->bind_param("i", $userId);
$notifStmt->execute();
if ($notifRow = $notifStmt->get_result()->fetch_assoc()) {
    $unreadNotifCount = (int) $notifRow['unread'];
}
$notifStmt->close();

$evImg = asset_path($event['event_image']);
$approvedCount = (int) $event['approved_count'];
$maxParticipants = (int) $event['maximum_participants'];
$dateObj = strtotime($event['event_date']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply to Join | <?= setting_html('system_name') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (!empty($favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="../../CSS/Users/apply-event.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

    <main class="main-apply-container">
        <div class="back-link-wrapper">
            <a href="event-details.php?id=<?= $eventId ?>"><i class="fa-solid fa-arrow-left"></i> Back to Event Details</a>
        </div>

        <div class="apply-header-row">
            <div>
                <h1>Apply to Join</h1>
                <p><?= htmlspecialchars($event['event_title']) ?></p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert-message error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="apply-grid-layout">
            <div class="left-form-content">
                <div class="form-section-card">
                    <h2><i class="fa-regular fa-file-lines"></i> Application Form</h2>
                    <p class="section-desc">Please fill out the form below to register for this event.</p>

                    <?php if ($event['registration_status'] !== 'Open'): ?>
                        <div class="already-applied-banner" style="background: #fef2f2; border-color: #fecaca; color: #991b1b;">
                            <i class="fa-solid fa-triangle-exclamation" style="color: #dc2626;"></i>
                            <div>
                                <h3>Registration is <?= htmlspecialchars($event['registration_status']) ?></h3>
                                <p>You cannot submit an application at this time.</p>
                            </div>
                        </div>
                    <?php elseif ($existingApp): ?>
                        <div class="already-applied-banner">
                            <i class="fa-solid fa-circle-check"></i>
                            <div>
                                <h3>Application Already Submitted</h3>
                                <p>Your status is currently: <strong><?= htmlspecialchars($existingApp['application_status']) ?></strong></p>
                            </div>
                        </div>
                    <?php else: ?>
                        <form action="apply-event.php?id=<?= $eventId ?>" method="POST" id="applyForm">
                            <h3 class="group-title">Personal Information</h3>
                            <div class="form-row-grid">
                                <div class="form-group">
                                    <label>First Name</label>
                                    <input type="text" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" readonly class="readonly-input">
                                </div>
                                <div class="form-group">
                                    <label>Last Name</label>
                                    <input type="text" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" readonly class="readonly-input">
                                </div>
                            </div>

                            <div class="form-row-grid">
                                <div class="form-group">
                                    <label>Emergency Contact Name</label>
                                    <input type="text" name="emergency_contact_name" placeholder="Enter emergency contact name" required>
                                </div>
                                <div class="form-group">
                                    <label>Emergency Contact Number</label>
                                    <input type="text" name="emergency_contact_number" placeholder="09XXXXXXXXX" maxlength="11" required>
                                </div>
                            </div>

                            <div class="form-row-grid">
                                <div class="form-group">
                                    <label>Shirt Size</label>
                                    <select name="shirt_size">
                                        <option value="Not Applicable">Not Applicable</option>
                                        <option value="XS">XS</option>
                                        <option value="S">Small (S)</option>
                                        <option value="M" selected>Medium (M)</option>
                                        <option value="L">Large (L)</option>
                                        <option value="XL">XL</option>
                                        <option value="XXL">XXL</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Have you joined this event before?</label>
                                    <select name="joined_event_before">
                                        <option value="No">No, this is my first time</option>
                                        <option value="Yes">Yes, I joined before</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group full-span" style="margin-top: 1.0rem;">
                                <label>Why do you want to join this event? (Optional)</label>
                                <textarea name="reason_for_joining" rows="3" placeholder="Share your motivation..."></textarea>
                            </div>

                            <h3 class="group-title" style="margin-top: 1.5rem;">Terms and Conditions</h3>
                            <div class="terms-checkbox-group">
                                <input type="checkbox" id="terms_agreed" name="terms_agreed" value="1" required>
                                <label for="terms_agreed">I have read and agree to the event terms and conditions. <a href="terms.php" target="_self">View Terms</a></label>
                            </div>

                            <button type="submit" class="btn-submit-application">
                                <i class="fa-solid fa-paper-plane"></i> <?= ($event['registration_method'] === 'Instant Registration') ? 'Complete Registration' : 'Submit Application' ?>
                            </button>
                            <p class="admin-review-note">
                                <i class="fa-solid fa-shield-halved"></i> 
                                <?= ($event['registration_method'] === 'Instant Registration') ? 'This event uses instant registration. You will be approved immediately.' : 'Your application will be reviewed by the admin.' ?>
                            </p>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="right-summary-content">
                <div class="summary-card">
                    <h3>Event Summary</h3>
                    <?php if (!empty($evImg)): ?>
                        <div class="summary-img"><img src="<?= htmlspecialchars($evImg, ENT_QUOTES, 'UTF-8') ?>" alt="Event"></div>
                    <?php endif; ?>
                    <h4><?= htmlspecialchars($event['event_title']) ?></h4>
                    <ul class="summary-meta-list">
                        <li><i class="fa-regular fa-calendar"></i> <?= date('F d, Y (D)', $dateObj) ?></li>
                        <li><i class="fa-regular fa-clock"></i> <?= date('g:i A', strtotime($event['start_time'])) ?></li>
                        <li><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($event['location']) ?></li>
                        <li><i class="fa-solid fa-users"></i> <?= number_format($approvedCount) ?> / <?= number_format($maxParticipants) ?> slots filled</li>
                    </ul>
                </div>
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
                <span class="notification-badge"><?= $unreadNotifCount ?></span>
            <?php endif; ?>
            <span>Notifications</span>
        </a>
        <a href="profile.php" class="nav-item">
            <i class="fa-solid fa-user"></i>
            <span>Profile</span>
        </a>
    </nav>

    <?php if (!empty($success)): ?>
    <script>
        Swal.fire({
            title: "<?= ($event['registration_method'] === 'Instant Registration') ? 'Registration Successful!' : 'Application Submitted!' ?>",
            text: "<?= ($event['registration_method'] === 'Instant Registration') ? 'You have successfully joined the event instantly.' : 'Your application has been successfully submitted and is pending admin review.' ?>",
            icon: "success",
            confirmButtonText: "View Event Details"
        }).then((result) => {
            window.location.href = "event-details.php?id=<?= $eventId ?>";
        });
    </script>
    <?php endif; ?>
</body>
</html>