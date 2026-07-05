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

$stmt = mysqli_prepare($conn, "SELECT properties.*, users.username AS owner_name FROM favorites JOIN properties ON favorites.property_id = properties.id LEFT JOIN users ON properties.owner_email = users.email WHERE favorites.user_email = ? ORDER BY favorites.id DESC");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Favorites</title>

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

    <!-- THEME TOGGLE -->
    <button class="theme-toggle-btn" id="themeToggle" onclick="toggleTheme()" title="Theme Switcher">
        <svg id="sunIcon" style="display:none; width: 18px; height: 18px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
        <svg id="moonIcon" style="display:none; width: 18px; height: 18px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
    </button>
</div>

</div>

<!-- MAIN -->
<div class="main">

<a href="<?php echo $dashboard_link; ?>" class="btn-back">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
    Back to Dashboard
</a>

<h1 class="title">

<span class="premium-icon-wrapper" style="color: #f87171; --primary: #f87171;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg></span>
Favorite Properties
</h1>

<div class="property-grid">

<?php while($row=mysqli_fetch_assoc($query)){ ?>

<div class="box property-card">

<?php
$main_img = trim($row['image']);
$src = "uploads/" . $main_img;
if(!file_exists($src) && file_exists("uploads/images/" . $main_img)) {
    $src = "uploads/images/" . $main_img;
}
?>
<img
src="<?php echo htmlspecialchars($src); ?>">

<h3>
<?php echo htmlspecialchars($row['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</h3>

<p style="margin-bottom: 4px;">
📍 <?php echo htmlspecialchars($row['location'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</p>
<p style="font-size: 12.5px; color: var(--accent-gold); font-weight: 700; margin-top: 0; margin-bottom: 12px; display: flex; align-items: center; gap: 4px;">
👤 Owner: <?php echo htmlspecialchars($row['owner_name'] ?? 'StayConnect Owner', ENT_QUOTES, 'UTF-8'); ?>
</p>

<p>
<?php echo htmlspecialchars($row['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</p>

<div class="rent">
₹ <?php echo htmlspecialchars($row['rent'] ?? '', ENT_QUOTES, 'UTF-8'); ?>/month
</div>

<a href="remove_favorite.php?id=<?php echo $row['id']; ?>" class="btn-secondary" style="margin-top: 15px; width: 100%; border-color: var(--accent-red); color: var(--accent-red); background: rgba(244, 63, 94, 0.05); font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 16px; height: 16px;"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
    Remove from Favorites
</a>

</div>

<?php } ?>

</div>

</div>

<!-- FOOTER -->
<div class="footer">

<div class="footer-bottom">
© 2026 StayConnect
</div>

</div>

</body>
</html>