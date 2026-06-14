<?php

// Database connection
include '../../database.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle AJAX request for election results
if (isset($_POST['action']) && $_POST['action'] === 'get_results' && isset($_POST['election_id'])) {
    $election_id = intval($_POST['election_id']);
    echo getElectionResults($election_id, $conn);
    exit;
}

//publish/unpublish action
if (isset($_POST['action']) && $_POST['action'] === 'toggle_publish') {
    $election_id = intval($_POST['election_id']);
    $current_status = intval($_POST['current_status']);
    $new_status = $current_status ? 0 : 1;
    
    $update_query = "UPDATE elections SET published = ? WHERE election_id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("ii", $new_status, $election_id);
    $stmt->execute();
    
    header("Location: result_Admin.php");
    exit;
}

// Fetch all elections
$elections_query = "SELECT e.*, c.categoryName, o.organizationName 
                   FROM elections e 
                   LEFT JOIN categories c ON e.category_id = c.category_ID 
                   LEFT JOIN organizations o ON e.organization_id = o.organization_ID 
                   ORDER BY e.created_at DESC";
$elections_result = $conn->query($elections_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style_ResultA.css">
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
                <a href="../Dashboard Admin/dashboard_Admin.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="../Election Management/election_Management.php"><i class="fas fa-chart-line"></i> Election Management</a>
                <a href="../Candidate Management/candidate_Management.php"><i class="fas fa-users"></i> Candidate Management</a>
                <a href="../Organization Management/organization_Management.php"><i class="fas fa-sitemap"></i> Organization Management</a>
                <a href="../Voter Management/voter_Management.php"><i class="fas fa-user-friends"></i> Voters Management</a>
                <a href="#" class="active"><i class="fas fa-chart-bar"></i> Result Management</a>
            </nav>
        </div>
        <div>
            <a href="../about.php"><i class="fas fa-info-circle"></i>About</a>
            <a href="studentlogout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main>
        <h1>Election Results</h1>
        <p class="page-description">View and manage election results, publish outcomes to students</p>

         <div class="print-container">
    <button onclick="printElectionWinners()" class="print-btn">
        <i class="fa fa-print"></i> Print / Export PDF
    </button>
</div>


        <!-- Search Box -->
        <div class="search-box">
            <input type="text" class="search-input" id="searchInput" placeholder="Search elections by title...">
            <i class="fas fa-search search-icon"></i>
        </div>

        <div class="filter-section fade-in">
            <div class="filter-row">
                <div class="filter-group">
                    <label class="filter-label"><i class="fas fa-filter"></i> Filter by Status:</label>
                    <select class="filter-select" id="statusFilter">
                        <option value="all">All Elections</option>
                        <option value="active">Active Elections</option>
                        <option value="upcoming">Upcoming Elections</option>
                        <option value="ended">Ended Elections</option>
                    </select>
                </div>
            </div>
        </div>

        <div id="elections-container">
            <?php 
            date_default_timezone_set('Asia/Manila');
            $election_index = 0;
            $elections_result->data_seek(0); // Reset pointer
            while ($election = $elections_result->fetch_assoc()): 
                $current_time = time();
                $start_time = strtotime($election['start_time']);
                $end_time = strtotime($election['end_time']);
                
                if ($current_time < $start_time) {
                    $election_status = 'upcoming';
                } else if ($current_time >= $start_time && $current_time <= $end_time) {
                    $election_status = 'active';
                } else {
                    $election_status = 'ended';
                }
            ?>
            <div class="results-container slide-up" 
                 data-status="<?php echo $election_status; ?>"
                 data-title="<?php echo htmlspecialchars(strtolower($election['title'])); ?>">
                <div class="election-header" onclick="toggleElectionResults(this)">
                    <div class="election-title">
                        <i class="fas fa-poll"></i>
                        <?php echo htmlspecialchars($election['title']); ?>
                    </div>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div class="election-status status-<?php echo $election_status; ?>">
                            <?php echo ucfirst($election_status); ?>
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
                            <span class="detail-label">Start Time</span>
                            <span class="detail-value">
                                <i class="fas fa-calendar-check"></i> <?php echo date('M j, Y g:i A', $start_time); ?>
                            </span>
                        </div>
                        <div class="election-detail">
                            <span class="detail-label">End Time</span>
                            <span class="detail-value">
                                <i class="fas fa-calendar-times"></i> <?php echo date('M j, Y g:i A', $end_time); ?>
                            </span>
                        </div>
                        <div class="election-detail">
                            <span class="detail-label">Published</span>
                            <span class="detail-value">
                                <span class="published-status published-<?php echo $election['published'] ? 'true' : 'false'; ?>">
                                    <i class="fas fa-<?php echo $election['published'] ? 'eye' : 'eye-slash'; ?>"></i>
                                    <?php echo $election['published'] ? 'Published' : 'Not Published'; ?>
                                </span>
                            </span>
                        </div>
                    </div>

                    <div class="election-actions">
                        <button class="action-btn view-btn" onclick="loadElectionResults(<?php echo $election['election_id']; ?>, this)">
                            <i class="fas fa-chart-bar"></i> Show Results
                        </button>
                        
                        <?php if ($election_status === 'ended'): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="toggle_publish">
                            <input type="hidden" name="election_id" value="<?php echo $election['election_id']; ?>">
                            <input type="hidden" name="current_status" value="<?php echo $election['published']; ?>">
                            <button type="submit" class="action-btn <?php echo $election['published'] ? 'delete-btn' : 'download-btn'; ?>">
                                <i class="fas <?php echo $election['published'] ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>
                                <?php echo $election['published'] ? 'Unpublish' : 'Publish'; ?>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>

                    <div id="results-<?php echo $election['election_id']; ?>" class="results-content" style="display: none; margin-top: 20px;">
                        <!-- Results will be loaded here via AJAX -->
                    </div>
                </div>
            </div>
            <?php 
            $election_index++;
            endwhile; 
            ?>
            
            <?php if ($elections_result->num_rows === 0): ?>
                <div class="no-results">
                    <i class="fas fa-chart-bar"></i>
                    <h3>No Elections Available</h3>
                    <p>There are no elections created yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="script_resultAdmin.js"></script>
    
    
    
</body>
</html>

<?php
// Function to get election results with tie detection and year-level breakdown
function getElectionResults($election_id, $conn) {
    // Fetch election details
    $election_query = "SELECT e.*, c.categoryName, o.organizationName 
                      FROM elections e 
                      LEFT JOIN categories c ON e.category_id = c.category_ID 
                      LEFT JOIN organizations o ON e.organization_id = o.organization_ID 
                      WHERE e.election_id = ?";
    $stmt = $conn->prepare($election_query);
    $stmt->bind_param("i", $election_id);
    $stmt->execute();
    $election = $stmt->get_result()->fetch_assoc();
    
    if (!$election) {
        return '<div class="error-message">Election not found.</div>';
    }
    
    // Fetch positions for this election
    $positions_query = "SELECT p.* FROM positions p 
                       WHERE (p.category_ID = ?) 
                       AND (p.organization_ID = ? OR p.organization_ID IS NULL OR ? IS NULL)
                       ORDER BY p.position_ID ASC";
    
    $stmt = $conn->prepare($positions_query);
    $stmt->bind_param("iii", $election['category_id'], $election['organization_id'], $election['organization_id']);
    $stmt->execute();
    $positions_result = $stmt->get_result();
    
    $output = '<div class="election-results">';
    
    $has_results = false;
    
    while ($position = $positions_result->fetch_assoc()) {
        // First Past the Post Algorithm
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
        $stmt->bind_param("iiiii", $election_id, $position['position_ID'], $election['category_id'], $election['organization_id'], $election['organization_id']);
        $stmt->execute();
        $candidates_result = $stmt->get_result();
        
        $candidates = [];
        $total_votes = 0;
        $max_votes = 0;
        $winners = []; // Array to store all winners (for tie detection)
        
        while ($candidate = $candidates_result->fetch_assoc()) {
            // Get year-level breakdown for this candidate
            $year_breakdown_query = "SELECT s.year_level, COUNT(v.vote_id) as year_votes
                                   FROM votes v
                                   JOIN student s ON v.voter_id = s.id
                                   WHERE v.election_id = ? 
                                   AND v.candidate_id = ?
                                   GROUP BY s.year_level
                                   ORDER BY FIELD(s.year_level, '1st Year', '2nd Year', '3rd Year', '4th Year')";
            
            $stmt_year = $conn->prepare($year_breakdown_query);
            $stmt_year->bind_param("ii", $election_id, $candidate['candidate_ID']);
            $stmt_year->execute();
            $year_result = $stmt_year->get_result();
            
            $year_breakdown = [];
            $total_candidate_votes = 0;
            
            while ($year_data = $year_result->fetch_assoc()) {
                $year_breakdown[$year_data['year_level']] = $year_data['year_votes'];
                $total_candidate_votes += $year_data['year_votes'];
            }
            
            // Calculate percentages for year breakdown
            $year_percentages = [];
            foreach ($year_breakdown as $year => $votes) {
                $year_percentages[$year] = $total_candidate_votes > 0 ? ($votes / $total_candidate_votes) * 100 : 0;
            }
            
            // Store year breakdown data
            $candidate['year_breakdown'] = $year_breakdown;
            $candidate['year_percentages'] = $year_percentages;
            $candidate['total_candidate_votes'] = $total_candidate_votes;
            
            $candidates[] = $candidate;
            
            // Track max votes and winners for tie detection
            if ($candidate['vote_count'] > $max_votes) {
                $max_votes = $candidate['vote_count'];
                $winners = [$candidate['candidate_ID']]; // Reset winners with new highest
            } elseif ($candidate['vote_count'] == $max_votes && $max_votes > 0) {
                $winners[] = $candidate['candidate_ID']; // Add to winners for tie
            }
            
            $total_votes += $candidate['vote_count'];
        }
        
        // Get total distinct voters for this position
        $total_voters_query = "SELECT COUNT(DISTINCT voter_id) as total_voters 
                              FROM votes 
                              WHERE election_id = ? AND position_id = ?";
        $stmt = $conn->prepare($total_voters_query);
        $stmt->bind_param("ii", $election_id, $position['position_ID']);
        $stmt->execute();
        $voters_result = $stmt->get_result()->fetch_assoc();
        $total_voters = $voters_result['total_voters'] ?? 0;
        
        if ($total_voters === 0) {
            $org_voters_query = "SELECT COUNT(*) as total_voters 
                                FROM student 
                                WHERE organization_ID = ? OR ? IS NULL";
            $stmt = $conn->prepare($org_voters_query);
            $stmt->bind_param("ii", $election['organization_id'], $election['organization_id']);
            $stmt->execute();
            $org_result = $stmt->get_result()->fetch_assoc();
            $total_voters = $org_result['total_voters'] ?? 0;
        }
        
        if (count($candidates) === 0) {
            continue;
        }
        
        // Check if there's a tie
        $is_tie = count($winners) > 1 && $max_votes > 0;
        
        $has_results = true;
        
        $output .= '<div class="position-results">';
        $output .= '<h3 class="position-title">';
        $output .= '<i class="fas fa-bullhorn"></i>';
        $output .= htmlspecialchars($position['positionName']);
        $output .= '</h3>';
        
        // Display tie notice if there's a tie
        if ($is_tie) {
            $output .= '<div class="tie-notice">';
            $output .= '<i class="fas fa-exclamation-triangle"></i>';
            $output .= '<strong>Tie Detected!</strong> Multiple candidates have ' . $max_votes . ' votes. All are considered winners.';
            $output .= '</div>';
        }
        
        foreach ($candidates as $candidate) {
            $percentage = $total_voters > 0 ? ($candidate['vote_count'] / $total_voters) * 100 : 0;
            $is_winner = in_array($candidate['candidate_ID'], $winners) && $candidate['vote_count'] > 0;
            $is_tie_winner = $is_winner && $is_tie;
            
            $output .= '<div class="candidate-row ' . ($is_winner ? ($is_tie_winner ? 'tie-winner' : 'winner') : '') . '">';
            
            // Candidate photo
            if (!empty($candidate['photo_path'])) {
                $output .= '<img src="../../Student/Application/' . htmlspecialchars($candidate['photo_path']) . '" 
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
            
            if ($is_winner) {
                if ($is_tie_winner) {
                    $output .= '<div class="tie-badge">';
                    $output .= '<i class="fas fa-trophy"></i> Tie Winner';
                    $output .= '</div>';
                } else {
                    $output .= '<div class="winner-badge">';
                    $output .= '<i class="fas fa-trophy"></i> Winner';
                    $output .= '</div>';
                }
            }
            
            $output .= '</div>'; // candidate-row
            
            // Year-level breakdown section - ALWAYS SHOW THIS
            $output .= '<div class="breakdown-section">';
            $output .= '<div class="breakdown-title">';
            $output .= '<i class="fas fa-chart-pie"></i>';
            $output .= 'Year-Level Breakdown:';
            $output .= '</div>';
            
            $year_levels = ['1st Year', '2nd Year', '3rd Year', '4th Year'];
            $colors = ['#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4'];
            
            foreach ($year_levels as $index => $year) {
                $year_votes = $candidate['year_breakdown'][$year] ?? 0;
                $year_percentage = $candidate['year_percentages'][$year] ?? 0;
                
                $output .= '<div class="year-breakdown">';
                $output .= '<div class="year-label">' . $year . '</div>';
                $output .= '<div class="year-bar">';
                $output .= '<div class="year-segment" data-percentage="' . $year_percentage . '" style="width: 0%; background-color: ' . $colors[$index] . ';">';
                if ($year_percentage >= 15) {
                    $output .= number_format($year_percentage, 1) . '% (' . $year_votes . ' votes)';
                }
                $output .= '</div>';
                $output .= '</div>';
                if ($year_percentage < 15) {
                    $output .= '<div class="year-votes">';
                    $output .= number_format($year_percentage, 1) . '% (' . $year_votes . ' votes)';
                    $output .= '</div>';
                }
                $output .= '</div>';
            }
            
            $output .= '</div>'; // breakdown-section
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