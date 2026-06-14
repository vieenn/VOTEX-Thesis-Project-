<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Check if student is logged in
$student_id = null;
if (isset($_SESSION['student_id'])) {
    $student_id = $_SESSION['student_id'];
} elseif (isset($_SESSION['id'])) {
    $student_id = $_SESSION['id'];
} elseif (isset($_SESSION['user_id'])) {
    $student_id = $_SESSION['user_id'];
}

if (!$student_id) {
    $response = ['success' => false, 'message' => 'You must be logged in to submit an application.'];
    header('Location: application.php?response=' . urlencode(json_encode($response)));
    exit;
}

$servername = "localhost";
$username = "u114675879_votex";
$password = "Votexthesis123";
$dbname = "u114675879_votex_system";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    $response = ['success' => false, 'message' => 'Database connection failed. Please try again later.'];
    header('Location: application.php?response=' . urlencode(json_encode($response)));
    exit;
}

// Get student information
$student_query = "SELECT firstName, lastName FROM student WHERE id = ?";
$stmt_student = $conn->prepare($student_query);
$stmt_student->bind_param("i", $student_id);
$stmt_student->execute();
$student_result = $stmt_student->get_result();

if ($student_result->num_rows === 0) {
    $response = ['success' => false, 'message' => 'Student not found.'];
    header('Location: application.php?response=' . urlencode(json_encode($response)));
    exit;
}

$student = $student_result->fetch_assoc();
$student_firstName = $student['firstName'];
$student_lastName = $student['lastName'];

// Check if student has already submitted an application
$check_application = "SELECT * FROM candidates WHERE firstname = ? AND lastname = ?";
$stmt_check = $conn->prepare($check_application);
$stmt_check->bind_param("ss", $student_firstName, $student_lastName);
$stmt_check->execute();
$check_result = $stmt_check->get_result();

if ($check_result->num_rows > 0) {
    $response = ['success' => false, 'message' => 'You have already submitted an application. Each student can only submit one application.'];
    header('Location: application.php?response=' . urlencode(json_encode($response)));
    $stmt_check->close();
    $stmt_student->close();
    $conn->close();
    exit;
}
$stmt_check->close();

// Handle file upload
$photoPath = null;
if (isset($_FILES['candidate_photo']) && $_FILES['candidate_photo']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/candidate_photos/';
    
    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Generate unique filename
    $fileExtension = pathinfo($_FILES['candidate_photo']['name'], PATHINFO_EXTENSION);
    $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
    $uploadFile = $uploadDir . $fileName;
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
    $fileType = $_FILES['candidate_photo']['type'];
    
    if (!in_array($fileType, $allowedTypes)) {
        $response = ['success' => false, 'message' => 'Invalid file type. Please upload JPG, PNG, or JPEG images only.'];
        header('Location: application.php?response=' . urlencode(json_encode($response)));
        exit;
    }
    
    // Validate file size (2MB max)
    if ($_FILES['candidate_photo']['size'] > 2 * 1024 * 1024) {
        $response = ['success' => false, 'message' => 'File size must be less than 2MB.'];
        header('Location: application.php?response=' . urlencode(json_encode($response)));
        exit;
    }
    
    // Move uploaded file
    if (move_uploaded_file($_FILES['candidate_photo']['tmp_name'], $uploadFile)) {
        $photoPath = $uploadFile;
    } else {
        $response = ['success' => false, 'message' => 'Failed to upload image. Please try again.'];
        header('Location: application.php?response=' . urlencode(json_encode($response)));
        exit;
    }
} else {
    $response = ['success' => false, 'message' => 'Please upload a candidate photo.'];
    header('Location: application.php?response=' . urlencode(json_encode($response)));
    exit;
}

// Get form data
$application_type = isset($_POST['application_type']) ? $_POST['application_type'] : '';
$firstName = isset($_POST['firstName']) ? trim($_POST['firstName']) : '';
$lastName = isset($_POST['lastName']) ? trim($_POST['lastName']) : '';
$category = isset($_POST['category']) ? (int)$_POST['category'] : 0;
$organization = isset($_POST['organization']) && !empty($_POST['organization']) ? (int)$_POST['organization'] : null;
$position = isset($_POST['position']) ? (int)$_POST['position'] : 0;
$partylistName = isset($_POST['partylistName']) ? trim($_POST['partylistName']) : null;

// Validate required fields
if (empty($firstName) || empty($lastName) || empty($category) || empty($position)) {
    // Delete uploaded file if validation fails
    if ($photoPath && file_exists($photoPath)) {
        unlink($photoPath);
    }
    
    $response = ['success' => false, 'message' => 'Error: All required fields must be filled.'];
    header('Location: application.php?response=' . urlencode(json_encode($response)));
    $conn->close();
    exit;
}

// For partylist applications, partylistName is required
if ($application_type === 'partylist' && empty($partylistName)) {
    // Delete uploaded file if validation fails
    if ($photoPath && file_exists($photoPath)) {
        unlink($photoPath);
    }
    
    $response = ['success' => false, 'message' => 'Error: Partylist name is required for partylist applications.'];
    header('Location: application.php?response=' . urlencode(json_encode($response)));
    $conn->close();
    exit;
}

// Handle partylist application
if ($application_type === 'partylist') {
    // First, check if partylist already exists
    $checkPartylist = "SELECT partylist_ID FROM partylists WHERE partylistName = ? AND category_ID = ?";
    $stmt = $conn->prepare($checkPartylist);
    
    if (!$stmt) {
        // Delete uploaded file if database error
        if ($photoPath && file_exists($photoPath)) {
            unlink($photoPath);
        }
        
        $response = ['success' => false, 'message' => 'Database error. Please try again.'];
        header('Location: application.php?response=' . urlencode(json_encode($response)));
        $conn->close();
        exit;
    }
    
    $stmt->bind_param("si", $partylistName, $category);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $partylist = $result->fetch_assoc();
        $partylist_ID = $partylist['partylist_ID'];
    } else {
        // Create new partylist
        $insertPartylist = "INSERT INTO partylists (partylistName, category_ID, organization_ID) VALUES (?, ?, ?)";
        $stmt2 = $conn->prepare($insertPartylist);
        
        if (!$stmt2) {
            // Delete uploaded file if database error
            if ($photoPath && file_exists($photoPath)) {
                unlink($photoPath);
            }
            
            $response = ['success' => false, 'message' => 'Database error. Please try again.'];
            header('Location: application.php?response=' . urlencode(json_encode($response)));
            $stmt->close();
            $conn->close();
            exit;
        }
        
        $stmt2->bind_param("sii", $partylistName, $category, $organization);
        
        if ($stmt2->execute()) {
            $partylist_ID = $conn->insert_id;
        } else {
            // Delete uploaded file if insertion fails
            if ($photoPath && file_exists($photoPath)) {
                unlink($photoPath);
            }
            
            $response = ['success' => false, 'message' => 'Error creating partylist. Please try again.'];
            header('Location: application.php?response=' . urlencode(json_encode($response)));
            $stmt->close();
            $stmt2->close();
            $conn->close();
            exit;
        }
        $stmt2->close();
    }
    $stmt->close();
} else {
    $partylist_ID = null;
}

// Insert candidate application
$sql = "INSERT INTO candidates (firstname, lastname, category_ID, organization_ID, position_ID, partylist_ID, application_type, photo_path, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        
$stmt = $conn->prepare($sql);

if (!$stmt) {
    // Delete uploaded file if database error
    if ($photoPath && file_exists($photoPath)) {
        unlink($photoPath);
    }
    
    $response = ['success' => false, 'message' => 'Database error. Please try again.'];
    header('Location: application.php?response=' . urlencode(json_encode($response)));
    $conn->close();
    exit;
}

$stmt->bind_param("ssiiisss", $firstName, $lastName, $category, $organization, $position, $partylist_ID, $application_type, $photoPath);

if ($stmt->execute()) {
    $response = ['success' => true, 'message' => 'Application submitted successfully! Your application is now pending review.'];
} else {
    // Delete uploaded file if insertion fails
    if ($photoPath && file_exists($photoPath)) {
        unlink($photoPath);
    }
    
    $response = ['success' => false, 'message' => 'Error: ' . $stmt->error];
}

$stmt->close();
$conn->close();

// Redirect back to application page with response message
header('Location: application.php?response=' . urlencode(json_encode($response)));
exit;
?>