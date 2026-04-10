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

// Query to get actual stats from database (uncomment when database is ready)
/*
$stats_query = "SELECT 
    (SELECT SUM(meals_provided) FROM donations) as total_meals,
    (SELECT COUNT(*) FROM partners WHERE status = 'active') as total_partners,
    (SELECT COUNT(DISTINCT state) FROM recipients) as states_active
";
$stats_result = $conn->query($stats_query);
if ($stats_result && $stats_row = $stats_result->fetch_assoc()) {
    $total_meals = $stats_row['total_meals'] ?? 284000;
    $total_partners = $stats_row['total_partners'] ?? 1250;
    $states_active = $stats_row['states_active'] ?? 24;
}

// Get volunteer count
$volunteer_query = "SELECT COUNT(*) as count FROM volunteers WHERE status = 'active'";
$volunteer_result = $conn->query($volunteer_query);
if ($volunteer_result && $volunteer_row = $volunteer_result->fetch_assoc()) {
    $total_volunteers = $volunteer_row['count'] ?? 3500;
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
        'image' => 'images/illustrations/team-1.jpg'
    ],
    [
        'name' => 'Michael Rodriguez',
        'title' => 'Director of Operations',
        'description' => 'Logistics expert who scaled our distribution network to 850 partner agencies. Previously led supply chain for a major food bank coalition.',
        'image' => 'images/illustrations/team-2.jpg'
    ],
    [
        'name' => 'Priya Kapoor',
        'title' => 'Community Engagement Lead',
        'description' => 'Builds relationships with local organizations and volunteers nationwide. Brings 12 years of non-profit leadership and grassroots organizing experience.',
        'image' => 'images/illustrations/team-3.jpg'
    ]
];

// Core values data
$core_values = [
    [
        'icon' => 'fas fa-hand-holding-heart',
        'title' => 'Compassion',
        'description' => 'We treat every person with dignity and respect, regardless of their circumstances.'
    ],
    [
        'icon' => 'fas fa-leaf',
        'title' => 'Sustainability',
        'description' => 'We prioritize environmental stewardship and reducing food waste at every level.'
    ],
    [
        'icon' => 'fas fa-chart-line',
        'title' => 'Transparency',
        'description' => 'We track every pound of food and share impact data openly with donors and partners.'
    ],
    [
        'icon' => 'fas fa-users',
        'title' => 'Community',
        'description' => 'We believe local action creates global change, and we empower communities to lead.'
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
    }
    
    .page-hero p {
      font-size: 20px;
      max-width: 600px;
      margin: 0 auto;
      opacity: 0.95;
    }
    
    .our-story {
      padding: 80px 0;
      background: white;
    }
    
    .story-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 60px;
      align-items: center;
    }
    
    .story-content h2 {
      font-size: 36px;
      color: #1a4d2a;
      margin-bottom: 24px;
    }
    
    .story-content p {
      font-size: 18px;
      line-height: 1.7;
      color: #333;
      margin-bottom: 20px;
    }
    
    .story-stats {
      display: flex;
      gap: 40px;
      margin-top: 40px;
    }
    
    .mini-stat {
      text-align: center;
    }
    
    .mini-stat .stat-number {
      display: block;
      font-size: 32px;
      font-weight: 700;
      color: #e87c1f;
      font-family: 'Merriweather', serif;
    }
    
    .mini-stat .stat-label {
      font-size: 14px;
      color: #666;
    }
    
    .story-image img {
      width: 100%;
      border-radius: 16px;
      box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }
    
    .mission-values {
      background: #f5f7f0;
      padding: 80px 0;
    }
    
    .mission-card {
      background: white;
      padding: 40px;
      border-radius: 16px;
      text-align: center;
      margin-bottom: 60px;
      box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    }
    
    .mission-card i {
      font-size: 48px;
      color: #e87c1f;
      margin-bottom: 20px;
    }
    
    .mission-card h3 {
      font-size: 28px;
      color: #1a4d2a;
      margin-bottom: 16px;
    }
    
    .mission-card p {
      font-size: 18px;
      line-height: 1.6;
      color: #555;
      max-width: 700px;
      margin: 0 auto;
    }
    
    .values-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 30px;
    }
    
    .value-item {
      text-align: center;
      padding: 30px;
      background: white;
      border-radius: 12px;
      transition: transform 0.3s ease;
    }
    
    .value-item:hover {
      transform: translateY(-5px);
    }
    
    .value-item i {
      font-size: 40px;
      color: #2d6a4f;
      margin-bottom: 20px;
    }
    
    .value-item h4 {
      font-size: 20px;
      color: #1a4d2a;
      margin-bottom: 12px;
    }
    
    .value-item p {
      font-size: 15px;
      line-height: 1.6;
      color: #666;
    }
    
    .team-section {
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
    }
    
    .section-header p {
      font-size: 18px;
      color: #666;
    }
    
    .team-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 40px;
    }
    
    .team-card {
      text-align: center;
      background: #f9f9f9;
      border-radius: 16px;
      overflow: hidden;
      transition: transform 0.3s ease;
    }
    
    .team-card:hover {
      transform: translateY(-5px);
    }
    
    .team-card img {
      width: 100%;
      height: 300px;
      object-fit: cover;
    }
    
    .team-card h4 {
      font-size: 22px;
      color: #1a4d2a;
      margin: 20px 0 8px;
    }
    
    .team-title {
      color: #e87c1f;
      font-weight: 600;
      margin-bottom: 12px;
    }
    
    .team-card p {
      padding: 0 20px 20px;
      color: #666;
      line-height: 1.5;
    }
    
    /* Impact Banner */
    .impact-banner {
      background: linear-gradient(135deg, #e87c1f 0%, #c96b1a 100%);
      padding: 60px 0;
      color: white;
      text-align: center;
    }
    
    .impact-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 30px;
    }
    
    .impact-item .impact-number {
      font-size: 42px;
      font-weight: 900;
      display: block;
      margin-bottom: 8px;
    }
    
    .impact-item .impact-label {
      font-size: 16px;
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
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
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
    }
    
    .nav-list a:hover, 
    .nav-list a.active {
      color: #e87c1f;
    }
    
    .mobile-toggle {
      display: none;
      font-size: 24px;
      cursor: pointer;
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
      .impact-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    
    @media (max-width: 768px) {
      .story-grid, 
      .values-grid, 
      .team-grid,
      .impact-grid {
        grid-template-columns: 1fr;
      }
      .page-hero h1 { 
        font-size: 32px; 
      }
      .story-stats { 
        justify-content: center; 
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
        <p>Founded with a mission to end food waste and hunger through community action</p>
      </div>
    </section>

    <!-- Our Story Section -->
    <section class="our-story">
      <div class="container">
        <div class="story-grid">
          <div class="story-content">
            <h2>Our Story</h2>
            <p>HarvestBridge was born in <?php echo $year_founded; ?> when a group of farmers, tech entrepreneurs, and community activists came together with a shared vision: no good food should go to waste while families go hungry. What started as a small pilot program in three neighborhoods has grown into a nationwide network of food rescue.</p>
            <p>Today, we operate in <?php echo $states_active; ?> states, partnering with over 1,200 food businesses, <?php echo number_format($total_volunteers); ?> volunteers, and <?php echo number_format($total_partners); ?> community organizations. Every day, we redirect thousands of pounds of nutritious food to those who need it most.</p>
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
            <img src="images/illustrations/founding-team.jpg" alt="HarvestBridge founding team" onerror="this.src='https://placehold.co/500x400?text=Our+Team'">
          </div>
        </div>
      </div>
    </section>

    <!-- Impact Banner -->
    <section class="impact-banner">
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
            <span class="impact-number"><?php echo number_format($total_volunteers); ?>+</span>
            <span class="impact-label">Active Volunteers</span>
          </div>
          <div class="impact-item">
            <span class="impact-number"><?php echo $states_active; ?></span>
            <span class="impact-label">States Served</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Mission Vision Values -->
    <section class="mission-values">
      <div class="container">
        <div class="mission-card">
          <i class="fas fa-bullseye"></i>
          <h3>Our Mission</h3>
          <p>To create a sustainable, equitable food system where surplus food feeds people, not landfills, and no community member experiences hunger.</p>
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

    <!-- Team Section -->
    <section class="team-section">
      <div class="container">
        <div class="section-header">
          <h2>Leadership Team</h2>
          <p>Dedicated professionals driving food justice forward</p>
        </div>
        <div class="team-grid">
          <?php foreach($team_members as $member): ?>
          <div class="team-card">
            <img src="<?php echo $member['image']; ?>" alt="<?php echo $member['name']; ?>" onerror="this.src='https://placehold.co/300x300?text=Photo'">
            <h4><?php echo $member['name']; ?></h4>
            <p class="team-title"><?php echo $member['title']; ?></p>
            <p><?php echo $member['description']; ?></p>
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
    document.querySelector('.mobile-toggle')?.addEventListener('click', function() {
      document.querySelector('.nav-list')?.classList.toggle('show-nav');
    });
  </script>
</body>
</html>