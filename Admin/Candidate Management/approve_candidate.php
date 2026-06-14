<?php
// Debugging on
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Always return JSON
header('Content-Type: application/json; charset=utf-8');

// Database connection
include '../../database.php';

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>"DB connect error: " . $conn->connect_error]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status"=>"error","message"=>"Method not allowed"]);
    exit;
}

// Accept either 'id' or 'candidate_id' for compatibility
$id = isset($_POST['id']) ? $_POST['id'] : (isset($_POST['candidate_id']) ? $_POST['candidate_id'] : null);
$type = isset($_POST['type']) ? $_POST['type'] : 'candidate';

if (empty($id) || !is_numeric($id)) {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"Invalid or missing id"]);
    exit;
}

$id = intval($id);

try {
    if ($type === 'candidate') {
        // First, get the candidate's position, partylist, and application type info
        $candidate_info_sql = "SELECT position_ID, partylist_ID, application_type FROM candidates WHERE candidate_ID = ?";
        $info_stmt = $conn->prepare($candidate_info_sql);
        $info_stmt->bind_param("i", $id);
        $info_stmt->execute();
        $candidate_info = $info_stmt->get_result()->fetch_assoc();
        
        if (!$candidate_info) {
            throw new Exception("Candidate not found");
        }
        
        $position_id = $candidate_info['position_ID'];
        $partylist_id = $candidate_info['partylist_ID'];
        $application_type = $candidate_info['application_type'];
        
        // For independent candidates - NO RESTRICTION (can have multiple independents for same position)
        if ($application_type === 'independent') {
            // Independent candidates can always be approved regardless of other candidates
            $sql = "UPDATE candidates SET status = 'approved' WHERE candidate_ID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $ok = $stmt->execute();
            
            if ($ok) {
                echo json_encode(["status"=>"success","message"=>"Independent candidate approved successfully"]);
            } else {
                throw new Exception("Failed to approve independent candidate");
            }
        } 
        // For partylist candidates - check only within the SAME PARTYLIST
        else if (!empty($partylist_id)) {
            // Check if there's already an approved candidate for this position in the SAME PARTYLIST
            $check_approved_sql = "SELECT candidate_ID, firstname, lastname FROM candidates 
                                  WHERE position_ID = ? 
                                  AND partylist_ID = ? 
                                  AND status = 'approved' 
                                  AND candidate_ID != ?";
            $check_stmt = $conn->prepare($check_approved_sql);
            $check_stmt->bind_param("iii", $position_id, $partylist_id, $id);
            $check_stmt->execute();
            $existing_approved = $check_stmt->get_result();
            
            if ($existing_approved->num_rows > 0) {
                $existing_candidate = $existing_approved->fetch_assoc();
                $existing_name = $existing_candidate['firstname'] . ' ' . $existing_candidate['lastname'];
                http_response_code(409); // Conflict
                echo json_encode([
                    "status" => "error", 
                    "message" => "Cannot approve candidate. There is already an approved candidate ($existing_name) for this position in the same partylist."
                ]);
                exit;
            }
            
            // Approve partylist candidate (no conflict found)
            $sql = "UPDATE candidates SET status = 'approved' WHERE candidate_ID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $ok = $stmt->execute();
            
            if ($ok) {
                echo json_encode(["status"=>"success","message"=>"Partylist candidate approved successfully"]);
            } else {
                throw new Exception("Failed to approve partylist candidate");
            }
        } else {
            // Fallback for candidates without partylist and not independent
            $sql = "UPDATE candidates SET status = 'approved' WHERE candidate_ID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $ok = $stmt->execute();
            
            if ($ok) {
                echo json_encode(["status"=>"success","message"=>"Candidate approved successfully"]);
            } else {
                throw new Exception("Failed to approve candidate");
            }
        }
    } else { 
        // partylist approval - check for position conflicts WITHIN the partylist
        // First check if partylist exists in partylists table
        $check_sql = "SELECT partylist_ID, partylistName FROM partylists WHERE partylist_ID = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $partylist = $check_result->fetch_assoc();
            $partylist_name = $partylist['partylistName'];
            
            // Get all candidates in this partylist to check for duplicate positions
            $partylist_candidates_sql = "SELECT c.candidate_ID, c.position_ID, c.firstname, c.lastname, p.positionName,
                                        (SELECT COUNT(*) FROM candidates c2 
                                         WHERE c2.position_ID = c.position_ID 
                                         AND c2.partylist_ID = c.partylist_ID 
                                         AND c2.status = 'approved' 
                                         AND c2.candidate_ID != c.candidate_ID) as existing_approved_count
                                        FROM candidates c 
                                        LEFT JOIN positions p ON c.position_ID = p.position_ID 
                                        WHERE c.partylist_ID = ? AND c.status != 'approved'";
            $candidates_stmt = $conn->prepare($partylist_candidates_sql);
            $candidates_stmt->bind_param("i", $id);
            $candidates_stmt->execute();
            $candidates_result = $candidates_stmt->get_result();
            
            $conflicts = [];
            
            // Check each candidate for conflicts within the same partylist
            while ($candidate = $candidates_result->fetch_assoc()) {
                if ($candidate['existing_approved_count'] > 0) {
                    // There's already an approved candidate for this position in the same partylist
                    $conflicts[] = [
                        'candidate' => $candidate['firstname'] . ' ' . $candidate['lastname'],
                        'position' => $candidate['positionName']
                    ];
                }
            }
            
            if (!empty($conflicts)) {
                http_response_code(409);
                $conflict_messages = [];
                foreach ($conflicts as $conflict) {
                    $conflict_messages[] = "{$conflict['candidate']} for {$conflict['position']}";
                }
                echo json_encode([
                    "status" => "error", 
                    "message" => "Cannot approve partylist '$partylist_name'. Multiple candidates found for the same positions within the partylist: " . implode("; ", $conflict_messages)
                ]);
                exit;
            }
            
            // Update partylist status to approved
            $sql = "UPDATE partylists SET status = 'approved' WHERE partylist_ID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $ok = $stmt->execute();
            
            if ($ok) {
                echo json_encode(["status"=>"success","message"=>"Partylist '$partylist_name' approved. View button is now enabled."]);
            } else {
                throw new Exception("Failed to approve partylist");
            }
        } else {
            // Fallback: if partylist doesn't exist in partylists table, use old behavior with conflict checking
            // Get all candidates with this partylist_ID to check for duplicate positions
            $partylist_candidates_sql = "SELECT c.candidate_ID, c.position_ID, c.firstname, c.lastname, p.positionName,
                                        (SELECT COUNT(*) FROM candidates c2 
                                         WHERE c2.position_ID = c.position_ID 
                                         AND c2.partylist_ID = c.partylist_ID 
                                         AND c2.status = 'approved' 
                                         AND c2.candidate_ID != c.candidate_ID) as existing_approved_count
                                        FROM candidates c 
                                        LEFT JOIN positions p ON c.position_ID = p.position_ID 
                                        WHERE c.partylist_ID = ? AND c.status != 'approved'";
            $candidates_stmt = $conn->prepare($partylist_candidates_sql);
            $candidates_stmt->bind_param("i", $id);
            $candidates_stmt->execute();
            $candidates_result = $candidates_stmt->get_result();
            
            $conflicts = [];
            
            // Check each candidate for conflicts within the same partylist
            while ($candidate = $candidates_result->fetch_assoc()) {
                if ($candidate['existing_approved_count'] > 0) {
                    $conflicts[] = [
                        'candidate' => $candidate['firstname'] . ' ' . $candidate['lastname'],
                        'position' => $candidate['positionName']
                    ];
                }
            }
            
            if (!empty($conflicts)) {
                http_response_code(409);
                $conflict_messages = [];
                foreach ($conflicts as $conflict) {
                    $conflict_messages[] = "{$conflict['candidate']} for {$conflict['position']}";
                }
                echo json_encode([
                    "status" => "error", 
                    "message" => "Cannot approve partylist members. Multiple candidates found for the same positions within the partylist: " . implode("; ", $conflict_messages)
                ]);
                exit;
            }
            
            // If no conflicts, approve all candidates in the partylist
            $sql = "UPDATE candidates SET status = 'approved' WHERE partylist_ID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $ok = $stmt->execute();
            
            if ($ok) {
                echo json_encode(["status"=>"success","message"=>"Partylist members approved."]);
            } else {
                throw new Exception("Failed to approve partylist members");
            }
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>"Error: " . $e->getMessage()]);
}

$conn->close();
?>