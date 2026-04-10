<?php
// dashboard-recipient.php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'functions.php';

requireRole('recipient');

$user_id = getCurrentUserId();
$user = getUserById($user_id, 'recipient');
$stats = getUserStats($user_id, 'recipient');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recipient Dashboard | HarvestBridge</title>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@300;400;700;900&family=Lora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Lora', serif; background: #f8faf5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .dashboard-header { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 20px 0; display: flex; justify-content: space-between; align-items: center; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin: 30px 0; }
        .stat-card { background: white; padding: 25px; border-radius: 16px; text-align: center; }
        .stat-card i { font-size: 40px; color: #e87c1f; }
        .stat-number { font-size: 32px; font-weight: 700; color: #1a4d2a; }
        .btn-logout { background: #e87c1f; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="dashboard-header">
            <h1>Recipient Dashboard</h1>
            <div><span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span> | <a href="logout.php" class="btn-logout">Logout</a></div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card"><i class="fas fa-clipboard-list"></i><div class="stat-number"><?php echo $stats['total_requests']['count'] ?? 0; ?></div><p>Food Requests</p></div>
            <div class="stat-card"><i class="fas fa-check-circle"></i><div class="stat-number"><?php echo ($stats['total_requests']['count'] ?? 0) - 1; ?></div><p>Fulfilled</p></div>
            <div class="stat-card"><i class="fas fa-users"></i><div class="stat-number"><?php echo $user['household_size'] ?? 1; ?></div><p>Household Size</p></div>
        </div>
        
        <div class="recent-section" style="background: white; border-radius: 16px; padding: 25px;">
            <h3>Recent Food Requests</h3>
            <p><a href="request.php" class="btn" style="background: #e87c1f; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; margin-top: 10px;">Request Food Now</a></p>
        </div>
    </div>
</body>
</html>