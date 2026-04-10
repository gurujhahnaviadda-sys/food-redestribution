<?php
// login.php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'auth.php';
require_once 'functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $redirect = $_SESSION['user_type'] . '-dashboard.php';
    header("Location: $redirect");
    exit();
}

$error = '';

// Handle login submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken();
    
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $userType = sanitize($_POST['user_type'] ?? '');
    
    if (empty($email) || empty($password) || empty($userType)) {
        $error = 'Please fill in all fields.';
    } elseif (!in_array($userType, ['donor', 'recipient', 'partner'])) {
        $error = 'Invalid user type.';
    } else {
        $result = attemptLogin($email, $password, $userType);
        
        if ($result['success']) {
            header("Location: " . $result['user_type'] . "-dashboard.php");
            exit();
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HarvestBridge | Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@300;400;700;900&family=Lora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Lora', serif; background: #f8faf5; }
        h1, h2, h3 { font-family: 'Merriweather', serif; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        
        .site-header { background: white; box-shadow: 0 2px 15px rgba(0,0,0,0.08); position: sticky; top: 0; z-index: 1000; }
        .nav-container { display: flex; justify-content: space-between; align-items: center; padding: 20px; }
        .logo-area { display: flex; align-items: center; gap: 12px; }
        .logo-text { font-size: 24px; font-weight: 700; color: #1a4d2a; }
        .main-nav ul { display: flex; list-style: none; gap: 32px; }
        .main-nav a { text-decoration: none; color: #2c3e2f; transition: color 0.3s; }
        .main-nav a:hover, .main-nav a.active { color: #e87c1f; }
        .mobile-toggle { display: none; font-size: 24px; cursor: pointer; }
        
        .login-hero { background: linear-gradient(135deg, #1a4d2a 0%, #2d6a4f 100%); padding: 60px 0; text-align: center; color: white; }
        .login-hero h1 { font-size: 48px; margin-bottom: 12px; }
        .login-hero p { font-size: 18px; }
        
        .login-section { padding: 80px 0; }
        .login-container { max-width: 500px; margin: 0 auto; background: white; border-radius: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); overflow: hidden; }
        .login-tabs { display: flex; background: #f0f5ec; }
        .tab-btn { flex: 1; padding: 16px; background: transparent; border: none; font-size: 16px; font-weight: 700; cursor: pointer; color: #4a6741; }
        .tab-btn.active { background: white; color: #e87c1f; border-bottom: 3px solid #e87c1f; }
        .login-form { display: none; padding: 40px; }
        .login-form.active-form { display: block; }
        .form-header { text-align: center; margin-bottom: 30px; }
        .form-header i { font-size: 48px; color: #e87c1f; margin-bottom: 12px; }
        .form-header h2 { font-size: 28px; color: #1a4d2a; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #2d3e2b; }
        .form-group input { width: 100%; padding: 14px 16px; border: 1px solid #d4decb; border-radius: 12px; font-family: 'Lora', serif; }
        .form-group input:focus { outline: none; border-color: #e87c1f; }
        .form-options { display: flex; justify-content: space-between; margin-bottom: 25px; }
        .btn { padding: 14px 32px; border-radius: 40px; font-weight: 600; border: none; cursor: pointer; }
        .btn-primary { background: #e87c1f; color: white; width: 100%; }
        .btn-primary:hover { background: #c96b1a; transform: translateY(-2px); }
        .alert-message { padding: 12px; border-radius: 10px; margin-bottom: 20px; display: none; }
        .alert-error { display: block; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .register-prompt { text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #e0e8dc; }
        .register-prompt a { color: #e87c1f; text-decoration: none; }
        .login-demo-note { background: #fef9e6; padding: 15px; text-align: center; font-size: 13px; border-top: 1px solid #e0e8dc; }
        
        @media (max-width: 768px) {
            .main-nav ul { display: none; position: absolute; top: 70px; left: 0; right: 0; background: white; flex-direction: column; padding: 20px; }
            .main-nav.nav-open ul { display: flex; }
            .mobile-toggle { display: block; }
            .login-form { padding: 25px; }
        }
    </style>
</head>
<body>

<header class="site-header">
    <div class="container nav-container">
        <div class="logo-area"><span class="logo-text">HarvestBridge</span></div>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="donate.php">Donate</a></li>
                <li><a href="request.php">Request Food</a></li>
                <li><a href="login.php" class="active">Login</a></li>
            </ul>
        </nav>
        <div class="mobile-toggle"><i class="fas fa-bars"></i></div>
    </div>
</header>

<section class="login-hero">
    <div class="container">
        <h1>Welcome Back</h1>
        <p>Access your account to manage donations and track impact</p>
    </div>
</section>

<section class="login-section">
    <div class="container">
        <div class="login-container">
            <?php if($error): ?>
                <div class="alert-message alert-error" style="margin: 20px;"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="login-tabs">
                <button class="tab-btn active" data-tab="donor">Donor</button>
                <button class="tab-btn" data-tab="recipient">Recipient</button>
                <button class="tab-btn" data-tab="partner">Partner</button>
            </div>

            <form id="donor-form" class="login-form active-form" method="POST">
                <input type="hidden" name="user_type" value="donor">
                <?php echo csrfField(); ?>
                <div class="form-header"><i class="fas fa-hand-holding-heart"></i><h2>Donor Login</h2></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
                <div class="form-options"><label><input type="checkbox" name="remember_me"> Remember me</label><a href="forgot-password.php">Forgot password?</a></div>
                <button type="submit" class="btn btn-primary">Sign In</button>
                <div class="register-prompt"><p>New donor? <a href="register.php?type=donor">Create account</a></p></div>
            </form>

            <form id="recipient-form" class="login-form" method="POST">
                <input type="hidden" name="user_type" value="recipient">
                <?php echo csrfField(); ?>
                <div class="form-header"><i class="fas fa-utensils"></i><h2>Recipient Login</h2></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
                <div class="form-options"><label><input type="checkbox" name="remember_me"> Remember me</label><a href="forgot-password.php">Forgot password?</a></div>
                <button type="submit" class="btn btn-primary">Sign In</button>
                <div class="register-prompt"><p>Need assistance? <a href="register.php?type=recipient">Register here</a></p></div>
            </form>

            <form id="partner-form" class="login-form" method="POST">
                <input type="hidden" name="user_type" value="partner">
                <?php echo csrfField(); ?>
                <div class="form-header"><i class="fas fa-building"></i><h2>Partner Login</h2></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
                <div class="form-options"><label><input type="checkbox" name="remember_me"> Remember me</label><a href="forgot-password.php">Forgot password?</a></div>
                <button type="submit" class="btn btn-primary">Sign In</button>
                <div class="register-prompt"><p>Partner with us? <a href="contact.php">Contact our team</a></p></div>
            </form>

            <div class="login-demo-note"><i class="fas fa-info-circle"></i> Demo: Use any email/password for testing</div>
        </div>
    </div>
</section>

<script>
    const tabs = document.querySelectorAll('.tab-btn');
    const forms = document.querySelectorAll('.login-form');
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            const tabId = tab.getAttribute('data-tab');
            tabs.forEach(t => t.classList.remove('active'));
            forms.forEach(f => f.classList.remove('active-form'));
            tab.classList.add('active');
            document.getElementById(tabId + '-form').classList.add('active-form');
        });
    });
    document.querySelector('.mobile-toggle')?.addEventListener('click', () => {
        document.querySelector('.main-nav').classList.toggle('nav-open');
    });
</script>
</body>
</html>
