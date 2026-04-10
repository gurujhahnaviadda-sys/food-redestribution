<?php
// includes/functions.php
// Common helper functions

// Sanitize input
function sanitize($input) {
    global $conn;
    return htmlspecialchars(strip_tags(trim($input)));
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Validate phone number
function validatePhone($phone) {
    return preg_match('/^[\d\s\-\(\)]{10,}$/', $phone);
}

// Hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Generate random token
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Get user by email
function getUserByEmail($email, $userType) {
    $table = "users"; // donors, recipients, partners
    return getRow("SELECT * FROM $table WHERE email = ?", [$email], "s");
}

// Get user by ID
function getUserById($id, $userType) {
    $table = "users";
    return getRow("SELECT * FROM $table WHERE id = ?", [$id], "i");
}

// Update last login time
function updateLastLogin($userId, $userType) {
    global $conn;

    $sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
    updateData($sql, [$userId], "i");
}

// Get user statistics
function getUserStats($user_id, $userType) {
    $stats = [];
    
    if ($userType == 'donor') {
        $stats['total_donations'] = getRow("SELECT COUNT(*) as count, SUM(quantity) as total_qty FROM donations WHERE donor_id = ?", [$user_id], "i");
        $stats['recent_donations'] = getRows("SELECT * FROM donations WHERE donor_id = ? ORDER BY created_at DESC LIMIT 5", [$user_id], "i");
    } elseif ($userType == 'recipient') {
        $stats['total_requests'] = getRow("SELECT COUNT(*) as count FROM food_requests WHERE recipient_id = ?", [$user_id], "i");
        $stats['recent_requests'] = getRows("SELECT * FROM food_requests WHERE recipient_id = ? ORDER BY created_at DESC LIMIT 5", [$user_id], "i");
    } elseif ($userType == 'partner') {
        $stats['total_received'] = getRow("SELECT COUNT(*) as count, SUM(quantity) as total_qty FROM distributions WHERE partner_id = ?", [$user_id], "i");
    }
    
    return $stats;
}

// Send email function (using mail() for demo)
function sendEmail($to, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@harvestbridge.org" . "\r\n";
    return mail($to, $subject, $message, $headers);
}

// Redirect with message
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit();
}

// Display flash message
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        echo '<div class="alert-message alert-' . $type . '">' . htmlspecialchars($_SESSION['flash_message']) . '</div>';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}
?>