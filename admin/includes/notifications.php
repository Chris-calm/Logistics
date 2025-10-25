<?php
// Notification System Functions

// Create notifications table if it doesn't exist
function createNotificationsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS notifications (
        notification_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        username VARCHAR(255),
        action_type VARCHAR(100),
        action_description TEXT,
        target_type VARCHAR(100),
        target_id INT,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_created_at (created_at),
        INDEX idx_is_read (is_read)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $conn->query($sql);
}

// Add a new notification
function addNotification($conn, $action_type, $action_description, $target_type = null, $target_id = null) {
    if (!isset($_SESSION['username'])) {
        return false;
    }
    
    $username = $_SESSION['username'];
    $user_id = $_SESSION['user_id'] ?? 0;
    
    $sql = "INSERT INTO notifications (user_id, username, action_type, action_description, target_type, target_id) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssi", $user_id, $username, $action_type, $action_description, $target_type, $target_id);
    
    return $stmt->execute();
}

// Get unread notification count
function getUnreadNotificationCount($conn) {
    $sql = "SELECT COUNT(*) as count FROM notifications WHERE is_read = 0";
    $result = $conn->query($sql);
    if ($result) {
        $row = $result->fetch_assoc();
        return $row['count'];
    }
    return 0;
}

// Get recent notifications
function getRecentNotifications($conn, $limit = 10) {
    $sql = "SELECT * FROM notifications 
            ORDER BY created_at DESC 
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    
    return $notifications;
}

// Mark notification as read
function markNotificationAsRead($conn, $notification_id) {
    $sql = "UPDATE notifications SET is_read = 1 WHERE notification_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $notification_id);
    return $stmt->execute();
}

// Mark all notifications as read
function markAllNotificationsAsRead($conn) {
    $sql = "UPDATE notifications SET is_read = 1 WHERE is_read = 0";
    return $conn->query($sql);
}

// Get notification icon based on action type
function getNotificationIcon($action_type) {
    $icons = [
        'create' => 'fa-plus-circle text-green-500',
        'update' => 'fa-edit text-blue-500',
        'delete' => 'fa-trash text-red-500',
        'login' => 'fa-sign-in-alt text-purple-500',
        'logout' => 'fa-sign-out-alt text-gray-500',
        'trip' => 'fa-truck text-blue-500',
        'employee' => 'fa-user text-indigo-500',
        'safety' => 'fa-shield-alt text-orange-500',
        'automation' => 'fa-robot text-purple-500',
        'user' => 'fa-user-plus text-green-500'
    ];
    
    return $icons[$action_type] ?? 'fa-bell text-gray-500';
}

// Format time ago
function timeAgo($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $time);
    }
}

// Initialize notifications table
createNotificationsTable($conn);
?>
