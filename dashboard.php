<?php
session_start();

if(!isset($_SESSION['username'])){
    header("Location: login.html");
    exit();
}

$role = strtolower(trim($_SESSION['role'] ?? ''));
if($role === 'owner'){
    header("Location: owner_dashboard.php");
    exit();
} else if($role === 'customer'){
    header("Location: customer_dashboard.php");
    exit();
} else if($role === 'admin'){
    header("Location: admin.php");
    exit();
} else {
    header("Location: login.html");
    exit();
}
?>