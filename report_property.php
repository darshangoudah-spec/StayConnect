<?php
session_start();

include "config.php";

if(!isset($_SESSION['email'])){
    header("Location: login.html");
    exit();
}

$msg = "";
$id = $_GET['id'] ?? '';
$email = $_SESSION['email'];

/* SERVER SIDE PREVENT OWNER REPORTING SELF USING PREPARED STATEMENT */
$check_owner_stmt = mysqli_prepare($conn, "SELECT owner_email FROM properties WHERE id = ?");
mysqli_stmt_bind_param($check_owner_stmt, "s", $id);
mysqli_stmt_execute($check_owner_stmt);
$check_owner_res = mysqli_stmt_get_result($check_owner_stmt);

if ($check_owner_res && mysqli_num_rows($check_owner_res) > 0) {
    $prop = mysqli_fetch_assoc($check_owner_res);
    if ($prop['owner_email'] === $email) {
        echo "
        <script>
        alert('You cannot report your own property ❌');
        window.location='view_properties.php';
        </script>
        ";
        exit();
    }
}

if(isset($_POST['submit'])){
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        die("CSRF verification failed! Security violation block. ❌");
    }

    $reason = $_POST['reason'] ?? '';
    $insert_stmt = mysqli_prepare($conn, "INSERT INTO reports (property_id, user_email, reason) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($insert_stmt, "sss", $id, $email, $reason);
    if(mysqli_stmt_execute($insert_stmt)){
        $msg = "Report Submitted Successfully 🚨";
    }else{
        $msg = "Failed ❌";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Report Property</title>

<link rel="stylesheet" href="style.css?v=12">
<script src="theme.js?v=12"></script>

</head>

<body>

<div class="box profile-box form-container">

    <!-- BACK BUTTON -->
    <a href="property_details.php?id=<?php echo $id; ?>" class="btn-back">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
        Cancel & Go Back
    </a>

    <h2>
        🚨 Report Property
    </h2>


<form method="POST">
<!-- CSRF Token -->
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

<textarea
name="reason"
placeholder="Write report reason..."
required>
</textarea>

<button
type="submit"
name="submit">

Submit Report

</button>

</form>

<div class="msg">
<?php echo $msg; ?>
</div>

</div>

</body>
</html>