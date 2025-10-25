<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
include 'config.php';

// Use logged-in driver if available; fallback to 1 for testing
$driver_id = isset($_SESSION['driver_id']) ? (int)$_SESSION['driver_id'] : 1;

// Default values — this prevents undefined variable warnings
$vehicle_name = 'No vehicle assigned';
$plate_number = 'N/A';
$capacity = 'N/A';
$maintenance_status = 'Unknown';

// Make sure $conn exists and is a mysqli connection
if (!isset($conn) || !($conn instanceof mysqli)) {
    die('Database connection ($conn) is not set. Check config.php');
}

// Query assigned vehicle
$sql_vehicle = "
    SELECT v.model, v.plate_no, v.capacity, v.maintenance_status
    FROM drivers d
    JOIN vehicles v ON d.vehicle_id = v.vehicle_id
    WHERE d.driver_id = ?
";


$stmt = $conn->prepare($sql_vehicle);

if ($stmt) {
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $vehicle_name = $row['model'] ?? $vehicle_name;
        $plate_number = $row['plate_no'] ?? $plate_number;
        $capacity = $row['capacity'] ?? $capacity;
        $maintenance_status = $row['maintenance_status'] ?? $maintenance_status;
    }
    $stmt->close();
} else {
    error_log("Vehicle query prepare failed: " . $conn->error);
}

/* ========================================
   2️⃣ QUERY DISPATCH SCHEDULE
======================================== */
$dispatch_result = null; // initialize to avoid undefined variable

$sql_dispatch = "
    SELECT trip_id, trip_date, trip_time, destination 
    FROM trips 
    WHERE driver_id = ? AND status = 'scheduled'
    ORDER BY trip_date ASC
";

$stmt = $conn->prepare($sql_dispatch);
if ($stmt) {
    $stmt->bind_param("i", $driver_id);
    if ($stmt->execute()) {
        $dispatch_result = $stmt->get_result();
    } else {
        error_log("Dispatch query execute failed: " . $stmt->error);
    }
    $stmt->close();
} else {
    error_log("Dispatch query prepare failed: " . $conn->error);
}

// === TRIP HISTORY QUERY ===
$history_result = null; // initialize to avoid undefined variable warning

$sql_history = "
    SELECT trip_id, destination
    FROM trips
    WHERE driver_id = ? AND status = 'completed'
    ORDER BY trip_date DESC
";

$stmt = $conn->prepare($sql_history);

if ($stmt) {
    $stmt->bind_param("i", $driver_id);
    if ($stmt->execute()) {
        $history_result = $stmt->get_result();
    } else {
        error_log("History query execute failed: " . $stmt->error);
    }
    $stmt->close();
} else {
    error_log("History query prepare failed: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="..." crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>

    <section id="header">
        <div class="logo">
            <a href="dashboard.php">
                <img src="img/logo.png" alt="">
            </a>
        </div>

        <li>
            <a href="logout.php">
                <button class="btn">Logout</button>
            </a>
        </li>
    </section>

    <section id="sidebar">
        <div class="nav-wrapper">
            <a href="dashboard.php">
                <div class="navbar">
                    <i class="fa-solid fa-house"></i>
                    <h6>Dashboard</h6>
                </div>
            </a>

            <a href="fleet&Dispatch.php">
                <div class="navbar active">
                    <i class="fa-solid fa-truck-monster"></i>
                    <h6>Fleet & Dispatch</h6>
                </div>
            </a>

            <a href="transportation.php">
                <div class="navbar">
                    <i class="fa-solid fa-truck-front"></i>
                    <h6>Transportation</h6>
                </div>
            </a>

            <a href="reports.php">
                <div class="navbar">
                    <i class="fa-solid fa-chart-column"></i>
                    <h6>Reports</h6>
                </div>
            </a>

            <a href="profile.php">
                <div class="navbar">
                    <i class="fa-solid fa-user"></i>
                    <h6>Profile</h6>
                </div>
            </a>
        </div>
    </section>

        <!-- ===== FLEET & DISPATCH SECTION ===== -->
        <section id="fleet-dispatch-section">
            <div class="fleet-container">

            <!-- Assigned Vehicle Info -->
            <div class="fleet-card">
            <h3>Assigned Vehicle Information</h3>
            <div class="vehicle-info">
            <p><strong>Vehicle Name:</strong> <?php echo htmlspecialchars($vehicle_name); ?></p>
            <p><strong>Plate Number:</strong> <?php echo htmlspecialchars($plate_number); ?></p>
            <p><strong>Capacity:</strong> <?php echo htmlspecialchars($capacity); ?></p>
            <p><strong>Maintenance Status:</strong> <?php echo htmlspecialchars($maintenance_status); ?></p>
            </div>
            </div>

            <!-- Dispatch Schedule -->
            <div class="fleet-card">
            <h3>Dispatch Schedule</h3>
            <table class="dispatch-table">
                <thead>
                <tr>
                    <th>Trip ID</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Destination</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                        <?php if ($dispatch_result && $dispatch_result->num_rows > 0): ?>
                        <?php while ($row = $dispatch_result->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= htmlspecialchars($row['trip_id']) ?></td>
                            <td><?= date("F j, Y", strtotime($row['trip_date'])) ?></td>
                            <td><?= date("g:i A", strtotime($row['trip_time'])) ?></td>
                            <td><?= htmlspecialchars($row['destination']) ?></td>
                            <td>
                            <button class="btn-ack">Acknowledge</button>
                            <button class="btn-view">View Details</button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">No scheduled trips.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>

            <!-- Trip History -->
            <div class="fleet-card">
            <h3>Trip History</h3>
            <table class="history-table">
                <thead>
                    <?php if ($history_result && $history_result->num_rows > 0): ?>
                        <?php while ($row = $history_result->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= htmlspecialchars($row['trip_id']) ?></td>
                            <td><?= htmlspecialchars($row['destination']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5">No completed trips found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        </section>

</body>
</html>   