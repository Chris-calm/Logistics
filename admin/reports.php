<?php
session_start();

// Default fallback if session is empty
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown User';
$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'Unknown Role';
$profile_pic = !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg';

// Database Connection
$servername = "localhost";
$db_username = "root";
$password = "";
$dbname = "logistics2";

$conn = new mysqli($servername, $db_username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get date range from filters
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');

// Create tables if they don't exist
$conn->query("CREATE TABLE IF NOT EXISTS income_table (
    id INT AUTO_INCREMENT PRIMARY KEY,
    amount DECIMAL(10,2),
    date DATE,
    description TEXT
)");

$conn->query("CREATE TABLE IF NOT EXISTS expense_table (
    id INT AUTO_INCREMENT PRIMARY KEY,
    amount DECIMAL(10,2),
    date DATE,
    description TEXT
)");

// Fetch trip statistics
$trips_sql = "SELECT 
    COUNT(*) as total_trips,
    SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed_trips,
    SUM(distance_km) as total_distance,
    SUM(fuel_used) as total_fuel
    FROM trips 
    WHERE trip_date BETWEEN '$date_from' AND '$date_to'";
$trips_result = $conn->query($trips_sql);
$trips_stats = $trips_result ? $trips_result->fetch_assoc() : [
    'total_trips' => 0,
    'completed_trips' => 0,
    'total_distance' => 0,
    'total_fuel' => 0
];

// Fetch financial data
$income_sql = "SELECT SUM(amount) as total FROM income_table WHERE date BETWEEN '$date_from' AND '$date_to'";
$expense_sql = "SELECT SUM(amount) as total FROM expense_table WHERE date BETWEEN '$date_from' AND '$date_to'";
$income_result = $conn->query($income_sql);
$expense_result = $conn->query($expense_sql);
$total_income = $income_result ? ($income_result->fetch_assoc()['total'] ?? 0) : 0;
$total_expense = $expense_result ? ($expense_result->fetch_assoc()['total'] ?? 0) : 0;
$net_profit = $total_income - $total_expense;

// Fetch vehicle utilization
$vehicles_sql = "SELECT COUNT(*) as total FROM vehicles WHERE status='active'";
$vehicles_result = $conn->query($vehicles_sql);
$total_vehicles = $vehicles_result ? ($vehicles_result->fetch_assoc()['total'] ?? 0) : 0;

$page_title = 'Reports & Analytics';
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<main class="lg:ml-64 pt-16 min-h-screen">
    <div class="p-6">
        <!-- Page Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Reports & Analytics</h1>
            <p class="text-gray-600 mt-2">Comprehensive insights and performance metrics</p>
        </div>

        <!-- Date Filter -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
            <form method="GET" action="reports.php" class="flex flex-wrap items-end gap-4">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar text-gray-400"></i> Date From
                    </label>
                    <input type="date" name="date_from" value="<?= $date_from ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar text-gray-400"></i> Date To
                    </label>
                    <input type="date" name="date_to" value="<?= $date_to ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                <button type="submit" class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-filter mr-2"></i>Apply Filter
                </button>
                <button type="button" onclick="window.print()" class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                    <i class="fas fa-print mr-2"></i>Print Report
                </button>
            </form>
        </div>

        <!-- Financial Overview -->
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Financial Overview</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Total Income -->
                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm font-medium mb-1">Total Income</p>
                            <h3 class="text-3xl font-bold">$<?= number_format($total_income, 2) ?></h3>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-dollar-sign text-3xl"></i>
                        </div>
                    </div>
                </div>

                <!-- Total Expenses -->
                <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-red-100 text-sm font-medium mb-1">Total Expenses</p>
                            <h3 class="text-3xl font-bold">$<?= number_format($total_expense, 2) ?></h3>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-receipt text-3xl"></i>
                        </div>
                    </div>
                </div>

                <!-- Net Profit -->
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-blue-100 text-sm font-medium mb-1">Net Profit</p>
                            <h3 class="text-3xl font-bold">$<?= number_format($net_profit, 2) ?></h3>
                        </div>
                        <div class="bg-white bg-opacity-20 rounded-full p-4">
                            <i class="fas fa-chart-line text-3xl"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Operations Overview -->
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Operations Overview</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Total Trips -->
                <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium mb-1">Total Trips</p>
                            <h3 class="text-3xl font-bold text-gray-900"><?= number_format($trips_stats['total_trips']) ?></h3>
                        </div>
                        <i class="fas fa-route text-4xl text-purple-500"></i>
                    </div>
                </div>

                <!-- Completed Trips -->
                <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium mb-1">Completed</p>
                            <h3 class="text-3xl font-bold text-gray-900"><?= number_format($trips_stats['completed_trips']) ?></h3>
                        </div>
                        <i class="fas fa-check-circle text-4xl text-green-500"></i>
                    </div>
                </div>

                <!-- Total Distance -->
                <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-orange-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium mb-1">Total Distance</p>
                            <h3 class="text-3xl font-bold text-gray-900"><?= number_format($trips_stats['total_distance'] ?? 0) ?> km</h3>
                        </div>
                        <i class="fas fa-road text-4xl text-orange-500"></i>
                    </div>
                </div>

                <!-- Fuel Consumption -->
                <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-red-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-600 text-sm font-medium mb-1">Fuel Used</p>
                            <h3 class="text-3xl font-bold text-gray-900"><?= number_format($trips_stats['total_fuel'] ?? 0, 2) ?> L</h3>
                        </div>
                        <i class="fas fa-gas-pump text-4xl text-red-500"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Financial Chart -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-chart-pie text-primary-600 mr-2"></i>Financial Breakdown
                </h3>
                <canvas id="financialChart" class="max-h-80"></canvas>
            </div>

            <!-- Trip Status Chart -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-chart-bar text-primary-600 mr-2"></i>Trip Status Distribution
                </h3>
                <canvas id="tripStatusChart" class="max-h-80"></canvas>
            </div>
        </div>

        <!-- Monthly Trend -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-chart-line text-primary-600 mr-2"></i>Monthly Performance Trend
            </h3>
            <canvas id="monthlyTrendChart" class="max-h-96"></canvas>
        </div>
    </div>
</main>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Financial Chart
    const financialCtx = document.getElementById('financialChart').getContext('2d');
    new Chart(financialCtx, {
        type: 'doughnut',
        data: {
            labels: ['Income', 'Expenses', 'Profit'],
            datasets: [{
                data: [<?= $total_income ?>, <?= $total_expense ?>, <?= $net_profit ?>],
                backgroundColor: ['#10b981', '#ef4444', '#3b82f6'],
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

    // Trip Status Chart
    const tripStatusCtx = document.getElementById('tripStatusChart').getContext('2d');
    new Chart(tripStatusCtx, {
        type: 'bar',
        data: {
            labels: ['Total Trips', 'Completed', 'Ongoing', 'Scheduled'],
            datasets: [{
                label: 'Number of Trips',
                data: [<?= $trips_stats['total_trips'] ?>, <?= $trips_stats['completed_trips'] ?>, 0, 0],
                backgroundColor: ['#8b5cf6', '#10b981', '#3b82f6', '#f59e0b'],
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
                    title: { display: true, text: 'Number of Trips' }
                }
            }
        }
    });

    // Monthly Trend Chart
    const monthlyTrendCtx = document.getElementById('monthlyTrendChart').getContext('2d');
    new Chart(monthlyTrendCtx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            datasets: [
                {
                    label: 'Income',
                    data: [12000, 15000, 13000, 17000, 16000, 19000, 18000, 20000, 22000, 21000, 23000, 25000],
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Expenses',
                    data: [8000, 9000, 8500, 10000, 9500, 11000, 10500, 12000, 11500, 13000, 12500, 14000],
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Profit',
                    data: [4000, 6000, 4500, 7000, 6500, 8000, 7500, 8000, 10500, 8000, 10500, 11000],
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true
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
                    title: { display: true, text: 'Amount ($)' }
                }
            }
        }
    });
</script>

<?php 
$conn->close();
include 'includes/footer.php'; 
?>
