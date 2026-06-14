<?php
session_start();

// Database connection
include '../../database.php';

// Check if student is logged in - FIXED SESSION CHECK
if (!isset($_SESSION['username'])) {
    header('Location: /index.php');
    exit;
}

// Get student information using email from session
$student_email = $_SESSION['username'];
$student_query = "SELECT s.*, d.departmentName, d.departmentCode 
                 FROM student s 
                 LEFT JOIN department d ON s.department_ID = d.department_ID 
                 WHERE s.email = ?";
$stmt = $conn->prepare($student_query);
$stmt->bind_param("s", $student_email);
$stmt->execute();
$student_result = $stmt->get_result();

if ($student_result->num_rows === 0) {
    // If student not found, log them out
    session_destroy();
    header('Location: /index.php');
    exit;
}

$student = $student_result->fetch_assoc();
$student_id = $student['id']; // Store the actual student ID
$student_name = $student['firstName'] . ' ' . $student['lastName'];
$student_department_id = $student['department_ID'];
$student_department_name = $student['departmentName'];

// Store student_id in session for future use
$_SESSION['student_id'] = $student_id;

// Check if student has already submitted an application
$check_application_query = "SELECT * FROM candidates WHERE firstname = ? AND lastname = ?";
$stmt = $conn->prepare($check_application_query);
$stmt->bind_param("ss", $student['firstName'], $student['lastName']);
$stmt->execute();
$application_result = $stmt->get_result();

$has_submitted = $application_result->num_rows > 0;
$existing_application = $has_submitted ? $application_result->fetch_assoc() : null;

// FIXED: Get available categories based on student's department
$category_query = "SELECT c.* 
                  FROM categories c
                  WHERE c.category_ID = 1  -- USG is always available
                  OR c.category_ID = 2     -- AO is available to all departments
                  OR (c.category_ID = 3 AND ? = 8)  -- CBAA only for department 8
                  OR c.category_ID = 4     -- NAO is available to all departments
                  ORDER BY c.category_ID";
$stmt_cat = $conn->prepare($category_query);
$stmt_cat->bind_param("i", $student_department_id);
$stmt_cat->execute();
$result_category = $stmt_cat->get_result();

// Get None organization for USG
$none_org_query = "SELECT * FROM organizations WHERE organizationName = 'None' AND category_ID = 1";
$none_org_result = $conn->query($none_org_query);
$none_organization = $none_org_result->fetch_assoc();

// FIXED: Get organizations for the student
$org_query = "SELECT o.* 
              FROM organizations o 
              WHERE (o.department_ID = ? AND o.category_ID IN (2, 3))  -- AO and CBAA orgs for student's department
              OR (o.organizationName = 'None' AND o.category_ID = 1)   -- None org for USG
              OR (o.category_ID = 4 AND (
                  o.department_ID IS NULL  -- NAO orgs without department restriction
                  OR o.department_ID = ?   -- NAO orgs for student's specific department
              ))
              ORDER BY o.category_ID, o.organizationName";
$stmt_org = $conn->prepare($org_query);
$stmt_org->bind_param("ii", $student_department_id, $student_department_id);
$stmt_org->execute();
$result_org = $stmt_org->get_result();

// Process response message after submission
$submission_response = '';
$is_success = false;
if (isset($_GET['response'])) {
    $response_data = json_decode(urldecode($_GET['response']), true);
    if ($response_data) {
        $submission_response = $response_data['message'];
        $is_success = $response_data['success'];
    }
}
?>

<?php include 'header_Application.php'; ?>

<main>
  <h1>Application</h1>
  
  <?php if ($has_submitted && !$is_success): ?>
    <div class="already-submitted">
      <i class="fas fa-file-alt"></i>
      <h2>Application Already Submitted</h2>
      <p>You have already submitted an application. Each student can only submit one application.</p>
      <?php if ($existing_application): ?>
        <div style="text-align: left; background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0;">
          <h3>Your Application Details:</h3>
          <p><strong>Name:</strong> <?php echo htmlspecialchars($student_name); ?></p>
          <p><strong>Status:</strong> <span style="color: <?php echo $existing_application['status'] == 'approved' ? '#4caf50' : ($existing_application['status'] == 'rejected' ? '#f44336' : '#ff9800'); ?>">
            <?php echo ucfirst($existing_application['status']); ?>
          </span></p>
          <p><strong>Application Type:</strong> <?php echo ucfirst($existing_application['application_type']); ?></p>
        </div>
      <?php endif; ?>
    </div>
  <?php else: ?>
  
    <?php if (!empty($submission_response)): ?>
      <div class="response-message <?php echo $is_success ? 'response-success' : 'response-error'; ?>">
        <?php echo $submission_response; ?>
      </div>
    <?php endif; ?>
    
    <!-- REMOVED: Student Info Display Section -->
    
    <div class="form-type-selector">
      <button class="form-type-btn active" data-form="independent">Independent</button>
      <button class="form-type-btn" data-form="partylist">Partylist</button>
    </div>
    
    <!-- Independent Form -->
    <form id="independent-form" class="form-section active" method="POST" action="submit.php" enctype="multipart/form-data">
      <input type="hidden" name="application_type" value="independent">
      <input type="hidden" name="firstName" value="<?php echo htmlspecialchars($student['firstName']); ?>">
      <input type="hidden" name="lastName" value="<?php echo htmlspecialchars($student['lastName']); ?>">
      <h2>Independent Candidate Information</h2>

      <!-- Image Upload Section -->
      <div class="image-upload-container">
        <label class="image-upload-label">Candidate Photo *</label>
        <div class="image-upload-box" id="independent-upload-box">
          <i class="fas fa-cloud-upload-alt"></i>
          <p>Click to upload candidate photo</p>
          <p class="upload-hint">Maximum file size: 2MB (JPG, PNG, JPEG)</p>
          <input type="file" id="independent-photo" name="candidate_photo" accept="image/jpeg, image/png, image/jpg" style="display: none;" required>
        </div>
        <div class="image-preview" id="independent-preview">
          <img src="" alt="Preview">
          <span class="remove-image" id="independent-remove-btn">Remove</span>
        </div>
      </div>

      <div class="form-row">
        <div>
          <label for="category">Category *</label>
          <select id="category" name="category" required>
            <option value="" disabled selected>Select Category</option>
            <?php 
            $result_category->data_seek(0);
            while($row = $result_category->fetch_assoc()): ?>
              <option value="<?php echo $row['category_ID']; ?>"><?php echo $row['categoryName']; ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div id="organization-wrapper">
          <label for="organization">Organization</label>
          <select id="organization" name="organization" disabled>
            <option value="" disabled selected>Select Organization</option>
            <!-- None organization for USG -->
            <?php if ($none_organization): ?>
            <option value="<?php echo $none_organization['organization_ID']; ?>" data-category="1">
                <?php echo htmlspecialchars($none_organization['organizationName']); ?>
            </option>
            <?php endif; ?>
            
            <!-- Department-specific organizations for AO and CBAA -->
            <?php 
            $result_org->data_seek(0);
            while($row = $result_org->fetch_assoc()): ?>
              <option value="<?php echo $row['organization_ID']; ?>" data-category="<?php echo $row['category_ID']; ?>" data-department="<?php echo $row['department_ID']; ?>">
                <?php echo htmlspecialchars($row['organizationName']); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div>
          <label for="position">Position *</label>
          <select id="position" name="position" required disabled>
            <option value="" disabled selected>Select Position</option>
          </select>
        </div>
      </div>

      <div class="buttons-container">
        <button type="button" class="cancel-btn" onclick="resetForm('independent')">Cancel</button>
        <button type="submit" id="independent-submit">Submit Application</button>
      </div>
    </form>
    
    <!-- Partylist Form -->
    <form id="partylist-form" class="form-section" method="POST" action="submit.php" enctype="multipart/form-data">
      <input type="hidden" name="application_type" value="partylist">
      <input type="hidden" name="firstName" value="<?php echo htmlspecialchars($student['firstName']); ?>">
      <input type="hidden" name="lastName" value="<?php echo htmlspecialchars($student['lastName']); ?>">
      <h2>Partylist Candidate Information</h2>
      
      <!-- Image Upload Section -->
      <div class="image-upload-container">
        <label class="image-upload-label">Candidate Photo *</label>
        <div class="image-upload-box" id="partylist-upload-box">
          <i class="fas fa-cloud-upload-alt"></i>
          <p>Click to upload candidate photo</p>
          <p class="upload-hint">Maximum file size: 2MB (JPG, PNG, JPEG)</p>
          <input type="file" id="partylist-photo" name="candidate_photo" accept="image/jpeg, image/png, image/jpg" style="display: none;" required>
        </div>
        <div class="image-preview" id="partylist-preview">
          <img src="" alt="Preview">
          <span class="remove-image" id="partylist-remove-btn">Remove</span>
        </div>
      </div>
      
      <label for="partylistName">Partylist Name *</label>
      <input type="text" id="partylistName" name="partylistName" placeholder="Enter partylist name" required />
      
      <div class="form-row">
        <div>
          <label for="partylistCategory">Category *</label>
          <select id="partylistCategory" name="category" required>
            <option value="" disabled selected>Select Category</option>
            <?php 
            $result_category->data_seek(0);
            while($row = $result_category->fetch_assoc()): ?>
              <option value="<?php echo $row['category_ID']; ?>"><?php echo $row['categoryName']; ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div id="partylistOrganization-wrapper">
          <label for="partylistOrganization">Organization</label>
          <select id="partylistOrganization" name="organization" disabled>
            <option value="" disabled selected>Select Organization</option>
            <!-- None organization for USG -->
            <?php if ($none_organization): ?>
            <option value="<?php echo $none_organization['organization_ID']; ?>" data-category="1">
                <?php echo htmlspecialchars($none_organization['organizationName']); ?>
            </option>
            <?php endif; ?>
            
            <!-- Department-specific organizations for AO and CBAA -->
            <?php 
            $result_org->data_seek(0);
            while($row = $result_org->fetch_assoc()): ?>
              <option value="<?php echo $row['organization_ID']; ?>" data-category="<?php echo $row['category_ID']; ?>" data-department="<?php echo $row['department_ID']; ?>">
                <?php echo htmlspecialchars($row['organizationName']); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>
      
      <h3 style="margin-top: 20px;">Candidate Information</h3>
      
      <div class="form-row">
        <div>
          <label for="partylistPosition">Position *</label>
          <select id="partylistPosition" name="position" required disabled>
            <option value="" disabled selected>Select Position</option>
          </select>
        </div>
      </div>

      <div class="buttons-container">
        <button type="button" class="cancel-btn" onclick="resetForm('partylist')">Cancel</button>
        <button type="submit" id="partylist-submit">Submit Application</button>
      </div>
    </form>
  <?php endif; ?>
</main>

<!-- Modal for submission response -->
<div id="responseModal" class="modal">
  <div class="modal-content">
    <h2 id="modalTitle">Submission Result</h2>
    <p id="modalMessage"></p>
    <div class="modal-buttons">
      <button id="modalCloseBtn" class="modal-btn modal-btn-primary">OK</button>
    </div>
  </div>
</div>

<?php include 'scripts_Application.php'; ?>

</body>
</html>