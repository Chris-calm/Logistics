<!-- Sidebar -->
<aside id="logo-sidebar" 
       class="fixed top-0 left-0 z-40 w-64 h-screen pt-20 transition-transform -translate-x-full bg-white border-r border-gray-200 lg:translate-x-0"
       :class="$store.sidebar.open ? 'translate-x-0' : '-translate-x-full'"
       x-cloak>
    <div class="h-full px-3 pb-4 overflow-y-auto bg-white">
        <ul class="space-y-2 font-medium">
            <!-- Dashboard -->
            <li>
                <a href="index.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-primary-50 group transition-colors <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-primary-50 text-primary-600' : '' ?>">
                    <i class="fas fa-home w-5 h-5 text-gray-500 transition duration-75 group-hover:text-primary-600 <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'text-primary-600' : '' ?>"></i>
                    <span class="ml-3">Dashboard</span>
                </a>
            </li>
            
            <!-- Reserve Transportation -->
            <li>
                <a href="reserve.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-primary-50 group transition-colors <?= basename($_SERVER['PHP_SELF']) == 'reserve.php' ? 'bg-primary-50 text-primary-600' : '' ?>">
                    <i class="fas fa-calendar-plus w-5 h-5 text-gray-500 transition duration-75 group-hover:text-primary-600 <?= basename($_SERVER['PHP_SELF']) == 'reserve.php' ? 'text-primary-600' : '' ?>"></i>
                    <span class="ml-3">Reserve Transportation</span>
                </a>
            </li>
            
            <!-- My Reservations -->
            <li>
                <a href="my-reservations.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-primary-50 group transition-colors <?= basename($_SERVER['PHP_SELF']) == 'my-reservations.php' ? 'bg-primary-50 text-primary-600' : '' ?>">
                    <i class="fas fa-list-check w-5 h-5 text-gray-500 transition duration-75 group-hover:text-primary-600 <?= basename($_SERVER['PHP_SELF']) == 'my-reservations.php' ? 'text-primary-600' : '' ?>"></i>
                    <span class="ml-3">My Reservations</span>
                </a>
            </li>
            
            <!-- Profile -->
            <li>
                <a href="profile.php" class="flex items-center p-3 text-gray-900 rounded-lg hover:bg-primary-50 group transition-colors <?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'bg-primary-50 text-primary-600' : '' ?>">
                    <i class="fas fa-user w-5 h-5 text-gray-500 transition duration-75 group-hover:text-primary-600 <?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'text-primary-600' : '' ?>"></i>
                    <span class="ml-3">Profile</span>
                </a>
            </li>
            
            <li class="pt-4 mt-4 space-y-2 border-t border-gray-200">
                <a href="../logout.php" class="flex items-center p-3 text-red-600 rounded-lg hover:bg-red-50 group transition-colors">
                    <i class="fas fa-sign-out-alt w-5 h-5"></i>
                    <span class="ml-3">Logout</span>
                </a>
            </li>
        </ul>
    </div>
</aside>

<!-- Alpine.js Store for Sidebar -->
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.store('sidebar', {
            open: false,
            toggle() {
                this.open = !this.open
            }
        })
    })
</script>
