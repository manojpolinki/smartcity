<?php
// dashboard-business.php - Business Dashboard (Only accessible after login)
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if user has business role
if ($_SESSION['user_type'] !== 'business') {
    if ($_SESSION['user_type'] == 'citizen') {
        header('Location: dashboard-citizen.php');
        exit();
    } elseif ($_SESSION['user_type'] == 'government') {
        header('Location: dashboard-government.php');
        exit();
    } else {
        session_destroy();
        header('Location: login.php');
        exit();
    }
}

$user_name = $_SESSION['user_name'];
$user_id = $_SESSION['user_id'];

// Fetch business statistics
$foot_traffic = 0;
$customer_reach = 0;
$opportunities = 0;
$revenue_growth = 0;
$active_requests = 0;
$completed_requests = 0;

try {
    // Get active service requests count for this business
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM service_requests WHERE user_id = ? AND status IN ('pending', 'approved', 'in_progress')");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $active_requests = $result ? $result['count'] : 0;
    
    // Get completed service requests count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM service_requests WHERE user_id = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $completed_requests = $result ? $result['count'] : 0;
    
    // Business metrics
    $foot_traffic = 2340;
    $customer_reach = 5200;
    $opportunities = 12;
    $revenue_growth = 23;
    
} catch (PDOException $e) {
    $foot_traffic = 2340;
    $customer_reach = 5200;
    $opportunities = 12;
    $revenue_growth = 23;
    $active_requests = 0;
    $completed_requests = 0;
}

// Fetch recent business service requests
$recent_requests = [];
try {
    $stmt = $pdo->prepare("
        SELECT sr.*, s.service_name, s.icon_class 
        FROM service_requests sr
        LEFT JOIN services s ON sr.service_id = s.id
        WHERE sr.user_id = ?
        ORDER BY sr.requested_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $recent_requests = $stmt->fetchAll();
} catch (PDOException $e) {
    $recent_requests = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Dashboard | Smart City Project</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-green: #2c6e2f;
            --primary-dark: #1e4a22;
            --primary-light: #e9f5e9;
            --white: #ffffff;
            --gray-light: #f5f7f5;
            --text-dark: #1a2e1f;
            --text-muted: #6c7a6c;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--gray-light); }
        
        .navbar {
            background: var(--white);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .nav-container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 16px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-green);
        }
        .logo i { font-size: 28px; }
        .nav-links {
            display: flex;
            gap: 32px;
            align-items: center;
            list-style: none;
        }
        .nav-links a {
            text-decoration: none;
            color: var(--text-dark);
            font-weight: 500;
            transition: color 0.3s ease;
        }
        .nav-links a:hover, .nav-links a.active { color: var(--primary-green); }
        .user-welcome {
            background: var(--primary-light);
            padding: 6px 16px;
            border-radius: 25px;
            color: var(--primary-green);
            font-size: 14px;
            font-weight: 500;
        }
        .btn-logout {
            background: #dc3545;
            color: white !important;
            padding: 8px 24px;
            border-radius: 25px;
            transition: background 0.3s ease;
        }
        .btn-logout:hover { background: #c82333; }
        .hamburger {
            display: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--primary-green);
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 40px 20px;
            text-align: center;
        }
        .dashboard-header h1 { font-size: 2rem; margin-bottom: 10px; }
        .dashboard-header p { opacity: 0.9; }
        
        .dashboard-container {
            max-width: 1280px;
            margin: -30px auto 0;
            padding: 0 20px 60px;
        }
        
        .welcome-card {
            background: var(--white);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        .welcome-card h2 { color: var(--primary-dark); margin-bottom: 10px; }
        .welcome-card p { color: var(--text-muted); }
        
        .quick-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .quick-btn {
            padding: 10px 20px;
            background: var(--primary-light);
            color: var(--primary-dark);
            text-decoration: none;
            border-radius: 25px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .quick-btn:hover {
            background: var(--primary-green);
            color: white;
            transform: translateY(-2px);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: var(--white);
            border-radius: 20px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card i { font-size: 48px; color: var(--primary-green); }
        .stat-card h3 { font-size: 14px; color: var(--text-muted); margin-bottom: 5px; }
        .stat-value { font-size: 32px; font-weight: 700; color: var(--primary-dark); }
        .stat-change { font-size: 12px; color: #16a34a; margin-top: 5px; }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        .chart-card {
            background: var(--white);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        .chart-card h3 { color: var(--primary-dark); margin-bottom: 20px; font-size: 1.2rem; }
        
        .insights-section {
            background: var(--white);
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        .insights-section h3 { color: var(--primary-dark); margin-bottom: 20px; font-size: 1.2rem; }
        .insights-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        .insight-card {
            background: var(--primary-light);
            padding: 20px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .insight-card i { font-size: 32px; color: var(--primary-green); }
        .insight-card h4 { color: var(--primary-dark); margin-bottom: 5px; }
        .insight-card p { color: var(--text-muted); font-size: 13px; }
        
        .recent-requests {
            background: var(--white);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        .recent-requests h3 { color: var(--primary-dark); margin-bottom: 20px; font-size: 1.2rem; }
        .request-item {
            padding: 15px;
            border-bottom: 1px solid #e0ebe0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .request-item:last-child { border-bottom: none; }
        .request-info h4 { color: var(--primary-dark); margin-bottom: 5px; font-size: 1rem; }
        .request-info p { color: var(--text-muted); font-size: 13px; }
        .request-date { font-size: 11px; color: var(--text-muted); margin-top: 5px; }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        .status-pending { background: #fef3c7; color: #d97706; }
        .status-approved { background: #dbeafe; color: #2563eb; }
        .status-in_progress { background: #dbeafe; color: #2563eb; }
        .status-completed { background: #dcfce7; color: #16a34a; }
        .status-rejected { background: #fee2e2; color: #dc2626; }
        
        .btn-request {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: var(--primary-green);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 500;
            transition: background 0.3s ease;
            text-align: center;
        }
        .btn-request:hover { background: var(--primary-dark); }
        
        footer {
            background: var(--primary-dark);
            color: white;
            padding: 48px 20px 24px;
            margin-top: 40px;
        }
        .footer-bottom { text-align: center; padding-top: 24px; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        
        @media (max-width: 768px) {
            .nav-links {
                display: none;
                width: 100%;
                flex-direction: column;
                padding: 20px 0;
                gap: 15px;
            }
            .nav-links.show { display: flex; }
            .hamburger { display: block; }
            .charts-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr; }
            .insights-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-city"></i>
                <span>SmartCity</span>
            </div>
            <div class="hamburger" id="hamburger">
                <i class="fas fa-bars"></i>
            </div>
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="services.php">Services</a></li>
                <li><a href="dashboard-business.php" class="active">Dashboard</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><span class="user-welcome"><i class="fas fa-building"></i> <?php echo htmlspecialchars($user_name); ?></span></li>
                <li><a href="logout.php" class="btn-logout">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard-header">
        <h1>Business Dashboard</h1>
        <p>Grow your business with smart city insights</p>
    </div>

    <div class="dashboard-container">
        <!-- Welcome Card with Quick Actions -->
        <div class="welcome-card">
            <h2>Welcome, <?php echo htmlspecialchars($user_name); ?>!</h2>
            <p>Track your business performance, customer insights, and service requests in real-time.</p>
            <div class="quick-actions">
                <!-- CORRECTED LINKS - Now redirecting to new-service-request.php and report-issue.php -->
                <a href="new-service-request.php" class="quick-btn"><i class="fas fa-plus-circle"></i> New Service Request</a>
                <a href="report-issue.php" class="quick-btn"><i class="fas fa-exclamation-triangle"></i> Report an Issue</a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-chart-line"></i>
                <div>
                    <h3>Foot Traffic</h3>
                    <div class="stat-value"><?php echo number_format($foot_traffic); ?></div>
                    <div class="stat-change"><i class="fas fa-arrow-up"></i> +<?php echo $revenue_growth; ?>% vs last month</div>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <div>
                    <h3>Customer Reach</h3>
                    <div class="stat-value"><?php echo number_format($customer_reach); ?></div>
                    <div class="stat-change"><i class="fas fa-chart-line"></i> Weekly average</div>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-tag"></i>
                <div>
                    <h3>Business Opportunities</h3>
                    <div class="stat-value"><?php echo $opportunities; ?></div>
                    <div class="stat-change"><i class="fas fa-clock"></i> New leads available</div>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-tasks"></i>
                <div>
                    <h3>Active Requests</h3>
                    <div class="stat-value"><?php echo $active_requests; ?></div>
                    <div class="stat-change"><i class="fas fa-spinner"></i> In progress</div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="charts-grid">
            <div class="chart-card">
                <h3><i class="fas fa-chart-line"></i> Foot Traffic Analytics (Weekly)</h3>
                <canvas id="footTrafficChart"></canvas>
            </div>
            <div class="chart-card">
                <h3><i class="fas fa-chart-pie"></i> Customer Demographics</h3>
                <canvas id="demographicsChart"></canvas>
            </div>
        </div>

        <!-- Business Insights -->
        <div class="insights-section">
            <h3><i class="fas fa-lightbulb"></i> Business Insights</h3>
            <div class="insights-grid">
                <div class="insight-card">
                    <i class="fas fa-clock"></i>
                    <div>
                        <h4>Peak Hours</h4>
                        <p>Highest foot traffic: 5 PM - 7 PM (Weekdays)</p>
                    </div>
                </div>
                <div class="insight-card">
                    <i class="fas fa-map-marker-alt"></i>
                    <div>
                        <h4>Hot Zones</h4>
                        <p>Downtown and Tech District show 40% more activity</p>
                    </div>
                </div>
                <div class="insight-card">
                    <i class="fas fa-chart-bar"></i>
                    <div>
                        <h4>Growth Opportunity</h4>
                        <p>Weekend foot traffic increased by 25% this month</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Service Requests -->
        <div class="recent-requests">
            <h3><i class="fas fa-history"></i> Your Recent Service Requests</h3>
            <?php if (!empty($recent_requests)): ?>
                <?php foreach ($recent_requests as $request): ?>
                    <div class="request-item">
                        <div class="request-info">
                            <h4><i class="fas <?php echo htmlspecialchars($request['icon_class'] ?? 'fa-concierge-bell'); ?>"></i> <?php echo htmlspecialchars($request['service_name'] ?? 'Service Request'); ?></h4>
                            <p><?php echo htmlspecialchars(substr($request['request_details'], 0, 80)); ?>...</p>
                            <div class="request-date"><i class="fas fa-calendar-alt"></i> Requested on: <?php echo date('M d, Y', strtotime($request['requested_at'])); ?></div>
                        </div>
                        <span class="status-badge status-<?php echo $request['status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="request-item">
                    <div class="request-info">
                        <p>No service requests found. <a href="new-service-request.php" style="color: var(--primary-green);">Click here</a> to submit your first request.</p>
                    </div>
                </div>
            <?php endif; ?>
            
            <div style="text-align: center;">
                <a href="new-service-request.php" class="btn-request"><i class="fas fa-plus"></i> Request New Service</a>
            </div>
        </div>
    </div>

    <footer>
        <div class="footer-bottom">
            <p>&copy; 2024 Smart City Project. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        const hamburger = document.getElementById('hamburger');
        const navLinks = document.getElementById('navLinks');
        if (hamburger) {
            hamburger.addEventListener('click', () => { 
                navLinks.classList.toggle('show'); 
            });
        }
        
        // Foot Traffic Chart
        new Chart(document.getElementById('footTrafficChart'), {
            type: 'line',
            data: {
                labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
                datasets: [{
                    label: 'Daily Visitors',
                    data: [1200, 1450, 1680, 2100],
                    borderColor: '#2c6e2f',
                    backgroundColor: 'rgba(44, 110, 47, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' }
                }
            }
        });
        
        // Demographics Chart
        new Chart(document.getElementById('demographicsChart'), {
            type: 'pie',
            data: {
                labels: ['18-30 Years', '31-45 Years', '46-60 Years', '60+ Years'],
                datasets: [{
                    data: [35, 40, 18, 7],
                    backgroundColor: ['#2c6e2f', '#4caf50', '#81c784', '#a5d6a7'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    </script>
</body>
</html>