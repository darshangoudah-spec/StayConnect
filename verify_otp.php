<?php
session_start();

include "config.php";

/* USER OTP */
$entered_otp = $_POST['otp'];

/* CHECK OTP */
if($entered_otp == $_SESSION['otp']){

$username = $_SESSION['username'];

$email = $_SESSION['email'];

$phone = $_SESSION['phone'];

$password = $_SESSION['password'];

$role = $_SESSION['role'];

/* INSERT USER USING PREPARED STATEMENT */
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "INSERT INTO users (username, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "sssss", $username, $email, $phone, $hashed_password, $role);
mysqli_stmt_execute($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Successful - StayConnect</title>
    <link rel="stylesheet" href="style.css?v=12">
    <script src="theme.js?v=12"></script>
</head>
<body>

    <!-- NAVBAR -->
    <div class="navbar">
        <a href="index.php" class="logo">
            StayConnect
        </a>
        <div class="nav-links">
            <a href="index.php" class="login-btn">Home</a>
            <a href="about.php" class="btn-primary">About</a>
            <a href="view_properties.php" class="register-btn">Explore</a>
            <a href="favorites.php" class="btn-primary">Favorites</a>
            <a href="contact.php" class="login-btn">Contact</a>
            <a href="login.html" class="login-btn">Login</a>
            <a href="register.html" class="register-btn">Register</a>
        </div>
    </div>

    <!-- MAIN -->
    <div class="main">
        <div class="box success-box">
            <div class="success-icon">✅</div>
            <h1>Registration Successful</h1>
            <p>Your StayConnect account has been verified successfully. You can now login and explore properties.</p>
            <a href="login.html" class="login-btn" style="padding: 15px 30px;">
                Login Now
            </a>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        <div class="footer-bottom">
            © 2026 StayConnect. All rights reserved.
        </div>
    </div>

</body>
</html>

<?php

}

/* INVALID OTP */
else{

echo "

<script>

alert('Invalid OTP ❌');

window.location='verify_otp.html';

</script>

";

}
?>