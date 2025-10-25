<?php
session_start();
include 'config.php';

// Only admin allowed
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $driver_id = $_POST['driver_id'];
    $vehicle_id = $_POST['vehicle_id'];
    $destination = $_POST['destination'];
    $trip_date = $_POST['trip_date'];
    $trip_time = $_POST['trip_time'];

    $sql = "INSERT INTO trips (driver_id, vehicle_id, destination, trip_date, trip_time, status)
            VALUES (?, ?, ?, ?, ?, 'scheduled')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iisss", $driver_id, $vehicle_id, $destination, $trip_date, $trip_time);

    if ($stmt->execute()) {
        // Optionally update vehicle status to "assigned"
        $conn->query("UPDATE vehicles SET status='assigned' WHERE vehicle_id=$vehicle_id");

        echo "<script>alert('Trip assigned successfully!'); window.location.href='admin_dashboard.php';</script>";
    } else {
        echo "<script>alert('Error assigning trip.'); window.location.href='admin_dashboard.php';</script>";
    }

    $stmt->close();
}
$conn->close();
?>
