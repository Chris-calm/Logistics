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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $new_password = $_POST['password'];
    $user_role = $_POST['role'];
    
    // Validation
    $errors = [];
    
    // Check if username already exists
    $check_username = "SELECT id FROM users WHERE username = ?";
    $stmt = $conn->prepare($check_username);
    
    if (!$stmt) {
        $errors[] = "Database error: " . $conn->error;
    } else {
        $stmt->bind_param("s", $new_username);
        $stmt->execute();
        $result = $stmt->get_result();
    
        if ($result->num_rows > 0) {
            $errors[] = "Username already exists!";
        }
        $stmt->close();
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $check_email = "SELECT id FROM users WHERE email = ?";
        $stmt = $conn->prepare($check_email);
        
        if (!$stmt) {
            $errors[] = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $errors[] = "Email already exists!";
            }
            $stmt->close();
        }
    }
    
    // Validate password length
    if (strlen($new_password) < 8) {
        $errors[] = "Password must be at least 8 characters long!";
    }
    
    // If no errors, create the user
    if (empty($errors)) {
        // Hash the password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Insert new user
        $sql = "INSERT INTO users (username, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $new_username, $email, $hashed_password, $user_role);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "User '{$new_username}' created successfully!";
            $_SESSION['message_type'] = "success";
            
            // Add notification
            addNotification($conn, 'user', "created new user account: {$new_username} ({$user_role})", 'user', $conn->insert_id);
            
            header("Location: create-user.php");
            exit();
        } else {
            $errors[] = "Error creating user: " . $conn->error;
        }
    }
    
    // Store errors in session
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
    }
}

// Default fallback if session is empty
$current_username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown User';
$current_role = isset($_SESSION['role']) ? $_SESSION['role'] : 'Unknown Role';
$profile_pic = !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg';

$page_title = 'Create New User';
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
          <i class="fas fa-user-plus text-green-600"></i> Create New User
        </h1>
        <p class="text-gray-600 mt-2">Add a new user account to the system</p>
      </div>
      <a href="users.php" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-semibold">
        <i class="fas fa-users mr-2"></i>View All Users
      </a>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($_SESSION['message'])): ?>
      <div class="max-w-2xl mx-auto mb-6">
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

    <?php if (isset($_SESSION['errors'])): ?>
      <div class="max-w-2xl mx-auto mb-6">
        <div class="p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
          <div class="flex items-start">
            <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3 mt-1"></i>
            <div class="flex-1">
              <p class="text-red-700 font-medium mb-2">Please fix the following errors:</p>
              <ul class="list-disc list-inside text-red-600 text-sm space-y-1">
                <?php foreach ($_SESSION['errors'] as $error): ?>
                  <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        </div>
      </div>
      <?php unset($_SESSION['errors']); ?>
    <?php endif; ?>

    <!-- Create User Form -->
    <div class="max-w-2xl mx-auto">
      <div class="bg-white rounded-xl shadow-lg p-8">
        <form method="POST" action="" class="space-y-6">
          <!-- Username -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
              <i class="fas fa-user text-green-600"></i> Username *
            </label>
            <input type="text" name="username" placeholder="Enter username" required 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
          </div>

          <!-- Email -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
              <i class="fas fa-envelope text-green-600"></i> Email Address *
            </label>
            <input type="email" name="email" placeholder="Enter email address" required 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
          </div>

          <!-- Password -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
              <i class="fas fa-lock text-green-600"></i> Password *
            </label>
            <input type="password" name="password" placeholder="Enter password" required 
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
            <p class="text-xs text-gray-500 mt-1">Password must be at least 8 characters long</p>
          </div>

          <!-- Role -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
              <i class="fas fa-user-tag text-green-600"></i> User Role *
            </label>
            <select name="role" required 
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
              <option value="">-- Select Role --</option>
              <option value="user">User</option>
              <option value="employee">Employee</option>
              <option value="admin">Admin</option>
            </select>
          </div>

          <!-- Action Buttons -->
          <div class="flex gap-4 pt-4">
            <button type="submit" 
                    class="flex-1 px-6 py-3 bg-gradient-to-r from-green-600 to-green-700 text-white rounded-lg hover:from-green-700 hover:to-green-800 transition-all shadow-lg hover:shadow-xl transform hover:scale-105 font-semibold">
              <i class="fas fa-save mr-2"></i>Create User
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
            <h4 class="font-semibold text-blue-900 mb-1">User Account Information</h4>
            <ul class="text-sm text-blue-800 space-y-1">
              <li>• <strong>Admin</strong> users have full access to all system features</li>
              <li>• <strong>Employee</strong> users can manage trip automation and reservations</li>
              <li>• <strong>User</strong> accounts can reserve transportation and view their bookings</li>
              <li>• All passwords are securely encrypted in the database</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include 'includes/footer.php'; ?>