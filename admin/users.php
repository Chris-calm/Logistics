<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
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

// Include notification functions
require_once 'includes/notifications.php';

// Handle delete user
if (isset($_GET['delete_user'])) {
    $user_id = $_GET['delete_user'];
    
    // Get user details before deleting
    $get_user = "SELECT username FROM users WHERE id = ?";
    $stmt = $conn->prepare($get_user);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    
    // Don't allow deleting yourself
    if ($user_data && $user_data['username'] !== $_SESSION['username']) {
        $sql = "DELETE FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "User deleted successfully!";
            $_SESSION['message_type'] = "success";
            
            // Add notification
            addNotification($conn, 'delete', "deleted user account: {$user_data['username']}", 'user', $user_id);
        } else {
            $_SESSION['message'] = "Error deleting user!";
            $_SESSION['message_type'] = "error";
        }
    } else {
        $_SESSION['message'] = "Cannot delete your own account!";
        $_SESSION['message_type'] = "error";
    }
    
    header("Location: users.php");
    exit();
}

// Get all users
$sql = "SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC";
$result = $conn->query($sql);

// Get user statistics
$stats_sql = "SELECT 
    COUNT(*) as total_users,
    SUM(CASE WHEN role='admin' THEN 1 ELSE 0 END) as admin_count,
    SUM(CASE WHEN role='user' THEN 1 ELSE 0 END) as user_count
    FROM users";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

$profile_pic = !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg';
$page_title = 'User Management';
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
          <i class="fas fa-users text-blue-600"></i> User Management
        </h1>
        <p class="text-gray-600 mt-2">Manage system user accounts</p>
      </div>
      <a href="create-user.php" class="px-6 py-3 bg-gradient-to-r from-green-600 to-green-700 text-white rounded-lg hover:from-green-700 hover:to-green-800 transition-all shadow-lg hover:shadow-xl transform hover:scale-105 font-semibold">
        <i class="fas fa-user-plus mr-2"></i>Create New User
      </a>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($_SESSION['message'])): ?>
      <div class="mb-6">
        <div class="p-4 <?= $_SESSION['message_type'] == 'success' ? 'bg-green-50 border-l-4 border-green-500' : 'bg-red-50 border-l-4 border-red-500' ?> rounded-lg">
          <div class="flex items-center">
            <i class="fas <?= $_SESSION['message_type'] == 'success' ? 'fa-check-circle text-green-500' : 'fa-exclamation-circle text-red-500' ?> text-xl mr-3"></i>
            <p class="<?= $_SESSION['message_type'] == 'success' ? 'text-green-700' : 'text-red-700' ?> font-medium">
              <?= htmlspecialchars($_SESSION['message']) ?>
            </p>
          </div>
        </div>
      </div>
      <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
      <!-- Total Users -->
      <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
        <div class="flex justify-between items-center">
          <div>
            <p class="text-blue-100 text-sm font-medium mb-1">Total Users</p>
            <h3 class="text-4xl font-bold"><?= number_format($stats['total_users']) ?></h3>
          </div>
          <div class="bg-white bg-opacity-20 rounded-full p-4">
            <i class="fas fa-users text-4xl"></i>
          </div>
        </div>
      </div>
      
      <!-- Admin Users -->
      <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
        <div class="flex justify-between items-center">
          <div>
            <p class="text-purple-100 text-sm font-medium mb-1">Administrators</p>
            <h3 class="text-4xl font-bold"><?= number_format($stats['admin_count']) ?></h3>
          </div>
          <div class="bg-white bg-opacity-20 rounded-full p-4">
            <i class="fas fa-crown text-4xl"></i>
          </div>
        </div>
      </div>
      
      <!-- Regular Users -->
      <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
        <div class="flex justify-between items-center">
          <div>
            <p class="text-green-100 text-sm font-medium mb-1">Regular Users</p>
            <h3 class="text-4xl font-bold"><?= number_format($stats['user_count']) ?></h3>
          </div>
          <div class="bg-white bg-opacity-20 rounded-full p-4">
            <i class="fas fa-user text-4xl"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead>
            <tr class="bg-gray-100 border-b-2 border-gray-300">
              <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">ID</th>
              <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">Username</th>
              <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">Email</th>
              <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">Role</th>
              <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">Created At</th>
              <th class="px-6 py-4 text-left text-sm font-bold text-gray-700">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
              <?php while($user = $result->fetch_assoc()): ?>
                <tr class="border-b border-gray-200 hover:bg-gray-50 transition-colors">
                  <td class="px-6 py-4 text-gray-700 font-semibold">#<?= $user['id'] ?></td>
                  <td class="px-6 py-4">
                    <div class="flex items-center">
                      <i class="fas fa-user-circle text-2xl text-gray-400 mr-3"></i>
                      <span class="font-medium text-gray-900"><?= htmlspecialchars($user['username']) ?></span>
                      <?php if ($user['username'] === $_SESSION['username']): ?>
                        <span class="ml-2 px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-full">You</span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td class="px-6 py-4 text-gray-600">
                    <i class="fas fa-envelope text-gray-400 mr-2"></i>
                    <?= htmlspecialchars($user['email']) ?>
                  </td>
                  <td class="px-6 py-4">
                    <?php if ($user['role'] === 'admin'): ?>
                      <span class="px-3 py-1 bg-purple-100 text-purple-800 rounded-full text-xs font-semibold">
                        <i class="fas fa-crown mr-1"></i>Admin
                      </span>
                    <?php else: ?>
                      <span class="px-3 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-semibold">
                        <i class="fas fa-user mr-1"></i>User
                      </span>
                    <?php endif; ?>
                  </td>
                  <td class="px-6 py-4 text-gray-600 text-sm">
                    <?= date('M d, Y', strtotime($user['created_at'])) ?>
                  </td>
                  <td class="px-6 py-4">
                    <?php if ($user['username'] !== $_SESSION['username']): ?>
                      <button onclick="confirmDelete(<?= $user['id'] ?>, '<?= htmlspecialchars($user['username'], ENT_QUOTES) ?>')" 
                              class="px-4 py-2 bg-red-600 text-white text-sm rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-trash mr-1"></i>Delete
                      </button>
                    <?php else: ?>
                      <span class="text-gray-400 text-sm">-</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" class="px-6 py-12 text-center">
                  <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
                  <p class="text-gray-500 text-lg">No users found</p>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<script>
  function confirmDelete(userId, username) {
    if (confirm(`Are you sure you want to delete user "${username}"? This action cannot be undone.`)) {
      window.location.href = `users.php?delete_user=${userId}`;
    }
  }
</script>

<?php include 'includes/footer.php'; ?>
