<?php
date_default_timezone_set('Asia/Manila');

// Database connection with error handling
include '../../database.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to safely execute queries and handle errors
function executeQuery($conn, $query, $params = []) {
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        return false;
    }
    
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error);
        return false;
    }
    
    return $stmt->get_result();
}

// Fetch all categories
$categories = [];
$categories_query = "SELECT * FROM categories";
$categories_result = executeQuery($conn, $categories_query);

if ($categories_result) {
    while ($row = $categories_result->fetch_assoc()) {
        $categories[$row['category_ID']] = $row;
    }
}

// Fetch organizations by category
$organizations_by_category = [];
$organizations_query = "SELECT * FROM organizations";
$organizations_result = executeQuery($conn, $organizations_query);

if ($organizations_result) {
    while ($row = $organizations_result->fetch_assoc()) {
        $category_id = $row['category_ID'];
        if (!isset($organizations_by_category[$category_id])) {
            $organizations_by_category[$category_id] = [];
        }
        $organizations_by_category[$category_id][] = $row;
    }
}

// Fetch published elections that have ended
$current_time = date('Y-m-d H:i:s');
$elections_query = "SELECT e.*, c.categoryName, o.organizationName 
                   FROM elections e 
                   LEFT JOIN categories c ON e.category_id = c.category_ID 
                   LEFT JOIN organizations o ON e.organization_id = o.organization_ID 
                   WHERE e.published = 1 AND e.end_time < ?
                   ORDER BY e.end_time DESC";
$elections_result = executeQuery($conn, $elections_query, [$current_time]);

$elections_data = [];
if ($elections_result) {
    while ($election = $elections_result->fetch_assoc()) {
        $elections_data[] = $election;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results - Student</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"/>
    <link rel="stylesheet" href="style_ResultS.css">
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
                <a href="../Dashboard Student/dashboard_Student.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="../Partylist/partylist.php"><i class="fas fa-users"></i> Candidates</a>
                <a href="../Application/application.php"><i class="fas fa-file-alt"></i> Application</a>
                <a href="#" class="active"><i class="fas fa-chart-bar"></i> Results</a>
            </nav>
        </div>
        <div>
            <a href="../about.php"><i class="fas fa-info-circle"></i>About</a>
            <a href="studentlogout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main>
        <h1>Election Results</h1>

        <!-- Search Box -->
        <div class="search-box">
            <input type="text" class="search-input" id="searchInput" placeholder="Search elections by title...">
            <i class="fas fa-search search-icon"></i>
        </div>

        <div class="filter-section fade-in">
            <div class="filter-row">
                <div class="filter-group">
                    <label class="filter-label"><i class="fas fa-tag"></i> Filter by Category:</label>
                    <select class="filter-select" id="categoryFilter">
                        <option value="all">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['category_ID']; ?>">
                            <?php echo htmlspecialchars($category['categoryName']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div id="organizationFilterContainer" class="organization-filter">
                    <div class="filter-group">
                        <label class="filter-label"><i class="fas fa-building"></i> Filter by Organization:</label>
                        <select class="filter-select" id="organizationFilter">
                            <option value="all">All Organizations</option>
                            <!-- Organizations will be populated by JavaScript -->
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div id="elections-container">
            <?php if (!empty($elections_data)): ?>
                <?php $election_index = 0; ?>
                <?php foreach ($elections_data as $election): ?>
                <div class="results-container slide-up" 
                     data-category="<?php echo $election['category_id']; ?>" 
                     data-organization="<?php echo $election['organization_id'] ?? 'none'; ?>"
                     data-title="<?php echo htmlspecialchars(strtolower($election['title'])); ?>"
                     style="animation-delay: <?php echo $election_index * 0.1; ?>s">
                    <div class="election-header" onclick="toggleElectionResults(this)">
                        <div class="election-title">
                            <i class="fas fa-poll"></i>
                            <?php echo htmlspecialchars($election['title']); ?>
                        </div>
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div class="election-status">
                                <i class="fas fa-check-circle"></i> Published
                            </div>
                            <button class="collapse-toggle">
                                <i class="fas fa-chevron-down"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="election-content">
                        <div class="election-details">
                            <div class="election-detail">
                                <span class="detail-label">Category</span>
                                <span class="detail-value">
                                    <i class="fas fa-tag"></i> <?php echo htmlspecialchars($election['categoryName']); ?>
                                </span>
                            </div>
                            <div class="election-detail">
                                <span class="detail-label">Organization</span>
                                <span class="detail-value">
                                    <i class="fas fa-building"></i> <?php echo !empty($election['organizationName']) ? htmlspecialchars($election['organizationName']) : 'None'; ?>
                                </span>
                            </div>
                            <div class="election-detail">
                                <span class="detail-label">Ended</span>
                                <span class="detail-value">
                                    <i class="fas fa-calendar-times"></i> <?php echo date('M j, Y g:i A', strtotime($election['end_time'])); ?>
                                </span>
                            </div>
                        </div>

                        <?php echo getElectionResults($election['election_id'], $conn); ?>
                    </div>
                </div>
                <?php $election_index++; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-chart-bar"></i>
                    <h3>No Published Results Available</h3>
                    <p>There are no published election results at this time.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        const organizationsByCategory = <?php echo json_encode($organizations_by_category); ?>;
    </script>
    <script src="script_ResultS.js"></script>
</body>
</html>

<?php
// Function to get election results (SHOWING WINNERS ONLY)
function getElectionResults($election_id, $conn) {
    // Fetch election details
    $election_query = "SELECT e.*, c.categoryName, o.organizationName 
                      FROM elections e 
                      LEFT JOIN categories c ON e.category_id = c.category_ID 
                      LEFT JOIN organizations o ON e.organization_id = o.organization_ID 
                      WHERE e.election_id = ?";
    $stmt = $conn->prepare($election_query);
    if (!$stmt) {
        return '<div class="error-message">Database error: ' . $conn->error . '</div>';
    }
    
    $stmt->bind_param("i", $election_id);
    if (!$stmt->execute()) {
        return '<div class="error-message">Execution error: ' . $stmt->error . '</div>';
    }
    
    $election_result = $stmt->get_result();
    if (!$election_result) {
        return '<div class="error-message">Result error: ' . $conn->error . '</div>';
    }
    
    $election = $election_result->fetch_assoc();
    if (!$election) {
        return '<div class="error-message">Election not found.</div>';
    }
    
    // Fetch positions for this election
    $positions_query = "SELECT p.* FROM positions p 
                       WHERE (p.category_ID = ?) 
                       AND (p.organization_ID = ? OR p.organization_ID IS NULL OR ? IS NULL)
                       ORDER BY p.position_ID ASC";
    
    $stmt = $conn->prepare($positions_query);
    if (!$stmt) {
        return '<div class="error-message">Database error: ' . $conn->error . '</div>';
    }
    
    $stmt->bind_param("iii", $election['category_id'], $election['organization_id'], $election['organization_id']);
    if (!$stmt->execute()) {
        return '<div class="error-message">Execution error: ' . $stmt->error . '</div>';
    }
    
    $positions_result = $stmt->get_result();
    if (!$positions_result) {
        return '<div class="error-message">Result error: ' . $conn->error . '</div>';
    }
    
    $output = '<div class="election-results">';
    $has_results = false;
    
    while ($position = $positions_result->fetch_assoc()) {
        // First Past the Post Algorithm - Get candidates with votes
        $results_query = "SELECT c.candidate_ID, c.firstname, c.lastname, c.photo_path, 
                         c.application_type, pl.partylistName,
                         COUNT(v.vote_id) as vote_count
                         FROM candidates c
                         LEFT JOIN partylists pl ON c.partylist_ID = pl.partylist_ID
                         LEFT JOIN votes v ON c.candidate_ID = v.candidate_id AND v.election_id = ?
                         WHERE c.position_ID = ? 
                         AND c.status = 'approved'
                         AND c.category_ID = ?
                         AND (c.organization_ID = ? OR ? IS NULL)
                         GROUP BY c.candidate_ID
                         ORDER BY vote_count DESC";
        
        $stmt = $conn->prepare($results_query);
        if (!$stmt) {
            continue; // Skip this position if there's an error
        }
        
        $stmt->bind_param("iiiii", $election_id, $position['position_ID'], $election['category_id'], $election['organization_id'], $election['organization_id']);
        if (!$stmt->execute()) {
            continue; // Skip this position if there's an error
        }
        
        $candidates_result = $stmt->get_result();
        if (!$candidates_result) {
            continue; // Skip this position if there's an error
        }
        
        $candidates = [];
        $total_votes = 0;
        $max_votes = 0;
        $winners = []; // Array to store all winners (for tie detection)
        
        while ($candidate = $candidates_result->fetch_assoc()) {
            $candidates[] = $candidate;
            
            // Track max votes and winners for tie detection
            if ($candidate['vote_count'] > $max_votes) {
                $max_votes = $candidate['vote_count'];
                $winners = [$candidate]; // Reset winners with new highest
            } elseif ($candidate['vote_count'] == $max_votes && $max_votes > 0) {
                $winners[] = $candidate; // Add to winners for tie
            }
            
            $total_votes += $candidate['vote_count'];
        }
        
        // Get total distinct voters for this position
        $total_voters_query = "SELECT COUNT(DISTINCT voter_id) as total_voters 
                              FROM votes 
                              WHERE election_id = ? AND position_id = ?";
        $stmt = $conn->prepare($total_voters_query);
        $total_voters = 0;
        if ($stmt) {
            $stmt->bind_param("ii", $election_id, $position['position_ID']);
            if ($stmt->execute()) {
                $voters_result = $stmt->get_result();
                if ($voters_result) {
                    $voters_data = $voters_result->fetch_assoc();
                    $total_voters = $voters_data['total_voters'] ?? 0;
                }
            }
        }
        
        if ($total_voters === 0) {
            // Fallback: get total eligible voters from student table
            $org_voters_query = "SELECT COUNT(*) as total_voters 
                                FROM student 
                                WHERE organization_ID = ? OR ? IS NULL";
            $stmt = $conn->prepare($org_voters_query);
            if ($stmt) {
                $stmt->bind_param("ii", $election['organization_id'], $election['organization_id']);
                if ($stmt->execute()) {
                    $org_result = $stmt->get_result();
                    if ($org_result) {
                        $org_data = $org_result->fetch_assoc();
                        $total_voters = $org_data['total_voters'] ?? 0;
                    }
                }
            }
        }
        
        // Only proceed if we have winners
        if (empty($winners)) {
            continue;
        }
        
        // Check if there's a tie
        $is_tie = count($winners) > 1 && $max_votes > 0;
        $has_results = true;
        
        $output .= '<div class="position-results">';
        $output .= '<h3 class="position-title">';
        $output .= '<i class="fas fa-bullhorn"></i>';
        $output .= htmlspecialchars($position['positionName']);
        if ($is_tie) {
            $output .= ' <span style="color: var(--warning); font-size: 14px;">(Tie)</span>';
        }
        $output .= '</h3>';
        
        // Display tie notice if there's a tie
        if ($is_tie) {
            $output .= '<div class="tie-notice">';
            $output .= '<i class="fas fa-exclamation-triangle"></i>';
            $output .= '<strong>Tie Detected!</strong> Multiple candidates have ' . $max_votes . ' votes. All are considered winners.';
            $output .= '</div>';
        }
        
        // Display only winners
        foreach ($winners as $candidate) {
            $percentage = $total_voters > 0 ? ($candidate['vote_count'] / $total_voters) * 100 : 0;
            $is_tie_winner = $is_tie;
            
            $output .= '<div class="candidate-row ' . ($is_tie_winner ? 'tie-winner' : 'winner') . '">';
            
            // Candidate photo
            if (!empty($candidate['photo_path'])) {
                $output .= '<img src="../Application/' . htmlspecialchars($candidate['photo_path']) . '" 
                          alt="Candidate Photo" class="candidate-photo" 
                          onerror="this.style.display=\'none\'; this.nextElementSibling.style.display=\'flex\';">';
                $output .= '<div class="no-photo" style="display: none;">';
                $output .= substr($candidate['firstname'], 0, 1) . substr($candidate['lastname'], 0, 1);
                $output .= '</div>';
            } else {
                $output .= '<div class="no-photo">';
                $output .= substr($candidate['firstname'], 0, 1) . substr($candidate['lastname'], 0, 1);
                $output .= '</div>';
            }
            
            // Candidate info
            $output .= '<div class="candidate-info">';
            $output .= '<div class="candidate-name">' . htmlspecialchars($candidate['firstname'] . ' ' . $candidate['lastname']) . '</div>';
            $output .= '<div class="candidate-category">';
            if ($candidate['application_type'] === 'partylist' && !empty($candidate['partylistName'])) {
                $output .= '(' . htmlspecialchars($candidate['partylistName']) . ')';
            } else {
                $output .= '(Independent)';
            }
            $output .= '</div>';
            $output .= '</div>';
            
            // Vote count and percentage with proper progress bar
            $output .= '<div class="vote-count">' . $candidate['vote_count'] . ' votes</div>';
            $output .= '<div class="vote-percentage-container">';
            $output .= '<div class="vote-percentage">';
            $output .= '<div class="vote-bar" data-percentage="' . $percentage . '" style="width: 0%"></div>';
            $output .= '</div>';
            $output .= '<div class="percentage-text">' . number_format($percentage, 1) . '%</div>';
            $output .= '</div>';
            
            if ($is_tie_winner) {
                $output .= '<div class="tie-badge">';
                $output .= '<i class="fas fa-trophy"></i> Tie Winner';
                $output .= '</div>';
            } else {
                $output .= '<div class="winner-badge">';
                $output .= '<i class="fas fa-trophy"></i> Winner';
                $output .= '</div>';
            }
            
            $output .= '</div>'; // candidate-row
        }
        
        $output .= '</div>'; // position-results
    }
    
    if (!$has_results) {
        $output .= '<div class="no-results" style="text-align: center; padding: 40px;">';
        $output .= '<i class="fas fa-chart-bar" style="font-size: 3rem; color: #ccc; margin-bottom: 15px;"></i>';
        $output .= '<h3>No Results Available</h3>';
        $output .= '<p>There are no voting results for this election yet.</p>';
        $output .= '</div>';
    }
    
    $output .= '</div>';
    
    return $output;
}

$conn->close();
?>