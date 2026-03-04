<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotUser();

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle cancellation request
if (isset($_GET['cancel_id'])) {
    $booking_id = $_GET['cancel_id'];
    
    // Check if booking belongs to user and is pending
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch();
    
    if ($booking) {
        if ($booking['status'] === 'pending') {
            // Update booking status to cancelled
            $update = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
            if ($update->execute([$booking_id])) {
                $message = "Booking cancelled successfully!";
            } else {
                $error = "Failed to cancel booking.";
            }
        } else {
            $error = "Only pending bookings can be cancelled.";
        }
    } else {
        $error = "Booking not found.";
    }
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build query
$query = "
    SELECT b.*, c.brand, c.model, c.year, c.license_plate, c.image_url, c.price_per_day 
    FROM bookings b 
    JOIN cars c ON b.car_id = c.id 
    WHERE b.user_id = ?
";
$params = [$user_id];

if ($filter !== 'all') {
    $query .= " AND b.status = ?";
    $params[] = $filter;
}

$query .= " ORDER BY 
    CASE b.status 
        WHEN 'pending' THEN 1 
        WHEN 'approved' THEN 2 
        WHEN 'cancelled' THEN 3
        WHEN 'completed' THEN 4 
        WHEN 'rejected' THEN 5 
        ELSE 6 
    END,
    b.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Get statistics
$stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
    FROM bookings 
    WHERE user_id = ?
");
$stats->execute([$user_id]);
$stats = $stats->fetch();
?>
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">My Bookings</h1>
        <p class="text-blue-200">Manage and track all your car rental bookings</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <!-- Messages -->
    <?php if($message): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 flex justify-between items-center">
            <span><i class="fas fa-check-circle mr-2 text-green-600"></i><?php echo $message; ?></span>
            <button onclick="this.parentElement.remove()" class="text-green-700 hover:text-green-900">
                <i class="fas fa-times"></i>
            </button>
        </div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 flex justify-between items-center">
            <span><i class="fas fa-exclamation-circle mr-2 text-red-600"></i><?php echo $error; ?></span>
            <button onclick="this.parentElement.remove()" class="text-red-700 hover:text-red-900">
                <i class="fas fa-times"></i>
            </button>
        </div>
    <?php endif; ?>

    <!-- Quick Actions -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
        <div class="flex space-x-2">
            <a href="dashboard.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition inline-flex items-center">
                <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
            </a>
            <a href="../cars.php" class="bg-yellow-500 text-blue-900 px-4 py-2 rounded-lg hover:bg-yellow-400 transition font-semibold inline-flex items-center">
                <i class="fas fa-car mr-2"></i>Book New Car
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-md p-4 text-center border-t-4 border-blue-600">
            <p class="text-3xl font-bold text-blue-600"><?php echo $stats['total']; ?></p>
            <p class="text-sm text-gray-600">Total Bookings</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-4 text-center border-t-4 border-yellow-500">
            <p class="text-3xl font-bold text-yellow-600"><?php echo $stats['pending']; ?></p>
            <p class="text-sm text-gray-600">Pending</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-4 text-center border-t-4 border-green-500">
            <p class="text-3xl font-bold text-green-600"><?php echo $stats['approved']; ?></p>
            <p class="text-sm text-gray-600">Approved</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-4 text-center border-t-4 border-red-500">
            <p class="text-3xl font-bold text-red-600"><?php echo $stats['cancelled']; ?></p>
            <p class="text-sm text-gray-600">Cancelled</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-4 text-center border-t-4 border-gray-500">
            <p class="text-3xl font-bold text-gray-600"><?php echo $stats['completed']; ?></p>
            <p class="text-sm text-gray-600">Completed</p>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="bg-white rounded-lg shadow-md p-4 mb-6">
        <div class="flex flex-wrap gap-2">
            <a href="?filter=all" 
               class="px-4 py-2 rounded-lg transition font-medium <?php echo $filter === 'all' ? 'bg-blue-900 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                All (<?php echo $stats['total']; ?>)
            </a>
            <a href="?filter=pending" 
               class="px-4 py-2 rounded-lg transition font-medium <?php echo $filter === 'pending' ? 'bg-yellow-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Pending (<?php echo $stats['pending']; ?>)
            </a>
            <a href="?filter=approved" 
               class="px-4 py-2 rounded-lg transition font-medium <?php echo $filter === 'approved' ? 'bg-green-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Approved (<?php echo $stats['approved']; ?>)
            </a>
            <a href="?filter=cancelled" 
               class="px-4 py-2 rounded-lg transition font-medium <?php echo $filter === 'cancelled' ? 'bg-red-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Cancelled (<?php echo $stats['cancelled']; ?>)
            </a>
            <a href="?filter=completed" 
               class="px-4 py-2 rounded-lg transition font-medium <?php echo $filter === 'completed' ? 'bg-gray-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Completed (<?php echo $stats['completed']; ?>)
            </a>
        </div>
    </div>

    <!-- Bookings List -->
    <?php if(empty($bookings)): ?>
        <div class="bg-white rounded-lg shadow-md p-16 text-center">
            <div class="bg-blue-100 w-24 h-24 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-calendar-times text-blue-900 text-4xl"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-700 mb-2">No Bookings Found</h3>
            <p class="text-gray-500 mb-6">You haven't made any bookings yet in this category.</p>
            <a href="../cars.php" class="inline-block bg-yellow-500 text-blue-900 px-8 py-3 rounded-lg hover:bg-yellow-400 transition font-semibold">
                <i class="fas fa-car mr-2"></i>Browse Available Cars
            </a>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach($bookings as $booking): 
                $start = new DateTime($booking['start_date']);
                $end = new DateTime($booking['end_date']);
                $today = new DateTime();
                $is_active = $booking['status'] === 'approved' && $end >= $today;
                $can_cancel = $booking['status'] === 'pending' || ($booking['status'] === 'approved' && $start > $today);
                
                // Set status color
                $status_color = '';
                $status_text = '';
                switch($booking['status']) {
                    case 'pending':
                        $status_color = 'bg-yellow-100 text-yellow-800 border-yellow-200';
                        $status_text = 'Pending';
                        break;
                    case 'approved':
                        if ($is_active) {
                            $status_color = 'bg-green-100 text-green-800 border-green-200';
                            $status_text = 'Active';
                        } else {
                            $status_color = 'bg-blue-100 text-blue-800 border-blue-200';
                            $status_text = 'Approved';
                        }
                        break;
                    case 'cancelled':
                        $status_color = 'bg-red-100 text-red-800 border-red-200';
                        $status_text = 'Cancelled';
                        break;
                    case 'completed':
                        $status_color = 'bg-gray-100 text-gray-800 border-gray-200';
                        $status_text = 'Completed';
                        break;
                    case 'rejected':
                        $status_color = 'bg-red-100 text-red-800 border-red-200';
                        $status_text = 'Rejected';
                        break;
                }
            ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition border-l-4 <?php 
                    echo $booking['status'] === 'pending' ? 'border-yellow-500' : 
                        ($booking['status'] === 'approved' ? 'border-green-500' : 
                        ($booking['status'] === 'cancelled' ? 'border-red-500' : 
                        ($booking['status'] === 'completed' ? 'border-gray-500' : 'border-red-500'))); ?>">
                    
                    <div class="p-6">
                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                            <!-- Car Info with Image -->
                            <div class="flex items-center mb-4 lg:mb-0">
                                <img src="<?php echo $booking['image_url']; ?>" alt="<?php echo $booking['brand'] . ' ' . $booking['model']; ?>" 
                                     class="w-24 h-24 object-cover rounded-lg shadow-md">
                                <div class="ml-4">
                                    <h3 class="text-xl font-bold text-blue-900"><?php echo $booking['brand'] . ' ' . $booking['model']; ?></h3>
                                    <div class="flex items-center text-gray-600 text-sm mt-1">
                                        <i class="fas fa-calendar-alt text-blue-600 mr-2"></i>
                                        <span><?php echo $booking['year']; ?></span>
                                        <span class="mx-2">•</span>
                                        <i class="fas fa-id-card text-blue-600 mr-2"></i>
                                        <span><?php echo $booking['license_plate']; ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Status Badge and Price -->
                            <div class="flex items-center space-x-4">
                                <span class="px-4 py-2 rounded-full text-sm font-semibold border <?php echo $status_color; ?>">
                                    <i class="fas fa-circle mr-1 text-xs"></i><?php echo $status_text; ?>
                                </span>
                                <div class="text-right">
                                    <p class="text-sm text-gray-500">Total Price</p>
                                    <p class="text-2xl font-bold text-blue-900">$<?php echo number_format($booking['total_price'], 2); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Booking Details Grid -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 bg-gray-50 p-4 rounded-lg">
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Booking ID</p>
                                <p class="font-mono font-bold">#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Pick-up Date</p>
                                <p class="font-semibold"><?php echo $start->format('M d, Y'); ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Return Date</p>
                                <p class="font-semibold"><?php echo $end->format('M d, Y'); ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Duration</p>
                                <p class="font-semibold"><?php echo $start->diff($end)->days; ?> days</p>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="mt-4 pt-4 border-t flex flex-wrap justify-end gap-2">
                            <a href="booking_details.php?id=<?php echo $booking['id']; ?>" 
                               class="bg-blue-900 text-white px-4 py-2 rounded-lg hover:bg-blue-800 transition text-sm inline-flex items-center">
                                <i class="fas fa-eye mr-2"></i> View Details
                            </a>
                            
                            <?php if($can_cancel): ?>
                                <button onclick="openCancelModal(<?php echo $booking['id']; ?>, '<?php echo $booking['brand'] . ' ' . $booking['model']; ?>', '<?php echo $booking['status']; ?>')" 
                                        class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition text-sm inline-flex items-center">
                                    <i class="fas fa-times mr-2"></i> Cancel Booking
                                </button>
                            <?php endif; ?>
                            
                            <?php if($booking['status'] === 'approved' && $is_active): ?>
                                <a href="#" onclick="showContactModal(<?php echo $booking['id']; ?>)" 
                                   class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition text-sm inline-flex items-center">
                                    <i class="fas fa-headset mr-2"></i> Need Help?
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Cancel Modal -->
<div id="cancelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
        <div class="text-center">
            <div class="bg-red-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-exclamation-triangle text-red-600 text-3xl"></i>
            </div>
            
            <h3 class="text-2xl font-bold mb-2 text-gray-800">Cancel Booking</h3>
            <p class="text-gray-600 mb-4">Are you sure you want to cancel your booking for <span id="carName" class="font-bold text-blue-900"></span>?</p>
            
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6 text-left">
                <p class="text-sm text-yellow-700" id="cancelMessage">
                    <i class="fas fa-info-circle mr-2"></i>
                    You can cancel pending bookings without any charges.
                </p>
            </div>
            
            <form method="GET" action="">
                <input type="hidden" name="cancel_id" id="cancelBookingId">
                <div class="flex justify-center space-x-3">
                    <button type="button" onclick="closeCancelModal()" 
                            class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition font-medium">
                        <i class="fas fa-times mr-2"></i>No, Keep It
                    </button>
                    <button type="submit" 
                            class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition font-medium">
                        <i class="fas fa-check mr-2"></i>Yes, Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Contact Support Modal -->
<div id="contactModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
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
                    <span class="font-bold">09557159468</span>
                </div>
                <div class="flex items-center justify-center space-x-3">
                    <i class="fas fa-envelope text-yellow-500"></i>
                    <span class="font-bold">AJCARRENTAL25@GMAIL.COM</span>
                </div>
            </div>
            
            <button onclick="closeContactModal()" 
                    class="bg-blue-900 text-white px-6 py-2 rounded-lg hover:bg-blue-800 transition font-medium w-full">
                Close
            </button>
        </div>
    </div>
</div>

<script>
function openCancelModal(bookingId, carName, status) {
    document.getElementById('cancelBookingId').value = bookingId;
    document.getElementById('carName').textContent = carName;
    
    // Set appropriate message based on booking status
    const messageEl = document.getElementById('cancelMessage');
    if (status === 'approved') {
        messageEl.innerHTML = '<i class="fas fa-info-circle mr-2"></i>Cancelling an approved booking may be subject to cancellation fees. Please check our cancellation policy.';
    } else {
        messageEl.innerHTML = '<i class="fas fa-info-circle mr-2"></i>You can cancel pending bookings without any charges.';
    }
    
    document.getElementById('cancelModal').classList.remove('hidden');
    document.getElementById('cancelModal').classList.add('flex');
}

function closeCancelModal() {
    document.getElementById('cancelModal').classList.add('hidden');
    document.getElementById('cancelModal').classList.remove('flex');
}

function showContactModal() {
    document.getElementById('contactModal').classList.remove('hidden');
    document.getElementById('contactModal').classList.add('flex');
}

function closeContactModal() {
    document.getElementById('contactModal').classList.add('hidden');
    document.getElementById('contactModal').classList.remove('flex');
}

// Close modal when clicking outside
window.onclick = function(event) {
    const cancelModal = document.getElementById('cancelModal');
    const contactModal = document.getElementById('contactModal');
    
    if (event.target == cancelModal) {
        closeCancelModal();
    }
    if (event.target == contactModal) {
        closeContactModal();
    }
}
</script>

<!-- Success/Error Toast Notifications -->
<div id="toast" class="fixed bottom-4 right-4 hidden z-50"></div>

<script>
function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    toast.className = `fixed bottom-4 right-4 z-50 px-6 py-3 rounded-lg shadow-lg text-white ${type === 'success' ? 'bg-green-500' : 'bg-red-500'}`;
    toast.innerHTML = message;
    toast.classList.remove('hidden');
    
    setTimeout(() => {
        toast.classList.add('hidden');
    }, 3000);
}
</script>

<?php include '../includes/footer.php'; ?>