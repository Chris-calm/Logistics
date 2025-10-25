<?php
// start session BEFORE any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- DATABASE CONNECTION ---
$servername = "localhost";
$usernameDb = "root";
$passwordDb = "";
$dbname = "logistics2";

$conn = new mysqli($servername, $usernameDb, $passwordDb, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// --- Safe session variables (avoid warnings) ---
$session_username = $_SESSION['username'] ?? null;
$session_role     = $_SESSION['role'] ?? null;
$session_profile  = $_SESSION['profile_pic'] ?? null; // filename if stored in session

// --- FILTER HANDLING ---
$where = [];
if (!empty($_GET['search'])) {
  $search = $conn->real_escape_string($_GET['search']);
  $where[] = "(t.destination LIKE '%$search%' 
               OR v.model LIKE '%$search%' 
               OR d.name LIKE '%$search%')";
}
if (!empty($_GET['driver'])) {
  $driver = $conn->real_escape_string($_GET['driver']);
  $where[] = "d.name LIKE '%$driver%'";
}
if (!empty($_GET['vehicle'])) {
  $vehicle = $conn->real_escape_string($_GET['vehicle']);
  $where[] = "v.model LIKE '%$vehicle%'";
}
if (!empty($_GET['date'])) {
  $date = $conn->real_escape_string($_GET['date']);
  $where[] = "t.trip_date = '$date'";
}

$whereSQL = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// --- MAIN QUERY ---
$sql = "
  SELECT 
    t.trip_id, 
    t.destination, 
    t.trip_date, 
    t.trip_time,
    t.status, 
    t.distance_km, 
    t.fuel_used,
    d.name AS driver_name,
    v.model AS vehicle_model
  FROM trips t
  LEFT JOIN drivers d ON t.driver_id = d.driver_id
  LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
  $whereSQL
  ORDER BY t.trip_date DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Trip Records</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link rel="stylesheet" href="css/app.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

  <!-- Topbar -->
  <header class="topbar">
    <div class="logo">
      <a href="index.php"><img src="img/logo.png" alt="logo"></a>
    </div>
    <div class="menu-toggle" id="menu-toggle"><i class="fas fa-bars"></i></div>

    <div class="search-box">
      <form method="GET" action="">
        <input type="text" name="search" placeholder="Search anything..." />
        <button type="submit"><i class="fas fa-search"></i></button>
      </form>
    </div>

    <!-- profile: only show username/profile if logged in -->
    <div class="profile-dropdown">
      <?php
        // decide profile image path safely
        $profile_img_path = 'img/default-profile.jpg';
        if (!empty($session_profile)) {
            // if you store the filename in session, adjust folder as needed (uploads/)
            $profile_img_path = 'uploads/' . htmlspecialchars($session_profile);
        }
      ?>
      <img 
        src="<?= $profile_img_path ?>" 
        alt="User" 
        class="profile-pic" 
        id="profilePic"
      >

      <div class="dropdown-menu" id="profileMenu">
        <?php if ($session_username): ?>
          <div class="profile-info">
            <strong><?= htmlspecialchars($session_username) ?></strong><br>
            <small><?= htmlspecialchars(ucfirst($session_role ?? 'user')) ?></small>
          </div>
          <hr style="margin:0;border-color:#3a3b3c;">
          <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
          <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        <?php else: ?>
          <!-- If no session, show login link (prevents exposing admin options) -->
          <div class="profile-info">
            <strong>Not logged in</strong><br>
            <small>Please <a href="../login.php" style="color:#9fa3a7;text-decoration:underline;">login</a></small>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- Sidebar -->
  <div class="sidebar" id="sidebar">
    <div class="nav-links">
      <a href="index.php"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a>

      <a href="records.php" class="menu-link active" onclick="handleEmployeesClick(event)">
        <i class="fas fa-users"></i> <span>Record</span>
        <i class="fas fa-caret-down caret"></i>
      </a>

      <div class="submenu" id="record-submenu">
        <a href="employees.php"><i class="fas fa-users"></i> <span>Employees</span></a>
        <a href="safety.php"><i class="fas fa-shield-alt"></i> <span>Safety</span></a>
        <a href="reports.php"><i class="fas fa-chart-line"></i> <span>Reports</span></a>
      </div>

      <a href="Fleet&Dispatch.php"><i class="fas fa-truck"></i> <span>Fleet & Dispatch</span></a>
      <a href="transportation.php"><i class="fas fa-route"></i> <span>Transportation</span></a>
      <a href="create-user.php"><i class="fas fa-user-plus"></i> <span>Create User</span></a>
    </div>
    <a href="../logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
  </div>

  <!-- Main content -->
  <div class="box-container">
    <div class="records-container">
      <h2>Trip Records</h2>

      <!-- Filters -->
      <form method="GET" class="filter-bar">
        <input type="text" name="search" placeholder="Search destination or origin" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        <input type="text" name="driver" placeholder="Driver" value="<?= htmlspecialchars($_GET['driver'] ?? '') ?>">
        <input type="text" name="vehicle" placeholder="Vehicle" value="<?= htmlspecialchars($_GET['vehicle'] ?? '') ?>">
        <input type="date" name="date" value="<?= htmlspecialchars($_GET['date'] ?? '') ?>">
        <button type="submit">Filter</button>
        <a href="records.php">Reset</a>
      </form>

      <!-- Export Buttons -->
      <div class="export-buttons">
        <a href="export_pdf.php" class="pdf"><i class="fas fa-file-pdf"></i> Export PDF</a>
        <a href="export_csv.php" class="csv"><i class="fas fa-file-csv"></i> Export CSV</a>
      </div>

      <!-- Table -->
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Destination</th>
            <th>Vehicle</th>
            <th>Driver</th>
            <th>Distance (km)</th>
            <th>Fuel Used</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
              <tr>
                <td><?= htmlspecialchars($row['trip_date']) ?></td>
                <td><?= htmlspecialchars($row['destination']) ?></td>
                <td><?= htmlspecialchars($row['vehicle_model']) ?></td>
                <td><?= htmlspecialchars($row['driver_name']) ?></td>
                <td><?= htmlspecialchars($row['distance_km']) ?></td>
                <td><?= htmlspecialchars($row['fuel_used']) ?> L</td>
                <td>
                  <span class="status <?= strtolower(htmlspecialchars($row['status'])) ?>">
                    <?= ucfirst(htmlspecialchars($row['status'])) ?>
                  </span>
                </td>
                <td>
                  <i class="fas fa-eye" style="cursor:pointer;" onclick="openModal(<?= (int)$row['trip_id'] ?>)"></i>
                  <i class="fas fa-edit"></i>
                  <i class="fas fa-trash-alt"></i>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="8" style="text-align:center;">No records found</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Dynamic Modal -->
  <div class="modal" id="recordModal">
    <div class="modal-content">
      <button class="close-modal" onclick="closeModal()">×</button>
      <h3>Trip Details</h3>
      <div id="modalBody">
        <p>Loading...</p>
      </div>
    </div>
  </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const profilePic = document.getElementById('profilePic');
  const profileMenu = document.getElementById('profileMenu');

  if (profilePic && profileMenu) {
    profilePic.addEventListener('click', function(e) {
      e.stopPropagation();
      profileMenu.classList.toggle('show');
    });

    document.addEventListener('click', function() {
      profileMenu.classList.remove('show');
    });
  }
});
</script>

  <script>
    // Sidebar toggle
    const toggleBtn = document.getElementById('menu-toggle');
    const sidebar = document.getElementById('sidebar');
    if (toggleBtn && sidebar) {
      toggleBtn.addEventListener('click', () => sidebar.classList.toggle('collapsed'));
    }

    // Submenu toggle
    function toggleSubmenu(submenu) {
      submenu.classList.toggle("show");
      submenu.style.maxHeight = submenu.classList.contains("show") ? submenu.scrollHeight + "px" : null;
    }

    function handleEmployeesClick(event) {
      const caretClicked = event.target.classList.contains('fa-caret-down');
      const submenu = document.getElementById("record-submenu");
      if (caretClicked) event.preventDefault(), toggleSubmenu(submenu);
    }

    // Modal JS
    function openModal(tripId) {
      const modal = document.getElementById('recordModal');
      const modalBody = document.getElementById('modalBody');
      modal.style.display = 'block';
      modalBody.innerHTML = '<p>Loading...</p>';

      fetch(`get_trip_details.php?trip_id=${tripId}`)
        .then(res => res.json())
        .then(data => {
          if (data.error) {
            modalBody.innerHTML = `<p>${data.error}</p>`;
          } else {
            modalBody.innerHTML = `
              <p><strong>Date:</strong> ${data.trip_date}</p>
              <p><strong>Time:</strong> ${data.trip_time}</p>
              <p><strong>Driver:</strong> ${data.driver_name}</p>
              <p><strong>Vehicle:</strong> ${data.vehicle_model}</p>
              <p><strong>Destination:</strong> ${data.destination}</p>
              <p><strong>Distance:</strong> ${data.distance_km} km</p>
              <p><strong>Fuel Used:</strong> ${data.fuel_used} L</p>
              <p><strong>Status:</strong> ${data.status}</p>
            `;
          }
        })
        .catch(() => modalBody.innerHTML = '<p>Error loading data.</p>');
    }

    function closeModal() {
      document.getElementById('recordModal').style.display = 'none';
    }

    window.onclick = e => {
      const modal = document.getElementById('recordModal');
      if (e.target === modal) modal.style.display = 'none';
    };
  </script>
</body>
</html>
