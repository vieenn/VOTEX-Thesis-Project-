<?php
session_start();

// Database connection
include '../database.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if ADMIN is logged in
if (!isset($_SESSION['admin_username'])) {
    header('Location: ../index.php');
    exit;
}

// Get admin information using username from session
$admin_username = $_SESSION['admin_username'];
$admin_query = "SELECT * FROM admin WHERE username = ?";
$stmt = $conn->prepare($admin_query);
$stmt->bind_param("s", $admin_username);
$stmt->execute();
$admin_result = $stmt->get_result();

if ($admin_result->num_rows === 0) {
    // If admin not found, log them out
    session_destroy();
    header('Location: ../index.php');
    exit;
}

$admin = $admin_result->fetch_assoc();
$admin_id = $admin['id'];
$admin_name = $admin['username'];

// Store admin_id in session for future use
$_SESSION['admin_id'] = $admin_id;

// Get statistics for the about page
$stats_query = "SELECT 
                (SELECT COUNT(*) FROM votes) as total_votes,
                (SELECT COUNT(DISTINCT id) FROM student) as total_voters,
                (SELECT COUNT(*) FROM candidates) as total_candidates,
                (SELECT COUNT(*) FROM elections) as total_elections";
$stats_result = $conn->query($stats_query);
$stats = $stats_result ? $stats_result->fetch_assoc() : null;

// Get team members (static data for now)
$team_members = [
    ['name' => 'John Doe', 'role' => 'Lead Developer', 'description' => 'Responsible for system architecture'],
    ['name' => 'Jane Smith', 'role' => 'UI/UX Designer', 'description' => 'Creates beautiful and intuitive interfaces'],
    ['name' => 'Mike Johnson', 'role' => 'Database Admin', 'description' => 'Manages data integrity and security'],
    ['name' => 'Sarah Wilson', 'role' => 'Project Manager', 'description' => 'Oversees project development']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About - VOTEX</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<style>
    /* CSS Variables */
    :root {
      --primary: #3f51b5;
      --primary-dark: #303f9f;
      --primary-light: #c5cae9;
      --secondary: #ff9800;
      --secondary-dark: #f57c00;
      --success: #4caf50;
      --danger: #f44336;
      --warning: #ffc107;
      --info: #2196f3;
      --light: #f5f7ff;
      --dark: #1a237e;
      --gray: #9e9e9e;
      --gray-light: #e0e0e0;
      --white: #ffffff;
      --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      --shadow-hover: 0 8px 24px rgba(0, 0, 0, 0.15);
      --radius: 12px;
      --transition: all 0.3s ease;
    }
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}
    
    body {
      display: flex;
      background: linear-gradient(135deg, #f5f7ff 0%, #e8eaf6 100%);
      min-height: 100vh;
    }
    
    /* EXACT SIDEBAR STYLES */
   aside {
  background: linear-gradient(180deg, #1a237e 0%, #283593 100%);
  color: white;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  font-size: small;
  padding: 20px 0;
  position: sticky;
  top: 0;
  height: 101vh;
  overflow-y: auto;
  width: 270px;
  box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
}

aside > div {
  padding: 0 30px;
}

    
    aside a {
      display: block;
      color: white;
      text-decoration: none;
      padding: 12px 15px;
      margin: 5px 0;
      border-radius: 8px;
      transition: all 0.3s;
      position: relative;
      overflow: hidden;
    }
    
    aside a:hover, aside a.active {
      background: rgba(255, 255, 255, 0.15);
      transform: translateX(5px);
    }
    
    aside a::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      height: 100%;
      width: 3px;
      background: #ffc107;
      transform: scaleY(0);
      transition: transform 0.3s;
    }
    
    aside a.active::before {
      transform: scaleY(1);
    }
    
    aside a i {
      margin-right: 10px;
      width: 20px;
      text-align: center;
    }

    /* Main Content Styles */
    main {
      flex: 1;
      padding: 40px;
      overflow-y: auto;
    }

    /* Page Header */
    .page-header {
      text-align: center;
      margin-bottom: 3rem;
      padding: 2rem 0;
    }

    .page-header h1 {
      color: var(--dark);
      font-size: 3rem;
      font-weight: 700;
      margin-bottom: 1rem;
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .page-subtitle {
      color: var(--gray);
      font-size: 1.3rem;
      font-weight: 400;
    }

    /* About Sections */
    .about-container {
      max-width: 1200px;
      margin: 0 auto;
    }

    .about-section {
      background: var(--white);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      padding: 3rem;
      margin-bottom: 2rem;
      border: 1px solid var(--gray-light);
      transition: var(--transition);
    }

    .about-section:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow-hover);
    }

    .section-header {
      display: flex;
      align-items: center;
      gap: 15px;
      margin-bottom: 2rem;
      padding-bottom: 1rem;
      border-bottom: 3px solid var(--primary-light);
    }

    .section-icon {
      width: 60px;
      height: 60px;
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 1.5rem;
    }

    .section-title {
      color: var(--dark);
      font-size: 2rem;
      font-weight: 700;
    }

    .section-content {
      color: var(--gray);
      line-height: 1.8;
      font-size: 1.1rem;
    }

    /* Vision & Mission Image Sections */
    .vision-section, .mission-section {
      text-align: center;
      padding: 2rem;
      background: var(--white);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      margin-bottom: 2rem;
    }

    .vision-image, .mission-image {
      max-width: 100%;
      height: auto;
      border-radius: var(--radius);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    /* Features Grid */
    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 2rem;
      margin-top: 2rem;
    }

    .feature-card {
      background: var(--light);
      padding: 2rem;
      border-radius: var(--radius);
      border-left: 4px solid var(--primary);
      transition: var(--transition);
    }

    .feature-card:hover {
      transform: translateX(10px);
      background: var(--white);
      box-shadow: var(--shadow);
    }

    .feature-icon {
      font-size: 2.5rem;
      color: var(--primary);
      margin-bottom: 1rem;
    }

    .feature-title {
      color: var(--dark);
      font-size: 1.3rem;
      font-weight: 600;
      margin-bottom: 1rem;
    }

    .feature-description {
      color: var(--gray);
      line-height: 1.6;
    }

    /* Team Section */
    .team-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 2rem;
      margin-top: 2rem;
    }

    .team-member {
      text-align: center;
      padding: 2rem;
      background: var(--light);
      border-radius: var(--radius);
      transition: var(--transition);
    }

    .team-member:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow);
    }

    .member-photo {
      width: 120px;
      height: 120px;
      border-radius: 50%;
      margin: 0 auto 1rem;
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 2rem;
      font-weight: bold;
    }

    .member-name {
      color: var(--dark);
      font-size: 1.3rem;
      font-weight: 600;
      margin-bottom: 0.5rem;
    }

    .member-role {
      color: var(--primary);
      font-weight: 500;
      margin-bottom: 1rem;
    }

    .member-description {
      color: var(--gray);
      line-height: 1.6;
    }

    /* Stats Section */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 2rem;
      margin-top: 2rem;
    }

    .stat-card {
      text-align: center;
      padding: 2rem;
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      border-radius: var(--radius);
      color: white;
      transition: var(--transition);
    }

    .stat-card:hover {
      transform: scale(1.05);
    }

    .stat-number {
      font-size: 3rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }

    .stat-label {
      font-size: 1.1rem;
      opacity: 0.9;
    }

    /* Contact Info */
    .contact-info {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 2rem;
      margin-top: 2rem;
    }

    .contact-item {
      display: flex;
      align-items: center;
      gap: 1rem;
      padding: 1rem;
      background: var(--light);
      border-radius: var(--radius);
      transition: var(--transition);
    }

    .contact-item:hover {
      background: var(--white);
      transform: translateX(5px);
    }

    .contact-icon {
      width: 50px;
      height: 50px;
      background: var(--primary);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 1.2rem;
    }

    .contact-details h4 {
      color: var(--dark);
      margin-bottom: 0.5rem;
    }

    .contact-details p {
      color: var(--gray);
    }

    /* Student Welcome Section */
    .student-welcome {
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      color: white;
      padding: 2rem;
      border-radius: var(--radius);
      margin-bottom: 2rem;
      text-align: center;
    }

    .student-welcome h2 {
      font-size: 1.8rem;
      margin-bottom: 0.5rem;
    }

    .student-welcome p {
      opacity: 0.9;
      font-size: 1.1rem;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      body {
        flex-direction: column;
      }
      
      aside {
        width: 100%;
        height: auto;
        position: relative;
      }
      
      main {
        padding: 20px;
      }
      
      .page-header h1 {
        font-size: 2rem;
      }
      
      .about-section {
        padding: 1.5rem;
      }
      
      .section-header {
        flex-direction: column;
        text-align: center;
      }
      
      .features-grid,
      .team-grid,
      .stats-grid,
      .contact-info {
        grid-template-columns: 1fr;
      }
    }

    /* HAMBURGER MENU */
    .hamburger {
      display: none;
      position: sticky;
      top: 0px;
      left: 15px;
      font-size: 28px;
      background: #1a237e;
      color: white;
      padding: 8px 12px;
      border-radius: 0px 0px 5px 5px;
      cursor: pointer;
      z-index: 1100;
    }

    /* Show hamburger on small screens */
    @media (max-width: 768px) {
      .hamburger {
        display: block;
      }

      body {
        flex-direction: column;
      }

      aside {
        position: fixed;
        top: 0;
        left: -250px;
        width: 250px;
        height: 100%;
        transition: left 0.3s ease;
        z-index: 1000;
      }

      aside.active {
        left: 0;
      }

      main {
        margin-top: 60px;
        padding: 20px;
      }
    }

    /* Separate top and bottom sections inside sidebar */
    aside {
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    /* Ensure the bottom part sticks to bottom on mobile */
    @media (max-width: 768px) {
      aside {
        padding-top: 60px;
      }

      aside > div:first-child {
        flex-grow: 1;
      }

      aside > div:last-child {
        border-top: 1px solid rgba(255,255,255,0.2);
        padding-top: 10px;
        margin-top: auto;
      }

      aside nav a {
        display: flex;
        align-items: center;
      }

      aside.active {
        box-shadow: 3px 0 10px rgba(0,0,0,0.3);
      }
    }

  </style>
  
  <!-- SIDEBAR WITH ABOUT MOVED TO BOTTOM -->
  <div class="hamburger" onclick="toggleSidebar()">
    ☰
  </div>

  <aside>
    <div>
      <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 3rem;">
        <img src="../LOGO/sec-logo.png" alt="SEC Logo" style="height:48px;width:auto;">
        <span style="color: white; font-weight: bold; font-size: 16px;">VOTEX</span>
      </div>
      <nav>
        <a href="Dashboard Admin/dashboard_Admin.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="Election Management/election_Management.php"><i class="fas fa-chart-line"></i> Election Management</a>
        <a href="Candidate Management/candidate_Management.php"><i class="fas fa-users"></i> Candidate Management</a>
        <a href="Voter Management/voter_Management.php"><i class="fas fa-user-friends"></i> Voters Management</a>
        <a href="Result Admin/result_Admin.php"><i class="fas fa-chart-bar"></i> Result Management</a>
      </nav>
    </div>
    <div>
      <a href="#" class="active"><i class="fas fa-info-circle"></i> About</a>
      <a href="Dashboard Admin/adminlogout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </aside>

  <main>
    <div class="about-container">
      <!-- Student Welcome Section -->
      <div class="student-welcome">
        <h2>Welcome, Admin!</h2>
        <p>Learn more about the VOTEX system and how it empowers student democracy</p>
      </div>

      <!-- Header Section -->
      <div class="page-header">
        <h1>About VOTEX</h1>
        <p class="page-subtitle">Revolutionizing Student Elections with Digital Innovation</p>
      </div>

      <!-- Vision Section -->
      <div class="vision-section">
        <img src="../LOGO/vision.jpg" alt="Student Electoral Commission Vision" class="vision-image">
      </div>

      <!-- Mission Section -->
      <div class="mission-section">
        <img src="../LOGO/mission.jpg" alt="Student Electoral Commission Mission" class="mission-image">
      </div>

      <!-- Features Section -->
      <div class="about-section">
        <div class="section-header">
          <div class="section-icon">
            <i class="fas fa-star"></i>
          </div>
          <h2 class="section-title">Key Features</h2>
        </div>
        <div class="features-grid">
          <div class="feature-card">
            <div class="feature-icon">
              <i class="fas fa-shield-alt"></i>
            </div>
            <h3 class="feature-title">Secure Voting</h3>
            <p class="feature-description">Advanced encryption and authentication ensure that every vote is secure, private, and tamper-proof.</p>
          </div>
          <div class="feature-card">
            <div class="feature-icon">
              <i class="fas fa-bolt"></i>
            </div>
            <h3 class="feature-title">Real-time Results</h3>
            <p class="feature-description">Instant result calculation and live updates provide transparency and immediate outcome visibility.</p>
          </div>
          <div class="feature-card">
            <div class="feature-icon">
              <i class="fas fa-mobile-alt"></i>
            </div>
            <h3 class="feature-title">Mobile Friendly</h3>
            <p class="feature-description">Accessible on all devices, ensuring students can vote from anywhere, anytime.</p>
          </div>
          <div class="feature-card">
            <div class="feature-icon">
              <i class="fas fa-chart-bar"></i>
            </div>
            <h3 class="feature-title">Analytics Dashboard</h3>
            <p class="feature-description">Comprehensive analytics and reporting tools for detailed election insights.</p>
          </div>
        </div>
      </div>

      <!-- Contact Section -->
      <div class="about-section">
        <div class="section-header">
          <div class="section-icon">
            <i class="fas fa-envelope"></i>
          </div>
          <h2 class="section-title">Get In Touch</h2>
        </div>
        <div class="contact-info">
          <div class="contact-item">
            <div class="contact-icon">
              <i class="fas fa-envelope"></i>
            </div>
            <div class="contact-details">
              <h4>Email Us</h4>
              <p>sec.cavite@pcu.edu.ph</p>
            </div>
          </div>
          <div class="contact-item">
            <div class="contact-icon">
              <i class="fas fa-map-marker-alt"></i>
            </div>
            <div class="contact-details">
              <h4>Visit Us</h4>
              <p>University Campus, Academic Building</p>
            </div>
          </div>
        </div>
      </div>

    </div>
  </main>

  <script>
    function toggleSidebar() {
      document.querySelector("aside").classList.toggle("active");
    }

    // Add some interactive animations
    document.addEventListener('DOMContentLoaded', function() {
      // Animate stats counting
      const statNumbers = document.querySelectorAll('.stat-number');
      statNumbers.forEach(stat => {
        const text = stat.textContent;
        // Remove commas for counting
        const cleanText = text.replace(/,/g, '');
        const target = parseInt(cleanText);
        
        if (!isNaN(target)) {
          let current = 0;
          const increment = target / 50;
          const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
              stat.textContent = text; // Use original text with formatting
              clearInterval(timer);
            } else {
              stat.textContent = Math.floor(current).toLocaleString();
            }
          }, 30);
        }
      });

      // Add scroll animations
      const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
      };

      const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
          }
        });
      }, observerOptions);

      // Observe all sections for animation
      document.querySelectorAll('.about-section, .vision-section, .mission-section').forEach(section => {
        section.style.opacity = '0';
        section.style.transform = 'translateY(20px)';
        section.style.transition = 'all 0.6s ease';
        observer.observe(section);
      });
    });

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
      const sidebar = document.querySelector('aside');
      const hamburger = document.querySelector('.hamburger');
      
      if (window.innerWidth <= 768 && 
          sidebar.classList.contains('active') && 
          !sidebar.contains(event.target) && 
          !hamburger.contains(event.target)) {
        sidebar.classList.remove('active');
      }
    });
  </script>
</body>
</html>