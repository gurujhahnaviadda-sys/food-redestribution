<?php
// dashboard-partner.php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'functions.php';

requireRole('partner');

$user_id = getCurrentUserId();
$user = getUserById($user_id, 'partner');
$stats = getUserStats($user_id, 'partner');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partner Dashboard | HarvestBridge</title>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@300;400;700;900&family=Lora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Lora', serif; background: #f8faf5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .dashboard-header { background: white; padding: 20px 0; display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 16px; text-align: center; }
        .stat-number { font-size: 32px; font-weight: 700; color: #1a4d2a; }
        .btn-logout { background: #e87c1f; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <h1>Partner Dashboard</h1>
            <div><span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span> | <a href="logout.php" class="btn-logout">Logout</a></div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card"><i class="fas fa-boxes" style="font-size: 40px; color: #e87c1f;"></i><div class="stat-number"><?php echo $stats['total_received']['count'] ?? 0; ?></div><p>Shipments Received</p></div>
            <div class="stat-card"><i class="fas fa-weight-hanging" style="font-size: 40px; color: #e87c1f;"></i><div class="stat-number"><?php echo number_format($stats['total_received']['total_qty'] ?? 0); ?> lbs</div><p>Food Received</p></div>
            <div class="stat-card"><i class="fas fa-users" style="font-size: 40px; color: #e87c1f;"></i><div class="stat-number"><?php echo number_format(($stats['total_received']['total_qty'] ?? 0) * 0.8); ?></div><p>People Served</p></div>
        </div>
        
        <div style="background: white; border-radius: 16px; padding: 25px;">
            <h3>Partner Resources</h3>
            <p><a href="track.php">Track incoming deliveries</a> | <a href="contact.php">Contact support</a></p>
        </div>
    </div>
</body>
</html>