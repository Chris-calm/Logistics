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
        addIncident($conn);
        break;
    case 'edit':
        editIncident($conn);
        break;
    case 'delete':
        deleteIncident($conn);
        break;
    default:
        header("Location: safety.php");
        exit();
}

function addIncident($conn) {
    $incident_date = $_POST['incident_date'] ?? '';
    $incident_type = $_POST['incident_type'] ?? '';
    $location = $_POST['location'] ?? '';
    $description = $_POST['description'] ?? '';
    $severity = $_POST['severity'] ?? 'low';
    $status = $_POST['status'] ?? 'pending';
    
    $sql = "INSERT INTO safety_records (incident_date, incident_type, location, description, severity, status) 
            VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssss", $incident_date, $incident_type, $location, $description, $severity, $status);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Safety incident reported successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error reporting incident: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    
    $stmt->close();
    $conn->close();
    header("Location: safety.php");
    exit();
}

function editIncident($conn) {
    $incident_id = $_POST['incident_id'] ?? null;
    $incident_date = $_POST['incident_date'] ?? '';
    $incident_type = $_POST['incident_type'] ?? '';
    $location = $_POST['location'] ?? '';
    $description = $_POST['description'] ?? '';
    $severity = $_POST['severity'] ?? 'low';
    $status = $_POST['status'] ?? 'pending';
    
    $sql = "UPDATE safety_records 
            SET incident_date = ?, incident_type = ?, location = ?, description = ?, severity = ?, status = ? 
            WHERE incident_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssi", $incident_date, $incident_type, $location, $description, $severity, $status, $incident_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Safety incident updated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error updating incident: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    
    $stmt->close();
    $conn->close();
    header("Location: safety.php");
    exit();
}

function deleteIncident($conn) {
    $incident_id = $_POST['incident_id'] ?? null;
    
    if (!$incident_id) {
        $_SESSION['message'] = "Invalid incident ID!";
        $_SESSION['message_type'] = "error";
        header("Location: safety.php");
        exit();
    }
    
    $sql = "DELETE FROM safety_records WHERE incident_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $incident_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Safety incident deleted successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error deleting incident: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    
    $stmt->close();
    $conn->close();
    header("Location: safety.php");
    exit();
}
?>
