<?php

// Database connection
include '../../database.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ========================
// Set timezone
// ========================
date_default_timezone_set('Asia/Manila'); 
$current_time = date('Y-m-d H:i:s');
$conn->query("SET time_zone = '+08:00'"); 

// ========================
// Fetch stats
// ========================

// ===== Accurate Election Counts =====
$total_elections = $conn->query("SELECT COUNT(*) AS total FROM elections")->fetch_assoc()['total'];

$active_elections = $conn->query("
    SELECT COUNT(*) AS total 
    FROM elections 
    WHERE start_time <= '$current_time' AND end_time >= '$current_time'
")->fetch_assoc()['total'];

$upcoming_elections = $conn->query("
    SELECT COUNT(*) AS total 
    FROM elections 
    WHERE start_time > '$current_time'
")->fetch_assoc()['total'];

$finished_elections = $conn->query("
    SELECT COUNT(*) AS total 
    FROM elections 
    WHERE end_time < '$current_time'
")->fetch_assoc()['total'];

// Total candidates
$total_candidates = 0;
$res = $conn->query("SELECT COUNT(*) AS total FROM candidates");
if ($res && $row = $res->fetch_assoc()) {
    $total_candidates = $row['total'];
}

// Pending applications
$pending_applications = 0;
$res = $conn->query("SELECT COUNT(*) AS total FROM candidates WHERE status = 'pending'");
if ($res && $row = $res->fetch_assoc()) {
    $pending_applications = $row['total'];
}

// Registered voters (students)
$total_voters = 0;
$res = $conn->query("SELECT COUNT(*) AS total FROM student");
if ($res && $row = $res->fetch_assoc()) {
    $total_voters = $row['total'];
}

// ========================
// Department Voting Statistics
// ========================
$department_stats = [];

// Get all departments
$dept_res = $conn->query("SELECT department_ID, departmentName, departmentCode FROM department");
while ($dept = $dept_res->fetch_assoc()) {
    $dept_id = $dept['department_ID'];
    $dept_name = $dept['departmentName'];
    $dept_code = $dept['departmentCode'];
    
    // Count total students in this department
    $total_students_res = $conn->query("SELECT COUNT(*) as total FROM student WHERE department_ID = $dept_id");
    $total_students = $total_students_res->fetch_assoc()['total'];
    
    // Count students who have voted in this department
    $voted_students_res = $conn->query("
        SELECT COUNT(DISTINCT s.id) as voted 
        FROM student s 
        INNER JOIN votes v ON s.id = v.voter_id 
        WHERE s.department_ID = $dept_id
    ");
    $voted_students = $voted_students_res->fetch_assoc()['voted'];
    
    // Calculate percentage
    $percentage = $total_students > 0 ? round(($voted_students / $total_students) * 100, 1) : 0;
    
    $department_stats[] = [
        'name' => $dept_name,
        'code' => $dept_code,
        'total_students' => $total_students,
        'voted_students' => $voted_students,
        'percentage' => $percentage
    ];
}

// ========================
// Recent activity (latest 5 elections + candidates)
// ========================
$activities = [];

// Elections
$res = $conn->query("SELECT title, start_time FROM elections ORDER BY election_id DESC LIMIT 5");
while ($row = $res->fetch_assoc()) {
    $activities[] = [
        'type' => 'election',
        'description' => $row['title'],
        'date' => $row['start_time']
    ];
}

// Candidates
$res = $conn->query("SELECT firstname, lastname, candidate_ID FROM candidates ORDER BY candidate_ID DESC LIMIT 5");
while ($row = $res->fetch_assoc()) {
    $activities[] = [
        'type' => 'candidate',
        'description' => $row['firstname'] . " " . $row['lastname'],
        'date' => date("Y-m-d H:i:s")
    ];
}

// ========================
// All activities for modal
// ========================
$all_activities = [];

// All Elections
$res = $conn->query("SELECT title, start_time FROM elections ORDER BY election_id DESC");
while ($row = $res->fetch_assoc()) {
    $all_activities[] = [
        'type' => 'election',
        'description' => $row['title'],
        'date' => $row['start_time']
    ];
}

// All Candidates
$res = $conn->query("SELECT firstname, lastname, candidate_ID FROM candidates ORDER BY candidate_ID DESC");
while ($row = $res->fetch_assoc()) {
    $all_activities[] = [
        'type' => 'candidate',
        'description' => $row['firstname'] . " " . $row['lastname'],
        'date' => date("Y-m-d H:i:s")
    ];
}

// Sort all activities by date (newest first)
usort($all_activities, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

// Get top performing departments
usort($department_stats, function($a, $b) {
    return $b['percentage'] - $a['percentage'];
});
$top_departments = array_slice($department_stats, 0, 3);

// Calculate overall voting percentage
$total_all_students = array_sum(array_column($department_stats, 'total_students'));
$total_all_voted = array_sum(array_column($department_stats, 'voted_students'));
$overall_percentage = $total_all_students > 0 ? round(($total_all_voted / $total_all_students) * 100, 1) : 0;

$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Votex - Admin Dashboard</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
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
      z-index: 100;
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

    aside {
    font-size: 14px; /* adjust until it fits */
    white-space: nowrap;
}



    main {
      flex: 1;
      padding: 30px;
      overflow-y: auto;
      opacity: 0;
      transform: translateY(20px);
      animation: fadeInUp 0.8s ease-out forwards;
    }

    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .dashboard-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
      opacity: 0;
      animation: fadeIn 0.8s ease-out 0.2s forwards;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }

    h1 {
      color: #1a237e;
      font-size: 32px;
      font-weight: 700;
    }

    .user-info {
      display: flex;
      align-items: center;
      gap: 15px;
      background: white;
      padding: 12px 20px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .user-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: #3f51b5;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 600;
    }

    .user-details h3 {
      font-size: 16px;
      margin-bottom: 2px;
    }

    .user-details p {
      font-size: 13px;
      color: #9e9e9e;
    }

    /* Stats Grid */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .stat-card {
      background: white;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
      display: flex;
      align-items: center;
      gap: 15px;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      border-left: 4px solid transparent;
      opacity: 0;
      transform: translateY(20px);
      animation: cardSlideIn 0.6s ease-out forwards;
    }

    .stat-card:nth-child(1) { animation-delay: 0.1s; }
    .stat-card:nth-child(2) { animation-delay: 0.2s; }
    .stat-card:nth-child(3) { animation-delay: 0.3s; }
    .stat-card:nth-child(4) { animation-delay: 0.4s; }
    .stat-card:nth-child(5) { animation-delay: 0.5s; }

    @keyframes cardSlideIn {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .stat-card:hover {
      transform: translateY(-8px) scale(1.02);
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
    }

    .stat-card.elections { border-left-color: #1a237e; }
    .stat-card.active { border-left-color: #2196f3; }
    .stat-card.upcoming { border-left-color: #ff9800; }
    .stat-card.finished { border-left-color: #4caf50; }
    .stat-card.pending { border-left-color: #f44336; }

    .stat-icon {
      width: 60px;
      height: 60px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      color: white;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .stat-icon.elections {
      background: linear-gradient(135deg, #1a237e, #534bae);
    }

    .stat-icon.active {
      background: linear-gradient(135deg, #2196f3, #64b5f6);
    }

    .stat-icon.upcoming {
      background: linear-gradient(135deg, #ff9800, #ffb74d);
    }

    .stat-icon.finished {
      background: linear-gradient(135deg, #4caf50, #81c784);
    }

    .stat-icon.pending {
      background: linear-gradient(135deg, #f44336, #e57373);
    }

    .stat-content {
      flex: 1;
    }

    .stat-number {
      font-size: 2rem;
      font-weight: bold;
      color: #1a237e;
      margin-bottom: 5px;
    }

    .stat-label {
      color: #666;
      font-size: 0.9rem;
    }

    /* Content Grid */
    .content-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 30px;
      margin-bottom: 30px;
      opacity: 0;
      transform: translateY(20px);
      animation: fadeInUp 0.8s ease-out 0.5s forwards;
    }

    .activity-feed, .voting-stats {
      background: white;
      padding: 25px;
      border-radius: 12px;
      box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
      min-height: 500px;
    }

    .section-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 15px;
      border-bottom: 1px solid #e8eaf6;
    }

    .section-title {
      color: #1a237e;
      font-size: 1.3rem;
      font-weight: 600;
    }

    .view-all {
      color: #2196f3;
      font-size: 0.9rem;
      text-decoration: none;
      font-weight: 500;
      transition: color 0.3s;
    }

    .view-all:hover {
      color: #0d47a1;
    }

    .activity-item {
      display: flex;
      align-items: flex-start;
      padding: 16px;
      margin-bottom: 12px;
      border-radius: 10px;
      background: #f8f9ff;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      border-left: 4px solid transparent;
      opacity: 0;
      transform: translateX(-10px);
      animation: slideInLeft 0.5s ease-out forwards;
    }

    .activity-item:nth-child(1) { animation-delay: 0.6s; }
    .activity-item:nth-child(2) { animation-delay: 0.7s; }
    .activity-item:nth-child(3) { animation-delay: 0.8s; }
    .activity-item:nth-child(4) { animation-delay: 0.9s; }
    .activity-item:nth-child(5) { animation-delay: 1.0s; }

    @keyframes slideInLeft {
      from {
        opacity: 0;
        transform: translateX(-10px);
      }
      to {
        opacity: 1;
        transform: translateX(0);
      }
    }

    .activity-item:hover {
      background: #e8eaf6;
      transform: translateX(8px) scale(1.02);
    }

    .activity-item.election {
      border-left-color: #1a237e;
    }

    .activity-item.candidate {
      border-left-color: #2196f3;
    }

    .activity-icon {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 15px;
      flex-shrink: 0;
      color: white;
      font-size: 1.1rem;
      box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
    }

    .activity-icon.election {
      background: linear-gradient(135deg, #1a237e, #534bae);
    }

    .activity-icon.candidate {
      background: linear-gradient(135deg, #2196f3, #64b5f6);
    }

    .activity-content {
      flex: 1;
    }

    .activity-description {
      margin-bottom: 6px;
      color: #333;
      font-weight: 500;
      line-height: 1.4;
    }

    .activity-date {
      color: #666;
      font-size: 0.85rem;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .activity-date i {
      color: #2196f3;
    }

    .no-activity {
      text-align: center;
      padding: 40px 20px;
      color: #666;
    }

    .no-activity i {
      font-size: 3rem;
      margin-bottom: 15px;
      color: #bdbdbd;
    }

    /* Voting Overview */
    .voting-overview {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
      margin-bottom: 25px;
      opacity: 0;
      transform: translateY(20px);
      animation: fadeInUp 0.8s ease-out 0.3s forwards;
    }

    .overall-voting-card {
      background: linear-gradient(135deg, #1a237e, #3949ab);
      color: white;
      border-radius: 16px;
      padding: 25px;
      box-shadow: 0 8px 25px rgba(26, 35, 126, 0.3);
      position: relative;
      overflow: hidden;
    }

    .overall-voting-card::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -20%;
      width: 200px;
      height: 200px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
    }

    .overall-voting-card::after {
      content: '';
      position: absolute;
      bottom: -30%;
      left: -10%;
      width: 150px;
      height: 150px;
      background: rgba(255, 255, 255, 0.05);
      border-radius: 50%;
    }

    .overall-title {
      font-size: 1rem;
      margin-bottom: 15px;
      opacity: 0.9;
    }

    .overall-percentage {
      font-size: 3.5rem;
      font-weight: 700;
      margin-bottom: 10px;
      line-height: 1;
    }

    .overall-subtitle {
      font-size: 0.9rem;
      opacity: 0.8;
      margin-bottom: 15px;
    }

    .voting-progress {
      height: 12px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 6px;
      overflow: hidden;
      margin: 20px 0;
      position: relative;
    }

    .voting-progress-fill {
      height: 100%;
      background: linear-gradient(90deg, #4caf50, #81c784);
      border-radius: 6px;
      width: 0%;
      animation: progressFill 2s ease-out forwards;
      position: relative;
    }

    .voting-progress-fill::after {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
      animation: shimmer 2s infinite;
    }

    @keyframes progressFill {
      0% {
        width: 0%;
      }
      100% {
        width: var(--progress-width, 0%);
      }
    }

    @keyframes shimmer {
      0% { transform: translateX(-100%); }
      100% { transform: translateX(100%); }
    }

    .voting-stats-numbers {
      display: flex;
      justify-content: space-between;
      margin-top: 10px;
    }

    .stat-number-item {
      text-align: center;
    }

    .stat-number-large {
      font-size: 1.5rem;
      font-weight: 700;
    }

    .stat-number-label {
      font-size: 0.8rem;
      opacity: 0.8;
    }

    .top-departments-card {
      background: white;
      border-radius: 16px;
      padding: 25px;
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }

    .top-departments-title {
      font-size: 1.1rem;
      color: #1a237e;
      margin-bottom: 20px;
      font-weight: 600;
    }

    .top-department-item {
      display: flex;
      align-items: center;
      padding: 12px 0;
      border-bottom: 1px solid #f0f0f0;
    }

    .top-department-item:last-child {
      border-bottom: none;
    }

    .department-rank {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      background: #e8eaf6;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 600;
      color: #1a237e;
      margin-right: 15px;
      font-size: 0.9rem;
    }

    .department-rank-1 {
      background: linear-gradient(135deg, #FFD700, #FFEC8B);
      color: #8B7500;
    }

    .department-rank-2 {
      background: linear-gradient(135deg, #C0C0C0, #E8E8E8);
      color: #696969;
    }

    .department-rank-3 {
      background: linear-gradient(135deg, #CD7F32, #E8B882);
      color: #8B4513;
    }

    .top-department-info {
      flex: 1;
    }

    .top-department-name {
      font-weight: 600;
      color: #333;
      margin-bottom: 4px;
    }

    .top-department-code {
      font-size: 0.8rem;
      color: #666;
    }

    .top-department-percentage {
      font-weight: 700;
      color: #1a237e;
      font-size: 1.1rem;
    }

    /* Percentage Cards */
    .percentage-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 20px;
      margin-bottom: 25px;
    }

    .percentage-card {
      background: white;
      border-radius: 16px;
      padding: 20px;
      box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      position: relative;
      overflow: hidden;
      opacity: 0;
      transform: scale(0.9);
      animation: cardScaleIn 0.6s ease-out forwards;
    }

    .percentage-card:nth-child(1) { animation-delay: 0.4s; }
    .percentage-card:nth-child(2) { animation-delay: 0.5s; }
    .percentage-card:nth-child(3) { animation-delay: 0.6s; }
    .percentage-card:nth-child(4) { animation-delay: 0.7s; }

    @keyframes cardScaleIn {
      0% {
        opacity: 0;
        transform: scale(0.9);
      }
      70% {
        transform: scale(1.02);
      }
      100% {
        opacity: 1;
        transform: scale(1);
      }
    }

    .percentage-card:hover {
      transform: translateY(-8px) scale(1.02);
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
    }

    .percentage-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, #2196f3, #1976d2);
    }

    .percentage-card.high::before {
      background: linear-gradient(90deg, #4caf50, #2e7d32);
    }

    .percentage-card.medium::before {
      background: linear-gradient(90deg, #ff9800, #f57c00);
    }

    .percentage-card.low::before {
      background: linear-gradient(90deg, #f44336, #c62828);
    }

    .percentage-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 15px;
    }

    .dept-name-large {
      font-weight: 600;
      color: #1a237e;
      font-size: 1.1rem;
    }

    .dept-code-badge {
      background: #e3f2fd;
      color: #1976d2;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 600;
    }

    .percentage-circle-svg {
      position: relative;
      width: 100px;
      height: 100px;
      margin: 0 auto;
    }

    .percentage-circle-svg svg {
      transform: rotate(-90deg);
      width: 100px;
      height: 100px;
    }

    .progress-bg {
      fill: none;
      stroke: #e8eaf6;
      stroke-width: 8;
    }

    .progress-circle {
      fill: none;
      stroke-width: 8;
      stroke-linecap: round;
      transform-origin: center;
      transition: stroke-dashoffset 1.5s cubic-bezier(0.4, 0, 0.2, 1);
      stroke-dasharray: 282.6;
      stroke-dashoffset: 282.6;
    }

    .percentage-card.high .progress-circle {
      stroke: #10b981;
    }

    .percentage-card.medium .progress-circle {
      stroke: #f59e0b;
    }

    .percentage-card.low .progress-circle {
      stroke: #ef4444;
    }

    .percentage-text {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      text-align: center;
      z-index: 2;
      pointer-events: none;
      width: 100%;
    }

    .percentage-value {
      font-size: 1.5rem;
      font-weight: bold;
      color: #333;
      line-height: 1;
      display: block;
    }

    .percentage-symbol {
      font-size: 0.8rem;
      margin-left: 2px;
    }

    .percentage-label {
      font-size: 0.7rem;
      color: #666;
      margin-top: 2px;
      display: block;
    }

    .voting-details {
      display: flex;
      justify-content: space-between;
      margin-top: 15px;
      padding-top: 15px;
      border-top: 1px solid #e8eaf6;
    }

    .detail-item {
      text-align: center;
    }

    .detail-value {
      font-size: 1.2rem;
      font-weight: 600;
      color: #1a237e;
    }

    .detail-label {
      font-size: 0.8rem;
      color: #666;
      margin-top: 4px;
    }

    .progress-indicator {
      display: flex;
      align-items: center;
      justify-content: center;
      margin-top: 10px;
      gap: 8px;
    }

    .indicator-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: #e0e0e0;
    }

    .indicator-dot.active {
      background: #2196f3;
    }

    .percentage-card.high .indicator-dot.active {
      background: #4caf50;
    }

    .percentage-card.medium .indicator-dot.active {
      background: #ff9800;
    }

    .percentage-card.low .indicator-dot.active {
      background: #f44336;
    }

    /* Modal Styles */
    .modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.8);
      z-index: 2000;
      opacity: 0;
      transition: opacity 0.3s ease;
      overflow-y: auto;
    }

    .modal.active {
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 1;
    }

    .modal-content {
      background: white;
      border-radius: 16px;
      box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
      width: 90%;
      max-width: 1000px;
      max-height: 90vh;
      overflow: hidden;
      position: relative;
      margin: 20px auto;
      transform: scale(0.9);
      transition: transform 0.3s ease;
    }

    .modal.active .modal-content {
      transform: scale(1);
    }

    .modal-header {
      background: linear-gradient(135deg, #1a237e, #3949ab);
      color: white;
      padding: 25px 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      position: relative;
    }

    .modal-title {
      font-size: 1.5rem;
      font-weight: 600;
      margin: 0;
    }

    .close-modal {
      background: none;
      border: none;
      color: white;
      font-size: 1.5rem;
      cursor: pointer;
      padding: 8px;
      border-radius: 50%;
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background 0.3s;
      position: absolute;
      right: 20px;
      top: 20px;
    }

    .close-modal:hover {
      background: rgba(255, 255, 255, 0.2);
    }

    .modal-body {
      padding: 30px;
      max-height: calc(90vh - 100px);
      overflow-y: auto;
    }

    /* Chart Modal Specific */
    .chart-container-modal {
      height: 500px;
      width: 100%;
      margin-top: 10px;
    }

    /* Bar Graph Styles */
    .bar-graph-container {
      margin-top: 30px;
      padding: 20px;
      background: #f8f9ff;
      border-radius: 12px;
      border: 1px solid #e8eaf6;
    }

    .bar-graph-title {
      font-size: 1.2rem;
      font-weight: 600;
      color: #1a237e;
      margin-bottom: 20px;
      text-align: center;
    }

    .bar-graph {
      height: 400px;
      width: 100%;
    }

    /* Activities Modal Specific */
    .activities-modal .modal-content {
      max-width: 800px;
    }

    .activities-list {
      display: flex;
      flex-direction: column;
      gap: 15px;
      max-height: 60vh;
      overflow-y: auto;
      padding-right: 10px;
    }

    .activity-item-modal {
      display: flex;
      align-items: flex-start;
      padding: 20px;
      background: #f8f9ff;
      border-radius: 12px;
      border-left: 4px solid transparent;
      transition: transform 0.3s ease;
    }

    .activity-item-modal:hover {
      transform: translateX(5px);
    }

    .activity-item-modal.election {
      border-left-color: #1a237e;
    }

    .activity-item-modal.candidate {
      border-left-color: #2196f3;
    }

    .activity-icon-modal {
      width: 50px;
      height: 50px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 20px;
      flex-shrink: 0;
      color: white;
      font-size: 1.3rem;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .activity-icon-modal.election {
      background: linear-gradient(135deg, #1a237e, #534bae);
    }

    .activity-icon-modal.candidate {
      background: linear-gradient(135deg, #2196f3, #64b5f6);
    }

    .activity-content-modal {
      flex: 1;
    }

    .activity-description-modal {
      margin-bottom: 8px;
      color: #333;
      font-weight: 500;
      line-height: 1.4;
      font-size: 1.1rem;
    }

    .activity-date-modal {
      color: #666;
      font-size: 0.9rem;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .activity-date-modal i {
      color: #2196f3;
    }

    .no-activities-modal {
      text-align: center;
      padding: 60px 20px;
      color: #666;
    }

    .no-activities-modal i {
      font-size: 4rem;
      margin-bottom: 20px;
      color: #bdbdbd;
    }

    .no-activities-modal p {
      font-size: 1.2rem;
      margin: 0;
    }

    /* Sidebar Overlay for Mobile */
    .sidebar-overlay {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0,0,0,0.5);
      z-index: 999;
    }

    .sidebar-overlay.active {
      display: block;
    }

    /* Hamburger Menu */
    .hamburger {
      display: none;
      position: sticky;
      top: 0px;
      left: 15px;
      font-size: 24px;
      background: #1a237e;
      color: white;
      padding: 10px 12px;
      border-radius: 0px 0px 5px 5px;
      cursor: pointer;
      z-index: 1100;
      transition: all 0.3s ease;
    }

    .hamburger:hover {
      background: #1a237e;
    }

    /* Responsive adjustments */
    @media (max-width: 1200px) {
      .content-grid {
        gap: 20px;
      }
      
      .stats-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 768px) {
      body {
        flex-direction: column;
      }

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

      .dashboard-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
      }
      
      .stats-grid {
        grid-template-columns: 1fr;
      }
      
      .content-grid {
        grid-template-columns: 1fr;
      }
      
      .voting-overview {
        grid-template-columns: 1fr;
      }
      
      .percentage-cards {
        grid-template-columns: 1fr;
      }
      
      .modal-content {
        width: 95%;
        margin: 20px;
      }
      
      .modal-header {
        padding: 20px;
      }
      
      .modal-title {
        font-size: 1.3rem;
      }
      
      .modal-body {
        padding: 20px;
      }
      
      .chart-container-modal {
        height: 400px;
      }
      
      .bar-graph {
        height: 300px;
      }
      
      .activity-item-modal {
        padding: 15px;
      }
      
      .activity-icon-modal {
        width: 40px;
        height: 40px;
        font-size: 1.1rem;
        margin-right: 15px;
      }
    }

    @media (max-width: 480px) {
      .modal-content {
        width: 98%;
        margin: 10px;
      }
      
      .modal-header {
        padding: 15px;
      }
      
      .modal-body {
        padding: 15px;
      }
      
      .chart-container-modal {
        height: 300px;
      }
      
      .bar-graph {
        height: 250px;
      }
    }
  </style>
</head>
<body>
  
    <!-- Chart Modal -->
  <div class="modal chart-modal" id="chartModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3 class="modal-title">Department Voting Statistics - Detailed View</h3>
        <button class="close-modal" onclick="closeModal('chartModal')">
          <i class="fas fa-times"></i>
        </button>
      </div>
      <div class="modal-body">
        <!-- First Chart - Voting Percentage -->
        <div class="chart-container-modal">
          <canvas id="chartModalContainer"></canvas>
        </div>
        
        <!-- Bar Graph Section - Student Counts -->
        <div class="bar-graph-container">
          <h3 class="bar-graph-title">Voting Participation by Department</h3>
          <div class="chart-container-modal">
            <canvas id="barGraphContainer"></canvas>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Activities Modal -->
  <div class="modal activities-modal" id="activitiesModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3 class="modal-title">All Recent Activities</h3>
        <button class="close-modal" onclick="closeModal('activitiesModal')">
          <i class="fas fa-times"></i>
        </button>
      </div>
      <div class="modal-body">
        <div class="activities-list" id="activitiesList">
          <?php if (!empty($all_activities)): ?>
            <?php foreach ($all_activities as $activity): ?>
              <div class="activity-item-modal <?php echo $activity['type']; ?>">
                <div class="activity-icon-modal <?php echo $activity['type']; ?>">
                  <i class="fas fa-<?php echo $activity['type'] === 'election' ? 'vote-yea' : 'user'; ?>"></i>
                </div>
                <div class="activity-content-modal">
                  <div class="activity-description-modal">
                    <?php if ($activity['type'] === 'election'): ?>
                      New election created: <strong><?php echo $activity['description']; ?></strong>
                    <?php else: ?>
                      New candidate application: <strong><?php echo $activity['description']; ?></strong>
                    <?php endif; ?>
                  </div>
                  <div class="activity-date-modal">
                    <i class="far fa-clock"></i>
                    <?php echo date('M j, Y g:i A', strtotime($activity['date'])); ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="no-activities-modal">
              <i class="far fa-folder-open"></i>
              <p>No activities found</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Sidebar Overlay -->
  <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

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
        <a href="../Election Management/election_Management.php"><i class="fas fa-chart-line"></i> Election Management</a>
        <a href="../Candidate Management/candidate_Management.php"><i class="fas fa-users"></i> Candidate Management</a>
        <a href="../Organization Management/organization_Management.php"><i class="fas fa-sitemap"></i> Organization Management</a>
        <a href="../Voter Management/voter_Management.php"><i class="fas fa-user-friends"></i> Voters Management</a>
        <a href="../Result Admin/result_Admin.php"><i class="fas fa-chart-bar"></i> Result Management</a>
      </nav>
    </div>
    <div>
      <a href="../about.php"><i class="fas fa-info-circle"></i>About</a>
      <a href="adminlogout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </aside>

  <!-- Main content area -->
  <main>
    <div class="dashboard-header">
      <h1>Admin Dashboard</h1>
      <div class="user-info">
        <div class="user-avatar">
          A
        </div>
        <div class="user-details">
          <h3>Admin User</h3>
          <p>Administrator</p>
        </div>
      </div>
    </div>
    
    <!-- Statistics Overview -->
    <div class="stats-grid">
      <div class="stat-card elections">
        <div class="stat-icon elections">
          <i class="fas fa-vote-yea"></i>
        </div>
        <div class="stat-content">
          <div class="stat-number"><?php echo $total_elections; ?></div>
          <div class="stat-label">Total Elections</div>
        </div>
      </div>
      
      <div class="stat-card active">
        <div class="stat-icon active">
          <i class="fas fa-play-circle"></i>
        </div>
        <div class="stat-content">
          <div class="stat-number"><?php echo $active_elections; ?></div>
          <div class="stat-label">Active Elections</div>
        </div>
      </div>
      
      <div class="stat-card upcoming">
        <div class="stat-icon upcoming">
          <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
          <div class="stat-number"><?php echo $upcoming_elections; ?></div>
          <div class="stat-label">Upcoming Elections</div>
        </div>
      </div>
      
      <div class="stat-card finished">
        <div class="stat-icon finished">
          <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-content">
          <div class="stat-number"><?php echo $finished_elections; ?></div>
          <div class="stat-label">Finished Elections</div>
        </div>
      </div>
      
      <div class="stat-card pending">
        <div class="stat-icon pending">
          <i class="fas fa-user-plus"></i>
        </div>
        <div class="stat-content">
          <div class="stat-number"><?php echo $pending_applications; ?></div>
          <div class="stat-label">Pending Applications</div>
        </div>
      </div>
    </div>
    
    <!-- Voting Overview Section -->
    <div class="voting-overview">
      <div class="overall-voting-card">
        <div class="overall-title">Overall Voting Progress</div>
        <div class="overall-percentage"><?php echo $overall_percentage; ?>%</div>
        <div class="overall-subtitle">Total Students Participation</div>
        <!-- Progress Bar Added Back -->
        <div class="voting-progress">
          <div class="voting-progress-fill" style="--progress-width: <?php echo $overall_percentage; ?>%"></div>
        </div>
        <div class="voting-stats-numbers">
          <div class="stat-number-item">
            <div class="stat-number-large"><?php echo $total_all_voted; ?></div>
            <div class="stat-number-label">Voted</div>
          </div>
          <div class="stat-number-item">
            <div class="stat-number-large"><?php echo $total_all_students; ?></div>
            <div class="stat-number-label">Total</div>
          </div>
          <div class="stat-number-item">
            <div class="stat-number-large"><?php echo $total_all_students - $total_all_voted; ?></div>
            <div class="stat-number-label">Remaining</div>
          </div>
        </div>
      </div>
      
      <div class="top-departments-card">
        <div class="top-departments-title">Top Performing Departments</div>
        <?php if (!empty($top_departments)): ?>
          <?php foreach ($top_departments as $index => $dept): ?>
            <div class="top-department-item">
              <div class="department-rank department-rank-<?php echo $index + 1; ?>">
                <?php echo $index + 1; ?>
              </div>
              <div class="top-department-info">
                <div class="top-department-name"><?php echo $dept['name']; ?></div>
                <div class="top-department-code"><?php echo $dept['code']; ?></div>
              </div>
              <div class="top-department-percentage"><?php echo $dept['percentage']; ?>%</div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="no-activity">
            <i class="far fa-chart-bar"></i>
            <p>No department data available</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
    
    <!-- Content Grid for Recent Activity and Voting Statistics -->
    <div class="content-grid">
      <!-- Updated Recent Activity -->
      <div class="activity-feed">
        <div class="section-header">
          <h2 class="section-title">Recent Activity</h2>
          <a href="#" class="view-all" onclick="openModal('activitiesModal'); return false;">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <?php if (!empty($activities)): ?>
          <?php foreach ($activities as $activity): ?>
            <div class="activity-item <?php echo $activity['type']; ?>">
              <div class="activity-icon <?php echo $activity['type']; ?>">
                <i class="fas fa-<?php echo $activity['type'] === 'election' ? 'vote-yea' : 'user'; ?>"></i>
              </div>
              <div class="activity-content">
                <div class="activity-description">
                  <?php if ($activity['type'] === 'election'): ?>
                    New election created: <strong><?php echo $activity['description']; ?></strong>
                  <?php else: ?>
                    New candidate application: <strong><?php echo $activity['description']; ?></strong>
                  <?php endif; ?>
                </div>
                <div class="activity-date">
                  <i class="far fa-clock"></i>
                  <?php echo date('M j, Y g:i A', strtotime($activity['date'])); ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="no-activity">
            <i class="far fa-folder-open"></i>
            <p>No recent activity</p>
          </div>
        <?php endif; ?>
      </div>
      
      <!-- Enhanced Department Voting Statistics -->
      <div class="voting-stats">
        <div class="section-header">
          <h2 class="section-title">Department Voting Statistics</h2>
          <a href="#" class="view-all" onclick="openChartModal(); return false;">View Details <i class="fas fa-arrow-right"></i></a>
        </div>
        
        <!-- Percentage Cards -->
        <div class="percentage-cards">
          <?php if (!empty($department_stats)): ?>
            <?php foreach ($department_stats as $dept): 
              $cardClass = '';
              if ($dept['percentage'] >= 70) {
                $cardClass = 'high';
              } elseif ($dept['percentage'] >= 40) {
                $cardClass = 'medium';
              } else {
                $cardClass = 'low';
              }
            ?>
              <div class="percentage-card <?php echo $cardClass; ?>">
                <div class="percentage-header">
                  <div class="dept-name-large"><?php echo $dept['name']; ?></div>
                  <div class="dept-code-badge"><?php echo $dept['code']; ?></div>
                </div>
                
                <!-- Dynamic percentage circle with actual department data -->
                <div class="percentage-circle-svg">
                  <svg viewBox="0 0 100 100">
                    <circle class="progress-bg" cx="50" cy="50" r="45"></circle>
                    <circle class="progress-circle" cx="50" cy="50" r="45" 
                            data-percentage="<?php echo $dept['percentage']; ?>"></circle>
                  </svg>
                  <div class="percentage-text">
                    <span class="percentage-value"><?php echo $dept['percentage']; ?></span>
                    <span class="percentage-symbol">%</span>
                    <span class="percentage-label">Voted</span>
                  </div>
                </div>
                
                <div class="voting-details">
                  <div class="detail-item">
                    <div class="detail-value"><?php echo $dept['voted_students']; ?></div>
                    <div class="detail-label">Voted</div>
                  </div>
                  <div class="detail-item">
                    <div class="detail-value"><?php echo $dept['total_students']; ?></div>
                    <div class="detail-label">Total</div>
                  </div>
                  <div class="detail-item">
                    <div class="detail-value"><?php echo $dept['total_students'] - $dept['voted_students']; ?></div>
                    <div class="detail-label">Remaining</div>
                  </div>
                </div>
                
                <div class="progress-indicator">
                  <?php 
                  $dots = 5;
                  $activeDots = round(($dept['percentage'] / 100) * $dots);
                  for ($i = 0; $i < $dots; $i++): 
                  ?>
                    <div class="indicator-dot <?php echo $i < $activeDots ? 'active' : ''; ?>"></div>
                  <?php endfor; ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="no-activity">
              <i class="far fa-chart-bar"></i>
              <p>No department data available</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>

<script>
  // Initialize circular progress on page load
  document.addEventListener('DOMContentLoaded', function() {
      const progressCircles = document.querySelectorAll('.progress-circle');
      
      progressCircles.forEach(circle => {
          const percentage = parseInt(circle.getAttribute('data-percentage'));
          const circumference = 282.6; // 2 * π * 45
          const offset = circumference - (percentage / 100) * circumference;
          
          // Set initial value
          circle.style.strokeDashoffset = offset;
          
          // Add transition for smooth animation
          circle.style.transition = 'stroke-dashoffset 1.5s cubic-bezier(0.4, 0, 0.2, 1)';
      });
  });

  // Modal Functions
  function openModal(modalId) {
      const modal = document.getElementById(modalId);
      modal.classList.add('active');
      document.body.style.overflow = 'hidden';
  }

  function closeModal(modalId) {
      const modal = document.getElementById(modalId);
      modal.classList.remove('active');
      document.body.style.overflow = '';
  }

  // Chart Modal Function
  function openChartModal() {
      openModal('chartModal');
      // Use a small timeout to ensure the modal is fully rendered before initializing charts
      setTimeout(() => {
          initializeChartModal();
          initializeBarGraph();
      }, 300);
  }

  function initializeChartModal() {
      const canvas = document.getElementById('chartModalContainer');
      console.log('Chart canvas:', canvas);
      
      if (!canvas) {
          console.error('Chart canvas not found!');
          return;
      }
      
      // Ensure it's a canvas element
      if (canvas.tagName !== 'CANVAS') {
          console.error('chartModalContainer is not a canvas element:', canvas.tagName);
          return;
      }
      
      // Clear any existing chart
      if (window.chartModalInstance) {
          window.chartModalInstance.destroy();
      }
      
      // Extract department data for chart
      const departmentNames = <?php echo json_encode(array_column($department_stats, 'name')); ?>;
      const departmentPercentages = <?php echo json_encode(array_column($department_stats, 'percentage')); ?>;
      const departmentColors = departmentPercentages.map(p => {
          if (p >= 70) return '#10b981';
          if (p >= 40) return '#f59e0b';
          return '#ef4444';
      });

      console.log('Department data:', departmentNames, departmentPercentages);

      try {
          const ctx = canvas.getContext('2d');
          if (!ctx) {
              console.error('Could not get 2D context from canvas');
              return;
          }
          
          window.chartModalInstance = new Chart(ctx, {
              type: 'bar',
              data: {
                  labels: departmentNames,
                  datasets: [{
                      label: 'Voting Percentage %',
                      data: departmentPercentages,
                      backgroundColor: departmentColors,
                      borderColor: departmentColors.map(color => color),
                      borderWidth: 2,
                      borderRadius: 8,
                      borderSkipped: false,
                  }]
              },
              options: {
                  responsive: true,
                  maintainAspectRatio: false,
                  plugins: {
                      legend: {
                          display: false
                      },
                      title: {
                          display: true,
                          text: 'Voting Percentage by Department',
                          font: {
                              size: 16,
                              weight: 'bold'
                          },
                          padding: 20
                      },
                      tooltip: {
                          callbacks: {
                              label: function(context) {
                                  return `Voting: ${context.parsed.y}%`;
                              }
                          }
                      }
                  },
                  scales: {
                      y: {
                          beginAtZero: true,
                          max: 100,
                          ticks: {
                              callback: function(value) {
                                  return value + '%';
                              },
                              font: {
                                  size: 12
                              }
                          },
                          grid: {
                              color: 'rgba(0,0,0,0.1)'
                          },
                          title: {
                              display: true,
                              text: 'Voting Percentage',
                              font: {
                                  size: 14,
                                  weight: 'bold'
                              }
                          }
                      },
                      x: {
                          grid: {
                              display: false
                          },
                          ticks: {
                              font: {
                                  size: 11
                              }
                          },
                          title: {
                              display: true,
                              text: 'Departments',
                              font: {
                                  size: 14,
                                  weight: 'bold'
                              }
                          }
                      }
                  },
                  animation: {
                      duration: 1000,
                      easing: 'easeOutQuart'
                  }
              }
          });
          console.log('Chart initialized successfully');
      } catch (error) {
          console.error('Error initializing chart:', error);
      }
  }

  // Bar Graph Function
  function initializeBarGraph() {
      const canvas = document.getElementById('barGraphContainer');
      console.log('Bar graph canvas:', canvas);
      
      if (!canvas) {
          console.error('Bar graph canvas not found!');
          return;
      }
      
      // Ensure it's a canvas element
      if (canvas.tagName !== 'CANVAS') {
          console.error('barGraphContainer is not a canvas element:', canvas.tagName);
          return;
      }
      
      // Clear any existing chart
      if (window.barGraphInstance) {
          window.barGraphInstance.destroy();
      }
      
      // Extract department data for bar graph
      const departmentNames = <?php echo json_encode(array_column($department_stats, 'name')); ?>;
      const departmentVoted = <?php echo json_encode(array_column($department_stats, 'voted_students')); ?>;
      const departmentTotal = <?php echo json_encode(array_column($department_stats, 'total_students')); ?>;
      
      console.log('Bar graph data:', departmentNames, departmentVoted, departmentTotal);
      
      // Calculate remaining students
      const departmentRemaining = departmentTotal.map((total, index) => total - departmentVoted[index]);
      
      // Create gradient colors
      const votedColor = 'rgba(76, 175, 80, 0.8)';
      const remainingColor = 'rgba(158, 158, 158, 0.6)';

      try {
          const ctx = canvas.getContext('2d');
          if (!ctx) {
              console.error('Could not get 2D context from bar graph canvas');
              return;
          }
          
          window.barGraphInstance = new Chart(ctx, {
              type: 'bar',
              data: {
                  labels: departmentNames,
                  datasets: [
                      {
                          label: 'Voted Students',
                          data: departmentVoted,
                          backgroundColor: votedColor,
                          borderColor: '#4caf50',
                          borderWidth: 1,
                          borderRadius: 4,
                      },
                      {
                          label: 'Remaining Students',
                          data: departmentRemaining,
                          backgroundColor: remainingColor,
                          borderColor: '#9e9e9e',
                          borderWidth: 1,
                          borderRadius: 4,
                      }
                  ]
              },
              options: {
                  responsive: true,
                  maintainAspectRatio: false,
                  plugins: {
                      legend: {
                          display: true,
                          position: 'top',
                          labels: {
                              font: {
                                  size: 12
                              }
                          }
                      },
                      title: {
                          display: false
                      },
                      tooltip: {
                          callbacks: {
                              label: function(context) {
                                  const label = context.dataset.label || '';
                                  const value = context.parsed.y;
                                  const total = context.datasetIndex === 0 ? 
                                      departmentTotal[context.dataIndex] : 
                                      departmentRemaining[context.dataIndex] + departmentVoted[context.dataIndex];
                                  const percentage = ((value / total) * 100).toFixed(1);
                                  return `${label}: ${value} students (${percentage}%)`;
                              }
                          }
                      }
                  },
                  scales: {
                      y: {
                          beginAtZero: true,
                          stacked: false,
                          ticks: {
                              font: {
                                  size: 12
                              }
                          },
                          grid: {
                              color: 'rgba(0,0,0,0.1)'
                          },
                          title: {
                              display: true,
                              text: 'Number of Students',
                              font: {
                                  size: 14,
                                  weight: 'bold'
                              }
                          }
                      },
                      x: {
                          stacked: false,
                          grid: {
                              display: false
                          },
                          ticks: {
                              font: {
                                  size: 11
                              }
                          },
                          title: {
                              display: true,
                              text: 'Departments',
                              font: {
                                  size: 14,
                                  weight: 'bold'
                              }
                          }
                      }
                  },
                  animation: {
                      duration: 1000,
                      easing: 'easeOutQuart'
                  }
              }
          });
          console.log('Bar graph initialized successfully');
      } catch (error) {
          console.error('Error initializing bar graph:', error);
      }
  }

  // Close modal when clicking outside
  document.addEventListener('click', function(event) {
      if (event.target.classList.contains('modal')) {
          closeModal(event.target.id);
      }
  });

  // Close modal with Escape key
  document.addEventListener('keydown', function(event) {
      if (event.key === 'Escape') {
          const modals = document.querySelectorAll('.modal.active');
          modals.forEach(modal => {
              closeModal(modal.id);
          });
      }
  });

  // Sidebar functionality
  function toggleSidebar() {
      const sidebar = document.querySelector('aside');
      const overlay = document.querySelector('.sidebar-overlay');
      sidebar.classList.toggle('active');
      overlay.classList.toggle('active');
  }

  // Reinitialize charts when window is resized
  window.addEventListener('resize', function() {
      if (window.chartModalInstance && document.getElementById('chartModal').classList.contains('active')) {
          setTimeout(() => {
              initializeChartModal();
              initializeBarGraph();
          }, 100);
      }
  });
</script>
</body>
</html>