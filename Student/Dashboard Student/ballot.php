<?php
// Start session at the very top
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start output buffering
ob_start();

// ========================
// Database connection
// ========================
include '../../database.php';

if ($conn->connect_error) {
    ob_end_clean();
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$conn->query("SET time_zone = '+08:00'");
date_default_timezone_set('Asia/Manila');

// ========================
// Handle vote submission
// ========================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['election_id'])) {
    // Clean any previous output
    ob_end_clean();
    
    // Set JSON header for API response
    header('Content-Type: application/json');
    
    $election_id = intval($_POST['election_id']);
    
    // Get voter email from session and look up student ID
    if (!isset($_SESSION['username'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'You are not logged in. Please log in to vote.']);
        exit;
    }
    
    $student_email = $_SESSION['username'];
    
    // Verify the voter exists in the student table and get their ID
    $voter_check_query = "SELECT id, firstName, lastName FROM student WHERE email = ?";
    $stmt = $conn->prepare($voter_check_query);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: Unable to check voter']);
        exit;
    }
    
    $stmt->bind_param("s", $student_email);
    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: Unable to execute voter check']);
        exit;
    }
    
    $voter_result = $stmt->get_result();
    if ($voter_result->num_rows === 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Voter not found. Please make sure you are properly logged in.']);
        exit;
    }
    
    $voter = $voter_result->fetch_assoc();
    $voter_id = $voter['id'];

    // Check if voter has already voted in this election
    $check_vote_query = "SELECT * FROM votes WHERE election_id = ? AND voter_id = ?";
    $stmt = $conn->prepare($check_vote_query);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: Unable to check vote status']);
        exit;
    }
    
    $stmt->bind_param("ii", $election_id, $voter_id);
    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: Unable to execute query']);
        exit;
    }
    
    $check_result = $stmt->get_result();
    if ($check_result === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: Unable to get result']);
        exit;
    }
    
    if ($check_result->num_rows > 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'You have already voted in this election']);
        exit;
    }
    
    // Process each vote
    $success = true;
    $errors = [];
    $votes_recorded = 0;
    $has_votes = false;
    
    // Start transaction for atomic operations
    $conn->begin_transaction();
    
    try {
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'position_') === 0) {
                $position_id = intval(str_replace('position_', '', $key));
                $candidate_id = intval($value);
                
                if ($candidate_id > 0) {
                    $has_votes = true;
                    
                    // Check if candidate exists and is approved
                    $candidate_check = "SELECT candidate_ID FROM candidates WHERE candidate_ID = ? AND status = 'approved'";
                    $stmt_check = $conn->prepare($candidate_check);
                    if ($stmt_check) {
                        $stmt_check->bind_param("i", $candidate_id);
                        $stmt_check->execute();
                        $candidate_result = $stmt_check->get_result();
                        
                        if ($candidate_result->num_rows === 0) {
                            throw new Exception("Candidate not found or not approved");
                        }
                    }
                    
                    // Check if position exists
                    $position_check = "SELECT position_ID FROM positions WHERE position_ID = ?";
                    $stmt_pos = $conn->prepare($position_check);
                    if ($stmt_pos) {
                        $stmt_pos->bind_param("i", $position_id);
                        $stmt_pos->execute();
                        $position_result = $stmt_pos->get_result();
                        
                        if ($position_result->num_rows === 0) {
                            throw new Exception("Position not found");
                        }
                    }
                    
                    // Insert vote into database
                    $insert_query = "INSERT INTO votes (election_id, voter_id, candidate_id, position_id) 
                                    VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($insert_query);
                    if (!$stmt) {
                        throw new Exception("Error preparing vote for position");
                    }
                    
                    $stmt->bind_param("iiii", $election_id, $voter_id, $candidate_id, $position_id);
                    
                    if ($stmt->execute()) {
                        $votes_recorded++;
                    } else {
                        throw new Exception("Error recording vote for position");
                    }
                }
            }
        }
        
        if (!$has_votes) {
            throw new Exception("No votes were selected");
        }
        
        if ($votes_recorded === 0) {
            throw new Exception("No valid votes were recorded");
        }
        
        // Commit the transaction if all votes were successful
        $conn->commit();
        
        echo json_encode(['success' => true, 'message' => 'Vote submitted successfully!']);
        
    } catch (Exception $e) {
        // Rollback the transaction on error
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Vote submission failed: ' . $e->getMessage()]);
    }
    
    // Close connection
    $conn->close();
    exit;
}

// ========================
// Handle modal content request
// ========================
if (isset($_GET['election_id']) && isset($_GET['modal'])) {
    // Clean any previous output
    ob_end_clean();
    
    // Set HTML content type for modal requests
    header('Content-Type: text/html');
    
    $election_id = intval($_GET['election_id']);
    
    // Get voter email from session and look up student ID
    if (!isset($_SESSION['username'])) {
        echo '<div class="error-message">You are not logged in. Please log in to vote.</div>';
        exit;
    }
    
    $student_email = $_SESSION['username'];
    
    // Verify the voter exists and get their ID
    $voter_check_query = "SELECT id, firstName, lastName FROM student WHERE email = ?";
    $stmt = $conn->prepare($voter_check_query);
    if ($stmt) {
        $stmt->bind_param("s", $student_email);
        $stmt->execute();
        $voter_result = $stmt->get_result();
        if ($voter_result->num_rows === 0) {
            echo '<div class="error-message">Voter not found. Please make sure you are properly logged in.</div>';
            exit;
        }
        
        $voter = $voter_result->fetch_assoc();
        $voter_id = $voter['id'];
    }
    
    // Fetch election details
    $election_query = "SELECT e.*, c.categoryName, o.organizationName 
                       from elections e
                       LEFT JOIN categories c ON e.category_id = c.category_ID 
                       LEFT JOIN organizations o ON e.organization_id = o.organization_ID 
                       WHERE e.election_id = ?";
    $stmt = $conn->prepare($election_query);
    if (!$stmt) {
        echo '<div class="error-message">Error loading election details</div>';
        exit;
    }
    
    $stmt->bind_param("i", $election_id);
    if (!$stmt->execute()) {
        echo '<div class="error-message">Error executing query</div>';
        exit;
    }
    
    $election_result = $stmt->get_result();
    if ($election_result === false) {
        echo '<div class="error-message">Error getting election result</div>';
        exit;
    }
    
    if ($election_result->num_rows === 0) {
        echo '<div class="error-message">Election not found.</div>';
        exit;
    }
    
    $election = $election_result->fetch_assoc();
    
    // Check if election is active
    $current_time = time();
    $start_time = strtotime($election['start_time'] ?? '');
    $end_time = strtotime($election['end_time'] ?? '');
    
    if ($current_time < $start_time) {
        echo '<div class="error-message">This election has not started yet.</div>';
        exit;
    }
    
    if ($current_time > $end_time) {
        echo '<div class="error-message">This election has already ended.</div>';
        exit;
    }
    
    // Check if user has already voted in this election
    $check_vote_query = "SELECT * FROM votes WHERE election_id = ? AND voter_id = ?";
    $stmt = $conn->prepare($check_vote_query);
    if ($stmt) {
        $stmt->bind_param("ii", $election_id, $voter_id);
        if ($stmt->execute()) {
            $check_result = $stmt->get_result();
            if ($check_result && $check_result->num_rows > 0) {
                echo '<div class="error-message">You have already voted in this election.</div>';
                exit;
            }
        }
    }
    
    // Fetch positions for this election
    $positions_query = "SELECT p.* FROM positions p 
                       WHERE (p.category_ID = ?) 
                       AND (p.organization_ID = ? OR p.organization_ID IS NULL OR ? IS NULL)
                       ORDER BY p.position_ID ASC";
    
    $stmt = $conn->prepare($positions_query);
    if (!$stmt) {
        echo '<div class="error-message">Error loading positions</div>';
        exit;
    }
    
    $stmt->bind_param("iii", $election['category_id'], $election['organization_id'], $election['organization_id']);
    if (!$stmt->execute()) {
        echo '<div class="error-message">Error executing positions query</div>';
        exit;
    }
    
    $positions_result = $stmt->get_result();
    if ($positions_result === false) {
        echo '<div class="error-message">Error getting positions result</div>';
        exit;
    }
    
    $positions = [];
    while ($position = $positions_result->fetch_assoc()) {
        $positions[] = $position;
    }
    
    if (empty($positions)) {
        echo '<div class="error-message">No positions found for this election.</div>';
        exit;
    }
    
    ?>
    <style>
    /* Modern Blue Theme Variables */
    :root {
        --primary-blue: #2563eb;
        --primary-dark: #1d4ed8;
        --primary-light: #3b82f6;
        --secondary-blue: #60a5fa;
        --accent-blue: #93c5fd;
        --light-blue: #dbeafe;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --light-bg: #f8fafc;
        --card-bg: #ffffff;
        --text-dark: #1e293b;
        --text-light: #64748b;
        --border-light: #e2e8f0;
        --shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        --shadow-hover: 0 20px 40px -10px rgba(0, 0, 0, 0.15), 0 8px 12px -4px rgba(0, 0, 0, 0.1);
        --radius: 16px;
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    #modalElectionContent .election-info {
        background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%);
        color: white;
        border-radius: var(--radius);
        padding: 30px;
        margin-bottom: 25px;
        box-shadow: var(--shadow);
        position: relative;
        overflow: hidden;
    }

    #modalElectionContent .election-info::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 200px;
        height: 200px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        transform: translate(60px, -60px);
    }

    #modalElectionContent .election-info h2 {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 15px;
        position: relative;
        z-index: 2;
    }

    #modalElectionContent .election-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        position: relative;
        z-index: 2;
    }

    #modalElectionContent .election-detail {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .detail-label {
        font-size: 12px;
        opacity: 0.8;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
    }

    .detail-value {
        font-size: 16px;
        font-weight: 600;
    }

    .instructions {
        background: linear-gradient(135deg, var(--light-blue) 0%, var(--accent-blue) 100%);
        border: 2px solid var(--secondary-blue);
        border-radius: var(--radius);
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: var(--shadow);
    }

    .instructions h4 {
        color: var(--primary-dark);
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .instructions h4::before {
        content: '💡';
        font-size: 20px;
    }

    .instructions ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .instructions li {
        padding: 8px 0;
        padding-left: 25px;
        position: relative;
        color: var(--text-dark);
        font-size: 14px;
        line-height: 1.5;
    }

    .instructions li::before {
        content: '✓';
        position: absolute;
        left: 0;
        color: var(--success);
        font-weight: bold;
        font-size: 16px;
    }

    .position-section {
        background: var(--card-bg);
        border-radius: var(--radius);
        padding: 30px;
        margin-bottom: 25px;
        box-shadow: var(--shadow);
        border: 1px solid var(--border-light);
        transition: var(--transition);
    }

    .position-section:hover {
        box-shadow: var(--shadow-hover);
        transform: translateY(-2px);
    }

    .position-section h3 {
        color: var(--primary-dark);
        font-size: 20px;
        font-weight: 700;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid var(--accent-blue);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .position-section h3::before {
        content: '🏛️';
        font-size: 18px;
    }

    .candidates-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .candidate-card {
        background: var(--light-bg);
        border: 2px solid var(--border-light);
        border-radius: 12px;
        padding: 20px;
        transition: var(--transition);
        cursor: pointer;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .candidate-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: var(--primary-blue);
        transform: scaleX(0);
        transition: var(--transition);
    }

    .candidate-card:hover {
        border-color: var(--primary-blue);
        transform: translateY(-5px);
        box-shadow: var(--shadow);
    }

    .candidate-card:hover::before {
        transform: scaleX(1);
    }

    .candidate-card.selected {
        border-color: var(--primary-blue);
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        transform: translateY(-5px);
        box-shadow: var(--shadow);
    }

    .candidate-card.selected::before {
        transform: scaleX(1);
        background: var(--success);
    }

    .candidate-card.selected::after {
        content: '✓ Selected';
        position: absolute;
        top: 10px;
        right: 10px;
        background: var(--success);
        color: white;
        padding: 4px 8px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 600;
    }

    .candidate-photo {
        width: 100%;
        height: 160px;
        object-fit: cover;
        border-radius: 10px;
        margin-bottom: 15px;
        border: 3px solid var(--border-light);
        transition: var(--transition);
    }

    .candidate-card:hover .candidate-photo {
        border-color: var(--primary-blue);
    }

    .candidate-card.selected .candidate-photo {
        border-color: var(--success);
    }

    .no-photo {
        width: 100%;
        height: 160px;
        background: linear-gradient(135deg, var(--accent-blue) 0%, var(--secondary-blue) 100%);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 15px;
        border: 3px solid var(--border-light);
    }

    .no-photo i {
        font-size: 48px;
        color: white;
    }

    .candidate-name {
        font-size: 16px;
        font-weight: 700;
        color: var(--text-dark);
        margin-bottom: 8px;
    }

    .candidate-category {
        font-size: 13px;
        color: var(--text-light);
        font-weight: 500;
        padding: 4px 12px;
        background: var(--border-light);
        border-radius: 20px;
        display: inline-block;
    }

    .candidate-card.selected .candidate-category {
        background: var(--success);
        color: white;
    }

    .form-actions {
        display: flex;
        justify-content: center;
        gap: 20px;
        margin-top: 40px;
        padding-top: 30px;
        border-top: 2px solid var(--border-light);
    }

    .cancel-btn {
        background: var(--text-light);
        color: white;
        border: none;
        padding: 15px 30px;
        border-radius: 10px;
        cursor: pointer;
        font-size: 16px;
        font-weight: 600;
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: var(--shadow);
    }

    .cancel-btn:hover {
        background: #475569;
        transform: translateY(-2px);
        box-shadow: var(--shadow-hover);
    }

    .submit-btn {
        background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%);
        color: white;
        border: none;
        padding: 15px 35px;
        border-radius: 10px;
        cursor: pointer;
        font-size: 16px;
        font-weight: 600;
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: var(--shadow);
        position: relative;
        overflow: hidden;
    }

    .submit-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: left 0.5s;
    }

    .submit-btn:hover::before {
        left: 100%;
    }

    .submit-btn:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-hover);
    }

    .submit-btn:disabled {
        background: var(--text-light);
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }

    .error-message {
        background: linear-gradient(135deg, #fecaca 0%, #fca5a5 100%);
        color: #dc2626;
        padding: 20px;
        border-radius: var(--radius);
        text-align: center;
        margin: 20px 0;
        border-left: 4px solid var(--danger);
        box-shadow: var(--shadow);
        font-weight: 600;
    }

    .no-candidates {
        text-align: center;
        padding: 40px 20px;
        color: var(--text-light);
        background: var(--light-bg);
        border-radius: 10px;
        border: 2px dashed var(--border-light);
    }

    .no-candidates i {
        font-size: 48px;
        margin-bottom: 15px;
        color: var(--accent-blue);
    }

    /* Animation for loading */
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

    .position-section {
        animation: fadeInUp 0.6s ease-out;
    }

    .position-section:nth-child(1) { animation-delay: 0.1s; }
    .position-section:nth-child(2) { animation-delay: 0.2s; }
    .position-section:nth-child(3) { animation-delay: 0.3s; }
    .position-section:nth-child(4) { animation-delay: 0.4s; }

    /* Responsive Design */
    @media (max-width: 768px) {
        .candidates-container {
            grid-template-columns: 1fr;
        }
        
        #modalElectionContent .election-details {
            grid-template-columns: 1fr;
        }
        
        .form-actions {
            flex-direction: column;
        }
        
        .position-section {
            padding: 20px;
        }
        
        .election-info {
            padding: 20px;
        }
    }
    </style>

    <div class="election-info">
        <h2><?php echo htmlspecialchars($election['title'] ?? ''); ?></h2>
        <div class="election-details">
            <div class="election-detail">
                <span class="detail-label">Category</span>
                <span class="detail-value"><?php echo htmlspecialchars($election['categoryName'] ?? ''); ?></span>
            </div>
            <div class="election-detail">
                <span class="detail-label">Organization</span>
                <span class="detail-value"><?php echo !empty($election['organizationName']) ? htmlspecialchars($election['organizationName']) : 'None'; ?></span>
            </div>
            <div class="election-detail">
                <span class="detail-label">Status</span>
                <span class="detail-value" style="color: #4ade80;">Active</span>
            </div>
        </div>
    </div>
    
    <div class="instructions">
        <h4>Voting Instructions</h4>
        <ul>
            <li>Select one candidate for each position by clicking on the candidate card</li>
            <li>Selected candidates will be highlighted in blue with a checkmark</li>
            <li>Review your selections carefully before submitting</li>
            <li>Once submitted, your votes cannot be changed</li>
        </ul>
    </div>
    
    <form id="ballot-form">
        <input type="hidden" name="election_id" value="<?php echo $election_id; ?>">
        
        <?php foreach ($positions as $position): 
            // Fetch candidates for this position
            $candidates_query = "SELECT c.* FROM candidates c 
                                WHERE c.position_ID = ? 
                                AND c.status = 'approved' 
                                AND c.category_ID = ?
                                AND (c.organization_ID = ? OR ? IS NULL)";
            
            $candidates = [];
            $stmt = $conn->prepare($candidates_query);
            if ($stmt) {
                $stmt->bind_param("iiii", $position['position_ID'], $election['category_id'], $election['organization_id'], $election['organization_id']);
                if ($stmt->execute()) {
                    $candidates_result = $stmt->get_result();
                    if ($candidates_result !== false) {
                        while ($candidate = $candidates_result->fetch_assoc()) {
                            $candidates[] = $candidate;
                        }
                    }
                }
            }
        ?>
        <div class="position-section">
            <h3><?php echo htmlspecialchars($position['positionName'] ?? ''); ?></h3>
            
            <?php if (count($candidates) > 0): ?>
            <div class="candidates-container">
                <?php foreach ($candidates as $candidate): 
                    // Get partylist name if candidate is part of a partylist
                    $partylist_name = "";
                    if (($candidate['application_type'] ?? '') === 'partylist' && !empty($candidate['partylist_ID'])) {
                        $partylist_query = "SELECT partylistName FROM partylists WHERE partylist_ID = ?";
                        $stmt2 = $conn->prepare($partylist_query);
                        if ($stmt2) {
                            $stmt2->bind_param("i", $candidate['partylist_ID']);
                            if ($stmt2->execute()) {
                                $partylist_result = $stmt2->get_result();
                                if ($partylist_result && $partylist_result->num_rows > 0) {
                                    $partylist = $partylist_result->fetch_assoc();
                                    $partylist_name = $partylist['partylistName'] ?? '';
                                }
                            }
                        }
                    }
                ?>
                <div class="candidate-card" data-position-id="<?php echo $position['position_ID'] ?? 0; ?>" data-candidate-id="<?php echo $candidate['candidate_ID'] ?? 0; ?>">
                    <?php if (!empty($candidate['photo_path'])): ?>
                    <img src="../../Student/Application/<?php echo htmlspecialchars($candidate['photo_path'] ?? ''); ?>" alt="Candidate Photo" class="candidate-photo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="no-photo" style="display: none;">
                        <i class="fas fa-user"></i>
                    </div>
                    <?php else: ?>
                    <div class="no-photo">
                        <i class="fas fa-user"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="candidate-name"><?php echo htmlspecialchars(($candidate['firstname'] ?? '') . ' ' . ($candidate['lastname'] ?? '')); ?></div>
                    
                    <div class="candidate-category">
                        <?php if (($candidate['application_type'] ?? '') === 'partylist' && !empty($partylist_name)): ?>
                            <?php echo htmlspecialchars($partylist_name); ?>
                        <?php else: ?>
                            Independent
                        <?php endif; ?>
                    </div>
                    
                    <input type="radio" name="position_<?php echo $position['position_ID'] ?? 0; ?>" value="<?php echo $candidate['candidate_ID'] ?? 0; ?>" required style="display: none;">
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-candidates">
                <i class="fas fa-users-slash"></i>
                <h4>No Candidates Available</h4>
                <p>There are no approved candidates for this position.</p>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        
        <div class="form-actions">
            <button type="button" class="cancel-btn" onclick="closeVotingModal()">
                <i class="fas fa-arrow-left"></i> Cancel
            </button>
            <button type="button" class="submit-btn">
                <i class="fas fa-paper-plane"></i> Submit Vote
            </button>
        </div>
    </form>
    <?php
    exit;
}

// Clean any output and redirect
ob_end_clean();
header("Location: ../Dashboard Student/dashboard_Student.php");
exit;
?>