<?php
session_start();

// Database Connection
$servername = "localhost";
$db_username = "root";
$password = "";
$dbname = "logistics2";

$conn = new mysqli($servername, $db_username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$profile_pic = !empty($_SESSION['profile_pic']) ? 'uploads/' . htmlspecialchars($_SESSION['profile_pic']) : 'img/default-profile.jpg';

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

// Fetch user reservations
$reservations_sql = "SELECT r.*, 
                     u.username, u.email,
                     v.model, v.type, v.plate_no,
                     d.name as driver_name
                     FROM reservations r
                     LEFT JOIN users u ON r.user_id = u.id
                     LEFT JOIN vehicles v ON r.vehicle_id = v.vehicle_id
                     LEFT JOIN drivers d ON r.driver_id = d.driver_id
                     ORDER BY 
                       CASE r.status
                         WHEN 'pending' THEN 1
                         WHEN 'approved' THEN 2
                         WHEN 'completed' THEN 3
                         WHEN 'cancelled' THEN 4
                       END,
                       r.reservation_date DESC, r.reservation_time DESC";
$reservations_result = $conn->query($reservations_sql);
$reservations = [];
if ($reservations_result && $reservations_result->num_rows > 0) {
    while ($row = $reservations_result->fetch_assoc()) {
        $reservations[] = $row;
    }
}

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

$page_title = 'Transportation Management';
?>

<?php include 'includes/header.php'; ?>

<!-- Leaflet CSS for Maps -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css" />

<style>
  .leaflet-routing-container { display: none; }
  
  /* Custom Popup Styles */
  .custom-popup .leaflet-popup-content-wrapper {
    border-radius: 8px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
  }
  
  .custom-popup .leaflet-popup-content {
    margin: 12px;
    font-family: system-ui, -apple-system, sans-serif;
  }
  
  .custom-popup .leaflet-popup-tip {
    box-shadow: 0 3px 14px rgba(0, 0, 0, 0.1);
  }
  
  /* Modal Styles */
  .transportation-modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(4px);
  }
  
  .modal-content-transport {
    background-color: #ffffff;
    margin: 2% auto;
    padding: 0;
    border-radius: 12px;
    width: 90%;
    max-width: 1200px;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    animation: slideDown 0.3s ease-out;
  }
  
  .modal-content-transport.add-transport-modal {
    max-width: 600px;
  }
  
  .modal-content-transport.map-modal {
    max-width: 1000px;
  }
  
  .modal-content-transport.delete-modal {
    max-width: 500px;
  }
  
  @keyframes slideDown {
    from {
      transform: translateY(-50px);
      opacity: 0;
    }
    to {
      transform: translateY(0);
      opacity: 1;
    }
  }
  
  .modal-header-transport {
    padding: 20px 24px;
    background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
    color: white;
    border-radius: 12px 12px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  
  .modal-header-transport.delete-header {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
  }
  
  .modal-header-transport h2 {
    margin: 0;
    font-size: 1.5rem;
    font-weight: 700;
  }
  
  .close-modal-transport {
    color: white;
    font-size: 32px;
    font-weight: bold;
    cursor: pointer;
    transition: transform 0.2s;
    line-height: 1;
  }
  
  .close-modal-transport:hover {
    transform: scale(1.2);
  }
  
  .modal-body-transport {
    padding: 24px;
    max-height: 70vh;
    overflow-y: auto;
  }
  
  /* Vehicle Grid */
  .vehicles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
  }
  
  .vehicle-item {
    background: white;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    padding: 20px;
    transition: all 0.3s;
  }
  
  .vehicle-item:hover {
    border-color: #0ea5e9;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
  }
  
  .vehicle-icon {
    text-align: center;
    font-size: 48px;
    color: #0ea5e9;
    margin-bottom: 15px;
  }
  
  .vehicle-info h4 {
    font-size: 1.25rem;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 8px;
  }
  
  .vehicle-plate {
    font-size: 0.875rem;
    color: #6b7280;
    font-weight: 600;
    margin-bottom: 12px;
  }
  
  .vehicle-type, .vehicle-driver {
    font-size: 0.875rem;
    color: #4b5563;
    margin-bottom: 8px;
  }
  
  .vehicle-route {
    background: #f3f4f6;
    padding: 12px;
    border-radius: 8px;
    margin: 12px 0;
  }
  
  .vehicle-status {
    margin: 12px 0;
  }
  
  .status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 700;
  }
  
  .status-ongoing {
    background: #dcfce7;
    color: #166534;
  }
  
  .track-vehicle-btn {
    width: 100%;
    padding: 10px;
    background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
  }
  
  .track-vehicle-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
  }
  
  .no-vehicles {
    text-align: center;
    padding: 60px 20px;
    color: #9ca3af;
  }
  
  .no-vehicles i {
    font-size: 64px;
    margin-bottom: 16px;
  }
  
  /* Form Styles */
  .add-transport-form .form-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
    margin-bottom: 16px;
  }
  
  .add-transport-form .form-group-full {
    grid-column: 1 / -1;
  }
  
  .add-transport-form label {
    display: block;
    font-weight: 600;
    color: #374151;
    margin-bottom: 8px;
    font-size: 0.875rem;
  }
  
  .add-transport-form input,
  .add-transport-form select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 0.875rem;
    transition: all 0.2s;
  }
  
  .add-transport-form input:focus,
  .add-transport-form select:focus {
    outline: none;
    border-color: #0ea5e9;
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
  }
  
  .vehicle-info-display {
    background: #f0f9ff;
    border: 1px solid #bae6fd;
    padding: 12px;
    border-radius: 8px;
    margin-top: 8px;
    font-size: 0.875rem;
    color: #0c4a6e;
  }
  
  .form-actions {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid #e5e7eb;
  }
  
  .btn-cancel {
    padding: 10px 24px;
    background: #6b7280;
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
  }
  
  .btn-cancel:hover {
    background: #4b5563;
  }
  
  .btn-submit-transport {
    padding: 10px 24px;
    background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
  }
  
  .btn-submit-transport:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
  }
  
  .btn-delete {
    padding: 10px 24px;
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
  }
  
  .btn-delete:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
  }
  
  /* Map Controls */
  .map-info {
    background: #f9fafb;
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 16px;
  }
  
  .route-info h3 {
    font-size: 1.125rem;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 8px;
  }
  
  .map-instructions {
    background: #dbeafe;
    padding: 12px;
    border-radius: 8px;
    margin-top: 12px;
  }
  
  .map-instructions p {
    color: #1e40af;
    font-size: 0.875rem;
    margin: 0;
  }
  
  .map-controls {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 12px;
    margin-bottom: 16px;
  }
  
  .map-controls .form-group {
    display: flex;
    flex-direction: column;
  }
  
  .map-controls label {
    font-weight: 600;
    color: #374151;
    margin-bottom: 8px;
    font-size: 0.875rem;
  }
  
  .map-controls input {
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 0.875rem;
  }
  
  .btn-show-route {
    padding: 10px 24px;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    align-self: flex-end;
    transition: all 0.2s;
  }
  
  .btn-show-route:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
  }
  
  /* Delete Modal */
  .delete-modal-body {
    text-align: center;
    padding: 32px 24px;
  }
  
  .delete-modal-body i {
    font-size: 64px;
    color: #ef4444;
    margin-bottom: 16px;
  }
  
  .delete-modal-body h3 {
    font-size: 1.25rem;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 8px;
  }
  
  .delete-modal-body p {
    color: #6b7280;
    margin-bottom: 24px;
  }
  
  /* Alert Styles */
  .alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.875rem;
  }
  
  .alert i {
    font-size: 1.25rem;
  }
  
  .alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
  }
  
  .alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
  }
  
  .alert-warning {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fde047;
  }
  
  /* Responsive */
  @media (max-width: 768px) {
    .modal-content-transport {
      width: 95%;
      margin: 5% auto;
    }
    
    .add-transport-form .form-row {
      grid-template-columns: 1fr;
    }
    
    .map-controls {
      grid-template-columns: 1fr;
    }
    
    .vehicles-grid {
      grid-template-columns: 1fr;
    }
  }
</style>

<?php include 'includes/topbar.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<!-- Main Content -->
<main class="lg:ml-64 pt-16 min-h-screen">
  <div class="p-6">
    <!-- Page Header -->
    <div class="mb-6">
      <h1 class="text-3xl font-bold text-gray-900">
        <i class="fas fa-truck-moving text-primary-600"></i> Transportation Management
      </h1>
      <p class="text-gray-600 mt-2">Track vehicles, manage trips, and monitor routes in real-time</p>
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

    <!-- Action Buttons & Filters -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
      <div class="flex flex-wrap gap-4 items-end">
        <!-- Action Buttons -->
        <button onclick="openTransportationModal()" class="px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-lg hover:from-blue-700 hover:to-blue-800 transition-all shadow-lg hover:shadow-xl transform hover:scale-105">
          <i class="fas fa-truck-moving mr-2"></i>View Ongoing Vehicles
        </button>
        
        <!-- Filters -->
        <div class="flex-1 min-w-[200px]">
          <label class="block text-sm font-medium text-gray-700 mb-2">
            <i class="fas fa-filter text-gray-400"></i> Vehicle Type
          </label>
          <select id="vehicleTypeFilter" onchange="filterTrips()" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            <option value="all">All Vehicles</option>
            <?php foreach ($vehicle_types as $type): ?>
              <option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars($type) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        
        <div class="flex-1 min-w-[200px]">
          <label class="block text-sm font-medium text-gray-700 mb-2">
            <i class="fas fa-traffic-light text-gray-400"></i> Status
          </label>
          <select id="statusFilter" onchange="filterTrips()" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            <option value="all">All Status</option>
            <option value="ongoing">Ongoing</option>
            <option value="scheduled">Scheduled</option>
          </select>
        </div>
        
        <button onclick="location.reload()" class="px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
          <i class="fas fa-sync-alt mr-2"></i>Refresh
        </button>
      </div>
    </div>

    <!-- Trip List -->
    <div class="bg-white rounded-xl shadow-lg p-6">
      <h3 class="text-xl font-bold text-gray-900 mb-4">
        <i class="fas fa-list text-primary-600 mr-2"></i>Active Trips (<?= count($displayTrips) ?>)
      </h3>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="tripCards">
        <?php if (count($displayTrips) > 0): ?>
          <?php foreach ($displayTrips as $trip): ?>
            <div class="bg-white border border-gray-200 rounded-lg p-4 hover:shadow-xl transition-shadow" 
                 data-vehicle-type="<?= htmlspecialchars($trip['vehicle_type']) ?>"
                 data-status="<?= htmlspecialchars($trip['status']) ?>"
                 data-trip-id="<?= $trip['trip_id'] ?>"
                 data-destination="<?= htmlspecialchars($trip['destination']) ?>">
              <!-- Card Header -->
              <div class="flex justify-between items-center mb-3 pb-3 border-b border-gray-200">
                <span class="text-sm font-bold text-gray-600">#<?= $trip['trip_id'] ?></span>
                <span class="px-3 py-1 text-xs font-semibold rounded-full <?= $trip['status'] == 'ongoing' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' ?>">
                  <?= ucfirst($trip['status']) ?>
                </span>
              </div>
              
              <!-- Card Details -->
              <div class="space-y-2 mb-4">
                <p class="text-sm text-gray-700">
                  <i class="fas fa-route text-primary-600 w-5"></i>
                  <strong>Route:</strong> <?= htmlspecialchars($trip['destination']) ?>
                </p>
                <p class="text-sm text-gray-700">
                  <i class="fas fa-truck text-gray-600 w-5"></i>
                  <strong>Vehicle:</strong> <?= htmlspecialchars($trip['vehicle_model']) ?> (<?= htmlspecialchars($trip['plate_no']) ?>)
                </p>
                <p class="text-sm text-gray-700">
                  <i class="fas fa-tag text-gray-600 w-5"></i>
                  <strong>Type:</strong> <?= htmlspecialchars($trip['vehicle_type']) ?>
                </p>
                <p class="text-sm text-gray-700">
                  <i class="fas fa-user text-gray-600 w-5"></i>
                  <strong>Driver:</strong> <?= htmlspecialchars($trip['driver_name']) ?>
                </p>
                <p class="text-sm text-gray-700">
                  <i class="fas fa-calendar text-gray-600 w-5"></i>
                  <strong>Date:</strong> <?= date('M d, Y', strtotime($trip['trip_date'])) ?> at <?= date('g:i A', strtotime($trip['trip_time'])) ?>
                </p>
              </div>
              
              <!-- Card Actions -->
              <div class="flex gap-2">
                <button onclick="openMapModal(<?= $trip['trip_id'] ?>, '<?= htmlspecialchars($trip['destination'], ENT_QUOTES) ?>')" class="flex-1 px-3 py-2 bg-blue-600 text-white text-xs rounded hover:bg-blue-700 transition-colors">
                  <i class="fas fa-map-marked-alt mr-1"></i>Map
                </button>
                <button onclick="openEditModal(<?= $trip['trip_id'] ?>)" class="flex-1 px-3 py-2 bg-yellow-600 text-white text-xs rounded hover:bg-yellow-700 transition-colors">
                  <i class="fas fa-edit mr-1"></i>Edit
                </button>
                <button onclick="confirmDelete(<?= $trip['trip_id'] ?>, '<?= htmlspecialchars($trip['destination'], ENT_QUOTES) ?>')" class="flex-1 px-3 py-2 bg-red-600 text-white text-xs rounded hover:bg-red-700 transition-colors">
                  <i class="fas fa-trash mr-1"></i>Delete
                </button>
              </div>
            </div>
        <?php endforeach; ?>
        <?php else: ?>
          <div class="col-span-full text-center py-12">
            <i class="fas fa-info-circle text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500 text-lg">No active trips at the moment.</p>
            <a href="Fleet&Dispatch.php" class="mt-4 inline-block px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
              <i class="fas fa-plus-circle mr-2"></i>Add Your First Trip
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- User Reservations Section -->
    <div class="bg-white rounded-xl shadow-lg p-6 mt-6">
      <h3 class="text-xl font-bold text-gray-900 mb-4">
        <i class="fas fa-calendar-check text-primary-600 mr-2"></i>User Reservations (<?= count($reservations) ?>)
      </h3>
      <div class="overflow-x-auto">
        <?php if (count($reservations) > 0): ?>
          <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
              <tr>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pickup</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Destination</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date & Time</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Passengers</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Driver</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vehicle</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <?php foreach ($reservations as $reservation): ?>
                <tr class="hover:bg-gray-50 transition-colors">
                  <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">#<?= $reservation['reservation_id'] ?></td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                    <div class="font-medium"><?= htmlspecialchars($reservation['username']) ?></div>
                    <div class="text-xs text-gray-400"><?= htmlspecialchars($reservation['email']) ?></div>
                  </td>
                  <td class="px-4 py-3 text-sm text-gray-600">
                    <i class="fas fa-map-marker-alt text-red-500 mr-1"></i>
                    <?= htmlspecialchars($reservation['pickup_location']) ?>
                  </td>
                  <td class="px-4 py-3 text-sm text-gray-600">
                    <i class="fas fa-location-dot text-blue-500 mr-1"></i>
                    <?= htmlspecialchars($reservation['destination']) ?>
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                    <div><?= date('M d, Y', strtotime($reservation['reservation_date'])) ?></div>
                    <div class="text-xs text-gray-400"><?= date('g:i A', strtotime($reservation['reservation_time'])) ?></div>
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600 text-center">
                    <i class="fas fa-users text-purple-500 mr-1"></i><?= $reservation['passengers'] ?>
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                    <?php if (!empty($reservation['driver_name'])): ?>
                      <i class="fas fa-user-tie text-green-500 mr-1"></i><?= htmlspecialchars($reservation['driver_name']) ?>
                    <?php else: ?>
                      <span class="text-gray-400 text-xs">Not assigned</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                    <?php if (!empty($reservation['model'])): ?>
                      <div><i class="fas fa-truck text-orange-500 mr-1"></i><?= htmlspecialchars($reservation['model']) ?></div>
                      <div class="text-xs text-gray-400"><?= htmlspecialchars($reservation['plate_no']) ?></div>
                    <?php else: ?>
                      <span class="text-gray-400 text-xs">Not assigned</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap">
                    <?php
                    $status_config = [
                      'pending' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-800', 'icon' => 'fa-clock'],
                      'approved' => ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'icon' => 'fa-check-circle'],
                      'completed' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'icon' => 'fa-flag-checkered'],
                      'cancelled' => ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'icon' => 'fa-times-circle']
                    ];
                    $config = $status_config[$reservation['status']] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-800', 'icon' => 'fa-question'];
                    ?>
                    <span class="px-2 py-1 <?= $config['bg'] ?> <?= $config['text'] ?> rounded-full text-xs font-semibold">
                      <i class="fas <?= $config['icon'] ?> mr-1"></i><?= ucfirst($reservation['status']) ?>
                    </span>
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm font-medium space-x-2">
                    <?php if ($reservation['status'] === 'pending'): ?>
                      <button onclick="approveReservation(<?= $reservation['reservation_id'] ?>)" 
                              class="text-green-600 hover:text-green-900 transition-colors" title="Approve">
                        <i class="fas fa-check-circle"></i>
                      </button>
                      <button onclick="rejectReservation(<?= $reservation['reservation_id'] ?>)" 
                              class="text-red-600 hover:text-red-900 transition-colors" title="Reject">
                        <i class="fas fa-times-circle"></i>
                      </button>
                    <?php endif; ?>
                    <button onclick="viewReservationDetails(<?= htmlspecialchars(json_encode($reservation)) ?>)" 
                            class="text-blue-600 hover:text-blue-900 transition-colors" title="View Details">
                      <i class="fas fa-eye"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="text-center py-12">
            <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500 text-lg">No reservations found.</p>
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

  <!-- Edit Transportation Modal -->
  <div id="editTransportationModal" class="transportation-modal">
    <div class="modal-content-transport add-transport-modal">
      <div class="modal-header-transport">
        <h2><i class="fas fa-edit"></i> Edit Transportation</h2>
        <span class="close-modal-transport" onclick="closeEditModal()">&times;</span>
      </div>
      
      <div class="modal-body-transport">
        <form method="POST" action="transportation_crud.php" class="add-transport-form" id="editTransportForm">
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
  
  // Show route on map with accurate pinpoints
  async function showRoute() {
    const startLoc = document.getElementById('startLocation').value.trim();
    const endLoc = document.getElementById('endLocation').value.trim();
    
    if (!startLoc || !endLoc) {
      alert('Please enter both start and end locations');
      return;
    }
    
    // Show loading indicator
    const btn = document.querySelector('.btn-show-route');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Loading Route...';
    btn.disabled = true;
    
    // Geocode locations using Nominatim
    try {
      const startCoords = await geocodeLocation(startLoc);
      const endCoords = await geocodeLocation(endLoc);
      
      if (!startCoords || !endCoords) {
        alert('Could not find one or both locations. Please check the location names and try again.');
        btn.innerHTML = originalText;
        btn.disabled = false;
        return;
      }
      
      // Show coordinates found
      console.log('Start coordinates:', startCoords);
      console.log('End coordinates:', endCoords);
      
      // Remove existing routing control
      if (routingControl) {
        map.removeControl(routingControl);
      }
      
      // Add routing with accurate markers
      routingControl = L.Routing.control({
        waypoints: [
          L.latLng(startCoords.lat, startCoords.lon),
          L.latLng(endCoords.lat, endCoords.lon)
        ],
        routeWhileDragging: false,
        addWaypoints: false,
        lineOptions: {
          styles: [{
            color: '#3b82f6', 
            weight: 6,
            opacity: 0.8
          }],
          extendToWaypoints: true,
          missingRouteTolerance: 0
        },
        createMarker: function(i, waypoint, n) {
          // Create custom marker with popup
          const marker = L.marker(waypoint.latLng, {
            draggable: false,
            icon: L.icon({
              iconUrl: i === 0 ? 
                'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-green.png' : 
                'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
              shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png',
              iconSize: [25, 41],
              iconAnchor: [12, 41],
              popupAnchor: [1, -34],
              shadowSize: [41, 41]
            })
          });
          
          // Add detailed popup with coordinates
          const popupContent = `
            <div style="min-width: 200px;">
              <h4 style="margin: 0 0 8px 0; font-weight: bold; color: ${i === 0 ? '#10b981' : '#ef4444'};">
                <i class="fas fa-${i === 0 ? 'map-marker-alt' : 'flag-checkered'}"></i> 
                ${i === 0 ? 'START POINT' : 'END POINT'}
              </h4>
              <p style="margin: 4px 0; font-size: 13px;"><strong>Location:</strong> ${i === 0 ? startLoc : endLoc}</p>
              <p style="margin: 4px 0; font-size: 12px; color: #666;">
                <strong>Coordinates:</strong><br>
                Lat: ${waypoint.latLng.lat.toFixed(6)}<br>
                Lng: ${waypoint.latLng.lng.toFixed(6)}
              </p>
            </div>
          `;
          
          marker.bindPopup(popupContent, {
            maxWidth: 300,
            className: 'custom-popup'
          });
          
          // Auto-open popup for start marker
          if (i === 0) {
            setTimeout(() => marker.openPopup(), 500);
          }
          
          return marker;
        },
        show: false, // Hide the routing instructions panel
        collapsible: false
      }).addTo(map);
      
      // Listen for route found event
      routingControl.on('routesfound', function(e) {
        const routes = e.routes;
        const summary = routes[0].summary;
        
        // Display route information
        const distance = (summary.totalDistance / 1000).toFixed(2);
        const duration = Math.round(summary.totalTime / 60);
        
        document.getElementById('mapTripDetails').innerHTML = `
          <strong>Route Distance:</strong> ${distance} km | 
          <strong>Estimated Time:</strong> ${duration} minutes
          <div style="margin-top: 8px; padding: 8px; background: #dbeafe; border-radius: 6px; font-size: 13px;">
            <i class="fas fa-info-circle text-blue-600"></i> 
            <strong>Accurate route calculated!</strong> Click markers for details.
          </div>
        `;
        
        btn.innerHTML = originalText;
        btn.disabled = false;
      });
      
      // Fit map to route with padding
      const bounds = L.latLngBounds(
        [startCoords.lat, startCoords.lon], 
        [endCoords.lat, endCoords.lon]
      );
      map.fitBounds(bounds, { 
        padding: [80, 80],
        maxZoom: 13
      });
      
      // Add accuracy circles to show geocoding precision
      L.circle([startCoords.lat, startCoords.lon], {
        color: '#10b981',
        fillColor: '#10b981',
        fillOpacity: 0.1,
        radius: 100,
        weight: 2
      }).addTo(map).bindTooltip('Start Location Area', {permanent: false});
      
      L.circle([endCoords.lat, endCoords.lon], {
        color: '#ef4444',
        fillColor: '#ef4444',
        fillOpacity: 0.1,
        radius: 100,
        weight: 2
      }).addTo(map).bindTooltip('End Location Area', {permanent: false});
      
    } catch (error) {
      console.error('Error showing route:', error);
      alert('Error displaying route. Please try again.');
      btn.innerHTML = originalText;
      btn.disabled = false;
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
      window.location.href = `transportation_crud.php?delete_trip=${deleteId}`;
    } else {
      console.error('No trip ID to delete');
    }
  }

  // Close modal when clicking outside
  window.onclick = function(event) {
    const transportModal = document.getElementById('transportationModal');
    const editModal = document.getElementById('editTransportationModal');
    const deleteModal = document.getElementById('deleteConfirmModal');
    const mapModal = document.getElementById('mapModal');
    
    if (event.target === transportModal) {
      closeTransportationModal();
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

  // Reservation Management Functions
  function approveReservation(reservationId) {
    if (confirm('Are you sure you want to approve this reservation?')) {
      window.location.href = `transportation_crud.php?action=approve_reservation&id=${reservationId}`;
    }
  }

  function rejectReservation(reservationId) {
    if (confirm('Are you sure you want to reject this reservation?')) {
      window.location.href = `transportation_crud.php?action=reject_reservation&id=${reservationId}`;
    }
  }

  function viewReservationDetails(reservation) {
    const details = `
      <div style="padding: 20px;">
        <h3 style="margin-bottom: 15px; color: #1f2937; font-size: 18px; font-weight: bold;">Reservation Details</h3>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
          <div><strong>ID:</strong> #${reservation.reservation_id}</div>
          <div><strong>Status:</strong> ${reservation.status.toUpperCase()}</div>
          <div><strong>User:</strong> ${reservation.username}</div>
          <div><strong>Email:</strong> ${reservation.email}</div>
          <div><strong>Pickup:</strong> ${reservation.pickup_location}</div>
          <div><strong>Destination:</strong> ${reservation.destination}</div>
          <div><strong>Date:</strong> ${new Date(reservation.reservation_date).toLocaleDateString()}</div>
          <div><strong>Time:</strong> ${reservation.reservation_time}</div>
          <div><strong>Passengers:</strong> ${reservation.passengers}</div>
          <div><strong>Driver:</strong> ${reservation.driver_name || 'Not assigned'}</div>
          <div><strong>Vehicle:</strong> ${reservation.model || 'Not assigned'}</div>
          <div><strong>Plate No:</strong> ${reservation.plate_no || 'N/A'}</div>
        </div>
        ${reservation.notes ? `<div style="margin-top: 15px;"><strong>Notes:</strong><br>${reservation.notes}</div>` : ''}
      </div>
    `;
    
    const modal = document.createElement('div');
    modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-center; z-index: 10000;';
    modal.innerHTML = `
      <div style="background: white; border-radius: 12px; max-width: 600px; width: 90%; max-height: 80vh; overflow-y: auto; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
        ${details}
        <div style="padding: 0 20px 20px; text-align: right;">
          <button onclick="this.closest('div[style*=fixed]').remove()" style="padding: 10px 20px; background: #6b7280; color: white; border: none; border-radius: 6px; cursor: pointer;">Close</button>
        </div>
      </div>
    `;
    document.body.appendChild(modal);
    modal.onclick = (e) => { if (e.target === modal) modal.remove(); };
  }

</script>

</main>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>

<?php include 'includes/footer.php'; ?>