<?php
session_start();
require_once '../config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Redirect if not a regular user
if ($_SESSION['role'] !== 'user') {
    if ($_SESSION['role'] === 'admin') {
        header("Location: ../admin/index.php");
    } elseif ($_SESSION['role'] === 'employee') {
        header("Location: ../employee/index.php");
    }
    exit();
}

// Get user info
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';
$profile_pic = $_SESSION['profile_pic'] ?? 'default.png';

// Create reservations table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS reservations (
    reservation_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    vehicle_id INT NOT NULL,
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
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$conn->query($create_table);

// Get user statistics
$stats = [
    'pending' => 0,
    'approved' => 0,
    'completed' => 0,
    'total' => 0
];

$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
    FROM reservations 
    WHERE user_id = ?";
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

// Get recent reservations
$recent_sql = "SELECT r.*, v.model, v.type, v.plate_no 
               FROM reservations r
               LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
               WHERE r.user_id = ?
               ORDER BY r.created_at DESC
               LIMIT 5";
$stmt = $conn->prepare($recent_sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $recent_reservations = $stmt->get_result();
} else {
    $recent_reservations = null;
}

$page_title = 'Dashboard';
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
                <i class="fas fa-home text-primary-600"></i> Dashboard
            </h1>
            <p class="text-gray-600 mt-2">Welcome back, <?= htmlspecialchars($username) ?>! Here's your reservation overview.</p>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Reservations -->
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-blue-100 text-sm font-medium mb-1">Total Reservations</p>
                        <h3 class="text-4xl font-bold"><?= number_format($stats['total']) ?></h3>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-calendar-check text-4xl"></i>
                    </div>
                </div>
            </div>

            <!-- Pending -->
            <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-yellow-100 text-sm font-medium mb-1">Pending</p>
                        <h3 class="text-4xl font-bold"><?= number_format($stats['pending']) ?></h3>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-clock text-4xl"></i>
                    </div>
                </div>
            </div>

            <!-- Approved -->
            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-green-100 text-sm font-medium mb-1">Approved</p>
                        <h3 class="text-4xl font-bold"><?= number_format($stats['approved']) ?></h3>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-check-circle text-4xl"></i>
                    </div>
                </div>
            </div>

            <!-- Completed -->
            <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-purple-100 text-sm font-medium mb-1">Completed</p>
                        <h3 class="text-4xl font-bold"><?= number_format($stats['completed']) ?></h3>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-flag-checkered text-4xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <i class="fas fa-bolt text-yellow-500"></i> Quick Actions
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <a href="reserve.php" class="flex items-center p-4 bg-gradient-to-r from-primary-500 to-primary-600 text-white rounded-lg hover:from-primary-600 hover:to-primary-700 transition-all shadow-lg hover:shadow-xl transform hover:scale-105">
                    <i class="fas fa-calendar-plus text-3xl mr-4"></i>
                    <div>
                        <h3 class="font-bold text-lg">New Reservation</h3>
                        <p class="text-sm text-primary-100">Reserve transportation now</p>
                    </div>
                </a>
                <a href="my-reservations.php" class="flex items-center p-4 bg-gradient-to-r from-green-500 to-green-600 text-white rounded-lg hover:from-green-600 hover:to-green-700 transition-all shadow-lg hover:shadow-xl transform hover:scale-105">
                    <i class="fas fa-list-check text-3xl mr-4"></i>
                    <div>
                        <h3 class="font-bold text-lg">My Reservations</h3>
                        <p class="text-sm text-green-100">View all your bookings</p>
                    </div>
                </a>
            </div>
        </div>

        <!-- Recent Reservations -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-900">
                    <i class="fas fa-history text-primary-600"></i> Recent Reservations
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Destination</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($recent_reservations && $recent_reservations->num_rows > 0): ?>
                            <?php while ($reservation = $recent_reservations->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#<?= $reservation['reservation_id'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?= htmlspecialchars($reservation['model'] ?? 'N/A') ?> (<?= htmlspecialchars($reservation['type'] ?? 'N/A') ?>)
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($reservation['destination']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('M d, Y', strtotime($reservation['reservation_date'])) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $status_classes = [
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'approved' => 'bg-green-100 text-green-800',
                                            'completed' => 'bg-blue-100 text-blue-800',
                                            'cancelled' => 'bg-red-100 text-red-800'
                                        ];
                                        $class = $status_classes[$reservation['status']] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $class ?>">
                                            <?= ucfirst($reservation['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-gray-500 text-lg">No reservations yet</p>
                                    <a href="reserve.php" class="mt-4 inline-block px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                                        <i class="fas fa-plus mr-2"></i>Make Your First Reservation
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
