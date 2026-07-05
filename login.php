<?php
session_start();

include "config.php";

$email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    header("Location: login.html?error=empty_fields");
    exit();
}

/* FIND USER USING PREPARED STATEMENTS */
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

/* USER EXISTS */
if(mysqli_num_rows($result) > 0){
    $row = mysqli_fetch_assoc($result);

    /* CHECK PASSWORD (STRICT CRYPTOGRAPHIC VERIFICATION) */
    if(password_verify($password, $row['password'])){
        /* SESSION */
        $_SESSION['id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['email'] = $row['email'];
        $_SESSION['role'] = $row['role'];
        $_SESSION['phone'] = $row['phone'];

        $role = strtolower(trim($row['role']));
        /* REDIRECT BASED ON ROLE */
        if($role == "admin"){
            header("Location: admin.php");
            exit();
        } else {
            header("Location: dashboard.php");
            exit();
        }
    }
    /* WRONG PASSWORD */
    else {
        header("Location: login.html?error=wrong_password");
        exit();
    }
}
/* USER NOT FOUND */
else {
    header("Location: login.html?error=user_not_found");
    exit();
}
?>