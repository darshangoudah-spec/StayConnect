<?php
session_start();

if(!isset($_SESSION['username'])){
    header("Location: login.html");
    exit();
}

$role = strtolower(trim($_SESSION['role'] ?? ''));
if($role !== 'customer'){
    header("Location: login.html");
    exit();
}
$username = $_SESSION['username'];
$email = $_SESSION['email'] ?? '';

// Fetch profile image from database
include "config.php";

$user_query = mysqli_query($conn, "SELECT profile_image FROM users WHERE email='$email'");
$profile_image = '';
if($user_query && mysqli_num_rows($user_query) > 0) {
    $user_data = mysqli_fetch_assoc($user_query);
    $profile_image = $user_data['profile_image'] ?? '';
}
$user_initial = strtoupper(substr($username, 0, 1));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - StayConnect</title>
    
    <link rel="stylesheet" href="style.css?v=12">
    <script src="theme.js?v=12"></script>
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
            <a href="customer_dashboard.php" class="login-btn">Home</a>
            <a href="customer_about.php" class="login-btn">About</a>
            <a href="view_properties.php" class="register-btn">Explore</a>
            <a href="favorites.php" class="btn-primary">Favorites</a>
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
                    <div class="hero-slide active" style="background-image: url('https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?auto=format&fit=crop&w=1600&q=80'); filter: brightness(0.55);"></div>
                    <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=1600&q=80'); filter: brightness(0.55);"></div>
                    <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=1600&q=80'); filter: brightness(0.55);"></div>
                </div>
                <div class="hero-slider-overlay">
                    <h2 style="font-size: 24px; font-weight: 800; color: var(--text-main); margin-bottom: 8px; text-shadow: 0 2px 10px rgba(0,0,0,0.7); position: relative; z-index: 2;">Discover Verified Premium Accommodations</h2>
                    <p style="color: var(--text-muted); font-size: 14px; max-width: 800px; line-height: 1.5; text-shadow: 0 1px 5px rgba(0,0,0,0.7); position: relative; z-index: 2; margin-bottom: 0;">Filter luxury homes, verified co-living PGs, and affordable campus hostels. Book stays instantly with real-time FCM booking updates and integrated live landlord chats.</p>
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

            <div class="card c-explore">
                <div class="card-top">
                    <div class="icon-badge">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; color: var(--accent-cyan);"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </div>
                    <h3>Find Stays</h3>
                    <p>Search modern homes, PGs, and hostels. Filter by budget, local proximity landmarks, and premium amenities.</p>
                </div>
                <a href="view_properties.php" class="card-btn">
                    Explore Now
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </a>
            </div>

            <div class="card c-fav">
                <div class="card-top">
                    <div class="icon-badge">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; color: var(--accent-red);"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                    </div>
                    <h3>Favorites</h3>
                    <p>View your saved premium properties. Contrast rent rates, proximity specs, and check booking availability.</p>
                </div>
                <a href="favorites.php" class="card-btn">
                    Open Saved
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </a>
            </div>

            <div class="card c-history">
                <div class="card-top">
                    <div class="icon-badge">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; color: var(--accent-teal);"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    </div>
                    <h3>My Bookings</h3>
                    <p>Track your active reservation inquiries, verify landlord replies, and access approved stay information.</p>
                </div>
                <a href="booking_history.php" class="card-btn">
                    Check Status
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </a>
            </div>

        </div>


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
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 20px; margin-bottom: 15px;">
                        <div style="background: rgba(255,255,255,0.02); padding: 12px; border-radius: 10px; text-align: center; border: 1px solid var(--border-glow);">
                            <span style="font-size: 11px; color: var(--text-muted); font-weight: 700; text-transform: uppercase;">Security Escrow</span>
                            <div id="escrow-val" style="font-size: 18px; font-weight: 800; color: var(--text-main); margin-top: 4px;">₹20,000</div>
                        </div>
                        <div style="background: rgba(6,182,212,0.05); padding: 12px; border-radius: 10px; text-align: center; border: 1px solid rgba(6,182,212,0.2);">
                            <span style="font-size: 11px; color: var(--accent-cyan); font-weight: 700; text-transform: uppercase;">Total Lease Est.</span>
                            <div id="total-lease" style="font-size: 18px; font-weight: 800; color: var(--accent-cyan); margin-top: 4px;">₹60,000</div>
                        </div>
                    </div>
                    
                    <!-- EXPLANATION INFO SECTION -->
                    <div style="background: rgba(6, 182, 212, 0.03); border: 1px solid rgba(6, 182, 212, 0.15); padding: 12px 15px; border-radius: 12px; font-size: 12px; color: var(--text-muted); line-height: 1.5; display: flex; gap: 10px; align-items: flex-start;">
                        <span style="font-size: 15px; color: var(--accent-cyan); line-height: 1;">ℹ️</span>
                        <div>
                            <strong style="color: var(--text-main); font-weight: 700; display: block; margin-bottom: 2px;">Calculator Breakdown</strong>
                            <span><strong>Security Escrow</strong> is a standard refundable deposit calculated as <strong>2 × Monthly Rent</strong>. <strong>Total Lease Est.</strong> is the cumulative rent calculated as <strong>Monthly Rent × Months of Stay</strong>.</span>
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
                    
                    <div style="display: flex; flex-direction: column; gap: 15px;">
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
                <p><a href="customer_dashboard.php">Home</a></p>
                <p><a href="customer_about.php">About</a></p>
                <p><a href="view_properties.php">Explore</a></p>
                <p><a href="favorites.php">Favorites</a></p>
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

</body>
</html>