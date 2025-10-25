<!-- Top Navigation Bar -->
<nav class="fixed top-0 z-50 w-full bg-white border-b border-gray-200 shadow-sm" x-data="{ profileOpen: false }">
    <div class="px-3 py-3 lg:px-5 lg:pl-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center justify-start">
                <!-- Mobile menu button -->
                <button @click="$store.sidebar.toggle()" type="button" class="inline-flex items-center p-2 text-sm text-gray-500 rounded-lg lg:hidden hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200">
                    <span class="sr-only">Open sidebar</span>
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                        <path clip-rule="evenodd" fill-rule="evenodd" d="M2 4.75A.75.75 0 012.75 4h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 4.75zm0 10.5a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5a.75.75 0 01-.75-.75zM2 10a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 10z"></path>
                    </svg>
                </button>
                
                <!-- Logo -->
                <a href="index.php" class="flex ml-2 md:mr-24">
                    <span class="self-center text-xl font-semibold sm:text-2xl whitespace-nowrap text-primary-600">
                        <i class="fas fa-truck-moving mr-2"></i>TNVS User
                    </span>
                </a>
            </div>
            
            <div class="flex items-center gap-3">
                <!-- User Profile Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" type="button" class="flex items-center text-sm bg-gray-100 rounded-full focus:ring-4 focus:ring-gray-300 hover:bg-gray-200 transition-colors p-1">
                        <img class="w-8 h-8 rounded-full object-cover" src="../img/<?= htmlspecialchars($profile_pic) ?>" alt="user photo">
                        <span class="px-3 text-gray-900 font-medium hidden sm:block"><?= htmlspecialchars($username) ?></span>
                        <i class="fas fa-chevron-down text-gray-600 text-xs mr-2"></i>
                    </button>
                    
                    <!-- Dropdown menu -->
                    <div x-show="open" 
                         @click.away="open = false"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute right-0 z-50 mt-2 w-48 bg-white divide-y divide-gray-100 rounded-lg shadow-lg border border-gray-200"
                         style="display: none;">
                        <div class="px-4 py-3">
                            <p class="text-sm text-gray-900 font-medium"><?= htmlspecialchars($username) ?></p>
                            <p class="text-sm text-gray-500 truncate">User</p>
                        </div>
                        <ul class="py-2">
                            <li>
                                <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-user mr-2"></i>Profile
                                </a>
                            </li>
                            <li>
                                <a href="../logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                    <i class="fas fa-sign-out-alt mr-2"></i>Sign out
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>
