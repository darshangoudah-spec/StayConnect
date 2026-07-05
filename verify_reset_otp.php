<?php
session_start();

if(isset($_POST['verify'])){

$user_otp = $_POST['otp'];

if($user_otp == $_SESSION['reset_otp']){

header("Location: reset_password.html");

}else{

    echo "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Invalid OTP - StayConnect</title>
        <link rel='stylesheet' href='style.css?v=12'>
        <script src="theme.js?v=12"></script>
    </head>
    <body class='auth-page'>
        <div class='box' style='text-align: center; max-width: 420px; width: 100%; margin: auto;'>
            <div class='logo-title' style='margin-bottom: 20px;'>
                <h2 style='color: #ffd700; background: linear-gradient(135deg, #ffd700 0%, #ff7e5f 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; display: inline-block;'>StayConnect</h2>
                <h3 style='color: var(--accent-red, #f43f5e); margin-top: 10px; font-weight: 700; font-size: 22px;'>Invalid OTP</h3>
            </div>

            <div style='background: rgba(244, 63, 94, 0.05); border: 1px solid rgba(244, 63, 94, 0.15); padding: 20px; border-radius: 16px; margin: 25px 0;'>
                <p style='color: var(--text-muted); font-size: 14.5px; line-height: 1.6; margin: 0;'>
                    The verification code you entered is invalid or has expired. Please check and try again.
                </p>
            </div>

            <a href='verify_reset_otp.html' class='btn-secondary' style='display: flex; align-items: center; justify-content: center; width: 100%; padding: 14px; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 15px; color: var(--text-main); background: rgba(255, 255, 255, 0.08); border: 1px solid var(--border-glow); transition: all 0.3s ease;'>
                Try Again
            </a>
        </div>
    </body>
    </html>
    ";

}

}
?>