<?php
// Database connection
include '../../database.php';

// Check if connection failed
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Decide which filter is active
$filter_type = isset($_GET['type']) && in_array($_GET['type'], ['independent', 'partylist']) 
               ? $_GET['type'] 
               : 'independent';

// Get filter parameters
$filter_category = isset($_GET['category']) ? intval($_GET['category']) : '';
$filter_organization = isset($_GET['organization']) ? intval($_GET['organization']) : '';
$filter_position = isset($_GET['position']) ? intval($_GET['position']) : '';

// Get sorting parameters
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'candidate_ID';
$sort_order = isset($_GET['order']) ? $_GET['order'] : 'DESC';

// Validate sort parameters
$allowed_sorts = ['firstname', 'categoryName', 'organizationName', 'positionName', 'status', 'candidate_ID'];
if (!in_array($sort_by, $allowed_sorts)) {
    $sort_by = 'candidate_ID';
}
$sort_order = $sort_order === 'ASC' ? 'ASC' : 'DESC';

// Get all categories and organizations for filters
$categories_query = "SELECT * FROM categories";
$categories_result = $conn->query($categories_query);

$organizations_query = "SELECT * FROM organizations WHERE organizationName != 'None'";
$organizations_result = $conn->query($organizations_query);

$positions_query = "SELECT * FROM positions";
$positions_result = $conn->query($positions_query);

// Build SQL query depending on filter
$where_conditions = [];
$params = [];
$param_types = "";

if ($filter_type === 'independent') {
    // Base query for independent candidates
    $sql = "SELECT c.*, cat.categoryName, org.organizationName, pos.positionName 
            FROM candidates c 
            LEFT JOIN categories cat ON c.category_ID = cat.category_ID 
            LEFT JOIN organizations org ON c.organization_ID = org.organization_ID 
            LEFT JOIN positions pos ON c.position_ID = pos.position_ID 
            WHERE c.application_type = 'independent' AND c.partylist_ID IS NULL";
    
    // Add filters
    if (!empty($filter_category)) {
        $where_conditions[] = "c.category_ID = ?";
        $params[] = $filter_category;
        $param_types .= "i";
    }
    
    if (!empty($filter_organization)) {
        $where_conditions[] = "c.organization_ID = ?";
        $params[] = $filter_organization;
        $param_types .= "i";
    }
    
    if (!empty($filter_position)) {
        $where_conditions[] = "c.position_ID = ?";
        $params[] = $filter_position;
        $param_types .= "i";
    }
    
    if (!empty($where_conditions)) {
        $sql .= " AND " . implode(" AND ", $where_conditions);
    }
    
    // Add sorting
    $sql .= " ORDER BY $sort_by $sort_order";
    
} else {
    // Base query for partylists
    $sql = "SELECT p.partylist_ID, p.partylistName, p.status as partylist_status, cat.categoryName, org.organizationName,
                   (SELECT COUNT(*) FROM candidates WHERE partylist_ID = p.partylist_ID) as member_count
            FROM partylists p
            LEFT JOIN categories cat ON p.category_ID = cat.category_ID 
            LEFT JOIN organizations org ON p.organization_ID = org.organization_ID 
            WHERE 1=1";
    
    // Add filters for partylists
    if (!empty($filter_category)) {
        $sql .= " AND p.category_ID = ?";
        $params[] = $filter_category;
        $param_types .= "i";
    }
    
    if (!empty($filter_organization)) {
        $sql .= " AND p.organization_ID = ?";
        $params[] = $filter_organization;
        $param_types .= "i";
    }
    
    $sql .= " ORDER BY p.partylistName";
}

// Prepare and execute the query with filters
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($param_types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        die("Error preparing statement: " . $conn->error);
    }
} else {
    $result = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Votex - Candidate Management</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="style_Candidate.css">
  <style>
    /* Additional styles for member actions */
    .member-actions {
      display: flex;
      gap: 5px;
      flex-wrap: wrap;
      justify-content: flex-end;
    }

    .member-actions .action-btn {
      padding: 4px 8px;
      font-size: 0.75rem;
      white-space: nowrap;
    }

    /* Ensure member items have proper spacing for the new buttons */
    .member-item {
      display: grid;
      grid-template-columns: 30px 1fr 120px 100px auto;
      gap: 15px;
      align-items: center;
      padding: 10px 15px;
      border-bottom: 1px solid #e2e8f0;
    }

    .member-item:last-child {
      border-bottom: none;
    }

    .member-photo-container {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    /* Filter Form Styles */
    .filter-form-container {
      background: white;
      padding: 20px;
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
      margin-bottom: 20px;
      border: 1px solid #e2e8f0;
    }

    .filter-form {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 15px;
      align-items: end;
    }

    .form-group {
      display: flex;
      flex-direction: column;
    }

    .form-group label {
      margin-bottom: 8px;
      font-weight: 600;
      color: #374151;
      font-size: 14px;
    }

    .form-group select {
      padding: 10px;
      border: 2px solid #e2e8f0;
      border-radius: 8px;
      font-size: 14px;
      transition: all 0.3s ease;
    }

    .form-group select:focus {
      outline: none;
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .filter-actions {
      display: flex;
      gap: 10px;
      align-items: center;
    }

    .filter-actions button {
      padding: 10px 20px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .apply-filter {
      background: #3b82f6;
      color: white;
    }

    .apply-filter:hover {
      background: #2563eb;
      transform: translateY(-1px);
    }

    .clear-filter {
      background: #6b7280;
      color: white;
    }

    .clear-filter:hover {
      background: #4b5563;
      transform: translateY(-1px);
    }

    /* Disabled state for filters */
    select:disabled {
      background-color: #f8fafc;
      color: #9ca3af;
      cursor: not-allowed;
    }

    select:disabled option {
      color: #9ca3af;
    }

    /* Sortable table headers */
    .sortable-header {
      cursor: pointer;
      user-select: none;
      position: relative;
      padding-right: 20px !important;
      transition: all 0.3s ease;
    }

    .sortable-header:hover {
      background-color: #f8fafc;
    }

    .sortable-header::after {
      content: '';
      position: absolute;
      right: 8px;
      top: 50%;
      transform: translateY(-50%);
      width: 0;
      height: 0;
      border-left: 5px solid transparent;
      border-right: 5px solid transparent;
      border-top: 5px solid #64748b;
      opacity: 0.5;
    }

    .sortable-header.asc::after {
      border-top: none;
      border-bottom: 5px solid #3b82f6;
      opacity: 1;
    }

    .sortable-header.desc::after {
      border-top: 5px solid #3b82f6;
      border-bottom: none;
      opacity: 1;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
      .member-item {
        grid-template-columns: 1fr;
        gap: 8px;
      }
      
      .member-actions {
        justify-content: flex-start;
      }

      .filter-form {
        grid-template-columns: 1fr;
      }

      .filter-actions {
        flex-direction: column;
      }

      .filter-actions button {
        width: 100%;
      }

      .sortable-header::after {
        right: 5px;
      }
    }

    /* Select all header styling */
    .member-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 15px;
      background-color: #f8fafc;
      border-bottom: 1px solid #e2e8f0;
      font-weight: 600;
    }
    
        aside {
    font-size: 14px; /* adjust until it fits */
    white-space: nowrap;
}

    
  </style>
</head>
<body>
    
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
      <a href="../Dashboard Admin/dashboard_Admin.php"><i class="fas fa-home"></i> Dashboard</a>
      <a href="../Election Management/election_Management.php"><i class="fas fa-chart-line"></i> Election Management</a>
      <a href="#" class="active"><i class="fas fa-users"></i> Candidate Management</a>
      <a href="../Organization Management/organization_Management.php"><i class="fas fa-sitemap"></i> Organization Management</a>
      <a href="../Voter Management/voter_Management.php"><i class="fas fa-user-friends"></i> Voters Management</a>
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
    <h1>Candidate Management</h1>
    <p class="page-description">Review and manage candidate applications and partylists</p>
  </div>

<div class="print-container">
    <button onclick="printVisibleCandidates()" class="print-btn">
        <i class="fa fa-print"></i> Print / Export PDF
    </button>
</div>



  <!-- Filter Form -->
  <div class="filter-form-container">
    <form method="GET" action="" class="filter-form" id="filterForm">
      <input type="hidden" name="type" value="<?php echo $filter_type; ?>">
      <input type="hidden" name="sort" id="sortField" value="<?php echo $sort_by; ?>">
      <input type="hidden" name="order" id="sortOrder" value="<?php echo $sort_order; ?>">
      
      <div class="form-group">
        <label for="filterCategory">Category</label>
        <select id="filterCategory" name="category" onchange="updateFilterOrganizations()">
          <option value="">All Categories</option>
          <?php
          $categories_result->data_seek(0);
          while($cat = $categories_result->fetch_assoc()): 
          ?>
            <option value="<?php echo $cat['category_ID']; ?>" 
              <?php echo (isset($_GET['category']) && $_GET['category'] == $cat['category_ID']) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($cat['categoryName']); ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="filterOrganization">Organization</label>
        <select id="filterOrganization" name="organization" onchange="updateFilterPositions()" disabled>
          <option value="">Select a category first</option>
          <?php
          $organizations_result->data_seek(0);
          while($org = $organizations_result->fetch_assoc()): 
          ?>
            <option value="<?php echo $org['organization_ID']; ?>" 
              data-category="<?php echo $org['category_ID']; ?>"
              <?php echo (isset($_GET['organization']) && $_GET['organization'] == $org['organization_ID']) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($org['organizationName']); ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <?php if ($filter_type === 'independent'): ?>
      <div class="form-group">
        <label for="filterPosition">Position</label>
        <select id="filterPosition" name="position">
          <option value="">All Positions</option>
          <?php
          $positions_result->data_seek(0);
          while($pos = $positions_result->fetch_assoc()): 
          ?>
            <option value="<?php echo $pos['position_ID']; ?>" 
              <?php echo (isset($_GET['position']) && $_GET['position'] == $pos['position_ID']) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($pos['positionName']); ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <?php endif; ?>

      <div class="filter-actions">
        <button type="submit" class="apply-filter">
          <i class="fas fa-filter"></i> Apply Filters
        </button>
        <button type="button" class="clear-filter" onclick="clearFilters()">
          <i class="fas fa-times"></i> Clear Filters
        </button>
      </div>
    </form>
  </div>
  
  <!-- Search bar -->
  <div class="search-box">
    <div class="search-input">
      <input type="text" placeholder="Search candidates or partylists..." id="searchInput">
      <i class="fas fa-search"></i>
    </div>
  </div>
  
  <!-- Filter tabs (independent vs partylist) -->
  <div class="filter-container">
    <div class="filter-toggle">
      <a href="candidate_Management.php?type=independent" class="filter-btn <?php echo $filter_type === 'independent' ? 'active' : ''; ?>">
        <i class="fas fa-user"></i>
        Independent
      </a>
      <a href="candidate_Management.php?type=partylist" class="filter-btn <?php echo $filter_type === 'partylist' ? 'active' : ''; ?>">
        <i class="fas fa-users"></i>
        Partylists
      </a>
    </div>
    <button class="delete-all-btn" onclick="deleteSelected()">
      <i class="fas fa-user-minus"></i> Delete Selected
    </button>
  </div>
  
  <!-- Main candidates display -->
  <div class="candidates-container">

    <?php if ($filter_type === 'independent'): ?>
      <!-- Table view for independents -->
      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th><input type="checkbox" id="select-all"></th>
              <th>Photo</th>
              <th class="sortable-header <?php echo getSortClass('firstname'); ?>" onclick="sortTable('firstname')">Name</th>
              <th class="sortable-header <?php echo getSortClass('categoryName'); ?>" onclick="sortTable('categoryName')">Category</th>
              <th class="sortable-header <?php echo getSortClass('organizationName'); ?>" onclick="sortTable('organizationName')">Organization</th>
              <th class="sortable-header <?php echo getSortClass('positionName'); ?>" onclick="sortTable('positionName')">Position</th>
              <th class="sortable-header <?php echo getSortClass('status'); ?>" onclick="sortTable('status')">Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($result->num_rows > 0): ?>
              <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                  <td><input type="checkbox" name="selected_ids[]" value="<?php echo $row['candidate_ID']; ?>"></td>
                  <td>
                    <!-- UPDATED: Photo with initials fallback -->
                    <div class="photo-with-fallback" onclick="previewImage('<?php echo !empty($row['photo_path']) ? '../../Student/Application/' . htmlspecialchars($row['photo_path']) : ''; ?>', '<?php echo htmlspecialchars($row['firstname'] . ' ' . $row['lastname']); ?>')">
                      <?php if (!empty($row['photo_path'])): ?>
                        <img src="../../Student/Application/<?php echo htmlspecialchars($row['photo_path']); ?>" 
                             alt="Profile" 
                             class="photo-image"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="photo-initials <?php echo $row['status']; ?>" style="display: none;">
                          <?php echo substr($row['firstname'], 0, 1) . substr($row['lastname'], 0, 1); ?>
                        </div>
                      <?php else: ?>
                        <div class="photo-initials <?php echo $row['status']; ?>">
                          <?php echo substr($row['firstname'], 0, 1) . substr($row['lastname'], 0, 1); ?>
                        </div>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td><strong><?php echo htmlspecialchars($row['firstname'] . ' ' . $row['lastname']); ?></strong></td>
                  <td><?php echo htmlspecialchars($row['categoryName']); ?></td>
                  <td><?php echo htmlspecialchars($row['organizationName']); ?></td>
                  <td><?php echo htmlspecialchars($row['positionName']); ?></td>
                  <td>
                    <span class="candidate-status status-<?php echo htmlspecialchars($row['status']); ?>">
                      <?php echo ucfirst($row['status']); ?>
                    </span>
                  </td>
                  <td>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                      <button class="action-btn approve-btn" onclick="approveCandidate(<?php echo $row['candidate_ID']; ?>)">
                        <i class="fas fa-check"></i> Approve
                      </button>
                      <button class="action-btn reject-btn" onclick="rejectCandidate(<?php echo $row['candidate_ID']; ?>)">
                        <i class="fas fa-times"></i> Reject
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="8">
                  <div class="empty-state">
                    <i class="fas fa-user-slash"></i>
                    <h3>No Independent Candidates</h3>
                    <p>No independent candidates found matching your filters.</p>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    <?php else: ?>
      <!-- Card view for partylists -->
      <?php if ($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
          <?php
          // Get partylist status
          $partylist_id = $row['partylist_ID'];
          $partylist_status = $row['partylist_status'];
          
          // Get member status counts
          $member_status_sql = "SELECT COUNT(*) as total, 
                                       SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
                                       SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                                       SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count
                                FROM candidates 
                                WHERE partylist_ID = $partylist_id";
          $member_status_result = $conn->query($member_status_sql);
          $member_status_row = $member_status_result->fetch_assoc();
          ?>
          <div id="print-area" style="display:none;"></div>
          <div class="candidate-card">
            <div class="candidate-header">

                
              <div style="display: flex; align-items: center; gap: 15px;">
                <input type="checkbox" name="selected_partylists[]" value="<?php echo $row['partylist_ID']; ?>" class="partylist-checkbox">
                <div class="candidate-name"><?php echo htmlspecialchars($row['partylistName']); ?></div>
              </div>
              <div class="candidate-status status-<?php echo htmlspecialchars($partylist_status); ?>">
                <?php echo ucfirst($partylist_status); ?>
              </div>
            </div>
            <div class="candidate-details">
              <div class="candidate-detail">
                <span class="detail-label">Category</span>
                <span class="detail-value"><?php echo htmlspecialchars($row['categoryName']); ?></span>
              </div>
              <div class="candidate-detail">
                <span class="detail-label">Organization</span>
                <span class="detail-value"><?php echo htmlspecialchars($row['organizationName']); ?></span>
              </div>
              <div class="candidate-detail">
                <span class="detail-label">Total Members</span>
                <span class="detail-value"><?php echo htmlspecialchars($row['member_count']); ?> candidates</span>
              </div>
              <div class="candidate-detail">
                <span class="detail-label">Member Status</span>
                <span class="detail-value">
                  <?php 
                  if ($member_status_row['total'] == 0) {
                    echo "No members";
                  } else {
                    echo $member_status_row['approved_count'] . " approved, " . $member_status_row['pending_count'] . " pending, " . $member_status_row['rejected_count'] . " rejected";
                  }
                  ?>
                </span>
              </div>
            </div>
            <div class="candidate-actions">
              <!-- View button - enabled when partylist is approved -->
              <button class="action-btn view-btn" id="view-btn-<?php echo $row['partylist_ID']; ?>" 
                      onclick="toggleMembers(<?php echo $row['partylist_ID']; ?>)" 
                      <?php if ($partylist_status !== 'approved') echo 'disabled'; ?>>
                <i class="fas fa-eye"></i>
                <?php echo $partylist_status === 'approved' ? 'View Members' : ($partylist_status === 'rejected' ? 'Rejected' : 'Approve to View'); ?>
              </button>
              
        
              
              <!-- Show different buttons based on current status -->
              <?php if ($partylist_status === 'pending'): ?>
                <button class="action-btn approve-btn" onclick="approveCandidate(<?php echo $row['partylist_ID']; ?>, 'partylist')">
                  <i class="fas fa-check"></i> Approve Partylist
                </button>
                <button class="action-btn reject-btn" onclick="rejectCandidate(<?php echo $row['partylist_ID']; ?>, 'partylist')">
                  <i class="fas fa-times"></i> Reject Partylist
                </button>
              <?php elseif ($partylist_status === 'approved'): ?>
                <button class="action-btn reject-btn" onclick="rejectCandidate(<?php echo $row['partylist_ID']; ?>, 'partylist')">
                  <i class="fas fa-times"></i> Reject Partylist
                </button>
              <?php else: ?>
                <button class="action-btn approve-btn" onclick="approveCandidate(<?php echo $row['partylist_ID']; ?>, 'partylist')">
                  <i class="fas fa-check"></i> Approve Partylist
                </button>
              <?php endif; ?>
            </div>
            
            <!-- Partylist members (hidden until "View" clicked) -->
            <div class="partylist-members" id="members-<?php echo $row['partylist_ID']; ?>">
              <div class="member-header">
                <span>Partylist Members</span>
                <div>
                  <input type="checkbox" id="select-all-members-<?php echo $row['partylist_ID']; ?>" class="select-all-members">
                  <label for="select-all-members-<?php echo $row['partylist_ID']; ?>" style="font-size: 0.8rem; color: #64748b; cursor: pointer;">Select All</label>
                </div>
              </div>
              <?php
              // Get all members of this partylist
              $partylist_id = $row['partylist_ID'];
              $member_sql = "SELECT c.*, p.positionName 
                            FROM candidates c 
                            LEFT JOIN positions p ON c.position_ID = p.position_ID 
                            WHERE c.partylist_ID = $partylist_id";
              $member_result = $conn->query($member_sql);
              
              if ($member_result->num_rows > 0): ?>
                <?php while($member = $member_result->fetch_assoc()): ?>
                  <div class="member-item">
                    <div>
                      <input type="checkbox" name="selected_members[]" value="<?php echo $member['candidate_ID']; ?>" class="member-checkbox" data-partylist="<?php echo $row['partylist_ID']; ?>">
                    </div>
                    <div class="member-photo-container">
                      <!-- UPDATED: Photo with initials fallback for members -->
                      <div class="photo-with-fallback" onclick="previewImage('<?php echo !empty($member['photo_path']) ? '../../Student/Application/' . htmlspecialchars($member['photo_path']) : ''; ?>', '<?php echo htmlspecialchars($member['firstname'] . ' ' . $member['lastname']); ?>')">
                        <?php if (!empty($member['photo_path'])): ?>
                          <img src="../../Student/Application/<?php echo htmlspecialchars($member['photo_path']); ?>" 
                               alt="Profile" 
                               class="photo-image"
                               onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                          <div class="photo-initials <?php echo $member['status']; ?>" style="display: none;">
                            <?php echo substr($member['firstname'], 0, 1) . substr($member['lastname'], 0, 1); ?>
                          </div>
                        <?php else: ?>
                          <div class="photo-initials <?php echo $member['status']; ?>">
                            <?php echo substr($member['firstname'], 0, 1) . substr($member['lastname'], 0, 1); ?>
                          </div>
                        <?php endif; ?>
                      </div>
                      <div>
                        <strong><?php echo htmlspecialchars($member['firstname'] . ' ' . $member['lastname']); ?></strong>
                      </div>
                    </div>
                    <div><?php echo htmlspecialchars($member['positionName']); ?></div>
                    <div>
                      <span class="candidate-status status-<?php echo htmlspecialchars($member['status']); ?>">
                        <?php echo ucfirst($member['status']); ?>
                      </span>
                    </div>
                    <!-- ADDED: Action buttons for each member -->
                    <div class="member-actions">
                      <?php if ($member['status'] === 'pending'): ?>
                        <button class="action-btn approve-btn" onclick="approveCandidate(<?php echo $member['candidate_ID']; ?>, 'candidate')">
                          <i class="fas fa-check"></i> Approve
                        </button>
                        <button class="action-btn reject-btn" onclick="rejectCandidate(<?php echo $member['candidate_ID']; ?>, 'candidate')">
                          <i class="fas fa-times"></i> Reject
                        </button>
                      <?php elseif ($member['status'] === 'approved'): ?>
                        <button class="action-btn reject-btn" onclick="rejectCandidate(<?php echo $member['candidate_ID']; ?>, 'candidate')">
                          <i class="fas fa-times"></i> Reject
                        </button>
                      <?php else: ?>
                        <button class="action-btn approve-btn" onclick="approveCandidate(<?php echo $member['candidate_ID']; ?>, 'candidate')">
                          <i class="fas fa-check"></i> Approve
                        </button>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endwhile; ?>
              <?php else: ?>
                <div class="empty-state" style="padding: 30px;">
                  <i class="fas fa-users-slash"></i>
                  <p>No members found for this partylist.</p>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <!-- If no partylists exist -->
        <div class="candidate-card">
          <div class="empty-state">
            <i class="fas fa-users-slash"></i>
            <h3>No Partylists Found</h3>
            <p>No partylists found matching your filters.</p>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  
</main>

<!-- Image Preview Modal -->
<div class="image-preview-modal" id="imagePreviewModal">
    <div class="image-preview-content">
        <button class="close-preview" onclick="closePreview()">&times;</button>
        <div id="previewImageContainer">
            <!-- Image or placeholder will be inserted here -->
        </div>
        <div class="preview-candidate-name" id="previewCandidateName"></div>
        <div class="no-image-text" id="noImageText" style="display: none;">No image available for this candidate</div>
    </div>


<script>
// Filter organization dropdown based on selected category
function updateFilterOrganizations() {
    const categorySelect = document.getElementById('filterCategory');
    const organizationSelect = document.getElementById('filterOrganization');
    const selectedCategory = categorySelect.value;
    
    if (selectedCategory === "") {
        // No category selected - disable organization dropdown
        organizationSelect.disabled = true;
        organizationSelect.selectedIndex = 0;
        // Update the first option text
        organizationSelect.options[0].text = "Select a category first";
    } else {
        // Category selected - enable organization dropdown
        organizationSelect.disabled = false;
        organizationSelect.options[0].text = "All Organizations";
        
        // Show/hide organization options based on selected category
        const allOptions = organizationSelect.querySelectorAll('option');
        allOptions.forEach(option => {
            if (option.value === "" || option.value === "0") {
                // Always show "All Organizations" option
                option.style.display = 'block';
                option.disabled = false;
            } else {
                const optionCategory = option.getAttribute('data-category');
                if (optionCategory === selectedCategory) {
                    option.style.display = 'block';
                    option.disabled = false;
                } else {
                    option.style.display = 'none';
                    option.disabled = true;
                }
            }
        });
    }
    
    // Also update positions when category changes
    updateFilterPositions();
}

// Update positions based on organization (you can extend this if positions are organization-specific)
function updateFilterPositions() {
    // This function can be extended if positions need to be filtered by organization
    // Currently positions are shown for all organizations
}

// Clear all filters
function clearFilters() {
    // Redirect to the page without any filter parameters
    const currentType = '<?php echo $filter_type; ?>';
    window.location.href = `candidate_Management.php?type=${currentType}`;
}

// Sort table function
function sortTable(column) {
    const currentSort = document.getElementById('sortField').value;
    const currentOrder = document.getElementById('sortOrder').value;
    
    let newOrder = 'ASC';
    
    // If clicking the same column, toggle the order
    if (currentSort === column) {
        newOrder = currentOrder === 'ASC' ? 'DESC' : 'ASC';
    }
    
    // Update hidden fields
    document.getElementById('sortField').value = column;
    document.getElementById('sortOrder').value = newOrder;
    
    // Submit the form
    document.getElementById('filterForm').submit();
}

// Initialize filters on page load
document.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.getElementById('filterCategory');
    const organizationSelect = document.getElementById('filterOrganization');
    
    // If a category is already selected from URL parameters, enable organization dropdown
    if (categorySelect.value !== "") {
        organizationSelect.disabled = false;
        organizationSelect.options[0].text = "All Organizations";
        updateFilterOrganizations(); // This will filter organizations based on selected category
    } else {
        // No category selected - keep organization disabled
        organizationSelect.disabled = true;
        organizationSelect.options[0].text = "Select a category first";
    }
});

// Toggle show/hide for partylist members
function toggleMembers(partylistId) {
  const memberSection = document.getElementById('members-' + partylistId);
  const viewBtn = document.getElementById('view-btn-' + partylistId);
  
  if (memberSection.classList.contains('show')) {
    memberSection.classList.remove('show');
    viewBtn.innerHTML = '<i class="fas fa-eye"></i> View Members';
  } else {
    // Close others first
    document.querySelectorAll('.partylist-members.show').forEach(section => {
      section.classList.remove('show');
      const btnId = section.id.replace('members-', 'view-btn-');
      const btn = document.getElementById(btnId);
      if (btn) btn.innerHTML = '<i class="fas fa-eye"></i> View Members';
    });
    memberSection.classList.add('show');
    viewBtn.innerHTML = '<i class="fas fa-eye-slash"></i> Hide Members';
  }
}

// Image preview functionality
function previewImage(imageSrc, candidateName) {
    const modal = document.getElementById('imagePreviewModal');
    const imageContainer = document.getElementById('previewImageContainer');
    const candidateNameElement = document.getElementById('previewCandidateName');
    const noImageText = document.getElementById('noImageText');
    
    candidateNameElement.textContent = candidateName;
    
    if (imageSrc) {
        imageContainer.innerHTML = `<img src="${imageSrc}" alt="${candidateName}" onerror="handleImageError()">`;
        noImageText.style.display = 'none';
    } else {
        imageContainer.innerHTML = `
            <div class="preview-placeholder">
                <i class="fas fa-user-slash"></i>
                <div>No Profile Image</div>
            </div>
        `;
        noImageText.style.display = 'block';
    }
    
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closePreview() {
    const modal = document.getElementById('imagePreviewModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

function handleImageError() {
    const imageContainer = document.getElementById('previewImageContainer');
    const noImageText = document.getElementById('noImageText');
    
    imageContainer.innerHTML = `
        <div class="preview-placeholder">
            <i class="fas fa-exclamation-triangle"></i>
            <div>Image Not Found</div>
        </div>
    `;
    noImageText.style.display = 'block';
}

// Close modal when clicking outside the content
document.getElementById('imagePreviewModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closePreview();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePreview();
    }
});

// Approve candidate or partylist
function approveCandidate(id, type = 'candidate') {
    let message = type === 'candidate' 
        ? "Are you sure you want to approve this candidate?" 
        : "Are you sure you want to approve this partylist?";
    
    if (confirm(message)) {
        let formData = new FormData();
        formData.append('candidate_id', id);
        formData.append('type', type);

        // Show loading state
        const approveBtn = event.target;
        const originalText = approveBtn.innerHTML;
        approveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Approving...';
        approveBtn.disabled = true;

        fetch('approve_candidate.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
            // Always reload to show updated counts
            location.reload();
        })
        .catch(error => {
            console.error('Error:', error);
            alert("Something went wrong!");
            approveBtn.innerHTML = originalText;
            approveBtn.disabled = false;
        });
    }
}

// Reject candidate or partylist
function rejectCandidate(id, type = 'candidate') {
    let message = type === 'candidate' 
        ? "Are you sure you want to reject this candidate?" 
        : "Are you sure you want to reject this partylist?";
    
    if (confirm(message)) {
        let formData = new FormData();
        formData.append('candidate_id', id);
        formData.append('type', type);

        // Show loading state
        const rejectBtn = event.target;
        const originalText = rejectBtn.innerHTML;
        rejectBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Rejecting...';
        rejectBtn.disabled = true;

        fetch('reject_candidate.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
            // Always reload to show updated counts
            location.reload();
        })
        .catch(error => {
            console.error('Error:', error);
            alert("Something went wrong!");
            rejectBtn.innerHTML = originalText;
            rejectBtn.disabled = false;
        });
    }
}

// Enhanced select all functionality for partylist members
document.addEventListener('click', function(e) {
  if (e.target.classList.contains('select-all-members')) {
    const partylistId = e.target.id.replace('select-all-members-', '');
    const memberCheckboxes = document.querySelectorAll(`.member-checkbox[data-partylist="${partylistId}"]`);
    memberCheckboxes.forEach(cb => {
      cb.checked = e.target.checked;
    });
  }
});

// Select all functionality for independent candidates
document.getElementById("select-all")?.addEventListener("click", function() {
  let checkboxes = document.querySelectorAll("input[name='selected_ids[]']");
  checkboxes.forEach(cb => cb.checked = this.checked);
});

function deleteSelected() {
  const filterType = '<?php echo $filter_type; ?>';
  let selectedItems = [];
  let itemType = '';

  if (filterType === 'independent') {
    // Delete independent candidates
    selectedItems = Array.from(document.querySelectorAll("input[name='selected_ids[]']:checked"))
                        .map(cb => cb.value);
    itemType = 'candidates';
  } else {
    // Delete partylists and/or members
    const selectedPartylists = Array.from(document.querySelectorAll("input[name='selected_partylists[]']:checked"))
                                   .map(cb => cb.value);
    const selectedMembers = Array.from(document.querySelectorAll("input[name='selected_members[]']:checked"))
                                .map(cb => cb.value);
    
    selectedItems = {
      partylists: selectedPartylists,
      members: selectedMembers
    };
    itemType = 'mixed';
  }

  // Check if any items are selected
  let totalSelected = 0;
  if (filterType === 'independent') {
    totalSelected = selectedItems.length;
  } else {
    totalSelected = selectedItems.partylists.length + selectedItems.members.length;
  }

  if (totalSelected === 0) {
    alert("Please select at least one item to delete.");
    return;
  }

  let message = "Are you sure you want to delete the selected item(s)?";
  if (filterType === 'partylist') {
    let details = [];
    if (selectedItems.partylists.length > 0) {
      details.push(selectedItems.partylists.length + " partylist(s)");
    }
    if (selectedItems.members.length > 0) {
      details.push(selectedItems.members.length + " member(s)");
    }
    message = "Are you sure you want to delete the selected " + details.join(" and ") + "?";
  }

  if (confirm(message)) {
    let formData = new FormData();
    
    if (filterType === 'independent') {
      formData.append('delete_selected', 'true');
      formData.append('type', 'independent');
      selectedItems.forEach(id => formData.append('selected_ids[]', id));
    } else {
      formData.append('delete_selected', 'true');
      formData.append('type', 'partylist');
      selectedItems.partylists.forEach(id => formData.append('selected_partylists[]', id));
      selectedItems.members.forEach(id => formData.append('selected_members[]', id));
    }

    fetch('delete_Candidate.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      alert(data.message);
      if (data.status === "success") {
        location.reload();
      }
    })
    .catch(error => {
      console.error('Error:', error);
      alert("An error occurred while deleting the selected items.");
    });
  }
}

// Enhanced search function
document.addEventListener('DOMContentLoaded', function() {
  const searchInput = document.getElementById('searchInput');
  
  searchInput.addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    
    // For independent candidates (table rows)
    const tableRows = document.querySelectorAll('tbody tr');
    if (tableRows.length > 0) {
      tableRows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
      });
    }
    
    // For partylists (cards) - search both card content AND hidden member data
    const candidateCards = document.querySelectorAll('.candidate-card');
    if (candidateCards.length > 0) {
      candidateCards.forEach(card => {
        let found = false;
        
        // Search visible card content
        const cardText = card.querySelector('.candidate-header, .candidate-details').textContent.toLowerCase();
        if (cardText.includes(searchTerm)) {
          found = true;
        }
        
        // Search hidden member data
        const memberSection = card.querySelector('.partylist-members');
        if (memberSection) {
          const memberText = memberSection.textContent.toLowerCase();
          if (memberText.includes(searchTerm)) {
            found = true;
            // Auto-expand if member matches search
            memberSection.classList.add('show');
          }
        }
        
        card.style.display = found ? '' : 'none';
      });
    }
  });
});

function toggleSidebar() {
  document.querySelector("aside").classList.toggle("active");
}

// Add loaded class to main when page loads
document.addEventListener('DOMContentLoaded', function() {
  const main = document.querySelector('main');
  main.classList.add('loaded');
  
  // Optional: Add transition for filter changes
  const filterButtons = document.querySelectorAll('.filter-btn');
  filterButtons.forEach(button => {
    button.addEventListener('click', function(e) {
      if (!this.classList.contains('active')) {
        // Add a subtle fade out/in when switching filters
        const container = document.querySelector('.candidates-container');
        container.style.opacity = '0.7';
        container.style.transform = 'translateY(5px)';
        
        setTimeout(() => {
          container.style.opacity = '1';
          container.style.transform = 'translateY(0)';
        }, 300);
      }
    });
  });
});

function printVisibleCandidates() {
    const candidatesContainer = document.querySelector('.candidates-container');

    if (!candidatesContainer) {
        alert("No candidates to print.");
        return;
    }

    let contentToPrint = '';

    // Check if independent tab is active
    const independentTable = candidatesContainer.querySelector('table');
    if (independentTable) {
        // Get table HTML
        contentToPrint = `<h2 style="text-align:center;">Independent Candidates</h2>` + independentTable.outerHTML;
    } else {
        // Partylist tab
        const visibleCards = candidatesContainer.querySelectorAll('.candidate-card');
        if (visibleCards.length === 0) {
            alert("No partylists to print.");
            return;
        }

        visibleCards.forEach(card => {
            const name = card.querySelector('.candidate-name')?.innerText || 'Partylist';
            const members = card.querySelector('.partylist-members');
            contentToPrint += `<h2 style="text-align:center;">${name}</h2>`;
            if (members) contentToPrint += members.innerHTML;
        });
    }

    // Save original page
    const originalContent = document.body.innerHTML;

    // Replace body with content to print
    document.body.innerHTML = contentToPrint;

    // Trigger print
    window.print();

    // Restore original page
    document.body.innerHTML = originalContent;

    // Reload JS to make buttons/toggles work again
    location.reload();
}




</script>

<script>
window.onbeforeprint = function() {
  // Expand all hidden sections
  document.querySelectorAll(".hidden, .collapsed").forEach(el => {
    el.classList.remove("hidden", "collapsed");
    el.style.display = "block";
  });

  // If your results section loads via JS onclick, force-click it
  const showBtns = document.querySelectorAll(".show-results-btn");
  showBtns.forEach(btn => btn.click());
};
</script>


</body>
</html>

<?php 
// Helper function to get sort class
function getSortClass($column) {
    $sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'candidate_ID';
    $sort_order = isset($_GET['order']) ? $_GET['order'] : 'DESC';
    
    if ($sort_by === $column) {
        return $sort_order === 'ASC' ? 'asc' : 'desc';
    }
    return '';
}

$conn->close(); 
?>

