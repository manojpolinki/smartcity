<?php
// dashboard-government.php - Complete Government Dashboard
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if user has government role
if ($_SESSION['user_type'] !== 'government') {
    if ($_SESSION['user_type'] == 'citizen') {
        header('Location: dashboard-citizen.php');
        exit();
    } elseif ($_SESSION['user_type'] == 'business') {
        header('Location: dashboard-business.php');
        exit();
    }
    exit();
}

$user_name = $_SESSION['user_name'];
$message = '';
$message_type = '';

// Handle Service Request Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve_service'])) {
        $id = $_POST['approve_service'];
        $stmt = $pdo->prepare("UPDATE service_requests SET status = 'approved' WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Service Request #$id has been approved!";
        $message_type = "success";
    }
    
    if (isset($_POST['reject_service'])) {
        $id = $_POST['reject_service'];
        $stmt = $pdo->prepare("UPDATE service_requests SET status = 'rejected' WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Service Request #$id has been rejected.";
        $message_type = "success";
    }
    
    if (isset($_POST['progress_service'])) {
        $id = $_POST['progress_service'];
        $stmt = $pdo->prepare("UPDATE service_requests SET status = 'in_progress' WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Service Request #$id is now in progress.";
        $message_type = "success";
    }
    
    if (isset($_POST['complete_service'])) {
        $id = $_POST['complete_service'];
        $stmt = $pdo->prepare("UPDATE service_requests SET status = 'completed' WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Service Request #$id has been completed!";
        $message_type = "success";
    }
    
    // Handle Issue Report Actions
    if (isset($_POST['resolve_issue'])) {
        $id = $_POST['resolve_issue'];
        $stmt = $pdo->prepare("UPDATE issue_reports SET status = 'resolved', resolved_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Issue Report #$id has been resolved!";
        $message_type = "success";
    }
    
    if (isset($_POST['reject_issue'])) {
        $id = $_POST['reject_issue'];
        $stmt = $pdo->prepare("UPDATE issue_reports SET status = 'rejected' WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Issue Report #$id has been rejected.";
        $message_type = "success";
    }
    
    if (isset($_POST['progress_issue'])) {
        $id = $_POST['progress_issue'];
        $stmt = $pdo->prepare("UPDATE issue_reports SET status = 'in_progress' WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Issue Report #$id is now in progress.";
        $message_type = "success";
    }
}

// Fetch Statistics
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_services = $pdo->query("SELECT COUNT(*) FROM service_requests")->fetchColumn();
$pending_services = $pdo->query("SELECT COUNT(*) FROM service_requests WHERE status = 'pending'")->fetchColumn();
$completed_services = $pdo->query("SELECT COUNT(*) FROM service_requests WHERE status = 'completed'")->fetchColumn();

$total_issues = $pdo->query("SELECT COUNT(*) FROM issue_reports")->fetchColumn();
$pending_issues = $pdo->query("SELECT COUNT(*) FROM issue_reports WHERE status = 'pending'")->fetchColumn();
$resolved_issues = $pdo->query("SELECT COUNT(*) FROM issue_reports WHERE status = 'resolved'")->fetchColumn();

// Fetch Service Requests
$service_requests = $pdo->query("
    SELECT sr.*, u.first_name, u.last_name, u.email, s.service_name 
    FROM service_requests sr
    LEFT JOIN users u ON sr.user_id = u.id
    LEFT JOIN services s ON sr.service_id = s.id
    ORDER BY sr.requested_at DESC
")->fetchAll();

// Fetch Issue Reports
$issue_reports = $pdo->query("
    SELECT ir.*, u.first_name, u.last_name, u.email 
    FROM issue_reports ir
    LEFT JOIN users u ON ir.user_id = u.id
    ORDER BY ir.reported_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Government Dashboard | Smart City Project</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f7f5;
        }
        
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 30px;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .nav-container {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .logo {
            font-size: 24px;
            font-weight: 700;
            color: #2c6e2f;
        }
        
        .logo i {
            margin-right: 10px;
        }
        
        .nav-links {
            display: flex;
            gap: 25px;
            list-style: none;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .nav-links a {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .nav-links a:hover, .nav-links a.active {
            color: #2c6e2f;
        }
        
        .user-welcome {
            background: #e8f5e9;
            padding: 6px 15px;
            border-radius: 20px;
            color: #2c6e2f;
            font-size: 14px;
        }
        
        .btn-logout {
            background: #dc3545;
            color: white !important;
            padding: 8px 20px;
            border-radius: 25px;
        }
        
        .btn-logout:hover {
            background: #c82333;
            color: white !important;
        }
        
        .hamburger {
            display: none;
            font-size: 24px;
            cursor: pointer;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, #2c6e2f, #1e4a22);
            color: white;
            text-align: center;
            padding: 50px 20px;
        }
        
        .dashboard-header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .dashboard-container {
            max-width: 1280px;
            margin: -30px auto 0;
            padding: 0 20px 40px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card i {
            font-size: 40px;
            color: #2c6e2f;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #1e4a22;
        }
        
        .stat-label {
            color: #666;
            font-size: 13px;
            margin-top: 5px;
        }
        
        .section-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e8f5e9;
        }
        
        .section-title i {
            font-size: 24px;
            color: #2c6e2f;
        }
        
        .section-title h2 {
            color: #1e4a22;
            font-size: 1.3rem;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background: #e8f5e9;
            color: #1e4a22;
            font-weight: 600;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-approved, .status-in_progress {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-completed, .status-resolved {
            background: #d4edda;
            color: #155724;
        }
        
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        
        .urgency-badge {
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .urgency-emergency {
            background: #dc3545;
            color: white;
        }
        
        .urgency-high {
            background: #fd7e14;
            color: white;
        }
        
        .urgency-medium {
            background: #ffc107;
            color: #333;
        }
        
        .urgency-low {
            background: #28a745;
            color: white;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        button {
            padding: 5px 12px;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            font-size: 11px;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
        }
        
        .btn-approve, .btn-resolve {
            background: #d4edda;
            color: #155724;
        }
        
        .btn-approve:hover, .btn-resolve:hover {
            background: #28a745;
            color: white;
        }
        
        .btn-reject {
            background: #f8d7da;
            color: #721c24;
        }
        
        .btn-reject:hover {
            background: #dc3545;
            color: white;
        }
        
        .btn-progress {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .btn-progress:hover {
            background: #17a2b8;
            color: white;
        }
        
        .btn-complete {
            background: #d4edda;
            color: #155724;
        }
        
        .btn-complete:hover {
            background: #28a745;
            color: white;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        footer {
            background: #1e4a22;
            color: white;
            text-align: center;
            padding: 30px;
            margin-top: 40px;
        }
        
        @media (max-width: 768px) {
            .nav-links {
                display: none;
                width: 100%;
                flex-direction: column;
                padding: 20px 0;
            }
            .nav-links.show {
                display: flex;
            }
            .hamburger {
                display: block;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            th, td {
                font-size: 12px;
                padding: 8px;
            }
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
                <li><a href="dashboard-government.php" class="active">Dashboard</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><span class="user-welcome"><i class="fas fa-gavel"></i> <?php echo htmlspecialchars($user_name); ?></span></li>
                <li><a href="logout.php" class="btn-logout">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard-header">
        <h1>Government Dashboard</h1>
        <p>Manage service requests and citizen issue reports</p>
    </div>

    <div class="dashboard-container">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <div class="stat-value"><?php echo $total_users; ?></div>
                <div class="stat-label">Total Citizens</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-concierge-bell"></i>
                <div class="stat-value"><?php echo $total_services; ?></div>
                <div class="stat-label">Service Requests</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-exclamation-triangle"></i>
                <div class="stat-value"><?php echo $total_issues; ?></div>
                <div class="stat-label">Issue Reports</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-clock"></i>
                <div class="stat-value"><?php echo $pending_services + $pending_issues; ?></div>
                <div class="stat-label">Total Pending</div>
            </div>
        </div>

        <!-- Service Requests Section -->
        <div class="section-card">
            <div class="section-title">
                <i class="fas fa-concierge-bell"></i>
                <h2>Service Requests</h2>
            </div>
            <div class="table-responsive">
                <?php if (empty($service_requests)): ?>
                    <div class="no-data">No service requests found.</div>
                <?php else: ?>
                    <form method="POST">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Citizen</th>
                                    <th>Service</th>
                                    <th>Details</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($service_requests as $req): ?>
                                    <tr>
                                        <td>#<?php echo str_pad($req['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($req['first_name'] ?? 'Unknown') . ' ' . htmlspecialchars($req['last_name'] ?? ''); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($req['service_name'] ?? 'General'); ?></td>
                                        <td><?php echo htmlspecialchars(substr($req['request_details'], 0, 40)) . '...'; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($req['requested_at'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $req['status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $req['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <?php if ($req['status'] == 'pending'): ?>
                                                    <button type="submit" name="approve_service" value="<?php echo $req['id']; ?>" class="btn-approve" onclick="return confirm('Approve this request?')">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                    <button type="submit" name="reject_service" value="<?php echo $req['id']; ?>" class="btn-reject" onclick="return confirm('Reject this request?')">
                                                        <i class="fas fa-times"></i> Reject
                                                    </button>
                                                <?php elseif ($req['status'] == 'approved'): ?>
                                                    <button type="submit" name="progress_service" value="<?php echo $req['id']; ?>" class="btn-progress" onclick="return confirm('Start this request?')">
                                                        <i class="fas fa-spinner"></i> Start
                                                    </button>
                                                <?php elseif ($req['status'] == 'in_progress'): ?>
                                                    <button type="submit" name="complete_service" value="<?php echo $req['id']; ?>" class="btn-complete" onclick="return confirm('Complete this request?')">
                                                        <i class="fas fa-check-double"></i> Complete
                                                    </button>
                                                <?php elseif ($req['status'] == 'completed'): ?>
                                                    <span style="color: #28a745;"><i class="fas fa-check-circle"></i> Done</span>
                                                <?php elseif ($req['status'] == 'rejected'): ?>
                                                    <span style="color: #dc3545;"><i class="fas fa-ban"></i> Rejected</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Issue Reports Section (From Citizens & Business) -->
        <div class="section-card">
            <div class="section-title">
                <i class="fas fa-exclamation-triangle"></i>
                <h2>Issue Reports from Citizens & Business</h2>
            </div>
            <div class="table-responsive">
                <?php if (empty($issue_reports)): ?>
                    <div class="no-data">No issue reports found.</div>
                <?php else: ?>
                    <form method="POST">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Reported By</th>
                                    <th>Type</th>
                                    <th>Title</th>
                                    <th>Location</th>
                                    <th>Urgency</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($issue_reports as $issue): ?>
                                    <tr style="<?php echo $issue['urgency'] == 'emergency' ? 'background: #fff3cd;' : ''; ?>">
                                        <td>#<?php echo str_pad($issue['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                        <td>
                                            <?php if ($issue['anonymous']): ?>
                                                <i class="fas fa-user-secret"></i> Anonymous
                                            <?php else: ?>
                                                <i class="fas fa-user"></i> 
                                                <?php echo htmlspecialchars($issue['first_name'] ?? 'Unknown') . ' ' . htmlspecialchars($issue['last_name'] ?? ''); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $issue['issue_type'])); ?></td>
                                        <td><?php echo htmlspecialchars($issue['title']); ?></td>
                                        <td><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($issue['location']); ?></td>
                                        <td>
                                            <span class="urgency-badge urgency-<?php echo $issue['urgency']; ?>">
                                                <?php echo ucfirst($issue['urgency']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($issue['reported_at'])); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $issue['status']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $issue['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <?php if ($issue['status'] == 'pending'): ?>
                                                    <button type="submit" name="progress_issue" value="<?php echo $issue['id']; ?>" class="btn-progress" onclick="return confirm('Mark this issue as in progress?')">
                                                        <i class="fas fa-spinner"></i> Start
                                                    </button>
                                                    <button type="submit" name="reject_issue" value="<?php echo $issue['id']; ?>" class="btn-reject" onclick="return confirm('Reject this issue?')">
                                                        <i class="fas fa-times"></i> Reject
                                                    </button>
                                                <?php elseif ($issue['status'] == 'in_progress'): ?>
                                                    <button type="submit" name="resolve_issue" value="<?php echo $issue['id']; ?>" class="btn-resolve" onclick="return confirm('Mark this issue as resolved?')">
                                                        <i class="fas fa-check-double"></i> Resolve
                                                    </button>
                                                <?php elseif ($issue['status'] == 'resolved'): ?>
                                                    <span style="color: #28a745;"><i class="fas fa-check-circle"></i> Resolved</span>
                                                <?php elseif ($issue['status'] == 'rejected'): ?>
                                                    <span style="color: #dc3545;"><i class="fas fa-ban"></i> Rejected</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; 2024 Smart City Project. All rights reserved.</p>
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