<?php
// Database connection
include '../../database.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_all'])) {
        $delete_sql = "DELETE FROM student";
        if ($conn->query($delete_sql)) {
            $delete_message = "All students have been deleted successfully!";
        } else {
            $delete_message = "Error deleting students: " . $conn->error;
        }
    } elseif (isset($_POST['delete_student'])) {
        $student_id = intval($_POST['student_id']);
        $delete_sql = "DELETE FROM student WHERE id = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("i", $student_id);
        if ($stmt->execute()) {
            $delete_message = "Student deleted successfully!";
        } else {
            $delete_message = "Error deleting student: " . $conn->error;
        }
    }
}

// Get filter parameters
$year_filter = isset($_GET['year_filter']) ? $_GET['year_filter'] : '';
$dept_filter = isset($_GET['dept_filter']) ? $_GET['dept_filter'] : '';
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'id';
$sort_order = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'DESC';

// Build the query with filters and sorting
$students_query = "SELECT s.*, o.organizationName, d.departmentName 
                   FROM student s 
                   LEFT JOIN organizations o ON s.organization_ID = o.organization_ID 
                   LEFT JOIN department d ON s.department_ID = d.department_ID 
                   WHERE 1=1";

if (!empty($year_filter)) {
    $students_query .= " AND s.year_level = '" . $conn->real_escape_string($year_filter) . "'";
}

if (!empty($dept_filter)) {
    $students_query .= " AND d.departmentName = '" . $conn->real_escape_string($dept_filter) . "'";
}

$students_query .= " ORDER BY $sort_by $sort_order";

$students_result = $conn->query($students_query);

$students = [];
if ($students_result->num_rows > 0) {
    while($student = $students_result->fetch_assoc()) {
        $students[] = $student;
    }
}

// Get unique year levels and departments for filter dropdowns
$year_levels_query = "SELECT DISTINCT year_level FROM student ORDER BY year_level";
$year_levels_result = $conn->query($year_levels_query);
$year_levels = [];
if ($year_levels_result->num_rows > 0) {
    while($row = $year_levels_result->fetch_assoc()) {
        $year_levels[] = $row['year_level'];
    }
}

$departments_query = "SELECT DISTINCT d.departmentName 
                      FROM department d 
                      JOIN student s ON d.department_ID = s.department_ID 
                      ORDER BY d.departmentName";
$departments_result = $conn->query($departments_query);
$departments = [];
if ($departments_result->num_rows > 0) {
    while($row = $departments_result->fetch_assoc()) {
        $departments[] = $row['departmentName'];
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Votex - Voters Management</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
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
      padding: 20px 0;
      position: sticky;
      top: 0;
      height: 101vh;
      overflow-y: auto;
      width: 270px;
      box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
      transition: all 0.3s ease;
      font-size: small;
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
      transition: all 0.3s ease;
      opacity: 1;
      transform: translateY(0);
    }

    body.loaded main {
      animation: fadeInUp 0.6s ease-out;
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

    .page-header {
      margin-bottom: 2rem;
      transition: transform 0.3s ease;
    }

    .page-header h1 {
      color: #1a237e;
      margin-bottom: 0.5rem;
      font-size: 28px;
      font-weight: 700;
      transition: color 0.3s ease;
    }

    .page-description {
      color: #64748b;
      font-size: 1.1rem;
      line-height: 1.5;
      transition: color 0.3s ease;
    }

    .search-box {
      background: white;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      border: 1px solid #f1f5f9;
      margin-bottom: 2rem;
      transition: all 0.3s ease;
    }

    .search-input {
      position: relative;
    }

    .search-input input {
      width: 100%;
      padding: 12px 40px 12px 15px;
      border: 2px solid #e2e8f0;
      border-radius: 8px;
      font-size: 14px;
      transition: all 0.3s ease;
    }

    .search-input input:focus {
      outline: none;
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .search-input i {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #64748b;
      transition: color 0.3s ease;
    }

    .delete-all-container {
      display: flex;
      justify-content: flex-start;
      margin-bottom: 2rem;
      transition: transform 0.3s ease;
    }

    .delete-all-btn {
      background: #ef4444;
      color: white;
      border: none;
      padding: 12px 24px;
      border-radius: 8px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 8px;
      transition: all 0.3s ease;
      box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3);
    }

    .delete-all-btn:hover {
      background: #dc2626;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
    }

    .table-container {
      background: white;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
      padding: 25px;
      border: 1px solid #f1f5f9;
      transition: all 0.3s ease;
      overflow-x: auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th, td {
      padding: 16px;
      text-align: left;
      border-bottom: 1px solid #f1f5f9;
      transition: background-color 0.3s ease;
    }

    th {
      background: #f8fafc;
      font-weight: 700;
      color: #1e293b;
      font-size: 0.9rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      position: sticky;
      top: 0;
      transition: all 0.3s ease;
    }

    tr {
      transition: all 0.3s ease;
    }

    tr:hover {
      background: #f8fafc;
      transform: scale(1.01);
    }

    .student-name {
      font-weight: 600;
      color: #1e293b;
      font-size: 1rem;
      transition: color 0.3s ease;
    }

    .student-email {
      color: #64748b;
      font-size: 0.85rem;
      margin-top: 4px;
      transition: color 0.3s ease;
    }

    .action-btn {
      padding: 8px 16px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-size: 0.85rem;
      font-weight: 600;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .delete-btn {
      background: #ef4444;
      color: white;
    }

    .delete-btn:hover {
      background: #dc2626;
      box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
    }

    .no-data {
      text-align: center;
      padding: 60px 20px;
      color: #64748b;
      transition: all 0.3s ease;
    }

    .confirmation-modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.5);
      backdrop-filter: blur(4px);
      z-index: 1000;
      justify-content: center;
      align-items: center;
      opacity: 0;
      transition: opacity 0.3s ease;
    }

    .confirmation-modal.show {
      display: flex;
      opacity: 1;
    }

    .modal-content {
      background-color: white;
      border-radius: 16px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
      max-width: 500px;
      width: 90%;
      transform: scale(0.9) translateY(-20px);
      transition: all 0.3s ease;
    }

    .modal-header {
      display: flex;
      align-items: center;
      padding: 20px 25px;
      border-bottom: 1px solid #f1f5f9;
      background: #f8fafc;
      border-radius: 16px 16px 0 0;
      transition: background-color 0.3s ease;
    }

    .modal-header i {
      font-size: 24px;
      margin-right: 12px;
      color: #ef4444;
      transition: transform 0.3s ease;
    }

    .modal-header h3 {
      margin: 0;
      flex: 1;
      color: #1e293b;
      font-weight: 700;
    }

    .close-modal {
      font-size: 24px;
      cursor: pointer;
      color: #64748b;
      background: none;
      border: none;
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      transition: all 0.3s;
    }

    .modal-body {
      padding: 25px;
      transition: all 0.3s ease;
    }

    .modal-actions {
      display: flex;
      justify-content: flex-end;
      gap: 12px;
      padding: 20px 25px;
      border-top: 1px solid #f1f5f9;
      transition: all 0.3s ease;
    }

    .cancel-btn {
      padding: 12px 24px;
      border: 2px solid #e2e8f0;
      background: white;
      color: #475569;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s;
    }

    .confirm-delete-btn {
      padding: 12px 24px;
      border: none;
      background: #ef4444;
      color: white;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .message-alert {
      padding: 16px 20px;
      border-radius: 12px;
      margin-bottom: 2rem;
      display: flex;
      align-items: center;
      gap: 12px;
      border-left: 4px solid;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      transition: all 0.3s ease;
      transform: translateX(-100%);
      animation: slideInRight 0.5s ease forwards;
    }

    .alert-success {
      background: #f0fdf4;
      color: #166534;
      border-color: #22c55e;
    }

    .alert-error {
      background: #fef2f2;
      color: #991b1b;
      border-color: #ef4444;
    }

    .status-badge {
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      transition: all 0.3s ease;
    }

    .status-active {
      background: #f0fdf4;
      color: #166534;
      border: 1px solid #bbf7d0;
    }

    /* Additional styles for filters and sorting */
    .filters-container {
      display: flex;
      gap: 15px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }

    .filter-group {
      display: flex;
      flex-direction: column;
      gap: 5px;
    }

    .filter-group label {
      font-weight: 600;
      color: #475569;
      font-size: 0.9rem;
    }

    .filter-select {
      padding: 10px 12px;
      border: 2px solid #e2e8f0;
      border-radius: 8px;
      font-size: 14px;
      background-color: white;
      transition: all 0.3s ease;
      min-width: 180px;
    }

    .filter-select:focus {
      outline: none;
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .clear-filters-btn {
      background: #64748b;
      color: white;
      border: none;
      padding: 10px 16px;
      border-radius: 8px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 8px;
      transition: all 0.3s ease;
      align-self: flex-end;
      margin-top: 25px;
    }

    .clear-filters-btn:hover {
      background: #475569;
      transform: translateY(-1px);
    }

    .sortable-header {
      cursor: pointer;
      user-select: none;
      transition: all 0.2s ease;
      position: relative;
      padding-right: 20px !important;
    }

    .sortable-header:hover {
      background-color: #e2e8f0;
    }

    .sortable-header::after {
      content: "↕";
      position: absolute;
      right: 8px;
      top: 50%;
      transform: translateY(-50%);
      font-size: 12px;
      color: #94a3b8;
    }

    .sortable-header.asc::after {
      content: "↑";
      color: #3b82f6;
    }

    .sortable-header.desc::after {
      content: "↓";
      color: #3b82f6;
    }

    .active-filters {
      display: flex;
      gap: 10px;
      margin-bottom: 15px;
      flex-wrap: wrap;
    }

    .filter-tag {
      background: #e0f2fe;
      color: #0369a1;
      padding: 5px 12px;
      border-radius: 20px;
      font-size: 0.85rem;
      display: flex;
      align-items: center;
      gap: 5px;
    }

    .filter-tag button {
      background: none;
      border: none;
      color: #0369a1;
      cursor: pointer;
      font-size: 14px;
      display: flex;
      align-items: center;
    }

    .student-info {
      cursor: pointer;
      transition: all 0.2s ease;
      padding: 5px;
      border-radius: 4px;
    }

    .student-info:hover {
      background-color: #f1f5f9;
    }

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
      transition: all 0.3s ease;
    }

    @media (max-width: 768px) {
      .hamburger {
        display: block;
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

      .filters-container {
        flex-direction: column;
      }
      
      .filter-select {
        min-width: 100%;
      }
      
      .clear-filters-btn {
        align-self: stretch;
        justify-content: center;
        margin-top: 10px;
      }
    }
    
    .print-container {
    width: 100%;
    display: flex;
    justify-content: flex-end;
    margin-bottom: 10px;
}

.print-btn {
    background-color: #1A73E8; 
    color: #fff;
    padding: 10px 18px;
    border: none;
    border-radius: 6px;
    font-size: 14px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: 0.3s ease;
}

.print-btn:hover {
    background-color: #1669C1;
}
    
/* PRINT ONLY THE TABLE */
/* REMOVE PAGE MARGINS */
@page {
    margin: 0;
}

/* PRINT MODE START */
@media print {

    /* Reset page layout */
    html, body {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        background: #fff !important;
    }

    /* HIDE ALL NON-TABLE ELEMENTS */
    aside,
    nav,
    header,
    footer,
    .page-header,
    .search-box,
    .filters-container,
    .delete-all-container,
    .print-container,
    .message-alert,
    button,
    .action-btn,
    .delete-btn,
    .hamburger {
        display: none !important;
    }

    /* SHOW ONLY TABLE AREA */
    .table-container {
        display: block !important;
        position: static !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        background: #fff !important;
        box-shadow: none !important;
    }

    /* FIX TABLE PAGE BREAKING */
    table {
        width: 100% !important;
        border-collapse: collapse !important;
        page-break-inside: auto !important;
    }

    tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    th, td {
        padding: 10px !important;
        border: 1px solid #ddd !important;
    }

    /* REMOVE FIRST COLUMN + LAST COLUMN */
    th:first-child,
    td:first-child,
    th:last-child,
    td:last-child {
        display: none !important;
    }

    /* REMOVE CHECKBOXES */
    input[type="checkbox"] {
        display: none !important;
    }
}

/* === PRINT: make year-level badges plain text === */
@media print {
  /* Reset badge visuals and force simple inline text */
  .status-badge,
  .status-badge * {
    all: unset !important;            /* remove all visual styling from badge and children */
  }

  /* Now re-enable plain text behavior for the element */
  .status-badge {
    display: inline !important;
    white-space: nowrap !important;   /* keep "4TH YEAR" on one line */
    color: #000 !important;
    font-weight: 600 !important;      /* or 400 if you want normal weight */
    font-size: 12pt !important;       /* adjust size if needed */
    text-transform: none !important;
    padding: 0 !important;
    margin: 0 !important;
    border: none !important;
    background: none !important;
    box-shadow: none !important;
    border-radius: 0 !important;
  }

  /* Hide any <br> inside the badge (some badges use two lines) */
  .status-badge br {
    display: none !important;
  }

  /* If your badge uses pseudo elements, remove them too */
  .status-badge::before,
  .status-badge::after {
    content: none !important;
  }
}


    
  </style>
</head>
<body>  

<div class="hamburger" onclick="toggleSidebar()">
  <i class="fas fa-bars"></i>
</div>
  
<aside>
    <div>
      <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 3rem;">
        <img src="../../LOGO/sec-logo.png" alt="SEC Logo" style="height:48px;width:auto;">
        <span style="color: white; font-weight: bold; font-size: 16px;">VOTEX</span>
      </div>
    <nav>
      <a href="../Dashboard Admin/dashboard_Admin.php" class=""><i class="fas fa-home"></i> Dashboard</a>
      <a href="../Election Management/election_Management.php"><i class="fas fa-chart-line"></i> Election Management</a>
      <a href="../Candidate Management/candidate_Management.php"><i class="fas fa-users"></i> Candidate Management</a>
      <a href="../Organization Management/organization_Management.php"><i class="fas fa-sitemap"></i> Organization Management</a>
      <a href="../Voter Management/voter_Management.php" class="active"><i class="fas fa-user-friends"></i> Voters Management</a>
      <a href="../Result Admin/result_Admin.php"><i class="fas fa-chart-bar"></i> Result Management</a>
    </nav>
  </div>
  <div>
    <a href="../about.php"><i class="fas fa-info-circle"></i>About</a>
    <a href="studentlogout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</aside>

<main>
  <div class="page-header">
    <h1>Voters Management</h1>
    <p class="page-description">Manage and oversee all registered student voters in the system</p>
  </div>
  
  <div class="print-container">
    <button onclick="window.print()" class="print-btn">
        <i class="fa fa-print"></i> Print / Export PDF
    </button>
</div>
  
  <?php if (isset($delete_message)): ?>
    <div class="message-alert <?php echo strpos($delete_message, 'Error') === false ? 'alert-success' : 'alert-error'; ?>">
      <i class="fas <?php echo strpos($delete_message, 'Error') === false ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
      <?php echo htmlspecialchars($delete_message); ?>
    </div>
  <?php endif; ?>
  
  <!-- Filter Section -->
  <div class="filters-container">
    <div class="filter-group">
      <label for="yearFilter">Filter by Year Level</label>
      <select id="yearFilter" class="filter-select" onchange="applyFilters()">
        <option value="">All Year Levels</option>
        <?php foreach ($year_levels as $year): ?>
          <option value="<?php echo htmlspecialchars($year); ?>" <?php echo $year_filter === $year ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($year); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    
    <div class="filter-group">
      <label for="deptFilter">Filter by Department</label>
      <select id="deptFilter" class="filter-select" onchange="applyFilters()">
        <option value="">All Departments</option>
        <?php foreach ($departments as $dept): ?>
          <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo $dept_filter === $dept ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($dept); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    
    <button class="clear-filters-btn" onclick="clearFilters()">
      <i class="fas fa-times"></i>
      Clear Filters
    </button>
  </div>
  
  <!-- Active Filters Display -->
  <?php if (!empty($year_filter) || !empty($dept_filter)): ?>
    <div class="active-filters">
      <?php if (!empty($year_filter)): ?>
        <div class="filter-tag">
          Year Level: <?php echo htmlspecialchars($year_filter); ?>
          <button onclick="removeFilter('year_filter')"><i class="fas fa-times"></i></button>
        </div>
      <?php endif; ?>
      
      <?php if (!empty($dept_filter)): ?>
        <div class="filter-tag">
          Department: <?php echo htmlspecialchars($dept_filter); ?>
          <button onclick="removeFilter('dept_filter')"><i class="fas fa-times"></i></button>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  
  <div class="search-box">
    <div class="search-input">
      <input type="text" placeholder="Search students by name, email, or department..." id="searchInput">
      <i class="fas fa-search"></i>
    </div>
  </div>
  
  <div class="delete-all-container">
    <button class="delete-all-btn" onclick="showDeleteAllModal()">
      <i class="fas fa-trash-alt"></i>
      Delete All Students
    </button>
  </div>
  
  <div class="table-container">
    <?php if (!empty($students)): ?>
      <table>
        <thead>
          <tr>
            <th><input type="checkbox" id="selectAll" aria-label="Select all students"></th>
            <th class="sortable-header <?php echo $sort_by === 'firstName' ? ($sort_order === 'ASC' ? 'asc' : 'desc') : ''; ?>" 
                onclick="toggleSort('firstName')">Student Information</th>
            <th class="sortable-header <?php echo $sort_by === 'year_level' ? ($sort_order === 'ASC' ? 'asc' : 'desc') : ''; ?>" 
                onclick="toggleSort('year_level')">Year Level</th>
            <th class="sortable-header <?php echo $sort_by === 'departmentName' ? ($sort_order === 'ASC' ? 'asc' : 'desc') : ''; ?>" 
                onclick="toggleSort('departmentName')">Department</th>
            <th class="sortable-header <?php echo $sort_by === 'created_at' ? ($sort_order === 'ASC' ? 'asc' : 'desc') : ''; ?>" 
                onclick="toggleSort('created_at')">Registration Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $student): ?>
            <tr>
              <td><input type="checkbox" class="student-checkbox" value="<?php echo $student['id']; ?>"></td>
              <td>
                <div class="student-info" onclick="toggleStudentSort()">
                  <div class="student-name"><?php echo htmlspecialchars($student['firstName'] . ' ' . $student['lastName']); ?></div>
                  <div class="student-email"><?php echo htmlspecialchars($student['email']); ?></div>
                </div>
              </td>
              
              <td>
                <span class="status-badge status-active">
                  <?php echo htmlspecialchars($student['year_level']); ?>
                </span>
              </td>
              <td>
                <?php 
                $deptName = isset($student['departmentName']) ? $student['departmentName'] : 'Not assigned';
                echo htmlspecialchars($deptName ?: 'Not assigned');
                ?>
              </td>
              <td><?php echo date('M j, Y', strtotime($student['created_at'])); ?></td>
              <td>
                <?php
                $safeId = (int)$student['id'];
                $fullName = htmlspecialchars($student['firstName'] . ' ' . $student['lastName']);
                ?>
                <button 
                    class="action-btn delete-btn" 
                    onclick="showDeleteModalFromButton(this)" 
                    data-studentid="<?php echo $safeId; ?>"
                    data-studentname="<?php echo $fullName; ?>"
                >
                  <i class="fas fa-trash"></i> Delete
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <div class="no-data">
        <i class="fas fa-users-slash"></i>
        <h3>No Students Found</h3>
        <p>No students match your current filters. Try adjusting your search criteria.</p>
      </div>
    <?php endif; ?>
  </div>
</main>

<div id="deleteAllModal" class="confirmation-modal">
  <div class="modal-content">
    <div class="modal-header">
      <i class="fas fa-exclamation-triangle"></i>
      <h3>Delete All Students</h3>
      <span class="close-modal" onclick="closeDeleteAllModal()">&times;</span>
    </div>

    <div class="modal-body">
      <p><strong>⚠️ Critical Action: This cannot be undone!</strong></p>
      <p>You are about to delete all students from the system. This will permanently remove:</p>
      <ul style="margin: 15px 0; padding-left: 20px; color: #475569;">
        <li>All student voter records</li>
        <li>All associated voting data</li>
        <li>All registration information</li>
      </ul>
      <p><strong>This action is irreversible. Proceed with extreme caution.</strong></p>
    </div>

    <div class="modal-actions">
      <button type="button" class="cancel-btn" onclick="closeDeleteAllModal()">Cancel</button>
      <button type="button" class="confirm-delete-btn" onclick="confirmDeleteAll()">
        <i class="fas fa-trash-alt"></i> Delete All Students
      </button>
    </div>
  </div>
</div>

<div id="deleteModal" class="confirmation-modal">
  <div class="modal-content">
    <div class="modal-header">
      <i class="fas fa-exclamation-triangle"></i>
      <h3>Delete Student</h3>
      <span class="close-modal" onclick="closeDeleteModal()">&times;</span>
    </div>

    <div class="modal-body">
      <p>Are you sure you want to delete <strong id="deleteStudentName"></strong>?</p>
      <p>This will permanently remove the student's account and all associated voting records. This action cannot be undone.</p>
    </div>

    <div class="modal-actions">
      <button type="button" class="cancel-btn" onclick="closeDeleteModal()">Cancel</button>
      <button type="button" class="confirm-delete-btn" onclick="confirmDeleteStudent()">
        <i class="fas fa-trash"></i> Delete Student
      </button>
    </div>

    <input type="hidden" id="deleteStudentId">
  </div>
</div>

<script>
// Global variables for modals
let currentDeleteStudentId = null;
let currentDeleteStudentName = null;

// --- Filter and Sort Functions ---

function applyFilters() {
    const yearFilter = document.getElementById('yearFilter').value;
    const deptFilter = document.getElementById('deptFilter').value;
    
    const urlParams = new URLSearchParams(window.location.search);
    
    if (yearFilter) {
        urlParams.set('year_filter', yearFilter);
    } else {
        urlParams.delete('year_filter');
    }
    
    if (deptFilter) {
        urlParams.set('dept_filter', deptFilter);
    } else {
        urlParams.delete('dept_filter');
    }
    
    window.location.href = window.location.pathname + '?' + urlParams.toString();
}

function clearFilters() {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.delete('year_filter');
    urlParams.delete('dept_filter');
    
    window.location.href = window.location.pathname + '?' + urlParams.toString();
}

function removeFilter(filterType) {
    const urlParams = new URLSearchParams(window.location.search);
    
    if (filterType === 'year_filter') {
        urlParams.delete('year_filter');
        document.getElementById('yearFilter').value = '';
    } else if (filterType === 'dept_filter') {
        urlParams.delete('dept_filter');
        document.getElementById('deptFilter').value = '';
    }
    
    window.location.href = window.location.pathname + '?' + urlParams.toString();
}

function toggleSort(column) {
    const urlParams = new URLSearchParams(window.location.search);
    const currentSort = urlParams.get('sort_by') || 'id';
    const currentOrder = urlParams.get('sort_order') || 'DESC';
    
    if (currentSort === column) {
        urlParams.set('sort_order', currentOrder === 'ASC' ? 'DESC' : 'ASC');
    } else {
        urlParams.set('sort_by', column);
        urlParams.set('sort_order', 'ASC');
    }
    
    window.location.href = window.location.pathname + '?' + urlParams.toString();
}

function toggleStudentSort() {
    toggleSort('firstName');
}

// --- Modal Display Functions ---

function showDeleteModalFromButton(buttonElement) {
    const studentId = buttonElement.getAttribute('data-studentid');
    const studentName = buttonElement.getAttribute('data-studentname');
    showDeleteModal(studentId, studentName);
}

function showDeleteAllModal() {
    const modal = document.getElementById('deleteAllModal');
    modal.style.display = 'flex';
    modal.classList.add('show');
}

function closeDeleteAllModal() {
    const modal = document.getElementById('deleteAllModal');
    modal.style.display = 'none';
    modal.classList.remove('show');
}

function showDeleteModal(studentId, studentName) {
    currentDeleteStudentId = studentId; 
    currentDeleteStudentName = studentName;
    
    document.getElementById('deleteStudentId').value = studentId;
    document.getElementById('deleteStudentName').textContent = studentName;
    
    const modal = document.getElementById('deleteModal');
    modal.style.display = 'flex';
    modal.classList.add('show');
}

function closeDeleteModal() {
    const modal = document.getElementById('deleteModal');
    modal.style.display = 'none';
    modal.classList.remove('show');
}

// --- AJAX Delete Logic ---

function confirmDeleteStudent() {
    const studentId = document.getElementById('deleteStudentId').value;

    if (!studentId || studentId === '0') {
        alert('No valid student selected for deletion.');
        return;
    }

    const formData = new FormData();
    formData.append('delete_single', true);
    formData.append('student_id', studentId);

    fetch('delete.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(result => {
        console.log('Delete single student response:', result);
        if (result.trim().includes('Student deleted successfully!')) {
            alert('✅ Student deleted successfully!');
            location.reload();
        } else {
            alert('❌ Error deleting student. Server Response: ' + result);
            closeDeleteModal(); 
        }
    })
    .catch(error => {
        console.error('Error deleting student:', error);
        alert('A network error occurred. Please check the console.');
    });
}

function confirmDeleteAll() {
    if (!confirm('⚠️ This will permanently delete ALL student records. Continue?')) {
        return;
    }

    const formData = new FormData();
    formData.append('delete_all', true);

    fetch('delete.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(result => {
        console.log('Delete all students response:', result);
        if (result.trim().includes('All students deleted successfully!')) {
            alert('✅ All students deleted successfully!');
            location.reload();
        } else {
            alert('❌ Error deleting all students. Server Response: ' + result);
            closeDeleteAllModal();
        }
    })
    .catch(error => {
        console.error('Error deleting all students:', error);
        alert('A network error occurred. Please check the console.');
    });
}

// --- Document Load/Utility Functions ---

document.addEventListener('DOMContentLoaded', function() {
    // Search functionality
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.querySelector('tbody'); 
    
    if (searchInput && tableBody) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = tableBody.querySelectorAll('tr'); 
            
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    }
    
    // Checkbox functionality
    const selectAllCheckbox = document.getElementById('selectAll');
    const studentCheckboxes = document.querySelectorAll('.student-checkbox');
    
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            studentCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }
    
    // Modal close on outside click
    window.addEventListener('click', function(event) {
        const deleteAllModal = document.getElementById('deleteAllModal');
        const deleteModal = document.getElementById('deleteModal');
        
        if (event.target === deleteAllModal) closeDeleteAllModal();
        if (event.target === deleteModal) closeDeleteModal();
    });

    // Auto-hide success alerts
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(() => {
            successAlert.style.display = 'none';
        }, 5000);
    }
});

function toggleSidebar() {
    document.querySelector("aside").classList.toggle("active");
}
</script>

</body>
</html>