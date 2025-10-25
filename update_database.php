<?php
/**
 * Database Update Script
 * This script updates the users table to support the 'employee' role
 */

require_once 'config.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Update</title>
    <script src='https://cdn.tailwindcss.com'></script>
</head>
<body class='bg-gray-100 p-8'>
    <div class='max-w-2xl mx-auto bg-white rounded-lg shadow-lg p-8'>
        <h1 class='text-3xl font-bold text-gray-900 mb-6'>Database Update Script</h1>
        <div class='space-y-4'>";

// Check current table structure
echo "<div class='p-4 bg-blue-50 border-l-4 border-blue-500 rounded'>
        <h3 class='font-bold text-blue-900 mb-2'>Step 1: Checking current table structure...</h3>";

$check_sql = "SHOW COLUMNS FROM users LIKE 'role'";
$result = $conn->query($check_sql);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "<p class='text-blue-800'>Current role column type: <code class='bg-blue-100 px-2 py-1 rounded'>{$row['Type']}</code></p>";
} else {
    echo "<p class='text-red-600'>Role column not found!</p>";
}

echo "</div>";

// Update the role column to support employee
echo "<div class='p-4 bg-yellow-50 border-l-4 border-yellow-500 rounded'>
        <h3 class='font-bold text-yellow-900 mb-2'>Step 2: Updating role column...</h3>";

// First, let's check if it's VARCHAR or ENUM
$alter_sql = "ALTER TABLE users MODIFY COLUMN role VARCHAR(50) DEFAULT 'user'";

if ($conn->query($alter_sql)) {
    echo "<p class='text-green-600'>✅ Successfully updated role column to VARCHAR(50)</p>";
    echo "<p class='text-gray-600'>Now supports: admin, employee, user, and any future roles</p>";
} else {
    echo "<p class='text-red-600'>❌ Error updating column: " . $conn->error . "</p>";
}

echo "</div>";

// Add employee_id column to reservations if it doesn't exist
echo "<div class='p-4 bg-purple-50 border-l-4 border-purple-500 rounded'>
        <h3 class='font-bold text-purple-900 mb-2'>Step 3: Updating reservations table...</h3>";

// Check if employee_id column exists
$check_column = "SHOW COLUMNS FROM reservations LIKE 'employee_id'";
$result = $conn->query($check_column);

if ($result && $result->num_rows > 0) {
    echo "<p class='text-purple-600'>✅ employee_id column already exists</p>";
} else {
    // Add employee_id column
    $add_column = "ALTER TABLE reservations ADD COLUMN employee_id INT NULL AFTER vehicle_id, ADD INDEX idx_employee (employee_id)";
    
    if ($conn->query($add_column)) {
        echo "<p class='text-green-600'>✅ Successfully added employee_id column to reservations table</p>";
    } else {
        echo "<p class='text-red-600'>❌ Error adding column: " . $conn->error . "</p>";
    }
}

echo "</div>";

// Verify the changes
echo "<div class='p-4 bg-green-50 border-l-4 border-green-500 rounded'>
        <h3 class='font-bold text-green-900 mb-2'>Step 4: Verification</h3>";

$verify_sql = "SHOW COLUMNS FROM users LIKE 'role'";
$result = $conn->query($verify_sql);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "<p class='text-green-800'>✅ Role column type: <code class='bg-green-100 px-2 py-1 rounded'>{$row['Type']}</code></p>";
}

// Check for existing roles
$roles_sql = "SELECT DISTINCT role FROM users";
$roles_result = $conn->query($roles_sql);

if ($roles_result && $roles_result->num_rows > 0) {
    echo "<p class='text-green-800 mt-2'>✅ Current roles in database:</p>";
    echo "<ul class='list-disc list-inside ml-4 text-gray-700'>";
    while ($role = $roles_result->fetch_assoc()) {
        echo "<li>" . htmlspecialchars($role['role']) . "</li>";
    }
    echo "</ul>";
}

echo "</div>";

// Summary
echo "<div class='mt-6 p-6 bg-gradient-to-r from-blue-500 to-purple-600 rounded-lg text-white'>
        <h2 class='text-2xl font-bold mb-3'>✅ Database Update Complete!</h2>
        <p class='mb-2'>Your database now supports the following roles:</p>
        <ul class='list-disc list-inside ml-4 space-y-1'>
            <li><strong>admin</strong> - Full system access</li>
            <li><strong>employee</strong> - Manage assigned reservations</li>
            <li><strong>user</strong> - Reserve transportation</li>
        </ul>
        <div class='mt-4 p-4 bg-white bg-opacity-20 rounded'>
            <p class='font-semibold mb-2'>Next Steps:</p>
            <ol class='list-decimal list-inside space-y-1'>
                <li>Go to <a href='admin/create-user.php' class='underline hover:text-yellow-300'>Create User</a> page</li>
                <li>Create an employee account with role 'employee'</li>
                <li>Login as employee to test the module</li>
            </ol>
        </div>
      </div>";

echo "<div class='mt-6 text-center'>
        <a href='admin/create-user.php' class='inline-block px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-semibold'>
            <i class='fas fa-user-plus mr-2'></i>Create Employee Account
        </a>
        <a href='admin/index.php' class='inline-block ml-4 px-6 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-semibold'>
            <i class='fas fa-home mr-2'></i>Go to Admin Dashboard
        </a>
      </div>";

echo "    </div>
    </div>
</body>
</html>";

$conn->close();
?>
