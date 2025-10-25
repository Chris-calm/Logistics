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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $driver_id = !empty($_POST['driver_id']) ? $_POST['driver_id'] : null;
    $destination = trim($_POST['destination']);
    $pickup_location = trim($_POST['pickup_location']);
    $reservation_date = $_POST['reservation_date'];
    $reservation_time = $_POST['reservation_time'];
    $passengers = $_POST['passengers'];
    $notes = trim($_POST['notes']);
    
    // Check if driver_id column exists in reservations table
    $check_column = $conn->query("SHOW COLUMNS FROM reservations LIKE 'driver_id'");
    
    if ($check_column && $check_column->num_rows > 0) {
        // Insert reservation with driver_id only (vehicle will be assigned by admin)
        $sql = "INSERT INTO reservations (user_id, driver_id, destination, pickup_location, reservation_date, reservation_time, passengers, notes, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iisssiis", $user_id, $driver_id, $destination, $pickup_location, $reservation_date, $reservation_time, $passengers, $notes);
    } else {
        // Insert reservation without driver_id (old schema - no vehicle_id either)
        $sql = "INSERT INTO reservations (user_id, destination, pickup_location, reservation_date, reservation_time, passengers, notes, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssiis", $user_id, $destination, $pickup_location, $reservation_date, $reservation_time, $passengers, $notes);
    }
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Reservation submitted successfully! Waiting for approval.";
        $_SESSION['message_type'] = "success";
        header("Location: my-reservations.php");
        exit();
    } else {
        $error = "Error submitting reservation. Please try again.";
    }
}

// Check if employees table exists
$check_employees_table = $conn->query("SHOW TABLES LIKE 'employees'");
$has_employees_table = ($check_employees_table && $check_employees_table->num_rows > 0);

// Get available drivers/employees
if ($has_employees_table) {
    // Get from employees table (drivers who are employees)
    $drivers_sql = "SELECT employee_id as id, name, position, phone 
                    FROM employees 
                    WHERE status = 'active' AND (position LIKE '%driver%' OR position LIKE '%Driver%')
                    ORDER BY name";
} else {
    // Fallback to drivers table
    $drivers_sql = "SELECT driver_id as id, name, phone 
                    FROM drivers 
                    ORDER BY name";
}
$drivers = $conn->query($drivers_sql);

$page_title = 'Reserve Transportation';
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
                <i class="fas fa-calendar-plus text-primary-600"></i> Reserve Transportation
            </h1>
            <p class="text-gray-600 mt-2">Fill out the form below to reserve a vehicle for your trip</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
                    <p class="text-red-700 font-medium"><?= htmlspecialchars($error) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Reservation Form -->
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-xl shadow-lg p-8">
                <form method="POST" action="" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Driver/Employee Selection -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-user-tie text-primary-600"></i> Preferred Driver (Optional)
                            </label>
                            <select name="driver_id" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                                <option value="">-- Any available driver --</option>
                                <?php if ($drivers && $drivers->num_rows > 0): ?>
                                    <?php while ($driver = $drivers->fetch_assoc()): ?>
                                        <option value="<?= $driver['id'] ?>">
                                            <?= htmlspecialchars($driver['name']) ?>
                                            <?php if (isset($driver['position'])): ?>
                                                - <?= htmlspecialchars($driver['position']) ?>
                                            <?php endif; ?>
                                            <?php if (!empty($driver['phone'])): ?>
                                                (<?= htmlspecialchars($driver['phone']) ?>)
                                            <?php endif; ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <option value="" disabled>No drivers available</option>
                                <?php endif; ?>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Leave blank to let us assign the best available driver</p>
                        </div>

                        <!-- Pickup Location -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-map-marker-alt text-primary-600"></i> Pickup Location *
                            </label>
                            <input type="text" name="pickup_location" required placeholder="Enter pickup address" 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                        </div>

                        <!-- Destination -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-location-dot text-primary-600"></i> Destination *
                            </label>
                            <input type="text" name="destination" required placeholder="Enter destination address" 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                        </div>

                        <!-- Date -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-calendar text-primary-600"></i> Reservation Date *
                            </label>
                            <input type="date" name="reservation_date" required min="<?= date('Y-m-d') ?>"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                        </div>

                        <!-- Time -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-clock text-primary-600"></i> Reservation Time *
                            </label>
                            <input type="time" name="reservation_time" required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                        </div>

                        <!-- Number of Passengers -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-users text-primary-600"></i> Number of Passengers *
                            </label>
                            <input type="number" name="passengers" required min="1" max="50" value="1"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                        </div>

                        <!-- Additional Notes -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-note-sticky text-primary-600"></i> Additional Notes (Optional)
                            </label>
                            <textarea name="notes" rows="4" placeholder="Any special requirements or notes..." 
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all"></textarea>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex gap-4 pt-4">
                        <button type="submit" 
                                class="flex-1 px-6 py-3 bg-gradient-to-r from-primary-600 to-primary-700 text-white rounded-lg hover:from-primary-700 hover:to-primary-800 transition-all shadow-lg hover:shadow-xl transform hover:scale-105 font-semibold">
                            <i class="fas fa-paper-plane mr-2"></i>Submit Reservation
                        </button>
                        <a href="index.php" 
                           class="flex-1 px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-semibold text-center flex items-center justify-center">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                        </a>
                    </div>
                </form>
            </div>

            <!-- Info Card -->
            <div class="mt-6 bg-blue-50 border-l-4 border-blue-500 rounded-lg p-4">
                <div class="flex items-start">
                    <i class="fas fa-info-circle text-blue-500 text-xl mr-3 mt-1"></i>
                    <div>
                        <h4 class="font-semibold text-blue-900 mb-1">Reservation Information</h4>
                        <ul class="text-sm text-blue-800 space-y-1">
                            <li>• Your reservation will be reviewed by our team</li>
                            <li>• A suitable vehicle will be assigned based on your requirements</li>
                            <li>• You can request a preferred driver or we'll assign the best available</li>
                            <li>• You will receive a notification once approved</li>
                            <li>• Please arrive at the pickup location 10 minutes early</li>
                            <li>• For urgent requests, please contact us directly</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
