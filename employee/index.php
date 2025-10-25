<?php
session_start();
require_once '../config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Redirect if not an employee
if ($_SESSION['role'] !== 'employee') {
    if ($_SESSION['role'] === 'admin') {
        header("Location: ../admin/index.php");
    } elseif ($_SESSION['role'] === 'user') {
        header("Location: ../user/index.php");
    }
    exit();
}

// Get employee info
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'Employee';
$profile_pic = $_SESSION['profile_pic'] ?? 'default.png';

// Create reservations table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS reservations (
    reservation_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    vehicle_id INT NOT NULL,
    employee_id INT NULL,
    destination VARCHAR(255) NOT NULL,
    pickup_location VARCHAR(255) NOT NULL,
    reservation_date DATE NOT NULL,
    reservation_time TIME NOT NULL,
    passengers INT NOT NULL DEFAULT 1,
    notes TEXT,
    status ENUM('pending', 'approved', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_employee (employee_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$conn->query($create_table);

// Get statistics for reservations assigned to this employee
$stats = [
    'today' => 0,
    'upcoming' => 0,
    'completed' => 0,
    'total' => 0
];

$today = date('Y-m-d');

$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN reservation_date = '$today' AND status IN ('pending', 'approved') THEN 1 ELSE 0 END) as today,
    SUM(CASE WHEN reservation_date > '$today' AND status IN ('pending', 'approved') THEN 1 ELSE 0 END) as upcoming,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
    FROM reservations 
    WHERE employee_id = ?";
$stmt = $conn->prepare($stats_sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats = $row;
    }
    $stmt->close();
}

// Get today's reservations
$today_sql = "SELECT r.*, u.username, v.model, v.type, v.plate_no 
              FROM reservations r
              LEFT JOIN users u ON r.user_id = u.id
              LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
              WHERE r.employee_id = ? AND r.reservation_date = ?
              ORDER BY r.reservation_time ASC";
$stmt = $conn->prepare($today_sql);
if ($stmt) {
    $stmt->bind_param("is", $user_id, $today);
    $stmt->execute();
    $today_reservations = $stmt->get_result();
} else {
    $today_reservations = null;
}

// Get upcoming reservations
$upcoming_sql = "SELECT r.*, u.username, v.model, v.type, v.plate_no 
                 FROM reservations r
                 LEFT JOIN users u ON r.user_id = u.id
                 LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
                 WHERE r.employee_id = ? AND r.reservation_date > ? AND r.status IN ('pending', 'approved')
                 ORDER BY r.reservation_date ASC, r.reservation_time ASC
                 LIMIT 5";
$stmt = $conn->prepare($upcoming_sql);
if ($stmt) {
    $stmt->bind_param("is", $user_id, $today);
    $stmt->execute();
    $upcoming_reservations = $stmt->get_result();
} else {
    $upcoming_reservations = null;
}

$page_title = 'Employee Dashboard';
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<main class="lg:ml-64 pt-16 min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
    <div class="p-6">
        <!-- Welcome Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-4xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                        Welcome back, <?= htmlspecialchars($username) ?>! 👋
                    </h1>
                    <p class="text-gray-600 mt-2 text-lg">Here are your assigned reservations for today</p>
                </div>
                <div class="text-right">
                    <p class="text-sm text-gray-500">Today's Date</p>
                    <p class="text-2xl font-bold text-gray-900"><?= date('M d, Y') ?></p>
                    <p class="text-sm text-gray-500"><?= date('l') ?></p>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Today's Trips -->
            <div class="relative overflow-hidden bg-white rounded-2xl shadow-xl border border-gray-100 transform hover:scale-105 transition-all duration-300">
                <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-orange-400 to-orange-600 rounded-bl-full opacity-10"></div>
                <div class="p-6 relative">
                    <div class="flex items-center justify-between mb-4">
                        <div class="p-3 bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl shadow-lg">
                            <i class="fas fa-calendar-day text-white text-2xl"></i>
                        </div>
                        <span class="text-xs font-semibold text-orange-600 bg-orange-100 px-3 py-1 rounded-full">TODAY</span>
                    </div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= number_format($stats['today']) ?></h3>
                    <p class="text-sm text-gray-600 font-medium">Today's Trips</p>
                </div>
            </div>

            <!-- Upcoming -->
            <div class="relative overflow-hidden bg-white rounded-2xl shadow-xl border border-gray-100 transform hover:scale-105 transition-all duration-300">
                <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-400 to-blue-600 rounded-bl-full opacity-10"></div>
                <div class="p-6 relative">
                    <div class="flex items-center justify-between mb-4">
                        <div class="p-3 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg">
                            <i class="fas fa-clock text-white text-2xl"></i>
                        </div>
                        <span class="text-xs font-semibold text-blue-600 bg-blue-100 px-3 py-1 rounded-full">UPCOMING</span>
                    </div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= number_format($stats['upcoming']) ?></h3>
                    <p class="text-sm text-gray-600 font-medium">Upcoming Trips</p>
                </div>
            </div>

            <!-- Completed -->
            <div class="relative overflow-hidden bg-white rounded-2xl shadow-xl border border-gray-100 transform hover:scale-105 transition-all duration-300">
                <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-green-400 to-green-600 rounded-bl-full opacity-10"></div>
                <div class="p-6 relative">
                    <div class="flex items-center justify-between mb-4">
                        <div class="p-3 bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg">
                            <i class="fas fa-check-circle text-white text-2xl"></i>
                        </div>
                        <span class="text-xs font-semibold text-green-600 bg-green-100 px-3 py-1 rounded-full">DONE</span>
                    </div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= number_format($stats['completed']) ?></h3>
                    <p class="text-sm text-gray-600 font-medium">Completed</p>
                </div>
            </div>

            <!-- Total -->
            <div class="relative overflow-hidden bg-white rounded-2xl shadow-xl border border-gray-100 transform hover:scale-105 transition-all duration-300">
                <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-purple-400 to-purple-600 rounded-bl-full opacity-10"></div>
                <div class="p-6 relative">
                    <div class="flex items-center justify-between mb-4">
                        <div class="p-3 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg">
                            <i class="fas fa-list-check text-white text-2xl"></i>
                        </div>
                        <span class="text-xs font-semibold text-purple-600 bg-purple-100 px-3 py-1 rounded-full">ALL TIME</span>
                    </div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-1"><?= number_format($stats['total']) ?></h3>
                    <p class="text-sm text-gray-600 font-medium">Total Assigned</p>
                </div>
            </div>
        </div>

        <!-- Today's Reservations -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-900">
                    <i class="fas fa-calendar-day text-orange-500 mr-2"></i>Today's Schedule
                </h2>
                <span class="text-sm text-gray-500"><?= date('l, F d, Y') ?></span>
            </div>

            <?php if ($today_reservations && $today_reservations->num_rows > 0): ?>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <?php while ($reservation = $today_reservations->fetch_assoc()): ?>
                        <div class="bg-white rounded-2xl shadow-lg border-l-4 <?= $reservation['status'] === 'completed' ? 'border-green-500' : 'border-orange-500' ?> overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1">
                            <div class="p-6">
                                <!-- Header -->
                                <div class="flex items-start justify-between mb-4">
                                    <div class="flex items-center gap-3">
                                        <div class="p-3 bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl shadow-lg">
                                            <i class="fas fa-truck text-white text-xl"></i>
                                        </div>
                                        <div>
                                            <h3 class="text-lg font-bold text-gray-900">Trip #<?= $reservation['reservation_id'] ?></h3>
                                            <p class="text-sm text-gray-500"><?= date('h:i A', strtotime($reservation['reservation_time'])) ?></p>
                                        </div>
                                    </div>
                                    <?php
                                    $status_config = [
                                        'pending' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-700', 'icon' => 'fa-clock'],
                                        'approved' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-700', 'icon' => 'fa-check'],
                                        'completed' => ['bg' => 'bg-green-100', 'text' => 'text-green-700', 'icon' => 'fa-flag-checkered'],
                                    ];
                                    $config = $status_config[$reservation['status']] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-700', 'icon' => 'fa-question'];
                                    ?>
                                    <span class="px-3 py-1 <?= $config['bg'] ?> <?= $config['text'] ?> rounded-full text-xs font-bold">
                                        <i class="fas <?= $config['icon'] ?> mr-1"></i><?= strtoupper($reservation['status']) ?>
                                    </span>
                                </div>

                                <!-- Route -->
                                <div class="mb-4 p-4 bg-gradient-to-r from-gray-50 to-gray-100 rounded-xl">
                                    <div class="flex items-start gap-3 mb-3">
                                        <div class="mt-1">
                                            <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                                            <div class="w-0.5 h-8 bg-gray-300 ml-1 my-1"></div>
                                            <div class="w-3 h-3 bg-red-500 rounded-full"></div>
                                        </div>
                                        <div class="flex-1">
                                            <div class="mb-3">
                                                <p class="text-xs text-gray-500 font-semibold mb-1">PICKUP</p>
                                                <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($reservation['pickup_location']) ?></p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-gray-500 font-semibold mb-1">DESTINATION</p>
                                                <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($reservation['destination']) ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Details Grid -->
                                <div class="grid grid-cols-2 gap-3 mb-4">
                                    <div class="p-3 bg-blue-50 rounded-lg">
                                        <p class="text-xs text-blue-600 font-semibold mb-1">
                                            <i class="fas fa-user mr-1"></i>PASSENGER
                                        </p>
                                        <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($reservation['username']) ?></p>
                                    </div>
                                    <div class="p-3 bg-purple-50 rounded-lg">
                                        <p class="text-xs text-purple-600 font-semibold mb-1">
                                            <i class="fas fa-users mr-1"></i>PAX
                                        </p>
                                        <p class="text-sm font-bold text-gray-900"><?= $reservation['passengers'] ?> person(s)</p>
                                    </div>
                                </div>

                                <!-- Vehicle Info -->
                                <div class="p-3 bg-gradient-to-r from-indigo-50 to-purple-50 rounded-lg mb-4">
                                    <p class="text-xs text-indigo-600 font-semibold mb-1">
                                        <i class="fas fa-car mr-1"></i>VEHICLE ASSIGNED
                                    </p>
                                    <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($reservation['model'] ?? 'N/A') ?> - <?= htmlspecialchars($reservation['plate_no'] ?? 'N/A') ?></p>
                                </div>

                                <?php if (!empty($reservation['notes'])): ?>
                                    <div class="p-3 bg-yellow-50 rounded-lg border-l-2 border-yellow-400">
                                        <p class="text-xs text-yellow-700 font-semibold mb-1">
                                            <i class="fas fa-sticky-note mr-1"></i>NOTES
                                        </p>
                                        <p class="text-sm text-gray-700"><?= htmlspecialchars($reservation['notes']) ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-2xl shadow-lg p-12 text-center">
                    <div class="inline-block p-6 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full mb-4">
                        <i class="fas fa-calendar-check text-6xl text-gray-400"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">No Trips Today</h3>
                    <p class="text-gray-600">You don't have any reservations assigned for today. Enjoy your day!</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Upcoming Reservations -->
        <?php if ($upcoming_reservations && $upcoming_reservations->num_rows > 0): ?>
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-calendar-alt text-blue-500 mr-2"></i>Upcoming Reservations
                </h2>
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gradient-to-r from-blue-500 to-blue-600 text-white">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold uppercase">Date & Time</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold uppercase">Passenger</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold uppercase">Route</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold uppercase">Vehicle</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php while ($reservation = $upcoming_reservations->fetch_assoc()): ?>
                                    <tr class="hover:bg-blue-50 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-calendar text-blue-500"></i>
                                                <div>
                                                    <p class="font-bold text-gray-900"><?= date('M d, Y', strtotime($reservation['reservation_date'])) ?></p>
                                                    <p class="text-sm text-gray-500"><?= date('h:i A', strtotime($reservation['reservation_time'])) ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-user text-purple-500"></i>
                                                <span class="font-semibold text-gray-900"><?= htmlspecialchars($reservation['username']) ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm">
                                                <p class="text-gray-900"><i class="fas fa-map-marker-alt text-green-500 mr-1"></i><?= htmlspecialchars($reservation['pickup_location']) ?></p>
                                                <p class="text-gray-500 mt-1"><i class="fas fa-location-dot text-red-500 mr-1"></i><?= htmlspecialchars($reservation['destination']) ?></p>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm">
                                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($reservation['model'] ?? 'N/A') ?></p>
                                                <p class="text-gray-500"><?= htmlspecialchars($reservation['plate_no'] ?? 'N/A') ?></p>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php
                                            $config = $status_config[$reservation['status']] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-700', 'icon' => 'fa-question'];
                                            ?>
                                            <span class="px-3 py-1 <?= $config['bg'] ?> <?= $config['text'] ?> rounded-full text-xs font-bold">
                                                <i class="fas <?= $config['icon'] ?> mr-1"></i><?= strtoupper($reservation['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
