<?php
// register.php
require_once 'vendor/autoload.php';
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'database.php';

$client = new Google_Client();
$clientID = getenv('GOOGLE_CLIENT_ID');
$clientSecret = getenv('GOOGLE_CLIENT_SECRET');
$client->setRedirectUri('https://votex.click/register.php');
$client->addScope('email');
$client->addScope('profile');

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    $client->setAccessToken($token);
    $oauth = new Google_Service_Oauth2($client);
    $userInfo = $oauth->userinfo->get();
    $email = $conn->real_escape_string($userInfo->email);
    $name = $conn->real_escape_string($userInfo->name);
    $role = 'student';
    if (!str_ends_with($email, '@pcu.edu.ph')) {
        echo "<script>alert('Only PCU Students are allowed to register.'); window.location.href='register.php';</script>";
        exit();
    }
    $check = $conn->query("SELECT * FROM student WHERE email = '$email'");
    if ($check->num_rows == 0) {
        $stmt = $conn->prepare("INSERT INTO student (email, name, role, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("sss", $email, $name, $role);
        $stmt->execute();
    } else {
        echo "<script>alert('Account already registered. Please login.'); window.location.href='index.php';</script>";
        exit();
    }
    $_SESSION['username'] = $email;
    header("Location: index.php");
    exit();
}

$googleRegisterUrl = $client->createAuthUrl();

function refreshFaceEncodings() {
    try {
        $apiUrl = 'http://localhost:5000/refresh-encodings';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Optional: Log the response for debugging
        error_log("Face encodings refresh: HTTP $httpCode - $response");
        
    } catch (Exception $e) {
        error_log("Error refreshing face encodings: " . $e->getMessage());
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firstname = $conn->real_escape_string($_POST['firstName']);
    $lastname = $conn->real_escape_string($_POST['lastName']);
    $email = $conn->real_escape_string($_POST['email']);
    $year_level = $conn->real_escape_string($_POST['year_level']);
    $department_ID = $conn->real_escape_string($_POST['department_ID']);
    $role = 'student';

    if (!str_ends_with($email, '@pcu.edu.ph')) {
        echo "<script>alert('Only PCU emails allowed.');</script>";
    } else {
        $check = $conn->query("SELECT * FROM student WHERE email = '$email'");
        if ($check->num_rows > 0) {
            echo "<script>alert('This email is already registered.');</script>";
        } else {
            $face_image = '';
            
            // Check if face image data exists in session
            if (isset($_SESSION['face_image_data']) && $_SESSION['face_email'] === $email) {
                // Save the face image to file only when registering
                $face_image = saveFaceImage($_SESSION['face_image_data'], $email);
            }

            $stmt = $conn->prepare("INSERT INTO student (firstName, lastName, email, year_level, department_ID, role, face_image, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssssss", $firstname, $lastname, $email, $year_level, $department_ID, $role, $face_image);

            if ($stmt->execute()) {
                // Clear session after successful registration
                if (isset($_SESSION['face_image_data'])) {
                    unset($_SESSION['face_image_data']);
                    unset($_SESSION['face_email']);
                }
                
                // Refresh Python API face encodings
                refreshFaceEncodings();
                
                echo "<script>alert('Registration successful! You may now log in with Google.'); window.location.href='index.php';</script>";
            } else {
                echo "<script>alert('Registration failed. Please try again.');</script>";
            }
        }
    }
}

/**
 * Save face image to file only during registration
 */
function saveFaceImage($imageData, $email) {
    // Create directory if it doesn't exist
    $faceDir = 'face_images/';
    if (!is_dir($faceDir)) {
        mkdir($faceDir, 0777, true);
    }
    
    // Convert base64 to image file
    if (strpos($imageData, 'data:image') === 0) {
        $imageData = str_replace('data:image/png;base64,', '', $imageData);
        $imageData = str_replace(' ', '+', $imageData);
        $imageData = base64_decode($imageData);
    }
    
    $filename = str_replace('@pcu.edu.ph', '', $email);
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) . '_' . time() . '.jpg';
    $filePath = $faceDir . $filename;
    
    // Save the image file
    if (file_put_contents($filePath, $imageData)) {
        return $filename;
    }
    
    return '';
}

$sql = "SELECT * FROM department";
$result = $conn->query($sql);
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>VOTEX — Register</title>
  <link rel="stylesheet" href="login_register.css">
  <style>
    .face-modal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.8);
      z-index: 1000;
      justify-content: center;
      align-items: center;
    }

    .face-modal-content {
      background: white;
      padding: 30px;
      border-radius: 15px;
      text-align: center;
      max-width: 500px;
      width: 90%;
    }

    #video {
      width: 100%;
      max-width: 400px;
      border-radius: 10px;
      margin: 15px 0;
    }

    .capture-buttons {
      display: flex;
      gap: 10px;
      justify-content: center;
      margin-top: 15px;
    }

    .capture-btn {
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
    }

    .capture-primary {
      background: #3f51b5;
      color: white;
    }

    .capture-secondary {
      background: #6c757d;
      color: white;
    }

    .face-preview {
      display: none;
      max-width: 200px;
      border-radius: 10px;
      margin: 15px auto;
    }

    .face-status {
      margin: 10px 0;
      padding: 10px;
      border-radius: 5px;
      display: none;
    }

    .status-success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }

    .status-error {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }

    #faceCaptureIndicator {
      margin-top: 5px;
      font-size: 12px;
      color: #666;
    }

    /* Terms and Conditions Modal Styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1001;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      overflow: auto;
      background-color: rgba(0,0,0,0.7);
    }

    .modal-content {
      background-color: #fefefe;
      margin: 5% auto;
      padding: 20px;
      border-radius: 10px;
      width: 80%;
      max-width: 700px;
      max-height: 80vh;
      overflow-y: auto;
      position: relative;
    }

    .close {
      color: #aaa;
      float: right;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
      position: absolute;
      right: 15px;
      top: 10px;
    }

    .close:hover,
    .close:focus {
      color: black;
      text-decoration: none;
    }

    .terms-content {
      max-height: 50vh;
      overflow-y: auto;
      padding: 10px;
      margin: 15px 0;
      border: 1px solid #ddd;
      border-radius: 5px;
      background-color: #f9f9f9;
    }

    #agreeBtn {
      background: #3f51b5;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
      display: block;
      margin: 20px auto 0;
    }

    #agreeBtn:hover {
      background: #2c387e;
    }

    /* Terms checkbox styling */
    .terms-container {
      display: flex;
      align-items: center;
      margin: 15px 0;
      gap: 8px;
    }

    .terms-label {
      cursor: pointer;
      margin: 0;
      user-select: none;
    }

    .terms-label:hover {
      color: #3f51b5;
    }

    #termsLink {
      color: #3f51b5;
      text-decoration: underline;
    }

    #termsLink:hover {
      color: #2c387e;
    }
  </style>
</head>
<body>

<div class="page-transition" id="pageTransition">
  <div class="transition-logo"></div>
</div>

<!-- Face Capture Modal -->
<div class="face-modal" id="faceModal">
  <div class="face-modal-content">
    <h3>Face Enrollment</h3>
    <p>Position your face in the center and click Capture</p>
    
    <video id="video" autoplay playsinline></video>
    <canvas id="canvas" style="display:none;"></canvas>
    <img id="facePreview" class="face-preview" alt="Captured Face Preview">
    
    <div id="faceStatus" class="face-status"></div>
    
    <div class="capture-buttons">
      <button class="capture-btn capture-primary" id="captureBtn">Capture</button>
      <button class="capture-btn capture-secondary" id="retakeBtn" style="display:none;">Retake</button>
      <button class="capture-btn capture-primary" id="enrollBtn" style="display:none;">Save Face</button>
      <button class="capture-btn capture-secondary" id="closeModalBtn">Close</button>
    </div>
  </div>
</div>

<!-- Terms and Conditions Modal -->
<div id="termsModal" class="modal">
  <div class="modal-content">
    <span class="close">&times;</span>
    <h2>Terms and Conditions</h2>
    <div class="terms-content">
      <h3>VOTEX Terms and Conditions of Use</h3>
      <p><strong>Last Updated: October 30, 2025</strong></p><br>
      
      <p>Welcome to VOTEX, the official online voting platform of the Student Electoral Commission. By registering for and using the VOTEX service, you agree to be bound by the following terms and conditions. Please read them carefully.</p><br>
      
      <h4>1. Eligibility and Account Registration</h4>
      <p><strong>Eligibility:</strong> This service is exclusively for currently enrolled students of PCU. You must use your official @pcu.edu.ph email address to register.</p>
      <p><strong>Accurate Information:</strong> You agree to provide accurate, current, and complete information during the registration process, including your real first name, last name, year level, and department.</p>
      <p><strong>Single Account:</strong> Each student is permitted only one (1) VOTEX account. Creating multiple accounts is strictly prohibited.</p>
      <p><strong>Account Security:</strong> You are responsible for maintaining the confidentiality of your login credentials and for all activities that occur under your account.</p><br>
      
      <h4>2. Facial Recognition Data ("Face Capture")</h4>
      <p><strong>Purpose:</strong> The facial capture feature is used for identity verification to ensure the integrity and security of the electoral process, preventing fraudulent votes and duplicate registrations.</p>
      <p><strong>Consent:</strong> By proceeding with the facial capture, you explicitly consent to the collection, processing, and storage of your biometric data for the sole purpose of verifying your identity during the login and voting process.</p>
      <p><strong>Privacy:</strong> Your facial data will be handled in accordance with our Privacy Policy. It will be stored securely and will not be shared with third parties or used for any purpose other than electoral verification on this platform.</p>
      <p><strong>Requirement:</strong> A successful facial capture is mandatory to complete your registration and be eligible to vote.</p><br>
      
      <h4>3. Code of Conduct</h4>
      <p>You agree not to use the VOTEX platform to:</p>
      <ul>
        <li>Impersonate any person or entity or misrepresent your affiliation with anyone else.</li>
        <li>Engage in any activity that disrupts, interferes with, or tampers with the voting process, including hacking, using bots, or any other fraudulent activity.</li>
        <li>Attempt to vote more than once in a single election.</li>
        <li>Coerce, intimidate, or attempt to influence the vote of another student.</li>
      </ul><br>
      
      <h4>4. Electoral Integrity</h4>
      <p><strong>Finality of Vote:</strong> Once a vote is submitted, it is final and cannot be changed, retracted, or reviewed by the user.</p>
      <p><strong>Anonymity:</strong> Your vote is anonymous. The system is designed to separate your identity from your ballot to ensure a secret and fair election.</p>
      <p><strong>Commission Authority:</strong> The Student Electoral Commission reserves the right to investigate any suspicious activity and, if necessary, disqualify votes or accounts found to be in violation of these terms.</p><br>
      
      <h4>5. Termination</h4>
      <p>The Student Electoral Commission reserves the right to suspend or terminate your account and your voting privileges at any time, without notice, for conduct that it believes violates these Terms and Conditions or is otherwise harmful to the electoral process.</p><br>
      
      <h4>6. Disclaimer and Limitation of Liability</h4>
      <p>The VOTEX platform is provided on an "as-is" and "as-available" basis. While we strive to ensure the platform is available and secure, we do not guarantee uninterrupted or error-free service. The Student Electoral Commission shall not be liable for any inability to vote due to technical issues, whether from the user's side or the platform's side.</p><br>
      
      <h4>7. Amendments</h4>
      <p>The Student Electoral Commission may modify these Terms and Conditions at any time. The most current version will be posted on the platform. Your continued use of VOTEX after any changes constitutes your acceptance of the new terms.</p><br>
      
      <h4>8. Governing Body</h4>
      <p>All electoral processes and disputes are governed and final decisions are made by the Student Electoral Commission.</p><br>
      
      <p>By checking the box "I agree to the Terms and Conditions," you acknowledge that you have read, understood, and agree to be bound by all the provisions outlined above.</p>
    </div>
    <button id="agreeBtn">I Agree</button>
  </div>
</div>

<div class="card" role="main">
  <!-- LEFT: brand panel (blue) -->
  <div class="panel brand left">
    <div class="text-center">
      <div class="brand-title">Welcome Back!</div>
      <div class="brand-text" style="margin-top:12px;">
        Already a VOTEX member? Sign in to continue your voting journey.
      </div>
      <div style="margin-top:45px;">
        <a class="btn-primary" href="index.php" id="ctaLogin">Login</a>
      </div>
    </div>
  </div>

  <!-- RIGHT: form panel (white) -->
  <div class="panel form">
    <div class="form-box">
      <h2>REGISTER</h2>

      <form method="post" action="" id="registerForm">
        <div class="input-row">
          <input type="text" name="firstName" id="firstname" placeholder="First name" required>
          <i class='bx bxs-user'></i>
        </div>

        <div class="input-row">
          <input type="text" name="lastName" id="lastname" placeholder="Last name" required>
          <i class='bx bxs-user'></i>
        </div>

        <div class="input-row">
          <input type="email" name="email" id="email" placeholder="Email (@pcu.edu.ph)" required>
          <i class='bx bxs-envelope'></i>
        </div>

        <div class="input-row">
          <select name="year_level" required>
            <option value="" disabled selected>Select Year Level</option>
            <option value="1st Year">1st Year</option>
            <option value="2nd Year">2nd Year</option>
            <option value="3rd Year">3rd Year</option>
            <option value="4th Year">4th Year</option>
          </select>
          <i class='bx bxs-id-card'></i>
        </div>

        <div class="input-row">
          <select name="department_ID" required>
            <option value="" disabled selected hidden>Select Department</option>
            <?php while($row = $result->fetch_assoc()): ?>
              <option value="<?php echo $row['department_ID']; ?>">
                <?php echo htmlspecialchars($row['departmentName']); ?>
              </option>
            <?php endwhile; ?>
          </select>
          <i class='bx bxs-building'></i>
        </div>

        <div style="margin:10px 0;">
          <button type="button" class="btn-secondary" id="faceCaptureBtn">Face Capture</button>
          <div id="faceCaptureIndicator">No face captured yet</div>
        </div>
        
        <div class="terms-container">
          <input type="checkbox" id="termsCheckbox" />
          <label for="termsCheckbox" class="terms-label">
            I agree to the <a href="#" id="termsLink">Terms and Conditions</a>
          </label>
        </div>
        
        <button type="submit" class="btn-primary">Register</button>

      </form>
    </div>
  </div>
</div>

<script>
// Face Capture Functionality
const faceModal = document.getElementById('faceModal');
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const captureBtn = document.getElementById('captureBtn');
const retakeBtn = document.getElementById('retakeBtn');
const enrollBtn = document.getElementById('enrollBtn');
const closeModalBtn = document.getElementById('closeModalBtn');
const facePreview = document.getElementById('facePreview');
const faceStatus = document.getElementById('faceStatus');

let stream = null;
let capturedImageData = null;

// Open modal when face capture button is clicked
document.getElementById('faceCaptureBtn').addEventListener('click', function() {
    const email = document.getElementById('email').value;
    const termsChecked = document.getElementById('termsCheckbox').checked;
    
    if (!email) {
        alert('Please fill up your information.');
        return;
    }
    
    if (!email.endsWith('@pcu.edu.ph')) {
        alert('Please enter a valid PCU email address.');
        return;
    }
    
    if (!termsChecked) {
        alert('Please agree to the Terms and Conditions first.');
        return;
    }
    
    openCamera();
    faceModal.style.display = 'flex';
});

// Close modal
closeModalBtn.addEventListener('click', function() {
    closeCamera();
    faceModal.style.display = 'none';
    resetCapture();
});

// Open camera
async function openCamera() {
    try {
        stream = await navigator.mediaDevices.getUserMedia({ 
            video: { 
                width: 640, 
                height: 480,
                facingMode: 'user'
            } 
        });
        video.srcObject = stream;
        video.style.transform = 'scaleX(-1)';
        
        // Show video and hide preview when opening camera
        video.style.display = 'block';
        facePreview.style.display = 'none';
        resetCapture();
    } catch (err) {
        console.error('Error accessing camera:', err);
        showStatus('Error accessing camera. Please make sure you have given camera permissions.', 'error');
    }
}

// Close camera
function closeCamera() {
    if (stream) {
        stream.getTracks().forEach(track => track.stop());
        stream = null;
    }
}

// Capture photo
captureBtn.addEventListener('click', function() {
    const context = canvas.getContext('2d');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    context.translate(canvas.width, 0);
context.scale(-1, 1);
context.drawImage(video, 0, 0, canvas.width, canvas.height);
    
    // Convert canvas to base64 data URL
    capturedImageData = canvas.toDataURL('image/png');
    facePreview.src = capturedImageData;
    
    // Hide video and show preview
    video.style.display = 'none';
    facePreview.style.display = 'block';
    
    // Update buttons
    captureBtn.style.display = 'none';
    retakeBtn.style.display = 'inline-block';
    enrollBtn.style.display = 'inline-block';
    
    closeCamera();
});

// Retake photo
retakeBtn.addEventListener('click', function() {
    resetCapture();
    openCamera();
});

// Reset capture state
function resetCapture() {
    capturedImageData = null;
    facePreview.style.display = 'none';
    video.style.display = 'block';
    captureBtn.style.display = 'inline-block';
    retakeBtn.style.display = 'none';
    enrollBtn.style.display = 'none';
    faceStatus.style.display = 'none';
}

// Store face image data in session
enrollBtn.addEventListener('click', function() {
    const email = document.getElementById('email').value;
    
    if (!capturedImageData || !email) {
        showStatus('No image captured or email missing.', 'error');
        return;
    }
    
    showStatus('Processing face capture...', 'success');
    
    // Create FormData and append the base64 image data
    const formData = new FormData();
    formData.append('email', email);
    formData.append('face_image_data', capturedImageData);
    formData.append('action', 'capture'); // Add action parameter
    
    // Send to face_capture.php for face detection and session storage
    fetch('face_capture.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        console.log('Face capture response:', data);
        if (data.success) {
            showStatus('Face captured successfully! You can now register.', 'success');
            document.getElementById('faceCaptureIndicator').textContent = 'Face captured successfully! Ready to register.';
            document.getElementById('faceCaptureIndicator').style.color = 'green';
            
            // Store in sessionStorage as backup
            sessionStorage.setItem('face_captured', 'true');
            sessionStorage.setItem('face_email', email);
            
            // Close modal after 2 seconds
            setTimeout(() => {
                faceModal.style.display = 'none';
                resetCapture();
            }, 2000);
        } else {
            showStatus('Error: ' + (data.message || 'Face detection failed'), 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showStatus('Error processing face capture: ' + error.message, 'error');
    });
});

// Show status message
function showStatus(message, type) {
    faceStatus.textContent = message;
    faceStatus.className = 'face-status status-' + type;
    faceStatus.style.display = 'block';
}

// Close modal when clicking outside
window.addEventListener('click', function(event) {
    if (event.target === faceModal) {
        closeCamera();
        faceModal.style.display = 'none';
        resetCapture();
    }
});

// Handle form submission - ensure face was captured
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const faceIndicator = document.getElementById('faceCaptureIndicator');
    const hasFaceCaptured = faceIndicator.textContent.includes('successfully');
    const termsChecked = document.getElementById('termsCheckbox').checked;
    
    if (!hasFaceCaptured) {
        e.preventDefault();
        alert('Please complete face capture before registering.');
        return false;
    }
    
    if (!termsChecked) {
        e.preventDefault();
        alert('You must agree to the Terms and Conditions to register.');
        return false;
    }
});

// Terms and Conditions Modal functionality
const modal = document.getElementById('termsModal');
const termsLink = document.getElementById('termsLink');
const termsCheckbox = document.getElementById('termsCheckbox');
const closeBtn = document.querySelector('.close');
const agreeBtn = document.getElementById('agreeBtn');
const termsLabel = document.querySelector('.terms-label');

// Make the entire label clickable to open terms modal
termsLabel.addEventListener('click', (e) => {
    // Only open modal if the click wasn't on the link itself
    if (e.target.tagName !== 'A') {
        e.preventDefault();
        modal.style.display = 'block';
    }
});

// Open modal when terms link is clicked
termsLink.addEventListener('click', (e) => {
    e.preventDefault();
    modal.style.display = 'block';
});

// Close modal when X is clicked
closeBtn.addEventListener('click', () => {
    modal.style.display = 'none';
});

// Agree to terms and close modal
agreeBtn.addEventListener('click', () => {
    termsCheckbox.checked = true;
    modal.style.display = 'none';
});

// Close modal when clicking outside
window.addEventListener('click', (e) => {
    if (e.target === modal) {
        modal.style.display = 'none';
    }
});
</script>

</body>
</html>