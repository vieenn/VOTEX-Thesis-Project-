<?php

// Database connection
include '../../database.php';

$category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
$organization_id = isset($_POST['organization_id']) && $_POST['organization_id'] !== "" 
    ? intval($_POST['organization_id']) 
    : null;

// For AO category (ID 2), positions have organization_ID as NULL
// For CBAA category (ID 3), positions have specific organization_ID
// For USG category (ID 1), positions have organization_ID as 1 (None)
// For NAO category (ID 4), positions have organization_ID as NULL (same as AO)

if ($category_id == 2 || $category_id == 4) {
    // AO and NAO positions have organization_ID as NULL
    $sql = "SELECT position_ID, positionName FROM positions WHERE category_ID = ? AND organization_ID IS NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $category_id);
} else if ($organization_id !== null) {
    // CBAA positions have specific organization_ID
    $sql = "SELECT position_ID, positionName FROM positions WHERE category_ID = ? AND organization_ID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $category_id, $organization_id);
} else {
    // USG positions (organization_ID should be 1 for None)
    $sql = "SELECT position_ID, positionName FROM positions WHERE category_ID = ? AND organization_ID = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $category_id);
}

$stmt->execute();
$result = $stmt->get_result();

$positions = [];
while ($row = $result->fetch_assoc()) {
    $positions[] = $row;
}

echo json_encode($positions);
$conn->close();
?>