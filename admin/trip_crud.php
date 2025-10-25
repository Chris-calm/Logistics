<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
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

// Get the action from POST
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        addTrip($conn);
        break;
    case 'edit':
        editTrip($conn);
        break;
    case 'delete':
        deleteTrip($conn);
        break;
    default:
        header("Location: Fleet&Dispatch.php");
        exit();
}

function addTrip($conn) {
    $driver_id = $_POST['driver_id'] ?? null;
    $vehicle_id = $_POST['vehicle_id'] ?? null;
    $destination = $_POST['destination'] ?? '';
    $trip_date = $_POST['trip_date'] ?? null;
    $trip_time = $_POST['trip_time'] ?? null;
    $status = $_POST['status'] ?? 'scheduled';
    $distance_km = !empty($_POST['distance_km']) ? $_POST['distance_km'] : null;
    $fuel_used = !empty($_POST['fuel_used']) ? $_POST['fuel_used'] : null;
    
    $sql = "INSERT INTO trips (driver_id, vehicle_id, destination, trip_date, trip_time, status, distance_km, fuel_used) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iissssdd", $driver_id, $vehicle_id, $destination, $trip_date, $trip_time, $status, $distance_km, $fuel_used);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Trip added successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error adding trip: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    
    $stmt->close();
    $conn->close();
    header("Location: Fleet&Dispatch.php");
    exit();
}

function editTrip($conn) {
    $trip_id = $_POST['trip_id'] ?? null;
    $driver_id = $_POST['driver_id'] ?? null;
    $vehicle_id = $_POST['vehicle_id'] ?? null;
    $destination = $_POST['destination'] ?? '';
    $trip_date = $_POST['trip_date'] ?? null;
    $trip_time = $_POST['trip_time'] ?? null;
    $status = $_POST['status'] ?? 'scheduled';
    $distance_km = !empty($_POST['distance_km']) ? $_POST['distance_km'] : null;
    $fuel_used = !empty($_POST['fuel_used']) ? $_POST['fuel_used'] : null;
    
    $sql = "UPDATE trips 
            SET driver_id = ?, vehicle_id = ?, destination = ?, trip_date = ?, trip_time = ?, 
                status = ?, distance_km = ?, fuel_used = ? 
            WHERE trip_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iissssddi", $driver_id, $vehicle_id, $destination, $trip_date, $trip_time, $status, $distance_km, $fuel_used, $trip_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Trip updated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error updating trip: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    
    $stmt->close();
    $conn->close();
    header("Location: Fleet&Dispatch.php");
    exit();
}

function deleteTrip($conn) {
    $trip_id = $_POST['trip_id'] ?? null;
    
    if (!$trip_id) {
        $_SESSION['message'] = "Invalid trip ID!";
        $_SESSION['message_type'] = "error";
        header("Location: Fleet&Dispatch.php");
        exit();
    }
    
    $sql = "DELETE FROM trips WHERE trip_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $trip_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Trip deleted successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error deleting trip: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    
    $stmt->close();
    $conn->close();
    header("Location: Fleet&Dispatch.php");
    exit();
}
?>
