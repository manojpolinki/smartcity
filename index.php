<?php
// index.php - Home Page with Guaranteed Working Images
require_once 'config/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart City | Home</title>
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
        body { font-family: 'Poppins', sans-serif; background: var(--white); color: var(--text-dark); }
        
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
        
        .hero {
            position: relative;
            background-image: url('https://images.unsplash.com/photo-1449824913935-59a10b8d2000?w=1600');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            padding: 120px 20px 100px;
            text-align: center;
            color: white;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.55);
            z-index: 1;
        }
        
        .hero-content, .hero-stats {
            position: relative;
            z-index: 2;
        }
        
        .hero-content {
            max-width: 800px;
            margin: 0 auto 50px;
        }
        .hero-content h1 { 
            font-size: 3.2rem; 
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        .hero-content p { 
            font-size: 1.2rem; 
            margin-bottom: 30px; 
            opacity: 0.95;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        .hero-buttons { display: flex; gap: 20px; justify-content: center; flex-wrap: wrap; }
        .btn {
            padding: 14px 35px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }
        .btn-primary { background: var(--primary-green); color: white; border: 2px solid var(--primary-green); }
        .btn-primary:hover { background: transparent; color: white; transform: translateY(-3px); border-color: white; }
        .btn-secondary { background: transparent; color: white; border: 2px solid white; }
        .btn-secondary:hover { background: white; color: var(--primary-green); transform: translateY(-3px); }
        
        .hero-stats {
            display: flex;
            justify-content: center;
            gap: 40px;
            flex-wrap: wrap;
            max-width: 1000px;
            margin: 0 auto;
        }
        .stat-card {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            padding: 25px 35px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s ease;
            border: 1px solid rgba(255,255,255,0.2);
        }
        .stat-card:hover { transform: translateY(-5px); background: rgba(255,255,255,0.25); }
        .stat-card i { font-size: 48px; color: white; }
        .stat-info h3 { font-size: 32px; font-weight: 700; margin-bottom: 5px; }
        .stat-info p { font-size: 14px; opacity: 0.9; }
        
        .features {
            padding: 80px 20px;
            background: var(--gray-light);
        }
        .features h2 { text-align: center; font-size: 2.5rem; color: var(--primary-dark); margin-bottom: 15px; }
        .features-subtitle { text-align: center; color: var(--text-muted); margin-bottom: 50px; font-size: 1.1rem; }
        
        .features-grid {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 30px;
        }
        
        .image-card {
            position: relative;
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            cursor: pointer;
        }
        .image-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(44, 110, 47, 0.2); }
        
        .image-container {
            position: relative;
            height: 230px;
            overflow: hidden;
        }
        .image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .image-card:hover .image-container img { transform: scale(1.1); }
        
        .image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(44, 110, 47, 0.85);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .image-card:hover .image-overlay { opacity: 1; }
        .overlay-text {
            color: white;
            text-align: center;
            transform: translateY(20px);
            transition: transform 0.3s ease;
        }
        .image-card:hover .overlay-text { transform: translateY(0); }
        .overlay-text i { font-size: 48px; margin-bottom: 10px; }
        .overlay-text h4 { font-size: 1.2rem; margin-bottom: 5px; }
        .overlay-text p { font-size: 0.8rem; }
        
        .feature-content {
            padding: 25px;
            text-align: center;
        }
        .feature-content i { font-size: 48px; color: var(--primary-green); margin-bottom: 15px; }
        .feature-content h3 { font-size: 1.4rem; color: var(--primary-dark); margin-bottom: 10px; }
        .feature-content p { color: var(--text-muted); line-height: 1.5; }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.95);
            cursor: pointer;
        }
        .modal-content {
            position: relative;
            margin: auto;
            padding: 20px;
            width: 80%;
            max-width: 900px;
            top: 50%;
            transform: translateY(-50%);
        }
        .modal-content img {
            width: 100%;
            border-radius: 10px;
        }
        .close-modal {
            position: absolute;
            top: 20px;
            right: 35px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }
        .close-modal:hover { color: #ccc; }
        .caption {
            margin-top: 10px;
            text-align: center;
            color: white;
            font-size: 18px;
        }
        
        .about-preview {
            padding: 80px 20px;
            background: var(--white);
        }
        .about-container {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: center;
        }
        .about-image {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            cursor: pointer;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .about-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .about-image:hover img { transform: scale(1.05); }
        .about-image .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(44, 110, 47, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .about-image:hover .overlay { opacity: 1; }
        .about-image .overlay i { font-size: 60px; color: white; }
        
        .about-content h2 { font-size: 2.2rem; color: var(--primary-dark); margin-bottom: 20px; }
        .about-content p { color: var(--text-muted); line-height: 1.6; margin-bottom: 20px; }
        
        .stats-preview {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-green) 100%);
            padding: 80px 20px;
            color: white;
        }
        .stats-grid-preview {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
            text-align: center;
        }
        .stat-item i { font-size: 50px; margin-bottom: 15px; opacity: 0.9; }
        .stat-number { font-size: 42px; font-weight: 700; margin-bottom: 10px; }
        .stat-label { font-size: 14px; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px; }
        
        .cta-section {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--white) 100%);
            padding: 70px 20px;
            text-align: center;
        }
        .cta-section h2 { font-size: 2.2rem; color: var(--primary-dark); margin-bottom: 20px; }
        .cta-section p { max-width: 600px; margin: 0 auto 30px; color: var(--text-muted); }
        
        footer {
            background: var(--primary-dark);
            color: white;
            padding: 48px 20px 24px;
        }
        .footer-content {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
        }
        .footer-section h4 { margin-bottom: 16px; }
        .footer-section p { color: #c8e6c9; line-height: 1.6; }
        .footer-section ul { list-style: none; }
        .footer-section ul li { margin-bottom: 10px; }
        .footer-section a { color: #c8e6c9; text-decoration: none; transition: color 0.3s; }
        .footer-section a:hover { color: white; }
        .social-icons { display: flex; gap: 16px; }
        .social-icons i { font-size: 24px; cursor: pointer; transition: transform 0.3s; }
        .social-icons i:hover { transform: translateY(-3px); color: #c8e6c9; }
        .footer-bottom { text-align: center; padding-top: 24px; margin-top: 32px; border-top: 1px solid rgba(255,255,255,0.1); }
        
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
            .hero-content h1 { font-size: 2rem; }
            .about-container { grid-template-columns: 1fr; }
            .stats-grid-preview { grid-template-columns: repeat(2, 1fr); }
            .modal-content { width: 95%; }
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
                <li><a href="index.php" class="active">Home</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="about.php">About</a></li>
                    <li><a href="services.php">Services</a></li>
                    <?php if ($_SESSION['user_type'] == 'citizen'): ?>
                        <li><a href="dashboard-citizen.php">Dashboard</a></li>
                    <?php elseif ($_SESSION['user_type'] == 'business'): ?>
                        <li><a href="dashboard-business.php">Dashboard</a></li>
                    <?php elseif ($_SESSION['user_type'] == 'government'): ?>
                        <li><a href="dashboard-government.php">Dashboard</a></li>
                    <?php endif; ?>
                    <li><a href="contact.php">Contact</a></li>
                    <li><span class="user-welcome"><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?></span></li>
                    <li><a href="logout.php" class="btn-logout">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn-login">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <section class="hero">
        <div class="hero-content">
            <h1>Welcome to the Future of Urban Living</h1>
            <p>Experience how technology transforms cities into smarter, more efficient, and sustainable spaces for everyone.</p>
            <div class="hero-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard-citizen.php" class="btn btn-primary">Go to Dashboard</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">Login to Access Dashboard</a>
                    <a href="signup.php" class="btn btn-secondary">Create Account</a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="hero-stats">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <div class="stat-info"><h3>500K+</h3><p>Citizens Connected</p></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-microchip"></i>
                <div class="stat-info"><h3>1000+</h3><p>IoT Sensors</p></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-leaf"></i>
                <div class="stat-info"><h3>40%</h3><p>Carbon Reduction</p></div>
            </div>
        </div>
    </section>

    <section class="features">
        <h2>Smart City Features</h2>
        <p class="features-subtitle">Hover on any image to see details, click to enlarge</p>
        <div class="features-grid">
            
            <!-- 1. Smart Traffic Management -->
            <div class="image-card" onclick="openModal('https://images.unsplash.com/photo-1485463611174-f302f6a5c1c9?w=800', 'Smart Traffic Management System')">
                <div class="image-container">
                    <img src="https://images.unsplash.com/photo-1485463611174-f302f6a5c1c9?w=400" alt="Smart Traffic Light">
                    <div class="image-overlay">
                        <div class="overlay-text"><i class="fas fa-search-plus"></i><h4>Smart Traffic Light</h4><p>AI-controlled system</p></div>
                    </div>
                </div>
                <div class="feature-content">
                    <i class="fas fa-traffic-light"></i>
                    <h3>Smart Traffic Management</h3>
                    <p>AI-powered traffic lights reduce congestion by 30% and improve commute times across the city.</p>
                </div>
            </div>

            <!-- 2. EV Charging Network -->
            <div class="image-card" onclick="openModal('https://images.unsplash.com/photo-1593941707882-0d1f2f6b2f6e?w=800', 'EV Charging Station Network')">
                <div class="image-container">
                    <img src="https://images.unsplash.com/photo-1593941707882-0d1f2f6b2f6e?w=400" alt="EV Charging Station">
                    <div class="image-overlay">
                        <div class="overlay-text"><i class="fas fa-search-plus"></i><h4>EV Charging</h4><p>Fast charging points</p></div>
                    </div>
                </div>
                <div class="feature-content">
                    <i class="fas fa-charging-station"></i>
                    <h3>EV Charging Network</h3>
                    <p>500+ fast-charging stations across the city for convenient electric vehicle access.</p>
                </div>
            </div>

            <!-- 3. Smart Waste Management -->
            <div class="image-card" onclick="openModal('https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=800', 'Smart Waste Management System')">
                <div class="image-container">
                    <img src="https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=400" alt="Smart Waste Bin">
                    <div class="image-overlay">
                        <div class="overlay-text"><i class="fas fa-search-plus"></i><h4>Smart Bin</h4><p>IoT-enabled waste management</p></div>
                    </div>
                </div>
                <div class="feature-content">
                    <i class="fas fa-trash-alt"></i>
                    <h3>Smart Waste Management</h3>
                    <p>Sensor-based smart bins with real-time fill-level monitoring optimize collection routes.</p>
                </div>
            </div>

            <!-- 4. Free Public Wi-Fi -->
            <div class="image-card" onclick="openModal('https://images.unsplash.com/photo-1558002038-1055907df827?w=800', 'Free Public Wi-Fi Network')">
                <div class="image-container">
                    <img src="https://images.unsplash.com/photo-1558002038-1055907df827?w=400" alt="Public WiFi">
                    <div class="image-overlay">
                        <div class="overlay-text"><i class="fas fa-search-plus"></i><h4>Public WiFi</h4><p>City-wide connectivity</p></div>
                    </div>
                </div>
                <div class="feature-content">
                    <i class="fas fa-wifi"></i>
                    <h3>Free Public Wi-Fi</h3>
                    <p>High-speed internet connectivity available in all public parks, squares, and transportation hubs.</p>
                </div>
            </div>

            <!-- 5. Smart Street Lighting -->
            <div class="image-card" onclick="openModal('https://images.unsplash.com/photo-1574743931729-5f6b9b0b6e6f?w=800', 'Smart Street Lighting System')">
                <div class="image-container">
                    <img src="https://images.unsplash.com/photo-1574743931729-5f6b9b0b6e6f?w=400" alt="Smart Streetlight">
                    <div class="image-overlay">
                        <div class="overlay-text"><i class="fas fa-search-plus"></i><h4>Smart Light</h4><p>Motion-sensor lighting</p></div>
                    </div>
                </div>
                <div class="feature-content">
                    <i class="fas fa-lightbulb"></i>
                    <h3>Smart Street Lighting</h3>
                    <p>Energy-efficient LED lights with motion sensors reduce energy consumption by 50%.</p>
                </div>
            </div>

            <!-- 6. Public Safety System -->
            <div class="image-card" onclick="openModal('https://images.unsplash.com/photo-1557597774-3b6f6d8e6b5c?w=800', 'Public Safety Surveillance System')">
                <div class="image-container">
                    <img src="https://images.unsplash.com/photo-1557597774-3b6f6d8e6b5c?w=400" alt="Security Camera">
                    <div class="image-overlay">
                        <div class="overlay-text"><i class="fas fa-search-plus"></i><h4>Safety Camera</h4><p>24/7 surveillance</p></div>
                    </div>
                </div>
                <div class="feature-content">
                    <i class="fas fa-shield-alt"></i>
                    <h3>Public Safety System</h3>
                    <p>AI-powered surveillance cameras and automated emergency response for faster incident resolution.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="about-preview">
        <div class="about-container">
            <div class="about-image" onclick="openModal('https://images.unsplash.com/photo-1449824913935-59a10b8d2000?w=800', 'Smart City Skyline')">
                <img src="https://images.unsplash.com/photo-1449824913935-59a10b8d2000?w=600" alt="Smart City">
                <div class="overlay"><i class="fas fa-search-plus"></i></div>
            </div>
            <div class="about-content">
                <h2>About Smart City Initiative</h2>
                <p>We are committed to building sustainable, efficient, and livable urban environments through innovative technology solutions that enhance the quality of life for all citizens.</p>
                <p>Our integrated platform connects millions of devices, analyzes real-time data, and provides actionable insights for city administrators, businesses, and residents.</p>
                <a href="about.php" class="btn btn-primary" style="background: var(--primary-green); color: white; border: none; display: inline-block; padding: 12px 30px; border-radius: 30px;">Learn More</a>
            </div>
        </div>
    </section>

    <section class="stats-preview">
        <div class="stats-grid-preview">
            <div class="stat-item"><i class="fas fa-city"></i><div class="stat-number">15+</div><div class="stat-label">Cities Deployed</div></div>
            <div class="stat-item"><i class="fas fa-users"></i><div class="stat-number">2M+</div><div class="stat-label">Citizens Impacted</div></div>
            <div class="stat-item"><i class="fas fa-microchip"></i><div class="stat-number">50K+</div><div class="stat-label">IoT Sensors</div></div>
            <div class="stat-item"><i class="fas fa-leaf"></i><div class="stat-number">35%</div><div class="stat-label">Carbon Reduction</div></div>
        </div>
    </section>

    <?php if (!isset($_SESSION['user_id'])): ?>
    <section class="cta-section">
        <h2>Join the Smart City Revolution</h2>
        <p>Create your account today and experience the future of urban living.</p>
        <a href="signup.php" class="btn btn-primary" style="background: var(--primary-green); color: white; border: none;">Get Started Now</a>
    </section>
    <?php endif; ?>

    <div id="imageModal" class="modal" onclick="closeModal()">
        <span class="close-modal">&times;</span>
        <div class="modal-content">
            <img id="modalImage" src="" alt="">
            <div id="modalCaption" class="caption"></div>
        </div>
    </div>

    <footer>
        <div class="footer-content">
            <div class="footer-section"><h4>SmartCity Initiative</h4><p>Building sustainable urban futures.</p></div>
            <div class="footer-section"><h4>Quick Links</h4><ul><li><a href="about.php">About Us</a></li><li><a href="services.php">Services</a></li><li><a href="contact.php">Contact</a></li></ul></div>
            <div class="footer-section"><h4>Connect</h4><div class="social-icons"><i class="fab fa-facebook"></i><i class="fab fa-twitter"></i><i class="fab fa-linkedin"></i></div></div>
        </div>
        <div class="footer-bottom"><p>&copy; 2024 Smart City Project. All rights reserved.</p></div>
    </footer>

    <script>
        const hamburger = document.getElementById('hamburger');
        const navLinks = document.getElementById('navLinks');
        if (hamburger) {
            hamburger.addEventListener('click', () => { navLinks.classList.toggle('show'); });
        }
        
        const modal = document.getElementById('imageModal');
        const modalImage = document.getElementById('modalImage');
        const modalCaption = document.getElementById('modalCaption');
        
        function openModal(imageSrc, caption) {
            modal.style.display = "block";
            modalImage.src = imageSrc;
            modalCaption.innerHTML = caption;
        }
        
        function closeModal() {
            modal.style.display = "none";
        }
        
        document.addEventListener('keydown', function(event) {
            if (event.key === "Escape" && modal.style.display === "block") { closeModal(); }
        });
    </script>
</body>
</html>