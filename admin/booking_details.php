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
$message = '';
$error = '';

// Handle cancellation request from this page
if (isset($_POST['cancel_booking'])) {
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch();
    
    if ($booking) {
        $start = new DateTime($booking['start_date']);
        $today = new DateTime();
        
        if ($booking['status'] === 'pending' || ($booking['status'] === 'approved' && $start > $today)) {
            $update = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
            if ($update->execute([$booking_id])) {
                $message = "Booking cancelled successfully!";
            } else {
                $error = "Failed to cancel booking.";
            }
        } else {
            $error = "This booking cannot be cancelled.";
        }
    }
}

// Get booking details with car and user information
$stmt = $pdo->prepare("
    SELECT b.*, c.brand, c.model, c.year, c.license_plate, c.image_url, c.price_per_day,
           c.transmission, c.seats, c.fuel_type, c.description as car_description,
           u.full_name, u.email, u.phone, u.address as user_address
    FROM bookings b 
    JOIN cars c ON b.car_id = c.id 
    JOIN users u ON b.user_id = u.id 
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
$is_active = $booking['status'] === 'approved' && $start <= $today && $end >= $today;
$is_upcoming = $booking['status'] === 'approved' && $start > $today;
$can_cancel = ($booking['status'] === 'pending') || ($booking['status'] === 'approved' && $start > $today);

// Calculate days until booking
$days_until = $start > $today ? $today->diff($start)->days : 0;

// Get payment/transaction info if available (optional)
// $payment = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ?")->execute([$booking_id]);
?>
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">Booking Details</h1>
        <p class="text-blue-200">View complete information about your reservation</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <div class="max-w-5xl mx-auto">
        <!-- Navigation -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div class="flex items-center space-x-4">
                <a href="my_bookings.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition inline-flex items-center">
                    <i class="fas fa-arrow-left mr-2"></i> Back to My Bookings
                </a>
                <a href="dashboard.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition inline-flex items-center">
                    <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                </a>
            </div>
            
            <!-- Print Button -->
            <button onclick="window.print()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition inline-flex items-center">
                <i class="fas fa-print mr-2"></i> Print Details
            </button>
        </div>

        <!-- Success/Error Messages -->
        <?php if($message): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg flex items-center justify-between">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-600 mr-2"></i>
                    <span><?php echo $message; ?></span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-green-700 hover:text-green-900">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg flex items-center justify-between">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-600 mr-2"></i>
                    <span><?php echo $error; ?></span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-red-700 hover:text-red-900">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <!-- Status Banner -->
        <div class="mb-6 rounded-lg overflow-hidden">
            <?php if($booking['status'] === 'pending'): ?>
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-clock text-yellow-400 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-yellow-700">
                                <span class="font-bold">Pending Approval:</span> Your booking is waiting for admin confirmation. You'll be notified once it's approved.
                            </p>
                        </div>
                    </div>
                </div>
            <?php elseif($booking['status'] === 'approved' && $is_upcoming): ?>
                <div class="bg-green-50 border-l-4 border-green-400 p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-green-400 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-green-700">
                                <span class="font-bold">Booking Confirmed!</span> Your booking is approved. Get ready for your rental on <?php echo $start->format('F d, Y'); ?>.
                                <?php if($days_until > 0): ?>(<?php echo $days_until; ?> days from now)<?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php elseif($is_active): ?>
                <div class="bg-blue-50 border-l-4 border-blue-400 p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-car text-blue-400 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-blue-700">
                                <span class="font-bold">Active Rental:</span> You are currently renting this car. Enjoy your ride!
                            </p>
                        </div>
                    </div>
                </div>
            <?php elseif($booking['status'] === 'completed'): ?>
                <div class="bg-gray-50 border-l-4 border-gray-400 p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-double text-gray-400 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-gray-700">
                                <span class="font-bold">Completed:</span> This rental has been completed. Thank you for choosing AJ Car Rental!
                            </p>
                        </div>
                    </div>
                </div>
            <?php elseif($booking['status'] === 'cancelled'): ?>
                <div class="bg-red-50 border-l-4 border-red-400 p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-times-circle text-red-400 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700">
                                <span class="font-bold">Cancelled:</span> This booking has been cancelled.
                            </p>
                        </div>
                    </div>
                </div>
            <?php elseif($booking['status'] === 'rejected'): ?>
                <div class="bg-red-50 border-l-4 border-red-400 p-4">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-ban text-red-400 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700">
                                <span class="font-bold">Rejected:</span> This booking was not approved. Please contact support for more information.
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column - Car Info & Details -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Car Information Card -->
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-800 to-blue-900 px-6 py-4">
                        <h2 class="text-xl font-bold text-white flex items-center">
                            <i class="fas fa-car mr-2"></i>
                            Vehicle Information
                        </h2>
                    </div>
                    
                    <div class="p-6">
                        <div class="flex flex-col md:flex-row">
                            <!-- Car Image -->
                            <div class="md:w-64 mb-4 md:mb-0">
                                <img src="<?php echo $booking['image_url']; ?>" alt="<?php echo $booking['brand'] . ' ' . $booking['model']; ?>" 
                                     class="w-full h-48 object-cover rounded-lg shadow-md">
                            </div>
                            
                            <!-- Car Details -->
                            <div class="md:ml-6 flex-1">
                                <h3 class="text-2xl font-bold text-blue-900 mb-2"><?php echo $booking['brand'] . ' ' . $booking['model']; ?></h3>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-500">Year</p>
                                        <p class="font-semibold"><?php echo $booking['year']; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">License Plate</p>
                                        <p class="font-semibold"><?php echo $booking['license_plate']; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Transmission</p>
                                        <p class="font-semibold"><?php echo $booking['transmission']; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Fuel Type</p>
                                        <p class="font-semibold"><?php echo $booking['fuel_type']; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Seats</p>
                                        <p class="font-semibold"><?php echo $booking['seats']; ?> seats</p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Daily Rate</p>
                                        <p class="font-semibold text-blue-900">₱<?php echo number_format($booking['price_per_day'], 2); ?></p>
                                    </div>
                                </div>
                                
                                <?php if(!empty($booking['car_description'])): ?>
                                <div class="mt-4 pt-4 border-t">
                                    <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($booking['car_description'])); ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rental Details Card -->
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-800 to-blue-900 px-6 py-4">
                        <h2 class="text-xl font-bold text-white flex items-center">
                            <i class="fas fa-calendar-alt mr-2"></i>
                            Rental Details
                        </h2>
                    </div>
                    
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Pick-up Information -->
                            <div class="bg-green-50 p-4 rounded-lg">
                                <h3 class="font-bold text-green-800 mb-3 flex items-center">
                                    <i class="fas fa-calendar-check mr-2"></i>
                                    Pick-up
                                </h3>
                                <p class="text-lg font-semibold"><?php echo $start->format('l, F d, Y'); ?></p>
                                <p class="text-sm text-gray-600">10:00 AM</p>
                                <p class="text-sm text-gray-600 mt-2">
                                    <i class="fas fa-map-marker-alt text-green-600 mr-1"></i>
                                    <?php echo isset($booking['pickup_location']) ? htmlspecialchars($booking['pickup_location']) : 'Main Branch'; ?>
                                </p>
                            </div>
                            
                            <!-- Return Information -->
                            <div class="bg-red-50 p-4 rounded-lg">
                                <h3 class="font-bold text-red-800 mb-3 flex items-center">
                                    <i class="fas fa-calendar-times mr-2"></i>
                                    Return
                                </h3>
                                <p class="text-lg font-semibold"><?php echo $end->format('l, F d, Y'); ?></p>
                                <p class="text-sm text-gray-600">10:00 AM</p>
                                <p class="text-sm text-gray-600 mt-2">
                                    <i class="fas fa-map-marker-alt text-red-600 mr-1"></i>
                                    <?php echo isset($booking['dropoff_location']) ? htmlspecialchars($booking['dropoff_location']) : 'Main Branch'; ?>
                                </p>
                            </div>
                            
                            <!-- Duration -->
                            <div class="bg-blue-50 p-4 rounded-lg md:col-span-2">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="font-bold text-blue-800 mb-2">Rental Duration</h3>
                                        <p class="text-2xl font-bold text-blue-900"><?php echo $days; ?> day<?php echo $days > 1 ? 's' : ''; ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm text-gray-600">Total Rental Period</p>
                                        <p class="text-lg font-semibold"><?php echo $start->format('M d'); ?> - <?php echo $end->format('M d, Y'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if(isset($booking['special_requests']) && !empty($booking['special_requests'])): ?>
                        <div class="mt-6 pt-6 border-t">
                            <h3 class="font-bold text-gray-800 mb-2 flex items-center">
                                <i class="fas fa-comment text-blue-600 mr-2"></i>
                                Special Requests
                            </h3>
                            <p class="text-gray-700 bg-gray-50 p-3 rounded-lg"><?php echo nl2br(htmlspecialchars($booking['special_requests'])); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column - Booking Summary & Actions -->
            <div class="space-y-6">
                <!-- Booking Summary Card -->
                <div class="bg-white rounded-lg shadow-md overflow-hidden sticky top-24">
                    <div class="bg-gradient-to-r from-blue-800 to-blue-900 px-6 py-4">
                        <h2 class="text-xl font-bold text-white flex items-center">
                            <i class="fas fa-receipt mr-2"></i>
                            Booking Summary
                        </h2>
                    </div>
                    
                    <div class="p-6">
                        <!-- Booking ID -->
                        <div class="text-center mb-4">
                            <span class="text-sm text-gray-500">Booking ID</span>
                            <p class="text-2xl font-mono font-bold text-blue-900">#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></p>
                        </div>
                        
                        <!-- Status Badge -->
                        <div class="flex justify-center mb-6">
                            <span class="px-4 py-2 text-sm font-semibold rounded-full 
                                <?php 
                                switch($booking['status']) {
                                    case 'pending':
                                        echo 'bg-yellow-100 text-yellow-800';
                                        break;
                                    case 'approved':
                                        echo $is_active ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800';
                                        break;
                                    case 'completed':
                                        echo 'bg-gray-100 text-gray-800';
                                        break;
                                    case 'cancelled':
                                        echo 'bg-red-100 text-red-800';
                                        break;
                                    case 'rejected':
                                        echo 'bg-red-100 text-red-800';
                                        break;
                                }
                                ?>">
                                <i class="fas fa-circle mr-1 text-xs"></i>
                                <?php 
                                if ($booking['status'] === 'approved' && $is_active) {
                                    echo 'Active';
                                } elseif ($booking['status'] === 'approved' && $is_upcoming) {
                                    echo 'Upcoming';
                                } else {
                                    echo ucfirst($booking['status']);
                                }
                                ?>
                            </span>
                        </div>
                        
                        <!-- Price Breakdown -->
                        <div class="space-y-3 mb-6">
                            <h3 class="font-bold text-gray-700">Price Breakdown</h3>
                            
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Daily Rate:</span>
                                <span class="font-medium">₱<?php echo number_format($booking['price_per_day'], 2); ?> × <?php echo $days; ?> days</span>
                            </div>
                            
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Subtotal:</span>
                                <span class="font-medium">₱<?php echo number_format($booking['price_per_day'] * $days, 2); ?></span>
                            </div>
                            
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Insurance:</span>
                                <span class="text-green-600 font-medium">Included</span>
                            </div>
                            
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Taxes & Fees:</span>
                                <span class="text-green-600 font-medium">Included</span>
                            </div>
                            
                            <div class="border-t pt-3 mt-3">
                                <div class="flex justify-between font-bold text-lg">
                                    <span>Total Amount:</span>
                                    <span class="text-blue-900">₱<?php echo number_format($booking['total_price'], 2); ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Booked On -->
                        <div class="text-center text-sm text-gray-500 mb-6">
                            <i class="fas fa-clock mr-1"></i>
                            Booked on <?php echo date('F d, Y \a\t h:i A', strtotime($booking['created_at'])); ?>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="space-y-3">
                            <?php if($can_cancel): ?>
                                <button onclick="openCancelModal()" 
                                        class="w-full bg-red-600 text-white px-4 py-3 rounded-lg hover:bg-red-700 transition font-medium flex items-center justify-center">
                                    <i class="fas fa-times mr-2"></i>
                                    Cancel Booking
                                </button>
                            <?php endif; ?>
                            
                            <?php if($is_active): ?>
                                <a href="tel:09557159468" 
                                   class="w-full bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 transition font-medium flex items-center justify-center">
                                    <i class="fas fa-phone-alt mr-2"></i>
                                    Emergency Contact
                                </a>
                            <?php endif; ?>
                            
                            <a href="mailto:support@ajcarrental.com?subject=Question about booking #<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?>" 
                               class="w-full bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 transition font-medium flex items-center justify-center">
                                <i class="fas fa-envelope mr-2"></i>
                                Contact Support
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Customer Information Card -->
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-800 to-blue-900 px-6 py-4">
                        <h2 class="text-xl font-bold text-white flex items-center">
                            <i class="fas fa-user mr-2"></i>
                            Your Information
                        </h2>
                    </div>
                    
                    <div class="p-6">
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <div class="bg-blue-100 rounded-full w-10 h-10 flex items-center justify-center mr-3">
                                    <i class="fas fa-user text-blue-900"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Full Name</p>
                                    <p class="font-semibold"><?php echo htmlspecialchars($booking['full_name']); ?></p>
                                </div>
                            </div>
                            
                            <div class="flex items-center">
                                <div class="bg-blue-100 rounded-full w-10 h-10 flex items-center justify-center mr-3">
                                    <i class="fas fa-envelope text-blue-900"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Email</p>
                                    <p class="font-semibold"><?php echo htmlspecialchars($booking['email']); ?></p>
                                </div>
                            </div>
                            
                            <div class="flex items-center">
                                <div class="bg-blue-100 rounded-full w-10 h-10 flex items-center justify-center mr-3">
                                    <i class="fas fa-phone text-blue-900"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Phone</p>
                                    <p class="font-semibold"><?php echo htmlspecialchars($booking['phone'] ?: 'Not provided'); ?></p>
                                </div>
                            </div>
                            
                            <?php if(!empty($booking['user_address'])): ?>
                            <div class="flex items-start">
                                <div class="bg-blue-100 rounded-full w-10 h-10 flex items-center justify-center mr-3 mt-1">
                                    <i class="fas fa-map-marker-alt text-blue-900"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500">Address</p>
                                    <p class="font-semibold"><?php echo nl2br(htmlspecialchars($booking['user_address'])); ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Important Notes -->
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <h4 class="font-bold text-yellow-800 mb-2 flex items-center">
                        <i class="fas fa-info-circle mr-2"></i>
                        Important Reminders
                    </h4>
                    <ul class="text-sm text-yellow-700 space-y-1">
                        <li>• Bring your valid driver's license and ID</li>
                        <li>• Fuel policy: Full-to-Full (return with full tank)</li>
                        <li>• Late returns may incur additional charges</li>
                        <li>• For emergencies, call 0955-715-9468</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Timeline Section -->
        <div class="mt-8 bg-white rounded-lg shadow-md overflow-hidden">
            <div class="bg-gradient-to-r from-blue-800 to-blue-900 px-6 py-4">
                <h2 class="text-xl font-bold text-white flex items-center">
                    <i class="fas fa-history mr-2"></i>
                    Booking Timeline
                </h2>
            </div>
            
            <div class="p-6">
                <div class="relative">
                    <!-- Timeline Line -->
                    <div class="absolute left-8 top-0 bottom-0 w-0.5 bg-gray-300"></div>
                    
                    <div class="space-y-6">
                        <!-- Booking Created -->
                        <div class="relative pl-20">
                            <div class="absolute left-4 w-8 h-8 bg-green-500 rounded-full flex items-center justify-center text-white">
                                <i class="fas fa-check text-sm"></i>
                            </div>
                            <div>
                                <p class="font-bold">Booking Created</p>
                                <p class="text-sm text-gray-500"><?php echo date('F d, Y \a\t h:i A', strtotime($booking['created_at'])); ?></p>
                            </div>
                        </div>
                        
                        <!-- Admin Approval -->
                        <div class="relative pl-20">
                            <div class="absolute left-4 w-8 h-8 <?php echo in_array($booking['status'], ['approved', 'completed']) ? 'bg-green-500' : 'bg-gray-300'; ?> rounded-full flex items-center justify-center text-white">
                                <i class="fas fa-<?php echo in_array($booking['status'], ['approved', 'completed']) ? 'check' : 'clock'; ?> text-sm"></i>
                            </div>
                            <div>
                                <p class="font-bold">Admin Review</p>
                                <p class="text-sm text-gray-500">
                                    <?php 
                                    if ($booking['status'] === 'pending') {
                                        echo 'Waiting for admin approval';
                                    } elseif ($booking['status'] === 'approved' || $booking['status'] === 'completed') {
                                        echo 'Booking approved';
                                    } elseif ($booking['status'] === 'rejected') {
                                        echo 'Booking rejected';
                                    } elseif ($booking['status'] === 'cancelled') {
                                        echo 'Booking cancelled';
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Pick-up Date -->
                        <div class="relative pl-20">
                            <div class="absolute left-4 w-8 h-8 <?php echo ($start <= $today) ? 'bg-green-500' : 'bg-gray-300'; ?> rounded-full flex items-center justify-center text-white">
                                <i class="fas fa-calendar-check text-sm"></i>
                            </div>
                            <div>
                                <p class="font-bold">Pick-up Date</p>
                                <p class="text-sm text-gray-500"><?php echo $start->format('l, F d, Y'); ?> at 10:00 AM</p>
                                <?php if($start > $today): ?>
                                    <p class="text-xs text-green-600 mt-1"><?php echo $days_until; ?> days from now</p>
                                <?php elseif($start <= $today && $end >= $today): ?>
                                    <p class="text-xs text-blue-600 mt-1">Active now</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Return Date -->
                        <div class="relative pl-20">
                            <div class="absolute left-4 w-8 h-8 <?php echo ($end < $today) ? 'bg-green-500' : 'bg-gray-300'; ?> rounded-full flex items-center justify-center text-white">
                                <i class="fas fa-flag-checkered text-sm"></i>
                            </div>
                            <div>
                                <p class="font-bold">Return Date</p>
                                <p class="text-sm text-gray-500"><?php echo $end->format('l, F d, Y'); ?> at 10:00 AM</p>
                                <?php if($end < $today && $booking['status'] === 'approved'): ?>
                                    <p class="text-xs text-red-600 mt-1">Overdue - Please return the car</p>
                                <?php elseif($end < $today && $booking['status'] === 'completed'): ?>
                                    <p class="text-xs text-green-600 mt-1">Completed</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Modal -->
<div id="cancelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
        <div class="text-center">
            <div class="bg-red-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-exclamation-triangle text-red-600 text-3xl"></i>
            </div>
            
            <h3 class="text-2xl font-bold mb-2 text-gray-800">Cancel Booking</h3>
            <p class="text-gray-600 mb-4">Are you sure you want to cancel your booking for <span class="font-bold text-blue-900"><?php echo $booking['brand'] . ' ' . $booking['model']; ?></span>?</p>
            
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6 text-left">
                <p class="text-sm text-yellow-700">
                    <i class="fas fa-info-circle mr-2"></i>
                    <?php if($booking['status'] === 'approved'): ?>
                        Cancelling an approved booking may be subject to cancellation fees. Please review our cancellation policy.
                    <?php else: ?>
                        You can cancel pending bookings without any charges.
                    <?php endif; ?>
                </p>
            </div>
            
            <form method="POST" action="">
                <div class="flex justify-center space-x-3">
                    <button type="button" onclick="closeCancelModal()" 
                            class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition font-medium">
                        <i class="fas fa-times mr-2"></i>No, Keep It
                    </button>
                    <button type="submit" name="cancel_booking" 
                            class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition font-medium">
                        <i class="fas fa-check mr-2"></i>Yes, Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCancelModal() {
    document.getElementById('cancelModal').classList.remove('hidden');
    document.getElementById('cancelModal').classList.add('flex');
}

function closeCancelModal() {
    document.getElementById('cancelModal').classList.add('hidden');
    document.getElementById('cancelModal').classList.remove('flex');
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('cancelModal');
    if (event.target == modal) {
        closeCancelModal();
    }
}
</script>

<?php include '../includes/footer.php'; ?>