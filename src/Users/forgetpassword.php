<?php
require_once '../../Database/db_connection.php';

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = '';
$error = '';

session_start();

$step = $_SESSION['recovery_step'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    
    if (isset($_POST['request_otp'])) {
        $email = htmlspecialchars(trim($_POST['email']));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } else {
            $stmt = $conn->prepare("SELECT admin_id AS user_id, first_name FROM admins WHERE email = ? AND account_status = 'Active'");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            $user_found = false;
            $user = null;

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                $user_found = true;
                $account_table = 'admins';
            } else {
                $stmt->close();
                $stmt = $conn->prepare("SELECT user_id, first_name FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $user = $result->fetch_assoc();
                    $user_found = true;
                    $account_table = 'users';
                }
            }

            if ($user_found) {
                $_SESSION['reset_table'] = $account_table;
                
                $otp = rand(100000, 999999);

                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_otp'] = $otp;
                $_SESSION['otp_expiry'] = time() + 600;
                $_SESSION['recovery_step'] = 2;
                $step = 2;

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
                    $mail->addAddress($email, $user['first_name']);

                    $mail->isHTML(true);
                    $mail->Subject = 'Password Recovery OTP - Milagroso Youth Event Registration';
                    $mail->Body    = '
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <meta charset="UTF-8">
                        <title>Password Reset OTP</title>
                    </head>
                    <body style="margin: 0; padding: 0; background-color: #f4f7f6; font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif;">
                        <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; margin: 40px auto; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                            <tr>
                                <td style="background-color: #0f172a; padding: 30px; text-align: center;">
                                    <table align="center" border="0" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td style="vertical-align: middle; padding-right: 12px;">
                                                <img src="../../public/MYER_Logo.png" alt="Logo" width="42" height="42" style="display: block; border-radius: 8px;">
                                            </td>
                                            <td style="vertical-align: middle; text-align: left;">
                                                <h1 style="color: #ffffff; margin: 0; font-size: 18px; font-weight: 700; letter-spacing: 0.5px;">Milagroso Youth Event Registration</h1>
                                                <p style="color: #94a3b8; margin: 2px 0 0 0; font-size: 12px; letter-spacing: 0.3px;">Portal Security System</p>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 40px 30px; color: #334155;">
                                    <h2 style="margin-top: 0; color: #1e293b; font-size: 20px;">Hello, ' . htmlspecialchars($user['first_name']) . '!</h2>
                                    <p style="line-height: 1.6; font-size: 15px; color: #475569;">We received a request to reset your password for your Milagroso Youth Event Registration account. Use the secure One-Time Password (OTP) below to proceed:</p>
                                    <table align="center" border="0" cellpadding="0" cellspacing="0" style="margin: 30px 0;">
                                        <tr>
                                            <td style="background-color: #f0f9ff; border: 2px dashed #bae6fd; border-radius: 8px; padding: 18px 35px; text-align: center;">
                                                <span style="font-size: 32px; font-weight: bold; color: #0284c7; letter-spacing: 6px;">' . $otp . '</span>
                                            </td>
                                        </tr>
                                    </table>
                                    <p style="line-height: 1.6; font-size: 14px; color: #64748b;">This code is valid for <strong>10 minutes</strong>. If you did not request a password reset, please ignore this email and your account will remain secure.</p>
                                    <p style="margin-top: 30px; margin-bottom: 0; font-size: 15px; color: #334155;">Best regards,<br><strong>Milagroso Youth Event Registration Team</strong></p>
                                </td>
                            </tr>
                            <tr>
                                <td style="background-color: #f8fafc; padding: 20px 30px; text-align: center; border-top: 1px solid #e2e8f0;">
                                    <p style="margin: 0; font-size: 12px; color: #94a3b8;">&copy; ' . date('Y') . ' Milagroso Youth Event Registration. All rights reserved.</p>
                                </td>
                            </tr>
                        </table>
                    </body>
                    </html>';

                    $mail->send();
                    $message = "A 6-digit verification code has been sent to your email.";
                } catch (Exception $e) {
                    $error = "Mailer Error: {$mail->ErrorInfo}";
                    $step = 1;
                    $_SESSION['recovery_step'] = 1;
                }
            } else {
                $error = "This email address is not registered in our system.";
                $step = 1; 
                $_SESSION['recovery_step'] = 1;
            }
            $stmt->close();
        }
    }
    
    elseif (isset($_POST['verify_otp'])) {
        $otp_entered = htmlspecialchars(trim($_POST['otp']));
        $email = $_SESSION['reset_email'] ?? '';

        $step = 2;

        if (empty($email)) {
            $error = "Session expired. Please restart.";
            $step = 1;
            $_SESSION['recovery_step'] = 1;
        } elseif (!isset($_SESSION['reset_otp']) || $_SESSION['reset_otp'] != $otp_entered) {
            $error = "Invalid OTP code. Please try again.";
        } elseif (time() > $_SESSION['otp_expiry']) {
            $error = "OTP code has expired. Please request a new one.";
        } else {
            $_SESSION['otp_verified'] = true;
            $step = 3;
            $_SESSION['recovery_step'] = 3;
        }
    }

    elseif (isset($_POST['reset_password'])) {
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        $email = $_SESSION['reset_email'] ?? '';
        $table = $_SESSION['reset_table'] ?? 'users';

        $step = 3;

        $uppercase = preg_match('@[A-Z]@', $new_password);
        $lowercase = preg_match('@[a-z]@', $new_password);
        $number    = preg_match('@[0-9]@', $new_password);

        if (empty($email) || !isset($_SESSION['otp_verified'])) {
            $error = "Session expired. Please restart.";
            $step = 1;
            $_SESSION['recovery_step'] = 1;
        } elseif (!$uppercase || !$lowercase || !$number || strlen($new_password) < 8) {
            $error = "Password is not strong enough. Ensure it meets all requirements.";
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            
            $update_sql = ($table === 'admins') 
                ? "UPDATE admins SET password = ? WHERE email = ?" 
                : "UPDATE users SET password = ? WHERE email = ?";

            $update = $conn->prepare($update_sql);
            $update->bind_param("ss", $hashed_password, $email);
            
            if ($update->execute()) {
                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_otp']);
                unset($_SESSION['otp_expiry']);
                unset($_SESSION['otp_verified']);
                unset($_SESSION['recovery_step']);
                unset($_SESSION['reset_table']);
                $success_reset = true;
            } else {
                $error = "Something went wrong. Please try again.";
            }
            $update->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Milagroso Youth Event Registration</title>
    <link rel="icon" href="../../public/MYER_Logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../CSS/Users/forgetpassword.css">
    <style>
        .otp-container {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin: 20px 0;
        }
        .otp-digit-input {
            width: 50px;
            height: 55px;
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
            background-color: #f8fafc;
            border: 2px solid #cbd5e1;
            border-radius: 10px;
            transition: all 0.2s ease;
        }
        .otp-digit-input:focus {
            border-color: #0284c7;
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.15);
            outline: none;
        }
        .password-requirements-grid {
            display: flex;
            gap: 6px;
            margin-top: 10px;
            width: 100%;
        }
        .req-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .req-bar {
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
            transition: background-color 0.3s ease;
        }
        .req-label {
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            text-align: center;
            transition: color 0.3s ease;
            white-space: nowrap;
        }
        .req-item.met .req-bar {
            background: #10b981;
        }
        .req-item.met .req-label {
            color: #15803d;
        }
        .loading-bars-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
            height: 60px;
        }
        .loading-bar {
            width: 10px;
            background-color: #0f172a;
            border-radius: 6px;
            animation: barPulse 1.2s infinite ease-in-out;
        }
        .loading-bar:nth-child(1) { height: 25px; animation-delay: -1.1s; }
        .loading-bar:nth-child(2) { height: 45px; animation-delay: -1.0s; }
        .loading-bar:nth-child(3) { height: 60px; animation-delay: -0.9s; }
        .loading-bar:nth-child(4) { height: 45px; animation-delay: -0.8s; }
        .loading-bar:nth-child(5) { height: 25px; animation-delay: -0.7s; }

        @keyframes barPulse {
            0%, 40%, 100% {
                transform: scaleY(0.4);
                opacity: 0.5;
            }
            20% {
                transform: scaleY(1);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <div id="loading-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255, 255, 255, 0.9); z-index: 9999; justify-content: center; align-items: center; flex-direction: column;">
        <div class="loading-bars-wrapper">
            <div class="loading-bar"></div>
            <div class="loading-bar"></div>
            <div class="loading-bar"></div>
            <div class="loading-bar"></div>
            <div class="loading-bar"></div>
        </div>
        <p id="loading-text" style="margin-top: 1.2rem; font-family: var(--font-heading); font-weight: 700; color: #0f172a; font-size: 16px; letter-spacing: 0.3px;">Verifying email and sending OTP...</p>
    </div>

    <div class="landing-page-container">
        <header class="main-header">
            <div class="logo-section">
                <a href="../../index.php" class="logo-brand-link">
                    <img src="../../public/MYER_Logo.png" alt="Logo" class="site-logo">
                    <div class="logo-text-group">
                        <div class="logo-stacked">
                            <span>Milagroso Youth</span>
                        </div>
                        <span class="logo-divider">|</span>
                        <span class="logo-subtitle">Event Registration</span>
                    </div>
                </a>
            </div>
            <nav class="header-nav">
                <ul>
                    <li><a href="../../index.php">Home</a></li>
                    <li><a href="login.php" class="nav-btn-link highlight">Login</a></li>
                </ul>
            </nav>
        </header>

        <main class="main-content">
            <div class="content-inner">
                <div class="text-section">
                    <span class="hero-subtitle">Account Recovery</span>
                    <h1 class="hero-title">Reset your <span class="highlight-underline">Password</span> securely.</h1>
                    <p class="hero-description">Don't worry, it happens. Follow the simple steps to recover access to your account and continue exploring community events.</p>
                </div>

                <div class="illustration-section">
                    <div class="recovery-card">
                        <div class="card-icon-header">
                            <div class="icon-circle">
                                <i class="fa-solid fa-key"></i>
                            </div>
                            <h3>Password Recovery</h3>
                            <p>
                                <?php 
                                if (isset($success_reset)) echo "Account recovered successfully";
                                elseif ($step == 1) echo "Enter your email address to proceed";
                                elseif ($step == 2) echo "Enter the 6-digit code sent to your email";
                                elseif ($step == 3) echo "Create your new secure password";
                                ?>
                            </p>
                        </div>

                        <?php if (!empty($error)): ?>
                            <div class="alert-error"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <?php if (!empty($message) && empty($success_reset)): ?>
                            <div class="alert-success"><?php echo $message; ?></div>
                        <?php endif; ?>

                        <?php if (isset($success_reset) && $success_reset): ?>
                            <div class="alert-success" style="text-align: center;">Password successfully reset!</div>
                            <p class="card-footer-text" style="text-align: center; margin-top: 1rem;">You can now log in with your new credentials.</p>
                            <a href="login.php" class="btn-primary" style="margin-top: 1.2rem; display: block; text-align: center; text-decoration: none;">Proceed to Login</a>
                        
                        <?php elseif ($step == 1): ?>
                            <form action="forgetpassword.php" method="POST" id="otpRequestForm">
                                <div class="form-group">
                                    <label class="form-label" for="email"><i class="fa-solid fa-envelope"></i> Email Address</label>
                                    <input type="email" id="email" name="email" class="form-input" placeholder="name@example.com" required>
                                </div>
                                <button type="submit" name="request_otp" class="btn-primary" id="sendOtpBtn">
                                    <span>Send OTP Code</span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </form>
                            <div class="card-footer-text">
                                Remember your password? <a href="login.php">Login here</a>
                            </div>

                        <?php elseif ($step == 2): ?>
                            <form action="forgetpassword.php" method="POST" id="otpForm">
                                <div class="form-group">
                                    <label class="form-label"><i class="fa-solid fa-shield-halved"></i> Verification Code</label>
                                    
                                    <div class="otp-container">
                                        <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required autofocus>
                                        <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                                        <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                                        <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                                        <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                                        <input type="text" class="otp-digit-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                                    </div>
                                    <input type="hidden" name="otp" id="full_otp">
                                </div>

                                <button type="submit" name="verify_otp" class="btn-primary" id="verifyBtn">
                                    <span>Verify OTP Code</span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </form>
                            <div class="card-footer-text">
                                Didn't receive the code? <a href="forgetpassword.php?reset=1">Resend code</a>
                            </div>

                        <?php elseif ($step == 3): ?>
                            <form action="forgetpassword.php" method="POST" id="resetForm">
                                <div class="form-group">
                                    <label class="form-label" for="new_password"><i class="fa-solid fa-lock"></i> New Password</label>
                                    <input type="password" id="new_password" name="new_password" class="form-input" placeholder="Enter secure password" required>
                                    
                                    <div class="password-requirements-grid">
                                        <div class="req-item" id="req-capital">
                                            <div class="req-bar"></div>
                                            <span class="req-label">Capital</span>
                                        </div>
                                        <div class="req-item" id="req-small">
                                            <div class="req-bar"></div>
                                            <span class="req-label">Small</span>
                                        </div>
                                        <div class="req-item" id="req-number">
                                            <div class="req-bar"></div>
                                            <span class="req-label">Number</span>
                                        </div>
                                        <div class="req-item" id="req-length">
                                            <div class="req-bar"></div>
                                            <span class="req-label">8+ chars</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="confirm_password"><i class="fa-solid fa-lock"></i> Confirm Password</label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="Confirm new password" required>
                                </div>

                                <div class="form-group" style="display: flex; align-items: center; gap: 8px; margin-top: -5px; margin-bottom: 15px;">
                                    <input type="checkbox" id="show_password" style="cursor: pointer; width: 16px; height: 16px;">
                                    <label for="show_password" style="font-size: 13px; color: #64748b; cursor: pointer; user-select: none;">Show Password</label>
                                </div>

                                <button type="submit" name="reset_password" id="submitResetBtn" class="btn-primary" disabled style="opacity: 0.5; cursor: not-allowed;">
                                    <span>Authorize Reset</span>
                                    <i class="fa-solid fa-shield-halved"></i>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const otpRequestForm = document.getElementById('otpRequestForm');
        const loadingOverlay = document.getElementById('loading-overlay');
        const loadingText = document.getElementById('loading-text');

        if (otpRequestForm) {
            otpRequestForm.addEventListener('submit', function(e) {
                loadingOverlay.style.display = 'flex';
                loadingText.textContent = 'Verifying email and sending OTP...';
            });
        }

        const inputs = document.querySelectorAll('.otp-digit-input');
        const fullOtpInput = document.getElementById('full_otp');

        if (inputs.length > 0) {
            inputs.forEach((input, index) => {
                input.addEventListener('input', (e) => {
                    const value = e.target.value;
                    if (value.length === 1 && index < inputs.length - 1) {
                        inputs[index + 1].focus();
                    }
                    updateFullOtp();
                });

                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && input.value === '' && index > 0) {
                        inputs[index - 1].focus();
                    }
                });
            });

            function updateFullOtp() {
                let otpValue = '';
                inputs.forEach(input => {
                    otpValue += input.value;
                });
                fullOtpInput.value = otpValue;
            }

            inputs[0]?.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasteData = e.clipboardData.getData('text').trim();
                if (pasteData.length === 6 && !isNaN(pasteData)) {
                    inputs.forEach((input, idx) => {
                        input.value = pasteData[idx];
                    });
                    inputs[5].focus();
                    updateFullOtp();
                }
            });
        }

        const newPasswordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const submitResetBtn = document.getElementById('submitResetBtn');
        const showPasswordCheckbox = document.getElementById('show_password');

        if (showPasswordCheckbox && newPasswordInput && confirmPasswordInput) {
            showPasswordCheckbox.addEventListener('change', function() {
                const inputType = this.checked ? 'text' : 'password';
                newPasswordInput.type = inputType;
                confirmPasswordInput.type = inputType;
            });
        }

        if (newPasswordInput) {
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

                const allValid = hasUpper && hasLower && hasNumber && hasLength && (val === confirmVal) && (val !== '');

                if (allValid) {
                    submitResetBtn.removeAttribute('disabled');
                    submitResetBtn.style.opacity = '1';
                    submitResetBtn.style.cursor = 'pointer';
                } else {
                    submitResetBtn.setAttribute('disabled', 'true');
                    submitResetBtn.style.opacity = '0.5';
                    submitResetBtn.style.cursor = 'not-allowed';
                }
            }

            newPasswordInput.addEventListener('input', validatePass);
            confirmPasswordInput.addEventListener('input', validatePass);
        }
    </script>
</body>
</html>