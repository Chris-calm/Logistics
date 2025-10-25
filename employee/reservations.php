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

// Get all reservations assigned to this employee
$filter = $_GET['filter'] ?? 'all';
$where_clause = "WHERE r.employee_id = $user_id";
if ($filter !== 'all') {
    $where_clause .= " AND r.status = '" . $conn->real_escape_string($filter) . "'";
}

$reservations_sql = "SELECT r.*, u.username, v.model, v.type, v.plate_no 
                     FROM reservations r
                     LEFT JOIN users u ON r.user_id = u.id
                     LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
                     $where_clause
                     ORDER BY r.reservation_date DESC, r.reservation_time DESC";
$reservations = $conn->query($reservations_sql);

$page_title = 'My Reservations';
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<main class="lg:ml-64 pt-16 min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
    <div class="p-6">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-4xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent mb-2">
                <i class="fas fa-list-check"></i> My Assigned Reservations
            </h1>
            <p class="text-gray-600 text-lg">View all reservations assigned to you</p>
        </div>

        <!-- Filter Tabs -->
        <div class="bg-white rounded-2xl shadow-lg mb-6 overflow-hidden">
            <div class="flex overflow-x-auto">
                <a href="?filter=all" class="<?= $filter === 'all' ? 'bg-gradient-to-r from-blue-500 to-blue-600 text-white' : 'text-gray-600 hover:bg-gray-50' ?> px-6 py-4 font-semibold text-sm transition-all whitespace-nowrap flex items-center gap-2">
                    <i class="fas fa-list"></i> All Reservations
                </a>
                <a href="?filter=pending" class="<?= $filter === 'pending' ? 'bg-gradient-to-r from-yellow-500 to-yellow-600 text-white' : 'text-gray-600 hover:bg-gray-50' ?> px-6 py-4 font-semibold text-sm transition-all whitespace-nowrap flex items-center gap-2">
                    <i class="fas fa-clock"></i> Pending
                </a>
                <a href="?filter=approved" class="<?= $filter === 'approved' ? 'bg-gradient-to-r from-green-500 to-green-600 text-white' : 'text-gray-600 hover:bg-gray-50' ?> px-6 py-4 font-semibold text-sm transition-all whitespace-nowrap flex items-center gap-2">
                    <i class="fas fa-check-circle"></i> Approved
                </a>
                <a href="?filter=completed" class="<?= $filter === 'completed' ? 'bg-gradient-to-r from-purple-500 to-purple-600 text-white' : 'text-gray-600 hover:bg-gray-50' ?> px-6 py-4 font-semibold text-sm transition-all whitespace-nowrap flex items-center gap-2">
                    <i class="fas fa-flag-checkered"></i> Completed
                </a>
                <a href="?filter=cancelled" class="<?= $filter === 'cancelled' ? 'bg-gradient-to-r from-red-500 to-red-600 text-white' : 'text-gray-600 hover:bg-gray-50' ?> px-6 py-4 font-semibold text-sm transition-all whitespace-nowrap flex items-center gap-2">
                    <i class="fas fa-times-circle"></i> Cancelled
                </a>
            </div>
        </div>

        <!-- Reservations Grid -->
        <?php if ($reservations && $reservations->num_rows > 0): ?>
            <div class="grid grid-cols-1 gap-6">
                <?php while ($reservation = $reservations->fetch_assoc()): ?>
                    <div class="bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1">
                        <div class="p-6">
                            <div class="flex flex-col lg:flex-row gap-6">
                                <!-- Left Side - Main Info -->
                                <div class="flex-1">
                                    <!-- Header -->
                                    <div class="flex items-center justify-between mb-4">
                                        <div class="flex items-center gap-3">
                                            <div class="p-3 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg">
                                                <i class="fas fa-route text-white text-xl"></i>
                                            </div>
                                            <div>
                                                <h3 class="text-xl font-bold text-gray-900">Reservation #<?= $reservation['reservation_id'] ?></h3>
                                                <p class="text-sm text-gray-500">
                                                    <i class="fas fa-calendar mr-1"></i><?= date('F d, Y', strtotime($reservation['reservation_date'])) ?>
                                                    <i class="fas fa-clock ml-3 mr-1"></i><?= date('h:i A', strtotime($reservation['reservation_time'])) ?>
                                                </p>
                                            </div>
                                        </div>
                                        <?php
                                        $status_config = [
                                            'pending' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-700', 'border' => 'border-yellow-500'],
                                            'approved' => ['bg' => 'bg-green-100', 'text' => 'text-green-700', 'border' => 'border-green-500'],
                                            'completed' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-700', 'border' => 'border-purple-500'],
                                            'cancelled' => ['bg' => 'bg-red-100', 'text' => 'text-red-700', 'border' => 'border-red-500']
                                        ];
                                        $config = $status_config[$reservation['status']] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-700', 'border' => 'border-gray-500'];
                                        ?>
                                        <span class="px-4 py-2 <?= $config['bg'] ?> <?= $config['text'] ?> border-2 <?= $config['border'] ?> rounded-full text-sm font-bold">
                                            <?= strtoupper($reservation['status']) ?>
                                        </span>
                                    </div>

                                    <!-- Route -->
                                    <div class="mb-4 p-5 bg-gradient-to-r from-blue-50 to-purple-50 rounded-xl border-2 border-blue-100">
                                        <div class="flex items-start gap-4">
                                            <div class="flex flex-col items-center mt-1">
                                                <div class="w-4 h-4 bg-green-500 rounded-full shadow-lg"></div>
                                                <div class="w-1 h-16 bg-gradient-to-b from-green-500 to-red-500 my-2"></div>
                                                <div class="w-4 h-4 bg-red-500 rounded-full shadow-lg"></div>
                                            </div>
                                            <div class="flex-1">
                                                <div class="mb-4">
                                                    <p class="text-xs text-green-700 font-bold mb-1 flex items-center gap-1">
                                                        <i class="fas fa-map-marker-alt"></i> PICKUP LOCATION
                                                    </p>
                                                    <p class="text-base font-bold text-gray-900"><?= htmlspecialchars($reservation['pickup_location']) ?></p>
                                                </div>
                                                <div>
                                                    <p class="text-xs text-red-700 font-bold mb-1 flex items-center gap-1">
                                                        <i class="fas fa-location-dot"></i> DESTINATION
                                                    </p>
                                                    <p class="text-base font-bold text-gray-900"><?= htmlspecialchars($reservation['destination']) ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Details Grid -->
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                        <div class="p-3 bg-blue-50 rounded-lg border-l-4 border-blue-500">
                                            <p class="text-xs text-blue-600 font-bold mb-1"><i class="fas fa-user mr-1"></i>PASSENGER</p>
                                            <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($reservation['username']) ?></p>
                                        </div>
                                        <div class="p-3 bg-purple-50 rounded-lg border-l-4 border-purple-500">
                                            <p class="text-xs text-purple-600 font-bold mb-1"><i class="fas fa-users mr-1"></i>PAX</p>
                                            <p class="text-sm font-bold text-gray-900"><?= $reservation['passengers'] ?> person(s)</p>
                                        </div>
                                        <div class="p-3 bg-indigo-50 rounded-lg border-l-4 border-indigo-500">
                                            <p class="text-xs text-indigo-600 font-bold mb-1"><i class="fas fa-car mr-1"></i>VEHICLE</p>
                                            <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($reservation['model'] ?? 'N/A') ?></p>
                                        </div>
                                        <div class="p-3 bg-green-50 rounded-lg border-l-4 border-green-500">
                                            <p class="text-xs text-green-600 font-bold mb-1"><i class="fas fa-hashtag mr-1"></i>PLATE</p>
                                            <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($reservation['plate_no'] ?? 'N/A') ?></p>
                                        </div>
                                    </div>

                                    <?php if (!empty($reservation['notes'])): ?>
                                        <div class="mt-4 p-4 bg-yellow-50 rounded-lg border-l-4 border-yellow-400">
                                            <p class="text-xs text-yellow-700 font-bold mb-2">
                                                <i class="fas fa-sticky-note mr-1"></i>ADDITIONAL NOTES
                                            </p>
                                            <p class="text-sm text-gray-700"><?= htmlspecialchars($reservation['notes']) ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl shadow-lg p-16 text-center">
                <div class="inline-block p-8 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full mb-6">
                    <i class="fas fa-inbox text-8xl text-gray-400"></i>
                </div>
                <h3 class="text-3xl font-bold text-gray-900 mb-3">No Reservations Found</h3>
                <p class="text-gray-600 text-lg">You don't have any <?= $filter !== 'all' ? $filter : '' ?> reservations assigned to you.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
