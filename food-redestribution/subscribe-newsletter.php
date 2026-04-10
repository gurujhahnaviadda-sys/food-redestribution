<?php
// subscribe-newsletter.php
require_once 'config/database.php';
require_once 'functions.php';

// Create newsletter subscribers table
$sql = "CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) UNIQUE NOT NULL,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'unsubscribed') DEFAULT 'active'
)";
$conn->query($sql);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    
    if (validateEmail($email)) {
        // Check if already subscribed
        $existing = getRow("SELECT id FROM newsletter_subscribers WHERE email = ?", [$email], "s");
        
        if ($existing) {
            updateData("UPDATE newsletter_subscribers SET status = 'active', subscribed_at = NOW() WHERE email = ?", [$email], "s");
            $message = "You have been re-subscribed successfully!";
        } else {
            insertData("INSERT INTO newsletter_subscribers (email) VALUES (?)", [$email], "s");
            $message = "Thank you for subscribing to our newsletter!";
        }
        
        // Send welcome email
        $subject = "Welcome to HarvestBridge Newsletter";
        $body = "<h2>Welcome!</h2><p>Thank you for subscribing to the HarvestBridge newsletter. You'll receive updates about our food distribution programs, impact stories, and volunteer opportunities.</p>";
        sendEmail($email, $subject, $body);
        
        $_SESSION['flash_message'] = $message;
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
        exit();
    } else {
        $_SESSION['flash_message'] = "Please enter a valid email address.";
        $_SESSION['flash_type'] = "error";
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
        exit();
    }
}
?>