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

// Handle Add Automation Rule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_automation'])) {
    $rule_name = $_POST['rule_name'];
    $route = $_POST['route'];
    $driver_id = $_POST['driver_id'];
    $vehicle_id = $_POST['vehicle_id'];
    $frequency = $_POST['frequency'];
    $start_time = $_POST['start_time'];
    $days_of_week = isset($_POST['days_of_week']) ? implode(',', $_POST['days_of_week']) : '';
    $status = $_POST['status'];
    
    $sql = "INSERT INTO trip_automation_rules (rule_name, route, driver_id, vehicle_id, frequency, start_time, days_of_week, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssiissss", $rule_name, $route, $driver_id, $vehicle_id, $frequency, $start_time, $days_of_week, $status);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Automation rule created successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error creating automation rule: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    header("Location: trip-automation.php");
    exit();
}

// Handle Delete Automation Rule
if (isset($_GET['delete_rule'])) {
    $rule_id = $_GET['delete_rule'];
    $sql = "DELETE FROM trip_automation_rules WHERE rule_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $rule_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Automation rule deleted successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error deleting automation rule: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    header("Location: trip-automation.php");
    exit();
}

// Handle Toggle Status
if (isset($_GET['toggle_status'])) {
    $rule_id = $_GET['toggle_status'];
    $sql = "UPDATE trip_automation_rules SET status = IF(status='active', 'inactive', 'active') WHERE rule_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $rule_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Automation rule status updated!";
        $_SESSION['message_type'] = "success";
    }
    header("Location: trip-automation.php");
    exit();
}

// Create table if it doesn't exist
$create_table_sql = "CREATE TABLE IF NOT EXISTS `trip_automation_rules` (
  `rule_id` int(11) NOT NULL AUTO_INCREMENT,
  `rule_name` varchar(255) NOT NULL,
  `route` varchar(255) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `frequency` enum('daily','weekly','monthly') NOT NULL DEFAULT 'daily',
  `start_time` time NOT NULL,
  `days_of_week` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`rule_id`),
  KEY `driver_id` (`driver_id`),
  KEY `vehicle_id` (`vehicle_id`),
  CONSTRAINT `trip_automation_rules_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`) ON DELETE SET NULL,
  CONSTRAINT `trip_automation_rules_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$conn->query($create_table_sql);

// Fetch automation rules
$rules_sql = "SELECT ar.*, d.name as driver_name, v.plate_no, v.model 
              FROM trip_automation_rules ar
              LEFT JOIN drivers d ON ar.driver_id = d.driver_id
              LEFT JOIN vehicles v ON ar.vehicle_id = v.vehicle_id
              ORDER BY ar.created_at DESC";
$rules_result = $conn->query($rules_sql);

// Handle query error
if (!$rules_result) {
    $rules_result = (object)['num_rows' => 0];
}

// Fetch drivers for dropdown
$drivers_sql = "SELECT driver_id, name FROM drivers ORDER BY name";
$drivers_result = $conn->query($drivers_sql);

// Fetch vehicles for dropdown
$vehicles_sql = "SELECT vehicle_id, plate_no, model FROM vehicles ORDER BY plate_no";
$vehicles_result = $conn->query($vehicles_sql);

// Default profile pic
$profile_pic = !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg';

$page_title = 'Trip Automation';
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
        <i class="fas fa-robot text-purple-600"></i> Trip Automation
      </h1>
      <p class="text-gray-600 mt-2">Automate trip scheduling with intelligent rules</p>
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
    
    <!-- Info Box -->
    <div class="bg-white rounded-xl shadow-lg p-8 mb-6">
      <div class="text-center py-8">
        <div class="inline-block p-6 bg-gradient-to-br from-purple-100 to-purple-200 rounded-full mb-6">
          <i class="fas fa-robot text-6xl text-purple-600"></i>
        </div>
        <h3 class="text-2xl font-bold text-gray-900 mb-4">Automated Trip Scheduling</h3>
        <p class="text-gray-600 text-lg max-w-2xl mx-auto mb-8">
          Set up automated trip schedules based on routes, frequency, and vehicle availability. 
          The system will automatically create trips according to your defined rules.
        </p>
        <button onclick="openAutomationModal()" class="px-8 py-4 bg-gradient-to-r from-purple-600 to-purple-700 text-white rounded-lg hover:from-purple-700 hover:to-purple-800 transition-all shadow-lg hover:shadow-xl transform hover:scale-105 font-semibold text-lg">
          <i class="fas fa-plus-circle mr-2"></i>Create Automation Rule
        </button>
      </div>
    </div>

    <!-- Automation Rules List -->
    <div class="bg-white rounded-xl shadow-lg p-6">
      <h3 class="text-xl font-bold text-gray-900 mb-6">
        <i class="fas fa-list text-purple-600 mr-2"></i>Active Automation Rules (<?= $rules_result->num_rows ?>)
      </h3>
      
      <?php if ($rules_result && $rules_result->num_rows > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <?php while($rule = $rules_result->fetch_assoc()): ?>
            <div class="bg-gradient-to-br from-gray-50 to-gray-100 border border-gray-200 rounded-lg p-5 hover:shadow-xl transition-all">
              <!-- Card Header -->
              <div class="flex justify-between items-start mb-4">
                <h4 class="text-lg font-bold text-gray-900 flex items-center">
                  <i class="fas fa-robot text-purple-600 mr-2"></i>
                  <?= htmlspecialchars($rule['rule_name']) ?>
                </h4>
                <span class="px-3 py-1 text-xs font-semibold rounded-full <?= $rule['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                  <?= ucfirst($rule['status']) ?>
                </span>
              </div>
              
              <!-- Card Details -->
              <div class="space-y-2 text-sm text-gray-700 mb-4">
                <p><i class="fas fa-route text-purple-600 w-5"></i> <strong>Route:</strong> <?= htmlspecialchars($rule['route']) ?></p>
                <p><i class="fas fa-user text-gray-600 w-5"></i> <strong>Driver:</strong> <?= htmlspecialchars($rule['driver_name'] ?? 'N/A') ?></p>
                <p><i class="fas fa-truck text-gray-600 w-5"></i> <strong>Vehicle:</strong> <?= htmlspecialchars($rule['plate_no'] ?? 'N/A') ?> - <?= htmlspecialchars($rule['model'] ?? '') ?></p>
                <p><i class="fas fa-clock text-gray-600 w-5"></i> <strong>Time:</strong> <?= date('g:i A', strtotime($rule['start_time'])) ?></p>
                <p><i class="fas fa-calendar-alt text-gray-600 w-5"></i> <strong>Frequency:</strong> <?= ucfirst($rule['frequency']) ?></p>
                <?php if ($rule['days_of_week']): ?>
                  <p><i class="fas fa-calendar-week text-gray-600 w-5"></i> <strong>Days:</strong> <?= htmlspecialchars($rule['days_of_week']) ?></p>
                <?php endif; ?>
              </div>
              
              <!-- Card Actions -->
              <div class="flex gap-2 pt-4 border-t border-gray-300">
                <button onclick="toggleStatus(<?= $rule['rule_id'] ?>)" class="flex-1 px-3 py-2 bg-yellow-600 text-white text-xs font-semibold rounded-lg hover:bg-yellow-700 transition-colors">
                  <i class="fas fa-power-off mr-1"></i><?= $rule['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                </button>
                <button onclick="deleteRule(<?= $rule['rule_id'] ?>, '<?= htmlspecialchars($rule['rule_name'], ENT_QUOTES) ?>')" class="flex-1 px-3 py-2 bg-red-600 text-white text-xs font-semibold rounded-lg hover:bg-red-700 transition-colors">
                  <i class="fas fa-trash mr-1"></i>Delete
                </button>
              </div>
            </div>
          <?php endwhile; ?>
        </div>
      <?php else: ?>
        <div class="text-center py-12">
          <i class="fas fa-info-circle text-6xl text-gray-300 mb-4"></i>
          <p class="text-gray-500 text-lg">No automation rules configured yet.</p>
          <button onclick="openAutomationModal()" class="mt-4 px-6 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
            <i class="fas fa-plus-circle mr-2"></i>Create Your First Rule
          </button>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<!-- Add Automation Modal -->
<div id="automationModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
    <!-- Modal Header -->
    <div class="bg-gradient-to-r from-purple-600 to-purple-700 text-white p-6 rounded-t-xl flex justify-between items-center">
      <h2 class="text-2xl font-bold">
        <i class="fas fa-robot mr-2"></i>Create Automation Rule
      </h2>
      <button onclick="closeAutomationModal()" class="text-white hover:text-gray-200 text-3xl leading-none">
        &times;
      </button>
    </div>
    
    <!-- Modal Body -->
    <div class="p-6">
      <form method="POST" action="trip-automation.php" class="space-y-4">
        <input type="hidden" name="add_automation" value="1">
        
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">
            <i class="fas fa-tag text-purple-600"></i> Rule Name *
          </label>
          <input type="text" name="rule_name" required 
                 class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent" 
                 placeholder="e.g., Daily Manila-Batangas Route">
        </div>
        
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">
            <i class="fas fa-route text-purple-600"></i> Route *
          </label>
          <input type="text" name="route" required 
                 class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent" 
                 placeholder="e.g., Manila to Batangas">
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
              <i class="fas fa-user text-purple-600"></i> Driver *
            </label>
            <select name="driver_id" required 
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
              <option value="">Select Driver</option>
              <?php 
              $drivers_result->data_seek(0);
              while($driver = $drivers_result->fetch_assoc()): 
              ?>
                <option value="<?= $driver['driver_id'] ?>"><?= htmlspecialchars($driver['name']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
              <i class="fas fa-truck text-purple-600"></i> Vehicle *
            </label>
            <select name="vehicle_id" required 
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
              <option value="">Select Vehicle</option>
              <?php 
              $vehicles_result->data_seek(0);
              while($vehicle = $vehicles_result->fetch_assoc()): 
              ?>
                <option value="<?= $vehicle['vehicle_id'] ?>"><?= htmlspecialchars($vehicle['plate_no']) ?> - <?= htmlspecialchars($vehicle['model']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
              <i class="fas fa-calendar-alt text-purple-600"></i> Frequency *
            </label>
            <select name="frequency" id="frequency" onchange="toggleDaysOfWeek()" required 
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
              <option value="daily">Daily</option>
              <option value="weekly">Weekly</option>
              <option value="monthly">Monthly</option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
              <i class="fas fa-clock text-purple-600"></i> Start Time *
            </label>
            <input type="time" name="start_time" required 
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
          </div>
        </div>
        
        <div id="daysOfWeekContainer" class="hidden">
          <label class="block text-sm font-semibold text-gray-700 mb-2">
            <i class="fas fa-calendar-week text-purple-600"></i> Days of Week
          </label>
          <div class="grid grid-cols-4 gap-2">
            <label class="flex items-center p-2 bg-gray-100 rounded cursor-pointer hover:bg-gray-200">
              <input type="checkbox" name="days_of_week[]" value="Monday" class="mr-2"> Mon
            </label>
            <label class="flex items-center p-2 bg-gray-100 rounded cursor-pointer hover:bg-gray-200">
              <input type="checkbox" name="days_of_week[]" value="Tuesday" class="mr-2"> Tue
            </label>
            <label class="flex items-center p-2 bg-gray-100 rounded cursor-pointer hover:bg-gray-200">
              <input type="checkbox" name="days_of_week[]" value="Wednesday" class="mr-2"> Wed
            </label>
            <label class="flex items-center p-2 bg-gray-100 rounded cursor-pointer hover:bg-gray-200">
              <input type="checkbox" name="days_of_week[]" value="Thursday" class="mr-2"> Thu
            </label>
            <label class="flex items-center p-2 bg-gray-100 rounded cursor-pointer hover:bg-gray-200">
              <input type="checkbox" name="days_of_week[]" value="Friday" class="mr-2"> Fri
            </label>
            <label class="flex items-center p-2 bg-gray-100 rounded cursor-pointer hover:bg-gray-200">
              <input type="checkbox" name="days_of_week[]" value="Saturday" class="mr-2"> Sat
            </label>
            <label class="flex items-center p-2 bg-gray-100 rounded cursor-pointer hover:bg-gray-200">
              <input type="checkbox" name="days_of_week[]" value="Sunday" class="mr-2"> Sun
            </label>
          </div>
        </div>
        
        <div>
          <label class="block text-sm font-semibold text-gray-700 mb-2">
            <i class="fas fa-power-off text-purple-600"></i> Status *
          </label>
          <select name="status" required 
                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        
        <div class="flex gap-3 pt-4">
          <button type="button" onclick="closeAutomationModal()" 
                  class="flex-1 px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-semibold">
            <i class="fas fa-times mr-2"></i>Cancel
          </button>
          <button type="submit" 
                  class="flex-1 px-6 py-3 bg-gradient-to-r from-purple-600 to-purple-700 text-white rounded-lg hover:from-purple-700 hover:to-purple-800 transition-all font-semibold">
            <i class="fas fa-check mr-2"></i>Create Rule
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  // Modal functions
  function openAutomationModal() {
    document.getElementById('automationModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
  }
  
  function closeAutomationModal() {
    document.getElementById('automationModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
  }
  
  // Toggle days of week visibility based on frequency
  function toggleDaysOfWeek() {
    const frequency = document.getElementById('frequency').value;
    const daysContainer = document.getElementById('daysOfWeekContainer');
    
    if (frequency === 'weekly') {
      daysContainer.classList.remove('hidden');
    } else {
      daysContainer.classList.add('hidden');
    }
  }
  
  // Toggle automation rule status
  function toggleStatus(ruleId) {
    if (confirm('Are you sure you want to change the status of this automation rule?')) {
      window.location.href = 'trip-automation.php?toggle_status=' + ruleId;
    }
  }
  
  // Delete automation rule
  function deleteRule(ruleId, ruleName) {
    if (confirm('Are you sure you want to delete the automation rule "' + ruleName + '"? This action cannot be undone.')) {
      window.location.href = 'trip-automation.php?delete_rule=' + ruleId;
    }
  }
  
  // Close modal when clicking outside
  window.onclick = function(event) {
    const modal = document.getElementById('automationModal');
    if (event.target === modal) {
      closeAutomationModal();
    }
  }
</script>

<?php include 'includes/footer.php'; ?>
