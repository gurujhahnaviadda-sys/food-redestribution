<?php
// forgot-password.php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'csrf.php';
require_once 'functions.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken();
    
    $email = sanitize($_POST['email']);
    $userType = sanitize($_POST['user_type']);
    
    if (empty($email) || empty($userType)) {
        $error = 'Please fill in all fields.';
    } else {
        $user = getUserByEmail($email, $userType);
        
        if ($user) {
            // Generate reset token
            $token = generateToken();
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $table = "users";
            updateData("UPDATE $table SET reset_token = ?, reset_expires = ? WHERE id = ?", [$token, $expires, $user['id']], "ssi");
            
            // Send reset email
            $resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/reset-password.php?token=" . $token . "&type=" . $userType;
            $subject = "Password Reset Request - HarvestBridge";
            $messageBody = "<h2>Password Reset</h2><p>Click the link below to reset your password:</p><p><a href='$resetLink'>$resetLink</a></p><p>This link expires in 1 hour.</p>";
            
            sendEmail($email, $subject, $messageBody);
            $message = "Password reset link has been sent to your email address.";
        } else {
            $error = "No account found with that email address.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | HarvestBridge</title>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@300;400;700;900&family=Lora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Lora', serif; background: #f8faf5; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .forgot-container { max-width: 450px; background: white; padding: 40px; border-radius: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
        h1 { color: #1a4d2a; margin-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; }
        input, select { width: 100%; padding: 12px; border: 1px solid #d4decb; border-radius: 8px; font-family: 'Lora', serif; }
        .btn { background: #e87c1f; color: white; padding: 12px; border: none; border-radius: 8px; width: 100%; cursor: pointer; font-weight: 600; }
        .alert-success { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .alert-error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #e87c1f; text-decoration: none; }
    </style>
</head>
<body>
    <div class="forgot-container">
        <h1>Forgot Password</h1>
        <p style="margin-bottom: 20px;">Enter your email to receive a password reset link.</p>
        
        <?php if($message): ?>
            <div class="alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Account Type</label>
                <select name="user_type" required>
                    <option value="donor">Donor</option>
                    <option value="recipient">Recipient</option>
                    <option value="partner">Partner</option>
                </select>
            </div>
            <button type="submit" class="btn">Send Reset Link</button>
        </form>
        <div class="back-link"><a href="login.php">Back to Login</a></div>
    </div>
</body>
</html>