<?php
session_start();
$role = strtolower(trim($_SESSION['role'] ?? 'guest'));
if($role === 'owner'){
    header("Location: owner_about.php");
    exit();
} else if($role === 'customer'){
    header("Location: customer_about.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - StayConnect</title>
    <link rel="stylesheet" href="style.css?v=12">
    <script src="theme.js?v=12"></script>
    <style>
        .about-hero-image {
            width: 100%;
            height: 480px;
            object-fit: cover;
            border-radius: 24px;
            margin-bottom: 40px;
            border: 1px solid var(--border-glow);
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.45);
            transition: transform 0.5s ease;
        }
        .about-hero-image:hover {
            transform: scale(1.01);
        }
        .about-split-container {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 40px;
            align-items: center;
        }
        .about-split-image {
            width: 100%;
            height: 320px;
            object-fit: cover;
            border-radius: 20px;
            border: 1px solid var(--border-glow);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
        }
        .about-split-image:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
        }
        .about-section-title {
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 25px;
            background: linear-gradient(135deg, #ffd700 0%, #ff7e5f 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        @media (max-width: 992px) {
            .about-split-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            .about-hero-image {
                height: 320px;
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
        <a href="index.php" class="login-btn">Home</a>
        <a href="about.php" class="login-btn">About</a>
        <a href="contact.php" class="login-btn">Contact</a>
        <?php if($role !== 'guest'): ?>
            <a href="dashboard.php" class="login-btn">Dashboard</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        <?php else: ?>
            <a href="login.html" class="register-btn">Login</a>
            <a href="register.html" class="register-btn">Register</a>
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
        <span class="premium-icon-wrapper" style="color: #a78bfa; --primary: #a78bfa;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg></span>
        About StayConnect
    </h1>

    <!-- 4K Ultra-HD Banner -->
    <img src="https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=2000&q=80" alt="StayConnect Ultra-HD Premium Estate" class="about-hero-image">

    <!-- PREMIUM PLATFORM STATS GRID -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 50px;">
        <div class="box" style="padding: 25px; text-align: center; border-color: rgba(99, 102, 241, 0.2); background: rgba(99, 102, 241, 0.02); box-shadow: 0 10px 30px rgba(99, 102, 241, 0.05); transition: all 0.3s ease;">
            <h2 style="font-size: 36px; font-weight: 800; color: var(--primary); margin-bottom: 5px; text-shadow: 0 0 15px rgba(99, 102, 241, 0.3);">99.8%</h2>
            <p style="font-size: 13px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Customer Satisfaction</p>
        </div>
        <div class="box" style="padding: 25px; text-align: center; border-color: rgba(16, 185, 129, 0.2); background: rgba(16, 185, 129, 0.02); box-shadow: 0 10px 30px rgba(16, 185, 129, 0.05); transition: all 0.3s ease;">
            <h2 style="font-size: 36px; font-weight: 800; color: var(--accent-emerald); margin-bottom: 5px; text-shadow: 0 0 15px rgba(16, 185, 129, 0.3);">500+</h2>
            <p style="font-size: 13px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Verified Properties</p>
        </div>
        <div class="box" style="padding: 25px; text-align: center; border-color: rgba(6, 182, 212, 0.2); background: rgba(6, 182, 212, 0.02); box-shadow: 0 10px 30px rgba(6, 182, 212, 0.05); transition: all 0.3s ease;">
            <h2 style="font-size: 36px; font-weight: 800; color: var(--accent-cyan); margin-bottom: 5px; text-shadow: 0 0 15px rgba(6, 182, 212, 0.3);">2,000+</h2>
            <p style="font-size: 13px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">Active Happy Tenants</p>
        </div>
        <div class="box" style="padding: 25px; text-align: center; border-color: rgba(234, 179, 8, 0.2); background: rgba(234, 179, 8, 0.02); box-shadow: 0 10px 30px rgba(234, 179, 8, 0.05); transition: all 0.3s ease;">
            <h2 style="font-size: 36px; font-weight: 800; color: var(--accent-gold); margin-bottom: 5px; text-shadow: 0 0 15px rgba(234, 179, 8, 0.3);">Instant</h2>
            <p style="font-size: 13px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); letter-spacing: 0.5px;">FCM Push Notifications</p>
        </div>
    </div>

    <!-- Mission & Vision Section -->
    <div class="box about-box" style="margin-bottom: 50px; padding: 40px;">
        <div class="about-split-container">
            <div>
                <h2 class="about-section-title">
                    <span class="premium-icon-wrapper" style="color: var(--accent-gold); --primary: var(--accent-gold);"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg></span>
                    Our Vision & Mission
                </h2>
                <p style="font-size: 16px; line-height: 1.8; color: var(--text-muted); margin-bottom: 20px;">
                    At <strong>StayConnect</strong>, our mission is to eliminate the friction, complexity, and anxiety of finding and securing quality accommodation. We believe that a home is more than just four walls—it is the foundation of your success, comfort, and peace of mind.
                </p>
                <p style="font-size: 16px; line-height: 1.8; color: var(--text-muted); margin-bottom: 20px;">
                    By connecting property owners and customers directly through our smart, secure web-based property rental system, we remove intermediaries and build pure trust. Whether you are a student moving to a new city, a family seeking a spacious villa, or an owner looking to list hostels and PGs, we empower you with the tools you need to make decisions confidently.
                </p>
                <div style="display: flex; gap: 15px; margin-top: 25px;">
                    <a href="register.html" class="btn-primary">Browse Properties</a>
                    <a href="contact.php" class="btn-secondary">Get in Touch</a>
                </div>
            </div>
            <div style="text-align: center;">
                <img src="https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=1000&q=80" alt="Luxurious StayConnect Interior" class="about-split-image">
            </div>
        </div>
    </div>

    <!-- OUR CORE VALUES SECTION -->
    <div class="box about-box" style="margin-bottom: 50px; padding: 40px; background: rgba(15, 23, 42, 0.45);">
        <h2 class="about-section-title" style="justify-content: center; margin-bottom: 40px;">
            <span class="premium-icon-wrapper" style="color: var(--accent-pink); --primary: var(--accent-pink);"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg></span>
            Our Foundation Core Values
        </h2>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px;">
            <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-glow); padding: 25px; border-radius: 16px; transition: transform 0.3s ease;" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='translateY(0)'">
                <h3 style="font-size: 18px; font-weight: 700; color: var(--accent-pink); margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                    🛡️ Cryptographic Security
                </h3>
                <p style="font-size: 14px; line-height: 1.6; color: var(--text-muted);">
                    We implement standard bcrypt passwords hashing and global CSRF validation tokens. Our system auto-provisions data nodes to keep stay records fully isolated and secure.
                </p>
            </div>

            <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-glow); padding: 25px; border-radius: 16px; transition: transform 0.3s ease;" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='translateY(0)'">
                <h3 style="font-size: 18px; font-weight: 700; color: var(--accent-cyan); margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                    🤝 Direct Relationships
                </h3>
                <p style="font-size: 14px; line-height: 1.6; color: var(--text-muted);">
                    We completely bypass intermediate listing brokers and middleman commission structures. Landlords and tenants converse directly using instant support and direct communication channels.
                </p>
            </div>

            <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-glow); padding: 25px; border-radius: 16px; transition: transform 0.3s ease;" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='translateY(0)'">
                <h3 style="font-size: 18px; font-weight: 700; color: var(--accent-gold); margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                    💎 Premium Vetting Rules
                </h3>
                <p style="font-size: 14px; line-height: 1.6; color: var(--text-muted);">
                    Every single listed home, PG, or hostel is double-checked and vetted by administration command nodes to guarantee absolute geographical, visual, and financial authenticity.
                </p>
            </div>
        </div>
    </div>

    <!-- TAILORED PLATFORM BENEFIT ECOSYSTEMS -->
    <div class="box about-box" style="margin-bottom: 50px; padding: 40px; background: rgba(99, 102, 241, 0.05); border: 1px solid rgba(99, 102, 241, 0.15);">
        <h2 class="about-section-title" style="justify-content: center; margin-bottom: 40px;">
            <span class="premium-icon-wrapper" style="color: var(--accent-cyan); --primary: var(--accent-cyan);"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></span>
            Dedicated Support Ecosystems
        </h2>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 30px;">
            <!-- CUSTOMER Renters Block -->
            <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-glow); padding: 30px; border-radius: 20px; text-align: left; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <h3 style="font-size: 20px; font-weight: 800; color: var(--accent-cyan); margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                        👤 Renters & Customers
                    </h3>
                    <p style="font-size: 14.5px; line-height: 1.7; color: var(--text-muted); margin-bottom: 20px;">
                        StayConnect is designed to make finding premium student hostels, PG rooms, and luxury apartments incredibly straightforward. 
                    </p>
                    <ul style="padding-left: 20px; color: var(--text-muted); font-size: 13.5px; line-height: 1.8; margin-bottom: 25px; list-style-type: square;">
                        <li style="margin-bottom: 8px;">🔍 **Smart Directory Search:** Filter verified properties by rate, room counts, and geolocation coordinates.</li>
                        <li style="margin-bottom: 8px;">💬 **Direct Owner Chat:** Text property operators directly to clarify rules, amenities, or lease structures.</li>
                        <li style="margin-bottom: 8px;">❤️ **Bookmark Catalog:** Keep track of your favorite properties and book them seamlessly.</li>
                        <li style="margin-bottom: 8px;">📊 **Side-by-Side Comparison:** Compare listing specifications side-by-side.</li>
                    </ul>
                </div>
                <a href="register.html" class="btn-primary" style="display: inline-block; text-align: center; text-decoration: none; font-size: 13px; font-weight: 700; width: 100%; border-radius: 10px; padding: 12px 20px;">Get Tenant Account</a>
            </div>

            <!-- PROPERTY OWNERS / Landlords Block -->
            <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--border-glow); padding: 30px; border-radius: 20px; text-align: left; display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <h3 style="font-size: 20px; font-weight: 800; color: #fbbf24; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                        🏠 Landlords & Owners
                    </h3>
                    <p style="font-size: 14.5px; line-height: 1.7; color: var(--text-muted); margin-bottom: 20px;">
                        StayConnect empowers property managers to streamline listing views, booking audits, and tenant communications.
                    </p>
                    <ul style="padding-left: 20px; color: var(--text-muted); font-size: 13.5px; line-height: 1.8; margin-bottom: 25px; list-style-type: square;">
                        <li style="margin-bottom: 8px;">📈 **Real-Time Bookings Control:** Securely review and approve or reject booking queries with a single tap.</li>
                        <li style="margin-bottom: 8px;">🔔 **Firebase Push Gateway:** Receive instant push alerts on reservation query updates.</li>
                        <li style="margin-bottom: 8px;">🛡️ **Dispute Appeals Center:** Submit justification statements directly to administrators to resolve flagged complaints.</li>
                        <li style="margin-bottom: 8px;">💎 **Premium Vetting Badges:** Secure verified badges from administrators by uploading authentic property details.</li>
                    </ul>
                </div>
                <a href="register.html" class="btn-secondary" style="display: inline-block; text-align: center; text-decoration: none; font-size: 13px; font-weight: 700; width: 100%; border-radius: 10px; padding: 12px 20px; border: 1px solid #fbbf24; color: #fbbf24; background: transparent; transition: all 0.3s;" onmouseover="this.style.background='#fbbf24'; this.style.color='#1e1b4b';" onmouseout="this.style.background='transparent'; this.style.color='#fbbf24';">Get Landlord Account</a>
            </div>
        </div>
    </div>

    <!-- Technological Pillars Section -->
    <h2 class="about-section-title" style="justify-content: center; margin-top: 60px; margin-bottom: 30px;">
        <span class="premium-icon-wrapper" style="color: var(--accent-cyan); --primary: var(--accent-cyan);"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><polygon points="6 2 18 2 18 6 6 6"></polygon><rect x="3" y="6" width="18" height="16" rx="2"></rect><line x1="10" y1="12" x2="14" y2="12"></line></svg></span>
        StayConnect Technological Pillars
    </h2>

    <div class="cards" style="margin-bottom: 60px;">
        <!-- PILLAR 1: Real-time FCM Notifications -->
        <div class="card c-add">
            <div class="card-top">
                <div class="icon-badge">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; color: var(--accent-pink);"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                </div>
                <h3>FCM Push Notifications</h3>
                <p style="margin-top: 10px;">
                    Powered by Firebase Cloud Messaging. StayConnect features a robust notification gateway that keeps customers, owners, and system administrators aligned. Receive real-time push notifications the exact second a booking is requested, approved, rejected, or reported.
                </p>
            </div>
        </div>

        <!-- PILLAR 2: Direct Messaging Chat Portal -->
        <div class="card c-chat">
            <div class="card-top">
                <div class="icon-badge">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; color: var(--accent-cyan);"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                </div>
                <h3>Instant Live Chat</h3>
                <p style="margin-top: 10px;">
                    Say goodbye to middleman fees. Our integrated instant messaging channel enables tenants to converse directly with property owners. Request site visits, discuss custom pricing packages, and negotiate guidelines in a private, encrypted environment.
                </p>
            </div>
        </div>

        <!-- PILLAR 3: Smart Property Comparison -->
        <div class="card c-view">
            <div class="card-top">
                <div class="icon-badge">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; color: var(--accent-purple);"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                </div>
                <h3>Side-by-Side Metrics</h3>
                <p style="margin-top: 10px;">
                    Make decisions with analytical clarity. Compare multiple homes, PGs, or hostels side-by-side using our advanced comparison engine. Contrast monthly rental rates, security deposits, geographical proximity, student reviews, and specific amenities.
                </p>
            </div>
        </div>

        <!-- PILLAR 4: Centralized Trust & Moderation -->
        <div class="card c-admin">
            <div class="card-top">
                <div class="icon-badge">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; color: var(--accent-gold);"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                </div>
                <h3>Secure Moderation Panel</h3>
                <p style="margin-top: 10px;">
                    Safety is our primary concern. With our central administration portal, stay listings undergo comprehensive vetting checks. Tenants can safely report violations, flag fraudulent ads, and leverage double-hashed credential protocols to guarantee secure booking.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- FOOTER -->
<div class="footer">
    <div class="footer-container">
        <div class="footer-col">
            <h2>StayConnect</h2>
            <p>Find homes, PGs, and hostels easily with modern booking and communication features.</p>
        </div>

        <div class="footer-col">
            <h3>Quick Links</h3>
            <p><a href="index.php">Home</a></p>
            <p><a href="about.php">About</a></p>
            <p><a href="view_properties.php">Explore Properties</a></p>
            <p><a href="contact.php">Contact</a></p>
        </div>

        <div class="footer-col">
            <h3>Services</h3>
            <p>Property Upload</p>
            <p>Booking System</p>
            <p>Favorites</p>
            <p>Live Chat</p>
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