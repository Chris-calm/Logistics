<?php
/**
 * Update Reservations Table
 * Adds driver_id column to reservations table for driver selection
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admin privileges required.");
}

// Database Connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "logistics2";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Updating Reservations Table</h2>";
echo "<style>body{font-family:Arial;padding:20px;} .success{color:green;} .error{color:red;} .info{color:blue;}</style>";

// Check if driver_id column exists
$check_column = $conn->query("SHOW COLUMNS FROM reservations LIKE 'driver_id'");

if ($check_column->num_rows == 0) {
    // Add driver_id column
    $alter_sql = "ALTER TABLE reservations 
                  ADD COLUMN driver_id INT NULL AFTER vehicle_id,
                  ADD KEY idx_driver_id (driver_id)";
    
    if ($conn->query($alter_sql)) {
        echo "<p class='success'>✓ Added driver_id column to reservations table</p>";
    } else {
        echo "<p class='error'>✗ Error: " . $conn->error . "</p>";
    }
} else {
    echo "<p class='info'>→ driver_id column already exists in reservations table</p>";
}

echo "<hr>";
echo "<h3>✅ Update Complete!</h3>";
echo "<p><a href='index.php' style='padding:10px 20px;background:#4F46E5;color:white;text-decoration:none;border-radius:5px;'>Back to Dashboard</a></p>";

$conn->close();
?>
