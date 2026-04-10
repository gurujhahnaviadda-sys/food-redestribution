<?php
// request.php - Food Assistance Request Page with PHP integration
session_start();

// Include database configuration and functions
require_once 'config/database.php';
require_once 'functions.php';
require_once 'csrf.php';

$page_title = "HarvestBridge | Request Food Assistance - Get Help Today";
$page_description = "Request food assistance from HarvestBridge. We provide nutritious food to families and individuals in need with dignity and respect.";

// Initialize variables
$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    // Verify CSRF token
    verifyCSRFToken();
    
    // Sanitize and validate inputs
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $state = sanitize($_POST['state'] ?? '');
    $zip = sanitize($_POST['zip'] ?? '');
    $household_size = sanitize($_POST['household_size'] ?? '');
    $assistance_type = sanitize($_POST['assistance_type'] ?? '');
    $dietary_needs = sanitize($_POST['dietary_needs'] ?? '');
    $preferred_language = sanitize($_POST['preferred_language'] ?? 'english');
    $additional_info = sanitize($_POST['additional_info'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($phone)) $errors[] = "Phone number is required.";
    if (empty($address)) $errors[] = "Street address is required.";
    if (empty($city)) $errors[] = "City is required.";
    if (empty($state)) $errors[] = "State is required.";
    if (empty($zip)) $errors[] = "ZIP code is required.";
    if (empty($household_size)) $errors[] = "Household size is required.";
    if (empty($assistance_type)) $errors[] = "Type of assistance is required.";
    
    // Phone validation
    if (!empty($phone) && !preg_match('/^[\d\s\-\(\)]{10,}$/', $phone)) {
        $errors[] = "Please enter a valid phone number (at least 10 digits).";
    }
    
    // Email validation (optional but validate if provided)
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    // ZIP validation
    if (!empty($zip) && strlen($zip) < 5) {
        $errors[] = "Please enter a valid ZIP code.";
    }
    
    if (empty($errors)) {
        // Check if recipient already exists
        $existing_recipient = null;
        if (!empty($email)) {
            $existing_recipient = getRow("SELECT id FROM recipients WHERE email = ?", [$email], "s");
        }
        
        if ($existing_recipient) {
            $recipient_id = $existing_recipient['id'];
        } else {
            // Insert new recipient
            $hashed_password = null; // No password for request-only users
            
            $sql = "INSERT INTO recipients (first_name, last_name, email, phone, password, address, city, state, zip_code, household_size, dietary_restrictions, preferred_language, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')";
            
            $params = [$first_name, $last_name, $email, $phone, $hashed_password, $address, $city, $state, $zip, $household_size, $dietary_needs, $preferred_language];
            $types = "sssssssssisss";
            
            $recipient_id = insertData($sql, $params, $types);
        }
        
        if ($recipient_id) {
            // Insert food request
            $sql = "INSERT INTO food_requests (recipient_id, assistance_type, household_size, dietary_needs, status, created_at) 
                    VALUES (?, ?, ?, ?, 'pending', NOW())";
            
            $params = [$recipient_id, $assistance_type, $household_size, $dietary_needs];
            $types = "isis";
            
            $request_id = insertData($sql, $params, $types);
            
            if ($request_id) {
                // Send confirmation email if email provided
                if (!empty($email)) {
                    $subject = "Food Assistance Request Received - HarvestBridge";
                    $message_body = "
                        <h2>Thank You for Your Request, $first_name!</h2>
                        <p>We have received your food assistance request and our team will contact you within 24-48 hours.</p>
                        <p><strong>Request Details:</strong></p>
                        <ul>
                            <li>Request ID: #$request_id</li>
                            <li>Assistance Type: $assistance_type</li>
                            <li>Household Size: $household_size</li>
                        </ul>
                        <p>If this is an emergency, please call our helpline at <strong>+1 (888) 447-9326</strong>.</p>
                        <p>Thank you for reaching out. We're here to help.</p>
                    ";
                    sendEmail($email, $subject, $message_body);
                }
                
                $success_message = "Thank you for your request. A HarvestBridge team member will contact you within 24-48 hours. If this is an emergency, please call our helpline at +1 (888) 447-9326.";
                
                // Clear form data after successful submission
                $_POST = array();
            } else {
                $error_message = "Unable to submit your request. Please try again later.";
            }
        } else {
            $error_message = "Unable to process your request. Please try again later.";
        }
    } else {
        $error_message = implode(" ", $errors);
    }
}

// Handle newsletter subscription
$newsletter_message = '';
$newsletter_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['newsletter_email'])) {
    $email = sanitize($_POST['newsletter_email']);
    
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $existing = getRow("SELECT id FROM newsletter_subscribers WHERE email = ?", [$email], "s");
        
        if ($existing) {
            updateData("UPDATE newsletter_subscribers SET status = 'active', subscribed_at = NOW() WHERE email = ?", [$email], "s");
            $newsletter_message = "You have been re-subscribed successfully!";
        } else {
            insertData("INSERT INTO newsletter_subscribers (email) VALUES (?)", [$email], "s");
            $newsletter_message = "Thank you for subscribing to our newsletter!";
        }
    } else {
        $newsletter_error = "Please enter a valid email address.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $page_title; ?></title>
  <meta name="description" content="<?php echo $page_description; ?>">
  
  <!-- Google Fonts: Serif -->
  <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@300;400;700;900&family=Lora:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  
  <style>
    /* Reset CSS */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      font-family: 'Lora', serif;
      line-height: 1.6;
      color: #333;
      background: white;
    }
    
    h1, h2, h3, h4, h5, h6 {
      font-family: 'Merriweather', serif;
      font-weight: 700;
    }
    
    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
    }
    
    /* Header Styles */
    .site-header {
      background: white;
      box-shadow: 0 2px 15px rgba(0,0,0,0.08);
      position: sticky;
      top: 0;
      z-index: 1000;
    }
    
    .nav-container {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 20px;
    }
    
    .logo-area {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    
    .logo-img {
      height: 50px;
      width: auto;
    }
    
    .logo-text {
      font-size: 24px;
      font-weight: 700;
      color: #1a4d2a;
      font-family: 'Merriweather', serif;
    }
    
    .nav-list {
      display: flex;
      list-style: none;
      gap: 32px;
    }
    
    .nav-list a {
      text-decoration: none;
      color: #333;
      font-weight: 500;
      transition: color 0.3s;
      font-family: 'Lora', serif;
    }
    
    .nav-list a:hover,
    .nav-list a.active {
      color: #e87c1f;
    }
    
    .mobile-toggle {
      display: none;
      font-size: 24px;
      cursor: pointer;
      color: #1a4d2a;
    }
    
    /* Alert Messages */
    .alert-message {
      padding: 15px;
      border-radius: 10px;
      margin-bottom: 20px;
      font-size: 14px;
    }
    
    .alert-success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    
    .alert-error {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }
    
    /* Page Hero */
    .page-hero {
      background: linear-gradient(135deg, #1a4d2a 0%, #2d6a4f 100%);
      color: white;
      padding: 80px 0;
      text-align: center;
    }
    
    .page-hero h1 {
      font-size: 48px;
      margin-bottom: 16px;
      font-weight: 700;
    }
    
    .page-hero p {
      font-size: 20px;
      max-width: 650px;
      margin: 0 auto;
      opacity: 0.95;
    }
    
    /* Request Main Section */
    .request-main {
      padding: 80px 0;
      background: white;
    }
    
    .request-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 60px;
    }
    
    /* Information Sidebar */
    .info-sidebar h2 {
      font-size: 32px;
      color: #1a4d2a;
      margin-bottom: 20px;
      font-weight: 700;
    }
    
    .info-sidebar > p {
      font-size: 18px;
      color: #555;
      line-height: 1.7;
      margin-bottom: 30px;
    }
    
    .info-card {
      background: #f8faf5;
      padding: 25px;
      border-radius: 20px;
      margin-bottom: 25px;
      transition: transform 0.3s ease;
    }
    
    .info-card:hover {
      transform: translateX(5px);
    }
    
    .info-card i {
      font-size: 36px;
      color: #e87c1f;
      margin-bottom: 15px;
    }
    
    .info-card h3 {
      font-size: 20px;
      color: #1a4d2a;
      margin-bottom: 12px;
      font-weight: 700;
    }
    
    .info-card p {
      color: #666;
      line-height: 1.6;
    }
    
    .info-card ul {
      list-style: none;
      margin-top: 10px;
    }
    
    .info-card ul li {
      padding: 8px 0;
      color: #555;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .info-card ul li i {
      font-size: 14px;
      margin-bottom: 0;
    }
    
    .emergency-note {
      background: #fff3e0;
      border-left: 4px solid #e87c1f;
      padding: 20px;
      border-radius: 12px;
      margin-top: 20px;
    }
    
    .emergency-note i {
      color: #e87c1f;
      margin-right: 10px;
    }
    
    .emergency-note strong {
      color: #1a4d2a;
    }
    
    /* Form Container */
    .form-container {
      background: #f8faf5;
      padding: 40px;
      border-radius: 24px;
    }
    
    .form-container h2 {
      font-size: 28px;
      color: #1a4d2a;
      margin-bottom: 10px;
      font-weight: 700;
    }
    
    .form-intro {
      color: #666;
      margin-bottom: 30px;
    }
    
    .request-form {
      display: flex;
      flex-direction: column;
      gap: 20px;
    }
    
    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
    }
    
    .form-group {
      display: flex;
      flex-direction: column;
    }
    
    .form-group label {
      font-weight: 600;
      margin-bottom: 8px;
      color: #333;
      font-size: 14px;
    }
    
    .form-group label .required {
      color: #e87c1f;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
      padding: 12px 15px;
      border: 1px solid #d4decb;
      border-radius: 10px;
      font-family: 'Lora', serif;
      font-size: 15px;
      transition: all 0.3s ease;
      background: white;
      width: 100%;
    }
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
      outline: none;
      border-color: #e87c1f;
      box-shadow: 0 0 0 3px rgba(232, 124, 31, 0.1);
    }
    
    .btn-submit {
      background: #e87c1f;
      color: white;
      border: none;
      padding: 14px 30px;
      border-radius: 40px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      margin-top: 10px;
      width: 100%;
    }
    
    .btn-submit:hover {
      background: #c96b1a;
      transform: translateY(-2px);
    }
    
    /* How We Help Section */
    .how-we-help {
      background: #f8faf5;
      padding: 80px 0;
    }
    
    .section-header {
      text-align: center;
      margin-bottom: 50px;
    }
    
    .section-header h2 {
      font-size: 36px;
      color: #1a4d2a;
      margin-bottom: 12px;
      font-weight: 700;
    }
    
    .section-header p {
      font-size: 18px;
      color: #666;
      max-width: 600px;
      margin: 0 auto;
    }
    
    .help-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 30px;
    }
    
    .help-card {
      background: white;
      padding: 30px;
      border-radius: 20px;
      text-align: center;
      transition: transform 0.3s ease;
      box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    }
    
    .help-card:hover {
      transform: translateY(-5px);
    }
    
    .help-card i {
      font-size: 48px;
      color: #e87c1f;
      margin-bottom: 20px;
    }
    
    .help-card h3 {
      font-size: 22px;
      color: #1a4d2a;
      margin-bottom: 12px;
      font-weight: 700;
    }
    
    .help-card p {
      color: #666;
      line-height: 1.6;
    }
    
    /* Eligibility Section */
    .eligibility-section {
      padding: 80px 0;
      background: white;
    }
    
    .eligibility-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 40px;
      align-items: center;
    }
    
    .eligibility-content h2 {
      font-size: 32px;
      color: #1a4d2a;
      margin-bottom: 20px;
      font-weight: 700;
    }
    
    .eligibility-content p {
      font-size: 16px;
      line-height: 1.7;
      color: #555;
      margin-bottom: 20px;
    }
    
    .eligibility-list {
      list-style: none;
      margin-top: 20px;
    }
    
    .eligibility-list li {
      padding: 10px 0;
      display: flex;
      align-items: center;
      gap: 12px;
      color: #444;
    }
    
    .eligibility-list li i {
      color: #e87c1f;
      font-size: 18px;
    }
    
    .eligibility-image img {
      width: 100%;
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    /* Testimonials Section */
    .testimonials-section {
      background: #1a4d2a;
      padding: 80px 0;
      color: white;
    }
    
    .testimonials-section .section-header h2 {
      color: white;
    }
    
    .testimonials-section .section-header p {
      color: rgba(255,255,255,0.9);
    }
    
    .testimonial-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 30px;
      max-width: 900px;
      margin: 0 auto;
    }
    
    .testimonial-card {
      background: rgba(255,255,255,0.1);
      padding: 30px;
      border-radius: 20px;
    }
    
    .testimonial-card i {
      font-size: 32px;
      color: #e87c1f;
      margin-bottom: 15px;
      display: block;
    }
    
    .testimonial-card p {
      font-size: 16px;
      line-height: 1.7;
      margin-bottom: 15px;
      font-style: italic;
    }
    
    .testimonial-card h4 {
      font-size: 16px;
      font-weight: 700;
      margin-bottom: 5px;
    }
    
    .testimonial-card span {
      font-size: 13px;
      opacity: 0.8;
    }
    
    /* Footer Styles */
    .site-footer {
      background: #1a2e1a;
      color: #ddd;
      padding: 60px 0 20px;
    }
    
    .footer-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 40px;
    }
    
    .footer-about img {
      max-width: 180px;
      margin-bottom: 16px;
    }
    
    .footer-about p {
      line-height: 1.6;
      font-size: 14px;
    }
    
    .social-icons {
      display: flex;
      gap: 16px;
      margin-top: 20px;
    }
    
    .social-icons a {
      color: #ddd;
      font-size: 20px;
      transition: color 0.3s;
    }
    
    .social-icons a:hover {
      color: #e87c1f;
    }
    
    .footer-links ul {
      list-style: none;
    }
    
    .footer-links li {
      margin-bottom: 10px;
    }
    
    .footer-links a {
      color: #ddd;
      text-decoration: none;
      transition: color 0.3s;
    }
    
    .footer-links a:hover {
      color: #e87c1f;
    }
    
    .footer-contact p {
      margin-bottom: 10px;
      font-size: 14px;
    }
    
    .footer-contact i {
      margin-right: 10px;
      color: #e87c1f;
    }
    
    .footer-newsletter form {
      display: flex;
      gap: 10px;
    }
    
    .footer-newsletter input {
      flex: 1;
      padding: 10px;
      border: none;
      border-radius: 4px;
    }
    
    .footer-newsletter button {
      background: #e87c1f;
      border: none;
      padding: 10px 15px;
      border-radius: 4px;
      color: white;
      cursor: pointer;
      transition: background 0.3s;
    }
    
    .footer-newsletter button:hover {
      background: #c96b1a;
    }
    
    .footer-bottom {
      text-align: center;
      padding-top: 40px;
      margin-top: 40px;
      border-top: 1px solid #2a4a2a;
      font-size: 14px;
    }
    
    .tiny {
      font-size: 12px;
      opacity: 0.7;
      margin-top: 8px;
    }
    
    .footer-links h4,
    .footer-contact h4,
    .footer-newsletter h4 {
      color: white;
      margin-bottom: 20px;
      font-size: 18px;
    }
    
    /* Responsive Styles */
    @media (max-width: 992px) {
      .request-grid {
        grid-template-columns: 1fr;
        gap: 40px;
      }
      .help-grid {
        grid-template-columns: repeat(2, 1fr);
      }
      .eligibility-grid {
        grid-template-columns: 1fr;
      }
      .testimonial-grid {
        grid-template-columns: 1fr;
      }
    }
    
    @media (max-width: 768px) {
      .page-hero h1 {
        font-size: 36px;
      }
      .page-hero p {
        font-size: 18px;
      }
      .form-container {
        padding: 25px;
      }
      .form-row {
        grid-template-columns: 1fr;
      }
      .help-grid {
        grid-template-columns: 1fr;
      }
      .section-header h2 {
        font-size: 28px;
      }
      .nav-list {
        display: none;
        position: absolute;
        top: 70px;
        left: 0;
        right: 0;
        background: white;
        flex-direction: column;
        padding: 20px;
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
      }
      .nav-list.show-nav {
        display: flex;
      }
      .mobile-toggle {
        display: block;
      }
      .footer-grid {
        grid-template-columns: 1fr;
        text-align: center;
      }
      .social-icons {
        justify-content: center;
      }
      .footer-newsletter form {
        max-width: 300px;
        margin: 0 auto;
      }
    }
  </style>
</head>
<body>

  <!-- Header -->
  <header class="site-header">
    <div class="container nav-container">
      <div class="logo-area">
        <img src="images/logo-bridge.png" alt="HarvestBridge Logo" class="logo-img" onerror="this.src='https://placehold.co/400x120?text=HarvestBridge'">
        <span class="logo-text">HarvestBridge</span>
      </div>
      <nav class="main-nav">
        <ul class="nav-list">
          <li><a href="index.php">Home</a></li>
          <li><a href="about.php">About</a></li>
          <li><a href="donate.php">Donate Food</a></li>
          <li><a href="request.php" class="active">Request Food</a></li>
          <li><a href="how-it-works.php">How It Works</a></li>
          <li><a href="track.php">Track Donation</a></li>
          <li><a href="contact.php">Contact</a></li>
          <li><a href="login.php">Login</a></li>
        </ul>
      </nav>
      <div class="mobile-toggle">
        <i class="fas fa-bars"></i>
      </div>
    </div>
  </header>

  <main>
    <!-- Page Hero -->
    <section class="page-hero">
      <div class="container">
        <h1>Request Food Assistance</h1>
        <p>We're here to help. No judgment, just support for you and your family.</p>
      </div>
    </section>

    <!-- Request Main Section -->
    <section class="request-main">
      <div class="container">
        <div class="request-grid">
          
          <!-- Left Side: Information -->
          <div class="info-sidebar">
            <h2>Get the Help You Need</h2>
            <p>HarvestBridge connects families and individuals with nutritious food through our network of partner agencies. We believe that access to healthy food is a fundamental right.</p>
            
            <div class="info-card">
              <i class="fas fa-box-open"></i>
              <h3>What We Provide</h3>
              <ul>
                <li><i class="fas fa-check"></i> Fresh fruits and vegetables</li>
                <li><i class="fas fa-check"></i> Protein sources (meat, eggs, beans)</li>
                <li><i class="fas fa-check"></i> Dairy products and alternatives</li>
                <li><i class="fas fa-check"></i> Non-perishable staples</li>
                <li><i class="fas fa-check"></i> Baby formula and diapers (where available)</li>
                <li><i class="fas fa-check"></i> Senior-friendly meal packages</li>
              </ul>
            </div>
            
            <div class="info-card">
              <i class="fas fa-clock"></i>
              <h3>Response Time</h3>
              <p>We aim to respond to all requests within 24-48 hours. Emergency requests are prioritized and receive a response within 4 hours.</p>
            </div>
            
            <div class="info-card">
              <i class="fas fa-language"></i>
              <h3>Language Support</h3>
              <p>Assistance available in English, Spanish, Mandarin, Vietnamese, and Arabic. Please specify your preferred language when submitting your request.</p>
            </div>
            
            <div class="emergency-note">
              <i class="fas fa-exclamation-triangle"></i>
              <strong>Emergency Assistance?</strong>
              <p>If you need immediate food assistance within 24 hours, please call our helpline directly at <strong>+1 (888) 447-9326</strong>.</p>
            </div>
          </div>
          
          <!-- Right Side: Request Form -->
          <div class="form-container">
            <h2>Request Form</h2>
            <p class="form-intro">Please provide your information so we can connect you with food resources in your area. All information is kept confidential.</p>
            
            <?php if($success_message): ?>
              <div class="alert-message alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            
            <?php if($error_message): ?>
              <div class="alert-message alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <form method="POST" class="request-form">
              <?php echo csrfField(); ?>
              <input type="hidden" name="submit_request" value="1">
              
              <div class="form-row">
                <div class="form-group">
                  <label for="first_name">First Name <span class="required">*</span></label>
                  <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                  <label for="last_name">Last Name <span class="required">*</span></label>
                  <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
                </div>
              </div>
              
              <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" placeholder="Optional but recommended for updates">
              </div>
              
              <div class="form-group">
                <label for="phone">Phone Number <span class="required">*</span></label>
                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
              </div>
              
              <div class="form-group">
                <label for="address">Street Address <span class="required">*</span></label>
                <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>" required>
              </div>
              
              <div class="form-row">
                <div class="form-group">
                  <label for="city">City <span class="required">*</span></label>
                  <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                  <label for="state">State <span class="required">*</span></label>
                  <select id="state" name="state" required>
                    <option value="">Select State</option>
                    <option value="CA" <?php echo (isset($_POST['state']) && $_POST['state'] == 'CA') ? 'selected' : ''; ?>>California</option>
                    <option value="NY" <?php echo (isset($_POST['state']) && $_POST['state'] == 'NY') ? 'selected' : ''; ?>>New York</option>
                    <option value="TX" <?php echo (isset($_POST['state']) && $_POST['state'] == 'TX') ? 'selected' : ''; ?>>Texas</option>
                    <option value="FL" <?php echo (isset($_POST['state']) && $_POST['state'] == 'FL') ? 'selected' : ''; ?>>Florida</option>
                    <option value="IL" <?php echo (isset($_POST['state']) && $_POST['state'] == 'IL') ? 'selected' : ''; ?>>Illinois</option>
                    <option value="PA" <?php echo (isset($_POST['state']) && $_POST['state'] == 'PA') ? 'selected' : ''; ?>>Pennsylvania</option>
                    <option value="OH" <?php echo (isset($_POST['state']) && $_POST['state'] == 'OH') ? 'selected' : ''; ?>>Ohio</option>
                    <option value="GA" <?php echo (isset($_POST['state']) && $_POST['state'] == 'GA') ? 'selected' : ''; ?>>Georgia</option>
                    <option value="NC" <?php echo (isset($_POST['state']) && $_POST['state'] == 'NC') ? 'selected' : ''; ?>>North Carolina</option>
                    <option value="MI" <?php echo (isset($_POST['state']) && $_POST['state'] == 'MI') ? 'selected' : ''; ?>>Michigan</option>
                    <option value="WA" <?php echo (isset($_POST['state']) && $_POST['state'] == 'WA') ? 'selected' : ''; ?>>Washington</option>
                    <option value="OR" <?php echo (isset($_POST['state']) && $_POST['state'] == 'OR') ? 'selected' : ''; ?>>Oregon</option>
                    <option value="ME" <?php echo (isset($_POST['state']) && $_POST['state'] == 'ME') ? 'selected' : ''; ?>>Maine</option>
                    <option value="VT" <?php echo (isset($_POST['state']) && $_POST['state'] == 'VT') ? 'selected' : ''; ?>>Vermont</option>
                    <option value="NH" <?php echo (isset($_POST['state']) && $_POST['state'] == 'NH') ? 'selected' : ''; ?>>New Hampshire</option>
                    <option value="MA" <?php echo (isset($_POST['state']) && $_POST['state'] == 'MA') ? 'selected' : ''; ?>>Massachusetts</option>
                    <option value="RI" <?php echo (isset($_POST['state']) && $_POST['state'] == 'RI') ? 'selected' : ''; ?>>Rhode Island</option>
                    <option value="CT" <?php echo (isset($_POST['state']) && $_POST['state'] == 'CT') ? 'selected' : ''; ?>>Connecticut</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="zip">ZIP Code <span class="required">*</span></label>
                  <input type="text" id="zip" name="zip" value="<?php echo htmlspecialchars($_POST['zip'] ?? ''); ?>" required maxlength="10">
                </div>
              </div>
              
              <div class="form-row">
                <div class="form-group">
                  <label for="household_size">Household Size <span class="required">*</span></label>
                  <select id="household_size" name="household_size" required>
                    <option value="">Select number of people</option>
                    <?php for($i = 1; $i <= 10; $i++): ?>
                      <option value="<?php echo $i; ?>" <?php echo (isset($_POST['household_size']) && $_POST['household_size'] == $i) ? 'selected' : ''; ?>><?php echo $i; ?> <?php echo $i == 1 ? 'person' : 'people'; ?></option>
                    <?php endfor; ?>
                    <option value="10+" <?php echo (isset($_POST['household_size']) && $_POST['household_size'] == '10+') ? 'selected' : ''; ?>>10 or more people</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="assistance_type">Type of Assistance Needed <span class="required">*</span></label>
                  <select id="assistance_type" name="assistance_type" required>
                    <option value="">Select option</option>
                    <option value="emergency" <?php echo (isset($_POST['assistance_type']) && $_POST['assistance_type'] == 'emergency') ? 'selected' : ''; ?>>Emergency Food (within 24-48 hours)</option>
                    <option value="weekly" <?php echo (isset($_POST['assistance_type']) && $_POST['assistance_type'] == 'weekly') ? 'selected' : ''; ?>>Weekly Grocery Support</option>
                    <option value="monthly" <?php echo (isset($_POST['assistance_type']) && $_POST['assistance_type'] == 'monthly') ? 'selected' : ''; ?>>Monthly Food Box</option>
                    <option value="senior" <?php echo (isset($_POST['assistance_type']) && $_POST['assistance_type'] == 'senior') ? 'selected' : ''; ?>>Senior Meal Program</option>
                    <option value="family" <?php echo (isset($_POST['assistance_type']) && $_POST['assistance_type'] == 'family') ? 'selected' : ''; ?>>Family Support Package</option>
                    <option value="children" <?php echo (isset($_POST['assistance_type']) && $_POST['assistance_type'] == 'children') ? 'selected' : ''; ?>>Children's Meal Program</option>
                  </select>
                </div>
              </div>
              
              <div class="form-group">
                <label for="dietary_needs">Dietary Restrictions or Allergies</label>
                <textarea id="dietary_needs" name="dietary_needs" rows="2" placeholder="Any allergies, religious dietary needs, or preferences"><?php echo htmlspecialchars($_POST['dietary_needs'] ?? ''); ?></textarea>
              </div>
              
              <div class="form-group">
                <label for="preferred_language">Preferred Language</label>
                <select id="preferred_language" name="preferred_language">
                  <option value="english" <?php echo (isset($_POST['preferred_language']) && $_POST['preferred_language'] == 'english') ? 'selected' : ''; ?>>English</option>
                  <option value="spanish" <?php echo (isset($_POST['preferred_language']) && $_POST['preferred_language'] == 'spanish') ? 'selected' : ''; ?>>Spanish</option>
                  <option value="mandarin" <?php echo (isset($_POST['preferred_language']) && $_POST['preferred_language'] == 'mandarin') ? 'selected' : ''; ?>>Mandarin</option>
                  <option value="vietnamese" <?php echo (isset($_POST['preferred_language']) && $_POST['preferred_language'] == 'vietnamese') ? 'selected' : ''; ?>>Vietnamese</option>
                  <option value="arabic" <?php echo (isset($_POST['preferred_language']) && $_POST['preferred_language'] == 'arabic') ? 'selected' : ''; ?>>Arabic</option>
                </select>
              </div>
              
              <div class="form-group">
                <label for="additional_info">Additional Information</label>
                <textarea id="additional_info" name="additional_info" rows="3" placeholder="Any special circumstances, accessibility needs, or other information we should know"><?php echo htmlspecialchars($_POST['additional_info'] ?? ''); ?></textarea>
              </div>
              
              <button type="submit" class="btn-submit">Submit Request <i class="fas fa-paper-plane"></i></button>
            </form>
          </div>
        </div>
      </div>
    </section>

    <!-- How We Help Section -->
    <section class="how-we-help">
      <div class="container">
        <div class="section-header">
          <h2>How We Help</h2>
          <p>Our comprehensive approach to food assistance</p>
        </div>
        
        <div class="help-grid">
          <div class="help-card">
            <i class="fas fa-hand-holding-heart"></i>
            <h3>Dignity First</h3>
            <p>We believe in treating every person with respect. No judgment, no complicated paperwork, just compassionate support.</p>
          </div>
          <div class="help-card">
            <i class="fas fa-apple-alt"></i>
            <h3>Nutritious Food</h3>
            <p>We prioritize fresh produce, lean proteins, and whole grains to support healthy families and communities.</p>
          </div>
          <div class="help-card">
            <i class="fas fa-network-wired"></i>
            <h3>Partner Network</h3>
            <p>850+ partner agencies including food banks, shelters, and community kitchens ready to serve you.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Eligibility Section -->
    <section class="eligibility-section">
      <div class="container">
        <div class="eligibility-grid">
          <div class="eligibility-content">
            <h2>Who Can Request Assistance</h2>
            <p>HarvestBridge serves everyone in need, regardless of income, background, or circumstances. There are no strict eligibility requirements.</p>
            <ul class="eligibility-list">
              <li><i class="fas fa-check-circle"></i> Families with children</li>
              <li><i class="fas fa-check-circle"></i> Seniors on fixed incomes</li>
              <li><i class="fas fa-check-circle"></i> Individuals experiencing job loss</li>
              <li><i class="fas fa-check-circle"></i> College students</li>
              <li><i class="fas fa-check-circle"></i> People with disabilities</li>
              <li><i class="fas fa-check-circle"></i> Anyone facing food insecurity</li>
            </ul>
            <p>You do not need to provide proof of income or identification to receive assistance. We are here to help, not to judge.</p>
          </div>
          <div class="eligibility-image">
            <img src="family receiving help.png" alt="Family receiving food assistance" onerror="this.src='https://placehold.co/500x400?text=Family+Receiving+Help'">
          </div>
        </div>
      </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials-section">
      <div class="container">
        <div class="section-header">
          <h2>Stories of Hope</h2>
          <p>Hear from families we've helped</p>
        </div>
        
        <div class="testimonial-grid">
          <div class="testimonial-card">
            <i class="fas fa-quote-left"></i>
            <p>HarvestBridge was there for our family when my husband lost his job. The fresh produce and groceries helped us get through a difficult time with dignity.</p>
            <h4>Maria Thompson</h4>
            <span>Portland, ME</span>
          </div>
          <div class="testimonial-card">
            <i class="fas fa-quote-left"></i>
            <p>As a senior on a fixed income, the monthly food box makes a huge difference. The volunteers are always kind and respectful.</p>
            <h4>Robert Williams</h4>
            <span>Burlington, VT</span>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-about">
        <img src="images/logo-bridge-white.png" alt="HarvestBridge footer logo" onerror="this.src='https://placehold.co/180x50?text=HarvestBridge'">
        <p>Connecting surplus food with communities in need. Together, we fight hunger and reduce environmental waste.</p>
        <div class="social-icons">
          <a href="#"><i class="fab fa-facebook-f"></i></a>
          <a href="#"><i class="fab fa-instagram"></i></a>
          <a href="#"><i class="fab fa-twitter"></i></a>
          <a href="#"><i class="fab fa-linkedin-in"></i></a>
        </div>
      </div>
      <div class="footer-links">
        <h4>Quick Navigation</h4>
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="about.php">About Us</a></li>
          <li><a href="donate.php">Donate</a></li>
          <li><a href="request.php">Request Food</a></li>
          <li><a href="track.php">Track Donation</a></li>
          <li><a href="contact.php">Contact</a></li>
        </ul>
      </div>
      <div class="footer-contact">
        <h4>Get in touch</h4>
        <p><i class="fas fa-phone-alt"></i> +1 (888) 447-9326</p>
        <p><i class="fas fa-envelope"></i> hello@harvestbridge.org</p>
        <p><i class="fas fa-map-marker-alt"></i> 42 Greenway Drive, Suite 200, Portland, ME</p>
      </div>
      <div class="footer-newsletter">
        <h4>Subscribe for updates</h4>
        <form method="POST">
          <input type="email" name="newsletter_email" placeholder="Your email address" required>
          <button type="submit"><i class="fas fa-paper-plane"></i></button>
        </form>
        <?php if($newsletter_message): ?>
          <p class="tiny" style="color: #a5d6a5;"><?php echo htmlspecialchars($newsletter_message); ?></p>
        <?php elseif($newsletter_error): ?>
          <p class="tiny" style="color: #ffcccc;"><?php echo htmlspecialchars($newsletter_error); ?></p>
        <?php else: ?>
          <p class="tiny">No spam, only impact stories.</p>
        <?php endif; ?>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; 2026 HarvestBridge — Food redistribution initiative. All rights reserved.</p>
    </div>
  </footer>

  <script>
    // Mobile navigation toggle
    var mobileToggle = document.querySelector('.mobile-toggle');
    var navList = document.querySelector('.nav-list');
    
    if (mobileToggle && navList) {
      mobileToggle.addEventListener('click', function() {
        navList.classList.toggle('show-nav');
      });
    }
  </script>
</body>
</html>