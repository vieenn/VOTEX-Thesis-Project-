<?php
// Database connection
$servername = "localhost";
$username = "u114675879_votex";
$password = "Votexthesis123";
$dbname = "u114675879_votex_system";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>