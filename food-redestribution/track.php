<?php
session_start();

// Include database configuration
require_once 'config/database.php';
require_once 'functions.php';

$page_title = "HarvestBridge | Track Donation";
$page_description = "Track your food donation";

// Initialize variables
$tracking_result = null;
$error_message = '';
$donation_data = null;

// Handle tracking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['track_donation'])) {
    $search_input = sanitize($_POST['donation_id']);
    
    if (empty($search_input)) {
        $error_message = 'Please enter a Donation ID or email address.';
    } else {
        if (filter_var($search_input, FILTER_VALIDATE_EMAIL)) {

            // Search by email
            $sql = "SELECT d.*, u.full_name as donor_name 
                    FROM donations d 
                    JOIN users u ON d.donor_id = u.id 
                    WHERE u.email = ? AND u.user_type = 'donor'";

            $donation_data = getRow($sql, [$search_input], "s");

        } else {

            // Search by donation ID
            $sql = "SELECT d.*, u.full_name as donor_name 
                    FROM donations d 
                    JOIN users u ON d.donor_id = u.id 
                    WHERE d.donation_id = ? AND u.user_type = 'donor'";

            $donation_data = getRow($sql, [$search_input], "s");
        }
        
        if (!$donation_data) {
            $error_message = 'Donation not found. Please try again.';
        } else {
            $tracking_result = $donation_data;
        }
    }
}

// ✅ FIXED QUERY (removed non-existing columns)
$recent_donations = getRows("
    SELECT d.*, u.full_name as donor_name
    FROM donations d 
    JOIN users u ON d.donor_id = u.id 
    WHERE u.user_type = 'donor' AND d.status != 'cancelled'
    ORDER BY d.created_at DESC 
    LIMIT 3
");

// Newsletter subscription
$newsletter_message = '';
$newsletter_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['newsletter_email'])) {
    $email = sanitize($_POST['newsletter_email']);
    
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $existing = getRow("SELECT id FROM newsletter_subscribers WHERE email = ?", [$email], "s");
        
        if ($existing) {
            updateData("UPDATE newsletter_subscribers SET status='active' WHERE email=?", [$email], "s");
            $newsletter_message = "Subscribed successfully!";
        } else {
            insertData("INSERT INTO newsletter_subscribers (email) VALUES (?)", [$email], "s");
            $newsletter_message = "Subscribed successfully!";
        }
    } else {
        $newsletter_error = "Invalid email!";
    }
}

// Helper functions
function getStatusBadgeClass($status) {
    switch($status) {
        case 'pending': return 'status-pending';
        case 'scheduled': return 'status-pending';
        case 'picked_up': return 'status-picked';
        case 'delivered': return 'status-delivered';
        default: return 'status-pending';
    }
}

function getStatusText($status) {
    switch($status) {
        case 'pending': return 'Pending Pickup';
        case 'scheduled': return 'Pickup Scheduled';
        case 'picked_up': return 'In Transit';
        case 'delivered': return 'Delivered';
        default: return 'Pending';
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
    /* ============================================
       RESET & BASE STYLES
    ============================================ */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      font-family: 'Lora', serif;
      line-height: 1.6;
      color: #2c3e2f;
      background: #ffffff;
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
    
    /* ============================================
       HEADER & NAVIGATION
    ============================================ */
    .site-header {
      background: #ffffff;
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
      color: #2c3e2f;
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
    
    /* ============================================
       PAGE HERO
    ============================================ */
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
    
    /* ============================================
       TRACKING SECTION
    ============================================ */
    .tracking-section {
      padding: 80px 0;
      background: white;
    }
    
    .tracking-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 60px;
    }
    
    .tracking-form-container {
      background: #f8faf5;
      padding: 40px;
      border-radius: 24px;
    }
    
    .tracking-form-container h2 {
      font-size: 28px;
      color: #1a4d2a;
      margin-bottom: 10px;
      font-weight: 700;
    }
    
    .form-intro {
      color: #666;
      margin-bottom: 30px;
    }
    
    .tracking-form {
      display: flex;
      flex-direction: column;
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
    
    .form-group input {
      padding: 12px 15px;
      border: 1px solid #d4decb;
      border-radius: 10px;
      font-family: 'Lora', serif;
      font-size: 15px;
      transition: all 0.3s ease;
      background: white;
      width: 100%;
    }
    
    .form-group input:focus {
      outline: none;
      border-color: #e87c1f;
      box-shadow: 0 0 0 3px rgba(232, 124, 31, 0.1);
    }
    
    .btn-track {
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
    
    .btn-track:hover {
      background: #c96b1a;
      transform: translateY(-2px);
    }
    
    /* Alert Messages */
    .alert-message {
      padding: 12px;
      border-radius: 10px;
      margin-bottom: 20px;
      font-size: 14px;
    }
    
    .alert-error {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }
    
    .alert-success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    
    /* Tracking Result */
    .tracking-result {
      margin-top: 30px;
      padding: 25px;
      background: white;
      border-radius: 20px;
      border: 1px solid #e0e8dc;
    }
    
    .donation-status {
      text-align: center;
      margin-bottom: 20px;
    }
    
    .status-badge {
      display: inline-block;
      padding: 6px 16px;
      border-radius: 30px;
      font-size: 14px;
      font-weight: 600;
    }
    
    .status-pending {
      background: #fff3e0;
      color: #e87c1f;
    }
    
    .status-picked {
      background: #e3f2fd;
      color: #2196f3;
    }
    
    .status-delivered {
      background: #d4edda;
      color: #155724;
    }
    
    .donation-details {
      margin: 20px 0;
    }
    
    .detail-row {
      display: flex;
      justify-content: space-between;
      padding: 12px 0;
      border-bottom: 1px solid #e0e8dc;
    }
    
    .detail-label {
      font-weight: 600;
      color: #333;
    }
    
    .detail-value {
      color: #666;
    }
    
    /* Progress Timeline */
    .progress-timeline {
      margin-top: 30px;
    }
    
    .progress-steps {
      display: flex;
      justify-content: space-between;
      position: relative;
      margin: 30px 0;
    }
    
    .progress-steps::before {
      content: '';
      position: absolute;
      top: 30px;
      left: 10%;
      width: 80%;
      height: 3px;
      background: #e0e8dc;
      z-index: 1;
    }
    
    .step {
      text-align: center;
      flex: 1;
      position: relative;
      z-index: 2;
    }
    
    .step-circle {
      width: 60px;
      height: 60px;
      background: white;
      border: 3px solid #e0e8dc;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 10px;
      font-weight: 700;
      color: #999;
      transition: all 0.3s ease;
    }
    
    .step.active .step-circle {
      border-color: #e87c1f;
      background: #e87c1f;
      color: white;
    }
    
    .step.completed .step-circle {
      border-color: #2d6a4f;
      background: #2d6a4f;
      color: white;
    }
    
    .step-label {
      font-size: 12px;
      color: #666;
    }
    
    .step.active .step-label {
      color: #e87c1f;
      font-weight: 600;
    }
    
    .step.completed .step-label {
      color: #2d6a4f;
    }
    
    /* Info Sidebar */
    .info-sidebar h2 {
      font-size: 28px;
      color: #1a4d2a;
      margin-bottom: 20px;
      font-weight: 700;
    }
    
    .info-sidebar > p {
      font-size: 16px;
      color: #555;
      line-height: 1.7;
      margin-bottom: 30px;
    }
    
    .info-card {
      background: #f8faf5;
      padding: 25px;
      border-radius: 20px;
      margin-bottom: 25px;
    }
    
    .info-card i {
      font-size: 32px;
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
    
    .help-box {
      background: #1a4d2a;
      color: white;
      padding: 25px;
      border-radius: 20px;
      text-align: center;
    }
    
    .help-box i {
      font-size: 40px;
      margin-bottom: 15px;
    }
    
    .help-box h3 {
      font-size: 22px;
      margin-bottom: 10px;
    }
    
    .help-box p {
      margin-bottom: 20px;
      opacity: 0.9;
    }
    
    .help-box .btn-small {
      background: #e87c1f;
      color: white;
      padding: 10px 25px;
      border-radius: 30px;
      text-decoration: none;
      display: inline-block;
      font-weight: 600;
      transition: background 0.3s;
    }
    
    .help-box .btn-small:hover {
      background: #c96b1a;
    }
    
    /* Recent Donations Section */
    .recent-section {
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
    
    .recent-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 30px;
    }
    
    .recent-card {
      background: white;
      padding: 25px;
      border-radius: 20px;
      transition: transform 0.3s ease;
      box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    }
    
    .recent-card:hover {
      transform: translateY(-5px);
    }
    
    .recent-card i {
      font-size: 40px;
      color: #e87c1f;
      margin-bottom: 15px;
    }
    
    .recent-card h3 {
      font-size: 20px;
      color: #1a4d2a;
      margin-bottom: 10px;
    }
    
    .recent-card p {
      color: #666;
      line-height: 1.6;
      margin-bottom: 15px;
    }
    
    .recent-stats {
      display: flex;
      justify-content: space-between;
      margin-top: 15px;
      padding-top: 15px;
      border-top: 1px solid #e0e8dc;
    }
    
    .recent-stats span {
      font-size: 14px;
      color: #888;
    }
    
    .recent-stats strong {
      color: #e87c1f;
    }
    
    /* Footer */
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
    
    .footer-links h4, .footer-contact h4, .footer-newsletter h4 {
      color: white;
      margin-bottom: 20px;
      font-size: 18px;
    }
    
    /* Responsive */
    @media (max-width: 992px) {
      .tracking-grid {
        grid-template-columns: 1fr;
        gap: 40px;
      }
      .recent-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    
    @media (max-width: 768px) {
      .page-hero h1 { font-size: 36px; }
      .page-hero p { font-size: 18px; }
      .tracking-form-container { padding: 25px; }
      .progress-steps { flex-direction: column; gap: 20px; }
      .progress-steps::before { display: none; }
      .step { display: flex; align-items: center; gap: 15px; }
      .step-circle { margin: 0; }
      .recent-grid { grid-template-columns: 1fr; }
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

  <!-- HEADER -->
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
          <li><a href="track.php" class="active">Track Donation</a></li>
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
        <h1>Track Your Donation</h1>
        <p>Enter your donation ID to see where your food is and the impact you've made</p>
      </div>
    </section>

    <!-- Tracking Section -->
    <section class="tracking-section">
      <div class="container">
        <div class="tracking-grid">
          
          <!-- Left Side: Tracking Form -->
          <div class="tracking-form-container">
            <h2>Find Your Donation</h2>
            <p class="form-intro">Enter your unique donation ID or email address to track your donation status in real-time.</p>
            
            <?php if($error_message): ?>
              <div class="alert-message alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            
            <form method="POST" class="tracking-form">
              <div class="form-group">
                <label for="donationId">Donation ID or Email <span class="required">*</span></label>
                <input type="text" id="donationId" name="donation_id" placeholder="e.g., HB-2026-12345 or your email address" required>
              </div>
              <button type="submit" name="track_donation" class="btn-track">Track Donation <i class="fas fa-search"></i></button>
            </form>
            
            <?php if($tracking_result): ?>
            <div class="tracking-result">
              <div class="donation-status">
                <span class="status-badge <?php echo getStatusBadgeClass($tracking_result['status']); ?>">
                  <?php echo getStatusText($tracking_result['status']); ?>
                </span>
              </div>
              
              <div class="donation-details">
                <div class="detail-row">
                  <span class="detail-label">Donation ID</span>
                  <span class="detail-value"><?php echo htmlspecialchars($tracking_result['donation_id'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                  <span class="detail-label">Donor Name</span>
                  <span class="detail-value"><?php echo htmlspecialchars($tracking_result['donor_name'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                  <span class="detail-label">Food Type</span>
                  <span class="detail-value"><?php echo htmlspecialchars($tracking_result['food_type'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                  <span class="detail-label">Quantity</span>
                  <span class="detail-value"><?php echo htmlspecialchars($tracking_result['quantity'] ?? $tracking_result['quantity_lbs'] . ' lbs'); ?></span>
                </div>
                <div class="detail-row">
                  <span class="detail-label">Pickup Date</span>
                  <span class="detail-value"><?php echo date('F j, Y', strtotime($tracking_result['pickup_date'])); ?></span>
                </div>
                <div class="detail-row">
                  <span class="detail-label">Meals Provided</span>
                  <span class="detail-value"><?php echo number_format($tracking_result['meals_provided'] ?? 0); ?> meals</span>
                </div>
              </div>
              
              <div class="progress-timeline">
                <h4 style="margin-bottom: 20px; color: #1a4d2a;">Donation Journey</h4>
                <div class="progress-steps">
                  <div class="step <?php echo getDonationStep($tracking_result['status']) >= 1 ? 'completed' : ''; ?> <?php echo getDonationStep($tracking_result['status']) == 1 ? 'active' : ''; ?>">
                    <div class="step-circle">1</div>
                    <div class="step-label">Registered</div>
                  </div>
                  <div class="step <?php echo getDonationStep($tracking_result['status']) >= 2 ? 'completed' : ''; ?> <?php echo getDonationStep($tracking_result['status']) == 2 ? 'active' : ''; ?>">
                    <div class="step-circle">2</div>
                    <div class="step-label">Pickup Scheduled</div>
                  </div>
                  <div class="step <?php echo getDonationStep($tracking_result['status']) >= 3 ? 'completed' : ''; ?> <?php echo getDonationStep($tracking_result['status']) == 3 ? 'active' : ''; ?>">
                    <div class="step-circle">3</div>
                    <div class="step-label">Picked Up</div>
                  </div>
                  <div class="step <?php echo getDonationStep($tracking_result['status']) >= 4 ? 'completed' : ''; ?> <?php echo getDonationStep($tracking_result['status']) == 4 ? 'active' : ''; ?>">
                    <div class="step-circle">4</div>
                    <div class="step-label">Sorted & Logged</div>
                  </div>
                  <div class="step <?php echo getDonationStep($tracking_result['status']) >= 5 ? 'completed' : ''; ?> <?php echo getDonationStep($tracking_result['status']) == 5 ? 'active' : ''; ?>">
                    <div class="step-circle">5</div>
                    <div class="step-label">Delivered</div>
                  </div>
                </div>
              </div>
            </div>
            <?php endif; ?>
          </div>
          
          <!-- Right Side: Information -->
          <div class="info-sidebar">
            <h2>Track Your Impact</h2>
            <p>Every donation makes a difference. Our tracking system shows you exactly where your food goes and how many families it helps.</p>
            
            <div class="info-card">
              <i class="fas fa-chart-line"></i>
              <h3>Real-Time Updates</h3>
              <p>Get live status updates as your donation moves through our network. From pickup to delivery, you'll know exactly where your food is.</p>
            </div>
            
            <div class="info-card">
              <i class="fas fa-users"></i>
              <h3>See Your Impact</h3>
              <ul>
                <li><i class="fas fa-check"></i> Number of meals provided</li>
                <li><i class="fas fa-check"></i> Families served in your area</li>
                <li><i class="fas fa-check"></i> Carbon footprint saved</li>
                <li><i class="fas fa-check"></i> Tax receipt available</li>
              </ul>
            </div>
            
            <div class="info-card">
              <i class="fas fa-question-circle"></i>
              <h3>Lost Your ID?</h3>
              <p>If you can't find your donation ID, you can also search using the email address you used when donating. Contact our support team if you need assistance.</p>
            </div>
            
            <div class="help-box">
              <i class="fas fa-headset"></i>
              <h3>Need Help?</h3>
              <p>Our support team is available Monday-Friday, 9am-6pm EST</p>
              <a href="contact.php" class="btn-small">Contact Support</a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Recent Donations Section -->
    <section class="recent-section">
      <div class="container">
        <div class="section-header">
          <h2>Recent Donation Impact</h2>
          <p>See how donations like yours are making a difference</p>
        </div>
        
        <div class="recent-grid">
          <?php if(!empty($recent_donations)): ?>
            <?php foreach($recent_donations as $donation): ?>
            <div class="recent-card">
              <i class="fas fa-apple-alt"></i>
              <h3><?php echo htmlspecialchars($donation['food_type']); ?></h3>
              <p><?php echo htmlspecialchars($donation['donor_name']); ?> donated <?php echo htmlspecialchars($donation['quantity'] ?? $donation['quantity_lbs'] . ' lbs'); ?></p>
              <div class="recent-stats">
                <span><strong><?php echo number_format($donation['meals_provided'] ?? 0); ?></strong> meals</span>
                <span><?php echo date('M j, Y', strtotime($donation['created_at'])); ?></span>
              </div>
            </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="recent-card">
              <i class="fas fa-apple-alt"></i>
              <h3>Fresh Harvest Donation</h3>
              <p>Green Valley Farm donated 2,500 lbs of organic produce</p>
              <div class="recent-stats">
                <span><strong>850</strong> meals</span>
                <span>Delivered in 24 hrs</span>
              </div>
            </div>
            <div class="recent-card">
              <i class="fas fa-box"></i>
              <h3>Grocery Surplus</h3>
              <p>FreshMart Supermarkets donated 1,200 non-perishable items</p>
              <div class="recent-stats">
                <span><strong>600</strong> families</span>
                <span>3 partner agencies</span>
              </div>
            </div>
            <div class="recent-card">
              <i class="fas fa-bread-slice"></i>
              <h3>Bakery Donation</h3>
              <p>Heritage Bakery donated 300 loaves of fresh bread</p>
              <div class="recent-stats">
                <span><strong>300</strong> meals</span>
                <span>Local shelters</span>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </main>

  <!-- FOOTER -->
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
      <p>&copy; 2026 HarvestBridge — Food redistribution initiative. All rights reserved.</p>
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