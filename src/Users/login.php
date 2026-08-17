<?php

require_once '../../Database/db_connection.php';
$message = '';
$error = '';

    if($_SERVER['REQUEST_METHOD'] =="POST"){
        $email = trim($_POST['email']);
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        $password = htmlspecialchars(trim($_POST['password']));

        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows ===1){
            $user = $result->fetch_assoc();
            if(password_verify($password, $user['password'])){
                session_start();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['email'] = $user['email'];

                header("Location: home.php");
                exit();
            } else {
                $error = "Invalid email or password.";
            }
        }
        else{
            $error = "Invalid email or password.";
        }
    }

?>  

<!DOCTYPE html>
<html>
<head>
    <title>Login | Milagroso Youth Registration System </title>
    <link rel="icon" href="../../public/MYER_Logo.png" type="image/png">
    <link rel="stylesheet" href="../../CSS/Users/login.css">
</head>
<body>
    <div id="registration-form">
        <a href="../../index.php" class="back-home-btn">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            Back to Home
        </a>

        <?php if (!empty($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <h1>User Login</h1>
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
            <a href="forgot_password.php">Forgot your password?</a>
            
            <input type="submit" value="Login">
        </form>
            <label for="login">Don't have an account? <a href="register.php">Register here</a></label>
    
    </div>
</body>
</html>


