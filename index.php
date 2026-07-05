<?php
session_start();
$role = strtolower(trim($_SESSION['role'] ?? 'guest'));
if ($role === 'owner') {
    header("Location: owner_dashboard.php");
    exit();
} else if ($role === 'customer') {
    header("Location: customer_dashboard.php");
    exit();
} else if ($role === 'admin') {
    header("Location: admin.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StayConnect | Premium Property Rental & Booking</title>
    <link rel="stylesheet" href="style.css?v=12">
    <script src="theme.js?v=12"></script>
</head>
<body>

    <!-- NAVBAR -->
    <div class="navbar">
        <!-- LOGO -->
        <div class="logo" style="display: flex; align-items: center; gap: 8px;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width: 22px; height: 22px; color: var(--accent-gold); flex-shrink: 0;"><path d="M2 4l3 12h14l3-12-6 7-4-7-4 7-6-7z"></path><path d="M3 20h18"></path></svg>
            StayConnect
        </div>

        <div class="nav-links" style="display: flex; align-items: center; gap: 15px;">
            <a href="index.php" class="login-btn">Home</a>
            <a href="about.php" class="login-btn">About</a>
            <a href="contact.php" class="login-btn">Contact</a>
            
            <!-- AUTH BUTTONS -->
            <a href="login.html" class="register-btn">Login</a>
            <a href="register.html" class="register-btn">Register</a>

            <!-- THEME TOGGLE -->
            <button class="theme-toggle-btn" id="themeToggle" onclick="toggleTheme()" title="Theme Switcher">
                <svg id="sunIcon" style="display:none; width: 18px; height: 18px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
                <svg id="moonIcon" style="display:none; width: 18px; height: 18px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
            </button>
        </div>
    </div>

    <!-- HERO SECTION -->
    <section class="hero">
        <div class="hero-text">
            <h1 style="line-height: 1.2; margin-bottom: 20px;">
                Find Your Perfect <br><span style="color: var(--accent-gold); text-shadow: 0 0 20px rgba(245,158,11,0.2);">Premium Stay</span>
            </h1>
            <p style="font-size: 16px; line-height: 1.6; margin-bottom: 30px; color: var(--text-muted);">
                Discover high-end homes, verified PGs, and modern student hostels on StayConnect.
                Book comfortable stays easily with real-time FCM updates, interactive direct live chat, and smart comparison metrics.
            </p>

            <div class="hero-buttons" style="margin-bottom: 40px;">
                <a href="register.html" class="btn-primary">Get Started</a>
                <a href="register.html" class="btn-secondary" style="margin-left: 15px;">Browse Stays</a>
            </div>

            <!-- INTERACTIVE STATS COUNTER -->
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 25px;">
                <div>
                    <h3 style="color: var(--accent-gold); font-size: 26px; font-weight: 800; margin-bottom: 5px;">1,200+</h3>
                    <p style="color: var(--text-muted); font-size: 13px;">Stays Listed</p>
                </div>
                <div>
                    <h3 style="color: #60a5fa; font-size: 26px; font-weight: 800; margin-bottom: 5px;">98%</h3>
                    <p style="color: var(--text-muted); font-size: 13px;">Happy Renters</p>
                </div>
                <div>
                    <h3 style="color: #34d399; font-size: 26px; font-weight: 800; margin-bottom: 5px;">500+</h3>
                    <p style="color: var(--text-muted); font-size: 13px;">Verified Owners</p>
                </div>
            </div>
        </div>

        <div class="hero-image">
            <img src="https://images.unsplash.com/photo-1564013799919-ab600027ffc6" alt="Premium Modern Home" style="box-shadow: 0 20px 40px rgba(0,0,0,0.4); border-radius: 24px;">
        </div>
    </section>

    <!-- BROWSE BY CATEGORIES -->
    <section class="showcase" style="padding-top: 40px; padding-bottom: 40px;">
        <h2 class="section-title">
            <span class="premium-icon-wrapper" style="color: #60a5fa; --primary: #60a5fa;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect></svg></span>
            Browse by Category
        </h2>
        
        <div class="showcase-grid">
            <!-- CATEGORY 1 -->
            <div class="box showcase-card">
                <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c" alt="Luxury Family Villa">
                <div class="showcase-content">
                    <h3>Premium Homes</h3>
                    <p style="margin-bottom: 15px;">Spacious luxury apartments and individual villas ideal for families and professionals.</p>
                    <a href="register.html" class="btn-primary" style="display: inline-block; padding: 8px 18px; font-size: 13px; text-decoration: none;">Explore Villas</a>
                </div>
            </div>

            <!-- CATEGORY 2 -->
            <div class="box showcase-card">
                <img src="https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af" alt="Modern PG room">
                <div class="showcase-content">
                    <h3>Verified PGs</h3>
                    <p style="margin-bottom: 15px;">Fully furnished co-living spaces with premium amenities, meals, and high-speed Wi-Fi.</p>
                    <a href="register.html" class="btn-primary" style="display: inline-block; padding: 8px 18px; font-size: 13px; text-decoration: none;">Explore PGs</a>
                </div>
            </div>

            <!-- CATEGORY 3 -->
            <div class="box showcase-card">
                <img src="https://images.unsplash.com/photo-1555854877-bab0e564b8d5" alt="Premium Student Hostel">
                <div class="showcase-content">
                    <h3>Smart Hostels</h3>
                    <p style="margin-bottom: 15px;">Safe, secure, and affordable hostels located directly next to elite college campus hubs.</p>
                    <a href="register.html" class="btn-primary" style="display: inline-block; padding: 8px 18px; font-size: 13px; text-decoration: none;">Explore Hostels</a>
                </div>
            </div>
        </div>
    </section>

    <!-- DEDICATED SECTIONS FOR OWNERS AND CUSTOMERS -->
    <section class="showcase" style="padding-top: 40px; padding-bottom: 40px; background: rgba(99, 102, 241, 0.03); border-top: 1px solid rgba(255,255,255,0.02); border-bottom: 1px solid rgba(255,255,255,0.02);">
        <h2 class="section-title">
            <span class="premium-icon-wrapper" style="color: #a78bfa; --primary: #a78bfa;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></span>
            Tailored Member Ecosystems
        </h2>

        <div class="showcase-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 30px; margin-top: 25px;">
            <!-- CUSTOMER Renters Card -->
            <div class="box" style="padding: 35px; border-radius: 20px; text-align: left; display: flex; flex-direction: column; justify-content: space-between; background: rgba(255,255,255,0.01); border: 1px solid var(--border-glow);">
                <div>
                    <h3 style="font-size: 20px; font-weight: 800; color: var(--accent-cyan); margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                        👤 Renters & Customers
                    </h3>
                    <p style="font-size: 14.5px; line-height: 1.7; color: var(--text-muted); margin-bottom: 20px;">
                        StayConnect is designed to make finding premium student hostels, PG rooms, and luxury apartments incredibly straightforward. 
                    </p>
                    <ul style="padding-left: 20px; color: var(--text-muted); font-size: 13.5px; line-height: 1.8; margin-bottom: 25px;">
                        <li style="margin-bottom: 8px;">🔍 **Smart Directory Search:** Filter verified properties by rate, room counts, and geolocation coordinates.</li>
                        <li style="margin-bottom: 8px;">💬 **Direct Owner Chat:** Text property operators directly to clarify rules, amenities, or lease structures.</li>
                        <li style="margin-bottom: 8px;">❤️ **Bookmark Catalog:** Keep track of your favorite properties and book them seamlessly.</li>
                        <li style="margin-bottom: 8px;">📊 **Side-by-Side Comparison:** Compare listing specifications side-by-side.</li>
                    </ul>
                </div>
                <a href="register.html" class="btn-primary" style="display: inline-block; text-align: center; text-decoration: none; font-size: 13px; font-weight: 700; width: 100%; padding: 12px 20px; border-radius: 10px;">Get Tenant Account</a>
            </div>

            <!-- PROPERTY OWNERS / Landlords Card -->
            <div class="box" style="padding: 35px; border-radius: 20px; text-align: left; display: flex; flex-direction: column; justify-content: space-between; background: rgba(255,255,255,0.01); border: 1px solid var(--border-glow);">
                <div>
                    <h3 style="font-size: 20px; font-weight: 800; color: #fbbf24; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                        🏠 Landlords & Owners
                    </h3>
                    <p style="font-size: 14.5px; line-height: 1.7; color: var(--text-muted); margin-bottom: 20px;">
                        StayConnect empowers property managers to streamline listing views, booking audits, and tenant communications.
                    </p>
                    <ul style="padding-left: 20px; color: var(--text-muted); font-size: 13.5px; line-height: 1.8; margin-bottom: 25px;">
                        <li style="margin-bottom: 8px;">📈 **Real-Time Bookings Control:** Securely review and approve or reject booking queries with a single tap.</li>
                        <li style="margin-bottom: 8px;">🔔 **Firebase Push Gateway:** Receive instant push alerts on reservation query updates.</li>
                        <li style="margin-bottom: 8px;">🛡️ **Dispute Appeals Center:** Submit justification statements directly to administrators to resolve flagged complaints.</li>
                        <li style="margin-bottom: 8px;">💎 **Premium Vetting Badges:** Secure verified badges from administrators by uploading authentic property details.</li>
                    </ul>
                </div>
                <a href="register.html" class="btn-secondary" style="display: inline-block; text-align: center; text-decoration: none; font-size: 13px; font-weight: 700; width: 100%; padding: 12px 20px; border-radius: 10px; border: 1px solid #fbbf24; color: #fbbf24; background: transparent; transition: all 0.3s;" onmouseover="this.style.background='#fbbf24'; this.style.color='#1e1b4b';" onmouseout="this.style.background='transparent'; this.style.color='#fbbf24';">Get Landlord Account</a>
            </div>
        </div>
    </section>

    <!-- CORE FEATURES SECTION -->
    <section class="features" style="padding-top: 40px; padding-bottom: 40px;">
        <h2 class="section-title">
            <span class="premium-icon-wrapper" style="color: #34d399; --primary: #34d399;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></span>
            Why Choose StayConnect?
        </h2>

        <div class="feature-grid">
            <!-- FEATURE 1 -->
            <div class="box feature-card">
                <h1 style="font-size: 40px; margin-bottom: 10px;">🔔</h1>
                <h3>Instant FCM Alerts</h3>
                <p>Get notified in real-time about booking request approvals, customer messages, and dashboard metrics.</p>
            </div>

            <!-- FEATURE 2 -->
            <div class="box feature-card">
                <h1 style="font-size: 40px; margin-bottom: 10px;">💬</h1>
                <h3>Live Chat Portal</h3>
                <p>Communicate instantly with property owners, resolve doubts about listings, and discuss terms directly.</p>
            </div>

            <!-- FEATURE 3 -->
            <div class="box feature-card">
                <h1 style="font-size: 40px; margin-bottom: 10px;">📊</h1>
                <h3>Smart Comparison</h3>
                <p>Compare rent rates, detailed specifications, ratings, and locations side-by-side on our platform.</p>
            </div>

            <!-- FEATURE 4 -->
            <div class="box feature-card">
                <h1 style="font-size: 40px; margin-bottom: 10px;">❤️</h1>
                <h3>Favorites Catalog</h3>
                <p>Bookmark your preferred hostels, PGs, and houses to easily view, track, or book them later.</p>
            </div>
        </div>
    </section>

    <!-- POPULAR PROPERTIES SHOWCASE -->
    <section class="showcase" style="padding-top: 40px; padding-bottom: 40px;">
        <h2 class="section-title">
            <span class="premium-icon-wrapper" style="color: #fbbf24; --primary: #fbbf24;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg></span>
            Popular Listings
        </h2>

        <div class="showcase-grid">
            <!-- Property 1 -->
            <div class="box showcase-card">
                <img src="https://images.unsplash.com/photo-1505693416388-ac5ce068fe85" alt="Luxury Villa">
                <div class="showcase-content">
                    <span style="font-size: 11px; font-weight: 700; color: #a78bfa; text-transform: uppercase;">Apartment</span>
                    <h3 style="margin-top: 5px;">Grand Vista Villa</h3>
                    <p>📍 Bengaluru</p>
                    <div style="display: flex; gap: 15px; margin-top: 10px; font-size: 13px; color: var(--text-muted);">
                        <span>📶 Wi-Fi</span>
                        <span>🏋️ Gym</span>
                        <span>⭐ 4.8</span>
                    </div>
                    <div class="rent">₹ 15,000/month</div>
                </div>
            </div>

            <!-- Property 2 -->
            <div class="box showcase-card">
                <img src="https://images.unsplash.com/photo-1494526585095-c41746248156" alt="Co-Living Space">
                <div class="showcase-content">
                    <span style="font-size: 11px; font-weight: 700; color: #34d399; text-transform: uppercase;">Co-Living PG</span>
                    <h3 style="margin-top: 5px;">Urban Nest PG</h3>
                    <p>📍 Mysore</p>
                    <div style="display: flex; gap: 15px; margin-top: 10px; font-size: 13px; color: var(--text-muted);">
                        <span>📶 Wi-Fi</span>
                        <span>🧹 Cleaning</span>
                        <span>⭐ 4.6</span>
                    </div>
                    <div class="rent">₹ 8,000/month</div>
                </div>
            </div>

            <!-- Property 3 -->
            <div class="box showcase-card">
                <img src="https://images.unsplash.com/photo-1484154218962-a197022b5858" alt="Student Hostel">
                <div class="showcase-content">
                    <span style="font-size: 11px; font-weight: 700; color: #60a5fa; text-transform: uppercase;">Hostel</span>
                    <h3 style="margin-top: 5px;">Greenwood Student Hostel</h3>
                    <p>📍 Hubli</p>
                    <div style="display: flex; gap: 15px; margin-top: 10px; font-size: 13px; color: var(--text-muted);">
                        <span>📶 Wi-Fi</span>
                        <span>📖 Study Room</span>
                        <span>⭐ 4.5</span>
                    </div>
                    <div class="rent">₹ 5,000/month</div>
                </div>
            </div>

            <!-- Property 4 -->
            <div class="box showcase-card">
                <img src="https://images.unsplash.com/photo-1512917774080-9991f1c4c750" alt="Penthouse Suite">
                <div class="showcase-content">
                    <span style="font-size: 11px; font-weight: 700; color: #a78bfa; text-transform: uppercase;">Penthouse</span>
                    <h3 style="margin-top: 5px;">Skyline Penthouse</h3>
                    <p>📍 Bengaluru</p>
                    <div style="display: flex; gap: 15px; margin-top: 10px; font-size: 13px; color: var(--text-muted);">
                        <span>📶 Wi-Fi</span>
                        <span>🌄 Terrace</span>
                        <span>⭐ 4.9</span>
                    </div>
                    <div class="rent">₹ 25,000/month</div>
                </div>
            </div>

            <!-- Property 5 -->
            <div class="box showcase-card">
                <img src="https://images.unsplash.com/photo-1598928506311-c55ded91a20c" alt="Girls PG Room">
                <div class="showcase-content">
                    <span style="font-size: 11px; font-weight: 700; color: #f87171; text-transform: uppercase;">Girls PG</span>
                    <h3 style="margin-top: 5px;">Serene Stay PG</h3>
                    <p>📍 Mysore</p>
                    <div style="display: flex; gap: 15px; margin-top: 10px; font-size: 13px; color: var(--text-muted);">
                        <span>📶 Wi-Fi</span>
                        <span>🔒 24/7 Security</span>
                        <span>⭐ 4.7</span>
                    </div>
                    <div class="rent">₹ 7,500/month</div>
                </div>
            </div>

            <!-- Property 6 -->
            <div class="box showcase-card">
                <img src="https://images.unsplash.com/photo-1582268611958-ebfd161ef9cf" alt="Furnished Hostel">
                <div class="showcase-content">
                    <span style="font-size: 11px; font-weight: 700; color: #60a5fa; text-transform: uppercase;">Hostel</span>
                    <h3 style="margin-top: 5px;">Cozy Haven PG</h3>
                    <p>📍 Hubli</p>
                    <div style="display: flex; gap: 15px; margin-top: 10px; font-size: 13px; color: var(--text-muted);">
                        <span>📶 Wi-Fi</span>
                        <span>🍽️ Meals Inc.</span>
                        <span>⭐ 4.4</span>
                    </div>
                    <div class="rent">₹ 4,800/month</div>
                </div>
            </div>
        </div>
    </section>

    <!-- TESTIMONIAL STORIES -->
    <section class="features" style="padding-top: 40px; padding-bottom: 60px;">
        <h2 class="section-title">
            <span class="premium-icon-wrapper" style="color: #f87171; --primary: #f87171;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px; display: inline-block; vertical-align: middle; flex-shrink: 0;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg></span>
            What Our Members Say
        </h2>

        <div class="feature-grid">
            <!-- Testimonial 1 -->
            <div class="box feature-card" style="padding: 25px; text-align: left;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(135deg, #f59e0b, #e11d48); display: flex; align-items: center; justify-content: center; font-weight: 800; color: white;">DG</div>
                    <div>
                        <h4 style="font-size: 15px; color: var(--text-main); margin: 0;">Darshan Goudah</h4>
                        <span style="font-size: 11px; color: #fbbf24;">Property Owner</span>
                    </div>
                </div>
                <p style="font-size: 13px; line-height: 1.6; font-style: italic;">
                    "Listing my properties on StayConnect has been extremely simple. I started receiving booking requests within hours of listing them!"
                </p>
            </div>

            <!-- Testimonial 2 -->
            <div class="box feature-card" style="padding: 25px; text-align: left;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(135deg, #3b82f6, #8b5cf6); display: flex; align-items: center; justify-content: center; font-weight: 800; color: white;">VR</div>
                    <div>
                        <h4 style="font-size: 15px; color: var(--text-main); margin: 0;">Vinayak R.</h4>
                        <span style="font-size: 11px; color: #60a5fa;">Corporate Tenant</span>
                    </div>
                </div>
                <p style="font-size: 13px; line-height: 1.6; font-style: italic;">
                    "Found a perfect, high-speed PG near my new office in Bengaluru. The live chat feature made it incredibly easy to talk to the owner directly and clear up all doubts."
                </p>
            </div>

            <!-- Testimonial 3 -->
            <div class="box feature-card" style="padding: 25px; text-align: left;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(135deg, #10b981, #3b82f6); display: flex; align-items: center; justify-content: center; font-weight: 800; color: white;">VK</div>
                    <div>
                        <h4 style="font-size: 15px; color: var(--text-main); margin: 0;">Vikas K.</h4>
                        <span style="font-size: 11px; color: #34d399;">PG Operator</span>
                    </div>
                </div>
                <p style="font-size: 13px; line-height: 1.6; font-style: italic;">
                    "The real-time FCM notifications keep me updated instantly on my phone whenever a tenant requests a booking. It's an absolute lifesaver for busy property managers!"
                </p>
            </div>
        </div>
    </section>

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
                <p><a href="register.html">Explore Properties</a></p>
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