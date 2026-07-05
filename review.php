<?php
session_start();

include "config.php";

if(!isset($_SESSION['username'])){
    header("Location: login.html");
    exit();
}

$msg = "";
$id = $_GET['id'] ?? '';
$email = $_SESSION['email'] ?? '';

/* CHECK IF CURRENT USER IS THE OWNER OF THIS PROPERTY */
$is_owner = false;
$check_owner_stmt = mysqli_prepare($conn, "SELECT owner_email FROM properties WHERE id = ?");
mysqli_stmt_bind_param($check_owner_stmt, "s", $id);
mysqli_stmt_execute($check_owner_stmt);
$check_owner_res = mysqli_stmt_get_result($check_owner_stmt);

if ($check_owner_res && mysqli_num_rows($check_owner_res) > 0) {
    $prop_data = mysqli_fetch_assoc($check_owner_res);
    if ($prop_data['owner_email'] === $email) {
        $is_owner = true;
    }
}

if(isset($_POST['submit'])){
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        die("CSRF verification failed! Security violation block. ❌");
    }

    if ($is_owner) {
        echo "<script>alert('You cannot review your own property ❌'); window.location='property_details.php?id=" . urlencode($id) . "';</script>";
        exit();
    }

    $username = $_SESSION['username'];
    $rating = $_POST['rating'] ?? '';
    $review = $_POST['review'] ?? '';

    $insert_stmt = mysqli_prepare($conn, "INSERT INTO reviews (property_id, username, rating, review) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($insert_stmt, "ssss", $id, $username, $rating, $review);

    if(mysqli_stmt_execute($insert_stmt)){
        $msg = "Review Added Successfully ✅";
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

<title>Reviews</title>

<link rel="stylesheet" href="style.css?v=12">
<script src="theme.js?v=12"></script>



</head>

<body>

<div class="box profile-box form-container">

    <!-- BACK BUTTON -->
    <a href="property_details.php?id=<?php echo $id; ?>" class="btn-back">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
        Back to Property
    </a>

    <h2>⭐ Property Reviews</h2>


    <?php if (!$is_owner): ?>
        <form method="POST">
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

        <select name="rating" required>

        <option value="">Select Rating</option>

        <option value="5">⭐⭐⭐⭐⭐</option>

        <option value="4">⭐⭐⭐⭐</option>

        <option value="3">⭐⭐⭐</option>

        <option value="2">⭐⭐</option>

        <option value="1">⭐</option>

        </select>

        <textarea
        name="review"
        placeholder="Write your review..."
        required>
        </textarea>

        <button
        type="submit"
        name="submit">

        Submit Review

        </button>

        </form>

        <div class="msg">
        <?php echo $msg; ?>
        </div>
    <?php else: ?>
        <div style="background: rgba(234, 179, 8, 0.08); border: 1px solid rgba(234, 179, 8, 0.2); padding: 20px; border-radius: 16px; margin: 25px 0; display: flex; align-items: center; gap: 12px; animation: fadeIn 0.3s ease;">
            <span style="font-size: 24px;">ℹ️</span>
            <p style="color: var(--text-muted); font-size: 14.5px; line-height: 1.6; margin: 0; font-weight: 500;">
                You are the <strong>Owner</strong> of this property. You cannot submit reviews on your own property, but you can view all feedback left by customers below.
            </p>
        </div>
    <?php endif; ?>

<!-- SHOW REVIEWS -->
<div class="review-list">

<?php

$reviews_stmt = mysqli_prepare($conn, "SELECT * FROM reviews WHERE property_id = ? ORDER BY id DESC");
mysqli_stmt_bind_param($reviews_stmt, "s", $id);
mysqli_stmt_execute($reviews_stmt);
$reviews = mysqli_stmt_get_result($reviews_stmt);

while($r=mysqli_fetch_assoc($reviews)){

?>

<div class="box review-card">

<h3>
<?php echo htmlspecialchars($r['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</h3>

<div class="stars">

<?php
for($i=1;$i<=$r['rating'];$i++){
    echo "⭐";
}
?>

</div>

<p>
<?php echo htmlspecialchars($r['review'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
</p>

</div>

<?php } ?>

</div>

</div>

</body>
</html>