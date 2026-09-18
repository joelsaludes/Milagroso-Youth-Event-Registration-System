<?php
session_start();
require_once '../../Database/db_connection.php';
require_once '../system_settings.php';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$registrationEnabled) {
        $error = "User registration is currently unavailable.";
    } else {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $birthday = trim($_POST['birthday'] ?? '');
        $barangay_address = trim($_POST['barangay_address'] ?? '');
        $purok = trim($_POST['purok'] ?? '');
        $civil_status = trim($_POST['civil_status'] ?? '');
        $youth_classification = trim($_POST['youth_classification'] ?? '');
        $sk_voter = trim($_POST['sk_voter'] ?? '');
        $contact_number = trim($_POST['contact_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $terms_agreed = isset($_POST['terms_agreed']) ? 1 : 0;

        $hasUpper = preg_match('/[A-Z]/', $password);
        $hasLower = preg_match('/[a-z]/', $password);
        $hasNumber = preg_match('/[0-9]/', $password);

        if (empty($first_name) || empty($last_name) || empty($gender) || empty($birthday) || empty($barangay_address) || empty($purok) || empty($civil_status) || empty($youth_classification) || empty($sk_voter) || empty($contact_number) || empty($email) || empty($password)) {
            $error = "Please complete all required fields.";
        } elseif (!in_array($gender, ['Male', 'Female'], true)) {
            $error = "Please select a valid gender.";
        } elseif (!in_array($purok, ['Purok 1', 'Purok 2', 'Purok 3', 'Purok 4', 'Purok 5'], true)) {
            $error = "Please select a valid purok.";
        } elseif (!in_array($civil_status, ['Single', 'Married', 'Widowed', 'Separated'], true)) {
            $error = "Please select a valid civil status.";
        } elseif (!in_array($youth_classification, ['In-School Youth', 'Out-of-School Youth', 'Working Student', 'Employed Youth'], true)) {
            $error = "Please select a valid youth classification.";
        } elseif (!in_array($sk_voter, ['Yes', 'No'], true)) {
            $error = "Please select a valid SK voter option.";
        } elseif (!preg_match('/^09[0-9]{9}$/', $contact_number)) {
            $error = "Contact number must contain 11 digits and start with 09.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (!$hasUpper || !$hasLower || !$hasNumber || strlen($password) < 8) {
            $error = "Password must have at least 8 characters, one uppercase letter, one lowercase letter, and one number.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } elseif ($termsRequired && !$terms_agreed) {
            $error = "You must agree to the Terms and Conditions.";
        } else {
            $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
            $check->bind_param("s", $email);
            $check->execute();
            $result = $check->get_result();

            if ($result->num_rows > 0) {
                $error = "This email address is already registered.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("
                    INSERT INTO users (first_name, last_name, gender, birthday, barangay_address, purok, civil_status, youth_classification, sk_voter, contact_number, email, password, terms_agreed, terms_agreed_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CASE WHEN ? = 1 THEN NOW() ELSE NULL END)
                ");
                $stmt->bind_param("ssssssssssssii", $first_name, $last_name, $gender, $birthday, $barangay_address, $purok, $civil_status, $youth_classification, $sk_voter, $contact_number, $email, $hashed_password, $terms_agreed, $terms_agreed);

                try {
                    if ($stmt->execute()) {
                        $registration_success = true;
                        $success = "Registration successful! You can now log in.";
                    } else {
                        $error = "Registration failed. Please try again.";
                    }
                } catch (mysqli_sql_exception $e) {
                    if ($e->getCode() === 1062) {
                        $error = "This email address is already registered.";
                    } else {
                        $error = "Registration failed. Please try again.";
                    }
                }
                $stmt->close();
            }
            $check->close();
        }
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
</head>
<body>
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

        <?php if (!empty($success)): ?>
            <div class="success-message"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($registrationEnabled): ?>
        <form action="register.php" method="POST">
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

            <div class="form-group">
                <label for="barangay_address">Barangay Address</label>
                <input type="text" id="barangay_address" name="barangay_address" placeholder="Enter address" required>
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
                <button type="submit" id="submitRegisterBtn" class="btn-submit" disabled style="opacity:0.5; cursor:not-allowed;">Register Now</button>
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

<script>
const newPasswordInput = document.getElementById('password');
const confirmPasswordInput = document.getElementById('confirm_password');
const emailInput = document.getElementById('email');
const submitRegisterBtn = document.getElementById('submitRegisterBtn');
const showPasswordCheckbox = document.getElementById('show_password');

if (showPasswordCheckbox && newPasswordInput && confirmPasswordInput) {
    showPasswordCheckbox.addEventListener('change', function () {
        const inputType = this.checked ? 'text' : 'password';
        newPasswordInput.type = inputType;
        confirmPasswordInput.type = inputType;
    });
}

function validatePass() {
    const val = newPasswordInput.value;
    const confirmVal = confirmPasswordInput.value;
    const hasUpper = /[A-Z]/.test(val);
    const hasLower = /[a-z]/.test(val);
    const hasNumber = /[0-9]/.test(val);
    const hasLength = val.length >= 8;

    const reqCapital = document.getElementById('req-capital');
    const reqSmall = document.getElementById('req-small');
    const reqNumber = document.getElementById('req-number');
    const reqLength = document.getElementById('req-length');

    if(reqCapital) reqCapital.classList.toggle('met', hasUpper);
    if(reqSmall) reqSmall.classList.toggle('met', hasLower);
    if(reqNumber) reqNumber.classList.toggle('met', hasNumber);
    if(reqLength) reqLength.classList.toggle('met', hasLength);

    const allValid = hasUpper && hasLower && hasNumber && hasLength && val === confirmVal && val !== '';

    function handlePasswordValidationResponse(isValid) {
        console.log(`Handler 1 (Password Context): Password constraints evaluated. Status -> Valid: ${isValid}`);
    }

    handlePasswordValidationResponse(allValid);

    if (allValid) {
        submitRegisterBtn.removeAttribute('disabled');
        submitRegisterBtn.style.opacity = '1';
        submitRegisterBtn.style.cursor = 'pointer';
    } else {
        submitRegisterBtn.setAttribute('disabled', 'true');
        submitRegisterBtn.style.opacity = '0.5';
        submitRegisterBtn.style.cursor = 'not-allowed';
    }
}

function validateEmailInput() {
    const emailVal = emailInput.value;
    const isValidEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal);

    function handleEmailValidationResponse(isValid) {
        console.log(`Handler 2 (Email Context): Input email format verified. Status -> Valid Format: ${isValid}`);
    }

    handleEmailValidationResponse(isValidEmail);
    return isValidEmail;
}

function prepareUserProfileSlot(detail) {
    function handleProfileSlotAllocationResponse(userClassification) {
        console.log(`Handler 3 (Profile Allocation Context): Slot initialized for classification -> ${userClassification}`);
    }

    handleProfileSlotAllocationResponse(detail.classification);
}

if (newPasswordInput && confirmPasswordInput && submitRegisterBtn) {
    newPasswordInput.addEventListener('input', validatePass);
    confirmPasswordInput.addEventListener('input', validatePass);
}

if (emailInput) {
    emailInput.addEventListener('input', validateEmailInput);
}

const contactNumberInput = document.getElementById('contact_number');
if (contactNumberInput) {
    contactNumberInput.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
        if (this.value.length > 11) {
            this.value = this.value.slice(0, 11);
        }
    });
}

const regFormElement = document.querySelector('form');
if (regFormElement) {
    regFormElement.addEventListener('submit', function(event) {
        const inputName = document.getElementById('first_name')?.value || 'Member';
        const inputEmail = emailInput?.value || 'user@example.com';
        const inputClassification = document.getElementById('youth_classification')?.value || 'General';

        const eventData = {
            name: inputName,
            email: inputEmail,
            classification: inputClassification,
            timestamp: new Date().toLocaleTimeString()
        };

        console.log("Event Triggered: Barangay youth registration form successfully submitted.");

        validatePass();
        validateEmailInput();
        prepareUserProfileSlot(eventData);

        const executeLambdaProcessor = (msg) => {
            console.log(`Lambda Handler: ${msg} [Timestamp: ${eventData.timestamp}]`);
        };
        executeLambdaProcessor("Custom event data payload verified and dispatched successfully via arrow function.");
    });
}

<?php if ($registration_success): ?>
Swal.fire({
    title: "Registration Successful!",
    text: "Your account has been created successfully. You can now log in using your registered email and password.",
    icon: "success",
    backdrop: "rgba(15,23,42,0.8)",
    allowOutsideClick: false,
    confirmButtonText: "Go to Login"
}).then((result) => {
    if (result.isConfirmed) {
        window.location.href = "login.php";
    }
});
<?php endif; ?>
</script>
</body>
</html>