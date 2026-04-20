<?php
// contact.php - Contact Us Page with Database Storage
require_once 'config/db.php';

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } elseif (strlen($message) < 10) {
        $error_message = 'Message must be at least 10 characters long.';
    } else {
        try {
            // Get user_id if logged in
            $user_id = $_SESSION['user_id'] ?? null;
            $user_type = $_SESSION['user_type'] ?? 'guest';
            
            // Check if table exists, if not create it
            $table_check = $pdo->query("SHOW TABLES LIKE 'contact_messages'");
            if ($table_check->rowCount() == 0) {
                // Create table
                $pdo->exec("
                    CREATE TABLE contact_messages (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        name VARCHAR(100) NOT NULL,
                        email VARCHAR(100) NOT NULL,
                        subject VARCHAR(200) NOT NULL,
                        message TEXT NOT NULL,
                        user_id INT NULL,
                        user_type VARCHAR(50) DEFAULT 'guest',
                        status ENUM('pending', 'read', 'replied') DEFAULT 'pending',
                        admin_notes TEXT,
                        admin_reply TEXT,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        replied_at TIMESTAMP NULL
                    )
                ");
            }
            
            // Insert contact message into database
            $stmt = $pdo->prepare("
                INSERT INTO contact_messages (name, email, subject, message, user_id, user_type, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            
            if ($stmt->execute([$name, $email, $subject, $message, $user_id, $user_type])) {
                $success_message = 'Thank you for contacting us! Your message has been sent to the government team for review.';
                $_POST = [];
            } else {
                $error_message = 'Failed to send message. Please try again.';
            }
        } catch (PDOException $e) {
            $error_message = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | Smart City Project</title>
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
        .btn-login {
            background: var(--primary-green);
            color: white !important;
            padding: 8px 24px;
            border-radius: 25px;
        }
        .btn-logout {
            background: #dc3545;
            color: white !important;
            padding: 8px 24px;
            border-radius: 25px;
        }
        .user-welcome {
            background: var(--primary-light);
            padding: 6px 16px;
            border-radius: 25px;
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
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-dark) 100%);
            color: white;
            text-align: center;
            padding: 60px 20px;
        }
        .page-header h1 { font-size: 2.5rem; margin-bottom: 10px; }
        
        .contact-section {
            padding: 60px 20px;
            max-width: 1280px;
            margin: 0 auto;
        }
        .contact-container {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 3rem;
        }
        .contact-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 1.8rem;
        }
        .info-card {
            background: var(--white);
            padding: 1.8rem;
            border-radius: 28px;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
        }
        .info-card:hover { transform: translateY(-8px); }
        .info-card i { font-size: 2.5rem; color: var(--primary-green); margin-bottom: 1rem; }
        .info-card h3 { color: var(--primary-dark); margin-bottom: 0.8rem; }
        
        .contact-form-container {
            background: var(--white);
            border-radius: 32px;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
        }
        .contact-form-container h2 { color: var(--primary-dark); margin-bottom: 1.8rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; font-weight: 500; margin-bottom: 0.5rem; }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 0.9rem 1.2rem;
            border: 2px solid #e0ebe0;
            border-radius: 20px;
            font-family: 'Poppins', sans-serif;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-green);
        }
        .btn-submit {
            background: var(--primary-green);
            color: white;
            border: none;
            padding: 0.9rem 2rem;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }
        .btn-submit:hover { background: var(--primary-dark); transform: translateY(-2px); }
        
        .alert {
            padding: 1rem;
            margin: 1rem auto;
            border-radius: 16px;
            max-width: 1280px;
        }
        .alert-success { background: #dcfce7; color: #16a34a; border-left: 4px solid #16a34a; }
        .alert-error { background: #fee2e2; color: #dc2626; border-left: 4px solid #dc2626; }
        
        footer {
            background: var(--primary-dark);
            color: white;
            padding: 48px 20px 24px;
            margin-top: 60px;
        }
        .footer-bottom { text-align: center; padding-top: 24px; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        
        @media (max-width: 950px) {
            .contact-container { grid-template-columns: 1fr; }
        }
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
                <li><a href="services.php">Services</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['user_type'] == 'citizen'): ?>
                        <li><a href="dashboard-citizen.php">Dashboard</a></li>
                    <?php elseif ($_SESSION['user_type'] == 'business'): ?>
                        <li><a href="dashboard-business.php">Dashboard</a></li>
                    <?php elseif ($_SESSION['user_type'] == 'government'): ?>
                        <li><a href="dashboard-government.php">Dashboard</a></li>
                    <?php endif; ?>
                <?php endif; ?>
                <li><a href="contact.php" class="active">Contact</a></li>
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
        <h1>Contact Us</h1>
        <p>Get in touch with our team — innovation starts with conversation</p>
    </div>

    <?php if ($success_message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <section class="contact-section">
        <div class="contact-container">
            <div class="contact-info">
                <div class="info-card"><i class="fas fa-map-marker-alt"></i><h3>Visit Us</h3><p>123 Smart City Boulevard<br>Tech District, SC 12345</p></div>
                <div class="info-card"><i class="fas fa-phone"></i><h3>Call Us</h3><p>7569712774<br>9347836928</p></div>
                <div class="info-card"><i class="fas fa-envelope"></i><h3>Email Us</h3><p>info@smartcity.com<br>support@smartcity.com</p></div>
                <div class="info-card"><i class="fas fa-clock"></i><h3>Hours</h3><p>Monday - Friday: 9 AM - 6 PM<br>Saturday: 10 AM - 4 PM</p></div>
            </div>

            <div class="contact-form-container">
                <h2>Send us a Message</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" name="subject" required value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Message</label>
                        <textarea name="message" rows="5" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" name="submit_contact" class="btn-submit">Send Message <i class="fas fa-paper-plane"></i></button>
                </form>
            </div>
        </div>
    </section>

    <footer>
        <div class="footer-bottom">
            <p>&copy; 2024 Smart City Project. All rights reserved.</p>
        </div>
    </footer>

    <script>
        const hamburger = document.getElementById('hamburger');
        const navLinks = document.getElementById('navLinks');
        if (hamburger) {
            hamburger.addEventListener('click', () => { navLinks.classList.toggle('show'); });
        }
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>