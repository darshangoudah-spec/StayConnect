<?php
session_start();
include "config.php";

$role = strtolower(trim($_SESSION['role'] ?? 'guest'));
$username = $_SESSION['username'] ?? '';
$email = $_SESSION['email'] ?? '';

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

// Fetch properties: if owner, show only their properties, joined with users table to get owner username
if ($role === 'owner') {
    $query = mysqli_query($conn, "SELECT p.*, u.username AS owner_name FROM properties p LEFT JOIN users u ON p.owner_email = u.email WHERE p.owner_email='$email' ORDER BY p.id DESC");
} else {
    $query = mysqli_query($conn, "SELECT p.*, u.username AS owner_name FROM properties p LEFT JOIN users u ON p.owner_email = u.email ORDER BY p.id DESC");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore Properties - StayConnect</title>
    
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
        
        <!-- BACK BUTTON -->
        <a href="<?php echo $home_link; ?>" class="btn-back" style="margin-bottom: 25px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            Go Back
        </a>
        
        <!-- HEADER HERO -->
        <div class="header-hero">
            <div class="welcome-content">
                <h1>🏡 Explore Premium Stays</h1>
                <p>Discover hand-picked premium hostels, PGs, and rental homes tailored for stay comfort.</p>
            </div>
        </div>

        <!-- SEARCH & FILTER PANEL -->
        <div class="search-filter-panel" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="filter-group">
                <label for="searchQuery">Search Keyword</label>
                <input type="text" id="searchQuery" class="filter-input" placeholder="e.g. PG, hostel, city center...">
            </div>

            <div class="filter-group">
                <label for="statusFilter">Status</label>
                <select id="statusFilter" class="filter-input">
                    <option value="all">All Stays</option>
                    <option value="available">Available Only</option>
                    <option value="booked">Booked Only</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="nearPlacesFilter">Nearby Landmark</label>
                <input type="text" id="nearPlacesFilter" class="filter-input" placeholder="e.g. college, station...">
            </div>

            <div class="filter-group price-slider-container">
                <div class="price-slider-header">
                    <span>Max Monthly Rent</span>
                    <span class="price-value" id="priceValue">₹50,000</span>
                </div>
                <input type="range" id="priceRange" class="price-range-slider" min="1000" max="50000" step="500" value="50000">
            </div>

            <div class="filter-group" style="display: flex; flex-direction: column; justify-content: flex-end;">
                <label style="color: var(--text-muted); font-size: 14px; font-weight: 600; margin-bottom: 8px;">📍 Proximity Search</label>
                <button type="button" id="nearbyFilterBtn" class="filter-input" style="background: rgba(255, 255, 255, 0.05); border: 1px solid var(--border-glow); border-radius: 12px; color: var(--text-main); font-weight: 700; padding: 12px 16px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1); outline: none; height: 46px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="3"></circle></svg>
                    Nearby Stays First
                </button>
            </div>
        </div>

        <!-- PROPERTIES GRID -->
        <div class="properties-grid">
            <?php while($property = mysqli_fetch_assoc($query)): ?>
                
                <div class="card">
                    <!-- UNIFIED SLIDER (VIDEO + IMAGES) -->
                    <div class="slider-container" id="slider-<?php echo $property['id']; ?>">
                        <!-- COMPARE CHECKBOX -->
                        <?php 
                        $comp_img = 'uploads/default.jpg';
                        if(isset($property['image']) && trim($property['image']) != "") {
                            $comp_img = "uploads/" . trim($property['image']);
                            if(!file_exists($comp_img) && file_exists("uploads/images/" . trim($property['image']))) {
                                $comp_img = "uploads/images/" . trim($property['image']);
                            }
                        } elseif(isset($property['images']) && trim($property['images']) != "") {
                            $imgs_arr = explode(",", $property['images']);
                            if(count($imgs_arr) > 0 && trim($imgs_arr[0]) != "") {
                                $comp_img = "uploads/" . trim($imgs_arr[0]);
                                if(!file_exists($comp_img) && file_exists("uploads/images/" . trim($imgs_arr[0]))) {
                                    $comp_img = "uploads/images/" . trim($imgs_arr[0]);
                                }
                            }
                        }
                        ?>
                        <?php if ($role !== 'owner'): ?>
                            <div class="compare-checkbox-container" style="position: absolute; top: 12px; left: 12px; z-index: 100;">
                                <label class="compare-label" style="display: flex; align-items: center; gap: 6px; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; color: white; cursor: pointer; border: 1px solid rgba(255,255,255,0.15); transition: all 0.3s ease; user-select: none;">
                                    <input type="checkbox" class="compare-checkbox" value="<?php echo $property['id']; ?>" data-title="<?php echo htmlspecialchars($property['title']); ?>" data-image="<?php echo htmlspecialchars($comp_img); ?>" onclick="toggleCompareProperty(this)" style="accent-color: var(--primary); cursor: pointer; width: 14px; height: 14px; margin: 0;">
                                    ⚖️ Compare
                                </label>
                            </div>
                        <?php endif; ?>
                        <div class="slider-wrapper">
                            <!-- 1. VIDEO SLIDE (First slide if exists) -->
                            <?php 
                            $has_video = false;
                            if(isset($property['video']) && trim($property['video']) != ""): 
                                $has_video = true;
                            ?>
                                <div class="slider-slide video-slide">
                                    <video controls preload="metadata">
                                        <source src="uploads/videos/<?php echo trim($property['video']); ?>" type="video/mp4">
                                        <source src="videos/<?php echo trim($property['video']); ?>" type="video/mp4">
                                        <source src="uploads/<?php echo trim($property['video']); ?>" type="video/mp4">
                                        Your browser does not support the video tag.
                                    </video>
                                </div>
                            <?php endif; ?>

                            <!-- 2. IMAGE SLIDES -->
                            <?php
                            $has_images = false;
                            if(isset($property['images']) && trim($property['images']) != ""){
                                $images = explode(",", $property['images']);
                                if(count($images) > 0 && trim($images[0]) != "") {
                                    $has_images = true;
                                    foreach($images as $img){
                                        $img_trimmed = trim($img);
                                        if($img_trimmed != "") {
                                            $src = "uploads/" . $img_trimmed;
                                            // Dynamic directory resolution
                                            if(!file_exists($src) && file_exists("uploads/images/" . $img_trimmed)) {
                                                $src = "uploads/images/" . $img_trimmed;
                                            }
                                            echo '<div class="slider-slide"><img src="'.$src.'" class="slider-img" alt="Property Image"></div>';
                                        }
                                    }
                                }
                            }
                            
                            if(!$has_images) {
                                $main_img = trim($property['image'] ?? '');
                                $src = "uploads/" . $main_img;
                                if($main_img != "") {
                                    // Dynamic directory resolution
                                    if(!file_exists($src) && file_exists("uploads/images/" . $main_img)) {
                                        $src = "uploads/images/" . $main_img;
                                    }
                                } else {
                                    $src = "uploads/default.jpg";
                                }
                                echo '<div class="slider-slide"><img src="'.$src.'" class="slider-img" alt="Property Image"></div>';
                            }
                            ?>
                        </div>
                        
                        <!-- Navigation Arrows if total items > 1 -->
                        <?php 
                        $total_slides = ($has_images ? count($images) : 1) + ($has_video ? 1 : 0);
                        if($total_slides > 1): 
                        ?>
                            <button class="slider-btn prev-btn" onclick="scrollSlider('slider-<?php echo $property['id']; ?>', -1)">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                            </button>
                            <button class="slider-btn next-btn" onclick="scrollSlider('slider-<?php echo $property['id']; ?>', 1)">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                            </button>
                        <?php endif; ?>
                    </div>

                    <!-- CARD BODY -->
                    <div class="card-header">
                        <h2><?php echo htmlspecialchars($property['title']); ?></h2>
                        <?php if(strtolower($property['status'] ?? '') == 'available'): ?>
                            <span class="status-badge available">Available ✅</span>
                        <?php else: ?>
                            <span class="status-badge booked">Booked 📅</span>
                        <?php endif; ?>
                    </div>

                    <div class="card-location" style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 4px;">
                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 70%;">
                            📍 <?php echo htmlspecialchars($property['location']); ?>
                        </span>
                    </div>
                    <div style="font-size: 12.5px; color: var(--accent-gold); font-weight: 700; margin-bottom: 12px; display: flex; align-items: center; gap: 4px;">
                        👤 Owner: <?php echo htmlspecialchars($property['owner_name'] ?? 'StayConnect Owner'); ?>
                    </div>

                    <div class="card-desc">
                        <?php echo htmlspecialchars($property['description']); ?>
                    </div>

                    <div class="landmark-badge">
                        🏢 Nearby: <?php echo htmlspecialchars($property['near_places']); ?>
                    </div>

                    <!-- CARD BOTTOM -->
                    <div class="card-bottom">
                        <div>
                            <span class="rent-amount">₹ <?php echo htmlspecialchars($property['rent']); ?></span>
                            <span class="rent-label">per month</span>
                        </div>
                    </div>

                    <!-- BUTTON ACTIONS -->
                    <div class="card-actions">
                        <a href="property_details.php?id=<?php echo $property['id']; ?>" class="btn-action details">
                            📄 Details
                        </a>
                        <?php if(empty($email) || $email !== $property['owner_email']): ?>
                            <a href="report_property.php?id=<?php echo $property['id']; ?>" class="btn-action report">
                                🚩 Report
                            </a>
                        <?php endif; ?>
                        <a href="https://wa.me/916360297583?text=Hi!%20I'm%20interested%20in%20your%20property%20'<?php echo urlencode($property['title']); ?>'%20listed%20on%20StayConnect." target="_blank" class="btn-action chat">
                            💬 Chat
                        </a>
                    </div>
                </div>

            <?php endwhile; ?>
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

    <script>
    function scrollSlider(sliderId, direction) {
        const container = document.getElementById(sliderId);
        const wrapper = container.querySelector('.slider-wrapper');
        const scrollAmount = wrapper.clientWidth;
        wrapper.scrollBy({
            left: direction * scrollAmount,
            behavior: 'smooth'
        });
    }

    // AJAX Live Search Logic
    const searchQuery = document.getElementById('searchQuery');
    const statusFilter = document.getElementById('statusFilter');
    const nearPlacesFilter = document.getElementById('nearPlacesFilter');
    const priceRange = document.getElementById('priceRange');
    const priceValue = document.getElementById('priceValue');
    const propertiesGrid = document.querySelector('.properties-grid');
    const nearbyFilterBtn = document.getElementById('nearbyFilterBtn');

    // Geolocation and Proximity state
    let userLat = null;
    let userLng = null;
    let proximityActive = false;

    // Update range slider value label
    priceRange.addEventListener('input', function() {
        priceValue.textContent = '₹' + parseInt(this.value).toLocaleString('en-IN');
    });

    let searchTimeout = null;

    function triggerLiveSearch() {
        if (searchTimeout) {
            clearTimeout(searchTimeout);
        }

        // Add loading state
        propertiesGrid.classList.add('loading');

        searchTimeout = setTimeout(() => {
            const params = {
                search: searchQuery.value,
                status: statusFilter.value,
                near_places: nearPlacesFilter.value,
                max_rent: priceRange.value
            };

            if (proximityActive && userLat && userLng) {
                params.user_lat = userLat;
                params.user_lng = userLng;
            }

            const queryParams = new URLSearchParams(params);

            // Fade out cards before transition
            const cards = propertiesGrid.querySelectorAll('.card');
            cards.forEach(card => {
                card.classList.remove('fade-in');
                card.classList.add('fade-out');
            });

            setTimeout(() => {
                fetch('search_properties.php?' + queryParams.toString())
                    .then(response => response.text())
                    .then(html => {
                        propertiesGrid.innerHTML = html;
                        propertiesGrid.classList.remove('loading');
                        
                        // Restore checked states for currently selected properties
                        if (typeof selectedCompareIds !== 'undefined') {
                            selectedCompareIds.forEach(id => {
                                const cb = document.querySelector(`.compare-checkbox[value="${id}"]`);
                                if (cb) cb.checked = true;
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error during search:', error);
                        propertiesGrid.classList.remove('loading');
                    });
            }, 200); // Allow fade out transition to complete
        }, 300); // Debounce inputs by 300ms
    }

    // Proximity sorting button click handler
    nearbyFilterBtn.addEventListener('click', function() {
        if (!proximityActive) {
            if (navigator.geolocation) {
                const originalHTML = nearbyFilterBtn.innerHTML;
                nearbyFilterBtn.innerHTML = `
                    <svg class="animate-spin" style="animation: spin 1s linear infinite;" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle><path d="M12 2v4M12 18v4M4 12H2M22 12h-2"></path></svg>
                    Locating Stays...
                `;

                if (!document.getElementById('spin-keyframes')) {
                    const style = document.createElement('style');
                    style.id = 'spin-keyframes';
                    style.innerHTML = '@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }';
                    document.head.appendChild(style);
                }

                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        userLat = position.coords.latitude;
                        userLng = position.coords.longitude;
                        proximityActive = true;

                        nearbyFilterBtn.innerHTML = `
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            📍 Stays Near Me
                        `;
                        nearbyFilterBtn.style.background = 'rgba(16, 185, 129, 0.15)';
                        nearbyFilterBtn.style.borderColor = '#10b981';
                        nearbyFilterBtn.style.color = '#10b981';

                        triggerLiveSearch();
                    },
                    function(error) {
                        let errMsg = "Could not access location.";
                        if (error.code === error.PERMISSION_DENIED) {
                            errMsg = "Please grant location permission to view stays near you.";
                        } else if (error.code === error.POSITION_UNAVAILABLE) {
                            errMsg = "Location coordinates are currently unavailable.";
                        } else if (error.code === error.TIMEOUT) {
                            errMsg = "Location retrieval timed out. Please try again.";
                        }
                        alert(errMsg);
                        nearbyFilterBtn.innerHTML = originalHTML;
                    },
                    { enableHighAccuracy: true, timeout: 8000 }
                );
            } else {
                alert("Your browser does not support HTML5 Geolocation.");
            }
        } else {
            // Disable proximity sorting
            userLat = null;
            userLng = null;
            proximityActive = false;

            nearbyFilterBtn.innerHTML = `
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="3"></circle></svg>
                Nearby Stays First
            `;
            nearbyFilterBtn.style.background = '';
            nearbyFilterBtn.style.borderColor = '';
            nearbyFilterBtn.style.color = '';

            triggerLiveSearch();
        }
    });

    // Attach listeners
    searchQuery.addEventListener('input', triggerLiveSearch);
    statusFilter.addEventListener('change', triggerLiveSearch);
    nearPlacesFilter.addEventListener('input', triggerLiveSearch);
    priceRange.addEventListener('change', triggerLiveSearch);
    priceRange.addEventListener('input', triggerLiveSearch);
    </script>

    <?php if ($role !== 'owner'): ?>
        <!-- FLOATING COMPARE BAR -->
        <div id="compare-bar" class="compare-float-bar">
            <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                <span id="compare-count" style="font-weight: 800; font-size: 14.5px; color: var(--text-main); display: flex; align-items: center; gap: 6px;">
                    ⚖️ 0 Stays Selected
                </span>
                <div id="compare-thumbnails" style="display: flex; gap: 8px; align-items: center;"></div>
            </div>
            <div style="display: flex; align-items: center; gap: 12px;">
                <button type="button" onclick="clearComparison()" class="btn-secondary" style="padding: 10px 18px; font-size: 13.5px; font-weight: 700; border-radius: 12px; height: auto;">
                    Clear
                </button>
                <button type="button" id="compare-btn" onclick="startComparison()" class="btn-primary" style="padding: 10px 22px; font-size: 13.5px; font-weight: 700; border-radius: 12px; height: auto;" disabled>
                    Compare Stays
                </button>
            </div>
        </div>

        <style>
        .compare-float-bar {
            position: fixed;
            bottom: -120px;
            left: 50%;
            transform: translateX(-50%);
            width: 90%;
            max-width: 800px;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--border-glow);
            border-radius: 20px;
            padding: 16px 24px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
            z-index: 9999;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            gap: 20px;
            flex-wrap: wrap;
        }
        .compare-float-bar.active {
            bottom: 25px;
        }
        body.light-theme .compare-float-bar {
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid rgba(0, 0, 0, 0.1);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
        }
        </style>

        <script>
        let selectedCompareIds = [];

        function toggleCompareProperty(checkbox) {
            const id = parseInt(checkbox.value);
            if (isNaN(id) || id <= 0) return;
            const title = checkbox.getAttribute('data-title');
            const image = checkbox.getAttribute('data-image');
            
            if (checkbox.checked) {
                if (!selectedCompareIds.includes(id)) {
                    selectedCompareIds.push(id);
                }
            } else {
                selectedCompareIds = selectedCompareIds.filter(x => x !== id);
            }
            
            updateCompareBar();
        }

        function updateCompareBar() {
            const bar = document.getElementById('compare-bar');
            const countSpan = document.getElementById('compare-count');
            const thumbnailsContainer = document.getElementById('compare-thumbnails');
            const compareBtn = document.getElementById('compare-btn');
            
            // Clean dynamic array
            selectedCompareIds = selectedCompareIds.filter(x => !isNaN(x) && x > 0);
            
            if (selectedCompareIds.length > 0) {
                bar.classList.add('active');
                countSpan.textContent = `⚖️ ${selectedCompareIds.length} Stay${selectedCompareIds.length > 1 ? 's' : ''} Selected`;
                
                // Render thumbnails
                thumbnailsContainer.innerHTML = '';
                selectedCompareIds.forEach(id => {
                    const cb = document.querySelector(`.compare-checkbox[value="${id}"]`);
                    const imgSrc = cb ? cb.getAttribute('data-image') : 'uploads/default.jpg';
                    const imgTitle = cb ? cb.getAttribute('data-title') : 'Stay';
                    
                    const thumb = document.createElement('div');
                    thumb.style = 'position: relative; width: 40px; height: 40px; border-radius: 8px; border: 1.5px solid var(--primary); overflow: hidden; display: flex; align-items: center; justify-content: center;';
                    thumb.innerHTML = `
                        <img src="${imgSrc}" style="width:100%; height:100%; object-fit:cover;" title="${imgTitle}">
                        <button onclick="removeCompareId(${id})" style="position: absolute; top: 0px; right: 0px; width: 14px; height: 14px; background: #f43f5e; color: white; border: none; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 8px; cursor: pointer; padding: 0; line-height: 1;">×</button>
                    `;
                    thumbnailsContainer.appendChild(thumb);
                });
                
                if (selectedCompareIds.length >= 2) {
                    compareBtn.removeAttribute('disabled');
                    compareBtn.style.opacity = '1';
                    compareBtn.style.cursor = 'pointer';
                } else {
                    compareBtn.setAttribute('disabled', 'true');
                    compareBtn.style.opacity = '0.5';
                    compareBtn.style.cursor = 'not-allowed';
                }
            } else {
                bar.classList.remove('active');
            }
        }

        function removeCompareId(id) {
            selectedCompareIds = selectedCompareIds.filter(x => x !== id);
            const cb = document.querySelector(`.compare-checkbox[value="${id}"]`);
            if (cb) cb.checked = false;
            updateCompareBar();
        }

        function startComparison() {
            const cleanIds = selectedCompareIds.filter(x => !isNaN(x) && x > 0);
            if (cleanIds.length < 2) {
                alert("Select at least 2 properties to compare!");
                return;
            }
            window.location.href = 'compare.php?ids=' + cleanIds.join(',');
        }

        function clearComparison() {
            selectedCompareIds = [];
            document.querySelectorAll('.compare-checkbox').forEach(cb => cb.checked = false);
            updateCompareBar();
        }
        </script>
    <?php endif; ?>
</body>
</html>