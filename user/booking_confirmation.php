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
           c.transmission, c.seats, c.fuel_type,
           u.full_name, u.email, u.phone, u.address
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
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4 text-center">
        <h1 class="text-4xl font-bold mb-2">Booking Confirmation</h1>
        <p class="text-xl text-blue-200">Thank you for choosing AJ Car Rental!</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <div class="max-w-4xl mx-auto">
        <!-- Success Message -->
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg flex items-center">
            <i class="fas fa-check-circle text-green-600 text-2xl mr-3"></i>
            <div>
                <p class="font-bold">Booking Submitted Successfully!</p>
                <p class="text-sm">Your booking is now pending approval. We'll notify you once it's confirmed.</p>
            </div>
        </div>

        <!-- Confirmation Card -->
        <div class="bg-white rounded-lg shadow-xl overflow-hidden">
            <!-- Success Header -->
            <div class="bg-gradient-to-r from-green-600 to-green-700 px-6 py-8 text-white text-center">
                <div class="bg-white rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check-circle text-green-600 text-4xl"></i>
                </div>
                <h2 class="text-3xl font-bold mb-2">Booking Confirmed!</h2>
                <p class="text-green-100 text-lg">Booking ID: <span class="font-mono font-bold">#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></span></p>
            </div>
            
            <div class="p-8">
                <!-- Car Summary -->
                <div class="flex items-center bg-blue-50 p-4 rounded-lg mb-8">
                    <img src="<?php echo $booking['image_url']; ?>" alt="<?php echo $booking['brand'] . ' ' . $booking['model']; ?>" 
                         class="w-24 h-24 object-cover rounded-lg shadow-md">
                    <div class="ml-6">
                        <h3 class="text-2xl font-bold text-blue-900"><?php echo $booking['brand'] . ' ' . $booking['model']; ?></h3>
                        <div class="flex flex-wrap gap-2 mt-2">
                            <span class="text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded"><?php echo $booking['year']; ?></span>
                            <span class="text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded"><?php echo $booking['transmission']; ?></span>
                            <span class="text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded"><?php echo $booking['seats']; ?> seats</span>
                            <span class="text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded"><?php echo $booking['fuel_type']; ?></span>
                        </div>
                        <p class="text-gray-600 mt-1">License Plate: <?php echo $booking['license_plate']; ?></p>
                    </div>
                </div>

                <!-- Booking Details Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                    <!-- Rental Period -->
                    <div class="bg-gray-50 p-5 rounded-lg">
                        <h3 class="font-bold text-lg text-blue-900 mb-4 flex items-center">
                            <i class="fas fa-calendar-alt mr-2"></i>
                            Rental Period
                        </h3>
                        <div class="space-y-3">
                            <div class="flex items-start">
                                <div class="bg-green-100 rounded-full w-8 h-8 flex items-center justify-center mr-3 flex-shrink-0">
                                    <i class="fas fa-calendar-check text-green-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Pick-up Date</p>
                                    <p class="font-semibold"><?php echo $start->format('l, F d, Y'); ?></p>
                                    <p class="text-sm text-gray-500">10:00 AM</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <div class="bg-red-100 rounded-full w-8 h-8 flex items-center justify-center mr-3 flex-shrink-0">
                                    <i class="fas fa-calendar-times text-red-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Return Date</p>
                                    <p class="font-semibold"><?php echo $end->format('l, F d, Y'); ?></p>
                                    <p class="text-sm text-gray-500">10:00 AM</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <div class="bg-blue-100 rounded-full w-8 h-8 flex items-center justify-center mr-3 flex-shrink-0">
                                    <i class="fas fa-clock text-blue-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Duration</p>
                                    <p class="font-semibold"><?php echo $days; ?> day<?php echo $days > 1 ? 's' : ''; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Locations -->
                    <div class="bg-gray-50 p-5 rounded-lg">
                        <h3 class="font-bold text-lg text-blue-900 mb-4 flex items-center">
                            <i class="fas fa-map-marker-alt mr-2"></i>
                            Locations
                        </h3>
                        <div class="space-y-3">
                            <div class="flex items-start">
                                <div class="bg-green-100 rounded-full w-8 h-8 flex items-center justify-center mr-3 flex-shrink-0">
                                    <i class="fas fa-map-pin text-green-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Pick-up Location</p>
                                    <p class="font-semibold"><?php echo isset($booking['pickup_location']) ? htmlspecialchars($booking['pickup_location']) : 'Main Branch - Downtown'; ?></p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <div class="bg-red-100 rounded-full w-8 h-8 flex items-center justify-center mr-3 flex-shrink-0">
                                    <i class="fas fa-map-pin text-red-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Drop-off Location</p>
                                    <p class="font-semibold"><?php echo isset($booking['dropoff_location']) ? htmlspecialchars($booking['dropoff_location']) : 'Main Branch - Downtown'; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Price Breakdown -->
                <div class="bg-gradient-to-r from-blue-50 to-blue-100 p-6 rounded-lg mb-8">
                    <h3 class="font-bold text-xl text-blue-900 mb-4 flex items-center">
                        <i class="fas fa-receipt mr-2"></i>
                        Payment Summary
                    </h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-2 border-b border-blue-200">
                            <span class="text-gray-700">Daily Rate:</span>
                            <span class="font-semibold">₱<?php echo number_format($booking['price_per_day'], 2); ?> × <?php echo $days; ?> days</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-blue-200">
                            <span class="text-gray-700">Subtotal:</span>
                            <span class="font-semibold">₱<?php echo number_format($booking['price_per_day'] * $days, 2); ?></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-blue-200">
                            <span class="text-gray-700">Insurance:</span>
                            <span class="text-green-600 font-semibold">✓ Included</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-blue-200">
                            <span class="text-gray-700">Taxes & Fees:</span>
                            <span class="text-green-600 font-semibold">✓ Included</span>
                        </div>
                        <div class="flex justify-between items-center pt-4 text-xl">
                            <span class="font-bold text-gray-800">Total Amount:</span>
                            <span class="font-bold text-blue-900">₱<?php echo number_format($booking['total_price'], 2); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Customer Information -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <h3 class="font-bold text-lg text-blue-900 mb-3 flex items-center">
                            <i class="fas fa-user mr-2"></i>
                            Customer Information
                        </h3>
                        <div class="bg-gray-50 p-4 rounded-lg space-y-2">
                            <p><span class="text-sm text-gray-500">Full Name:</span> <span class="font-semibold"><?php echo htmlspecialchars($booking['full_name']); ?></span></p>
                            <p><span class="text-sm text-gray-500">Email:</span> <span class="font-semibold"><?php echo htmlspecialchars($booking['email']); ?></span></p>
                            <p><span class="text-sm text-gray-500">Phone:</span> <span class="font-semibold"><?php echo htmlspecialchars($booking['phone'] ?: 'Not provided'); ?></span></p>
                            <?php if(!empty($booking['address'])): ?>
                            <p><span class="text-sm text-gray-500">Address:</span> <span class="font-semibold"><?php echo htmlspecialchars($booking['address']); ?></span></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Special Requests -->
                    <?php if(!empty($booking['special_requests'])): ?>
                    <div>
                        <h3 class="font-bold text-lg text-blue-900 mb-3 flex items-center">
                            <i class="fas fa-comment mr-2"></i>
                            Special Requests
                        </h3>
                        <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                            <p class="text-gray-700"><?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Status Notice -->
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-8 rounded-lg">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-info-circle text-yellow-600 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <p class="font-bold text-yellow-800">Booking Status: Pending Approval</p>
                            <p class="text-sm text-yellow-700">Your booking is waiting for admin confirmation. You will receive an email notification once it's approved. This usually takes 1-2 hours during business hours.</p>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row justify-between gap-4">
                    <a href="dashboard.php" class="bg-blue-900 text-white px-6 py-3 rounded-lg hover:bg-blue-800 transition font-medium text-center flex-1 flex items-center justify-center">
                        <i class="fas fa-tachometer-alt mr-2"></i>
                        Go to Dashboard
                    </a>
                    <a href="my_bookings.php" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition font-medium text-center flex-1 flex items-center justify-center">
                        <i class="fas fa-list mr-2"></i>
                        View My Bookings
                    </a>
                    <button onclick="window.print()" class="bg-yellow-500 text-blue-900 px-6 py-3 rounded-lg hover:bg-yellow-400 transition font-medium text-center flex-1 flex items-center justify-center">
                        <i class="fas fa-print mr-2"></i>
                        Print Confirmation
                    </button>
                </div>
            </div>
        </div>

        <!-- Important Information -->
        <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Important Notes -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                <h3 class="font-bold text-blue-900 mb-3 flex items-center">
                    <i class="fas fa-info-circle mr-2"></i>
                    Important Information
                </h3>
                <ul class="text-sm text-blue-800 space-y-2">
                    <li class="flex items-start">
                        <i class="fas fa-check-circle text-green-600 mr-2 mt-1"></i>
                        <span>Bring your valid driver's license and government ID</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check-circle text-green-600 mr-2 mt-1"></i>
                        <span>Fuel policy: Full-to-Full (return with full tank)</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check-circle text-green-600 mr-2 mt-1"></i>
                        <span>Late returns may incur additional charges</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check-circle text-green-600 mr-2 mt-1"></i>
                        <span>For emergencies, call 0955-715-9468</span>
                    </li>
                </ul>
            </div>

            <!-- Cancellation Policy -->
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6">
                <h3 class="font-bold text-yellow-800 mb-3 flex items-center">
                    <i class="fas fa-calendar-times mr-2"></i>
                    Cancellation Policy
                </h3>
                <ul class="text-sm text-yellow-700 space-y-2">
                    <li class="flex items-start">
                        <i class="fas fa-clock mr-2 mt-1"></i>
                        <span>Free cancellation up to 24 hours before pick-up</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-exclamation-triangle mr-2 mt-1"></i>
                        <span>Late cancellation may incur 50% charge</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-ban mr-2 mt-1"></i>
                        <span>No-show: Full charge applies</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Contact Info -->
        <div class="mt-6 text-center text-sm text-gray-600">
            <p>Need help? Contact our support team</p>
            <p class="font-bold text-blue-900">0955-715-9468 | AJCARRENTAL25@GMAIL.COM</p>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>