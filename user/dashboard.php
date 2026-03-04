<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

// Get user information
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user's bookings with car details
$stmt = $pdo->prepare("
    SELECT b.*, c.brand, c.model, c.year, c.license_plate, c.image_url, c.price_per_day
    FROM bookings b 
    JOIN cars c ON b.car_id = c.id 
    WHERE b.user_id = ? 
    ORDER BY 
        CASE b.status 
            WHEN 'pending' THEN 1 
            WHEN 'approved' THEN 2 
            ELSE 3 
        END,
        b.created_at DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_bookings = $stmt->fetchAll();

// Get all bookings for stats
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE user_id = ?");
$stmt->execute([$user_id]);
$all_bookings = $stmt->fetchAll();

// Calculate statistics
$total_bookings = count($all_bookings);
$active_bookings = 0;
$pending_bookings = 0;
$completed_bookings = 0;
$cancelled_bookings = 0;

foreach ($all_bookings as $booking) {
    if ($booking['status'] === 'approved' && strtotime($booking['end_date']) >= time()) {
        $active_bookings++;
    } elseif ($booking['status'] === 'pending') {
        $pending_bookings++;
    } elseif ($booking['status'] === 'completed') {
        $completed_bookings++;
    } elseif ($booking['status'] === 'cancelled') {
        $cancelled_bookings++;
    }
}

// Get upcoming booking
$upcoming = array_filter($all_bookings, function($b) {
    return $b['status'] === 'approved' && strtotime($b['start_date']) >= time();
});
usort($upcoming, function($a, $b) {
    return strtotime($a['start_date']) - strtotime($b['start_date']);
});
$next_booking = reset($upcoming);
?>
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">Welcome back, <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?>!</h1>
        <p class="text-blue-200">Manage your bookings and account information</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <!-- Quick Actions -->
    <div class="flex flex-wrap gap-3 mb-8">
        <a href="../cars.php" class="bg-yellow-500 text-blue-900 px-6 py-3 rounded-lg hover:bg-yellow-400 transition font-semibold inline-flex items-center shadow-md">
            <i class="fas fa-car mr-2"></i>Book a Car
        </a>
        <a href="my_bookings.php" class="bg-blue-900 text-white px-6 py-3 rounded-lg hover:bg-blue-800 transition inline-flex items-center shadow-md">
            <i class="fas fa-calendar-check mr-2"></i>View All Bookings
        </a>
        <a href="profile.php" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition inline-flex items-center shadow-md">
            <i class="fas fa-user mr-2"></i>Edit Profile
        </a>
    </div>

    <!-- Next Upcoming Booking -->
    <?php if($next_booking): 
        $start = new DateTime($next_booking['start_date']);
    ?>
    <div class="bg-gradient-to-r from-blue-800 to-blue-900 text-white rounded-lg shadow-xl p-6 mb-8">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center">
                <div class="bg-yellow-500 rounded-full p-3 mr-4">
                    <i class="fas fa-calendar-check text-blue-900 text-2xl"></i>
                </div>
                <div>
                    <p class="text-sm text-blue-200 uppercase tracking-wide">Your Next Booking</p>
                    <h3 class="text-2xl font-bold"><?php echo $next_booking['brand'] . ' ' . $next_booking['model']; ?></h3>
                    <p class="text-blue-200">Starts on <?php echo $start->format('F d, Y'); ?></p>
                </div>
            </div>
            <a href="booking_details.php?id=<?php echo $next_booking['id']; ?>" 
               class="bg-yellow-500 text-blue-900 px-6 py-2 rounded-lg hover:bg-yellow-400 transition font-semibold">
                View Details <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-blue-600">
            <i class="fas fa-calendar-alt text-blue-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $total_bookings; ?></p>
            <p class="text-sm text-gray-600">Total Bookings</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-green-500">
            <i class="fas fa-car text-green-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $active_bookings; ?></p>
            <p class="text-sm text-gray-600">Active</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-yellow-500">
            <i class="fas fa-clock text-yellow-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $pending_bookings; ?></p>
            <p class="text-sm text-gray-600">Pending</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-gray-500">
            <i class="fas fa-check-circle text-gray-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $completed_bookings; ?></p>
            <p class="text-sm text-gray-600">Completed</p>
        </div>
    </div>

    <!-- Recent Bookings -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden mb-8">
        <div class="px-6 py-4 bg-gray-50 border-b flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-800">
                <i class="fas fa-history text-blue-900 mr-2"></i>Recent Bookings
            </h3>
            <a href="my_bookings.php" class="text-blue-900 hover:text-blue-700 font-medium text-sm">
                View All <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
        
        <?php if(empty($recent_bookings)): ?>
            <div class="text-center py-12">
                <div class="bg-blue-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-car text-blue-900 text-3xl"></i>
                </div>
                <p class="text-gray-600 mb-4">You haven't made any bookings yet.</p>
                <a href="../cars.php" class="bg-yellow-500 text-blue-900 px-6 py-3 rounded-lg hover:bg-yellow-400 transition font-semibold inline-block">
                    Browse Available Cars
                </a>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-200">
                <?php foreach($recent_bookings as $booking): 
                    $start = new DateTime($booking['start_date']);
                    $end = new DateTime($booking['end_date']);
                    $today = new DateTime();
                    $is_active = $booking['status'] === 'approved' && $end >= $today;
                    
                    // Set status color
                    $status_color = '';
                    $status_text = '';
                    switch($booking['status']) {
                        case 'pending':
                            $status_color = 'bg-yellow-100 text-yellow-800';
                            $status_text = 'Pending';
                            break;
                        case 'approved':
                            $status_color = $is_active ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800';
                            $status_text = $is_active ? 'Active' : 'Approved';
                            break;
                        case 'completed':
                            $status_color = 'bg-gray-100 text-gray-800';
                            $status_text = 'Completed';
                            break;
                        case 'cancelled':
                            $status_color = 'bg-red-100 text-red-800';
                            $status_text = 'Cancelled';
                            break;
                        case 'rejected':
                            $status_color = 'bg-red-100 text-red-800';
                            $status_text = 'Rejected';
                            break;
                    }
                ?>
                    <div class="p-4 hover:bg-gray-50 transition">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                            <div class="flex items-center mb-3 md:mb-0">
                                <img src="<?php echo $booking['image_url']; ?>" alt="<?php echo $booking['brand'] . ' ' . $booking['model']; ?>" 
                                     class="w-16 h-16 object-cover rounded-lg">
                                <div class="ml-4">
                                    <h4 class="font-bold text-gray-800"><?php echo $booking['brand'] . ' ' . $booking['model']; ?></h4>
                                    <p class="text-sm text-gray-500"><?php echo $booking['year']; ?> • <?php echo $booking['license_plate']; ?></p>
                                </div>
                            </div>
                            
                            <div class="flex items-center space-x-4">
                                <div class="text-right">
                                    <p class="text-sm text-gray-500"><?php echo $start->format('M d'); ?> - <?php echo $end->format('M d, Y'); ?></p>
                                    <p class="font-bold text-blue-900">$<?php echo number_format($booking['total_price'], 2); ?></p>
                                </div>
                                <span class="px-3 py-1 text-xs rounded-full <?php echo $status_color; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                                <a href="booking_details.php?id=<?php echo $booking['id']; ?>" 
                                   class="text-blue-900 hover:text-blue-700">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick Links / Support -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-blue-50 rounded-lg p-6 border border-blue-100">
            <div class="flex items-start">
                <div class="bg-blue-900 rounded-full p-3 mr-4">
                    <i class="fas fa-headset text-yellow-400 text-xl"></i>
                </div>
                <div>
                    <h4 class="font-bold text-gray-800 mb-2">Need Help?</h4>
                    <p class="text-gray-600 mb-3">Contact our support team for assistance with your bookings.</p>
                    <button onclick="showContactModal()" class="text-blue-900 font-medium hover:text-blue-700">
                        Contact Support <i class="fas fa-arrow-right ml-1"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <div class="bg-yellow-50 rounded-lg p-6 border border-yellow-100">
            <div class="flex items-start">
                <div class="bg-yellow-500 rounded-full p-3 mr-4">
                    <i class="fas fa-info-circle text-blue-900 text-xl"></i>
                </div>
                <div>
                    <h4 class="font-bold text-gray-800 mb-2">Cancellation Policy</h4>
                    <p class="text-gray-600 mb-3">Free cancellation up to 24 hours before pick-up.</p>
                    <a href="../cancellation_policy.php" class="text-blue-900 font-medium hover:text-blue-700">
                        View Policy <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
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
                    <span class="font-bold text-lg">09557159468</span>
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
    const modal = document.getElementById('contactModal');
    if (event.target == modal) {
        closeContactModal();
    }
}
</script>

<?php include '../includes/footer.php'; ?>