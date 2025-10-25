<?php
/**
 * Database Synchronization Script
 * This script connects the employees table with the drivers table
 * and ensures proper relationships for Fleet & Dispatch system
 */

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admin privileges required.");
}

// Database Connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "logistics2";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Database Synchronization Report</h2>";
echo "<style>body{font-family:Arial;padding:20px;} .success{color:green;} .error{color:red;} .info{color:blue;}</style>";

// Step 1: Add employee_id column to drivers table if it doesn't exist
echo "<h3>Step 1: Updating drivers table structure</h3>";
$check_column = "SHOW COLUMNS FROM drivers LIKE 'employee_id'";
$result = $conn->query($check_column);

if ($result->num_rows == 0) {
    $alter_sql = "ALTER TABLE drivers ADD COLUMN employee_id INT NULL AFTER driver_id, 
                  ADD KEY idx_employee_id (employee_id)";
    if ($conn->query($alter_sql)) {
        echo "<p class='success'>✓ Added employee_id column to drivers table</p>";
    } else {
        echo "<p class='error'>✗ Error: " . $conn->error . "</p>";
    }
} else {
    echo "<p class='info'>→ employee_id column already exists in drivers table</p>";
}

// Step 2: Add driver_id column to employees table if it doesn't exist
echo "<h3>Step 2: Updating employees table structure</h3>";
$check_column = "SHOW COLUMNS FROM employees LIKE 'driver_id'";
$result = $conn->query($check_column);

if ($result->num_rows == 0) {
    $alter_sql = "ALTER TABLE employees ADD COLUMN driver_id INT NULL AFTER employee_id,
                  ADD COLUMN license_no VARCHAR(50) NULL AFTER phone,
                  ADD COLUMN driver_status ENUM('available','on-trip','inactive') DEFAULT 'available' AFTER status,
                  ADD KEY idx_driver_id (driver_id)";
    if ($conn->query($alter_sql)) {
        echo "<p class='success'>✓ Added driver-related columns to employees table</p>";
    } else {
        echo "<p class='error'>✗ Error: " . $conn->error . "</p>";
    }
} else {
    echo "<p class='info'>→ driver_id column already exists in employees table</p>";
}

// Step 3: Sync existing drivers with employees
echo "<h3>Step 3: Synchronizing existing data</h3>";

// Get all drivers
$drivers_result = $conn->query("SELECT * FROM drivers");
$synced = 0;
$created = 0;

if ($drivers_result && $drivers_result->num_rows > 0) {
    while ($driver = $drivers_result->fetch_assoc()) {
        // Check if employee exists with same name
        $check_employee = $conn->prepare("SELECT employee_id FROM employees WHERE name = ? OR email = ?");
        $check_employee->bind_param("ss", $driver['name'], $driver['email']);
        $check_employee->execute();
        $employee_result = $check_employee->get_result();
        
        if ($employee_result->num_rows > 0) {
            // Employee exists, link them
            $employee = $employee_result->fetch_assoc();
            $update_driver = $conn->prepare("UPDATE drivers SET employee_id = ? WHERE driver_id = ?");
            $update_driver->bind_param("ii", $employee['employee_id'], $driver['driver_id']);
            $update_driver->execute();
            
            $update_employee = $conn->prepare("UPDATE employees SET driver_id = ? WHERE employee_id = ?");
            $update_employee->bind_param("ii", $driver['driver_id'], $employee['employee_id']);
            $update_employee->execute();
            
            echo "<p class='success'>✓ Linked driver '{$driver['name']}' with existing employee</p>";
            $synced++;
        } else {
            // Create new employee record for this driver
            $insert_employee = $conn->prepare("INSERT INTO employees (name, email, phone, position, department, status, driver_id) 
                                              VALUES (?, ?, ?, 'Driver', 'Operations', 'active', ?)");
            $insert_employee->bind_param("sssi", $driver['name'], $driver['email'], $driver['phone'], $driver['driver_id']);
            
            if ($insert_employee->execute()) {
                $new_employee_id = $conn->insert_id;
                
                // Update driver with employee_id
                $update_driver = $conn->prepare("UPDATE drivers SET employee_id = ? WHERE driver_id = ?");
                $update_driver->bind_param("ii", $new_employee_id, $driver['driver_id']);
                $update_driver->execute();
                
                echo "<p class='success'>✓ Created new employee record for driver '{$driver['name']}'</p>";
                $created++;
            }
        }
    }
}

echo "<p class='info'><strong>Summary:</strong> Synced {$synced} existing records, created {$created} new employee records</p>";

// Step 4: Update trips table to support both driver_id and employee_id
echo "<h3>Step 4: Updating trips table structure</h3>";
$check_column = "SHOW COLUMNS FROM trips LIKE 'employee_id'";
$result = $conn->query($check_column);

if ($result->num_rows == 0) {
    $alter_sql = "ALTER TABLE trips ADD COLUMN employee_id INT NULL AFTER driver_id,
                  ADD KEY idx_employee_id (employee_id)";
    if ($conn->query($alter_sql)) {
        echo "<p class='success'>✓ Added employee_id column to trips table</p>";
        
        // Sync existing trip driver_ids with employee_ids
        $sync_trips = "UPDATE trips t 
                      INNER JOIN drivers d ON t.driver_id = d.driver_id 
                      SET t.employee_id = d.employee_id 
                      WHERE d.employee_id IS NOT NULL";
        $conn->query($sync_trips);
        echo "<p class='success'>✓ Synchronized existing trip records</p>";
    } else {
        echo "<p class='error'>✗ Error: " . $conn->error . "</p>";
    }
} else {
    echo "<p class='info'>→ employee_id column already exists in trips table</p>";
}

// Step 5: Create view for easy querying
echo "<h3>Step 5: Creating database views</h3>";

$drop_view = "DROP VIEW IF EXISTS employee_driver_view";
$conn->query($drop_view);

$create_view = "CREATE VIEW employee_driver_view AS
                SELECT 
                    e.employee_id,
                    e.name as employee_name,
                    e.email,
                    e.phone,
                    e.position,
                    e.department,
                    e.status as employee_status,
                    e.driver_id,
                    e.license_no,
                    e.driver_status,
                    d.vehicle_id,
                    d.rating as driver_rating,
                    v.plate_no,
                    v.model as vehicle_model,
                    v.type as vehicle_type,
                    v.status as vehicle_status
                FROM employees e
                LEFT JOIN drivers d ON e.driver_id = d.driver_id
                LEFT JOIN vehicles v ON d.vehicle_id = v.vehicle_id";

if ($conn->query($create_view)) {
    echo "<p class='success'>✓ Created employee_driver_view for easy data access</p>";
} else {
    echo "<p class='error'>✗ Error creating view: " . $conn->error . "</p>";
}

echo "<hr>";
echo "<h3>✅ Synchronization Complete!</h3>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ul>";
echo "<li>Use the <code>employee_driver_view</code> to query combined employee and driver data</li>";
echo "<li>When creating trips, you can now reference either driver_id or employee_id</li>";
echo "<li>The employees.php page manages all employee records</li>";
echo "<li>Drivers who are also employees are now properly linked</li>";
echo "</ul>";

echo "<p><a href='employees.php' style='padding:10px 20px;background:#4F46E5;color:white;text-decoration:none;border-radius:5px;'>Go to Employees</a> ";
echo "<a href='Fleet&Dispatch.php' style='padding:10px 20px;background:#10B981;color:white;text-decoration:none;border-radius:5px;margin-left:10px;'>Go to Fleet & Dispatch</a></p>";

$conn->close();
?>
