# Notification System Guide

## Overview
The notification system tracks all admin activities and displays them in real-time in the notification bell dropdown.

## Features
- ✅ Real-time notifications
- ✅ Unread badge counter
- ✅ Auto-refresh every 30 seconds
- ✅ Mark as read functionality
- ✅ Time ago formatting
- ✅ Color-coded icons by action type

## How to Add Notifications to Your Pages

### Step 1: Include the notification functions
At the top of your PHP file (after database connection):
```php
require_once 'includes/notifications.php';
```

### Step 2: Add notifications when actions occur
Use the `addNotification()` function:

```php
addNotification($conn, $action_type, $action_description, $target_type, $target_id);
```

**Parameters:**
- `$conn` - Database connection
- `$action_type` - Type of action (see types below)
- `$action_description` - Human-readable description
- `$target_type` - Optional: Type of target (e.g., 'trip', 'employee')
- `$target_id` - Optional: ID of the target record

### Action Types and Icons

| Action Type | Icon | Color | Use Case |
|------------|------|-------|----------|
| `create` | fa-plus-circle | Green | Creating new records |
| `update` | fa-edit | Blue | Updating records |
| `delete` | fa-trash | Red | Deleting records |
| `login` | fa-sign-in-alt | Purple | User login |
| `trip` | fa-truck | Blue | Trip-related actions |
| `employee` | fa-user | Indigo | Employee actions |
| `safety` | fa-shield-alt | Orange | Safety incidents |
| `automation` | fa-robot | Purple | Automation rules |
| `user` | fa-user-plus | Green | User management |

## Examples

### Example 1: Adding an Employee
```php
if ($stmt->execute()) {
    addNotification($conn, 'employee', "added new employee: {$name}", 'employee', $conn->insert_id);
}
```

### Example 2: Updating Safety Record
```php
if ($stmt->execute()) {
    addNotification($conn, 'safety', "updated safety incident #{$incident_id}", 'safety', $incident_id);
}
```

### Example 3: Deleting a Record
```php
if ($stmt->execute()) {
    addNotification($conn, 'delete', "deleted employee: {$employee_name}", 'employee', $employee_id);
}
```

### Example 4: Creating Automation Rule
```php
if ($stmt->execute()) {
    addNotification($conn, 'automation', "created automation rule: {$rule_name}", 'automation', $conn->insert_id);
}
```

### Example 5: User Login
```php
// In login.php after successful login
addNotification($conn, 'login', "logged into the system", null, null);
```

## Quick Implementation Checklist

For each page with CRUD operations:

1. ✅ Add `require_once 'includes/notifications.php';` after database connection
2. ✅ Add `addNotification()` call after successful INSERT
3. ✅ Add `addNotification()` call after successful UPDATE
4. ✅ Add `addNotification()` call after successful DELETE

## Files Already Implemented

- ✅ `transportation_crud.php` - Trip management notifications

## Files to Implement

- ⏳ `employees.php` - Employee CRUD notifications
- ⏳ `safety.php` - Safety incident notifications
- ⏳ `trip-automation.php` - Automation rule notifications
- ⏳ `create-user.php` - User creation notifications
- ⏳ `Fleet&Dispatch.php` - Fleet management notifications

## Testing

1. Perform an action (add/edit/delete)
2. Click the notification bell in the topbar
3. You should see the notification appear
4. The badge should show unread count
5. Click a notification to mark it as read

## Customization

### Change Refresh Interval
In `includes/footer.php`, modify:
```javascript
setInterval(loadNotifications, 30000); // 30 seconds
```

### Change Notification Limit
In `api/get_notifications.php`, modify:
```php
$notifications = getRecentNotifications($conn, 20); // Show 20 notifications
```

### Add New Action Types
In `includes/notifications.php`, add to the `getNotificationIcon()` function:
```php
$icons = [
    // ... existing icons
    'your_action' => 'fa-your-icon text-your-color',
];
```

Also update in `includes/footer.php` JavaScript:
```javascript
const icons = {
    // ... existing icons
    'your_action': 'fa-your-icon text-your-color'
};
```

## Database Table

The notifications table structure:
```sql
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    username VARCHAR(255),
    action_type VARCHAR(100),
    action_description TEXT,
    target_type VARCHAR(100),
    target_id INT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)
```

## API Endpoints

- `GET api/get_notifications.php?action=get` - Get all notifications
- `POST api/get_notifications.php?action=mark_read` - Mark one as read
- `POST api/get_notifications.php?action=mark_all_read` - Mark all as read

## Support

For issues or questions, check:
1. Browser console for JavaScript errors
2. PHP error logs for backend issues
3. Database connection settings
4. File permissions for api/ directory
