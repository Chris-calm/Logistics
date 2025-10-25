<?php
session_start();

// Default fallback if session is empty
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown User';
$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'Unknown Role';
$profile_pic = !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link rel="stylesheet" href="css/app.css">

  <!-- Chart.js CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
<!--profile-->
 <div class="profile-dropdown">
  <img 
    src="<?= !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg'; ?>" 
    alt="User" 
    class="profile-pic" 
    id="profilePic"
  >

  <div class="dropdown-menu" id="profileMenu">
    <div class="profile-info">
      <strong><?= htmlspecialchars($_SESSION['username']); ?></strong><br>
      <small><?= ucfirst($_SESSION['role']); ?></small>
    </div>
    <hr>
    <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
    <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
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

      <div class="submenu active" id="record-submenu">
        <a href="employees.php"><i class="fas fa-users"></i> <span>Employees</span></a>
        <a href="safety.php"><i class="fas fa-shield-alt"></i> <span>Safety</span></a>
        <a href="reports.php"><i class="fas fa-chart-line"></i> <span>Reports</span></a>
      </div>

      <a href="Fleet&Dispatch.php">
        <i class="fas fa-truck"></i> <span>Fleet & Dispatch</span>
      </a>

      <a href="transportation.php">
        <i class="fas fa-route"></i> <span>Transportation</span>
      </a>

      <a href="create-user.php">
        <i class="fas fa-user-plus"></i> <span>Create User</span>
      </a>
    </div>
    
    <a href="../logout.php" class="logout">
        <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
      </a>
  </div>

  <!-- Main Content -->
  <div class="box-container">
    <div class="content-box">
      <h2>🛡️ Safety</h2>
      <p>Monitor incidents, compliance, and safety training.</p>

      <!-- Incident Log Table -->
      <div class="table-container">
        <h3>Incident Log</h3>
        <div class="table-actions">
          <button class="add-btn"><i class="fas fa-plus-circle"></i> Add Incident</button>
          <input type="text" placeholder="Search by driver or vehicle" class="search-input"/>
        </div>

        <table class="report-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Driver</th>
              <th>Vehicle</th>
              <th>Description</th>
              <th>Severity</th>
              <th>Resolution</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>2025-10-01</td>
              <td>Juan Dela Cruz</td>
              <td>Truck #12</td>
              <td>Minor scratch on vehicle door</td>
              <td><span class="severity-low">Low</span></td>
              <td>Repaired</td>
              <td>
                <button class="edit-btn"><i class="fas fa-edit"></i></button>
                <button class="delete-btn"><i class="fas fa-trash"></i></button>
                <button class="view-btn"><i class="fas fa-eye"></i></button>
              </td>
            </tr>
            <tr>
              <td>2025-09-25</td>
              <td>Maria Santos</td>
              <td>Van #7</td>
              <td>Speeding violation</td>
              <td><span class="severity-high">High</span></td>
              <td>Warning issued</td>
              <td>
                <button class="edit-btn"><i class="fas fa-edit"></i></button>
                <button class="delete-btn"><i class="fas fa-trash"></i></button>
                <button class="view-btn"><i class="fas fa-eye"></i></button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Add New Incident Report Section -->
      <div class="incident-form-section">
        <h3>Add New Incident Report</h3>
        <p>Form to report accidents, violations, or near misses. (Coming soon)</p>
      </div>

      <!-- Safety Training Records -->
      <div class="training-section">
        <h3>Safety Training Records</h3>
        <p>Track which employees have completed safety trainings.</p>
      </div>

      <!-- Safety Alerts -->
      <div class="alerts-section">
        <h3>⚠️ Safety Alerts</h3>
        <p>Displays vehicles or drivers flagged for review.</p>
      </div>
    </div>
  </div>

   <!-- JS Functions -->
    <script>
  //profile
   document.addEventListener('DOMContentLoaded', function() {
  const profilePic = document.getElementById('profilePic');
  const profileMenu = document.getElementById('profileMenu');

  profilePic.addEventListener('click', function(e) {
    e.stopPropagation();
    profileMenu.classList.toggle('show');
  });

  document.addEventListener('click', function() {
    profileMenu.classList.remove('show');
  });
});
</script>
   <script>
    //Sidebar toggle
    const toggleBtn = document.getElementById('menu-toggle');
    const sidebar = document.getElementById('sidebar');
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('collapsed');
    });

    // Submenu toggle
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

    window.onload = () => {
      const submenu = document.getElementById("record-submenu");
      const path = window.location.pathname;

      if (path.endsWith("safety.php") || path.endsWith("reports.php") || path.endsWith("employees.php")) {
        submenu.classList.add("show");
        submenu.style.maxHeight = submenu.scrollHeight + "px";
      }
    }

</script>
</body>
</html>