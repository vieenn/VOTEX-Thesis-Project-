<?php
// Database connection
include '../../database.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set timezone
date_default_timezone_set('Asia/Manila');

// ========================
// HANDLE ORGANIZATION CRUD
// ========================

// Add Organization
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_organization'])) {
    $organizationName = $_POST['organizationName'];
    $category_ID = $_POST['category_ID'];
    $department_ID = !empty($_POST['department_ID']) ? $_POST['department_ID'] : NULL;
    
    // Check if organization already exists
    $check_query = "SELECT COUNT(*) as count FROM organizations WHERE organizationName = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("s", $organizationName);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row['count'] > 0) {
        $error_message = "Organization already exists!";
    } else {
        $insert_query = "INSERT INTO organizations (organizationName, category_ID, department_ID) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("sii", $organizationName, $category_ID, $department_ID);
        
        if ($stmt->execute()) {
            $success_message = "Organization added successfully!";
            $new_org_id = $stmt->insert_id;
            
            // Handle positions if provided
            if (isset($_POST['positionName']) && is_array($_POST['positionName'])) {
                foreach ($_POST['positionName'] as $positionName) {
                    $posName = trim($positionName);
                    if (!empty($posName)) {
                        $position_query = "INSERT INTO positions (positionName, category_ID, organization_ID) VALUES (?, ?, ?)";
                        $pos_stmt = $conn->prepare($position_query);
                        $pos_stmt->bind_param("sii", $posName, $category_ID, $new_org_id);
                        $pos_stmt->execute();
                        $pos_stmt->close();
                    }
                }
            }
        } else {
            $error_message = "Error adding organization: " . $conn->error;
        }
        $stmt->close();
    }
}

// Update Organization
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_organization'])) {
    $organization_ID = $_POST['organization_ID'];
    $organizationName = $_POST['organizationName'];
    $category_ID = $_POST['category_ID'];
    $department_ID = !empty($_POST['department_ID']) ? $_POST['department_ID'] : NULL;
    
    $update_query = "UPDATE organizations SET organizationName = ?, category_ID = ?, department_ID = ? WHERE organization_ID = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("siii", $organizationName, $category_ID, $department_ID, $organization_ID);
    
    if ($stmt->execute()) {
        $success_message = "Organization updated successfully!";
    } else {
        $error_message = "Error updating organization: " . $conn->error;
    }
    $stmt->close();
}

// Delete Organization
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // Check if organization has candidates
    $check_candidates = $conn->query("SELECT COUNT(*) as count FROM candidates WHERE organization_ID = $delete_id");
    $candidate_count = $check_candidates->fetch_assoc()['count'];
    
    if ($candidate_count > 0) {
        $error_message = "Cannot delete organization. There are candidates associated with it.";
    } else {
        // Delete positions first
        $conn->query("DELETE FROM positions WHERE organization_ID = $delete_id");
        
        // Delete organization
        if ($conn->query("DELETE FROM organizations WHERE organization_ID = $delete_id")) {
            $success_message = "Organization deleted successfully!";
        } else {
            $error_message = "Error deleting organization: " . $conn->error;
        }
    }
}

// ========================
// FETCH DATA FOR DISPLAY
// ========================

// Fetch all organizations with their category and department info
$organizations_query = "
    SELECT o.*, c.categoryName, d.departmentName, d.departmentCode 
    FROM organizations o 
    LEFT JOIN categories c ON o.category_ID = c.category_ID 
    LEFT JOIN department d ON o.department_ID = d.department_ID 
    ORDER BY 
        CASE c.categoryName 
            WHEN 'USG' THEN 1
            WHEN 'AO' THEN 2
            WHEN 'CBAA' THEN 3
            WHEN 'NAO' THEN 4
            ELSE 5
        END,
        o.organizationName
";
$organizations_result = $conn->query($organizations_query);

// Store organizations for later use
$organizations_data = [];
if ($organizations_result) {
    while($row = $organizations_result->fetch_assoc()) {
        $organizations_data[] = $row;
    }
    // Reset pointer
    $organizations_result->data_seek(0);
}

// Fetch all categories
$categories_query = "SELECT * FROM categories ORDER BY categoryName";
$categories_result = $conn->query($categories_query);

// Store categories for later use
$categories_data = [];
if ($categories_result) {
    while($row = $categories_result->fetch_assoc()) {
        $categories_data[] = $row;
    }
    // Reset pointer
    $categories_result->data_seek(0);
}

// Fetch all departments
$departments_query = "SELECT * FROM department ORDER BY departmentName";
$departments_result = $conn->query($departments_query);

// Store departments for later use
$departments_data = [];
if ($departments_result) {
    while($row = $departments_result->fetch_assoc()) {
        $departments_data[] = $row;
    }
    // Reset pointer
    $departments_result->data_seek(0);
}

// Handle position management
if (isset($_POST['add_position'])) {
    $positionName = trim($_POST['positionName']);
    $category_ID = $_POST['category_ID'];
    $organization_ID = $_POST['organization_ID'];
    
    if (!empty($positionName)) {
        $insert_query = "INSERT INTO positions (positionName, category_ID, organization_ID) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("sii", $positionName, $category_ID, $organization_ID);
        
        if ($stmt->execute()) {
            $success_message = "Position added successfully!";
            // Refresh the page to show the new position
            header("Location: organization_Management.php?view=list");
            exit();
        } else {
            $error_message = "Error adding position: " . $conn->error;
        }
        $stmt->close();
    }
}

// Update Position
if (isset($_POST['update_position'])) {
    $position_ID = $_POST['position_ID'];
    $positionName = trim($_POST['positionName']);
    $organization_ID = $_POST['organization_ID'];
    
    if (!empty($positionName)) {
        $update_query = "UPDATE positions SET positionName = ? WHERE position_ID = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("si", $positionName, $position_ID);
        
        if ($stmt->execute()) {
            $success_message = "Position updated successfully!";
            header("Location: organization_Management.php?view=list");
            exit();
        } else {
            $error_message = "Error updating position: " . $conn->error;
        }
        $stmt->close();
    }
}

if (isset($_GET['delete_position'])) {
    $position_id = intval($_GET['delete_position']);
    $org_id = intval($_GET['org_id']);
    
    // Check if position has candidates
    $check_candidates = $conn->query("SELECT COUNT(*) as count FROM candidates WHERE position_ID = $position_id");
    $candidate_count = $check_candidates->fetch_assoc()['count'];
    
    if ($candidate_count > 0) {
        $error_message = "Cannot delete position. There are candidates running for this position.";
    } else {
        if ($conn->query("DELETE FROM positions WHERE position_ID = $position_id")) {
            $success_message = "Position deleted successfully!";
            header("Location: organization_Management.php?view=list");
            exit();
        } else {
            $error_message = "Error deleting position: " . $conn->error;
        }
    }
}

// Check if we need to show positions for a specific organization
$expanded_org_id = isset($_GET['view_positions']) ? intval($_GET['view_positions']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Votex - Organization Management</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            display: flex;
            background: linear-gradient(135deg, #f5f7ff 0%, #e8eaf6 100%);
            min-height: 100vh;
        }
        
        aside {
            background: linear-gradient(180deg, #1a237e 0%, #283593 100%);
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 20px 0;
            position: sticky;
            top: 0;
            height: 101vh;
            overflow-y: auto;
            width: 270px;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
        }
        
        aside > div {
            padding: 0 30px;
        }
        
        aside a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px 15px;
            margin: 5px 0;
            border-radius: 8px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        aside a:hover, aside a.active {
            background: rgba(255, 255, 255, 0.15);
            transform: translateX(5px);
        }
        
        aside a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: #ffc107;
            transform: scaleY(0);
            transition: transform 0.3s;
        }
        
        aside a.active::before {
            transform: scaleY(1);
        }
        
        aside a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
            aside {
    font-size: 14px; /* adjust until it fits */
    white-space: nowrap;
}

        
        main {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.5s ease forwards;
        }
        
        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .page-header {
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            color: #1a237e;
            margin-bottom: 0.5rem;
            font-size: 28px;
            font-weight: 700;
        }
        
        .page-description {
            color: #64748b;
            font-size: 1.1rem;
            line-height: 1.5;
        }
        
        /* Modern View Toggle */
        .view-toggle {
            display: inline-flex;
            background: white;
            border-radius: 10px;
            padding: 4px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1px solid #e3e8f0;
        }
        
        .toggle-btn {
            padding: 10px 20px;
            border: none;
            background: transparent;
            color: #64748b;
            cursor: pointer;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
        }
        
        .toggle-btn:hover {
            color: #1e40af;
            background: rgba(30, 64, 175, 0.05);
        }
        
        .toggle-btn.active {
            background: linear-gradient(135deg, #1e40af, #3730a3);
            color: white;
            box-shadow: 0 2px 6px rgba(30, 64, 175, 0.3);
        }
        
        /* Form Styles */
        .form-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #f1f5f9;
            max-width: 700px;
            margin: 0 auto;
            transition: transform 0.3s ease;
        }
        
        .form-container:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }
        
        .form-title {
            color: #1a237e;
            margin-bottom: 20px;
            font-size: 22px;
            font-weight: 600;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #374151;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 1.2rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 1.2rem;
        }
        
        .form-row > div {
            flex: 1;
        }
        
        .form-actions {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            gap: 15px;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-sm {
            padding: 8px 16px;
            font-size: 14px;
        }
        
        .btn-primary {
            background: #3f51b5;
            color: white;
        }
        
        .btn-primary:hover {
            background: #303f9f;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .btn-secondary {
            background: #f44336;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #d32f2f;
            transform: translateY(-1px);
        }
        
        .btn-success {
            background: #4caf50;
            color: white;
        }
        
        .btn-success:hover {
            background: #388e3c;
            transform: translateY(-1px);
        }
        
        .btn-info {
            background: #2196f3;
            color: white;
        }
        
        .btn-info:hover {
            background: #1976d2;
            transform: translateY(-1px);
        }
        
        .btn-warning {
            background: #ff9800;
            color: white;
        }
        
        .btn-warning:hover {
            background: #f57c00;
            transform: translateY(-1px);
        }
        
        /* Organization List Styles */
        .organizations-container {
            margin-top: 30px;
        }
        
        .organization-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            border: 1px solid #f1f5f9;
            transition: all 0.3s ease;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.5s ease forwards;
        }
        
        .organization-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }
        
        .organization-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .organization-name {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
        }
        
        .organization-category {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .category-usg {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .category-ao {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        
        .category-cbaa {
            background: #e8f5e8;
            color: #388e3c;
        }
        
        .category-nao {
            background: #fff3e0;
            color: #f57c00;
        }
        
        .organization-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .organization-detail {
            display: flex;
            flex-direction: column;
        }
        
        .detail-label {
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .detail-value {
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
        }
        
        .organization-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        /* Positions Styles */
        .positions-container {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9ff;
            border-radius: 8px;
            display: none; /* Hidden by default */
        }
        
        .positions-container.expanded {
            display: block; /* Show when expanded */
        }
        
        .positions-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .positions-title {
            font-size: 16px;
            font-weight: 600;
            color: #1a237e;
        }
        
        .positions-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
        }
        
        .position-item {
            background: white;
            padding: 10px 15px;
            border-radius: 6px;
            border: 1px solid #e8eaf6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .position-name {
            font-weight: 500;
            color: #374151;
        }
        
        .position-actions {
            display: flex;
            gap: 5px;
        }
        
        .action-btn-small {
            padding: 4px 8px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        
        /* Position Input Container */
        .position-input-container {
            margin-top: 15px;
        }
        
        .position-input-group {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }
        
        .position-input-group input {
            margin-bottom: 0;
            flex: 1;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .modal.show {
            display: flex;
            opacity: 1;
        }
        
        .modal-content {
            background-color: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            max-width: 500px;
            width: 90%;
            transform: scale(0.9);
            opacity: 0;
            transition: all 0.3s ease;
        }
        
        .modal.show .modal-content {
            transform: scale(1);
            opacity: 1;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-title {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #64748b;
            padding: 4px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        .close-modal:hover {
            background: #f1f5f9;
            color: #374151;
        }
        
        /* Messages */
        .message {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
            position: relative;
            animation: slideIn 0.5s ease-out;
            border-left: 4px solid;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .message.auto-dismiss {
            animation: slideIn 0.5s ease-out, slideOut 0.5s ease-in 4.5s forwards;
        }
        
        @keyframes slideOut {
            to {
                opacity: 0;
                transform: translateY(-20px);
                margin-bottom: 0;
                padding-top: 0;
                padding-bottom: 0;
                height: 0;
                overflow: hidden;
            }
        }
        
        .success {
            background: #f0fdf4;
            color: #166534;
            border-color: #22c55e;
        }
        
        .error {
            background: #fef2f2;
            color: #991b1b;
            border-color: #ef4444;
        }
        
        .message-content {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
        }
        
        .message-close {
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            color: inherit;
            opacity: 0.7;
            padding: 4px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        
        .message-close:hover {
            opacity: 1;
            background: rgba(0, 0, 0, 0.1);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            body {
                flex-direction: column;
            }
            
            aside {
                width: 100%;
                height: auto;
                position: fixed;
                left: -100%;
                z-index: 1000;
                transition: left 0.3s ease;
            }
            
            aside.active {
                left: 0;
            }
            
            .hamburger {
                display: block;
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 1100;
                font-size: 24px;
                background: #1a237e;
                color: white;
                padding: 10px;
                border-radius: 5px;
                cursor: pointer;
            }
            
            main {
                margin-top: 60px;
                padding: 20px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .organization-details {
                grid-template-columns: 1fr;
            }
            
            .organization-actions {
                flex-direction: column;
            }
            
            .positions-list {
                grid-template-columns: 1fr;
            }
        }
        
        .hamburger {
            display: none;
        }
        
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }
        
        .overlay.active {
            display: block;
        }
        
        /* View Sections */
        .view-section {
            display: none;
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.3s ease, transform 0.3s ease;
        }
        
        .view-section.active {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }
        
        .section-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #f1f5f9;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #64748b;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #bdbdbd;
        }
        
        .info-note {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 12px 15px;
            margin: 15px 0;
            border-radius: 4px;
            font-size: 0.9rem;
            color: #1565c0;
        }
        
        /* Category Group Styling */
        .category-group {
            margin-bottom: 2rem;
        }
        
        .category-header {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }
        
        .header-usg {
            background: linear-gradient(135deg, #1976d2 0%, #0d47a1 100%);
        }
        
        .header-ao {
            background: linear-gradient(135deg, #7b1fa2 0%, #4a148c 100%);
        }
        
        .header-cbaa {
            background: linear-gradient(135deg, #388e3c 0%, #1b5e20 100%);
        }
        
        .header-nao {
            background: linear-gradient(135deg, #f57c00 0%, #e65100 100%);
        }
        
        .category-name {
            font-size: 1.3rem;
            font-weight: 700;
        }
        
        .category-description {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        /* Toggle Button for Positions */
        .toggle-positions-btn {
            transition: all 0.3s ease;
        }
        
        .toggle-positions-btn i {
            transition: transform 0.3s ease;
        }
        
        .toggle-positions-btn.expanded i {
            transform: rotate(180deg);
        }
    </style>
</head>
<body>
    
    <!-- Hamburger Menu -->
    <div class="hamburger" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </div>
    
    <!-- Sidebar Overlay -->
    <div class="overlay" onclick="toggleSidebar()"></div>
    
    <!-- Sidebar navigation -->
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
                <a href="#" class="active"><i class="fas fa-sitemap"></i> Organization Management</a>
                <a href="../Voter Management/voter_Management.php"><i class="fas fa-user-friends"></i> Voters Management</a>
                <a href="../Result Admin/result_Admin.php"><i class="fas fa-chart-bar"></i> Result Management</a>
            </nav>
        </div>
        <div>
            <a href="../about.php"><i class="fas fa-info-circle"></i>About</a>
            <a href="adminlogout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>
    
    <!-- Main content area -->
    <main>
        <div class="page-header">
            <h1>Organization Management</h1>
            <p class="page-description">Manage organizations, their departments, categories, and positions</p>
        </div>
        
        <!-- Display Messages -->
        <?php if (isset($success_message)): ?>
            <div class="message success auto-dismiss" id="successMessage">
                <div class="message-content">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $success_message; ?></span>
                </div>
                <button class="message-close" onclick="dismissMessage('successMessage')">&times;</button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="message error auto-dismiss" id="errorMessage">
                <div class="message-content">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $error_message; ?></span>
                </div>
                <button class="message-close" onclick="dismissMessage('errorMessage')">&times;</button>
            </div>
        <?php endif; ?>
        
        <!-- Modern View Toggle -->
        <div class="view-toggle">
            <button class="toggle-btn <?php echo (!isset($_GET['view']) || $_GET['view'] === 'create') ? 'active' : ''; ?>" data-view="create">
                <i class="fas fa-plus-circle"></i>
                Create Organization
            </button>
            <button class="toggle-btn <?php echo (isset($_GET['view']) && $_GET['view'] === 'list') ? 'active' : ''; ?>" data-view="list">
                <i class="fas fa-list"></i>
                Organization List
            </button>
        </div>
        
        <!-- Create Organization Form Section -->
        <div id="create-view" class="view-section <?php echo (!isset($_GET['view']) || $_GET['view'] === 'create') ? 'active' : ''; ?>">
            <div class="form-container">
                <h2 class="form-title">Create New Organization</h2>
                <form method="POST" action="">
                    <div class="form-row">
                        <div>
                            <label for="organizationName">Organization Name *</label>
                            <input type="text" id="organizationName" name="organizationName" placeholder="e.g., COMSOC, CAHEO, CREATES, etc." required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div>
                            <label for="category_ID">Category *</label>
                            <select id="category_ID" name="category_ID" required>
                                <option value="" disabled selected>Select Category</option>
                                <?php foreach($categories_data as $category): ?>
                                    <option value="<?php echo $category['category_ID']; ?>">
                                        <?php echo $category['categoryName']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="department_ID">Department</label>
                            <select id="department_ID" name="department_ID">
                                <option value="" selected>All Departments (Visible to all)</option>
                                <?php foreach($departments_data as $dept): ?>
                                    <option value="<?php echo $dept['department_ID']; ?>">
                                        <?php echo $dept['departmentName']; ?> (<?php echo $dept['departmentCode']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small style="color: #666; font-size: 0.9rem; margin-top: 5px; display: block;">
                                <i class="fas fa-info-circle"></i> Leave as "All Departments" for organizations visible to all students
                            </small>
                        </div>
                    </div>
                    
                    <div class="info-note">
                        <i class="fas fa-info-circle"></i>
                        <strong>Important Notes:</strong><br>
                        1. USG and NAO organizations with "All Departments" use USG-style positions (President, VP, etc.)<br>
                        2. AO, CBAA, and department-specific NAO organizations use their respective position sets<br>
                        3. NAO organizations can be set to specific departments (e.g., MAHICA and AWS for COI only)
                    </div>
                    
                    <div class="positions-container">
                        <h3 style="margin-bottom: 15px; color: #1a237e;">Organization Positions (Optional)</h3>
                        <p style="margin-bottom: 10px; color: #666; font-size: 0.9rem;">
                            Add positions for this organization. Click "Add Another Position" to add more.
                        </p>
                        
                        <div id="positionInputsContainer">
                            <div class="position-input-group">
                                <input type="text" name="positionName[]" placeholder="e.g., President">
                                <button type="button" class="btn btn-secondary btn-sm" onclick="removePositionInput(this)" style="padding: 10px 15px;">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        
                        <button type="button" class="btn btn-info btn-sm" onclick="addPositionInput()" style="margin-top: 10px;">
                            <i class="fas fa-plus"></i> Add Another Position
                        </button>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="resetForm()">
                            <i class="fas fa-times"></i> Clear Form
                        </button>
                        <button type="submit" class="btn btn-primary" name="add_organization">
                            <i class="fas fa-plus"></i> Create Organization
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Organization List Section -->
        <div id="list-view" class="view-section <?php echo (isset($_GET['view']) && $_GET['view'] === 'list') ? 'active' : ''; ?>">
            <div class="organizations-container">
                <h2 class="section-title">All Organizations</h2>
                
                <?php if (count($organizations_data) > 0): ?>
                    <?php
                    // Group organizations by category
                    $grouped_organizations = [];
                    foreach($organizations_data as $org) {
                        $category_id = $org['category_ID'];
                        $category_name = $org['categoryName'];
                        if (!isset($grouped_organizations[$category_id])) {
                            $grouped_organizations[$category_id] = [
                                'categoryName' => $category_name,
                                'organizations' => []
                            ];
                        }
                        $grouped_organizations[$category_id]['organizations'][] = $org;
                    }
                    ?>
                    
                    <?php foreach($grouped_organizations as $category_id => $group): ?>
                        <div class="category-group">
                            <?php 
                            // Determine CSS class based on category
                            $header_class = '';
                            $category_class = '';
                            if ($group['categoryName'] == 'USG') {
                                $header_class = 'header-usg';
                                $category_class = 'category-usg';
                                $description = "University Student Government - Visible to all students";
                            } elseif ($group['categoryName'] == 'AO') {
                                $header_class = 'header-ao';
                                $category_class = 'category-ao';
                                $description = "Academic Organizations - Department-specific";
                            } elseif ($group['categoryName'] == 'CBAA') {
                                $header_class = 'header-cbaa';
                                $category_class = 'category-cbaa';
                                $description = "Academic Organizations in the College of Business Administration and Accountancy";
                            } elseif ($group['categoryName'] == 'NAO') {
                                $header_class = 'header-nao';
                                $category_class = 'category-nao';
                                $description = "Non-Academic Organizations - Some visible to all, some department-specific";
                            } else {
                                $header_class = 'header-usg';
                                $category_class = 'category-usg';
                                $description = "";
                            }
                            ?>
                            
                            <div class="category-header <?php echo $header_class; ?>">
                                <div>
                                    <div class="category-name"><?php echo $group['categoryName']; ?></div>
                                    <div class="category-description"><?php echo $description; ?></div>
                                </div>
                                <div>
                                    <span class="badge" style="background: rgba(255,255,255,0.2); padding: 5px 10px; border-radius: 20px;">
                                        <?php echo count($group['organizations']); ?> organization(s)
                                    </span>
                                </div>
                            </div>
                            
                            <?php foreach($group['organizations'] as $org): ?>
                                <div class="organization-card" id="org-<?php echo $org['organization_ID']; ?>">
                                    <div class="organization-header">
                                        <div class="organization-name"><?php echo $org['organizationName']; ?></div>
                                        <div class="organization-category <?php echo $category_class; ?>">
                                            <?php echo $org['categoryName']; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="organization-details">
                                        <div class="organization-detail">
                                            <span class="detail-label">Category</span>
                                            <span class="detail-value"><?php echo $org['categoryName']; ?></span>
                                        </div>
                                        <div class="organization-detail">
                                            <span class="detail-label">Visibility</span>
                                            <span class="detail-value">
                                                <?php 
                                                if ($org['departmentName']) {
                                                    echo 'Department: ' . $org['departmentName'] . ' (' . $org['departmentCode'] . ')';
                                                    echo '<br><small style="color: #666;">Only visible to ' . $org['departmentCode'] . ' students</small>';
                                                } else {
                                                    echo 'All Departments';
                                                    echo '<br><small style="color: #666;">Visible to all students</small>';
                                                }
                                                ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <!-- Positions Section - Will be loaded via AJAX when expanded -->
                                    <div class="positions-container" id="positions-<?php echo $org['organization_ID']; ?>" 
                                         style="display: <?php echo ($expanded_org_id == $org['organization_ID']) ? 'block' : 'none'; ?>;">
                                        <div class="positions-header">
                                            <div class="positions-title">Available Positions</div>
                                            <button class="btn btn-secondary btn-sm" onclick="togglePositions(<?php echo $org['organization_ID']; ?>)">
                                                <i class="fas fa-times"></i> Close
                                            </button>
                                        </div>
                                        
                                        <div id="positions-content-<?php echo $org['organization_ID']; ?>">
                                            <?php if ($expanded_org_id == $org['organization_ID']): ?>
                                                <?php
                                                // Determine which positions to show based on organization type
                                                $positions_query = "";
                                                
                                                if ($org['categoryName'] == 'NAO' && $org['department_ID'] === NULL) {
                                                    // NAO organizations with NULL department (visible to all) use USG-style positions
                                                    // These organizations will use positions with category_ID = 4 and organization_ID = NULL
                                                    // We need to add these positions if they don't exist
                                                    $positions_query = "SELECT * FROM positions WHERE (organization_ID IS NULL AND category_ID = 4) ORDER BY positionName";
                                                    
                                                    // Check if NAO positions exist, if not, create them
                                                    $check_nao_positions = $conn->query("SELECT COUNT(*) as count FROM positions WHERE category_ID = 4 AND organization_ID IS NULL");
                                                    $nao_positions_count = $check_nao_positions->fetch_assoc()['count'];
                                                    
                                                    if ($nao_positions_count == 0) {
                                                        // Insert USG-style positions for NAO
                                                        $usg_positions = $conn->query("SELECT positionName FROM positions WHERE category_ID = 1 AND organization_ID IS NULL");
                                                        while($usg_pos = $usg_positions->fetch_assoc()) {
                                                            $conn->query("INSERT INTO positions (positionName, category_ID, organization_ID) VALUES ('{$usg_pos['positionName']}', 4, NULL)");
                                                        }
                                                    }
                                                } elseif ($org['categoryName'] == 'NAO' && $org['department_ID'] !== NULL) {
                                                    // Department-specific NAO organizations (like MAHICA, AWS) use AO-style positions
                                                    $positions_query = "SELECT * FROM positions WHERE (organization_ID IS NULL AND category_ID = 2) ORDER BY positionName";
                                                } else {
                                                    // All other organizations use their category's positions
                                                    $positions_query = "SELECT * FROM positions WHERE (organization_ID = {$org['organization_ID']} OR (organization_ID IS NULL AND category_ID = {$org['category_ID']})) ORDER BY positionName";
                                                }
                                                
                                                $positions_result_temp = $conn->query($positions_query);
                                                ?>
                                                
                                                <?php if ($positions_result_temp->num_rows > 0): ?>
                                                    <div class="positions-list">
                                                        <?php while($position = $positions_result_temp->fetch_assoc()): ?>
                                                            <div class="position-item">
                                                                <span class="position-name"><?php echo $position['positionName']; ?></span>
                                                                <div class="position-actions">
                                                                    <button class="action-btn-small btn-warning" onclick="openEditPositionModal(<?php echo $position['position_ID']; ?>, '<?php echo addslashes($position['positionName']); ?>', <?php echo $org['organization_ID']; ?>)">
                                                                        <i class="fas fa-edit"></i>
                                                                    </button>
                                                                    <a href="organization_Management.php?delete_position=<?php echo $position['position_ID']; ?>&org_id=<?php echo $org['organization_ID']; ?>&view=list" 
                                                                       class="action-btn-small btn-secondary" 
                                                                       onclick="return confirm('Are you sure you want to delete this position?')">
                                                                        <i class="fas fa-trash"></i>
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php endwhile; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="empty-state">
                                                        <i class="fas fa-user-tie"></i>
                                                        <p>No positions added yet</p>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <!-- Add Position Form -->
                                                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e8eaf6;">
                                                    <form method="POST" action="" style="display: flex; gap: 10px; align-items: center;">
                                                        <input type="hidden" name="category_ID" value="<?php echo $org['category_ID']; ?>">
                                                        <input type="hidden" name="organization_ID" value="<?php echo $org['organization_ID']; ?>">
                                                        <input type="text" name="positionName" placeholder="Enter new position name" required style="flex: 1;">
                                                        <button type="submit" class="btn btn-success btn-sm" name="add_position">
                                                            <i class="fas fa-plus"></i> Add Position
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <!-- Loading state -->
                                                <div style="text-align: center; padding: 20px;">
                                                    <i class="fas fa-spinner fa-spin"></i>
                                                    <p>Loading positions...</p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="organization-actions">
                                        <button class="btn btn-info toggle-positions-btn <?php echo ($expanded_org_id == $org['organization_ID']) ? 'expanded' : ''; ?>" 
                                                onclick="togglePositions(<?php echo $org['organization_ID']; ?>)" 
                                                id="toggle-btn-<?php echo $org['organization_ID']; ?>">
                                            <i class="fas fa-chevron-down"></i>
                                            <?php echo ($expanded_org_id == $org['organization_ID']) ? 'Hide Positions' : 'View Positions'; ?>
                                        </button>
                                        <button class="btn btn-warning" onclick="openEditOrgModal(
                                            <?php echo $org['organization_ID']; ?>,
                                            '<?php echo addslashes($org['organizationName']); ?>',
                                            <?php echo $org['category_ID']; ?>,
                                            '<?php echo $org['department_ID'] ?? ''; ?>'
                                        )">
                                            <i class="fas fa-edit"></i> Edit Organization
                                        </button>
                                        <a href="organization_Management.php?delete_id=<?php echo $org['organization_ID']; ?>&view=list" 
                                           class="btn btn-secondary" 
                                           onclick="return confirm('Are you sure you want to delete this organization? This will also delete all associated positions.')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Summary -->
                    <div style="margin-top: 30px; padding: 20px; background: white; border-radius: 10px; border: 1px solid #e8eaf6;">
                        <h3 style="color: #1a237e; margin-bottom: 15px;">Organization Summary</h3>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                            <?php 
                            $category_counts = [];
                            foreach($organizations_data as $org) {
                                $cat_id = $org['category_ID'];
                                if (!isset($category_counts[$cat_id])) {
                                    $category_counts[$cat_id] = [
                                        'name' => $org['categoryName'],
                                        'count' => 0
                                    ];
                                }
                                $category_counts[$cat_id]['count']++;
                            }
                            ?>
                            
                            <?php foreach($category_counts as $cat_id => $cat_data): ?>
                                <?php 
                                $color_class = '';
                                if ($cat_data['name'] == 'USG') $color_class = 'category-usg';
                                elseif ($cat_data['name'] == 'AO') $color_class = 'category-ao';
                                elseif ($cat_data['name'] == 'CBAA') $color_class = 'category-cbaa';
                                elseif ($cat_data['name'] == 'NAO') $color_class = 'category-nao';
                                ?>
                                <div class="<?php echo $color_class; ?>" style="padding: 10px; border-radius: 8px; border-left: 4px solid;">
                                    <div style="font-weight: 600; color: inherit;"><?php echo $cat_data['name']; ?></div>
                                    <div style="font-size: 1.5rem; font-weight: 700; color: inherit;"><?php echo $cat_data['count']; ?></div>
                                    <div style="font-size: 0.8rem; color: inherit; opacity: 0.8;">organization(s)</div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <div class="organization-card">
                        <div class="empty-state">
                            <i class="fas fa-sitemap"></i>
                            <p>No organizations found. Create your first organization!</p>
                            <button class="btn btn-primary" onclick="switchView('create')">
                                <i class="fas fa-plus"></i> Create Organization
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <!-- Edit Organization Modal -->
    <div id="editOrgModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Edit Organization</h3>
                <button class="close-modal" onclick="closeEditOrgModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="edit-org-form" method="POST" action="">
                    <input type="hidden" id="edit_organization_ID" name="organization_ID">
                    
                    <label for="edit_organizationName">Organization Name</label>
                    <input type="text" id="edit_organizationName" name="organizationName" required>
                    
                    <div class="form-row">
                        <div>
                            <label for="edit_category_ID">Category</label>
                            <select id="edit_category_ID" name="category_ID" required>
                                <?php foreach($categories_data as $category): ?>
                                    <option value="<?php echo $category['category_ID']; ?>">
                                        <?php echo $category['categoryName']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="edit_department_ID">Department</label>
                            <select id="edit_department_ID" name="department_ID">
                                <option value="">All Departments (Visible to all)</option>
                                <?php foreach($departments_data as $dept): ?>
                                    <option value="<?php echo $dept['department_ID']; ?>">
                                        <?php echo $dept['departmentName']; ?> (<?php echo $dept['departmentCode']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeEditOrgModal()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary" name="update_organization">
                            <i class="fas fa-save"></i> Update Organization
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Position Modal -->
    <div id="editPositionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Edit Position</h3>
                <button class="close-modal" onclick="closeEditPositionModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="edit-position-form" method="POST" action="">
                    <input type="hidden" id="edit_position_ID" name="position_ID">
                    <input type="hidden" id="edit_position_org_ID" name="organization_ID">
                    
                    <label for="edit_positionName">Position Name</label>
                    <input type="text" id="edit_positionName" name="positionName" required>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeEditPositionModal()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary" name="update_position">
                            <i class="fas fa-save"></i> Update Position
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // View Toggle Functionality
        function switchView(viewName) {
            // Update active button
            document.querySelectorAll('.toggle-btn').forEach(btn => {
                btn.classList.remove('active');
                if (btn.dataset.view === viewName) {
                    btn.classList.add('active');
                }
            });
            
            // Update active section
            document.querySelectorAll('.view-section').forEach(section => {
                section.classList.remove('active');
            });
            
            document.getElementById(viewName + '-view').classList.add('active');
            
            // Update URL without page reload
            const url = new URL(window.location);
            url.searchParams.set('view', viewName);
            window.history.pushState({}, '', url);
        }
        
        // Initialize view toggle buttons
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.toggle-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    switchView(this.dataset.view);
                });
            });
            
            // Check URL for initial view
            const urlParams = new URLSearchParams(window.location.search);
            const view = urlParams.get('view');
            if (view) {
                switchView(view);
            }
            
            // Check if any organization should be expanded on page load
            const urlOrgId = urlParams.get('view_positions');
            if (urlOrgId) {
                // Load positions for the organization that should be expanded
                loadPositions(urlOrgId);
            }
        });
        
        // Toggle Positions Function
        function togglePositions(orgId) {
            const positionsContainer = document.getElementById(`positions-${orgId}`);
            const toggleBtn = document.getElementById(`toggle-btn-${orgId}`);
            
            if (positionsContainer.style.display === 'none' || positionsContainer.style.display === '') {
                // Show positions
                positionsContainer.style.display = 'block';
                toggleBtn.classList.add('expanded');
                toggleBtn.innerHTML = '<i class="fas fa-chevron-up"></i> Hide Positions';
                
                // Load positions via AJAX if not already loaded
                if (!positionsContainer.dataset.loaded) {
                    loadPositions(orgId);
                }
                
                // Update URL
                const url = new URL(window.location);
                url.searchParams.set('view_positions', orgId);
                window.history.pushState({}, '', url);
            } else {
                // Hide positions
                positionsContainer.style.display = 'none';
                toggleBtn.classList.remove('expanded');
                toggleBtn.innerHTML = '<i class="fas fa-chevron-down"></i> View Positions';
                
                // Remove URL parameter
                const url = new URL(window.location);
                url.searchParams.delete('view_positions');
                window.history.pushState({}, '', url);
            }
        }
        
        // Load positions via AJAX
        function loadPositions(orgId) {
            const positionsContent = document.getElementById(`positions-content-${orgId}`);
            const positionsContainer = document.getElementById(`positions-${orgId}`);
            
            // Show loading state
            positionsContent.innerHTML = `
                <div style="text-align: center; padding: 20px;">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Loading positions...</p>
                </div>
            `;
            
            // Fetch positions via AJAX
            fetch(`load_positions.php?org_id=${orgId}`)
                .then(response => response.text())
                .then(html => {
                    positionsContent.innerHTML = html;
                    positionsContainer.dataset.loaded = true;
                })
                .catch(error => {
                    console.error('Error loading positions:', error);
                    positionsContent.innerHTML = `
                        <div style="text-align: center; padding: 20px; color: #dc3545;">
                            <i class="fas fa-exclamation-triangle"></i>
                            <p>Error loading positions. Please try again.</p>
                        </div>
                    `;
                });
        }
        
        // Position Input Management
        function addPositionInput() {
            const container = document.getElementById('positionInputsContainer');
            const inputGroup = document.createElement('div');
            inputGroup.className = 'position-input-group';
            inputGroup.innerHTML = `
                <input type="text" name="positionName[]" placeholder="e.g., Vice President" required>
                <button type="button" class="btn btn-secondary btn-sm" onclick="removePositionInput(this)" style="padding: 10px 15px;">
                    <i class="fas fa-times"></i>
                </button>
            `;
            container.appendChild(inputGroup);
        }
        
        function removePositionInput(button) {
            const inputGroups = document.querySelectorAll('.position-input-group');
            if (inputGroups.length > 1) {
                button.parentElement.remove();
            }
        }
        
        // Form Reset
        function resetForm() {
            document.getElementById('organizationName').value = '';
            document.getElementById('category_ID').selectedIndex = 0;
            document.getElementById('department_ID').selectedIndex = 0;
            
            // Reset position inputs to one
            const container = document.getElementById('positionInputsContainer');
            container.innerHTML = `
                <div class="position-input-group">
                    <input type="text" name="positionName[]" placeholder="e.g., President">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="removePositionInput(this)" style="padding: 10px 15px;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
        }
        
        // Modal Functions
        function openEditOrgModal(orgId, orgName, categoryId, deptId) {
            document.getElementById('edit_organization_ID').value = orgId;
            document.getElementById('edit_organizationName').value = orgName;
            document.getElementById('edit_category_ID').value = categoryId;
            
            // Set department select - handle empty string
            const deptSelect = document.getElementById('edit_department_ID');
            deptSelect.value = deptId === '' ? '' : (deptId || '');
            
            document.getElementById('editOrgModal').classList.add('show');
        }
        
        function closeEditOrgModal() {
            document.getElementById('editOrgModal').classList.remove('show');
        }
        
        function openEditPositionModal(positionId, positionName, orgId) {
            document.getElementById('edit_position_ID').value = positionId;
            document.getElementById('edit_positionName').value = positionName;
            document.getElementById('edit_position_org_ID').value = orgId;
            document.getElementById('editPositionModal').classList.add('show');
        }
        
        function closeEditPositionModal() {
            document.getElementById('editPositionModal').classList.remove('show');
        }
        
        // Close modals when clicking outside
        document.addEventListener('click', function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        });
        
        // Sidebar Functions
        function toggleSidebar() {
            const sidebar = document.querySelector('aside');
            const overlay = document.querySelector('.overlay');
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        }
        
        // Message Dismiss
        function dismissMessage(messageId) {
            const message = document.getElementById(messageId);
            if (message) {
                message.style.display = 'none';
            }
        }
        
        // Auto-dismiss messages after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.auto-dismiss').forEach(message => {
                message.style.display = 'none';
            });
        }, 5000);
    </script>
</body>
</html>