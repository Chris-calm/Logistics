    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 py-4 mt-8 no-print">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between items-center text-sm text-gray-600">
                <p>&copy; <?= date('Y') ?> TNVS Logistics. All rights reserved.</p>
                <div class="flex space-x-4 mt-2 md:mt-0">
                    <a href="#" class="hover:text-primary-600">Privacy Policy</a>
                    <a href="#" class="hover:text-primary-600">Terms of Service</a>
                    <a href="#" class="hover:text-primary-600">Support</a>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Notification System Script -->
    <script>
        // Notification functions
        function loadNotifications() {
            fetch('api/get_notifications.php?action=get')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateNotificationBadge(data.unread_count);
                        displayNotifications(data.notifications);
                    }
                })
                .catch(error => console.error('Error loading notifications:', error));
        }
        
        function updateNotificationBadge(count) {
            const badge = document.getElementById('notificationBadge');
            if (badge) {
                if (count > 0) {
                    badge.textContent = count > 99 ? '99+' : count;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }
        }
        
        function displayNotifications(notifications) {
            const container = document.getElementById('notificationsList');
            if (!container) return;
            
            if (notifications.length === 0) {
                container.innerHTML = `
                    <div class="flex flex-col items-center justify-center py-8 text-gray-400">
                        <i class="fas fa-bell-slash text-4xl mb-2"></i>
                        <p class="text-sm">No notifications yet</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = notifications.map(notif => {
                const iconClass = getNotificationIcon(notif.action_type);
                const timeAgo = formatTimeAgo(notif.created_at);
                const bgClass = notif.is_read == 0 ? 'bg-blue-50' : 'bg-white';
                
                return `
                    <div class="${bgClass} hover:bg-gray-50 p-4 border-b border-gray-100 cursor-pointer transition-colors"
                         onclick="markAsRead(${notif.notification_id})">
                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0">
                                <i class="fas ${iconClass} text-lg"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900">
                                    ${notif.username}
                                </p>
                                <p class="text-sm text-gray-600 mt-1">
                                    ${notif.action_description}
                                </p>
                                <p class="text-xs text-gray-400 mt-1">
                                    ${timeAgo}
                                </p>
                            </div>
                            ${notif.is_read == 0 ? '<div class="flex-shrink-0"><div class="w-2 h-2 bg-blue-500 rounded-full"></div></div>' : ''}
                        </div>
                    </div>
                `;
            }).join('');
        }
        
        function getNotificationIcon(actionType) {
            const icons = {
                'create': 'fa-plus-circle text-green-500',
                'update': 'fa-edit text-blue-500',
                'delete': 'fa-trash text-red-500',
                'login': 'fa-sign-in-alt text-purple-500',
                'trip': 'fa-truck text-blue-500',
                'employee': 'fa-user text-indigo-500',
                'safety': 'fa-shield-alt text-orange-500',
                'automation': 'fa-robot text-purple-500',
                'user': 'fa-user-plus text-green-500'
            };
            return icons[actionType] || 'fa-bell text-gray-500';
        }
        
        function formatTimeAgo(timestamp) {
            const now = new Date();
            const time = new Date(timestamp);
            const diff = Math.floor((now - time) / 1000);
            
            if (diff < 60) return 'Just now';
            if (diff < 3600) {
                const mins = Math.floor(diff / 60);
                return mins + ' minute' + (mins > 1 ? 's' : '') + ' ago';
            }
            if (diff < 86400) {
                const hours = Math.floor(diff / 3600);
                return hours + ' hour' + (hours > 1 ? 's' : '') + ' ago';
            }
            if (diff < 604800) {
                const days = Math.floor(diff / 86400);
                return days + ' day' + (days > 1 ? 's' : '') + ' ago';
            }
            return time.toLocaleDateString();
        }
        
        function markAsRead(notificationId) {
            fetch('api/get_notifications.php?action=mark_read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'notification_id=' + notificationId
            })
            .then(() => loadNotifications())
            .catch(error => console.error('Error marking as read:', error));
        }
        
        function markAllAsRead() {
            fetch('api/get_notifications.php?action=mark_all_read', {
                method: 'POST'
            })
            .then(() => loadNotifications())
            .catch(error => console.error('Error marking all as read:', error));
        }
        
        // Load notifications on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadNotifications();
            // Refresh notifications every 30 seconds
            setInterval(loadNotifications, 30000);
        });
    </script>
</body>
</html>
