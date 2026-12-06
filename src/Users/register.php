<?php
session_start();
require_once '../../Database/db_connection.php';
require_once '../system_settings.php';

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = '';
$success = '';
$registration_success = false;

function setting_asset($path, $default = '') {
    if (empty($path)) {
        $path = $default;
    }
    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }
    return '../../' . ltrim($path, '/');
}

$systemLogo = setting_asset(setting('system_logo'), 'public/MYER_Logo.png');
$favicon = setting_asset(setting('favicon'), 'public/MYER_Logo.png');

$registrationEnabled = (int) setting('allow_user_registration', 1);
$termsRequired = (int) setting('require_terms_agreement', 1);

if (empty($_SESSION['register_csrf_token'])) {
    $_SESSION['register_csrf_token'] = bin2hex(random_bytes(32));
}
$registerCsrfToken = $_SESSION['register_csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
    header('Content-Type: application/json; charset=UTF-8');

    $postedToken = $_POST['csrf_token'] ?? '';
    if (empty($postedToken) || !hash_equals($_SESSION['register_csrf_token'], $postedToken)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid security token. Please refresh the page and try again.']);
        exit;
    }

    if (!$registrationEnabled) {
        echo json_encode(['status' => 'error', 'message' => 'Registration is currently closed.']);
        exit;
    }

    if ($_POST['action_type'] === 'send_otp') {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $birthday = trim($_POST['birthday'] ?? '');
        $purok = trim($_POST['purok'] ?? '');
        $civil_status = trim($_POST['civil_status'] ?? '');
        $youth_classification = trim($_POST['youth_classification'] ?? '');
        $sk_voter = trim($_POST['sk_voter'] ?? '');
        $contact_number = trim($_POST['contact_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $terms_agreed = isset($_POST['terms_agreed']) && $_POST['terms_agreed'] === '1';

        if (
            $first_name === '' ||
            $last_name === '' ||
            $gender === '' ||
            $birthday === '' ||
            $purok === '' ||
            $civil_status === '' ||
            $youth_classification === '' ||
            $sk_voter === '' ||
            $contact_number === '' ||
            $email === '' ||
            $password === '' ||
            $confirm_password === ''
        ) {
            echo json_encode(['status' => 'error', 'message' => 'Please complete all required registration fields.']);
            exit;
        }

        if (!preg_match('/^09[0-9]{9}$/', $contact_number)) {
            echo json_encode(['status' => 'error', 'message' => 'Contact number must be 11 digits starting with 09.']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid email format. Please use a valid email address (e.g., name@example.com).']);
            exit;
        }

        if (
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password) ||
            strlen($password) < 8 ||
            $password !== $confirm_password
        ) {
            echo json_encode(['status' => 'error', 'message' => 'Password must meet all security requirements and match confirmation.']);
            exit;
        }

        if ($termsRequired && !$terms_agreed) {
            echo json_encode(['status' => 'error', 'message' => 'You must agree to the Terms and Conditions before registering.']);
            exit;
        }

        $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();
        if ($result->num_rows > 0) {
            echo json_encode(['status' => 'error', 'message' => 'This email address is already registered.']);
            exit;
        }
        $check->close();

        $otp = sprintf("%06d", random_int(0, 999999));
        $_SESSION['email_otp'] = $otp;
        $_SESSION['email_otp_expires'] = time() + 600;
        $_SESSION['verify_email'] = $email;

        $systemName = setting('system_name') ?? 'Milagroso Youth Event Registration';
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
            $mail->addAddress($email, $first_name . ' ' . $last_name);

            $mail->isHTML(true);
            $mail->Subject = 'Email Verification OTP - Milagroso Youth Event Registration';
            $mail->Body    = '
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="color-scheme" content="light dark">
                <meta name="supported-color-schemes" content="light dark">
                <title>Email Verification OTP</title>
            </head>
            <body style="margin: 0; padding: 0; background-color: #f8fafc; color: #0f172a; font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif;">
                <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; color: #0f172a; margin: 32px auto; border-radius: 18px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);">
                    <tr>
                        <td style="background: linear-gradient(135deg, #ea580c 0%, #f97316 55%, #0284c7 100%); padding: 34px 28px; text-align: center; border-bottom: 4px solid #0f172a;">
                            <div style="display: inline-block; background-color: rgba(15, 23, 42, 0.85); color: #ffffff; font-size: 11px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; padding: 6px 16px; border-radius: 999px; margin-bottom: 12px;">Account Verification Code</div>
                            <h1 style="color: #ffffff; margin: 0; font-size: 21px; font-weight: 800; letter-spacing: 0.3px;">' . htmlspecialchars($systemName) . '</h1>
                            <p style="color: #ffffff; margin: 6px 0 0 0; font-size: 13px; font-weight: 500;">Barangay Milagroso Youth Community Portal</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 36px 32px; background-color: #ffffff; color: #0f172a;">
                            <h2 style="margin-top: 0; margin-bottom: 12px; color: #0f172a; font-size: 22px; font-weight: 700;">Hello, ' . htmlspecialchars($first_name) . '! Welcome to the Youth Portal</h2>
                            <p style="line-height: 1.7; font-size: 15px; color: #1e293b; margin: 0 0 16px 0;">Thank you for registering with the Barangay Milagroso Youth Portal. We are excited to welcome you to upcoming youth activities, leadership programs, and community initiatives.</p>
                            <p style="line-height: 1.7; font-size: 15px; color: #1e293b; margin: 0 0 24px 0;">Please enter the One-Time Password (OTP) below to verify your email address and complete your registration step:</p>
                            <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="margin: 22px 0 26px 0;">
                                <tr>
                                    <td style="background-color: #fff7ed; border: 2px dashed #ea580c; border-radius: 14px; padding: 22px 20px; text-align: center;">
                                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: #9a3412; margin-bottom: 8px;">Your 6-Digit Verification OTP</div>
                                        <span style="font-size: 34px; font-weight: 800; color: #c2410c; letter-spacing: 8px;">' . $otp . '</span>
                                    </td>
                                </tr>
                            </table>
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f0f9ff; border: 1px solid #bae6fd; border-radius: 12px; padding: 16px 18px; margin-bottom: 24px;">
                                <tr>
                                    <td style="color: #0f172a; font-size: 13px; line-height: 1.65;">
                                        <strong style="color: #0369a1;">Security Notice:</strong> This verification code is valid for <strong>10 minutes</strong>. If you did not request this account registration, please disregard this message safely.
                                    </td>
                                </tr>
                            </table>
                            <p style="margin-top: 22px; margin-bottom: 0; font-size: 15px; line-height: 1.65; color: #0f172a;">Warm regards,<br><strong>Milagroso Youth Administration System</strong></p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #f1f5f9; padding: 20px 28px; text-align: center; border-top: 1px solid #e2e8f0; color: #0f172a;">
                            <p style="margin: 0 0 4px 0; font-size: 12px; font-weight: 700; color: #0f172a;">Barangay Milagroso Youth Council &bull; Empowering Local Youth</p>
                            <p style="margin: 0; font-size: 12px; color: #334155;">&copy; ' . date('Y') . ' ' . htmlspecialchars($systemName) . '. All rights reserved.</p>
                        </td>
                    </tr>
                </table>
            </body>
            </html>';

            $mail->send();
            echo json_encode(['status' => 'success']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Could not send verification email right now. Please try again.']);
            exit;
        }
    }

    elseif ($_POST['action_type'] === 'verify_and_register') {
        $entered_otp = trim($_POST['otp_code'] ?? '');
        $session_otp = $_SESSION['email_otp'] ?? '';
        $otp_expires = $_SESSION['email_otp_expires'] ?? 0;
        $verify_email = $_SESSION['verify_email'] ?? '';

        if (empty($entered_otp) || empty($session_otp) || time() > $otp_expires || !hash_equals($session_otp, $entered_otp)) {
            echo json_encode(['status' => 'error', 'message' => 'Incorrect or expired verification code. Please check your digits or request a new code.']);
            exit;
        }

        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $birthday = trim($_POST['birthday'] ?? '');
        $barangay_address = "Milagroso";
        $purok = trim($_POST['purok'] ?? '');
        $civil_status = trim($_POST['civil_status'] ?? '');
        $youth_classification = trim($_POST['youth_classification'] ?? '');
        $sk_voter = trim($_POST['sk_voter'] ?? '');
        $contact_number = trim($_POST['contact_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $terms_agreed = (isset($_POST['terms_agreed']) && $_POST['terms_agreed'] === '1') ? 1 : 0;
        $email_verified = 1;
        $account_status = 'Pending';

        if (
            $first_name === '' ||
            $last_name === '' ||
            $gender === '' ||
            $birthday === '' ||
            $purok === '' ||
            $civil_status === '' ||
            $youth_classification === '' ||
            $sk_voter === '' ||
            $contact_number === '' ||
            $email === '' ||
            $password === '' ||
            $confirm_password === ''
        ) {
            echo json_encode(['status' => 'error', 'message' => 'All registration fields are required.']);
            exit;
        }

        if ($verify_email !== $email) {
            echo json_encode(['status' => 'error', 'message' => 'Email address does not match the verified email.']);
            exit;
        }

        if ($termsRequired && $terms_agreed !== 1) {
            echo json_encode(['status' => 'error', 'message' => 'You must agree to the Terms and Conditions.']);
            exit;
        }

        if (
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password) ||
            strlen($password) < 8 ||
            $password !== $confirm_password
        ) {
            echo json_encode(['status' => 'error', 'message' => 'Password does not meet security requirements.']);
            exit;
        }

        $allowedGenders = ['Male', 'Female'];
        $allowedPuroks = ['Purok 1', 'Purok 2', 'Purok 3', 'Purok 4', 'Purok 5'];
        $allowedCivilStatuses = ['Single', 'Married', 'Widowed', 'Separated'];
        $allowedClassifications = ['In-School Youth', 'Out-of-School Youth', 'Working Student', 'Employed Youth'];
        $allowedSkVoter = ['Yes', 'No'];

        if (
            !in_array($gender, $allowedGenders, true) ||
            !in_array($purok, $allowedPuroks, true) ||
            !in_array($civil_status, $allowedCivilStatuses, true) ||
            !in_array($youth_classification, $allowedClassifications, true) ||
            !in_array($sk_voter, $allowedSkVoter, true) ||
            !preg_match('/^09[0-9]{9}$/', $contact_number) ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid field values submitted.']);
            exit;
        }

        $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            echo json_encode(['status' => 'error', 'message' => 'This email address is already registered.']);
            exit;
        } else {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("
                INSERT INTO users (first_name, last_name, gender, birthday, barangay_address, purok, civil_status, youth_classification, sk_voter, contact_number, email, password, email_verified, account_status, terms_agreed, terms_agreed_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CASE WHEN ? = 1 THEN NOW() ELSE NULL END)
            ");
            $stmt->bind_param("ssssssssssssisii", $first_name, $last_name, $gender, $birthday, $barangay_address, $purok, $civil_status, $youth_classification, $sk_voter, $contact_number, $email, $hashed_password, $email_verified, $account_status, $terms_agreed, $terms_agreed);

            try {
                if ($stmt->execute()) {
                    $systemName = setting('system_name') ?? 'Milagroso Youth Event Registration';
                    $adminQuery = $conn->query("SELECT email FROM admins");
                    if ($adminQuery) {
                        $mailerAdmin = new PHPMailer(true);
                        try {
                            $mailerAdmin->isSMTP();
                            $mailerAdmin->Host       = 'smtp.gmail.com';
                            $mailerAdmin->SMTPAuth   = true;
                            $mailerAdmin->Username   = 'milagrosoeventregistration@gmail.com';
                            $mailerAdmin->Password   = 'xmcxzymummieddsj';
                            $mailerAdmin->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                            $mailerAdmin->Port       = 587;
                            $mailerAdmin->SMTPOptions = array(
                                'ssl' => array(
                                    'verify_peer' => false,
                                    'verify_peer_name' => false,
                                    'allow_self_signed' => true
                                )
                            );
                            $mailerAdmin->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Council Administration');
                            $mailerAdmin->isHTML(true);

                            while ($admin = $adminQuery->fetch_assoc()) {
                                $adminEmail = $admin['email'];
                                if (!empty($adminEmail)) {
                                    $mailerAdmin->clearAddresses();
                                    $mailerAdmin->addAddress($adminEmail);
                                    $subject = "Action Required: New Residency Verification Pending for " . $first_name . " " . $last_name;
                                    $emailBody = '
                                    <!DOCTYPE html>
                                    <html lang="en">
                                    <head>
                                        <meta charset="UTF-8">
                                        <meta name="color-scheme" content="light dark">
                                        <meta name="supported-color-schemes" content="light dark">
                                        <title>Residency Verification Request</title>
                                    </head>
                                    <body style="margin: 0; padding: 0; background-color: #f8fafc; color: #0f172a; font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif;">
                                        <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; color: #0f172a; margin: 32px auto; border-radius: 18px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);">
                                            <tr>
                                                <td style="background: linear-gradient(135deg, #ea580c 0%, #f97316 55%, #0284c7 100%); padding: 34px 28px; text-align: center; border-bottom: 4px solid #0f172a;">
                                                    <div style="display: inline-block; background-color: rgba(15, 23, 42, 0.85); color: #ffffff; font-size: 11px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; padding: 6px 16px; border-radius: 999px; margin-bottom: 12px;">Residency Approval Review</div>
                                                    <h2 style="color: #ffffff; margin: 0; font-size: 21px; font-weight: 800; letter-spacing: 0.3px;">' . htmlspecialchars($systemName) . '</h2>
                                                    <p style="color: #ffffff; margin: 6px 0 0 0; font-size: 13px; font-weight: 500;">Barangay Milagroso Youth Council Administration</p>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 36px 32px; background-color: #ffffff; color: #0f172a; line-height: 1.65;">
                                                    <p style="margin-top: 0; font-size: 15px; color: #0f172a;"><strong>Dear Administrator,</strong></p>
                                                    <p style="font-size: 15px; color: #1e293b;">A new youth applicant has completed registration and verified their email address. Their residency application is now ready for your formal review and approval decision.</p>
                                                    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #fff7ed; border: 1px solid #fed7aa; border-radius: 14px; padding: 20px 22px; margin: 22px 0;">
                                                        <tr>
                                                            <td style="color: #0f172a;">
                                                                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.4px; color: #9a3412; margin-bottom: 12px; text-align: center;">Applicant Residency Details</div>
                                                                <p style="margin: 0 0 8px 0; font-size: 14px; color: #0f172a;"><strong>Applicant Name:</strong> ' . htmlspecialchars($first_name . ' ' . $last_name) . '</p>
                                                                <p style="margin: 0 0 8px 0; font-size: 14px; color: #0f172a;"><strong>Email Address:</strong> ' . htmlspecialchars($email) . '</p>
                                                                <p style="margin: 0 0 8px 0; font-size: 14px; color: #0f172a;"><strong>Contact Number:</strong> ' . htmlspecialchars($contact_number) . '</p>
                                                                <p style="margin: 0; font-size: 14px; color: #0f172a;"><strong>Purok Address:</strong> ' . htmlspecialchars($purok . ', Milagroso') . '</p>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f0f9ff; border: 1px solid #bae6fd; border-radius: 12px; padding: 16px 18px; margin-bottom: 24px;">
                                                        <tr>
                                                            <td style="color: #0f172a; font-size: 13px; line-height: 1.65;">
                                                                <strong style="color: #0369a1;">Action Needed:</strong> Please log in to the administrator portal to verify the applicant\'s local residency against official records and approve or decline their application.
                                                            </td>
                                                        </tr>
                                                    </table>
                                                    <p style="margin-top: 22px; margin-bottom: 0; font-size: 15px; line-height: 1.65; color: #0f172a;">Respectfully yours,<br><strong>Milagroso Youth Administration System</strong></p>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="background-color: #f1f5f9; padding: 20px 28px; text-align: center; border-top: 1px solid #e2e8f0; color: #0f172a;">
                                                    <p style="margin: 0 0 4px 0; font-size: 12px; font-weight: 700; color: #0f172a;">Barangay Milagroso Youth Council &bull; Official Governance Notice</p>
                                                    <p style="margin: 0; font-size: 12px; color: #334155;">&copy; ' . date('Y') . ' ' . htmlspecialchars($systemName) . '. All rights reserved.</p>
                                                </td>
                                            </tr>
                                        </table>
                                    </body>
                                    </html>';
                                    $mailerAdmin->Subject = $subject;
                                    $mailerAdmin->Body = $emailBody;
                                    $mailerAdmin->send();
                                }
                            }
                        } catch (Exception $e) {}
                    }

                    unset($_SESSION['email_otp']);
                    unset($_SESSION['email_otp_expires']);
                    unset($_SESSION['verify_email']);
                    $_SESSION['register_csrf_token'] = bin2hex(random_bytes(32));
                    echo json_encode(['status' => 'success']);
                    exit;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Database insertion failed.']);
                    exit;
                }
            } catch (mysqli_sql_exception $e) {
                echo json_encode(['status' => 'error', 'message' => 'Email already exists in database.']);
                exit;
            }
            $stmt->close();
        }
        $check->close();
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | <?= setting_html('system_name') ?></title>
    <link rel="icon" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>" type="image/png">
    <link rel="stylesheet" href="../../CSS/Users/register.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .myers-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        .myers-modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        .myers-modal-card {
            background: #ffffff;
            width: 100%;
            max-width: 480px;
            padding: 40px 30px;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            text-align: center;
            position: relative;
            transform: translateY(20px);
            transition: transform 0.3s ease;
            font-family: inherit;
        }
        .myers-modal-overlay.active .myers-modal-card {
            transform: translateY(0);
        }
        .myers-close-btn {
            position: absolute;
            top: 18px;
            right: 18px;
            background: #f1f5f9;
            border: none;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s, color 0.2s;
        }
        .myers-close-btn:hover {
            background: #e2e8f0;
            color: #0f172a;
        }
        .myers-icon-box {
            width: 72px;
            height: 72px;
            background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);
            color: #ea580c;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px auto;
            font-size: 32px;
            box-shadow: 0 10px 15px -3px rgba(234, 88, 12, 0.15);
        }
        .myers-modal-card h3 {
            font-size: 22px;
            color: #0f172a;
            margin-bottom: 8px;
            font-weight: 700;
        }
        .myers-modal-card p {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 28px;
            line-height: 1.6;
        }
        .otp-inputs-container {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 24px;
        }
        .otp-digit-box {
            width: 48px;
            height: 56px;
            font-size: 24px;
            font-weight: 700;
            text-align: center;
            border: 2px solid #cbd5e1;
            border-radius: 12px;
            outline: none;
            background: #f8fafc;
            color: #0f172a;
            transition: all 0.2s ease;
        }
        .otp-digit-box:focus {
            border-color: #ea580c;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(234, 88, 12, 0.1);
        }
        .myers-btn-primary {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.2s, transform 0.1s;
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.25);
            margin-bottom: 18px;
        }
        .myers-btn-primary:hover {
            opacity: 0.95;
            transform: translateY(-1px);
        }
        .myers-resend-text {
            font-size: 13px;
            color: #64748b;
        }
        .myers-resend-link {
            color: #ea580c;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
        }
        .myers-resend-link:hover {
            text-decoration: underline;
        }
        .myers-resend-link.disabled {
            color: #94a3b8;
            cursor: not-allowed;
            text-decoration: none;
        }
        .developer-credit-footer {
            margin-top: 20px;
            font-size: 11px;
            color: #94a3b8;
            border-top: 1px solid #f1f5f9;
            padding-top: 12px;
            font-weight: 500;
        }
        .fixed-barangay-display {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #0f172a;
            font-weight: 600;
            padding: 11px 14px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .fixed-barangay-display span {
            font-size: 12px;
            color: #ea580c;
            background: #fff7ed;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 500;
            border: 1px solid #ffedd5;
        }
        .btn-register-gated {
            background: #cbd5e1 !important;
            background-color: #cbd5e1 !important;
            color: #64748b !important;
            border: none !important;
            cursor: not-allowed !important;
            opacity: 0.85 !important;
            box-shadow: none !important;
            transition: background-color 0.2s ease, color 0.2s ease, opacity 0.2s ease, transform 0.15s ease;
        }
        .btn-register-gated.ready-orange {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%) !important;
            background-color: #f25c43 !important;
            color: #ffffff !important;
            cursor: pointer !important;
            opacity: 1 !important;
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.25) !important;
        }
        .btn-register-gated.ready-orange:hover {
            background-color: #dc4c34 !important;
            transform: translateY(-1px);
        }
        #loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            z-index: 99999;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }
        .loading-bars-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
            height: 60px;
        }
        .loading-bar {
            width: 10px;
            background-color: #ea580c;
            border-radius: 6px;
            animation: barPulse 1.2s infinite ease-in-out;
        }
        .loading-bar:nth-child(1) { height: 25px; animation-delay: -1.1s; }
        .loading-bar:nth-child(2) { height: 45px; animation-delay: -1.0s; }
        .loading-bar:nth-child(3) { height: 60px; animation-delay: -0.9s; }
        .loading-bar:nth-child(4) { height: 45px; animation-delay: -0.8s; }
        .loading-bar:nth-child(5) { height: 25px; animation-delay: -0.7s; }
        @keyframes barPulse {
            0%, 40%, 100% { transform: scaleY(0.4); opacity: 0.5; }
            20% { transform: scaleY(1); opacity: 1; }
        }
    </style>
</head>
<body>
<div id="loading-overlay">
    <div class="loading-bars-wrapper">
        <div class="loading-bar"></div>
        <div class="loading-bar"></div>
        <div class="loading-bar"></div>
        <div class="loading-bar"></div>
        <div class="loading-bar"></div>
    </div>
    <p id="loading-text" style="margin-top: 1.2rem; font-weight: 700; color: #0f172a; font-size: 16px;">Sending verification code to your email...</p>
</div>

<div id="registration-form">
    <div class="reg-sidebar">
        <div class="reg-brand-box">
            <img src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= setting_html('system_short_name') ?> Logo" class="reg-logo-img">
            <h3><?= setting_html('system_short_name') ?></h3>
            <p><?= setting_html('system_description', 'Empowering the Youth of Milagroso') ?></p>
        </div>
        <div class="reg-step-row">
            <div class="reg-step-badge">1</div>
            <p>Fill out your accurate profile information.</p>
        </div>
        <div class="reg-step-row">
            <div class="reg-step-badge accent-bg">2</div>
            <p>Submit your details to unlock community events.</p>
        </div>
    </div>

    <div class="reg-form-content">
        <a href="../../index.php" class="back-home-btn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            Back to Home
        </a>

        <?php if (!empty($error)): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($registrationEnabled): ?>
        <form id="userRegistrationForm">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($registerCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <h1>Create Account</h1>

            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" placeholder="Enter first name" required>
            </div>

            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" placeholder="Enter last name" required>
            </div>

            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender" required>
                    <option value="">Select Gender</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>

            <div class="form-group">
                <label for="birthday">Date of Birth</label>
                <input type="date" id="birthday" name="birthday" required>
            </div>

            <div class="form-group full-span">
                <label>Barangay Address</label>
                <div class="fixed-barangay-display">
                    Milagroso <span>Official Community Jurisdiction</span>
                </div>
                <input type="hidden" name="barangay_address" value="Milagroso">
            </div>

            <div class="form-group">
                <label for="purok">Purok</label>
                <select id="purok" name="purok" required>
                    <option value="">Select Purok</option>
                    <option value="Purok 1">Purok 1</option>
                    <option value="Purok 2">Purok 2</option>
                    <option value="Purok 3">Purok 3</option>
                    <option value="Purok 4">Purok 4</option>
                    <option value="Purok 5">Purok 5</option>
                </select>
            </div>

            <div class="form-group">
                <label for="civil_status">Civil Status</label>
                <select id="civil_status" name="civil_status" required>
                    <option value="">Select Civil Status</option>
                    <option value="Single">Single</option>
                    <option value="Married">Married</option>
                    <option value="Widowed">Widowed</option>
                    <option value="Separated">Separated</option>
                </select>
            </div>

            <div class="form-group">
                <label for="youth_classification">Youth Classification</label>
                <select id="youth_classification" name="youth_classification" required>
                    <option value="">Select Classification</option>
                    <option value="In-School Youth">In-School Youth</option>
                    <option value="Out-of-School Youth">Out-of-School Youth</option>
                    <option value="Working Student">Working Student</option>
                    <option value="Employed Youth">Employed Youth</option>
                </select>
            </div>

            <div class="form-group">
                <label for="sk_voter">Registered SK Voter</label>
                <select id="sk_voter" name="sk_voter" required>
                    <option value="">Select Option</option>
                    <option value="Yes">Yes</option>
                    <option value="No">No</option>
                </select>
            </div>

            <div class="form-group">
                <label for="contact_number">Contact Number</label>
                <input type="text" id="contact_number" name="contact_number" maxlength="11" inputmode="numeric" pattern="09[0-9]{9}" placeholder="09XXXXXXXXX" required>
            </div>

            <div class="form-group full-span">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="name@example.com" required>
                <small id="emailFormatFeedback" style="display:block; margin-top:5px; font-size:12px; font-weight:500; color:#64748b;">Format requirement: username@domain.com (e.g. name@gmail.com)</small>
            </div>

            <div class="form-group password-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Create password" required>
                <div class="password-requirements-grid">
                    <div class="req-item" id="req-capital"><div class="req-bar"></div><span class="req-label">Capital</span></div>
                    <div class="req-item" id="req-small"><div class="req-bar"></div><span class="req-label">Small</span></div>
                    <div class="req-item" id="req-number"><div class="req-bar"></div><span class="req-label">Number</span></div>
                    <div class="req-item" id="req-length"><div class="req-bar"></div><span class="req-label">8+ chars</span></div>
                </div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" required>
                <small id="passwordMatchFeedback" style="display:block; margin-top:4px; font-size:12px; font-weight:500;"></small>
            </div>

            <div class="form-group full-span" style="display:flex; flex-direction:column; align-items:center; justify-content:center; gap:4px; margin-top:8px; margin-bottom:4px;">
                <div style="display:flex; align-items:center; gap:6px;">
                    <input type="checkbox" id="show_password" style="cursor:pointer; width:16px; height:16px; accent-color:var(--primary-action);">
                    <label for="show_password" style="font-size:13px; color:var(--text-dark); cursor:pointer; user-select:none; margin:0 !important; font-weight:500 !important;">Show Password</label>
                </div>
            </div>

            <?php if ($termsRequired): ?>
                <div class="terms-container">
                    <input type="checkbox" id="terms_agreed" name="terms_agreed" value="1" required>
                    <label for="terms_agreed">I agree to the <a href="../../terms.php" target="_self">Terms and Conditions</a></label>
                </div>
            <?php endif; ?>

            <div class="form-actions">
                <a href="../../index.php" class="btn-cancel">Cancel</a>
                <button type="button" id="initiateRegistrationBtn" class="btn-submit btn-register-gated" disabled>Register Now</button>
            </div>
        </form>
        <?php else: ?>
            <div class="error-message">Registration is currently closed.</div>
        <?php endif; ?>

        <div class="login-redirect">
            <span>Already part of the <?= setting_html('system_short_name') ?> community?</span>
            <a href="login.php">Log in here</a>
        </div>
    </div>
</div>

<div id="emailVerificationModal" class="myers-modal-overlay">
    <div class="myers-modal-card">
        <button type="button" id="exitVerificationModalBtn" class="myers-close-btn" title="Change Email / Exit">×</button>
        <div class="myers-icon-box">✉</div>
        <h3>Verify Your Email Address</h3>
        <p>A professional verification code has been dispatched to your email. Please input your 6-digit code below to proceed.</p>
        
        <div class="otp-inputs-container">
            <input type="text" class="otp-digit-box" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code">
            <input type="text" class="otp-digit-box" maxlength="1" inputmode="numeric" pattern="[0-9]*">
            <input type="text" class="otp-digit-box" maxlength="1" inputmode="numeric" pattern="[0-9]*">
            <input type="text" class="otp-digit-box" maxlength="1" inputmode="numeric" pattern="[0-9]*">
            <input type="text" class="otp-digit-box" maxlength="1" inputmode="numeric" pattern="[0-9]*">
            <input type="text" class="otp-digit-box" maxlength="1" inputmode="numeric" pattern="[0-9]*">
        </div>

        <button type="button" class="myers-btn-primary" onclick="verifyOtpCode()">Confirm & Verify Email</button>

        <div class="myers-resend-text">
            Didn't receive the email? <a id="resendOtpLink" class="myers-resend-link disabled" onclick="resendOtpCode()">Resend Code</a> <span id="otpTimerDisplay"></span>
        </div>
        <div class="developer-credit-footer">
            Milagrosa Youth Event Registration System (MYER)
        </div>
    </div>
</div>

<script>
const firstNameInput = document.getElementById('first_name');
const lastNameInput = document.getElementById('last_name');
const genderSelect = document.getElementById('gender');
const birthdayInput = document.getElementById('birthday');
const purokSelect = document.getElementById('purok');
const civilStatusSelect = document.getElementById('civil_status');
const youthClassificationSelect = document.getElementById('youth_classification');
const skVoterSelect = document.getElementById('sk_voter');
const contactNumberInput = document.getElementById('contact_number');
const emailInput = document.getElementById('email');
const newPasswordInput = document.getElementById('password');
const confirmPasswordInput = document.getElementById('confirm_password');
const termsAgreedCheckbox = document.getElementById('terms_agreed');
const emailFormatFeedback = document.getElementById('emailFormatFeedback');
const initiateRegistrationBtn = document.getElementById('initiateRegistrationBtn');
const showPasswordCheckbox = document.getElementById('show_password');
const passwordMatchFeedback = document.getElementById('passwordMatchFeedback');
const loadingOverlay = document.getElementById('loading-overlay');
const loadingText = document.getElementById('loading-text');

const allRequiredRegistrationInputs = [
    firstNameInput,
    lastNameInput,
    genderSelect,
    birthdayInput,
    purokSelect,
    civilStatusSelect,
    youthClassificationSelect,
    skVoterSelect,
    contactNumberInput,
    emailInput,
    newPasswordInput,
    confirmPasswordInput
].filter(Boolean);

if (showPasswordCheckbox && newPasswordInput && confirmPasswordInput) {
    showPasswordCheckbox.addEventListener('change', function () {
        const inputType = this.checked ? 'text' : 'password';
        newPasswordInput.type = inputType;
        confirmPasswordInput.type = inputType;
    });
}

function isEmailValid() {
    if (!emailInput) return false;
    const emailVal = emailInput.value.trim();
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal);
}

function isPasswordValid() {
    if (!newPasswordInput || !confirmPasswordInput) return false;
    const val = newPasswordInput.value;
    const confirmVal = confirmPasswordInput.value;
    const hasUpper = /[A-Z]/.test(val);
    const hasLower = /[a-z]/.test(val);
    const hasNumber = /[0-9]/.test(val);
    const hasLength = val.length >= 8;
    return hasUpper && hasLower && hasNumber && hasLength && val === confirmVal && val !== '';
}

function updateRegisterButtonState() {
    if (!initiateRegistrationBtn) return;

    const allFieldsFilled = allRequiredRegistrationInputs.every(el => el && el.value.trim() !== '');
    const contactValid = contactNumberInput ? /^09[0-9]{9}$/.test(contactNumberInput.value.trim()) : false;
    const emailValid = isEmailValid();
    const passwordValid = isPasswordValid();
    const termsChecked = termsAgreedCheckbox ? termsAgreedCheckbox.checked : true;

    const readyToSubmit = allFieldsFilled && contactValid && emailValid && passwordValid && termsChecked;

    initiateRegistrationBtn.disabled = !readyToSubmit;
    if (readyToSubmit) {
        initiateRegistrationBtn.classList.add('ready-orange');
    } else {
        initiateRegistrationBtn.classList.remove('ready-orange');
    }
}

function validatePass() {
    if (!newPasswordInput || !confirmPasswordInput) return;
    const val = newPasswordInput.value;
    const hasUpper = /[A-Z]/.test(val);
    const hasLower = /[a-z]/.test(val);
    const hasNumber = /[0-9]/.test(val);
    const hasLength = val.length >= 8;

    const reqCapital = document.getElementById('req-capital');
    const reqSmall = document.getElementById('req-small');
    const reqNumber = document.getElementById('req-number');
    const reqLength = document.getElementById('req-length');

    if (reqCapital) reqCapital.classList.toggle('met', hasUpper);
    if (reqSmall) reqSmall.classList.toggle('met', hasLower);
    if (reqNumber) reqNumber.classList.toggle('met', hasNumber);
    if (reqLength) reqLength.classList.toggle('met', hasLength);

    updateRegisterButtonState();
}

function validateEmailInput() {
    if (!emailInput || !emailFormatFeedback) return false;
    const emailVal = emailInput.value.trim();
    const valid = isEmailValid();
    
    if (emailVal === '') {
        emailInput.style.borderColor = '#cbd5e1';
        emailFormatFeedback.textContent = 'Format requirement: username@domain.com (e.g. name@gmail.com)';
        emailFormatFeedback.style.color = '#64748b';
    } else if (valid) {
        emailInput.style.borderColor = '#22c55e';
        emailFormatFeedback.textContent = 'Valid email format.';
        emailFormatFeedback.style.color = '#22c55e';
    } else {
        emailInput.style.borderColor = '#ef4444';
        emailFormatFeedback.textContent = 'Invalid email format. Please follow: username@domain.com';
        emailFormatFeedback.style.color = '#ef4444';
    }
    updateRegisterButtonState();
    return valid;
}

function validateConfirmPassword() {
    if (!newPasswordInput || !confirmPasswordInput || !passwordMatchFeedback) return;
    const pwd = newPasswordInput.value;
    const cpwd = confirmPasswordInput.value;

    if (cpwd === '') {
        passwordMatchFeedback.textContent = '';
        confirmPasswordInput.style.borderColor = '#cbd5e1';
    } else if (pwd === cpwd) {
        passwordMatchFeedback.textContent = 'Passwords match.';
        passwordMatchFeedback.style.color = '#22c55e';
        confirmPasswordInput.style.borderColor = '#22c55e';
    } else {
        passwordMatchFeedback.textContent = 'Passwords do not match.';
        passwordMatchFeedback.style.color = '#ef4444';
        confirmPasswordInput.style.borderColor = '#ef4444';
    }
    updateRegisterButtonState();
}

if (newPasswordInput && confirmPasswordInput) {
    newPasswordInput.addEventListener('input', () => {
        validatePass();
        validateConfirmPassword();
    });
    confirmPasswordInput.addEventListener('input', () => {
        validatePass();
        validateConfirmPassword();
    });
}

if (emailInput) {
    emailInput.addEventListener('input', validateEmailInput);
    emailInput.addEventListener('change', validateEmailInput);
}

if (contactNumberInput) {
    contactNumberInput.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
        if (this.value.length > 11) {
            this.value = this.value.slice(0, 11);
        }
        updateRegisterButtonState();
    });
}

allRequiredRegistrationInputs.forEach(el => {
    if (el === emailInput || el === newPasswordInput || el === confirmPasswordInput || el === contactNumberInput) return;
    el.addEventListener('input', updateRegisterButtonState);
    el.addEventListener('change', updateRegisterButtonState);
});

if (termsAgreedCheckbox) {
    termsAgreedCheckbox.addEventListener('change', updateRegisterButtonState);
}

if (initiateRegistrationBtn) {
    initiateRegistrationBtn.addEventListener('click', function() {
        if (initiateRegistrationBtn.disabled) return;
        const form = document.getElementById('userRegistrationForm');
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        loadingText.textContent = 'Sending verification code to your email...';
        loadingOverlay.style.display = 'flex';

        const formData = new FormData(form);
        formData.append('action_type', 'send_otp');

        fetch('register.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            loadingOverlay.style.display = 'none';
            if (data.status === 'success') {
                document.getElementById('emailVerificationModal').classList.add('active');
                startOtpTimer();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Registration Error',
                    text: data.message || 'Could not send verification code.'
                });
            }
        })
        .catch(() => {
            loadingOverlay.style.display = 'none';
            Swal.fire({
                icon: 'error',
                title: 'Connection Error',
                text: 'Could not connect to server.'
            });
        });
    });
}

const otpBoxes = document.querySelectorAll('.otp-digit-box');
otpBoxes.forEach((box, index) => {
    box.addEventListener('input', (e) => {
        const val = e.target.value.replace(/[^0-9]/g, '');
        e.target.value = val;
        if (val && index < otpBoxes.length - 1) {
            otpBoxes[index + 1].focus();
        }
    });
    box.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && !box.value && index > 0) {
            otpBoxes[index - 1].focus();
        }
    });
    box.addEventListener('paste', (e) => {
        e.preventDefault();
        const pasteData = e.clipboardData.getData('text').trim();
        if (pasteData.length === 6 && /^[0-9]{6}$/.test(pasteData)) {
            otpBoxes.forEach((b, idx) => {
                b.value = pasteData[idx];
            });
            otpBoxes[5].focus();
        }
    });
});

let otpCountdown = 30;
let otpTimerRef = null;

function startOtpTimer() {
    otpCountdown = 30;
    const resendLink = document.getElementById('resendOtpLink');
    const timerDisplay = document.getElementById('otpTimerDisplay');
    resendLink.classList.add('disabled');
    resendLink.style.pointerEvents = 'none';

    if (otpTimerRef) clearInterval(otpTimerRef);

    otpTimerRef = setInterval(() => {
        timerDisplay.textContent = `(in ${otpCountdown}s)`;
        otpCountdown--;
        if (otpCountdown < 0) {
            clearInterval(otpTimerRef);
            timerDisplay.textContent = '';
            resendLink.classList.remove('disabled');
            resendLink.style.pointerEvents = 'auto';
        }
    }, 1000);
}

function resendOtpCode() {
    if (document.getElementById('resendOtpLink').classList.contains('disabled')) return;
    
    loadingText.textContent = 'Resending verification code...';
    loadingOverlay.style.display = 'flex';

    const form = document.getElementById('userRegistrationForm');
    const formData = new FormData(form);
    formData.append('action_type', 'send_otp');

    fetch('register.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        loadingOverlay.style.display = 'none';
        if (data.status === 'success') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'A new verification code has been sent to your email.',
                showConfirmButton: false,
                timer: 3500
            });
            startOtpTimer();
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Could not resend code.'
            });
        }
    })
    .catch(() => {
        loadingOverlay.style.display = 'none';
        Swal.fire({
            icon: 'error',
            title: 'Connection Error',
            text: 'Could not connect to server.'
        });
    });
}

function verifyOtpCode() {
    let enteredCode = '';
    otpBoxes.forEach(box => {
        enteredCode += box.value;
    });

    if (enteredCode.length !== 6) {
        Swal.fire({
            icon: 'warning',
            title: 'Invalid Code Length',
            text: 'Please enter all 6 digits of the verification code.'
        });
        return;
    }

    document.getElementById('emailVerificationModal').classList.remove('active');
    loadingText.textContent = 'Verifying code and saving registration...';
    loadingOverlay.style.display = 'flex';

    const formElement = document.getElementById('userRegistrationForm');
    const formData = new FormData(formElement);
    formData.append('action_type', 'verify_and_register');
    formData.append('otp_code', enteredCode);

    fetch('register.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        loadingOverlay.style.display = 'none';
        if (data.status === 'success') {
            Swal.fire({
                icon: 'info',
                title: 'Residency Verification Pending',
                html: 'Your email has been successfully verified! <br><br><strong>Note:</strong> You cannot log in until an administrator verifies your residency against the official youth list of Barangay Milagroso. You will receive an email notification once your application is approved or declined.',
                confirmButtonText: 'Proceed to Login',
                confirmButtonColor: '#ea580c'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'login.php';
                }
            });
        } else {
            document.getElementById('emailVerificationModal').classList.add('active');
            Swal.fire({
                icon: 'error',
                title: 'Wrong OTP',
                text: data.message || 'Incorrect verification code. Please check your digits and try again.'
            });
        }
    })
    .catch(() => {
        loadingOverlay.style.display = 'none';
        document.getElementById('emailVerificationModal').classList.add('active');
        Swal.fire({
            icon: 'error',
            title: 'Connection Error',
            text: 'Could not complete registration request.'
        });
    });
}

const exitVerificationModalBtn = document.getElementById('exitVerificationModalBtn');
if (exitVerificationModalBtn) {
    exitVerificationModalBtn.addEventListener('click', function() {
        document.getElementById('emailVerificationModal').classList.remove('active');
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'info',
            title: 'Verification paused. You can edit your details.',
            showConfirmButton: false,
            timer: 3000
        });
    });
}

document.addEventListener('DOMContentLoaded', updateRegisterButtonState);
</script>
</body>
</html>