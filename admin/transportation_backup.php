<?php
session_start();
include '../config.php';

// Handle Add Transportation Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_trip'])) {
    $driver_id = $_POST['driver_id'];
    $destination = $_POST['destination'];
    $trip_date = $_POST['trip_date'];
    $trip_time = $_POST['trip_time'];
    $status = $_POST['status'];
    $distance_km = !empty($_POST['distance_km']) ? $_POST['distance_km'] : null;
    $fuel_used = !empty($_POST['fuel_used']) ? $_POST['fuel_used'] : null;
    
    // Get vehicle_id from driver
    $vehicle_sql = "SELECT vehicle_id FROM drivers WHERE driver_id = ?";
    $stmt = $conn->prepare($vehicle_sql);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $vehicle_result = $stmt->get_result();
    $vehicle_id = $vehicle_result->fetch_assoc()['vehicle_id'] ?? null;
    
    $insert_sql = "INSERT INTO trips (driver_id, vehicle_id, destination, trip_date, trip_time, status, distance_km, fuel_used) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("iissssdd", $driver_id, $vehicle_id, $destination, $trip_date, $trip_time, $status, $distance_km, $fuel_used);
    
    if ($stmt->execute()) {
        header("Location: transportation.php?success=added");
        exit();
    } else {
        $error_message = "Error adding transportation: " . $conn->error;
    }
}

// Handle Update Transportation Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_trip'])) {
    $trip_id = $_POST['trip_id'];
    $driver_id = $_POST['driver_id'];
    $destination = $_POST['destination'];
    $trip_date = $_POST['trip_date'];
    $trip_time = $_POST['trip_time'];
    $status = $_POST['status'];
    $distance_km = !empty($_POST['distance_km']) ? $_POST['distance_km'] : null;
    $fuel_used = !empty($_POST['fuel_used']) ? $_POST['fuel_used'] : null;
    
    // Get vehicle_id from driver
    $vehicle_sql = "SELECT vehicle_id FROM drivers WHERE driver_id = ?";
    $stmt = $conn->prepare($vehicle_sql);
    $stmt->bind_param("i", $driver_id);
    $stmt->execute();
    $vehicle_result = $stmt->get_result();
    $vehicle_id = $vehicle_result->fetch_assoc()['vehicle_id'] ?? null;
    
    $update_sql = "UPDATE trips SET driver_id = ?, vehicle_id = ?, destination = ?, 
                   trip_date = ?, trip_time = ?, status = ?, distance_km = ?, fuel_used = ? WHERE trip_id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("iissssddi", $driver_id, $vehicle_id, $destination, $trip_date, $trip_time, $status, $distance_km, $fuel_used, $trip_id);
    
    if ($stmt->execute()) {
        header("Location: transportation.php?success=updated");
        exit();
    } else {
        $error_message = "Error updating transportation: " . $conn->error;
    }
}

// Handle Delete Transportation
if (isset($_GET['delete_trip'])) {
    $trip_id = $_GET['delete_trip'];
    $delete_sql = "DELETE FROM trips WHERE trip_id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $trip_id);
    
    if ($stmt->execute()) {
        header("Location: transportation.php?success=deleted");
        exit();
    } else {
        $error_message = "Error deleting transportation: " . $conn->error;
    }
}

// Fetch all drivers with their vehicles
$drivers_sql = "SELECT d.driver_id, d.name, v.model, v.plate_no, v.type 
                FROM drivers d 
                LEFT JOIN vehicles v ON d.vehicle_id = v.vehicle_id 
                ORDER BY d.name";
$drivers_result = $conn->query($drivers_sql);
$drivers = [];
if ($drivers_result && $drivers_result->num_rows > 0) {
    while ($row = $drivers_result->fetch_assoc()) {
        $drivers[] = $row;
    }
}

// Fetch ALL trips with vehicle and driver information (for CRUD operations)
$sql = "SELECT 
    t.trip_id,
    t.driver_id,
    t.vehicle_id,
    t.destination,
    t.status,
    t.trip_date,
    t.trip_time,
    t.distance_km,
    t.fuel_used,
    v.model AS vehicle_model,
    v.plate_no,
    v.type AS vehicle_type,
    d.name AS driver_name
FROM trips t
LEFT JOIN drivers d ON t.driver_id = d.driver_id
LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id
ORDER BY t.trip_date DESC, t.trip_time DESC";

$result = $conn->query($sql);
$trips = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $trips[] = $row;
    }
}

// Filter only ongoing/scheduled for display
$displayTrips = array_filter($trips, function($trip) {
    return in_array($trip['status'], ['ongoing', 'scheduled']);
});

// Get unique vehicle types for filter
$vehicle_types_sql = "SELECT DISTINCT v.type FROM vehicles v 
                      JOIN drivers d ON v.vehicle_id = d.vehicle_id 
                      JOIN trips t ON d.driver_id = t.driver_id 
                      WHERE t.status IN ('ongoing', 'scheduled')";
$vehicle_types_result = $conn->query($vehicle_types_sql);
$vehicle_types = [];
if ($vehicle_types_result && $vehicle_types_result->num_rows > 0) {
    while ($row = $vehicle_types_result->fetch_assoc()) {
        $vehicle_types[] = $row['type'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Transportation Management - Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link rel="stylesheet" href="css/app.css">

  <!-- Chart.js CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  
  <!-- Leaflet CSS for Maps -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  
  <!-- Leaflet Routing Machine CSS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css" />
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

      <a href="Fleet&Dispatch.php" >
        <i class="fas fa-truck"></i> <span>Fleet & Dispatch</span>
      </a>

      <a href="transportation.php" class="active menu-link" onclick="handleTransportationClick(event)">
        <i class="fas fa-route"></i> <span>Transportation</span>
        <i class="fas fa-caret-down caret"></i>
      </a>

      <div class="submenu" id="transportation-submenu">
        <a href="trip-automation.php"><i class="fas fa-robot"></i> <span>Trip Automation</span></a>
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


  <!-- Transportation Content -->
  <div class="transportation-content">
    <h2><i class="fas fa-truck-moving"></i> Transportation Management</h2>
    
    <!-- Filter Controls -->
    <div class="filter-controls">
      <button class="transportation-btn" onclick="openTransportationModal()">
        <i class="fas fa-truck-moving"></i> View Ongoing Vehicles
      </button>

      <button class="add-transportation-btn" onclick="openAddTransportationModal()">
        <i class="fas fa-plus-circle"></i> Add Transportation
      </button>
      
      <div class="filter-group">
        <label for="vehicleTypeFilter"><i class="fas fa-filter"></i> Filter by Vehicle Type:</label>
        <select id="vehicleTypeFilter" onchange="filterTrips()">
          <option value="all">All Vehicles</option>
          <?php foreach ($vehicle_types as $type): ?>
            <option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars($type) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      
      <div class="filter-group">
        <label for="statusFilter"><i class="fas fa-traffic-light"></i> Filter by Status:</label>
        <select id="statusFilter" onchange="filterTrips()">
          <option value="all">All Status</option>
          <option value="ongoing">Ongoing</option>
          <option value="scheduled">Scheduled</option>
        </select>
      </div>
      
      <button class="refresh-btn" onclick="location.reload()">
        <i class="fas fa-sync-alt"></i> Refresh
      </button>
    </div>

    <!-- Trip List -->
    <div class="trip-list">
      <h3><i class="fas fa-list"></i> Active Trips (<?= count($displayTrips) ?>)</h3>
      <div class="trip-cards" id="tripCards">
        <?php if (count($displayTrips) > 0): ?>
          <?php foreach ($displayTrips as $trip): ?>
            <div class="trip-card" 
                 data-vehicle-type="<?= htmlspecialchars($trip['vehicle_type']) ?>"
                 data-status="<?= htmlspecialchars($trip['status']) ?>"
                 data-trip-id="<?= $trip['trip_id'] ?>"
                 data-destination="<?= htmlspecialchars($trip['destination']) ?>">
              <div class="trip-header">
                <span class="trip-id">#<?= $trip['trip_id'] ?></span>
                <span class="status-badge status-<?= $trip['status'] ?>">
                  <?= ucfirst($trip['status']) ?>
                </span>
              </div>
              <div class="trip-details">
                <p><i class="fas fa-route"></i> <strong>Route:</strong> <?= htmlspecialchars($trip['destination']) ?></p>
                <p><i class="fas fa-truck"></i> <strong>Vehicle:</strong> <?= htmlspecialchars($trip['vehicle_model']) ?> (<?= htmlspecialchars($trip['plate_no']) ?>)</p>
                <p><i class="fas fa-tag"></i> <strong>Type:</strong> <?= htmlspecialchars($trip['vehicle_type']) ?></p>
                <p><i class="fas fa-user"></i> <strong>Driver:</strong> <?= htmlspecialchars($trip['driver_name']) ?></p>
                <p><i class="fas fa-calendar"></i> <strong>Date:</strong> <?= date('M d, Y', strtotime($trip['trip_date'])) ?> at <?= date('g:i A', strtotime($trip['trip_time'])) ?></p>
              </div>
              <div class="trip-actions">
                <button class="view-on-map-btn" onclick="openMapModal(<?= $trip['trip_id'] ?>, '<?= htmlspecialchars($trip['destination']) ?>')">
                  <i class="fas fa-map-marked-alt"></i> View Map
                </button>
                <button class="edit-trip-btn" onclick="openEditModal(<?= $trip['trip_id'] ?>)">
                  <i class="fas fa-edit"></i> Edit
                </button>
                <button class="delete-trip-btn" onclick="confirmDelete(<?= $trip['trip_id'] ?>, '<?= htmlspecialchars($trip['destination']) ?>')">
                  <i class="fas fa-trash"></i> Delete
                </button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
        <?php else: ?>
          <div class="no-trips">
            <i class="fas fa-info-circle"></i>
            <p>No active trips at the moment.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </div>

  <!-- Transportation Modal -->
  <div id="transportationModal" class="transportation-modal">
    <div class="modal-content-transport">
      <div class="modal-header-transport">
        <h2><i class="fas fa-truck-moving"></i> Ongoing Vehicles</h2>
        <span class="close-modal-transport" onclick="closeTransportationModal()">&times;</span>
      </div>
      
      <div class="modal-body-transport">
        <div class="vehicles-grid">
          <?php 
          // Filter only ongoing trips
          $ongoingTrips = array_filter($trips, function($trip) {
            return $trip['status'] === 'ongoing';
          });
          
          if (count($ongoingTrips) > 0): 
          ?>
            <?php foreach ($ongoingTrips as $trip): ?>
              <div class="vehicle-item">
                <div class="vehicle-icon">
                  <i class="fas fa-truck"></i>
                </div>
                <div class="vehicle-info">
                  <h4><?= htmlspecialchars($trip['vehicle_model']) ?></h4>
                  <p class="vehicle-plate"><?= htmlspecialchars($trip['plate_no']) ?></p>
                  <p class="vehicle-type"><i class="fas fa-tag"></i> <?= htmlspecialchars($trip['vehicle_type']) ?></p>
                  <p class="vehicle-driver"><i class="fas fa-user"></i> <?= htmlspecialchars($trip['driver_name']) ?></p>
                  <div class="vehicle-route">
                    <p><i class="fas fa-route" style="color: #3b82f6;"></i> <strong>Route:</strong></p>
                    <p style="font-size: 14px; margin-top: 5px;"><?= htmlspecialchars($trip['destination']) ?></p>
                  </div>
                  <div class="vehicle-status">
                    <span class="status-badge status-ongoing">
                      <i class="fas fa-circle"></i> ONGOING
                    </span>
                  </div>
                  <button class="track-vehicle-btn" onclick="trackVehicle(<?= $trip['trip_id'] ?>, '<?= htmlspecialchars($trip['destination']) ?>')">
                    <i class="fas fa-location-arrow"></i> Track on Map
                  </button>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="no-vehicles">
              <i class="fas fa-info-circle"></i>
              <p>No vehicles currently on the road.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Add Transportation Modal -->
  <div id="addTransportationModal" class="transportation-modal">
    <div class="modal-content-transport add-transport-modal">
      <div class="modal-header-transport">
        <h2><i class="fas fa-plus-circle"></i> Add New Transportation</h2>
        <span class="close-modal-transport" onclick="closeAddTransportationModal()">&times;</span>
      </div>
      
      <div class="modal-body-transport">
        <?php if (isset($_GET['success'])): ?>
          <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> 
            <?php 
              if ($_GET['success'] === 'added') echo 'Transportation added successfully!';
              elseif ($_GET['success'] === 'updated') echo 'Transportation updated successfully!';
              elseif ($_GET['success'] === 'deleted') echo 'Transportation deleted successfully!';
              else echo 'Operation completed successfully!';
            ?>
          </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
          <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?= $error_message ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="transportation.php" class="add-transport-form" id="addTransportForm">
          <input type="hidden" name="add_trip" value="1">
          
          <div class="form-row">
            <div class="form-group-full">
              <label for="driver_id"><i class="fas fa-user"></i> Select Driver & Vehicle *</label>
              <select name="driver_id" id="driver_id" required onchange="updateVehicleInfo()">
                <option value="">-- Select Driver --</option>
                <?php foreach ($drivers as $driver): ?>
                  <option value="<?= $driver['driver_id'] ?>" 
                          data-vehicle="<?= htmlspecialchars($driver['model']) ?>"
                          data-plate="<?= htmlspecialchars($driver['plate_no']) ?>"
                          data-type="<?= htmlspecialchars($driver['type']) ?>">
                    <?= htmlspecialchars($driver['name']) ?> 
                    <?php if ($driver['model']): ?>
                      - <?= htmlspecialchars($driver['model']) ?> (<?= htmlspecialchars($driver['plate_no']) ?>)
                    <?php endif; ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div id="vehicleInfo" class="vehicle-info-display"></div>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group-full">
              <label for="destination"><i class="fas fa-map-marker-alt"></i> Destination *</label>
              <input type="text" name="destination" id="destination" placeholder="e.g., Manila to Cebu City" required>
              <small style="color: #6b7280; font-size: 12px;">Enter full route (e.g., "Manila to Batangas")</small>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="trip_date"><i class="fas fa-calendar"></i> Trip Date *</label>
              <input type="date" name="trip_date" id="trip_date" required>
            </div>

            <div class="form-group">
              <label for="trip_time"><i class="fas fa-clock"></i> Trip Time *</label>
              <input type="time" name="trip_time" id="trip_time" required>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group-full">
              <label for="status"><i class="fas fa-traffic-light"></i> Status *</label>
              <select name="status" id="status" required>
                <option value="scheduled">Scheduled</option>
                <option value="ongoing">Ongoing</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="distance_km"><i class="fas fa-road"></i> Distance (KM)</label>
              <input type="number" name="distance_km" id="distance_km" step="0.01" min="0" placeholder="e.g., 120.50">
              <small style="color: #6b7280; font-size: 12px;">Optional - Leave blank if unknown</small>
            </div>

            <div class="form-group">
              <label for="fuel_used"><i class="fas fa-gas-pump"></i> Fuel Used (Liters)</label>
              <input type="number" name="fuel_used" id="fuel_used" step="0.01" min="0" placeholder="e.g., 25.75">
              <small style="color: #6b7280; font-size: 12px;">Optional - Leave blank if unknown</small>
            </div>
          </div>

          <div class="form-actions">
            <button type="button" class="btn-cancel" onclick="closeAddTransportationModal()">
              <i class="fas fa-times"></i> Cancel
            </button>
            <button type="submit" class="btn-submit-transport">
              <i class="fas fa-check"></i> Add Transportation
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Transportation Modal -->
  <div id="editTransportationModal" class="transportation-modal">
    <div class="modal-content-transport add-transport-modal">
      <div class="modal-header-transport">
        <h2><i class="fas fa-edit"></i> Edit Transportation</h2>
        <span class="close-modal-transport" onclick="closeEditModal()">&times;</span>
      </div>
      
      <div class="modal-body-transport">
        <form method="POST" action="transportation.php" class="add-transport-form" id="editTransportForm">
          <input type="hidden" name="update_trip" value="1">
          <input type="hidden" name="trip_id" id="edit_trip_id">
          
          <div class="form-row">
            <div class="form-group-full">
              <label for="edit_driver_id"><i class="fas fa-user"></i> Select Driver & Vehicle *</label>
              <select name="driver_id" id="edit_driver_id" required onchange="updateEditVehicleInfo()">
                <option value="">-- Select Driver --</option>
                <?php foreach ($drivers as $driver): ?>
                  <option value="<?= $driver['driver_id'] ?>" 
                          data-vehicle="<?= htmlspecialchars($driver['model']) ?>"
                          data-plate="<?= htmlspecialchars($driver['plate_no']) ?>"
                          data-type="<?= htmlspecialchars($driver['type']) ?>">
                    <?= htmlspecialchars($driver['name']) ?> 
                    <?php if ($driver['model']): ?>
                      - <?= htmlspecialchars($driver['model']) ?> (<?= htmlspecialchars($driver['plate_no']) ?>)
                    <?php endif; ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div id="editVehicleInfo" class="vehicle-info-display"></div>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group-full">
              <label for="edit_destination"><i class="fas fa-map-marker-alt"></i> Destination *</label>
              <input type="text" name="destination" id="edit_destination" required>
              <small style="color: #6b7280; font-size: 12px;">Enter full route (e.g., "Manila to Batangas")</small>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="edit_trip_date"><i class="fas fa-calendar"></i> Trip Date *</label>
              <input type="date" name="trip_date" id="edit_trip_date" required>
            </div>

            <div class="form-group">
              <label for="edit_trip_time"><i class="fas fa-clock"></i> Trip Time *</label>
              <input type="time" name="trip_time" id="edit_trip_time" required>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group-full">
              <label for="edit_status"><i class="fas fa-traffic-light"></i> Status *</label>
              <select name="status" id="edit_status" required>
                <option value="scheduled">Scheduled</option>
                <option value="ongoing">Ongoing</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="edit_distance_km"><i class="fas fa-road"></i> Distance (KM)</label>
              <input type="number" name="distance_km" id="edit_distance_km" step="0.01" min="0" placeholder="e.g., 120.50">
              <small style="color: #6b7280; font-size: 12px;">Optional - Leave blank if unknown</small>
            </div>

            <div class="form-group">
              <label for="edit_fuel_used"><i class="fas fa-gas-pump"></i> Fuel Used (Liters)</label>
              <input type="number" name="fuel_used" id="edit_fuel_used" step="0.01" min="0" placeholder="e.g., 25.75">
              <small style="color: #6b7280; font-size: 12px;">Optional - Leave blank if unknown</small>
            </div>
          </div>

          <div class="form-actions">
            <button type="button" class="btn-cancel" onclick="closeEditModal()">
              <i class="fas fa-times"></i> Cancel
            </button>
            <button type="submit" class="btn-submit-transport">
              <i class="fas fa-save"></i> Update Transportation
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Delete Confirmation Modal -->
  <div id="deleteConfirmModal" class="transportation-modal">
    <div class="modal-content-transport delete-modal">
      <div class="modal-header-transport delete-header">
        <h2><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h2>
        <span class="close-modal-transport" onclick="closeDeleteModal()">&times;</span>
      </div>
      
      <div class="modal-body-transport">
        <div class="delete-warning">
          <i class="fas fa-trash-alt"></i>
          <p>Are you sure you want to delete this transportation?</p>
          <div class="delete-trip-info">
            <p><strong>Route:</strong> <span id="delete_route"></span></p>
          </div>
          <p class="warning-text">This action cannot be undone!</p>
        </div>
        
        <div class="form-actions">
          <button type="button" class="btn-cancel" onclick="closeDeleteModal()">
            <i class="fas fa-times"></i> Cancel
          </button>
          <button type="button" class="btn-delete-confirm" onclick="deleteTrip()">
            <i class="fas fa-trash"></i> Yes, Delete
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Map Modal -->
  <div id="mapModal" class="transportation-modal">
    <div class="modal-content-transport map-modal">
      <div class="modal-header-transport">
        <h2><i class="fas fa-map-marked-alt"></i> Trip Route Map</h2>
        <span class="close-modal-transport" onclick="closeMapModal()">&times;</span>
      </div>
      
      <div class="modal-body-transport">
        <div class="map-info">
          <div class="route-info">
            <h3 id="mapTripRoute">Route: Loading...</h3>
            <p id="mapTripDetails">Trip details...</p>
          </div>
          <div class="map-instructions">
            <p><i class="fas fa-info-circle"></i> Enter start and end locations to view the route on the map</p>
          </div>
        </div>
        
        <div class="map-controls">
          <div class="form-group">
            <label><i class="fas fa-map-marker-alt"></i> Start Location:</label>
            <input type="text" id="startLocation" placeholder="e.g., Manila, Philippines" />
          </div>
          <div class="form-group">
            <label><i class="fas fa-flag-checkered"></i> End Location:</label>
            <input type="text" id="endLocation" placeholder="e.g., Batangas, Philippines" />
          </div>
          <button class="btn-show-route" onclick="showRoute()">
            <i class="fas fa-route"></i> Show Route
          </button>
        </div>
        
        <div id="map" style="height: 500px; width: 100%; border-radius: 8px; margin-top: 15px;"></div>
      </div>
    </div>
  </div>

  <script>
    // Store trips data for edit functionality
    const allTripsData = <?= json_encode($trips) ?>;
  </script>
  
  <!-- Leaflet JS -->
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  
  <!-- Leaflet Routing Machine JS -->
  <script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>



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

  // PHP trips data to JavaScript (Global scope)
  const tripsData = <?= json_encode($trips) ?>;
  
  // Map variables (Global scope)
  let map = null;
  let routingControl = null;
  let deleteId = null;

  // Filter trips by vehicle type and status
  function filterTrips() {
    const vehicleType = document.getElementById('vehicleTypeFilter').value;
    const status = document.getElementById('statusFilter').value;
    const tripCards = document.querySelectorAll('.trip-card');

    tripCards.forEach(card => {
      const cardVehicleType = card.getAttribute('data-vehicle-type');
      const cardStatus = card.getAttribute('data-status');

      const vehicleMatch = vehicleType === 'all' || cardVehicleType === vehicleType;
      const statusMatch = status === 'all' || cardStatus === status;

      if (vehicleMatch && statusMatch) {
        card.style.display = 'block';
      } else {
        card.style.display = 'none';
      }
    });

    // Update trip count
    const visibleCards = document.querySelectorAll('.trip-card[style="display: block;"], .trip-card:not([style*="display: none"])');
    document.querySelector('.trip-list h3').innerHTML = `<i class="fas fa-list"></i> Active Trips (${visibleCards.length})`;
  }

  // Open transportation modal
  function openTransportationModal() {
    document.getElementById('transportationModal').style.display = 'flex';
    document.body.style.overflow = 'hidden'; // Prevent background scrolling
  }

  // Close transportation modal
  function closeTransportationModal() {
    document.getElementById('transportationModal').style.display = 'none';
    document.body.style.overflow = 'auto'; // Restore scrolling
  }

  // Track vehicle - open map modal
  function trackVehicle(tripId, destination) {
    closeTransportationModal();
    openMapModal(tripId, destination);
  }
  
  // Open map modal
  function openMapModal(tripId, destination) {
    const trip = allTripsData.find(t => t.trip_id == tripId);
    
    document.getElementById('mapTripRoute').textContent = 'Route: ' + destination;
    if (trip) {
      document.getElementById('mapTripDetails').innerHTML = `
        <strong>Driver:</strong> ${trip.driver_name} | 
        <strong>Vehicle:</strong> ${trip.vehicle_model} (${trip.plate_no}) | 
        <strong>Date:</strong> ${trip.trip_date}
      `;
    }
    
    // Try to parse destination for start/end locations
    const locations = destination.split(' to ');
    if (locations.length === 2) {
      document.getElementById('startLocation').value = locations[0].trim() + ', Philippines';
      document.getElementById('endLocation').value = locations[1].trim() + ', Philippines';
    }
    
    document.getElementById('mapModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    // Initialize map if not already done
    setTimeout(() => {
      if (!map) {
        initMap();
      }
    }, 300);
  }
  
  // Close map modal
  function closeMapModal() {
    document.getElementById('mapModal').style.display = 'none';
    document.body.style.overflow = 'auto';
    
    // Clear routing if exists
    if (routingControl && map) {
      map.removeControl(routingControl);
      routingControl = null;
    }
  }
  
  // Initialize map
  function initMap() {
    if (map) {
      map.remove();
    }
    
    // Center on Philippines
    map = L.map('map').setView([12.8797, 121.7740], 6);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap contributors',
      maxZoom: 18
    }).addTo(map);
  }
  
  // Show route on map
  async function showRoute() {
    const startLoc = document.getElementById('startLocation').value.trim();
    const endLoc = document.getElementById('endLocation').value.trim();
    
    if (!startLoc || !endLoc) {
      alert('Please enter both start and end locations');
      return;
    }
    
    // Geocode locations using Nominatim
    try {
      const startCoords = await geocodeLocation(startLoc);
      const endCoords = await geocodeLocation(endLoc);
      
      if (!startCoords || !endCoords) {
        alert('Could not find one or both locations. Please check the location names.');
        return;
      }
      
      // Remove existing routing control
      if (routingControl) {
        map.removeControl(routingControl);
      }
      
      // Add routing
      routingControl = L.Routing.control({
        waypoints: [
          L.latLng(startCoords.lat, startCoords.lon),
          L.latLng(endCoords.lat, endCoords.lon)
        ],
        routeWhileDragging: true,
        geocoder: L.Control.Geocoder.nominatim(),
        lineOptions: {
          styles: [{color: '#3b82f6', weight: 5}]
        },
        createMarker: function(i, waypoint, n) {
          const marker = L.marker(waypoint.latLng, {
            draggable: false,
            icon: L.icon({
              iconUrl: i === 0 ? 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-green.png' : 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
              shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png',
              iconSize: [25, 41],
              iconAnchor: [12, 41],
              popupAnchor: [1, -34],
              shadowSize: [41, 41]
            })
          });
          marker.bindPopup(i === 0 ? '<b>Start:</b> ' + startLoc : '<b>End:</b> ' + endLoc);
          return marker;
        }
      }).addTo(map);
      
      // Fit map to route
      const bounds = L.latLngBounds([startCoords.lat, startCoords.lon], [endCoords.lat, endCoords.lon]);
      map.fitBounds(bounds, { padding: [50, 50] });
      
    } catch (error) {
      console.error('Error showing route:', error);
      alert('Error displaying route. Please try again.');
    }
  }
  
  // Geocode location using Nominatim
  async function geocodeLocation(location) {
    try {
      const response = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(location)}&limit=1`);
      const data = await response.json();
      
      if (data && data.length > 0) {
        return {
          lat: parseFloat(data[0].lat),
          lon: parseFloat(data[0].lon)
        };
      }
      return null;
    } catch (error) {
      console.error('Geocoding error:', error);
      return null;
    }
  }

  // Open add transportation modal
  function openAddTransportationModal() {
    document.getElementById('addTransportationModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    // Set default date to today
    document.getElementById('trip_date').valueAsDate = new Date();
  }

  // Close add transportation modal
  function closeAddTransportationModal() {
    document.getElementById('addTransportationModal').style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('addTransportForm').reset();
    document.getElementById('vehicleInfo').innerHTML = '';
  }

  // Update vehicle info display when driver is selected
  function updateVehicleInfo() {
    const select = document.getElementById('driver_id');
    const selectedOption = select.options[select.selectedIndex];
    const vehicleInfoDiv = document.getElementById('vehicleInfo');
    
    if (selectedOption.value) {
      const vehicle = selectedOption.getAttribute('data-vehicle');
      const plate = selectedOption.getAttribute('data-plate');
      const type = selectedOption.getAttribute('data-type');
      
      if (vehicle && vehicle !== 'null') {
        vehicleInfoDiv.innerHTML = `
          <div class="selected-vehicle-info">
            <i class="fas fa-truck"></i>
            <div>
              <strong>${vehicle}</strong>
              <span>${plate} • ${type}</span>
            </div>
          </div>
        `;
      } else {
        vehicleInfoDiv.innerHTML = `
          <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i> This driver has no assigned vehicle.
          </div>
        `;
      }
    } else {
      vehicleInfoDiv.innerHTML = '';
    }
  }

  // Update vehicle info for edit modal
  function updateEditVehicleInfo() {
    const select = document.getElementById('edit_driver_id');
    const selectedOption = select.options[select.selectedIndex];
    const vehicleInfoDiv = document.getElementById('editVehicleInfo');
    
    if (selectedOption.value) {
      const vehicle = selectedOption.getAttribute('data-vehicle');
      const plate = selectedOption.getAttribute('data-plate');
      const type = selectedOption.getAttribute('data-type');
      
      if (vehicle && vehicle !== 'null') {
        vehicleInfoDiv.innerHTML = `
          <div class="selected-vehicle-info">
            <i class="fas fa-truck"></i>
            <div>
              <strong>${vehicle}</strong>
              <span>${plate} • ${type}</span>
            </div>
          </div>
        `;
      } else {
        vehicleInfoDiv.innerHTML = `
          <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i> This driver has no assigned vehicle.
          </div>
        `;
      }
    } else {
      vehicleInfoDiv.innerHTML = '';
    }
  }

  // Open edit modal and populate with trip data
  function openEditModal(tripId) {
    console.log('Opening edit modal for trip ID:', tripId);
    console.log('All trips data:', allTripsData);
    
    const trip = allTripsData.find(t => t.trip_id == tripId);
    if (!trip) {
      console.error('Trip not found!', tripId);
      alert('Error: Trip data not found!');
      return;
    }

    console.log('Found trip:', trip);

    document.getElementById('edit_trip_id').value = trip.trip_id;
    document.getElementById('edit_driver_id').value = trip.driver_id || '';
    document.getElementById('edit_destination').value = trip.destination;
    document.getElementById('edit_trip_date').value = trip.trip_date;
    document.getElementById('edit_trip_time').value = trip.trip_time;
    document.getElementById('edit_status').value = trip.status;
    document.getElementById('edit_distance_km').value = trip.distance_km || '';
    document.getElementById('edit_fuel_used').value = trip.fuel_used || '';

    updateEditVehicleInfo();
    
    document.getElementById('editTransportationModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    console.log('Edit modal opened successfully');
  }

  // Close edit modal
  function closeEditModal() {
    document.getElementById('editTransportationModal').style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('editTransportForm').reset();
    document.getElementById('editVehicleInfo').innerHTML = '';
  }

  // Confirm delete
  function confirmDelete(tripId, destination) {
    console.log('Confirm delete for trip:', tripId, destination);
    deleteId = tripId;
    document.getElementById('delete_route').textContent = destination;
    document.getElementById('deleteConfirmModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    console.log('Delete modal opened');
  }

  // Close delete modal
  function closeDeleteModal() {
    console.log('Closing delete modal');
    document.getElementById('deleteConfirmModal').style.display = 'none';
    document.body.style.overflow = 'auto';
    deleteId = null;
  }

  // Delete trip
  function deleteTrip() {
    console.log('Deleting trip ID:', deleteId);
    if (deleteId) {
      window.location.href = `transportation.php?delete_trip=${deleteId}`;
    } else {
      console.error('No trip ID to delete');
    }
  }

  // Close modal when clicking outside
  window.onclick = function(event) {
    const transportModal = document.getElementById('transportationModal');
    const addModal = document.getElementById('addTransportationModal');
    const editModal = document.getElementById('editTransportationModal');
    const deleteModal = document.getElementById('deleteConfirmModal');
    const mapModal = document.getElementById('mapModal');
    
    if (event.target === transportModal) {
      closeTransportationModal();
    }
    if (event.target === addModal) {
      closeAddTransportationModal();
    }
    if (event.target === editModal) {
      closeEditModal();
    }
    if (event.target === deleteModal) {
      closeDeleteModal();
    }
    if (event.target === mapModal) {
      closeMapModal();
    }
  }

  // Initialize on page load
  window.addEventListener('DOMContentLoaded', function() {
    const recordSubmenu = document.getElementById("record-submenu");
    const transportSubmenu = document.getElementById("transportation-submenu");
    const path = window.location.pathname;

    // Auto-expand Record submenu
    if (path.endsWith("safety.php") || path.endsWith("reports.php") || path.endsWith("employees.php")) {
      recordSubmenu.classList.add("show");
      recordSubmenu.style.maxHeight = recordSubmenu.scrollHeight + "px";
    }

    // Auto-expand Transportation submenu
    if (path.endsWith("trip-automation.php") || path.endsWith("reservation.php")) {
      transportSubmenu.classList.add("show");
      transportSubmenu.style.maxHeight = transportSubmenu.scrollHeight + "px";
    }
    
    // Auto-hide success message after 3 seconds
    <?php if (isset($_GET['success'])): ?>
    setTimeout(function() {
      const successAlert = document.querySelector('.alert-success');
      if (successAlert) {
        successAlert.style.transition = 'opacity 0.5s';
        successAlert.style.opacity = '0';
        setTimeout(() => successAlert.remove(), 500);
      }
    }, 3000);
    <?php endif; ?>
  });

</script>
</body>
</html>