<?php
// report-issue.php - Report an Issue Page
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_name = $_SESSION['user_name'];
$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_report'])) {
    $issue_type = trim($_POST['issue_type'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $urgency = trim($_POST['urgency'] ?? 'medium');
    $anonymous = isset($_POST['anonymous']) ? 1 : 0;
    
    // Validation
    if (empty($issue_type) || empty($title) || empty($location) || empty($description)) {
        $error_message = 'Please fill in all required fields.';
    } elseif (strlen($description) < 10) {
        $error_message = 'Please provide a more detailed description (at least 10 characters).';
    } else {
        try {
            // Insert issue report into database
            $stmt = $pdo->prepare("
                INSERT INTO issue_reports (user_id, issue_type, title, location, description, urgency, anonymous, status, reported_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            
            if ($stmt->execute([$user_id, $issue_type, $title, $location, $description, $urgency, $anonymous])) {
                $success_message = 'Thank you for reporting the issue! Our team will review it and take action soon.';
                
                // Clear form data
                $_POST = [];
            } else {
                $error_message = 'Failed to submit report. Please try again.';
            }
        } catch (PDOException $e) {
            // If table doesn't exist, create it
            if ($e->getCode() == '42S02') {
                // Create the table
                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS issue_reports (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT,
                        issue_type VARCHAR(50) NOT NULL,
                        title VARCHAR(200) NOT NULL,
                        location VARCHAR(200) NOT NULL,
                        description TEXT NOT NULL,
                        urgency ENUM('low', 'medium', 'high', 'emergency') DEFAULT 'medium',
                        anonymous BOOLEAN DEFAULT FALSE,
                        status ENUM('pending', 'in_progress', 'resolved', 'rejected') DEFAULT 'pending',
                        admin_notes TEXT,
                        reported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        resolved_at TIMESTAMP NULL,
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
                    )
                ");
                
                // Try again
                $stmt = $pdo->prepare("
                    INSERT INTO issue_reports (user_id, issue_type, title, location, description, urgency, anonymous, status, reported_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
                ");
                
                if ($stmt->execute([$user_id, $issue_type, $title, $location, $description, $urgency, $anonymous])) {
                    $success_message = 'Thank you for reporting the issue! Our team will review it and take action soon.';
                    $_POST = [];
                } else {
                    $error_message = 'Failed to submit report. Please try again.';
                }
            } else {
                $error_message = 'Database error. Please try again later.';
            }
        }
    }
}

// Fetch user's recent issue reports
$recent_reports = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM issue_reports 
        WHERE user_id = ? 
        ORDER BY reported_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $recent_reports = $stmt->fetchAll();
} catch (PDOException $e) {
    $recent_reports = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report an Issue | Smart City Project</title>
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
        
        /* Report Container */
        .report-container {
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
        
        /* Urgency Badges */
        .urgency-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .urgency-low { background: #dcfce7; color: #16a34a; }
        .urgency-medium { background: #fef3c7; color: #d97706; }
        .urgency-high { background: #fee2e2; color: #dc2626; }
        .urgency-emergency { background: #dc2626; color: white; }
        
        /* Checkbox Group */
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        .checkbox-group input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        .checkbox-group label {
            margin-bottom: 0;
            cursor: pointer;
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
        
        /* Recent Reports Section */
        .reports-section {
            background: var(--white);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        .reports-section h2 {
            color: var(--primary-dark);
            margin-bottom: 20px;
            font-size: 1.5rem;
        }
        .report-item {
            padding: 20px;
            border-bottom: 1px solid #e0ebe0;
            transition: background 0.3s ease;
        }
        .report-item:last-child { border-bottom: none; }
        .report-item:hover { background: var(--primary-light); }
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }
        .report-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-dark);
        }
        .report-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pending { background: #fef3c7; color: #d97706; }
        .status-in_progress { background: #dbeafe; color: #2563eb; }
        .status-resolved { background: #dcfce7; color: #16a34a; }
        .status-rejected { background: #fee2e2; color: #dc2626; }
        .report-details {
            color: var(--text-muted);
            font-size: 14px;
            margin-top: 8px;
        }
        .report-meta {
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
            .report-header { flex-direction: column; align-items: flex-start; gap: 10px; }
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
        <h1>Report an Issue</h1>
        <p>Help us improve our city by reporting problems you notice</p>
    </div>

    <div class="report-container">
        <!-- Report Form -->
        <div class="form-section">
            <h2><i class="fas fa-flag"></i> Submit a Report</h2>
            <p>Please provide details about the issue you want to report. Our team will review it and take appropriate action.</p>
            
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
                        <label>Issue Type <span class="required">*</span></label>
                        <select name="issue_type" required>
                            <option value="">Select issue type</option>
                            <option value="infrastructure" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] == 'infrastructure') ? 'selected' : ''; ?>>Infrastructure (Roads, Bridges, Sidewalks)</option>
                            <option value="sanitation" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] == 'sanitation') ? 'selected' : ''; ?>>Sanitation & Waste Management</option>
                            <option value="traffic" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] == 'traffic') ? 'selected' : ''; ?>>Traffic & Transportation</option>
                            <option value="lighting" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] == 'lighting') ? 'selected' : ''; ?>>Street Lighting</option>
                            <option value="water" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] == 'water') ? 'selected' : ''; ?>>Water Supply & Drainage</option>
                            <option value="electricity" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] == 'electricity') ? 'selected' : ''; ?>>Electricity & Power</option>
                            <option value="environment" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] == 'environment') ? 'selected' : ''; ?>>Environmental (Pollution, Trees)</option>
                            <option value="safety" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] == 'safety') ? 'selected' : ''; ?>>Public Safety</option>
                            <option value="other" <?php echo (isset($_POST['issue_type']) && $_POST['issue_type'] == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Urgency Level <span class="required">*</span></label>
                        <select name="urgency" required>
                            <option value="low" <?php echo (isset($_POST['urgency']) && $_POST['urgency'] == 'low') ? 'selected' : ''; ?>>Low - Can be addressed within a week</option>
                            <option value="medium" <?php echo (!isset($_POST['urgency']) || $_POST['urgency'] == 'medium') ? 'selected' : ''; ?>>Medium - Needs attention soon</option>
                            <option value="high" <?php echo (isset($_POST['urgency']) && $_POST['urgency'] == 'high') ? 'selected' : ''; ?>>High - Urgent attention required</option>
                            <option value="emergency" <?php echo (isset($_POST['urgency']) && $_POST['urgency'] == 'emergency') ? 'selected' : ''; ?>>Emergency - Immediate action needed</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Title <span class="required">*</span></label>
                    <input type="text" name="title" required placeholder="Brief summary of the issue" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Location <span class="required">*</span></label>
                    <input type="text" name="location" required placeholder="Street address, landmark, or intersection" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>Description <span class="required">*</span></label>
                    <textarea name="description" rows="5" required placeholder="Please provide a detailed description of the issue..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" name="anonymous" id="anonymous" <?php echo isset($_POST['anonymous']) ? 'checked' : ''; ?>>
                    <label for="anonymous">Report anonymously (Your name will not be shown publicly)</label>
                </div>
                
                <button type="submit" name="submit_report" class="btn-submit">
                    <i class="fas fa-paper-plane"></i> Submit Report
                </button>
            </form>
        </div>
        
        <!-- Recent Reports -->
        <div class="reports-section">
            <h2><i class="fas fa-history"></i> Your Recent Reports</h2>
            <?php if (!empty($recent_reports)): ?>
                <?php foreach ($recent_reports as $report): ?>
                    <div class="report-item">
                        <div class="report-header">
                            <span class="report-title">
                                <i class="fas fa-tag"></i> <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $report['issue_type']))); ?>: 
                                <?php echo htmlspecialchars($report['title']); ?>
                            </span>
                            <span class="report-status status-<?php echo $report['status']; ?>">
                                <?php 
                                    $status_icon = '';
                                    if ($report['status'] == 'pending') $status_icon = '⏳ ';
                                    elseif ($report['status'] == 'in_progress') $status_icon = '🔄 ';
                                    elseif ($report['status'] == 'resolved') $status_icon = '✅ ';
                                    elseif ($report['status'] == 'rejected') $status_icon = '❌ ';
                                    echo $status_icon . ucfirst(str_replace('_', ' ', $report['status']));
                                ?>
                            </span>
                        </div>
                        <div class="report-details">
                            <i class="fas fa-location-dot"></i> <?php echo htmlspecialchars($report['location']); ?>
                        </div>
                        <div class="report-details">
                            <?php echo htmlspecialchars(substr($report['description'], 0, 100)) . '...'; ?>
                        </div>
                        <div class="report-meta">
                            <span><i class="fas fa-calendar-alt"></i> Reported: <?php echo date('M d, Y', strtotime($report['reported_at'])); ?></span>
                            <span class="urgency-<?php echo $report['urgency']; ?>">
                                <i class="fas fa-exclamation-triangle"></i> 
                                <?php echo ucfirst($report['urgency']); ?> Priority
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <p>No reports submitted yet. Use the form above to report an issue.</p>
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