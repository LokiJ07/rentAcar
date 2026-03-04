<?php
require_once 'config/database.php';

// Get featured cars for display
$stmt = $pdo->query("SELECT * FROM cars WHERE status = 'available' ORDER BY RAND() LIMIT 4");
$featured_cars = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AJ Car Rental - Your Journey Starts Here</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
        }
        .hero-pattern {
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://images.unsplash.com/photo-1494976388531-d1058494cdd8?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');
            background-size: cover;
            background-position: center;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-blue-900 text-white shadow-lg sticky top-0 z-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="index.php" class="text-2xl font-bold flex items-center">
                    <i class="fas fa-car mr-2"></i>AJ Car Rental
                </a>
                
                <div class="hidden md:flex space-x-8">
                    <a href="index.php" class="hover:text-yellow-300 transition <?php echo basename($_SERVER['SCRIPT_NAME']) == 'index.php' ? 'text-yellow-300 font-bold' : ''; ?>">Home</a>
                    <a href="cars.php" class="hover:text-yellow-300 transition">Cars</a>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($_SESSION['user_role'] === 'admin'): ?>
                            <a href="admin/dashboard.php" class="hover:text-yellow-300 transition">Admin Panel</a>
                        <?php else: ?>
                            <a href="user/dashboard.php" class="hover:text-yellow-300 transition">Dashboard</a>
                            <a href="user/my_bookings.php" class="hover:text-yellow-300 transition">My Bookings</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <div class="flex items-center space-x-4">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <div class="relative group">
                            <button class="flex items-center space-x-2 hover:text-yellow-300 transition">
                                <i class="fas fa-user-circle text-xl"></i>
                                <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 hidden group-hover:block">
                                <?php if($_SESSION['user_role'] === 'admin'): ?>
                                    <a href="admin/dashboard.php" class="block px-4 py-2 text-gray-800 hover:bg-blue-50">Dashboard</a>
                                <?php else: ?>
                                    <a href="user/dashboard.php" class="block px-4 py-2 text-gray-800 hover:bg-blue-50">Dashboard</a>
                                    <a href="user/my_bookings.php" class="block px-4 py-2 text-gray-800 hover:bg-blue-50">My Bookings</a>
                                <?php endif; ?>
                                <div class="border-t my-2"></div>
                                <a href="logout.php" class="block px-4 py-2 text-gray-800 hover:bg-red-50">Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="hover:text-yellow-300 transition">Login</a>
                        <a href="register.php" class="bg-yellow-500 text-blue-900 px-4 py-2 rounded-lg hover:bg-yellow-400 transition font-semibold">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section - EXACTLY as you described -->
    <div class="hero-pattern text-white py-20">
        <div class="container mx-auto px-4">
            <div class="max-w-3xl">
                <h1 class="text-5xl font-bold mb-2">NEED A CAR?</h1>
                <p class="text-2xl mb-8">Back your journey with us!</p>
                
                <div class="bg-blue-900 bg-opacity-80 p-8 rounded-lg max-w-md">
                    <h2 class="text-xl font-bold mb-4">For bookings & advance reservations:</h2>
                    
                    <div class="space-y-4">
                        <div class="flex items-center">
                            <i class="fas fa-phone-alt text-yellow-400 w-8 text-xl"></i>
                            <span class="text-lg">CALL/TEXT: 09557159468</span>
                        </div>
                        
                        <div class="flex items-center">
                            <i class="fas fa-envelope text-yellow-400 w-8 text-xl"></i>
                            <span class="text-lg">AJCARRENTAL25@GMAIL.COM</span>
                        </div>
                        
                        <div class="flex items-start">
                            <i class="fas fa-map-marker-alt text-yellow-400 w-8 text-xl mt-1"></i>
                            <span class="text-lg">VAN DE SEAL | AJ CAR RENTAL WITH<br>TRAVEL AND TOURS - MANOLO</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Services Section -->
    <div class="container mx-auto px-4 py-16">
        <h2 class="text-3xl font-bold text-center mb-12 text-blue-900">SERVICES WE OFFERED:</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition text-center">
                <div class="bg-blue-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-heart text-blue-900 text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold mb-2 text-blue-900">Bridal Car Rental</h3>
                <p class="text-gray-600">Make your special day memorable with our elegant bridal cars</p>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition text-center">
                <div class="bg-blue-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-calendar-alt text-blue-900 text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold mb-2 text-blue-900">Event Car Rentals</h3>
                <p class="text-gray-600">Perfect vehicles for any occasion or celebration</p>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition text-center">
                <div class="bg-blue-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-exchange-alt text-blue-900 text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold mb-2 text-blue-900">Pick-up/Drop-off</h3>
                <p class="text-gray-600">Convenient transportation services for your needs</p>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition text-center">
                <div class="bg-blue-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-briefcase text-blue-900 text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold mb-2 text-blue-900">Corporate and Business use</h3>
                <p class="text-gray-600">Professional vehicles for your business needs</p>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition text-center">
                <div class="bg-blue-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-umbrella-beach text-blue-900 text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold mb-2 text-blue-900">Exclusive Tour and Packages</h3>
                <p class="text-gray-600">Discover destinations with our tour packages</p>
            </div>
            
            <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-xl transition text-center">
                <div class="bg-blue-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-steering-wheel text-blue-900 text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold mb-2 text-blue-900">Self-Drive Rentals</h3>
                <p class="text-gray-600">Drive yourself with our self-drive rental options</p>
            </div>
        </div>
    </div>

    <!-- Featured Cars Section -->
    <?php if(!empty($featured_cars)): ?>
    <div class="bg-gray-100 py-16">
        <div class="container mx-auto px-4">
            <h2 class="text-3xl font-bold text-center mb-12 text-blue-900">Featured Vehicles</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach($featured_cars as $car): ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition">
                    <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                         class="w-full h-48 object-cover">
                    <div class="p-4">
                        <h3 class="text-xl font-bold text-blue-900"><?php echo $car['brand'] . ' ' . $car['model']; ?></h3>
                        <p class="text-gray-600 text-sm mb-2"><?php echo $car['year']; ?> • <?php echo $car['transmission']; ?></p>
                        <div class="flex justify-between items-center">
                            <span class="text-2xl font-bold text-blue-900">$<?php echo $car['price_per_day']; ?><span class="text-sm text-gray-500">/day</span></span>
                            <a href="cars.php" class="bg-yellow-500 text-blue-900 px-3 py-1 rounded hover:bg-yellow-400 transition font-semibold text-sm">View</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-8">
                <a href="cars.php" class="inline-block bg-blue-900 text-white px-8 py-3 rounded-lg hover:bg-blue-800 transition font-semibold">
                    View All Cars
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Why Choose Us Section -->
    <div class="container mx-auto px-4 py-16">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="text-center">
                <div class="bg-blue-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-car text-blue-900 text-3xl"></i>
                </div>
                <h3 class="text-xl font-bold mb-2 text-blue-900">Quality Vehicles</h3>
                <p class="text-gray-600">Well-maintained cars for your comfort and safety</p>
            </div>
            
            <div class="text-center">
                <div class="bg-blue-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-tag text-blue-900 text-3xl"></i>
                </div>
                <h3 class="text-xl font-bold mb-2 text-blue-900">Affordable Rates</h3>
                <p class="text-gray-600">Competitive prices with no hidden charges</p>
            </div>
            
            <div class="text-center">
                <div class="bg-blue-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-headset text-blue-900 text-3xl"></i>
                </div>
                <h3 class="text-xl font-bold mb-2 text-blue-900">24/7 Support</h3>
                <p class="text-gray-600">We're here to help you anytime</p>
            </div>
        </div>
    </div>

    <!-- Contact/Booking Banner -->
    <div class="bg-blue-900 text-white py-12">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl font-bold mb-4">Ready to Start Your Journey?</h2>
            <p class="text-xl mb-6">Call us now for bookings and inquiries!</p>
            <div class="flex justify-center space-x-8">
                <div class="flex items-center">
                    <i class="fas fa-phone-alt text-yellow-400 mr-2"></i>
                    <span class="text-lg">09557159468</span>
                </div>
                <div class="flex items-center">
                    <i class="fas fa-envelope text-yellow-400 mr-2"></i>
                    <span class="text-lg">AJCARRENTAL25@GMAIL.COM</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-8">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h3 class="text-xl font-bold mb-4 flex items-center">
                        <i class="fas fa-car mr-2"></i>AJ Car Rental
                    </h3>
                    <p class="text-gray-400">Your trusted partner for quality car rentals and travel tours.</p>
                </div>
                
                <div>
                    <h4 class="font-bold mb-4">Contact Info</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li><i class="fas fa-phone mr-2 w-5"></i> 09557159468</li>
                        <li><i class="fas fa-envelope mr-2 w-5"></i> AJCARRENTAL25@GMAIL.COM</li>
                        <li><i class="fas fa-map-marker-alt mr-2 w-5"></i> Van De Seal | Manolo</li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="font-bold mb-4">Follow Us</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-400 hover:text-white transition text-2xl">
                            <i class="fab fa-facebook"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white transition text-2xl">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white transition text-2xl">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; <?php echo date('Y'); ?> AJ Car Rental with Travel and Tours. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>