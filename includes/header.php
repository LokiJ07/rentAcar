<?php
// Get the current directory depth to determine correct paths
$current_dir = dirname($_SERVER['SCRIPT_NAME']);
$root_path = str_repeat('../', substr_count($current_dir, '/') - 1);

// For files in root directory
if ($current_dir == '/' || $current_dir == '\\') {
    $root_path = '';
}

// Set page title dynamically
$page_title = "AJ Car Rental";
if (basename($_SERVER['SCRIPT_NAME']) == 'index.php') {
    $page_title = "Home - AJ Car Rental";
} elseif (basename($_SERVER['SCRIPT_NAME']) == 'cars.php') {
    $page_title = "Cars - AJ Car Rental";
} elseif (basename($_SERVER['SCRIPT_NAME']) == 'login.php') {
    $page_title = "Login - AJ Car Rental";
} elseif (basename($_SERVER['SCRIPT_NAME']) == 'register.php') {
    $page_title = "Register - AJ Car Rental";
} elseif (strpos($_SERVER['SCRIPT_NAME'], 'user/dashboard.php') !== false) {
    $page_title = "Dashboard - AJ Car Rental";
} elseif (strpos($_SERVER['SCRIPT_NAME'], 'user/my_bookings.php') !== false) {
    $page_title = "My Bookings - AJ Car Rental";
} elseif (strpos($_SERVER['SCRIPT_NAME'], 'admin/') !== false) {
    $page_title = "Admin - AJ Car Rental";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
        }
        .dropdown-menu {
            display: none;
        }
        .dropdown-menu.show {
            display: block;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-blue-900 text-white shadow-lg sticky top-0 z-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <!-- Logo -->
                <a href="<?php echo $root_path; ?>index.php" class="text-2xl font-bold hover:text-yellow-300 transition flex items-center">
                    <i class="fas fa-car mr-2"></i>AJ Car Rental
                </a>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="<?php echo $root_path; ?>index.php" 
                       class="hover:text-yellow-300 transition <?php echo basename($_SERVER['SCRIPT_NAME']) == 'index.php' ? 'text-yellow-300 font-bold' : ''; ?>">
                        <i class="fas fa-home mr-1"></i>Home
                    </a>
                    
                    <a href="<?php echo $root_path; ?>cars.php" 
                       class="hover:text-yellow-300 transition <?php echo basename($_SERVER['SCRIPT_NAME']) == 'cars.php' ? 'text-yellow-300 font-bold' : ''; ?>">
                        <i class="fas fa-car mr-1"></i>Cars
                    </a>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($_SESSION['user_role'] === 'admin'): ?>
                            <a href="<?php echo $root_path; ?>admin/dashboard.php" 
                               class="hover:text-yellow-300 transition <?php echo strpos($_SERVER['SCRIPT_NAME'], 'admin/') !== false ? 'text-yellow-300 font-bold' : ''; ?>">
                                <i class="fas fa-tachometer-alt mr-1"></i>Admin Panel
                            </a>
                        <?php else: ?>
                            <a href="<?php echo $root_path; ?>user/dashboard.php" 
                               class="hover:text-yellow-300 transition <?php echo strpos($_SERVER['SCRIPT_NAME'], 'user/') !== false && basename($_SERVER['SCRIPT_NAME']) == 'dashboard.php' ? 'text-yellow-300 font-bold' : ''; ?>">
                                <i class="fas fa-tachometer-alt mr-1"></i>Dashboard
                            </a>
                            <a href="<?php echo $root_path; ?>user/my_bookings.php" 
                               class="hover:text-yellow-300 transition <?php echo basename($_SERVER['SCRIPT_NAME']) == 'my_bookings.php' ? 'text-yellow-300 font-bold' : ''; ?>">
                                <i class="fas fa-calendar-check mr-1"></i>My Bookings
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Right Side Menu -->
                <div class="flex items-center space-x-4">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <!-- User Dropdown - ON CLICK VERSION -->
                        <div class="relative">
                            <button onclick="toggleDropdown()" class="flex items-center space-x-2 hover:text-yellow-300 transition focus:outline-none" id="dropdownButton">
                                <i class="fas fa-user-circle text-xl"></i>
                                <span class="hidden sm:inline"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                                <i class="fas fa-chevron-down text-xs transition-transform duration-200" id="dropdownArrow"></i>
                            </button>
                            
                            <!-- Dropdown Menu -->
                            <div id="dropdownMenu" class="absolute right-0 mt-2 w-56 bg-white rounded-lg shadow-xl py-2 hidden z-50">
                                <div class="px-4 py-2 border-b">
                                    <p class="text-sm text-gray-600">Signed in as</p>
                                    <p class="font-bold text-blue-900 truncate"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                                </div>
                                
                                <?php if($_SESSION['user_role'] === 'admin'): ?>
                                    <a href="<?php echo $root_path; ?>admin/dashboard.php" class="block px-4 py-2 text-gray-800 hover:bg-blue-50 transition">
                                        <i class="fas fa-tachometer-alt w-5 mr-2 text-blue-900"></i>Dashboard
                                    </a>
                                    <a href="<?php echo $root_path; ?>admin/manage_cars.php" class="block px-4 py-2 text-gray-800 hover:bg-blue-50 transition">
                                        <i class="fas fa-car w-5 mr-2 text-blue-900"></i>Manage Cars
                                    </a>
                                    <a href="<?php echo $root_path; ?>admin/manage_bookings.php" class="block px-4 py-2 text-gray-800 hover:bg-blue-50 transition">
                                        <i class="fas fa-calendar-alt w-5 mr-2 text-blue-900"></i>Manage Bookings
                                    </a>
                                <?php else: ?>
                                    <a href="<?php echo $root_path; ?>user/dashboard.php" class="block px-4 py-2 text-gray-800 hover:bg-blue-50 transition">
                                        <i class="fas fa-tachometer-alt w-5 mr-2 text-blue-900"></i>Dashboard
                                    </a>
                                    <a href="<?php echo $root_path; ?>user/my_bookings.php" class="block px-4 py-2 text-gray-800 hover:bg-blue-50 transition">
                                        <i class="fas fa-calendar-check w-5 mr-2 text-blue-900"></i>My Bookings
                                    </a>
                                    <a href="<?php echo $root_path; ?>user/profile.php" class="block px-4 py-2 text-gray-800 hover:bg-blue-50 transition">
                                        <i class="fas fa-user w-5 mr-2 text-blue-900"></i>Profile
                                    </a>
                                <?php endif; ?>
                                
                                <div class="border-t my-2"></div>
                                
                                <a href="<?php echo $root_path; ?>logout.php" class="block px-4 py-2 text-gray-800 hover:bg-red-50 transition">
                                    <i class="fas fa-sign-out-alt w-5 mr-2 text-red-600"></i>Logout
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Login/Register Buttons -->
                        <a href="<?php echo $root_path; ?>login.php" 
                           class="hover:text-yellow-300 transition <?php echo basename($_SERVER['SCRIPT_NAME']) == 'login.php' ? 'text-yellow-300 font-bold' : ''; ?>">
                            <i class="fas fa-sign-in-alt mr-1"></i>Login
                        </a>
                        <a href="<?php echo $root_path; ?>register.php" 
                           class="bg-yellow-500 text-blue-900 px-4 py-2 rounded-lg hover:bg-yellow-400 transition font-semibold">
                            <i class="fas fa-user-plus mr-1"></i>Register
                        </a>
                    <?php endif; ?>
                    
                    <!-- Mobile Menu Button -->
                    <button class="md:hidden text-2xl hover:text-yellow-300 transition" onclick="toggleMobileMenu()">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>
            
            <!-- Mobile Menu -->
            <div id="mobileMenu" class="hidden md:hidden pb-4">
                <div class="flex flex-col space-y-3 pt-2 border-t border-blue-800">
                    <a href="<?php echo $root_path; ?>index.php" class="hover:text-yellow-300 transition py-2 flex items-center">
                        <i class="fas fa-home w-6"></i>Home
                    </a>
                    <a href="<?php echo $root_path; ?>cars.php" class="hover:text-yellow-300 transition py-2 flex items-center">
                        <i class="fas fa-car w-6"></i>Cars
                    </a>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($_SESSION['user_role'] === 'admin'): ?>
                            <a href="<?php echo $root_path; ?>admin/dashboard.php" class="hover:text-yellow-300 transition py-2 flex items-center">
                                <i class="fas fa-tachometer-alt w-6"></i>Admin Panel
                            </a>
                            <a href="<?php echo $root_path; ?>admin/manage_cars.php" class="hover:text-yellow-300 transition py-2 flex items-center">
                                <i class="fas fa-car w-6"></i>Manage Cars
                            </a>
                            <a href="<?php echo $root_path; ?>admin/manage_bookings.php" class="hover:text-yellow-300 transition py-2 flex items-center">
                                <i class="fas fa-calendar-alt w-6"></i>Manage Bookings
                            </a>
                        <?php else: ?>
                            <a href="<?php echo $root_path; ?>user/dashboard.php" class="hover:text-yellow-300 transition py-2 flex items-center">
                                <i class="fas fa-tachometer-alt w-6"></i>Dashboard
                            </a>
                            <a href="<?php echo $root_path; ?>user/my_bookings.php" class="hover:text-yellow-300 transition py-2 flex items-center">
                                <i class="fas fa-calendar-check w-6"></i>My Bookings
                            </a>
                            <a href="<?php echo $root_path; ?>user/profile.php" class="hover:text-yellow-300 transition py-2 flex items-center">
                                <i class="fas fa-user w-6"></i>Profile
                            </a>
                        <?php endif; ?>
                        <a href="<?php echo $root_path; ?>logout.php" class="hover:text-yellow-300 transition py-2 flex items-center">
                            <i class="fas fa-sign-out-alt w-6"></i>Logout
                        </a>
                    <?php else: ?>
                        <a href="<?php echo $root_path; ?>login.php" class="hover:text-yellow-300 transition py-2 flex items-center">
                            <i class="fas fa-sign-in-alt w-6"></i>Login
                        </a>
                        <a href="<?php echo $root_path; ?>register.php" class="hover:text-yellow-300 transition py-2 flex items-center">
                            <i class="fas fa-user-plus w-6"></i>Register
                        </a>
                    <?php endif; ?>
                </div>
                
                <!-- Mobile Contact Info -->
                <div class="mt-4 pt-4 border-t border-blue-800 text-sm">
                    <p class="mb-2"><i class="fas fa-phone-alt text-yellow-400 mr-2"></i>09557159468</p>
                    <p><i class="fas fa-envelope text-yellow-400 mr-2"></i>AJCARRENTAL25@GMAIL.COM</p>
                </div>
            </div>
        </div>
    </nav>

    <script>
    // Toggle dropdown menu on click
    function toggleDropdown() {
        const menu = document.getElementById('dropdownMenu');
        const arrow = document.getElementById('dropdownArrow');
        
        menu.classList.toggle('hidden');
        menu.classList.toggle('show');
        
        // Rotate arrow
        if (menu.classList.contains('show')) {
            arrow.style.transform = 'rotate(180deg)';
        } else {
            arrow.style.transform = 'rotate(0deg)';
        }
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const menu = document.getElementById('dropdownMenu');
        const button = document.getElementById('dropdownButton');
        const arrow = document.getElementById('dropdownArrow');
        
        if (!button.contains(event.target) && !menu.contains(event.target)) {
            if (menu && !menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                menu.classList.remove('show');
                if (arrow) {
                    arrow.style.transform = 'rotate(0deg)';
                }
            }
        }
    });

    // Mobile menu toggle
    function toggleMobileMenu() {
        const menu = document.getElementById('mobileMenu');
        menu.classList.toggle('hidden');
    }

    // Close mobile menu when clicking a link
    document.querySelectorAll('#mobileMenu a').forEach(link => {
        link.addEventListener('click', function() {
            document.getElementById('mobileMenu').classList.add('hidden');
        });
    });

    // Close mobile menu when clicking outside
    document.addEventListener('click', function(event) {
        const menu = document.getElementById('mobileMenu');
        const button = event.target.closest('button');
        
        if (menu && !menu.classList.contains('hidden')) {
            if (!button || !button.hasAttribute('onclick') || button.getAttribute('onclick').indexOf('toggleMobileMenu') === -1) {
                menu.classList.add('hidden');
            }
        }
    });

    // Prevent dropdown from closing when clicking inside the menu
    document.getElementById('dropdownMenu')?.addEventListener('click', function(event) {
        event.stopPropagation();
    });
    </script>

    <main class="container mx-auto px-3 py-1">