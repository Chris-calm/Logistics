<?php
session_start();


include 'config.php';

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];

// === TRIP LOGS QUERY ===
if ($role === 'admin') {
    // Admin sees all trip logs
    $sql_trip_logs = "
        SELECT log_date, origin, destination, mileage_km, time_out, time_in
        FROM trip_logs
        ORDER BY log_date DESC
    ";
    $trip_logs_result = $conn->query($sql_trip_logs);
} else {
    // Regular user sees only their own
    $sql_trip_logs = "
        SELECT log_date, origin, destination, mileage_km, time_out, time_in
        FROM trip_logs
        WHERE user_id = ?
        ORDER BY log_date DESC
    ";
    $stmt = $conn->prepare($sql_trip_logs);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $trip_logs_result = $stmt->get_result();
    $stmt->close();
}

// === FUEL LOGS QUERY ===
if ($role === 'admin') {
    // Admin sees all fuel logs
    $sql_fuel_logs = "
        SELECT f.log_date, f.trip_id, f.liters, f.cost
        FROM fuel_logs f
        ORDER BY f.log_date DESC
    ";
    $fuel_logs_result = $conn->query($sql_fuel_logs);
} else {
    // Regular user sees only their own fuel logs (linked by trip_logs.user_id)
    $sql_fuel_logs = "
        SELECT f.log_date, f.trip_id, f.liters, f.cost
        FROM fuel_logs f
        INNER JOIN trip_logs t ON f.trip_id = t.trip_id
        WHERE t.user_id = ?
        ORDER BY f.log_date DESC
    ";
    $stmt = $conn->prepare($sql_fuel_logs);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $fuel_logs_result = $stmt->get_result();
    $stmt->close();
}

// === HANDLE FUEL FORM SUBMISSION ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_fuel'])) {
    $trip_id = $_POST['trip_id'];
    $liters = $_POST['liters'];
    $cost = $_POST['cost'];
    $date = date('Y-m-d');

    // Add new fuel record for logged-in user
    $sql_insert_fuel = "
        INSERT INTO fuel_logs (trip_id, liters, cost, log_date)
        VALUES (?, ?, ?, ?)
    ";

    $stmt = $conn->prepare($sql_insert_fuel);
    if ($stmt) {
        $stmt->bind_param("iids", $trip_id, $liters, $cost, $date);
        $stmt->execute();
        $stmt->close();

        header("Location: transportation.php");
        exit();
    } else {
        error_log("Insert fuel log failed: " . $conn->error);
    }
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
                <div class="navbar">
                    <i class="fa-solid fa-truck-monster"></i>
                    <h6>Fleet & Dispatch</h6>
                </div>
            </a>

            <a href="transportation.php">
                <div class="navbar active">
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

    <!-- ===== TRANSPORTATION SECTION ===== -->
    <section id="transportation-section">
    <div class="transportation-container">

        <!-- Trip Monitoring -->
        <div class="transport-card text">
        <h3>Trip Monitoring</h3>
        <div id="trip-map" style="width: 100%; height: 400px; border-radius: 10px;"></div>
        </div>

        <!-- Trip Logs -->
        <div class="transport-card">
        <h3>Trip Logs</h3>
        <table class="trip-log-table">
            <thead>
            <tr>
                <th>Date</th>
                <th>Origin</th>
                <th>Destination</th>
                <th>Mileage (km)</th>
                <th>Time Out</th>
                <th>Time In</th>
            </tr>
            </thead>
            <tbody id="trip-log-body">
            <?php
                        if ($trip_logs_result && $trip_logs_result->num_rows > 0) {
                            while ($row = $trip_logs_result->fetch_assoc()) {
                                echo "<tr>
                                        <td>".date("F j, Y", strtotime($row['log_date']))."</td>
                                        <td>".htmlspecialchars($row['origin'])."</td>
                                        <td>".htmlspecialchars($row['destination'])."</td>
                                        <td>".htmlspecialchars($row['mileage_km'])."</td>
                                        <td>".htmlspecialchars(date("g:i A", strtotime($row['time_out'])))."</td>
                                        <td>".htmlspecialchars(date("g:i A", strtotime($row['time_in'])))."</td>
                                      </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6'>No trip logs found.</td></tr>";
                        }
                        ?>
            </tbody>
        </table>
        </div>

        <!-- Fuel Consumption Tracker -->
        <div class="transport-card">
        <h3>Fuel Consumption Tracker</h3>
        <table class="fuel-log-table">
            <thead>
            <tr>
                <th>Date</th>
                <th>Trip ID</th>
                <th>Liters</th>
                <th>Cost (₱)</th>
            </tr>
            </thead>
            <tbody id="fuel-log-body">
            <?php
                if ($fuel_logs_result && $fuel_logs_result->num_rows > 0) {
                    while ($row = $fuel_logs_result->fetch_assoc()) {
                        echo "<tr>
                                <td>".date("F j, Y", strtotime($row['log_date']))."</td>
                                <td>#".htmlspecialchars($row['trip_id'])."</td>
                                <td>".htmlspecialchars($row['liters'])."</td>
                                <td>₱".htmlspecialchars($row['cost'])."</td>
                            </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No fuel records found.</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <!-- Optional: Form for driver refueling input -->
        <form id="fuel-form" class="fuel-form">
            <label for="trip_id">Trip ID:</label>
            <input type="text" id="trip_id" name="trip_id" required>

            <label for="liters">Liters:</label>
            <input type="number" id="liters" name="liters" required>

            <label for="cost">Cost (₱):</label>
            <input type="number" id="cost" name="cost" required>

            <button type="submit" name="add_fuel" class="btn-submit">Add Record</button>
        </form>
        </div>

        <!-- GPS & Route Optimization -->
        <div class="transport-card">
        <h3>GPS & Route Optimization</h3>
        <p>Suggested optimal routes based on current traffic data and delivery destinations.</p>
        <ul id="optimized-routes">
            <li>Davao → Cagayan de Oro → Iligan City</li>
            <li>Cebu City → Tacloban → Ormoc</li>
        </ul>
        <button class="btn-refresh" onclick="optimizeRoutes()">Refresh Route Suggestions</button>
        </div>

    </div>
    </section>


    <script>
function initMap() {
    const start = { lat: 7.0731, lng: 125.6128 }; // Davao City
    const end = { lat: 8.4822, lng: 124.6472 };   // Cagayan de Oro

    const map = new google.maps.Map(document.getElementById("trip-map"), {
        zoom: 7,
        center: start
    });

    const directionsService = new google.maps.DirectionsService();
    const directionsRenderer = new google.maps.DirectionsRenderer();
    directionsRenderer.setMap(map);

    directionsService.route(
        {
            origin: start,
            destination: end,
            travelMode: google.maps.TravelMode.DRIVING
        },
        (response, status) => {
            if (status === "OK") {
                directionsRenderer.setDirections(response);
            } else {
                console.error("Directions request failed due to " + status);
            }
        }
    );
}

function optimizeRoutes() {
    alert("Route optimization feature coming soon!");
}
</script>

<!-- Google Maps API -->
<script
    src="https://maps.googleapis.com/maps/api/js?key=YOUR_REAL_KEY&callback=initMap"
    async
    defer>
</script>


</body>
</html>   