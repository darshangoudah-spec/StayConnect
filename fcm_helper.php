<?php
/**
 * Firebase Cloud Messaging (FCM) HTTP v1 Helper for StayConnect
 * Handles secure token generation (OAuth 2.0 via RS256 JWT) and notification dispatches
 */

/**
 * Generate a secure OAuth 2.0 access token using standard RS256 JWT assertion.
 * No external composer dependencies required - works natively in XAMPP using PHP OpenSSL extension.
 */
function get_fcm_access_token($service_account_path) {
    if (!file_exists($service_account_path)) {
        return false;
    }
    
    $json = json_decode(file_get_contents($service_account_path), true);
    if (!$json || !isset($json['private_key']) || !isset($json['client_email'])) {
        return false;
    }
    
    $private_key = $json['private_key'];
    $client_email = $json['client_email'];
    
    // Header for RS256 JWT
    $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
    
    // Payload for Google OAuth 2.0 Token Endpoint
    $now = time();
    $payload = json_encode([
        'iss' => $client_email,
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => 'https://oauth2.googleapis.com/token',
        'exp' => $now + 3600,
        'iat' => $now
    ]);
    
    // Base64Url Encoding
    $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
    $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
    
    // Sign using OpenSSL
    $signature = '';
    $success = openssl_sign(
        $base64UrlHeader . "." . $base64UrlPayload,
        $signature,
        $private_key,
        "SHA256"
    );
    
    if (!$success) {
        return false;
    }
    
    $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
    $jwt = $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    
    // CURL request to Google OAuth token endpoint
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt
    ]));
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    if (!$response) {
        return false;
    }
    
    $res_json = json_decode($response, true);
    return $res_json['access_token'] ?? false;
}

/**
 * Dispatches a push notification to a specific FCM device token using the HTTP v1 API.
 */
function send_fcm_notification($token, $title, $body, $click_action = '') {
    $service_account_path = __DIR__ . '/firebase_credentials.json';
    
    // Check if credentials exist
    if (!file_exists($service_account_path)) {
        return ['success' => false, 'error' => 'firebase_credentials.json credentials file not found in stayconnect root. Please download it from Firebase Console.'];
    }
    
    $json = json_decode(file_get_contents($service_account_path), true);
    $project_id = $json['project_id'] ?? '';
    if (!$project_id) {
        return ['success' => false, 'error' => 'project_id not found in firebase_credentials.json'];
    }
    
    // Get OAuth2 Access Token
    $access_token = get_fcm_access_token($service_account_path);
    if (!$access_token) {
        return ['success' => false, 'error' => 'Failed to generate OAuth2 Access Token. Verify openssl PHP extension is enabled.'];
    }
    
    $url = "https://fcm.googleapis.com/v1/projects/{$project_id}/messages:send";
    
    // Create the message payload
    $message = [
        'message' => [
            'token' => $token,
            'notification' => [
                'title' => $title,
                'body' => $body
            ]
        ]
    ];
    
    if ($click_action) {
        $message['message']['data'] = [
            'click_action' => $click_action
        ];
        // Webpush options for linking notifications on click
        $message['message']['webpush'] = [
            'fcm_options' => [
                'link' => $click_action
            ]
        ];
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer {$access_token}",
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code === 200) {
        return ['success' => true, 'response' => json_decode($response, true)];
    } else {
        return ['success' => false, 'error' => "Google API HTTP {$http_code}", 'response' => json_decode($response, true)];
    }
}

/**
 * Dispatches a push notification to all devices registered under a specific user email.
 */
function send_fcm_notification_to_user($conn, $user_email, $title, $body, $click_action = '') {
    // Auto-provision table schema if it does not exist
    $table_query = "CREATE TABLE IF NOT EXISTS user_fcm_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_email VARCHAR(255) NOT NULL,
        token TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_token (user_email, token(100))
    )";
    mysqli_query($conn, $table_query);

    $user_email_esc = mysqli_real_escape_string($conn, $user_email);
    $query = mysqli_query($conn, "SELECT token FROM user_fcm_tokens WHERE user_email='$user_email_esc'");
    
    if (!$query || mysqli_num_rows($query) == 0) {
        return ['success' => false, 'error' => 'No active FCM tokens found for this user.'];
    }
    
    $results = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $token = $row['token'];
        $results[] = send_fcm_notification($token, $title, $body, $click_action);
    }
    
    return ['success' => true, 'dispatches' => $results];
}

/**
 * Dispatches a push notification to all registered Admin users in the system.
 */
function send_fcm_notification_to_admins($conn, $title, $body, $click_action = '') {
    $query = mysqli_query($conn, "SELECT email FROM users WHERE role='admin'");
    if (!$query) {
        return ['success' => false, 'error' => 'Database query failed'];
    }
    
    $results = [];
    while ($row = mysqli_fetch_assoc($query)) {
        $admin_email = $row['email'];
        $res = send_fcm_notification_to_user($conn, $admin_email, $title, $body, $click_action);
        $results[$admin_email] = $res;
    }
    
    return ['success' => true, 'admin_dispatches' => $results];
}
?>
