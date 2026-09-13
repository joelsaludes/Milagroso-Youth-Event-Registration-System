<?php
session_start();
require_once '../../Database/db_connection.php';
require_once '../system_settings.php';

$message = '';
$error = '';
$login_success = false;
$attempted = false;
$user_role = '';

function setting_asset($path, $default = '')
{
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

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

$max_attempts = 5;
$lockout_time = 30;

if (isset($_SESSION['lockout_time']) && time() < $_SESSION['lockout_time']) {
    $remaining_time = $_SESSION['lockout_time'] - time();
    $error = "Too many failed login attempts. Please try again in " . $remaining_time . " seconds.";
} elseif ($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['google_credential'])) {
    $attempted = true;
    $id_token = $_POST['google_credential'];
    $url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . urlencode($id_token);
    $response = @file_get_contents($url);

    if ($response !== false) {
        $payload = json_decode($response, true);
        if (isset($payload['email'])) {
            $google_email = $payload['email'];

            $admin_sql = "SELECT * FROM admins WHERE email = ? AND account_status = 'Active'";
            $admin_stmt = $conn->prepare($admin_sql);
            $admin_stmt->bind_param("s", $google_email);
            $admin_stmt->execute();
            $admin_res = $admin_stmt->get_result();

            if ($admin_res->num_rows === 1) {
                $admin = $admin_res->fetch_assoc();
                $_SESSION['login_attempts'] = 0;
                unset($_SESSION['lockout_time']);

                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['first_name'] = $admin['first_name'];
                $_SESSION['last_name'] = $admin['last_name'];
                $_SESSION['email'] = $admin['email'];
                $_SESSION['admin_logged_in'] = true;

                $login_success = true;
                $user_role = 'admin';
            } else {
                $user_sql = "SELECT * FROM users WHERE email = ?";
                $user_stmt = $conn->prepare($user_sql);
                $user_stmt->bind_param("s", $google_email);
                $user_stmt->execute();
                $user_res = $user_stmt->get_result();

                if ($user_res->num_rows === 1) {
                    $user = $user_res->fetch_assoc();
                    $_SESSION['login_attempts'] = 0;
                    unset($_SESSION['lockout_time']);

                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['email'] = $user['email'];

                    $login_success = true;
                    $user_role = 'user';
                } else {
                    $error = "This Google email address is not registered in the system.";
                }
            }
        } else {
            $error = "Google authentication failed.";
        }
    } else {
        $error = "Unable to verify Google credential.";
    }
} elseif($_SERVER['REQUEST_METHOD'] == "POST") {
    $attempted = true;
    $email = trim($_POST['email']);
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    $password = htmlspecialchars(trim($_POST['password']));

    if(empty($email) || empty($password)){
        $error = "Please fill in all fields.";
    } else {
        $admin_sql = "SELECT * FROM admins WHERE email = ? AND account_status = 'Active'";
        $admin_stmt = $conn->prepare($admin_sql);
        $admin_stmt->bind_param("s", $email);
        $admin_stmt->execute();
        $admin_res = $admin_stmt->get_result();

        if($admin_res->num_rows === 1){
            $admin = $admin_res->fetch_assoc();
            if(password_verify($password, $admin['password'])){
                $_SESSION['login_attempts'] = 0;
                unset($_SESSION['lockout_time']);

                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['first_name'] = $admin['first_name'];
                $_SESSION['last_name'] = $admin['last_name'];
                $_SESSION['email'] = $admin['email'];
                $_SESSION['admin_logged_in'] = true;

                $login_success = true;
                $user_role = 'admin';
            } else {
                handleFailedLogin($max_attempts, $lockout_time, $error);
            }
        } else {
            $user_sql = "SELECT * FROM users WHERE email = ?";
            $user_stmt = $conn->prepare($user_sql);
            $user_stmt->bind_param("s", $email);
            $user_stmt->execute();
            $user_res = $user_stmt->get_result();

            if($user_res->num_rows === 1){
                $user = $user_res->fetch_assoc();
                if(password_verify($password, $user['password'])){
                    $_SESSION['login_attempts'] = 0;
                    unset($_SESSION['lockout_time']);

                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['email'] = $user['email'];

                    $login_success = true;
                    $user_role = 'user';
                } else {
                    handleFailedLogin($max_attempts, $lockout_time, $error);
                }
            } else {
                handleFailedLogin($max_attempts, $lockout_time, $error);
            }
        }
    }
}

function handleFailedLogin($max_attempts, $lockout_time, &$error) {
    if ($_SESSION['login_attempts'] < $max_attempts) {
        $_SESSION['login_attempts']++;
    }

    $remaining = max(0, $max_attempts - $_SESSION['login_attempts']);

    if ($_SESSION['login_attempts'] >= $max_attempts) {
        $_SESSION['lockout_time'] = time() + $lockout_time;
        $error = "Too many failed attempts. Locked out for {$lockout_time} seconds.";
    } else {
        $error = "Invalid email or password. You have {$remaining} attempt(s) remaining.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login | <?= setting_html('system_name') ?></title>
    <link rel="icon" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>" type="image/png">
    <link rel="stylesheet" href="../../CSS/Users/login.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js"></script>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <style>
        .email-status-hint {
            font-size: 0.82rem;
            margin-top: 4px;
            margin-bottom: 8px;
            display: block;
            font-weight: 600;
        }
        .email-status-hint.invalid {
            color: #dc2626;
        }
        .email-status-hint.valid {
            color: #16a34a;
        }
    </style>
</head>
<body>

    <div id="loading-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255, 255, 255, 0.9); z-index: 9999; justify-content: center; align-items: center; flex-direction: column;">
        <div id="lottie-loading" style="width: 150px; height: 150px;"></div>
        <p id="loading-text" style="margin-top: 1rem; font-family: var(--font-heading); font-weight: 700; color: var(--text-dark);">Verifying credentials...</p>
    </div>
    
    <div id="login-container">
        
        <div class="login-banner-side">
            <h2>Welcome back</h2>
            <p>Empowering the youth, one step at a time. Log in to connect with your community.</p>
            <video src="../../public/VideoAnimation.webm" autoplay loop muted playsinline controlslist="nodownload nofullscreen noremoteplayback" disablepictureinpicture class="banner-video"></video>
        </div>

        <div class="login-form-side">
            <div class="brand-logo-area">
                <img src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= setting_html('system_short_name') ?> Logo">
                <span><?= setting_html('system_short_name') ?></span>
            </div>

            <h1 class="form-main-title">Log In</h1>
            <p class="form-subtitle">Log in with your data that you entered during your registration</p>

            <?php if (!empty($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <form id="login-form" action="login.php" method="POST" novalidate>
                <label for="email">Enter your email address</label>
                <input type="email" id="email" name="email" placeholder="name@example.com">
                <span id="email-hint" class="email-status-hint" style="display: none;"></span>
                
                <label for="password">Enter your password</label>
                <input type="password" id="password" name="password" placeholder="At least 8 characters">
                
                <div class="password-toggle-group">
                    <input type="checkbox" id="show-password">
                    <label for="show-password">Show password</label>
                </div>

                <a href="forgetpassword.php">Forgot password?</a>
                
                <input type="submit" value="Log in">
            </form>

            <div style="display: flex; align-items: center; text-align: center; margin: 15px 0; color: #94a3b8; font-size: 13px;">
                <hr style="flex: 1; border: none; border-top: 1px solid #e2e8f0;">
                <span style="padding: 0 10px;">or continue with</span>
                <hr style="flex: 1; border: none; border-top: 1px solid #e2e8f0;">
            </div>

            <div style="display: flex; justify-content: center; width: 100%; margin-bottom: 15px;">
                <div id="g_id_onload" data-client_id="122555629596-74ds0ksi4bqi3d3h74iequf5892fpla9.apps.googleusercontent.com" data-callback="handleGoogleSignIn" data-auto_prompt="false"></div>
                <div class="g_id_signin" data-type="standard" data-shape="rectangular" data-theme="outline" data-text="continue_with" data-size="large" data-logo_alignment="left"></div>
            </div>

            <form id="googleLoginForm" action="login.php" method="POST" style="display: none;">
                <input type="hidden" name="google_credential" id="google_credential">
            </form>
            
            <label class="register-link-label" for="login">Don't have an account? <a href="register.php">Register</a></label>
        </div>
    </div>

    <script>
        class NotificationCenter {
            constructor() {
                this.subscribers = {};
            }

            subscribe(event, callback) {
                if (!this.subscribers[event]) {
                    this.subscribers[event] = [];
                }
                this.subscribers[event].push(callback);
            }

            publish(event, data) {
                if (this.subscribers[event]) {
                    this.subscribers[event].forEach(callback => callback(data));
                }
            }
        }

        const notificationCenter = new NotificationCenter();

        notificationCenter.subscribe('login:validate', (data) => {
            console.log("Validating username and password...");
        });

        notificationCenter.subscribe('login:attempt', (email) => {
            const timeString = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            console.log(`Audit log: Login attempt at ${timeString}`);
        });

        notificationCenter.subscribe('login:success', (name) => {
            console.log(`Welcome, ${name}!`);
        });

        notificationCenter.subscribe('login:attempt', (email) => {
            const lambdaHandler = (msg) => {
                console.log(`Lambda: ${msg}`);
            };
            lambdaHandler("Login attempt detected!");
        });

        function handleGoogleSignIn(response) {
            document.getElementById('google_credential').value = response.credential;
            showLoading("Verifying Google account...");
            document.getElementById('googleLoginForm').submit();
        }

        const loginForm = document.getElementById('login-form');
        const loadingOverlay = document.getElementById('loading-overlay');
        const loadingText = document.getElementById('loading-text');
        const emailInput = document.getElementById('email');
        const emailHint = document.getElementById('email-hint');
        const passwordInput = document.getElementById('password');
        const showPasswordCheckbox = document.getElementById('show-password');

        emailInput.addEventListener('input', function() {
            const val = this.value;
            if (val.trim() === '') {
                emailHint.style.display = 'none';
                return;
            }
            
            emailHint.style.display = 'block';

            if (/\s/.test(val)) {
                emailHint.innerText = "⚠ Email must not contain spaces";
                emailHint.className = "email-status-hint invalid";
            } else if (!val.includes('@') || !val.includes('.')) {
                emailHint.innerText = "⚠ Invalid email format (missing '@' or '.')";
                emailHint.className = "email-status-hint invalid";
            } else {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (emailRegex.test(val)) {
                    emailHint.innerText = "✓ Valid email format";
                    emailHint.className = "email-status-hint valid";
                } else {
                    emailHint.innerText = "⚠ Invalid email format";
                    emailHint.className = "email-status-hint invalid";
                }
            }
        });

        if (showPasswordCheckbox && passwordInput) {
            showPasswordCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    passwordInput.type = 'text';
                } else {
                    passwordInput.type = 'password';
                }
            });
        }

        let lottieInstance = null;

        function showLoading(text = "Verifying credentials...") {
            loadingText.innerText = text;
            loadingOverlay.style.display = 'flex';
            
            if (!lottieInstance) {
                lottieInstance = lottie.loadAnimation({
                    container: document.getElementById('lottie-loading'),
                    renderer: 'svg',
                    loop: true,
                    autoplay: true,
                    path: '../../json/lottieflow-loading-07-000000-easey.json'
                });
            }
        }

        loginForm.addEventListener('submit', function(e) {
            const emailVal = emailInput.value.trim();
            const passwordVal = passwordInput.value.trim();

            let errorDiv = document.querySelector('.error-message');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                loginForm.parentNode.insertBefore(errorDiv, loginForm);
            }

            notificationCenter.publish('login:validate', {});

            if (emailVal === '' && passwordVal === '') {
                e.preventDefault();
                errorDiv.innerText = "Please fill in all fields.";
                notificationCenter.publish('login:failed', 'Login failed: All fields are empty.');
                return;
            }

            if (emailVal === '') {
                e.preventDefault();
                errorDiv.innerText = "Email is empty.";
                notificationCenter.publish('login:failed', 'Login failed: Email field is empty.');
                return;
            }

            if (passwordVal === '') {
                e.preventDefault();
                errorDiv.innerText = "Password is empty.";
                notificationCenter.publish('login:failed', 'Login failed: Password field is empty.');
                return;
            }

            notificationCenter.publish('login:attempt', emailVal);
            showLoading("Verifying credentials...");
        });

        <?php if ($attempted): ?>
            window.addEventListener('DOMContentLoaded', function() {
                showLoading("Verifying credentials...");

                setTimeout(function() {
                    <?php if ($login_success): ?>
                        notificationCenter.publish('login:success', '<?php echo $_SESSION['first_name']; ?>');
                        showLoading("Login successful, redirecting...");
                        setTimeout(function() {
                            <?php if ($user_role === 'admin'): ?>
                                window.location.href = '../Admins/dashboard.php';
                            <?php else: ?>
                                window.location.href = 'home.php';
                            <?php endif; ?>
                        }, 1000);
                    <?php else: ?>
                        notificationCenter.publish('login:failed', 'Login failed: Invalid credentials.');
                        loadingOverlay.style.display = 'none';
                    <?php endif; ?>
                }, 1000);
            });
        <?php endif; ?>

        passwordInput.addEventListener('focus', function() {
            pauseVideo();
        });

        const videoElement = document.querySelector('.banner-video');
        const loginContainer = document.getElementById('login-container');

        let isTyping = false;

        function pauseVideo() {
            if (videoElement && !isTyping) {
                isTyping = true;
                videoElement.pause();
            }
            
        }

        function playVideo() {
            if (videoElement) {
                isTyping = false;
                videoElement.play();
            }
        }

        emailInput.addEventListener('focus', pauseVideo);

        loginContainer.addEventListener('mousemove', (e) => {
            const isInsideInput = emailInput.contains(e.target) || passwordInput.contains(e.target) || (showPasswordCheckbox && showPasswordCheckbox.contains(e.target));
            if (!isInsideInput && isTyping) {
                playVideo();
            }
        });
    </script>
</body>
</html>