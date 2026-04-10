<?php
// donate.php - Donation Page with PHP integration
session_start();

// Include database configuration and functions
require_once 'config/database.php';
require_once 'functions.php';
require_once 'csrf.php';

$page_title = "HarvestBridge | Donate Food - Make an Impact";
$page_description = "Donate surplus food to HarvestBridge. We connect restaurants, farms, and grocery stores with communities in need. Tax benefits available.";

// Initialize variables
$success_message = '';
$error_message = '';

// Handle donation form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_donation'])) {
    // Verify CSRF token
    verifyCSRFToken();
    
    // Sanitize and validate inputs
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $organization = sanitize($_POST['organization'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $food_type = sanitize($_POST['food_type'] ?? '');
    $quantity = sanitize($_POST['quantity'] ?? '');
    $pickup_date = sanitize($_POST['pickup_date'] ?? '');
    $pickup_address = sanitize($_POST['pickup_address'] ?? '');
    $pickup_instructions = sanitize($_POST['pickup_instructions'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($email)) $errors[] = "Email address is required.";
    if (empty($phone)) $errors[] = "Phone number is required.";
    if (empty($food_type)) $errors[] = "Food type is required.";
    if (empty($quantity)) $errors[] = "Quantity is required.";
    if (empty($pickup_date)) $errors[] = "Pickup date is required.";
    if (empty($pickup_address)) $errors[] = "Pickup address is required.";
    
    // Email validation
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    // Phone validation
    if (!empty($phone) && !preg_match('/^[\d\s\-\(\)]{10,}$/', $phone)) {
        $errors[] = "Please enter a valid phone number (at least 10 digits).";
    }
    
    // Date validation
    if (!empty($pickup_date) && strtotime($pickup_date) < strtotime(date('Y-m-d'))) {
        $errors[] = "Pickup date cannot be in the past.";
    }
    
    if (empty($errors)) {
        // Check if donor already exists
        $existing_donor = getRow("SELECT id FROM donors WHERE email = ?", [$email], "s");
        
        if ($existing_donor) {
            $donor_id = $existing_donor['id'];
        } else {
            // Insert new donor (no password for donation-only users)
            $sql = "INSERT INTO donors (first_name, last_name, business_name, email, phone, status) 
                    VALUES (?, ?, ?, ?, ?, 'active')";
            $params = [$first_name, $last_name, $organization, $email, $phone];
            $types = "sssss";
            
            $donor_id = insertData($sql, $params, $types);
        }
        
        if ($donor_id) {
            // Generate unique donation ID
            $donation_id = 'HB-' . date('Y') . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
            
            // Parse quantity to get approximate pounds
            $quantity_lbs = 0;
            if (preg_match('/(\d+)\s*(?:lb|lbs|pound)/i', $quantity, $matches)) {
                $quantity_lbs = $matches[1];
            } elseif (preg_match('/(\d+)\s*(?:can|box|bag)/i', $quantity, $matches)) {
                $quantity_lbs = $matches[1] * 2; // Approximate conversion
            } else {
                $quantity_lbs = 50; // Default estimate
            }
            
            // Calculate estimated meals (1 lb ≈ 0.8 meals)
            $meals_provided = round($quantity_lbs * 0.8);
            
            // Insert donation
            $sql = "INSERT INTO donations (donation_id, donor_id, food_type, quantity, quantity_lbs, pickup_address, pickup_date, pickup_instructions, special_instructions, meals_provided, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
            $params = [$donation_id, $donor_id, $food_type, $quantity, $quantity_lbs, $pickup_address, $pickup_date, $pickup_instructions, $notes, $meals_provided];
            $types = "sisssdsssi";
            
            $donation_result = insertData($sql, $params, $types);
            
            if ($donation_result) {
                // Send confirmation email
                $subject = "Donation Request Received - HarvestBridge";
                $message_body = "
                    <h2>Thank You for Your Generosity, $first_name!</h2>
                    <p>We have received your donation request and our team will contact you within 24 hours to arrange pickup.</p>
                    <p><strong>Donation Details:</strong></p>
                    <ul>
                        <li>Donation ID: <strong>$donation_id</strong></li>
                        <li>Food Type: $food_type</li>
                        <li>Quantity: $quantity</li>
                        <li>Pickup Date: " . date('F j, Y', strtotime($pickup_date)) . "</li>
                    </ul>
                    <p>This donation will provide approximately <strong>" . number_format($meals_provided) . " meals</strong> to families in need.</p>
                    <p>You can track your donation status at any time using your Donation ID on our <a href='track.php'>tracking page</a>.</p>
                    <p>Thank you for making a difference!</p>
                ";
                sendEmail($email, $subject, $message_body);
                
                $success_message = "Thank you for your donation request! Your Donation ID is <strong>$donation_id</strong>. Our team will contact you within 24 hours to arrange pickup.";
                
                // Clear form data after successful submission
                $_POST = array();
            } else {
                $error_message = "Unable to submit your donation. Please try again later.";
            }
        } else {
            $error_message = "Unable to process your donation. Please try again later.";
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
            
            // Send welcome email
            $subject = "Welcome to HarvestBridge Newsletter";
            $body = "<h2>Welcome!</h2><p>Thank you for subscribing to the HarvestBridge newsletter. You'll receive updates about our food distribution programs, impact stories, and volunteer opportunities.</p>";
            sendEmail($email, $subject, $body);
        }
    } else {
        $newsletter_error = "Please enter a valid email address.";
    }
}

// Get total impact stats from database
$total_meals = 284000;
$total_tons_saved = 9800;

/*
$stats_query = "SELECT 
    (SELECT SUM(meals_provided) FROM donations WHERE status = 'delivered') as total_meals,
    (SELECT SUM(quantity_lbs) / 2000 FROM donations WHERE status = 'delivered') as total_tons
";
$stats_result = $conn->query($stats_query);
if ($stats_result && $stats_row = $stats_result->fetch_assoc()) {
    $total_meals = $stats_row['total_meals'] ?? 284000;
    $total_tons_saved = round($stats_row['total_tons'] ?? 9800);
}
*/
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
    
    .donation-main {
      padding: 80px 0;
      background: white;
    }
    
    .donation-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 60px;
    }
    
    /* What We Accept Section */
    .accept-section {
      background: #f8faf5;
      padding: 30px;
      border-radius: 24px;
      margin-bottom: 40px;
    }
    
    .accept-section h2 {
      font-size: 28px;
      color: #1a4d2a;
      margin-bottom: 20px;
      font-weight: 700;
    }
    
    .accept-list {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 15px;
    }
    
    .accept-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px;
      background: white;
      border-radius: 12px;
      transition: transform 0.3s ease;
    }
    
    .accept-item:hover {
      transform: translateX(5px);
    }
    
    .accept-item i {
      color: #e87c1f;
      font-size: 20px;
    }
    
    .accept-item span {
      color: #444;
      font-size: 15px;
    }
    
    .dont-accept {
      margin-top: 25px;
      padding-top: 20px;
      border-top: 1px solid #d4decb;
    }
    
    .dont-accept h3 {
      font-size: 18px;
      color: #1a4d2a;
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .dont-accept h3 i {
      color: #e87c1f;
    }
    
    .dont-list {
      display: flex;
      flex-wrap: wrap;
      gap: 15px;
    }
    
    .dont-item {
      display: flex;
      align-items: center;
      gap: 8px;
      color: #888;
      font-size: 14px;
    }
    
    .dont-item i {
      color: #ccc;
      font-size: 14px;
    }
    
    /* Tax Benefits Card */
    .tax-benefits {
      background: linear-gradient(135deg, #e87c1f 0%, #d4681a 100%);
      color: white;
      padding: 30px;
      border-radius: 24px;
      margin-bottom: 30px;
    }
    
    .tax-benefits i {
      font-size: 40px;
      margin-bottom: 15px;
    }
    
    .tax-benefits h3 {
      font-size: 24px;
      margin-bottom: 12px;
      font-weight: 700;
    }
    
    .tax-benefits p {
      line-height: 1.6;
      opacity: 0.95;
    }
    
    /* Impact Stats */
    .impact-stats {
      background: white;
      padding: 25px;
      border-radius: 24px;
      border: 1px solid #e0e8dc;
    }
    
    .impact-stats h3 {
      font-size: 20px;
      color: #1a4d2a;
      margin-bottom: 20px;
      text-align: center;
    }
    
    .mini-impact-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
    }
    
    .mini-impact-item {
      text-align: center;
      padding: 15px;
      background: #f8faf5;
      border-radius: 16px;
    }
    
    .mini-impact-number {
      display: block;
      font-size: 28px;
      font-weight: 900;
      color: #e87c1f;
    }
    
    .mini-impact-label {
      font-size: 13px;
      color: #666;
    }
    
    /* Donation Form */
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
    
    .donation-form {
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
    
    /* Testimonials Section */
    .testimonials-section {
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
    
    .testimonial-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 30px;
    }
    
    .testimonial-card {
      background: white;
      padding: 30px;
      border-radius: 20px;
      text-align: center;
      transition: transform 0.3s ease;
      box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    }
    
    .testimonial-card:hover {
      transform: translateY(-5px);
    }
    
    .testimonial-card i {
      font-size: 36px;
      color: #e87c1f;
      margin-bottom: 20px;
    }
    
    .testimonial-card p {
      font-size: 16px;
      line-height: 1.7;
      color: #555;
      margin-bottom: 20px;
      font-style: italic;
    }
    
    .testimonial-card h4 {
      font-size: 18px;
      color: #1a4d2a;
      margin-bottom: 5px;
      font-weight: 700;
    }
    
    .testimonial-card span {
      font-size: 13px;
      color: #888;
    }
    
    /* Call to Action */
    .cta-section {
      background: #1a4d2a;
      padding: 60px 0;
      text-align: center;
      color: white;
    }
    
    .cta-section h2 {
      font-size: 32px;
      margin-bottom: 15px;
    }
    
    .cta-section p {
      font-size: 18px;
      max-width: 500px;
      margin: 0 auto 25px;
      opacity: 0.95;
    }
    
    .btn-outline-light {
      background: transparent;
      color: white;
      border: 2px solid white;
      padding: 12px 30px;
      border-radius: 40px;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s ease;
      display: inline-block;
    }
    
    .btn-outline-light:hover {
      background: white;
      color: #1a4d2a;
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
      .donation-grid {
        grid-template-columns: 1fr;
        gap: 40px;
      }
      .testimonial-grid {
        grid-template-columns: repeat(2, 1fr);
      }
      .footer-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    
    @media (max-width: 768px) {
      .page-hero h1 { font-size: 36px; }
      .page-hero p { font-size: 18px; }
      .form-container { padding: 25px; }
      .form-row { grid-template-columns: 1fr; }
      .accept-list { grid-template-columns: 1fr; }
      .testimonial-grid { grid-template-columns: 1fr; }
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
          <li><a href="donate.php" class="active">Donate Food</a></li>
          <li><a href="request.php">Request Food</a></li>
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
        <h1>Donate Surplus Food</h1>
        <p>Turn excess into impact. Your donation feeds families and reduces environmental waste.</p>
      </div>
    </section>

    <!-- Donation Main Section -->
    <section class="donation-main">
      <div class="container">
        <div class="donation-grid">
          
          <!-- Left Side: Information -->
          <div class="donation-info">
            <div class="accept-section">
              <h2>What We Accept</h2>
              <div class="accept-list">
                <div class="accept-item"><i class="fas fa-check-circle"></i><span>Fresh produce (fruits, vegetables)</span></div>
                <div class="accept-item"><i class="fas fa-check-circle"></i><span>Non-perishable packaged goods</span></div>
                <div class="accept-item"><i class="fas fa-check-circle"></i><span>Dairy and eggs (with proper dating)</span></div>
                <div class="accept-item"><i class="fas fa-check-circle"></i><span>Frozen meats and seafood</span></div>
                <div class="accept-item"><i class="fas fa-check-circle"></i><span>Baked goods (day-old accepted)</span></div>
                <div class="accept-item"><i class="fas fa-check-circle"></i><span>Prepared meals (commercial kitchen)</span></div>
                <div class="accept-item"><i class="fas fa-check-circle"></i><span>Canned goods and dry staples</span></div>
                <div class="accept-item"><i class="fas fa-check-circle"></i><span>Beverages (sealed containers)</span></div>
              </div>
              
              <div class="dont-accept">
                <h3><i class="fas fa-ban"></i> We Cannot Accept</h3>
                <div class="dont-list">
                  <span class="dont-item"><i class="fas fa-times-circle"></i> Expired products</span>
                  <span class="dont-item"><i class="fas fa-times-circle"></i> Opened packages</span>
                  <span class="dont-item"><i class="fas fa-times-circle"></i> Homemade prepared foods</span>
                  <span class="dont-item"><i class="fas fa-times-circle"></i> Damaged or swollen cans</span>
                  <span class="dont-item"><i class="fas fa-times-circle"></i> Baby formula (expired)</span>
                </div>
              </div>
            </div>
            
            <div class="tax-benefits">
              <i class="fas fa-file-invoice-dollar"></i>
              <h3>Tax Benefits Available</h3>
              <p>All donors receive a tax receipt for the fair market value of donated goods. We provide documentation for your records. Consult your tax advisor for deduction eligibility.</p>
            </div>
            
            <div class="impact-stats">
              <h3>Your Impact Matters</h3>
              <div class="mini-impact-grid">
                <div class="mini-impact-item"><span class="mini-impact-number">1 lb</span><span class="mini-impact-label">= 1 meal</span></div>
                <div class="mini-impact-item"><span class="mini-impact-number">$1</span><span class="mini-impact-label">= 3 meals</span></div>
                <div class="mini-impact-item"><span class="mini-impact-number"><?php echo number_format($total_meals); ?>+</span><span class="mini-impact-label">Meals donated</span></div>
                <div class="mini-impact-item"><span class="mini-impact-number"><?php echo number_format($total_tons_saved / 1000, 1); ?>K</span><span class="mini-impact-label">Tons saved</span></div>
              </div>
            </div>
          </div>
          
          <!-- Right Side: Donation Form -->
          <div class="form-container">
            <h2>Start Your Donation</h2>
            <p class="form-intro">Fill out the form below and our team will contact you within 24 hours to arrange pickup.</p>
            
            <?php if($success_message): ?>
              <div class="alert-message alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if($error_message): ?>
              <div class="alert-message alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <form method="POST" class="donation-form">
              <?php echo csrfField(); ?>
              <input type="hidden" name="submit_donation" value="1">
              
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
                <label for="organization">Organization/Business Name</label>
                <input type="text" id="organization" name="organization" value="<?php echo htmlspecialchars($_POST['organization'] ?? ''); ?>" placeholder="If donating as a business or farm">
              </div>
              
              <div class="form-row">
                <div class="form-group">
                  <label for="email">Email Address <span class="required">*</span></label>
                  <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                  <label for="phone">Phone Number <span class="required">*</span></label>
                  <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
                </div>
              </div>
              
              <div class="form-group">
                <label for="food_type">Type of Food <span class="required">*</span></label>
                <select id="food_type" name="food_type" required>
                  <option value="">Select food category</option>
                  <option value="produce" <?php echo (isset($_POST['food_type']) && $_POST['food_type'] == 'produce') ? 'selected' : ''; ?>>Fresh Produce</option>
                  <option value="nonperishable" <?php echo (isset($_POST['food_type']) && $_POST['food_type'] == 'nonperishable') ? 'selected' : ''; ?>>Non-perishable Goods</option>
                  <option value="dairy" <?php echo (isset($_POST['food_type']) && $_POST['food_type'] == 'dairy') ? 'selected' : ''; ?>>Dairy and Eggs</option>
                  <option value="frozen" <?php echo (isset($_POST['food_type']) && $_POST['food_type'] == 'frozen') ? 'selected' : ''; ?>>Frozen Foods</option>
                  <option value="prepared" <?php echo (isset($_POST['food_type']) && $_POST['food_type'] == 'prepared') ? 'selected' : ''; ?>>Prepared Meals</option>
                  <option value="bakery" <?php echo (isset($_POST['food_type']) && $_POST['food_type'] == 'bakery') ? 'selected' : ''; ?>>Bakery Items</option>
                  <option value="meat" <?php echo (isset($_POST['food_type']) && $_POST['food_type'] == 'meat') ? 'selected' : ''; ?>>Meat and Seafood</option>
                  <option value="mixed" <?php echo (isset($_POST['food_type']) && $_POST['food_type'] == 'mixed') ? 'selected' : ''; ?>>Mixed / Variety</option>
                </select>
              </div>
              
              <div class="form-row">
                <div class="form-group">
                  <label for="quantity">Estimated Quantity <span class="required">*</span></label>
                  <input type="text" id="quantity" name="quantity" value="<?php echo htmlspecialchars($_POST['quantity'] ?? ''); ?>" placeholder="e.g., 50 lbs, 200 cans, 30 meals" required>
                </div>
                <div class="form-group">
                  <label for="pickup_date">Preferred Pickup Date <span class="required">*</span></label>
                  <input type="date" id="pickup_date" name="pickup_date" value="<?php echo htmlspecialchars($_POST['pickup_date'] ?? ''); ?>" required>
                </div>
              </div>
              
              <div class="form-group">
                <label for="pickup_address">Pickup Address <span class="required">*</span></label>
                <textarea id="pickup_address" name="pickup_address" rows="3" placeholder="Street address, city, state, ZIP code" required><?php echo htmlspecialchars($_POST['pickup_address'] ?? ''); ?></textarea>
              </div>
              
              <div class="form-group">
                <label for="pickup_instructions">Special Pickup Instructions</label>
                <textarea id="pickup_instructions" name="pickup_instructions" rows="2" placeholder="Loading dock location, call upon arrival, accessibility notes, etc."><?php echo htmlspecialchars($_POST['pickup_instructions'] ?? ''); ?></textarea>
              </div>
              
              <div class="form-group">
                <label for="notes">Additional Notes</label>
                <textarea id="notes" name="notes" rows="2" placeholder="Any other information we should know about your donation"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
              </div>
              
              <button type="submit" class="btn-submit">Submit Donation Request <i class="fas fa-arrow-right"></i></button>
            </form>
          </div>
        </div>
      </div>
    </section>
    
    <!-- Testimonials Section -->
    <section class="testimonials-section">
      <div class="container">
        <div class="section-header">
          <h2>Trusted by Donors Nationwide</h2>
          <p>Join hundreds of businesses and individuals making a difference</p>
        </div>
        
        <div class="testimonial-grid">
          <div class="testimonial-card">
            <i class="fas fa-quote-left"></i>
            <p>Donating through HarvestBridge is seamless. They handle all logistics, and we feel great knowing our surplus feeds families instead of filling dumpsters.</p>
            <h4>Green Valley Farm</h4>
            <span>Organic Produce Supplier</span>
          </div>
          <div class="testimonial-card">
            <i class="fas fa-quote-left"></i>
            <p>As a grocery chain, we donate thousands of pounds weekly. HarvestBridge makes it easy and provides excellent tax documentation.</p>
            <h4>FreshMart Supermarkets</h4>
            <span>Regional Grocery Chain</span>
          </div>
          <div class="testimonial-card">
            <i class="fas fa-quote-left"></i>
            <p>Our bakery donates day-old bread daily. The pickup team is reliable, and we love knowing our products nourish families.</p>
            <h4>Heritage Bakery</h4>
            <span>Local Business Owner</span>
          </div>
        </div>
      </div>
    </section>
    
    <!-- Call to Action -->
    <section class="cta-section">
      <div class="container">
        <h2>Ready to Make a Difference?</h2>
        <p>Every donation counts. Join our network of compassionate donors today.</p>
        <a href="#donationForm" class="btn-outline-light">Start Donating Now</a>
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
    
    // Smooth scroll for CTA button
    document.querySelector('.btn-outline-light')?.addEventListener('click', function(e) {
      e.preventDefault();
      document.querySelector('.form-container').scrollIntoView({ behavior: 'smooth' });
    });
  </script>
</body>
</html>