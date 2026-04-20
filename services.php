<?php
// services.php - Dynamic Services Page with Enhanced UI/UX
session_start();
require_once 'config/db.php';

// Fetch all services from database
$services = [];
try {
    $stmt = $pdo->query("SELECT * FROM services WHERE is_active = TRUE ORDER BY display_order ASC");
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    $services = [];
}

// Handle service request submission
$request_message = '';
$request_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_service'])) {
    if (!isset($_SESSION['user_id'])) {
        $request_error = 'Please login to request a service.';
    } else {
        $service_id = intval($_POST['service_id'] ?? 0);
        $request_details = trim($_POST['request_details'] ?? '');
        $full_name = trim($_POST['full_name'] ?? $_SESSION['user_name'] ?? '');
        $contact_email = trim($_POST['contact_email'] ?? $_SESSION['user_email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $preferred_date = trim($_POST['preferred_date'] ?? '');
        
        if ($service_id > 0 && !empty($request_details)) {
            try {
                // Check if columns exist, if not use basic insert
                $columns = $pdo->query("SHOW COLUMNS FROM service_requests")->fetchAll(PDO::FETCH_COLUMN);
                
                if (in_array('contact_name', $columns)) {
                    // Full insert with all columns
                    $stmt = $pdo->prepare("
                        INSERT INTO service_requests (user_id, service_id, request_details, contact_name, contact_email, contact_phone, preferred_date, status, requested_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
                    ");
                    $stmt->execute([$_SESSION['user_id'], $service_id, $request_details, $full_name, $contact_email, $phone, $preferred_date]);
                } else {
                    // Basic insert without extra columns
                    $stmt = $pdo->prepare("
                        INSERT INTO service_requests (user_id, service_id, request_details, status, requested_at) 
                        VALUES (?, ?, ?, 'pending', NOW())
                    ");
                    $stmt->execute([$_SESSION['user_id'], $service_id, $request_details]);
                }
                
                $request_message = 'Your service request has been submitted successfully! Our team will contact you soon.';
                $_POST = [];
                
            } catch (PDOException $e) {
                // If error, try basic insert
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO service_requests (user_id, service_id, request_details, status, requested_at) 
                        VALUES (?, ?, ?, 'pending', NOW())
                    ");
                    $stmt->execute([$_SESSION['user_id'], $service_id, $request_details]);
                    $request_message = 'Your service request has been submitted successfully! Our team will contact you soon.';
                    $_POST = [];
                } catch (PDOException $e2) {
                    $request_error = 'Database error: ' . $e2->getMessage();
                }
            }
        } else {
            $request_error = 'Please select a service and provide request details.';
        }
    }
}

// Get user's recent requests
$recent_requests = [];
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("
            SELECT sr.*, s.service_name, s.icon_class 
            FROM service_requests sr
            LEFT JOIN services s ON sr.service_id = s.id
            WHERE sr.user_id = ?
            ORDER BY sr.requested_at DESC 
            LIMIT 3
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $recent_requests = $stmt->fetchAll();
    } catch (PDOException $e) {
        $recent_requests = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Services | Smart City Project</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-green: #2c6e2f;
            --primary-dark: #1e4a22;
            --primary-light: #e9f5e9;
            --white: #ffffff;
            --gray-light: #f8faf8;
            --text-dark: #1a2e1f;
            --text-muted: #5a7c5a;
            --shadow-sm: 0 4px 15px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 10px 30px rgba(0, 0, 0, 0.08);
            --shadow-lg: 0 20px 40px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--gray-light);
            color: var(--text-dark);
            overflow-x: hidden;
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--primary-light); }
        ::-webkit-scrollbar-thumb { background: var(--primary-green); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--primary-dark); }
        
        /* Navbar */
        .navbar {
            background: var(--white);
            box-shadow: var(--shadow-sm);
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
            transition: var(--transition);
            position: relative;
        }
        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-green);
            transition: var(--transition);
        }
        .nav-links a:hover::after, .nav-links a.active::after { width: 100%; }
        .nav-links a:hover, .nav-links a.active { color: var(--primary-green); }
        .btn-login {
            background: var(--primary-green);
            color: white !important;
            padding: 8px 24px;
            border-radius: 30px;
            transition: var(--transition);
        }
        .btn-login:hover { background: var(--primary-dark); transform: translateY(-2px); }
        .btn-login::after { display: none; }
        .btn-logout {
            background: #dc3545;
            color: white !important;
            padding: 8px 24px;
            border-radius: 30px;
        }
        .btn-logout:hover { background: #c82333; transform: translateY(-2px); }
        .user-welcome {
            background: var(--primary-light);
            padding: 6px 16px;
            border-radius: 30px;
            color: var(--primary-green);
            font-size: 14px;
            font-weight: 500;
        }
        .hamburger {
            display: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--primary-green);
        }
        
        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-dark) 100%);
            color: white;
            text-align: center;
            padding: 80px 20px;
            position: relative;
            overflow: hidden;
        }
        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 10s ease-in-out infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }
        .page-header h1 {
            font-size: 3rem;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
            animation: fadeInUp 0.8s ease;
        }
        .page-header p {
            font-size: 1.2rem;
            opacity: 0.95;
            position: relative;
            z-index: 1;
            animation: fadeInUp 0.8s ease 0.2s both;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Alert Messages */
        .alert {
            padding: 15px 25px;
            border-radius: 12px;
            margin: 20px auto;
            max-width: 1280px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.5s ease;
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 1001;
            max-width: 400px;
            box-shadow: var(--shadow-lg);
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(100px); }
            to { opacity: 1; transform: translateX(0); }
        }
        .alert-success { background: #dcfce7; color: #16a34a; border-left: 4px solid #16a34a; }
        .alert-error { background: #fee2e2; color: #dc2626; border-left: 4px solid #dc2626; }
        
        /* Services Section */
        .services-section {
            padding: 60px 20px;
            max-width: 1400px;
            margin: 0 auto;
        }
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }
        
        /* Service Card */
        .service-card {
            background: var(--white);
            border-radius: 24px;
            overflow: hidden;
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
            position: relative;
            cursor: pointer;
        }
        .service-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }
        
        .service-image {
            position: relative;
            height: 220px;
            overflow: hidden;
            background: linear-gradient(135deg, var(--primary-light), var(--white));
        }
        .service-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .service-card:hover .service-image img { transform: scale(1.08); }
        
        .service-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--primary-green);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            z-index: 2;
        }
        
        .service-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(44, 110, 47, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: var(--transition);
        }
        .service-card:hover .service-overlay { opacity: 1; }
        .overlay-content {
            text-align: center;
            color: white;
            transform: translateY(20px);
            transition: var(--transition);
        }
        .service-card:hover .overlay-content { transform: translateY(0); }
        .overlay-content i { font-size: 48px; margin-bottom: 10px; }
        .overlay-content span { font-size: 14px; font-weight: 500; }
        
        .service-content {
            padding: 25px;
        }
        .service-icon {
            width: 60px;
            height: 60px;
            background: var(--primary-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            transition: var(--transition);
        }
        .service-card:hover .service-icon {
            background: var(--primary-green);
            transform: scale(1.1);
        }
        .service-icon i {
            font-size: 28px;
            color: var(--primary-green);
            transition: var(--transition);
        }
        .service-card:hover .service-icon i { color: white; }
        
        .service-content h3 {
            font-size: 1.4rem;
            color: var(--primary-dark);
            margin-bottom: 12px;
        }
        .service-content p {
            color: var(--text-muted);
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        .service-features {
            list-style: none;
            margin-bottom: 20px;
        }
        .service-features li {
            margin: 8px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: var(--text-muted);
        }
        .service-features i {
            color: var(--primary-green);
            font-size: 12px;
        }
        
        .btn-request {
            background: var(--primary-light);
            color: var(--primary-green);
            border: none;
            padding: 12px 20px;
            border-radius: 40px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            width: 100%;
            transition: var(--transition);
            font-family: 'Poppins', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-request:hover {
            background: var(--primary-green);
            color: white;
            transform: translateY(-2px);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(5px);
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .modal.show { display: flex; }
        
        .modal-content {
            background: var(--white);
            border-radius: 28px;
            width: 90%;
            max-width: 550px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlideUp 0.4s ease;
        }
        @keyframes modalSlideUp {
            from { opacity: 0; transform: translateY(50px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-dark));
            color: white;
            padding: 25px;
            border-radius: 28px 28px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-header h3 { font-size: 1.5rem; }
        .close-modal {
            background: rgba(255,255,255,0.2);
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            font-size: 20px;
        }
        .close-modal:hover { background: rgba(255,255,255,0.4); transform: rotate(90deg); }
        
        .modal-body { padding: 25px; }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-dark);
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0ebe0;
            border-radius: 16px;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(44, 110, 47, 0.1);
        }
        
        .btn-submit {
            background: var(--primary-green);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: var(--transition);
            font-size: 16px;
        }
        .btn-submit:hover { background: var(--primary-dark); transform: translateY(-2px); }
        
        /* Recent Requests Section */
        .recent-section {
            background: var(--white);
            border-radius: 24px;
            padding: 30px;
            margin-top: 50px;
            box-shadow: var(--shadow-md);
        }
        .recent-section h3 {
            color: var(--primary-dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .request-item {
            padding: 15px;
            border-bottom: 1px solid #e0ebe0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            transition: var(--transition);
        }
        .request-item:hover { background: var(--primary-light); border-radius: 12px; }
        .request-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pending { background: #fef3c7; color: #d97706; }
        .status-approved { background: #dbeafe; color: #2563eb; }
        .status-in_progress { background: #dbeafe; color: #2563eb; }
        .status-completed { background: #dcfce7; color: #16a34a; }
        .status-rejected { background: #fee2e2; color: #dc2626; }
        
        /* Footer */
        footer {
            background: var(--primary-dark);
            color: white;
            padding: 48px 20px 24px;
            margin-top: 60px;
        }
        .footer-bottom { text-align: center; padding-top: 24px; border-top: 1px solid rgba(255,255,255,0.1); }
        
        /* Responsive */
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
            .page-header h1 { font-size: 2rem; }
            .services-grid { grid-template-columns: 1fr; gap: 20px; }
            .service-image { height: 180px; }
            .modal-content { width: 95%; margin: 20px; }
            .alert { top: 70px; right: 10px; left: 10px; max-width: none; }
        }
        
        /* Touch Device Optimizations */
        @media (hover: none) {
            .service-card:hover { transform: none; }
            .service-card:active { transform: scale(0.98); }
            .btn-request:active { transform: scale(0.96); }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo"><i class="fas fa-city"></i><span>SmartCity</span></div>
            <div class="hamburger" id="hamburger"><i class="fas fa-bars"></i></div>
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="services.php" class="active">Services</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['user_type'] == 'citizen'): ?>
                        <li><a href="dashboard-citizen.php">Dashboard</a></li>
                    <?php elseif ($_SESSION['user_type'] == 'business'): ?>
                        <li><a href="dashboard-business.php">Dashboard</a></li>
                    <?php elseif ($_SESSION['user_type'] == 'government'): ?>
                        <li><a href="dashboard-government.php">Dashboard</a></li>
                    <?php endif; ?>
                <?php endif; ?>
                <li><a href="contact.php">Contact</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><span class="user-welcome"><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?></span></li>
                    <li><a href="logout.php" class="btn-logout">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn-login">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <div class="page-header">
        <h1>Our Smart City Services</h1>
        <p>Innovative solutions for modern urban challenges</p>
    </div>

    <?php if ($request_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo htmlspecialchars($request_message); ?>
        </div>
    <?php endif; ?>
    <?php if ($request_error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($request_error); ?>
        </div>
    <?php endif; ?>

    <section class="services-section">
        <div class="services-grid" id="servicesGrid">
            <!-- Services will be loaded dynamically -->
        </div>

        <!-- Recent Requests Section -->
        <?php if (isset($_SESSION['user_id']) && !empty($recent_requests)): ?>
        <div class="recent-section">
            <h3><i class="fas fa-history"></i> Your Recent Service Requests</h3>
            <?php foreach ($recent_requests as $req): ?>
                <div class="request-item">
                    <div>
                        <strong><?php echo htmlspecialchars($req['service_name'] ?? 'Service Request'); ?></strong>
                        <br>
                        <small><?php echo htmlspecialchars(substr($req['request_details'], 0, 60)); ?>...</small>
                    </div>
                    <div>
                        <span class="request-status status-<?php echo $req['status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $req['status'])); ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- Request Modal -->
    <div id="requestModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-clipboard-list"></i> Request Service</h3>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form method="POST" class="modal-body">
                <input type="hidden" name="service_id" id="service_id">
                <input type="hidden" name="request_service" value="1">
                
                <div class="form-group">
                    <label>Selected Service</label>
                    <input type="text" id="service_name" readonly style="background:#f5f7f5; font-weight:500;">
                </div>
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" required value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="contact_email" required value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Phone Number (Optional)</label>
                    <input type="tel" name="phone" placeholder="Enter your phone number">
                </div>
                
                <div class="form-group">
                    <label>Preferred Date (Optional)</label>
                    <input type="date" name="preferred_date">
                </div>
                
                <div class="form-group">
                    <label>Request Details <span style="color:#dc2626;">*</span></label>
                    <textarea name="request_details" rows="4" required placeholder="Please describe your request in detail..."></textarea>
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="fas fa-paper-plane"></i> Submit Request
                </button>
            </form>
        </div>
    </div>

    <footer>
        <div class="footer-bottom">
            <p>&copy; 2024 Smart City Project. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Services Data
        const servicesData = <?php echo json_encode($services); ?>;
        
        // Fallback services
        const fallbackServices = [
            {
                id: 1,
                service_name: "Intelligent Transportation System",
                icon_class: "fa-car",
                short_description: "Real-time traffic monitoring, smart traffic lights, and predictive congestion management.",
                features: ["Real-time traffic updates", "Smart parking finder", "Public transit optimization"],
                image_url: "https://images.unsplash.com/photo-1485463611174-f302f6a5c1c9?w=400"
            },
            {
                id: 2,
                service_name: "Public Safety & Security",
                icon_class: "fa-shield-alt",
                short_description: "AI-powered surveillance, emergency response systems, and disaster management.",
                features: ["24/7 video analytics", "Emergency alert system", "Smart street lighting"],
                image_url: "https://images.unsplash.com/photo-1557597774-3b6f6d8e6b5c?w=400"
            },
            {
                id: 3,
                service_name: "Energy & Utilities Management",
                icon_class: "fa-charging-station",
                short_description: "Smart grid, renewable energy integration, and water conservation systems.",
                features: ["Smart metering", "Solar power integration", "Leak detection system"],
                image_url: "https://images.unsplash.com/photo-1593941707882-0d1f2f6b2f6e?w=400"
            },
            {
                id: 4,
                service_name: "Environmental Monitoring",
                icon_class: "fa-leaf",
                short_description: "Air quality sensors, noise monitoring, and green space management.",
                features: ["Real-time pollution data", "Weather monitoring", "Tree health tracking"],
                image_url: "https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=400"
            }
        ];
        
        const services = servicesData.length > 0 ? servicesData : fallbackServices;
        
        function renderServices() {
            const grid = document.getElementById('servicesGrid');
            if (!grid) return;
            
            grid.innerHTML = services.map(service => {
                let features = [];
                if (service.features) {
                    try {
                        features = typeof service.features === 'string' ? JSON.parse(service.features) : service.features;
                    } catch(e) {
                        features = ['24/7 Support', 'Quick Response', 'Expert Team'];
                    }
                } else {
                    features = ['24/7 Support', 'Quick Response', 'Expert Team'];
                }
                
                return `
                    <div class="service-card" onclick="openRequestModal(${service.id}, '${escapeHtml(service.service_name)}')">
                        <div class="service-image">
                            <img src="${service.image_url || 'https://images.unsplash.com/photo-1449824913935-59a10b8d2000?w=400'}" alt="${escapeHtml(service.service_name)}">
                            <div class="service-badge">Popular</div>
                            <div class="service-overlay">
                                <div class="overlay-content">
                                    <i class="fas fa-hand-pointer"></i>
                                    <span>Click to Request</span>
                                </div>
                            </div>
                        </div>
                        <div class="service-content">
                            <div class="service-icon">
                                <i class="fas ${service.icon_class}"></i>
                            </div>
                            <h3>${escapeHtml(service.service_name)}</h3>
                            <p>${escapeHtml(service.short_description)}</p>
                            <ul class="service-features">
                                ${features.map(f => `<li><i class="fas fa-check-circle"></i> ${escapeHtml(f)}</li>`).join('')}
                            </ul>
                            <button class="btn-request" onclick="event.stopPropagation(); openRequestModal(${service.id}, '${escapeHtml(service.service_name)}')">
                                <i class="fas fa-paper-plane"></i> Request this Service
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }
        
        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }
        
        const modal = document.getElementById('requestModal');
        
        function openRequestModal(serviceId, serviceName) {
            document.getElementById('service_id').value = serviceId;
            document.getElementById('service_name').value = serviceName;
            modal.classList.add('show');
        }
        
        function closeModal() {
            modal.classList.remove('show');
        }
        
        window.onclick = function(event) {
            if (event.target === modal) {
                closeModal();
            }
        }
        
        const hamburger = document.getElementById('hamburger');
        const navLinks = document.getElementById('navLinks');
        if (hamburger) {
            hamburger.addEventListener('click', () => { 
                navLinks.classList.toggle('show'); 
            });
        }
        
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
        
        document.addEventListener('DOMContentLoaded', renderServices);
    </script>
</body>
</html>