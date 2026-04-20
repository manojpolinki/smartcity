<?php
// new-service-request.php - New Service Request Page
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_name = $_SESSION['user_name'];
$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];
$success_message = '';
$error_message = '';

// Fetch all available services from database
$services = [];
try {
    $stmt = $pdo->query("SELECT * FROM services WHERE is_active = TRUE ORDER BY display_order ASC");
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    $services = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $service_id = intval($_POST['service_id'] ?? 0);
    $request_details = trim($_POST['request_details'] ?? '');
    $preferred_date = trim($_POST['preferred_date'] ?? '');
    $preferred_time = trim($_POST['preferred_time'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    
    // Validation
    if ($service_id == 0 || empty($request_details)) {
        $error_message = 'Please select a service and provide request details.';
    } elseif (strlen($request_details) < 10) {
        $error_message = 'Please provide more detailed information about your request (at least 10 characters).';
    } else {
        try {
            // Insert service request into database
            $stmt = $pdo->prepare("
                INSERT INTO service_requests (user_id, service_id, request_details, preferred_date, preferred_time, address, contact_number, status, requested_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            
            if ($stmt->execute([$user_id, $service_id, $request_details, $preferred_date, $preferred_time, $address, $contact_number])) {
                $success_message = 'Your service request has been submitted successfully! Our team will review it and contact you soon.';
                
                // Clear form data
                $_POST = [];
            } else {
                $error_message = 'Failed to submit request. Please try again.';
            }
        } catch (PDOException $e) {
            // If table doesn't have new columns, add them
            if (strpos($e->getMessage(), 'preferred_date') !== false) {
                // Add missing columns
                $pdo->exec("ALTER TABLE service_requests ADD COLUMN preferred_date DATE NULL");
                $pdo->exec("ALTER TABLE service_requests ADD COLUMN preferred_time VARCHAR(50) NULL");
                $pdo->exec("ALTER TABLE service_requests ADD COLUMN address TEXT NULL");
                $pdo->exec("ALTER TABLE service_requests ADD COLUMN contact_number VARCHAR(20) NULL");
                
                // Try again
                $stmt = $pdo->prepare("
                    INSERT INTO service_requests (user_id, service_id, request_details, preferred_date, preferred_time, address, contact_number, status, requested_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
                ");
                
                if ($stmt->execute([$user_id, $service_id, $request_details, $preferred_date, $preferred_time, $address, $contact_number])) {
                    $success_message = 'Your service request has been submitted successfully!';
                    $_POST = [];
                } else {
                    $error_message = 'Failed to submit request. Please try again.';
                }
            } else {
                $error_message = 'Database error. Please try again later.';
            }
        }
    }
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Service Request | Smart City Project</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        
        /* Navbar Styles */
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
        
        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 40px 20px;
            text-align: center;
        }
        .page-header h1 { font-size: 2rem; margin-bottom: 10px; }
        .page-header p { opacity: 0.9; }
        
        /* Container */
        .request-container {
            max-width: 1280px;
            margin: -30px auto 0;
            padding: 0 20px 60px;
        }
        
        /* Form Section */
        .form-section {
            background: var(--white);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        .form-section h2 {
            color: var(--primary-dark);
            margin-bottom: 10px;
            font-size: 1.5rem;
        }
        .form-section > p {
            color: var(--text-muted);
            margin-bottom: 25px;
            font-size: 14px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-dark);
        }
        .form-group label .required {
            color: #dc2626;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0ebe0;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(44, 110, 47, 0.1);
        }
        
        /* Service Preview */
        .service-preview {
            background: var(--primary-light);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: none;
        }
        .service-preview.show {
            display: block;
        }
        .service-preview h4 {
            color: var(--primary-dark);
            margin-bottom: 5px;
        }
        .service-preview p {
            color: var(--text-muted);
            font-size: 13px;
        }
        
        /* Submit Button */
        .btn-submit {
            background: var(--primary-green);
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            font-family: 'Poppins', sans-serif;
        }
        .btn-submit:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        /* Recent Requests Section */
        .recent-section {
            background: var(--white);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        .recent-section h2 {
            color: var(--primary-dark);
            margin-bottom: 20px;
            font-size: 1.5rem;
        }
        .request-item {
            padding: 20px;
            border-bottom: 1px solid #e0ebe0;
            transition: background 0.3s ease;
        }
        .request-item:last-child { border-bottom: none; }
        .request-item:hover { background: var(--primary-light); }
        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }
        .request-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-dark);
        }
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
        .request-details {
            color: var(--text-muted);
            font-size: 14px;
            margin-top: 8px;
        }
        .request-meta {
            display: flex;
            gap: 20px;
            margin-top: 10px;
            font-size: 12px;
            color: var(--text-muted);
        }
        
        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-success {
            background: #dcfce7;
            color: #16a34a;
            border-left: 4px solid #16a34a;
        }
        .alert-error {
            background: #fee2e2;
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-muted);
        }
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        /* Footer */
        footer {
            background: var(--primary-dark);
            color: white;
            padding: 48px 20px 24px;
            margin-top: 40px;
        }
        .footer-bottom { text-align: center; padding-top: 24px; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        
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
            .form-row { grid-template-columns: 1fr; }
            .request-header { flex-direction: column; align-items: flex-start; gap: 10px; }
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
                <li><a href="dashboard-citizen.php">Dashboard</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><span class="user-welcome"><i class="fas fa-user"></i> <?php echo htmlspecialchars($user_name); ?></span></li>
                <li><a href="logout.php" class="btn-logout">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="page-header">
        <h1>New Service Request</h1>
        <p>Request a smart city service for your home or business</p>
    </div>

    <div class="request-container">
        <!-- Request Form -->
        <div class="form-section">
            <h2><i class="fas fa-clipboard-list"></i> Submit a Service Request</h2>
            <p>Please select a service and provide details about your request. Our team will review it and get back to you.</p>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Select Service <span class="required">*</span></label>
                        <select name="service_id" id="service_id" required onchange="showServicePreview()">
                            <option value="">-- Select a service --</option>
                            <?php if (!empty($services)): ?>
                                <?php foreach ($services as $service): ?>
                                    <option value="<?php echo $service['id']; ?>" 
                                        data-name="<?php echo htmlspecialchars($service['service_name']); ?>"
                                        data-desc="<?php echo htmlspecialchars($service['short_description']); ?>"
                                        <?php echo (isset($_POST['service_id']) && $_POST['service_id'] == $service['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($service['service_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="1">Intelligent Transportation System</option>
                                <option value="2">Public Safety & Security</option>
                                <option value="3">Energy & Utilities Management</option>
                                <option value="4">Environmental Monitoring</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Preferred Date</label>
                        <input type="date" name="preferred_date" value="<?php echo htmlspecialchars($_POST['preferred_date'] ?? ''); ?>">
                    </div>
                </div>
                
                <!-- Service Preview -->
                <div id="servicePreview" class="service-preview">
                    <h4><i class="fas fa-info-circle"></i> Service Details</h4>
                    <p id="serviceDesc"></p>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Your Address</label>
                        <input type="text" name="address" placeholder="Street address where service is needed" value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="tel" name="contact_number" placeholder="Phone number for contact" value="<?php echo htmlspecialchars($_POST['contact_number'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Request Details <span class="required">*</span></label>
                    <textarea name="request_details" rows="5" required placeholder="Please describe your request in detail..."><?php echo htmlspecialchars($_POST['request_details'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" name="submit_request" class="btn-submit">
                    <i class="fas fa-paper-plane"></i> Submit Request
                </button>
            </form>
        </div>
        
        <!-- Recent Requests -->
        <div class="recent-section">
            <h2><i class="fas fa-history"></i> Your Recent Service Requests</h2>
            <?php if (!empty($recent_requests)): ?>
                <?php foreach ($recent_requests as $request): ?>
                    <div class="request-item">
                        <div class="request-header">
                            <span class="request-title">
                                <i class="fas fa-concierge-bell"></i> <?php echo htmlspecialchars($request['service_name'] ?? 'Service Request'); ?>
                            </span>
                            <span class="request-status status-<?php echo $request['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                            </span>
                        </div>
                        <div class="request-details">
                            <?php echo htmlspecialchars(substr($request['request_details'], 0, 100)); ?>...
                        </div>
                        <div class="request-meta">
                            <span><i class="fas fa-calendar-alt"></i> Requested: <?php echo date('M d, Y', strtotime($request['requested_at'])); ?></span>
                            <?php if ($request['preferred_date']): ?>
                                <span><i class="fas fa-calendar-check"></i> Preferred: <?php echo date('M d, Y', strtotime($request['preferred_date'])); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <p>No service requests yet. Use the form above to submit your first request.</p>
                </div>
            <?php endif; ?>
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
        
        // Service preview function
        function showServicePreview() {
            const select = document.getElementById('service_id');
            const selectedOption = select.options[select.selectedIndex];
            const serviceName = selectedOption.getAttribute('data-name');
            const serviceDesc = selectedOption.getAttribute('data-desc');
            const previewDiv = document.getElementById('servicePreview');
            
            if (select.value && serviceName) {
                document.getElementById('serviceDesc').innerHTML = '<strong>' + serviceName + '</strong><br>' + (serviceDesc || 'No description available');
                previewDiv.classList.add('show');
            } else {
                previewDiv.classList.remove('show');
            }
        }
        
        // Call on page load if a service is selected
        document.addEventListener('DOMContentLoaded', function() {
            showServicePreview();
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>