<?php
session_start();

include "config.php";

if(isset($_POST['reset'])){

$password = $_POST['password'];

$email = $_SESSION['reset_email'];

$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email = ?");
mysqli_stmt_bind_param($stmt, "ss", $hashed_password, $email);
mysqli_stmt_execute($stmt);

echo "
<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Password Reset Successful - StayConnect</title>
    <link rel='stylesheet' href='style.css?v=12'>
    <script src="theme.js?v=12"></script>
</head>
<body class='auth-page'>
    <div class='box' style='text-align: center; max-width: 420px; width: 100%; margin: auto;'>
        <div class='logo-title' style='margin-bottom: 20px;'>
            <h2 style='color: #ffd700; background: linear-gradient(135deg, #ffd700 0%, #ff7e5f 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; display: inline-block;'>StayConnect</h2>
            <h3 style='color: var(--text-main); margin-top: 10px; font-weight: 700; font-size: 22px;'>Reset Successful</h3>
        </div>

        <div style='background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.15); padding: 20px; border-radius: 16px; margin: 25px 0;'>
            <p style='color: var(--text-muted); font-size: 14.5px; line-height: 1.6; margin: 0;'>
                Your account password has been reset successfully. You can now use your new password to log in.
            </p>
        </div>

        <a href='login.html' class='btn-primary' style='display: flex; align-items: center; justify-content: center; width: 100%; padding: 14px; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 15px; color: white; background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%); transition: all 0.3s ease; box-shadow: 0 4px 15px var(--primary-glow);'>
            Login Now
        </a>
    </div>
</body>
</html>
";

}
?>