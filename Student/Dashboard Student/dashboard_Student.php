<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['username'])) {
    header("Location: /index.php");
    exit();
}

// Database connection
include '../../database.php';

// Check if the connection failed and show an error message
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set the database timezone to match Philippines time (UTC+8)
$conn->query("SET time_zone = '+08:00'");
date_default_timezone_set('Asia/Manila');

// Get student information based on session email
$student_email = $_SESSION['username'];

// Get student's department and organization
$student_query = "SELECT s.*, d.department_ID, d.departmentName, o.organization_ID, o.organizationName 
                 FROM student s 
                 LEFT JOIN department d ON s.department_ID = d.department_ID 
                 LEFT JOIN organizations o ON s.organization_ID = o.organization_ID 
                 WHERE s.email = ?";
$stmt = $conn->prepare($student_query);
$stmt->bind_param("s", $student_email);
$stmt->execute();
$student_result = $stmt->get_result();

if ($student_result->num_rows === 0) {
    // If student not found, destroy session and redirect to login
    session_destroy();
    header("Location: /index.php?error=invalid_student");
    exit();
}

$student = $student_result->fetch_assoc();
$student_id = $student['id'];
$student_department_id = $student['department_ID'];
$student_organization_id = $student['organization_ID'];

// First, get all distinct elections where student has voted
$voted_elections_query = "SELECT DISTINCT election_id FROM votes WHERE voter_id = ?";
$stmt_voted = $conn->prepare($voted_elections_query);
$stmt_voted->bind_param("i", $student_id);
$stmt_voted->execute();
$voted_elections_result = $stmt_voted->get_result();

$voted_election_ids = [];
while ($row = $voted_elections_result->fetch_assoc()) {
    $voted_election_ids[] = $row['election_id'];
}

// Query to fetch elections that the student can participate in
$elections_query = "SELECT e.*, c.categoryName, o.organizationName, o.organization_ID, d.department_ID, d.departmentName
                   FROM elections e 
                   LEFT JOIN categories c ON e.category_id = c.category_ID 
                   LEFT JOIN organizations o ON e.organization_id = o.organization_ID 
                   LEFT JOIN department d ON o.department_ID = d.department_ID
                   WHERE e.end_time > NOW() 
                   AND (
                       -- USG Elections (category 1) - available to all students
                       e.category_id = 1 
                       OR 
                       -- Academic Organizations (category 2) - available to students in the same department
                       (e.category_id = 2 AND o.department_ID = ?)
                       OR
                       -- CBAA Organizations (category 3) - available to CBAA students only
                       (e.category_id = 3 AND ? = 8)
                       OR
                       -- Organization-specific elections for the student's organization
                       (e.organization_id = ?)
                       OR
                       -- NAO Elections (category 4) - complex logic:
                       (
                           e.category_id = 4 
                           AND 
                           (
                               -- If organization has no department (NULL), show to all students
                               o.department_ID IS NULL
                               OR
                               -- If organization has a department, only show to students in that department
                               (o.department_ID IS NOT NULL AND o.department_ID = ?)
                           )
                       )
                   )
                   ORDER BY e.start_time ASC";
                   
// Execute the query with the student's department and organization
$stmt = $conn->prepare($elections_query);
$stmt->bind_param("iiii", $student_department_id, $student_department_id, $student_organization_id, $student_department_id);
$stmt->execute();
$result_elections = $stmt->get_result();

// Initialize arrays to store different types of elections
$active_elections = [];
$upcoming_elections = [];

// Check if we found any elections in the database
if ($result_elections->num_rows > 0) {
    while($election = $result_elections->fetch_assoc()) {
        $current_time = time();
        $start_time = strtotime($election['start_time']);
        $end_time = strtotime($election['end_time']);
        
        // Check if student has already voted in this election
        $has_voted = in_array($election['election_id'], $voted_election_ids);
        
        if ($has_voted) {
            // Skip adding to active/upcoming if already voted
            continue;
        }
        
        if ($current_time >= $start_time && $current_time <= $end_time) {
            $election['status'] = 'active';
            $active_elections[] = $election;
        } else {
            $election['status'] = 'upcoming';
            $upcoming_elections[] = $election;
        }
    }
}

// Get completed elections where student has voted (only distinct elections)
$completed_elections = [];
if (!empty($voted_election_ids)) {
    $placeholders = implode(',', array_fill(0, count($voted_election_ids), '?'));
    $completed_elections_query = "SELECT DISTINCT e.*, c.categoryName, o.organizationName 
                                FROM elections e 
                                LEFT JOIN categories c ON e.category_id = c.category_ID 
                                LEFT JOIN organizations o ON e.organization_id = o.organization_ID 
                                WHERE e.election_id IN ($placeholders)
                                ORDER BY e.end_time DESC";
                                
    $stmt_completed = $conn->prepare($completed_elections_query);
    $types = str_repeat('i', count($voted_election_ids));
    $stmt_completed->bind_param($types, ...$voted_election_ids);
    $stmt_completed->execute();
    $completed_elections_result = $stmt_completed->get_result();
    
    if ($completed_elections_result->num_rows > 0) {
        while($election = $completed_elections_result->fetch_assoc()) {
            $completed_elections[] = $election;
        }
    }
}

// Calculate total voted elections count (this should be the single source of truth)
$total_voted_elections = count($voted_election_ids);

// Close the database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Votex - Student Dashboard</title>
  <!-- Load Font Awesome for icons -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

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

body {
  display: flex;
  background: linear-gradient(135deg, #f5f7ff 0%, #e8eaf6 100%);
  min-height: 100vh;
}

/* Main Content Styles with Transitions */
main {
  flex: 1;
  padding: 30px;
  overflow-y: auto;
  opacity: 0;
  transform: translateY(20px);
  animation: fadeInUp 0.6s ease forwards;
}

@keyframes fadeInUp {
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Add staggered animations for content inside main */
.dashboard-header {
  animation: slideInDown 0.5s ease 0.2s both;
}

.welcome-section {
  animation: slideInLeft 0.5s ease 0.3s both;
}

.stats-container {
  animation: fadeIn 0.6s ease 0.4s both;
}

.stat-card {
  opacity: 0;
  transform: translateY(20px);
  animation: fadeInUp 0.5s ease forwards;
}

.stat-card:nth-child(1) { animation-delay: 0.5s; }
.stat-card:nth-child(2) { animation-delay: 0.6s; }
.stat-card:nth-child(3) { animation-delay: 0.7s; }

/* Section headers animation */
h2 {
  animation: slideInLeft 0.5s ease 0.4s both;
}

/* Election cards animations */
.elections-container {
  animation: fadeIn 0.6s ease 0.5s both;
}

.election-card {
  opacity: 0;
  transform: translateY(30px);
  animation: fadeInUp 0.6s ease forwards;
}

/* Stagger animation for election cards */
.election-card:nth-child(1) { animation-delay: 0.6s; }
.election-card:nth-child(2) { animation-delay: 0.7s; }
.election-card:nth-child(3) { animation-delay: 0.8s; }
.election-card:nth-child(4) { animation-delay: 0.9s; }
.election-card:nth-child(5) { animation-delay: 1.0s; }
.election-card:nth-child(6) { animation-delay: 1.1s; }

/* Additional animation keyframes */
@keyframes slideInDown {
  from {
    opacity: 0;
    transform: translateY(-30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes slideInLeft {
  from {
    opacity: 0;
    transform: translateX(-30px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@keyframes slideInRight {
  from {
    opacity: 0;
    transform: translateX(30px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Sidebar Styles */
aside {
  background: linear-gradient(180deg, #1a237e 0%, #283593 100%);
  color: white;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 20px 0;
  position: sticky;
  top: 0;
  height: 101vh;
  overflow-y: auto;
  width: 270px;
  box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
  transition: left 0.3s ease;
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

/* Dashboard Header */
.dashboard-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
}

h1 {
  color: var(--dark);
  font-size: 32px;
  font-weight: 700;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 15px;
  background: var(--white);
  padding: 12px 20px;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
}

.user-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: var(--primary);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--white);
  font-weight: 600;
}

.user-details h3 {
  font-size: 16px;
  margin-bottom: 2px;
}

.user-details p {
  font-size: 13px;
  color: var(--gray);
}

/* Welcome Section */
.welcome-section {
  background: var(--white);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: 30px;
  margin-bottom: 30px;
  position: relative;
  overflow: hidden;
}

.welcome-section::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 6px;
  height: 100%;
  background: var(--primary);
}

.welcome-text {
  font-size: 18px;
  color: #333;
  margin-bottom: 15px;
  font-weight: 500;
}

.stats-container {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
  margin-top: 25px;
}

.stat-card {
  background: var(--white);
  border-radius: var(--radius);
  padding: 20px;
  box-shadow: var(--shadow);
  display: flex;
  align-items: center;
  gap: 15px;
  transition: var(--transition);
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: var(--shadow-hover);
}

.stat-icon {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
}

.stat-icon.active {
  background: rgba(76, 175, 80, 0.2);
  color: var(--success);
}

.stat-icon.upcoming {
  background: rgba(33, 150, 243, 0.2);
  color: var(--info);
}

.stat-icon.completed {
  background: rgba(158, 158, 158, 0.2);
  color: var(--gray);
}

.stat-details h3 {
  font-size: 24px;
  font-weight: 700;
  margin-bottom: 5px;
}

.stat-details p {
  font-size: 14px;
  color: var(--gray);
}

/* Section Headers */
h2 {
  color: var(--dark);
  margin-bottom: 20px;
  font-size: 24px;
  font-weight: 600;
  position: relative;
  padding-left: 15px;
}

h2::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  height: 100%;
  width: 4px;
  background: var(--primary);
  border-radius: 2px;
}

/* Election Card Styles */
.elections-container {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
  gap: 25px;
  margin-top: 30px;
}

.election-card {
  background: var(--white);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: 25px;
  transition: var(--transition);
  position: relative;
  overflow: hidden;
}

.election-card:hover {
  transform: translateY(-8px);
  box-shadow: var(--shadow-hover);
}

.election-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 4px;
}

.election-card.active::before {
  background: var(--success);
}

.election-card.upcoming::before {
  background: var(--info);
}

.election-card.completed::before {
  background: var(--gray);
}

.election-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 20px;
}

.election-title {
  font-size: 18px;
  font-weight: 600;
  color: var(--dark);
  line-height: 1.4;
}

.election-status {
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.status-active {
  background: rgba(76, 175, 80, 0.15);
  color: var(--success);
}

.status-upcoming {
  background: rgba(33, 150, 243, 0.15);
  color: var(--info);
}

.status-completed {
  background: rgba(158, 158, 158, 0.15);
  color: var(--gray);
}

.election-details {
  display: grid;
  grid-template-columns: 1fr;
  gap: 12px;
  margin-bottom: 20px;
}

.election-detail {
  display: flex;
  align-items: center;
  gap: 10px;
}

.detail-icon {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--light);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--primary);
  font-size: 16px;
}

.detail-content {
  flex: 1;
}

.detail-label {
  font-size: 12px;
  color: var(--gray);
  margin-bottom: 2px;
}

.detail-value {
  font-size: 14px;
  font-weight: 500;
}

.countdown {
  background: var(--light);
  padding: 15px;
  border-radius: 8px;
  margin-bottom: 20px;
}

.countdown-text {
  font-size: 12px;
  color: var(--gray);
  margin-bottom: 8px;
  text-align: center;
}

.countdown-timer {
  font-size: 18px;
  font-weight: 700;
  color: var(--primary);
  text-align: center;
  letter-spacing: 1px;
}

.election-actions {
  display: flex;
  justify-content: flex-end;
}

.action-btn {
  padding: 10px 20px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  transition: var(--transition);
  display: flex;
  align-items: center;
  gap: 8px;
}

.vote-btn {
  background: var(--primary);
  color: var(--white);
}

.vote-btn:hover {
  background: var(--primary-dark);
  transform: translateY(-2px);
}

.view-btn {
  background: var(--secondary);
  color: var(--white);
}

.view-btn:hover {
  background: var(--secondary-dark);
}

.completed-btn {
  background: var(--gray);
  color: var(--white);
  cursor: not-allowed;
}

/* No elections message */
.no-elections {
  text-align: center;
  padding: 60px 40px;
  color: var(--gray);
  grid-column: 1 / -1;
}

.no-elections i {
  font-size: 64px;
  margin-bottom: 20px;
  color: var(--gray-light);
}

.no-elections h3 {
  font-size: 22px;
  margin-bottom: 10px;
}

.no-elections p {
  font-size: 16px;
  line-height: 1.6;
  color: var(--gray);
}

/* Voting Modal Styles */
.modal {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 1000;
  justify-content: center;
  align-items: center;
  backdrop-filter: blur(5px);
}

.modal-content {
  background-color: var(--white);
  padding: 30px;
  border-radius: var(--radius);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
  max-width: 900px;
  width: 90%;
  max-height: 90vh;
  overflow-y: auto;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 25px;
  padding-bottom: 15px;
  border-bottom: 1px solid var(--gray-light);
}

.modal-title {
  font-size: 22px;
  font-weight: 600;
  color: var(--dark);
}

.close-modal {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: var(--gray);
  transition: var(--transition);
}

.close-modal:hover {
  color: var(--danger);
  transform: rotate(90deg);
}

/* Candidate selection styles */
.candidates-container {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 20px;
  margin-top: 20px;
}

.candidate-card {
  border: 2px solid var(--gray-light);
  border-radius: var(--radius);
  padding: 20px;
  transition: var(--transition);
  cursor: pointer;
  text-align: center;
  background: var(--white);
}

.candidate-card:hover {
  border-color: var(--primary);
  transform: translateY(-5px);
  box-shadow: var(--shadow);
}

.candidate-card.selected {
  border-color: var(--primary);
  background-color: rgba(63, 81, 181, 0.05);
  transform: translateY(-5px);
}

.candidate-name {
  font-size: 16px;
  font-weight: 600;
  margin-bottom: 5px;
  color: #333;
}

.candidate-category {
  font-size: 14px;
  color: var(--gray);
  margin-bottom: 15px;
}

.candidate-photo {
  width: 100%;
  height: 140px;
  object-fit: cover;
  border-radius: 8px;
  margin-bottom: 15px;
}

.no-photo {
  width: 100%;
  height: 140px;
  background: var(--light);
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 15px;
}

.no-photo i {
  font-size: 40px;
  color: var(--gray);
}

.position-section {
  margin-bottom: 30px;
  padding-bottom: 20px;
  border-bottom: 1px solid var(--gray-light);
}

.election-info {
  background: #f8f9fa;
  border-radius: var(--radius);
  padding: 20px;
  margin-bottom: 25px;
}

.instructions {
  background: #e3f2fd;
  border-left: 4px solid var(--info);
  padding: 20px;
  margin-bottom: 25px;
  border-radius: 8px;
}

.instructions h4 {
  margin-bottom: 12px;
  color: var(--info);
  font-size: 16px;
}

.instructions ul {
  padding-left: 20px;
}

.instructions li {
  margin-bottom: 8px;
  font-size: 14px;
}

.form-actions {
  display: flex;
  justify-content: center;
  gap: 20px;
  margin-top: 30px;
  padding-top: 25px;
  border-top: 1px solid var(--gray-light);
}

.submit-btn {
  background: var(--primary);
  color: var(--white);
  border: none;
  padding: 14px 30px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 16px;
  font-weight: 600;
  transition: var(--transition);
  display: flex;
  align-items: center;
  gap: 10px;
}

.submit-btn:hover {
  background: var(--primary-dark);
  transform: translateY(-2px);
}

.submit-btn:disabled {
  background: var(--gray);
  cursor: not-allowed;
  transform: none;
}

.cancel-btn {
  background: var(--danger);
  color: var(--white);
  border: none;
  padding: 14px 30px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 16px;
  font-weight: 600;
  transition: var(--transition);
  display: flex;
  align-items: center;
  gap: 10px;
}

.cancel-btn:hover {
  background: #d32f2f;
  transform: translateY(-2px);
}

.error-message {
  background: #ffebee;
  color: #c62828;
  padding: 15px;
  border-radius: 8px;
  text-align: center;
  margin: 20px 0;
  border-left: 4px solid var(--danger);
}

/* Confirmation Modal Styles */
.vote-summary {
  margin: 20px 0;
  border: 2px solid var(--gray-light);
  border-radius: var(--radius);
  padding: 0;
  background: var(--white);
  max-height: 300px;
  overflow-y: auto;
  box-shadow: var(--shadow);
}

.vote-summary-header {
  background: var(--dark);
  color: var(--white);
  padding: 15px 20px;
  border-radius: 10px 10px 0 0;
  text-align: center;
  font-weight: 600;
  font-size: 18px;
  margin: 0;
}

.vote-summary-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 15px 20px;
  border-bottom: 1px solid var(--gray-light);
  transition: background 0.2s;
  font-size: 15px;
}

.vote-summary-item:hover {
  background: #f9f9f9;
}

.vote-summary-item:last-child {
  border-bottom: none;
}

.position-name {
  font-weight: 600;
  color: #333;
  flex: 1;
  font-size: 15px;
}

.candidate-name {
  color: var(--primary);
  flex: 1;
  text-align: right;
  font-weight: 600;
  font-size: 15px;
}

.no-votes-message {
  text-align: center;
  color: var(--gray);
  font-style: italic;
  padding: 40px 20px;
  background: #fafafa;
  font-size: 16px;
}

.not-voted-message {
  background: #fff3e0;
  color: #e65100;
  padding: 15px 20px;
  border-radius: 6px;
  margin: 15px;
  font-size: 14px;
  border-left: 4px solid var(--warning);
  font-weight: 500;
}

.confirmation-note {
  font-size: 14px;
  color: var(--danger);
  text-align: center;
  margin: 20px 0 0 0;
  padding: 15px;
  background: #ffebee;
  border-radius: 8px;
  border: 2px solid #ffcdd2;
  font-weight: 500;
}

.confirmation-actions {
  display: flex;
  justify-content: center;
  gap: 20px;
  margin-top: 25px;
  padding-top: 25px;
  border-top: 2px solid var(--gray-light);
}

.confirm-vote-btn {
  background: var(--success);
  color: var(--white);
  border: none;
  padding: 15px 35px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 16px;
  font-weight: 600;
  transition: var(--transition);
  border: 2px solid #45a049;
  min-width: 180px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
}

.confirm-vote-btn:hover {
  background: #45a049;
  transform: translateY(-2px);
  box-shadow: var(--shadow);
}

.confirm-vote-btn:disabled {
  background: var(--gray);
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
  border-color: var(--gray);
}

/* Confirmation modal specific styles */
#confirmationModal .modal-content {
  max-width: 650px;
  border-radius: 15px;
  overflow-y: auto;
  box-shadow: 0 10px 30px rgba(0,0,0,0.3);
  border: 3px solid var(--dark);
}

#confirmationModal .modal-header {
  background: var(--dark);
  color: var(--white);
  margin: -30px -30px 20px -30px;
  padding: 25px;
  border-radius: 0;
  border-bottom: 3px solid var(--primary);
}

#confirmationModal .modal-title {
  color: var(--white);
  font-size: 24px;
  margin: 0;
  font-weight: 700;
  text-align: center;
}

#confirmationModal .close-modal {
  color: var(--white);
  font-size: 28px;
  background: rgba(255,255,255,0.2);
  border-radius: 50%;
  width: 40px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: var(--transition);
  border: 2px solid rgba(255,255,255,0.3);
  cursor: pointer;
}

#confirmationModal .close-modal:hover {
  background: rgba(255,255,255,0.3);
  border-color: rgba(255,255,255,0.5);
}

.confirmation-content {
  padding: 10px 0;
}

.confirmation-content > p:first-child {
  color: #333;
  margin-bottom: 25px;
  font-size: 18px;
  text-align: center;
  font-weight: 600;
  padding: 0 20px;
}

/* Face Verification Styles - NO TRANSITIONS */
#faceVerificationModal.modal {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 1000;
  justify-content: center;
  align-items: center;
  backdrop-filter: blur(5px);
  /* No transition */
}

#faceVerificationModal.modal .modal-content {
  background-color: var(--white);
  padding: 30px;
  border-radius: var(--radius);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
  max-width: 900px;
  width: 90%;
  max-height: 90vh;
  overflow-y: auto;
  /* No transform or transition */
  transform: none;
  opacity: 1;
}

#faceNotDetectedModal.modal {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 1000;
  justify-content: center;
  align-items: center;
  backdrop-filter: blur(5px);
  /* No transition */
}

#faceNotDetectedModal.modal .modal-content {
  background-color: var(--white);
  padding: 30px;
  border-radius: var(--radius);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
  max-width: 500px;
  width: 90%;
  max-height: 90vh;
  overflow-y: auto;
  /* No transform or transition */
  transform: none;
  opacity: 1;
}

/* Completely disable transitions for face verification modals */
#faceVerificationModal *,
#faceNotDetectedModal * {
  transition: none !important;
  animation: none !important;
}

#faceVerificationModal,
#faceNotDetectedModal {
  transition: none !important;
  animation: none !important;
}

.face-verification-content {
  text-align: center;
  padding: 20px;
}

.video-container {
  margin: 20px 0;
  position: relative;
}

#verificationVideo {
  width: 100%;
  max-width: 400px;
  border-radius: 10px;
  border: 2px solid #ddd;
}

.verification-status {
  margin: 15px 0;
  padding: 10px;
  border-radius: 5px;
  display: none;
}

.verification-status.success {
  background: #d4edda;
  color: #155724;
  border: 1px solid #c3e6cb;
}

.verification-status.error {
  background: #f8d7da;
  color: #721c24;
  border: 1px solid #f5c6cb;
}

.verification-status.info {
  background: #d1ecf1;
  color: #0c5460;
  border: 1px solid #bee5eb;
}

.verification-status.warning {
  background: #fff3cd;
  color: #856404;
  border: 1px solid #ffeaa7;
}

.face-verified-section {
  background: #f8fff8;
  border: 2px solid #4CAF50;
  border-radius: 10px;
  padding: 15px;
  margin: 15px 0;
  text-align: center;
}

.face-verified-section .verified-badge {
  color: #4CAF50;
  font-weight: bold;
  font-size: 16px;
}

.face-verification-prompt {
  padding: 30px;
  text-align: center;
}

.face-verification-prompt i {
  font-size: 48px;
  color: #3f51b5;
  margin-bottom: 20px;
}

/* Modern Verification Failed Styles */
.face-not-detected-modal {
  text-align: center;
  padding: 30px 20px;
}

.verification-icon {
  margin-bottom: 20px;
}

.verification-icon i {
  font-size: 64px;
  color: #ff6b6b;
  background: linear-gradient(135deg, #ff6b6b, #ff8e8e);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.face-not-detected-modal h3 {
  color: #2d3748;
  margin-bottom: 15px;
  font-size: 1.5rem;
  font-weight: 600;
}

.face-not-detected-modal p {
  color: #718096;
  margin-bottom: 20px;
  line-height: 1.5;
}

.verification-tips {
  text-align: left;
  background: #f7fafc;
  border-radius: 8px;
  padding: 20px;
  margin: 20px 0;
  border-left: 4px solid #e2e8f0;
}

.verification-tips li {
  color: #4a5568;
  margin-bottom: 8px;
  padding-left: 5px;
}

.verification-tips li:last-child {
  margin-bottom: 0;
}

.verification-actions {
  display: flex;
  gap: 12px;
  justify-content: center;
  margin-top: 25px;
}

.btn-retry {
  background: #3f51b5; /* Same blue as sidebar theme */
  color: white;
  border: none;
  padding: 12px 24px;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  font-size: 14px;
}

.btn-retry:hover {
  background: #303f9f; /* Darker blue on hover */
  transform: translateY(-1px);
  box-shadow: 0 4px 8px rgba(63, 81, 181, 0.3);
}

.btn-secondary {
  background: #e2e8f0;
  color: #4a5568;
  border: none;
  padding: 12px 24px;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  font-size: 14px;
}

.btn-secondary:hover {
  background: #cbd5e0;
}

/* Updated Modal Header Styles */
.modal-header-centered {
  display: flex;
  justify-content: center;
  align-items: center;
  margin-bottom: 20px;
  position: relative;
  width: 100%;
}

.modal-header-centered .modal-title {
  text-align: center;
  width: 100%;
}

.close-modal-centered {
  position: absolute;
  right: 0;
  top: 0;
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: var(--gray);
  transition: var(--transition);
}

.close-modal-centered:hover {
  color: var(--dark);
}

/* Hamburger Menu */
.hamburger {
  display: none;
  position: sticky;
  top: 0px;
  left: 15px;
  font-size: 24px;
  background: var(--dark);
  color: var(--white);
  padding: 10px 12px;
  border-radius: 0px 0px 5px 5px;
  cursor: pointer;
  z-index: 1100;
  transition: var(--transition);
}

.hamburger:hover {
  background: var(--primary-dark);
}

/* Toast Notification */
.toast {
  position: fixed;
  bottom: 20px;
  right: 20px;
  padding: 15px 25px;
  border-radius: 8px;
  color: var(--white);
  font-weight: 500;
  box-shadow: var(--shadow);
  z-index: 1100;
  transform: translateY(100px);
  opacity: 0;
  transition: all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

.toast.show {
  transform: translateY(0);
  opacity: 1;
}

.toast.success {
  background: var(--success);
}

.toast.error {
  background: var(--danger);
}

.toast.info {
  background: var(--info);
}

/* Responsive adjustments */
@media (max-width: 1200px) {
  .elections-container {
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
  }
}

@media (max-width: 992px) {
  .elections-container {
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  }
  
  .stats-container {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  body {
    flex-direction: column;
  }
  
  aside {
    width: 100%;
    height: auto;
    position: relative;
  }
  
  .dashboard-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 15px;
  }
  
  .elections-container {
    grid-template-columns: 1fr;
  }
  
  .stats-container {
    grid-template-columns: 1fr;
  }
  
  .form-actions, .confirmation-actions {
    flex-direction: column;
  }
  
  .candidates-container {
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  }
  
  /* Mobile animations */
  main {
    animation-duration: 0.4s;
    transform: translateY(10px);
  }
  
  .election-card {
    transform: translateY(20px);
    animation-duration: 0.4s;
  }
  
  .stat-card {
    transform: translateY(15px);
    animation-duration: 0.4s;
  }
}

/* Show hamburger on small screens */
@media (max-width: 768px) {
  .hamburger {
    display: block;
  }

  aside {
    position: fixed;
    top: 0;
    left: -280px;
    width: 280px;
    height: 100%;
    transition: left 0.3s ease;
    z-index: 1000;
  }

  aside.active {
    left: 0;
  }

  main {
    margin-top: 0;
    padding: 20px;
  }
}

/* Reduced motion support for accessibility */
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }
  
  main {
    opacity: 1;
    transform: none;
    animation: none;
  }
  
  .election-card,
  .stat-card {
    opacity: 1;
    transform: none;
    animation: none;
  }
  
  .modal-content {
    transform: none;
    transition: none;
  }
}

/* Smooth transitions for hover effects */
.election-card,
.stat-card,
.action-btn,
.candidate-card {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Loading state for buttons */
.action-btn:disabled {
  transition: all 0.3s ease;
}

/* Modern Confirmation Modal Styles */
.modern-confirmation-modal {
  max-width: 500px;
  border-radius: 16px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
  border: none;
  overflow: hidden;
  animation: modalSlideIn 0.3s ease-out;
  background: var(--white);
}

@keyframes modalSlideIn {
  from {
    opacity: 0;
    transform: translateY(-20px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.confirmation-header {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  padding: 30px;
  text-align: center;
  position: relative;
}

.confirmation-icon {
  font-size: 48px;
  margin-bottom: 15px;
  opacity: 0.9;
}

.confirmation-title {
  font-size: 24px;
  font-weight: 700;
  margin: 0 0 8px 0;
}

.confirmation-subtitle {
  opacity: 0.9;
  margin: 0;
  font-size: 14px;
}

.modern-close-btn {
  position: absolute;
  top: 15px;
  right: 15px;
  background: rgba(255, 255, 255, 0.2);
  border: none;
  color: white;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
}

.modern-close-btn:hover {
  background: rgba(255, 255, 255, 0.3);
  transform: rotate(90deg);
}

.confirmation-body {
  padding: 30px;
  background: var(--white);
}

.vote-summary-modern {
  background: var(--white);
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  margin-bottom: 20px;
  overflow: hidden;
  border: 2px solid var(--primary-light);
}

.summary-header {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  padding: 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-weight: 600;
  font-size: 16px;
}

.summary-header i {
  margin-right: 10px;
  font-size: 18px;
}
.vote-count {
  background: rgba(255, 255, 255, 0.3);
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
  backdrop-filter: blur(10px);
}

.summary-content {
  max-height: 300px;
  overflow-y: auto;
  padding: 10px;
}

.vote-summary-item-modern {
  display: flex;
  align-items: center;
  padding: 15px;
  border-bottom: 1px solid #f0f0f0;
  transition: background-color 0.3s ease;
}

.vote-summary-item-modern:hover {
  background-color: #f8f9fa;
}

.vote-summary-item-modern:last-child {
  border-bottom: none;
}

.vote-number {
  background: var(--primary);
  color: white;
  width: 28px;
  height: 28px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  font-weight: bold;
  margin-right: 15px;
  box-shadow: 0 4px 8px rgba(63, 81, 181, 0.3);
}

.candidate-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  overflow: hidden;
  margin-right: 12px;
  border: 2px solid #e9ecef;
}

.candidate-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.vote-details {
  flex: 1;
}

.position-name {
  font-size: 12px;
  color: #6c757d;
  margin-bottom: 2px;
}

.candidate-name {
  font-weight: 600;
  color: #495057;
}

.vote-check {
  color: #28a745;
  font-size: 18px;
}

.no-votes-message-modern {
  text-align: center;
  padding: 40px 20px;
  color: #6c757d;
}

.no-votes-message-modern i {
  font-size: 48px;
  margin-bottom: 15px;
  opacity: 0.5;
}

.incomplete-warning {
  background: #fff3cd;
  border: 1px solid #ffeaa7;
  color: #856404;
  padding: 12px 15px;
  border-radius: 8px;
  margin: 10px;
  display: flex;
  align-items: center;
  font-size: 14px;
}

.incomplete-warning i {
  margin-right: 8px;
}

.security-notice {
  background: var(--white);
  border-radius: 12px;
  padding: 20px;
  display: flex;
  align-items: center;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  border: 2px solid var(--primary-light);
}

.security-icon {
  background: var(--primary-light);
  color: var(--primary);
  width: 50px;
  height: 50px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  margin-right: 15px;
}

.security-text strong {
  color: var(--primary);
  display: block;
  margin-bottom: 4px;
  font-size: 16px;
}

.security-text p {
  color: #6c757d;
  font-size: 13px;
  margin: 0;
}

.confirmation-actions-modern {
  padding: 20px 30px;
  background: white;
  display: flex;
  gap: 12px;
  border-top: 1px solid #e9ecef;
}

.btn-secondary, .btn-primary {
  flex: 1;
  padding: 15px 20px;
  border: none;
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: all 0.3s ease;
  font-size: 14px;
}

.btn-secondary {
  background: #f8f9fa;
  color: #6c757d;
  border: 1px solid #dee2e6;
}

.btn-secondary:hover {
  background: #e9ecef;
  transform: translateY(-1px);
}

.btn-primary {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
  color: white;
  box-shadow: 0 4px 12px rgba(63, 81, 181, 0.3);
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(63, 81, 181, 0.4);
}

.btn-primary:disabled {
  opacity: 0.7;
  transform: none;
  box-shadow: 0 2px 8px rgba(63, 81, 181, 0.3);
}

.btn-content, .btn-loader {
  display: flex;
  align-items: center;
  gap: 8px;
}

/* Success Animation Styles */
.vote-success-animation {
  text-align: center;
  padding: 40px 30px;
}

.success-checkmark {
  margin: 0 auto 30px;
}

.check-icon {
  width: 80px;
  height: 80px;
  position: relative;
  border-radius: 50%;
  box-sizing: content-box;
  margin: 0 auto;
}

.check-icon.animate .icon-line {
  animation: icon-line 0.8s ease;
}

.check-icon.animate .icon-circle {
  animation: icon-circle 0.6s ease-in-out;
}

.icon-line {
  height: 5px;
  background-color: #4CAF50;
  display: block;
  border-radius: 2px;
  position: absolute;
  z-index: 10;
}

.line-tip {
  top: 46px;
  left: 14px;
  width: 25px;
  transform: rotate(45deg);
}

.line-long {
  top: 38px;
  right: 8px;
  width: 47px;
  transform: rotate(-45deg);
}

.icon-circle {
  top: -4px;
  left: -4px;
  z-index: 10;
  width: 80px;
  height: 80px;
  border-radius: 50%;
  background: #4CAF50;
  position: absolute;
}

.icon-fix {
  top: 8px;
  width: 5px;
  left: 26px;
  z-index: 1;
  height: 85px;
  position: absolute;
  transform: rotate(-45deg);
  background-color: white;
}

@keyframes icon-line {
  from { transform: scale(0.2); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

@keyframes icon-circle {
  from { transform: scale(0.5); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

.success-content h2 {
  color: var(--primary);
  margin-bottom: 10px;
}

.success-content p {
  color: #6c757d;
  margin-bottom: 25px;
}

.success-details {
  display: flex;
  justify-content: center;
  gap: 20px;
  flex-wrap: wrap;
}

.detail-item {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #495057;
  font-size: 14px;
}

.detail-item i {
  color: var(--primary);
}

/* Responsive Design */
@media (max-width: 768px) {
  .modern-confirmation-modal {
    margin: 20px;
    max-width: none;
  }
  
  .confirmation-actions-modern {
    flex-direction: column;
  }
  
  .success-details {
    flex-direction: column;
    gap: 10px;
  }
}
  </style>
</head>
<body>
  
  <!-- Toast Notification -->
  <div id="toast" class="toast"></div>
  
  <!-- Hamburger Menu -->
  <div class="hamburger" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
  </div>

  <!-- Sidebar navigation -->
  <aside>
    <div>
      <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 3rem;">
        <img src="../../LOGO/sec-logo.png" alt="SEC Logo" style="height:48px;width:auto;">
        <span style="color: white; font-weight: bold; font-size: 16px;">VOTEX</span>
      </div>
      <nav>
        <a href="#" class="active"><i class="fas fa-home"></i> Dashboard</a>
        <a href="../Partylist/partylist.php"><i class="fas fa-users"></i> Candidates</a>
        <a href="../Application/application.php"><i class="fas fa-file-alt"></i> Application</a>
        <a href="../Result Student/result_Student.php"><i class="fas fa-chart-bar"></i> Results</a>
      </nav>
    </div>
    <div>
      <a href="../about.php"><i class="fas fa-info-circle"></i>About</a>
      <a href="studentlogout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </aside>

  <!-- Main content area -->
  <main>
    <div class="dashboard-header">
      <h1>Student Dashboard</h1>
      <div class="user-info" 
           data-student-email="<?php echo htmlspecialchars($student_email); ?>"
           data-student-id="<?php echo htmlspecialchars($student_id); ?>">
        <div class="user-avatar">
          <?php echo strtoupper(substr($student['firstName'], 0, 1)); ?>
        </div>
        <div class="user-details">
          <h3><?php echo htmlspecialchars($student['firstName'] . ' ' . $student['lastName']); ?></h3>
          <p><?php echo htmlspecialchars($student['departmentName']); ?></p>
        </div>
      </div>
    </div>
    
    <div class="welcome-section">
      <p class="welcome-text">Welcome to Votex! Here you can participate in ongoing elections and view upcoming ones.</p>
      
      <div class="stats-container">
        <div class="stat-card">
          <div class="stat-icon active">
            <i class="fas fa-vote-yea"></i>
          </div>
          <div class="stat-details">
            <h3><?php echo count($active_elections); ?></h3>
            <p>Active Elections</p>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon upcoming">
            <i class="fas fa-calendar-alt"></i>
          </div>
          <div class="stat-details">
            <h3><?php echo count($upcoming_elections); ?></h3>
            <p>Upcoming Elections</p>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon completed">
            <i class="fas fa-check-circle"></i>
          </div>
          <div class="stat-details">
            <h3><?php echo $total_voted_elections; ?></h3>
            <p>Voted Elections</p>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Display active elections if any exist -->
    <?php if (count($active_elections) > 0): ?>
    <h2>Active Elections - Vote Now!</h2>
    <div class="elections-container">
      <!-- Loop through each active election and display its information -->
      <?php foreach ($active_elections as $election): ?>
      <div class="election-card active">
        <div class="election-header">
          <div class="election-title"><?php echo htmlspecialchars($election['title']); ?></div>
          <div class="election-status status-active">Active</div>
        </div>
        <div class="election-details">
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-tag"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">Category</div>
              <div class="detail-value"><?php echo htmlspecialchars($election['categoryName']); ?></div>
            </div>
          </div>
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-building"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">Organization</div>
              <div class="detail-value"><?php echo $election['organizationName'] ? htmlspecialchars($election['organizationName']) : 'None'; ?></div>
            </div>
          </div>
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-calendar-day"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">Start Date</div>
              <div class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['start_time'])); ?></div>
            </div>
          </div>
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-calendar-times"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">End Date</div>
              <div class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['end_time'])); ?></div>
            </div>
          </div>
        </div>
        <div class="countdown">
          <div class="countdown-text">Time remaining to vote:</div>
          <!-- Countdown timer for the election -->
          <div class="countdown-timer" id="countdown-<?php echo $election['election_id']; ?>">
            Calculating...
          </div>
        </div>
        <div class="election-actions">
          <!-- Button to open voting modal for this election -->
          <button class="action-btn vote-btn" onclick="openVotingModal(<?php echo $election['election_id']; ?>)">
            <i class="fas fa-vote-yea"></i> Vote Now
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <!-- Display upcoming elections if any exist -->
    <?php if (count($upcoming_elections) > 0): ?>
    <h2 style="margin-top: 30px;">Upcoming Elections</h2>
    <div class="elections-container">
      <!-- Loop through each upcoming election and display its information -->
      <?php foreach ($upcoming_elections as $election): ?>
      <div class="election-card upcoming">
        <div class="election-header">
          <div class="election-title"><?php echo htmlspecialchars($election['title']); ?></div>
          <div class="election-status status-upcoming">Upcoming</div>
        </div>
        <div class="election-details">
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-tag"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">Category</div>
              <div class="detail-value"><?php echo htmlspecialchars($election['categoryName']); ?></div>
            </div>
          </div>
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-building"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">Organization</div>
              <div class="detail-value"><?php echo $election['organizationName'] ? htmlspecialchars($election['organizationName']) : 'None'; ?></div>
            </div>
          </div>
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-calendar-day"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">Start Date</div>
              <div class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['start_time'])); ?></div>
            </div>
          </div>
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-calendar-times"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">End Date</div>
              <div class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['end_time'])); ?></div>
            </div>
          </div>
        </div>
        <div class="countdown">
          <div class="countdown-text">Starts in:</div>
          <!-- Countdown timer for the upcoming election -->
          <div class="countdown-timer" id="countdown-<?php echo $election['election_id']; ?>">
            Calculating...
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Display completed elections where student has voted -->
    <?php if (count($completed_elections) > 0): ?>
    <h2 style="margin-top: 30px;">Completed Elections</h2>
    <div class="elections-container">
      <!-- Loop through each completed election and display its information -->
      <?php foreach ($completed_elections as $election): ?>
      <div class="election-card completed">
        <div class="election-header">
          <div class="election-title"><?php echo htmlspecialchars($election['title']); ?></div>
          <div class="election-status status-completed">Completed</div>
        </div>
        <div class="election-details">
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-tag"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">Category</div>
              <div class="detail-value"><?php echo htmlspecialchars($election['categoryName']); ?></div>
            </div>
          </div>
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-building"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">Organization</div>
              <div class="detail-value"><?php echo $election['organizationName'] ? htmlspecialchars($election['organizationName']) : 'None'; ?></div>
            </div>
          </div>
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-calendar-day"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">Start Date</div>
              <div class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['start_time'])); ?></div>
            </div>
          </div>
          <div class="election-detail">
            <div class="detail-icon">
              <i class="fas fa-calendar-times"></i>
            </div>
            <div class="detail-content">
              <div class="detail-label">End Date</div>
              <div class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['end_time'])); ?></div>
            </div>
          </div>
        </div>
        <div class="election-actions">
          <button class="action-btn completed-btn" disabled>
            <i class="fas fa-check-circle"></i> Already Voted
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <!-- Display message if no elections are available -->
    <?php if (count($active_elections) === 0 && count($upcoming_elections) === 0 && count($completed_elections) === 0): ?>
    <div class="election-card">
      <div class="no-elections">
        <i class="fas fa-calendar-times"></i>
        <h3>No Elections Available</h3>
        <p>There are no active or upcoming elections available for your department and organization at the moment. Please check back later.</p>
      </div>
    </div>
    <?php endif; ?>
  </main>

  <!-- Voting Modal - Popup window for casting votes -->
  <div id="votingModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h3 class="modal-title" id="modalElectionTitle">Vote Now</h3>
        <!-- Close button for the modal -->
        <button class="close-modal" onclick="closeVotingModal()">&times;</button>
      </div>
      <div class="modal-body" id="modalElectionContent">
        <!-- The voting form will be loaded here dynamically -->
      </div>
    </div>
  </div>

  <!-- Face Verification Modal -->
  <div id="faceVerificationModal" class="modal">
    <div class="modal-content">
      <div class="modal-header-centered">
        <h3 class="modal-title">Face Verification</h3>
        <button class="close-modal-centered" onclick="closeFaceVerificationModal()">&times;</button>
      </div>
      <div class="modal-body">
        <div class="face-verification-content">
          <p>Please look at the camera for automatic verification</p>
          
          <div class="video-container">
            <video id="verificationVideo" autoplay playsinline></video>
            <canvas id="verificationCanvas" style="display:none;"></canvas>
          </div>
          
          <div class="verification-info">
            <p><small>Automatic verification in progress. Please keep your face visible.</small></p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Face Not Detected Modal -->
  <div id="faceNotDetectedModal" class="modal">
    <div class="modal-content">
      <div class="modal-header-centered">
        <h3 class="modal-title">Verification Failed</h3>
        <button class="close-modal-centered" onclick="closeFaceNotDetectedModal()">&times;</button>
      </div>
      <div class="modal-body">
        <div class="face-not-detected-modal">
          <div class="verification-icon">
            <i class="fas fa-user-slash"></i>
          </div>
          <h3>Unable to Verify</h3>
          <p>We couldn't detect your face clearly. Please ensure:</p>
          <ul class="verification-tips">
            <li>Good lighting on your face</li>
            <li>Camera is at eye level</li>
            <li>No obstructions (glasses, masks, etc.)</li>
          </ul>
          <div class="verification-actions">
            <button class="btn-retry" onclick="retryFaceVerification()">Try Again</button>
            <button class="btn-secondary" onclick="closeFaceNotDetectedModal()">Cancel</button>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
// Enhanced Face Verification Service with Exponential Backoff
class FaceVerificationService {
    constructor() {
        this.maxVerificationAttempts = 10;
        this.baseDelay = 1000; // 1 second base delay
        this.maxDelay = 10000; // 10 seconds maximum delay
        this.currentAttempts = 0;
        this.isVerifying = false;
        this.verificationInterval = null;
    }

    async startAutoVerification() {
        this.currentAttempts = 0;
        this.isVerifying = true;
        
        while (this.isVerifying && this.currentAttempts < this.maxVerificationAttempts) {
            try {
                this.currentAttempts++;
                showVerificationStatus('info', `Verification attempt ${this.currentAttempts}/${this.maxVerificationAttempts}...`);
                
                const success = await this.attemptAutoVerification();
                
                if (success) {
                    // Verification successful, break out of loop
                    this.isVerifying = false;
                    return true;
                }
                
                // If not successful, wait before next attempt with exponential backoff
                const delay = this.calculateBackoffDelay(this.currentAttempts);
                await this.sleep(delay);
                
            } catch (error) {
                console.error('Verification attempt failed:', error);
                
                // On server errors, use longer backoff
                const delay = this.calculateBackoffDelay(this.currentAttempts, true);
                await this.sleep(delay);
            }
        }
        
        // If we reach here, verification failed
        this.isVerifying = false;
        
        if (this.currentAttempts >= this.maxVerificationAttempts) {
            showVerificationStatus('error', 'Maximum attempts reached. Please try again.');
            setTimeout(() => {
                showFaceNotDetectedModal();
            }, 1500);
        }
        
        return false;
    }

    calculateBackoffDelay(attempt, isServerError = false) {
        if (isServerError) {
            // Longer backoff for server errors (5, 10, 15 seconds...)
            return Math.min(this.baseDelay * attempt * 2, this.maxDelay);
        }
        
        // Exponential backoff with jitter: 1s, 2s, 4s, 8s...
        const exponentialDelay = this.baseDelay * Math.pow(2, attempt - 1);
        const jitter = Math.random() * 1000; // Add up to 1 second jitter
        return Math.min(exponentialDelay + jitter, this.maxDelay);
    }

    async attemptAutoVerification() {
        const video = document.getElementById('verificationVideo');
        const canvas = document.getElementById('verificationCanvas');
        const context = canvas.getContext('2d');

        // Set canvas dimensions to match video
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;

        // Flip the canvas to remove mirror effect when capturing
        context.translate(canvas.width, 0);
        context.scale(-1, 1);
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        
        try {
            const blob = await new Promise(resolve => {
                canvas.toBlob(resolve, 'image/jpeg', 0.8);
            });
            
            const formData = new FormData();
            formData.append('face_image', blob, 'verification_image.jpg');
            
            // CRITICAL: Use student ID for verification
            const studentId = getStudentId();
            if (!studentId) {
                showVerificationStatus('error', 'Authentication error: Student ID not found');
                return false;
            }
            
            formData.append('student_id', studentId);
            
            const response = await fetch(`${API_BASE_URL}/verify-face`, {
                method: 'POST',
                body: formData
            });
            
            if (response.status === 429) {
                // Rate limited - use longer backoff
                showVerificationStatus('warning', 'Server busy, slowing down verification...');
                throw new Error('Rate limited');
            }
            
            if (response.status === 503) {
                // Server busy - use longer backoff
                showVerificationStatus('warning', 'Server temporarily unavailable, retrying...');
                throw new Error('Server busy');
            }
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            
            // UPDATED: Check both success AND verified fields
            if (data.success && data.verified) {
                // SECURITY CHECK: Verify the returned student ID matches our expected student
                if (data.student_id != studentId) {
                    showVerificationStatus('error', 'Security verification failed');
                    return false;
                }
                
                this.isVerifying = false;
                window.verifiedStudent = data;
                
                showVerificationStatus('success', `Identity verified! Welcome ${data.firstname}`);
                
                setTimeout(() => {
                    closeFaceVerificationModal();
                    loadBallotForm(currentElectionId);
                }, 1000);
                
                return true;
                
            } else {
                // UPDATED: Handle verification failure properly
                showVerificationStatus('error', data.message || 'Verification failed');
                return false;
            }
            
        } catch (error) {
            if (error.message.includes('Rate limited') || error.message.includes('Server busy')) {
                // Re-throw these to trigger exponential backoff
                throw error;
            }
            
            showVerificationStatus('error', `Connection error: ${error.message}`);
            return false;
        }
    }

    stopVerification() {
        this.isVerifying = false;
        this.currentAttempts = 0;
        if (this.verificationInterval) {
            clearInterval(this.verificationInterval);
            this.verificationInterval = null;
        }
    }

    sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
}

// Initialize the verification service
const faceVerificationService = new FaceVerificationService();

// Global variables for face verification
let verificationStream = null;
let isFaceVerified = false;
let currentElectionId = null;
let currentStudentId = null;
window.verifiedStudent = null;

// API Configuration
const API_BASE_URL = 'https://deep-face-production-989a.up.railway.app';

// Function to get the logged-in student's ID from PHP session
function getStudentId() {
  // Method 1: Get from data attribute
  const idElement = document.querySelector('[data-student-id]');
  if (idElement) {
    const id = idElement.getAttribute('data-student-id');
    return id;
  }
  
  // Method 2: Get from PHP session
  const sessionId = '<?php echo isset($student_id) ? $student_id : ""; ?>';
  if (sessionId) {
    return sessionId;
  }
  
  showToast('Authentication error: Could not identify student', 'error');
  return null;
}

// Function to get the logged-in student's email from PHP session
function getStudentEmail() {
  // Method 1: Get from data attribute
  const emailElement = document.querySelector('[data-student-email]');
  if (emailElement) {
    const email = emailElement.getAttribute('data-student-email');
    return email;
  }
  
  // Method 2: Get from PHP session
  const sessionEmail = '<?php echo isset($_SESSION["username"]) ? $_SESSION["username"] : ""; ?>';
  if (sessionEmail) {
    return sessionEmail;
  }
  
  showToast('Authentication error: Could not identify student', 'error');
  return null;
}

// Function to show toast notifications
function showToast(message, type = 'info') {
  const toast = document.getElementById('toast');
  toast.textContent = message;
  toast.className = `toast ${type} show`;
  
  setTimeout(() => {
    toast.classList.remove('show');
  }, 4000);
}

// Function to show verification status
function showVerificationStatus(type, message) {
  const existingStatus = document.querySelector('.verification-status');
  if (existingStatus) {
    existingStatus.remove();
  }
  
  const statusDiv = document.createElement('div');
  statusDiv.className = `verification-status ${type}`;
  
  let icon = 'info-circle';
  if (type === 'success') icon = 'check-circle';
  if (type === 'error') icon = 'exclamation-circle';
  if (type === 'warning') icon = 'exclamation-triangle';
  
  statusDiv.innerHTML = `
    <i class="fas fa-${icon}"></i>
    ${message}
  `;
  statusDiv.style.display = 'block';
  
  const videoContainer = document.querySelector('.video-container');
  if (videoContainer) {
    videoContainer.appendChild(statusDiv);
  }
  
  if (type !== 'success') {
    setTimeout(() => {
      if (statusDiv.parentNode) {
        statusDiv.remove();
      }
    }, 3000);
  }
}

// Function to retry face verification
function retryFaceVerification() {
  closeFaceNotDetectedModal();
  setTimeout(() => {
    if (window.currentStudentId) {
      // Reset the service and start again
      faceVerificationService.stopVerification();
      startFaceVerification(window.currentStudentId);
    }
  }, 500);
}

// Function to update countdown timers
function updateCountdowns() {
  <?php foreach (array_merge($active_elections, $upcoming_elections) as $election): ?>
  (function() {
    const electionId = <?php echo $election['election_id']; ?>;
    const endTime = new Date("<?php echo $election['end_time']; ?>").getTime();
    const startTime = new Date("<?php echo $election['start_time']; ?>").getTime();
    const now = new Date().getTime();
    const isActive = now >= startTime && now <= endTime;
    
    let distance, message;
    
    if (isActive) {
      distance = endTime - now;
      message = "Time remaining: ";
    } else {
      distance = startTime - now;
      message = "Starts in: ";
    }
    
    if (distance < 0) {
      document.getElementById("countdown-" + electionId).innerHTML = "Election ended";
      return;
    }
    
    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
    
    let countdownText = "";
    if (days > 0) countdownText += days + "d ";
    if (hours > 0 || days > 0) countdownText += hours + "h ";
    if (minutes > 0 || hours > 0 || days > 0) countdownText += minutes + "m ";
    countdownText += seconds + "s";
    
    document.getElementById("countdown-" + electionId).innerHTML = countdownText;
  })();
  <?php endforeach; ?>
}

// Update countdowns every second to keep them current
setInterval(updateCountdowns, 1000);
updateCountdowns();

// SECURED: Function to open the voting modal
function openVotingModal(electionId) {
  // Get the CURRENT logged-in student's ID
  const studentId = getStudentId();
  
  if (!studentId) {
    showToast('Authentication error: Please log in again', 'error');
    return;
  }
  
  // Store both election ID and student ID
  currentElectionId = electionId;
  currentStudentId = studentId;
  
  // Reset verification state
  isFaceVerified = false;
  window.verifiedStudent = null;
  
  // Start face verification for THIS student
  startFaceVerification(studentId);
}

// ENHANCED: Function to start face verification with security checks
async function startFaceVerification(studentId) {
  if (!studentId) {
    showToast('Authentication error: Student ID not found', 'error');
    return;
  }
  
  window.currentStudentId = studentId;
  
  try {
    // Show verification modal
    document.getElementById('faceVerificationModal').style.display = 'flex';
    showVerificationStatus('info', 'Starting secure verification...');
    
    // First, check if this student has face enrollment
    const enrollmentCheck = await checkFaceEnrollment(studentId);
    if (!enrollmentCheck.enrolled) {
      showVerificationStatus('error', 'No face enrollment found. Please contact administrator.');
      setTimeout(() => {
        closeFaceVerificationModal();
      }, 3000);
      return;
    }
    
    // Access camera
    verificationStream = await navigator.mediaDevices.getUserMedia({ 
      video: { 
        width: 640, 
        height: 480,
        facingMode: 'user'
      } 
    });
    
    const video = document.getElementById('verificationVideo');
    video.srcObject = verificationStream;
    
    video.style.transform = 'scaleX(-1)';
    
    video.onloadedmetadata = () => {
      showVerificationStatus('info', 'Camera active. Verifying identity...');
      setTimeout(() => {
        // Start the enhanced verification service
        faceVerificationService.startAutoVerification();
      }, 1000);
    };
    
  } catch (err) {
    showVerificationStatus('error', 'Camera access denied. Please allow camera permissions.');
    setTimeout(() => {
      showFaceNotDetectedModal();
    }, 2000);
  }
}

// ENHANCED: Check face enrollment with better error handling
async function checkFaceEnrollment(studentId) {
  const maxRetries = 3;
  let lastError;
  
  for (let attempt = 1; attempt <= maxRetries; attempt++) {
    try {
      const response = await fetch(`${API_BASE_URL}/check-face-enrollment?student_id=${encodeURIComponent(studentId)}`);
      
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      
      const data = await response.json();
      
      if (data.success && data.enrolled) {
        return data;
      } else {
        showToast('No face enrollment found. Please contact administrator.', 'error');
        return data;
      }
    } catch (error) {
      lastError = error;
      
      if (attempt < maxRetries) {
        // Wait before retrying (1s, 2s, 4s...)
        const delay = 1000 * Math.pow(2, attempt - 1);
        await new Promise(resolve => setTimeout(resolve, delay));
        continue;
      }
    }
  }
  
  showToast('Error checking face enrollment status', 'error');
  return { success: false, enrolled: false, error: lastError?.message };
}

// Function to show face not detected modal
function showFaceNotDetectedModal() {
  closeFaceVerificationModal();
  document.getElementById('faceNotDetectedModal').style.display = 'flex';
}

// Function to close face not detected modal
function closeFaceNotDetectedModal() {
  document.getElementById('faceNotDetectedModal').style.display = 'none';
}

// Function to close face verification modal
function closeFaceVerificationModal() {
  // Stop the verification service
  faceVerificationService.stopVerification();
  
  closeVerificationCamera();
  document.getElementById('faceVerificationModal').style.display = 'none';
}

// Function to close verification camera
function closeVerificationCamera() {
  if (verificationStream) {
    verificationStream.getTracks().forEach(track => track.stop());
    verificationStream = null;
  }
}

// Function to load ballot form after successful verification
function loadBallotForm(electionId) {
  document.getElementById('votingModal').style.display = 'flex';
  document.getElementById('modalElectionContent').innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 48px;"></i><p>Loading voting form...</p></div>';
  
  fetch(`ballot.php?election_id=${electionId}&modal=true`)
    .then(response => response.text())
    .then(html => {
      document.getElementById('modalElectionContent').innerHTML = html;
      
      // Set up event listeners after the ballot form is loaded
      setupBallotForm();
    })
    .catch(error => {
      document.getElementById('modalElectionContent').innerHTML = `
        <div style="text-align: center; padding: 40px; color: #f44336;">
          <i class="fas fa-exclamation-triangle" style="font-size: 48px;"></i>
          <p>Error loading voting form: ${error.message}</p>
          <button class="action-btn" onclick="loadBallotForm(${electionId})">Try Again</button>
        </div>
      `;
    });
}

// Function to set up the ballot form event listeners
function setupBallotForm() {
  // Add click handlers to all candidate cards
  const candidateCards = document.querySelectorAll('.candidate-card');
  candidateCards.forEach(card => {
    // Remove any existing event listeners
    card.replaceWith(card.cloneNode(true));
  });
  
  // Re-select the cards after cloning
  const newCandidateCards = document.querySelectorAll('.candidate-card');
  newCandidateCards.forEach(card => {
    card.addEventListener('click', function() {
      const positionId = this.getAttribute('data-position-id');
      selectCandidate(this, positionId);
    });
  });
  
  // Set up the submit button
  const submitBtn = document.querySelector('.submit-btn');
  if (submitBtn) {
    submitBtn.onclick = function(e) {
      e.preventDefault();
      showConfirmationModal();
    };
  }
}

// Function to handle when a candidate is selected
function selectCandidate(card, positionId) {
  // Find all candidates for this position
  const allCandidates = document.querySelectorAll(`.candidate-card[data-position-id="${positionId}"]`);
  
  // Deselect all candidates in this position
  allCandidates.forEach(candidate => {
    candidate.classList.remove('selected');
  });
  
  // Select the clicked candidate
  card.classList.add('selected');
  
  // Update the radio button
  const radio = card.querySelector('input[type="radio"]');
  if (radio) {
    radio.checked = true;
  }
}

// Function to show confirmation modal
function showConfirmationModal() {
  // Check if all positions with candidates have been voted for
  const positionSections = document.querySelectorAll('.position-section');
  let allVoted = true;
  let positionsWithCandidates = 0;
  let positionsVoted = 0;
  
  positionSections.forEach(section => {
    // Check if this position has candidates
    const hasCandidates = section.querySelector('.candidates-container') !== null;
    
    if (hasCandidates) {
      positionsWithCandidates++;
      const hasSelection = section.querySelector('input[type="radio"]:checked');
      if (hasSelection) {
        positionsVoted++;
      } else {
        allVoted = false;
      }
    }
  });
  
  // If there are positions with candidates but none are voted for, show error
  if (positionsWithCandidates > 0 && positionsVoted === 0) {
    showToast('Please vote for at least one position before submitting.', 'error');
    return;
  }
  
  // If there are positions with candidates but not all are voted for, ask for confirmation
  if (positionsWithCandidates > 0 && !allVoted) {
    if (!confirm('You have not voted for all positions. Are you sure you want to submit your vote?')) {
      return;
    }
  }
  
  // If there are no positions with candidates at all
  if (positionsWithCandidates === 0) {
    showToast('There are no candidates available for voting in this election.', 'error');
    return;
  }
  
  // Create confirmation modal
  const modalHTML = `
    <div id="confirmationModal" class="modal">
      <div class="modal-content confirmation-modal-content">
        <div class="modal-header confirmation-modal-header">
          <h3 class="modal-title">Confirm Your Vote</h3>
          <button class="close-modal confirmation-close-modal">&times;</button>
        </div>
        <div class="modal-body">
          <div class="confirmation-content">
            <p class="confirmation-instruction">Please review your selections before submitting:</p>
            <div class="vote-summary">
              <div class="vote-summary-header">Your Votes</div>
              <div id="voteSummaryContent" class="vote-summary-content"></div>
            </div>
            <p class="confirmation-note">
              <strong>Note:</strong> Once confirmed, your vote cannot be changed.
            </p>
          </div>
          <div class="confirmation-actions">
            <button type="button" class="cancel-btn confirmation-cancel-btn">
              <i class="fas fa-arrow-left"></i> Back to Voting
            </button>
            <button type="button" class="confirm-vote-btn">
              <i class="fas fa-check"></i> Confirm & Submit Vote
            </button>
          </div>
        </div>
      </div>
    </div>
  `;
  
  document.body.insertAdjacentHTML('beforeend', modalHTML);
  
  // Set up event listeners for the new modal
  const confirmationModal = document.getElementById('confirmationModal');
  const closeBtn = confirmationModal.querySelector('.confirmation-close-modal');
  const cancelBtn = confirmationModal.querySelector('.confirmation-cancel-btn');
  const confirmBtn = confirmationModal.querySelector('.confirm-vote-btn');
  
  closeBtn.onclick = hideConfirmationModal;
  cancelBtn.onclick = hideConfirmationModal;
  confirmBtn.onclick = submitVoteFinal;
  
  // Show the modal
  confirmationModal.style.display = 'flex';
  
  // Populate vote summary
  const summary = document.getElementById('voteSummaryContent');
  summary.innerHTML = '';
  
  const votedPositions = document.querySelectorAll('input[type="radio"]:checked');
  
  if (votedPositions.length === 0) {
    summary.innerHTML = '<div class="no-votes-message">No positions voted</div>';
  } else {
    votedPositions.forEach(radio => {
      const candidateCard = radio.closest('.candidate-card');
      const candidateName = candidateCard.querySelector('.candidate-name').textContent;
      const positionName = candidateCard.closest('.position-section').querySelector('h3').textContent;
      
      const summaryItem = document.createElement('div');
      summaryItem.className = 'vote-summary-item';
      summaryItem.innerHTML = `
        <span class="position-name">${positionName}</span>
        <span class="candidate-name">${candidateName}</span>
      `;
      summary.appendChild(summaryItem);
    });
  }
  
  // Show message if not all positions were voted
  if (positionsWithCandidates > positionsVoted) {
    const notVotedMessage = document.createElement('div');
    notVotedMessage.className = 'not-voted-message';
    notVotedMessage.innerHTML = `<i class="fas fa-exclamation-circle"></i> You did not vote for ${positionsWithCandidates - positionsVoted} position(s)`;
    summary.appendChild(notVotedMessage);
  }
  
  // Close modal when clicking outside
  confirmationModal.addEventListener('click', function(e) {
    if (e.target === confirmationModal) {
      hideConfirmationModal();
    }
  });
}

// Function to hide confirmation modal
function hideConfirmationModal() {
  const modal = document.getElementById('confirmationModal');
  if (modal) {
    modal.remove();
  }
}

// Function to submit the vote after confirmation
function submitVoteFinal() {
    const form = document.getElementById('ballot-form');
    const formData = new FormData(form);
    const confirmBtn = document.querySelector('.confirm-vote-btn');
    
    // Show loading state
    confirmBtn.disabled = true;
    confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    
    fetch('ballot.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            return response.text().then(text => {
                let errorMessage = `HTTP ${response.status}`;
                
                // Try to parse as JSON for structured error
                try {
                    const errorData = JSON.parse(text);
                    errorMessage = errorData.message || errorMessage;
                } catch (e) {
                    // If not JSON, use the text directly
                    if (text) {
                        errorMessage = text;
                    }
                }
                
                throw new Error(errorMessage);
            });
        }
        
        // If response is OK, parse as JSON
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Show success message
            showToast('✓ ' + data.message, 'success');
            
            // Close modals and reload page
            hideConfirmationModal();
            closeVotingModal();
            
            // Reload page after a short delay to show updated status
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            // Show error message from server
            let errorMsg = data.message || 'Unknown error occurred';
            if (data.errors && data.errors.length > 0) {
                errorMsg += '\n' + data.errors.join('\n');
            }
            showToast('✗ ' + errorMsg, 'error');
            
            // Re-enable the button
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = '<i class="fas fa-check"></i> Confirm & Submit Vote';
        }
    })
    .catch(error => {
        let errorMsg = 'Error submitting vote. ';
        
        // Provide more specific error messages
        if (error.message.includes('500')) {
            errorMsg += 'Server error. Please contact administrator.';
        } else if (error.message.includes('400')) {
            errorMsg += 'Invalid request. Please try again.';
        } else if (error.message.includes('NetworkError')) {
            errorMsg += 'Network error. Please check your connection.';
        } else {
            errorMsg += error.message;
        }
        
        showToast('✗ ' + errorMsg, 'error');
        
        // Re-enable the button
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = '<i class="fas fa-check"></i> Confirm & Submit Vote';
    });
}

// Function to close the voting modal
function closeVotingModal() {
  document.getElementById('votingModal').style.display = 'none';
}

// Close the modal when clicking outside of it
window.addEventListener('click', function(e) {
  if (e.target === document.getElementById('votingModal')) {
    closeVotingModal();
  }
});

// Prevent the modal from closing when clicking inside the modal content
document.addEventListener('DOMContentLoaded', function() {
  const modal = document.getElementById('votingModal');
  if (modal) {
    const modalContent = modal.querySelector('.modal-content');
    if (modalContent) {
      modalContent.addEventListener('click', function(e) {
        e.stopPropagation();
      });
    }
  }
});

function toggleSidebar() {
  document.querySelector("aside").classList.toggle("active");
}

// Check API connection on page load
async function checkAPIStatus() {
  try {
    const response = await fetch(`${API_BASE_URL}/health`);
    if (response.ok) {
      // API is healthy
    } else {
      showToast('Warning: Unable to connect to verification service', 'error');
    }
  } catch (error) {
    showToast('Warning: Unable to connect to verification service', 'error');
  }
}

// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
  // Check API status
  checkAPIStatus();
  
  // Check face enrollment for current student
  const studentId = getStudentId();
  if (studentId) {
    checkFaceEnrollment(studentId);
  }
});

// Utility function to format date
function formatDate(dateString) {
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
}
</script>
</body>
</html>