<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotLoggedIn();

if (!isset($_GET['id'])) {
    header('Location: my_bookings.php');
    exit();
}

$booking_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Get booking details with car information
$stmt = $pdo->prepare("
    SELECT b.*, c.brand, c.model, c.year, c.license_plate, c.image_url, c.transmission, c.seats, c.fuel_type
    FROM bookings b 
    JOIN cars c ON b.car_id = c.id 
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: my_bookings.php');
    exit();
}

// Calculate dates
$start = new DateTime($booking['start_date']);
$end = new DateTime($booking['end_date']);
$today = new DateTime();
$interval = $start->diff($end);
$days = $interval->days;
$is_active = $booking['status'] === 'approved' && $end >= $today;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details - CarRental</title>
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
        <div class="max-w-4xl mx-auto">
            <!-- Back Button -->
            <a href="my_bookings.php" class="inline-flex items-center text-blue-600 hover:text-blue-800 mb-6">
                <i class="fas fa-arrow-left mr-2"></i> Back to My Bookings
            </a>

            <!-- Booking Details Card -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <!-- Header -->
                <div class="p-6 bg-gradient-to-r from-blue-600 to-blue-800 text-white">
                    <div class="flex justify-between items-start">
                        <div>
                            <h1 class="text-2xl font-bold mb-2">Booking Details</h1>
                            <p class="text-blue-100">Booking ID: #<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></p>
                        </div>
                        <span class="px-4 py-2 text-sm font-semibold rounded-full bg-white 
                            <?php 
                            switch($booking['status']) {
                                case 'pending':
                                    echo 'text-yellow-600';
                                    break;
                                case 'approved':
                                    echo $is_active ? 'text-green-600' : 'text-blue-600';
                                    break;
                                case 'completed':
                                    echo 'text-gray-600';
                                    break;
                                case 'rejected':
                                    echo 'text-red-600';
                                    break;
                            }
                            ?>">
                            <?php 
                            if ($booking['status'] === 'approved' && $is_active) {
                                echo 'Active';
                            } else {
                                echo ucfirst($booking['status']);
                            }
                            ?>
                        </span>
                    </div>
                </div>

                <div class="p-6">
                    <!-- Car Information -->
                    <div class="flex items-center bg-gray-50 p-4 rounded-lg mb-6">
                        <img src="<?php echo $booking['image_url']; ?>" alt="<?php echo $booking['brand'] . ' ' . $booking['model']; ?>" 
                             class="w-32 h-32 object-cover rounded-lg">
                        <div class="ml-6">
                            <h2 class="text-2xl font-bold"><?php echo $booking['brand'] . ' ' . $booking['model']; ?></h2>
                            <p class="text-gray-600"><?php echo $booking['year']; ?> • <?php echo $booking['transmission']; ?> • <?php echo $booking['seats']; ?> seats</p>
                            <p class="text-gray-600">License Plate: <?php echo $booking['license_plate']; ?></p>
                            <p class="text-gray-600">Fuel Type: <?php echo $booking['fuel_type']; ?></p>
                        </div>
                    </div>

                    <!-- Booking Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <h3 class="font-bold mb-4 text-lg">Rental Period</h3>
                            <div class="space-y-3">
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-check text-blue-600 w-8"></i>
                                    <div>
                                        <p class="text-sm text-gray-600">Pick-up Date & Time</p>
                                        <p class="font-medium"><?php echo $start->format('l, F d, Y'); ?></p>
                                        <p class="text-sm text-gray-500">10:00 AM</p>
                                    </div>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-times text-blue-600 w-8"></i>
                                    <div>
                                        <p class="text-sm text-gray-600">Return Date & Time</p>
                                        <p class="font-medium"><?php echo $end->format('l, F d, Y'); ?></p>
                                        <p class="text-sm text-gray-500">10:00 AM</p>
                                    </div>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-clock text-blue-600 w-8"></i>
                                    <div>
                                        <p class="text-sm text-gray-600">Duration</p>
                                        <p class="font-medium"><?php echo $days; ?> day(s)</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h3 class="font-bold mb-4 text-lg">Locations</h3>
                            <div class="space-y-3">
                                <div class="flex items-center">
                                    <i class="fas fa-map-marker-alt text-blue-600 w-8"></i>
                                    <div>
                                        <p class="text-sm text-gray-600">Pick-up Location</p>
                                        <p class="font-medium"><?php echo htmlspecialchars($booking['pickup_location'] ?: 'Main Office - Downtown'); ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-map-marker-alt text-blue-600 w-8"></i>
                                    <div>
                                        <p class="text-sm text-gray-600">Drop-off Location</p>
                                        <p class="font-medium"><?php echo htmlspecialchars($booking['dropoff_location'] ?: 'Main Office - Downtown'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Price Breakdown -->
                    <div class="bg-gray-50 p-6 rounded-lg mb-6">
                        <h3 class="font-bold mb-4 text-lg">Price Breakdown</h3>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span>Daily Rate:</span>
                                <span>$<?php echo number_format($booking['price_per_day'], 2); ?> × <?php echo $days; ?> days</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Insurance:</span>
                                <span>Included</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Taxes & Fees:</span>
                                <span>Included</span>
                            </div>
                            <div class="flex justify-between font-bold text-lg pt-2 border-t mt-2">
                                <span>Total Amount:</span>
                                <span class="text-blue-600">$<?php echo number_format($booking['total_price'], 2); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Special Requests -->
                    <?php if(!empty($booking['special_requests'])): ?>
                    <div class="mb-6">
                        <h3 class="font-bold mb-2 text-lg">Special Requests</h3>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-gray-700"><?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Booking Timeline -->
                    <div class="mb-6">
                        <h3 class="font-bold mb-4 text-lg">Booking Timeline</h3>
                        <div class="relative">
                            <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-300"></div>
                            <div class="space-y-6">
                                <div class="relative pl-12">
                                    <div class="absolute left-0 w-8 h-8 bg-green-500 rounded-full flex items-center justify-center text-white">
                                        <i class="fas fa-check text-sm"></i>
                                    </div>
                                    <div>
                                        <p class="font-medium">Booking Created</p>
                                        <p class="text-sm text-gray-500"><?php echo date('F d, Y h:i A', strtotime($booking['created_at'])); ?></p>
                                    </div>
                                </div>
                                <?php if($booking['status'] !== 'pending'): ?>
                                <div class="relative pl-12">
                                    <div class="absolute left-0 w-8 h-8 <?php echo in_array($booking['status'], ['approved', 'completed']) ? 'bg-green-500' : 'bg-red-500'; ?> rounded-full flex items-center justify-center text-white">
                                        <i class="fas <?php echo in_array($booking['status'], ['approved', 'completed']) ? 'fa-check' : 'fa-times'; ?> text-sm"></i>
                                    </div>
                                    <div>
                                        <p class="font-medium">Booking <?php echo ucfirst($booking['status']); ?></p>
                                        <p class="text-sm text-gray-500">Admin review completed</p>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <?php if($booking['status'] === 'completed'): ?>
                                <div class="relative pl-12">
                                    <div class="absolute left-0 w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center text-white">
                                        <i class="fas fa-flag-checkered text-sm"></i>
                                    </div>
                                    <div>
                                        <p class="font-medium">Rental Completed</p>
                                        <p class="text-sm text-gray-500">Vehicle returned</p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex justify-end space-x-3 pt-4 border-t">
                        <button onclick="window.print()" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700">
                            <i class="fas fa-print mr-2"></i> Print
                        </button>
                        <?php if($booking['status'] === 'pending'): ?>
                            <button onclick="cancelBooking(<?php echo $booking['id']; ?>)" 
                                    class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700">
                                <i class="fas fa-times mr-2"></i> Cancel Booking
                            </button>
                        <?php endif; ?>
                        <a href="mailto:support@carrental.com?subject=Question about booking #<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?>" 
                           class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                            <i class="fas fa-envelope mr-2"></i> Contact Support
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cancel Booking Modal (same as in my_bookings.php) -->
    <div id="cancelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-8 max-w-md">
            <h3 class="text-xl font-bold mb-4">Cancel Booking</h3>
            <p class="text-gray-600 mb-6">Are you sure you want to cancel this booking? This action cannot be undone.</p>
            <form id="cancelForm" method="POST" action="cancel_booking.php">
                <input type="hidden" name="booking_id" id="cancelBookingId">
                <div class="flex justify-end space-x-2">
                    <button type="button" onclick="closeCancelModal()" 
                            class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">
                        No, Keep it
                    </button>
                    <button type="submit" name="confirm_cancel" 
                            class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
                        Yes, Cancel Booking
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function cancelBooking(bookingId) {
        document.getElementById('cancelBookingId').value = bookingId;
        document.getElementById('cancelModal').classList.remove('hidden');
        document.getElementById('cancelModal').classList.add('flex');
    }
    
    function closeCancelModal() {
        document.getElementById('cancelModal').classList.add('hidden');
        document.getElementById('cancelModal').classList.remove('flex');
    }
    </script>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6 mt-12">
        <div class="container mx-auto px-4 text-center">
            <p>&copy; 2024 CarRental. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>