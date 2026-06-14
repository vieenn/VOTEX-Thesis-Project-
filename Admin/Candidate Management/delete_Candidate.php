<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
include '../../database.php';

if ($conn->connect_error) {
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]));
}

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
        $type = $_POST['type'] ?? 'independent';
        
        if ($type === 'independent') {
            // Delete independent candidates
            if (isset($_POST['selected_ids']) && is_array($_POST['selected_ids'])) {
                $selected_ids = array_map('intval', $_POST['selected_ids']);
                
                if (empty($selected_ids)) {
                    echo json_encode(['status' => 'error', 'message' => 'No candidates selected for deletion.']);
                    exit;
                }
                
                // Prepare the SQL statement
                $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
                $sql = "DELETE FROM candidates WHERE candidate_ID IN ($placeholders) AND application_type = 'independent' AND partylist_ID IS NULL";
                
                $stmt = $conn->prepare($sql);
                if ($stmt === false) {
                    throw new Exception('Failed to prepare statement: ' . $conn->error);
                }
                
                // Bind parameters
                $types = str_repeat('i', count($selected_ids));
                $stmt->bind_param($types, ...$selected_ids);
                
                if ($stmt->execute()) {
                    $affected_rows = $stmt->affected_rows;
                    echo json_encode(['status' => 'success', 'message' => "Successfully deleted $affected_rows candidate(s)."]);
                } else {
                    throw new Exception('Failed to execute deletion: ' . $stmt->error);
                }
                
                $stmt->close();
            } else {
                echo json_encode(['status' => 'error', 'message' => 'No candidates selected.']);
            }
            
        } else if ($type === 'partylist') {
            // Handle partylist and member deletions
            $deleted_partylists = 0;
            $deleted_members = 0;
            $errors = [];
            
            // Delete selected partylists
            if (isset($_POST['selected_partylists']) && is_array($_POST['selected_partylists']) && !empty($_POST['selected_partylists'])) {
                $selected_partylists = array_map('intval', $_POST['selected_partylists']);
                
                // First, delete all candidates belonging to these partylists
                $placeholders = implode(',', array_fill(0, count($selected_partylists), '?'));
                $sql_delete_candidates = "DELETE FROM candidates WHERE partylist_ID IN ($placeholders)";
                
                $stmt1 = $conn->prepare($sql_delete_candidates);
                if ($stmt1) {
                    $types = str_repeat('i', count($selected_partylists));
                    $stmt1->bind_param($types, ...$selected_partylists);
                    $stmt1->execute();
                    $deleted_members += $stmt1->affected_rows;
                    $stmt1->close();
                } else {
                    $errors[] = 'Failed to delete partylist members: ' . $conn->error;
                }
                
                // Then delete the partylists themselves
                $sql_delete_partylists = "DELETE FROM partylists WHERE partylist_ID IN ($placeholders)";
                
                $stmt2 = $conn->prepare($sql_delete_partylists);
                if ($stmt2) {
                    $types = str_repeat('i', count($selected_partylists));
                    $stmt2->bind_param($types, ...$selected_partylists);
                    $stmt2->execute();
                    $deleted_partylists = $stmt2->affected_rows;
                    $stmt2->close();
                } else {
                    $errors[] = 'Failed to delete partylists: ' . $conn->error;
                }
            }
            
            // Delete selected individual members (from partylists that are NOT being deleted)
            if (isset($_POST['selected_members']) && is_array($_POST['selected_members']) && !empty($_POST['selected_members'])) {
                $selected_members = array_map('intval', $_POST['selected_members']);
                
                // If we're also deleting partylists, we need to exclude members from those partylists
                // since they would have already been deleted
                if (!empty($selected_partylists)) {
                    $placeholders_members = implode(',', array_fill(0, count($selected_members), '?'));
                    $placeholders_partylists = implode(',', array_fill(0, count($selected_partylists), '?'));
                    
                    $sql_delete_members = "DELETE FROM candidates WHERE candidate_ID IN ($placeholders_members) AND partylist_ID NOT IN ($placeholders_partylists)";
                    
                    $stmt3 = $conn->prepare($sql_delete_members);
                    if ($stmt3) {
                        $types = str_repeat('i', count($selected_members) + count($selected_partylists));
                        $stmt3->bind_param($types, ...array_merge($selected_members, $selected_partylists));
                        $stmt3->execute();
                        $deleted_members += $stmt3->affected_rows;
                        $stmt3->close();
                    } else {
                        $errors[] = 'Failed to delete individual members: ' . $conn->error;
                    }
                } else {
                    // No partylists being deleted, just delete the members
                    $placeholders = implode(',', array_fill(0, count($selected_members), '?'));
                    $sql_delete_members = "DELETE FROM candidates WHERE candidate_ID IN ($placeholders)";
                    
                    $stmt3 = $conn->prepare($sql_delete_members);
                    if ($stmt3) {
                        $types = str_repeat('i', count($selected_members));
                        $stmt3->bind_param($types, ...$selected_members);
                        $stmt3->execute();
                        $deleted_members += $stmt3->affected_rows;
                        $stmt3->close();
                    } else {
                        $errors[] = 'Failed to delete members: ' . $conn->error;
                    }
                }
            }
            
            // Prepare success message
            $message_parts = [];
            if ($deleted_partylists > 0) {
                $message_parts[] = "$deleted_partylists partylist(s)";
            }
            if ($deleted_members > 0) {
                $message_parts[] = "$deleted_members member(s)";
            }
            
            if (!empty($message_parts)) {
                $message = "Successfully deleted " . implode(' and ', $message_parts) . ".";
                if (!empty($errors)) {
                    $message .= " Some errors occurred: " . implode('; ', $errors);
                }
                echo json_encode(['status' => 'success', 'message' => $message]);
            } else if (!empty($errors)) {
                echo json_encode(['status' => 'error', 'message' => 'Deletion failed: ' . implode('; ', $errors)]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Nothing was deleted.']);
            }
            
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid deletion type.']);
        }
        
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request method or missing parameters.']);
    }
    
} catch (Exception $e) {
    error_log("Delete error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'An error occurred: ' . $e->getMessage()]);
} finally {
    $conn->close();
}
?>
