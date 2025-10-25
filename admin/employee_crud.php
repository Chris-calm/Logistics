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
        addEmployee($conn);
        break;
    case 'edit':
        editEmployee($conn);
        break;
    case 'delete':
        deleteEmployee($conn);
        break;
    default:
        header("Location: employees.php");
        exit();
}

function addEmployee($conn) {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $position = $_POST['position'] ?? '';
    $department = $_POST['department'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $address = $_POST['address'] ?? '';
    
    $sql = "INSERT INTO employees (name, email, phone, position, department, status, address) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssss", $name, $email, $phone, $position, $department, $status, $address);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Employee added successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error adding employee: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    
    $stmt->close();
    $conn->close();
    header("Location: employees.php");
    exit();
}

function editEmployee($conn) {
    $employee_id = $_POST['employee_id'] ?? null;
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $position = $_POST['position'] ?? '';
    $department = $_POST['department'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $address = $_POST['address'] ?? '';
    
    $sql = "UPDATE employees 
            SET name = ?, email = ?, phone = ?, position = ?, department = ?, status = ?, address = ? 
            WHERE employee_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssi", $name, $email, $phone, $position, $department, $status, $address, $employee_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Employee updated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error updating employee: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    
    $stmt->close();
    $conn->close();
    header("Location: employees.php");
    exit();
}

function deleteEmployee($conn) {
    $employee_id = $_POST['employee_id'] ?? null;
    
    if (!$employee_id) {
        $_SESSION['message'] = "Invalid employee ID!";
        $_SESSION['message_type'] = "error";
        header("Location: employees.php");
        exit();
    }
    
    $sql = "DELETE FROM employees WHERE employee_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $employee_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Employee deleted successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error deleting employee: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    
    $stmt->close();
    $conn->close();
    header("Location: employees.php");
    exit();
}
?>
