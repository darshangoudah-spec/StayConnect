<?php
/**
 * StayConnect FCM Token Sync Endpoint
 * Saves/updates client FCM tokens in the MySQL database.
 * Automatically provisions the user_fcm_tokens table on first execution.
 */
session_start();
include "config.php";

header('Content-Type: application/json');

// Session check
if (!isset($_SESSION['email'])) {
    echo json_encode(['success' => false, 'error' => 'Authentication required. Please log in first.']);
    exit();
}

$user_email = $_SESSION['email'];

// Read JSON input payload
$data = json_decode(file_get_contents('php://input'), true);
$token = $data['token'] ?? '';

if (empty($token)) {
    echo json_encode(['success' => false, 'error' => 'FCM registration token is required.']);
    exit();
}

// 1. Auto-Provision Table Schema if it does not exist yet
$table_query = "CREATE TABLE IF NOT EXISTS user_fcm_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_email VARCHAR(255) NOT NULL,
    token TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_token (user_email, token(100))
)";

if (!mysqli_query($conn, $table_query)) {
    echo json_encode(['success' => false, 'error' => 'Table auto-provisioning failed: ' . mysqli_error($conn)]);
    exit();
}

// 3. Upsert token details (insert or refresh update time on duplicate keys) using prepared statement
$upsert_stmt = mysqli_prepare($conn, "INSERT INTO user_fcm_tokens (user_email, token) VALUES (?, ?) ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP");
mysqli_stmt_bind_param($upsert_stmt, "ss", $user_email, $token);

if (mysqli_stmt_execute($upsert_stmt)) {
    echo json_encode(['success' => true, 'message' => 'FCM registration token synchronized successfully.']);
} else {
    echo json_encode(['success' => false, 'error' => 'Database operation failed: ' . mysqli_error($conn)]);
}
?>
