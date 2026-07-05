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

// Validate that ID is set and is not empty
if(!isset($_GET['id']) || empty($_GET['id'])){
    header("Location: view_properties.php");
    exit();
}

$id = $_GET['id'] ?? '';

/* FETCH PROPERTY USING PREPARED STATEMENT joined with users table to get owner_name */
$query_stmt = mysqli_prepare($conn, "SELECT p.*, u.username AS owner_name FROM properties p LEFT JOIN users u ON p.owner_email = u.email WHERE p.id = ?");
mysqli_stmt_bind_param($query_stmt, "s", $id);
mysqli_stmt_execute($query_stmt);
$query_res = mysqli_stmt_get_result($query_stmt);

if(!$query_res || mysqli_num_rows($query_res) == 0) {
    // Property not found in database, redirect to explore page
    header("Location: view_properties.php");
    exit();
}

$row = mysqli_fetch_assoc($query_res);

/* INCREASE VIEW COUNT USING PREPARED STATEMENT */
$view_stmt = mysqli_prepare($conn, "UPDATE properties SET views = views + 1 WHERE id = ?");
mysqli_stmt_bind_param($view_stmt, "s", $id);
mysqli_stmt_execute($view_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($row['title']); ?> - StayConnect</title>
    <link rel="stylesheet" href="style.css?v=12">
    <script src="theme.js?v=12"></script>
    <!-- LEAFLET CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
    <!-- LEAFLET ROUTING MACHINE CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.css"/>
    <!-- LEAFLET JS -->
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <!-- LEAFLET ROUTING MACHINE JS -->
    <script src="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.js"></script>

    <style>
        .leaflet-container {
            background-color: var(--bg-dark) !important;
            font-family: inherit;
        }
        .leaflet-bar {
            border: 1px solid var(--border-glow) !important;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3) !important;
        }
        .leaflet-bar a {
            background-color: var(--bg-grid) !important;
            color: var(--text-main) !important;
            border-bottom: 1px solid var(--border-glow) !important;
            transition: all 0.2s ease;
        }
        .leaflet-bar a:hover {
            background-color: var(--primary) !important;
            color: #ffffff !important;
        }
        .leaflet-popup-content-wrapper, .leaflet-popup-tip {
            background: var(--bg-grid) !important;
            color: var(--text-main) !important;
            border: 1px solid var(--border-glow);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5) !important;
        }
    </style>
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
        <div class="box details-card">
            
            <!-- BACK BUTTON -->
            <a href="view_properties.php" class="btn-back">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Go Back
            </a>
            
            <!-- IMAGES SLIDER -->

            <div class="details-slider">
                <?php 
                if(isset($row['images']) && trim($row['images']) != ""){
                    $images = explode(",", $row['images']);
                    foreach($images as $img){
                        $img_trimmed = trim($img);
                        if($img_trimmed != ""){
                            $src = "uploads/" . $img_trimmed;
                            if(!file_exists($src) && file_exists("uploads/images/" . $img_trimmed)) {
                                $src = "uploads/images/" . $img_trimmed;
                            }
                ?>
                            <img src="<?php echo htmlspecialchars($src); ?>" class="details-slide-img" alt="Property Image">
                <?php
                        }
                    }
                } elseif(isset($row['image']) && trim($row['image']) != ""){
                    $main_img = trim($row['image']);
                    $src = "uploads/" . $main_img;
                    if(!file_exists($src) && file_exists("uploads/images/" . $main_img)) {
                        $src = "uploads/images/" . $main_img;
                    }
                ?>
                    <img src="<?php echo htmlspecialchars($src); ?>" class="details-slide-img" alt="Property Image">
                <?php
                }
                ?>
            </div>

            <h1><?php echo htmlspecialchars($row['title']); ?></h1>
            <p class="location" style="margin-bottom: 8px;">📍 <?php echo htmlspecialchars($row['location']); ?></p>
            <p style="font-size: 15px; color: var(--accent-gold); font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 6px; margin-top: 0;">
                👤 Owner: <?php echo htmlspecialchars($row['owner_name'] ?? 'StayConnect Owner'); ?>
            </p>
            <p><?php echo htmlspecialchars($row['description']); ?></p>

            <!-- RENT -->
            <div class="rent">
                <span class="rent-title">Monthly Rent</span>
                <span class="rent-amount">₹ <?php echo htmlspecialchars($row['rent']); ?></span><span class="rent-duration"> / month</span>
            </div>

            <!-- STATUS -->
            <div class="status">
                <?php if($row['status'] == "Available"){ ?>
                    <span class="status-badge available">Available ✅</span>
                <?php } elseif($row['status'] == "Booked"){ ?>
                    <span class="status-badge booked">Booked 📅</span>
                <?php } else { ?>
                    <span class="status-badge booked">Sold Out ❌</span>
                <?php } ?>
            </div>

            <!-- VIEWS -->
            <div class="views">
                👀 Views: <strong><?php echo htmlspecialchars($row['views']); ?></strong> times
            </div>

            <!-- VIDEO WALKTHROUGH -->
            <?php if(isset($row['video']) && trim($row['video']) != ""){ ?>
                <video controls preload="metadata">
                    <source src="uploads/videos/<?php echo htmlspecialchars(trim($row['video'])); ?>" type="video/mp4">
                    <source src="videos/<?php echo htmlspecialchars(trim($row['video'])); ?>" type="video/mp4">
                    <source src="uploads/<?php echo htmlspecialchars(trim($row['video'])); ?>" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            <?php } ?>

            <!-- MAP LOCATION -->
            <?php if(!empty($row['latitude']) && !empty($row['longitude'])): ?>
                <div class="property-map-section" style="margin-top: 25px; margin-bottom: 25px; width: 100%;">
                    <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 12px; color: var(--text-main); display: flex; align-items: center; gap: 8px;">
                        🗺️ Property Geolocation Map
                    </h3>
                    <div class="map-container-wrapper" style="border: 1px solid var(--border-glow); border-radius: 16px; overflow: hidden; height: 300px; position: relative; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.24); z-index: 10; width: 100%;">
                        <div id="map-details" style="height: 100%; width: 100%;"></div>
                    </div>
                </div>
                
                <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const lat = parseFloat("<?php echo $row['latitude']; ?>");
                    const lng = parseFloat("<?php echo $row['longitude']; ?>");
                    
                    if (!isNaN(lat) && !isNaN(lng)) {
                        const detailMap = L.map('map-details').setView([lat, lng], 15);
                        
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '© OpenStreetMap contributors'
                        }).addTo(detailMap);
                        
                        // Property Marker
                        const marker = L.marker([lat, lng]).addTo(detailMap);
                        marker.bindPopup("🏡 <strong><?php echo htmlspecialchars(addslashes($row['title'])); ?></strong><br>📍 <?php echo htmlspecialchars(addslashes($row['location'])); ?>").openPopup();

                        // Route Drawer Helper
                        function drawRoute(userLat, userLng, isApprox = false) {
                            // User Location Marker
                            const userMarker = L.marker([userLat, userLng]).addTo(detailMap);
                            userMarker.bindPopup(`👤 <strong>Your Location</strong>${isApprox ? ' (Approximate)' : ''}`).openPopup();

                            // Draw optimal tracking path using OSRM
                            L.Routing.control({
                                waypoints: [
                                    L.latLng(userLat, userLng),
                                    L.latLng(lat, lng)
                                ],
                                routeWhileDragging: false,
                                addWaypoints: false,
                                draggableWaypoints: false,
                                fitSelectedRoutes: true,
                                show: true, // Display turn-by-turn text routing sheet
                                lineOptions: {
                                    styles: [{ color: '#6366f1', opacity: 0.85, weight: 6 }]
                                }
                            }).addTo(detailMap);
                        }

                        // Try native Geolocation, fallback to IP geocoding
                        if (navigator.geolocation) {
                            navigator.geolocation.getCurrentPosition(
                                function(position) {
                                    drawRoute(position.coords.latitude, position.coords.longitude, false);
                                },
                                function(error) {
                                    // Fallback to IP coordinates
                                    fetch('https://ipapi.co/json/')
                                        .then(res => res.json())
                                        .then(ipData => {
                                            if (ipData && ipData.latitude && ipData.longitude) {
                                                drawRoute(ipData.latitude, ipData.longitude, true);
                                            }
                                        })
                                        .catch(err => console.error("IP fallback failed:", err));
                                },
                                { enableHighAccuracy: true, timeout: 6000 }
                            );
                        } else {
                            fetch('https://ipapi.co/json/')
                                .then(res => res.json())
                                .then(ipData => {
                                    if (ipData && ipData.latitude && ipData.longitude) {
                                        drawRoute(ipData.latitude, ipData.longitude, true);
                                    }
                                })
                                .catch(err => console.error("IP fallback failed:", err));
                        }
                    }
                });

                </script>
            <?php endif; ?>

            <!-- ACTION BUTTONS -->
            <div class="button-group">
                <?php 
                $session_email = $_SESSION['email'] ?? '';
                $is_property_owner = ($session_email !== '' && $session_email === $row['owner_email']);
                ?>
                <?php if (!$is_property_owner): ?>
                    <?php if(strtolower(trim($row['status'] ?? '')) === 'available'): ?>
                        <a href="book_property.php?id=<?php echo $row['id']; ?>" class="login-btn">
                            ⚡ Book Now
                        </a>
                    <?php else: ?>
                        <button class="btn-secondary" style="cursor: not-allowed; opacity: 0.6;" disabled title="This property is currently booked">
                            📅 Already Booked
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if (!$is_property_owner): ?>
                    <a href="favorite.php?id=<?php echo $row['id']; ?>" class="register-btn">
                        ❤️ Favorite
                    </a>
                <?php endif; ?>
                <a href="review.php?id=<?php echo $row['id']; ?>" class="btn-gold" style="background: linear-gradient(135deg, #ffd700 0%, #ca8a04 100%) !important; color: #000 !important; text-decoration: none; padding: 12px 24px; border-radius: 12px; font-weight: 700; font-size: 15px; display: inline-flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 15px rgba(234, 179, 8, 0.3); transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
                    ⭐ Reviews
                </a>
                <?php if (!$is_property_owner): ?>
                    <a href="https://wa.me/916360297583?text=Hi!%20I'm%20interested%20in%20your%20property%20'<?php echo urlencode($row['title']); ?>'%20listed%20on%20StayConnect." target="_blank" class="btn-primary">
                        💬 Chat with Owner
                    </a>
                <?php endif; ?>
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