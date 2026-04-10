<?php
// reset-password.php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'functions.php';

$token = $_GET['token'] ?? '';
$userType = $_GET['type'] ?? '';
$message = '';
$error = '';

if (empty($token) || empty($userType)) {
    die("Invalid reset link.");
}

// Verify token
$table = "users";
$user = getRow("SELECT * FROM $table WHERE reset_token = ? AND reset_expires > NOW()", [$token], "s");

if (!$user) {
    $error = "Invalid or expired reset link. Please request a new one.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    
    if (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $hashedPassword = hashPassword($password);
        updateData("UPDATE $table SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?", [$hashedPassword, $user['id']], "si");
        $message = "Password reset successful! You can now login.";
        header("refresh:3;url=login.php");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | HarvestBridge</title>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@300;400;700;900&family=Lora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Lora', serif; background: #f8faf5; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .reset-container { max-width: 450px; background: white; padding: 40px; border-radius: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
        h1 { color: #1a4d2a; margin-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; }
        input { width: 100%; padding: 12px; border: 1px solid #d4decb; border-radius: 8px; }
        .btn { background: #e87c1f; color: white; padding: 12px; border: none; border-radius: 8px; width: 100%; cursor: pointer; }
        .alert-success { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
        .alert-error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="reset-container">
        <h1>Reset Password</h1>
        
        <?php if($message): ?>
            <div class="alert-success"><?php echo $message; ?> Redirecting to login...</div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($user && !$message): ?>
            <form method="POST">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn">Reset Password</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>