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

$page_title = 'Trip Automation';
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
                <i class="fas fa-robot"></i> Trip Automation
            </h1>
            <p class="text-gray-600 text-lg">Automated trip management and scheduling</p>
        </div>

        <!-- Coming Soon -->
        <div class="bg-white rounded-2xl shadow-lg p-16 text-center">
            <div class="inline-block p-8 bg-gradient-to-br from-blue-100 to-purple-100 rounded-full mb-6">
                <i class="fas fa-robot text-8xl text-blue-500"></i>
            </div>
            <h3 class="text-3xl font-bold text-gray-900 mb-3">Trip Automation Coming Soon</h3>
            <p class="text-gray-600 text-lg mb-6">This feature is currently under development and will be available soon.</p>
            <a href="index.php" class="inline-block px-8 py-3 bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-xl font-semibold hover:shadow-lg transition-all">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
