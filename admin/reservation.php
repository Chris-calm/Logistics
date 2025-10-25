<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Database Connection
$servername = "localhost";
$db_username = "root";
$password = "";
$dbname = "logistics2";

$conn = new mysqli($servername, $db_username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Check if employees table exists
$check_employees_table = $conn->query("SHOW TABLES LIKE 'employees'");
$has_employees_table = ($check_employees_table && $check_employees_table->num_rows > 0);

// Check if employee_id column exists in trips table
$check_employee_column = $conn->query("SHOW COLUMNS FROM trips LIKE 'employee_id'");
$has_employee_column = ($check_employee_column && $check_employee_column->num_rows > 0);

// Build SQL query with filters - include employees table only if both table and column exist
if ($has_employees_table && $has_employee_column) {
    $sql = "SELECT t.*, 
            COALESCE(e.name, d.name) as driver_name,
            v.plate_no, v.model, v.type as vehicle_type
            FROM trips t
            LEFT JOIN employees e ON t.employee_id = e.employee_id
            LEFT JOIN drivers d ON t.driver_id = d.driver_id
            LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
            WHERE 1=1";
} else {
    // Fallback to old query without employees table
    $sql = "SELECT t.*, d.name as driver_name, v.plate_no, v.model, v.type as vehicle_type
            FROM trips t
            LEFT JOIN drivers d ON t.driver_id = d.driver_id
            LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
            WHERE 1=1";
}

if ($status_filter !== 'all') {
    $sql .= " AND t.status = '" . $conn->real_escape_string($status_filter) . "'";
}

if (!empty($date_from)) {
    $sql .= " AND t.trip_date >= '" . $conn->real_escape_string($date_from) . "'";
}

if (!empty($date_to)) {
    $sql .= " AND t.trip_date <= '" . $conn->real_escape_string($date_to) . "'";
}

if (!empty($search)) {
    $search_term = $conn->real_escape_string($search);
    $sql .= " AND (t.destination LIKE '%$search_term%' OR d.name LIKE '%$search_term%' OR v.plate_no LIKE '%$search_term%')";
}

$sql .= " ORDER BY t.trip_date DESC, t.trip_time DESC";

$result = $conn->query($sql);

// Handle query error
if (!$result) {
    die("Query failed: " . $conn->error);
}

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_trips,
    SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status='ongoing' THEN 1 ELSE 0 END) as ongoing,
    SUM(CASE WHEN status='scheduled' THEN 1 ELSE 0 END) as scheduled,
    SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled,
    SUM(distance_km) as total_distance,
    SUM(fuel_used) as total_fuel
    FROM trips";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Default profile pic
$profile_pic = !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg';

$page_title = 'Fleet & Dispatch - TNVS Logistics';
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<main class="lg:ml-64 pt-16 min-h-screen">
  <div class="p-6">
    <!-- Page Header -->
    <div class="mb-6">
      <h1 class="text-3xl font-bold text-gray-900">
        <i class="fas fa-truck text-blue-600"></i> Fleet & Dispatch - TNVS Logistics
      </h1>
      <p class="text-gray-600 mt-2">View all transportation trips and dispatch records</p>
    </div>
    
    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
      <!-- Total Trips -->
      <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
        <div class="flex justify-between items-center">
          <div>
            <p class="text-purple-100 text-sm font-medium mb-1">Total Trips</p>
            <h3 class="text-4xl font-bold"><?= number_format($stats['total_trips']) ?></h3>
          </div>
          <div class="bg-white bg-opacity-20 rounded-full p-4">
            <i class="fas fa-route text-4xl"></i>
          </div>
        </div>
      </div>
      
      <!-- Completed -->
      <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
        <div class="flex justify-between items-center">
          <div>
            <p class="text-green-100 text-sm font-medium mb-1">Completed</p>
            <h3 class="text-4xl font-bold"><?= number_format($stats['completed']) ?></h3>
          </div>
          <div class="bg-white bg-opacity-20 rounded-full p-4">
            <i class="fas fa-check-circle text-4xl"></i>
          </div>
        </div>
      </div>
      
      <!-- Ongoing -->
      <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
        <div class="flex justify-between items-center">
          <div>
            <p class="text-blue-100 text-sm font-medium mb-1">Ongoing</p>
            <h3 class="text-4xl font-bold"><?= number_format($stats['ongoing']) ?></h3>
          </div>
          <div class="bg-white bg-opacity-20 rounded-full p-4">
            <i class="fas fa-truck-moving text-4xl"></i>
          </div>
        </div>
      </div>
      
      <!-- Total Distance -->
      <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
        <div class="flex justify-between items-center">
          <div>
            <p class="text-orange-100 text-sm font-medium mb-1">Total Distance</p>
            <h3 class="text-4xl font-bold"><?= number_format($stats['total_distance'] ?? 0) ?> <span class="text-2xl">km</span></h3>
          </div>
          <div class="bg-white bg-opacity-20 rounded-full p-4">
            <i class="fas fa-road text-4xl"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Filters and Search -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
      <form method="GET" action="reservation.php" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">
            <i class="fas fa-filter text-blue-600"></i> Status
          </label>
          <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Status</option>
            <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
            <option value="ongoing" <?= $status_filter === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
            <option value="scheduled" <?= $status_filter === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
          </select>
        </div>
        
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">
            <i class="fas fa-calendar text-blue-600"></i> Date From
          </label>
          <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        </div>
        
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">
            <i class="fas fa-calendar text-blue-600"></i> Date To
          </label>
          <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        </div>
        
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">
            <i class="fas fa-search text-blue-600"></i> Search
          </label>
          <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Destination, driver, vehicle..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        </div>
        
        <div class="flex gap-2">
          <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-semibold">
            <i class="fas fa-filter mr-1"></i>Filter
          </button>
          <a href="reservation.php" class="flex-1 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-semibold text-center">
            <i class="fas fa-redo mr-1"></i>Reset
          </a>
        </div>
      </form>
    </div>

    <!-- Transportation Log Table -->
    <div class="bg-white rounded-xl shadow-lg p-6">
      <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-bold text-gray-900">
          <i class="fas fa-list text-blue-600 mr-2"></i>Trip Records (<?= $result ? $result->num_rows : 0 ?>)
        </h3>
        <button onclick="window.print()" class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors font-semibold">
          <i class="fas fa-print mr-2"></i>Print Log
        </button>
      </div>
      
      <?php if ($result && $result->num_rows > 0): ?>
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="bg-gray-100 border-b-2 border-gray-300">
                <th class="px-4 py-3 text-left text-sm font-bold text-gray-700">Trip ID</th>
                <th class="px-4 py-3 text-left text-sm font-bold text-gray-700">Date & Time</th>
                <th class="px-4 py-3 text-left text-sm font-bold text-gray-700">Route</th>
                <th class="px-4 py-3 text-left text-sm font-bold text-gray-700">Driver</th>
                <th class="px-4 py-3 text-left text-sm font-bold text-gray-700">Vehicle</th>
                <th class="px-4 py-3 text-left text-sm font-bold text-gray-700">Distance</th>
                <th class="px-4 py-3 text-left text-sm font-bold text-gray-700">Fuel Used</th>
                <th class="px-4 py-3 text-left text-sm font-bold text-gray-700">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php while($trip = $result->fetch_assoc()): ?>
                <tr class="border-b border-gray-200 hover:bg-gray-50 transition-colors">
                  <td class="px-4 py-3 text-gray-700 font-semibold">#<?= $trip['trip_id'] ?></td>
                  <td class="px-4 py-3 text-gray-600">
                    <div class="font-medium"><?= date('M d, Y', strtotime($trip['trip_date'])) ?></div>
                    <div class="text-xs text-gray-400"><?= date('g:i A', strtotime($trip['trip_time'])) ?></div>
                  </td>
                  <td class="px-4 py-3 text-gray-800 font-medium">
                    <i class="fas fa-route text-blue-600 mr-2"></i>
                    <?= htmlspecialchars($trip['destination']) ?>
                  </td>
                  <td class="px-4 py-3 text-gray-600">
                    <i class="fas fa-user text-purple-600 mr-2"></i>
                    <?= htmlspecialchars($trip['driver_name'] ?? 'N/A') ?>
                  </td>
                  <td class="px-4 py-3 text-gray-600">
                    <div><i class="fas fa-truck text-orange-600 mr-2"></i><?= htmlspecialchars($trip['plate_no'] ?? 'N/A') ?></div>
                    <div class="text-xs text-gray-400"><?= htmlspecialchars($trip['model'] ?? '') ?></div>
                  </td>
                  <td class="px-4 py-3 text-gray-600"><?= $trip['distance_km'] ? number_format($trip['distance_km'], 2) . ' km' : 'N/A' ?></td>
                  <td class="px-4 py-3 text-gray-600"><?= $trip['fuel_used'] ? number_format($trip['fuel_used'], 2) . ' L' : 'N/A' ?></td>
                  <td class="px-4 py-3">
                    <?php
                    $status_classes = [
                      'completed' => 'bg-green-100 text-green-800',
                      'ongoing' => 'bg-blue-100 text-blue-800',
                      'scheduled' => 'bg-yellow-100 text-yellow-800',
                      'cancelled' => 'bg-red-100 text-red-800'
                    ];
                    $status_class = $status_classes[$trip['status']] ?? 'bg-gray-100 text-gray-800';
                    ?>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $status_class ?>">
                      <?= ucfirst($trip['status']) ?>
                    </span>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="text-center py-16">
          <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
          <h3 class="text-xl text-gray-500 font-medium mb-2">No transportation records found</h3>
          <p class="text-gray-400">Try adjusting your filters or search criteria</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>


<?php include 'includes/footer.php'; ?>
