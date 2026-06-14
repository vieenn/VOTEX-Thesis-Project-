<?php

date_default_timezone_set('Asia/Manila');

// Database connection
include '../../database.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_GET['election_id'])) {
    $election_id = intval($_GET['election_id']);
    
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
        echo '<div class="error-message">Election not found.</div>';
        exit;
    }
    
    // Check if election ended
    $current_time = time();
    $end_time = strtotime($election['end_time']);
    $election_ended = $current_time > $end_time;
    
    // Fetch positions for election
    $positions_query = "SELECT p.* FROM positions p 
                       WHERE (p.category_ID = ?) 
                       AND (p.organization_ID = ? OR p.organization_ID IS NULL OR ? IS NULL)
                       ORDER BY p.position_ID ASC";
    
    $stmt = $conn->prepare($positions_query);
    $stmt->bind_param("iii", $election['category_id'], $election['organization_id'], $election['organization_id']);
    $stmt->execute();
    $positions_result = $stmt->get_result();
    
    echo '<div class="election-results">';
    
    // Display election info
    echo '<div class="election-info" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;">';
    echo '<h3 style="margin-top: 0;">' . htmlspecialchars($election['title']) . '</h3>';
    echo '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">';
    echo '<div><strong>Category:</strong> ' . htmlspecialchars($election['categoryName']) . '</div>';
    echo '<div><strong>Organization:</strong> ' . (!empty($election['organizationName']) ? htmlspecialchars($election['organizationName']) : 'None') . '</div>';
    echo '<div><strong>Status:</strong> ' . ($election_ended ? 'Ended' : 'Active') . '</div>';
    echo '<div><strong>Published:</strong> ' . ($election['published'] ? 'Yes' : 'No') . '</div>';
    echo '</div>';
    echo '</div>';
    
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
        $winner_id = null;
        $max_votes = 0;
        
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
            if ($candidate['vote_count'] > $max_votes) {
                $max_votes = $candidate['vote_count'];
                $winner_id = $candidate['candidate_ID'];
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
            // No candidates for this position
            echo '<div class="position-results">';
            echo '<h3 class="position-title">' . htmlspecialchars($position['positionName']) . '</h3>';
            echo '<div style="text-align: center; padding: 20px; color: #666;">';
            echo '<i class="fas fa-users" style="font-size: 2rem; margin-bottom: 10px;"></i>';
            echo '<p>No candidates registered for this position</p>';
            echo '</div>';
            echo '</div>';
            continue;
        }
        
        $has_results = true;
        
        echo '<div class="position-results">';
        echo '<h3 class="position-title">' . htmlspecialchars($position['positionName']) . '</h3>';
        
        foreach ($candidates as $candidate) {
            $percentage = $total_voters > 0 ? ($candidate['vote_count'] / $total_voters) * 100 : 0;
            $is_winner = $candidate['candidate_ID'] === $winner_id && $candidate['vote_count'] > 0;
            
            echo '<div class="candidate-row ' . ($is_winner ? 'winner' : '') . '">';
            
            // Candidate photo
            if (!empty($candidate['photo_path'])) {
                echo '<img src="../../Student/Application/' . htmlspecialchars($candidate['photo_path']) . '" 
                          alt="Candidate Photo" class="candidate-photo" 
                          onerror="this.style.display=\'none\'; this.nextElementSibling.style.display=\'flex\';">';
                echo '<div class="no-photo" style="display: none;"><i class="fas fa-user"></i></div>';
            } else {
                echo '<div class="no-photo"><i class="fas fa-user"></i></div>';
            }
            
            // Candidate info
            echo '<div class="candidate-info">';
            echo '<div class="candidate-name">' . htmlspecialchars($candidate['firstname'] . ' ' . $candidate['lastname']) . '</div>';
            echo '<div class="candidate-category">';
            if ($candidate['application_type'] === 'partylist' && !empty($candidate['partylistName'])) {
                echo '(' . htmlspecialchars($candidate['partylistName']) . ')';
            } else {
                echo '(Independent)';
            }
            echo '</div>';
            echo '</div>';
            
            // Vote count and percentage
            echo '<div class="vote-count">' . $candidate['vote_count'] . ' votes</div>';
            echo '<div class="vote-percentage">';
            echo '<div class="vote-bar" style="width: ' . max(2, $percentage) . '%"></div>';
            echo '</div>';
            echo '<div style="min-width: 60px; text-align: right; font-weight: bold;">' . number_format($percentage, 1) . '%</div>';
            
            if ($is_winner) {
                echo '<div style="margin-left: 10px; color: #4caf50;"><i class="fas fa-trophy"></i> Winner</div>';
            }
            
            echo '</div>'; // candidate-row
            
            // Year-level breakdown section - ALWAYS SHOW THIS
            echo '<div class="breakdown-section">';
            echo '<div class="breakdown-title">Year-Level Breakdown:</div>';
            
            $year_levels = ['1st Year', '2nd Year', '3rd Year', '4th Year'];
            $colors = ['#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4'];
            
            foreach ($year_levels as $index => $year) {
                $year_votes = $candidate['year_breakdown'][$year] ?? 0;
                $year_percentage = $candidate['year_percentages'][$year] ?? 0;
                
                echo '<div class="year-breakdown">';
                echo '<div class="year-label">' . $year . '</div>';
                echo '<div class="year-bar">';
                echo '<div class="year-segment" style="width: ' . $year_percentage . '%; background-color: ' . $colors[$index] . ';">';
                if ($year_percentage >= 15) {
                    echo number_format($year_percentage, 1) . '% (' . $year_votes . ' votes)';
                }
                echo '</div>';
                echo '</div>';
                if ($year_percentage < 15) {
                    echo '<div style="min-width: 100px; text-align: right; font-size: 12px; margin-left: 10px;">';
                    echo number_format($year_percentage, 1) . '% (' . $year_votes . ' votes)';
                    echo '</div>';
                }
                echo '</div>';
            }
            
            echo '</div>'; // breakdown-section
        }
        
        echo '</div>'; // position-results
    }
    
    if (!$has_results) {
        echo '<div class="no-results" style="text-align: center; padding: 40px;">';
        echo '<i class="fas fa-chart-bar" style="font-size: 3rem; color: #ccc; margin-bottom: 15px;"></i>';
        echo '<h3>No Results Available</h3>';
        echo '<p>There are no voting results for this election yet.</p>';
        
        if (!$election_ended) {
            echo '<div style="margin-top: 15px; padding: 15px; background: #e3f2fd; border-radius: 5px;">';
            echo '<i class="fas fa-info-circle"></i> ';
            echo 'This election is still active. Results will be available after the election ends.';
            echo '</div>';
        }
        echo '</div>';
    }
    
    echo '</div>'; // election-results
    
    // Add publish section
    if ($election_ended) {
        echo '<div class="results-publish-section" style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 5px; text-align: center;">';
        echo '<h4><i class="fas fa-eye"></i> Result Publication</h4>';
        echo '<p style="margin-bottom: 15px; color: #666;">Publish these results to make them visible to students</p>';
        echo '<form method="POST" style="display: inline-block;">';
        echo '<input type="hidden" name="action" value="toggle_publish">';
        echo '<input type="hidden" name="election_id" value="' . $election_id . '">';
        echo '<input type="hidden" name="current_status" value="' . $election['published'] . '">';
        echo '<button type="submit" class="action-btn ' . ($election['published'] ? 'delete-btn' : 'download-btn') . '" style="padding: 10px 20px;">';
        echo '<i class="fas ' . ($election['published'] ? 'fa-eye-slash' : 'fa-eye') . '"></i> ';
        echo ($election['published'] ? 'Unpublish Results' : 'Publish Results');
        echo '</button>';
        echo '</form>';
        echo '</div>';
    }
    
} else {
    echo '<div class="error-message">No election ID specified.</div>';
}

$conn->close();
?>