<?php
// login.php - Login Page with Proper Session Handling
require_once 'config/db.php';

$error = '';

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_type'] == 'citizen') {
        header('Location: dashboard-citizen.php');
    } elseif ($_SESSION['user_type'] == 'business') {
        header('Location: dashboard-business.php');
    } elseif ($_SESSION['user_type'] == 'government') {
        header('Location: dashboard-government.php');
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Clear any existing session data
            $_SESSION = array();
            
            // Set new session data
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['login_time'] = time();
            
            // Redirect based on user type
            if ($user['user_type'] == 'citizen') {
                header('Location: dashboard-citizen.php');
            } elseif ($user['user_type'] == 'business') {
                header('Location: dashboard-business.php');
            } elseif ($user['user_type'] == 'government') {
                header('Location: dashboard-government.php');
            } else {
                header('Location: dashboard-citizen.php');
            }
            exit();
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Smart City Project</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-green: #2c6e2f;
            --primary-dark: #1e4a22;
            --primary-light: #e9f5e9;
            --white: #ffffff;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--white) 100%);
            min-height: 100vh;
        }
        .navbar {
            background: var(--white);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
            padding: 16px 32px;
        }
        .nav-container {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-green);
        }
        .nav-links {
            display: flex;
            gap: 32px;
            list-style: none;
        }
        .nav-links a {
            text-decoration: none;
            color: #1a2e1f;
            font-weight: 500;
        }
        .btn-login {
            background: var(--primary-green);
            color: white !important;
            padding: 8px 24px;
            border-radius: 25px;
        }
        .auth-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: calc(100vh - 200px);
            padding: 40px 20px;
        }
        .auth-card {
            background: var(--white);
            border-radius: 24px;
            padding: 40px;
            max-width: 480px;
            width: 100%;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
        }
        .auth-header { text-align: center; margin-bottom: 32px; }
        .auth-header i { font-size: 48px; color: var(--primary-green); margin-bottom: 16px; }
        .auth-header h2 { color: var(--primary-dark); font-size: 28px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
        }
        .form-group input:focus { outline: none; border-color: var(--primary-green); }
        .btn-auth {
            width: 100%;
            padding: 14px;
            background: var(--primary-green);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-auth:hover { background: var(--primary-dark); }
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .auth-footer { text-align: center; margin-top: 24px; padding-top: 24px; border-top: 1px solid #e0e8e0; }
        .auth-footer a { color: var(--primary-green); text-decoration: none; font-weight: 600; }
        footer {
            background: var(--primary-dark);
            color: white;
            padding: 48px 20px 24px;
            margin-top: 60px;
        }
        .footer-bottom { text-align: center; padding-top: 24px; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        @media (max-width: 768px) { .auth-card { padding: 32px 24px; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo"><i class="fas fa-city"></i><span>SmartCity</span></div>
            <ul class="nav-links"><li><a href="index.php">Home</a></li><li><a href="login.php" class="btn-login">Login</a></li></ul>
        </div>
    </nav>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header"><i class="fas fa-city"></i><h2>Welcome Back</h2><p>Login to access your dashboard</p></div>
            <?php if ($error): ?><div class="error-message"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
                <button type="submit" class="btn-auth">Login</button>
            </form>
            <div class="auth-footer"><p>Don't have an account? <a href="signup.php">Sign up</a></p></div>
        </div>
    </div>

    <footer><div class="footer-bottom"><p>&copy; 2024 Smart City Project. All rights reserved.</p></div></footer>
</body>
</html>