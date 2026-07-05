<?php
session_start();
include "config.php";

$msg = "";
$role = strtolower(trim($_SESSION['role'] ?? 'guest'));

$home_link = 'index.php';
$about_link = 'about.php';
$dashboard_link = 'index.php';

if ($role === 'owner') {
    $home_link = 'owner_dashboard.php';
    $about_link = 'owner_about.php';
    $dashboard_link = 'owner_dashboard.php';
} elseif ($role === 'customer') {
    $home_link = 'customer_dashboard.php';
    $about_link = 'customer_about.php';
    $dashboard_link = 'customer_dashboard.php';
} elseif ($role === 'admin') {
    $home_link = 'admin.php';
    $dashboard_link = 'admin.php';
}

if(isset($_POST['send'])){
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        die("CSRF verification failed! Security violation block. ❌");
    }

    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';

    /* INSERT CONTACT MESSAGE USING PREPARED STATEMENT */
    $insert_stmt = mysqli_prepare($conn, "INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($insert_stmt, "ssss", $name, $email, $subject, $message);

    if(mysqli_stmt_execute($insert_stmt)){
        $msg = "Message Sent Successfully ✅";
    }else{
        $msg = "Failed ❌";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Contact - StayConnect</title>

<link rel="stylesheet" href="style.css?v=12">
<script src="theme.js?v=12"></script>

</head>

<body>

<!-- NAVBAR -->
<div class="navbar">

<div class="logo">
StayConnect
</div>

<div class="nav-links" style="display: flex; align-items: center; gap: 15px;">
    <a href="<?php echo $home_link; ?>" class="login-btn">Home</a>
    <a href="<?php echo $about_link; ?>" class="login-btn">About</a>
    <?php if($role !== 'owner' && $role !== 'admin'): ?>
        <a href="view_properties.php" class="register-btn">Explore</a>
        <a href="favorites.php" class="btn-primary">Favorites</a>
    <?php endif; ?>
    <a href="contact.php" class="login-btn">Contact</a>
    <?php if($role !== 'guest' && $role !== 'customer'): ?>
        <a href="<?php echo $dashboard_link; ?>" class="login-btn">Dashboard</a>
    <?php endif; ?>
    <?php if($role !== 'guest'): ?>
        <a href="logout.php" class="logout-btn">Logout</a>
    <?php else: ?>
        <a href="login.html" class="login-btn">Login</a>
    <?php endif; ?>

    <!-- THEME TOGGLE -->
    <button class="theme-toggle-btn" id="themeToggle" onclick="toggleTheme()" title="Theme Switcher">
        <svg id="sunIcon" style="display:none; width: 18px; height: 18px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
        <svg id="moonIcon" style="display:none; width: 18px; height: 18px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
    </button>
</div>

</div>

<!-- MAIN -->
<div class="main">

<div class="box contact-box auth-box">

    <!-- BACK BUTTON -->
    <a href="index.php" onclick="if(document.referrer) { event.preventDefault(); history.back(); }" class="btn-back" style="margin-bottom: 25px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
        Go Back
    </a>

    <h2 style="display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 20px;">
<span class="premium-icon-wrapper" style="color: #60a5fa; --primary: #60a5fa; width: 36px; height: 36px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 18px; height: 18px;"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg></span>
Contact Us
</h2>

<form method="POST">
<!-- CSRF Token -->
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

<input
type="text"
name="name"
placeholder="Your Name"
required>

<input
type="email"
name="email"
placeholder="Your Email"
required>

<input
type="text"
name="subject"
placeholder="Subject"
required>

<textarea
name="message"
placeholder="Your Message"
required>
</textarea>

<button
type="submit"
name="send">

Send Message

</button>

</form>

<div class="msg">
<?php echo $msg; ?>
</div>

<div class="contact-info">

<p>📍 Gudageri, Karnataka</p>

<p>📞 6360297583</p>

<p>📧 stayconnect@gmail.com</p>

</div>

</div>

</div>

<!-- FOOTER -->
<div class="footer">

<div class="footer-container">

<div class="footer-col">
<h2>StayConnect</h2>
<p>Find homes, PGs, and hostels easily.</p>
</div>

<div class="footer-col">
<h3>Quick Links</h3>
<p><a href="<?php echo $home_link; ?>">Home</a></p>
<p><a href="<?php echo $about_link; ?>">About</a></p>
<p><a href="view_properties.php">Explore</a></p>
<p><a href="contact.php">Contact</a></p>
</div>

<div class="footer-col">
<h3>Services</h3>
<p>Property Upload</p>
<p>Booking System</p>
<p>Favorites</p>
</div>

<div class="footer-col">
<h3>Contact</h3>
<p>📍 Gudageri, Karnataka</p>
<p>📞 6360297583</p>
<p>📧 stayconnect@gmail.com</p>
</div>

</div>

<div class="footer-bottom">
© 2026 StayConnect | All Rights Reserved
</div>

</div>

</body>
</html>