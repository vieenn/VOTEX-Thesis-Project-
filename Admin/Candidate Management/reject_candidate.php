<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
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
        // set status to rejected instead of deleting (safer). If you want deletion, change to DELETE.
        $sql = "UPDATE candidates SET status = 'rejected' WHERE candidate_ID = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        
        if ($ok) {
            echo json_encode(["status"=>"success","message"=>"Candidate rejected successfully"]);
        } else {
            throw new Exception("Failed to reject candidate");
        }
    } else { 
        // partylist - ONLY update partylist status, NOT member statuses
        // First check if partylist exists in partylists table
        $check_sql = "SELECT partylist_ID FROM partylists WHERE partylist_ID = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Update partylist status to rejected
            $sql = "UPDATE partylists SET status = 'rejected' WHERE partylist_ID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $ok = $stmt->execute();
            
            if ($ok) {
                echo json_encode(["status"=>"success","message"=>"Partylist rejected."]);
            } else {
                throw new Exception("Failed to reject partylist");
            }
        } else {
            // Fallback: if partylist doesn't exist in partylists table, use old behavior
            $sql = "UPDATE candidates SET status = 'rejected' WHERE partylist_ID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $ok = $stmt->execute();
            
            if ($ok) {
                echo json_encode(["status"=>"success","message"=>"Partylist members rejected."]);
            } else {
                throw new Exception("Failed to reject partylist members");
            }
        }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>"Error: " . $e->getMessage()]);
}

$conn->close();
?>