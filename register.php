<?php
session_start();

include "config.php";

require_once "mail_helper.php";

/* FORM DATA */
$username = $_POST['username'];
$email = $_POST['email'];
$phone = $_POST['phone'];
$password = $_POST['password'];
$role = $_POST['role'];

/* VALIDATE USERNAME */
if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $username)) {
    header("Location: register.html?error=invalid_username");
    exit();
}

/* VALIDATE PASSWORD */
$pass_len = strlen($password);
if ($pass_len < 8 || $pass_len >= 12 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
    header("Location: register.html?error=invalid_password");
    exit();
}

/* CHECK EMAIL USING PREPARED STATEMENT */
$check_stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
mysqli_stmt_bind_param($check_stmt, "s", $email);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if(mysqli_num_rows($check_result) > 0){
    header("Location: register.html?error=email_registered");
    exit();
}

/* OTP */
$otp = rand(100000,999999);

/* SESSION */
$_SESSION['username']=$username;
$_SESSION['email']=$email;
$_SESSION['phone']=$phone;
$_SESSION['password']=$password;
$_SESSION['role']=$role;
$_SESSION['otp']=$otp;

/* MAIL */
$body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 12px; background-color: #ffffff;'>
        <div style='text-align: center; margin-bottom: 20px;'>
            <h2 style='color: #4f46e5; margin: 0;'>StayConnect</h2>
            <p style='color: #64748b; font-size: 14px;'>Your premium housing companion</p>
        </div>
        <div style='border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 20px 0; margin-bottom: 20px;'>
            <p style='color: #334155; font-size: 16px; line-height: 1.5;'>Hello " . htmlspecialchars($username) . ",</p>
            <p style='color: #334155; font-size: 16px; line-height: 1.5;'>Thank you for creating an account with StayConnect. Please use the following One-Time Password (OTP) to verify your registration and activate your account:</p>
            <div style='text-align: center; margin: 30px 0;'>
                <span style='font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #4f46e5; background: #e0e7ff; padding: 12px 24px; border-radius: 8px; border: 1px solid #c7d2fe; display: inline-block; font-family: monospace;'>$otp</span>
            </div>
            <p style='color: #64748b; font-size: 13px; line-height: 1.5;'>This OTP is valid for a limited time. Please do not share this code with anyone for security reasons.</p>
        </div>
        <div style='text-align: center; color: #94a3b8; font-size: 12px;'>
            <p>If you did not request this verification, you can safely ignore this email.</p>
            <p>© 2026 StayConnect. All rights reserved.</p>
        </div>
    </div>
";

$sent = send_stayconnect_email($email, 'StayConnect - Registration OTP Verification', $body);

if ($sent) {
    /* DYNAMIC REDIRECT USING RELATIVE PATH */
    header("Location: verify_otp.html");
    exit();
} else {
    /* REDIRECT BACK WITH ERROR */
    header("Location: register.html?error=mail_failed");
    exit();
}
?>