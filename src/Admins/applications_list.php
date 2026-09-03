<?php
$pageTitle = "Manage Applications";
require_once 'admin_header.php';

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_GET['action'], $_GET['id'])) {
    $action = $_GET['action'];
    $appId = intval($_GET['id']);
    $adminId = $_SESSION['admin_id'] ?? 1;

    $fetchQ = $conn->prepare("
        SELECT ea.*, u.email, u.first_name, u.last_name, e.event_title 
        FROM event_applications ea 
        INNER JOIN users u ON u.user_id = ea.user_id 
        INNER JOIN events e ON e.event_id = ea.event_id 
        WHERE ea.application_id = ?
    ");
    $fetchQ->bind_param("i", $appId);
    $fetchQ->execute();
    $appData = $fetchQ->get_result()->fetch_assoc();
    $fetchQ->close();

    if ($appData) {
        $newStatus = '';
        $alertTitle = '';
        $alertText = '';
        $emailType = '';

        if ($action === 'approve') {
            $newStatus = 'Approved';
            $alertTitle = 'Application Approved!';
            $alertText = 'The participant has been approved and notified.';
            $emailType = 'Application Approved';
        } elseif ($action === 'decline') {
            $newStatus = 'Declined';
            $alertTitle = 'Application Declined';
            $alertText = 'The participant has been declined.';
            $emailType = 'Application Declined';
        } elseif ($action === 'remove' || $action === 'cancel') {
            $newStatus = 'Cancelled';
            $alertTitle = 'Application Removed';
            $alertText = 'The application has been cancelled/removed.';
            $emailType = 'Application Cancelled';
        }

        if (!empty($newStatus)) {
            $upd = $conn->prepare("UPDATE event_applications SET application_status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE application_id = ?");
            $upd->bind_param("sii", $newStatus, $adminId, $appId);
            $upd->execute();
            $upd->close();

            $hist = $conn->prepare("INSERT INTO application_status_history (application_id, old_status, new_status, changed_by) VALUES (?, ?, ?, ?)");
            $hist->bind_param("issi", $appId, $appData['application_status'], $newStatus, $adminId);
            $hist->execute();
            $hist->close();

            $setQ = $conn->query("SELECT email_notifications_enabled, notify_application_approved, notify_application_declined FROM system_settings WHERE setting_id = 1");
            $sys = $setQ ? $setQ->fetch_assoc() : null;

            $sendEmailFlag = false;
            if ($sys && $sys['email_notifications_enabled'] == 1) {
                if ($newStatus === 'Approved' && $sys['notify_application_approved'] == 1) $sendEmailFlag = true;
                if ($newStatus === 'Declined' && $sys['notify_application_declined'] == 1) $sendEmailFlag = true;
            }

            if ($sendEmailFlag) {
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

                    $recipientEmail = $appData['email'];
                    $subject = "Event Application Update: " . $appData['event_title'];
                    $plainMsg = "Hello " . $appData['first_name'] . ", your application status for '" . $appData['event_title'] . "' is now " . $newStatus . ".";

                    $mail->addAddress($recipientEmail, $appData['first_name']);
                    $mail->Subject = $subject;
                    $mail->Body = '
                        <!DOCTYPE html>
                        <html>
                        <body style="margin: 0; padding: 0; background-color: #f4f7f6; font-family: sans-serif;">
                            <div style="max-width: 600px; margin: 40px auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                                <div style="background-color: #0f172a; padding: 20px; text-align: center;">
                                    <h2 style="color: #ffffff; margin: 0;">Milagroso Youth Event Registration</h2>
                                </div>
                                <div style="padding: 30px; color: #334155; line-height: 1.6;">
                                    <p>Hello <strong>' . htmlspecialchars($appData['first_name']) . '</strong>,</p>
                                    <p>Your application status for the event <strong>' . htmlspecialchars($appData['event_title']) . '</strong> has been updated to: <strong style="color: #f25c43;">' . $newStatus . '</strong>.</p>
                                    <p style="margin-top: 30px; font-size: 14px; color: #64748b;">Best regards,<br><strong>Milagroso Youth Event Registration Team</strong></p>
                                </div>
                            </div>
                        </body>
                        </html>';
                    $mail->send();

                    $log = $conn->prepare("INSERT INTO email_logs (user_id, event_id, application_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Sent')");
                    $log->bind_param("iiissss", $appData['user_id'], $appData['event_id'], $appId, $recipientEmail, $emailType, $subject, $plainMsg);
                    $log->execute();
                    $log->close();
                } catch (Exception $e) {}
            }

            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: '{$alertTitle}',
                        text: '{$alertText}',
                        icon: 'success',
                        confirmButtonColor: '#f25c43'
                    }).then(() => {
                        window.location.href = 'applications_list.php';
                    });
                });
            </script>";
        }
    }
}

$limit = 20;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$eventFilter = intval($_GET['event'] ?? 0);

$whereSql = " WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $whereSql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.contact_number LIKE ? OR e.event_title LIKE ?)";
    $searchTerm = "%" . $search . "%";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm];
    $types .= "sssss";
}

if (!empty($statusFilter)) {
    $whereSql .= " AND ea.application_status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

if ($eventFilter > 0) {
    $whereSql .= " AND ea.event_id = ?";
    $params[] = $eventFilter;
    $types .= "i";
}

$countQuery = "SELECT COUNT(*) AS total FROM event_applications ea INNER JOIN users u ON u.user_id = ea.user_id INNER JOIN events e ON e.event_id = ea.event_id" . $whereSql;
$countStmt = $conn->prepare($countQuery);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalRecords = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $limit);
$countStmt->close();

$queryStr = "
    SELECT ea.*, u.first_name, u.last_name, u.gender, u.birthday, u.barangay_address, u.purok, u.contact_number, u.email, u.profile_picture, u.youth_classification, u.sk_voter, e.event_title 
    FROM event_applications ea 
    INNER JOIN users u ON u.user_id = ea.user_id 
    INNER JOIN events e ON e.event_id = ea.event_id 
    " . $whereSql . " 
    ORDER BY ea.applied_at DESC 
    LIMIT ?, ?
";

$params[] = $offset;
$params[] = $limit;
$types .= "ii";

$stmt = $conn->prepare($queryStr);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$applicationsResult = $stmt->get_result();

$pendingCountQ = $conn->query("SELECT COUNT(*) AS cnt FROM event_applications WHERE application_status = 'Pending'");
$pendingCount = $pendingCountQ ? $pendingCountQ->fetch_assoc()['cnt'] : 0;

$eventsListQ = $conn->query("SELECT event_id, event_title FROM events ORDER BY event_date DESC");
?>

<link rel="stylesheet" href="../../CSS/Admins/applications.css">

<div class="applications-page-container">
    <div class="page-header-actions">
        <div>
            <h2>Manage Event Applications</h2>
            <p>Review participant registrations, verify profiles, and manage approvals.</p>
        </div>
        <div class="filter-badges-group">
            <a href="applications_list.php" class="filter-tab <?= empty($statusFilter) ? 'active' : '' ?>">All</a>
            <a href="applications_list.php?status=Pending" class="filter-tab <?= ($statusFilter === 'Pending') ? 'active' : '' ?>">
                Pending <span class="counter-bubble"><?= $pendingCount ?></span>
            </a>
            <a href="applications_list.php?status=Approved" class="filter-tab <?= ($statusFilter === 'Approved') ? 'active' : '' ?>">Approved</a>
            <a href="applications_list.php?status=Declined" class="filter-tab <?= ($statusFilter === 'Declined') ? 'active' : '' ?>">Declined</a>
        </div>
    </div>

    <div class="toolbar-card">
        <form method="GET" action="applications_list.php" class="toolbar-form" id="filterForm">
            <?php if (!empty($statusFilter)): ?>
                <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
            <?php endif; ?>
            
            <div class="search-input-wrapper">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" id="searchInput" placeholder="Live search applicant or event..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <div class="filter-group">
                <select name="event" onchange="this.form.submit()">
                    <option value="0">All Events</option>
                    <?php while ($ev = $eventsListQ->fetch_assoc()): ?>
                        <option value="<?= $ev['event_id'] ?>" <?= ($eventFilter == $ev['event_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ev['event_title']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </form>
    </div>

    <div class="applications-content-card">
        <div class="table-responsive">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>Participant</th>
                        <th>Event Applied</th>
                        <th>Classification</th>
                        <th>Emergency Contact</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($applicationsResult && $applicationsResult->num_rows > 0): ?>
                        <?php while ($app = $applicationsResult->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="participant-info-cell">
                                        <?php 
                                            $profPic = !empty($app['profile_picture']) ? '../../' . ltrim($app['profile_picture'], '/') : '../../public/default-avatar.png';
                                        ?>
                                        <img src="<?= htmlspecialchars($profPic) ?>" alt="Avatar" class="applicant-avatar" onerror="this.src='../../public/default-avatar.png'">
                                        <div>
                                            <a href="javascript:void(0);" onclick="openProfileModal(<?= htmlspecialchars(json_encode($app)) ?>)" class="applicant-name-link">
                                                <strong><?= htmlspecialchars($app['first_name'] . ' ' . $app['last_name']) ?></strong>
                                            </a>
                                            <span><?= htmlspecialchars($app['purok'] . ', ' . $app['barangay_address']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><strong><?= htmlspecialchars($app['event_title']) ?></strong></td>
                                <td><span class="badge-classification"><?= htmlspecialchars($app['youth_classification']) ?></span></td>
                                <td>
                                    <div class="emergency-cell">
                                        <strong><?= htmlspecialchars($app['emergency_contact_name'] ?? 'N/A') ?></strong>
                                        <span><?= htmlspecialchars($app['emergency_contact_number'] ?? 'N/A') ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-status status-<?= strtolower($app['application_status']) ?>">
                                        <?= htmlspecialchars($app['application_status']) ?>
                                    </span>
                                </td>
                                <td class="text-right">
                                    <div class="action-buttons-group">
                                        <button type="button" class="btn-icon view" onclick="openProfileModal(<?= htmlspecialchars(json_encode($app), ENT_QUOTES, 'UTF-8') ?>)" title="View Full Profile">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <?php if ($app['application_status'] !== 'Approved'): ?>
                                            <a href="applications_list.php?action=approve&id=<?= $app['application_id'] ?>" class="btn-icon approve" title="Approve Application">
                                                <i class="fa-solid fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($app['application_status'] !== 'Declined'): ?>
                                            <a href="applications_list.php?action=decline&id=<?= $app['application_id'] ?>" class="btn-icon decline" title="Decline Application">
                                                <i class="fa-solid fa-xmark"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="javascript:void(0);" onclick="confirmRemoval(<?= $app['application_id'] ?>)" class="btn-icon delete" title="Remove Application">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-table-state">
                                <i class="fa-regular fa-folder-open"></i>
                                <p>No applications found matching your criteria.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <?php 
                $queryParams = $_GET;
                unset($queryParams['page']);
                $queryString = http_build_query($queryParams);
                $queryPrefix = !empty($queryString) ? '&' . $queryString : '';
            ?>
            <div class="pagination-container">
                <span class="pagination-info">Showing page <?= $page ?> of <?= $totalPages ?> (Total: <?= $totalRecords ?> applicants)</span>
                <div class="pagination-buttons">
                    <?php if ($page > 1): ?>
                        <a href="applications_list.php?page=<?= ($page - 1) ?><?= $queryPrefix ?>" class="page-btn">Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="applications_list.php?page=<?= $i ?><?= $queryPrefix ?>" class="page-btn <?= ($page == $i) ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="applications_list.php?page=<?= ($page + 1) ?><?= $queryPrefix ?>" class="page-btn">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="applicantModal" class="custom-modal-overlay" style="display: none;">
    <div class="custom-modal-card">
        <div class="modal-header">
            <h3>Participant Information</h3>
            <button type="button" class="modal-close-btn" onclick="closeProfileModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body" id="modalBodyContent"></div>
    </div>
</div>

<script>
let searchTimeout;
document.getElementById('searchInput').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const form = document.getElementById('filterForm');
    searchTimeout = setTimeout(() => {
        form.submit();
    }, 400);
});

function calculateAge(birthday) {
    if (!birthday) return 'N/A';
    const birthDate = new Date(birthday);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const m = today.getMonth() - birthDate.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }
    return age;
}

function openProfileModal(data) {
    const pic = data.profile_picture ? '../../' + data.profile_picture.replace(/^\/+/, '') : '../../public/default-avatar.png';
    const age = calculateAge(data.birthday);
    const html = `
        <div class="profile-modal-grid">
            <div class="profile-sidebar">
                <img src="${pic}" alt="Profile" class="modal-profile-img" onerror="this.src='../../public/default-avatar.png'">
                <h4>${data.first_name} ${data.last_name}</h4>
                <span class="badge-classification">${data.youth_classification}</span>
            </div>
            <div class="profile-details-list">
                <div class="p-item"><span>Email:</span> <strong>${data.email}</strong></div>
                <div class="p-item"><span>Contact Number:</span> <strong>${data.contact_number}</strong></div>
                <div class="p-item"><span>Gender:</span> <strong>${data.gender}</strong></div>
                <div class="p-item"><span>Birthday:</span> <strong>${data.birthday}</strong></div>
                <div class="p-item"><span>Age:</span> <strong>${age}</strong></div>
                <div class="p-item"><span>Address:</span> <strong>${data.purok}, ${data.barangay_address}</strong></div>
                <div class="p-item"><span>SK Voter:</span> <strong>${data.sk_voter}</strong></div>
                <div class="p-item"><span>Emergency Contact:</span> <strong>${data.emergency_contact_name || 'N/A'} (${data.emergency_contact_number || 'N/A'})</strong></div>
                <div class="p-item"><span>Shirt Size:</span> <strong>${data.shirt_size || 'N/A'}</strong></div>
                <div class="p-item"><span>Reason for Joining:</span> <p>${data.reason_for_joining || 'None provided.'}</p></div>
            </div>
        </div>
    `;
    document.getElementById('modalBodyContent').innerHTML = html;
    document.getElementById('applicantModal').style.display = 'flex';
}

function closeProfileModal() {
    document.getElementById('applicantModal').style.display = 'none';
}

function confirmRemoval(appId) {
    Swal.fire({
        title: 'Remove Application?',
        text: 'This will permanently remove this application record.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Remove'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `applications_list.php?action=remove&id=${appId}`;
        }
    });
}
</script>

        </main>
    </div>
</body>
</html>