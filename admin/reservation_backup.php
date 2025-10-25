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

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build SQL query with filters
$sql = "SELECT t.*, d.name as driver_name, v.plate_no, v.model, v.type as vehicle_type
        FROM trips t
        LEFT JOIN drivers d ON t.driver_id = d.driver_id
        LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
        WHERE 1=1";

if ($status_filter !== 'all') {
    $sql .= " AND t.status = '" . $conn->real_escape_string($status_filter) . "'";
}

if (!empty($date_from)) {
    $sql .= " AND t.trip_date >= '" . $conn->real_escape_string($date_from) . "'";
}

if (!empty($date_to)) {
    $sql .= " AND t.trip_date <= '" . $conn->real_escape_string($date_to) . "'";
}

if (!empty($search)) {
    $search_term = $conn->real_escape_string($search);
    $sql .= " AND (t.destination LIKE '%$search_term%' OR d.name LIKE '%$search_term%' OR v.plate_no LIKE '%$search_term%')";
}

$sql .= " ORDER BY t.trip_date DESC, t.trip_time DESC";

$result = $conn->query($sql);

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_trips,
    SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status='ongoing' THEN 1 ELSE 0 END) as ongoing,
    SUM(CASE WHEN status='scheduled' THEN 1 ELSE 0 END) as scheduled,
    SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) as cancelled,
    SUM(distance_km) as total_distance,
    SUM(fuel_used) as total_fuel
    FROM trips";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Default profile pic
$profile_pic = !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Transportation Log - Admin Dashboard</title>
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
        <a href="trip-automation.php"><i class="fas fa-robot"></i> <span>Trip Automation</span></a>
        <a href="reservation.php" class="active"><i class="fas fa-clipboard-list"></i> <span>Transportation Log</span></a>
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
    <h2><i class="fas fa-clipboard-list"></i> Transportation Log</h2>
    
    <!-- Statistics Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;">
      <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 10px; color: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
          <div>
            <p style="margin: 0; font-size: 14px; opacity: 0.9;">Total Trips</p>
            <h3 style="margin: 5px 0 0 0; font-size: 32px;"><?= number_format($stats['total_trips']) ?></h3>
          </div>
          <i class="fas fa-route" style="font-size: 40px; opacity: 0.3;"></i>
        </div>
      </div>
      
      <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 20px; border-radius: 10px; color: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
          <div>
            <p style="margin: 0; font-size: 14px; opacity: 0.9;">Completed</p>
            <h3 style="margin: 5px 0 0 0; font-size: 32px;"><?= number_format($stats['completed']) ?></h3>
          </div>
          <i class="fas fa-check-circle" style="font-size: 40px; opacity: 0.3;"></i>
        </div>
      </div>
      
      <div style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); padding: 20px; border-radius: 10px; color: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
          <div>
            <p style="margin: 0; font-size: 14px; opacity: 0.9;">Ongoing</p>
            <h3 style="margin: 5px 0 0 0; font-size: 32px;"><?= number_format($stats['ongoing']) ?></h3>
          </div>
          <i class="fas fa-truck-moving" style="font-size: 40px; opacity: 0.3;"></i>
        </div>
      </div>
      
      <div style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); padding: 20px; border-radius: 10px; color: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <div style="display: flex; justify-content: space-between; align-items: center;">
          <div>
            <p style="margin: 0; font-size: 14px; opacity: 0.9;">Total Distance</p>
            <h3 style="margin: 5px 0 0 0; font-size: 32px;"><?= number_format($stats['total_distance'] ?? 0) ?> km</h3>
          </div>
          <i class="fas fa-road" style="font-size: 40px; opacity: 0.3;"></i>
        </div>
      </div>
    </div>

    <!-- Filters and Search -->
    <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px;">
      <form method="GET" action="reservation.php" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end;">
        <div>
          <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151; font-size: 14px;"><i class="fas fa-filter"></i> Status</label>
          <select name="status" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All Status</option>
            <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
            <option value="ongoing" <?= $status_filter === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
            <option value="scheduled" <?= $status_filter === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
          </select>
        </div>
        
        <div>
          <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151; font-size: 14px;"><i class="fas fa-calendar"></i> Date From</label>
          <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
        </div>
        
        <div>
          <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151; font-size: 14px;"><i class="fas fa-calendar"></i> Date To</label>
          <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
        </div>
        
        <div>
          <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #374151; font-size: 14px;"><i class="fas fa-search"></i> Search</label>
          <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Destination, driver, vehicle..." style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px;">
        </div>
        
        <div style="display: flex; gap: 10px;">
          <button type="submit" style="flex: 1; padding: 10px 20px; background: #3b82f6; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px;">
            <i class="fas fa-filter"></i> Filter
          </button>
          <a href="reservation.php" style="flex: 1; padding: 10px 20px; background: #6b7280; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px; text-align: center; text-decoration: none; display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-redo"></i> Reset
          </a>
        </div>
      </form>
    </div>

    <!-- Transportation Log Table -->
    <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3 style="color: #1f2937; margin: 0;"><i class="fas fa-list"></i> Trip Records (<?= $result->num_rows ?>)</h3>
        <button onclick="window.print()" style="padding: 10px 20px; background: #10b981; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px;">
          <i class="fas fa-print"></i> Print Log
        </button>
      </div>
      
      <?php if ($result && $result->num_rows > 0): ?>
        <div style="overflow-x: auto;">
          <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
            <thead>
              <tr style="background: #f3f4f6; border-bottom: 2px solid #e5e7eb;">
                <th style="padding: 12px; text-align: left; font-weight: 600; color: #374151;">Trip ID</th>
                <th style="padding: 12px; text-align: left; font-weight: 600; color: #374151;">Date & Time</th>
                <th style="padding: 12px; text-align: left; font-weight: 600; color: #374151;">Route</th>
                <th style="padding: 12px; text-align: left; font-weight: 600; color: #374151;">Driver</th>
                <th style="padding: 12px; text-align: left; font-weight: 600; color: #374151;">Vehicle</th>
                <th style="padding: 12px; text-align: left; font-weight: 600; color: #374151;">Distance</th>
                <th style="padding: 12px; text-align: left; font-weight: 600; color: #374151;">Fuel Used</th>
                <th style="padding: 12px; text-align: left; font-weight: 600; color: #374151;">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php while($trip = $result->fetch_assoc()): ?>
                <tr style="border-bottom: 1px solid #e5e7eb; transition: background 0.2s;" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background='white'">
                  <td style="padding: 12px; color: #6b7280; font-weight: 600;">#<?= $trip['trip_id'] ?></td>
                  <td style="padding: 12px; color: #6b7280;">
                    <div><?= date('M d, Y', strtotime($trip['trip_date'])) ?></div>
                    <div style="font-size: 12px; color: #9ca3af;"><?= date('g:i A', strtotime($trip['trip_time'])) ?></div>
                  </td>
                  <td style="padding: 12px; color: #374151; font-weight: 500;">
                    <i class="fas fa-route" style="color: #3b82f6; margin-right: 5px;"></i>
                    <?= htmlspecialchars($trip['destination']) ?>
                  </td>
                  <td style="padding: 12px; color: #6b7280;">
                    <i class="fas fa-user" style="color: #8b5cf6; margin-right: 5px;"></i>
                    <?= htmlspecialchars($trip['driver_name'] ?? 'N/A') ?>
                  </td>
                  <td style="padding: 12px; color: #6b7280;">
                    <div><i class="fas fa-truck" style="color: #f59e0b; margin-right: 5px;"></i><?= htmlspecialchars($trip['plate_no'] ?? 'N/A') ?></div>
                    <div style="font-size: 12px; color: #9ca3af;"><?= htmlspecialchars($trip['model'] ?? '') ?></div>
                  </td>
                  <td style="padding: 12px; color: #6b7280;"><?= $trip['distance_km'] ? number_format($trip['distance_km'], 2) . ' km' : 'N/A' ?></td>
                  <td style="padding: 12px; color: #6b7280;"><?= $trip['fuel_used'] ? number_format($trip['fuel_used'], 2) . ' L' : 'N/A' ?></td>
                  <td style="padding: 12px;">
                    <?php
                    $status_colors = [
                      'completed' => 'background: #d4edda; color: #155724;',
                      'ongoing' => 'background: #d1ecf1; color: #0c5460;',
                      'scheduled' => 'background: #fff3cd; color: #856404;',
                      'cancelled' => 'background: #f8d7da; color: #721c24;'
                    ];
                    $status_style = $status_colors[$trip['status']] ?? 'background: #e5e7eb; color: #374151;';
                    ?>
                    <span style="padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600; <?= $status_style ?>">
                      <?= ucfirst($trip['status']) ?>
                    </span>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div style="text-align: center; padding: 60px; color: #6b7280;">
          <i class="fas fa-inbox" style="font-size: 64px; margin-bottom: 20px; opacity: 0.3;"></i>
          <h3 style="color: #9ca3af; font-weight: 400;">No transportation records found</h3>
          <p>Try adjusting your filters or search criteria</p>
        </div>
      <?php endif; ?>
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
  </script>
</body>
</html>
