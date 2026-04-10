<?php
// index.php - Homepage with PHP integration
session_start();

// Include database configuration if needed
// require_once 'config/database.php';

// Include functions
// require_once 'includes/functions.php';

// Page title and meta description
$page_title = "HarvestBridge | Food Distribution Network - Nourishing Communities";
$page_description = "Join the largest ethical food distribution network. Donate surplus food or request assistance for your family.";

// Fetch dynamic stats from database (commented - uncomment when database is ready)
/*
require_once 'config/database.php';
$stats_query = "SELECT 
    (SELECT SUM(meals_provided) FROM donations) as total_meals,
    (SELECT COUNT(*) FROM partners WHERE status = 'active') as total_partners,
    (SELECT SUM(quantity_lbs) FROM donations) as total_food_saved,
    (SELECT COUNT(DISTINCT recipient_id) FROM food_requests) as families_helped
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();
*/

// Default stats values (fallback)
$total_meals = 284000;
$total_partners = 1250;
$total_food_saved = 9800;
$families_helped = 43000;

// Handle newsletter subscription
$newsletter_message = '';
$newsletter_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['newsletter_email'])) {
    $email = filter_var(trim($_POST['newsletter_email']), FILTER_SANITIZE_EMAIL);
    
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // In production, save to database
        // $sql = "INSERT INTO newsletter_subscribers (email) VALUES (?)";
        $newsletter_message = "Thank you for subscribing! You will receive updates from HarvestBridge.";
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
  
  <!-- Google Fonts: Serif Focus -->
  <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@300;400;700;900&family=Lora:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Font Awesome Icons (no emojis) -->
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
    
    /* User info in navigation (PHP dynamic) */
    .user-greeting {
      display: flex;
      align-items: center;
      gap: 15px;
    }
    
    .user-greeting span {
      color: #1a4d2a;
      font-weight: 500;
    }
    
    .logout-link {
      color: #e87c1f;
      text-decoration: none;
      font-size: 14px;
    }
    
    .logout-link:hover {
      text-decoration: underline;
    }
    
    .mobile-toggle {
      display: none;
      font-size: 24px;
      cursor: pointer;
      color: #1a4d2a;
    }
    
    /* ============================================
       SECTION 1: HERO BANNER
    ============================================ */
    .hero {
      background: linear-gradient(135deg, #1a4d2a 0%, #2d6a4f 100%);
      color: white;
      padding: 100px 0;
      text-align: center;
      position: relative;
    }
    
    .hero-content h1 {
      font-size: 52px;
      margin-bottom: 20px;
      font-weight: 900;
    }
    
    .hero-content p {
      font-size: 20px;
      max-width: 650px;
      margin: 0 auto 30px;
      opacity: 0.95;
      line-height: 1.7;
    }
    
    .hero-buttons {
      display: flex;
      gap: 20px;
      justify-content: center;
      flex-wrap: wrap;
    }
    
    .btn {
      display: inline-block;
      padding: 14px 32px;
      border-radius: 40px;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s ease;
      font-family: 'Merriweather', serif;
    }
    
    .btn-primary {
      background: #e87c1f;
      color: white;
    }
    
    .btn-primary:hover {
      background: #c96b1a;
      transform: translateY(-2px);
    }
    
    .btn-outline {
      background: transparent;
      color: white;
      border: 2px solid white;
    }
    
    .btn-outline:hover {
      background: white;
      color: #1a4d2a;
      transform: translateY(-2px);
    }
    
    /* ============================================
       SECTION 2: IMPACT STATS
    ============================================ */
    .stats-section {
      padding: 70px 0;
      background: #ffffff;
    }
    
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 30px;
      text-align: center;
    }
    
    .stat-card {
      padding: 30px;
      background: #f8faf5;
      border-radius: 20px;
      transition: transform 0.3s ease;
    }
    
    .stat-card:hover {
      transform: translateY(-5px);
    }
    
    .stat-card i {
      font-size: 48px;
      color: #e87c1f;
      margin-bottom: 15px;
    }
    
    .stat-number {
      font-size: 42px;
      font-weight: 900;
      color: #1a4d2a;
      font-family: 'Merriweather', serif;
      margin-bottom: 8px;
    }
    
    .stat-card p {
      font-size: 16px;
      color: #666;
    }
    
    /* ============================================
       SECTION 3: FEATURED CAUSE
    ============================================ */
    .featured-work {
      padding: 80px 0;
      background: #ffffff;
    }
    
    .featured-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 60px;
      align-items: center;
    }
    
    .section-tag {
      display: inline-block;
      color: #e87c1f;
      font-size: 14px;
      font-weight: 600;
      letter-spacing: 1px;
      margin-bottom: 15px;
    }
    
    .featured-text h2 {
      font-size: 38px;
      color: #1a4d2a;
      margin-bottom: 20px;
    }
    
    .featured-text p {
      font-size: 18px;
      line-height: 1.7;
      color: #555;
      margin-bottom: 25px;
    }
    
    .btn-link {
      color: #e87c1f;
      text-decoration: none;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: gap 0.3s;
    }
    
    .btn-link:hover {
      gap: 12px;
    }
    
    .featured-image img {
      width: 100%;
      border-radius: 20px;
      box-shadow: 0 20px 35px rgba(0,0,0,0.1);
    }
    
    /* ============================================
       SECTION 4: THREE-STEP PROCESS
    ============================================ */
    .process-steps {
      padding: 80px 0;
      background: #f8faf5;
    }
    
    .section-header {
      text-align: center;
      margin-bottom: 50px;
    }
    
    .section-header h2 {
      font-size: 38px;
      color: #1a4d2a;
      margin-bottom: 12px;
    }
    
    .section-header p {
      font-size: 18px;
      color: #666;
      max-width: 600px;
      margin: 0 auto;
    }
    
    .steps-wrapper {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 30px;
    }
    
    .step-item {
      text-align: center;
      padding: 40px 25px;
      background: white;
      border-radius: 20px;
      transition: transform 0.3s ease;
      position: relative;
    }
    
    .step-item:hover {
      transform: translateY(-5px);
    }
    
    .step-number {
      width: 50px;
      height: 50px;
      background: #e87c1f;
      color: white;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      font-weight: 700;
      margin: 0 auto 20px;
    }
    
    .step-icon {
      font-size: 48px;
      color: #2d6a4f;
      margin-bottom: 20px;
    }
    
    .step-item h3 {
      font-size: 24px;
      color: #1a4d2a;
      margin-bottom: 15px;
    }
    
    .step-item p {
      color: #666;
      line-height: 1.6;
    }
    
    /* ============================================
       SECTION 5: GALLERY / IMPACT STORIES
    ============================================ */
    .gallery-impact {
      padding: 80px 0;
      background: #ffffff;
    }
    
    .light-header h2,
    .light-header p {
      color: #1a4d2a;
    }
    
    .gallery-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 25px;
    }
    
    .gallery-card {
      background: #f8faf5;
      border-radius: 16px;
      overflow: hidden;
      transition: transform 0.3s ease;
    }
    
    .gallery-card:hover {
      transform: translateY(-5px);
    }
    
    .gallery-card img {
      width: 100%;
      height: 220px;
      object-fit: cover;
    }
    
    .gallery-caption {
      padding: 15px;
      text-align: center;
      font-size: 14px;
      color: #555;
      font-weight: 500;
    }
    
    /* ============================================
       SECTION 6: CALL TO ACTION - DUAL
    ============================================ */
    .cta-dual {
      padding: 60px 0;
      background: #1a4d2a;
    }
    
    .cta-flex {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 40px;
    }
    
    .cta-block {
      text-align: center;
      padding: 40px;
      border-radius: 20px;
      color: white;
    }
    
    .donate-cta {
      background: rgba(232, 124, 31, 0.15);
      border: 1px solid rgba(255,255,255,0.2);
    }
    
    .request-cta {
      background: rgba(255,255,255,0.1);
      border: 1px solid rgba(255,255,255,0.2);
    }
    
    .cta-block i {
      font-size: 48px;
      margin-bottom: 20px;
    }
    
    .cta-block h3 {
      font-size: 28px;
      margin-bottom: 15px;
    }
    
    .cta-block p {
      margin-bottom: 25px;
      opacity: 0.9;
    }
    
    .btn-light {
      background: #e87c1f;
      color: white;
      padding: 12px 28px;
      border-radius: 40px;
      text-decoration: none;
      font-weight: 600;
      display: inline-block;
      transition: background 0.3s;
    }
    
    .btn-light:hover {
      background: #c96b1a;
    }
    
    /* ============================================
       SECTION 7: NEWS UPDATES
    ============================================ */
    .news-updates {
      padding: 80px 0;
      background: #f8faf5;
    }
    
    .news-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 30px;
    }
    
    .news-card {
      background: white;
      border-radius: 20px;
      overflow: hidden;
      transition: transform 0.3s ease;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .news-card:hover {
      transform: translateY(-5px);
    }
    
    .news-card img {
      width: 100%;
      height: 200px;
      object-fit: cover;
    }
    
    .news-content {
      padding: 20px;
    }
    
    .news-date {
      font-size: 12px;
      color: #e87c1f;
      font-weight: 600;
    }
    
    .news-content h4 {
      font-size: 18px;
      color: #1a4d2a;
      margin: 10px 0;
    }
    
    .news-content p {
      color: #666;
      font-size: 14px;
      margin-bottom: 15px;
    }
    
    .read-more {
      color: #e87c1f;
      text-decoration: none;
      font-weight: 600;
      font-size: 14px;
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }
    
    /* ============================================
       SECTION 8: PARTNER LOGOS
    ============================================ */
    .partners {
      padding: 60px 0;
      background: #ffffff;
    }
    
    .partner-label {
      text-align: center;
      font-size: 14px;
      color: #888;
      letter-spacing: 1px;
      margin-bottom: 30px;
    }
    
    .partner-logos {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 30px;
    }
    
    .partner-logos img {
      height: 50px;
      width: auto;
      opacity: 0.6;
      transition: opacity 0.3s;
    }
    
    .partner-logos img:hover {
      opacity: 1;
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
    
    /* ============================================
       FOOTER
    ============================================ */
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
    
    /* ============================================
       RESPONSIVE DESIGN
    ============================================ */
    @media (max-width: 992px) {
      .stats-grid,
      .steps-wrapper,
      .gallery-grid,
      .news-grid {
        grid-template-columns: repeat(2, 1fr);
      }
      .featured-grid,
      .cta-flex,
      .footer-grid {
        grid-template-columns: 1fr;
      }
    }
    
    @media (max-width: 768px) {
      .hero-content h1 {
        font-size: 36px;
      }
      .hero-content p {
        font-size: 18px;
      }
      .stats-grid,
      .steps-wrapper,
      .gallery-grid,
      .news-grid {
        grid-template-columns: 1fr;
      }
      .stat-number {
        font-size: 32px;
      }
      .featured-text h2,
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
        text-align: center;
      }
      .social-icons {
        justify-content: center;
      }
      .footer-newsletter form {
        max-width: 300px;
        margin: 0 auto;
      }
      .partner-logos {
        justify-content: center;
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
          <li><a href="index.php" class="active">Home</a></li>
          <li><a href="about.php">About</a></li>
          <li><a href="donate.php">Donate Food</a></li>
          <li><a href="request.php">Request Food</a></li>
          <li><a href="how-it-works.php">How It Works</a></li>
          <li><a href="track.php">Track Donation</a></li>
          <li><a href="contact.php">Contact</a></li>
          <?php if(isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true): ?>
            <li class="user-greeting">
              <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
              <a href="logout.php" class="logout-link">Logout</a>
            </li>
          <?php else: ?>
            <li><a href="login.php">Login</a></li>
          <?php endif; ?>
        </ul>
      </nav>
      <div class="mobile-toggle">
        <i class="fas fa-bars"></i>
      </div>
    </div>
  </header>

  <main>
    <!-- SECTION 1: HERO BANNER -->
    <section class="hero">
      <div class="container hero-content">
        <h1>Nourishing Communities, Reducing Waste</h1>
        <p>Join the largest ethical food distribution network. Surplus food finds a home, and families receive wholesome meals.</p>
        <div class="hero-buttons">
          <a href="donate.php" class="btn btn-primary">Donate Surplus</a>
          <a href="request.php" class="btn btn-outline">Request Assistance</a>
        </div>
      </div>
    </section>

    <!-- SECTION 2: IMPACT STATS -->
    <section class="stats-section">
      <div class="container stats-grid">
        <div class="stat-card">
          <i class="fas fa-utensils"></i>
          <div class="stat-number" data-target="<?php echo $total_meals; ?>">0</div>
          <p>Meals Distributed</p>
        </div>
        <div class="stat-card">
          <i class="fas fa-seedling"></i>
          <div class="stat-number" data-target="<?php echo $total_partners; ?>">0</div>
          <p>Partner Agencies</p>
        </div>
        <div class="stat-card">
          <i class="fas fa-truck"></i>
          <div class="stat-number" data-target="<?php echo $total_food_saved; ?>">0</div>
          <p>Tons of Food Saved</p>
        </div>
        <div class="stat-card">
          <i class="fas fa-hand-holding-heart"></i>
          <div class="stat-number" data-target="<?php echo $families_helped; ?>">0</div>
          <p>Families Helped</p>
        </div>
      </div>
    </section>

    <!-- SECTION 3: FEATURED CAUSE -->
    <section class="featured-work">
      <div class="container featured-grid">
        <div class="featured-text">
          <span class="section-tag">Our mission in action</span>
          <h2>Fresh, nutritious food for everyone</h2>
          <p>Every day, tons of edible food go to waste while millions face hunger. HarvestBridge bridges this gap through logistics, local volunteers, and transparent distribution. We partner with farms, restaurants, and grocery stores to redirect surplus to food banks, shelters, and community kitchens.</p>
          <a href="how-it-works.php" class="btn-link">Discover our process <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="featured-image">
          <img src="images/illustrations/food-distribution-center.jpeg" alt="Volunteers sorting fresh vegetables" onerror="this.src='https://placehold.co/600x450?text=Food+Distribution'">
        </div>
      </div>
    </section>

    <!-- SECTION 4: THREE-STEP PROCESS -->
    <section class="process-steps">
      <div class="container">
        <div class="section-header">
          <h2>Simple, transparent process</h2>
          <p>From donation to delivery — we handle every step with care</p>
        </div>
        <div class="steps-wrapper">
          <div class="step-item">
            <div class="step-number">1</div>
            <i class="fas fa-apple-alt step-icon"></i>
            <h3>Donate food</h3>
            <p>Businesses or individuals register surplus food — fresh or packaged. We verify quality standards.</p>
          </div>
          <div class="step-item">
            <div class="step-number">2</div>
            <i class="fas fa-people-carry-box step-icon"></i>
            <h3>Pickup & logistics</h3>
            <p>Our volunteers collect and sort items, maintaining cold chain when needed.</p>
          </div>
          <div class="step-item">
            <div class="step-number">3</div>
            <i class="fas fa-hand-spoon step-icon"></i>
            <h3>Deliver to families</h3>
            <p>Partner agencies distribute meals or groceries directly to those in need.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- SECTION 5: GALLERY / IMPACT STORIES -->
    <section class="gallery-impact">
      <div class="container">
        <div class="section-header light-header">
          <h2>Moments of kindness</h2>
          <p>Real stories captured from our food distribution drives</p>
        </div>
        <div class="gallery-grid">
          <div class="gallery-card">
            <img src="volunteers.jpeg" alt="Volunteers packing food boxes" onerror="this.src='https://placehold.co/400x300?text=Volunteers'">
            <div class="gallery-caption">Packing fresh produce for weekend meals</div>
          </div>
          <div class="gallery-card">
            <img src="family.jpeg" alt="Mother receiving grocery bag" onerror="this.src='https://placehold.co/400x300?text=Family+receiving'">
            <div class="gallery-caption">Family receiving monthly supply kit</div>
          </div>
          <div class="gallery-card">
            <img src="Farmdonation.jpeg" alt="Farmers donating vegetables" onerror="this.src='https://placehold.co/400x300?text=Farm+donation'">
            <div class="gallery-caption">Local farm partners donate organic harvest</div>
          </div>
          <div class="gallery-card">
            <img src="community.jpeg" alt="Community kitchen serving hot meals" onerror="this.src='https://placehold.co/400x300?text=Community+meal'">
            <div class="gallery-caption">Community kitchen serving hot lunches</div>
          </div>
        </div>
      </div>
    </section>

    <!-- SECTION 6: CALL TO ACTION - DUAL -->
    <section class="cta-dual">
      <div class="container cta-flex">
        <div class="cta-block donate-cta">
          <i class="fas fa-box-open"></i>
          <h3>Have surplus food?</h3>
          <p>Restaurants, farms, grocery stores: turn excess into impact. Tax benefits included.</p>
          <a href="donate.php" class="btn-light">Start donation</a>
        </div>
        <div class="cta-block request-cta">
          <i class="fas fa-bread-slice"></i>
          <h3>Need food assistance?</h3>
          <p>We serve families, seniors, and individuals. No judgment, just support.</p>
          <a href="request.php" class="btn-light">Request food</a>
        </div>
      </div>
    </section>

    <!-- SECTION 7: NEWS UPDATES -->
    <section class="news-updates">
      <div class="container">
        <div class="section-header">
          <h2>Updates from the network</h2>
          <p>Stay informed about food rescue drives and community events</p>
        </div>
        <div class="news-grid">
          <article class="news-card">
            <img src="winter drive.png" alt="Winter food drive collection" onerror="this.src='https://placehold.co/350x220?text=Winter+Drive'">
            <div class="news-content">
              <span class="news-date">April 5, 2026</span>
              <h4>Spring harvest rescue expands to 12 counties</h4>
              <p>Thanks to new cold storage units, we reduced spoilage by 34% in March.</p>
              <a href="#" class="read-more">Read more <i class="fas fa-chevron-right"></i></a>
            </div>
          </article>
          <article class="news-card">
            <img src="partnership.png" alt="Corporate partnership event" onerror="this.src='https://placehold.co/350x220?text=Partnership'">
            <div class="news-content">
              <span class="news-date">March 28, 2026</span>
              <h4>National grocery chain joins HarvestBridge</h4>
              <p>200 new retail locations commit to daily surplus donations.</p>
              <a href="#" class="read-more">Read more <i class="fas fa-chevron-right"></i></a>
            </div>
          </article>
          <article class="news-card">
            <img src="volunteers.jpeg" alt="Volunteer appreciation day" onerror="this.src='https://placehold.co/350x220?text=Volunteers'">
            <div class="news-content">
              <span class="news-date">March 15, 2026</span>
              <h4>Volunteer recognition: 10,000 hours served</h4>
              <p>Celebrating our dedicated team that makes food rescue possible.</p>
              <a href="#" class="read-more">Read more <i class="fas fa-chevron-right"></i></a>
            </div>
          </article>
        </div>
      </div>
    </section>

    <!-- SECTION 8: PARTNER LOGOS -->
    <section class="partners">
      <div class="container">
        <p class="partner-label">Trusted by organizations nationwide</p>
        <div class="partner-logos">
          <img src="assets/logos/partner1.png" alt="Feeding America partner" onerror="this.src='https://placehold.co/120x60?text=Partner'">
          <img src="assets/logos/partner2.png" alt="Regional food bank" onerror="this.src='https://placehold.co/120x60?text=Food+Bank'">
          <img src="assets/logos/partner3.png" alt="Sustainable harvest" onerror="this.src='https://placehold.co/120x60?text=Sustainable'">
          <img src="assets/logos/partner4.png" alt="Green foundation" onerror="this.src='https://placehold.co/120x60?text=Foundation'">
          <img src="assets/logos/partner5.png" alt="Zero waste coalition" onerror="this.src='https://placehold.co/120x60?text=Zero+Waste'">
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
        </ul>
      </div>
      <div class="footer-contact">
        <h4>Get in touch</h4>
        <p><i class="fas fa-phone-alt"></i> +1 (888) 447-9326</p>
        <p><i class="fas fa-envelope"></i> hello@harvestbridge.org</p