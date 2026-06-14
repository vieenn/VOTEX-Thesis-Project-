<?php
// Enable full error reporting for debugging (safe on development)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set("log_errors", 1);
ini_set("error_log", __DIR__ . "/php-error.log");

// Start session safely
if (session_status() === PHP_SESSION_NONE) session_start();

// Database connection
include 'database.php';

$error = "";

// Handle POST request
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, username, password FROM admin WHERE BINARY username = ?");
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        die("Database query failed.");
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($id, $db_username, $db_password);
        $stmt->fetch();

        if (password_verify($password, $db_password)) {
            // Set session variables
            $_SESSION['admin_id'] = $id;
            $_SESSION['admin_username'] = $db_username;

            // Redirect to dashboard
            header("Location: /Admin/Dashboard Admin/dashboard_Admin.php");
            exit();
        } else {
            $error = "Invalid password.";
            error_log("Invalid password for admin: " . $username);
        }
    } else {
        $error = "Admin not found.";
        error_log("Admin not found: " . $username);
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="wrapper">
    <h1>Admin Login</h1>

    <?php if ($error): ?>
        <div class="error" style="color: red;"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="input-box">
            <input type="text" name="username" placeholder="Username" required>
        </div>
        <div class="input-box">
            <input type="password" name="password" placeholder="Password" required>
        </div>
        <div class="button-container">
            <button type="submit">Login</button>
        </div>
    </form>

    <div class="login-text" style="margin-top: 15px;">
        Back to <a href="index.php">Student Login</a>
    </div>
</div>

</body>
</html>
