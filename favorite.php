<?php
session_start();

include "config.php";

if(!isset($_SESSION['email'])){
    header("Location: login.html");
    exit();
}

$user_email = $_SESSION['email'];

$property_id = $_GET['id'] ?? '';

$check_stmt = mysqli_prepare($conn, "SELECT * FROM favorites WHERE user_email = ? AND property_id = ?");
mysqli_stmt_bind_param($check_stmt, "ss", $user_email, $property_id);
mysqli_stmt_execute($check_stmt);
$check_res = mysqli_stmt_get_result($check_stmt);

if($check_res && mysqli_num_rows($check_res) == 0){
    $insert_stmt = mysqli_prepare($conn, "INSERT INTO favorites (user_email, property_id) VALUES (?, ?)");
    mysqli_stmt_bind_param($insert_stmt, "ss", $user_email, $property_id);
    mysqli_stmt_execute($insert_stmt);
}

header("Location: view_properties.php");
?>