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

// Get statistics
$stats = [];

// Employees
$result = $conn->query("SELECT COUNT(*) as count FROM employees");
$stats['total_employees'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM employees WHERE driver_id IS NOT NULL");
$stats['employees_as_drivers'] = $result->fetch_assoc()['count'];

// Drivers
$result = $conn->query("SELECT COUNT(*) as count FROM drivers");
$stats['total_drivers'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM drivers WHERE employee_id IS NOT NULL");
$stats['drivers_linked'] = $result->fetch_assoc()['count'];

// Trips
$result = $conn->query("SELECT COUNT(*) as count FROM trips");
$stats['total_trips'] = $result->fetch_assoc()['count'];

$result = $conn->query("SELECT COUNT(*) as count FROM trips WHERE employee_id IS NOT NULL");
$stats['trips_with_employees'] = $result->fetch_assoc()['count'];

// Vehicles
$result = $conn->query("SELECT COUNT(*) as count FROM vehicles");
$stats['total_vehicles'] = $result->fetch_assoc()['count'];

// Check if tables are properly linked
$check_employee_id_in_trips = $conn->query("SHOW COLUMNS FROM trips LIKE 'employee_id'");
$check_driver_id_in_employees = $conn->query("SHOW COLUMNS FROM employees LIKE 'driver_id'");
$check_employee_id_in_drivers = $conn->query("SHOW COLUMNS FROM drivers LIKE 'employee_id'");

$is_synced = ($check_employee_id_in_trips->num_rows > 0 && 
              $check_driver_id_in_employees->num_rows > 0 && 
              $check_employee_id_in_drivers->num_rows > 0);

$page_title = 'Database Status';
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<main class="lg:ml-64 pt-16 min-h-screen bg-gray-50">
    <div class="p-6">
        <!-- Page Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900">
                <i class="fas fa-database text-blue-600"></i> Database Integration Status
            </h1>
            <p class="text-gray-600 mt-2">Fleet & Dispatch ↔️ Employees Connection</p>
        </div>

        <!-- Sync Status Card -->
        <div class="mb-6">
            <?php if ($is_synced): ?>
                <div class="bg-green-50 border-l-4 border-green-500 rounded-lg p-6">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-green-500 text-3xl mr-4"></i>
                        <div>
                            <h3 class="text-lg font-bold text-green-900">Database is Synchronized</h3>
                            <p class="text-green-700">All tables are properly connected and ready to use.</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="bg-yellow-50 border-l-4 border-yellow-500 rounded-lg p-6">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-yellow-500 text-3xl mr-4"></i>
                            <div>
                                <h3 class="text-lg font-bold text-yellow-900">Database Needs Synchronization</h3>
                                <p class="text-yellow-700">Run the sync script to connect employees with drivers.</p>
                            </div>
                        </div>
                        <a href="sync_employees_drivers.php" class="px-6 py-3 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 transition-colors font-semibold">
                            <i class="fas fa-sync mr-2"></i>Run Sync Now
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Statistics Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Employees -->
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium mb-1">Total Employees</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $stats['total_employees'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">
                            <?= $stats['employees_as_drivers'] ?> are drivers
                        </p>
                    </div>
                    <div class="bg-blue-100 rounded-full p-4">
                        <i class="fas fa-users text-2xl text-blue-600"></i>
                    </div>
                </div>
            </div>

            <!-- Total Drivers -->
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium mb-1">Total Drivers</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $stats['total_drivers'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">
                            <?= $stats['drivers_linked'] ?> linked to employees
                        </p>
                    </div>
                    <div class="bg-purple-100 rounded-full p-4">
                        <i class="fas fa-user-tie text-2xl text-purple-600"></i>
                    </div>
                </div>
            </div>

            <!-- Total Trips -->
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium mb-1">Total Trips</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $stats['total_trips'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">
                            <?= $stats['trips_with_employees'] ?> use new system
                        </p>
                    </div>
                    <div class="bg-green-100 rounded-full p-4">
                        <i class="fas fa-route text-2xl text-green-600"></i>
                    </div>
                </div>
            </div>

            <!-- Total Vehicles -->
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-orange-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium mb-1">Total Vehicles</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= $stats['total_vehicles'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Available fleet</p>
                    </div>
                    <div class="bg-orange-100 rounded-full p-4">
                        <i class="fas fa-truck text-2xl text-orange-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Connection Diagram -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-6">
                <i class="fas fa-project-diagram text-blue-600 mr-2"></i>Database Relationship Diagram
            </h2>
            
            <div class="flex flex-col items-center space-y-6">
                <!-- Top Row -->
                <div class="flex items-center justify-center space-x-8">
                    <div class="bg-blue-100 border-2 border-blue-500 rounded-lg p-6 text-center w-48">
                        <i class="fas fa-users text-3xl text-blue-600 mb-2"></i>
                        <h3 class="font-bold text-blue-900">Employees</h3>
                        <p class="text-sm text-blue-700"><?= $stats['total_employees'] ?> records</p>
                    </div>
                    
                    <div class="flex items-center">
                        <i class="fas fa-arrows-alt-h text-3xl text-gray-400"></i>
                    </div>
                    
                    <div class="bg-purple-100 border-2 border-purple-500 rounded-lg p-6 text-center w-48">
                        <i class="fas fa-user-tie text-3xl text-purple-600 mb-2"></i>
                        <h3 class="font-bold text-purple-900">Drivers</h3>
                        <p class="text-sm text-purple-700"><?= $stats['total_drivers'] ?> records</p>
                    </div>
                    
                    <div class="flex items-center">
                        <i class="fas fa-arrow-right text-3xl text-gray-400"></i>
                    </div>
                    
                    <div class="bg-orange-100 border-2 border-orange-500 rounded-lg p-6 text-center w-48">
                        <i class="fas fa-truck text-3xl text-orange-600 mb-2"></i>
                        <h3 class="font-bold text-orange-900">Vehicles</h3>
                        <p class="text-sm text-orange-700"><?= $stats['total_vehicles'] ?> records</p>
                    </div>
                </div>
                
                <!-- Arrow Down -->
                <div class="flex items-center">
                    <i class="fas fa-arrow-down text-3xl text-gray-400"></i>
                </div>
                
                <!-- Bottom Row -->
                <div class="bg-green-100 border-2 border-green-500 rounded-lg p-6 text-center w-48">
                    <i class="fas fa-route text-3xl text-green-600 mb-2"></i>
                    <h3 class="font-bold text-green-900">Trips</h3>
                    <p class="text-sm text-green-700"><?= $stats['total_trips'] ?> records</p>
                </div>
            </div>
            
            <div class="mt-8 bg-gray-50 rounded-lg p-4">
                <h4 class="font-semibold text-gray-900 mb-2">How It Works:</h4>
                <ul class="space-y-2 text-sm text-gray-700">
                    <li><i class="fas fa-check text-green-600 mr-2"></i>Employees can be linked to driver records</li>
                    <li><i class="fas fa-check text-green-600 mr-2"></i>Drivers are assigned to vehicles</li>
                    <li><i class="fas fa-check text-green-600 mr-2"></i>Trips reference both employees and drivers</li>
                    <li><i class="fas fa-check text-green-600 mr-2"></i>All systems work together seamlessly</li>
                </ul>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <a href="employees.php" class="bg-white rounded-xl shadow-lg p-6 hover:shadow-xl transition-all transform hover:scale-105">
                <div class="flex items-center">
                    <div class="bg-blue-100 rounded-full p-4 mr-4">
                        <i class="fas fa-users text-2xl text-blue-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">Manage Employees</h3>
                        <p class="text-sm text-gray-600">Add, edit, or view employees</p>
                    </div>
                </div>
            </a>
            
            <a href="Fleet&Dispatch.php" class="bg-white rounded-xl shadow-lg p-6 hover:shadow-xl transition-all transform hover:scale-105">
                <div class="flex items-center">
                    <div class="bg-green-100 rounded-full p-4 mr-4">
                        <i class="fas fa-route text-2xl text-green-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">Fleet & Dispatch</h3>
                        <p class="text-sm text-gray-600">Manage trips and assignments</p>
                    </div>
                </div>
            </a>
            
            <a href="DATABASE_INTEGRATION_GUIDE.md" target="_blank" class="bg-white rounded-xl shadow-lg p-6 hover:shadow-xl transition-all transform hover:scale-105">
                <div class="flex items-center">
                    <div class="bg-purple-100 rounded-full p-4 mr-4">
                        <i class="fas fa-book text-2xl text-purple-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">Documentation</h3>
                        <p class="text-sm text-gray-600">View integration guide</p>
                    </div>
                </div>
            </a>
        </div>
    </div>
</main>

<?php 
$conn->close();
include 'includes/footer.php'; 
?>
