<?php
// dashboard-citizen.php - Citizen Dashboard (Only accessible after login)
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if user has citizen role
if ($_SESSION['user_type'] !== 'citizen') {
    if ($_SESSION['user_type'] == 'business') {
        header('Location: dashboard-business.php');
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
$user_email = $_SESSION['user_email'];
$user_id = $_SESSION['user_id'];

// Fetch citizen statistics from database
$active_requests = 0;
$completed_requests = 0;
$notifications = 0;
$carbon_saved = 0;

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM service_requests WHERE user_id = ? AND status IN ('pending', 'approved', 'in_progress')");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $active_requests = $result ? $result['count'] : 0;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM service_requests WHERE user_id = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    $completed_requests = $result ? $result['count'] : 0;
    
    $notifications = 2;
    $carbon_saved = 125;
    
} catch (PDOException $e) {
    $active_requests = 0;
    $completed_requests = 0;
    $notifications = 2;
    $carbon_saved = 125;
}

// Fetch user's recent service requests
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

$nearby_services = [
    ['name' => 'EV Charging Station', 'distance' => '0.3 km', 'icon' => 'fa-charging-station', 'status' => 'available'],
    ['name' => 'Public Wi-Fi Zone', 'distance' => '0.1 km', 'icon' => 'fa-wifi', 'status' => 'active'],
    ['name' => 'Smart Parking', 'distance' => '0.5 km', 'icon' => 'fa-parking', 'status' => '15 spots left'],
    ['name' => 'Bike Sharing', 'distance' => '0.2 km', 'icon' => 'fa-bicycle', 'status' => 'available']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Citizen Dashboard | Smart City Project</title>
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
        .stat-label { font-size: 12px; color: var(--text-muted); margin-top: 5px; }
        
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
        
        .nearby-services {
            background: var(--white);
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        .nearby-services h3 { color: var(--primary-dark); margin-bottom: 20px; font-size: 1.2rem; }
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .service-item {
            background: var(--primary-light);
            padding: 15px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: transform 0.3s ease;
        }
        .service-item:hover { transform: translateX(5px); }
        .service-item i { font-size: 32px; color: var(--primary-green); }
        .service-info h4 { color: var(--primary-dark); margin-bottom: 5px; }
        .service-info p { color: var(--text-muted); font-size: 12px; }
        .service-status { font-size: 11px; color: #16a34a; margin-top: 3px; }
        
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
            .services-grid { grid-template-columns: 1fr; }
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
                <li><a href="dashboard-citizen.php" class="active">Dashboard</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><span class="user-welcome"><i class="fas fa-user"></i> <?php echo htmlspecialchars($user_name); ?></span></li>
                <li><a href="logout.php" class="btn-logout">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard-header">
        <h1>Citizen Dashboard</h1>
        <p>Your personal smart city experience</p>
    </div>

    <div class="dashboard-container">
        <div class="welcome-card">
            <h2>Welcome, <?php echo htmlspecialchars($user_name); ?>!</h2>
            <p>Stay informed about your city's services, report issues, and track your requests.</p>
            <div class="quick-actions">
                <!-- CORRECTED LINKS -->
                <a href="new-service-request.php" class="quick-btn"><i class="fas fa-plus-circle"></i> New Service Request</a>
                <a href="report-issue.php" class="quick-btn"><i class="fas fa-exclamation-triangle"></i> Report an Issue</a>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-tasks"></i>
                <div>
                    <h3>Active Requests</h3>
                    <div class="stat-value"><?php echo $active_requests; ?></div>
                    <div class="stat-label">In progress / Pending</div>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle"></i>
                <div>
                    <h3>Completed Requests</h3>
                    <div class="stat-value"><?php echo $completed_requests; ?></div>
                    <div class="stat-label">Successfully resolved</div>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-bell"></i>
                <div>
                    <h3>Notifications</h3>
                    <div class="stat-value"><?php echo $notifications; ?></div>
                    <div class="stat-label">Unread updates</div>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-leaf"></i>
                <div>
                    <h3>Carbon Saved</h3>
                    <div class="stat-value"><?php echo $carbon_saved; ?>kg</div>
                    <div class="stat-label">This month</div>
                </div>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <h3><i class="fas fa-chart-line"></i> Air Quality Index (Last 7 Days)</h3>
                <canvas id="airQualityChart"></canvas>
            </div>
            <div class="chart-card">
                <h3><i class="fas fa-chart-bar"></i> Traffic Flow by Zone</h3>
                <canvas id="trafficChart"></canvas>
            </div>
        </div>

        <div class="nearby-services">
            <h3><i class="fas fa-map-marker-alt"></i> Nearby Services</h3>
            <div class="services-grid">
                <?php foreach ($nearby_services as $service): ?>
                <div class="service-item">
                    <i class="fas <?php echo $service['icon']; ?>"></i>
                    <div class="service-info">
                        <h4><?php echo $service['name']; ?></h4>
                        <p><i class="fas fa-location-dot"></i> <?php echo $service['distance']; ?> away</p>
                        <div class="service-status"><i class="fas fa-circle" style="font-size: 8px;"></i> <?php echo $service['status']; ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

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
                        <span class="status-badge status-<?php echo str_replace(' ', '_', $request['status']); ?>">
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
        const hamburger = document.getElementById('hamburger');
        const navLinks = document.getElementById('navLinks');
        if (hamburger) {
            hamburger.addEventListener('click', () => { 
                navLinks.classList.toggle('show'); 
            });
        }
        
        const links = document.querySelectorAll('.nav-links a');
        links.forEach(link => {
            link.addEventListener('click', () => {
                navLinks.classList.remove('show');
            });
        });
        
        // Air Quality Chart
        new Chart(document.getElementById('airQualityChart'), {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Air Quality Index (AQI)',
                    data: [65, 72, 68, 70, 62, 58, 55],
                    borderColor: '#2c6e2f',
                    backgroundColor: 'rgba(44, 110, 47, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: { responsive: true }
        });
        
        // Traffic Chart
        new Chart(document.getElementById('trafficChart'), {
            type: 'bar',
            data: {
                labels: ['Downtown', 'North Zone', 'South Zone', 'East Zone', 'West Zone'],
                datasets: [{
                    label: 'Vehicles per hour',
                    data: [1240, 890, 2100, 670, 1450],
                    backgroundColor: '#2c6e2f',
                    borderRadius: 8
                }]
            },
            options: { responsive: true }
        });
    </script>
</body>
</html>