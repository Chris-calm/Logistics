<?php
session_start();

// Database Connection
$servername = "localhost";
$db_username = "root";
$password = "";
$dbname = "logistics2";

$conn = new mysqli($servername, $db_username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Include notification functions
require_once 'includes/notifications.php';

// Helper function to get vehicle_id from driver
function getVehicleIdFromDriver($conn, $driver_id) {
    $sql = "SELECT vehicle_id FROM drivers WHERE driver_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc()['vehicle_id'] ?? null;
}

// Redirect back to transportation.php
function redirectBack($message, $type = 'success') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
    header("Location: transportation.php");
    exit();
}

// Handle Add Transportation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_trip'])) {
    $driver_id = $_POST['driver_id'];
    $destination = $_POST['destination'];
    $trip_date = $_POST['trip_date'];
    $trip_time = $_POST['trip_time'];
    $status = $_POST['status'];
    $distance_km = !empty($_POST['distance_km']) ? $_POST['distance_km'] : null;
    $fuel_used = !empty($_POST['fuel_used']) ? $_POST['fuel_used'] : null;
    
    $vehicle_id = getVehicleIdFromDriver($conn, $driver_id);
    
    $sql = "INSERT INTO trips (driver_id, vehicle_id, destination, trip_date, trip_time, status, distance_km, fuel_used) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iissssdd", $driver_id, $vehicle_id, $destination, $trip_date, $trip_time, $status, $distance_km, $fuel_used);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Transportation added successfully!";
        $_SESSION['message_type'] = "success";
        
        // Add notification
        addNotification($conn, 'trip', "added a new trip to {$destination}", 'trip', $conn->insert_id);
    } else {
        $_SESSION['message'] = "Error adding transportation: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    header("Location: transportation.php");
    exit();
}

// Handle Update Transportation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_trip'])) {
    $trip_id = $_POST['trip_id'];
    $driver_id = $_POST['driver_id'];
    $destination = $_POST['destination'];
    $trip_date = $_POST['trip_date'];
    $trip_time = $_POST['trip_time'];
    $status = $_POST['status'];
    $distance_km = !empty($_POST['distance_km']) ? $_POST['distance_km'] : null;
    $fuel_used = !empty($_POST['fuel_used']) ? $_POST['fuel_used'] : null;
    
    $vehicle_id = getVehicleIdFromDriver($conn, $driver_id);
    
    $sql = "UPDATE trips SET driver_id = ?, vehicle_id = ?, destination = ?, 
            trip_date = ?, trip_time = ?, status = ?, distance_km = ?, fuel_used = ? WHERE trip_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iissssddi", $driver_id, $vehicle_id, $destination, $trip_date, $trip_time, $status, $distance_km, $fuel_used, $trip_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Transportation updated successfully!";
        $_SESSION['message_type'] = "success";
        
        // Add notification
        addNotification($conn, 'update', "updated trip to {$destination}", 'trip', $trip_id);
    } else {
        $_SESSION['message'] = "Error updating transportation: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    header("Location: transportation.php");
    exit();
}

// Handle Delete Transportation
if (isset($_GET['delete_trip'])) {
    $trip_id = $_GET['delete_trip'];
    
    // Get trip details before deleting for notification
    $get_trip = "SELECT destination FROM trips WHERE trip_id = ?";
    $stmt_get = $conn->prepare($get_trip);
    $stmt_get->bind_param("i", $trip_id);
    $stmt_get->execute();
    $trip_result = $stmt_get->get_result();
    $trip_data = $trip_result->fetch_assoc();
    
    $sql = "DELETE FROM trips WHERE trip_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $trip_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Transportation deleted successfully!";
        $_SESSION['message_type'] = "success";
        
        // Add notification
        if ($trip_data) {
            addNotification($conn, 'delete', "deleted trip to {$trip_data['destination']}", 'trip', $trip_id);
        }
    } else {
        $_SESSION['message'] = "Error deleting transportation: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    header("Location: transportation.php");
    exit();
}

$conn->close();
header("Location: transportation.php");
exit();
?>
