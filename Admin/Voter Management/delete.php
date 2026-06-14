<?php
include '../../database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to delete image file safely
function deleteStudentImage($imagePath) {
    if (!empty($imagePath)) {
        $fullPath = __DIR__ . '/../../face_images/' . basename($imagePath);
        
        // Security check - ensure we're only deleting from the face_images directory
        $realBasePath = realpath(__DIR__ . '/../../face_images/');
        $realFullPath = realpath($fullPath);
        
        if ($realFullPath && strpos($realFullPath, $realBasePath) === 0 && is_file($realFullPath)) {
            if (unlink($realFullPath)) {
                return "Image deleted successfully";
            } else {
                return "Failed to delete image file";
            }
        } else {
            return "Invalid image path or file doesn't exist";
        }
    }
    return "No image to delete";
}

// --- DELETE ONE STUDENT ---
if (isset($_POST['delete_single']) && isset($_POST['student_id'])) {
    $student_id = intval($_POST['student_id']);
    $response = [];

    try {
        // Get face image path
        $getImage = $conn->prepare("SELECT face_image FROM student WHERE id = ?");
        $getImage->bind_param("i", $student_id);
        $getImage->execute();
        $result = $getImage->get_result();
        $row = $result->fetch_assoc();

        $imageDeletionResult = "No image found";
        if ($row && !empty($row['face_image'])) {
            $imageDeletionResult = deleteStudentImage($row['face_image']);
        }

        // Delete record
        $delete = $conn->prepare("DELETE FROM student WHERE id = ?");
        $delete->bind_param("i", $student_id);
        
        if ($delete->execute()) {
            $response['success'] = true;
            $response['message'] = "Student deleted successfully!";
            $response['image_deletion'] = $imageDeletionResult;
        } else {
            $response['success'] = false;
            $response['message'] = "Error deleting student: " . $conn->error;
        }
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = "Exception: " . $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

// --- DELETE ALL STUDENTS ---
if (isset($_POST['delete_all'])) {
    $response = [];

    try {
        // Get all face images first
        $result = $conn->query("SELECT face_image FROM student");
        $deletedImages = 0;
        $totalImages = 0;

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                if (!empty($row['face_image'])) {
                    $totalImages++;
                    $imageDeletionResult = deleteStudentImage($row['face_image']);
                    if (strpos($imageDeletionResult, 'deleted successfully') !== false) {
                        $deletedImages++;
                    }
                }
            }
        }

        // Delete all students
        if ($conn->query("DELETE FROM student")) {
            $response['success'] = true;
            $response['message'] = "All students deleted successfully!";
            $response['images_deleted'] = "$deletedImages/$totalImages images deleted";
        } else {
            $response['success'] = false;
            $response['message'] = "Error deleting all students: " . $conn->error;
        }
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = "Exception: " . $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

// If no valid action
echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>