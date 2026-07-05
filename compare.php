<?php
session_start();
include "config.php";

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

/* CHECK IDS */
$ids_str = $_GET['ids'] ?? '';
$ids = [];
if (!empty($ids_str)) {
    $ids_str = trim($ids_str, ',');
    if ($ids_str !== '') {
        $parts = explode(",", $ids_str);
        foreach ($parts as $part) {
            $val = intval(trim($part));
            if ($val > 0) {
                $ids[] = $val;
            }
        }
    }
} else {
    // Backwards compatibility fallback to id1 and id2
    $id1 = intval($_GET['id1'] ?? 0);
    $id2 = intval($_GET['id2'] ?? 0);
    if ($id1 > 0) $ids[] = $id1;
    if ($id2 > 0) $ids[] = $id2;
}

$ids = array_unique($ids);

if (count($ids) < 2) {
    echo "
    <script>
        alert('Please select at least 2 properties to compare ⚖️');
        window.location = 'view_properties.php';
    </script>
    ";
    exit();
}

$properties = [];
foreach ($ids as $id) {
    $stmt = mysqli_prepare($conn, "SELECT p.*, u.username AS owner_name FROM properties p LEFT JOIN users u ON p.owner_email = u.email WHERE p.id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $properties[] = $row;
    }
}

if (count($properties) < 2) {
    echo "
    <script>
        alert('Properties not found.');
        window.location = 'view_properties.php';
    </script>
    ";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Compare Properties</title>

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

<h1 class="title">
⚖️ Property Comparison
</h1>

<div class="compare-box table-container">

<table>

<tr>

<th>Feature</th>

<?php foreach ($properties as $p): ?>
<th>
    <?php echo htmlspecialchars($p['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</th>
<?php endforeach; ?>

</tr>

<!-- IMAGE -->
<tr>

<td>
    Image
</td>

<?php foreach ($properties as $p): ?>
<td>
    <?php
    $img = trim($p['image']);
    $src = "uploads/" . $img;
    if(!file_exists($src) && file_exists("uploads/images/" . $img)) {
        $src = "uploads/images/" . $img;
    }
    ?>
    <img src="<?php echo htmlspecialchars($src); ?>" class="compare-img">
</td>
<?php endforeach; ?>

</tr>

<!-- LOCATION -->
<tr>

<td>
    Location
</td>

<?php foreach ($properties as $p): ?>
<td>
    <?php echo htmlspecialchars($p['location'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</td>
<?php endforeach; ?>

</tr>

<!-- OWNER -->
<tr>

<td>
    Owner
</td>

<?php foreach ($properties as $p): ?>
<td>
    👤 <?php echo htmlspecialchars($p['owner_name'] ?? 'StayConnect Owner', ENT_QUOTES, 'UTF-8'); ?>
</td>
<?php endforeach; ?>

</tr>

<!-- RENT -->
<tr>

<td>
    Monthly Rent
</td>

<?php foreach ($properties as $p): ?>
<td>
    ₹ <?php echo htmlspecialchars($p['rent'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</td>
<?php endforeach; ?>

</tr>

<!-- STATUS -->
<tr>

<td>
    Status
</td>

<?php foreach ($properties as $p): ?>
<td>
    <?php
    if($p['status']=="Available"){
        echo "<span class='available'>Available ✅</span>";
    } elseif($p['status']=="Booked"){
        echo "<span class='booked'>Booked 📅</span>";
    } else {
        echo "<span class='sold'>Sold Out ❌</span>";
    }
    ?>
</td>
<?php endforeach; ?>

</tr>

<!-- LANDMARKS -->
<tr>

<td>
    Landmarks
</td>

<?php foreach ($properties as $p): ?>
<td>
    <?php echo htmlspecialchars($p['near_places'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</td>
<?php endforeach; ?>

</tr>

<!-- DESCRIPTION -->
<tr>

<td>
    Description
</td>

<?php foreach ($properties as $p): ?>
<td>
    <?php echo htmlspecialchars($p['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</td>
<?php endforeach; ?>

</tr>

<!-- VIEWS -->
<tr>

<td>
    Views
</td>

<?php foreach ($properties as $p): ?>
<td>
    👀 <?php echo htmlspecialchars($p['views'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</td>
<?php endforeach; ?>

</tr>

<!-- ACTION -->
<tr>

<td>
    Action
</td>

<?php foreach ($properties as $p): ?>
<td>
    <a href="property_details.php?id=<?php echo $p['id']; ?>" class="btn-action details" style="display: inline-flex; padding: 10px 20px; font-size: 14px; text-decoration: none; border-radius: 10px; font-weight: 700; width: 100%; box-sizing: border-box; justify-content: center; height: auto;">
        View Details
    </a>
</td>
<?php endforeach; ?>

</tr>

</table>

</div>

<!-- BACK BUTTON -->
<div style="display: flex; justify-content: center; margin-top: 35px;">
    <a href="view_properties.php" class="btn-back">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
        Go Back
    </a>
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