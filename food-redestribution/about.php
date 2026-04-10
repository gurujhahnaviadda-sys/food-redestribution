<?php
// about.php - About Us Page with PHP integration
session_start();

// Include database configuration and functions
require_once 'config/database.php';
require_once 'functions.php';

$page_title = "HarvestBridge | About Us - Food Distribution Network";
$page_description = "Learn about HarvestBridge's mission to end food waste and hunger. We connect surplus food with communities in need through sustainable practices.";

// Fetch real statistics from database
$total_meals = 284000;
$total_partners = 1250;
$total_volunteers = 3500;
$states_active = 24;
$year_founded = 2018;
$total_tons_saved = 9800;
$families_helped = 43000;

// Query to get actual stats from database (uncomment when database is ready)
/*
$stats_query = "SELECT 
    (SELECT SUM(meals_provided) FROM donations WHERE status = 'delivered') as total_meals,
    (SELECT COUNT(*) FROM partners WHERE status = 'active') as total_partners,
    (SELECT COUNT(*) FROM volunteers WHERE status = 'active') as total_volunteers,
    (SELECT COUNT(DISTINCT state) FROM recipients) as states_active
";
$stats_result = $conn->query($stats_query);
if ($stats_result && $stats_row = $stats_result->fetch_assoc()) {
    $total_meals = $stats_row['total_meals'] ?? 284000;
    $total_partners = $stats_row['total_partners'] ?? 1250;
    $total_volunteers = $stats_row['total_volunteers'] ?? 3500;
    $states_active = $stats_row['states_active'] ?? 24;
}

$impact_query = "SELECT 
    (SELECT SUM(quantity_lbs) / 2000 FROM donations WHERE status = 'delivered') as total_tons,
    (SELECT COUNT(DISTINCT recipient_id) FROM food_requests) as families_helped
";
$impact_result = $conn->query($impact_query);
if ($impact_result && $impact_row = $impact_result->fetch_assoc()) {
    $total_tons_saved = round($impact_row['total_tons'] ?? 9800);
    $families_helped = $impact_row['families_helped'] ?? 43000;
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
            $body = "<h2>Welcome to HarvestBridge!</h2>
                     <p>Thank you for subscribing to our newsletter. You'll receive updates about our food distribution programs, impact stories, and volunteer opportunities.</p>
                     <p>Together, we can end food waste and hunger.</p>";
            sendEmail($email, $subject, $body);
        }
    } else {
        $newsletter_error = "Please enter a valid email address.";
    }
}

// Team members data (can be fetched from database)
$team_members = [
    [
        'name' => 'Dr. Sarah Chen',
        'title' => 'Executive Director & Founder',
        'description' => 'Former food policy advisor with 15 years of experience in hunger relief programs. Holds a PhD in Public Health from Johns Hopkins University.',
        'image' => 'dr.sarah chen.png'
    ],
    [
        'name' => 'Michael Rodriguez',
        'title' => 'Director of Operations',
        'description' => 'Logistics expert who scaled our distribution network to 850 partner agencies. Previously led supply chain for a major food bank coalition.',
        'image' => 'michael rodriguez.png'
    ],
    [
        'name' => 'Priya Kapoor',
        'title' => 'Community Engagement Lead',
        'description' => 'Builds relationships with local organizations and volunteers nationwide. Brings 12 years of non-profit leadership and grassroots organizing experience.',
        'image' => 'priya kapoor.png'
    ]
];

// Core values data
$core_values = [
    [
        'icon' => 'fas fa-hand-holding-heart',
        'title' => 'Compassion',
        'description' => 'We treat every person with dignity and respect, regardless of their circumstances. Our volunteers and staff approach every interaction with empathy and kindness.'
    ],
    [
        'icon' => 'fas fa-leaf',
        'title' => 'Sustainability',
        'description' => 'We prioritize environmental stewardship and reducing food waste at every level. Every pound rescued means less methane from landfills and fewer resources wasted.'
    ],
    [
        'icon' => 'fas fa-chart-line',
        'title' => 'Transparency',
        'description' => 'We track every pound of food and share impact data openly with donors, partners, and the communities we serve. Accountability is at our core.'
    ],
    [
        'icon' => 'fas fa-users',
        'title' => 'Community',
        'description' => 'We believe local action creates global change, and we empower communities to lead. Our model is driven by neighborhood partners and local volunteers.'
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
      padding: 100px 0;
      text-align: center;
      position: relative;
    }
    
    .page-hero h1 {
      font-size: 52px;
      margin-bottom: 20px;
      font-weight: 700;
    }
    
    .page-hero p {
      font-size: 20px;
      max-width: 650px;
      margin: 0 auto;
      opacity: 0.95;
      line-height: 1.6;
    }
    
    .our-story {
      padding: 90px 0;
      background: white;
    }
    
    .story-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 60px;
      align-items: center;
    }
    
    .story-content h2 {
      font-size: 38px;
      color: #1a4d2a;
      margin-bottom: 25px;
      font-weight: 700;
    }
    
    .story-content p {
      font-size: 18px;
      line-height: 1.8;
      color: #444;
      margin-bottom: 20px;
    }
    
    .story-stats {
      display: flex;
      gap: 50px;
      margin-top: 45px;
    }
    
    .mini-stat {
      text-align: center;
    }
    
    .mini-stat .stat-number {
      display: block;
      font-size: 36px;
      font-weight: 900;
      color: #e87c1f;
      font-family: 'Merriweather', serif;
    }
    
    .mini-stat .stat-label {
      font-size: 14px;
      color: #666;
      letter-spacing: 0.5px;
    }
    
    .story-image img {
      width: 100%;
      border-radius: 20px;
      box-shadow: 0 25px 45px rgba(0,0,0,0.12);
      transition: transform 0.3s ease;
    }
    
    .story-image img:hover {
      transform: scale(1.02);
    }
    
    .mission-values {
      background: #f8faf5;
      padding: 90px 0;
    }
    
    .mission-card {
      background: white;
      padding: 50px 40px;
      border-radius: 24px;
      text-align: center;
      margin-bottom: 70px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.06);
      border: 1px solid #e8f0e5;
    }
    
    .mission-card i {
      font-size: 56px;
      color: #e87c1f;
      margin-bottom: 25px;
    }
    
    .mission-card h3 {
      font-size: 32px;
      color: #1a4d2a;
      margin-bottom: 20px;
      font-weight: 700;
    }
    
    .mission-card p {
      font-size: 18px;
      line-height: 1.7;
      color: #555;
      max-width: 750px;
      margin: 0 auto;
    }
    
    .values-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 30px;
    }
    
    .value-item {
      text-align: center;
      padding: 35px 25px;
      background: white;
      border-radius: 20px;
      transition: all 0.3s ease;
      box-shadow: 0 5px 20px rgba(0,0,0,0.04);
      border: 1px solid #e8f0e5;
    }
    
    .value-item:hover {
      transform: translateY(-8px);
      box-shadow: 0 15px 35px rgba(0,0,0,0.1);
      border-color: #e87c1f;
    }
    
    .value-item i {
      font-size: 45px;
      color: #2d6a4f;
      margin-bottom: 22px;
    }
    
    .value-item h4 {
      font-size: 22px;
      color: #1a4d2a;
      margin-bottom: 15px;
      font-weight: 700;
    }
    
    .value-item p {
      font-size: 15px;
      line-height: 1.7;
      color: #666;
    }
    
    .team-section {
      padding: 90px 0;
      background: white;
    }
    
    .section-header {
      text-align: center;
      margin-bottom: 60px;
    }
    
    .section-header h2 {
      font-size: 40px;
      color: #1a4d2a;
      margin-bottom: 15px;
      font-weight: 700;
    }
    
    .section-header p {
      font-size: 18px;
      color: #666;
      max-width: 600px;
      margin: 0 auto;
    }
    
    .team-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 45px;
    }
    
    .team-card {
      text-align: center;
      background: #ffffff;
      border-radius: 24px;
      overflow: hidden;
      transition: all 0.3s ease;
      box-shadow: 0 10px 30px rgba(0,0,0,0.08);
      border: 1px solid #edf3ea;
    }
    
    .team-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 20px 40px rgba(0,0,0,0.12);
    }
    
    .team-card img {
      width: 100%;
      height: 320px;
      object-fit: cover;
    }
    
    .team-card h4 {
      font-size: 24px;
      color: #1a4d2a;
      margin: 25px 0 8px;
      font-weight: 700;
    }
    
    .team-title {
      color: #e87c1f;
      font-weight: 600;
      margin-bottom: 15px;
      font-size: 15px;
      letter-spacing: 0.5px;
    }
    
    .team-card p {
      padding: 0 25px 30px;
      color: #666;
      line-height: 1.6;
      font-size: 15px;
    }
    
    .impact-numbers {
      background: linear-gradient(135deg, #e87c1f 0%, #d4681a 100%);
      padding: 70px 0;
      color: white;
    }
    
    .impact-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 40px;
      text-align: center;
    }
    
    .impact-item .impact-number {
      font-size: 48px;
      font-weight: 900;
      display: block;
      margin-bottom: 10px;
    }
    
    .impact-item .impact-label {
      font-size: 18px;
      opacity: 0.95;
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
      .values-grid, .team-grid, .impact-grid {
        grid-template-columns: repeat(2, 1fr);
      }
      .footer-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    
    @media (max-width: 768px) {
      .page-hero h1 { font-size: 36px; }
      .page-hero p { font-size: 18px; }
      .story-grid { grid-template-columns: 1fr; gap: 40px; }
      .story-stats { justify-content: center; flex-wrap: wrap; gap: 30px; }
      .values-grid, .team-grid, .impact-grid { grid-template-columns: 1fr; }
      .mission-card h3 { font-size: 28px; }
      .section-header h2 { font-size: 32px; }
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
          <li><a href="about.php" class="active">About</a></li>
          <li><a href="donate.php">Donate Food</a></li>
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
        <h1>About HarvestBridge</h1>
        <p>Founded with a mission to end food waste and hunger through community action and sustainable logistics</p>
      </div>
    </section>

    <!-- Our Story Section -->
    <section class="our-story">
      <div class="container">
        <div class="story-grid">
          <div class="story-content">
            <h2>Our Story</h2>
            <p>HarvestBridge was born in <?php echo $year_founded; ?> when a group of farmers, tech entrepreneurs, and community activists came together with a shared vision: no good food should go to waste while families go hungry. What started as a small pilot program in three neighborhoods has grown into a nationwide network of food rescue.</p>
            <p>Today, we operate in <?php echo $states_active; ?> states, partnering with over 1,200 food businesses, <?php echo number_format($total_volunteers); ?> dedicated volunteers, and <?php echo number_format($total_partners); ?> community organizations. Every single day, we redirect thousands of pounds of nutritious, perfectly edible food to those who need it most.</p>
            <p>Our innovative logistics platform and passionate local teams ensure that surplus produce, dairy, baked goods, and non-perishables reach food banks, shelters, and community kitchens within hours, not days.</p>
            <div class="story-stats">
              <div class="mini-stat">
                <span class="stat-number"><?php echo $year_founded; ?></span>
                <span class="stat-label">Year Founded</span>
              </div>
              <div class="mini-stat">
                <span class="stat-number"><?php echo $states_active; ?></span>
                <span class="stat-label">States Active</span>
              </div>
              <div class="mini-stat">
                <span class="stat-number"><?php echo number_format($total_volunteers / 1000, 1); ?>K+</span>
                <span class="stat-label">Volunteers</span>
              </div>
            </div>
          </div>
          <div class="story-image">
            <img src="our team in action.png" alt="HarvestBridge founding team" onerror="this.src='https://placehold.co/600x500?text=Our+Team+in+Action'">
          </div>
        </div>
      </div>
    </section>

    <!-- Mission & Values Section -->
    <section class="mission-values">
      <div class="container">
        <div class="mission-card">
          <i class="fas fa-bullseye"></i>
          <h3>Our Mission</h3>
          <p>To create a sustainable, equitable food system where surplus food feeds people, not landfills, and no community member experiences hunger. We believe that access to nutritious food is a fundamental human right.</p>
        </div>
        
        <div class="values-grid">
          <?php foreach($core_values as $value): ?>
          <div class="value-item">
            <i class="<?php echo $value['icon']; ?>"></i>
            <h4><?php echo $value['title']; ?></h4>
            <p><?php echo $value['description']; ?></p>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- Impact Numbers Section -->
    <section class="impact-numbers">
      <div class="container">
        <div class="impact-grid">
          <div class="impact-item">
            <span class="impact-number"><?php echo number_format($total_meals); ?>+</span>
            <span class="impact-label">Meals Distributed</span>
          </div>
          <div class="impact-item">
            <span class="impact-number"><?php echo number_format($total_partners); ?>+</span>
            <span class="impact-label">Partner Agencies</span>
          </div>
          <div class="impact-item">
            <span class="impact-number"><?php echo number_format($total_tons_saved); ?>+</span>
            <span class="impact-label">Tons of Food Saved</span>
          </div>
          <div class="impact-item">
            <span class="impact-number"><?php echo number_format($families_helped); ?>+</span>
            <span class="impact-label">Families Helped</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Leadership Team Section -->
    <section class="team-section">
      <div class="container">
        <div class="section-header">
          <h2>Leadership Team</h2>
          <p>Dedicated professionals driving food justice forward with passion and expertise</p>
        </div>
        <div class="team-grid">
          <?php foreach($team_members as $member): ?>
          <div class="team-card">
            <img src="<?php echo $member['image']; ?>" alt="<?php echo $member['name']; ?>" onerror="this.src='https://placehold.co/400x400?text=Photo'">
            <h4><?php echo $member['name']; ?></h4>
            <p class="team-title"><?php echo $member['title']; ?></p>
            <p><?php echo $member['description']; ?></p>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- Call to Action Section -->
    <section class="cta-section" style="background: #1a4d2a; padding: 70px 0; text-align: center; color: white;">
      <div class="container">
        <h2 style="font-size: 36px; margin-bottom: 20px;">Join Our Mission</h2>
        <p style="font-size: 18px; max-width: 600px; margin: 0 auto 30px;">Whether you're a donor, volunteer, or community partner, there's a place for you in the HarvestBridge network.</p>
        <div style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
          <a href="donate.php" class="btn" style="background: #e87c1f; color: white; padding: 14px 32px; border-radius: 40px; text-decoration: none; font-weight: 600;">Become a Donor</a>
          <a href="contact.php" class="btn" style="background: transparent; color: white; padding: 14px 32px; border-radius: 40px; text-decoration: none; font-weight: 600; border: 2px solid white;">Contact Us</a>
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
        <p><i class="fas fa-map-marker-alt"></i> 42 Greenway Drive, Suite 200, Portland, ME 04101</p>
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
          <p class="tiny">No spam, only impact stories and updates.</p>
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