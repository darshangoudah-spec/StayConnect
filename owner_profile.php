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

if(!isset($_GET['email'])){
    header("Location: index.php");
    exit();
}

$email = $_GET['email'] ?? '';

/* FETCH USER WITH PREPARED STATEMENT */
$query_stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
mysqli_stmt_bind_param($query_stmt, "s", $email);
mysqli_stmt_execute($query_stmt);
$query_res = mysqli_stmt_get_result($query_stmt);

if(!$query_res || mysqli_num_rows($query_res) == 0){
    header("Location: index.php");
    exit();
}

$data = mysqli_fetch_assoc($query_res);

/* TOTAL PROPERTIES WITH PREPARED STATEMENT */
$total_stmt = mysqli_prepare($conn, "SELECT * FROM properties WHERE owner_email = ?");
mysqli_stmt_bind_param($total_stmt, "s", $email);
mysqli_stmt_execute($total_stmt);
$total_res = mysqli_stmt_get_result($total_stmt);
$total_properties = mysqli_num_rows($total_res);

/* OWNER PROPERTIES WITH PREPARED STATEMENT */
$properties_stmt = mysqli_prepare($conn, "SELECT * FROM properties WHERE owner_email = ? ORDER BY id DESC");
mysqli_stmt_bind_param($properties_stmt, "s", $email);
mysqli_stmt_execute($properties_stmt);
$properties = mysqli_stmt_get_result($properties_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($data['username']); ?>'s Profile - StayConnect</title>
    <link rel="stylesheet" href="style.css?v=12">
    <script src="theme.js?v=12"></script>
</head>
<body>

    <!-- NAVBAR -->
    <div class="navbar">
        <a href="<?php echo $home_link; ?>" class="logo">
            StayConnect
        </a>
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
                <a href="register.html" class="register-btn">Register</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- MAIN -->
    <div class="main">
        <div class="box owner-profile-container">
            <!-- BACK BUTTON -->
            <a href="view_properties.php" onclick="if(document.referrer) { event.preventDefault(); history.back(); }" class="btn-back">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Go Back
            </a>

            <?php if($data['profile_image'] != ""){ ?>

                <img src="uploads/profiles/<?php echo htmlspecialchars($data['profile_image']); ?>" class="profile-image" alt="Profile Image">
            <?php }else{ ?>
                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" class="profile-image" alt="Default Profile Image">
            <?php } ?>

            <h1><?php echo htmlspecialchars($data['username']); ?></h1>
            <p>📧 <?php echo htmlspecialchars($data['email']); ?></p>
            <p>📞 <?php echo htmlspecialchars($data['phone']); ?></p>

            <div class="bio">
                <?php
                if($data['bio'] != ""){
                    echo htmlspecialchars($data['bio']);
                }else{
                    echo "No bio added yet.";
                }
                ?>
            </div>

            <!-- STATS -->
            <div class="stats">
                <div class="box stat-card">
                    <h2><?php echo $total_properties; ?></h2>
                    <p>Total Properties</p>
                </div>
            </div>

            <!-- PROPERTIES SECTION -->
            <div class="section-header mt-40">
                <h2>🏠 Owner Properties</h2>
            </div>

            <div class="property-grid">
                <?php if(mysqli_num_rows($properties) > 0){ ?>
                    <?php while($row = mysqli_fetch_assoc($properties)){ ?>
                        <div class="box property-card">
                            <?php
                            $main_img = trim($row['image']);
                            $src = "uploads/" . $main_img;
                            if(!file_exists($src) && file_exists("uploads/images/" . $main_img)) {
                                $src = "uploads/images/" . $main_img;
                            }
                            ?>
                            <img src="<?php echo htmlspecialchars($src); ?>" alt="Property Image">
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            <p>📍 <?php echo htmlspecialchars($row['location']); ?></p>
                            <p style="font-size: 12.5px; color: var(--accent-gold); font-weight: 700; margin-top: 4px; margin-bottom: 12px; display: flex; align-items: center; gap: 4px;">
                                👤 Owner: <?php echo htmlspecialchars($data['username']); ?>
                            </p>
                            <p class="rent">₹ <?php echo htmlspecialchars($row['rent']); ?>/month</p>
                            
                            <div class="card-actions">
                                <a href="property_details.php?id=<?php echo $row['id']; ?>" class="btn-action details">
                                    View Details
                                </a>
                            </div>
                        </div>
                    <?php } ?>
                <?php }else{ ?>
                    <p class="no-records">No properties listed by this owner yet.</p>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        <div class="footer-container">
            <div class="footer-col">
                <h2>StayConnect</h2>
                <p>Discover premium homes, PGs, and hostels. Experience an intuitive booking interface, secure payments, and modern student housing systems.</p>
            </div>
            
            <div class="footer-col">
                <h3>Quick Links</h3>
                <p><a href="<?php echo $home_link; ?>">Home</a></p>
                <p><a href="<?php echo $about_link; ?>">About</a></p>
                <p><a href="view_properties.php">Explore</a></p>
                <p><a href="contact.php">Contact</a></p>
            </div>
            
            <div class="footer-col">
                <h3>Our Services</h3>
                <p>Premium Listing Verification</p>
                <p>Secure Booking Escrows</p>
                <p>Real-Time Landlord Chats</p>
                <p>Interactive Map Navigations</p>
            </div>
            
            <div class="footer-col">
                <h3>Contact Info</h3>
                <p>📍 Gudageri, Karnataka, India</p>
                <p>📞 +91 6360297583</p>
                <p>📧 stayconnect@gmail.com</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            © 2026 StayConnect | Designed to Excellence | All Rights Reserved
        </div>
    </div>

</body>
</html>