<?php

// Database connection
include '../../database.php';

// Check if the connection failed and show an error message
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set the database timezone to match Philippines time (UTC+8)
$conn->query("SET time_zone = '+08:00'");

// Set the PHP timezone to Manila for accurate time calculations
date_default_timezone_set('Asia/Manila');

// Handle election archiving when an archive request is received
if (isset($_GET['archive_id'])) {
    $archive_id = intval($_GET['archive_id']);
    
    // Start transaction for data consistency
    $conn->begin_transaction();
    
    try {
        // 1. Get the election data first
        $select_query = "SELECT e.*, c.categoryName, o.organizationName 
                        FROM elections e 
                        LEFT JOIN categories c ON e.category_id = c.category_ID 
                        LEFT JOIN organizations o ON e.organization_id = o.organization_ID 
                        WHERE e.election_id = ?";
        $stmt = $conn->prepare($select_query);
        $stmt->bind_param("i", $archive_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $election_data = $result->fetch_assoc();
        $stmt->close();
        
        if ($election_data) {
            // 2. Insert into archive table
            $archive_query = "INSERT INTO election_archive 
                             (original_election_id, title, category_id, organization_id, start_time, end_time, categoryName, organizationName) 
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($archive_query);
            $stmt->bind_param("isiissss", 
                $election_data['election_id'],
                $election_data['title'],
                $election_data['category_id'],
                $election_data['organization_id'],
                $election_data['start_time'],
                $election_data['end_time'],
                $election_data['categoryName'],
                $election_data['organizationName']
            );
            $stmt->execute();
            $stmt->close();
            
            // 3. Delete from original elections table
            $delete_query = "DELETE FROM elections WHERE election_id = ?";
            $stmt = $conn->prepare($delete_query);
            $stmt->bind_param("i", $archive_id);
            $stmt->execute();
            $stmt->close();
            
            // Commit transaction
            $conn->commit();
            
            header("Location: election_Management.php?success=4&view=list");
            exit();
        } else {
            throw new Exception("Election not found");
        }
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $error_message = "Error archiving election: " . $e->getMessage();
    }
}

// Handle election retrieval when a retrieve request is received
if (isset($_GET['retrieve_id'])) {
    $retrieve_id = intval($_GET['retrieve_id']);
    
    // Start transaction for data consistency
    $conn->begin_transaction();
    
    try {
        // 1. Get the archived election data first
        $select_query = "SELECT * FROM election_archive WHERE archive_id = ?";
        $stmt = $conn->prepare($select_query);
        $stmt->bind_param("i", $retrieve_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $election_data = $result->fetch_assoc();
        $stmt->close();
        
        if ($election_data) {
            // 2. NO DUPLICATE CHECK FOR ARCHIVED ELECTIONS - allow retrieval regardless
            // Archived elections can be retrieved even if there are existing elections with same category/organization
            
            // 3. Insert back into elections table
            $insert_query = "INSERT INTO elections (title, category_id, organization_id, start_time, end_time) 
                            VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("siiss", 
                $election_data['title'],
                $election_data['category_id'],
                $election_data['organization_id'],
                $election_data['start_time'],
                $election_data['end_time']
            );
            $stmt->execute();
            $stmt->close();
            
            // 4. Delete from archive table
            $delete_query = "DELETE FROM election_archive WHERE archive_id = ?";
            $stmt = $conn->prepare($delete_query);
            $stmt->bind_param("i", $retrieve_id);
            $stmt->execute();
            $stmt->close();
            
            // Commit transaction
            $conn->commit();
            
            header("Location: election_Management.php?success=5&view=archive");
            exit();
        } else {
            throw new Exception("Archived election not found");
        }
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $error_message = "Error retrieving election: " . $e->getMessage();
    }
}

// Function to check if election already exists for category/organization
// This is only used for creating new elections and editing existing ones
function checkExistingElection($conn, $category_id, $organization_id = null, $exclude_election_id = null) {
    $query = "SELECT COUNT(*) as count FROM elections 
              WHERE category_id = ? 
              AND (organization_id = ? OR (organization_id IS NULL AND ? IS NULL))
              AND status IN ('active', 'upcoming')";
    
    $params = [$category_id, $organization_id, $organization_id];
    $types = "iis";
    
    if ($exclude_election_id) {
        $query .= " AND election_id != ?";
        $params[] = $exclude_election_id;
        $types .= "i";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['count'] > 0;
}

// Query to get all available election categories from the database
$category_query = "SELECT * FROM categories";
$result_category = $conn->query($category_query);

// Query to get all organizations from the database
$org_query = "SELECT * FROM organizations";
$result_org = $conn->query($org_query);

// Handle election update when form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['edit_election_id'])) {
        // Update existing election - only start and end times
        $election_id = $_POST['edit_election_id'];
        $start_time = $_POST['edit_startTime'];
        $end_time = $_POST['edit_endTime'];
        
        $update_query = "UPDATE elections SET start_time = ?, end_time = ? WHERE election_id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("ssi", $start_time, $end_time, $election_id);
        
        if ($stmt->execute()) {
            header("Location: election_Management.php?success=3&view=list");
            exit();
        } else {
            $error_message = "Error updating election: " . $conn->error;
        }
        $stmt->close();
    } else {
        // Create a new election
        $title = $_POST['electionTitle'];
        $category_id = $_POST['category'];
        $organization_id = !empty($_POST['organization']) ? $_POST['organization'] : NULL;
        $start_time = $_POST['startTime'];
        $end_time = $_POST['endTime'];
        
        // Check if election already exists for this category/organization
        // ONLY CHECK FOR ACTIVE/UPCOMING ELECTIONS - allow ended elections to coexist
        if (checkExistingElection($conn, $category_id, $organization_id)) {
            $error_message = "An active or upcoming election already exists for this " . 
                           ($category_id == 1 ? "category" : "organization") . ". " .
                           "Please end the existing election before creating a new one.";
        } else {
            // Prepare SQL query to insert new election
            $insert_query = "INSERT INTO elections (title, category_id, organization_id, start_time, end_time) 
                            VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("siiss", $title, $category_id, $organization_id, $start_time, $end_time);
            
            // Execute insertion and redirect with success message
            if ($stmt->execute()) {
                header("Location: election_Management.php?success=1&view=list");
                exit();
            } else {
                $error_message = "Error creating election: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

// Query to get all non-archived elections with their category and organization names
$elections_query = "SELECT e.*, c.categoryName, o.organizationName 
                   FROM elections e 
                   LEFT JOIN categories c ON e.category_id = c.category_ID 
                   LEFT JOIN organizations o ON e.organization_id = o.organization_ID 
                   ORDER BY e.start_time DESC";
$result_elections = $conn->query($elections_query);

// Query to get archived elections from the archive table
$archived_elections_query = "SELECT * FROM election_archive ORDER BY archived_at DESC";
$result_archived_elections = $conn->query($archived_elections_query);

// Initialize arrays to categorize elections by status
$active_elections = [];
$upcoming_elections = [];
$ended_elections = [];
$archived_elections = [];

// Process each non-archived election and categorize based on current time
if ($result_elections->num_rows > 0) {
    while($election = $result_elections->fetch_assoc()) {
        $current_time = time();
        $start_time = strtotime($election['start_time']);
        $end_time = strtotime($election['end_time']);
        
        // Categorize elections as ended, active, or upcoming
        if ($current_time > $end_time) {
            $election['status'] = 'ended';
            $ended_elections[] = $election;
        } elseif ($current_time >= $start_time && $current_time <= $end_time) {
            $election['status'] = 'active';
            $active_elections[] = $election;
        } else {
            $election['status'] = 'upcoming';
            $upcoming_elections[] = $election;
        }
    }
}

// Process archived elections
if ($result_archived_elections->num_rows > 0) {
    while($election = $result_archived_elections->fetch_assoc()) {
        $election['status'] = 'archived';
        $archived_elections[] = $election;
    }
}

// Close the database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Votex - Election Management</title>
  <!-- Load Font Awesome for icons -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
  <!-- Load the external CSS file -->
  <link href="style_Election.css" rel="stylesheet"/>
  <!-- Load the external JavaScript file -->
  <script src="script_ElectionManagement.js" defer></script>
</head>
<body>
  
  <style>
          aside {
    font-size: 14px; /* adjust until it fits */
    white-space: nowrap;
}

  </style>
  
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
      <!-- Navigation links with icons -->
      <a href="../Dashboard Admin/dashboard_Admin.php"><i class="fas fa-home"></i> Dashboard</a>
      <a href="#" class="active"><i class="fas fa-chart-line"></i> Election Management</a>
      <a href="../Candidate Management/candidate_Management.php"><i class="fas fa-users"></i> Candidate Management</a>
      <a href="../Organization Management/organization_Management.php"><i class="fas fa-sitemap"></i> Organization Management</a>
      <a href="../Voter Management/voter_Management.php"><i class="fas fa-user-friends"></i> Voters Management</a>
      <a href="../Result Admin/result_Admin.php"><i class="fas fa-chart-bar"></i> Result Management</a>
    </nav>
  </div>
  <div>
    <!-- Additional navigation options -->
    <a href="../about.php"><i class="fas fa-info-circle"></i>About</a>
    <a href="studentlogout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
</aside>

<!-- Main content area -->
<main>
  <div class="page-header">
    <h1>Election Management</h1>
    <p class="page-description">Create and manage elections for your organization</p>
  </div>
  
  <!-- Display success messages if present -->
  <?php if (isset($_GET['success'])): ?>
    <?php if ($_GET['success'] == 1): ?>
      <div class="message success auto-dismiss" id="successMessage">
        <div class="message-content">
          <i class="fas fa-check-circle"></i>
          <span>Election created successfully!</span>
        </div>
        <button class="message-close" onclick="dismissMessage('successMessage')">&times;</button>
      </div>
    <?php elseif ($_GET['success'] == 2): ?>
      <div class="message success auto-dismiss" id="successMessage">
        <div class="message-content">
          <i class="fas fa-check-circle"></i>
          <span>Election deleted successfully!</span>
        </div>
        <button class="message-close" onclick="dismissMessage('successMessage')">&times;</button>
      </div>
    <?php elseif ($_GET['success'] == 3): ?>
      <div class="message success auto-dismiss" id="successMessage">
        <div class="message-content">
          <i class="fas fa-check-circle"></i>
          <span>Election updated successfully!</span>
        </div>
        <button class="message-close" onclick="dismissMessage('successMessage')">&times;</button>
      </div>
    <?php elseif ($_GET['success'] == 4): ?>
      <div class="message success auto-dismiss" id="successMessage">
        <div class="message-content">
          <i class="fas fa-check-circle"></i>
          <span>Election archived successfully!</span>
        </div>
        <button class="message-close" onclick="dismissMessage('successMessage')">&times;</button>
      </div>
    <?php elseif ($_GET['success'] == 5): ?>
      <div class="message success auto-dismiss" id="successMessage">
        <div class="message-content">
          <i class="fas fa-check-circle"></i>
          <span>Election retrieved successfully!</span>
        </div>
        <button class="message-close" onclick="dismissMessage('successMessage')">&times;</button>
      </div>
    <?php endif; ?>
  <?php endif; ?>
  
  <!-- Display error messages if present -->
  <?php if (isset($error_message)): ?>
    <div class="message error auto-dismiss" id="errorMessage">
      <div class="message-content">
        <i class="fas fa-exclamation-circle"></i>
        <span><?php echo $error_message; ?></span>
      </div>
      <button class="message-close" onclick="dismissMessage('errorMessage')">&times;</button>
    </div>
  <?php endif; ?>
  
  <!-- Modern View Toggle -->
  <div class="view-toggle">
    <button class="toggle-btn <?php echo (!isset($_GET['view']) || $_GET['view'] === 'form') ? 'active' : ''; ?>" data-view="form">
      <i class="fas fa-plus-circle"></i>
      Create Election
    </button>
    <button class="toggle-btn <?php echo (isset($_GET['view']) && $_GET['view'] === 'list') ? 'active' : ''; ?>" data-view="list">
      <i class="fas fa-list"></i>
      Election List
    </button>
    <button class="toggle-btn <?php echo (isset($_GET['view']) && $_GET['view'] === 'archive') ? 'active' : ''; ?>" data-view="archive">
      <i class="fas fa-archive"></i>
      Archive
    </button>
  </div>
  
  <!-- Create Election Form Section -->
  <div id="form-view" class="view-section <?php echo (!isset($_GET['view']) || $_GET['view'] === 'form') ? 'active' : ''; ?>">
    <form id="election-form" method="POST" action="">
      <h2>Create New Election</h2>

      <!-- Election title input field -->
      <label for="electionTitle">Title of Election</label>
      <input type="text" id="electionTitle" name="electionTitle" placeholder="Enter election title" required />

      <div class="form-row">
        <div>
          <!-- Category selection dropdown -->
          <label for="electionCategory">Category</label>
          <select id="electionCategory" name="category" required>
            <option value="" disabled selected>Select Category</option>
            <?php 
            // Reset pointer and loop through all categories
            $result_category->data_seek(0);
            while($row = $result_category->fetch_assoc()): ?>
              <option value="<?php echo $row['category_ID']; ?>">
                <?php echo $row['categoryName']; ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div id="electionOrganization-wrapper">
          <!-- Organization selection dropdown -->
          <label for="electionOrganization">Organization</label>
          <select id="electionOrganization" name="organization">
            <option value="" disabled selected>Select Organization</option>
            <option value="0">None</option>
            <?php 
            // Reset pointer and loop through all organizations
            $result_org->data_seek(0);
            while($row = $result_org->fetch_assoc()): 
              if ($row['organizationName'] !== 'None'): ?>
                <option value="<?php echo $row['organization_ID']; ?>" 
                  data-category="<?php echo $row['category_ID']; ?>">
                  <?php echo $row['organizationName']; ?>
                </option>
              <?php endif; ?>
            <?php endwhile; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div>
          <!-- Start time selection -->
          <label for="startTime">Start Date & Time</label>
          <input type="datetime-local" id="startTime" name="startTime" required>
        </div>
        <div>
          <!-- End time selection -->
          <label for="endTime">End Date & Time</label>
          <input type="datetime-local" id="endTime" name="endTime" required>
        </div>
      </div>

      <!-- Form action buttons -->
      <div class="buttons-container">
        <button type="button" class="cancel-btn" onclick="resetElectionForm()">
          <i class="fas fa-times"></i> Cancel
        </button>
        <button type="submit">
          <i class="fas fa-plus"></i> Create Election
        </button>
      </div>
    </form>
  </div>
  
  <!-- Election List View Section -->
  <div id="list-view" class="view-section <?php echo (isset($_GET['view']) && $_GET['view'] === 'list') ? 'active' : ''; ?>">
    <div class="elections-container">
      
      <!-- Display active elections if any exist -->
      <?php if (count($active_elections) > 0): ?>
      <h2 class="section-title">Active Elections</h2>
      <?php foreach ($active_elections as $election): ?>
      <div class="election-card">
        <div class="election-header">
          <div class="election-title"><?php echo $election['title']; ?></div>
          <div class="election-status status-active">Active</div>
        </div>
        <div class="election-details">
          <div class="election-detail">
            <span class="detail-label">Category</span>
            <span class="detail-value"><?php echo $election['categoryName']; ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">Organization</span>
            <span class="detail-value"><?php echo $election['organizationName'] ? $election['organizationName'] : 'None'; ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">Start Date</span>
            <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['start_time'])); ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">End Date</span>
            <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['end_time'])); ?></span>
          </div>
        </div>
        <div class="election-actions">
          <button class="action-btn edit-btn" onclick="openEditModal(<?php echo $election['election_id']; ?>, '<?php echo addslashes($election['title']); ?>', <?php echo $election['category_id']; ?>, <?php echo $election['organization_id'] ? $election['organization_id'] : 'null'; ?>, '<?php echo date('Y-m-d\TH:i', strtotime($election['start_time'])); ?>', '<?php echo date('Y-m-d\TH:i', strtotime($election['end_time'])); ?>')">
            <i class="fas fa-edit"></i> Edit
          </button>
          <!-- No archive button for active elections -->
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
      
      <!-- Display upcoming elections if any exist -->
      <?php if (count($upcoming_elections) > 0): ?>
      <h2 class="section-title">Upcoming Elections</h2>
      <?php foreach ($upcoming_elections as $election): ?>
      <div class="election-card">
        <div class="election-header">
          <div class="election-title"><?php echo $election['title']; ?></div>
          <div class="election-status status-upcoming">Upcoming</div>
        </div>
        <div class="election-details">
          <div class="election-detail">
            <span class="detail-label">Category</span>
            <span class="detail-value"><?php echo $election['categoryName']; ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">Organization</span>
            <span class="detail-value"><?php echo $election['organizationName'] ? $election['organizationName'] : 'None'; ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">Start Date</span>
            <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['start_time'])); ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">End Date</span>
            <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['end_time'])); ?></span>
          </div>
        </div>
        <div class="election-actions">
          <button class="action-btn edit-btn" onclick="openEditModal(<?php echo $election['election_id']; ?>, '<?php echo addslashes($election['title']); ?>', <?php echo $election['category_id']; ?>, <?php echo $election['organization_id'] ? $election['organization_id'] : 'null'; ?>, '<?php echo date('Y-m-d\TH:i', strtotime($election['start_time'])); ?>', '<?php echo date('Y-m-d\TH:i', strtotime($election['end_time'])); ?>')">
            <i class="fas fa-edit"></i> Edit
          </button>
          <!-- No archive button for upcoming elections -->
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
      
      <!-- Display ended elections if any exist -->
      <?php if (count($ended_elections) > 0): ?>
      <h2 class="section-title">Ended Elections</h2>
      <?php foreach ($ended_elections as $election): ?>
      <div class="election-card">
        <div class="election-header">
          <div class="election-title"><?php echo $election['title']; ?></div>
          <div class="election-status status-ended">Ended</div>
        </div>
        <div class="election-details">
          <div class="election-detail">
            <span class="detail-label">Category</span>
            <span class="detail-value"><?php echo $election['categoryName']; ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">Organization</span>
            <span class="detail-value"><?php echo $election['organizationName'] ? $election['organizationName'] : 'None'; ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">Start Date</span>
            <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['start_time'])); ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">End Date</span>
            <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['end_time'])); ?></span>
          </div>
        </div>
        <div class="election-actions">
          <!-- SIMPLE ARCHIVE BUTTON - DIRECT LINK -->
          <!-- ALLOW ARCHIVING ENDED ELECTIONS REGARDLESS OF DUPLICATES -->
          <a href="election_Management.php?archive_id=<?php echo $election['election_id']; ?>&view=list" 
             class="action-btn archive-btn" 
             onclick="return confirm('Are you sure you want to archive this election? It will be moved to the archive section.')">
            <i class="fas fa-archive"></i> Archive
          </a>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
      
      <!-- Display message if no elections exist -->
      <?php if (count($active_elections) === 0 && count($upcoming_elections) === 0 && count($ended_elections) === 0): ?>
      <div class="election-card">
        <div class="election-header">
          <div class="election-title">No Elections Found</div>
        </div>
        <div class="election-details">
          <p style="color: #64748b; text-align: center; padding: 20px;">
            No elections have been created yet. Create your first election using the form above.
          </p>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Archive View Section -->
  <div id="archive-view" class="view-section <?php echo (isset($_GET['view']) && $_GET['view'] === 'archive') ? 'active' : ''; ?>">
    <div class="elections-container">
      <?php if (count($archived_elections) > 0): ?>
      <h2 class="section-title">Archived Elections</h2>
      <?php foreach ($archived_elections as $election): ?>
      <div class="election-card">
        <div class="election-header">
          <div class="election-title"><?php echo $election['title']; ?></div>
          <div class="election-status status-archived">Archived</div>
        </div>
        <div class="election-details">
          <div class="election-detail">
            <span class="detail-label">Category</span>
            <span class="detail-value"><?php echo $election['categoryName']; ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">Organization</span>
            <span class="detail-value"><?php echo $election['organizationName'] ? $election['organizationName'] : 'None'; ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">Start Date</span>
            <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['start_time'])); ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">End Date</span>
            <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['end_time'])); ?></span>
          </div>
          <div class="election-detail">
            <span class="detail-label">Archived Date</span>
            <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($election['archived_at'])); ?></span>
          </div>
        </div>
        <div class="election-actions">
          <!-- Retrieve button for archived elections -->
          <!-- ALLOW RETRIEVAL REGARDLESS OF EXISTING ELECTIONS -->
          <a href="election_Management.php?retrieve_id=<?php echo $election['archive_id']; ?>&view=archive" 
             class="action-btn retrieve-btn" 
             onclick="return confirm('Are you sure you want to retrieve this election? It will be moved back to the active elections list.')">
            <i class="fas fa-undo"></i> Retrieve
          </a>
        </div>
      </div>
      <?php endforeach; ?>
      <?php else: ?>
      <div class="election-card">
        <div class="election-header">
          <div class="election-title">No Archived Elections</div>
        </div>
        <div class="election-details">
          <p style="color: #64748b; text-align: center; padding: 20px;">
            No elections have been archived yet. Ended elections can be archived from the Election List view.
          </p>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<!-- Edit Election Modal Popup -->
<div id="editModal" class="modal">
  <div class="modal-content edit-modal-content">
    <div class="modal-header">
      <h3 class="modal-title">Edit Election</h3>
      <!-- Close button for the modal -->
      <button class="close-modal" onclick="closeEditModal()">&times;</button>
    </div>
    <div class="modal-body">
      <form id="edit-election-form" method="POST" action="" class="edit-form">
        <input type="hidden" id="edit_election_id" name="edit_election_id">
        
        <!-- Election title input field (disabled) -->
        <label for="edit_electionTitle">Title of Election</label>
        <input type="text" id="edit_electionTitle" name="edit_electionTitle" placeholder="Enter election title" required readonly />
        
        <!-- Hidden fields to preserve category and organization data -->
        <input type="hidden" id="edit_category_hidden" name="edit_category">
        <input type="hidden" id="edit_organization_hidden" name="edit_organization">

        <div class="form-row">
          <div>
            <!-- Category selection dropdown (disabled) -->
            <label for="edit_electionCategory">Category</label>
            <select id="edit_electionCategory" required disabled>
              <option value="" disabled>Select Category</option>
              <?php 
              // Reset pointer and loop through all categories
              $result_category->data_seek(0);
              while($row = $result_category->fetch_assoc()): ?>
                <option value="<?php echo $row['category_ID']; ?>">
                  <?php echo $row['categoryName']; ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>
          <div id="edit_electionOrganization-wrapper">
            <!-- Organization selection dropdown (disabled) -->
            <label for="edit_electionOrganization">Organization</label>
            <select id="edit_electionOrganization" disabled>
              <option value="" disabled>Select Organization</option>
              <option value="0">None</option>
              <?php 
              // Reset pointer and loop through all organizations
              $result_org->data_seek(0);
              while($row = $result_org->fetch_assoc()): 
                if ($row['organizationName'] !== 'None'): ?>
                  <option value="<?php echo $row['organization_ID']; ?>" 
                    data-category="<?php echo $row['category_ID']; ?>">
                    <?php echo $row['organizationName']; ?>
                  </option>
                <?php endif; ?>
              <?php endwhile; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div>
            <!-- Start time selection (editable) -->
            <label for="edit_startTime">Start Date & Time</label>
            <input type="datetime-local" id="edit_startTime" name="edit_startTime" required>
          </div>
          <div>
            <!-- End time selection (editable) -->
            <label for="edit_endTime">End Date & Time</label>
            <input type="datetime-local" id="edit_endTime" name="edit_endTime" required>
          </div>
        </div>

        <!-- Form action buttons -->
        <div class="buttons-container">
          <button type="button" class="cancel-btn" onclick="closeEditModal()">
            <i class="fas fa-times"></i> Cancel
          </button>
          <button type="submit">
            <i class="fas fa-save"></i> Update Election
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

</body>
</html>