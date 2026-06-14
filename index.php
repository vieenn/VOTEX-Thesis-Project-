<!DOCTYPE html>
<html lang="en">
<head>   
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="google.js" defer type="module"></script>
  <link rel="stylesheet" href="login_register.css">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <title>LOGIN</title>
</head>
<body>

<?php
require_once 'vendor/autoload.php';
session_start();

$client = new Google_Client();
$clientID = getenv('GOOGLE_CLIENT_ID');
$clientSecret = getenv('GOOGLE_CLIENT_SECRET');
$client->setRedirectUri('https://votex.click/index.php'); 
$client->addScope('email');
$client->addScope('profile');

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    $client->setAccessToken($token);

    $oauth = new Google_Service_Oauth2($client);
    $userInfo = $oauth->userinfo->get();

include 'database.php';

    $email = $userInfo->email;

    $stmt = $conn->prepare("SELECT * FROM student WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['username'] = $email;
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'admin') {
    header('Location: /Admin/Dashboard%20Admin/dashboard_Admin.php');
} else {
    header('Location: /Student/Dashboard Student/dashboard_Student.php');
}
        exit();
    } else {
        echo "<script>alert('Access Denied: This Google account is not registered.'); window.location.href='register.php';</script>";
        exit();
    }
}
$googleLoginUrl = $client->createAuthUrl();
?>

<div class="card" role="main">
  <!-- LEFT: form -->
  <div class="panel form">
    <div class="form-box">
      <h2>LOGIN</h2>
      <p class="lead">Welcome back! Sign in to continue to VOTEX.</p>

      <a class="btn-google" href="<?php echo htmlspecialchars($googleLoginUrl); ?>">
        <img src="https://developers.google.com/identity/images/g-logo.png" alt="G">
        Sign in with Google
      </a>

    </div>
  </div>
 
  
  <!-- RIGHT: brand panel -->
  <div class="panel brand right">
    <div class="text-center">
      <div class="brand-title">VOTEX</div>
      <div class="brand-text" style="margin-top:12px;">
        New here? Create your VOTEX account to participate in secure student elections.
      </div>
      <div style="margin-top:45px;">
        <a class="btn-primary" href="register.php" id="ctaRegister">Register</a>
      </div>
    </div>
  </div>
</div>

 <div class="admin-text-link">
    <a href="adminLogin.php"><i class='bx bx-lock'></i> Admin Login</a>
</div>


<script>
document.getElementById("ctaRegister").addEventListener("click", function (e) {
  e.preventDefault();
  const card = document.querySelector(".card");
  card.classList.add("slide-right");
  setTimeout(() => {
    window.location.href = this.getAttribute("href");
  }, 600); // match the animation duration
});
</script>

</body>
</html>
