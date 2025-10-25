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

// Query on Boxes
$incomeQuery = "SELECT SUM(amount) AS total_income FROM income_table";
$expenseQuery = "SELECT SUM(amount) AS total_expense FROM expense_table";
$reportQuery = "SELECT COUNT(*) AS total_reports FROM reports_table";
$trafficQuery = "SELECT SUM(visits) AS total_traffic FROM traffic_table";
$completedTripsQuery = "SELECT COUNT(*) AS total_completed_trips FROM trips WHERE status='completed'";
$vehiclesQuery = "SELECT COUNT(*) AS total_vehicles FROM vehicles";

$income = $conn->query($incomeQuery)->fetch_assoc()['total_income'] ?? 0;
$expenses = $conn->query($expenseQuery)->fetch_assoc()['total_expense'] ?? 0;
$reports = $conn->query($reportQuery)->fetch_assoc()['total_reports'] ?? 0;
$traffic = $conn->query($trafficQuery)->fetch_assoc()['total_traffic'] ?? 0;
$completedTrips = $conn->query($completedTripsQuery)->fetch_assoc()['total_completed_trips'] ?? 0;
$totalVehicles = $conn->query($vehiclesQuery)->fetch_assoc()['total_vehicles'] ?? 0;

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
            <!-- Income Card -->
            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium mb-1">Total Income</p>
                        <h3 class="text-3xl font-bold">$<?= number_format($income, 2) ?></h3>
                        <p class="text-green-100 text-xs mt-2">
                            <i class="fas fa-arrow-up"></i> +12.5% from last month
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-dollar-sign text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Expenses Card -->
            <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-sm font-medium mb-1">Total Expenses</p>
                        <h3 class="text-3xl font-bold">$<?= number_format($expenses, 2) ?></h3>
                        <p class="text-red-100 text-xs mt-2">
                            <i class="fas fa-arrow-down"></i> -5.2% from last month
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-receipt text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Completed Trips Card -->
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium mb-1">Completed Trips</p>
                        <h3 class="text-3xl font-bold"><?= $completedTrips ?></h3>
                        <p class="text-blue-100 text-xs mt-2">
                            <i class="fas fa-check-circle"></i> Successfully finished
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-route text-3xl"></i>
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

            <!-- Reports Card -->
            <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm font-medium mb-1">Total Reports</p>
                        <h3 class="text-3xl font-bold"><?= $reports ?></h3>
                        <p class="text-orange-100 text-xs mt-2">
                            <i class="fas fa-file-alt"></i> Generated reports
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-chart-bar text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Traffic Card -->
            <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-indigo-100 text-sm font-medium mb-1">Total Traffic</p>
                        <h3 class="text-3xl font-bold"><?= number_format($traffic) ?></h3>
                        <p class="text-indigo-100 text-xs mt-2">
                            <i class="fas fa-eye"></i> Page visits
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-chart-line text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Pie Chart -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Financial Overview</h3>
                <canvas id="myPieChart" class="max-h-80"></canvas>
            </div>

            <!-- Line Chart -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">User Growth Trend</h3>
                <canvas id="lineChart" class="max-h-80"></canvas>
            </div>
        </div>

        <!-- Bar Chart -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Order Approval Status</h3>
            <canvas id="recentOrdersBarChart" class="max-h-96"></canvas>
        </div>
    </div>
</main>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
  // PHP values into JavaScript
  const income   = <?= (int)$income ?>;
  const expenses = <?= (int)$expenses ?>;
  const reports  = <?= (int)$reports ?>;
  const traffic  = <?= (int)$traffic ?>;

  // Pie Chart
  const pieCtx = document.getElementById('myPieChart').getContext('2d');
  new Chart(pieCtx, {
    type: 'pie',
    data: {
      labels: ['Expenses', 'Reports', 'Income', 'Traffic'],
      datasets: [{
        data: [expenses, reports, income, traffic],
        backgroundColor: ['#ef4444', '#f59e0b', '#10b981', '#3b82f6'],
        borderColor: '#fff',
        borderWidth: 2
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom' }
      }
    }
  });

  // Line Chart
  const lineCtx = document.getElementById('lineChart');
  new Chart(lineCtx, {
    type: 'line',
    data: {
      labels: ['January', 'February', 'March', 'April', 'May', 'June'],
      datasets: [
        {
          label: 'Admin Quantity',
          data: [10, 12, 11, 15, 14, 16],
          borderColor: '#3b82f6',
          backgroundColor: 'rgba(59, 130, 246, 0.1)',
          tension: 0.4
        },
        {
          label: 'Employee Quantity',
          data: [50, 55, 60, 58, 65, 70],
          borderColor: '#10b981',
          backgroundColor: 'rgba(16, 185, 129, 0.1)',
          tension: 0.4
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom' }
      },
      scales: {
        y: {
          beginAtZero: true,
          title: { display: true, text: 'Quantity of Users' }
        }
      }
    }
  });

  // Bar Chart
  const ordersCtx = document.getElementById('recentOrdersBarChart');
  new Chart(ordersCtx, {
    type: 'bar',
    data: {
      labels: ['Pending Approval', 'Awaiting Review', 'On Hold', 'Recently Approved'],
      datasets: [{
        label: 'Number of Orders',
        data: [25, 10, 5, 15],
        backgroundColor: ['#f59e0b', '#3b82f6', '#ef4444', '#10b981'],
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
          title: { display: true, text: 'Number of Orders' }
        }
      }
    }
  });
</script>

<?php include 'includes/footer.php'; ?>
