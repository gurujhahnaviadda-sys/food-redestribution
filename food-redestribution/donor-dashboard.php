<?php
// dashboard-donor.php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'functions.php';

requireRole('donor');

$user_id = getCurrentUserId();
$user = getUserById($user_id, 'donor');

// Get donor statistics
$stats = getUserStats($user_id, 'donor');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donor Dashboard | HarvestBridge</title>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@300;400;700;900&family=Lora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Lora', serif; background: #f8faf5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .dashboard-header { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 20px 0; }
        .dashboard-header h1 { color: #1a4d2a; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin: 30px 0; }
        .stat-card { background: white; padding: 25px; border-radius: 16px; text-align: center; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .stat-card i { font-size: 40px; color: #e87c1f; margin-bottom: 10px; }
        .stat-number { font-size: 32px; font-weight: 700; color: #1a4d2a; }
        .recent-section { background: white; border-radius: 16px; padding: 25px; margin-top: 30px; }
        .btn-logout { background: #e87c1f; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
        .welcome-banner { background: linear-gradient(135deg, #1a4d2a 0%, #2d6a4f 100%); color: white; padding: 40px; border-radius: 16px; margin-bottom: 30px; }
    </style>
</head>
<body>
    <div class="dashboard-header">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center;">
            <h1>Donor Dashboard</h1>
            <div><span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span> | <a href="logout.php" class="btn-logout">Logout</a></div>
        </div>
    </div>
    <div class="container">
        <div class="welcome-banner">
            <h2>Thank You for Your Generosity!</h2>
            <p>Your donations are making a real difference in our community.</p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card"><i class="fas fa-chart-line"></i><div class="stat-number"><?php echo $stats['total_donations']['count'] ?? 0; ?></div><p>Total Donations</p></div>
            <div class="stat-card"><i class="fas fa-weight-hanging"></i><div class="stat-number"><?php echo number_format($stats['total_donations']['total_qty'] ?? 0); ?> lbs</div><p>Food Donated</p></div>
            <div class="stat-card"><i class="fas fa-utensils"></i><div class="stat-number"><?php echo number_format(($stats['total_donations']['total_qty'] ?? 0) * 0.8); ?></div><p>Meals Provided</p></div>
            <div class="stat-card"><i class="fas fa-leaf"></i><div class="stat-number"><?php echo number_format(($stats['total_donations']['total_qty'] ?? 0) * 0.5); ?> lbs</div><p>CO2 Saved</p></div>
        </div>
        
        <div class="recent-section">
            <h3>Recent Donations</h3>
            <table style="width: 100%; border-collapse: collapse;">
                <tr style="border-bottom: 1px solid #ddd;"><th>Date</th><th>Food Type</th><th>Quantity</th><th>Status</th></tr>
                <?php if(!empty($stats['recent_donations'])): ?>
                    <?php foreach($stats['recent_donations'] as $donation): ?>
                    <tr style="border-bottom: 1px solid #eee;"><td><?php echo $donation['created_at']; ?></td><td><?php echo $donation['food_type']; ?></td><td><?php echo $donation['quantity']; ?></td><td><span style="color: #2d6a4f;">Delivered</span></td></tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align: center; padding: 20px;">No donations yet. <a href="donate.php">Make your first donation</a></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
</body>
</html>