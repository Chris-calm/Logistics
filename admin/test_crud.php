<?php
// Test CRUD operations
session_start();
include '../config.php';

echo "<h1>CRUD Test Page</h1>";

// Test 1: Check if trips table exists
echo "<h2>1. Testing Database Connection</h2>";
$test_query = "SHOW TABLES LIKE 'trips'";
$result = $conn->query($test_query);
if ($result && $result->num_rows > 0) {
    echo "✅ Trips table exists<br>";
} else {
    echo "❌ Trips table NOT found<br>";
}

// Test 2: Check trips table structure
echo "<h2>2. Testing Trips Table Structure</h2>";
$structure_query = "DESCRIBE trips";
$result = $conn->query($structure_query);
if ($result) {
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td></tr>";
    }
    echo "</table>";
}

// Test 3: Count trips
echo "<h2>3. Testing Trip Count</h2>";
$count_query = "SELECT COUNT(*) as total FROM trips";
$result = $conn->query($count_query);
$count = $result->fetch_assoc()['total'];
echo "Total trips in database: <strong>$count</strong><br>";

// Test 4: Fetch all trips
echo "<h2>4. Testing Fetch All Trips</h2>";
$fetch_query = "SELECT t.*, d.name as driver_name FROM trips t LEFT JOIN drivers d ON t.driver_id = d.driver_id LIMIT 5";
$result = $conn->query($fetch_query);
if ($result && $result->num_rows > 0) {
    echo "<table border='1'><tr><th>ID</th><th>Driver</th><th>Origin</th><th>Destination</th><th>Status</th><th>Date</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['trip_id']}</td>";
        echo "<td>{$row['driver_name']}</td>";
        echo "<td>{$row['origin']}</td>";
        echo "<td>{$row['destination']}</td>";
        echo "<td>{$row['status']}</td>";
        echo "<td>{$row['trip_date']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No trips found<br>";
}

// Test 5: Test INSERT
echo "<h2>5. Testing INSERT Operation</h2>";
if (isset($_POST['test_insert'])) {
    $insert_sql = "INSERT INTO trips (driver_id, origin, destination, trip_date, trip_time, status) 
                   VALUES (1, 'Test Origin', 'Test Destination', CURDATE(), CURTIME(), 'scheduled')";
    if ($conn->query($insert_sql)) {
        echo "✅ INSERT successful! Trip ID: " . $conn->insert_id . "<br>";
    } else {
        echo "❌ INSERT failed: " . $conn->error . "<br>";
    }
}

// Test 6: Test UPDATE
echo "<h2>6. Testing UPDATE Operation</h2>";
if (isset($_POST['test_update']) && isset($_POST['trip_id'])) {
    $trip_id = $_POST['trip_id'];
    $update_sql = "UPDATE trips SET origin = 'Updated Origin' WHERE trip_id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("i", $trip_id);
    if ($stmt->execute()) {
        echo "✅ UPDATE successful!<br>";
    } else {
        echo "❌ UPDATE failed: " . $conn->error . "<br>";
    }
}

// Test 7: Test DELETE
echo "<h2>7. Testing DELETE Operation</h2>";
if (isset($_POST['test_delete']) && isset($_POST['trip_id'])) {
    $trip_id = $_POST['trip_id'];
    $delete_sql = "DELETE FROM trips WHERE trip_id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $trip_id);
    if ($stmt->execute()) {
        echo "✅ DELETE successful!<br>";
    } else {
        echo "❌ DELETE failed: " . $conn->error . "<br>";
    }
}

// Test Forms
echo "<h2>Test Forms</h2>";
echo "<form method='POST'><button type='submit' name='test_insert'>Test INSERT</button></form>";
if ($count > 0) {
    echo "<form method='POST'><input type='number' name='trip_id' placeholder='Trip ID' required><button type='submit' name='test_update'>Test UPDATE</button></form>";
    echo "<form method='POST'><input type='number' name='trip_id' placeholder='Trip ID' required><button type='submit' name='test_delete'>Test DELETE</button></form>";
}

// Test 8: Check drivers
echo "<h2>8. Testing Drivers Table</h2>";
$drivers_query = "SELECT d.*, v.model FROM drivers d LEFT JOIN vehicles v ON d.vehicle_id = v.vehicle_id LIMIT 5";
$result = $conn->query($drivers_query);
if ($result && $result->num_rows > 0) {
    echo "<table border='1'><tr><th>ID</th><th>Name</th><th>Vehicle</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['driver_id']}</td><td>{$row['name']}</td><td>{$row['model']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "No drivers found<br>";
}

$conn->close();
?>
<style>
    body { font-family: Arial, sans-serif; padding: 20px; }
    h1 { color: #333; }
    h2 { color: #666; margin-top: 30px; }
    table { border-collapse: collapse; margin: 10px 0; }
    th { background: #4CAF50; color: white; padding: 10px; }
    td { padding: 8px; }
    form { display: inline-block; margin: 5px; }
    button { padding: 10px 20px; background: #2196F3; color: white; border: none; cursor: pointer; }
    button:hover { background: #0b7dda; }
</style>
