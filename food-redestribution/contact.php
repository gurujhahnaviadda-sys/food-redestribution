<?php
// contact.php - Contact Us Page with PHP integration
session_start();

// Include database configuration and functions
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

$page_title = "HarvestBridge | Contact Us - Get in Touch";
$page_description = "Contact HarvestBridge for questions about food donation, assistance requests, partnerships, or volunteer opportunities. We're here to help.";

// Initialize variables
$success_message = '';
$error_message = '';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    // Verify CSRF token
    verifyCSRFToken();
    
    // Sanitize and validate inputs
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $inquiry_type = sanitize($_POST['inquiry_type'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($email)) $errors[] = "Email address is required.";
    if (empty($inquiry_type)) $errors[] = "Inquiry type is required.";
    if (empty($subject)) $errors[] = "Subject is required.";
    if (empty($message)) $errors[] = "Message is required.";
    
    // Email validation
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    // Phone validation (optional)
    if (!empty($phone) && !preg_match('/^[\d\s\-\(\)]{10,}$/', $phone)) {
        $errors[] = "Please enter a valid phone number (at least 10 digits).";
    }
    
    if (empty($errors)) {
        // Save contact inquiry to database
        $sql = "INSERT INTO contact_inquiries (first_name, last_name, email, phone, inquiry_type, subject, message, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'unread', NOW())";
        $params = [$first_name, $last_name, $email, $phone, $inquiry_type, $subject, $message];
        $types = "sssssss";
        
        $inquiry_id = insertData($sql, $params, $types);
        
        if ($inquiry_id) {
            // Send confirmation email to user
            $user_subject = "We've received your message - HarvestBridge";
            $user_message = "
                <h2>Thank You for Contacting Us, $first_name!</h2>
                <p>We have received your inquiry and our team will respond within 24-48 hours.</p>
                <p><strong>Your Inquiry Details:</strong></p>
                <ul>
                    <li>Inquiry Type: $inquiry_type</li>
                    <li>Subject: $subject</li>
                    <li>Reference ID: #$inquiry_id</li>
                </ul>
                <p>For urgent matters, please call us at <strong>+1 (888) 447-9326</strong>.</p>
                <p>Thank you for reaching out to HarvestBridge!</p>
            ";
            sendEmail($email, $user_subject, $user_message);
            
            // Send notification email to admin (commented for demo)
            /*
            $admin_subject = "New Contact Inquiry - HarvestBridge";
            $admin_message = "
                <h2>New Contact Inquiry</h2>
                <p><strong>From:</strong> $first_name $last_name</p>
                <p><strong>Email:</strong> $email</p>
                <p><strong>Phone:</strong> " . ($phone ?: 'Not provided') . "</p>
                <p><strong>Inquiry Type:</strong> $inquiry_type</p>
                <p><strong>Subject:</strong> $subject</p>
                <p><strong>Message:</strong><br>" . nl2br($message) . "</p>
            ";
            sendEmail('admin@harvestbridge.org', $admin_subject, $admin_message);
            */
            
            $success_message = "Thank you for your message. Our team will respond within 24-48 hours.";
            
            // Clear form data after successful submission
            $_POST = array();
        } else {
            $error_message = "Unable to send your message. Please try again later.";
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
        // Check if already subscribed
        $existing = getRow("SELECT id FROM newsletter_subscribers WHERE email = ?", [$email], "s");
        
        if ($existing) {
            updateData("UPDATE newsletter_subscribers SET status = 'active', subscribed_at = NOW() WHERE email = ?", [$email], "s");
            $newsletter_message = "You have been re-subscribed successfully!";
        } else {
            insertData("INSERT INTO newsletter_subscribers (email) VALUES (?)", [$email], "s");
            $newsletter_message = "Thank you for subscribing to our newsletter!";
            
            // Send welcome email
            $subject = "Welcome to HarvestBridge Newsletter";
            $body = "<h2>Welcome!</h2><p>Thank you for subscribing to the HarvestBridge newsletter. You'll receive updates about our food distribution programs, impact stories, and volunteer opportunities.</p>";
            sendEmail($email, $subject, $body);
        }
    } else {
        $newsletter_error = "Please enter a valid email address.";
    }
}

// Inquiry type options for dropdown
$inquiry_types = [
    'donation' => 'Food Donation Inquiry',
    'request' => 'Food Assistance Request',
    'partnership' => 'Partnership Opportunity',
    'volunteer' => 'Volunteer Information',
    'media' => 'Media or Press Inquiry',
    'general' => 'General Question',
    'feedback' => 'Feedback or Suggestion'
];

// FAQ items data
$faq_items = [
    [
        'icon' => 'fas fa-clock',
        'question' => 'How quickly do you respond?',
        'answer' => 'We aim to respond to all inquiries within 24-48 hours during business days. For urgent food assistance, please call our hotline directly.'
    ],
    [
        'icon' => 'fas fa-hand-holding-heart',
        'question' => 'Can I volunteer with HarvestBridge?',
        'answer' => 'Absolutely! We welcome volunteers for food sorting, delivery assistance, and community events. Please select "Volunteer Information" in the inquiry type.'
    ],
    [
        'icon' => 'fas fa-building',
        'question' => 'Do you partner with businesses?',
        'answer' => 'Yes, we partner with grocery stores, restaurants, farms, and corporations. Our team will reach out within 2 business days to discuss partnership opportunities.'
    ],
    [
        'icon' => 'fas fa-chart-line',
        'question' => 'Can I get tax documentation for donations?',
        'answer' => 'Yes, all donors receive a tax receipt for the fair market value of donated goods. Our finance team can provide documentation for your records.'
    ]
];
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
    /* Page-specific styles */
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
      max-width: 600px;
      margin: 0 auto;
      opacity: 0.95;
    }
    
    .contact-main {
      padding: 80px 0;
      background: white;
    }
    
    .contact-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 60px;
    }
    
    /* Contact Info Sidebar */
    .contact-info h2 {
      font-size: 32px;
      color: #1a4d2a;
      margin-bottom: 20px;
      font-weight: 700;
    }
    
    .contact-info > p {
      font-size: 18px;
      color: #555;
      line-height: 1.7;
      margin-bottom: 40px;
    }
    
    .info-cards {
      display: flex;
      flex-direction: column;
      gap: 25px;
      margin-bottom: 50px;
    }
    
    .info-card {
      display: flex;
      align-items: flex-start;
      gap: 20px;
      padding: 20px;
      background: #f8faf5;
      border-radius: 16px;
      transition: transform 0.3s ease;
    }
    
    .info-card:hover {
      transform: translateX(5px);
      background: #f0f5ec;
    }
    
    .info-icon {
      width: 55px;
      height: 55px;
      background: white;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #e87c1f;
      font-size: 24px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .info-details h3 {
      font-size: 20px;
      color: #1a4d2a;
      margin-bottom: 8px;
      font-weight: 700;
    }
    
    .info-details p {
      color: #666;
      line-height: 1.5;
      margin-bottom: 5px;
    }
    
    .info-details a {
      color: #666;
      text-decoration: none;
      transition: color 0.3s;
    }
    
    .info-details a:hover {
      color: #e87c1f;
    }
    
    /* Office Hours */
    .office-hours {
      background: #f8faf5;
      padding: 25px;
      border-radius: 16px;
      margin-bottom: 30px;
    }
    
    .office-hours h3 {
      font-size: 20px;
      color: #1a4d2a;
      margin-bottom: 15px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .office-hours h3 i {
      color: #e87c1f;
    }
    
    .hours-list {
      list-style: none;
    }
    
    .hours-list li {
      display: flex;
      justify-content: space-between;
      padding: 10px 0;
      border-bottom: 1px solid #e0e8dc;
    }
    
    .hours-list li:last-child {
      border-bottom: none;
    }
    
    .hours-day {
      font-weight: 600;
      color: #333;
    }
    
    .hours-time {
      color: #666;
    }
    
    /* Social Links */
    .social-connect {
      margin-top: 30px;
    }
    
    .social-connect h3 {
      font-size: 20px;
      color: #1a4d2a;
      margin-bottom: 15px;
    }
    
    .social-links-contact {
      display: flex;
      gap: 15px;
    }
    
    .social-links-contact a {
      width: 45px;
      height: 45px;
      background: #f8faf5;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #2d6a4f;
      font-size: 22px;
      transition: all 0.3s ease;
    }
    
    .social-links-contact a:hover {
      background: #e87c1f;
      color: white;
      transform: translateY(-3px);
    }
    
    /* Contact Form */
    .contact-form-container {
      background: #f8faf5;
      padding: 40px;
      border-radius: 24px;
    }
    
    .contact-form-container h2 {
      font-size: 28px;
      color: #1a4d2a;
      margin-bottom: 10px;
      font-weight: 700;
    }
    
    .form-intro {
      color: #666;
      margin-bottom: 30px;
    }
    
    .contact-form {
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
    
    /* Map Section */
    .map-section {
      padding: 0 0 80px 0;
    }
    
    .map-container {
      border-radius: 24px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }
    
    .map-container iframe {
      width: 100%;
      height: 400px;
      border: none;
    }
    
    /* FAQ Section */
    .faq-section {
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
    }
    
    .faq-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 30px;
    }
    
    .faq-item {
      background: white;
      padding: 25px;
      border-radius: 16px;
      transition: all 0.3s ease;
    }
    
    .faq-item:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    }
    
    .faq-item h3 {
      font-size: 20px;
      color: #1a4d2a;
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .faq-item h3 i {
      color: #e87c1f;
      font-size: 20px;
    }
    
    .faq-item p {
      color: #666;
      line-height: 1.6;
    }
    
    /* Header and Footer Styles */
    .site-header {
      background: white;
      box-shadow: 0 2px 15px rgba(0,0,0,0.08);
      position: sticky;
      top: 0;
      z-index: 1000;
    }
    
    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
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
    
    @media (max-width: 992px) {
      .contact-grid {
        grid-template-columns: 1fr;
        gap: 40px;
      }
      .faq-grid {
        grid-template-columns: 1fr;
      }
      .footer-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    
    @media (max-width: 768px) {
      .page-hero h1 { font-size: 36px; }
      .page-hero p { font-size: 18px; }
      .contact-form-container { padding: 25px; }
      .form-row { grid-template-columns: 1fr; }
      .info-card { padding: 15px; }
      .section-header h2 { font-size: 28px; }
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
          <li><a href="request.php">Request Food</a></li>
          <li><a href="how-it-works.php">How It Works</a></li>
          <li><a href="track.php">Track Donation</a></li>
          <li><a href="contact.php" class="active">Contact</a></li>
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
        <h1>Contact Us</h1>
        <p>We'd love to hear from you. Reach out with questions, partnership ideas, or feedback.</p>
      </div>
    </section>

    <!-- Contact Main Section -->
    <section class="contact-main">
      <div class="container">
        <div class="contact-grid">
          
          <!-- Left Side: Contact Information -->
          <div class="contact-info">
            <h2>Get in Touch</h2>
            <p>Have questions about donating, requesting food, or partnering with us? Our team is here to help. Reach out through any of the channels below.</p>
            
            <div class="info-cards">
              <div class="info-card">
                <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                <div class="info-details">
                  <h3>Visit Us</h3>
                  <p>42 Greenway Drive, Suite 200</p>
                  <p>Portland, ME 04101</p>
                </div>
              </div>
              
              <div class="info-card">
                <div class="info-icon"><i class="fas fa-phone-alt"></i></div>
                <div class="info-details">
                  <h3>Call Us</h3>
                  <p><a href="tel:+18884479326">+1 (888) 447-9326</a></p>
                  <p>Monday - Friday, 9am - 6pm EST</p>
                </div>
              </div>
              
              <div class="info-card">
                <div class="info-icon"><i class="fas fa-envelope"></i></div>
                <div class="info-details">
                  <h3>Email Us</h3>
                  <p><a href="mailto:hello@harvestbridge.org">hello@harvestbridge.org</a></p>
                  <p>For general inquiries</p>
                  <p><a href="mailto:partners@harvestbridge.org">partners@harvestbridge.org</a></p>
                  <p>For partnership opportunities</p>
                </div>
              </div>
            </div>
            
            <div class="office-hours">
              <h3><i class="fas fa-clock"></i> Office Hours</h3>
              <ul class="hours-list">
                <li><span class="hours-day">Monday - Friday</span><span class="hours-time">9:00 AM - 6:00 PM</span></li>
                <li><span class="hours-day">Saturday</span><span class="hours-time">10:00 AM - 2:00 PM</span></li>
                <li><span class="hours-day">Sunday</span><span class="hours-time">Closed</span></li>
              </ul>
            </div>
            
            <div class="social-connect">
              <h3>Connect With Us</h3>
              <div class="social-links-contact">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-linkedin-in"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
              </div>
            </div>
          </div>
          
          <!-- Right Side: Contact Form -->
          <div class="contact-form-container">
            <h2>Send Us a Message</h2>
            <p class="form-intro">Fill out the form below and we'll get back to you within 24-48 hours.</p>
            
            <?php if($success_message): ?>
              <div class="alert-message alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            
            <?php if($error_message): ?>
              <div class="alert-message alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <form method="POST" class="contact-form">
              <?php echo csrfField(); ?>
              <input type="hidden" name="submit_contact" value="1">
              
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
                <label for="email">Email Address <span class="required">*</span></label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
              </div>
              
              <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
              </div>
              
              <div class="form-group">
                <label for="inquiry_type">Inquiry Type <span class="required">*</span></label>
                <select id="inquiry_type" name="inquiry_type" required>
                  <option value="">Select an option</option>
                  <?php foreach($inquiry_types as $value => $label): ?>
                    <option value="<?php echo $value; ?>" <?php echo (isset($_POST['inquiry_type']) && $_POST['inquiry_type'] == $value) ? 'selected' : ''; ?>>
                      <?php echo $label; ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              
              <div class="form-group">
                <label for="subject">Subject <span class="required">*</span></label>
                <input type="text" id="subject" name="subject" value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>" required>
              </div>
              
              <div class="form-group">
                <label for="message">Message <span class="required">*</span></label>
                <textarea id="message" name="message" rows="5" required placeholder="Please provide details about your inquiry..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
              </div>
              
              <button type="submit" class="btn-submit">Send Message <i class="fas fa-paper-plane"></i></button>
            </form>
          </div>
        </div>
      </div>
    </section>
    
    <!-- Map Section -->
    <section class="map-section">
      <div class="container">
        <div class="map-container">
          <iframe 
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2887.269454742926!2d-70.25886868450227!3d43.66185897912132!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x4cb29c1f6f7b9b9f%3A0x8a5e3e2d1c4b5a6f!2sPortland%2C%20ME%2004101!5e0!3m2!1sen!2sus!4v1690000000000!5m2!1sen!2sus" 
            allowfullscreen="" 
            loading="lazy" 
            referrerpolicy="no-referrer-when-downgrade">
          </iframe>
        </div>
      </div>
    </section>
    
    <!-- FAQ Section -->
    <section class="faq-section">
      <div class="container">
        <div class="section-header">
          <h2>Frequently Asked Questions</h2>
          <p>Quick answers to common questions about contacting us</p>
        </div>
        
        <div class="faq-grid">
          <?php foreach($faq_items as $faq): ?>
          <div class="faq-item">
            <h3><i class="<?php echo $faq['icon']; ?>"></i> <?php echo $faq['question']; ?></h3>
            <p><?php echo $faq['answer']; ?></p>
          </div>
          <?php endforeach; ?>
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
          <li><a href="login.php">Login</a></li>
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
      <p>&copy; <?php echo date('Y'); ?> HarvestBridge — Food redistribution initiative. All rights reserved.</p>
    </div>
  </footer>

  <script>
    // Mobile navigation toggle
    const mobileToggle = document.querySelector('.mobile-toggle');
    const navList = document.querySelector('.nav-list');
    if (mobileToggle && navList) {
      mobileToggle.addEventListener('click', function() {
        navList.classList.toggle('show-nav');
      });
    }
  </script>
</body>
</html>