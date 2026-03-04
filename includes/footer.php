    </main>
    
    <!-- Footer -->
    <footer class="bg-blue-900 text-white py-12 mt-12">
        <div class="container mx-auto px-4">
            <!-- Main Footer Content -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-8">
                <!-- Company Info -->
                <div>
                    <div class="flex items-center mb-4">
                        <i class="fas fa-car text-yellow-400 text-2xl mr-2"></i>
                        <h3 class="text-2xl font-bold">AJ Car Rental</h3>
                    </div>
                    <p class="text-blue-200 mb-4">Your trusted partner for quality car rentals and travel tours. Back your journey with us!</p>
                    <div class="flex space-x-3">
                        <a href="#" class="bg-blue-800 w-10 h-10 rounded-full flex items-center justify-center hover:bg-yellow-500 transition group">
                            <i class="fab fa-facebook-f text-white group-hover:text-blue-900"></i>
                        </a>
                        <a href="#" class="bg-blue-800 w-10 h-10 rounded-full flex items-center justify-center hover:bg-yellow-500 transition group">
                            <i class="fab fa-twitter text-white group-hover:text-blue-900"></i>
                        </a>
                        <a href="#" class="bg-blue-800 w-10 h-10 rounded-full flex items-center justify-center hover:bg-yellow-500 transition group">
                            <i class="fab fa-instagram text-white group-hover:text-blue-900"></i>
                        </a>
                        <a href="#" class="bg-blue-800 w-10 h-10 rounded-full flex items-center justify-center hover:bg-yellow-500 transition group">
                            <i class="fab fa-youtube text-white group-hover:text-blue-900"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div>
                    <h4 class="text-lg font-bold mb-4 flex items-center">
                        <i class="fas fa-link text-yellow-400 mr-2"></i>Quick Links
                    </h4>
                    <ul class="space-y-3">
                        <li>
                            <a href="<?php echo $root_path; ?>index.php" class="text-blue-200 hover:text-yellow-400 transition flex items-center">
                                <i class="fas fa-chevron-right text-xs mr-2"></i>Home
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $root_path; ?>cars.php" class="text-blue-200 hover:text-yellow-400 transition flex items-center">
                                <i class="fas fa-chevron-right text-xs mr-2"></i>Cars for Rent
                            </a>
                        </li>
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <?php if($_SESSION['user_role'] === 'user'): ?>
                                <li>
                                    <a href="<?php echo $root_path; ?>user/dashboard.php" class="text-blue-200 hover:text-yellow-400 transition flex items-center">
                                        <i class="fas fa-chevron-right text-xs mr-2"></i>My Dashboard
                                    </a>
                                </li>
                                <li>
                                    <a href="<?php echo $root_path; ?>user/my_bookings.php" class="text-blue-200 hover:text-yellow-400 transition flex items-center">
                                        <i class="fas fa-chevron-right text-xs mr-2"></i>My Bookings
                                    </a>
                                </li>
                            <?php elseif($_SESSION['user_role'] === 'admin'): ?>
                                <li>
                                    <a href="<?php echo $root_path; ?>admin/dashboard.php" class="text-blue-200 hover:text-yellow-400 transition flex items-center">
                                        <i class="fas fa-chevron-right text-xs mr-2"></i>Admin Dashboard
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php else: ?>
                            <li>
                                <a href="<?php echo $root_path; ?>login.php" class="text-blue-200 hover:text-yellow-400 transition flex items-center">
                                    <i class="fas fa-chevron-right text-xs mr-2"></i>Login
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo $root_path; ?>register.php" class="text-blue-200 hover:text-yellow-400 transition flex items-center">
                                    <i class="fas fa-chevron-right text-xs mr-2"></i>Register
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <!-- Services -->
                <div>
                    <h4 class="text-lg font-bold mb-4 flex items-center">
                        <i class="fas fa-cogs text-yellow-400 mr-2"></i>Our Services
                    </h4>
                    <ul class="space-y-3">
                        <li class="text-blue-200 flex items-center">
                            <i class="fas fa-heart text-yellow-400 mr-2 text-sm"></i>Bridal Car Rental
                        </li>
                        <li class="text-blue-200 flex items-center">
                            <i class="fas fa-calendar-alt text-yellow-400 mr-2 text-sm"></i>Event Car Rentals
                        </li>
                        <li class="text-blue-200 flex items-center">
                            <i class="fas fa-exchange-alt text-yellow-400 mr-2 text-sm"></i>Pick-up/Drop-off
                        </li>
                        <li class="text-blue-200 flex items-center">
                            <i class="fas fa-briefcase text-yellow-400 mr-2 text-sm"></i>Corporate & Business
                        </li>
                        <li class="text-blue-200 flex items-center">
                            <i class="fas fa-umbrella-beach text-yellow-400 mr-2 text-sm"></i>Exclusive Tours
                        </li>
                        <li class="text-blue-200 flex items-center">
                            <i class="fas fa-steering-wheel text-yellow-400 mr-2 text-sm"></i>Self-Drive Rentals
                        </li>
                    </ul>
                </div>
                
                <!-- Contact Info -->
                <div>
                    <h4 class="text-lg font-bold mb-4 flex items-center">
                        <i class="fas fa-phone-alt text-yellow-400 mr-2"></i>Contact Us
                    </h4>
                    <ul class="space-y-4">
                        <li class="flex items-start">
                            <i class="fas fa-map-marker-alt text-yellow-400 mt-1 mr-3"></i>
                            <span class="text-blue-200">Van De Seal | AJ Car Rental with Travel and Tours - Manolo</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-phone-alt text-yellow-400 mr-3"></i>
                            <span class="text-blue-200">0955 715 9468</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-envelope text-yellow-400 mr-3"></i>
                            <span class="text-blue-200">AJCARRENTAL25@GMAIL.COM</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-clock text-yellow-400 mr-3"></i>
                            <span class="text-blue-200">Mon - Sun: 8:00 AM - 8:00 PM</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Bottom Bar -->
            <div class="border-t border-blue-800 pt-8 mt-8">
                <div class="flex flex-col md:flex-row justify-between items-center">
                    <p class="text-blue-300 text-sm mb-4 md:mb-0">
                        &copy; <?php echo date('Y'); ?> AJ Car Rental with Travel and Tours. All rights reserved.
                    </p>
                    <div class="flex space-x-6">
                        <a href="#" class="text-blue-300 hover:text-yellow-400 text-sm transition">Privacy Policy</a>
                        <a href="#" class="text-blue-300 hover:text-yellow-400 text-sm transition">Terms of Service</a>
                        <a href="#" class="text-blue-300 hover:text-yellow-400 text-sm transition">Cancellation Policy</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Back to Top Button -->
    <button onclick="window.scrollTo({top: 0, behavior: 'smooth'})" 
            class="fixed bottom-8 right-8 bg-yellow-500 text-blue-900 w-12 h-12 rounded-full shadow-lg hover:bg-yellow-400 transition hidden z-50"
            id="backToTop">
        <i class="fas fa-arrow-up"></i>
    </button>
    
    <!-- Floating Contact Button (Optional) -->
    <div class="fixed bottom-8 left-8 z-50">
        <button onclick="showQuickContact()" class="bg-blue-900 text-white px-4 py-3 rounded-full shadow-lg hover:bg-blue-800 transition flex items-center">
            <i class="fas fa-headset mr-2"></i>
            <span>Need Help?</span>
        </button>
    </div>
    
    <!-- Quick Contact Modal -->
    <div id="quickContactModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
            <div class="text-center">
                <div class="bg-blue-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-headset text-blue-900 text-3xl"></i>
                </div>
                
                <h3 class="text-2xl font-bold mb-2 text-gray-800">Contact Support</h3>
                <p class="text-gray-600 mb-6">For immediate assistance, you can reach us through:</p>
                
                <div class="space-y-4 mb-6">
                    <div class="flex items-center justify-center space-x-3">
                        <i class="fas fa-phone-alt text-yellow-500"></i>
                        <span class="font-bold text-lg">0955 715 9468</span>
                    </div>
                    <div class="flex items-center justify-center space-x-3">
                        <i class="fas fa-envelope text-yellow-500"></i>
                        <span class="font-bold">AJCARRENTAL25@GMAIL.COM</span>
                    </div>
                </div>
                
                <button onclick="closeQuickContactModal()" 
                        class="bg-blue-900 text-white px-6 py-2 rounded-lg hover:bg-blue-800 transition font-medium w-full">
                    Close
                </button>
            </div>
        </div>
    </div>
    
    <script>
    // Back to top button visibility
    window.onscroll = function() {
        const button = document.getElementById('backToTop');
        if (document.body.scrollTop > 200 || document.documentElement.scrollTop > 200) {
            button.classList.remove('hidden');
        } else {
            button.classList.add('hidden');
        }
    };
    
    // Quick contact modal functions
    function showQuickContact() {
        document.getElementById('quickContactModal').classList.remove('hidden');
        document.getElementById('quickContactModal').classList.add('flex');
    }
    
    function closeQuickContactModal() {
        document.getElementById('quickContactModal').classList.add('hidden');
        document.getElementById('quickContactModal').classList.remove('flex');
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('quickContactModal');
        if (event.target == modal) {
            closeQuickContactModal();
        }
    };
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });
    </script>
    
</body>
</html>