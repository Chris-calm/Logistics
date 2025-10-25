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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Trip Automation - Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link rel="stylesheet" href="css/app.css">
</head>
<body>
  <!-- Topbar -->
  <header class="topbar">
    <div class="logo">
      <a href="index.php">
        <img src="img/logo.png" alt="logo">
      </a>
    </div>

    <div class="menu-toggle" id="menu-toggle">
      <i class="fas fa-bars"></i>
    </div>

    <div class="search-box">
      <input type="text" placeholder="Search" />
      <button><i class="fas fa-search"></i></button>
    </div>

    <div class="top-icons">
      <i class="fas fa-bell"></i>
      <img src="<?= $profile_pic ?>" alt="User" class="profile-pic" />
    </div>
  </header>

  <!-- Sidebar -->
  <div class="sidebar" id="sidebar">
    <div class="nav-links">
      <a href="index.php">
        <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
      </a>

      <a href="record.php" class="menu-link" onclick="handleEmployeesClick(event)">
        <i class="fas fa-users"></i> <span>Record</span>
        <i class="fas fa-caret-down caret"></i>
      </a>

      <div class="submenu" id="record-submenu">
        <a href="employees.php"><i class="fas fa-users"></i> <span>Employees</span></a>
        <a href="safety.php"><i class="fas fa-shield-alt"></i> <span>Safety</span></a>
        <a href="reports.php"><i class="fas fa-chart-line"></i> <span>Reports</span></a>
      </div>

      <a href="Fleet&Dispatch.php">
        <i class="fas fa-truck"></i> <span>Fleet & Dispatch</span>
      </a>

      <a href="transportation.php" class="menu-link" onclick="handleTransportationClick(event)">
        <i class="fas fa-route"></i> <span>Transportation</span>
        <i class="fas fa-caret-down caret"></i>
      </a>

      <div class="submenu show" id="transportation-submenu">
        <a href="trip-automation.php" class="active"><i class="fas fa-robot"></i> <span>Trip Automation</span></a>
        <a href="reservation.php"><i class="fas fa-calendar-check"></i> <span>Reservation</span></a>
      </div>

      <a href="create-user.php">
        <i class="fas fa-user-plus"></i> <span>Create User</span>
      </a>
    </div>

    <a href="../logout.php" class="logout">
      <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
    </a>
  </div>

  <!-- Main Content -->
  <div class="transportation-content">
    <h2><i class="fas fa-robot"></i> Trip Automation</h2>
    
    <?php if (isset($_SESSION['message'])): ?>
      <div class="alert alert-<?= $_SESSION['message_type'] ?>" style="margin: 20px 0; padding: 15px; border-radius: 8px; <?= $_SESSION['message_type'] === 'success' ? 'background: #d4edda; color: #155724; border: 1px solid #c3e6cb;' : 'background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;' ?>">
        <i class="fas fa-<?= $_SESSION['message_type'] === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($_SESSION['message']) ?>
      </div>
      <?php 
      unset($_SESSION['message']);
      unset($_SESSION['message_type']);
      ?>
    <?php endif; ?>
    
    <div class="info-box" style="background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-top: 20px;">
      <div style="text-align: center; padding: 40px;">
        <i class="fas fa-robot" style="font-size: 80px; color: #667eea; margin-bottom: 20px;"></i>
        <h3 style="color: #1f2937; margin-bottom: 15px;">Automated Trip Scheduling</h3>
        <p style="color: #6b7280; font-size: 16px; max-width: 600px; margin: 0 auto;">
          Set up automated trip schedules based on routes, frequency, and vehicle availability. 
          The system will automatically create trips according to your defined rules.
        </p>
        <button onclick="openAutomationModal()" style="margin-top: 30px; padding: 15px 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-size: 16px; cursor: pointer; font-weight: 600;">
          <i class="fas fa-plus-circle"></i> Create Automation Rule
        </button>
      </div>
    </div>

    <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-top: 20px;">
      <h3 style="color: #1f2937; margin-bottom: 20px;"><i class="fas fa-list"></i> Active Automation Rules (<?= $rules_result->num_rows ?>)</h3>
      
      <?php if ($rules_result && $rules_result->num_rows > 0): ?>
        <div class="automation-rules-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px;">
          <?php while($rule = $rules_result->fetch_assoc()): ?>
            <div class="automation-card" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px;">
              <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                <h4 style="color: #1f2937; margin: 0; font-size: 18px;">
                  <i class="fas fa-robot"></i> <?= htmlspecialchars($rule['rule_name']) ?>
                </h4>
                <span class="status-badge" style="padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600; <?= $rule['status'] === 'active' ? 'background: #d4edda; color: #155724;' : 'background: #f8d7da; color: #721c24;' ?>">
                  <?= ucfirst($rule['status']) ?>
                </span>
              </div>
              
              <div style="color: #6b7280; font-size: 14px; line-height: 1.8;">
                <p style="margin: 8px 0;"><i class="fas fa-route" style="width: 20px;"></i> <strong>Route:</strong> <?= htmlspecialchars($rule['route']) ?></p>
                <p style="margin: 8px 0;"><i class="fas fa-user" style="width: 20px;"></i> <strong>Driver:</strong> <?= htmlspecialchars($rule['driver_name'] ?? 'N/A') ?></p>
                <p style="margin: 8px 0;"><i class="fas fa-truck" style="width: 20px;"></i> <strong>Vehicle:</strong> <?= htmlspecialchars($rule['plate_no'] ?? 'N/A') ?> - <?= htmlspecialchars($rule['model'] ?? '') ?></p>
                <p style="margin: 8px 0;"><i class="fas fa-clock" style="width: 20px;"></i> <strong>Time:</strong> <?= date('g:i A', strtotime($rule['start_time'])) ?></p>
                <p style="margin: 8px 0;"><i class="fas fa-calendar-alt" style="width: 20px;"></i> <strong>Frequency:</strong> <?= ucfirst($rule['frequency']) ?></p>
                <?php if ($rule['days_of_week']): ?>
                  <p style="margin: 8px 0;"><i class="fas fa-calendar-week" style="width: 20px;"></i> <strong>Days:</strong> <?= htmlspecialchars($rule['days_of_week']) ?></p>
                <?php endif; ?>
              </div>
              
              <div style="display: flex; gap: 10px; margin-top: 15px; padding-top: 15px; border-top: 1px solid #e5e7eb;">
                <button onclick="toggleStatus(<?= $rule['rule_id'] ?>)" style="flex: 1; padding: 8px; background: #f59e0b; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 13px;">
                  <i class="fas fa-power-off"></i> <?= $rule['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                </button>
                <button onclick="deleteRule(<?= $rule['rule_id'] ?>, '<?= htmlspecialchars($rule['rule_name']) ?>')" style="flex: 1; padding: 8px; background: #ef4444; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 13px;">
                  <i class="fas fa-trash"></i> Delete
                </button>
              </div>
            </div>
          <?php endwhile; ?>
        </div>
      <?php else: ?>
        <div style="text-align: center; padding: 40px; color: #6b7280;">
          <i class="fas fa-info-circle" style="font-size: 48px; margin-bottom: 15px;"></i>
          <p>No automation rules configured yet.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Add Automation Modal -->
  <div id="automationModal" class="transportation-modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
    <div class="modal-content-transport" style="background: white; border-radius: 12px; width: 90%; max-width: 600px; max-height: 90vh; overflow-y: auto;">
      <div class="modal-header-transport" style="padding: 20px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
        <h2 style="margin: 0; color: #1f2937;"><i class="fas fa-robot"></i> Create Automation Rule</h2>
        <span class="close-modal-transport" onclick="closeAutomationModal()" style="font-size: 28px; cursor: pointer; color: #6b7280;">&times;</span>
      </div>
      
      <div class="modal-body-transport" style="padding: 20px;">
        <form method="POST" action="trip-automation.php">
          <input type="hidden" name="add_automation" value="1">
          
          <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;"><i class="fas fa-tag"></i> Rule Name *</label>
            <input type="text" name="rule_name" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;" placeholder="e.g., Daily Manila-Batangas Route">
          </div>
          
          <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;"><i class="fas fa-route"></i> Route *</label>
            <input type="text" name="route" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;" placeholder="e.g., Manila to Batangas">
          </div>
          
          <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;"><i class="fas fa-user"></i> Driver *</label>
            <select name="driver_id" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
              <option value="">Select Driver</option>
              <?php 
              $drivers_result->data_seek(0);
              while($driver = $drivers_result->fetch_assoc()): 
              ?>
                <option value="<?= $driver['driver_id'] ?>"><?= htmlspecialchars($driver['name']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          
          <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;"><i class="fas fa-truck"></i> Vehicle *</label>
            <select name="vehicle_id" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
              <option value="">Select Vehicle</option>
              <?php 
              $vehicles_result->data_seek(0);
              while($vehicle = $vehicles_result->fetch_assoc()): 
              ?>
                <option value="<?= $vehicle['vehicle_id'] ?>"><?= htmlspecialchars($vehicle['plate_no']) ?> - <?= htmlspecialchars($vehicle['model']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          
          <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;"><i class="fas fa-calendar-alt"></i> Frequency *</label>
            <select name="frequency" id="frequency" onchange="toggleDaysOfWeek()" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
              <option value="daily">Daily</option>
              <option value="weekly">Weekly</option>
              <option value="monthly">Monthly</option>
            </select>
          </div>
          
          <div id="daysOfWeekContainer" style="margin-bottom: 15px; display: none;">
            <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;"><i class="fas fa-calendar-week"></i> Days of Week</label>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px;">
              <label style="display: flex; align-items: center; padding: 8px; background: #f3f4f6; border-radius: 4px; cursor: pointer;">
                <input type="checkbox" name="days_of_week[]" value="Monday" style="margin-right: 6px;"> Mon
              </label>
              <label style="display: flex; align-items: center; padding: 8px; background: #f3f4f6; border-radius: 4px; cursor: pointer;">
                <input type="checkbox" name="days_of_week[]" value="Tuesday" style="margin-right: 6px;"> Tue
              </label>
              <label style="display: flex; align-items: center; padding: 8px; background: #f3f4f6; border-radius: 4px; cursor: pointer;">
                <input type="checkbox" name="days_of_week[]" value="Wednesday" style="margin-right: 6px;"> Wed
              </label>
              <label style="display: flex; align-items: center; padding: 8px; background: #f3f4f6; border-radius: 4px; cursor: pointer;">
                <input type="checkbox" name="days_of_week[]" value="Thursday" style="margin-right: 6px;"> Thu
              </label>
              <label style="display: flex; align-items: center; padding: 8px; background: #f3f4f6; border-radius: 4px; cursor: pointer;">
                <input type="checkbox" name="days_of_week[]" value="Friday" style="margin-right: 6px;"> Fri
              </label>
              <label style="display: flex; align-items: center; padding: 8px; background: #f3f4f6; border-radius: 4px; cursor: pointer;">
                <input type="checkbox" name="days_of_week[]" value="Saturday" style="margin-right: 6px;"> Sat
              </label>
              <label style="display: flex; align-items: center; padding: 8px; background: #f3f4f6; border-radius: 4px; cursor: pointer;">
                <input type="checkbox" name="days_of_week[]" value="Sunday" style="margin-right: 6px;"> Sun
              </label>
            </div>
          </div>
          
          <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;"><i class="fas fa-clock"></i> Start Time *</label>
            <input type="time" name="start_time" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
          </div>
          
          <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151;"><i class="fas fa-power-off"></i> Status *</label>
            <select name="status" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
          
          <div style="display: flex; gap: 10px;">
            <button type="button" onclick="closeAutomationModal()" style="flex: 1; padding: 12px; background: #6b7280; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 600;">
              <i class="fas fa-times"></i> Cancel
            </button>
            <button type="submit" style="flex: 1; padding: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 600;">
              <i class="fas fa-check"></i> Create Rule
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    const toggleBtn = document.getElementById('menu-toggle');
    const sidebar = document.getElementById('sidebar');
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('collapsed');
    });

    function toggleSubmenu(submenu) {
      if (submenu.classList.contains("show")) {
        submenu.style.maxHeight = null;
        submenu.classList.remove("show");
      } else {
        submenu.style.maxHeight = submenu.scrollHeight + "px";
        submenu.classList.add("show");
      }
    }

    function handleEmployeesClick(event) {
      const caretClicked = event.target.classList.contains('fa-caret-down');
      const submenu = document.getElementById("record-submenu");
      if (caretClicked) {
        event.preventDefault();
        toggleSubmenu(submenu);
      } else {
        window.location.href = "record.php";
      }
    }

    function handleTransportationClick(event) {
      const caretClicked = event.target.classList.contains('fa-caret-down');
      const submenu = document.getElementById("transportation-submenu");
      if (caretClicked) {
        event.preventDefault();
        toggleSubmenu(submenu);
      } else {
        window.location.href = "transportation.php";
      }
    }

    // Auto-expand transportation submenu
    window.onload = () => {
      const transportSubmenu = document.getElementById("transportation-submenu");
      transportSubmenu.classList.add("show");
      transportSubmenu.style.maxHeight = transportSubmenu.scrollHeight + "px";
    }
    
    // Modal functions
    function openAutomationModal() {
      document.getElementById('automationModal').style.display = 'flex';
      document.body.style.overflow = 'hidden';
    }
    
    function closeAutomationModal() {
      document.getElementById('automationModal').style.display = 'none';
      document.body.style.overflow = 'auto';
    }
    
    // Toggle days of week visibility based on frequency
    function toggleDaysOfWeek() {
      const frequency = document.getElementById('frequency').value;
      const daysContainer = document.getElementById('daysOfWeekContainer');
      
      if (frequency === 'weekly') {
        daysContainer.style.display = 'block';
      } else {
        daysContainer.style.display = 'none';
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
</body>
</html>
