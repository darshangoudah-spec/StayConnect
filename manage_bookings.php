<?php
session_start();

include "config.php";
require_once "mail_helper.php";

if(!isset($_SESSION['email'])){
    header("Location: login.html");
    exit();
}

if($_SESSION['role'] != 'owner'){
    echo "Access Denied";
    exit();
}

$home_link = 'owner_dashboard.php';
$about_link = 'owner_about.php';
$dashboard_link = 'owner_dashboard.php';

$owner_email = $_SESSION['email'];

/* APPROVE */
if(isset($_GET['approve'])){

    $id = $_GET['approve'] ?? '';

    // Retrieve details for FCM and Email notifications before updating using prepared statement
    $info_stmt = mysqli_prepare($conn, "SELECT b.customer_name, b.customer_email, b.user_email, p.title, b.property_id FROM bookings b JOIN properties p ON b.property_id = p.id WHERE b.id = ?");
    mysqli_stmt_bind_param($info_stmt, "s", $id);
    mysqli_stmt_execute($info_stmt);
    $booking_info = mysqli_fetch_assoc(mysqli_stmt_get_result($info_stmt));

    $customer_name = $booking_info['customer_name'] ?? 'Customer';
    $customer_email = $booking_info['customer_email'] ?: ($booking_info['user_email'] ?? '');
    $property_title = $booking_info['title'] ?? 'property';
    $property_id = $booking_info['property_id'] ?? '';

    $update_stmt = mysqli_prepare($conn, "UPDATE bookings SET status='Approved' WHERE id = ?");
    mysqli_stmt_bind_param($update_stmt, "s", $id);
    $update = mysqli_stmt_execute($update_stmt);

    if($update){
        if($property_id){
            $prop_stmt = mysqli_prepare($conn, "UPDATE properties SET status='Booked' WHERE id = ?");
            mysqli_stmt_bind_param($prop_stmt, "s", $property_id);
            mysqli_stmt_execute($prop_stmt);
        }

        require_once "fcm_helper.php";
        
        // 1. Notify the Customer
        $cust_title = "Booking Approved! 🎉";
        $cust_body = "Great news! Your booking request for '{$property_title}' has been APPROVED by the owner.";
        $cust_link = "http://localhost/stayconnect/booking_history.php";
        send_fcm_notification_to_user($conn, $customer_email, $cust_title, $cust_body, $cust_link);
        
        // 2. Notify All Admins
        $admin_title = "Booking Approved ✅";
        $admin_body = "Booking ID #{$id} for '{$property_title}' was approved by owner {$owner_email}.";
        $admin_link = "http://localhost/stayconnect/admin.php";
        send_fcm_notification_to_admins($conn, $admin_title, $admin_body, $admin_link);

        // 3. Send Email Alert to Customer
        if ($customer_email) {
            $appr_subject = "StayConnect - Booking Request Approved! 🎉";
            $appr_body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 12px; background-color: #ffffff;'>
                    <div style='text-align: center; margin-bottom: 20px;'>
                        <h2 style='color: #4f46e5; margin: 0;'>StayConnect</h2>
                        <p style='color: #64748b; font-size: 14px;'>Your premium housing companion</p>
                    </div>
                    <div style='border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 20px 0; margin-bottom: 20px;'>
                        <p style='color: #334155; font-size: 16px; line-height: 1.5;'>Hello " . htmlspecialchars($customer_name) . ",</p>
                        <p style='color: #334155; font-size: 16px; line-height: 1.5;'>Great news! Your booking request for the property <strong>" . htmlspecialchars($property_title) . "</strong> has been <strong>APPROVED</strong> by the owner! 🎉</p>
                        
                        <div style='background: rgba(16, 185, 129, 0.05); border: 1px solid rgba(16, 185, 129, 0.15); padding: 15px; border-radius: 10px; margin: 20px 0;'>
                            <h3 style='color: #059669; margin-top: 0; margin-bottom: 10px; font-size: 16px;'>✅ Booking Details</h3>
                            <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Property:</strong> " . htmlspecialchars($property_title) . "</p>
                            <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Status:</strong> <span style='background: #d1fae5; color: #065f46; padding: 2px 8px; border-radius: 4px; font-weight: bold; font-size: 12px;'>Approved</span></p>
                            <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Owner Contact:</strong> " . htmlspecialchars($owner_email) . "</p>
                        </div>
                        
                        <p style='color: #334155; font-size: 14.5px; line-height: 1.5;'>You can now coordinate with the owner directly via their email address listed above to complete any moving-in formalities.</p>
                    </div>
                    <div style='text-align: center; color: #94a3b8; font-size: 12px;'>
                        <p>Thank you for choosing StayConnect!</p>
                        <p>© 2026 StayConnect. All rights reserved.</p>
                    </div>
                </div>
            ";
            send_stayconnect_email($customer_email, $appr_subject, $appr_body);
        }
    }

$redirect = 'manage_bookings.php';
if(isset($_GET['redirect'])) {
    $r = $_GET['redirect'];
    if($r === 'dashboard.php' || $r === 'owner_dashboard.php') {
        $redirect = 'owner_dashboard.php';
    } elseif ($r === 'manage_bookings.php') {
        $redirect = 'manage_bookings.php';
    }
}
header("Location: " . $redirect);
exit();

}

/* REJECT */
if(isset($_GET['reject'])){

$id = $_GET['reject'] ?? '';

    // Retrieve details for FCM and Email notifications before updating using prepared statement
    $info_stmt = mysqli_prepare($conn, "SELECT b.customer_name, b.customer_email, b.user_email, p.title FROM bookings b JOIN properties p ON b.property_id = p.id WHERE b.id = ?");
    mysqli_stmt_bind_param($info_stmt, "s", $id);
    mysqli_stmt_execute($info_stmt);
    $booking_info = mysqli_fetch_assoc(mysqli_stmt_get_result($info_stmt));

    $customer_name = $booking_info['customer_name'] ?? 'Customer';
    $customer_email = $booking_info['customer_email'] ?: ($booking_info['user_email'] ?? '');
    $property_title = $booking_info['title'] ?? 'property';

    $update_stmt = mysqli_prepare($conn, "UPDATE bookings SET status='Rejected' WHERE id = ?");
    mysqli_stmt_bind_param($update_stmt, "s", $id);
    $update = mysqli_stmt_execute($update_stmt);

    if($update){
        require_once "fcm_helper.php";
        
        // 1. Notify the Customer
        $cust_title = "Booking Declined ❌";
        $cust_body = "Your booking request for '{$property_title}' has been declined by the owner.";
        $cust_link = "http://localhost/stayconnect/booking_history.php";
        send_fcm_notification_to_user($conn, $customer_email, $cust_title, $cust_body, $cust_link);
        
        // 2. Notify All Admins
        $admin_title = "Booking Declined 🚨";
        $admin_body = "Booking ID #{$id} for '{$property_title}' was declined by owner {$owner_email}.";
        $admin_link = "http://localhost/stayconnect/admin.php";
        send_fcm_notification_to_admins($conn, $admin_title, $admin_body, $admin_link);

        // 3. Send Email Alert to Customer
        if ($customer_email) {
            $rej_subject = "StayConnect - Booking Request Status Update 🏡";
            $rej_body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 12px; background-color: #ffffff;'>
                    <div style='text-align: center; margin-bottom: 20px;'>
                        <h2 style='color: #4f46e5; margin: 0;'>StayConnect</h2>
                        <p style='color: #64748b; font-size: 14px;'>Your premium housing companion</p>
                    </div>
                    <div style='border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; padding: 20px 0; margin-bottom: 20px;'>
                        <p style='color: #334155; font-size: 16px; line-height: 1.5;'>Hello " . htmlspecialchars($customer_name) . ",</p>
                        <p style='color: #334155; font-size: 16px; line-height: 1.5;'>We wanted to update you on your booking request for <strong>" . htmlspecialchars($property_title) . "</strong>.</p>
                        
                        <div style='background: rgba(239, 68, 68, 0.05); border: 1px solid rgba(239, 68, 68, 0.15); padding: 15px; border-radius: 10px; margin: 20px 0;'>
                            <h3 style='color: #dc2626; margin-top: 0; margin-bottom: 10px; font-size: 16px;'>🏡 Booking Status</h3>
                            <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Property:</strong> " . htmlspecialchars($property_title) . "</p>
                            <p style='color: #475569; margin: 5px 0; font-size: 14.5px;'><strong>Status:</strong> <span style='background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 4px; font-weight: bold; font-size: 12px;'>Declined</span></p>
                        </div>
                        
                        <p style='color: #334155; font-size: 14.5px; line-height: 1.5;'>Unfortunately, the owner was unable to accept your request at this time. We encourage you to explore other premium properties available on our platform.</p>
                        
                        <div style='text-align: center; margin: 25px 0;'>
                            <a href='http://localhost/stayconnect/view_properties.php' style='display: inline-block; padding: 12px 24px; color: #ffffff; background-color: #4f46e5; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 15px; box-shadow: 0 4px 6px rgba(79, 70, 229, 0.2);'>Explore Other Properties</a>
                        </div>
                    </div>
                    <div style='text-align: center; color: #94a3b8; font-size: 12px;'>
                        <p>© 2026 StayConnect. All rights reserved.</p>
                    </div>
                </div>
            ";
            send_stayconnect_email($customer_email, $rej_subject, $rej_body);
        }
    }

$redirect = 'manage_bookings.php';
if(isset($_GET['redirect'])) {
    $r = $_GET['redirect'];
    if($r === 'dashboard.php' || $r === 'owner_dashboard.php') {
        $redirect = 'owner_dashboard.php';
    } elseif ($r === 'manage_bookings.php') {
        $redirect = 'manage_bookings.php';
    }
}
header("Location: " . $redirect);
exit();

}

/* REMOVE */
if(isset($_GET['remove'])){

$id = $_GET['remove'] ?? '';

// Retrieve details to check if it was Approved and get property_id using prepared statement
$info_stmt = mysqli_prepare($conn, "SELECT property_id, status FROM bookings WHERE id = ?");
mysqli_stmt_bind_param($info_stmt, "s", $id);
mysqli_stmt_execute($info_stmt);
$booking_info = mysqli_fetch_assoc(mysqli_stmt_get_result($info_stmt));

if($booking_info){
    $property_id = $booking_info['property_id'];
    $status = $booking_info['status'];
    
    // Delete the booking using prepared statement
    $delete_stmt = mysqli_prepare($conn, "DELETE FROM bookings WHERE id = ?");
    mysqli_stmt_bind_param($delete_stmt, "s", $id);
    $delete = mysqli_stmt_execute($delete_stmt);
    
    if($delete){
        // If it was Approved, reset property status to 'Available' using prepared statement
        if($status === 'Approved' && $property_id){
            $prop_stmt = mysqli_prepare($conn, "UPDATE properties SET status='Available' WHERE id = ?");
            mysqli_stmt_bind_param($prop_stmt, "s", $property_id);
            mysqli_stmt_execute($prop_stmt);
        }
    }
}

$redirect = 'manage_bookings.php';
if(isset($_GET['redirect'])) {
    $r = $_GET['redirect'];
    if($r === 'dashboard.php' || $r === 'owner_dashboard.php') {
        $redirect = 'owner_dashboard.php';
    } elseif ($r === 'manage_bookings.php') {
        $redirect = 'manage_bookings.php';
    }
}
header("Location: " . $redirect);
exit();

}

/* FETCH BOOKINGS USING PREPARED STATEMENT */
$query_stmt = mysqli_prepare($conn, "SELECT bookings.*, properties.title FROM bookings JOIN properties ON bookings.property_id = properties.id WHERE properties.owner_email = ? ORDER BY bookings.id DESC");
mysqli_stmt_bind_param($query_stmt, "s", $owner_email);
mysqli_stmt_execute($query_stmt);
$query = mysqli_stmt_get_result($query_stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Manage Bookings</title>

<link rel="stylesheet" href="style.css?v=12">
<script src="theme.js?v=12"></script>



</head>

<body>

<!-- NAVBAR -->
<div class="navbar">

<div class="logo">
StayConnect
</div>

<div class="nav-links" style="display: flex; align-items: center; gap: 15px;">
    <a href="<?php echo $home_link; ?>" class="login-btn">Home</a>
    <a href="<?php echo $about_link; ?>" class="login-btn">About</a>
    <a href="contact.php" class="login-btn">Contact</a>
    <a href="<?php echo $dashboard_link; ?>" class="login-btn">Dashboard</a>
    <a href="logout.php" class="logout-btn">Logout</a>
</div>

</div>

<!-- MAIN -->
<div class="main">

<a href="<?php echo $dashboard_link; ?>" class="btn-back">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
    Back to Dashboard
</a>

<h1 class="title">

📅 Manage Bookings
</h1>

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
<th>Action</th>

</tr>

<?php while($row=mysqli_fetch_assoc($query)){ ?>

<tr>

<td>
<?php echo htmlspecialchars($row['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</td>

<td>
<?php echo htmlspecialchars($row['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</td>

<td>
<?php echo htmlspecialchars($row['customer_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</td>

<td>
<?php echo htmlspecialchars($row['customer_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</td>

<td>
<?php echo htmlspecialchars($row['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</td>

<td>
<?php echo htmlspecialchars($row['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</td>

<td>

<?php

if($row['status']=="Pending"){
echo "<span class='pending'>Pending</span>";
}

elseif($row['status']=="Approved"){
echo "<span class='approved'>Approved</span>";
}

else{
echo "<span class='rejected'>Rejected</span>";
}

?>

</td>

<td>

<?php if($row['status'] == "Pending"){ ?>
<a
href="manage_bookings.php?approve=<?php echo $row['id']; ?>"
class="approve-btn">

Approve

</a>

<a
href="manage_bookings.php?reject=<?php echo $row['id']; ?>"
class="reject-btn">

Reject

</a>

<a
href="manage_bookings.php?remove=<?php echo $row['id']; ?>"
class="remove-btn"
onclick="return confirm('Are you sure you want to remove this pending booking?')">

Remove

</a>
<?php } else { ?>
<div style="display: flex; align-items: center; gap: 10px;">
    <span style="color: var(--text-muted); font-size: 13px;">Processed ✅</span>
    <a
    href="manage_bookings.php?remove=<?php echo $row['id']; ?>"
    class="remove-btn"
    onclick="return confirm('Are you sure you want to remove this booking?<?php echo $row['status'] == 'Approved' ? ' This will make the property available again.' : ''; ?>')">
    
    Remove
    
    </a>
</div>
<?php } ?>

</td>

</tr>

<?php } ?>

</table>

</div>

</div>

<!-- FOOTER -->
<div class="footer">

<div class="footer-bottom">
© 2026 StayConnect
</div>

</div>

</body>
</html>