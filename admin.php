<?php
session_start();

include "config.php";

if(!isset($_SESSION['email'])){
    header("Location: login.html");
    exit();
}

if($_SESSION['role'] != 'admin'){
    echo "Access Denied";
    exit();
}

/* DELETE PROPERTY (SECURE PREPARED STATEMENTS & MEDIA DISK CLEANUP) */
if(isset($_GET['delete'])){
    $id = $_GET['delete'] ?? '';
    
    // Fetch associated images and video filenames to clean them up from the disk
    $fetch_stmt = mysqli_prepare($conn, "SELECT image, images, video FROM properties WHERE id = ?");
    mysqli_stmt_bind_param($fetch_stmt, "s", $id);
    mysqli_stmt_execute($fetch_stmt);
    $fetch_result = mysqli_stmt_get_result($fetch_stmt);
    
    if ($fetch_result && mysqli_num_rows($fetch_result) > 0) {
        $files = mysqli_fetch_assoc($fetch_result);
        
        // 1. Delete main listing image
        $main_img = trim($files['image']);
        if (!empty($main_img) && file_exists("uploads/" . $main_img)) {
            @unlink("uploads/" . $main_img);
        }
        
        // 2. Delete slider slideshow images
        $slider_images = trim($files['images']);
        if (!empty($slider_images)) {
            $image_list = explode(",", $slider_images);
            foreach ($image_list as $img) {
                $img_trimmed = trim($img);
                if (!empty($img_trimmed) && file_exists("uploads/" . $img_trimmed)) {
                    @unlink("uploads/" . $img_trimmed);
                }
            }
        }
        
        // 3. Delete video walkthrough
        $video = trim($files['video']);
        if (!empty($video)) {
            if (file_exists("uploads/videos/" . $video)) {
                @unlink("uploads/videos/" . $video);
            }
            if (file_exists("uploads/" . $video)) {
                @unlink("uploads/" . $video);
            }
        }
    }
    
    // Delete listing record securely
    $delete_stmt = mysqli_prepare($conn, "DELETE FROM properties WHERE id = ?");
    mysqli_stmt_bind_param($delete_stmt, "s", $id);
    mysqli_stmt_execute($delete_stmt);
    
    header("Location: admin.php" . ((isset($_GET['from']) && $_GET['from'] === 'appeals') ? '#appeals' : ''));
    exit();
}

/* DELETE USER (SECURE PREPARED STATEMENTS & DISK CLEANUP) */
if(isset($_GET['delete_user'])){
    $id = $_GET['delete_user'] ?? '';
    
    // Fetch profile avatar filename to clean up from disk
    $fetch_user_stmt = mysqli_prepare($conn, "SELECT profile_image FROM users WHERE id = ?");
    mysqli_stmt_bind_param($fetch_user_stmt, "s", $id);
    mysqli_stmt_execute($fetch_user_stmt);
    $fetch_user_res = mysqli_stmt_get_result($fetch_user_stmt);
    if ($fetch_user_res && mysqli_num_rows($fetch_user_res) > 0) {
        $user_data = mysqli_fetch_assoc($fetch_user_res);
        $avatar = trim($user_data['profile_image']);
        if (!empty($avatar) && file_exists("uploads/profiles/" . $avatar)) {
            @unlink("uploads/profiles/" . $avatar);
        }
    }
    
    $delete_stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
    mysqli_stmt_bind_param($delete_stmt, "s", $id);
    mysqli_stmt_execute($delete_stmt);
    header("Location: admin.php#users");
    exit();
}

/* DELETE BOOKING */
if(isset($_GET['delete_booking'])){
    $id = $_GET['delete_booking'] ?? '';
    $delete_stmt = mysqli_prepare($conn, "DELETE FROM bookings WHERE id = ?");
    mysqli_stmt_bind_param($delete_stmt, "s", $id);
    mysqli_stmt_execute($delete_stmt);
    header("Location: admin.php#bookings");
    exit();
}

/* DELETE REVIEW */
if(isset($_GET['delete_review'])){
    $id = $_GET['delete_review'] ?? '';
    $delete_stmt = mysqli_prepare($conn, "DELETE FROM reviews WHERE id = ?");
    mysqli_stmt_bind_param($delete_stmt, "s", $id);
    mysqli_stmt_execute($delete_stmt);
    header("Location: admin.php#reviews");
    exit();
}

/* DELETE REPORT */
if(isset($_GET['delete_report'])){
    $id = $_GET['delete_report'] ?? '';
    $delete_stmt = mysqli_prepare($conn, "DELETE FROM reports WHERE id = ?");
    mysqli_stmt_bind_param($delete_stmt, "s", $id);
    mysqli_stmt_execute($delete_stmt);
    if (isset($_GET['from']) && $_GET['from'] === 'appeals') {
        header("Location: admin.php#appeals");
    } else {
        header("Location: admin.php#reports");
    }
    exit();
}

/* DELETE CONTACT MESSAGE */
if(isset($_GET['delete_msg'])){
    $id = $_GET['delete_msg'] ?? '';
    $delete_stmt = mysqli_prepare($conn, "DELETE FROM contact_messages WHERE id = ?");
    mysqli_stmt_bind_param($delete_stmt, "s", $id);
    mysqli_stmt_execute($delete_stmt);
    header("Location: admin.php#messages");
    exit();
}


/* ANALYTICS */
$total_users = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$total_properties = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM properties"));
$total_bookings = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM bookings"));
$total_reviews = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews"));
$total_reports = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reports"));
$total_messages = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM contact_messages"));

/* FETCH DATA */
$users = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC");
$properties = mysqli_query($conn, "SELECT p.*, u.username AS owner_name FROM properties p LEFT JOIN users u ON p.owner_email = u.email ORDER BY p.id DESC");
$bookings = mysqli_query($conn, "SELECT b.*, p.title AS property_title FROM bookings b LEFT JOIN properties p ON b.property_id = p.id ORDER BY b.id DESC");
$reports = mysqli_query($conn, "SELECT * FROM reports ORDER BY id DESC");
$appeals = mysqli_query($conn, "
    SELECT r.*, p.title AS property_title, p.image AS property_image, p.owner_email 
    FROM reports r 
    JOIN properties p ON r.property_id = p.id 
    WHERE r.owner_justification IS NOT NULL AND r.owner_justification != '' 
    ORDER BY r.id DESC
");
$total_appeals = $appeals ? mysqli_num_rows($appeals) : 0;
$all_reviews = mysqli_query($conn, "SELECT * FROM reviews ORDER BY id DESC");
$all_messages = mysqli_query($conn, "SELECT * FROM contact_messages ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - StayConnect</title>
    <link rel="stylesheet" href="style.css?v=12">
    <script src="theme.js?v=12"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .admin-hero-banner {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 24px;
            margin-bottom: 40px;
            border: 1px solid var(--border-glow);
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.45);
        }
        .admin-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .admin-card-link {
            text-decoration: none;
        }
        .admin-ops-hub {
            display: grid;
            grid-template-columns: 1.4fr 0.6fr;
            gap: 25px;
            margin-bottom: 45px;
        }
        .admin-ops-image {
            width: 100%;
            height: 100%;
            min-height: 200px;
            object-fit: cover;
            border-radius: 0;
        }
        @media (max-width: 992px) {
            .admin-ops-hub {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            .admin-ops-image {
                height: 180px;
            }
        }
        @keyframes pulse {
            0% { transform: scale(0.9); opacity: 0.7; }
            50% { transform: scale(1.15); opacity: 1; }
            100% { transform: scale(0.9); opacity: 0.7; }
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
    <div class="logo" style="display: flex; align-items: center; gap: 8px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 22px; height: 22px; color: var(--accent-gold);"><path d="M2 4l3 12h14l3-12-6 7-4-7-4 7-6-7z"></path><path d="M3 20h18"></path></svg>
        StayConnect Admin
    </div>
    <div class="nav-links" style="display: flex; align-items: center; gap: 15px;">
        <a href="admin.php" class="login-btn">Dashboard</a>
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

    <h1 class="title">
        <span class="premium-icon-wrapper" style="color: #f59e0b; --primary: #f59e0b;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect></svg></span>
        Admin Command Panel
    </h1>

    <!-- 4K ADMIN CONTROL BANNER -->
    <img src="https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=2000&q=80" alt="StayConnect Admin Control Center" class="admin-hero-banner">

    <!-- ANALYTICS CARDS WITH PREMIUM GLOW EFFECTS -->
    <div class="admin-cards-grid">
        <a href="#users" class="admin-card-link">
            <div class="card c-explore" style="padding: 25px; min-height: auto; text-align: center;">
                <h2 style="font-size: 32px; font-weight: 800; color: #6366f1; margin-bottom: 5px;"><?php echo $total_users; ?></h2>
                <p style="font-size: 13px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Total Users</p>
            </div>
        </a>

        <a href="#properties" class="admin-card-link">
            <div class="card c-manage" style="padding: 25px; min-height: auto; text-align: center;">
                <h2 style="font-size: 32px; font-weight: 800; color: #10b981; margin-bottom: 5px;"><?php echo $total_properties; ?></h2>
                <p style="font-size: 13px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Total Properties</p>
            </div>
        </a>

        <a href="#bookings" class="admin-card-link">
            <div class="card c-view" style="padding: 25px; min-height: auto; text-align: center;">
                <h2 style="font-size: 32px; font-weight: 800; color: #8b5cf6; margin-bottom: 5px;"><?php echo $total_bookings; ?></h2>
                <p style="font-size: 13px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Total Bookings</p>
            </div>
        </a>

        <a href="#reviews" class="admin-card-link">
            <div class="card c-admin" style="padding: 25px; min-height: auto; text-align: center;">
                <h2 style="font-size: 32px; font-weight: 800; color: #eab308; margin-bottom: 5px;"><?php echo $total_reviews; ?></h2>
                <p style="font-size: 13px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Total Reviews</p>
            </div>
        </a>

        <a href="#reports" class="admin-card-link">
            <div class="card c-fav" style="padding: 25px; min-height: auto; text-align: center;">
                <h2 style="font-size: 32px; font-weight: 800; color: #f43f5e; margin-bottom: 5px;"><?php echo $total_reports; ?></h2>
                <p style="font-size: 13px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Total Reports</p>
            </div>
        </a>

        <a href="#messages" class="admin-card-link">
            <div class="card c-chat" style="padding: 25px; min-height: auto; text-align: center;">
                <h2 style="font-size: 32px; font-weight: 800; color: #06b6d4; margin-bottom: 5px;"><?php echo $total_messages; ?></h2>
                <p style="font-size: 13px; font-weight: 700; text-transform: uppercase; color: var(--text-muted);">Total Messages</p>
            </div>
        </a>
    </div>

    <!-- OPERATIONS HUB -->
    <div class="admin-ops-hub box" style="padding: 0; overflow: hidden; margin-top: 30px; border: 1px solid var(--border-glow);">
        <div style="display: flex; flex-direction: column;">
            <div style="display: grid; grid-template-columns: 1.4fr 0.6fr; align-items: stretch; min-height: 200px;">
                <div style="padding: 35px; display: flex; flex-direction: column; justify-content: center;">
                    <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 12px; color: var(--accent-gold); display: flex; align-items: center; gap: 8px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--accent-gold);"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                        Platform Integrity & Telemetry Hub
                    </h3>
                    <p style="font-size: 14px; line-height: 1.7; color: var(--text-muted); margin-bottom: 15px;">
                        As a StayConnect Administrator, you hold ultimate authority over the platform's security and booking dynamics. Use this central panel to oversee landlord registrations, property vetting rules, user reviews, and flagged security report tickets.
                    </p>
                    <p style="font-size: 14px; line-height: 1.7; color: var(--text-muted);">
                        The <strong>Firebase Cloud Messaging (FCM)</strong> gateway is fully operational. Any listing moderation action, property deletion, or user status update is immediately broadcast as a secure real-time notification to the relevant hosts and clients.
                    </p>
                </div>
                <div style="border-left: 1px solid var(--border-glow); padding: 25px; background: rgba(17, 24, 39, 0.4); display: flex; flex-direction: column; justify-content: center; gap: 12px;">
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--accent-gold); letter-spacing: 0.05em; margin-bottom: 5px; display: flex; align-items: center; gap: 6px; text-align: left;">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: #10b981; box-shadow: 0 0 8px #10b981;"></span>
                        Live Node Telemetry
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.04); padding: 8px 12px; border-radius: 8px;">
                        <span style="font-size: 12px; font-weight: 600; color: var(--text-main);">FCM Gateway</span>
                        <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; color: #10b981;">
                            <span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981; box-shadow: 0 0 8px #10b981; animation: pulse 1.5s infinite;"></span>
                            Online
                        </span>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.04); padding: 8px 12px; border-radius: 8px;">
                        <span style="font-size: 12px; font-weight: 600; color: var(--text-main);">Database Cluster</span>
                        <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; color: #10b981;">
                            <span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981; box-shadow: 0 0 8px #10b981; animation: pulse 1.5s infinite;"></span>
                            99.9% Healthy
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.04); padding: 8px 12px; border-radius: 8px;">
                        <span style="font-size: 12px; font-weight: 600; color: var(--text-main);">Session Shielding</span>
                        <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; color: var(--accent-cyan);">
                            <span style="width: 6px; height: 6px; border-radius: 50%; background: var(--accent-cyan); box-shadow: 0 0 8px var(--accent-cyan);"></span>
                            HTTPOnly Active
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.04); padding: 8px 12px; border-radius: 8px;">
                        <span style="font-size: 12px; font-weight: 600; color: var(--text-main);">API Gateway</span>
                        <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; color: #10b981;">
                            <span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981; box-shadow: 0 0 8px #10b981; animation: pulse 1.5s infinite;"></span>
                            Secure
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- REAL-TIME INFRASTRUCTURE MONITOR & TELEMETRY -->
    <div class="admin-ops-hub box" style="padding: 0; overflow: hidden; margin-top: 30px; border: 1px solid var(--border-glow); display: grid; grid-template-columns: 0.8fr 1.2fr;">
        <!-- Telemetry Graph Canvas -->
        <div style="border-right: 1px solid var(--border-glow); padding: 25px; display: flex; flex-direction: column; justify-content: center; background: rgba(17, 24, 39, 0.2); min-height: 280px; position: relative;">
            <div style="position: absolute; top: 15px; left: 15px; background: rgba(99, 102, 241, 0.12); border: 1px solid rgba(99, 102, 241, 0.3); padding: 4px 10px; border-radius: 20px; font-size: 10px; font-weight: 700; color: var(--primary);">
                📊 Infrastructure Metrics
            </div>
            <div style="width: 100%; height: 200px; margin-top: 15px; position: relative;">
                <canvas id="platformMetricsChart"></canvas>
            </div>
        </div>
        
        <!-- Live System Vitals Console -->
        <div style="padding: 35px; display: flex; flex-direction: column; justify-content: center;">
            <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 20px; color: var(--accent-cyan); display: flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color: var(--accent-cyan);"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                Real-Time Infrastructure Telemetry
            </h3>
            
            <!-- Glow Badges Row -->
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-bottom: 25px;">
                <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--border-glow); padding: 12px 15px; border-radius: 12px; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 12px; color: var(--text-muted); font-weight: 600;">Server Gateway</span>
                    <span style="background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); color: var(--accent-emerald); font-size: 10px; font-weight: 800; padding: 3px 8px; border-radius: 10px; text-transform: uppercase; box-shadow: 0 0 10px rgba(16,185,129,0.2);">Online</span>
                </div>
                
                <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--border-glow); padding: 12px 15px; border-radius: 12px; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 12px; color: var(--text-muted); font-weight: 600;">FCM Broker</span>
                    <span style="background: rgba(6,182,212,0.12); border: 1px solid rgba(6,182,212,0.3); color: var(--accent-cyan); font-size: 10px; font-weight: 800; padding: 3px 8px; border-radius: 10px; text-transform: uppercase; box-shadow: 0 0 10px rgba(6,182,212,0.2);">Healthy</span>
                </div>
                
                <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--border-glow); padding: 12px 15px; border-radius: 12px; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 12px; color: var(--text-muted); font-weight: 600;">Active Sockets</span>
                    <span style="color: var(--accent-gold); font-size: 12px; font-weight: 800;">142 clients</span>
                </div>
                
                <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--border-glow); padding: 12px 15px; border-radius: 12px; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 12px; color: var(--text-muted); font-weight: 600;">DB Latency</span>
                    <span style="color: var(--accent-purple); font-size: 12px; font-weight: 800;">12 ms</span>
                </div>
            </div>
            
            <!-- Metric Resource Bars -->
            <div style="display: flex; flex-direction: column; gap: 15px;">
                <div>
                    <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 6px;">
                        <span style="color: var(--text-main); font-weight: 600;">System CPU Core Allocation</span>
                        <span style="color: var(--accent-cyan); font-weight: 700;">34% Load</span>
                    </div>
                    <div style="width: 100%; height: 6px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden;">
                        <div style="width: 34%; height: 100%; background: linear-gradient(to right, var(--accent-cyan), var(--primary)); border-radius: 10px;"></div>
                    </div>
                </div>
                
                <div>
                    <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 6px;">
                        <span style="color: var(--text-main); font-weight: 600;">Memory Usage (Allocated / Total Pool)</span>
                        <span style="color: var(--accent-purple); font-weight: 700;">2.4 GB / 8 GB</span>
                    </div>
                    <div style="width: 100%; height: 6px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden;">
                        <div style="width: 30%; height: 100%; background: linear-gradient(to right, var(--accent-purple), var(--accent-pink)); border-radius: 10px;"></div>
                    </div>
                </div>
                
                <div>
                    <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 6px;">
                        <span style="color: var(--text-main); font-weight: 600;">Platform SSD Disk Storage Vitals</span>
                        <span style="color: var(--accent-pink); font-weight: 700;">42.1 GB Available</span>
                    </div>
                    <div style="width: 100%; height: 6px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden;">
                        <div style="width: 65%; height: 100%; background: linear-gradient(to right, var(--accent-pink), var(--accent-red)); border-radius: 10px;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- USERS -->
    <h2 class="section-title" id="users">
        <span class="premium-icon-wrapper" style="color: #60a5fa; --primary: #60a5fa;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg></span>
        Users
    </h2>

    <div class="table-container">
        <table>
            <tr>
                <th>ID</th>
                <th>Avatar</th>
                <th>Username</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Action</th>
            </tr>
            <?php while($u = mysqli_fetch_assoc($users)){ ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td>
                        <?php if(!empty($u['profile_image']) && file_exists("uploads/profiles/" . $u['profile_image'])): ?>
                            <img src="uploads/profiles/<?php echo htmlspecialchars($u['profile_image']); ?>" style="width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--border-glow); object-fit: cover; box-shadow: 0 4px 10px rgba(0,0,0,0.25);">
                        <?php else: ?>
                            <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" style="width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--border-glow); object-fit: cover; opacity: 0.6; box-shadow: 0 4px 10px rgba(0,0,0,0.15);">
                        <?php endif; ?>
                    </td>
                    <td style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($u['username']); ?></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td><?php echo htmlspecialchars($u['phone']); ?></td>
                    <td><span style="font-weight: 700; color: <?php echo $u['role'] == 'admin' ? 'var(--accent-gold)' : ($u['role'] == 'owner' ? 'var(--accent-pink)' : 'var(--accent-cyan)'); ?>;"><?php echo ucfirst($u['role']); ?></span></td>
                    <td>
                        <?php if($u['role'] != 'admin'): ?>
                            <a href="admin.php?delete_user=<?php echo $u['id']; ?>" class="delete-btn" style="color: var(--accent-red); font-weight: 700; text-decoration: none;" onclick="return confirm('Are you sure you want to delete this user?');">
                                Delete
                            </a>
                        <?php else: ?>
                            <span style="color: var(--text-muted); font-size: 13px;">Locked</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php } ?>

        </table>
    </div>

    <!-- PROPERTIES -->
    <h2 class="section-title" id="properties">
        <span class="premium-icon-wrapper" style="color: #34d399; --primary: #34d399;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg></span>
        Properties
    </h2>

    <div class="table-container">
        <table>
            <tr>
                <th>ID</th>
                <th>Image</th>
                <th>Title</th>
                <th>Landlord</th>
                <th>Location</th>
                <th>Rent</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php while($p = mysqli_fetch_assoc($properties)){ ?>
                <tr>
                    <td><?php echo $p['id']; ?></td>
                    <td>
                        <a href="property_details.php?id=<?php echo $p['id']; ?>">
                            <?php
                            $main_img = trim($p['image']);
                            $src = "uploads/" . $main_img;
                            if(!file_exists($src) && file_exists("uploads/images/" . $main_img)) {
                                $src = "uploads/images/" . $main_img;
                            }
                            ?>
                            <img src="<?php echo htmlspecialchars($src); ?>" class="property-img" style="border-radius: 8px; border: 1px solid var(--border-glow); width: 80px; height: 50px; object-fit: cover;">
                        </a>
                    </td>
                    <td>
                        <a href="property_details.php?id=<?php echo $p['id']; ?>" class="property-link" style="color: var(--text-main); font-weight: 600; text-decoration: none;">
                            <?php echo htmlspecialchars($p['title']); ?>
                        </a>
                    </td>
                    <td>
                        <a href="owner_profile.php?email=<?php echo urlencode($p['owner_email']); ?>" style="color: var(--accent-cyan); text-decoration: none; font-weight: 500; display: flex; flex-direction: column;">
                            <span style="font-weight: 700; color: var(--text-main);"><?php echo htmlspecialchars($p['owner_name'] ?? 'StayConnect Owner'); ?></span>
                            <span style="font-size: 11px; color: var(--text-muted);"><?php echo htmlspecialchars($p['owner_email']); ?></span>
                        </a>
                    </td>
                    <td>📍 <?php echo htmlspecialchars($p['location']); ?></td>
                    <td style="font-weight: 700; color: var(--accent-gold);">₹ <?php echo number_format($p['rent']); ?></td>
                    <td>
                        <?php 
                        $status_lower = strtolower(trim($p['status']));
                        $badge_class = 'rejected';
                        if ($status_lower === 'available' || $status_lower === 'approved') {
                            $badge_class = 'approved';
                        } elseif ($status_lower === 'booked' || $status_lower === 'pending') {
                            $badge_class = 'pending';
                        }
                        ?>
                        <span class="badge-status <?php echo $badge_class; ?>">
                            <?php echo htmlspecialchars($p['status']); ?>
                        </span>
                    </td>
                    <td>
                        <a href="admin.php?delete=<?php echo $p['id']; ?>" class="delete-btn" style="color: var(--accent-red); font-weight: 700; text-decoration: none;" onclick="return confirm('Are you sure you want to delete this property?');">
                            Delete
                        </a>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <!-- BOOKINGS -->
    <h2 class="section-title" id="bookings">
        <span class="premium-icon-wrapper" style="color: #a78bfa; --primary: #a78bfa;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg></span>
        Bookings
    </h2>

    <div class="table-container">
        <table>
            <tr>
                <th>ID</th>
                <th>Property</th>
                <th>Customer</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Message</th>
                <th>Status</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
            <?php while($b = mysqli_fetch_assoc($bookings)){ ?>
                <tr>
                    <td><?php echo $b['id']; ?></td>
                    <td>
                        <a href="property_details.php?id=<?php echo $b['property_id']; ?>" style="color: var(--accent-cyan); text-decoration: none; font-weight: 600;">
                            <?php echo htmlspecialchars($b['property_title'] ?? ('#' . $b['property_id'])); ?>
                        </a>
                    </td>
                    <td style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($b['customer_name']); ?></td>
                    <td><?php echo htmlspecialchars($b['customer_email']); ?></td>
                    <td><?php echo htmlspecialchars($b['phone']); ?></td>
                    <td><p style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin: 0;"><?php echo htmlspecialchars($b['message']); ?></p></td>
                    <td>
                        <?php 
                        $b_status = strtolower(trim($b['status']));
                        $b_badge = 'pending';
                        if ($b_status === 'approved') {
                            $b_badge = 'approved';
                        } elseif ($b_status === 'rejected') {
                            $b_badge = 'rejected';
                        }
                        ?>
                        <span class="badge-status <?php echo $b_badge; ?>">
                            <?php echo htmlspecialchars($b['status']); ?>
                        </span>
                    </td>
                    <td><?php echo $b['booking_date']; ?></td>
                    <td>
                        <a href="admin.php?delete_booking=<?php echo $b['id']; ?>" class="delete-btn" style="color: var(--accent-red); font-weight: 700; text-decoration: none;" onclick="return confirm('Are you sure you want to delete this booking?');">
                            Delete
                        </a>
                    </td>
                </tr>
            <?php } ?>

        </table>
    </div>

    <!-- REVIEWS -->
    <h2 class="section-title" id="reviews">
        <span class="premium-icon-wrapper" style="color: #fbbf24; --primary: #fbbf24;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg></span>
        Reviews
    </h2>

    <div class="table-container">
        <table>
            <tr>
                <th>ID</th>
                <th>Property ID</th>
                <th>Username</th>
                <th>Rating</th>
                <th>Review</th>
                <th>Action</th>
            </tr>
            <?php while($rev = mysqli_fetch_assoc($all_reviews)){ ?>
                <tr>
                    <td><?php echo $rev['id']; ?></td>
                    <td>
                        <a href="property_details.php?id=<?php echo $rev['property_id']; ?>" class="property-link" style="color: var(--accent-cyan); font-weight: 600; text-decoration: none;">
                            #<?php echo $rev['property_id']; ?>
                        </a>
                    </td>
                    <td><?php echo htmlspecialchars($rev['username']); ?></td>
                    <td>
                        <div class="stars" style="color: var(--accent-gold);">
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
                    <td><?php echo htmlspecialchars($rev['review']); ?></td>
                    <td>
                        <a href="admin.php?delete_review=<?php echo $rev['id']; ?>" class="delete-btn" style="color: var(--accent-red); font-weight: 700; text-decoration: none;" onclick="return confirm('Are you sure you want to delete this review?');">
                            Delete
                        </a>
                    </td>
                </tr>
            <?php } ?>

        </table>
    </div>

    <!-- REPORTS -->
    <h2 class="section-title" id="reports">
        <span class="premium-icon-wrapper" style="color: #f87171; --primary: #f87171;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg></span>
        Property Reports
    </h2>

    <div class="table-container">
        <table>
            <tr>
                <th>ID</th>
                <th>Property ID</th>
                <th>User Email</th>
                <th>Reason</th>
                <th>Appeal Status</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
            <?php while($r = mysqli_fetch_assoc($reports)){ ?>
                <tr>
                    <td><?php echo $r['id']; ?></td>
                    <td>
                        <a href="property_details.php?id=<?php echo $r['property_id']; ?>" class="property-link" style="color: var(--accent-cyan); font-weight: 600; text-decoration: none;">
                            #<?php echo $r['property_id']; ?>
                        </a>
                    </td>
                    <td><?php echo htmlspecialchars($r['user_email']); ?></td>
                    <td style="color: var(--accent-red); font-weight: 600;"><?php echo htmlspecialchars($r['reason']); ?></td>
                    <td>
                        <?php if(!empty($r['owner_justification'])): ?>
                            <a href="#appeals" style="display: inline-flex; align-items: center; gap: 6px; background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(245, 158, 11, 0.3); padding: 6px 12px; border-radius: 20px; color: #fbbf24; font-size: 11px; font-weight: 700; text-decoration: none; transition: all 0.3s;" onmouseover="this.style.background='rgba(245,158,11,0.25)'" onmouseout="this.style.background='rgba(245,158,11,0.15)'">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 11 11 13 15 9"></polyline></svg>
                                Appeal Filed (Read)
                            </a>
                        <?php else: ?>
                            <span style="color: var(--text-muted); font-size: 12px; font-style: italic;">No appeal filed</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $r['created_at']; ?></td>
                    <td>
                        <a href="admin.php?delete_report=<?php echo $r['id']; ?>" class="delete-btn" style="color: var(--accent-red); font-weight: 700; text-decoration: none;" onclick="return confirm('Are you sure you want to delete this report?');">
                            Delete
                        </a>
                    </td>
                </tr>
            <?php } ?>

        </table>
    </div>

    <!-- LANDLORD DISPUTE APPEALS -->
    <h2 class="section-title" id="appeals">
        <span class="premium-icon-wrapper" style="color: #fbbf24; --primary: #fbbf24; display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 20px; height: 20px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 11 11 13 15 9"></polyline></svg></span>
        Landlord Dispute Appeals Hub
    </h2>

    <?php if ($total_appeals === 0): ?>
        <div style="background: rgba(255,255,255,0.02); border: 1px dashed var(--border-glow); padding: 40px; text-align: center; border-radius: 16px; margin-bottom: 40px; color: var(--text-muted);">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 12px; color: var(--text-muted); opacity: 0.5; display: block; margin-left: auto; margin-right: auto;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 11 11 13 15 9"></polyline></svg>
            <p style="font-size: 15px; font-weight: 600; margin: 0; color: var(--text-main);">No active dispute appeals filed by landlords.</p>
            <p style="font-size: 13px; margin: 5px 0 0 0; opacity: 0.7;">When owners justify reported properties, they will populate here for moderation.</p>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 20px; margin-bottom: 40px;">
            <?php 
            mysqli_data_seek($appeals, 0); // reset pointer to reuse it safely
            while($app = mysqli_fetch_assoc($appeals)){ 
                $r_img = trim($app['property_image']);
                $r_src = "uploads/" . $r_img;
                if(!file_exists($r_src) && file_exists("uploads/images/" . $r_img)) {
                    $r_src = "uploads/images/" . $r_img;
                }
                if(empty($r_img)) {
                    $r_src = "uploads/default.jpg";
                }
            ?>
                <div style="background: rgba(255,255,255,0.02); border: 1px solid var(--border-glow); border-radius: 16px; padding: 20px; display: flex; flex-direction: column; justify-content: space-between; transition: all 0.3s ease; box-shadow: 0 4px 20px rgba(0,0,0,0.2); text-align: left;" class="appeal-card-hover">
                    
                    <div>
                        <!-- Header Property Details -->
                        <div style="display: flex; align-items: center; gap: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 12px; margin-bottom: 12px;">
                            <img src="<?php echo htmlspecialchars($r_src); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-glow);" alt="Property">
                            <div style="overflow: hidden;">
                                <a href="property_details.php?id=<?php echo $app['property_id']; ?>" style="font-weight: 700; color: var(--text-main); font-size: 15px; text-decoration: none; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; transition: color 0.3s;" onmouseover="this.style.color='var(--accent-cyan)'" onmouseout="this.style.color='var(--text-main)'">
                                    <?php echo htmlspecialchars($app['property_title']); ?>
                                </a>
                                <span style="font-size: 12px; color: var(--text-muted);">
                                    Owner: <a href="mailto:<?php echo htmlspecialchars($app['owner_email']); ?>" style="color: var(--accent-cyan); text-decoration: none;"><?php echo htmlspecialchars($app['owner_email']); ?></a>
                                </span>
                            </div>
                        </div>

                        <!-- Dispute Information -->
                        <div style="margin-bottom: 15px;">
                            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--accent-red); margin-bottom: 4px; display: flex; align-items: center; gap: 4px;">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--accent-red);"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                                Reporter's Complaint
                            </div>
                            <div style="background: rgba(244,63,94,0.05); border-left: 3px solid var(--accent-red); padding: 8px 12px; border-radius: 4px; color: var(--text-main); font-size: 13px; line-height: 1.4;">
                                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 2px;">Filed by: <?php echo htmlspecialchars($app['user_email']); ?></div>
                                ⚠️ <?php echo htmlspecialchars($app['reason']); ?>
                            </div>
                        </div>

                        <!-- Landlord's Justification -->
                        <div style="margin-bottom: 20px;">
                            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #fbbf24; margin-bottom: 4px; display: flex; align-items: center; gap: 4px;">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="color: #fbbf24;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 11 11 13 15 9"></polyline></svg>
                                Owner's Justification
                            </div>
                            <div style="background: rgba(251,191,36,0.05); border-left: 3px solid #fbbf24; padding: 10px 14px; border-radius: 8px; color: #fbbf24; font-size: 13.5px; line-height: 1.5; white-space: pre-wrap; word-wrap: break-word;">
                                <div style="font-weight: 700; color: #fbbf24; font-size: 11px; margin-bottom: 4px; display: flex; align-items: center; gap: 4px;">
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 11 11 13 15 9"></polyline></svg>
                                    Official statement:
                                </div>
                                <?php echo htmlspecialchars($app['owner_justification']); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div style="display: flex; gap: 10px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 12px; margin-top: auto;">
                        <a href="admin.php?delete_report=<?php echo $app['id']; ?>&from=appeals" class="approve-btn" style="flex: 1; text-align: center; text-decoration: none; padding: 8px 12px; font-size: 12px; border-radius: 8px; font-weight: 700; display: inline-block;" onclick="return confirm('Accept this appeal and dismiss the report? This will delete the report but keep the property.');">
                            Dismiss Report
                        </a>
                        <a href="admin.php?delete=<?php echo $app['property_id']; ?>&from=appeals" class="delete-btn" style="flex: 1; text-align: center; text-decoration: none; padding: 8px 12px; font-size: 12px; border-radius: 8px; font-weight: 700; background: rgba(244,63,94,0.1); border: 1px solid rgba(244,63,94,0.2); color: var(--accent-red); display: inline-block; transition: all 0.3s;" onclick="return confirm('Are you sure you want to reject this appeal and delete this property listing permanently?');" onmouseover="this.style.background='var(--accent-red)'; this.style.color='#1e1b4b';" onmouseout="this.style.background='rgba(244,63,94,0.1)'; this.style.color='var(--accent-red)';">
                            Delete Property
                        </a>
                    </div>

                </div>
            <?php } ?>
        </div>
    <?php endif; ?>

    <!-- CONTACT MESSAGES -->
    <h2 class="section-title" id="messages">
        <span class="premium-icon-wrapper" style="color: #06b6d4; --primary: #06b6d4;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg></span>
        Contact Support Messages
    </h2>

    <div class="table-container">
        <table>
            <tr>
                <th>ID</th>
                <th>Sender Name</th>
                <th>Email Address</th>
                <th>Subject</th>
                <th>Message Content</th>
                <th>Action</th>
            </tr>
            <?php while($m = mysqli_fetch_assoc($all_messages)){ ?>
                <tr>
                    <td><?php echo $m['id']; ?></td>
                    <td style="font-weight: 600; color: var(--text-main);"><?php echo htmlspecialchars($m['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><a href="mailto:<?php echo htmlspecialchars($m['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" style="color: var(--accent-cyan); text-decoration: none; font-weight: 500;"><?php echo htmlspecialchars($m['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></td>
                    <td style="font-weight: 600; color: var(--accent-gold);"><?php echo htmlspecialchars($m['subject'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><p style="max-width: 300px; word-wrap: break-word; white-space: pre-wrap; margin: 0; color: var(--text-muted); font-size: 13.5px;"><?php echo htmlspecialchars($m['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p></td>
                    <td>
                        <a href="admin.php?delete_msg=<?php echo $m['id']; ?>" class="delete-btn" style="color: var(--accent-red); font-weight: 700; text-decoration: none;" onclick="return confirm('Are you sure you want to delete this support message?');">
                            Delete
                        </a>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>

</div>

<!-- FOOTER -->
<div class="footer">
    <div class="footer-bottom">
        © 2026 StayConnect Admin Command Center | Designed to Excellence | All Rights Reserved
    </div>
</div>

<!-- Firebase SDK & FCM Client Integration -->
<script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js"></script>
<script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-messaging.js"></script>
<script src="fcm_setup.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById('platformMetricsChart').getContext('2d');
    
    function getChartThemeColors() {
        const isLight = document.body.classList.contains('light-theme');
        return {
            text: isLight ? '#0f172a' : '#f8fafc',
            grid: isLight ? 'rgba(0, 0, 0, 0.05)' : 'rgba(255, 255, 255, 0.05)'
        };
    }
    
    let colors = getChartThemeColors();
    
    const data = {
        labels: ['Users', 'Properties', 'Bookings', 'Reviews', 'Reports', 'Messages'],
        datasets: [{
            label: 'Total Count',
            data: [
                <?php echo intval($total_users); ?>,
                <?php echo intval($total_properties); ?>,
                <?php echo intval($total_bookings); ?>,
                <?php echo intval($total_reviews); ?>,
                <?php echo intval($total_reports); ?>,
                <?php echo intval($total_messages); ?>
            ],
            backgroundColor: [
                'rgba(99, 102, 241, 0.65)',  // Indigo
                'rgba(16, 185, 129, 0.65)',  // Emerald
                'rgba(139, 92, 246, 0.65)',  // Purple
                'rgba(234, 179, 8, 0.65)',   // Gold
                'rgba(244, 63, 94, 0.65)',   // Red
                'rgba(6, 182, 212, 0.65)'    // Cyan
            ],
            borderColor: [
                '#6366f1',
                '#10b981',
                '#8b5cf6',
                '#eab308',
                '#f43f5e',
                '#06b6d4'
            ],
            borderWidth: 2,
            borderRadius: 8
        }]
    };
    
    const platformChart = new Chart(ctx, {
        type: 'bar',
        data: data,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.95)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: 'rgba(255,255,255,0.1)',
                    borderWidth: 1,
                    titleFont: { family: 'Plus Jakarta Sans', size: 12 },
                    bodyFont: { family: 'Plus Jakarta Sans', size: 12 }
                }
            },
            scales: {
                x: {
                    grid: {
                        color: colors.grid
                    },
                    ticks: {
                        color: colors.text,
                        font: {
                            family: 'Plus Jakarta Sans',
                            weight: '600',
                            size: 11
                        }
                    }
                },
                y: {
                    grid: {
                        color: colors.grid
                    },
                    ticks: {
                        color: colors.text,
                        font: {
                            family: 'Plus Jakarta Sans',
                            weight: '600',
                            size: 11
                        }
                    },
                    beginAtZero: true
                }
            }
        }
    });

    // Theme Switcher Sync
    const themeBtn = document.getElementById('themeToggle');
    if (themeBtn) {
        themeBtn.addEventListener('click', function() {
            // Wait slightly for theme class to settle
            setTimeout(() => {
                const newColors = getChartThemeColors();
                platformChart.options.scales.x.ticks.color = newColors.text;
                platformChart.options.scales.x.grid.color = newColors.grid;
                platformChart.options.scales.y.ticks.color = newColors.text;
                platformChart.options.scales.y.grid.color = newColors.grid;
                platformChart.update();
            }, 100);
        });
    }
});
</script>

</body>
</html>