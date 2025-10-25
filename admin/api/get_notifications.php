<?php
session_start();
header('Content-Type: application/json');

// Database Connection
$servername = "localhost";
$db_username = "root";
$password = "";
$dbname = "logistics2";

$conn = new mysqli($servername, $db_username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['error' => 'Connection failed']);
    exit();
}

// Include notification functions
require_once '../includes/notifications.php';

// Get action from request
$action = $_GET['action'] ?? 'get';

switch ($action) {
    case 'get':
        $notifications = getRecentNotifications($conn, 20);
        $unread_count = getUnreadNotificationCount($conn);
        
        echo json_encode([
            'success' => true,
            'notifications' => $notifications,
            'unread_count' => $unread_count
        ]);
        break;
        
    case 'mark_read':
        $notification_id = $_POST['notification_id'] ?? 0;
        if ($notification_id > 0) {
            markNotificationAsRead($conn, $notification_id);
        }
        echo json_encode(['success' => true]);
        break;
        
    case 'mark_all_read':
        markAllNotificationsAsRead($conn);
        echo json_encode(['success' => true]);
        break;
        
    default:
        echo json_encode(['error' => 'Invalid action']);
}

$conn->close();
?>
