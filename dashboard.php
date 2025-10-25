<?php
session_start();
include 'config.php';

// 🔒 Block unauthorized users (not logged in)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 🔒 Redirect admin users to admin panel
if ($_SESSION['role'] === 'admin') {
    header("Location: admin/index.php");
    exit();
}

// Get logged-in user info
$user_id = $_SESSION['user_id'];
$driver_id = $_SESSION['driver_id'] ?? null;
$role = $_SESSION['role'];
$username = $_SESSION['username'] ?? 'User';
$profile_pic = $_SESSION['profile_pic'] ?? 'default.png';

// === FETCH TOTAL COMPLETED TRIPS ===
if ($role === 'user' && $driver_id) {
    $sql_completed = "SELECT COUNT(*) AS total_completed FROM trips WHERE driver_id = ? AND status = 'completed'";
    $stmt = $conn->prepare($sql_completed);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $total_completed = $stmt->get_result()->fetch_assoc()['total_completed'] ?? 0;
} else {
    // Admin sees all trips
    $sql_completed = "SELECT COUNT(*) AS total_completed FROM trips WHERE status = 'completed'";
    $total_completed = $conn->query($sql_completed)->fetch_assoc()['total_completed'] ?? 0;
}

// === FETCH ONGOING TRIPS ===
if ($role === 'user' && $driver_id) {
    $sql_ongoing = "SELECT COUNT(*) AS total_ongoing FROM trips WHERE driver_id = ? AND status = 'ongoing'";
    $stmt = $conn->prepare($sql_ongoing);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $total_ongoing = $stmt->get_result()->fetch_assoc()['total_ongoing'] ?? 0;
} else {
    $sql_ongoing = "SELECT COUNT(*) AS total_ongoing FROM trips WHERE status = 'ongoing'";
    $total_ongoing = $conn->query($sql_ongoing)->fetch_assoc()['total_ongoing'] ?? 0;
}

// === FETCH VEHICLE ASSIGNED (for driver) ===
$vehicle_info = "No vehicle assigned";
if ($role === 'user' && $driver_id) {
    $sql_vehicle = "
        SELECT v.model, v.type, v.vehicle_id 
        FROM drivers d 
        JOIN vehicles v ON d.vehicle_id = v.vehicle_id 
        WHERE d.driver_id = ?
    ";
    $stmt = $conn->prepare($sql_vehicle);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $vehicle = $stmt->get_result()->fetch_assoc();
    if ($vehicle) {
        $vehicle_info = "Truck #{$vehicle['vehicle_id']} - {$vehicle['model']}";
    }
}

// === FETCH PERFORMANCE RATING ===
$rating = 'N/A';
if ($role === 'user' && $driver_id) {
    $sql_rating = "SELECT rating FROM drivers WHERE driver_id = ?";
    $stmt = $conn->prepare($sql_rating);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $rating = $stmt->get_result()->fetch_assoc()['rating'] ?? 'N/A';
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
            <div class="navbar active">
                <i class="fa-solid fa-house"></i>
                <h6>Dashboard</h6>
            </div>
        </a>

        <a href="fleet&Dispatch.php">
            <div class="navbar">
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

<!-- ===== DASHBOARD SECTION ===== -->
<section id="dashboard-section">
    <div class="dashboard-container">
        <!-- Overview Cards -->
        <div class="overview-grid">
            <div class="card">
                <h4>Total Trips Completed</h4>
                <p><?php echo $total_completed; ?></p>
            </div>
            <div class="card">
                <h4>Ongoing Trips</h4>
                <p><?php echo $total_ongoing; ?></p>
            </div>
            <div class="card">
                <h4>Vehicle Type</h4>
                <p><?php echo $vehicle_info; ?></p>
            </div>
            <div class="card">
                <h4>Performance Rating</h4>
                <p><?php echo $rating; ?> ★</p>
            </div>
        </div>

        <!-- Notifications Section -->
        <div class="notifications">
            <h3>Notifications / Announcements</h3>
            <ul id="announcement-list">
            <?php
            if ($role === 'user' && $driver_id) {
                $ann_sql = "SELECT trip_id, destination, status, trip_date, trip_time
                            FROM trips
                            WHERE driver_id = ?
                            ORDER BY trip_date DESC, trip_time DESC
                            LIMIT 5";
                $stmt = $conn->prepare($ann_sql);
                $stmt->bind_param("i", $driver_id);
                $stmt->execute();
                $ann_result = $stmt->get_result();
            } else {
                $ann_sql = "SELECT t.trip_id, t.destination, t.status, t.trip_date, t.trip_time, d.name AS driver_name
                            FROM trips t
                            LEFT JOIN drivers d ON t.driver_id = d.driver_id
                            ORDER BY t.trip_date DESC, t.trip_time DESC
                            LIMIT 5";
                $ann_result = $conn->query($ann_sql);
            }

            if ($ann_result->num_rows > 0) {
                while ($row = $ann_result->fetch_assoc()) {
                    echo "<li><strong>Trip Request to {$row['destination']} ({$row['trip_date']} at {$row['trip_time']}):</strong><br>";

                    if ($row['status'] == 'scheduled') {
                        echo "<form method='POST' style='display:inline-block;'>
                                <input type='hidden' name='trip_id' value='{$row['trip_id']}'>
                                <input type='hidden' name='action' value='accept'>
                                <button type='submit' class='accept-btn request'>Accept</button>
                              </form>
                              <form method='POST' style='display:inline-block;'>
                                <input type='hidden' name='trip_id' value='{$row['trip_id']}'>
                                <input type='hidden' name='action' value='reject'>
                                <button type='submit' class='reject-btn request'>Reject</button>
                              </form>";
                    } elseif ($row['status'] == 'ongoing') {
                        echo "<form method='POST' style='display:inline-block;'>
                                <input type='hidden' name='trip_id' value='{$row['trip_id']}'>
                                <input type='hidden' name='action' value='complete'>
                                <button type='submit' class='complete-btn request'>Complete</button>
                              </form>";
                    } else {
                        echo "<em>Status: {$row['status']}</em>";
                    }

                    echo "</li>";
                }
            } else {
                echo "<li>No announcements available</li>";
            }

            // Handle form submission
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['trip_id'], $_POST['action'])) {
                $trip_id = $_POST['trip_id'];
                $action = $_POST['action'];
                $status = null;

                switch ($action) {
                    case 'accept': $status = 'ongoing'; break;
                    case 'reject': $status = 'cancelled'; break;
                    case 'complete': $status = 'completed'; break;
                }

                if ($status) {
                    $stmt = $conn->prepare("UPDATE trips SET status = ? WHERE trip_id = ?");
                    $stmt->bind_param("si", $status, $trip_id);
                    $stmt->execute();
                    echo "<meta http-equiv='refresh' content='0'>";
                }
            }
            ?>
            </ul>
        </div>

        <!-- Next Scheduled Trip -->
        <div class="next-trip">
            <h3>Next Scheduled Trip</h3>
            <div class="trip-details" id="next-trip-details">
                <?php
                if ($role === 'user' && $driver_id) {
                    $next_trip_sql = "SELECT destination, trip_date, trip_time 
                                      FROM trips 
                                      WHERE driver_id = ? AND status = 'scheduled' 
                                      ORDER BY trip_date ASC, trip_time ASC LIMIT 1";
                    $stmt = $conn->prepare($next_trip_sql);
                    $stmt->bind_param("i", $driver_id);
                    $stmt->execute();
                    $next_trip = $stmt->get_result()->fetch_assoc();
                } else {
                    $next_trip_sql = "SELECT t.destination, t.trip_date, t.trip_time, d.name AS driver_name
                                      FROM trips t
                                      LEFT JOIN drivers d ON t.driver_id = d.driver_id
                                      WHERE t.status = 'scheduled'
                                      ORDER BY t.trip_date ASC, t.trip_time ASC LIMIT 1";
                    $next_trip = $conn->query($next_trip_sql)->fetch_assoc();
                }

                if ($next_trip) {
                    echo "<p>Destination: {$next_trip['destination']}<br>
                          Date: {$next_trip['trip_date']}<br>
                          Time: {$next_trip['trip_time']}</p>";
                } else {
                    echo "<p>No upcoming trips.</p>";
                }
                ?>
            </div>
        </div>

        <div class="reservation-card">
            <h3>Request a Vehicle</h3>
            <form action="request_vehicle.php" method="POST" class="reservation-form">
                <label for="vehicle_id">Select Vehicle Type:</label>
                <select name="vehicle_id" id="vehicle_id" required>
                <option value="">-- Choose Vehicle --</option>
                <option value="">Van </option>
                <option value="">Truck </option>
                <?php
                // Fetch available vehicles (you can adjust to show only available)
                $sql = "SELECT vehicle_id, model, type FROM vehicles WHERE maintenance_status = 'Good'";
                $result = $conn->query($sql);
                while ($row = $result->fetch_assoc()) {
                    echo '<option value="' . htmlspecialchars($row['vehicle_id']) . '">' . htmlspecialchars($row['model']) . ' (' . htmlspecialchars($row['type']) . ')</option>';
                }
                ?>
                </select>
                <button type="submit" class="btn">Submit Request</button>
            </form>
            </div>

        <!-- Chart Section -->
        <div class="chart-section">
            <h3>Performance Overview</h3>
            <div class="chart-controls">
                <label for="chartViewSelector">View:</label>
                <select id="chartViewSelector">
                    <option value="yearly">Yearly Performance</option>
                    <option value="monthly">Monthly Performance</option>
                </select>
            </div>
            <canvas id="performanceChart" width="400" height="200"></canvas>
        </div>

    </div>
</section>

<<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('performanceChart').getContext('2d');

// Yearly Data (monthly totals)
const yearlyData = {
    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    datasets: [{
        label: 'Trips Completed (Monthly)',
        data: [50, 19, 10, 5, 7, 20, 9, 13, 17, 23, 18, 15],
        backgroundColor: 'rgba(2, 66, 151, 0.7)',
        borderColor: '#fff',
        borderWidth: 1
    }]
};

// Monthly Data (weekly breakdown)
const monthlyData = {
    labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
    datasets: [{
        label: 'Trips Completed (Weekly)',
        data: [10, 7, 10, 22],
        backgroundColor: 'rgba(2, 66, 151, 0.7)',
        borderColor: '#fff',
        borderWidth: 1
    }]
};

// Initialize Chart
const performanceChart = new Chart(ctx, {
    type: 'bar',
    data: yearlyData, // start with yearly
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true }
        },
        plugins: {
            title: {
                display: true,
                text: 'Yearly Performance'
            }
        }
    }
});

// Handle dropdown change
document.getElementById('chartViewSelector').addEventListener('change', function() {
    const view = this.value;

    if (view === 'yearly') {
        performanceChart.data = yearlyData;
        performanceChart.options.plugins.title.text = 'Yearly Performance';
    } else {
        performanceChart.data = monthlyData;
        performanceChart.options.plugins.title.text = 'Monthly Performance (Weekly Trips)';
    }

    performanceChart.update();
});
</script>
