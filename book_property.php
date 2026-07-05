<?php
session_start();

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

include "config.php";
require_once "mail_helper.php";

if(!isset($_SESSION['username'])){
    header("Location: login.html");
    exit();
}

$id = $_GET['id'] ?? '';

$stmt = mysqli_prepare($conn, "SELECT * FROM properties WHERE id = ?");
mysqli_stmt_bind_param($stmt, "s", $id);
mysqli_stmt_execute($stmt);
$query_result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($query_result);

$msg = "";

if(isset($_POST['book'])){
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        die("CSRF verification failed! Security violation block. ❌");
    }

$name = $_POST['name'];
$email = $_POST['email'];
$phone = $_POST['phone'];
$message = $_POST['message'];
$owner_email = $data['owner_email'] ?? '';
$session_email = $_SESSION['email'] ?? '';

$insert_stmt = mysqli_prepare($conn, "INSERT INTO bookings (property_id, user_email, owner_email, status, customer_name, customer_email, phone, message) VALUES (?, ?, ?, 'Pending', ?, ?, ?, ?)");
mysqli_stmt_bind_param($insert_stmt, "sssssss", $id, $session_email, $owner_email, $name, $email, $phone, $message);
$insert = mysqli_stmt_execute($insert_stmt);

if($insert){
    $msg = "Booking Request Sent Successfully ✅";
    
    // Trigger FCM Notifications to Customer, Owner, and Admins
    require_once "fcm_helper.php";
    
    $booking_id = mysqli_insert_id($conn);
    $property_title = $data['title'] ?? 'property';
    $customer_name = htmlspecialchars($name);
    
    // 1. Notify the Property Owner
    $owner_title = "New Booking Request! 🏡";
    $owner_body = "{$customer_name} has requested a booking for '{$property_title}'. Click to manage.";
    $owner_link = "http://localhost/stayconnect/manage_bookings.php";
    send_fcm_notification_to_user($conn, $owner_email, $owner_title, $owner_body, $owner_link);
    
    // 2. Notify All Admins
    $admin_title = "New Booking Logged 📋";
    $admin_body = "Booking ID #{$booking_id} created for '{$property_title}' by {$customer_name}.";
    $admin_link = "http://localhost/stayconnect/admin.php";
    send_fcm_notification_to_admins($conn, $admin_title, $admin_body, $admin_link);
    
    // 3. Notify the Customer (Confirmation)
    $cust_title = "Booking Request Sent! 📬";
    $cust_body = "Your booking request for '{$property_title}' has been successfully sent to the owner.";
    $cust_link = "http://localhost/stayconnect/booking_history.php";
    send_fcm_notification_to_user($conn, $session_email, $cust_title, $cust_body, $cust_link);

    // 4. Send Email Confirmation to Customer
    $customer_subject = "StayConnect - Booking Request Received 🏡";
    $customer_body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 12px; background-color: #ffffff;'>
            <div style='text-align: center; margin-bottom: 20px;'>
                <h2 style='color: #4f46e5; margin: 0;'>StayConnect</h2>
                <p style='color: #64748b; font-size: 14px;'>Your premium housing companion</p>
            </div>
            <div style='border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 20px 0; margin-bottom: 20px;'>
                <p style='color: #334155; font-size: 16px; line-height: 1.5;'>Hello " . htmlspecialchars($name) . ",</p>
                <p style='color: #334155; font-size: 16px; line-height: 1.5;'>Your booking request for the property <strong>" . htmlspecialchars($property_title) . "</strong> has been submitted successfully!</p>
                
                <div style='background: rgba(79, 70, 229, 0.05); border: 1px solid rgba(79, 70, 229, 0.15); padding: 15px; border-radius: 10px; margin: 20px 0;'>
                    <h3 style='color: #4f46e5; margin-top: 0; margin-bottom: 10px; font-size: 16px;'>🏡 Property Details</h3>
                    <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Property:</strong> " . htmlspecialchars($property_title) . "</p>
                    <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Location:</strong> " . htmlspecialchars($data['location'] ?? '') . "</p>
                    <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Rent:</strong> ₹ " . htmlspecialchars($data['rent'] ?? '') . "/month</p>
                    <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Status:</strong> <span style='background: #fef3c7; color: #d97706; padding: 2px 8px; border-radius: 4px; font-weight: bold; font-size: 12px;'>Pending Owner Approval</span></p>
                </div>
                
                <p style='color: #475569; font-size: 14.5px; line-height: 1.5;'>The property owner has been notified and will review your request. We will notify you by email as soon as they make a decision.</p>
            </div>
            <div style='text-align: center; color: #94a3b8; font-size: 12px;'>
                <p>If you have any questions, feel free to reply to this email or contact support.</p>
                <p>© 2026 StayConnect. All rights reserved.</p>
            </div>
        </div>
    ";
    send_stayconnect_email($email, $customer_subject, $customer_body);

    // 5. Send Email Alert to Property Owner
    if ($owner_email) {
        $owner_subject = "StayConnect - New Booking Request for " . $property_title . " 🏡";
        $owner_body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 12px; background-color: #ffffff;'>
                <div style='text-align: center; margin-bottom: 20px;'>
                    <h2 style='color: #4f46e5; margin: 0;'>StayConnect</h2>
                    <p style='color: #64748b; font-size: 14px;'>Your premium housing companion</p>
                </div>
                <div style='border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 20px 0; margin-bottom: 20px;'>
                    <p style='color: #334155; font-size: 16px; line-height: 1.5;'>Hello,</p>
                    <p style='color: #334155; font-size: 16px; line-height: 1.5;'>You have received a new booking request for your property: <strong>" . htmlspecialchars($property_title) . "</strong>.</p>
                    
                    <div style='background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.15); padding: 15px; border-radius: 10px; margin: 20px 0;'>
                        <h3 style='color: #059669; margin-top: 0; margin-bottom: 10px; font-size: 16px;'>👤 Customer Details</h3>
                        <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Name:</strong> " . htmlspecialchars($name) . "</p>
                        <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
                        <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Phone:</strong> " . htmlspecialchars($phone) . "</p>
                        " . (!empty($message) ? "<p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Message:</strong> \"" . htmlspecialchars($message) . "\"</p>" : "") . "
                    </div>
                    
                    <p style='color: #334155; font-size: 14.5px; line-height: 1.5; margin-bottom: 25px;'>Please log in to your dashboard to approve or decline this request.</p>
                    
                    <div style='text-align: center; margin: 25px 0;'>
                        <a href='http://localhost/stayconnect/manage_bookings.php' style='display: inline-block; padding: 12px 24px; color: #ffffff; background-color: #4f46e5; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 15px; box-shadow: 0 4px 6px rgba(79, 70, 229, 0.2);'>Manage Bookings</a>
                    </div>
                </div>
                <div style='text-align: center; color: #94a3b8; font-size: 12px;'>
                    <p>Do not reply to this email directly. Use the StayConnect platform to communicate.</p>
                    <p>© 2026 StayConnect. All rights reserved.</p>
                </div>
            </div>
        ";
        send_stayconnect_email($owner_email, $owner_subject, $owner_body);
    }
}else{
    $msg = "Failed ❌";
}

}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Property - StayConnect</title>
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
        </div>
    </div>

    <!-- MAIN -->
    <div class="main">
        <div class="box profile-box form-container auth-box">
            <!-- BACK BUTTON -->
            <a href="property_details.php?id=<?php echo $id; ?>" class="btn-back">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Cancel & Go Back
            </a>

            <?php

            $main_img = trim($data['image']);
            $src = "uploads/" . $main_img;
            if(!file_exists($src) && file_exists("uploads/images/" . $main_img)) {
                $src = "uploads/images/" . $main_img;
            }
            ?>
            <img src="<?php echo htmlspecialchars($src); ?>" class="form-image">

            <div class="form-header" style="text-align: left; margin-bottom: 25px;">
                <h1 style="font-size: 28px; background: linear-gradient(135deg, #ffd700 0%, #ff7e5f 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 8px;">
                    <?php echo $data['title']; ?>
                </h1>
                <p style="margin-bottom: 6px;">📍 <?php echo $data['location']; ?></p>
                <p style="font-size: 20px; font-weight: 800; color: var(--accent-gold);">₹ <?php echo $data['rent']; ?>/month</p>
            </div>

            <!-- FORM -->
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                <div class="form-group">
                    <label>👤 Your Name</label>
                    <input type="text" name="name" placeholder="Enter your name" required>
                </div>

                <div class="form-group">
                    <label>📧 Your Email</label>
                    <input type="email" name="email" placeholder="Enter your email" required>
                </div>

                <div class="form-group">
                    <label>📞 Mobile Number</label>
                    <input type="tel" name="phone" placeholder="Enter mobile number" maxlength="10" pattern="[0-9]{10}" title="Enter exactly 10 digits" required>
                </div>

                <div class="form-group">
                    <label>💬 Message to Owner</label>
                    <textarea name="message" placeholder="Optional message to owner..."></textarea>
                </div>

                <button type="submit" name="book" class="login-btn btn-block">
                    Confirm Booking Request
                </button>

            </form>

            <div class="msg">
                <?php echo $msg; ?>
            </div>

        </div>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        <div class="footer-container">
            <div class="footer-col">
                <h2>StayConnect</h2>
                <p>Find homes, PGs, and hostels easily with our premium and secure property booking platform.</p>
            </div>
            <div class="footer-col">
                <h3>Quick Links</h3>
                <p><a href="<?php echo $home_link; ?>">Home</a></p>
                <p><a href="<?php echo $about_link; ?>">About</a></p>
                <p><a href="view_properties.php">Explore</a></p>
                <p><a href="contact.php">Contact</a></p>
            </div>
            <div class="footer-col">
                <h3>Services</h3>
                <p>Property Upload</p>
                <p>Booking System</p>
                <p>Favorites</p>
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
                    alert("Mobile number must be exactly 10 digits!");
                }
            });
        }
    });
    </script>

</body>
</html>