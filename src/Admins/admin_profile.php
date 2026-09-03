<?php
$pageTitle = "Admin Profile & Management";
require_once 'admin_header.php';

require_once '../../PHPMailer/src/Exception.php';
require_once '../../PHPMailer/src/PHPMailer.php';
require_once '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = '';
$error = '';
$admin_id = $_SESSION['admin_id'] ?? 1;

$currentAdminQuery = mysqli_query($conn, "SELECT * FROM admins WHERE admin_id = '$admin_id'");
$currentAdmin = mysqli_fetch_assoc($currentAdminQuery);

$currentPos = trim($currentAdmin['position'] ?? '');
$isPrimaryOwner = (intval($admin_id) === 1 || strcasecmp($currentPos, 'System Developer') === 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_admin') {
    if (!$isPrimaryOwner) {
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Access Denied', 'Only the primary system owner can register new administrators.', 'error'); });</script>";
    } else {
        $first_name = trim($_POST['new_first_name'] ?? '');
        $last_name = trim($_POST['new_last_name'] ?? '');
        $position = trim($_POST['new_position'] ?? '');
        $contact_number = trim($_POST['new_contact_number'] ?? '');
        $email = trim($_POST['new_email'] ?? '');
        $password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['new_confirm_password'] ?? '';

        $avatarPath = '';
        if (isset($_FILES['new_profile_picture']) && $_FILES['new_profile_picture']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = dirname(__DIR__, 2) . '/public/uploads/admins/';
            if (!file_exists($uploadDir)) mkdir($uploadDir, 0755, true);
            $fileName = 'admin_' . time() . '.' . pathinfo($_FILES['new_profile_picture']['name'], PATHINFO_EXTENSION);
            if (move_uploaded_file($_FILES['new_profile_picture']['tmp_name'], $uploadDir . $fileName)) {
                $avatarPath = 'public/uploads/admins/' . $fileName;
            }
        }

        $hasUpper = preg_match('/[A-Z]/', $password);
        $hasLower = preg_match('/[a-z]/', $password);
        $hasNumber = preg_match('/[0-9]/', $password);

        if (!empty($first_name) && !empty($last_name) && !empty($position) && !empty($email) && !empty($contact_number) && !empty($password) && preg_match('/^09[0-9]{9}$/', $contact_number) && filter_var($email, FILTER_VALIDATE_EMAIL) && $hasUpper && $hasLower && $hasNumber && strlen($password) >= 8 && $password === $confirm_password) {
            
            $check = mysqli_query($conn, "SELECT admin_id FROM admins WHERE email = '$email'");
            if (mysqli_num_rows($check) === 0) {
                $otp = rand(100000, 999999);
                $_SESSION['admin_otp_code'] = $otp;
                $_SESSION['admin_otp_expiry'] = time() + 600; 
                $_SESSION['temp_admin_data'] = [
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'position' => $position,
                    'contact_number' => $contact_number,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_BCRYPT),
                    'avatar_path' => $avatarPath
                ];

                $systemName = setting('system_name') ?? 'Milagroso Youth System';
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

                    $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
                    $mail->addAddress($email, $first_name);

                    $mail->isHTML(true);
                    $mail->Subject = 'Administrator Account Verification OTP';
                    $mail->Body    = '
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <meta charset="UTF-8">
                        <title>Administrator Account Verification</title>
                    </head>
                    <body style="margin: 0; padding: 0; background-color: #f4f7f6; font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif;">
                        <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; margin: 40px auto; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                            <tr>
                                <td style="background-color: #0f172a; padding: 30px; text-align: center;">
                                    <h1 style="color: #ffffff; margin: 0; font-size: 18px; font-weight: 700; letter-spacing: 0.5px; text-align: center;">' . htmlspecialchars($systemName) . '</h1>
                                    <p style="color: #94a3b8; margin: 2px 0 0 0; font-size: 12px; letter-spacing: 0.3px; text-align: center;">Portal Security System</p>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 40px 30px; color: #334155; text-align: center;">
                                    <h2 style="margin-top: 0; color: #1e293b; font-size: 20px; text-align: center;">Hello, ' . htmlspecialchars($first_name) . '!</h2>
                                    <p style="line-height: 1.6; font-size: 15px; color: #475569; text-align: center;">You have been registered as an administrator. Use the secure One-Time Password (OTP) below to activate your account credentials:</p>
                                    <table align="center" border="0" cellpadding="0" cellspacing="0" style="margin: 30px auto;">
                                        <tr>
                                            <td style="background-color: #fff7ed; border: 2px dashed #f97316; border-radius: 8px; padding: 18px 35px; text-align: center;">
                                                <span style="font-size: 32px; font-weight: bold; color: #c2410c; letter-spacing: 6px; display: inline-block; text-align: center;">' . $otp . '</span>
                                            </td>
                                        </tr>
                                    </table>
                                    <p style="line-height: 1.6; font-size: 14px; color: #64748b; text-align: center;">This code is valid for <strong>10 minutes</strong>. If you did not request this registration, please discard this message securely.</p>
                                    <p style="margin-top: 30px; margin-bottom: 0; font-size: 15px; color: #334155; text-align: center;">Best regards,<br><strong>' . htmlspecialchars($systemName) . ' Team</strong></p>
                                </td>
                            </tr>
                            <tr>
                                <td style="background-color: #f8fafc; padding: 20px 30px; text-align: center; border-top: 1px solid #e2e8f0;">
                                    <p style="margin: 0; font-size: 12px; color: #94a3b8; text-align: center;">&copy; ' . date('Y') . ' ' . htmlspecialchars($systemName) . '. All rights reserved.</p>
                                </td>
                            </tr>
                        </table>
                    </body>
                    </html>';

                    $mail->send();
                    echo "<script>document.addEventListener('DOMContentLoaded', () => { document.getElementById('otpModal').style.display = 'flex'; });</script>";
                } catch (Exception $e) {
                    // Silent fail
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_admin_otp') {
    $entered_otp = trim($_POST['otp_code'] ?? '');
    $session_otp = trim($_SESSION['admin_otp_code'] ?? '');
    $otp_expiry = $_SESSION['admin_otp_expiry'] ?? 0;

    if (!empty($entered_otp) && time() <= $otp_expiry && $entered_otp === $session_otp) {
        $data = $_SESSION['temp_admin_data'];
        $first_name = mysqli_real_escape_string($conn, $data['first_name']);
        $last_name = mysqli_real_escape_string($conn, $data['last_name']);
        $position = mysqli_real_escape_string($conn, $data['position']);
        $contact_number = mysqli_real_escape_string($conn, $data['contact_number']);
        $email = mysqli_real_escape_string($conn, $data['email']);
        $hashed_password = $data['password'];
        $avatarPath = mysqli_real_escape_string($conn, $data['avatar_path']);

        $insert = "INSERT INTO admins (first_name, last_name, position, email, contact_number, password, profile_picture, account_status) VALUES ('$first_name', '$last_name', '$position', '$email', '$contact_number', '$hashed_password', '$avatarPath', 'Active')";
        if (mysqli_query($conn, $insert)) {
            unset($_SESSION['temp_admin_data']);
            unset($_SESSION['admin_otp_code']);
            unset($_SESSION['admin_otp_expiry']);
            
            echo "<script>
                document.addEventListener('DOMContentLoaded', () => {
                    const otpModal = document.getElementById('otpModal');
                    if (otpModal) otpModal.style.display = 'none';
                    Swal.fire({
                        title: 'Verify Complete!',
                        text: 'New administrator account has been successfully verified and created.',
                        icon: 'success',
                        confirmButtonColor: '#0f172a'
                    }).then(() => {
                        location.href='admin_profile.php';
                    });
                });
            </script>";
        }
    } else {
        // Keeps the modal open quietly without popping up a wrong error box, letting the user retype safely.
        echo "<script>
            document.addEventListener('DOMContentLoaded', () => {
                const otpModal = document.getElementById('otpModal');
                if (otpModal) otpModal.style.display = 'flex';
            });
        </script>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_admin') {
    if (!$isPrimaryOwner) {
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Access Denied', 'Only the primary system owner can edit other administrator accounts.', 'error'); });</script>";
    } else {
        $edit_id = intval($_POST['edit_admin_id']);
        $edit_first_name = mysqli_real_escape_string($conn, $_POST['edit_first_name']);
        $edit_last_name = mysqli_real_escape_string($conn, $_POST['edit_last_name']);
        $edit_position = mysqli_real_escape_string($conn, $_POST['edit_position']);
        $edit_email = mysqli_real_escape_string($conn, $_POST['edit_email']);
        $edit_contact = mysqli_real_escape_string($conn, $_POST['edit_contact_number']);
        $edit_status = mysqli_real_escape_string($conn, $_POST['edit_account_status']);

        $avatarSqlFragment = "";
        if (isset($_FILES['edit_profile_picture']) && $_FILES['edit_profile_picture']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = dirname(__DIR__, 2) . '/public/uploads/admins/';
            if (!file_exists($uploadDir)) mkdir($uploadDir, 0755, true);
            $fileName = 'admin_' . time() . '.' . pathinfo($_FILES['edit_profile_picture']['name'], PATHINFO_EXTENSION);
            if (move_uploaded_file($_FILES['edit_profile_picture']['tmp_name'], $uploadDir . $fileName)) {
                $avatarPath = 'public/uploads/admins/' . $fileName;
                $avatarSqlFragment = ", profile_picture = '$avatarPath'";
            }
        }

        $updateEdit = "UPDATE admins SET first_name = '$edit_first_name', last_name = '$edit_last_name', position = '$edit_position', email = '$edit_email', contact_number = '$edit_contact', account_status = '$edit_status' $avatarSqlFragment WHERE admin_id = '$edit_id'";
        if (mysqli_query($conn, $updateEdit)) {
            echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Updated!', 'Administrator details have been updated.', 'success').then(() => { location.href='admin_profile.php'; }); });</script>";
        } else {
            echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Error', 'Failed to update administrator account.', 'error'); });</script>";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_admin') {
    $target_id = intval($_POST['target_admin_id']);
    $targetQuery = mysqli_query($conn, "SELECT position FROM admins WHERE admin_id = '$target_id'");
    $targetData = mysqli_fetch_assoc($targetQuery);
    $targetPos = trim($targetData['position'] ?? '');

    if ($target_id === intval($admin_id)) {
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Action Denied', 'You cannot delete your own active administrator account.', 'error'); });</script>";
    } elseif (strcasecmp($targetPos, 'System Developer') === 0 || $target_id === 1) {
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Protected Account', 'The primary System Developer account is permanent and cannot be deleted.', 'error'); });</script>";
    } elseif (!$isPrimaryOwner) {
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Access Denied', 'Only the primary system owner can delete administrator accounts.', 'error'); });</script>";
    } else {
        $del = mysqli_query($conn, "DELETE FROM admins WHERE admin_id = '$target_id'");
        if ($del) {
            echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Deleted!', 'Administrator account has been removed.', 'success').then(() => { location.href='admin_profile.php'; }); });</script>";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    $position = mysqli_real_escape_string($conn, $_POST['position']);
    $contact_number = mysqli_real_escape_string($conn, $_POST['contact_number']);

    $avatarSqlFragment = "";
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/admins/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0755, true);
        $fileName = 'admin_' . time() . '.' . pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $uploadDir . $fileName)) {
            $avatarPath = 'public/uploads/admins/' . $fileName;
            $avatarSqlFragment = ", profile_picture = '$avatarPath'";
        }
    }

    $update = "UPDATE admins SET first_name = '$first_name', last_name = '$last_name', position = '$position', contact_number = '$contact_number' $avatarSqlFragment WHERE admin_id = '$admin_id'";
    if (mysqli_query($conn, $update)) {
        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Updated!', 'Your profile has been updated.', 'success').then(() => { location.href='admin_profile.php'; }); });</script>";
    }
}

$currentAdminQuery = mysqli_query($conn, "SELECT * FROM admins WHERE admin_id = '$admin_id'");
$currentAdmin = mysqli_fetch_assoc($currentAdminQuery);

if ($isPrimaryOwner) {
    $allAdminsQuery = mysqli_query($conn, "SELECT * FROM admins ORDER BY created_at DESC");
}
?>

<link rel="stylesheet" href="../../CSS/Admins/admin_profile.css">
<style>
.otp-modal-box {
    max-width: 450px !important;
    text-align: center !important;
    padding: 2.5rem !important;
    border-radius: 24px !important;
    background: #ffffff !important;
    box-shadow: 0 20px 35px -5px rgba(0, 0, 0, 0.12), 0 10px 10px -5px rgba(0, 0, 0, 0.04) !important;
}
.otp-icon-wrapper {
    width: 64px;
    height: 64px;
    background: #fff7ed;
    color: #f97316;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    margin: 0 auto 1.25rem auto;
    border: 1px solid #ffedd5;
    box-shadow: 0 4px 12px rgba(249, 115, 22, 0.12);
}
.otp-banner-notice {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
    padding: 0.85rem 1rem;
    border-radius: 12px;
    font-size: 0.82rem;
    font-weight: 700;
    margin-bottom: 1.25rem;
    line-height: 1.4;
}
.otp-digit-group {
    display: flex;
    gap: 8px;
    justify-content: center;
    margin-bottom: 1.5rem;
}
.otp-box-input {
    width: 48px;
    height: 54px;
    font-size: 1.5rem;
    text-align: center;
    border: 1.5px solid #cbd5e1;
    border-radius: 12px;
    background: #f8fafc;
    color: #0f172a;
    font-weight: 800;
    outline: none;
    transition: all 0.2s;
}
.otp-box-input:focus {
    border-color: #f97316;
    background: #ffffff;
    box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.1);
}
.btn-verify-otp-action {
    background: #1e293b;
    color: #ffffff;
    border: none;
    width: 100%;
    padding: 0.9rem;
    border-radius: 12px;
    font-size: 0.9rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
    transition: background 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none;
}
.btn-verify-otp-action:hover {
    background: #0f172a;
}
</style>

<div class="profile-page-container">
    <div class="page-header-actions">
        <div>
            <h2>Administrator Profile & Management</h2>
            <p>Manage your personal account credentials and oversee authorized system administrators.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <?php if ($isPrimaryOwner): ?>
                <a href="system_settings.php" class="btn-settings-access">
                    <i class="fa-solid fa-sliders"></i> System Settings
                </a>
                <button type="button" class="btn-add-admin" onclick="openAddModal()">
                    <i class="fa-solid fa-user-plus"></i> Add New Admin
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="profile-grid <?= $isPrimaryOwner ? 'owner-grid' : '' ?>">
        <div class="youth-content-card">
            <h3>My Profile Settings</h3>
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="admin-profile-hero-card">
                    <?php if (!empty($currentAdmin['profile_picture'])): ?>
                        <img src="../../<?= htmlspecialchars($currentAdmin['profile_picture']) ?>" alt="Avatar" class="admin-profile-hero-avatar">
                    <?php else: ?>
                        <div class="admin-profile-hero-avatar"><i class="fa-solid fa-user"></i></div>
                    <?php endif; ?>
                    <div class="admin-hero-name"><?= htmlspecialchars($currentAdmin['first_name'] . ' ' . $currentAdmin['last_name']) ?></div>
                    <div class="admin-hero-role"><?= htmlspecialchars($currentAdmin['position'] ?? 'Administrator') ?></div>
                    
                    <div>
                        <input type="file" name="profile_picture" accept="image/*" id="myAvatarInput" style="display: none;" onchange="document.getElementById('myAvatarFileName').textContent = this.files[0] ? this.files[0].name : 'No file chosen';">
                        <div class="custom-file-upload-container">
                            <span class="custom-file-text" id="myAvatarFileName">No file chosen</span>
                            <button type="button" class="custom-file-btn" onclick="document.getElementById('myAvatarInput').click()">
                                <i class="fa-solid fa-folder-open"></i> Browse
                            </button>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" value="<?= htmlspecialchars($currentAdmin['first_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" value="<?= htmlspecialchars($currentAdmin['last_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Position / Role</label>
                    <input type="text" name="position" value="<?= htmlspecialchars($currentAdmin['position'] ?? '') ?>" <?= $isPrimaryOwner ? 'readonly style="background: #e2e8f0; cursor: not-allowed;"' : '' ?>>
                </div>
                <div class="form-group">
                    <label>Email Address (Locked)</label>
                    <input type="email" value="<?= htmlspecialchars($currentAdmin['email'] ?? '') ?>" disabled style="background: #e2e8f0; cursor: not-allowed;">
                </div>
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="text" name="contact_number" value="<?= htmlspecialchars($currentAdmin['contact_number'] ?? '') ?>">
                </div>
                <button type="submit" class="btn-save-profile">
                    <i class="fa-solid fa-floppy-disk"></i> Save Changes
                </button>
            </form>
        </div>

        <?php if ($isPrimaryOwner): ?>
        <div class="youth-content-card" style="display: flex; flex-direction: column;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
                <h3 style="margin-bottom: 0; border: none; padding: 0;">Registered Administrators</h3>
                <input type="text" id="adminLiveSearch" placeholder="Search administrators..." class="live-search-input">
            </div>
            <div class="table-responsive" style="flex: 1;">
                <table class="backup-list-table admin-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Position</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($admin = mysqli_fetch_assoc($allAdminsQuery)): 
                            $rowPos = trim($admin['position'] ?? '');
                            $rowIsDev = (strcasecmp($rowPos, 'System Developer') === 0 || intval($admin['admin_id']) === 1);
                            $rowIsSelf = (intval($admin['admin_id']) === intval($admin_id));
                            $statusBadgeClass = (strcasecmp($admin['account_status'] ?? 'Active', 'Active') === 0) ? 'badge-active' : 'badge-inactive';
                        ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <?php if (!empty($admin['profile_picture'])): ?>
                                            <img src="../../<?= htmlspecialchars($admin['profile_picture']) ?>" alt="" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 1px solid #cbd5e1;">
                                        <?php else: ?>
                                            <div style="width: 32px; height: 32px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; color: #64748b;"><i class="fa-solid fa-user"></i></div>
                                        <?php endif; ?>
                                        <strong><?= htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name']) ?></strong>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($admin['position'] ?? 'Admin') ?></td>
                                <td><?= htmlspecialchars($admin['email']) ?></td>
                                <td><span class="table-badge <?= $statusBadgeClass ?>"><?= htmlspecialchars($admin['account_status'] ?? 'Active') ?></span></td>
                                <td style="text-align: right;">
                                    <?php if ($rowIsDev || $rowIsSelf): ?>
                                        <span style="font-size: 0.7rem; font-weight: 700; color: #64748b; background: #f1f5f9; padding: 4px 8px; border-radius: 6px;">Protected</span>
                                    <?php else: ?>
                                        <button type="button" class="btn-edit-admin" onclick="openEditModal(<?= htmlspecialchars(json_encode($admin), ENT_QUOTES, 'UTF-8') ?>)">Edit</button>
                                        <button type="button" class="btn-delete-admin" onclick="confirmDeleteAdmin(<?= $admin['admin_id'] ?>, '<?= htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name'], ENT_QUOTES) ?>')">Delete</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<form id="deleteAdminForm" action="" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete_admin">
    <input type="hidden" name="target_admin_id" id="targetAdminId">
</form>

<?php if ($isPrimaryOwner): ?>
<div class="modal" id="addAdminModal">
    <div class="modal-content landscape-admin-modal">
        <div class="modal-header-banner">
            <h3>Register New Administrator</h3>
            <p>Fill out credentials, profile picture, and role permissions for the new portal administrator.</p>
        </div>
        <form action="" method="POST" id="addAdminForm" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_admin">
            
            <div class="modal-form-grid">
                <div class="modal-column">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="new_first_name" placeholder="Enter first name" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="new_last_name" placeholder="Enter last name" required>
                    </div>
                    <div class="form-group">
                        <label>Position / Role</label>
                        <input type="text" name="new_position" placeholder="e.g. SK Secretary" required>
                    </div>
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="text" name="new_contact_number" maxlength="11" inputmode="numeric" placeholder="09XXXXXXXXX" required>
                    </div>
                </div>

                <div class="modal-column">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" id="new_email" name="new_email" placeholder="name@example.com" required>
                        <div id="emailCheckNotice" style="font-size: 11px; margin-top: 4px; font-weight: 650;"></div>
                    </div>
                    <div class="form-group">
                        <label>Profile Picture</label>
                        <div class="custom-file-upload-container">
                            <span class="custom-file-text" id="newAdminAvatarName">No file chosen</span>
                            <button type="button" class="custom-file-btn" onclick="document.getElementById('newAdminAvatarInput').click()">
                                <i class="fa-solid fa-folder-open"></i> Browse
                            </button>
                        </div>
                        <input type="file" name="new_profile_picture" accept="image/*" id="newAdminAvatarInput" style="display: none;" onchange="document.getElementById('newAdminAvatarName').textContent = this.files[0] ? this.files[0].name : 'No file chosen';">
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Create password" required>
                        <div class="password-requirements-grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; margin-top: 6px;">
                            <div class="req-item" id="req-capital" style="font-size: 10px; color: #64748b;"><div class="req-bar" style="height: 3px; background: #cbd5e1; border-radius: 2px; margin-bottom: 2px;"></div>Capital</div>
                            <div class="req-item" id="req-small" style="font-size: 10px; color: #64748b;"><div class="req-bar" style="height: 3px; background: #cbd5e1; border-radius: 2px; margin-bottom: 2px;"></div>Small</div>
                            <div class="req-item" id="req-number" style="font-size: 10px; color: #64748b;"><div class="req-bar" style="height: 3px; background: #cbd5e1; border-radius: 2px; margin-bottom: 2px;"></div>Number</div>
                            <div class="req-item" id="req-length" style="font-size: 10px; color: #64748b;"><div class="req-bar" style="height: 3px; background: #cbd5e1; border-radius: 2px; margin-bottom: 2px;"></div>8+ chars</div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" id="new_confirm_password" name="new_confirm_password" placeholder="Confirm password" required>
                    </div>
                    <div class="form-group checkbox-group-row">
                        <input type="checkbox" id="show_admin_password">
                        <label for="show_admin_password">Show Password Fields</label>
                    </div>
                </div>
            </div>

            <div class="modal-actions-footer">
                <button type="button" class="modal-cancel" onclick="closeAddModal()">Cancel</button>
                <button type="submit" id="submitNewAdminBtn" class="modal-confirm" disabled style="opacity: 0.5; cursor: not-allowed;">Create Admin</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="otpModal">
    <div class="modal-content otp-modal-box">
        <div class="otp-icon-wrapper">
            <i class="fa-solid fa-key"></i>
        </div>
        <h3 style="font-size: 1.35rem; font-weight: 800; color: #0f172a; margin-bottom: 0.35rem; letter-spacing: -0.02em;">Account Verification</h3>
        <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1.25rem;">Enter the 6-digit code sent to your email</p>
        
        <div class="otp-banner-notice">
            A 6-digit verification code has been sent to your email.
        </div>

        <form action="" method="POST" id="otpForm">
            <input type="hidden" name="action" value="verify_admin_otp">
            <input type="hidden" name="otp_code" id="finalOtpCode">
            
            <div style="text-align: left; margin-bottom: 0.5rem;">
                <label style="font-size: 0.8rem; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                    <i class="fa-solid fa-shield-halved" style="color: #f97316;"></i> Verification Code
                </label>
            </div>
            
            <div class="otp-digit-group" id="otpInputsContainer">
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" required autofocus>
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric" pattern="[0-9]*">
            </div>

            <button type="submit" class="btn-verify-otp-action">
                Verify OTP Code <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i>
            </button>
        </form>

        <div style="margin-top: 1.25rem; font-size: 0.82rem; color: #64748b;">
            Didn't receive the code? <a href="#" onclick="event.preventDefault();" style="color: #f97316; font-weight: 700; text-decoration: none;">Resend code</a>
        </div>
    </div>
</div>

<div class="modal" id="editAdminModal">
    <div class="modal-content landscape-admin-modal">
        <div class="modal-header-banner">
            <h3>Edit Administrator Account</h3>
            <p>Modify information, status state, and avatar profile for the selected administrator.</p>
        </div>
        <form action="" method="POST" id="editAdminForm" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit_admin">
            <input type="hidden" name="edit_admin_id" id="edit_admin_id">
            
            <div class="modal-form-grid">
                <div class="modal-column">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" id="edit_first_name" name="edit_first_name" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" id="edit_last_name" name="edit_last_name" required>
                    </div>
                    <div class="form-group">
                        <label>Position / Role</label>
                        <input type="text" id="edit_position" name="edit_position" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" id="edit_email" name="edit_email" required>
                    </div>
                </div>
                <div class="modal-column">
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="text" id="edit_contact_number" name="edit_contact_number" maxlength="11" inputmode="numeric" required>
                    </div>
                    <div class="form-group">
                        <label>Account Status</label>
                        <select id="edit_account_status" name="edit_account_status" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Profile Picture</label>
                        <div class="custom-file-upload-container">
                            <span class="custom-file-text" id="editAdminAvatarName">No file chosen</span>
                            <button type="button" class="custom-file-btn" onclick="document.getElementById('editAdminAvatarInput').click()">
                                <i class="fa-solid fa-folder-open"></i> Browse
                            </button>
                        </div>
                        <input type="file" name="edit_profile_picture" accept="image/*" id="editAdminAvatarInput" style="display: none;" onchange="document.getElementById('editAdminAvatarName').textContent = this.files[0] ? this.files[0].name : 'No file chosen';">
                    </div>
                </div>
            </div>

            <div class="modal-actions-footer">
                <button type="button" class="modal-cancel" onclick="closeEditModal()">Cancel</button>
                <button type="submit" class="modal-confirm">Save Changes</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openAddModal() {
    document.getElementById('addAdminModal').style.display = 'flex';
}
function closeAddModal() {
    document.getElementById('addAdminModal').style.display = 'none';
}

function openEditModal(admin) {
    document.getElementById('edit_admin_id').value = admin.admin_id;
    document.getElementById('edit_first_name').value = admin.first_name;
    document.getElementById('edit_last_name').value = admin.last_name;
    document.getElementById('edit_position').value = admin.position;
    document.getElementById('edit_email').value = admin.email;
    document.getElementById('edit_contact_number').value = admin.contact_number;
    document.getElementById('edit_account_status').value = admin.account_status || 'Active';
    document.getElementById('editAdminAvatarName').textContent = 'No file chosen';
    document.getElementById('editAdminModal').style.display = 'flex';
}
function closeEditModal() {
    document.getElementById('editAdminModal').style.display = 'none';
}

function confirmDeleteAdmin(id, name) {
    Swal.fire({
        title: 'Delete Administrator?',
        text: `Are you sure you want to remove "${name}" from the system?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#9f1239',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Delete',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('targetAdminId').value = id;
            document.getElementById('deleteAdminForm').submit();
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const inputs = document.querySelectorAll('.otp-box-input');
    const finalOtpInput = document.getElementById('finalOtpCode');
    const otpForm = document.getElementById('otpForm');

    inputs.forEach((input, index) => {
        input.addEventListener('input', (e) => {
            const val = e.target.value;
            if (val.length > 1) {
                e.target.value = val.slice(-1);
            }
            if (val && index < inputs.length - 1) {
                inputs[index + 1].focus();
            }
            updateFinalOtp();
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !input.value && index > 0) {
                inputs[index - 1].focus();
            }
        });
    });

    function updateFinalOtp() {
        let code = '';
        inputs.forEach(inp => code += inp.value);
        if (finalOtpInput) finalOtpInput.value = code;
    }

    if (otpForm) {
        otpForm.addEventListener('submit', (e) => {
            let code = '';
            inputs.forEach(inp => code += inp.value);
            if (finalOtpInput) finalOtpInput.value = code;
        });
    }

    const searchInput = document.getElementById('adminLiveSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('.admin-table tbody tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }
});

const newPasswordInput = document.getElementById('new_password');
const confirmPasswordInput = document.getElementById('new_confirm_password');
const submitNewAdminBtn = document.getElementById('submitNewAdminBtn');
const showAdminPasswordCheckbox = document.getElementById('show_admin_password');
const newEmailInput = document.getElementById('new_email');
const emailCheckNotice = document.getElementById('emailCheckNotice');

if (showAdminPasswordCheckbox && newPasswordInput && confirmPasswordInput) {
    showAdminPasswordCheckbox.addEventListener('change', function () {
        const inputType = this.checked ? 'text' : 'password';
        newPasswordInput.type = inputType;
        confirmPasswordInput.type = inputType;
    });
}

if (newEmailInput && emailCheckNotice) {
    newEmailInput.addEventListener('input', function() {
        const val = this.value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (val === '') {
            emailCheckNotice.textContent = '';
        } else if (emailRegex.test(val)) {
            emailCheckNotice.textContent = '✓ Valid email format alignment';
            emailCheckNotice.style.color = '#10b981';
        } else {
            emailCheckNotice.textContent = '✗ Invalid email format structure';
            emailCheckNotice.style.color = '#ef4444';
        }
    });
}

if (newPasswordInput && confirmPasswordInput && submitNewAdminBtn) {
    const reqCapital = document.getElementById('req-capital');
    const reqSmall = document.getElementById('req-small');
    const reqNumber = document.getElementById('req-number');
    const reqLength = document.getElementById('req-length');

    function validatePass() {
        const val = newPasswordInput.value;
        const confirmVal = confirmPasswordInput.value;
        const hasUpper = /[A-Z]/.test(val);
        const hasLower = /[a-z]/.test(val);
        const hasNumber = /[0-9]/.test(val);
        const hasLength = val.length >= 8;

        reqCapital.classList.toggle('met', hasUpper);
        reqSmall.classList.toggle('met', hasLower);
        reqNumber.classList.toggle('met', hasNumber);
        reqLength.classList.toggle('met', hasLength);

        const allValid = hasUpper && hasLower && hasNumber && hasLength && val === confirmVal && val !== '';

        if (allValid) {
            submitNewAdminBtn.removeAttribute('disabled');
            submitNewAdminBtn.style.opacity = '1';
            submitNewAdminBtn.style.cursor = 'pointer';
        } else {
            submitNewAdminBtn.setAttribute('disabled', 'true');
            submitNewAdminBtn.style.opacity = '0.5';
            submitNewAdminBtn.style.cursor = 'not-allowed';
        }
    }

    newPasswordInput.addEventListener('input', validatePass);
    confirmPasswordInput.addEventListener('input', validatePass);
}
</script>