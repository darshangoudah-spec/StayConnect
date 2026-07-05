<?php
session_start();

include "config.php";

if(!isset($_SESSION['email'])){
    header("Location: login.html");
    exit();
}

$email = $_SESSION['email'];
$role = strtolower(trim($_SESSION['role'] ?? 'customer'));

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

/* FETCH BOOKINGS USING PREPARED STATEMENT */
$stmt = mysqli_prepare($conn, "SELECT bookings.*, properties.title, properties.location, properties.image, properties.rent FROM bookings JOIN properties ON bookings.property_id = properties.id WHERE bookings.customer_email = ? ORDER BY bookings.id DESC");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Booking History</title>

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
    <?php if($role !== 'customer'): ?>
        <a href="<?php echo $dashboard_link; ?>" class="login-btn">Dashboard</a>
    <?php endif; ?>
    <a href="logout.php" class="logout-btn">Logout</a>
</div>

</div>

<!-- MAIN -->
<div class="main">

<a href="<?php echo $dashboard_link; ?>" class="btn-back">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
    Back to Dashboard
</a>

<h1 class="title">

<span class="premium-icon-wrapper" style="color: #60a5fa; --primary: #60a5fa;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg></span>
Booking History
</h1>

<div class="booking-grid">

<?php while($row=mysqli_fetch_assoc($query)){ ?>

<div class="box booking-card">

<?php
$main_img = trim($row['image']);
$src = "uploads/" . $main_img;
if(!file_exists($src) && file_exists("uploads/images/" . $main_img)) {
    $src = "uploads/images/" . $main_img;
}
?>
<img
src="<?php echo htmlspecialchars($src); ?>">

<h2>
<?php echo htmlspecialchars($row['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</h2>

<p>
📍 <?php echo htmlspecialchars($row['location'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</p>

<div class="rent">
₹ <?php echo htmlspecialchars($row['rent'] ?? '', ENT_QUOTES, 'UTF-8'); ?>/month
</div>

<p style="margin-top:15px;">
<?php echo htmlspecialchars($row['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</p>

<!-- STATUS -->
<div class="status">

<?php

if($row['status']=="Pending"){

echo "<span class='pending'>
Pending ⏳
</span>";

}

elseif($row['status']=="Approved"){

echo "<span class='approved'>
Approved ✅
</span>";

}

else{

echo "<span class='rejected'>
Rejected ❌
</span>";

}

?>

</div>

<!-- DATE -->
<div class="date">

📅
<?php echo htmlspecialchars($row['booking_date'] ?? '', ENT_QUOTES, 'UTF-8'); ?>

</div>

</div>

<?php } ?>

</div>

</div>

<!-- FOOTER -->
<div class="footer">

<div class="footer-bottom">
© 2026 StayConnect
</div>

<!-- Firebase SDK & FCM Client Integration -->
<script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js"></script>
<script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-messaging.js"></script>
<script src="fcm_setup.js"></script>

</body>
</html>
