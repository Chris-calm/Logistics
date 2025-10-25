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
      <h2>📊 Reports</h2>
      <p>Generate analytical reports and summaries.</p>

      <!-- Trip Summary Report -->
      <div class="report-section">
        <h3>✅ Trip Summary Report</h3>
        <table class="report-table">
          <thead>
            <tr>
              <th>Total Trips</th>
              <th>Success Rate</th>
              <th>Fuel Cost</th>
              <th>Total Distance</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>1,200</td>
              <td>97%</td>
              <td>₱145,000</td>
              <td>82,000 km</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Driver Performance Report -->
      <div class="report-section">
        <h3>🧾 Driver Performance Report</h3>
        <table class="report-table">
          <thead>
            <tr>
              <th>Driver</th>
              <th>On-Time Rate</th>
              <th>Fuel Efficiency (km/L)</th>
              <th>Incidents</th>
              <th>Feedback Rating</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Juan Dela Cruz</td>
              <td>95%</td>
              <td>12.5</td>
              <td>1</td>
              <td>4.8⭐</td>
            </tr>
            <tr>
              <td>Maria Santos</td>
              <td>92%</td>
              <td>11.2</td>
              <td>0</td>
              <td>4.9⭐</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Cost Analysis Report -->
      <div class="report-section">
        <h3>⛽ Cost Analysis Report</h3>
        <table class="report-table">
          <thead>
            <tr>
              <th>Month</th>
              <th>Estimated Cost</th>
              <th>Actual Cost</th>
              <th>Difference</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>September</td>
              <td>₱120,000</td>
              <td>₱125,000</td>
              <td class="negative">-₱5,000</td>
            </tr>
            <tr>
              <td>October</td>
              <td>₱130,000</td>
              <td>₱128,000</td>
              <td class="positive">₱2,000</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Graphs & Charts -->
      <div class="report-section chart-area">
        <h3>📈 Monthly Statistics</h3>
        <div class="chart-container">
          <canvas id="monthlyTripsChart"></canvas>
        </div>
      </div>

      <!-- Download Center -->
      <div class="report-section">
        <h3>⬇️ Download Center</h3>
        <div class="download-buttons">
          <button class="pdf-btn"><i class="fas fa-file-pdf"></i> Export as PDF</button>
          <button class="csv-btn"><i class="fas fa-file-csv"></i> Export as CSV</button>
          <button class="excel-btn"><i class="fas fa-file-excel"></i> Export as Excel</button>
        </div>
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

// Chart.js example
const ctx = document.getElementById('monthlyTripsChart');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct'],
        datasets: [{
          label: 'Trips Completed',
          data: [120, 150, 170, 130, 160, 180, 210, 190, 175, 200],
          backgroundColor: 'rgba(54, 162, 235, 0.6)',
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });
    }

</script>
</body>
</html> 