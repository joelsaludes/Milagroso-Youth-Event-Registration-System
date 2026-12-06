<?php
    session_start();
    date_default_timezone_set('Asia/Manila');

    require_once '../../Database/db_connection.php';
    require_once '../system_settings.php';
    require_once 'eval_middleware.php';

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
        if (file_exists(__DIR__ . '/users_logout.php')) {
            header("Location: users_logout.php");
        } else {
            session_unset();
            session_destroy();
            header("Location: login.php");
        }
        exit();
    }
    $userCheckStmt->close();

    if (isset($_GET['action']) && $_GET['action'] === 'logout') {
        session_unset();
        session_destroy();
        header("Location: users_logout.php");
        exit();
    }

    function asset_path($path) {
        if (empty($path)) return '';
        if (preg_match('/^https?:\/\//i', $path)) return $path;
        return '../../' . ltrim($path, '/');
    }

    function save_cropped_avatar_data_url(string $dataUrl, int $userId, string $existingPic = ''): ?string {
        if (!preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,([A-Za-z0-9+\/=]+)$/', $dataUrl, $matches)) {
            return null;
        }
        $ext = ($matches[1] === 'jpeg') ? 'jpg' : $matches[1];
        $decoded = base64_decode($matches[2], true);
        if ($decoded === false || strlen($decoded) === 0 || strlen($decoded) > 5 * 1024 * 1024) {
            return null;
        }
        $uploadDir = __DIR__ . '/../../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $newFileName = 'user_' . $userId . '_' . time() . '.' . $ext;
        $destination = $uploadDir . $newFileName;
        if (file_put_contents($destination, $decoded) === false) {
            return null;
        }
        if (!empty($existingPic) && strpos($existingPic, 'uploads/') === 0) {
            $oldFull = __DIR__ . '/../../' . $existingPic;
            if (file_exists($oldFull)) {
                @unlink($oldFull);
            }
        }
        return 'uploads/' . $newFileName;
    }

    function clearPendingEmailVerificationSession(int $userId): void {
        $preSavedPic = (string)($_SESSION['temp_profile_data']['pre_saved_pic'] ?? '');
        if ($preSavedPic !== '' && strpos($preSavedPic, 'uploads/user_' . $userId . '_') === 0) {
            $fullPath = __DIR__ . '/../../' . $preSavedPic;
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
        }
        unset(
            $_SESSION['email_change_step'],
            $_SESSION['pending_new_email'],
            $_SESSION['email_otp'],
            $_SESSION['email_otp_expiry'],
            $_SESSION['temp_profile_data']
        );
    }

    $systemLogo = asset_path(setting('system_logo'));
    $favicon = asset_path(setting('favicon'));

    $success = '';
    $error = '';

    if (isset($_GET['cancel_email_otp'])) {
        clearPendingEmailVerificationSession($userId);
        header("Location: profile.php?email_otp_cancelled=1");
        exit();
    }

    if (isset($_GET['email_otp_cancelled']) && $_GET['email_otp_cancelled'] === '1') {
        $success = "Email verification cancelled. Your current verified email remains unchanged.";
    }

    $email_step = $_SESSION['email_change_step'] ?? 1;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['cancel_email_otp'])) {
            clearPendingEmailVerificationSession($userId);
            $email_step = 1;
            $success = "Email verification cancelled. Your current verified email remains unchanged.";
        } elseif (isset($_POST['save_photo_modal'])) {
            $removePic = (($_POST['remove_profile_picture'] ?? '0') === '1');
            $croppedDataUrl = trim($_POST['cropped_avatar_data'] ?? '');

            $picStmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ? LIMIT 1");
            $picStmt->bind_param("i", $userId);
            $picStmt->execute();
            $picRow = $picStmt->get_result()->fetch_assoc();
            $picStmt->close();
            $currentPic = (string)($picRow['profile_picture'] ?? '');

            if ($removePic) {
                if (!empty($currentPic) && strpos($currentPic, 'uploads/') === 0) {
                    $oldFull = __DIR__ . '/../../' . $currentPic;
                    if (file_exists($oldFull)) {
                        @unlink($oldFull);
                    }
                }
                $emptyPic = null;
                $delPicStmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?");
                $delPicStmt->bind_param("si", $emptyPic, $userId);
                if ($delPicStmt->execute()) {
                    $success = "Profile picture removed.";
                } else {
                    $error = "Failed to remove profile picture.";
                }
                $delPicStmt->close();
            } elseif ($croppedDataUrl !== '') {
                $savedRelPath = save_cropped_avatar_data_url($croppedDataUrl, $userId, $currentPic);
                if ($savedRelPath !== null) {
                    $updPicStmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?");
                    $updPicStmt->bind_param("si", $savedRelPath, $userId);
                    if ($updPicStmt->execute()) {
                        $success = "Profile picture updated successfully.";
                    } else {
                        $error = "Failed to save cropped profile picture.";
                    }
                    $updPicStmt->close();
                } else {
                    $error = "Invalid or unsupported image data.";
                }
            } elseif (isset($_FILES['modal_profile_picture']) && $_FILES['modal_profile_picture']['error'] === UPLOAD_ERR_OK) {
                $fileTmp = $_FILES['modal_profile_picture']['tmp_name'];
                $fileExt = strtolower(pathinfo($_FILES['modal_profile_picture']['name'], PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($fileExt, $allowedExts, true)) {
                    $uploadDir = __DIR__ . '/../../uploads/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $newFileName = 'user_' . $userId . '_' . time() . '.' . $fileExt;
                    $destination = $uploadDir . $newFileName;
                    if (move_uploaded_file($fileTmp, $destination)) {
                        if (!empty($currentPic) && strpos($currentPic, 'uploads/') === 0) {
                            $oldFull = __DIR__ . '/../../' . $currentPic;
                            if (file_exists($oldFull)) {
                                @unlink($oldFull);
                            }
                        }
                        $relPath = 'uploads/' . $newFileName;
                        $updPicStmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?");
                        $updPicStmt->bind_param("si", $relPath, $userId);
                        if ($updPicStmt->execute()) {
                            $success = "Profile picture updated successfully.";
                        } else {
                            $error = "Failed to save profile picture.";
                        }
                        $updPicStmt->close();
                    } else {
                        $error = "Failed to upload selected image.";
                    }
                } else {
                    $error = "Only JPG, JPEG, PNG, and WEBP images are allowed.";
                }
            } else {
                $error = "Please select or edit a photo first, or choose Remove Photo.";
            }
        } elseif (isset($_POST['update_profile'])) {
            $firstName = trim(preg_replace('/\s+/', ' ', $_POST['first_name'] ?? ''));
            $lastName = trim(preg_replace('/\s+/', ' ', $_POST['last_name'] ?? ''));
            $gender = trim($_POST['gender'] ?? '');
            $birthday = trim($_POST['birthday'] ?? '');
            $barangayAddress = trim(preg_replace('/\s+/', ' ', $_POST['barangay_address'] ?? ''));
            $purok = trim($_POST['purok'] ?? '');
            $civilStatus = trim($_POST['civil_status'] ?? '');
            $youthClassification = trim($_POST['youth_classification'] ?? '');
            $skVoter = trim($_POST['sk_voter'] ?? '');
            $contactNumber = trim($_POST['contact_number'] ?? '');
            $newEmail = trim($_POST['email'] ?? '');
            $termsAgreed = isset($_POST['terms_agreed']) ? 1 : 0;
            $croppedDataFromForm = trim($_POST['cropped_avatar_data'] ?? '');

            $currStmt = $conn->prepare("SELECT first_name, last_name, gender, birthday, barangay_address, purok, civil_status, youth_classification, sk_voter, contact_number, email, terms_agreed, terms_agreed_at, profile_picture FROM users WHERE user_id = ? LIMIT 1");
            $currStmt->bind_param("i", $userId);
            $currStmt->execute();
            $currRes = $currStmt->get_result()->fetch_assoc();
            $currStmt->close();

            $hasUploadedNewPic = ($croppedDataFromForm !== '') || (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK);
            $origTermsAgreed = (!empty($currRes['terms_agreed_at']) || (int)($currRes['terms_agreed'] ?? 0) === 1) ? 1 : 0;

            $hasAnyChange = $hasUploadedNewPic ||
                $firstName !== trim($currRes['first_name'] ?? '') ||
                $lastName !== trim($currRes['last_name'] ?? '') ||
                $gender !== trim($currRes['gender'] ?? '') ||
                $birthday !== trim($currRes['birthday'] ?? '') ||
                $barangayAddress !== trim($currRes['barangay_address'] ?? '') ||
                $purok !== trim($currRes['purok'] ?? '') ||
                $civilStatus !== trim($currRes['civil_status'] ?? '') ||
                $youthClassification !== trim($currRes['youth_classification'] ?? '') ||
                $skVoter !== trim($currRes['sk_voter'] ?? '') ||
                $contactNumber !== trim($currRes['contact_number'] ?? '') ||
                $newEmail !== trim($currRes['email'] ?? '') ||
                $termsAgreed !== $origTermsAgreed;

            if (!$hasAnyChange) {
                $error = "No changes were detected in your profile information.";
            } elseif (empty($firstName) || empty($lastName) || empty($gender) || empty($birthday) || empty($barangayAddress) || empty($purok) || empty($civilStatus) || empty($youthClassification) || empty($skVoter) || empty($newEmail) || empty($contactNumber)) {
                $error = "Please fill in all required profile fields.";
            } elseif (!preg_match('/^[A-Za-zÀ-ÖØ-öø-ÿ\s.\'-]{2,80}$/', $firstName) || !preg_match('/^[A-Za-zÀ-ÖØ-öø-ÿ\s.\'-]{2,80}$/', $lastName)) {
                $error = "First name and last name must contain letters only (no numbers or invalid symbols).";
            } elseif (!preg_match('/^[A-Za-zÀ-ÖØ-öø-ÿ0-9\s.,\-\/#]+$/', $barangayAddress)) {
                $error = "Barangay address contains invalid characters.";
            } elseif (!preg_match('/^09[0-9]{9}$/', $contactNumber)) {
                $error = "Contact number must contain 11 digits and start with 09.";
            } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } elseif ($termsAgreed !== 1) {
                $error = "You must agree to the Terms and Conditions.";
            } else {
                if ($newEmail !== $currRes['email']) {
                    $checkEmail = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
                    $checkEmail->bind_param("si", $newEmail, $userId);
                    $checkEmail->execute();
                    if ($checkEmail->get_result()->num_rows > 0) {
                        $error = "This email address is already registered by another account.";
                        $checkEmail->close();
                    } else {
                        $checkEmail->close();
                        clearPendingEmailVerificationSession($userId);

                        $savedCroppedPath = '';
                        if ($croppedDataFromForm !== '') {
                            $savedCroppedPath = save_cropped_avatar_data_url($croppedDataFromForm, $userId, (string)($currRes['profile_picture'] ?? '')) ?? '';
                        }

                        $otp = rand(100000, 999999);
                        $_SESSION['pending_new_email'] = $newEmail;
                        $_SESSION['email_otp'] = $otp;
                        $_SESSION['email_otp_expiry'] = time() + 600;
                        $_SESSION['email_change_step'] = 2;
                        $email_step = 2;

                        $_SESSION['temp_profile_data'] = [
                            'first_name' => $firstName,
                            'last_name' => $lastName,
                            'gender' => $gender,
                            'birthday' => $birthday,
                            'barangay_address' => $barangayAddress,
                            'purok' => $purok,
                            'civil_status' => $civilStatus,
                            'youth_classification' => $youthClassification,
                            'sk_voter' => $skVoter,
                            'contact_number' => $contactNumber,
                            'terms_agreed' => $termsAgreed,
                            'pre_saved_pic' => $savedCroppedPath
                        ];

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
                            $mail->addAddress($newEmail, $firstName);

                            $mail->isHTML(true);
                            $mail->Subject = 'Email Change Verification OTP - Milagroso Youth Event Registration';
                            $mail->Body    = '
                            <!DOCTYPE html>
                            <html>
                            <head><meta charset="UTF-8"><title>Email Verification OTP</title></head>
                            <body style="margin: 0; padding: 0; background-color: #f4f7f6; font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif;">
                                <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; margin: 40px auto; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                                    <tr>
                                        <td style="background-color: #0f172a; padding: 30px; text-align: center;">
                                            <h1 style="color: #ffffff; margin: 0; font-size: 18px; font-weight: 700;">Milagroso Youth Event Registration</h1>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 40px 30px; color: #334155;">
                                            <h2 style="margin-top: 0; color: #1e293b; font-size: 20px;">Hello, ' . htmlspecialchars($firstName) . '!</h2>
                                            <p style="line-height: 1.6; font-size: 15px; color: #475569;">You requested to change your email address. Use the secure One-Time Password (OTP) below to verify this new email:</p>
                                            <table align="center" border="0" cellpadding="0" cellspacing="0" style="margin: 30px 0;">
                                                <tr>
                                                    <td style="background-color: #f0f9ff; border: 2px dashed #bae6fd; border-radius: 8px; padding: 18px 35px; text-align: center;">
                                                        <span style="font-size: 32px; font-weight: bold; color: #0284c7; letter-spacing: 6px;">' . $otp . '</span>
                                                    </td>
                                                </tr>
                                            </table>
                                            <p style="line-height: 1.6; font-size: 14px; color: #64748b;">This code is valid for <strong>10 minutes</strong>.</p>
                                        </td>
                                    </tr>
                                </table>
                            </body>
                            </html>';

                            $mail->send();
                            $success = "A verification code has been sent to your new email address.";
                        } catch (Exception $e) {
                            clearPendingEmailVerificationSession($userId);
                            $error = "Unable to send verification OTP to that email address. Please verify the email is valid and try again.";
                            $email_step = 1;
                        }
                    }
                } else {
                    $preSavedPic = ($croppedDataFromForm !== '')
                        ? (save_cropped_avatar_data_url($croppedDataFromForm, $userId, (string)($currRes['profile_picture'] ?? '')) ?? '')
                        : '';
                    executeProfileUpdate($conn, $userId, $firstName, $lastName, $gender, $birthday, $barangayAddress, $purok, $civilStatus, $youthClassification, $skVoter, $contactNumber, $newEmail, 1, $termsAgreed, $preSavedPic, $success, $error);
                }
            }
        } elseif (isset($_POST['verify_email_otp'])) {
            $email_step = 2;
            $enteredOtp = trim($_POST['otp'] ?? '');
            $pendingEmail = $_SESSION['pending_new_email'] ?? '';

            if (empty($pendingEmail)) {
                clearPendingEmailVerificationSession($userId);
                $error = "Session expired. Please update your profile again.";
                $email_step = 1;
            } elseif (!isset($_SESSION['email_otp']) || $_SESSION['email_otp'] != $enteredOtp) {
                $error = "Invalid verification code. Please try again or cancel if you entered a wrong email.";
            } elseif (time() > $_SESSION['email_otp_expiry']) {
                clearPendingEmailVerificationSession($userId);
                $error = "Verification code has expired. Please try updating your profile again.";
                $email_step = 1;
            } else {
                $pData = $_SESSION['temp_profile_data'] ?? [];
                if (!empty($pData)) {
                    $preSavedPic = (string)($pData['pre_saved_pic'] ?? '');
                    executeProfileUpdate($conn, $userId, $pData['first_name'], $pData['last_name'], $pData['gender'], $pData['birthday'], $pData['barangay_address'], $pData['purok'], $pData['civil_status'], $pData['youth_classification'], $pData['sk_voter'], $pData['contact_number'], $pendingEmail, 1, $pData['terms_agreed'], $preSavedPic, $success, $error);

                    unset($_SESSION['email_change_step'], $_SESSION['pending_new_email'], $_SESSION['email_otp'], $_SESSION['email_otp_expiry'], $_SESSION['temp_profile_data']);
                    $email_step = 1;
                } else {
                    clearPendingEmailVerificationSession($userId);
                    $error = "Session data lost. Please try updating your profile again.";
                    $email_step = 1;
                }
            }
        } elseif (isset($_POST['change_password'])) {
            $currentPass = $_POST['current_password'] ?? '';
            $newPass = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';

            $hasUpper = preg_match('/[A-Z]/', $newPass);
            $hasLower = preg_match('/[a-z]/', $newPass);
            $hasNumber = preg_match('/[0-9]/', $newPass);

            $passStmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
            $passStmt->bind_param("i", $userId);
            $passStmt->execute();
            $passRes = $passStmt->get_result()->fetch_assoc();
            $passStmt->close();

            if (empty($currentPass) || empty($newPass) || empty($confirmPass)) {
                $error = "Please fill in all password fields.";
            } elseif (!password_verify($currentPass, $passRes['password'])) {
                $error = "Incorrect current password.";
            } elseif (!$hasUpper || !$hasLower || !$hasNumber || strlen($newPass) < 8) {
                $error = "New password must have at least 8 characters, one uppercase letter, one lowercase letter, and one number.";
            } elseif ($currentPass === $newPass) {
                $error = "New password must be different from your current password.";
            } elseif ($newPass !== $confirmPass) {
                $error = "New passwords do not match.";
            } else {
                $hashedNew = password_hash($newPass, PASSWORD_BCRYPT);
                $newPassStmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $newPassStmt->bind_param("si", $hashedNew, $userId);
                if ($newPassStmt->execute()) {
                    $success = "Password changed successfully.";
                } else {
                    $error = "Failed to update password.";
                }
                $newPassStmt->close();
            }
        }
    }

    function executeProfileUpdate($conn, $userId, $firstName, $lastName, $gender, $birthday, $barangayAddress, $purok, $civilStatus, $youthClassification, $skVoter, $contactNumber, $email, $emailVerified, $termsAgreed, string $preSavedPic, &$success, &$error) {
        $hasNewPic = false;
        $profilePicPath = $preSavedPic;

        if ($profilePicPath !== '') {
            $hasNewPic = true;
        } elseif (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['profile_picture']['tmp_name'];
            $fileName = $_FILES['profile_picture']['name'];
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($fileExt, $allowedExts, true)) {
                $newFileName = 'user_' . $userId . '_' . time() . '.' . $fileExt;
                $uploadDir = __DIR__ . '/../../uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $destination = $uploadDir . $newFileName;
                if (move_uploaded_file($fileTmp, $destination)) {
                    $profilePicPath = 'uploads/' . $newFileName;
                    $hasNewPic = true;
                }
            }
        }

        if ($hasNewPic) {
            $upStmt = $conn->prepare("
                UPDATE users SET first_name = ?, last_name = ?, gender = ?, birthday = ?, barangay_address = ?, purok = ?, civil_status = ?, youth_classification = ?, sk_voter = ?, contact_number = ?, email = ?, email_verified = ?, profile_picture = ?, terms_agreed = ?, terms_agreed_at = CASE WHEN terms_agreed_at IS NULL AND ? = 1 THEN NOW() ELSE terms_agreed_at END WHERE user_id = ?
            ");
            $upStmt->bind_param("sssssssssssssiii", $firstName, $lastName, $gender, $birthday, $barangayAddress, $purok, $civilStatus, $youthClassification, $skVoter, $contactNumber, $email, $emailVerified, $profilePicPath, $termsAgreed, $termsAgreed, $userId);
        } else {
            $upStmt = $conn->prepare("
                UPDATE users SET first_name = ?, last_name = ?, gender = ?, birthday = ?, barangay_address = ?, purok = ?, civil_status = ?, youth_classification = ?, sk_voter = ?, contact_number = ?, email = ?, email_verified = ?, terms_agreed = ?, terms_agreed_at = CASE WHEN terms_agreed_at IS NULL AND ? = 1 THEN NOW() ELSE terms_agreed_at END WHERE user_id = ?
            ");
            $upStmt->bind_param("ssssssssssssiii", $firstName, $lastName, $gender, $birthday, $barangayAddress, $purok, $civilStatus, $youthClassification, $skVoter, $contactNumber, $email, $emailVerified, $termsAgreed, $termsAgreed, $userId);
        }

        if ($upStmt->execute()) {
            $_SESSION['first_name'] = $firstName;
            $_SESSION['last_name'] = $lastName;
            $_SESSION['email'] = $email;
            $success = "Your profile has been updated successfully.";
        } else {
            $error = "Failed to update profile details.";
        }
        $upStmt->close();
    }

    $user = null;
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $unreadNotifCount = 0;
    $notifStmt = $conn->prepare("SELECT COUNT(*) AS unread FROM notification_recipients WHERE user_id = ? AND is_read = 0");
    $notifStmt->bind_param("i", $userId);
    $notifStmt->execute();
    if ($notifRow = $notifStmt->get_result()->fetch_assoc()) {
        $unreadNotifCount = (int) $notifRow['unread'];
    }
    $notifStmt->close();

    $hasExistingPic = (!empty($user['profile_picture']) && file_exists(__DIR__ . '/../../' . $user['profile_picture']));
    $userProfilePic = $hasExistingPic ? asset_path($user['profile_picture']) : '';
    $justSavedSuccessfully = !empty($success);
    $pendingEmailDisplay = (string)($_SESSION['pending_new_email'] ?? '');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>My Profile | <?= setting_html('system_name') ?></title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <?php if (!empty($favicon)): ?>
            <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>
        <link rel="stylesheet" href="../../CSS/Users/profile.css">
        <style>
            .otp-container {
                display: flex;
                justify-content: space-between;
                gap: 8px;
                margin: 15px 0;
            }
            .otp-digit-input {
                width: 45px;
                height: 50px;
                text-align: center;
                font-size: 22px;
                font-weight: 700;
                color: var(--text-dark);
                background-color: #f8fafc;
                border: 2px solid var(--border-color);
                border-radius: 10px;
                outline: none;
                transition: all 0.2s;
            }
            .otp-digit-input:focus {
                border-color: var(--accent-orange);
                background-color: #ffffff;
                box-shadow: 0 0 0 3px rgba(242, 92, 67, 0.15);
            }
            .btn-save-changes.is-blurred-disabled,
            .btn-save-changes:disabled,
            .btn-submit-modal:disabled,
            .btn-photo-save:disabled {
                opacity: 0.45 !important;
                cursor: not-allowed !important;
                pointer-events: none;
                filter: blur(1px) grayscale(30%);
            }
            .password-match-hint {
                font-size: 12px;
                margin-top: 6px;
                font-weight: 600;
                display: none;
            }
            .password-match-hint.mismatch {
                display: block;
                color: #dc2626;
            }
            .password-match-hint.matched {
                display: block;
                color: #16a34a;
            }
            .live-field-msg {
                display: none;
                align-items: center;
                gap: 6px;
                margin-top: 5px;
                font-size: 0.78rem;
                font-weight: 600;
            }
            .live-field-msg.error {
                display: flex;
                color: #dc2626;
            }
            .live-field-msg.valid {
                display: flex;
                color: #16a34a;
            }
            .form-group input.field-invalid {
                border-color: #dc2626 !important;
                background-color: #fef2f2 !important;
            }
            .form-group input.field-valid {
                border-color: #16a34a !important;
            }
            .avatar-clickable-img {
                cursor: pointer;
                transition: transform 0.2s ease;
            }
            .avatar-clickable-img:hover {
                transform: scale(1.03);
            }
            .photo-modal-card {
                max-width: 470px;
            }
            .crop-stage-box {
                position: relative;
                width: 240px;
                height: 240px;
                margin: 0 auto 14px auto;
                border-radius: 50%;
                overflow: hidden;
                background: #0f172a;
                border: 3px solid #f25c43;
                display: flex;
                align-items: center;
                justify-content: center;
                touch-action: none;
                cursor: grab;
            }
            .crop-stage-box:active {
                cursor: grabbing;
            }
            .crop-stage-canvas {
                width: 240px;
                height: 240px;
                display: block;
                border-radius: 50%;
            }
            .crop-empty-state {
                color: #cbd5e1;
                font-size: 0.84rem;
                text-align: center;
                padding: 16px;
            }
            .photo-controls-panel {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                padding: 12px 14px;
                margin-bottom: 14px;
                text-align: left;
            }
            .photo-slider-row {
                display: flex;
                align-items: center;
                gap: 10px;
                font-size: 0.8rem;
                color: #334155;
                font-weight: 600;
                margin-bottom: 8px;
            }
            .photo-slider-row input[type="range"] {
                flex: 1;
                accent-color: #f25c43;
            }
            .photo-action-pills {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                justify-content: center;
                margin-bottom: 14px;
            }
            .photo-pill-btn {
                padding: 7px 12px;
                border-radius: 8px;
                border: 1px solid #cbd5e1;
                background: #ffffff;
                color: #0f172a;
                font-size: 0.8rem;
                font-weight: 700;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }
            .photo-pill-btn:hover:not(:disabled) {
                background: #f1f5f9;
            }
            .photo-pill-btn.danger {
                border-color: #fecaca;
                color: #dc2626;
                background: #fef2f2;
            }
            .photo-pill-btn:disabled {
                opacity: 0.45;
                cursor: not-allowed;
            }
            .btn-photo-save {
                background: #f25c43;
                color: #ffffff;
                border: none;
                padding: 10px 16px;
                border-radius: 8px;
                font-size: 0.88rem;
                font-weight: 700;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
            }
            .preview-large-frame {
                width: 220px;
                height: 220px;
                border-radius: 50%;
                margin: 0 auto 16px auto;
                overflow: hidden;
                border: 3px solid #e2e8f0;
                background: #f1f5f9;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .preview-large-frame img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }
        </style>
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
                <button type="button" onclick="confirmLogout()" class="logout-btn-header" style="background: none; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;" title="Log Out">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </button>
            </div>
        </header>

        <main class="main-profile-container">
            <div class="profile-page-header">
                <div>
                    <h1>My Profile</h1>
                    <p>Manage and update your personal information.</p>
                </div>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert-message success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert-message error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="profile-identity-card">
                <div class="avatar-wrapper">
                    <?php if ($hasExistingPic): ?>
                        <img src="<?= htmlspecialchars($userProfilePic, ENT_QUOTES, 'UTF-8') ?>" alt="Profile Picture" id="profilePreviewImg" class="avatar-clickable-img" onclick="openCurrentPhotoPreview()" title="Click to preview or edit photo">
                    <?php else: ?>
                        <div class="avatar-placeholder" id="profilePlaceholderBox" onclick="openCurrentPhotoPreview()" style="cursor: pointer;" title="Click to view or set photo"><i class="fa-solid fa-user"></i></div>
                    <?php endif; ?>
                    <button type="button" class="avatar-upload-icon" onclick="openPhotoModal(false)" title="Change / Edit Picture">
                        <i class="fa-solid fa-camera"></i>
                    </button>
                </div>
                <div class="identity-info">
                    <h2><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h2>
                    <p><i class="fa-regular fa-envelope"></i> <?= htmlspecialchars($user['email']) ?> 
                        <?php if (isset($user['email_verified']) && $user['email_verified'] == 1): ?>
                            <span style="display: inline-flex; align-items: center; justify-content: center; background: #dcfce7; padding: 2px 6px; border-radius: 4px; margin-left: 5px;" title="Verified Email">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </span>
                        <?php endif; ?>
                    </p>
                    <p><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($user['contact_number']) ?></p>
                    <p class="member-since"><i class="fa-regular fa-calendar-days"></i> Member since <?= date('F d, Y', strtotime($user['created_at'])) ?></p>
                </div>
                <div class="identity-badge-box">
                    <span class="badge-tag active"><?= htmlspecialchars($user['account_status']) ?></span>
                    <p>Keep your information up to date! Updating your email triggers secure verification.</p>
                </div>
            </div>

            <div class="profile-form-card">
                <div class="card-section-title">
                    <h2><i class="fa-regular fa-user"></i> Personal Information</h2>
                </div>

                <form action="profile.php" method="POST" enctype="multipart/form-data" id="profileForm" novalidate>
                    <input type="file" id="profile_picture_input" name="profile_picture" accept="image/jpeg,image/png,image/webp" style="display: none;">
                    <input type="hidden" name="cropped_avatar_data" id="formCroppedAvatarData" value="">

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label for="first_name">First Name *</label>
                            <input type="text" id="first_name" name="first_name" maxlength="80" value="<?= htmlspecialchars($user['first_name']) ?>" required>
                            <div id="firstNameMsg" class="live-field-msg" aria-live="polite"></div>
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" maxlength="80" value="<?= htmlspecialchars($user['last_name']) ?>" required>
                            <div id="lastNameMsg" class="live-field-msg" aria-live="polite"></div>
                        </div>
                    </div>

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label for="gender">Gender</label>
                            <select id="gender" name="gender" required>
                                <option value="Male" <?= $user['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                                <option value="Female" <?= $user['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="birthday">Date of Birth</label>
                            <input type="date" id="birthday" name="birthday" value="<?= htmlspecialchars($user['birthday']) ?>" required>
                        </div>
                    </div>

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label for="barangay_address">Barangay Address *</label>
                            <input type="text" id="barangay_address" name="barangay_address" maxlength="160" value="<?= htmlspecialchars($user['barangay_address']) ?>" required>
                            <div id="addressMsg" class="live-field-msg" aria-live="polite"></div>
                        </div>
                        <div class="form-group">
                            <label for="purok">Purok</label>
                            <select id="purok" name="purok" required>
                                <?php foreach (['Purok 1', 'Purok 2', 'Purok 3', 'Purok 4', 'Purok 5'] as $p): ?>
                                    <option value="<?= $p ?>" <?= $user['purok'] === $p ? 'selected' : '' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label for="civil_status">Civil Status</label>
                            <select id="civil_status" name="civil_status" required>
                                <?php foreach (['Single', 'Married', 'Widowed', 'Separated'] as $cs): ?>
                                    <option value="<?= $cs ?>" <?= $user['civil_status'] === $cs ? 'selected' : '' ?>><?= $cs ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="youth_classification">Youth Classification</label>
                            <select id="youth_classification" name="youth_classification" required>
                                <?php foreach (['In-School Youth', 'Out-of-School Youth', 'Working Student', 'Employed Youth'] as $yc): ?>
                                    <option value="<?= $yc ?>" <?= $user['youth_classification'] === $yc ? 'selected' : '' ?>><?= $yc ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label for="sk_voter">Registered SK Voter</label>
                            <select id="sk_voter" name="sk_voter" required>
                                <option value="Yes" <?= $user['sk_voter'] === 'Yes' ? 'selected' : '' ?>>Yes</option>
                                <option value="No" <?= $user['sk_voter'] === 'No' ? 'selected' : '' ?>>No</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="contact_number">Contact Number * (Numbers Only)</label>
                            <input type="text" name="contact_number" id="contact_number" inputmode="numeric" value="<?= htmlspecialchars($user['contact_number']) ?>" maxlength="11" pattern="09[0-9]{9}" required>
                            <div id="contactMsg" class="live-field-msg" aria-live="polite"></div>
                        </div>
                    </div>

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label for="email_input">Email Address *</label>
                            <input type="email" name="email" id="email_input" maxlength="120" value="<?= htmlspecialchars($user['email']) ?>" required>
                            <div id="emailMsg" class="live-field-msg" aria-live="polite"></div>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <div class="password-fake-box">
                                <span>••••••••</span>
                                <button type="button" class="btn-open-modal" onclick="openPassModal()">Change Password</button>
                            </div>
                        </div>
                    </div>

                    <div class="terms-checkbox-group">
                        <input type="checkbox" id="terms_agreed" name="terms_agreed" value="1" <?= (!empty($user['terms_agreed_at']) || (int)$user['terms_agreed'] === 1) ? 'checked' : '' ?> required>
                        <label for="terms_agreed">I have read, understood, and agree to the Terms and Conditions.</label>
                    </div>

                    <button type="submit" name="update_profile" id="saveProfileBtn" class="btn-save-changes is-blurred-disabled" disabled>
                        <i class="fa-solid fa-floppy-disk"></i> Save Changes
                    </button>
                </form>
            </div>
        </main>

        <!-- Current Photo Preview Modal -->
        <div id="currentPhotoPreviewModal" class="modal-overlay" style="display: none;">
            <div class="modal-card photo-modal-card" style="text-align: center;">
                <h3>Profile Photo Preview</h3>
                <p>View your current profile picture or edit/replace it.</p>
                <div class="preview-large-frame" id="currentPhotoPreviewFrame">
                    <?php if ($hasExistingPic): ?>
                        <img src="<?= htmlspecialchars($userProfilePic, ENT_QUOTES, 'UTF-8') ?>" alt="Current Profile Photo" id="largeCurrentPhotoImg">
                    <?php else: ?>
                        <i class="fa-solid fa-user" style="font-size: 4rem; color: #94a3b8;"></i>
                    <?php endif; ?>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-cancel-modal" onclick="closeCurrentPhotoPreview()">Close</button>
                    <button type="button" class="btn-photo-save" onclick="switchPreviewToEditor()"><i class="fa-solid fa-crop-simple"></i> Change / Edit Photo</button>
                </div>
            </div>
        </div>

        <!-- Upload, Crop, Edit & Remove Photo Modal -->
        <div id="photoModal" class="modal-overlay" style="display: none;">
            <div class="modal-card photo-modal-card" style="text-align: center;">
                <h3>Edit &amp; Preview Profile Photo</h3>
                <p>Select a photo, drag to position, adjust zoom or rotation, or remove your photo.</p>

                <form action="profile.php" method="POST" enctype="multipart/form-data" id="photoModalForm">
                    <input type="file" id="modal_photo_file_input" name="modal_profile_picture" accept="image/jpeg,image/png,image/webp" style="display: none;">
                    <input type="hidden" name="cropped_avatar_data" id="modalCroppedAvatarData" value="">
                    <input type="hidden" name="remove_profile_picture" id="modalRemovePhotoFlag" value="0">

                    <div class="crop-stage-box" id="cropStageBox">
                        <canvas id="cropStageCanvas" width="240" height="240" class="crop-stage-canvas" style="display: none;"></canvas>
                        <div id="cropEmptyState" class="crop-empty-state">
                            <i class="fa-regular fa-image" style="font-size: 1.8rem; display: block; margin-bottom: 6px;"></i>
                            No photo selected.<br>Click "Choose / Replace Photo" below.
                        </div>
                    </div>

                    <div class="photo-action-pills">
                        <button type="button" class="photo-pill-btn" onclick="triggerPhotoFilePicker()">
                            <i class="fa-solid fa-folder-open"></i> Choose / Replace Photo
                        </button>
                        <button type="button" class="photo-pill-btn" id="rotatePhotoBtn" onclick="rotateEditorPhoto()" disabled>
                            <i class="fa-solid fa-rotate-right"></i> Rotate 90°
                        </button>
                        <button type="button" class="photo-pill-btn" id="resetCropBtn" onclick="resetEditorCrop()" disabled>
                            <i class="fa-solid fa-arrows-rotate"></i> Reset
                        </button>
                        <button type="button" class="photo-pill-btn danger" id="removePhotoBtn" onclick="markRemovePhoto()" <?= $hasExistingPic ? '' : 'disabled' ?>>
                            <i class="fa-solid fa-trash"></i> Remove Photo
                        </button>
                    </div>

                    <div class="photo-controls-panel" id="cropSlidersPanel">
                        <div class="photo-slider-row">
                            <span>Zoom</span>
                            <input type="range" id="cropZoomSlider" min="1" max="3" step="0.05" value="1" oninput="onCropSliderChange()" disabled>
                            <span id="cropZoomLabel">1.0x</span>
                        </div>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn-cancel-modal" onclick="closePhotoModal()">Cancel</button>
                        <button type="submit" name="save_photo_modal" id="savePhotoModalBtn" class="btn-photo-save" disabled>
                            <i class="fa-solid fa-check"></i> Save Photo
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div id="emailOtpModal" class="modal-overlay" style="<?= $email_step == 2 ? 'display: flex;' : 'display: none;' ?>">
            <div class="modal-card">
                <h3>Verify New Email</h3>
                <p>We've sent a 6-digit verification code to <strong><?= htmlspecialchars($pendingEmailDisplay !== '' ? $pendingEmailDisplay : 'your new email address', ENT_QUOTES, 'UTF-8') ?></strong>. Enter it below to apply the change, or cancel if you entered a wrong or unreachable email.</p>
                <form action="profile.php" method="POST" id="verifyEmailOtpForm">
                    <div class="form-group">
                        <div class="otp-container">
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" autofocus>
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric">
                        </div>
                        <input type="hidden" name="otp" id="full_email_otp">
                    </div>
                    <div class="modal-actions" style="margin-top: 1.5rem;">
                        <button type="button" class="btn-cancel-modal" id="cancelEmailOtpBtn" onclick="cancelEmailOtpVerification()">Cancel</button>
                        <button type="submit" name="verify_email_otp" id="verifyOtpBtn" class="btn-submit-modal" disabled>Verify &amp; Save</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="passModal" class="modal-overlay" style="display: none;">
            <div class="modal-card">
                <h3>Change Password</h3>
                <p>Enter your current password and choose a secure new password.</p>
                <form action="profile.php" method="POST" id="changePasswordForm">
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Current Password</label>
                        <input type="password" name="current_password" id="current_password" required class="modal-input" placeholder="Enter current password">
                    </div>

                    <div class="form-group password-group" style="margin-bottom: 1rem;">
                        <label>New Password</label>
                        <input type="password" name="new_password" id="new_password" required class="modal-input" placeholder="Create new password">
                        <div class="password-requirements-grid">
                            <div class="req-item" id="req-capital"><div class="req-bar"></div><span class="req-label">Capital</span></div>
                            <div class="req-item" id="req-small"><div class="req-bar"></div><span class="req-label">Small</span></div>
                            <div class="req-item" id="req-number"><div class="req-bar"></div><span class="req-label">Number</span></div>
                            <div class="req-item" id="req-length"><div class="req-bar"></div><span class="req-label">8+ chars</span></div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 1rem;">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" required class="modal-input" placeholder="Confirm new password">
                        <div id="passwordMatchHint" class="password-match-hint"></div>
                    </div>

                    <div style="display:flex; align-items:center; gap:6px; margin-bottom: 1.5rem;">
                        <input type="checkbox" id="show_password_modal" style="cursor:pointer; width:16px; height:16px; accent-color:var(--accent-orange);">
                        <label for="show_password_modal" style="font-size:13px; color:var(--text-dark); cursor:pointer; user-select:none; font-weight:500;">Show Password</label>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn-cancel-modal" onclick="closePassModal()">Cancel</button>
                        <button type="submit" name="change_password" id="submitPassBtn" class="btn-submit-modal" disabled>Update Password</button>
                    </div>
                </form>
            </div>
        </div>

        <nav class="user-bottom-nav">
            <a href="home.php" class="nav-item">
                <i class="fa-solid fa-house"></i>
                <span>Home</span>
            </a>
            <a href="events.php" class="nav-item">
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
                    <span class="badge-dot"><?= $unreadNotifCount ?></span>
                <?php endif; ?>
                <span>Notifications</span>
            </a>
            <a href="profile.php" class="nav-item active">
                <i class="fa-solid fa-user"></i>
                <span>Profile</span>
            </a>
        </nav>

        <script>
            const existingProfilePhotoUrl = <?= json_encode($userProfilePic) ?>;
            let hasServerPhoto = <?= $hasExistingPic ? 'true' : 'false' ?>;
            const justSavedSuccessfully = <?= $justSavedSuccessfully ? 'true' : 'false' ?>;

            function confirmLogout() {
                Swal.fire({
                    title: 'Ready to Leave?',
                    text: 'Are you sure you want to log out of your session?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#f25c43',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Yes, Logout'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'profile.php?action=logout';
                    }
                });
            }

            const profileForm = document.getElementById('profileForm');
            const saveProfileBtn = document.getElementById('saveProfileBtn');
            const firstNameInput = document.getElementById('first_name');
            const lastNameInput = document.getElementById('last_name');
            const addressInput = document.getElementById('barangay_address');
            const contactNumberInput = document.getElementById('contact_number');
            const emailInput = document.getElementById('email_input');
            const termsCheckbox = document.getElementById('terms_agreed');
            const formCroppedInput = document.getElementById('formCroppedAvatarData');

            const firstNameMsg = document.getElementById('firstNameMsg');
            const lastNameMsg = document.getElementById('lastNameMsg');
            const addressMsg = document.getElementById('addressMsg');
            const contactMsg = document.getElementById('contactMsg');
            const emailMsg = document.getElementById('emailMsg');

            const dirtyFields = {
                first_name: false,
                last_name: false,
                barangay_address: false,
                contact_number: false,
                email: false
            };

            const trackedFieldNames = [
                'first_name',
                'last_name',
                'gender',
                'birthday',
                'barangay_address',
                'purok',
                'civil_status',
                'youth_classification',
                'sk_voter',
                'contact_number',
                'email'
            ];

            const initialProfileValues = {};
            if (profileForm) {
                trackedFieldNames.forEach((name) => {
                    const field = profileForm.elements[name];
                    if (field) {
                        initialProfileValues[name] = field.value.trim();
                    }
                });
                initialProfileValues['terms_agreed'] = termsCheckbox ? termsCheckbox.checked : false;
            }

            function clearFieldStatus(msgEl, inputEl) {
                if (!msgEl || !inputEl) return;
                msgEl.className = 'live-field-msg';
                msgEl.innerHTML = '';
                inputEl.classList.remove('field-invalid', 'field-valid');
            }

            function resetAllLiveFieldFeedback() {
                clearFieldStatus(firstNameMsg, firstNameInput);
                clearFieldStatus(lastNameMsg, lastNameInput);
                clearFieldStatus(addressMsg, addressInput);
                clearFieldStatus(contactMsg, contactNumberInput);
                clearFieldStatus(emailMsg, emailInput);
            }

            function setFieldStatus(msgEl, inputEl, type, text) {
                if (!msgEl || !inputEl) return;
                msgEl.className = 'live-field-msg' + (type ? ' ' + type : '');
                if (type === 'error') {
                    msgEl.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> <span>' + text + '</span>';
                    inputEl.classList.add('field-invalid');
                    inputEl.classList.remove('field-valid');
                } else if (type === 'valid') {
                    msgEl.innerHTML = '<i class="fa-solid fa-circle-check"></i> <span>' + text + '</span>';
                    inputEl.classList.remove('field-invalid');
                    inputEl.classList.add('field-valid');
                } else {
                    clearFieldStatus(msgEl, inputEl);
                }
            }

            function validateNameInput(inputEl, msgEl, labelText, enforceClean, showLiveBadge) {
                if (!inputEl) return false;
                const raw = inputEl.value;
                const cleaned = raw.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ\s.'-]/g, '');
                const strippedInvalid = raw !== cleaned;

                if (enforceClean && strippedInvalid) {
                    inputEl.value = cleaned;
                }

                const val = inputEl.value.trim();
                if (!showLiveBadge) {
                    return val.length >= 2;
                }
                if (strippedInvalid) {
                    setFieldStatus(msgEl, inputEl, 'error', labelText + ' accepts letters only — numbers and symbols are blocked.');
                    return val.length >= 2;
                }
                if (val === '') {
                    setFieldStatus(msgEl, inputEl, 'error', labelText + ' is required.');
                    return false;
                }
                if (val.length < 2) {
                    setFieldStatus(msgEl, inputEl, 'error', labelText + ' must have at least 2 letters.');
                    return false;
                }
                setFieldStatus(msgEl, inputEl, 'valid', 'Valid ' + labelText.toLowerCase() + '.');
                return true;
            }

            function validateAddressInput(enforceClean, showLiveBadge) {
                if (!addressInput) return false;
                const raw = addressInput.value;
                const cleaned = raw.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ0-9\s.,\-\/#]/g, '');
                const strippedInvalid = raw !== cleaned;

                if (enforceClean && strippedInvalid) {
                    addressInput.value = cleaned;
                }

                const val = addressInput.value.trim();
                if (!showLiveBadge) {
                    return val.length >= 2;
                }
                if (strippedInvalid) {
                    setFieldStatus(addressMsg, addressInput, 'error', 'Invalid character blocked — use letters, numbers, spaces, and basic address punctuation.');
                    return val.length >= 2;
                }
                if (val === '') {
                    setFieldStatus(addressMsg, addressInput, 'error', 'Barangay address is required.');
                    return false;
                }
                setFieldStatus(addressMsg, addressInput, 'valid', 'Valid address format.');
                return true;
            }

            function validateContactInput(enforceClean, showLiveBadge) {
                if (!contactNumberInput) return false;
                const raw = contactNumberInput.value;
                const digitsOnly = raw.replace(/\D/g, '').slice(0, 11);
                const hadNonDigits = raw !== digitsOnly && raw.length <= 11;

                if (enforceClean && raw !== digitsOnly) {
                    contactNumberInput.value = digitsOnly;
                }

                const val = contactNumberInput.value;
                if (!showLiveBadge) {
                    return /^09\d{9}$/.test(val);
                }
                if (hadNonDigits) {
                    setFieldStatus(contactMsg, contactNumberInput, 'error', 'Numbers only (0–9) — letters and non-digits are not allowed.');
                    return /^09\d{9}$/.test(val);
                }
                if (val === '') {
                    setFieldStatus(contactMsg, contactNumberInput, 'error', 'Contact number is required (11 digits starting with 09).');
                    return false;
                }
                if (!val.startsWith('09')) {
                    setFieldStatus(contactMsg, contactNumberInput, 'error', 'Must start with 09 (e.g., 09123456789).');
                    return false;
                }
                if (val.length < 11) {
                    setFieldStatus(contactMsg, contactNumberInput, 'error', 'Enter 11 digits (' + val.length + '/11).');
                    return false;
                }
                setFieldStatus(contactMsg, contactNumberInput, 'valid', 'Valid 11-digit contact number.');
                return true;
            }

            function validateEmailInput(showLiveBadge) {
                if (!emailInput) return false;
                const val = emailInput.value.trim();
                if (!showLiveBadge) {
                    return /^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/.test(val);
                }
                if (val === '') {
                    setFieldStatus(emailMsg, emailInput, 'error', 'Email address is required.');
                    return false;
                }
                if (!/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/.test(val)) {
                    setFieldStatus(emailMsg, emailInput, 'error', 'Invalid email format (letters/numbers allowed, e.g., name123@example.com).');
                    return false;
                }
                setFieldStatus(emailMsg, emailInput, 'valid', 'Valid email format.');
                return true;
            }

            function evaluateProfileFormState() {
                if (!profileForm || !saveProfileBtn) return;

                let hasChanged = false;
                if (formCroppedInput && formCroppedInput.value.trim() !== '') {
                    hasChanged = true;
                }

                for (const name of trackedFieldNames) {
                    const field = profileForm.elements[name];
                    if (field && field.value.trim() !== initialProfileValues[name]) {
                        hasChanged = true;
                        break;
                    }
                }

                if (termsCheckbox && termsCheckbox.checked !== initialProfileValues['terms_agreed']) {
                    hasChanged = true;
                }

                const fnValid = validateNameInput(firstNameInput, firstNameMsg, 'First name', false, dirtyFields.first_name);
                const lnValid = validateNameInput(lastNameInput, lastNameMsg, 'Last name', false, dirtyFields.last_name);
                const addrValid = validateAddressInput(false, dirtyFields.barangay_address);
                const phoneValid = validateContactInput(false, dirtyFields.contact_number);
                const mailValid = validateEmailInput(dirtyFields.email);

                let otherRequiredOk = true;
                ['gender', 'birthday', 'purok', 'civil_status', 'youth_classification', 'sk_voter'].forEach((n) => {
                    const el = profileForm.elements[n];
                    if (!el || el.value.trim() === '') otherRequiredOk = false;
                });

                const termsOk = termsCheckbox ? termsCheckbox.checked : false;
                const canSave = hasChanged && fnValid && lnValid && addrValid && phoneValid && mailValid && otherRequiredOk && termsOk;

                saveProfileBtn.disabled = !canSave;
                saveProfileBtn.classList.toggle('is-blurred-disabled', !canSave);
            }

            if (firstNameInput) {
                firstNameInput.addEventListener('input', () => {
                    dirtyFields.first_name = true;
                    validateNameInput(firstNameInput, firstNameMsg, 'First name', true, true);
                    evaluateProfileFormState();
                });
            }
            if (lastNameInput) {
                lastNameInput.addEventListener('input', () => {
                    dirtyFields.last_name = true;
                    validateNameInput(lastNameInput, lastNameMsg, 'Last name', true, true);
                    evaluateProfileFormState();
                });
            }
            if (addressInput) {
                addressInput.addEventListener('input', () => {
                    dirtyFields.barangay_address = true;
                    validateAddressInput(true, true);
                    evaluateProfileFormState();
                });
            }
            if (contactNumberInput) {
                contactNumberInput.addEventListener('input', () => {
                    dirtyFields.contact_number = true;
                    validateContactInput(true, true);
                    evaluateProfileFormState();
                });
            }
            if (emailInput) {
                emailInput.addEventListener('input', () => {
                    dirtyFields.email = true;
                    validateEmailInput(true);
                    evaluateProfileFormState();
                });
            }

            if (profileForm) {
                profileForm.addEventListener('change', evaluateProfileFormState);
                profileForm.addEventListener('submit', function (e) {
                    validateNameInput(firstNameInput, firstNameMsg, 'First name', true, dirtyFields.first_name);
                    validateNameInput(lastNameInput, lastNameMsg, 'Last name', true, dirtyFields.last_name);
                    validateAddressInput(true, dirtyFields.barangay_address);
                    validateContactInput(true, dirtyFields.contact_number);
                    validateEmailInput(dirtyFields.email);
                    evaluateProfileFormState();
                    if (saveProfileBtn.disabled) {
                        e.preventDefault();
                        return;
                    }
                    resetAllLiveFieldFeedback();
                });

                if (justSavedSuccessfully) {
                    resetAllLiveFieldFeedback();
                }
                evaluateProfileFormState();
            }

            // Photo Preview & Crop/Edit Modal Logic
            const currentPhotoPreviewModal = document.getElementById('currentPhotoPreviewModal');
            const photoModal = document.getElementById('photoModal');
            const modalFilePicker = document.getElementById('modal_photo_file_input');
            const cropCanvas = document.getElementById('cropStageCanvas');
            const cropEmptyState = document.getElementById('cropEmptyState');
            const zoomSlider = document.getElementById('cropZoomSlider');
            const zoomLabel = document.getElementById('cropZoomLabel');
            const rotateBtn = document.getElementById('rotatePhotoBtn');
            const resetBtn = document.getElementById('resetCropBtn');
            const removeBtn = document.getElementById('removePhotoBtn');
            const savePhotoBtn = document.getElementById('savePhotoModalBtn');
            const modalCroppedInput = document.getElementById('modalCroppedAvatarData');
            const modalRemoveFlag = document.getElementById('modalRemovePhotoFlag');
            const photoModalForm = document.getElementById('photoModalForm');

            let editorImage = null;
            let editorZoom = 1;
            let editorRotation = 0;
            let editorOffsetX = 0;
            let editorOffsetY = 0;
            let isDraggingCrop = false;
            let dragStartX = 0;
            let dragStartY = 0;
            let hasPhotoModified = false;

            function openCurrentPhotoPreview() {
                if (currentPhotoPreviewModal) {
                    currentPhotoPreviewModal.style.display = 'flex';
                }
            }

            function closeCurrentPhotoPreview() {
                if (currentPhotoPreviewModal) {
                    currentPhotoPreviewModal.style.display = 'none';
                }
            }

            function switchPreviewToEditor() {
                closeCurrentPhotoPreview();
                openPhotoModal(false);
            }

            function openPhotoModal(resetOnly) {
                if (!photoModal) return;
                photoModal.style.display = 'flex';
                if (!resetOnly) {
                    hasPhotoModified = false;
                    modalRemoveFlag.value = '0';
                    modalCroppedInput.value = '';
                    editorZoom = 1;
                    editorRotation = 0;
                    editorOffsetX = 0;
                    editorOffsetY = 0;
                    if (zoomSlider) {
                        zoomSlider.value = '1';
                        zoomLabel.textContent = '1.0x';
                    }
                    if (hasServerPhoto && existingProfilePhotoUrl) {
                        loadImageIntoEditor(existingProfilePhotoUrl, false);
                    } else {
                        clearEditorImageState();
                    }
                }
                syncPhotoModalControls();
            }

            function closePhotoModal() {
                if (photoModal) {
                    photoModal.style.display = 'none';
                }
            }

            function triggerPhotoFilePicker() {
                if (modalFilePicker) {
                    modalFilePicker.click();
                }
            }

            function loadImageIntoEditor(src, markAsModified) {
                const img = new Image();
                img.crossOrigin = 'anonymous';
                img.onload = function () {
                    editorImage = img;
                    editorZoom = 1;
                    editorRotation = 0;
                    editorOffsetX = 0;
                    editorOffsetY = 0;
                    if (zoomSlider) {
                        zoomSlider.value = '1';
                        zoomSlider.disabled = false;
                    }
                    if (zoomLabel) zoomLabel.textContent = '1.0x';
                    if (rotateBtn) rotateBtn.disabled = false;
                    if (resetBtn) resetBtn.disabled = false;
                    if (removeBtn) removeBtn.disabled = false;
                    modalRemoveFlag.value = '0';
                    if (cropEmptyState) cropEmptyState.style.display = 'none';
                    if (cropCanvas) cropCanvas.style.display = 'block';
                    if (markAsModified) {
                        hasPhotoModified = true;
                    }
                    renderCropCanvas();
                    syncPhotoModalControls();
                };
                img.src = src;
            }

            function clearEditorImageState() {
                editorImage = null;
                if (cropCanvas) cropCanvas.style.display = 'none';
                if (cropEmptyState) cropEmptyState.style.display = 'block';
                if (zoomSlider) {
                    zoomSlider.value = '1';
                    zoomSlider.disabled = true;
                }
                if (zoomLabel) zoomLabel.textContent = '1.0x';
                if (rotateBtn) rotateBtn.disabled = true;
                if (resetBtn) resetBtn.disabled = true;
            }

            function renderCropCanvas() {
                if (!cropCanvas || !editorImage) return;
                const ctx = cropCanvas.getContext('2d');
                const size = cropCanvas.width;
                ctx.clearRect(0, 0, size, size);

                ctx.save();
                ctx.translate(size / 2 + editorOffsetX, size / 2 + editorOffsetY);
                ctx.rotate((editorRotation * Math.PI) / 180);
                ctx.scale(editorZoom, editorZoom);

                const aspect = editorImage.width / editorImage.height;
                let drawW = size;
                let drawH = size;
                if (aspect > 1) {
                    drawW = size * aspect;
                } else {
                    drawH = size / aspect;
                }
                ctx.drawImage(editorImage, -drawW / 2, -drawH / 2, drawW, drawH);
                ctx.restore();
            }

            function onCropSliderChange() {
                if (!zoomSlider) return;
                editorZoom = parseFloat(zoomSlider.value) || 1;
                if (zoomLabel) zoomLabel.textContent = editorZoom.toFixed(1) + 'x';
                hasPhotoModified = true;
                renderCropCanvas();
                syncPhotoModalControls();
            }

            function rotateEditorPhoto() {
                if (!editorImage) return;
                editorRotation = (editorRotation + 90) % 360;
                hasPhotoModified = true;
                renderCropCanvas();
                syncPhotoModalControls();
            }

            function resetEditorCrop() {
                if (!editorImage) return;
                editorZoom = 1;
                editorRotation = 0;
                editorOffsetX = 0;
                editorOffsetY = 0;
                if (zoomSlider) zoomSlider.value = '1';
                if (zoomLabel) zoomLabel.textContent = '1.0x';
                hasPhotoModified = true;
                renderCropCanvas();
                syncPhotoModalControls();
            }

            function markRemovePhoto() {
                modalRemoveFlag.value = '1';
                modalCroppedInput.value = '';
                hasPhotoModified = true;
                clearEditorImageState();
                if (removeBtn) removeBtn.disabled = true;
                syncPhotoModalControls();
            }

            function syncPhotoModalControls() {
                const isRemoving = (modalRemoveFlag && modalRemoveFlag.value === '1');
                const canSavePhoto = (editorImage !== null && hasPhotoModified) || isRemoving;
                if (savePhotoBtn) {
                    savePhotoBtn.disabled = !canSavePhoto;
                }
            }

            if (modalFilePicker) {
                modalFilePicker.addEventListener('change', function () {
                    if (this.files && this.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function (ev) {
                            loadImageIntoEditor(ev.target.result, true);
                        };
                        reader.readAsDataURL(this.files[0]);
                    }
                });
            }

            if (cropCanvas) {
                cropCanvas.addEventListener('pointerdown', function (e) {
                    if (!editorImage) return;
                    isDraggingCrop = true;
                    dragStartX = e.clientX - editorOffsetX;
                    dragStartY = e.clientY - editorOffsetY;
                    cropCanvas.setPointerCapture(e.pointerId);
                });
                cropCanvas.addEventListener('pointermove', function (e) {
                    if (!isDraggingCrop || !editorImage) return;
                    editorOffsetX = e.clientX - dragStartX;
                    editorOffsetY = e.clientY - dragStartY;
                    hasPhotoModified = true;
                    renderCropCanvas();
                    syncPhotoModalControls();
                });
                cropCanvas.addEventListener('pointerup', function (e) {
                    isDraggingCrop = false;
                    if (cropCanvas.hasPointerCapture(e.pointerId)) {
                        cropCanvas.releasePointerCapture(e.pointerId);
                    }
                });
            }

            if (photoModalForm) {
                photoModalForm.addEventListener('submit', function (e) {
                    syncPhotoModalControls();
                    if (savePhotoBtn && savePhotoBtn.disabled) {
                        e.preventDefault();
                        return;
                    }
                    if (modalRemoveFlag.value !== '1' && cropCanvas && editorImage) {
                        modalCroppedInput.value = cropCanvas.toDataURL('image/png');
                    }
                });
            }

            window.addEventListener('click', function (event) {
                if (event.target === currentPhotoPreviewModal) closeCurrentPhotoPreview();
                if (event.target === photoModal) closePhotoModal();
                if (event.target === document.getElementById('passModal')) closePassModal();
            });

            // OTP Modal Logic
            const emailOtpModal = document.getElementById('emailOtpModal');
            const otpInputs = document.querySelectorAll('.otp-digit-input');
            const fullEmailOtpInput = document.getElementById('full_email_otp');
            const verifyOtpBtn = document.getElementById('verifyOtpBtn');

            function cancelEmailOtpVerification() {
                otpInputs.forEach(input => {
                    input.value = '';
                });
                if (fullEmailOtpInput) {
                    fullEmailOtpInput.value = '';
                }
                if (verifyOtpBtn) {
                    verifyOtpBtn.disabled = true;
                }
                if (emailOtpModal) {
                    emailOtpModal.style.display = 'none';
                }
                window.location.href = 'profile.php?cancel_email_otp=1';
            }

            if (otpInputs.length > 0) {
                otpInputs.forEach((input, index) => {
                    input.addEventListener('input', (e) => {
                        e.target.value = e.target.value.replace(/[^0-9]/g, '');
                        if (e.target.value.length === 1 && index < otpInputs.length - 1) {
                            otpInputs[index + 1].focus();
                        }
                        updateFullEmailOtp();
                    });
                    input.addEventListener('keydown', (e) => {
                        if (e.key === 'Backspace' && input.value === '' && index > 0) {
                            otpInputs[index - 1].focus();
                        }
                    });
                });

                function updateFullEmailOtp() {
                    let val = '';
                    otpInputs.forEach(i => val += i.value);
                    if (fullEmailOtpInput) fullEmailOtpInput.value = val;
                    if (verifyOtpBtn) {
                        verifyOtpBtn.disabled = (val.length !== otpInputs.length);
                    }
                }
                updateFullEmailOtp();
            }

            // Strict Change Password Modal Logic
            const changePasswordForm = document.getElementById('changePasswordForm');
            const currentPassInput = document.getElementById('current_password');
            const showPassCheckbox = document.getElementById('show_password_modal');
            const newPassInput = document.getElementById('new_password');
            const confirmPassInput = document.getElementById('confirm_password');
            const submitPassBtn = document.getElementById('submitPassBtn');
            const passwordMatchHint = document.getElementById('passwordMatchHint');

            function openPassModal() {
                document.getElementById('passModal').style.display = 'flex';
                validateModalPass();
            }

            function closePassModal() {
                document.getElementById('passModal').style.display = 'none';
                if (changePasswordForm) {
                    changePasswordForm.reset();
                }
                if (newPassInput && confirmPassInput && currentPassInput) {
                    currentPassInput.type = 'password';
                    newPassInput.type = 'password';
                    confirmPassInput.type = 'password';
                }
                validateModalPass();
            }

            if (showPassCheckbox && newPassInput && confirmPassInput && currentPassInput) {
                showPassCheckbox.addEventListener('change', function () {
                    const inputType = this.checked ? 'text' : 'password';
                    currentPassInput.type = inputType;
                    newPassInput.type = inputType;
                    confirmPassInput.type = inputType;
                });
            }

            function validateModalPass() {
                if (!currentPassInput || !newPassInput || !confirmPassInput || !submitPassBtn) return;

                const currentVal = currentPassInput.value;
                const val = newPassInput.value;
                const confirmVal = confirmPassInput.value;

                const reqCapital = document.getElementById('req-capital');
                const reqSmall = document.getElementById('req-small');
                const reqNumber = document.getElementById('req-number');
                const reqLength = document.getElementById('req-length');

                const hasCurrent = currentVal.trim().length > 0;
                const hasUpper = /[A-Z]/.test(val);
                const hasLower = /[a-z]/.test(val);
                const hasNumber = /[0-9]/.test(val);
                const hasLength = val.length >= 8;
                const isDifferentFromCurrent = val !== currentVal;
                const isMatched = (val !== '' && confirmVal !== '' && val === confirmVal);

                if (reqCapital) reqCapital.classList.toggle('met', hasUpper);
                if (reqSmall) reqSmall.classList.toggle('met', hasLower);
                if (reqNumber) reqNumber.classList.toggle('met', hasNumber);
                if (reqLength) reqLength.classList.toggle('met', hasLength);

                if (passwordMatchHint) {
                    if (confirmVal.length === 0 && val.length === 0) {
                        passwordMatchHint.className = 'password-match-hint';
                        passwordMatchHint.textContent = '';
                    } else if (hasCurrent && val !== '' && !isDifferentFromCurrent) {
                        passwordMatchHint.className = 'password-match-hint mismatch';
                        passwordMatchHint.textContent = 'New password must be different from current password.';
                    } else if (confirmVal.length > 0 && !isMatched) {
                        passwordMatchHint.className = 'password-match-hint mismatch';
                        passwordMatchHint.textContent = 'New password and confirm password do not match.';
                    } else if (isMatched) {
                        passwordMatchHint.className = 'password-match-hint matched';
                        passwordMatchHint.textContent = 'Passwords match.';
                    } else {
                        passwordMatchHint.className = 'password-match-hint';
                        passwordMatchHint.textContent = '';
                    }
                }

                const allValid = hasCurrent && hasUpper && hasLower && hasNumber && hasLength && isDifferentFromCurrent && isMatched;
                submitPassBtn.disabled = !allValid;
            }

            if (changePasswordForm) {
                currentPassInput.addEventListener('input', validateModalPass);
                newPassInput.addEventListener('input', validateModalPass);
                confirmPassInput.addEventListener('input', validateModalPass);
                changePasswordForm.addEventListener('submit', function (e) {
                    validateModalPass();
                    if (submitPassBtn.disabled) {
                        e.preventDefault();
                    }
                });
                validateModalPass();
            }
        </script>
    </body>
    </html>