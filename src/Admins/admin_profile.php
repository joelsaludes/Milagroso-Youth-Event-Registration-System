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
$isSystemDev   = (strcasecmp($currentPos, 'System Developer') === 0 || intval($admin_id) === 1);
$isChairperson = (strcasecmp($currentPos, 'SK Chairperson') === 0);
$isPrimaryOwner = ($isSystemDev || $isChairperson);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'dismiss_admin_otp') {
    if (!empty($_SESSION['temp_admin_data']['avatar_path'])) {
        $pendingAvatar = dirname(__DIR__, 2) . '/' . ltrim($_SESSION['temp_admin_data']['avatar_path'], '/');
        if (file_exists($pendingAvatar)) {
            @unlink($pendingAvatar);
        }
    }
    unset($_SESSION['admin_otp_code'], $_SESSION['admin_otp_expiry'], $_SESSION['temp_admin_data']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resend_admin_otp') {
    if ($isPrimaryOwner && isset($_SESSION['temp_admin_data'])) {
        $data = $_SESSION['temp_admin_data'];
        $otp = rand(100000, 999999);
        $_SESSION['admin_otp_code'] = $otp;
        $_SESSION['admin_otp_expiry'] = time() + 600;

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
            $mail->SMTPOptions = array('ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true));

            $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
            $mail->addAddress($data['email'], $data['first_name']);

            $mail->isHTML(true);
            $mail->Subject = 'Resent Administrator Account Verification OTP';
            $mail->Body    = '
            <!DOCTYPE html>
            <html>
            <body style="margin: 0; padding: 0; background-color: #f4f7f6; font-family: sans-serif;">
                <div style="max-width: 600px; margin: 40px auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                    <div style="background-color: #0f172a; padding: 30px; text-align: center;">
                        <h1 style="color: #ffffff; margin: 0; font-size: 18px;">' . htmlspecialchars($systemName) . '</h1>
                    </div>
                    <div style="padding: 40px 30px; color: #334155; text-align: center;">
                        <h2>Hello, ' . htmlspecialchars($data['first_name']) . '!</h2>
                        <p>Here is your resent One-Time Password (OTP) to activate your account credentials:</p>
                        <div style="background-color: #fff7ed; border: 2px dashed #f97316; border-radius: 8px; padding: 18px; margin: 20px 0;">
                            <span style="font-size: 32px; font-weight: bold; color: #c2410c; letter-spacing: 6px;">' . $otp . '</span>
                        </div>
                        <p style="font-size: 14px; color: #64748b;">This code is valid for 10 minutes.</p>
                    </div>
                </div>
            </body>
            </html>';
            $mail->send();
            echo "<script>document.addEventListener('DOMContentLoaded', () => { document.getElementById('otpModal').style.display = 'flex'; Swal.fire('Resent!', 'A new verification code has been sent.', 'success'); });</script>";
        } catch (Exception $e) {}
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_admin') {
    if (!$isPrimaryOwner) {
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Access Denied', 'Only the System Developer and SK Chairperson can register new administrators.', 'error'); });</script>";
    } else {
        $first_name = trim($_POST['new_first_name'] ?? '');
        $last_name = trim($_POST['new_last_name'] ?? '');
        $position = trim($_POST['new_position'] ?? '');
        $contact_number = trim($_POST['new_contact_number'] ?? '');
        $email = trim($_POST['new_email'] ?? '');
        $password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['new_confirm_password'] ?? '';

        $positionLimitValid = true;
        if ($position === 'SK Chairperson' || $position === 'System Developer') {
            $chkCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position IN ('SK Chairperson', 'System Developer')"))['cnt'];
            if ($chkCount >= 1) $positionLimitValid = false;
        } elseif ($position === 'SK Secretary') {
            $chkCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position = 'SK Secretary'"))['cnt'];
            if ($chkCount >= 1) $positionLimitValid = false;
        } elseif ($position === 'SK Treasurer') {
            $chkCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position = 'SK Treasurer'"))['cnt'];
            if ($chkCount >= 1) $positionLimitValid = false;
        } elseif ($position === 'SK Kagawad') {
            $chkCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position = 'SK Kagawad'"))['cnt'];
            if ($chkCount >= 7) $positionLimitValid = false;
        }

        if (!$positionLimitValid) {
            echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Limit Reached', 'The selected position has already reached its standard maximum capacity.', 'error'); });</script>";
        } else {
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
                        'first_name' => $first_name, 'last_name' => $last_name, 'position' => $position,
                        'contact_number' => $contact_number, 'email' => $email,
                        'password' => password_hash($password, PASSWORD_BCRYPT), 'avatar_path' => $avatarPath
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
                        $mail->SMTPOptions = array('ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true));

                        $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
                        $mail->addAddress($email, $first_name);

                        $mail->isHTML(true);
                        $mail->Subject = 'Administrator Account Verification OTP';
                        $mail->Body    = '
                        <!DOCTYPE html>
                        <html>
                        <body style="margin: 0; padding: 0; background-color: #f4f7f6; font-family: sans-serif;">
                            <div style="max-width: 600px; margin: 40px auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                                <div style="background-color: #0f172a; padding: 30px; text-align: center;">
                                    <h1 style="color: #ffffff; margin: 0; font-size: 18px;">' . htmlspecialchars($systemName) . '</h1>
                                </div>
                                <div style="padding: 40px 30px; color: #334155; text-align: center;">
                                    <h2>Hello, ' . htmlspecialchars($first_name) . '!</h2>
                                    <p>Use the secure One-Time Password (OTP) below to activate your account credentials:</p>
                                    <div style="background-color: #fff7ed; border: 2px dashed #f97316; border-radius: 8px; padding: 18px; margin: 20px 0;">
                                        <span style="font-size: 32px; font-weight: bold; color: #c2410c; letter-spacing: 6px;">' . $otp . '</span>
                                    </div>
                                    <p style="font-size: 14px; color: #64748b;">This code is valid for 10 minutes.</p>
                                </div>
                            </div>
                        </body>
                        </html>';

                        $mail->send();
                        echo "<script>document.addEventListener('DOMContentLoaded', () => { document.getElementById('otpModal').style.display = 'flex'; });</script>";
                    } catch (Exception $e) {
                        if (!empty($avatarPath)) {
                            $pendingAvatar = dirname(__DIR__, 2) . '/' . ltrim($avatarPath, '/');
                            if (file_exists($pendingAvatar)) {
                                @unlink($pendingAvatar);
                            }
                        }
                        unset($_SESSION['admin_otp_code'], $_SESSION['admin_otp_expiry'], $_SESSION['temp_admin_data']);
                        echo "<script>document.addEventListener('DOMContentLoaded', () => { document.getElementById('otpModal').style.display = 'none'; Swal.fire('Email Failed', 'Could not send OTP to the entered email address. Please check the email and try again.', 'error'); });</script>";
                    }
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
            unset($_SESSION['temp_admin_data'], $_SESSION['admin_otp_code'], $_SESSION['admin_otp_expiry']);
            echo "<script>
                document.addEventListener('DOMContentLoaded', () => {
                    Swal.fire('Verified!', 'New administrator account created successfully.', 'success').then(() => { location.href='admin_profile.php'; });
                });
            </script>";
        }
    } else {
        echo "<script>document.addEventListener('DOMContentLoaded', () => { document.getElementById('otpModal').style.display = 'flex'; Swal.fire('Invalid OTP', 'The verification code entered is incorrect or expired.', 'error'); });</script>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_new_password = $_POST['confirm_new_password'] ?? '';

    $hasUpper = preg_match('/[A-Z]/', $new_password);
    $hasLower = preg_match('/[a-z]/', $new_password);
    $hasNumber = preg_match('/[0-9]/', $new_password);
    $hasLength = strlen($new_password) >= 8;

    if (!password_verify($current_password, $currentAdmin['password'])) {
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Error', 'Your current password is incorrect.', 'error'); });</script>";
    } elseif (!$hasUpper || !$hasLower || !$hasNumber || !$hasLength) {
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Weak Password', 'New password must satisfy all strength requirements.', 'warning'); });</script>";
    } elseif ($new_password !== $confirm_new_password) {
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Error', 'New passwords do not match.', 'error'); });</script>";
    } else {
        $hashed_new = password_hash($new_password, PASSWORD_BCRYPT);
        mysqli_query($conn, "UPDATE admins SET password = '$hashed_new' WHERE admin_id = '$admin_id'");
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Success!', 'Your password has been changed successfully.', 'success').then(() => { location.href='admin_profile.php'; }); });</script>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_admin') {
    if (!$isPrimaryOwner) {
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Access Denied', 'Only the System Developer and SK Chairperson can edit other administrator accounts.', 'error'); });</script>";
    } else {
        $edit_id = intval($_POST['edit_admin_id']);
        $edit_first_name = mysqli_real_escape_string($conn, $_POST['edit_first_name']);
        $edit_last_name = mysqli_real_escape_string($conn, $_POST['edit_last_name']);
        $edit_position = mysqli_real_escape_string($conn, $_POST['edit_position']);
        $edit_email = mysqli_real_escape_string($conn, $_POST['edit_email']);
        $edit_contact = mysqli_real_escape_string($conn, $_POST['edit_contact_number']);
        $edit_status = mysqli_real_escape_string($conn, $_POST['edit_account_status']);

        $editLimitValid = true;
        if ($edit_position === 'SK Chairperson' || $edit_position === 'System Developer') {
            $chkCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position IN ('SK Chairperson', 'System Developer') AND admin_id != '$edit_id'"))['cnt'];
            if ($chkCount >= 1) $editLimitValid = false;
        } elseif ($edit_position === 'SK Secretary') {
            $chkCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position = 'SK Secretary' AND admin_id != '$edit_id'"))['cnt'];
            if ($chkCount >= 1) $editLimitValid = false;
        } elseif ($edit_position === 'SK Treasurer') {
            $chkCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position = 'SK Treasurer' AND admin_id != '$edit_id'"))['cnt'];
            if ($chkCount >= 1) $editLimitValid = false;
        } elseif ($edit_position === 'SK Kagawad') {
            $chkCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position = 'SK Kagawad' AND admin_id != '$edit_id'"))['cnt'];
            if ($chkCount >= 7) $editLimitValid = false;
        }

        if (!$editLimitValid) {
            echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Limit Reached', 'The target position has already reached its standard maximum capacity.', 'error'); });</script>";
        } else {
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
                echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Updated!', 'Administrator details, role, and status have been updated.', 'success').then(() => { location.href='admin_profile.php'; }); });</script>";
            } else {
                echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Error', 'Failed to update administrator account.', 'error'); });</script>";
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    $contact_number = mysqli_real_escape_string($conn, $_POST['contact_number']);

    if ($isPrimaryOwner) {
        $position = mysqli_real_escape_string($conn, $_POST['position']);
        $posSqlFragment = ", position = '$position'";
    } else {
        $posSqlFragment = "";
    }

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

    $update = "UPDATE admins SET first_name = '$first_name', last_name = '$last_name', contact_number = '$contact_number' $posSqlFragment $avatarSqlFragment WHERE admin_id = '$admin_id'";
    if (mysqli_query($conn, $update)) {
        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;
        if ($isPrimaryOwner) $_SESSION['position'] = $position;
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Updated!', 'Your profile has been updated.', 'success').then(() => { location.href='admin_profile.php'; }); });</script>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_admin' && $isPrimaryOwner) {
    $target_id = intval($_POST['target_admin_id']);
    if ($target_id !== intval($admin_id)) {
        mysqli_query($conn, "DELETE FROM admins WHERE admin_id = '$target_id'");
        echo "<script>document.addEventListener('DOMContentLoaded', () => { Swal.fire('Deleted!', 'Administrator account has been removed.', 'success').then(() => { location.href='admin_profile.php'; }); });</script>";
    }
}

$currentAdminQuery = mysqli_query($conn, "SELECT * FROM admins WHERE admin_id = '$admin_id'");
$currentAdmin = mysqli_fetch_assoc($currentAdminQuery);

if ($isPrimaryOwner) {
    $allAdminsQuery = mysqli_query($conn, "SELECT * FROM admins ORDER BY created_at DESC");
}

$chairpersonCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position IN ('SK Chairperson', 'System Developer')"))['cnt'];
$secretaryCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position = 'SK Secretary'"))['cnt'];
$treasurerCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position = 'SK Treasurer'"))['cnt'];
$kagawadCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM admins WHERE position = 'SK Kagawad'"))['cnt'];
?>

<link rel="stylesheet" href="../../CSS/Admins/admin_profile.css">
<style>
.table-responsive { overflow-x: visible !important; }
.dropdown-container { position: relative; display: inline-block; text-align: left; }
.btn-burger-toggle {
    background: #f1f5f9; border: 1px solid #cbd5e1; color: #334155;
    width: 36px; height: 36px; border-radius: 8px; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s;
}
.btn-burger-toggle:hover { background: #e2e8f0; }
.dropdown-menu-custom {
    display: none; position: absolute; right: 0; top: 100%; margin-top: 4px;
    background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1); min-width: 180px; z-index: 9999; padding: 6px;
}
.dropdown-container.active .dropdown-menu-custom { display: block; }
.dropdown-item {
    display: flex; align-items: center; gap: 10px; padding: 10px 12px;
    color: #334155; text-decoration: none; font-size: 13px; font-weight: 500;
    border-radius: 6px; transition: background 0.15s; background: transparent;
    border: none; width: 100%; text-align: left; cursor: pointer; box-sizing: border-box;
}
.dropdown-item:hover { background: #f8fafc; color: #0f172a; }

.password-strength-bars {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 6px;
    margin-top: 8px;
}
.pwd-indicator-item {
    text-align: center;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
}
.pwd-bar-line {
    height: 4px;
    background: #cbd5e1;
    border-radius: 2px;
    margin-bottom: 4px;
    transition: background 0.2s;
}
.pwd-indicator-item.met .pwd-bar-line {
    background: #10b981 !important;
}
.pwd-indicator-item.met {
    color: #10b981 !important;
}

.custom-orange-checkbox {
    accent-color: #f97316;
    width: 16px;
    height: 16px;
    cursor: pointer;
}
.show-password-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 12px;
}

.otp-modal-box {
    max-width: 450px !important; text-align: center !important; padding: 2.5rem !important;
    border-radius: 24px !important; background: #ffffff !important;
    box-shadow: 0 20px 35px -5px rgba(0, 0, 0, 0.12) !important;
}
.otp-icon-wrapper {
    width: 64px; height: 64px; background: #fff7ed; color: #f97316; border-radius: 50%;
    display: flex; align-items: center; justify-content: center; font-size: 1.5rem;
    margin: 0 auto 1.25rem auto; border: 1px solid #ffedd5;
}
.otp-digit-group { display: flex; gap: 8px; justify-content: center; margin-bottom: 1.5rem; }
.otp-box-input {
    width: 48px; height: 54px; font-size: 1.5rem; text-align: center; border: 1.5px solid #cbd5e1;
    border-radius: 12px; background: #f8fafc; color: #0f172a; font-weight: 800; outline: none;
}
.btn-verify-otp-action {
    background: #1e293b; color: #ffffff; border: none; width: 100%; padding: 0.9rem;
    border-radius: 12px; font-size: 0.9rem; font-weight: 700; cursor: pointer; margin-bottom: 8px;
}

.submit-btn-blurred {
    filter: blur(1.2px);
    opacity: 0.5 !important;
    cursor: not-allowed !important;
    transition: filter 0.2s ease, opacity 0.2s ease, cursor 0.2s ease;
}
.submit-btn-ready {
    filter: none !important;
    opacity: 1 !important;
    cursor: pointer !important;
    transition: filter 0.2s ease, opacity 0.2s ease, cursor 0.2s ease;
}
</style>

<div class="profile-page-container">
    <div class="page-header-actions">
        <div>
            <h2>Administrator Profile & Management</h2>
            <p>Manage your personal account credentials, security passwords, and authorized system administrators.</p>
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
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <div class="youth-content-card">
                <h3>My Profile Settings</h3>
                <form action="" method="POST" enctype="multipart/form-data" id="selfProfileForm">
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
                            <input type="file" name="profile_picture" accept="image/*" id="myAvatarInput" style="display: none;" onchange="document.getElementById('myAvatarFileName').textContent = this.files[0] ? this.files[0].name : 'No file chosen'; evaluateSelfProfileButton();">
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
                        <input type="text" name="first_name" id="self_first_name" value="<?= htmlspecialchars($currentAdmin['first_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" id="self_last_name" value="<?= htmlspecialchars($currentAdmin['last_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Position / Role <?= !$isPrimaryOwner ? '(Restricted)' : '' ?></label>
                        <input type="text" name="position" id="self_position" value="<?= htmlspecialchars($currentAdmin['position'] ?? '') ?>" <?= !$isPrimaryOwner ? 'readonly style="background: #e2e8f0; cursor: not-allowed;" title="Position cannot be modified by council officers"' : '' ?>>
                    </div>
                    <div class="form-group">
                        <label>Email Address (Locked & Uneditable)</label>
                        <input type="email" value="<?= htmlspecialchars($currentAdmin['email'] ?? '') ?>" disabled style="background: #e2e8f0; cursor: not-allowed;" title="Email cannot be changed">
                    </div>
                    <div class="form-group">
                        <label>Contact Number (Editable)</label>
                        <input type="text" name="contact_number" id="self_contact_number" value="<?= htmlspecialchars($currentAdmin['contact_number'] ?? '') ?>" placeholder="09XXXXXXXXX" maxlength="11" inputmode="numeric">
                    </div>
                    <button type="submit" id="saveSelfProfileBtn" class="btn-save-profile submit-btn-blurred" disabled>
                        <i class="fa-solid fa-floppy-disk"></i> Save Changes
                    </button>
                </form>
            </div>

            <div class="youth-content-card">
                <h3>Change Password</h3>
                <form action="" method="POST" id="changePasswordForm">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" placeholder="Enter current password" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" id="change_new_password" name="new_password" placeholder="Create new password" required>
                        <div class="password-strength-bars">
                            <div class="pwd-indicator-item" id="cp-req-capital"><div class="pwd-bar-line"></div>Capital</div>
                            <div class="pwd-indicator-item" id="cp-req-small"><div class="pwd-bar-line"></div>Small</div>
                            <div class="pwd-indicator-item" id="cp-req-number"><div class="pwd-bar-line"></div>Number</div>
                            <div class="pwd-indicator-item" id="cp-req-length"><div class="pwd-bar-line"></div>8+ chars</div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" id="change_confirm_password" name="confirm_new_password" placeholder="Confirm new password" required>
                    </div>
                    <div class="show-password-wrapper">
                        <input type="checkbox" id="show_change_password" class="custom-orange-checkbox">
                        <label for="show_change_password" style="font-size: 0.85rem; font-weight: 700; color: #0f172a; cursor: pointer;">Show Password</label>
                    </div>
                    <button type="submit" id="submitChangePwdBtn" class="btn-save-profile" disabled style="background: #0f172a; opacity: 0.5; cursor: not-allowed; margin-top: 15px;">
                        <i class="fa-solid fa-key"></i> Update Password
                    </button>
                </form>
            </div>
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
                                    <?php if ($rowIsDev && $admin_id != 1 && intval($admin['admin_id']) === 1): ?>
                                        <span style="font-size: 0.7rem; font-weight: 700; color: #64748b; background: #f1f5f9; padding: 4px 8px; border-radius: 6px;">Protected</span>
                                    <?php else: ?>
                                        <div class="dropdown-container">
                                            <button type="button" class="btn-burger-toggle" onclick="toggleDropdown(event, this)">
                                                <i class="fa-solid fa-bars"></i>
                                            </button>
                                            <div class="dropdown-menu-custom">
                                                <button type="button" class="dropdown-item" onclick="openEditAdminModal(<?= htmlspecialchars(json_encode($admin), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="fa-solid fa-pen-to-square" style="color: #0284c7;"></i> Edit Details & Role
                                                </button>
                                                <?php if (intval($admin['admin_id']) !== intval($admin_id)): ?>
                                                <button type="button" class="dropdown-item" onclick="confirmDeleteAdmin(<?= $admin['admin_id'] ?>, '<?= htmlspecialchars($admin['first_name'] . ' ' . $admin['last_name'], ENT_QUOTES) ?>')">
                                                    <i class="fa-solid fa-trash-can" style="color: #dc2626;"></i> Delete Account
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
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

<form id="resendOtpForm" action="" method="POST" style="display: none;">
    <input type="hidden" name="action" value="resend_admin_otp">
</form>

<?php if ($isPrimaryOwner): ?>
<div class="modal" id="editAdminModal" style="display: none; align-items: center; justify-content: center; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 10000;">
    <div class="modal-content landscape-admin-modal" style="background: #ffffff; padding: 2rem; border-radius: 20px; width: 100%; max-width: 700px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
        <div class="modal-header-banner" style="margin-bottom: 1.5rem;">
            <h3>Edit Administrator Account & Role</h3>
            <p>Modify official position, active status, contact details, or credentials for this admin.</p>
        </div>
        <form action="" method="POST" enctype="multipart/form-data" id="editAdminForm">
            <input type="hidden" name="action" value="edit_admin">
            <input type="hidden" name="edit_admin_id" id="modal_edit_admin_id">
            
            <div class="modal-form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="modal-column">
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">First Name</label>
                        <input type="text" id="modal_edit_first_name" name="edit_first_name" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Last Name</label>
                        <input type="text" id="modal_edit_last_name" name="edit_last_name" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Position / Role</label>
                        <select id="modal_edit_position" name="edit_position" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px; background:#f8fafc;">
                            <option value="System Developer">System Developer</option>
                            <option value="SK Chairperson">SK Chairperson</option>
                            <option value="SK Secretary">SK Secretary</option>
                            <option value="SK Treasurer">SK Treasurer</option>
                            <option value="SK Kagawad">SK Kagawad</option>
                        </select>
                    </div>
                </div>
                <div class="modal-column">
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Email Address</label>
                        <input type="email" id="modal_edit_email" name="edit_email" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Contact Number</label>
                        <input type="text" id="modal_edit_contact" name="edit_contact_number" maxlength="11" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Account Status (Activate / Inactivate)</label>
                        <select id="modal_edit_status" name="edit_account_status" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px; background:#f8fafc;">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Profile Picture (Optional update)</label>
                <input type="file" id="modal_edit_profile_picture" name="edit_profile_picture" accept="image/*" style="width:100%;">
            </div>

            <div class="modal-actions-footer" style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="modal-cancel" onclick="closeEditAdminModal()" style="padding: 0.6rem 1.2rem; background: #64748b; color: #fff; border:none; border-radius:8px; cursor:pointer;">Cancel</button>
                <button type="submit" id="saveEditAdminBtn" class="modal-confirm submit-btn-blurred" disabled style="padding: 0.6rem 1.2rem; background: #0f172a; color: #fff; border:none; border-radius:8px;">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="addAdminModal" style="display: none; align-items: center; justify-content: center; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 10000;">
    <div class="modal-content landscape-admin-modal" style="background: #ffffff; padding: 2rem; border-radius: 20px; width: 100%; max-width: 700px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
        <div class="modal-header-banner" style="margin-bottom: 1.5rem;">
            <h3>Register New Administrator</h3>
            <p>Fill out credentials and role permissions for the new portal administrator.</p>
        </div>
        <form action="" method="POST" enctype="multipart/form-data" id="addAdminForm">
            <input type="hidden" name="action" value="add_admin">
            
            <div class="modal-form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="modal-column">
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">First Name</label>
                        <input type="text" name="new_first_name" placeholder="First name" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Last Name</label>
                        <input type="text" name="new_last_name" placeholder="Last name" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Position / Role</label>
                        <select name="new_position" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px; background:#f8fafc;">
                            <option value="">Select Position...</option>
                            <option value="System Developer">System Developer</option>
                            <?php if ($chairpersonCount < 1): ?><option value="SK Chairperson">SK Chairperson (Limit: 1)</option><?php endif; ?>
                            <?php if ($secretaryCount < 1): ?><option value="SK Secretary">SK Secretary (Limit: 1)</option><?php endif; ?>
                            <?php if ($treasurerCount < 1): ?><option value="SK Treasurer">SK Treasurer (Limit: 1)</option><?php endif; ?>
                            <?php if ($kagawadCount < 7): ?><option value="SK Kagawad">SK Kagawad (<?= 7 - $kagawadCount ?> remaining)</option><?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Contact Number</label>
                        <input type="text" name="new_contact_number" maxlength="11" placeholder="09XXXXXXXXX" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                </div>
                <div class="modal-column">
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Email Address</label>
                        <input type="email" name="new_email" placeholder="name@example.com" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Password</label>
                        <input type="password" id="new_password" name="new_password" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px;">
                        <div class="password-strength-bars">
                            <div class="pwd-indicator-item" id="req-capital"><div class="pwd-bar-line"></div>Capital</div>
                            <div class="pwd-indicator-item" id="req-small"><div class="pwd-bar-line"></div>Small</div>
                            <div class="pwd-indicator-item" id="req-number"><div class="pwd-bar-line"></div>Number</div>
                            <div class="pwd-indicator-item" id="req-length"><div class="pwd-bar-line"></div>8+ chars</div>
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label style="display:block; font-size: 0.85rem; font-weight:700; margin-bottom:4px;">Confirm Password</label>
                        <input type="password" id="new_confirm_password" name="new_confirm_password" required style="width:100%; padding:0.65rem; border:1px solid #cbd5e1; border-radius:8px;">
                    </div>
                    <div class="show-password-wrapper">
                        <input type="checkbox" id="show_admin_password" class="custom-orange-checkbox">
                        <label for="show_admin_password" style="font-size: 0.85rem; font-weight: 700; color: #0f172a; cursor: pointer;">Show Password</label>
                    </div>
                </div>
            </div>

            <div class="modal-actions-footer" style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 1rem;">
                <button type="button" class="modal-cancel" onclick="closeAddModal()" style="padding: 0.6rem 1.2rem; background: #64748b; color: #fff; border:none; border-radius:8px; cursor:pointer;">Cancel</button>
                <button type="submit" id="submitNewAdminBtn" class="modal-confirm submit-btn-blurred" disabled style="padding: 0.6rem 1.2rem; background: #0f172a; color: #fff; border:none; border-radius:8px;">Create Admin</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="modal" id="otpModal" style="display: <?= isset($_SESSION['admin_otp_code']) ? 'flex' : 'none' ?>; align-items: center; justify-content: center; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 10005;">
    <div class="modal-content otp-modal-box">
        <div class="otp-icon-wrapper">
            <i class="fa-solid fa-key"></i>
        </div>
        <h3 style="font-size: 1.35rem; font-weight: 800; color: #0f172a; margin-bottom: 0.35rem;">Account Verification</h3>
        <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1.25rem;">Enter the 6-digit code sent to your email</p>
        
        <form action="" method="POST" id="otpForm">
            <input type="hidden" name="action" value="verify_admin_otp">
            <input type="hidden" name="otp_code" id="finalOtpCode">
            
            <div class="otp-digit-group">
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric">
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric">
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric">
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric">
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric">
                <input type="text" class="otp-box-input" maxlength="1" inputmode="numeric">
            </div>

            <button type="submit" class="btn-verify-otp-action">Verify OTP Code</button>
            <button type="button" onclick="closeOtpModal()" style="background: #e2e8f0; color: #334155; border: none; width: 100%; padding: 0.75rem; border-radius: 12px; font-size: 0.85rem; font-weight: 700; cursor: pointer;">Cancel / Exit</button>
        </form>

        <div style="margin-top: 1.25rem; font-size: 0.82rem; color: #64748b;">
            Didn't receive the code? <a href="#" onclick="document.getElementById('resendOtpForm').submit(); return false;" style="color: #f97316; font-weight: 700; text-decoration: none;">Resend code</a>
        </div>
    </div>
</div>

<script>
function toggleDropdown(event, button) {
    event.stopPropagation();
    const container = button.closest('.dropdown-container');
    document.querySelectorAll('.dropdown-container').forEach(c => {
        if (c !== container) c.classList.remove('active');
    });
    container.classList.toggle('active');
}

window.addEventListener('click', function() {
    document.querySelectorAll('.dropdown-container').forEach(c => {
        c.classList.remove('active');
    });
});

function setSubmitButtonState(btn, enabled) {
    if (!btn) return;
    btn.disabled = !enabled;
    btn.classList.toggle('submit-btn-ready', enabled);
    btn.classList.toggle('submit-btn-blurred', !enabled);
}

let initialSelfProfileSnapshot = null;

function evaluateSelfProfileButton() {
    const firstEl = document.getElementById('self_first_name');
    const lastEl = document.getElementById('self_last_name');
    const posEl = document.getElementById('self_position');
    const contactEl = document.getElementById('self_contact_number');
    const fileEl = document.getElementById('myAvatarInput');
    const saveBtn = document.getElementById('saveSelfProfileBtn');

    if (!firstEl || !lastEl || !posEl || !contactEl || !saveBtn || !initialSelfProfileSnapshot) {
        return;
    }

    const allRequiredFilled = firstEl.value.trim() !== '' && lastEl.value.trim() !== '';
    const hasAnyChange =
        firstEl.value !== initialSelfProfileSnapshot.first_name ||
        lastEl.value !== initialSelfProfileSnapshot.last_name ||
        posEl.value !== initialSelfProfileSnapshot.position ||
        contactEl.value !== initialSelfProfileSnapshot.contact_number ||
        Boolean(fileEl && fileEl.files && fileEl.files.length > 0);

    setSubmitButtonState(saveBtn, allRequiredFilled && hasAnyChange);
}

let initialEditAdminSnapshot = null;

function evaluateEditAdminSaveButton() {
    const firstEl = document.getElementById('modal_edit_first_name');
    const lastEl = document.getElementById('modal_edit_last_name');
    const posEl = document.getElementById('modal_edit_position');
    const emailEl = document.getElementById('modal_edit_email');
    const contactEl = document.getElementById('modal_edit_contact');
    const statusEl = document.getElementById('modal_edit_status');
    const fileEl = document.getElementById('modal_edit_profile_picture');
    const saveBtn = document.getElementById('saveEditAdminBtn');

    if (!firstEl || !lastEl || !posEl || !emailEl || !contactEl || !statusEl || !saveBtn || !initialEditAdminSnapshot) {
        return;
    }

    const allRequiredFilled =
        firstEl.value.trim() !== '' &&
        lastEl.value.trim() !== '' &&
        posEl.value.trim() !== '' &&
        emailEl.value.trim() !== '' &&
        contactEl.value.trim() !== '' &&
        statusEl.value.trim() !== '';

    const hasAnyChange =
        firstEl.value !== initialEditAdminSnapshot.first_name ||
        lastEl.value !== initialEditAdminSnapshot.last_name ||
        posEl.value !== initialEditAdminSnapshot.position ||
        emailEl.value !== initialEditAdminSnapshot.email ||
        contactEl.value !== initialEditAdminSnapshot.contact_number ||
        statusEl.value !== initialEditAdminSnapshot.account_status ||
        Boolean(fileEl && fileEl.files && fileEl.files.length > 0);

    setSubmitButtonState(saveBtn, allRequiredFilled && hasAnyChange);
}

function openAddModal() {
    document.getElementById('addAdminModal').style.display = 'flex';
    if (typeof validateNewAdminPass === 'function') {
        validateNewAdminPass();
    }
}
function closeAddModal() { document.getElementById('addAdminModal').style.display = 'none'; }
function closeOtpModal() {
    document.getElementById('otpModal').style.display = 'none';
    document.querySelectorAll('.otp-box-input').forEach(inp => { inp.value = ''; });
    const finalOtpInput = document.getElementById('finalOtpCode');
    if (finalOtpInput) finalOtpInput.value = '';
    const body = new URLSearchParams();
    body.append('action', 'dismiss_admin_otp');
    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    }).catch(() => {});
}

function openEditAdminModal(admin) {
    document.getElementById('modal_edit_admin_id').value = admin.admin_id;
    document.getElementById('modal_edit_first_name').value = admin.first_name ?? '';
    document.getElementById('modal_edit_last_name').value = admin.last_name ?? '';
    document.getElementById('modal_edit_position').value = admin.position ?? '';
    document.getElementById('modal_edit_email').value = admin.email ?? '';
    document.getElementById('modal_edit_contact').value = admin.contact_number ?? '';
    document.getElementById('modal_edit_status').value = admin.account_status || 'Active';
    const fileEl = document.getElementById('modal_edit_profile_picture');
    if (fileEl) fileEl.value = '';

    initialEditAdminSnapshot = {
        first_name: admin.first_name ?? '',
        last_name: admin.last_name ?? '',
        position: admin.position ?? '',
        email: admin.email ?? '',
        contact_number: admin.contact_number ?? '',
        account_status: admin.account_status || 'Active'
    };

    evaluateEditAdminSaveButton();
    document.getElementById('editAdminModal').style.display = 'flex';
}
function closeEditAdminModal() {
    document.getElementById('editAdminModal').style.display = 'none';
}

function confirmDeleteAdmin(id, name) {
    Swal.fire({
        title: 'Delete Administrator?',
        text: `Are you sure you want to remove "${name}"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#9f1239',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Delete'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('targetAdminId').value = id;
            document.getElementById('deleteAdminForm').submit();
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const selfFirstEl = document.getElementById('self_first_name');
    const selfLastEl = document.getElementById('self_last_name');
    const selfPosEl = document.getElementById('self_position');
    const selfContactEl = document.getElementById('self_contact_number');
    const selfForm = document.getElementById('selfProfileForm');

    if (selfFirstEl && selfLastEl && selfPosEl && selfContactEl) {
        initialSelfProfileSnapshot = {
            first_name: selfFirstEl.value,
            last_name: selfLastEl.value,
            position: selfPosEl.value,
            contact_number: selfContactEl.value
        };
        evaluateSelfProfileButton();
    }

    if (selfForm) {
        selfForm.addEventListener('input', evaluateSelfProfileButton);
        selfForm.addEventListener('change', evaluateSelfProfileButton);
        selfForm.addEventListener('submit', (e) => {
            evaluateSelfProfileButton();
            const saveBtn = document.getElementById('saveSelfProfileBtn');
            if (saveBtn && saveBtn.disabled) e.preventDefault();
        });
    }

    const inputs = document.querySelectorAll('.otp-box-input');
    const finalOtpInput = document.getElementById('finalOtpCode');
    inputs.forEach((input, index) => {
        input.addEventListener('input', (e) => {
            const val = e.target.value;
            if (val && index < inputs.length - 1) inputs[index + 1].focus();
            let code = '';
            inputs.forEach(inp => code += inp.value);
            if (finalOtpInput) finalOtpInput.value = code;
        });
    });

    const searchInput = document.getElementById('adminLiveSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            document.querySelectorAll('.admin-table tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        });
    }

    const editForm = document.getElementById('editAdminForm');
    if (editForm) {
        editForm.addEventListener('input', evaluateEditAdminSaveButton);
        editForm.addEventListener('change', evaluateEditAdminSaveButton);
        editForm.addEventListener('submit', (e) => {
            evaluateEditAdminSaveButton();
            const saveBtn = document.getElementById('saveEditAdminBtn');
            if (saveBtn && saveBtn.disabled) e.preventDefault();
        });
    }
});

const addAdminForm = document.getElementById('addAdminForm');
const newPasswordInput = document.getElementById('new_password');
const confirmPasswordInput = document.getElementById('new_confirm_password');
const submitNewAdminBtn = document.getElementById('submitNewAdminBtn');
const showAdminPasswordCheckbox = document.getElementById('show_admin_password');

let validateNewAdminPass = null;

if (newPasswordInput && confirmPasswordInput && submitNewAdminBtn) {
    const reqCapital = document.getElementById('req-capital');
    const reqSmall = document.getElementById('req-small');
    const reqNumber = document.getElementById('req-number');
    const reqLength = document.getElementById('req-length');

    validateNewAdminPass = function() {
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

        const requiredInputs = addAdminForm
            ? Array.from(addAdminForm.querySelectorAll('input[required], select[required], textarea[required]'))
            : [];
        const allFieldsFilled = requiredInputs.every((el) => el.value.trim() !== '');

        const allValid = allFieldsFilled && hasUpper && hasLower && hasNumber && hasLength && val === confirmVal && val !== '';
        setSubmitButtonState(submitNewAdminBtn, allValid);
    };

    if (addAdminForm) {
        addAdminForm.addEventListener('input', validateNewAdminPass);
        addAdminForm.addEventListener('change', validateNewAdminPass);
        addAdminForm.addEventListener('submit', (e) => {
            validateNewAdminPass();
            if (submitNewAdminBtn.disabled) e.preventDefault();
        });
    }

    if (showAdminPasswordCheckbox) {
        showAdminPasswordCheckbox.addEventListener('change', function() {
            const t = this.checked ? 'text' : 'password';
            newPasswordInput.type = t;
            confirmPasswordInput.type = t;
        });
    }

    validateNewAdminPass();
}

const changeNewPasswordInput = document.getElementById('change_new_password');
const changeConfirmPasswordInput = document.getElementById('change_confirm_password');
const submitChangePwdBtn = document.getElementById('submitChangePwdBtn');
const showChangePasswordCheckbox = document.getElementById('show_change_password');

if (changeNewPasswordInput && changeConfirmPasswordInput && submitChangePwdBtn) {
    const cpReqCapital = document.getElementById('cp-req-capital');
    const cpReqSmall = document.getElementById('cp-req-small');
    const cpReqNumber = document.getElementById('cp-req-number');
    const cpReqLength = document.getElementById('cp-req-length');

    function validateChangePass() {
        const val = changeNewPasswordInput.value;
        const confirmVal = changeConfirmPasswordInput.value;
        const hasUpper = /[A-Z]/.test(val);
        const hasLower = /[a-z]/.test(val);
        const hasNumber = /[0-9]/.test(val);
        const hasLength = val.length >= 8;

        cpReqCapital.classList.toggle('met', hasUpper);
        cpReqSmall.classList.toggle('met', hasLower);
        cpReqNumber.classList.toggle('met', hasNumber);
        cpReqLength.classList.toggle('met', hasLength);

        const allValid = hasUpper && hasLower && hasNumber && hasLength && val === confirmVal && val !== '';

        if (allValid) {
            submitChangePwdBtn.removeAttribute('disabled');
            submitChangePwdBtn.style.opacity = '1';
            submitChangePwdBtn.style.cursor = 'pointer';
        } else {
            submitChangePwdBtn.setAttribute('disabled', 'true');
            submitChangePwdBtn.style.opacity = '0.5';
            submitChangePwdBtn.style.cursor = 'not-allowed';
        }
    }

    changeNewPasswordInput.addEventListener('input', validateChangePass);
    changeConfirmPasswordInput.addEventListener('input', validateChangePass);

    if (showChangePasswordCheckbox) {
        showChangePasswordCheckbox.addEventListener('change', function() {
            const t = this.checked ? 'text' : 'password';
            changeNewPasswordInput.type = t;
            changeConfirmPasswordInput.type = t;
        });
    }
}
</script>