<?php
// about.php - About Us Page with Team Member Images
session_start();
require_once 'config/db.php';

// Fetch about content from database
$about_sections = [];
try {
    $stmt = $pdo->query("SELECT * FROM about_content WHERE is_active = TRUE ORDER BY display_order ASC");
    $about_sections = $stmt->fetchAll();
} catch (PDOException $e) {
    $about_sections = [];
}

// Fetch core values
$core_values = [];
try {
    $stmt = $pdo->query("SELECT * FROM core_values WHERE is_active = TRUE ORDER BY display_order ASC");
    $core_values = $stmt->fetchAll();
} catch (PDOException $e) {
    $core_values = [];
}

// Fetch team members from database
$team_members = [];
try {
    $stmt = $pdo->query("SELECT * FROM team_members WHERE is_active = TRUE ORDER BY display_order ASC");
    $team_members = $stmt->fetchAll();
} catch (PDOException $e) {
    $team_members = [];
}

// Fetch milestones
$milestones = [];
try {
    $stmt = $pdo->query("SELECT * FROM milestones WHERE is_active = TRUE ORDER BY display_order ASC");
    $milestones = $stmt->fetchAll();
} catch (PDOException $e) {
    $milestones = [];
}

// Extract mission and vision
$mission_content = null;
$vision_content = null;
foreach ($about_sections as $section) {
    if ($section['section_name'] == 'mission') $mission_content = $section;
    elseif ($section['section_name'] == 'vision') $vision_content = $section;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Smart City Project</title>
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
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-dark) 100%);
            color: white;
            text-align: center;
            padding: 60px 20px;
        }
        .page-header h1 { font-size: 2.5rem; margin-bottom: 10px; }
        
        .about-section {
            padding: 60px 20px;
            background: var(--gray-light);
        }
        .about-container { max-width: 1280px; margin: 0 auto; }
        
        .mission-vision-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 32px;
            margin-bottom: 60px;
        }
        .mission-card, .vision-card {
            background: var(--white);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            transition: transform 0.3s ease;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        }
        .mission-card:hover, .vision-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(44, 110, 47, 0.15); }
        .mission-card i, .vision-card i { font-size: 48px; color: var(--primary-green); margin-bottom: 20px; }
        .mission-card h2, .vision-card h2 { color: var(--primary-dark); margin-bottom: 16px; font-size: 28px; }
        
        .stats-section {
            background: var(--primary-light);
            padding: 60px 20px;
            border-radius: 30px;
            margin-bottom: 60px;
        }
        .stats-grid {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 32px;
        }
        .stat-item { text-align: center; }
        .stat-item i { font-size: 40px; color: var(--primary-green); margin-bottom: 16px; }
        .stat-number { font-size: 36px; font-weight: 700; color: var(--primary-dark); margin-bottom: 8px; }
        
        .values-section { margin-bottom: 60px; }
        .values-section h2 { text-align: center; color: var(--primary-dark); margin-bottom: 40px; font-size: 32px; }
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
        }
        .value-card {
            background: var(--white);
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        .value-card:hover { transform: translateY(-3px); }
        .value-card i { font-size: 40px; color: var(--primary-green); margin-bottom: 16px; }
        .value-card h3 { color: var(--primary-dark); margin-bottom: 12px; }
        
        /* Team Section with Image Upload Support */
        .team-section { margin-bottom: 60px; }
        .team-section h2 { text-align: center; color: var(--primary-dark); margin-bottom: 40px; font-size: 32px; }
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 40px;
        }
        .team-card {
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        .team-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(44, 110, 47, 0.15); }
        
        .team-image {
            width: 100%;
            height: 280px;
            overflow: hidden;
            position: relative;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-dark));
        }
        .team-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .team-card:hover .team-image img { transform: scale(1.05); }
        
        /* Initial Avatar (when no image) */
        .initial-avatar {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-dark));
            color: white;
            font-size: 80px;
            font-weight: bold;
        }
        .initial-avatar span { font-size: 16px; margin-top: 10px; font-weight: normal; }
        
        .team-social {
            position: absolute;
            bottom: -50px;
            left: 0;
            right: 0;
            background: rgba(44, 110, 47, 0.9);
            padding: 10px;
            display: flex;
            justify-content: center;
            gap: 15px;
            transition: bottom 0.3s ease;
        }
        .team-card:hover .team-social { bottom: 0; }
        .team-social a {
            color: white;
            font-size: 18px;
            transition: transform 0.3s;
        }
        .team-social a:hover { transform: translateY(-3px); color: var(--primary-light); }
        
        .team-info {
            padding: 20px;
        }
        .team-info h3 {
            color: var(--primary-dark);
            font-size: 1.3rem;
            margin-bottom: 5px;
        }
        .team-info p {
            color: var(--primary-green);
            font-weight: 500;
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        .team-bio {
            color: var(--text-muted);
            font-size: 0.85rem;
            line-height: 1.5;
        }
        
        /* Image Upload Instructions Box */
        .image-upload-guide {
            background: var(--primary-light);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 40px;
            border-left: 4px solid var(--primary-green);
        }
        .image-upload-guide h4 {
            color: var(--primary-dark);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .image-upload-guide p {
            color: var(--text-muted);
            font-size: 14px;
            margin-bottom: 10px;
        }
        .image-upload-guide code {
            background: var(--white);
            padding: 8px 12px;
            border-radius: 8px;
            display: inline-block;
            font-family: monospace;
            font-size: 12px;
            color: var(--primary-green);
        }
        
        footer {
            background: var(--primary-dark);
            color: white;
            padding: 48px 20px 24px;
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
            .page-header h1 { font-size: 1.8rem; }
            .mission-vision-grid { grid-template-columns: 1fr; }
            .team-image { height: 220px; }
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
                <li><a href="about.php" class="active">About</a></li>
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
        <h1>About Smart City Initiative</h1>
        <p>Learn about our mission and vision for the future</p>
    </div>

    <section class="about-section">
        <div class="about-container">
            <!-- Mission & Vision Section -->
            <div class="mission-vision-grid">
                <div class="mission-card">
                    <i class="fas <?php echo $mission_content ? htmlspecialchars($mission_content['icon_class']) : 'fa-bullseye'; ?>"></i>
                    <h2><?php echo $mission_content ? htmlspecialchars($mission_content['title']) : 'Our Mission'; ?></h2>
                    <p><?php echo $mission_content ? htmlspecialchars($mission_content['content']) : 'To create sustainable, efficient, and livable urban environments through innovative technology solutions that enhance the quality of life for all citizens.'; ?></p>
                </div>
                <div class="vision-card">
                    <i class="fas <?php echo $vision_content ? htmlspecialchars($vision_content['icon_class']) : 'fa-eye'; ?>"></i>
                    <h2><?php echo $vision_content ? htmlspecialchars($vision_content['title']) : 'Our Vision'; ?></h2>
                    <p><?php echo $vision_content ? htmlspecialchars($vision_content['content']) : 'A future where every city leverages data and technology to provide seamless services, reduce environmental impact, and foster economic growth.'; ?></p>
                </div>
            </div>

            <!-- Stats/Milestones Section -->
            <?php if (!empty($milestones)): ?>
            <div class="stats-section">
                <div class="stats-grid">
                    <?php foreach ($milestones as $milestone): ?>
                    <div class="stat-item">
                        <i class="fas <?php echo htmlspecialchars($milestone['icon_class']); ?>"></i>
                        <div class="stat-number"><?php echo htmlspecialchars($milestone['milestone_value']); ?></div>
                        <div class="stat-label"><?php echo htmlspecialchars($milestone['milestone_name']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Core Values Section -->
            <div class="values-section">
                <h2>Core Values</h2>
                <div class="values-grid">
                    <?php if (!empty($core_values)): ?>
                        <?php foreach ($core_values as $value): ?>
                        <div class="value-card">
                            <i class="fas <?php echo htmlspecialchars($value['icon_class']); ?>"></i>
                            <h3><?php echo htmlspecialchars($value['value_name']); ?></h3>
                            <p><?php echo htmlspecialchars($value['description']); ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="value-card"><i class="fas fa-lightbulb"></i><h3>Innovation</h3><p>Embracing cutting-edge solutions</p></div>
                        <div class="value-card"><i class="fas fa-handshake"></i><h3>Collaboration</h3><p>Working together for better cities</p></div>
                        <div class="value-card"><i class="fas fa-shield-alt"></i><h3>Security</h3><p>Protecting citizen data</p></div>
                        <div class="value-card"><i class="fas fa-globe"></i><h3>Sustainability</h3><p>Eco-friendly development</p></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Team Section - Easy to Edit Images Here -->
            <div class="team-section">
                <h2>Our Leadership Team</h2>
                <div class="team-grid">
                    
                    <!-- Team Member 1: Manoj - Team Head -->
                    <div class="team-card">
                        <div class="team-image">
                            <!-- OPTION 1: Replace 'assets/images/team/manoj.jpg' with your image path -->
                            <!-- OPTION 2: Replace the URL with an online image link -->
                            <img src="assets/images/icons/team/my image.jpg" 
                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'initial-avatar\'>M<span>Team Head</span></div>';"
                                 alt="Manoj">
                            <div class="team-social">
                                <a href="https://www.linkedin.com/in/manoj-polinki-7099aa37b" target="_blank"><i class="fab fa-linkedin-in"></i></a>
                                <a href="#"><i class="fab fa-twitter"></i></a>
                                <a href="mailto:manojpoliniki@gmail.com"><i class="fas fa-envelope"></i></a>
                            </div>
                        </div>
                        <div class="team-info">
                            <h3>Manoj</h3>
                            <p>Team Head / Project Lead</p>
                            <div class="team-bio">Leading the Smart City initiative with expertise in urban planning, project management, and technology integration.</div>
                        </div>
                    </div>

                    <!-- Team Member 2: Mansoor - Team Member -->
                    <div class="team-card">
                        <div class="team-image">
                            <img src="assets/images/icons/team/mansoor image.jpg" 
                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'initial-avatar\'>M<span>IoT Specialist</span></div>';"
                                 alt="Mansoor">
                            <div class="team-social">
                                <a href="https://www.linkedin.com/in/shaik-mansoor-344810403/?lipi=urn%3Ali%3Apage%3Ad_flagship3_profile_view_base_contact_details%3BlxzyIDXzTRm0tOUWmTf1qA%3D%3D" target="_blank"><i class="fab fa-linkedin-in"></i></a>
                                <a href="#"><i class="fab fa-twitter"></i></a>
                                <a href="mailto:shaikmansoor143@gmail.com"><i class="fas fa-envelope"></i></a>
                            </div>
                        </div>
                        <div class="team-info">
                            <h3>Mansoor</h3>
                            <p>Team Member - IoT Specialist</p>
                            <div class="team-bio">Expert in Internet of Things (IoT) and sensor networks for smart city infrastructure.</div>
                        </div>
                    </div>

                    <!-- Team Member 3: Jagadeesh - Team Member -->
                    <div class="team-card">
                        <div class="team-image">
                            <img src="assets/images/icons/team/jashu image.jpg" 
                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'initial-avatar\'>J<span>Developer</span></div>';"
                                 alt="Jagadeesh">
                            <div class="team-social">
                                <a href="https://www.linkedin.com/in/b-j-5aa462403/?lipi=urn%3Ali%3Apage%3Ad_flagship3_profile_view_base_contact_details%3BmkmLe82KSs%2Bwr7FLGjyarg%3D%3D" target="_blank"><i class="fab fa-linkedin-in"></i></a>
                                <a href="#"><i class="fab fa-twitter"></i></a>
                                <a href="mailto:bjagadeeshnaidu72@gmail.com"><i class="fas fa-envelope"></i></a>
                            </div>
                        </div>
                        <div class="team-info">
                            <h3>Jagadeesh</h3>
                            <p>Team Member - Software Developer</p>
                            <div class="team-bio">Full-stack developer specializing in smart city applications and dashboard development.</div>
                        </div>
                    </div>

                    <!-- Team Member 4: Surendra - Team Member -->
                    <div class="team-card">
                        <div class="team-image">
                            <img src="assets/images/icons/team/surendra img.jpg" 
                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'initial-avatar\'>S<span>Data Analyst</span></div>';"
                                 alt="Surendra">
                            <div class="team-social">
                                <a href="https://www.linkedin.com/in/beldona-surendra-b7a746403/?lipi=urn%3Ali%3Apage%3Ad_flagship3_profile_view_base_contact_details%3BEjg5R8MERKWpTwHtTVstzA%3D%3D" target="_blank"><i class="fab fa-linkedin-in"></i></a>
                                <a href="#"><i class="fab fa-twitter"></i></a>
                                <a href="mailto:beldonasurendra@gmail.com"><i class="fas fa-envelope"></i></a>
                            </div>
                        </div>
                        <div class="team-info">
                            <h3>Surendra</h3>
                            <p>Team Member - Data Analyst</p>
                            <div class="team-bio">Data analytics expert focused on traffic patterns and environmental monitoring.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <div class="footer-bottom"><p>&copy; 2024 Smart City Project. All rights reserved.</p></div>
    </footer>

    <script>
        const hamburger = document.getElementById('hamburger');
        const navLinks = document.getElementById('navLinks');
        if (hamburger) {
            hamburger.addEventListener('click', () => { navLinks.classList.toggle('show'); });
        }
        
        // Animate stats on scroll
        const statNumbers = document.querySelectorAll('.stat-number');
        const animateNumbers = () => {
            statNumbers.forEach(stat => {
                const value = stat.innerText;
                const numericValue = parseInt(value.replace(/[^0-9]/g, ''));
                if (!isNaN(numericValue) && !stat.hasAttribute('data-animated')) {
                    let current = 0;
                    const increment = numericValue / 50;
                    const updateNumber = () => {
                        current += increment;
                        if (current < numericValue) {
                            stat.innerText = Math.floor(current) + (value.includes('+') ? '+' : '');
                            requestAnimationFrame(updateNumber);
                        } else {
                            stat.innerText = value;
                            stat.setAttribute('data-animated', 'true');
                        }
                    };
                    updateNumber();
                }
            });
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateNumbers();
                    observer.unobserve(entry.target);
                }
            });
        });
        
        const statsSection = document.querySelector('.stats-section');
        if (statsSection) observer.observe(statsSection);
    </script>
</body>
</html>