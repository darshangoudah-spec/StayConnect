<?php
session_start();

include "config.php";

$role = strtolower(trim($_SESSION['role'] ?? ''));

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

if(!isset($_SESSION['email'])){
    header("Location: login.html");
    exit();
}

$email = $_SESSION['email'];

/* FETCH USER USING PREPARED STATEMENT */
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$user_result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($user_result);

$msg = "";

/* UPDATE PROFILE */
if(isset($_POST['update'])){
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        die("CSRF verification failed! Security violation block. ❌");
    }

    $username = $_POST['username'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $bio = $_POST['bio'] ?? '';
    $new_password = $_POST['password'] ?? '';

    /* IMAGE (SECURE RENAME & VALIDATE EXTENSIONS) */
    $image = $_FILES['profile_image']['name'] ?? '';
    $tmp_image = $_FILES['profile_image']['tmp_name'] ?? '';
    $allowed_image_exts = ['jpg', 'jpeg', 'png', 'webp'];
    $image_success = true;

    if($image != ""){
        $ext = strtolower(pathinfo($image, PATHINFO_EXTENSION));
        if (in_array($ext, $allowed_image_exts)) {
            $new_image_name = bin2hex(random_bytes(12)) . '.' . $ext;
            
            if (!is_dir("uploads/profiles")) {
                mkdir("uploads/profiles", 0777, true);
            }
            
            if (move_uploaded_file($tmp_image, "uploads/profiles/" . $new_image_name)) {
                // Delete old profile image to free server disk space
                $old_avatar = $data['profile_image'] ?? '';
                if (!empty($old_avatar) && file_exists("uploads/profiles/" . $old_avatar)) {
                    @unlink("uploads/profiles/" . $old_avatar);
                }

                $img_stmt = mysqli_prepare($conn, "UPDATE users SET profile_image = ? WHERE email = ?");
                mysqli_stmt_bind_param($img_stmt, "ss", $new_image_name, $email);
                mysqli_stmt_execute($img_stmt);
            } else {
                $image_success = false;
                $msg = "Failed to upload profile image ❌";
            }
        } else {
            $image_success = false;
            $msg = "Invalid profile image format! Only JPG, JPEG, PNG, and WEBP allowed. ❌";
        }
    }

    if ($image_success) {
        /* PASSWORD */
        if($new_password != ""){
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $pass_stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email = ?");
            mysqli_stmt_bind_param($pass_stmt, "ss", $hashed_password, $email);
            mysqli_stmt_execute($pass_stmt);
        }

        /* UPDATE DETAILS USING PREPARED STATEMENT */
        $update_stmt = mysqli_prepare($conn, "UPDATE users SET username = ?, phone = ?, bio = ? WHERE email = ?");
        mysqli_stmt_bind_param($update_stmt, "ssss", $username, $phone, $bio, $email);
        
        if(mysqli_stmt_execute($update_stmt)){
            $_SESSION['username'] = $username;
            $msg = "Profile Updated Successfully ✅";
        } else {
            $msg = "Failed to update profile details ❌";
        }
    }

    /* REFRESH DATA USING PREPARED STATEMENT */
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $user_result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($user_result);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings - StayConnect</title>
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
            <?php if($role !== 'customer'): ?>
                <a href="<?php echo $dashboard_link; ?>" class="login-btn">Dashboard</a>
            <?php endif; ?>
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
        <div class="box profile-box form-container">
            <!-- BACK BUTTON -->
            <a href="<?php echo $dashboard_link; ?>" class="btn-back">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Back to Dashboard
            </a>

            <div class="form-header">

                <h1 style="display: flex; align-items: center; justify-content: center; gap: 10px;">
                    <span class="premium-icon-wrapper" style="color: #a78bfa; --primary: #a78bfa; width: 36px; height: 36px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="width: 18px; height: 18px;"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg></span>
                    Profile Settings
                </h1>
                <p>Customize your profile avatar, contact details, bio, and login credentials.</p>
            </div>

            <!-- PROFILE IMAGE -->
            <?php if($data['profile_image'] != ""){ ?>
                <img src="uploads/profiles/<?php echo htmlspecialchars($data['profile_image']); ?>" class="profile-preview" alt="Profile Preview">
            <?php }else{ ?>
                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" class="profile-preview" alt="Default Profile Preview">
            <?php } ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="Username" value="<?php echo htmlspecialchars($data['username']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" placeholder="Phone Number" value="<?php echo htmlspecialchars($data['phone']); ?>" maxlength="10" pattern="[0-9]{10}" title="Enter exactly 10 digits" required>
                </div>

                <div class="form-group">
                    <label>Bio</label>
                    <textarea name="bio" placeholder="Write your bio..."><?php echo htmlspecialchars($data['bio']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="password" placeholder="Leave blank to keep current password">
                </div>

                <div class="form-group">
                    <label>📸 Upload Profile Image</label>
                    <input type="file" name="profile_image">
                </div>

                <button type="submit" name="update" class="btn-submit">
                    Update Profile
                </button>
            </form>

            <div class="msg">
                <?php echo htmlspecialchars($msg); ?>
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

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const phoneInput = document.querySelector('input[name="phone"]');
        const form = document.querySelector('form');

        if (phoneInput) {
            // Real-time Validation & Sanitization (Strict numbers only)
            phoneInput.addEventListener('keypress', function(e) {
                if (e.key.length === 1 && (e.key < '0' || e.key > '9')) {
                    e.preventDefault();
                }
            });

            phoneInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '');
            });
        }

        if (form && phoneInput) {
            form.addEventListener('submit', function(e) {
                if (phoneInput.value.length !== 10) {
                    e.preventDefault();
                    phoneInput.focus();
                    alert("Phone number must be exactly 10 digits!");
                }
            });
        }
    });
    </script>

</body>
</html>