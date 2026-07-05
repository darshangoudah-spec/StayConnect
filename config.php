<?php
// Harden PHP session cookies security (only if session hasn't started yet)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
}
// On HTTPS enabled production servers, uncomment the line below:
// if (session_status() === PHP_SESSION_NONE) { ini_set('session.cookie_secure', 1); }

// On live hosts, "localhost" is usually kept, but you must replace root/empty pass with live credentials
$conn = mysqli_connect("127.0.0.1", "root", "", "stayconnect");

if(!$conn){
    die("Connection Failed");
}

// Auto-provision contact_messages table if missing
$create_messages_table = "CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
mysqli_query($conn, $create_messages_table);

// Auto-provision owner_justification column in reports table if missing
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM reports LIKE 'owner_justification'");
if ($check_col && mysqli_num_rows($check_col) === 0) {
    mysqli_query($conn, "ALTER TABLE reports ADD COLUMN owner_justification TEXT NULL DEFAULT NULL");
}

// Generate a cryptographically secure global CSRF token if session is active
if (session_status() === PHP_SESSION_ACTIVE) {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}
?>
