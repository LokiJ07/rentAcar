<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotLoggedIn();

if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

$booking_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Get booking details with car and user information
$stmt = $pdo->prepare("
    SELECT b.*, c.brand, c.model, c.year, c.license_plate, c.image_url, c.price_per_day,
           u.full_name, u.email, u.phone
    FROM bookings b 
    JOIN cars c ON b.car_id = c.id 
    JOIN users u ON b.user_id = u.id 
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: dashboard.php');
    exit();
}

// Calculate dates
$start = new DateTime($booking['start_date']);
$end = new DateTime($booking['end_date']);
$interval = $start->diff($end);
$days = $interval->days;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation - CarRental</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white shadow-lg">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="../index.php" class="text-2xl font-bold">CarRental</a>
                <div class="space-x-6">
                    <a href="../index.php" class="hover:text-blue-200">Home</a>
                    <a href="../cars.php" class="hover:text-blue-200">Cars</a>
                    <a href="dashboard.php" class="hover:text-blue-200">Dashboard</a>
                    <a href="../logout.php" class="hover:text-blue-200">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-3xl mx-auto">
            <!-- Success Message -->
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-check-circle mr-2"></i>
                Booking submitted successfully! Your booking is pending approval.
            </div>

            <!-- Confirmation Card -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="p-6 bg-green-600 text-white text-center">
                    <i class="fas fa-check-circle text-5xl mb-4"></i>
                    <h1 class="text-2xl font-bold">Booking Confirmed!</h1>
                    <p class="text-green-100">Booking ID: #<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></p>
                </div>
                
                <div class="p-6">
                    <!-- Car Summary -->
                    <div class="flex items-center bg-gray-50 p-4 rounded-lg mb-6">
                        <img src="<?php echo $booking['image_url']; ?>" alt="<?php echo $booking['brand'] . ' ' . $booking['model']; ?>" 
                             class="w-24 h-24 object-cover rounded-lg">
                        <div class="ml-4">
                            <h2 class="text-xl font-bold"><?php echo $booking['brand'] . ' ' . $booking['model']; ?></h2>
                            <p class="text-gray-600"><?php echo $booking['year']; ?> • License: <?php echo $booking['license_plate']; ?></p>
                        </div>
                    </div>
                    
                    <!-- Booking Details -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <h3 class="font-bold mb-4">Rental Period</h3>
                            <div class="space-y-2">
                                <div class="flex items-center text-gray-700">
                                    <i class="fas fa-calendar-check text-blue-600 w-6"></i>
                                    <span>Pick-up: <?php echo $start->format('F d, Y'); ?></span>
                                </div>
                                <div class="flex items-center text-gray-700">
                                    <i class="fas fa-calendar-times text-blue-600 w-6"></i>
                                    <span>Return: <?php echo $end->format('F d, Y'); ?></span>
                                </div>
                                <div class="flex items-center text-gray-700">
                                    <i class="fas fa-clock text-blue-600 w-6"></i>
                                    <span>Duration: <?php echo $days; ?> day(s)</span>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="font-bold mb-4">Locations</h3>
                            <div class="space-y-2">
                                <div class="flex items-center text-gray-700">
                                    <i class="fas fa-map-marker-alt text-blue-600 w-6"></i>
                                    <span>Pick-up: <?php echo htmlspecialchars($booking['pickup_location'] ?: 'Main Office'); ?></span>
                                </div>
                                <div class="flex items-center text-gray-700">
                                    <i class="fas fa-map-marker-alt text-blue-600 w-6"></i>
                                    <span>Drop-off: <?php echo htmlspecialchars($booking['dropoff_location'] ?: 'Main Office'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Price Breakdown -->
                    <div class="bg-gray-50 p-4 rounded-lg mb-6">
                        <h3 class="font-bold mb-4">Payment Summary</h3>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span>Daily Rate:</span>
                                <span>$<?php echo number_format($booking['price_per_day'], 2); ?> x <?php echo $days; ?> days</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Insurance:</span>
                                <span>Included</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Taxes & Fees:</span>
                                <span>Included</span>
                            </div>
                            <div class="flex justify-between font-bold text-lg pt-2 border-t">
                                <span>Total Amount:</span>
                                <span class="text-blue-600">$<?php echo number_format($booking['total_price'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Customer Information -->
                    <div class="mb-6">
                        <h3 class="font-bold mb-4">Customer Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">Full Name</p>
                                <p class="font-medium"><?php echo htmlspecialchars($booking['full_name']); ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Email</p>
                                <p class="font-medium"><?php echo htmlspecialchars($booking['email']); ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Phone</p>
                                <p class="font-medium"><?php echo htmlspecialchars($booking['phone'] ?: 'Not provided'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Special Requests -->
                    <?php if(!empty($booking['special_requests'])): ?>
                    <div class="mb-6">
                        <h3 class="font-bold mb-2">Special Requests</h3>
                        <p class="text-gray-700 bg-gray-50 p-3 rounded"><?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Status -->
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                        <div class="flex items-center">
                            <i class="fas fa-info-circle text-yellow-600 text-xl mr-3"></i>
                            <div>
                                <p class="font-bold text-yellow-800">Booking Status: Pending Approval</p>
                                <p class="text-sm text-yellow-600">Your booking is waiting for admin confirmation. You will be notified once it's approved.</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex justify-between">
                        <a href="dashboard.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition duration-300">
                            <i class="fas fa-tachometer-alt mr-2"></i> Go to Dashboard
                        </a>
                        <button onclick="window.print()" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition duration-300">
                            <i class="fas fa-print mr-2"></i> Print Confirmation
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Important Notes -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mt-6">
                <h3 class="font-bold text-blue-800 mb-2"><i class="fas fa-info-circle mr-2"></i>Important Information</h3>
                <ul class="text-sm text-blue-700 space-y-1">
                    <li>• Please bring your driver's license and ID when picking up the car</li>
                    <li>• Fuel policy: Full-to-Full (return with full tank)</li>
                    <li>• Cancellation policy: Free cancellation up to 24 hours before pick-up</li>
                    <li>• For any changes, please contact our customer service</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6 mt-12">
        <div class="container mx-auto px-4 text-center">
            <p>&copy; 2024 CarRental. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>