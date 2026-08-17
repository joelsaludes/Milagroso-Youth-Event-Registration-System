<?php

require_once '../../Database/db_connection.php';
$message = '';
$error = '';

    if($_SERVER['REQUEST_METHOD'] == "POST"){
        $first_name = htmlspecialchars(trim($_POST['firstname']));
        $last_name = htmlspecialchars(trim($_POST['lastname']));
        $gender = htmlspecialchars(trim($_POST['Gender']));
        $birthday= htmlspecialchars(trim($_POST['birthday']));
        $barangay_address = htmlspecialchars(trim($_POST['barangay_address']));
        $purok = htmlspecialchars(trim($_POST['purok']));
        $civil_status = htmlspecialchars(trim($_POST['civil_status']));
        $youth_classification = htmlspecialchars(trim($_POST['youth_classification']));
        $sk_voter = htmlspecialchars(trim($_POST['sk_voter']));
        $contact_number = htmlspecialchars(trim($_POST['contact_number']));
        $email = htmlspecialchars(trim($_POST['email']));
        $password = htmlspecialchars(trim($_POST['password']));
        $confirm_password = htmlspecialchars(trim($_POST['confirm_password']));
        $terms = isset($_POST['terms']) ? 1 : 0; 

        if($password !== $confirm_password){
            $error = "Password does not match!";
        }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        }
        elseif (!preg_match('/^09\d{9}$/', $contact_number)) {
            $error = "Contact number must start with '09' and be exactly 11 digits.";
        }
        elseif (!$terms) {
            $error = "You must agree to the Terms and Conditions.";
        }
        else {
           
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            $sql = "INSERT INTO users (first_name, last_name, gender, birthday, barangay_address, purok, civil_status, youth_classification, sk_voter, contact_number, email, password, terms_agreed) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssssssssi", $first_name, $last_name, $gender, $birthday, $barangay_address, $purok, $civil_status, $youth_classification, $sk_voter, $contact_number, $email, $hashed_password, $terms);
            
        try {

            if($stmt->execute()){
                $registration_success = true;
                $message = "Registration successful! You can now log in.";}

        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $error = "This account or email has already been saved.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
        $stmt->close();
        }
    }
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register | Milagroso Youth Registration System </title>
    <link rel="icon" href="../../public/MYER_Logo.png" type="image/png">
    <link rel="stylesheet" href="../../CSS/Users/register.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

        <?php if (!empty($message)): ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <h1>User Registration</h1>
            <label for="firstname">First Name:</label>
            <input type="text" id="firstname" name="firstname" required>
            <label for="lastname">Last Name:</label>
            <input type="text" id="lastname" name="lastname" required>

            <label for="Gender">Gender:</label>
            <select id="Gender" name="Gender" required>
                <option value="">Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
            
            <label for="birthday">Date of Birth:</label>
            <input type="date" id="birthday" name="birthday" required>
            <label for="barangay_address">Barangay Address:</label>
            <input type="text" id="barangay_address" name="barangay_address" required>

            <label for="purok">Purok:</label>
            <select id="purok" name="purok" required>
                <option value="">Select Purok</option>
                <option value="Purok 1">Purok 1</option>
                <option value="Purok 2">Purok 2</option>
                <option value="Purok 3">Purok 3</option>
                <option value="Purok 4">Purok 4</option>
                <option value="Purok 5">Purok 5</option>
            </select>

            <label for="civil_status">Civil Status:</label>
            <select id="civil_status" name="civil_status" required>
                <option value="">Select Civil Status</option>
                <option value="Single">Single</option>
                <option value="Married">Married</option>
                <option value="Widowed">Widowed</option>
                <option value="Separated">Separated</option>
            </select>
            
            <label for="youth_classification">Youth Classification:</label>
            <select id="youth_classification" name="youth_classification" required>
                <option value="">Select Youth Classification</option>
                <option value="In-School Youth">In-School Youth</option>
                <option value="Out-of-School Youth">Out-of-School Youth</option>
                <option value="Working Student">Working Student</option>
                <option value="Employed Youth">Employed Youth</option>
            </select>
            
            <label for="sk_voter">Registered SK Voter:</label>
            <select id="sk_voter" name="sk_voter" required>
                <option value="">Select Option</option>
                <option value="Yes">Yes</option>
                <option value="No">No</option>
            </select>


            <label for="contact_number">Contact Number:</label>
            <input type="number" id="contact_number" name="contact_number" required>
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required>
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
            <label for="confirm_password">Confirm Password:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>

            <div class="terms-container">
                <input type="checkbox" id="terms" name="terms" required>
                <label for="terms">I agree to the <a href="../../terms.php" target="_self">Terms and Conditions.</a></label>
            </div>

            <input type="submit" value="Register">
        </form>
            <label for="login">Already have an account? <a href="login.php">Login here</a></label>
    
    </div>
        <script>
            <?php if ($registration_success): ?>
                Swal.fire({
                    title: "Registration Successful!",
                    text: "Your account has been created successfully. You can now login using your registered email and password.",
                    icon: "success",
                    backdrop: `rgba(0,0,0,0.6)`,
                    allowOutsideClick: false,
                    confirmButtonText: "OK"
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '../../index.php';
                    }
                });
            <?php endif; ?>
        </script>
</body>
</html>


