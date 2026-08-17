<?php

require_once '../../Database/db_connection.php';
$message = '';
$error = '';
$login_success = false;
$attempted = false;

if($_SERVER['REQUEST_METHOD'] == "POST"){
    $attempted = true;
    $email = trim($_POST['email']);
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    $password = htmlspecialchars(trim($_POST['password']));

    if(empty($email) || empty($password)){
        $error = "Please fill in all fields.";

    } else {
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows === 1){
            $user = $result->fetch_assoc();
            if(password_verify($password, $user['password'])){
                session_start();
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['email'] = $user['email'];

                $login_success = true;
            } else {
                $error = "Invalid email or password.";
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>  

<!DOCTYPE html>
<html>
<head>
    <title>Login | Milagroso Youth Registration System </title>
    <link rel="icon" href="../../public/MYER_Logo.png" type="image/png">
    <link rel="stylesheet" href="../../CSS/Users/login.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js"></script>
    
</head>
<body>
 
    <div id="loading-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255, 255, 255, 0.9); z-index: 9999; justify-content: center; align-items: center; flex-direction: column;">
        <div id="lottie-loading" style="width: 150px; height: 150px;"></div>
        <p id="loading-text" style="margin-top: 1rem; font-family: var(--font-heading); font-weight: 700; color: var(--text-dark);">Verifying credentials...</p>
    </div>

    <div id="login-container">
        
        
        <!-- <a href="../../index.php" class="back-home-btn">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            Back to Home
        </a> -->

        <div class="login-banner-side">
            <h2>Welcome back</h2>
            <p>Empowering the youth, one step at a time. Log in to connect with your community.</p>
            <video src="../../public/VideoAnimation.webm" autoplay loop muted playsinline controlslist="nodownload nofullscreen noremoteplayback" disablepictureinpicture class="banner-video"></video>
        </div>
      


        <div class="login-form-side">
            
            <div class="brand-logo-area">
                <img src="../../public/MYER_Logo.png" alt="MYER Logo">
                <span>Milagroso Youth</span>
            </div>

           <h1 class="form-main-title">Log In</h1>
            <p class="form-subtitle">Log in with your data that you entered during your registration</p>

            <?php if (!empty($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <form id="login-form" action="login.php" method="POST">
                <label for="email">Enter your email address</label>
                <input type="email" id="email" name="email" placeholder="name@example.com" required>
                
                <label for="password">Enter your password</label>
                <input type="password" id="password" name="password" placeholder="At least 8 characters" required>
                
                <a href="forgot_password.php">Forgot password?</a>
                
                <input type="submit" value="Log in">
            </form>
            
            <label class="register-link-label" for="login">Don't have an account? <a href="register.php">Register</a></label>
        </div>

    </div>

    <script>
        const loginForm = document.getElementById('login-form');
        const loadingOverlay = document.getElementById('loading-overlay');
        const loadingText = document.getElementById('loading-text');

        loginForm.addEventListener('submit', function(e) {
            loadingOverlay.style.display = 'flex';
            lottie.loadAnimation({
                container: document.getElementById('lottie-loading'),
                renderer: 'svg',
                loop: true,
                autoplay: true,
                path: '../../json/lottieflow-loading-07-000000-easey.json'
            });
        });

        <?php if ($attempted): ?>
            window.addEventListener('DOMContentLoaded', function() {
                loadingOverlay.style.display = 'flex';
                lottie.loadAnimation({
                    container: document.getElementById('lottie-loading'),
                    renderer: 'svg',
                    loop: true,
                    autoplay: true,
                    path: '../../json/lottieflow-loading-07-000000-easey.json'
                });

                setTimeout(function() {
                    <?php if ($login_success): ?>
                        loadingText.innerText = "Login successful, redirecting...";
                        setTimeout(function() {
                            window.location.href = 'home.php';
                        }, 1000);
                    <?php else: ?>
                        loadingOverlay.style.display = 'none';
                    <?php endif; ?>
                }, 1000);
            });
        <?php endif; ?>




        const videoElement = document.querySelector('.banner-video');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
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
        passwordInput.addEventListener('focus', pauseVideo);

        loginContainer.addEventListener('mousemove', (e) => {
            const isInsideInput = emailInput.contains(e.target) || passwordInput.contains(e.target);
            if (!isInsideInput && isTyping) {
                playVideo();
            }
        });
    </script>
</body>
</html>