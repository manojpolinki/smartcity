<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Dashboard | Smart City Project</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-city"></i>
                <span>SmartCity</span>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="services.php">Services</a></li>
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="login.php" class="btn-login">Login</a></li>
            </ul>
            <div class="hamburger">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <div class="dashboard-header">
        <h1>Live City Dashboard</h1>
        <p>Real-time data and analytics for city operations</p>
    </div>

    <div class="dashboard-container">
        <div class="stats-grid">
            <div class="stat-card-dashboard">
                <i class="fas fa-car"></i>
                <div class="stat-details">
                    <h3>Traffic Density</h3>
                    <div class="stat-value" id="trafficValue">1562</div>
                    <span>vehicles/hour</span>
                </div>
            </div>
            <div class="stat-card-dashboard">
                <i class="fas fa-smog"></i>
                <div class="stat-details">
                    <h3>Air Quality Index</h3>
                    <div class="stat-value" id="aqiValue">78</div>
                    <span>Moderate</span>
                </div>
            </div>
            <div class="stat-card-dashboard">
                <i class="fas fa-bolt"></i>
                <div class="stat-details">
                    <h3>Energy Usage</h3>
                    <div class="stat-value" id="energyValue">345</div>
                    <span>MW</span>
                </div>
            </div>
            <div class="stat-card-dashboard">
                <i class="fas fa-water"></i>
                <div class="stat-details">
                    <h3>Water Consumption</h3>
                    <div class="stat-value" id="waterValue">892</div>
                    <span>Million L/day</span>
                </div>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <h3>Traffic Flow by Zone</h3>
                <canvas id="trafficChart"></canvas>
            </div>
            <div class="chart-card">
                <h3>Air Quality Trend (Last 7 Days)</h3>
                <canvas id="airQualityChart"></canvas>
            </div>
            <div class="chart-card">
                <h3>Energy Consumption by Sector</h3>
                <canvas id="energyChart"></canvas>
            </div>
            <div class="chart-card">
                <h3>Population Growth</h3>
                <canvas id="populationChart"></canvas>
            </div>
        </div>

        <div class="alert-section">
            <h3>Live Alerts & Notifications</h3>
            <div class="alerts-container" id="alertsContainer">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <span>Routine maintenance scheduled for smart grid systems at 2 AM.</span>
                </div>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>High traffic expected on downtown routes between 5-7 PM.</span>
                </div>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span>Air quality improved by 15% this week.</span>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h4>SmartCity Initiative</h4>
                <p>Building sustainable urban futures through technology.</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="about.html">About Us</a></li>
                    <li><a href="services.html">Services</a></li>
                    <li><a href="contact.html">Contact</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Connect With Us</h4>
                <div class="social-icons">
                    <i class="fab fa-facebook"></i>
                    <i class="fab fa-twitter"></i>
                    <i class="fab fa-linkedin"></i>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2024 Smart City Project. All rights reserved.</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
    <script src="js/dashboard.js"></script>
</body>
</html>
<?php
require_once 'config/db.php';

// Check if user is logged in (optional - remove if you want public access)
// if (!isset($_SESSION['user_id'])) {
//     header('Location: login.php');
//     exit();
// }

// Fetch real-time data from database
try {
    // Fetch latest traffic data
    $trafficStmt = $pdo->query("SELECT zone_name, vehicle_count FROM traffic_data ORDER BY recorded_at DESC LIMIT 5");
    $trafficZones = $trafficStmt->fetchAll();
    
    // Fetch last 7 days air quality data
    $aqiStmt = $pdo->query("SELECT recorded_date, aqi_value FROM air_quality_data WHERE location = 'Downtown' ORDER BY recorded_date ASC LIMIT 7");
    $aqiData = $aqiStmt->fetchAll();
    
    // Fetch energy consumption by sector
    $energyStmt = $pdo->query("SELECT sector, consumption_mw FROM energy_data WHERE recorded_date = CURDATE()");
    $energyData = $energyStmt->fetchAll();
    
    // Fetch population data
    $popStmt = $pdo->query("SELECT year, population FROM population_data ORDER BY year ASC");
    $populationData = $popStmt->fetchAll();
    
    // Fetch current stats
    $totalTraffic = $pdo->query("SELECT SUM(vehicle_count) as total FROM traffic_data")->fetch()['total'];
    $avgAQI = $pdo->query("SELECT AVG(aqi_value) as avg_aqi FROM air_quality_data WHERE recorded_date = CURDATE()")->fetch()['avg_aqi'];
    $totalEnergy = $pdo->query("SELECT SUM(consumption_mw) as total FROM energy_data WHERE recorded_date = CURDATE()")->fetch()['total'];
    $totalWater = $pdo->query("SELECT SUM(consumption_million_liters) as total FROM water_data WHERE recorded_date = CURDATE()")->fetch()['total'];
    
    // Fetch active alerts
    $alertStmt = $pdo->query("SELECT * FROM alerts WHERE is_active = TRUE ORDER BY created_at DESC");
    $alerts = $alertStmt->fetchAll();
    
} catch(PDOException $e) {
    // If tables don't exist yet, use sample data
    $totalTraffic = 1562;
    $avgAQI = 78;
    $totalEnergy = 345;
    $totalWater = 892;
    $trafficZones = [];
    $aqiData = [];
    $energyData = [];
    $populationData = [];
    $alerts = [];
}
?>