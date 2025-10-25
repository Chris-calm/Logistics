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

// Create safety_records table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS safety_records (
    incident_id INT AUTO_INCREMENT PRIMARY KEY,
    incident_date DATE NOT NULL,
    incident_type VARCHAR(100),
    location VARCHAR(255),
    description TEXT,
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'low',
    status ENUM('pending', 'investigating', 'resolved') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($create_table);

// Fetch safety records
$sql = "SELECT * FROM safety_records ORDER BY incident_date DESC";
$result = $conn->query($sql);

// Get statistics
$total_incidents = $result ? $result->num_rows : 0;
$resolved_result = $conn->query("SELECT COUNT(*) as count FROM safety_records WHERE status='resolved'");
$resolved_incidents = $resolved_result ? $resolved_result->fetch_assoc()['count'] : 0;
$pending_result = $conn->query("SELECT COUNT(*) as count FROM safety_records WHERE status='pending'");
$pending_incidents = $pending_result ? $pending_result->fetch_assoc()['count'] : 0;
$critical_result = $conn->query("SELECT COUNT(*) as count FROM safety_records WHERE severity='critical'");
$critical_incidents = $critical_result ? $critical_result->fetch_assoc()['count'] : 0;

$page_title = 'Safety Management';
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/topbar.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<main class="lg:ml-64 pt-16 min-h-screen">
    <div class="p-6">
        <!-- Page Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Safety Management</h1>
            <p class="text-gray-600 mt-2">Monitor and manage safety incidents and compliance</p>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Incidents -->
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium mb-1">Total Incidents</p>
                        <h3 class="text-4xl font-bold"><?= $total_incidents ?></h3>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-exclamation-triangle text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Resolved -->
            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium mb-1">Resolved</p>
                        <h3 class="text-4xl font-bold"><?= $resolved_incidents ?></h3>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-check-circle text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Pending -->
            <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-yellow-100 text-sm font-medium mb-1">Pending</p>
                        <h3 class="text-4xl font-bold"><?= $pending_incidents ?></h3>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-clock text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Critical -->
            <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl shadow-lg p-6 text-white transform hover:scale-105 transition-transform">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-sm font-medium mb-1">Critical</p>
                        <h3 class="text-4xl font-bold"><?= $critical_incidents ?></h3>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-4">
                        <i class="fas fa-exclamation-circle text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Incident Button -->
        <div class="mb-6">
            <button onclick="openModal('add')" class="px-6 py-3 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors shadow-lg hover:shadow-xl transform hover:scale-105">
                <i class="fas fa-plus-circle mr-2"></i>Report New Incident
            </button>
        </div>

        <!-- Safety Records Table -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-xl font-semibold text-gray-900">
                    <i class="fas fa-shield-alt mr-2 text-primary-600"></i>Safety Incidents
                </h2>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Location</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Severity</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#<?= $row['incident_id'] ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <i class="fas fa-calendar text-gray-400 mr-1"></i>
                                        <?= date('M d, Y', strtotime($row['incident_date'])) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <i class="fas fa-tag text-purple-500 mr-1"></i>
                                        <?= htmlspecialchars($row['incident_type'] ?? 'N/A') ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600 max-w-xs truncate">
                                        <?= htmlspecialchars($row['description'] ?? 'N/A') ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                        <i class="fas fa-map-marker-alt text-red-500 mr-1"></i>
                                        <?= htmlspecialchars($row['location'] ?? 'N/A') ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $severityColors = [
                                            'low' => 'bg-green-100 text-green-800',
                                            'medium' => 'bg-yellow-100 text-yellow-800',
                                            'high' => 'bg-orange-100 text-orange-800',
                                            'critical' => 'bg-red-100 text-red-800'
                                        ];
                                        $severityClass = $severityColors[$row['severity'] ?? 'low'] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $severityClass ?>">
                                            <?= ucfirst($row['severity'] ?? 'Low') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $statusColors = [
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'investigating' => 'bg-blue-100 text-blue-800',
                                            'resolved' => 'bg-green-100 text-green-800'
                                        ];
                                        $statusClass = $statusColors[$row['status'] ?? 'pending'] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $statusClass ?>">
                                            <?= ucfirst($row['status'] ?? 'Pending') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                        <button onclick='viewIncident(<?= json_encode($row) ?>)' class="text-green-600 hover:text-green-900 transition-colors">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button onclick='editIncident(<?= json_encode($row) ?>)' class="text-blue-600 hover:text-blue-900 transition-colors">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="deleteIncident(<?= $row['incident_id'] ?>)" class="text-red-600 hover:text-red-900 transition-colors">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-shield-alt text-6xl text-gray-300 mb-4"></i>
                                    <p class="text-lg">No safety incidents recorded</p>
                                    <p class="text-sm text-gray-400 mt-2">This is good news! Keep up the safety standards.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal for Add/Edit/View Incident -->
<div id="incidentModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-6 border-b border-gray-200">
            <h3 id="modalTitle" class="text-xl font-semibold text-gray-900">Report New Incident</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        
        <form id="incidentForm" method="POST" action="safety_crud.php" class="p-6">
            <input type="hidden" id="action" name="action" value="add">
            <input type="hidden" id="incident_id" name="incident_id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-calendar text-gray-400"></i> Incident Date *
                    </label>
                    <input type="date" id="incident_date" name="incident_date" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tag text-gray-400"></i> Incident Type *
                    </label>
                    <select id="incident_type" name="incident_type" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">Select Type</option>
                        <option value="Accident">Accident</option>
                        <option value="Near Miss">Near Miss</option>
                        <option value="Equipment Failure">Equipment Failure</option>
                        <option value="Safety Violation">Safety Violation</option>
                        <option value="Environmental">Environmental</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
            
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-map-marker-alt text-gray-400"></i> Location *
                </label>
                <input type="text" id="location" name="location" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            
            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-align-left text-gray-400"></i> Description *
                </label>
                <textarea id="description" name="description" rows="4" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent"></textarea>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-exclamation-triangle text-gray-400"></i> Severity *
                    </label>
                    <select id="severity" name="severity" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-tasks text-gray-400"></i> Status *
                    </label>
                    <select id="status" name="status" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="pending">Pending</option>
                        <option value="investigating">Investigating</option>
                        <option value="resolved">Resolved</option>
                    </select>
                </div>
            </div>
            
            <div class="flex justify-end space-x-3 mt-6 pt-6 border-t border-gray-200">
                <button type="button" onclick="closeModal()" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                    Save Incident
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(mode, data = null) {
        const modal = document.getElementById('incidentModal');
        const form = document.getElementById('incidentForm');
        const modalTitle = document.getElementById('modalTitle');
        
        form.reset();
        
        if (mode === 'add') {
            modalTitle.textContent = 'Report New Incident';
            document.getElementById('action').value = 'add';
            document.getElementById('incident_id').value = '';
        } else if (mode === 'edit' && data) {
            modalTitle.textContent = 'Edit Incident';
            document.getElementById('action').value = 'edit';
            document.getElementById('incident_id').value = data.incident_id;
            document.getElementById('incident_date').value = data.incident_date;
            document.getElementById('incident_type').value = data.incident_type;
            document.getElementById('location').value = data.location;
            document.getElementById('description').value = data.description;
            document.getElementById('severity').value = data.severity;
            document.getElementById('status').value = data.status;
        }
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        const modal = document.getElementById('incidentModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function viewIncident(data) {
        openModal('edit', data);
        // Make form read-only for view mode
        document.querySelectorAll('#incidentForm input, #incidentForm select, #incidentForm textarea').forEach(el => {
            el.disabled = true;
        });
        document.querySelector('#incidentForm button[type="submit"]').style.display = 'none';
        document.getElementById('modalTitle').textContent = 'View Incident Details';
    }

    function editIncident(data) {
        openModal('edit', data);
    }

    function deleteIncident(incidentId) {
        if (confirm('Are you sure you want to delete this incident record?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'safety_crud.php';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'incident_id';
            idInput.value = incidentId;
            
            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }
    }

    // Close modal when clicking outside
    document.getElementById('incidentModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
</script>

<?php 
$conn->close();
include 'includes/footer.php'; 
?>
