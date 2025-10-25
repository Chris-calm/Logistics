
<?php
session_start();

// Default fallback if session is empty
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Unknown User';
$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'Unknown Role';
$profile_pic = !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg';

// Database Connection
$servername = "localhost";
$db_username = "root";
$password = "";
$dbname = "logistics2";

$conn = new mysqli($servername, $db_username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch all trips with driver and vehicle information
$sql = "SELECT t.*, d.name as driver_name, v.plate_no, v.model 
        FROM trips t 
        LEFT JOIN drivers d ON t.driver_id = d.driver_id 
        LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id 
        ORDER BY t.trip_date DESC, t.trip_time DESC";
$result = $conn->query($sql);

// Fetch drivers for dropdown
$drivers_sql = "SELECT driver_id, name FROM drivers ORDER BY name";
$drivers_result = $conn->query($drivers_sql);

// Fetch vehicles for dropdown
$vehicles_sql = "SELECT vehicle_id, plate_no, model FROM vehicles ORDER BY plate_no";
$vehicles_result = $conn->query($vehicles_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link rel="stylesheet" href="css/app.css">

  <style>
    .content-area {
      margin-left: 250px;
      padding: 20px;
      margin-top: 70px;
    }
    
    .alert {
      padding: 15px;
      margin-bottom: 20px;
      border-radius: 5px;
      font-weight: 500;
    }
    
    .alert-success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    
    .alert-error {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }
    
    .trips-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }
    
    .btn-add {
      background: #4CAF50;
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
    }
    
    .btn-add:hover {
      background: #45a049;
    }
    
    .trips-table {
      width: 100%;
      background: white;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .trips-table table {
      width: 100%;
      border-collapse: collapse;
    }
    
    .trips-table th {
      background: #f5f5f5;
      padding: 12px;
      text-align: left;
      font-weight: 600;
      border-bottom: 2px solid #ddd;
    }
    
    .trips-table td {
      padding: 12px;
      border-bottom: 1px solid #eee;
    }
    
    .trips-table tr:hover {
      background: #f9f9f9;
    }
    
    .status-badge {
      padding: 4px 8px;
      border-radius: 4px;
      font-size: 12px;
      font-weight: 500;
    }
    
    .status-completed { background: #d4edda; color: #155724; }
    .status-ongoing { background: #d1ecf1; color: #0c5460; }
    .status-scheduled { background: #fff3cd; color: #856404; }
    .status-cancelled { background: #f8d7da; color: #721c24; }
    
    .action-btns button {
      padding: 5px 10px;
      margin: 0 2px;
      border: none;
      border-radius: 3px;
      cursor: pointer;
      font-size: 12px;
    }
    
    .btn-edit {
      background: #2196F3;
      color: white;
    }
    
    .btn-delete {
      background: #f44336;
      color: white;
    }
    
    .btn-edit:hover { background: #0b7dda; }
    .btn-delete:hover { background: #da190b; }
    
    /* Modal Styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
    }
    
    .modal-content {
      background: white;
      margin: 5% auto;
      padding: 30px;
      border-radius: 8px;
      width: 90%;
      max-width: 600px;
      position: relative;
    }
    
    .close {
      position: absolute;
      right: 20px;
      top: 15px;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
      color: #aaa;
    }
    
    .close:hover { color: #000; }
    
    .form-group {
      margin-bottom: 15px;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 5px;
      font-weight: 500;
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 8px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-size: 14px;
    }
    
    .form-actions {
      display: flex;
      gap: 10px;
      justify-content: flex-end;
      margin-top: 20px;
    }
    
    .btn-submit {
      background: #4CAF50;
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
    }
    
    .btn-cancel {
      background: #757575;
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
    }
    
    .btn-submit:hover { background: #45a049; }
    .btn-cancel:hover { background: #616161; }
  </style>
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
      <img src="profile.jpg" alt="User" class="profile-pic" />
    </div>
  </header>

  <!-- Sidebar -->
  <div class="sidebar" id="sidebar">
    <div class="nav-links">
      <a href="index.php" >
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

      <a href="Fleet&Dispatch.php" class="active">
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

  <!-- Content Area -->
  <div class="content-area">
    <?php if (isset($_SESSION['message'])): ?>
      <div class="alert alert-<?= $_SESSION['message_type'] ?>">
        <?= htmlspecialchars($_SESSION['message']) ?>
      </div>
      <?php 
      unset($_SESSION['message']);
      unset($_SESSION['message_type']);
      ?>
    <?php endif; ?>
    
    <div class="trips-header">
      <h2>Fleet & Dispatch - Trip Management</h2>
      <button class="btn-add" onclick="openModal('add')"><i class="fas fa-plus"></i> Add New Trip</button>
    </div>
    
    <div class="trips-table">
      <table>
        <thead>
          <tr>
            <th>Trip ID</th>
            <th>Driver</th>
            <th>Vehicle</th>
            <th>Destination</th>
            <th>Date</th>
            <th>Time</th>
            <th>Status</th>
            <th>Distance (km)</th>
            <th>Fuel Used (L)</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
              <tr>
                <td><?= $row['trip_id'] ?></td>
                <td><?= htmlspecialchars($row['driver_name'] ?? 'N/A') ?></td>
                <td><?= htmlspecialchars($row['plate_no'] ?? 'N/A') ?> - <?= htmlspecialchars($row['model'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['destination']) ?></td>
                <td><?= $row['trip_date'] ?></td>
                <td><?= $row['trip_time'] ?></td>
                <td>
                  <span class="status-badge status-<?= $row['status'] ?>">
                    <?= ucfirst($row['status']) ?>
                  </span>
                </td>
                <td><?= $row['distance_km'] ?? 'N/A' ?></td>
                <td><?= $row['fuel_used'] ?? 'N/A' ?></td>
                <td class="action-btns">
                  <button class="btn-edit" onclick='editTrip(<?= json_encode($row) ?>)'>
                    <i class="fas fa-edit"></i> Edit
                  </button>
                  <button class="btn-delete" onclick="deleteTrip(<?= $row['trip_id'] ?>)">
                    <i class="fas fa-trash"></i> Delete
                  </button>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="10" style="text-align: center; padding: 20px;">No trips found</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Modal for Add/Edit Trip -->
  <div id="tripModal" class="modal">
    <div class="modal-content">
      <span class="close" onclick="closeModal()">&times;</span>
      <h2 id="modalTitle">Add New Trip</h2>
      <form id="tripForm" method="POST" action="trip_crud.php">
        <input type="hidden" id="action" name="action" value="add">
        <input type="hidden" id="trip_id" name="trip_id">
        
        <div class="form-group">
          <label>Driver *</label>
          <select id="driver_id" name="driver_id" required>
            <option value="">Select Driver</option>
            <?php 
            $drivers_result->data_seek(0);
            while($driver = $drivers_result->fetch_assoc()): 
            ?>
              <option value="<?= $driver['driver_id'] ?>"><?= htmlspecialchars($driver['name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        
        <div class="form-group">
          <label>Vehicle *</label>
          <select id="vehicle_id" name="vehicle_id" required>
            <option value="">Select Vehicle</option>
            <?php 
            $vehicles_result->data_seek(0);
            while($vehicle = $vehicles_result->fetch_assoc()): 
            ?>
              <option value="<?= $vehicle['vehicle_id'] ?>"><?= htmlspecialchars($vehicle['plate_no']) ?> - <?= htmlspecialchars($vehicle['model']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        
        <div class="form-group">
          <label>Destination *</label>
          <input type="text" id="destination" name="destination" required>
        </div>
        
        <div class="form-group">
          <label>Trip Date *</label>
          <input type="date" id="trip_date" name="trip_date" required>
        </div>
        
        <div class="form-group">
          <label>Trip Time *</label>
          <input type="time" id="trip_time" name="trip_time" required>
        </div>
        
        <div class="form-group">
          <label>Status *</label>
          <select id="status" name="status" required>
            <option value="scheduled">Scheduled</option>
            <option value="ongoing">Ongoing</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        
        <div class="form-group">
          <label>Distance (km)</label>
          <input type="number" step="0.01" id="distance_km" name="distance_km">
        </div>
        
        <div class="form-group">
          <label>Fuel Used (Liters)</label>
          <input type="number" step="0.01" id="fuel_used" name="fuel_used">
        </div>
        
        <div class="form-actions">
          <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
          <button type="submit" class="btn-submit">Save Trip</button>
        </div>
      </form>
    </div>
  </div>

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
        window.location.href = "records.php";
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

    // Modal functions
    function openModal(mode, data = null) {
      const modal = document.getElementById('tripModal');
      const form = document.getElementById('tripForm');
      const modalTitle = document.getElementById('modalTitle');
      
      form.reset();
      
      if (mode === 'add') {
        modalTitle.textContent = 'Add New Trip';
        document.getElementById('action').value = 'add';
        document.getElementById('trip_id').value = '';
      } else if (mode === 'edit' && data) {
        modalTitle.textContent = 'Edit Trip';
        document.getElementById('action').value = 'edit';
        document.getElementById('trip_id').value = data.trip_id;
        document.getElementById('driver_id').value = data.driver_id;
        document.getElementById('vehicle_id').value = data.vehicle_id;
        document.getElementById('destination').value = data.destination;
        document.getElementById('trip_date').value = data.trip_date;
        document.getElementById('trip_time').value = data.trip_time;
        document.getElementById('status').value = data.status;
        document.getElementById('distance_km').value = data.distance_km || '';
        document.getElementById('fuel_used').value = data.fuel_used || '';
      }
      
      modal.style.display = 'block';
    }

    function closeModal() {
      document.getElementById('tripModal').style.display = 'none';
    }

    function editTrip(data) {
      openModal('edit', data);
    }

    function deleteTrip(tripId) {
      if (confirm('Are you sure you want to delete this trip?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'trip_crud.php';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'trip_id';
        idInput.value = tripId;
        
        form.appendChild(actionInput);
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
      }
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
      const modal = document.getElementById('tripModal');
      if (event.target == modal) {
        closeModal();
      }
    }
  </script>
</body>
</html>
<?php
// Close database connection
$conn->close();
?>