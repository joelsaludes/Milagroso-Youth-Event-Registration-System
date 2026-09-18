<?php
    session_start();
    require_once '../../Database/db_connection.php';
    require_once '../system_settings.php';
    require_once __DIR__ . '/../badge_helper.php';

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

    $systemLogo = asset_path(setting('system_logo'));
    $favicon = asset_path(setting('favicon'));

    $success = '';
    $error = '';

    $email_step = $_SESSION['email_change_step'] ?? 1;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['update_profile'])) {
            $firstName = trim($_POST['first_name'] ?? '');
            $lastName = trim($_POST['last_name'] ?? '');
            $gender = trim($_POST['gender'] ?? '');
            $birthday = trim($_POST['birthday'] ?? '');
            $barangayAddress = trim($_POST['barangay_address'] ?? '');
            $purok = trim($_POST['purok'] ?? '');
            $civilStatus = trim($_POST['civil_status'] ?? '');
            $youthClassification = trim($_POST['youth_classification'] ?? '');
            $skVoter = trim($_POST['sk_voter'] ?? '');
            $contactNumber = trim($_POST['contact_number'] ?? '');
            $newEmail = trim($_POST['email'] ?? '');
            $termsAgreed = isset($_POST['terms_agreed']) ? 1 : 1;

            $currStmt = $conn->prepare("SELECT email FROM users WHERE user_id = ?");
            $currStmt->bind_param("i", $userId);
            $currStmt->execute();
            $currRes = $currStmt->get_result()->fetch_assoc();
            $currStmt->close();

            if (empty($firstName) || empty($lastName) || empty($newEmail) || empty($contactNumber)) {
                $error = "Please fill in all required profile fields.";
            } elseif (!preg_match('/^09[0-9]{9}$/', $contactNumber)) {
                $error = "Contact number must contain 11 digits and start with 09.";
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
                            'terms_agreed' => $termsAgreed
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
                            $error = "Mailer Error: {$mail->ErrorInfo}";
                            $email_step = 1;
                            $_SESSION['email_change_step'] = 1;
                        }
                    }
                } else {
                    executeProfileUpdate($conn, $userId, $firstName, $lastName, $gender, $birthday, $barangayAddress, $purok, $civilStatus, $youthClassification, $skVoter, $contactNumber, $newEmail, 1, $termsAgreed, $success, $error);
                }
            }
        } elseif (isset($_POST['verify_email_otp'])) {
            $email_step = 2;
            $enteredOtp = trim($_POST['otp'] ?? '');
            $pendingEmail = $_SESSION['pending_new_email'] ?? '';

            if (empty($pendingEmail)) {
                $error = "Session expired. Please update your profile again.";
                $email_step = 1;
                $_SESSION['email_change_step'] = 1;
            } elseif (!isset($_SESSION['email_otp']) || $_SESSION['email_otp'] != $enteredOtp) {
                $error = "Invalid verification code. Please try again.";
            } elseif (time() > $_SESSION['email_otp_expiry']) {
                $error = "Verification code has expired. Please try again.";
            } else {
                $pData = $_SESSION['temp_profile_data'] ?? [];
                if (!empty($pData)) {
                    executeProfileUpdate($conn, $userId, $pData['first_name'], $pData['last_name'], $pData['gender'], $pData['birthday'], $pData['barangay_address'], $pData['purok'], $pData['civil_status'], $pData['youth_classification'], $pData['sk_voter'], $pData['contact_number'], $pendingEmail, 1, $pData['terms_agreed'], $success, $error);
                    
                    unset($_SESSION['email_change_step'], $_SESSION['pending_new_email'], $_SESSION['email_otp'], $_SESSION['email_otp_expiry'], $_SESSION['temp_profile_data']);
                    $email_step = 1;
                } else {
                    $error = "Session data lost. Please try updating your profile again.";
                    $email_step = 1;
                    $_SESSION['email_change_step'] = 1;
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

            if (!password_verify($currentPass, $passRes['password'])) {
                $error = "Incorrect current password.";
            } elseif (!$hasUpper || !$hasLower || !$hasNumber || strlen($newPass) < 8) {
                $error = "New password must have at least 8 characters, one uppercase letter, one lowercase letter, and one number.";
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

    function executeProfileUpdate($conn, $userId, $firstName, $lastName, $gender, $birthday, $barangayAddress, $purok, $civilStatus, $youthClassification, $skVoter, $contactNumber, $email, $emailVerified, $termsAgreed, &$success, &$error) {
        $hasNewPic = false;
        $profilePicPath = '';
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['profile_picture']['tmp_name'];
            $fileName = $_FILES['profile_picture']['name'];
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($fileExt, $allowedExts)) {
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

    $userProfilePic = !empty($user['profile_picture']) ? asset_path($user['profile_picture']) : '';

    $allBadgesQuery = "
        SELECT b.*, 
        (SELECT ub.earned_at FROM user_badges ub WHERE ub.badge_id = b.badge_id AND ub.user_id = ?) AS earned_at
        FROM badges b
    ";
    $abStmt = $conn->prepare($allBadgesQuery);
    $abStmt->bind_param("i", $userId);
    $abStmt->execute();
    $allBadgesRes = $abStmt->get_result();

    $earnedList = [];
    $lockedList = [];

    $attCountStmt = $conn->prepare("SELECT COUNT(DISTINCT event_id) AS cnt FROM attendance WHERE user_id = ? AND attendance_status = 'Present'");
    $attCountStmt->bind_param("i", $userId);
    $attCountStmt->execute();
    $attendedTotal = (int)($attCountStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
    $attCountStmt->close();

    while ($row = $allBadgesRes->fetch_assoc()) {
        if (!empty($row['earned_at'])) {
            $earnedList[] = $row;
        } else {
            if ($row['badge_code'] === 'active_youth') {
                $rem = max(0, 3 - $attendedTotal);
                $row['lock_note'] = "Attend {$rem} more event(s)";
            } elseif ($row['badge_code'] === 'community_supporter') {
                $rem = max(0, 5 - $attendedTotal);
                $row['lock_note'] = "Attend {$rem} more event(s)";
            } elseif ($row['badge_code'] === 'youth_champion') {
                $rem = max(0, 10 - $attendedTotal);
                $row['lock_note'] = "Attend {$rem} more event(s)";
            } else {
                $row['lock_note'] = $row['description'];
            }
            $lockedList[] = $row;
        }
    }
    $abStmt->close();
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
                    <p>Manage and update your personal information and achievements.</p>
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
                    <?php if (!empty($userProfilePic) && file_exists(__DIR__ . '/../../' . $user['profile_picture'])): ?>
                        <img src="<?= htmlspecialchars($userProfilePic, ENT_QUOTES, 'UTF-8') ?>" alt="Profile Picture" id="profilePreviewImg">
                    <?php else: ?>
                        <div class="avatar-placeholder"><i class="fa-solid fa-user"></i></div>
                    <?php endif; ?>
                    <label for="profile_picture_input" class="avatar-upload-icon" title="Change Picture">
                        <i class="fa-solid fa-camera"></i>
                    </label>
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

                <form action="profile.php" method="POST" enctype="multipart/form-data" id="profileForm">
                    <input type="file" id="profile_picture_input" name="profile_picture" accept="image/*" style="display: none;" onchange="previewImage(this)">

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label>First Name</label>
                            <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Last Name</label>
                            <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>" required>
                        </div>
                    </div>

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label>Gender</label>
                            <select name="gender" required>
                                <option value="Male" <?= $user['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                                <option value="Female" <?= $user['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Date of Birth</label>
                            <input type="date" name="birthday" value="<?= htmlspecialchars($user['birthday']) ?>" required>
                        </div>
                    </div>

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label>Barangay Address</label>
                            <input type="text" name="barangay_address" value="<?= htmlspecialchars($user['barangay_address']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Purok</label>
                            <select name="purok" required>
                                <?php foreach (['Purok 1', 'Purok 2', 'Purok 3', 'Purok 4', 'Purok 5'] as $p): ?>
                                    <option value="<?= $p ?>" <?= $user['purok'] === $p ? 'selected' : '' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label>Civil Status</label>
                            <select name="civil_status" required>
                                <?php foreach (['Single', 'Married', 'Widowed', 'Separated'] as $cs): ?>
                                    <option value="<?= $cs ?>" <?= $user['civil_status'] === $cs ? 'selected' : '' ?>><?= $cs ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Youth Classification</label>
                            <select name="youth_classification" required>
                                <?php foreach (['In-School Youth', 'Out-of-School Youth', 'Working Student', 'Employed Youth'] as $yc): ?>
                                    <option value="<?= $yc ?>" <?= $user['youth_classification'] === $yc ? 'selected' : '' ?>><?= $yc ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label>Registered SK Voter</label>
                            <select name="sk_voter" required>
                                <option value="Yes" <?= $user['sk_voter'] === 'Yes' ? 'selected' : '' ?>>Yes</option>
                                <option value="No" <?= $user['sk_voter'] === 'No' ? 'selected' : '' ?>>No</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Contact Number</label>
                            <input type="text" name="contact_number" value="<?= htmlspecialchars($user['contact_number']) ?>" maxlength="11" required>
                        </div>
                    </div>

                    <div class="form-row-grid">
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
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

                    <button type="submit" name="update_profile" class="btn-save-changes">
                        <i class="fa-solid fa-floppy-disk"></i> Save Changes
                    </button>
                </form>
            </div>

            <div id="achievements" class="profile-form-card" style="margin-top: 2rem;">
                <div class="card-section-title">
                    <h2><i class="fa-solid fa-trophy" style="color: #f25c43;"></i> Achievements & Badges</h2>
                </div>
                
                <div class="badge-category-block" style="margin-bottom: 1.5rem;">
                    <h3 style="font-size: 1rem; color: #0f172a; margin-bottom: 1rem;">Earned Badges (<?= count($earnedList) ?>)</h3>
                    <div class="badge-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem;">
                        <?php if (!empty($earnedList)): ?>
                            <?php foreach ($earnedList as $eb): ?>
                                <div class="badge-box earned" style="display: flex; align-items: center; gap: 12px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 16px; border-radius: 12px;">
                                    <span class="b-icon" style="font-size: 2rem;"><?= htmlspecialchars($eb['icon_emoji']) ?></span>
                                    <div class="b-info">
                                        <strong style="display: block; font-size: 0.92rem; color: #0f172a;"><?= htmlspecialchars($eb['badge_name']) ?></strong>
                                        <p style="margin: 2px 0 0 0; font-size: 0.8rem; color: #64748b;"><?= htmlspecialchars($eb['description']) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #64748b; font-size: 0.88rem; font-style: italic; margin: 0;">No badges earned yet. Mark your attendance at upcoming events!</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="badge-category-block">
                    <h3 style="font-size: 1rem; color: #0f172a; margin-bottom: 1rem;">Locked Badges</h3>
                    <div class="badge-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem;">
                        <?php foreach ($lockedList as $lb): ?>
                            <div class="badge-box locked" style="display: flex; align-items: center; gap: 12px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 16px; border-radius: 12px; opacity: 0.75;">
                                <span class="b-icon" style="font-size: 2rem; filter: grayscale(100%);">🔒</span>
                                <div class="b-info">
                                    <strong style="display: block; font-size: 0.92rem; color: #0f172a;"><?= htmlspecialchars($lb['badge_name']) ?></strong>
                                    <p style="margin: 2px 0 0 0; font-size: 0.8rem; color: #64748b;"><?= htmlspecialchars($lb['lock_note']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>

        <div id="emailOtpModal" class="modal-overlay" style="<?= $email_step == 2 ? 'display: flex;' : 'display: none;' ?>">
            <div class="modal-card">
                <h3>Verify New Email</h3>
                <p>We've sent a 6-digit verification code to your new email address. Please enter it below.</p>
                <form action="profile.php" method="POST">
                    <div class="form-group">
                        <div class="otp-container">
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required autofocus>
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                            <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                        </div>
                        <input type="hidden" name="otp" id="full_email_otp">
                    </div>
                    <div class="modal-actions" style="margin-top: 1.5rem;">
                        <a href="profile.php" class="btn-cancel-modal" style="text-align:center; text-decoration:none; display:flex; align-items:center; justify-content:center;">Cancel</a>
                        <button type="submit" name="verify_email_otp" class="btn-submit-modal">Verify & Save</button>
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
                        <input type="password" name="current_password" required class="modal-input">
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
                    </div>

                    <div style="display:flex; align-items:center; gap:6px; margin-bottom: 1.5rem;">
                        <input type="checkbox" id="show_password_modal" style="cursor:pointer; width:16px; height:16px; accent-color:var(--accent-orange);">
                        <label for="show_password_modal" style="font-size:13px; color:var(--text-dark); cursor:pointer; user-select:none; font-weight:500;">Show Password</label>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn-cancel-modal" onclick="closePassModal()">Cancel</button>
                        <button type="submit" name="change_password" id="submitPassBtn" class="btn-submit-modal" disabled style="opacity:0.5; cursor:not-allowed;">Update Password</button>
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

            function openPassModal() {
                document.getElementById('passModal').style.display = 'flex';
            }
            function closePassModal() {
                document.getElementById('passModal').style.display = 'none';
            }
            function previewImage(input) {
                if (input.files && input.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const avatarWrapper = document.querySelector('.avatar-wrapper');
                        let img = document.getElementById('profilePreviewImg');
                        if (!img) {
                            document.querySelector('.avatar-placeholder').remove();
                            img = document.createElement('img');
                            img.id = 'profilePreviewImg';
                            avatarWrapper.prepend(img);
                        }
                        img.src = e.target.result;
                    }
                    reader.readAsDataURL(input.files[0]);
                }
            }

            const otpInputs = document.querySelectorAll('.otp-digit-input');
            const fullEmailOtpInput = document.getElementById('full_email_otp');

            if (otpInputs.length > 0) {
                otpInputs.forEach((input, index) => {
                    input.addEventListener('input', (e) => {
                        const value = e.target.value;
                        if (value.length === 1 && index < otpInputs.length - 1) {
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
                    fullEmailOtpInput.value = val;
                }
            }

            const showPassCheckbox = document.getElementById('show_password_modal');
            const newPassInput = document.getElementById('new_password');
            const confirmPassInput = document.getElementById('confirm_password');

            if (showPassCheckbox && newPassInput && confirmPassInput) {
                showPassCheckbox.addEventListener('change', function () {
                    const inputType = this.checked ? 'text' : 'password';
                    newPassInput.type = inputType;
                    confirmPassInput.type = inputType;
                });
            }

            const submitPassBtn = document.getElementById('submitPassBtn');
            if (newPassInput && confirmPassInput && submitPassBtn) {
                const reqCapital = document.getElementById('req-capital');
                const reqSmall = document.getElementById('req-small');
                const reqNumber = document.getElementById('req-number');
                const reqLength = document.getElementById('req-length');

                function validateModalPass() {
                    const val = newPassInput.value;
                    const confirmVal = confirmPassInput.value;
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
                        submitPassBtn.removeAttribute('disabled');
                        submitPassBtn.style.opacity = '1';
                        submitPassBtn.style.cursor = 'pointer';
                    } else {
                        submitPassBtn.setAttribute('disabled', 'true');
                        submitPassBtn.style.opacity = '0.5';
                        submitPassBtn.style.cursor = 'not-allowed';
                    }
                }

                newPassInput.addEventListener('input', validateModalPass);
                confirmPassInput.addEventListener('input', validateModalPass);
            }
        </script>
    </body>
    </html>