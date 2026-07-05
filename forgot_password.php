<?php
session_start();

include "config.php";

require_once "mail_helper.php";

if(isset($_POST['send'])){

$email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($result) > 0){

$otp = rand(100000,999999);

$update_stmt = mysqli_prepare($conn, "UPDATE users SET reset_otp = ? WHERE email = ?");
mysqli_stmt_bind_param($update_stmt, "ss", $otp, $email);
mysqli_stmt_execute($update_stmt);

$_SESSION['reset_email'] = $email;
$_SESSION['reset_otp'] = $otp;

/* MAIL */
$body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 12px; background-color: #ffffff;'>
        <div style='text-align: center; margin-bottom: 20px;'>
            <h2 style='color: #4f46e5; margin: 0;'>StayConnect</h2>
            <p style='color: #64748b; font-size: 14px;'>Your trusted housing companion</p>
        </div>
        <div style='border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 20px 0; margin-bottom: 20px;'>
            <p style='color: #334155; font-size: 16px; line-height: 1.5;'>Hello,</p>
            <p style='color: #334155; font-size: 16px; line-height: 1.5;'>We received a request to reset your password. Use the following One-Time Password (OTP) to complete the reset process:</p>
            <div style='text-align: center; margin: 30px 0;'>
                <span style='font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #10b981; background: #f0fdf4; padding: 12px 24px; border-radius: 8px; border: 1px solid #bbf7d0; display: inline-block; font-family: monospace;'>$otp</span>
            </div>
            <p style='color: #e11d48; font-size: 13px; line-height: 1.5; font-weight: 500;'>Warning: This OTP is valid for a limited time. Please do not share this code with anyone for security reasons.</p>
        </div>
        <div style='text-align: center; color: #94a3b8; font-size: 12px;'>
            <p>If you did not request a password reset, please ignore this email.</p>
            <p>© 2026 StayConnect. All rights reserved.</p>
        </div>
    </div>
";

$sent = send_stayconnect_email($email, 'StayConnect - Password Reset OTP', $body);

if ($sent) {
    echo "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>OTP Sent - StayConnect</title>
        <link rel='stylesheet' href='style.css?v=12'>
        <script src="theme.js?v=12"></script>
    </head>
    <body class='auth-page'>
        <div class='box' style='text-align: center; max-width: 420px; width: 100%; margin: auto;'>
            <div class='logo-title' style='margin-bottom: 20px;'>
                <h2 style='color: #ffd700; background: linear-gradient(135deg, #ffd700 0%, #ff7e5f 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; display: inline-block;'>StayConnect</h2>
                <h3 style='color: var(--text-main); margin-top: 10px; font-weight: 700; font-size: 22px;'>OTP Sent Successfully</h3>
            </div>

            <div style='background: rgba(255, 255, 255, 0.03); border: 1px solid var(--border-glow); padding: 20px; border-radius: 16px; margin: 25px 0;'>
                <p style='color: var(--text-muted); font-size: 14px; margin-bottom: 10px;'>An OTP has been sent to your email:</p>
                <div style='font-size: 16px; font-weight: 700; color: #10b981; word-break: break-all;'>$email</div>
            </div>

            <p style='color: var(--text-muted); font-size: 13.5px; line-height: 1.6; margin-bottom: 25px;'>
                Please check your inbox (and spam folder) and enter the 6-digit code to verify your identity and set a new password.
            </p>

            <a href='verify_reset_otp.html' class='btn-primary' style='display: flex; align-items: center; justify-content: center; width: 100%; padding: 14px; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 15px; color: white; background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%); transition: all 0.3s ease; box-shadow: 0 4px 15px var(--primary-glow);'>
                Verify OTP
            </a>
        </div>
    </body>
    </html>
    ";
} else {
    echo "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Email Failed - StayConnect</title>
        <link rel='stylesheet' href='style.css?v=12'>
        <script src="theme.js?v=12"></script>
    </head>
    <body class='auth-page'>
        <div class='box' style='text-align: center; max-width: 420px; width: 100%; margin: auto;'>
            <div class='logo-title' style='margin-bottom: 20px;'>
                <h2 style='color: #ffd700; background: linear-gradient(135deg, #ffd700 0%, #ff7e5f 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; display: inline-block;'>StayConnect</h2>
                <h3 style='color: var(--accent-red, #f43f5e); margin-top: 10px; font-weight: 700; font-size: 22px;'>Email Delivery Failed</h3>
            </div>

            <div style='background: rgba(244, 63, 94, 0.05); border: 1px solid rgba(244, 63, 94, 0.15); padding: 20px; border-radius: 16px; margin: 25px 0;'>
                <p style='color: var(--text-muted); font-size: 14.5px; line-height: 1.6; margin: 0;'>
                    We encountered an error while sending the verification email. Please verify your internet connection or check the email configuration.
                </p>
            </div>

            <a href='forgot_password.html' class='btn-secondary' style='display: flex; align-items: center; justify-content: center; width: 100%; padding: 14px; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 15px; color: var(--text-main); background: rgba(255, 255, 255, 0.08); border: 1px solid var(--border-glow); transition: all 0.3s ease;'>
                Try Again
            </a>
        </div>
    </body>
    </html>
    ";
}

}else{

    echo "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Email Not Found - StayConnect</title>
        <link rel='stylesheet' href='style.css?v=12'>
        <script src="theme.js?v=12"></script>
    </head>
    <body class='auth-page'>
        <div class='box' style='text-align: center; max-width: 420px; width: 100%; margin: auto;'>
            <div class='logo-title' style='margin-bottom: 20px;'>
                <h2 style='color: #ffd700; background: linear-gradient(135deg, #ffd700 0%, #ff7e5f 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; display: inline-block;'>StayConnect</h2>
                <h3 style='color: var(--accent-red, #f43f5e); margin-top: 10px; font-weight: 700; font-size: 22px;'>Email Not Found</h3>
            </div>

            <div style='background: rgba(244, 63, 94, 0.05); border: 1px solid rgba(244, 63, 94, 0.15); padding: 20px; border-radius: 16px; margin: 25px 0;'>
                <p style='color: var(--text-muted); font-size: 14.5px; line-height: 1.6; margin: 0;'>
                    The email address you entered is not registered in our database. Please check for spelling mistakes and try again.
                </p>
            </div>

            <a href='forgot_password.html' class='btn-secondary' style='display: flex; align-items: center; justify-content: center; width: 100%; padding: 14px; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 15px; color: var(--text-main); background: rgba(255, 255, 255, 0.08); border: 1px solid var(--border-glow); transition: all 0.3s ease;'>
                Try Again
            </a>
        </div>
    </body>
    </html>
    ";

}

}
?>