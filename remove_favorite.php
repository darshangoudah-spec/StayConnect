<?php
session_start();

include "config.php";

if(!isset($_SESSION['email'])){
    header("Location: login.html");
    exit();
}

$user_email = $_SESSION['email'];
$property_id = $_GET['id'] ?? '';

// Remove from favorites database using prepared statement
$delete_stmt = mysqli_prepare($conn, "DELETE FROM favorites WHERE user_email = ? AND property_id = ?");
mysqli_stmt_bind_param($delete_stmt, "ss", $user_email, $property_id);
mysqli_stmt_execute($delete_stmt);

header("Location: favorites.php");
exit();
?>
