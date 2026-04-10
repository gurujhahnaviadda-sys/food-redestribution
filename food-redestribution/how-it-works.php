<?php
// how-it-works.php - How It Works Page with PHP integration
session_start();

// Include database configuration and functions
require_once 'config/database.php';
require_once 'functions.php';

$page_title = "HarvestBridge | How It Works - Food Distribution Process";
$page_description = "Learn how HarvestBridge connects surplus food with communities in need through our simple three-step process. Donate, pickup, and deliver to families.";

// Fetch statistics for dynamic display
$total_meals = 284000;
$total_partners = 1250;
$total_donations = 9800;

// Query to get actual stats from database (uncomment when database is ready)
/*
$stats_query = "SELECT 
    (SELECT SUM(meals_provided) FROM donations) as total_meals,
    (SELECT COUNT(*) FROM partners WHERE status = 'active') as total_partners,
    (SELECT COUNT(*) FROM donations) as total_donations
";
$stats_result = $conn->query($stats_query);
if ($stats_result && $stats_row = $stats_result->fetch_assoc()) {
    $total_meals = $stats_row['total_meals'] ?? 284000;
    $total_partners = $stats_row['total_partners'] ?? 1250;
    $total_donations = $stats_row['total_donations'] ?? 9800;
}
*/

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
      max-width: 650px;
      margin: 0 auto;
      opacity: 0.95;
    }
    
    /* Process Overview */
    .process-overview {
      padding: 80px 0;
      background: white;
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
    
    /* Step Cards - Large */
    .step-large {
      display: flex;
      align-items: center;
      gap: 50px;
      margin-bottom: 80px;
      background: #f8faf5;
      border-radius: 30px;
      padding: 40px;
      transition: transform 0.3s ease;
    }
    
    .step-large:hover {
      transform: translateY(-5px);
    }
    
    .step-large.reverse {
      flex-direction: row-reverse;
    }
    
    .step-number-large {
      width: 100px;
      height: 100px;
      background: #e87c1f;
      color: white;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 48px;
      font-weight: 900;
      flex-shrink: 0;
    }
    
    .step-content-large {
      flex: 1;
    }
    
    .step-content-large h3 {
      font-size: 28px;
      color: #1a4d2a;
      margin-bottom: 15px;
      font-weight: 700;
    }
    
    .step-content-large p {
      font-size: 16px;
      line-height: 1.7;
      color: #555;
      margin-bottom: 15px;
    }
    
    .step-icon-large {
      font-size: 60px;
      color: #e87c1f;
      margin-right: 30px;
    }
    
    /* Features Grid */
    .features-section {
      background: #f8faf5;
      padding: 80px 0;
    }
    
    .features-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 30px;
    }
    
    .feature-card {
      background: white;
      padding: 30px;
      border-radius: 20px;
      text-align: center;
      transition: all 0.3s ease;
      box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    }
    
    .feature-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 15px 35px rgba(0,0,0,0.1);
    }
    
    .feature-card i {
      font-size: 48px;
      color: #e87c1f;
      margin-bottom: 20px;
    }
    
    .feature-card h3 {
      font-size: 20px;
      color: #1a4d2a;
      margin-bottom: 12px;
      font-weight: 700;
    }
    
    .feature-card p {
      font-size: 14px;
      line-height: 1.6;
      color: #666;
    }
    
    /* Timeline Section */
    .timeline-section {
      padding: 80px 0;
      background: white;
    }
    
    .timeline {
      max-width: 800px;
      margin: 0 auto;
      position: relative;
    }
    
    .timeline::before {
      content: '';
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      width: 3px;
      height: 100%;
      background: #d4decb;
    }
    
    .timeline-item {
      display: flex;
      justify-content: space-between;
      margin-bottom: 50px;
      position: relative;
    }
    
    .timeline-item:nth-child(odd) {
      flex-direction: row;
    }
    
    .timeline-item:nth-child(even) {
      flex-direction: row-reverse;
    }
    
    .timeline-content {
      width: 45%;
      background: #f8faf5;
      padding: 25px;
      border-radius: 20px;
      position: relative;
    }
    
    .timeline-number {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      width: 40px;
      height: 40px;
      background: #e87c1f;
      color: white;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
    }
    
    .timeline-item:nth-child(odd) .timeline-number {
      right: -70px;
    }
    
    .timeline-item:nth-child(even) .timeline-number {
      left: -70px;
    }
    
    .timeline-content h3 {
      font-size: 20px;
      color: #1a4d2a;
      margin-bottom: 10px;
    }
    
    .timeline-content p {
      color: #666;
      line-height: 1.6;
    }
    
    /* Partner Process */
    .partner-process {
      background: linear-gradient(135deg, #e87c1f 0%, #d4681a 100%);
      color: white;
      padding: 80px 0;
      text-align: center;
    }
    
    .partner-process h2 {
      font-size: 36px;
      margin-bottom: 15px;
    }
    
    .partner-process p {
      font-size: 18px;
      max-width: 600px;
      margin: 0 auto 40px;
      opacity: 0.95;
    }
    
    .partner-steps {
      display: flex;
      justify-content: center;
      gap: 40px;
      flex-wrap: wrap;
    }
    
    .partner-step {
      background: rgba(255,255,255,0.15);
      padding: 25px;
      border-radius: 20px;
      width: 200px;
      backdrop-filter: blur(10px);
      transition: transform 0.3s ease;
    }
    
    .partner-step:hover {
      transform: translateY(-5px);
      background: rgba(255,255,255,0.25);
    }
    
    .partner-step .step-num {
      font-size: 32px;
      font-weight: 900;
      display: block;
      margin-bottom: 10px;
    }
    
    .partner-step p {
      font-size: 14px;
      margin: 0;
    }
    
    /* Stats Banner */
    .stats-banner {
      background: #1a4d2a;
      padding: 50px 0;
      color: white;
    }
    
    .stats-banner-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 40px;
      text-align: center;
    }
    
    .stats-banner-item .stat-number {
      font-size: 42px;
      font-weight: 900;
      display: block;
      margin-bottom: 8px;
    }
    
    .stats-banner-item .stat-label {
      font-size: 16px;
      opacity: 0.9;
    }
    
    /* CTA Section */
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
    
    .cta-buttons {
      display: flex;
      gap: 20px;
      justify-content: center;
      flex-wrap: wrap;
    }
    
    .btn-primary-orange {
      background: #e87c1f;
      color: white;
      padding: 14px 32px;
      border-radius: 40px;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s ease;
      display: inline-block;
    }
    
    .btn-primary-orange:hover {
      background: #c96b1a;
      transform: translateY(-2px);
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
      transform: translateY(-2px);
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
    
    .footer-links h4,
    .footer-contact h4,
    .footer-newsletter h4 {
      color: white;
      margin-bottom: 20px;
      font-size: 18px;
    }
    
    /* Alert Messages */
    .alert-success {
      background: #d4edda;
      color: #155724;
      padding: 10px 15px;
      border-radius: 8px;
      margin-bottom: 15px;
      text-align: center;
    }
    
    .alert-error {
      background: #f8d7da;
      color: #721c24;
      padding: 10px 15px;
      border-radius: 8px;
      margin-bottom: 15px;
      text-align: center;
    }
    
    /* Header Styles */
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
    
    @media (max-width: 992px) {
      .step-large {
        flex-direction: column;
        text-align: center;
        padding: 30px;
      }
      .step-large.reverse {
        flex-direction: column;
      }
      .features-grid {
        grid-template-columns: repeat(2, 1fr);
      }
      .timeline::before {
        left: 20px;
      }
      .timeline-item,
      .timeline-item:nth-child(odd),
      .timeline-item:nth-child(even) {
        flex-direction: column;
        margin-left: 40px;
      }
      .timeline-content {
        width: 100%;
      }
      .timeline-number {
        left: -50px !important;
        right: auto !important;
      }
      .stats-banner-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
      }
      .footer-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    
    @media (max-width: 768px) {
      .page-hero h1 { font-size: 36px; }
      .page-hero p { font-size: 18px; }
      .section-header h2 { font-size: 28px; }
      .features-grid { grid-template-columns: 1fr; }
      .partner-steps { flex-direction: column; align-items: center; }
      .partner-step { width: 100%; max-width: 250px; }
      .cta-buttons { flex-direction: column; align-items: center; }
      .stats-banner-grid { grid-template-columns: 1fr; gap: 30px; }
      .stats-banner-item .stat-number { font-size: 32px; }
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
          <li><a href="how-it-works.php" class="active">How It Works</a></li>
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
        <h1>How It Works</h1>
        <p>A transparent, efficient system connecting surplus food to those who need it most</p>
      </div>
    </section>

    <!-- Process Overview -->
    <section class="process-overview">
      <div class="container">
        <div class="section-header">
          <h2>Simple Three-Step Process</h2>
          <p>From donation to delivery — we handle every step with care and professionalism</p>
        </div>
        
        <!-- Step 1 -->
        <div class="step-large">
          <div class="step-number-large">1</div>
          <div class="step-content-large">
            <h3>Donate Food</h3>
            <p>Businesses, farms, restaurants, or individuals register their surplus food through our online form or mobile app. We verify quality standards and ensure all items meet safety requirements. Our team works with you to understand the type, quantity, and pickup logistics for your donation.</p>
            <p><strong>What happens next:</strong> A confirmation email is sent with pickup details. You'll receive a tax receipt after the donation is complete.</p>
          </div>
          <i class="fas fa-apple-alt step-icon-large"></i>
        </div>
        
        <!-- Step 2 -->
        <div class="step-large reverse">
          <div class="step-number-large">2</div>
          <div class="step-content-large">
            <h3>Pickup & Logistics</h3>
            <p>Our trained volunteers and logistics team arrive at your location for scheduled pickup. We use refrigerated vehicles when needed to maintain food safety. Items are sorted, weighed, and logged into our tracking system. Quality checks are performed at every stage.</p>
            <p><strong>What happens next:</strong> Donated food is transported to our regional distribution hubs or directly to partner agencies based on real-time need.</p>
          </div>
          <i class="fas fa-truck step-icon-large"></i>
        </div>
        
        <!-- Step 3 -->
        <div class="step-large">
          <div class="step-number-large">3</div>
          <div class="step-content-large">
            <h3>Deliver to Families</h3>
            <p>Partner agencies including food banks, shelters, community kitchens, and senior centers receive the food within hours. Families and individuals access nutritious meals through these trusted local organizations. We track distribution to ensure food reaches those who need it most.</p>
            <p><strong>What happens next:</strong> You receive impact reports showing how your donation helped families in your community.</p>
          </div>
          <i class="fas fa-hand-spoon step-icon-large"></i>
        </div>
      </div>
    </section>

    <!-- Stats Banner -->
    <section class="stats-banner">
      <div class="container">
        <div class="stats-banner-grid">
          <div class="stats-banner-item">
            <span class="stat-number"><?php echo number_format($total_meals); ?>+</span>
            <span class="stat-label">Meals Distributed</span>
          </div>
          <div class="stats-banner-item">
            <span class="stat-number"><?php echo number_format($total_partners); ?>+</span>
            <span class="stat-label">Partner Agencies</span>
          </div>
          <div class="stats-banner-item">
            <span class="stat-number"><?php echo number_format($total_donations); ?>+</span>
            <span class="stat-label">Tons of Food Saved</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Key Features -->
    <section class="features-section">
      <div class="container">
        <div class="section-header">
          <h2>Why Our Process Works</h2>
          <p>Built on transparency, efficiency, and community partnership</p>
        </div>
        
        <div class="features-grid">
          <div class="feature-card">
            <i class="fas fa-clock"></i>
            <h3>Fast Response</h3>
            <p>Pickup scheduled within 24-48 hours of donation request. Emergency requests prioritized.</p>
          </div>
          <div class="feature-card">
            <i class="fas fa-temperature-low"></i>
            <h3>Cold Chain Management</h3>
            <p>Refrigerated vehicles and proper storage maintain food safety from pickup to delivery.</p>
          </div>
          <div class="feature-card">
            <i class="fas fa-chart-line"></i>
            <h3>Real-Time Tracking</h3>
            <p>Every pound is tracked through our system. Donors receive impact reports and tax documentation.</p>
          </div>
          <div class="feature-card">
            <i class="fas fa-handshake"></i>
            <h3>Local Partnerships</h3>
            <p><?php echo number_format($total_partners); ?>+ partner agencies ensure food reaches those who need it most in every community.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Detailed Timeline -->
    <section class="timeline-section">
      <div class="container">
        <div class="section-header">
          <h2>What to Expect</h2>
          <p>A step-by-step timeline of the donation journey</p>
        </div>
        
        <div class="timeline">
          <div class="timeline-item">
            <div class="timeline-content">
              <div class="timeline-number">1</div>
              <h3>Submit Donation Request</h3>
              <p>Complete our online form with details about your food donation. Takes less than 5 minutes.</p>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-content">
              <div class="timeline-number">2</div>
              <h3>Confirmation Call</h3>
              <p>Our team calls within 4 hours to confirm details and schedule pickup time.</p>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-content">
              <div class="timeline-number">3</div>
              <h3>Pickup Day</h3>
              <p>Volunteers arrive at scheduled time. Donation is weighed, logged, and transported.</p>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-content">
              <div class="timeline-number">4</div>
              <h3>Quality Check</h3>
              <p>Food is inspected at our hub and prepared for distribution to partner agencies.</p>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-content">
              <div class="timeline-number">5</div>
              <h3>Delivery</h3>
              <p>Food reaches food banks, shelters, and community kitchens within 24 hours.</p>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-content">
              <div class="timeline-number">6</div>
              <h3>Impact Report</h3>
              <p>You receive a tax receipt and impact summary showing families helped by your donation.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Partner Process -->
    <section class="partner-process">
      <div class="container">
        <h2>For Business Partners</h2>
        <p>We make it easy for businesses of all sizes to donate surplus food regularly</p>
        
        <div class="partner-steps">
          <div class="partner-step">
            <span class="step-num">01</span>
            <p>Schedule recurring pickups</p>
          </div>
          <div class="partner-step">
            <span class="step-num">02</span>
            <p>Custom logistics plan</p>
          </div>
          <div class="partner-step">
            <span class="step-num">03</span>
            <p>Monthly impact reports</p>
          </div>
          <div class="partner-step">
            <span class="step-num">04</span>
            <p>Tax documentation</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Call to Action -->
    <section class="cta-section">
      <div class="container">
        <h2>Ready to Get Started?</h2>
        <p>Join hundreds of donors already making a difference in their communities</p>
        <div class="cta-buttons">
          <a href="donate.php" class="btn-primary-orange">Donate Food Now</a>
          <a href="contact.php" class="btn-outline-light">Contact Our Team</a>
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
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
          target.scrollIntoView({ behavior: 'smooth' });
        }
      });
    });
  </script>
</body>
</html>