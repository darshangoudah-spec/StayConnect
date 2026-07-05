<?php
session_start();

if(!isset($_SESSION['username'])){
    header("Location: login.html");
    exit();
}

// Security: Check if user is owner or admin
if($_SESSION['role'] !== 'owner' && $_SESSION['role'] !== 'admin'){
    header("Location: owner_dashboard.php");
    exit();
}

include "config.php";

$role = strtolower(trim($_SESSION['role'] ?? ''));
$username = $_SESSION['username'];
$email = $_SESSION['email'] ?? '';

/* INSERT PROPERTY */
if(isset($_POST['submit'])){
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        die("CSRF verification failed! Security violation block. ❌");
    }

    $title = $_POST['title'] ?? '';
    $location = $_POST['location'] ?? '';
    $rent = $_POST['rent'] ?? '';
    $near_places = $_POST['near_places'] ?? '';
    $description = $_POST['description'] ?? '';
    $status = $_POST['status'] ?? '';
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';

    /* VALIDATION */
    $errors = [];
    if (!in_array($title, ['Home', 'PG', 'Hostel'])) {
        $errors[] = "Please select a valid Property Title.";
    }
    if (preg_match('/[0-9]/', $location)) {
        $errors[] = "Location must not contain numbers.";
    }
    if (!preg_match('/^[0-9]+$/', $rent)) {
        $errors[] = "Monthly Rent must contain only numbers.";
    }
    if (preg_match('/[0-9]/', $near_places)) {
        $errors[] = "Nearby Popular Places must not contain numbers.";
    }
    if (preg_match('/[0-9]/', $description)) {
        $errors[] = "Property Description must not contain numbers.";
    }

    /* MULTIPLE IMAGES UPLOAD (SECURE RENAME & VALIDATE EXTENSIONS) */
    $all_images = [];
    $allowed_image_exts = ['jpg', 'jpeg', 'png', 'webp'];

    if(!empty($_FILES['images']['name'][0])) {
        foreach($_FILES['images']['name'] as $key=>$image){
            if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                $tmp_name = $_FILES['images']['tmp_name'][$key];
                $ext = strtolower(pathinfo($image, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed_image_exts)) {
                    $new_name = bin2hex(random_bytes(12)) . '.' . $ext;
                    
                    if (!is_dir("uploads")) {
                        mkdir("uploads", 0777, true);
                    }
                    
                    if (move_uploaded_file($tmp_name, "uploads/" . $new_name)) {
                        $all_images[] = $new_name;
                    } else {
                        $errors[] = "Failed to upload image: " . htmlspecialchars($image);
                    }
                } else {
                    $errors[] = "Invalid image format: " . htmlspecialchars($image) . ". Only JPG, JPEG, PNG, and WEBP allowed.";
                }
            }
        }
    }

    /* SAVE ALL IMAGES */
    $images = implode(",", $all_images);

    /* MAIN IMAGE */
    $image_name = !empty($all_images) ? $all_images[0] : "";

    /* VIDEO UPLOAD (SECURE RENAME & VALIDATE EXTENSION) */
    $video_name = "";
    $allowed_video_exts = ['mp4'];
    if(!empty($_FILES['video']['name'])) {
        if ($_FILES['video']['error'] === UPLOAD_ERR_OK) {
            $video_orig_name = $_FILES['video']['name'];
            $video_tmp = $_FILES['video']['tmp_name'];
            $ext = strtolower(pathinfo($video_orig_name, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed_video_exts)) {
                $video_name = bin2hex(random_bytes(12)) . '.' . $ext;
                
                if (!is_dir("uploads/videos")) {
                    mkdir("uploads/videos", 0777, true);
                }
                
                if (!move_uploaded_file($video_tmp, "uploads/videos/" . $video_name)) {
                    $errors[] = "Failed to upload video walkthrough.";
                }
            } else {
                $errors[] = "Invalid video format: " . htmlspecialchars($video_orig_name) . ". Only MP4 allowed.";
            }
        }
    }

    if (!empty($errors)) {
        $err_msg = implode("\\n", $errors);
        echo "
        <script>
            alert('$err_msg');
            window.history.back();
        </script>
        ";
        exit();
    }

    /* INSERT QUERY USING PREPARED STATEMENT */
    $query = "INSERT INTO properties (title, location, rent, near_places, description, status, image, images, video, owner_email, latitude, longitude) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
              
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ssssssssssss", $title, $location, $rent, $near_places, $description, $status, $image_name, $images, $video_name, $email, $latitude, $longitude);
              
    if(mysqli_stmt_execute($stmt)) {
        echo "
        <script>
            alert('Property Added Successfully ✅');
            window.location='owner_dashboard.php';
        </script>
        ";
    } else {
        echo "
        <script>
            alert('Error adding property. Please try again.');
            window.history.back();
        </script>
        ";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Property - StayConnect</title>
    
    <link rel="stylesheet" href="style.css?v=12">
    <script src="theme.js?v=12"></script>

</head>
<body>

    <!-- NAVBAR -->
    <div class="navbar">
        <div class="logo">
            StayConnect
        </div>
        <div class="nav-links">
            <a href="owner_dashboard.php" class="login-btn">Home</a>
            <a href="owner_about.php" class="login-btn">About</a>
            <?php if($role !== 'owner' && $role !== 'admin'): ?>
                <a href="view_properties.php" class="register-btn">Explore</a>
                <a href="favorites.php" class="btn-primary">Favorites</a>
            <?php endif; ?>
            <a href="contact.php" class="login-btn">Contact</a>
            <a href="owner_dashboard.php" class="login-btn">Dashboard</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <!-- MAIN -->
    <div class="main">
        <div class="form-container">
            <div class="form-header">
                <h1 style="display: flex; align-items: center; justify-content: center; gap: 10px;">
                    <span class="premium-icon-wrapper" style="color: #34d399; --primary: #34d399; width: 36px; height: 36px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 18px; height: 18px;"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg></span>
                    Add New Property
                </h1>
                <p>Register homes, PGs, and hostels instantly on StayConnect's premium portal.</p>
            </div>

            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                <div class="form-grid">
                    
                    <div class="form-group">
                        <label>Property Title</label>
                        <select name="title" required>
                            <option value="">Select Property Type</option>
                            <option value="Home">Home</option>
                            <option value="PG">PG</option>
                            <option value="Hostel">Hostel</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Location</label>
                        <input type="text" name="location" id="location" placeholder="e.g. Indiranagar, Bangalore" pattern="^[^0-9]+$" title="Location must not contain numbers." required>
                    </div>

                    <div class="form-group">
                        <label>Monthly Rent (₹)</label>
                        <input type="number" name="rent" placeholder="e.g. 15000" min="1" step="1" pattern="[0-9]+" title="Monthly Rent must contain only numbers." required>
                    </div>

                    <div class="form-group">
                        <label>Nearby Popular Places</label>
                        <input type="text" name="near_places" id="near_places" placeholder="e.g. Metro Station, Tech Park" pattern="^[^0-9]+$" title="Nearby Popular Places must not contain numbers." required>
                    </div>      </div>

                    <div class="form-group full-width">
                        <label>Property Description</label>
                        <textarea name="description" placeholder="Describe amenities, occupancy type, electricity charges, water timing... (should not contain numbers)" title="Property Description must not contain numbers." required></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label>Availability Status</label>
                        <select name="status" required>
                            <option value="">Select Status</option>
                            <option value="Available" selected>Available</option>
                            <option value="Booked">Booked</option>
                        </select>
                    </div>

                    <div class="upload-section">
                        <!-- IMAGES CARD -->
                        <div class="upload-card" id="images-card">
                            <span class="upload-icon">🖼️</span>
                            <span class="label-txt">Upload Property Images</span>
                            <p>Drag & drop or click to upload multiple listing images</p>
                            <input type="file" name="images[]" id="images-input" multiple required onchange="handleFileSelect(this, 'images-card', 'Drag & drop or click to upload multiple listing images')">
                        </div>

                        <!-- VIDEO CARD -->
                        <div class="upload-card pink-dashed" id="video-card">
                            <span class="upload-icon">🎥</span>
                            <span class="label-txt">Upload Listing Video</span>
                            <p>Optional property video walkthrough</p>
                            <input type="file" name="video" id="video-input" onchange="handleFileSelect(this, 'video-card', 'Optional property video walkthrough')">
                        </div>
                    </div>

                    <div style="display: flex; justify-content: center; width: 100%; margin-top: 20px;">
                        <button type="submit" name="submit" class="btn-submit" style="width: auto; min-width: 240px; margin-top: 0;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            List Property
                        </button>
                    </div>

                    <a href="owner_dashboard.php" class="btn-cancel">Cancel & Go Back</a>
                </div>
            </form>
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
                <p><a href="owner_dashboard.php">Home</a></p>
                <p><a href="owner_about.php">About</a></p>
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

    <script>
    function handleFileSelect(input, cardId, defaultText) {
        const card = document.getElementById(cardId);
        const textNode = card.querySelector('p');
        if (input.files && input.files.length > 0) {
            if (input.files.length === 1) {
                textNode.textContent = "Selected: " + input.files[0].name;
                textNode.style.color = "#10b981"; // Accent emerald
                card.style.borderColor = "#10b981";
            } else {
                textNode.textContent = `Selected: ${input.files.length} items`;
                textNode.style.color = "#10b981"; // Accent emerald
                card.style.borderColor = "#10b981";
            }
        } else {
            textNode.textContent = defaultText;
            textNode.style.color = "var(--text-muted)";
            card.style.borderColor = "";
        }
    }

    // Premium Active Live Validation (Blocks typing of invalid characters & strips pasted content)
    const fieldsToValidateNoNumbers = [
        { selector: 'input[name="location"]', name: 'Location' },
        { selector: 'input[name="near_places"]', name: 'Nearby Popular Places' },
        { selector: 'textarea[name="description"]', name: 'Property Description' }
    ];

    fieldsToValidateNoNumbers.forEach(field => {
        const el = document.querySelector(field.selector);
        if (el) {
            // Create a warning element below the input
            const warnEl = document.createElement('span');
            warnEl.style.fontSize = '12px';
            warnEl.style.color = '#ef4444';
            warnEl.style.display = 'none';
            warnEl.style.marginTop = '4px';
            warnEl.style.fontWeight = '600';
            el.parentNode.appendChild(warnEl);

            // 1. Block keystroke of numbers actively
            el.addEventListener('keypress', function(e) {
                if (e.key >= '0' && e.key <= '9') {
                    e.preventDefault();
                    warnEl.textContent = `⚠️ Numbers are not allowed in ${field.name}!`;
                    warnEl.style.display = 'block';
                    this.style.borderColor = '#ef4444';
                    setTimeout(() => {
                        if (!/[0-9]/.test(this.value)) {
                            warnEl.style.display = 'none';
                            this.style.borderColor = '';
                        }
                    }, 2000);
                }
            });

            // 2. Strip numbers immediately if pasted or somehow inserted
            el.addEventListener('input', function() {
                if (/[0-9]/.test(this.value)) {
                    this.value = this.value.replace(/[0-9]/g, '');
                    warnEl.textContent = `⚠️ Numbers are not allowed and have been automatically removed.`;
                    warnEl.style.display = 'block';
                    this.style.borderColor = '#ef4444';
                    setTimeout(() => {
                        warnEl.style.display = 'none';
                        this.style.borderColor = '';
                    }, 2000);
                } else {
                    warnEl.style.display = 'none';
                    this.style.borderColor = '';
                }
            });
        }
    });

    // Monthly Rent Live Validation (Blocks non-numbers)
    const rentEl = document.querySelector('input[name="rent"]');
    if (rentEl) {
        const warnEl = document.createElement('span');
        warnEl.style.fontSize = '12px';
        warnEl.style.color = '#ef4444';
        warnEl.style.display = 'none';
        warnEl.style.marginTop = '4px';
        warnEl.style.fontWeight = '600';
        rentEl.parentNode.appendChild(warnEl);

        // 1. Block non-numeric keystrokes actively
        rentEl.addEventListener('keypress', function(e) {
            // Allow only digits
            if (e.key.length === 1 && (e.key < '0' || e.key > '9')) {
                e.preventDefault();
                warnEl.textContent = `⚠️ Only numbers are allowed in Monthly Rent!`;
                warnEl.style.display = 'block';
                this.style.borderColor = '#ef4444';
                setTimeout(() => {
                    if (/^[0-9]*$/.test(this.value)) {
                        warnEl.style.display = 'none';
                        this.style.borderColor = '';
                    }
                }, 2000);
            }
        });

        // 2. Strip any non-numeric input (pasted content, etc.)
        rentEl.addEventListener('input', function() {
            if (/[^0-9]/.test(this.value)) {
                this.value = this.value.replace(/[^0-9]/g, '');
                warnEl.textContent = `⚠️ Only numbers are allowed and non-numbers have been automatically removed.`;
                warnEl.style.display = 'block';
                this.style.borderColor = '#ef4444';
                setTimeout(() => {
                    warnEl.style.display = 'none';
                    this.style.borderColor = '';
                }, 2000);
            } else {
                warnEl.style.display = 'none';
                this.style.borderColor = '';
            }
        });
    }

    // Intercept Form Submission as final checkpoint
    const propertyForm = document.querySelector('form');
    if (propertyForm) {
        propertyForm.addEventListener('submit', function(e) {
            let errors = [];

            fieldsToValidateNoNumbers.forEach(field => {
                const el = document.querySelector(field.selector);
                if (el && /[0-9]/.test(el.value)) {
                    errors.push(`- ${field.name} must not contain numbers.`);
                    el.style.borderColor = '#ef4444';
                }
            });

            if (rentEl) {
                const rentVal = rentEl.value.trim();
                if (!rentVal || !/^[0-9]+$/.test(rentVal)) {
                    errors.push("- Monthly Rent must contain only numbers.");
                    rentEl.style.borderColor = '#ef4444';
                }
            }

            if (errors.length > 0) {
                e.preventDefault();
                alert("Please correct the following validation errors before submitting:\n" + errors.join("\n"));
            }
        });
    }
    </script>
</body>
</html>

