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

// Check if employees table exists
$check_employees_table = $conn->query("SHOW TABLES LIKE 'employees'");
$has_employees_table = ($check_employees_table && $check_employees_table->num_rows > 0);

// Check if employee_id column exists in trips table
$check_employee_column = $conn->query("SHOW COLUMNS FROM trips LIKE 'employee_id'");
$has_employee_column = ($check_employee_column && $check_employee_column->num_rows > 0);

// Fetch all trips with employee and vehicle information
if ($has_employees_table && $has_employee_column) {
    $sql = "SELECT t.*, 
            COALESCE(e.name, d.name, u.username) as employee_name,
            e.employee_id,
            d.driver_id,
            v.plate_no, v.model 
            FROM trips t 
            LEFT JOIN employees e ON t.employee_id = e.employee_id
            LEFT JOIN drivers d ON t.driver_id = d.driver_id
            LEFT JOIN users u ON t.driver_id = u.id AND u.role = 'employee'
            LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id 
            ORDER BY t.trip_date DESC, t.trip_time DESC";
} else {
    // Fallback query without employees table
    $sql = "SELECT t.*, 
            COALESCE(d.name, u.username) as employee_name,
            d.driver_id,
            v.plate_no, v.model 
            FROM trips t 
            LEFT JOIN drivers d ON t.driver_id = d.driver_id
            LEFT JOIN users u ON t.driver_id = u.id AND u.role = 'employee'
            LEFT JOIN vehicles v ON t.vehicle_id = v.vehicle_id 
            ORDER BY t.trip_date DESC, t.trip_time DESC";
}
$result = $conn->query($sql);

// Fetch employees for dropdown - prioritize employees table, fallback to drivers
if ($has_employees_table) {
    $employees_sql = "SELECT employee_id as id, name as username, 'employee' as source 
                      FROM employees WHERE status = 'active'
                      UNION
                      SELECT driver_id as id, name as username, 'driver' as source 
                      FROM drivers WHERE driver_id NOT IN (SELECT driver_id FROM employees WHERE driver_id IS NOT NULL)
                      ORDER BY username";
} else {
    // Fallback to drivers only
    $employees_sql = "SELECT driver_id as id, name as username FROM drivers ORDER BY name";
}
$employees_result = $conn->query($employees_sql);

// Fetch vehicles for dropdown
$vehicles_sql = "SELECT vehicle_id, plate_no, model FROM vehicles ORDER BY plate_no";
$vehicles_result = $conn->query($vehicles_sql);

$page_title = 'Fleet & Dispatch';
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<main class="lg:ml-64 pt-16 min-h-screen">
    <div class="p-6">
        <!-- Page Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Fleet & Dispatch - Trip Management</h1>
            <p class="text-gray-600 mt-2">Manage all your trips, vehicles, and dispatch operations</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="mb-6 p-4 rounded-lg <?= $_SESSION['message_type'] === 'success' ? 'bg-green-50 border-l-4 border-green-500' : 'bg-red-50 border-l-4 border-red-500' ?>">
                <div class="flex items-center">
                    <i class="fas fa-<?= $_SESSION['message_type'] === 'success' ? 'check-circle text-green-500' : 'exclamation-circle text-red-500' ?> text-xl mr-3"></i>
                    <p class="<?= $_SESSION['message_type'] === 'success' ? 'text-green-700' : 'text-red-700' ?> font-medium">
                        <?= htmlspecialchars($_SESSION['message']) ?>
                    </p>
                </div>
            </div>
            <?php 
            unset($_SESSION['message']);
            unset($_SESSION['message_type']);
            ?>
        <?php endif; ?>

        <!-- Add Trip Button -->
        <div class="mb-6">
            <button onclick="openModal('add')" class="px-6 py-3 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors shadow-lg hover:shadow-xl transform hover:scale-105">
                <i class="fas fa-plus-circle mr-2"></i>Add New Trip
            </button>
        </div>

        <!-- Trips Table -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-xl font-semibold text-gray-900">
                    <i class="fas fa-list mr-2 text-primary-600"></i>All Trips
                </h2>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Trip ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Destination</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Distance</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fuel</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#<?= $row['trip_id'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <i class="fas fa-user-tie text-purple-500 mr-1"></i>
                                        <?= htmlspecialchars($row['employee_name'] ?? 'Unassigned') ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <i class="fas fa-truck text-orange-500 mr-1"></i>
                                        <?= htmlspecialchars($row['plate_no'] ?? 'N/A') ?> - <?= htmlspecialchars($row['model'] ?? '') ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <i class="fas fa-map-marker-alt text-red-500 mr-1"></i>
                                        <?= htmlspecialchars($row['destination']) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= $row['trip_date'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= $row['trip_time'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $statusColors = [
                                            'completed' => 'bg-green-100 text-green-800',
                                            'ongoing' => 'bg-blue-100 text-blue-800',
                                            'scheduled' => 'bg-yellow-100 text-yellow-800',
                                            'cancelled' => 'bg-red-100 text-red-800'
                                        ];
                                        $statusClass = $statusColors[$row['status']] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $statusClass ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= $row['distance_km'] ?? 'N/A' ?> km</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= $row['fuel_used'] ?? 'N/A' ?> L</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                        <button onclick='editTrip(<?= json_encode($row) ?>)' class="text-blue-600 hover:text-blue-900 transition-colors">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="deleteTrip(<?= $row['trip_id'] ?>)" class="text-red-600 hover:text-red-900 transition-colors">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-inbox text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-lg">No trips found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal for Add/Edit Trip -->
<div id="tripModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-6 border-b border-gray-200">
            <h3 id="modalTitle" class="text-xl font-semibold text-gray-900">Add New Trip</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        
        <form id="tripForm" method="POST" action="trip_crud.php" class="p-6">
            <input type="hidden" id="action" name="action" value="add">
            <input type="hidden" id="trip_id" name="trip_id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user-tie text-gray-400"></i> Employee *
                    </label>
                    <select id="driver_id" name="driver_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">Select Employee</option>
                        <?php 
                        if ($employees_result && $employees_result->num_rows > 0) {
                            $employees_result->data_seek(0);
                            while($employee = $employees_result->fetch_assoc()): 
                        ?>
                            <option value="<?= $employee['id'] ?>"><?= htmlspecialchars($employee['username']) ?></option>
                        <?php 
                            endwhile;
                        } else {
                            echo '<option value="" disabled>No employees found - Create employee accounts first</option>';
                        }
                        ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-truck text-gray-400"></i> Vehicle *
                    </label>
                    <select id="vehicle_id" name="vehicle_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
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
            
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-map-marker-alt text-gray-400"></i> Destination *
                </label>
                <input type="text" id="destination" name="destination" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar text-gray-400"></i> Trip Date *
                    </label>
                    <input type="date" id="trip_date" name="trip_date" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-clock text-gray-400"></i> Trip Time *
                    </label>
                    <input type="time" id="trip_time" name="trip_time" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
            </div>
            
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-traffic-light text-gray-400"></i> Status *
                </label>
                <select id="status" name="status" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="scheduled">Scheduled</option>
                    <option value="ongoing">Ongoing</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-road text-gray-400"></i> Distance (km)
                    </label>
                    <input type="number" step="0.01" id="distance_km" name="distance_km" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-gas-pump text-gray-400"></i> Fuel Used (L)
                    </label>
                    <input type="number" step="0.01" id="fuel_used" name="fuel_used" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
            </div>
            
            <div class="flex justify-end space-x-3 mt-6 pt-6 border-t border-gray-200">
                <button type="button" onclick="closeModal()" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                    Save Trip
                </button>
            </div>
        </form>
    </div>
</div>

<script>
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
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        const modal = document.getElementById('tripModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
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
    document.getElementById('tripModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
</script>

<?php 
$conn->close();
include 'includes/footer.php'; 
?>
