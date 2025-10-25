<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php");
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

// Real Queries from Admin Files
// Trips Statistics (from Fleet&Dispatch.php)
$tripsQuery = "SELECT 
    COUNT(*) as total_trips,
    SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed_trips,
    SUM(CASE WHEN status='ongoing' THEN 1 ELSE 0 END) as ongoing_trips,
    SUM(CASE WHEN status='scheduled' THEN 1 ELSE 0 END) as scheduled_trips,
    SUM(distance_km) as total_distance,
    SUM(fuel_used) as total_fuel
    FROM trips";
$tripsData = $conn->query($tripsQuery)->fetch_assoc();
$totalTrips = $tripsData['total_trips'] ?? 0;
$completedTrips = $tripsData['completed_trips'] ?? 0;
$ongoingTrips = $tripsData['ongoing_trips'] ?? 0;
$scheduledTrips = $tripsData['scheduled_trips'] ?? 0;
$totalDistance = $tripsData['total_distance'] ?? 0;
$totalFuel = $tripsData['total_fuel'] ?? 0;

// Vehicles Statistics (from vehicles.php)
$vehiclesQuery = "SELECT 
    COUNT(*) as total_vehicles,
    SUM(CASE WHEN maintenance_status='Good' THEN 1 ELSE 0 END) as good_condition,
    SUM(CASE WHEN maintenance_status='Needs Maintenance' THEN 1 ELSE 0 END) as needs_maintenance
    FROM vehicles";
$vehiclesData = $conn->query($vehiclesQuery)->fetch_assoc();
$totalVehicles = $vehiclesData['total_vehicles'] ?? 0;
$goodVehicles = $vehiclesData['good_condition'] ?? 0;
$maintenanceVehicles = $vehiclesData['needs_maintenance'] ?? 0;

// Drivers/Employees Statistics (from drivers.php / employees.php)
$driversQuery = "SELECT COUNT(*) as total_drivers FROM drivers";
$driversData = $conn->query($driversQuery)->fetch_assoc();
$totalDrivers = $driversData['total_drivers'] ?? 0;

// Check if employees table exists
$check_employees = $conn->query("SHOW TABLES LIKE 'employees'");
if ($check_employees && $check_employees->num_rows > 0) {
    $employeesQuery = "SELECT 
        COUNT(*) as total_employees,
        SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) as active_employees
        FROM employees";
    $employeesData = $conn->query($employeesQuery)->fetch_assoc();
    $totalEmployees = $employeesData['total_employees'] ?? 0;
    $activeEmployees = $employeesData['active_employees'] ?? 0;
} else {
    $totalEmployees = 0;
    $activeEmployees = 0;
}

// Reservations Statistics (from transportation.php)
$reservationsQuery = "SELECT 
    COUNT(*) as total_reservations,
    SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending_reservations,
    SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) as approved_reservations,
    SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed_reservations
    FROM reservations";
$reservationsData = $conn->query($reservationsQuery)->fetch_assoc();
$totalReservations = $reservationsData['total_reservations'] ?? 0;
$pendingReservations = $reservationsData['pending_reservations'] ?? 0;
$approvedReservations = $reservationsData['approved_reservations'] ?? 0;
$completedReservations = $reservationsData['completed_reservations'] ?? 0;

// Users Statistics
$usersQuery = "SELECT 
    COUNT(*) as total_users,
    SUM(CASE WHEN role='user' THEN 1 ELSE 0 END) as regular_users,
    SUM(CASE WHEN role='employee' THEN 1 ELSE 0 END) as employee_users
    FROM users";
$usersData = $conn->query($usersQuery)->fetch_assoc();
$totalUsers = $usersData['total_users'] ?? 0;
$regularUsers = $usersData['regular_users'] ?? 0;
$employeeUsers = $usersData['employee_users'] ?? 0;

$profile_pic = !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg';
$page_title = 'Dashboard';

$conn->close();
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<main class="lg:ml-64 pt-16 min-h-screen">
    <div class="p-6">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Dashboard Overview</h1>
            <p class="text-gray-600 mt-2">Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>! Here's what's happening today.</p>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <!-- Total Trips Card -->
            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium mb-1">Total Trips</p>
                        <h3 class="text-3xl font-bold"><?= $totalTrips ?></h3>
                        <p class="text-green-100 text-xs mt-2">
                            <i class="fas fa-check-circle"></i> <?= $completedTrips ?> completed
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-route text-4xl"></i>
                    </div>
                </div>
            </div>

            <!-- Pending Reservations Card -->
            <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-yellow-100 text-sm font-medium mb-1">Pending Reservations</p>
                        <h3 class="text-3xl font-bold"><?= $pendingReservations ?></h3>
                        <p class="text-yellow-100 text-xs mt-2">
                            <i class="fas fa-clock"></i> Awaiting approval
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-check text-4xl"></i>
                    </div>
                </div>
            </div>

            <!-- Active Drivers Card -->
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium mb-1">Total Drivers</p>
                        <h3 class="text-3xl font-bold"><?= $totalDrivers ?></h3>
                        <p class="text-blue-100 text-xs mt-2">
                            <i class="fas fa-user-tie"></i> Available drivers
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-id-card text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Total Vehicles Card -->
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium mb-1">Total Vehicles</p>
                        <h3 class="text-3xl font-bold"><?= $totalVehicles ?></h3>
                        <p class="text-purple-100 text-xs mt-2">
                            <i class="fas fa-truck"></i> Active fleet
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-truck-moving text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Total Users Card -->
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm font-medium mb-1">Total Users</p>
                        <h3 class="text-3xl font-bold"><?= $totalUsers ?></h3>
                        <p class="text-orange-100 text-xs mt-2">
                            <i class="fas fa-users"></i> <?= $regularUsers ?> regular users
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-users text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Total Reservations Card -->
            <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-indigo-100 text-sm font-medium mb-1">Total Reservations</p>
                        <h3 class="text-3xl font-bold"><?= $totalReservations ?></h3>
                        <p class="text-indigo-100 text-xs mt-2">
                            <i class="fas fa-calendar-alt"></i> <?= $approvedReservations ?> approved
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-clipboard-list text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Trip Status Chart -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-route text-primary-600 mr-2"></i>Trip Status Overview
                </h3>
                <canvas id="tripStatusChart" class="max-h-80"></canvas>
            </div>

            <!-- Reservations Status Chart -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-calendar-check text-primary-600 mr-2"></i>Reservations Status
                </h3>
                <canvas id="reservationsChart" class="max-h-80"></canvas>
            </div>
        </div>

        <!-- Vehicle & Driver Stats -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-chart-bar text-primary-600 mr-2"></i>Fleet & Personnel Overview
            </h3>
            <canvas id="fleetChart" class="max-h-96"></canvas>
        </div>
    </div>
</main>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
  // Real data from admin files
  const completedTrips = <?= (int)$completedTrips ?>;
  const ongoingTrips = <?= (int)$ongoingTrips ?>;
  const scheduledTrips = <?= (int)$scheduledTrips ?>;
  
  const pendingReservations = <?= (int)$pendingReservations ?>;
  const approvedReservations = <?= (int)$approvedReservations ?>;
  const completedReservations = <?= (int)$completedReservations ?>;
  
  const totalVehicles = <?= (int)$totalVehicles ?>;
  const goodVehicles = <?= (int)$goodVehicles ?>;
  const maintenanceVehicles = <?= (int)$maintenanceVehicles ?>;
  const totalDrivers = <?= (int)$totalDrivers ?>;
  const totalEmployees = <?= (int)$totalEmployees ?>;

  // Trip Status Pie Chart
  const tripStatusCtx = document.getElementById('tripStatusChart').getContext('2d');
  new Chart(tripStatusCtx, {
    type: 'doughnut',
    data: {
      labels: ['Completed', 'Ongoing', 'Scheduled'],
      datasets: [{
        data: [completedTrips, ongoingTrips, scheduledTrips],
        backgroundColor: ['#10b981', '#3b82f6', '#f59e0b'],
        borderColor: '#fff',
        borderWidth: 2
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom' },
        title: {
          display: true,
          text: `Total Trips: ${completedTrips + ongoingTrips + scheduledTrips}`
        }
      }
    }
  });

  // Reservations Status Pie Chart
  const reservationsCtx = document.getElementById('reservationsChart').getContext('2d');
  new Chart(reservationsCtx, {
    type: 'doughnut',
    data: {
      labels: ['Pending', 'Approved', 'Completed'],
      datasets: [{
        data: [pendingReservations, approvedReservations, completedReservations],
        backgroundColor: ['#f59e0b', '#10b981', '#3b82f6'],
        borderColor: '#fff',
        borderWidth: 2
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom' },
        title: {
          display: true,
          text: `Total Reservations: ${pendingReservations + approvedReservations + completedReservations}`
        }
      }
    }
  });

  // Fleet & Personnel Bar Chart
  const fleetCtx = document.getElementById('fleetChart');
  new Chart(fleetCtx, {
    type: 'bar',
    data: {
      labels: ['Total Vehicles', 'Good Condition', 'Needs Maintenance', 'Total Drivers', 'Total Employees'],
      datasets: [{
        label: 'Count',
        data: [totalVehicles, goodVehicles, maintenanceVehicles, totalDrivers, totalEmployees],
        backgroundColor: ['#8b5cf6', '#10b981', '#ef4444', '#3b82f6', '#f59e0b'],
        borderRadius: 8
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false }
      },
      scales: {
        y: {
          beginAtZero: true,
          title: { display: true, text: 'Count' }
        }
      }
    }
  });
</script>

<?php include 'includes/footer.php'; ?>
