<!-- Topbar -->
<nav class="fixed top-0 left-0 right-0 bg-white border-b border-gray-200 z-40 no-print">
    <div class="px-4 py-3">
        <div class="flex items-center justify-between">
            <!-- Logo and Menu Toggle -->
            <div class="flex items-center space-x-4">
                <button id="sidebarToggle" class="p-2 rounded-lg hover:bg-gray-100 lg:hidden">
                    <i class="fas fa-bars text-gray-600"></i>
                </button>
                <a href="index.php" class="flex items-center space-x-3">
                    <img src="img/logo.png" alt="Logo" class="h-10 w-auto">
                    <span class="text-xl font-bold text-primary-600 hidden md:block">TNVS Logistics</span>
                </a>
            </div>
            
            <!-- Search Bar -->
            <div class="hidden md:flex flex-1 max-w-md mx-8">
                <div class="relative w-full">
                    <input type="text" 
                           placeholder="Search..." 
                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>
            
            <!-- Right Side Icons -->
            <div class="flex items-center space-x-4">
                <!-- Notifications -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="relative p-2 rounded-lg hover:bg-gray-100">
                        <i class="fas fa-bell text-gray-600 text-lg"></i>
                        <span id="notificationBadge" class="hidden absolute top-1 right-1 min-w-[18px] h-[18px] bg-red-500 text-white text-xs rounded-full flex items-center justify-center font-bold"></span>
                    </button>
                    
                    <!-- Notification Dropdown -->
                    <div x-show="open" 
                         @click.away="open = false"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-96 bg-white rounded-lg shadow-xl border border-gray-200 z-50"
                         style="display: none;">
                        
                        <!-- Header -->
                        <div class="flex items-center justify-between p-4 border-b border-gray-200">
                            <h3 class="font-semibold text-gray-900">Notifications</h3>
                            <button onclick="markAllAsRead()" class="text-xs text-primary-600 hover:text-primary-700 font-medium">
                                Mark all as read
                            </button>
                        </div>
                        
                        <!-- Notifications List -->
                        <div id="notificationsList" class="max-h-96 overflow-y-auto">
                            <div class="flex items-center justify-center py-8">
                                <i class="fas fa-spinner fa-spin text-gray-400 text-2xl"></i>
                            </div>
                        </div>
                        
                        <!-- Footer -->
                        <div class="p-3 border-t border-gray-200 text-center">
                            <a href="notifications.php" class="text-sm text-primary-600 hover:text-primary-700 font-medium">
                                View all notifications
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" 
                            class="flex items-center space-x-3 p-2 rounded-lg hover:bg-gray-100">
                        <img src="<?= $profile_pic ?? 'img/default-profile.jpg' ?>" 
                             alt="Profile" 
                             class="w-8 h-8 rounded-full object-cover border-2 border-primary-500">
                        <div class="hidden md:block text-left">
                            <p class="text-sm font-semibold text-gray-700"><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></p>
                            <p class="text-xs text-gray-500"><?= ucfirst($_SESSION['role'] ?? 'Admin') ?></p>
                        </div>
                        <i class="fas fa-chevron-down text-gray-400 text-sm"></i>
                    </button>
                    
                    <!-- Dropdown Menu -->
                    <div x-show="open" 
                         @click.away="open = false"
                         x-transition
                         class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-2">
                        <a href="profile.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-user w-5"></i>
                            <span>Profile</span>
                        </a>
                        <a href="settings.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-cog w-5"></i>
                            <span>Settings</span>
                        </a>
                        <hr class="my-2">
                        <a href="../logout.php" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                            <i class="fas fa-sign-out-alt w-5"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- Alpine.js for dropdown functionality -->
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
