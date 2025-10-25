<!-- Sidebar -->
<aside id="sidebar" class="fixed left-0 top-16 bottom-0 w-64 bg-white border-r border-gray-200 overflow-y-auto z-30 no-print transform lg:transform-none transition-transform duration-300 -translate-x-full lg:translate-x-0">
    <nav class="p-4 space-y-2">
        <!-- Dashboard -->
        <a href="index.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-primary-50 text-primary-600' : 'text-gray-700 hover:bg-gray-100' ?>">
            <i class="fas fa-tachometer-alt w-5"></i>
            <span class="sidebar-text font-medium">Dashboard</span>
        </a>
        
        <!-- Record Section -->
        <div x-data="{ open: <?= in_array(basename($_SERVER['PHP_SELF']), ['employees.php', 'safety.php', 'reports.php']) ? 'true' : 'false' ?> }">
            <button @click="open = !open" class="w-full flex items-center justify-between px-4 py-3 rounded-lg text-gray-700 hover:bg-gray-100">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-users w-5"></i>
                    <span class="sidebar-text font-medium">Record</span>
                </div>
                <i class="fas fa-chevron-down text-sm transition-transform" :class="open ? 'rotate-180' : ''"></i>
            </button>
            <div x-show="open" x-collapse class="ml-4 mt-2 space-y-1">
                <a href="employees.php" class="flex items-center space-x-3 px-4 py-2 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'employees.php' ? 'bg-primary-50 text-primary-600' : 'text-gray-600 hover:bg-gray-50' ?>">
                    <i class="fas fa-user-tie text-sm w-5"></i>
                    <span class="sidebar-text text-sm">Employees</span>
                </a>
                <a href="safety.php" class="flex items-center space-x-3 px-4 py-2 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'safety.php' ? 'bg-primary-50 text-primary-600' : 'text-gray-600 hover:bg-gray-50' ?>">
                    <i class="fas fa-shield-alt text-sm w-5"></i>
                    <span class="sidebar-text text-sm">Safety</span>
                </a>
                <a href="reports.php" class="flex items-center space-x-3 px-4 py-2 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'bg-primary-50 text-primary-600' : 'text-gray-600 hover:bg-gray-50' ?>">
                    <i class="fas fa-chart-line text-sm w-5"></i>
                    <span class="sidebar-text text-sm">Reports</span>
                </a>
            </div>
        </div>
        
        <!-- Fleet & Dispatch -->
        <a href="Fleet&Dispatch.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'Fleet&Dispatch.php' ? 'bg-primary-50 text-primary-600' : 'text-gray-700 hover:bg-gray-100' ?>">
            <i class="fas fa-truck w-5"></i>
            <span class="sidebar-text font-medium">Fleet & Dispatch</span>
        </a>
        
        <!-- Transportation Section -->
        <div x-data="{ open: <?= in_array(basename($_SERVER['PHP_SELF']), ['transportation.php', 'trip-automation.php', 'reservation.php']) ? 'true' : 'false' ?> }">
            <button @click="open = !open" class="w-full flex items-center justify-between px-4 py-3 rounded-lg text-gray-700 hover:bg-gray-100">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-route w-5"></i>
                    <span class="sidebar-text font-medium">Transportation</span>
                </div>
                <i class="fas fa-chevron-down text-sm transition-transform" :class="open ? 'rotate-180' : ''"></i>
            </button>
            <div x-show="open" x-collapse class="ml-4 mt-2 space-y-1">
                <a href="transportation.php" class="flex items-center space-x-3 px-4 py-2 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'transportation.php' ? 'bg-primary-50 text-primary-600' : 'text-gray-600 hover:bg-gray-50' ?>">
                    <i class="fas fa-truck-moving text-sm w-5"></i>
                    <span class="sidebar-text text-sm">Management</span>
                </a>
                <a href="trip-automation.php" class="flex items-center space-x-3 px-4 py-2 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'trip-automation.php' ? 'bg-primary-50 text-primary-600' : 'text-gray-600 hover:bg-gray-50' ?>">
                    <i class="fas fa-robot text-sm w-5"></i>
                    <span class="sidebar-text text-sm">Automation</span>
                </a>
                <a href="reservation.php" class="flex items-center space-x-3 px-4 py-2 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'reservation.php' ? 'bg-primary-50 text-primary-600' : 'text-gray-600 hover:bg-gray-50' ?>">
                    <i class="fas fa-clipboard-list text-sm w-5"></i>
                    <span class="sidebar-text text-sm">Trip Log</span>
                </a>
            </div>
        </div>
        
        <!-- Create User -->
        <a href="create-user.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg <?= basename($_SERVER['PHP_SELF']) == 'create-user.php' ? 'bg-primary-50 text-primary-600' : 'text-gray-700 hover:bg-gray-100' ?>">
            <i class="fas fa-user-plus w-5"></i>
            <span class="sidebar-text font-medium">Create User</span>
        </a>
    </nav>
    
    <!-- Logout Button at Bottom -->
    <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-gray-200 bg-white">
        <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-red-600 hover:bg-red-50">
            <i class="fas fa-sign-out-alt w-5"></i>
            <span class="sidebar-text font-medium">Logout</span>
        </a>
    </div>
</aside>

<!-- Sidebar Overlay for Mobile -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-20 lg:hidden hidden"></div>

<script>
    // Sidebar toggle functionality
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    
    sidebarToggle?.addEventListener('click', () => {
        sidebar.classList.toggle('-translate-x-full');
        sidebarOverlay.classList.toggle('hidden');
    });
    
    sidebarOverlay?.addEventListener('click', () => {
        sidebar.classList.add('-translate-x-full');
        sidebarOverlay.classList.add('hidden');
    });
</script>
