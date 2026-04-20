<?php
// signup.php - Signup Page
require_once 'config/db.php';
// Session is already started in db.php

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['firstName'] ?? '');
    $lastName = trim($_POST['lastName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $userType = $_POST['userType'] ?? 'citizen';
    
    if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email already registered.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, user_type) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$firstName, $lastName, $email, $hashedPassword, $userType])) {
                $success = 'Account created successfully! You can now login.';
                $_POST = [];
            } else {
                $error = 'Registration failed.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | Smart City Project</title>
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
            max-width: 550px;
            width: 100%;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
        }
        .auth-header { text-align: center; margin-bottom: 32px; }
        .auth-header i { font-size: 48px; color: var(--primary-green); margin-bottom: 16px; }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e8e0;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
        }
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
        .error-message, .success-message {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .error-message { background: #fee2e2; color: #dc2626; }
        .success-message { background: #dcfce7; color: #16a34a; }
        .auth-footer { text-align: center; margin-top: 24px; padding-top: 24px; border-top: 1px solid #e0e8e0; }
        .auth-footer a { color: var(--primary-green); text-decoration: none; font-weight: 600; }
        footer {
            background: var(--primary-dark);
            color: white;
            padding: 48px 20px 24px;
            margin-top: 60px;
        }
        .footer-bottom { text-align: center; padding-top: 24px; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; }
            .auth-card { padding: 32px 24px; }
        }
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
            <div class="auth-header"><i class="fas fa-city"></i><h2>Create Account</h2><p>Join the smart city community</p></div>
            <?php if ($error): ?><div class="error-message"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="success-message"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group"><label>First Name</label><input type="text" name="firstName" required value="<?php echo htmlspecialchars($_POST['firstName'] ?? ''); ?>"></div>
                    <div class="form-group"><label>Last Name</label><input type="text" name="lastName" required value="<?php echo htmlspecialchars($_POST['lastName'] ?? ''); ?>"></div>
                </div>
                <div class="form-group"><label>Email</label><input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"></div>
                <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
                <div class="form-group"><label>Confirm Password</label><input type="password" name="confirmPassword" required></div>
                <div class="form-group"><label>Account Type</label>
                    <select name="userType">
                        <option value="citizen">Citizen</option>
                        <option value="business">Business Owner</option>
                        <option value="government">Government Official</option>
                    </select>
                </div>
                <button type="submit" class="btn-auth">Sign Up</button>
            </form>
            <div class="auth-footer"><p>Already have an account? <a href="login.php">Login</a></p></div>
        </div>
    </div>

    <footer><div class="footer-bottom"><p>&copy; 2024 Smart City Project. All rights reserved.</p></div></footer>
</body>
</html>