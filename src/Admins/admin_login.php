<?php
session_start();
require_once '../../Database/db_connection.php';
require_once '../system_settings.php';

$message = '';
$error = '';
$login_success = false;
$attempted = false;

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

if (!isset($_SESSION['admin_login_attempts'])) {
    $_SESSION['admin_login_attempts'] = 0;
}

$max_attempts = 5;
$lockout_time = 30;

if (isset($_SESSION['admin_lockout_time']) && time() < $_SESSION['admin_lockout_time']) {
    $remaining_time = $_SESSION['admin_lockout_time'] - time();
    $error = "Too many failed admin login attempts. Please try again in " . $remaining_time . " seconds.";
} elseif($_SERVER['REQUEST_METHOD'] == "POST") {
    $attempted = true;
    $email = trim($_POST['email']);
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    $password = trim($_POST['password']);

    if(empty($email) || empty($password)){
        $error = "Please fill in all fields.";
    } else {
        // Updated query to ensure the account has administrative privileges
        $sql = "SELECT * FROM users WHERE email = ? AND role = 'admin'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows === 1){
            $admin = $result->fetch_assoc();
            if(password_verify($password, $admin['password'])){
                
                $_SESSION['admin_login_attempts'] = 0;
                unset($_SESSION['admin_lockout_time']);

                // Distinct admin session variables
                $_SESSION['admin_id'] = $admin['user_id'];
                $_SESSION['admin_first_name'] = $admin['first_name'];
                $_SESSION['admin_last_name'] = $admin['last_name'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_logged_in'] = true;

                $login_success = true;
            } else {
                handleFailedAdminLogin($max_attempts, $lockout_time, $error);
            }
        } else {
            // Fails if user doesn't exist or isn't an admin
            handleFailedAdminLogin($max_attempts, $lockout_time, $error);
        }
    }
}

function handleFailedAdminLogin($max_attempts, $lockout_time, &$error) {
    if ($_SESSION['admin_login_attempts'] < $max_attempts) {
        $_SESSION['admin_login_attempts']++;
    }

    $remaining = max(0, $max_attempts - $_SESSION['admin_login_attempts']);

    if ($_SESSION['admin_login_attempts'] >= $max_attempts) {
        $_SESSION['admin_lockout_time'] = time() + $lockout_time;
        $error = "Too many failed attempts. Admin portal locked out for {$lockout_time} seconds.";
    } else {
        $error = "Invalid credentials or unauthorized access. You have {$remaining} attempt(s) remaining.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Login | <?= setting_html('system_name') ?></title>
    <link rel="icon" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>" type="image/png">
    <link rel="stylesheet" href="../../CSS/Users/login.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js"></script>
</head>
<body>
 
    <div id="loading-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255, 255, 255, 0.9); z-index: 9999; justify-content: center; align-items: center; flex-direction: column;">
        <div id="lottie-loading" style="width: 150px; height: 150px;"></div>
        <p id="loading-text" style="margin-top: 1rem; font-family: var(--font-heading); font-weight: 700; color: var(--text-dark);">Verifying admin credentials...</p>
    </div>
    
    <div id="login-container">
        <div class="login-banner-side">
            <h2>Admin Portal</h2>
            <p>Secure system management and oversight. Log in to manage your platform.</p>
            <video src="../../public/VideoAnimation.webm" autoplay loop muted playsinline controlslist="nodownload nofullscreen noremoteplayback" disablepictureinpicture class="banner-video"></video>
        </div>

        <div class="login-form-side">
            <div class="brand-logo-area">
                <img src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= setting_html('system_short_name') ?> Logo">
                <span><?= setting_html('system_short_name') ?> Admin</span>
            </div>

            <h1 class="form-main-title">Admin Sign In</h1>
            <p class="form-subtitle">Enter your administrative credentials to proceed</p>

            <?php if (!empty($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <form id="login-form" action="admin_login.php" method="POST" novalidate>
                <label for="email">Admin Email Address</label>
                <input type="email" id="email" name="email" placeholder="admin@example.com">
                
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter password">
                <span id="password-hint" style="display: none; font-size: 0.85rem; color: #666; margin-top: 4px; margin-bottom: 8px;">Password must be at least 8 characters</span>
                
                <div class="password-toggle-group">
                    <input type="checkbox" id="show-password">
                    <label for="show-password">Show password</label>
                </div>

                <a href="forgetpassword.php">Forgot password?</a>
                
                <input type="submit" value="Log in as Admin">
            </form>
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

        notificationCenter.subscribe('login:attempt', (msg) => console.log("[EVENT]", msg));
        notificationCenter.subscribe('login:success', (msg) => console.log("[EVENT]", msg));
        notificationCenter.subscribe('login:failed', (msg) => console.log("[EVENT]", msg));

        const loginForm = document.getElementById('login-form');
        const loadingOverlay = document.getElementById('loading-overlay');
        const loadingText = document.getElementById('loading-text');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const passwordHint = document.getElementById('password-hint');
        const showPasswordCheckbox = document.getElementById('show-password');

        if (showPasswordCheckbox && passwordInput) {
            showPasswordCheckbox.addEventListener('change', function() {
                passwordInput.type = this.checked ? 'text' : 'password';
            });
        }

        let lottieInstance = null;

        function showLoading(text = "Verifying admin credentials...") {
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

            if (emailVal === '' || passwordVal === '') {
                e.preventDefault();
                errorDiv.innerText = "Please fill in all fields.";
                notificationCenter.publish('login:failed', 'Admin login failed: Empty fields.');
                return;
            }

            notificationCenter.publish('login:attempt', 'Admin login attempted with email: ' + emailVal);
            showLoading("Verifying admin credentials...");
        });

        <?php if ($attempted): ?>
            window.addEventListener('DOMContentLoaded', function() {
                showLoading("Verifying admin credentials...");

                setTimeout(function() {
                    <?php if ($login_success): ?>
                        notificationCenter.publish('login:success', 'Admin login successful for: ' + '<?php echo $_SESSION['admin_email']; ?>');
                        showLoading("Access granted, redirecting to dashboard...");
                        setTimeout(function() {
                            window.location.href = 'dashboard.php';
                        }, 1000);
                    <?php else: ?>
                        notificationCenter.publish('login:failed', 'Admin login failed: Invalid details or insufficient permissions.');
                        loadingOverlay.style.display = 'none';
                    <?php endif; ?>
                }, 1000);
            });
        <?php endif; ?>

        passwordInput.addEventListener('focus', function() {
            if (passwordHint) passwordHint.style.display = 'block';
            pauseVideo();
        });

        passwordInput.addEventListener('blur', function() {
            if (passwordHint) passwordHint.style.display = 'none';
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