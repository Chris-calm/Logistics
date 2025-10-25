<?php
session_start();
include '../config.php';

// CRUD OPERATIONS
// CREATE
if (isset($_POST['add_trip'])) {
    $driver_id = $_POST['driver_id'];
    $origin = $_POST['origin'];
    $destination = $_POST['destination'];
    $trip_date = $_POST['trip_date'];
    $trip_time = $_POST['trip_time'];
    $status = $_POST['status'];
    
    $sql = "INSERT INTO trips (driver_id, origin, destination, trip_date, trip_time, status) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssss", $driver_id, $origin, $destination, $trip_date, $trip_time, $status);
    
    if ($stmt->execute()) {
        header("Location: transportation_simple.php?msg=added");
        exit();
    }
}

// UPDATE
if (isset($_POST['update_trip'])) {
    $trip_id = $_POST['trip_id'];
    $driver_id = $_POST['driver_id'];
    $origin = $_POST['origin'];
    $destination = $_POST['destination'];
    $trip_date = $_POST['trip_date'];
    $trip_time = $_POST['trip_time'];
    $status = $_POST['status'];
    
    $sql = "UPDATE trips SET driver_id=?, origin=?, destination=?, trip_date=?, trip_time=?, status=? WHERE trip_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssssi", $driver_id, $origin, $destination, $trip_date, $trip_time, $status, $trip_id);
    
    if ($stmt->execute()) {
        header("Location: transportation_simple.php?msg=updated");
        exit();
    }
}

// DELETE
if (isset($_GET['delete'])) {
    $trip_id = $_GET['delete'];
    $sql = "DELETE FROM trips WHERE trip_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $trip_id);
    
    if ($stmt->execute()) {
        header("Location: transportation_simple.php?msg=deleted");
        exit();
    }
}

// First, let's check what columns exist in trips table
$check_columns = "SHOW COLUMNS FROM trips";
$columns_result = $conn->query($check_columns);
$available_columns = [];
while ($col = $columns_result->fetch_assoc()) {
    $available_columns[] = $col['Field'];
}

// Build query based on available columns
$has_origin = in_array('origin', $available_columns);
$has_destination = in_array('destination', $available_columns);
$has_pickup = in_array('pickup_location', $available_columns);
$has_dropoff = in_array('dropoff_location', $available_columns);

// FETCH ALL TRIPS
$sql = "SELECT t.*, d.name as driver_name, v.model as vehicle_model 
        FROM trips t 
        LEFT JOIN drivers d ON t.driver_id = d.driver_id 
        LEFT JOIN vehicles v ON d.vehicle_id = v.vehicle_id 
        ORDER BY t.trip_date DESC";
$result = $conn->query($sql);
$trips = [];
while ($row = $result->fetch_assoc()) {
    // Handle different column names
    if (!isset($row['origin'])) {
        if (isset($row['pickup_location'])) {
            $row['origin'] = $row['pickup_location'];
        } else {
            $row['origin'] = 'N/A';
        }
    }
    if (!isset($row['destination'])) {
        if (isset($row['dropoff_location'])) {
            $row['destination'] = $row['dropoff_location'];
        } else {
            $row['destination'] = 'N/A';
        }
    }
    $trips[] = $row;
}

// FETCH DRIVERS
$drivers_sql = "SELECT d.*, v.model FROM drivers d LEFT JOIN vehicles v ON d.vehicle_id = v.vehicle_id";
$drivers_result = $conn->query($drivers_sql);
$drivers = [];
while ($row = $drivers_result->fetch_assoc()) {
    $drivers[] = $row;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Transportation CRUD - Simple Version</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { color: #333; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; color: white; margin: 5px; }
        .btn-add { background: #28a745; }
        .btn-edit { background: #ffc107; }
        .btn-delete { background: #dc3545; }
        .btn-cancel { background: #6c757d; }
        
        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal.show { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 10px; width: 90%; max-width: 600px; }
        .modal-header { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .close { font-size: 30px; cursor: pointer; }
        
        /* Form */
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        
        /* Table */
        table { width: 100%; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #007bff; color: white; }
        tr:hover { background: #f8f9fa; }
        
        .actions { display: flex; gap: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-truck"></i> Transportation CRUD System</h1>
        
        <!-- Debug Info -->
        <div style="background: #fff3cd; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 12px;">
            <strong>Database Columns Found:</strong> <?= implode(', ', $available_columns) ?>
        </div>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="success">
                <?php
                    if ($_GET['msg'] == 'added') echo '✅ Transportation added successfully!';
                    if ($_GET['msg'] == 'updated') echo '✅ Transportation updated successfully!';
                    if ($_GET['msg'] == 'deleted') echo '✅ Transportation deleted successfully!';
                ?>
            </div>
        <?php endif; ?>
        
        <button class="btn btn-add" onclick="openAddModal()">
            <i class="fas fa-plus"></i> Add New Transportation
        </button>
        
        <br><br>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Driver</th>
                    <th>Vehicle</th>
                    <th>Origin</th>
                    <th>Destination</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($trips as $trip): ?>
                <tr>
                    <td><?= $trip['trip_id'] ?></td>
                    <td><?= $trip['driver_name'] ?? 'N/A' ?></td>
                    <td><?= $trip['vehicle_model'] ?? 'N/A' ?></td>
                    <td><?= $trip['origin'] ?></td>
                    <td><?= $trip['destination'] ?></td>
                    <td><?= date('M d, Y', strtotime($trip['trip_date'])) ?></td>
                    <td><?= date('g:i A', strtotime($trip['trip_time'])) ?></td>
                    <td><strong><?= ucfirst($trip['status']) ?></strong></td>
                    <td class="actions">
                        <button class="btn btn-edit" onclick='editTrip(<?= json_encode($trip) ?>)'>
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-delete" onclick="deleteTrip(<?= $trip['trip_id'] ?>, '<?= $trip['origin'] ?>', '<?= $trip['destination'] ?>')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Add Transportation</h2>
                <span class="close" onclick="closeAddModal()">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="add_trip" value="1">
                
                <div class="form-group">
                    <label>Driver</label>
                    <select name="driver_id" required>
                        <option value="">Select Driver</option>
                        <?php foreach ($drivers as $driver): ?>
                            <option value="<?= $driver['driver_id'] ?>">
                                <?= $driver['name'] ?> - <?= $driver['model'] ?? 'No Vehicle' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Origin</label>
                    <input type="text" name="origin" required>
                </div>
                
                <div class="form-group">
                    <label>Destination</label>
                    <input type="text" name="destination" required>
                </div>
                
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="trip_date" required>
                </div>
                
                <div class="form-group">
                    <label>Time</label>
                    <input type="time" name="trip_time" required>
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required>
                        <option value="scheduled">Scheduled</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-add">Add Transportation</button>
                <button type="button" class="btn btn-cancel" onclick="closeAddModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Transportation</h2>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="POST" id="editForm">
                <input type="hidden" name="update_trip" value="1">
                <input type="hidden" name="trip_id" id="edit_trip_id">
                
                <div class="form-group">
                    <label>Driver</label>
                    <select name="driver_id" id="edit_driver_id" required>
                        <?php foreach ($drivers as $driver): ?>
                            <option value="<?= $driver['driver_id'] ?>">
                                <?= $driver['name'] ?> - <?= $driver['model'] ?? 'No Vehicle' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Origin</label>
                    <input type="text" name="origin" id="edit_origin" required>
                </div>
                
                <div class="form-group">
                    <label>Destination</label>
                    <input type="text" name="destination" id="edit_destination" required>
                </div>
                
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="trip_date" id="edit_trip_date" required>
                </div>
                
                <div class="form-group">
                    <label>Time</label>
                    <input type="time" name="trip_time" id="edit_trip_time" required>
                </div>
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status" required>
                        <option value="scheduled">Scheduled</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-edit">Update Transportation</button>
                <button type="button" class="btn btn-cancel" onclick="closeEditModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.add('show');
        }
        
        function closeAddModal() {
            document.getElementById('addModal').classList.remove('show');
        }
        
        function editTrip(trip) {
            document.getElementById('edit_trip_id').value = trip.trip_id;
            document.getElementById('edit_driver_id').value = trip.driver_id;
            document.getElementById('edit_origin').value = trip.origin;
            document.getElementById('edit_destination').value = trip.destination;
            document.getElementById('edit_trip_date').value = trip.trip_date;
            document.getElementById('edit_trip_time').value = trip.trip_time;
            document.getElementById('edit_status').value = trip.status;
            document.getElementById('editModal').classList.add('show');
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.remove('show');
        }
        
        function deleteTrip(id, origin, destination) {
            if (confirm(`Delete trip from ${origin} to ${destination}?`)) {
                window.location.href = `transportation_simple.php?delete=${id}`;
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
    </script>
</body>
</html>
