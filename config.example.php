<?php
// Database configuration example
// Copy this file to config.php and update with your actual credentials

$servername = "localhost";
$username = "root";
$password = "";  // Your database password
$dbname = "logistics2";  // Your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");
?>
