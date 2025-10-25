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

// Handle cancellation
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $reservation_id = $_GET['cancel'];
    $cancel_sql = "UPDATE reservations SET status = 'cancelled' WHERE reservation_id = ? AND user_id = ? AND status = 'pending'";
    $stmt = $conn->prepare($cancel_sql);
    $stmt->bind_param("ii", $reservation_id, $user_id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Reservation cancelled successfully.";
        $_SESSION['message_type'] = "success";
    }
    header("Location: my-reservations.php");
    exit();
}

// Get all reservations
$reservations_sql = "SELECT r.*, v.model, v.type, v.plate_no 
                     FROM reservations r
                     LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
                     WHERE r.user_id = ?
                     ORDER BY r.created_at DESC";
$stmt = $conn->prepare($reservations_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$reservations = $stmt->get_result();

$page_title = 'My Reservations';
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<main class="lg:ml-64 pt-16 min-h-screen">
    <div class="p-6">
        <!-- Page Header -->
        <div class="mb-6 flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">
                    <i class="fas fa-list-check text-primary-600"></i> My Reservations
                </h1>
                <p class="text-gray-600 mt-2">View and manage all your transportation reservations</p>
            </div>
            <a href="reserve.php" class="px-6 py-3 bg-gradient-to-r from-primary-600 to-primary-700 text-white rounded-lg hover:from-primary-700 hover:to-primary-800 transition-all shadow-lg hover:shadow-xl transform hover:scale-105 font-semibold">
                <i class="fas fa-plus mr-2"></i>New Reservation
            </a>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="mb-6 p-4 <?= $_SESSION['message_type'] == 'success' ? 'bg-green-50 border-l-4 border-green-500' : 'bg-red-50 border-l-4 border-red-500' ?> rounded-lg">
                <div class="flex items-center">
                    <i class="fas <?= $_SESSION['message_type'] == 'success' ? 'fa-check-circle text-green-500' : 'fa-exclamation-circle text-red-500' ?> text-xl mr-3"></i>
                    <p class="<?= $_SESSION['message_type'] == 'success' ? 'text-green-700' : 'text-red-700' ?> font-medium">
                        <?= htmlspecialchars($_SESSION['message']) ?>
                    </p>
                </div>
            </div>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>

        <!-- Reservations List -->
        <div class="grid grid-cols-1 gap-6">
            <?php if ($reservations && $reservations->num_rows > 0): ?>
                <?php while ($reservation = $reservations->fetch_assoc()): ?>
                    <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-xl transition-shadow">
                        <div class="p-6">
                            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-3">
                                        <span class="text-2xl font-bold text-gray-900">#<?= $reservation['reservation_id'] ?></span>
                                        <?php
                                        $status_config = [
                                            'pending' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-800', 'icon' => 'fa-clock'],
                                            'approved' => ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'icon' => 'fa-check-circle'],
                                            'completed' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'icon' => 'fa-flag-checkered'],
                                            'cancelled' => ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'icon' => 'fa-times-circle']
                                        ];
                                        $config = $status_config[$reservation['status']] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-800', 'icon' => 'fa-question'];
                                        ?>
                                        <span class="px-3 py-1 <?= $config['bg'] ?> <?= $config['text'] ?> rounded-full text-sm font-semibold">
                                            <i class="fas <?= $config['icon'] ?> mr-1"></i><?= ucfirst($reservation['status']) ?>
                                        </span>
                                    </div>
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                        <?php if (!empty($reservation['model']) && $reservation['model'] !== 'N/A'): ?>
                                        <div>
                                            <p class="text-sm text-gray-500 mb-1"><i class="fas fa-truck text-primary-600 mr-2"></i>Vehicle</p>
                                            <p class="font-semibold text-gray-900"><?= htmlspecialchars($reservation['model']) ?> (<?= htmlspecialchars($reservation['type']) ?>)</p>
                                            <p class="text-sm text-gray-600"><?= htmlspecialchars($reservation['plate_no']) ?></p>
                                        </div>
                                        <?php elseif ($reservation['status'] === 'pending'): ?>
                                        <div>
                                            <p class="text-sm text-gray-500 mb-1"><i class="fas fa-truck text-primary-600 mr-2"></i>Vehicle</p>
                                            <p class="font-semibold text-yellow-600"><i class="fas fa-clock mr-1"></i>To be assigned</p>
                                            <p class="text-xs text-gray-500">Vehicle will be assigned upon approval</p>
                                        </div>
                                        <?php endif; ?>
                                        <div>
                                            <p class="text-sm text-gray-500 mb-1"><i class="fas fa-calendar text-primary-600 mr-2"></i>Date & Time</p>
                                            <p class="font-semibold text-gray-900"><?= date('F d, Y', strtotime($reservation['reservation_date'])) ?></p>
                                            <p class="text-sm text-gray-600"><?= date('h:i A', strtotime($reservation['reservation_time'])) ?></p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500 mb-1"><i class="fas fa-map-marker-alt text-primary-600 mr-2"></i>Pickup</p>
                                            <p class="font-semibold text-gray-900"><?= htmlspecialchars($reservation['pickup_location']) ?></p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500 mb-1"><i class="fas fa-location-dot text-primary-600 mr-2"></i>Destination</p>
                                            <p class="font-semibold text-gray-900"><?= htmlspecialchars($reservation['destination']) ?></p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500 mb-1"><i class="fas fa-users text-primary-600 mr-2"></i>Passengers</p>
                                            <p class="font-semibold text-gray-900"><?= $reservation['passengers'] ?> person(s)</p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500 mb-1"><i class="fas fa-clock text-primary-600 mr-2"></i>Requested</p>
                                            <p class="font-semibold text-gray-900"><?= date('M d, Y h:i A', strtotime($reservation['created_at'])) ?></p>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($reservation['notes'])): ?>
                                        <div class="mt-3 p-3 bg-gray-50 rounded-lg">
                                            <p class="text-sm text-gray-500 mb-1"><i class="fas fa-note-sticky text-primary-600 mr-2"></i>Notes</p>
                                            <p class="text-sm text-gray-700"><?= htmlspecialchars($reservation['notes']) ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mt-4 lg:mt-0 lg:ml-6 flex lg:flex-col gap-2">
                                    <?php if ($reservation['status'] === 'pending'): ?>
                                        <button onclick="confirmCancel(<?= $reservation['reservation_id'] ?>)" 
                                                class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors text-sm font-semibold">
                                            <i class="fas fa-times mr-1"></i>Cancel
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="bg-white rounded-xl shadow-lg p-12 text-center">
                    <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">No Reservations Yet</h3>
                    <p class="text-gray-600 mb-6">You haven't made any transportation reservations yet.</p>
                    <a href="reserve.php" class="inline-block px-6 py-3 bg-gradient-to-r from-primary-600 to-primary-700 text-white rounded-lg hover:from-primary-700 hover:to-primary-800 transition-all shadow-lg hover:shadow-xl transform hover:scale-105 font-semibold">
                        <i class="fas fa-plus mr-2"></i>Make Your First Reservation
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function confirmCancel(reservationId) {
    if (confirm('Are you sure you want to cancel this reservation? This action cannot be undone.')) {
        window.location.href = `my-reservations.php?cancel=${reservationId}`;
    }
}
</script>

<?php include 'includes/footer.php'; ?>
