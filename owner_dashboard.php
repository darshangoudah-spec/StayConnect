<?php
session_start();

if(!isset($_SESSION['username'])){
    header("Location: login.html");
    exit();
}

$role = strtolower(trim($_SESSION['role'] ?? ''));
if($role !== 'owner') {
    header("Location: dashboard.php");
    exit();
}
$username = $_SESSION['username'];
$email = $_SESSION['email'] ?? '';

// Fetch profile image from database
include "config.php";

// POST appeal handler for dispute justifications
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_appeal'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = "Invalid security token. Please try again.";
        header("Location: owner_dashboard.php");
        exit();
    }
    
    $report_id = intval($_POST['report_id'] ?? 0);
    $justification = trim($_POST['justification'] ?? '');
    
    if ($report_id > 0 && !empty($justification)) {
        // Enforce boundary checks: ensure report property matches owner_email to prevent unauthorized modifications
        $verify_stmt = mysqli_prepare($conn, "
            SELECT r.id 
            FROM reports r
            JOIN properties p ON r.property_id = p.id
            WHERE r.id = ? AND p.owner_email = ?
        ");
        mysqli_stmt_bind_param($verify_stmt, "is", $report_id, $email);
        mysqli_stmt_execute($verify_stmt);
        mysqli_stmt_store_result($verify_stmt);
        
        if (mysqli_stmt_num_rows($verify_stmt) > 0) {
            mysqli_stmt_close($verify_stmt);
            
            $update_stmt = mysqli_prepare($conn, "UPDATE reports SET owner_justification = ? WHERE id = ?");
            mysqli_stmt_bind_param($update_stmt, "si", $justification, $report_id);
            if (mysqli_stmt_execute($update_stmt)) {
                $_SESSION['success_message'] = "Justification successfully submitted to the administrator.";
            } else {
                $_SESSION['error_message'] = "Failed to submit justification. Please try again.";
            }
            mysqli_stmt_close($update_stmt);
        } else {
            mysqli_stmt_close($verify_stmt);
            $_SESSION['error_message'] = "Unauthorized report modification access.";
        }
    } else {
        $_SESSION['error_message'] = "Please provide a valid justification text.";
    }
    
    header("Location: owner_dashboard.php");
    exit();
}
$user_query = mysqli_query($conn, "SELECT profile_image FROM users WHERE email='$email'");
$profile_image = '';
if($user_query && mysqli_num_rows($user_query) > 0) {
    $user_data = mysqli_fetch_assoc($user_query);
    $profile_image = $user_data['profile_image'] ?? '';
}
$user_initial = strtoupper(substr($username, 0, 1));

// Fetch pending bookings for owners
$pending_count = 0;
$pending_bookings = [];
if($role === 'owner') {
    $pending_query = mysqli_query($conn, "
        SELECT bookings.*, properties.title AS property_title, properties.image AS property_image, properties.rent AS property_rent
        FROM bookings
        JOIN properties ON bookings.property_id = properties.id
        WHERE properties.owner_email = '$email' AND bookings.status = 'Pending'
        ORDER BY bookings.id DESC
    ");
    if($pending_query) {
        $pending_count = mysqli_num_rows($pending_query);
        while($row = mysqli_fetch_assoc($pending_query)) {
            $pending_bookings[] = $row;
        }
    }

    // Fetch reports on owner's properties
    $reports_query = mysqli_query($conn, "
        SELECT reports.*, properties.title AS property_title, properties.image AS property_image 
        FROM reports 
        JOIN properties ON reports.property_id = properties.id 
        WHERE properties.owner_email = '$email' 
        ORDER BY reports.id DESC
    ");
    $owner_reports = [];
    $reports_count = 0;
    if($reports_query) {
        $reports_count = mysqli_num_rows($reports_query);
        while($row = mysqli_fetch_assoc($reports_query)) {
            $owner_reports[] = $row;
        }
    }

    // Fetch reviews on owner's properties
    $reviews_query = mysqli_query($conn, "
        SELECT reviews.*, properties.title AS property_title, properties.image AS property_image 
        FROM reviews 
        JOIN properties ON reviews.property_id = properties.id 
        WHERE properties.owner_email = '$email' 
        ORDER BY reviews.id DESC
    ");
    $owner_reviews = [];
    $reviews_count = 0;
    if($reviews_query) {
        $reviews_count = mysqli_num_rows($reviews_query);
        while($row = mysqli_fetch_assoc($reviews_query)) {
            $owner_reviews[] = $row;
        }
    }

    // Fetch total rent of host's properties for projections
    $total_owner_rent = 0;
    $rent_query = mysqli_query($conn, "SELECT SUM(rent) AS total_rent FROM properties WHERE owner_email='$email' AND status='Booked'");
    if($rent_query) {
        $rent_row = mysqli_fetch_assoc($rent_query);
        $total_owner_rent = (int)($rent_row['total_rent'] ?? 0);
    }
    
    // Fallback to potential total rent if none are booked
    if ($total_owner_rent === 0) {
        $potential_rent_query = mysqli_query($conn, "SELECT SUM(rent) AS total_rent FROM properties WHERE owner_email='$email'");
        if($potential_rent_query) {
            $potential_rent_row = mysqli_fetch_assoc($potential_rent_query);
            $total_owner_rent = (int)($potential_rent_row['total_rent'] ?? 0);
        }
    }
    
    // Baseline fallback if they have no properties listed
    if ($total_owner_rent === 0) {
        $total_owner_rent = 12000;
    }
    
    // Generate occupancy based revenue growth projections
    $m1 = round($total_owner_rent * 0.6);
    $m2 = round($total_owner_rent * 0.75);
    $m3 = round($total_owner_rent * 0.9);
    $m4 = round($total_owner_rent * 1.0);
    $m5 = round($total_owner_rent * 1.05);
    $m6 = round($total_owner_rent * 1.15);
    $projection_values = [$m1, $m2, $m3, $m4, $m5, $m6];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - StayConnect</title>
    
    <link rel="stylesheet" href="style.css?v=12">
    <script src="theme.js?v=12"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* HERO BANNER IMAGE SLIDER */
        .hero-slider {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
        }
        .hero-slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: opacity 1.2s ease-in-out, transform 8s ease-out;
            z-index: 0;
        }
        .hero-slide.active {
            opacity: 1;
            transform: scale(1.05); /* Smooth Ken Burns zoom effect */
        }
        .hero-slider-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 30px;
            background: linear-gradient(to top, rgba(11,15,25,0.95) 0%, rgba(11,15,25,0.4) 60%, rgba(11,15,25,0) 100%);
            z-index: 1;
        }
        .slider-dots {
            position: absolute;
            right: 30px;
            bottom: 30px;
            display: flex;
            gap: 8px;
            z-index: 10;
        }
        .slider-dots .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .slider-dots .dot.active {
            background: #ffffff;
            box-shadow: 0 0 10px #ffffff;
            width: 24px; /* Pill-shaped active state */
            border-radius: 4px;
        }

        .dashboard-hero-banner {
            width: 100%;
            height: 280px;
            object-fit: cover;
            border-radius: 24px;
            margin-bottom: 40px;
            border: 1px solid var(--border-glow);
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.45);
        }
        .dashboard-split-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 25px;
            margin-bottom: 45px;
            margin-top: 30px;
        }
        .dashboard-split-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-bottom: 1px solid var(--border-glow);
        }
        .dashboard-category-card {
            display: flex;
            flex-direction: row;
            height: 220px;
            overflow: hidden;
            padding: 0 !important;
        }
        .dashboard-category-image {
            width: 45%;
            height: 100%;
            object-fit: cover;
            border-right: 1px solid var(--border-glow);
        }
        .dashboard-category-content {
            padding: 25px;
            width: 55%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        @media (max-width: 992px) {
            .dashboard-split-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            .dashboard-category-card {
                flex-direction: column;
                height: auto;
            }
            .dashboard-category-image {
                width: 100%;
                height: 180px;
                border-right: none;
                border-bottom: 1px solid var(--border-glow);
            }
            .dashboard-category-content {
                width: 100%;
                padding: 20px;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <div class="navbar">
        <div class="logo" style="display: flex; align-items: center; gap: 8px;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 22px; height: 22px; color: var(--accent-gold); flex-shrink: 0;"><path d="M2 4l3 12h14l3-12-6 7-4-7-4 7-6-7z"></path><path d="M3 20h18"></path></svg>
            StayConnect
        </div>
        <div class="nav-links" style="display: flex; align-items: center; gap: 15px;">
            <a href="owner_dashboard.php" class="login-btn">Home</a>
            <a href="owner_about.php" class="login-btn">About</a>
            <?php if($role !== 'owner' && $role !== 'admin'): ?>
                <a href="view_properties.php" class="register-btn">Explore</a>
                <a href="favorites.php" class="btn-primary">Favorites</a>
            <?php endif; ?>
            <a href="contact.php" class="login-btn">Contact</a>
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

        <?php if(isset($_SESSION['success_message'])): ?>
            <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); border-left: 4px solid #10b981; padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; color: #10b981; font-weight: 600; display: flex; align-items: center; gap: 10px; font-size: 14px; animation: slideDown 0.3s ease;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['error_message'])): ?>
            <div style="background: rgba(244, 63, 94, 0.1); border: 1px solid rgba(244, 63, 94, 0.2); border-left: 4px solid #f43f5e; padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; color: #f43f5e; font-weight: 600; display: flex; align-items: center; gap: 10px; font-size: 14px; animation: slideDown 0.3s ease;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <!-- HEADER HERO -->
        <div class="header-hero">
            <div class="welcome-content">
                <h1>Welcome, <?php echo htmlspecialchars($username); ?> <span class="wave-hand">👋</span></h1>
                <p>StayConnect Premium Housing Portal | <?php echo date("l, d M Y"); ?></p>
                
                <?php if($role == 'owner'): ?>
                    <span class="role-badge owner">Owner 🏠</span>
                <?php elseif($role == 'admin'): ?>
                    <span class="role-badge admin">Admin 👑</span>
                <?php else: ?>
                    <span class="role-badge">Customer 👤</span>
                <?php endif; ?>
            </div>

            <div class="profile-section">
                <div class="profile-avatar-wrapper">
                    <?php if($profile_image != ""): ?>
                        <img src="uploads/profiles/<?php echo htmlspecialchars($profile_image); ?>" class="profile-avatar" alt="Avatar">
                    <?php else: ?>
                        <div class="profile-avatar"><?php echo $user_initial; ?></div>
                    <?php endif; ?>
                </div>
                <div class="profile-details">
                    <div class="name"><?php echo htmlspecialchars($username); ?></div>
                    <div class="email"><?php echo htmlspecialchars($email); ?></div>
                    <a href="profile_settings.php" class="profile-settings-link">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                        Edit Profile
                    </a>
                </div>
            </div>
        </div>

        <!-- 4K DASHBOARD BANNER WITH MULTI-IMAGE SLIDER -->
        <div class="dashboard-banner-container" style="margin-top: 30px; margin-bottom: 40px;">
            <div class="box" style="padding: 0; overflow: hidden; border-radius: 24px; position: relative; height: 260px; border: 1px solid var(--border-glow);">
                <div class="hero-slider">
                    <div class="hero-slide active" style="background-image: url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1600&q=80'); filter: brightness(0.55);"></div>
                    <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=1600&q=80'); filter: brightness(0.55);"></div>
                    <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80'); filter: brightness(0.55);"></div>
                </div>
                <div class="hero-slider-overlay">
                    <h2 style="font-size: 24px; font-weight: 800; color: var(--text-main); margin-bottom: 8px; text-shadow: 0 2px 10px rgba(0,0,0,0.7); position: relative; z-index: 2;">Host & Manage Premium Accommodations</h2>
                    <p style="color: var(--text-muted); font-size: 14px; max-width: 800px; line-height: 1.5; text-shadow: 0 1px 5px rgba(0,0,0,0.7); position: relative; z-index: 2; margin-bottom: 0;">StayConnect connects you directly to verified customers, offering automated rental bookings, real-time Firebase Cloud Messaging (FCM) alerts, and direct secure messaging channels.</p>
                </div>
                <!-- Slider Dots -->
                <div class="slider-dots">
                    <span class="dot active" title="Slide 1"></span>
                    <span class="dot" title="Slide 2"></span>
                    <span class="dot" title="Slide 3"></span>
                </div>
            </div>
        </div>

        <div class="section-header">
            <h2>Quick Actions & Overview</h2>
        </div>

        <!-- CARDS GRID -->
        <div class="cards">

            <div class="card c-add">
                <div class="card-top">
                    <div class="icon-badge">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; color: var(--accent-pink);"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="16"></line><line x1="8" y1="12" x2="16" y2="12"></line></svg>
                    </div>
                    <h3>Add Property</h3>
                    <p>Upload new homes, PGs, and hostels instantly. Add multiple images, location details, and listing videos.</p>
                </div>
                <a href="add_property.php" class="card-btn">
                    New Listing
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </a>
            </div>

            <div class="card c-view">
                <div class="card-top">
                    <div class="icon-badge">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; color: var(--accent-purple);"><path d="M12 2H2v10h10V2z"></path><path d="M22 2h-10v10h10V2z"></path><path d="M12 12H2v10h10V12z"></path><path d="M22 12h-10v10h10V12z"></path></svg>
                    </div>
                    <h3>My Properties</h3>
                    <p>View your uploaded property catalog. Keep track of views, status updates, and update descriptions.</p>
                </div>
                <a href="view_properties.php" class="card-btn">
                    View List
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </a>
            </div>

            <div class="card c-manage">
                <div class="card-top">
                    <div class="icon-badge">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; color: var(--accent-emerald);"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    </div>
                    <h3>Manage Bookings <?php if($pending_count > 0) { echo '<span class="badge-pending">' . $pending_count . '</span>'; } ?></h3>
                    <p>Review customer requests. Securely approve or decline bookings with an intuitive dashboard view.</p>
                </div>
                <a href="manage_bookings.php" class="card-btn">
                    Open Bookings
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </a>
            </div>

        </div>

        <?php if($role === 'owner' && $pending_count > 0): ?>
            <div class="section-header" style="margin-top: 40px; margin-bottom: 20px;">
                <h2 style="display: flex; align-items: center; gap: 10px;">
                    <span class="premium-icon-wrapper" style="color: var(--accent-pink); --primary: var(--accent-pink); width: 36px; height: 36px;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 18px; height: 18px;"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    </span>
                    Pending Booking Requests
                </h2>
            </div>
            
            <div class="table-container" style="margin-top: 15px; margin-bottom: 40px;">
                <table>
                    <thead>
                        <tr>
                            <th>Property</th>
                            <th>Customer</th>
                            <th>Contact Info</th>
                            <th>Message</th>
                            <th>Requested Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($pending_bookings as $booking): 
                            $p_img = trim($booking['property_image']);
                            $p_src = "uploads/" . $p_img;
                            if(!file_exists($p_src) && file_exists("uploads/images/" . $p_img)) {
                                $p_src = "uploads/images/" . $p_img;
                            }
                            if(empty($p_img)) {
                                $p_src = "uploads/default.jpg";
                            }
                        ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <img src="<?php echo htmlspecialchars($p_src); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-glow);" alt="Property">
                                        <div>
                                            <div style="font-weight: 700; color: var(--text-main);"><?php echo htmlspecialchars($booking['property_title']); ?></div>
                                            <div style="font-size: 12px; color: var(--accent-gold); font-weight: 600;">₹<?php echo htmlspecialchars($booking['property_rent']); ?>/mo</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($booking['customer_name']); ?></div>
                                    <div style="font-size: 12px; color: var(--text-muted);"><?php echo htmlspecialchars($booking['customer_email']); ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 13px; color: var(--text-main); font-weight: 500;">📞 <?php echo htmlspecialchars($booking['phone']); ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 13px; color: var(--text-muted); max-width: 250px; white-space: normal; word-wrap: break-word;"><?php echo htmlspecialchars($booking['message']); ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 12px; color: var(--text-muted);"><?php echo date("d M Y, h:i A", strtotime($booking['booking_date'])); ?></div>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 8px;">
                                        <a href="manage_bookings.php?approve=<?php echo $booking['id']; ?>&redirect=owner_dashboard.php" class="approve-btn" style="padding: 6px 12px; font-size: 12px; border-radius: 8px;">Approve</a>
                                        <a href="manage_bookings.php?reject=<?php echo $booking['id']; ?>&redirect=owner_dashboard.php" class="reject-btn" style="padding: 6px 12px; font-size: 12px; border-radius: 8px;">Reject</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if($role === 'owner' && $reports_count > 0): ?>
            <div class="section-header" style="margin-top: 40px; margin-bottom: 20px;">
                <h2 style="display: flex; align-items: center; gap: 10px;">
                    <span class="premium-icon-wrapper" style="color: var(--accent-red, #f43f5e); --primary: var(--accent-red, #f43f5e); width: 36px; height: 36px;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 18px; height: 18px;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    </span>
                    Flagged Reports on My Properties
                </h2>
            </div>
            
            <div class="table-container" style="margin-top: 15px; margin-bottom: 40px;">
                <table>
                    <thead>
                        <tr>
                            <th>Property</th>
                            <th>Reporter Email</th>
                            <th>Reason for Report</th>
                            <th>Reported Date</th>
                            <th>Appeal / Landlord Justification</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($owner_reports as $rep): 
                            $r_img = trim($rep['property_image']);
                            $r_src = "uploads/" . $r_img;
                            if(!file_exists($r_src) && file_exists("uploads/images/" . $r_img)) {
                                $r_src = "uploads/images/" . $r_img;
                            }
                            if(empty($r_img)) {
                                $r_src = "uploads/default.jpg";
                            }
                        ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <img src="<?php echo htmlspecialchars($r_src); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-glow);" alt="Property">
                                        <div style="font-weight: 700; color: var(--text-main);"><?php echo htmlspecialchars($rep['property_title']); ?></div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($rep['user_email']); ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 13px; color: var(--accent-red, #f43f5e); font-weight: 600; max-width: 400px; white-space: normal; word-wrap: break-word;">⚠️ <?php echo htmlspecialchars($rep['reason']); ?></div>
                                </td>
                                <td>
                                    <div style="font-size: 12px; color: var(--text-muted);"><?php echo date("d M Y, h:i A", strtotime($rep['created_at'])); ?></div>
                                </td>
                                <td style="min-width: 280px; width: 300px; padding: 12px 8px;">
                                    <?php if(empty($rep['owner_justification'])): ?>
                                        <form method="POST" action="owner_dashboard.php" style="display: flex; flex-direction: column; gap: 8px;">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                                            <input type="hidden" name="report_id" value="<?php echo $rep['id']; ?>">
                                            <textarea name="justification" placeholder="Justify to the admin why this report is false or incorrect..." required style="width: 100%; height: 60px; padding: 8px; border-radius: 8px; border: 1px solid var(--border-glow); background: rgba(255,255,255,0.05); color: var(--text-main); font-size: 12px; font-family: inherit; resize: vertical; outline: none; transition: border-color 0.3s;" onfocus="this.style.borderColor='var(--accent-gold)'" onblur="this.style.borderColor='var(--border-glow)'"></textarea>
                                            <button type="submit" name="submit_appeal" class="approve-btn" style="padding: 6px 12px; font-size: 11px; align-self: flex-start; border-radius: 8px; cursor: pointer; transition: all 0.3s ease; border: none; font-weight: 700; color: #1e1b4b;">
                                                Submit Appeal
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <div style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.2); border-left: 4px solid #f59e0b; padding: 10px 14px; border-radius: 8px; color: #fbbf24; font-size: 12px; line-height: 1.5; box-shadow: 0 4px 10px rgba(0,0,0,0.15); text-align: left;">
                                            <div style="display: flex; align-items: center; gap: 6px; font-weight: 700; color: #f59e0b; margin-bottom: 4px;">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 11 11 13 15 9"></polyline></svg>
                                                Justification Submitted
                                            </div>
                                            <?php echo htmlspecialchars($rep['owner_justification']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if($role === 'owner' && $reviews_count > 0): ?>
            <div class="section-header" style="margin-top: 40px; margin-bottom: 20px;">
                <h2 style="display: flex; align-items: center; gap: 10px;">
                    <span class="premium-icon-wrapper" style="color: var(--accent-gold, #fbbf24); --primary: var(--accent-gold, #fbbf24); width: 36px; height: 36px;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 18px; height: 18px;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    </span>
                    Customer Reviews on My Properties
                </h2>
            </div>
            
            <div class="table-container" style="margin-top: 15px; margin-bottom: 40px;">
                <table>
                    <thead>
                        <tr>
                            <th>Property</th>
                            <th>Customer Username</th>
                            <th>Rating</th>
                            <th>Review Message</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($owner_reviews as $rev): 
                            $r_img = trim($rev['property_image']);
                            $r_src = "uploads/" . $r_img;
                            if(!file_exists($r_src) && file_exists("uploads/images/" . $r_img)) {
                                $r_src = "uploads/images/" . $r_img;
                            }
                            if(empty($r_img)) {
                                $r_src = "uploads/default.jpg";
                            }
                        ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <img src="<?php echo htmlspecialchars($r_src); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-glow);" alt="Property">
                                        <div style="font-weight: 700; color: var(--text-main);"><?php echo htmlspecialchars($rev['property_title']); ?></div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($rev['username']); ?></div>
                                </td>
                                <td>
                                    <div class="stars" style="color: var(--accent-gold, #fbbf24); font-size: 15px;">
                                        <?php
                                        for($i=1; $i<=$rev['rating']; $i++){
                                            echo "★";
                                        }
                                        for($i=$rev['rating']+1; $i<=5; $i++){
                                            echo "☆";
                                        }
                                        ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size: 13px; color: var(--text-muted); max-width: 400px; white-space: normal; word-wrap: break-word; font-style: italic;">"<?php echo htmlspecialchars($rev['review']); ?>"</div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- ADDITIONAL GRAPHICAL CONTENT & BROWSE INFO -->
        <?php if($role == 'owner'): ?>
            <div class="dashboard-split-grid">
                <div class="box" style="padding: 30px; display: flex; flex-direction: column; justify-content: center;">
                    <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 15px; color: var(--accent-gold); display: flex; align-items: center; gap: 8px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--accent-gold);"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                        Maximizing Your Booking Velocity
                    </h3>
                    <p style="font-size: 14px; line-height: 1.7; color: var(--text-muted); margin-bottom: 15px;">
                        StayConnect utilizes <strong>Firebase Cloud Messaging (FCM)</strong> to send instant alerts to customers. Whenever you approve a booking request, customers receive a push alert on their device within milliseconds. Keeping your listings updated with <strong>4K high-resolution images</strong> and responding promptly to <strong>Live Chats</strong> increases your booking closure rate by up to <strong>75%</strong>!
                    </p>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-top: 15px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px;">
                        <div>
                            <h4 style="font-size: 14px; color: var(--text-main); margin-bottom: 5px;">📸 4K Graphics</h4>
                            <p style="font-size: 12px; color: var(--text-muted);">Crisp listings get 3x higher view engagement rates.</p>
                        </div>
                        <div>
                            <h4 style="font-size: 14px; color: var(--text-main); margin-bottom: 5px;">⚡ FCM Gateway</h4>
                            <p style="font-size: 12px; color: var(--text-muted);">Real-time booking responses keep renters motivated.</p>
                        </div>
                        <div>
                            <h4 style="font-size: 14px; color: var(--text-main); margin-bottom: 5px;">💬 Direct Chat</h4>
                            <p style="font-size: 12px; color: var(--text-muted);">Negotiate directly inside private chat portals.</p>
                        </div>
                    </div>
                </div>
                
                <div class="box" style="padding: 25px; overflow: hidden; display: flex; flex-direction: column; border: 1px solid var(--border-glow); min-height: 320px; justify-content: center; position: relative;">
                    <div style="position: absolute; top: 15px; left: 15px; background: rgba(236, 72, 153, 0.12); border: 1px solid rgba(236, 72, 153, 0.3); padding: 4px 10px; border-radius: 20px; font-size: 10px; font-weight: 700; color: var(--accent-pink);">
                        📈 Host Revenue Projections
                    </div>
                    <div style="width: 100%; height: 200px; margin-top: 20px; position: relative;">
                        <canvas id="revenueProjectionsChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="dashboard-split-grid" style="margin-top: 30px;">
                <!-- Interactive Revenue Estimator -->
                <div class="box" style="padding: 30px; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 15px; color: var(--accent-emerald); display: flex; align-items: center; gap: 8px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--accent-emerald);"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                            Host Success & Earning Estimator
                        </h3>
                        <p style="font-size: 14px; line-height: 1.6; color: var(--text-muted); margin-bottom: 25px;">
                            Estimate your monthly earnings by selecting the number of rooms you list and their standard tier. StayConnect premium verified listings command a <strong>30% rent premium</strong>!
                        </p>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: var(--text-main);">
                                <span>Rooms Listed:</span>
                                <span id="rooms-val" style="color: var(--accent-emerald); font-weight: 800;">4 Rooms</span>
                            </label>
                            <input type="range" id="rooms-range" min="1" max="20" value="4" style="width: 100%; height: 6px; background: rgba(255,255,255,0.1); border-radius: 3px; outline: none; -webkit-appearance: none; accent-color: var(--accent-emerald);">
                        </div>
                        
                        <!-- Rent Comfort Tier Dropdown Selection -->
                        <div style="margin-bottom: 25px;">
                            <label style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: var(--text-main);">
                                <span>Stay Comfort Tier:</span>
                            </label>
                            <select id="tier-select" style="width: 100%; padding: 12px 15px; background: #0b0f19; border: 1px solid var(--border-glow); border-radius: 10px; color: var(--text-main); font-weight: 600; outline: none; cursor: pointer;">
                                <option value="5000">Standard Student Hostel (₹5,000/mo)</option>
                                <option value="9000" selected>Co-Living Furnished PG (₹9,000/mo)</option>
                                <option value="18000">Luxury Premium Suite (₹18,000/mo)</option>
                                <!-- Custom option to let host enter custom rent amount -->
                                <option value="custom">Custom Rent Amount...</option>
                            </select>
                        </div>

                        <!-- Custom Rent Input Field container (hidden by default, shown when custom option is selected) -->
                        <div id="custom-rate-container" style="margin-bottom: 25px; display: none;">
                            <label style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: var(--text-main);">
                                <span>Custom Rent per Room (₹/mo):</span>
                            </label>
                            <input type="number" id="custom-rate-input" value="10000" min="0" step="500" style="width: 100%; padding: 12px 15px; background: #0b0f19; border: 1px solid var(--border-glow); border-radius: 10px; color: var(--text-main); font-weight: 600; outline: none;">
                        </div>
                    </div>
                    
                    <div style="background: rgba(16,185,129,0.06); border: 1px dashed rgba(16,185,129,0.2); padding: 20px; border-radius: 15px; text-align: center;">
                        <span style="font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Estimated Monthly Income</span>
                        <div id="est-income" style="font-size: 32px; font-weight: 800; color: var(--accent-emerald); margin-top: 5px;">₹36,000</div>
                    </div>
                </div>
                
                <!-- Performance Telemetry Checklist -->
                <div class="box" style="padding: 30px; display: flex; flex-direction: column; justify-content: center;">
                    <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 20px; color: var(--accent-pink); display: flex; align-items: center; gap: 8px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--accent-pink);"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        Host Optimization Telemetry
                    </h3>
                    <p style="font-size: 13px; line-height: 1.6; color: var(--text-muted); margin-bottom: 20px;">
                        Keep your hosting score high to get placed at the top of client search results!
                    </p>
                    
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 6px;">
                                <span style="color: var(--text-main); font-weight: 600;">Profile Completion Status</span>
                                <span style="color: var(--accent-pink); font-weight: 700;">90%</span>
                            </div>
                            <div style="width: 100%; height: 6px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden;">
                                <div style="width: 90%; height: 100%; background: linear-gradient(to right, #ec4899, #8b5cf6); border-radius: 10px;"></div>
                            </div>
                        </div>
                        
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 6px;">
                                <span style="color: var(--text-main); font-weight: 600;">Listing Verification Score</span>
                                <span style="color: var(--accent-purple); font-weight: 700;">95%</span>
                            </div>
                            <div style="width: 100%; height: 6px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden;">
                                <div style="width: 95%; height: 100%; background: linear-gradient(to right, #8b5cf6, #3b82f6); border-radius: 10px;"></div>
                            </div>
                        </div>
                        
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 6px;">
                                <span style="color: var(--text-main); font-weight: 600;">FCM Message Delivery Health</span>
                                <span style="color: var(--accent-cyan); font-weight: 700;">100%</span>
                            </div>
                            <div style="width: 100%; height: 6px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden;">
                                <div style="width: 100%; height: 100%; background: linear-gradient(to right, #06b6d4, #10b981); border-radius: 10px;"></div>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 10px; align-items: center; background: rgba(255,255,255,0.03); border: 1px solid var(--border-glow); padding: 12px 15px; border-radius: 12px; margin-top: 10px;">
                            <span style="font-size: 20px;">🔥</span>
                            <div>
                                <h5 style="font-size: 12px; color: var(--text-main); font-weight: 700;">Elite Host Status</h5>
                                <p style="font-size: 11px; color: var(--text-muted);">Your average chat response velocity is under 5 minutes!</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Premium Host Community Spotlight Banner -->
            <div class="box" style="padding: 0; overflow: hidden; margin-top: 30px; display: grid; grid-template-columns: 1fr 1fr; border: 1px solid var(--border-glow); min-height: 240px;">
                <div style="padding: 35px; display: flex; flex-direction: column; justify-content: center;">
                    <span style="font-size: 11px; font-weight: 700; color: var(--accent-gold); text-transform: uppercase; letter-spacing: 1px;">StayConnect Host Circles</span>
                    <h3 style="font-size: 22px; font-weight: 800; color: var(--text-main); margin-top: 8px; margin-bottom: 12px;">StayConnect Verified Landlord Association</h3>
                    <p style="font-size: 13px; line-height: 1.6; color: var(--text-muted); margin-bottom: 15px;">
                        Join our exclusive network of premium stay providers. Gain early access to market rental indices, participate in local community housing roundtables, and get highlighted badges on all property search filters.
                    </p>
                    <a href="#" style="font-size: 13px; color: var(--accent-gold); text-decoration: none; font-weight: 700; display: flex; align-items: center; gap: 5px;">
                        Join Host Association &rarr;
                    </a>
                </div>
                <div style="position: relative; overflow: hidden;">
                    <img src="https://images.unsplash.com/photo-1556911220-e15b29be8c8f?auto=format&fit=crop&w=1200&q=80" style="width: 100%; height: 100%; object-fit: cover;" alt="Cozy Landlord Lounge">
                </div>
            </div>

            <script>
            // Listener to update the host income projections dynamically
            document.addEventListener("DOMContentLoaded", function() {
                const roomsRange = document.getElementById("rooms-range");
                const roomsVal = document.getElementById("rooms-val");
                const tierSelect = document.getElementById("tier-select");
                const estIncome = document.getElementById("est-income");
                const customRateContainer = document.getElementById("custom-rate-container");
                const customRateInput = document.getElementById("custom-rate-input");
                
                // Calculates the estimation based on selected inputs
                function updateEstimation() {
                    if (!roomsRange || !roomsVal || !tierSelect || !estIncome) return;
                    const rooms = parseInt(roomsRange.value);
                    let rate = 0;
                    
                    // Show or hide the custom rate input field depending on selection
                    if (tierSelect.value === "custom") {
                        if (customRateContainer) customRateContainer.style.display = "block";
                        rate = customRateInput ? parseInt(customRateInput.value) || 0 : 0;
                    } else {
                        if (customRateContainer) customRateContainer.style.display = "none";
                        rate = parseInt(tierSelect.value);
                    }
                    
                    // Display text updates and final currency calculation
                    roomsVal.textContent = rooms + (rooms === 1 ? " Room" : " Rooms");
                    const income = rooms * rate;
                    estIncome.textContent = "₹" + income.toLocaleString("en-IN");
                }
                
                // Event bindings for range inputs and dropdown/number fields
                if (roomsRange) roomsRange.addEventListener("input", updateEstimation);
                if (tierSelect) tierSelect.addEventListener("change", updateEstimation);
                if (customRateInput) customRateInput.addEventListener("input", updateEstimation);
            });
            </script>

        <?php elseif($role == 'customer'): ?>
            <div class="dashboard-split-grid">
                <div class="box dashboard-category-card">
                    <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=600&q=80" class="dashboard-category-image" alt="Co-Living PG">
                    <div class="dashboard-category-content">
                        <span style="font-size: 11px; font-weight: 700; color: var(--accent-gold); text-transform: uppercase;">Stay Spotlight</span>
                        <h3 style="font-size: 18px; font-weight: 700; margin-top: 5px; margin-bottom: 8px; color: var(--text-main);">Premium Co-Living PGs</h3>
                        <p style="font-size: 12px; line-height: 1.6; color: var(--text-muted); margin-bottom: 10px;">Fully-furnished co-living suites with meals included, high-speed Wi-Fi, and 24/7 security safeguards.</p>
                        <a href="view_properties.php" style="font-size: 13px; color: var(--accent-cyan); text-decoration: none; font-weight: 700;">Explore PGs &rarr;</a>
                    </div>
                </div>
                
                <div class="box dashboard-category-card">
                    <img src="https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=600&q=80" class="dashboard-category-image" alt="Student Hostel">
                    <div class="dashboard-category-content">
                        <span style="font-size: 11px; font-weight: 700; color: var(--accent-purple); text-transform: uppercase;">Campus Hubs</span>
                        <h3 style="font-size: 18px; font-weight: 700; margin-top: 5px; margin-bottom: 8px; color: var(--text-main);">Student Hostels</h3>
                        <p style="font-size: 12px; line-height: 1.6; color: var(--text-muted); margin-bottom: 10px;">Find high-quality student hostels located directly near top college campus hubs and bus transits.</p>
                        <a href="view_properties.php" style="font-size: 13px; color: var(--accent-cyan); text-decoration: none; font-weight: 700;">Explore Hostels &rarr;</a>
                    </div>
                </div>
            </div>

            <div class="dashboard-split-grid" style="margin-top: 30px;">
                <!-- Stay & Utility Budget Planner -->
                <div class="box" style="padding: 30px; display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 15px; color: var(--accent-cyan); display: flex; align-items: center; gap: 8px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--accent-cyan);"><rect x="2" y="4" width="20" height="16" rx="2" ry="2"></rect><line x1="12" y1="4" x2="12" y2="20"></line></svg>
                            Stay & Budget Planner
                        </h3>
                        <p style="font-size: 14px; line-height: 1.6; color: var(--text-muted); margin-bottom: 25px;">
                            Estimate your overall stay expenses by selecting your monthly rent and planned lease duration.
                        </p>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: var(--text-main);">
                                <span>Planned Stay Duration:</span>
                                <span id="months-val" style="color: var(--accent-cyan); font-weight: 800;">6 Months</span>
                            </label>
                            <input type="range" id="months-range" min="1" max="24" value="6" style="width: 100%; height: 6px; background: rgba(255,255,255,0.1); border-radius: 3px; outline: none; -webkit-appearance: none; accent-color: var(--accent-cyan);">
                        </div>
                        
                        <div style="margin-bottom: 25px;">
                            <label style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: var(--text-main);">
                                <span>Selected Property Rent:</span>
                                <span id="rent-val" style="color: var(--accent-cyan); font-weight: 800;">₹10,000/mo</span>
                            </label>
                            <input type="range" id="rent-range" min="3000" max="30000" step="500" value="10000" style="width: 100%; height: 6px; background: rgba(255,255,255,0.1); border-radius: 3px; outline: none; -webkit-appearance: none; accent-color: var(--accent-cyan);">
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px;">
                        <div style="background: rgba(255,255,255,0.02); padding: 12px; border-radius: 10px; text-align: center; border: 1px solid var(--border-glow);">
                            <span style="font-size: 11px; color: var(--text-muted); font-weight: 700; text-transform: uppercase;">Security Escrow</span>
                            <div id="escrow-val" style="font-size: 18px; font-weight: 800; color: var(--text-main); margin-top: 4px;">₹20,000</div>
                        </div>
                        <div style="background: rgba(6,182,212,0.05); padding: 12px; border-radius: 10px; text-align: center; border: 1px solid rgba(6,182,212,0.2);">
                            <span style="font-size: 11px; color: var(--accent-cyan); font-weight: 700; text-transform: uppercase;">Total Lease Est.</span>
                            <div id="total-lease" style="font-size: 18px; font-weight: 800; color: var(--accent-cyan); margin-top: 4px;">₹60,000</div>
                        </div>
                    </div>
                </div>
                
                <!-- StayConnect Triad-Shield Guarantee -->
                <div class="box" style="padding: 30px; display: flex; flex-direction: column; justify-content: center;">
                    <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 20px; color: var(--accent-gold); display: flex; align-items: center; gap: 8px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--accent-gold);"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                        StayConnect Triad Shield
                    </h3>
                    <p style="font-size: 13px; line-height: 1.6; color: var(--text-muted); margin-bottom: 20px;">
                        Every rental reservation through StayConnect is automatically covered under our triple-layer renter insurance pledge.
                    </p>
                              <div style="display: flex; gap: 12px; align-items: flex-start;">
                            <span style="background: rgba(234,179,8,0.1); border: 1px solid rgba(234,179,8,0.3); padding: 8px; border-radius: 10px; color: var(--accent-gold); line-height: 1;">🛡️</span>
                            <div>
                                <h5 style="font-size: 13px; color: var(--text-main); font-weight: 700;">Government-Vetted Hosts</h5>
                                <p style="font-size: 11px; color: var(--text-muted);">Landlords undergo 100% manual check of ownership deeds before listing approval.</p>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 12px; align-items: flex-start;">
                            <span style="background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.3); padding: 8px; border-radius: 10px; color: var(--accent-emerald); line-height: 1;">🔒</span>
                            <div>
                                <h5 style="font-size: 13px; color: var(--text-main); font-weight: 700;">24-Hour Check-in Escrow</h5>
                                <p style="font-size: 11px; color: var(--text-muted);">Your booking deposits are held safely in escrow and only released 24h after successful check-in.</p>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 12px; align-items: flex-start;">
                            <span style="background: rgba(6,182,212,0.1); border: 1px solid rgba(6,182,212,0.3); padding: 8px; border-radius: 10px; color: var(--accent-cyan); line-height: 1;">⚡</span>
                            <div>
                                <h5 style="font-size: 13px; color: var(--text-main); font-weight: 700;">Instant FCM Delivery Gateway</h5>
                                <p style="font-size: 11px; color: var(--text-muted);">Real-time booking and landlord response updates are pushed to your screen instantly.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Customer Luxury Spotlight Banner -->
            <div class="box" style="padding: 0; overflow: hidden; margin-top: 30px; display: grid; grid-template-columns: 1fr 1fr; border: 1px solid var(--border-glow); min-height: 240px;">
                <div style="position: relative; overflow: hidden;">
                    <img src="https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=1200&q=80" style="width: 100%; height: 100%; object-fit: cover;" alt="Luxury Rooftop Suites">
                </div>
                <div style="padding: 35px; display: flex; flex-direction: column; justify-content: center;">
                    <span style="font-size: 11px; font-weight: 700; color: var(--accent-pink); text-transform: uppercase; letter-spacing: 1px;">StayConnect Luxury Spotlights</span>
                    <h3 style="font-size: 22px; font-weight: 800; color: var(--text-main); margin-top: 8px; margin-bottom: 12px;">Premium Rooftop Lounge & Suites</h3>
                    <p style="font-size: 13px; line-height: 1.6; color: var(--text-muted); margin-bottom: 15px;">
                        Experience top-tier stay options with beautiful private balconies, smart card access, private study rooms, and swimming pools. All properties come fully verified with our visual authenticity stamp.
                    </p>
                    <a href="view_properties.php" style="font-size: 13px; color: var(--accent-pink); text-decoration: none; font-weight: 700; display: flex; align-items: center; gap: 5px;">
                        Explore Premium Suites &rarr;
                    </a>
                </div>
            </div>

            <script>
            document.addEventListener("DOMContentLoaded", function() {
                const monthsRange = document.getElementById("months-range");
                const monthsVal = document.getElementById("months-val");
                const rentRange = document.getElementById("rent-range");
                const rentVal = document.getElementById("rent-val");
                const escrowVal = document.getElementById("escrow-val");
                const totalLease = document.getElementById("total-lease");
                
                function updatePlanner() {
                    if (!monthsRange || !monthsVal || !rentRange || !rentVal || !escrowVal || !totalLease) return;
                    const months = parseInt(monthsRange.value);
                    const rent = parseInt(rentRange.value);
                    monthsVal.textContent = months + (months === 1 ? " Month" : " Months");
                    rentVal.textContent = "₹" + rent.toLocaleString("en-IN") + "/mo";
                    
                    const escrow = rent * 2; // standard 2 month security escrow
                    const total = rent * months;
                    escrowVal.textContent = "₹" + escrow.toLocaleString("en-IN");
                    totalLease.textContent = "₹" + total.toLocaleString("en-IN");
                }
                
                if (monthsRange) monthsRange.addEventListener("input", updatePlanner);
                if (rentRange) rentRange.addEventListener("input", updatePlanner);
            });
            </script>
        <?php endif; ?>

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
                <p><a href="owner_dashboard.php">Home</a></p>
                <p><a href="owner_about.php">About</a></p>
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

<!-- Firebase SDK & FCM Client Integration -->
<script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js"></script>
<script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-messaging.js"></script>
<script src="fcm_setup.js"></script>

<!-- Banner Image Slider JavaScript -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const sliders = document.querySelectorAll(".dashboard-banner-container");
    
    sliders.forEach(sliderContainer => {
        const slides = sliderContainer.querySelectorAll(".hero-slide");
        const dots = sliderContainer.querySelectorAll(".slider-dots .dot");
        
        if (slides.length > 0 && dots.length > 0) {
            let currentSlide = 0;
            let slideInterval;
            
            function showSlide(index) {
                // Remove active classes
                slides[currentSlide].classList.remove("active");
                dots[currentSlide].classList.remove("active");
                
                // Update index
                currentSlide = index;
                
                // Add active classes
                slides[currentSlide].classList.add("active");
                dots[currentSlide].classList.add("active");
            }
            
            function nextSlide() {
                const next = (currentSlide + 1) % slides.length;
                showSlide(next);
            }
            
            function startAutoSlide() {
                slideInterval = setInterval(nextSlide, 5000); // 5 seconds
            }
            
            function resetAutoSlide() {
                clearInterval(slideInterval);
                startAutoSlide();
            }
            
            // Add click events to dots
            dots.forEach((dot, idx) => {
                dot.addEventListener("click", () => {
                    showSlide(idx);
                    resetAutoSlide();
                });
            });
            
            // Start automatic slideshow
            startAutoSlide();
        }
    });
});
</script>

<?php if ($role === 'owner'): ?>
<!-- Host Revenue Projections Chart JavaScript -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const canvas = document.getElementById('revenueProjectionsChart');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Month 1', 'Month 2', 'Month 3', 'Month 4', 'Month 5', 'Month 6'],
                datasets: [{
                    label: 'Projected Revenue',
                    data: [<?php echo implode(',', $projection_values); ?>],
                    borderColor: '#ec4899',
                    backgroundColor: 'rgba(236, 72, 153, 0.1)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 3,
                    pointBackgroundColor: '#ec4899',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' ₹' + context.parsed.y.toLocaleString('en-IN');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        grid: {
                            color: 'rgba(255, 255, 255, 0.05)'
                        },
                        ticks: {
                            color: '#94a3b8',
                            font: {
                                family: 'Plus Jakarta Sans',
                                size: 10
                            },
                            callback: function(value) {
                                return '₹' + value.toLocaleString('en-IN');
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#94a3b8',
                            font: {
                                family: 'Plus Jakarta Sans',
                                size: 10
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
<?php endif; ?>

</body>
</html>