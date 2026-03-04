<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotAdmin();

$error = '';
$success = '';

// Handle booking status update ONLY - NO car status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id']) && isset($_POST['action'])) {
    $booking_id = $_POST['booking_id'];
    $action = $_POST['action'];
    
    if (in_array($action, ['approved', 'rejected', 'completed', 'cancelled'])) {
        // Just update the booking status - let the system handle everything else automatically
        $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        
        if ($stmt->execute([$action, $booking_id])) {
            $success = "Booking #" . str_pad($booking_id, 6, '0', STR_PAD_LEFT) . " has been marked as " . $action . "!";
        } else {
            $error = "Failed to update booking status.";
        }
    }
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "
    SELECT b.*, u.username, u.full_name, u.email, 
           c.brand, c.model, c.license_plate, c.price_per_day
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    JOIN cars c ON b.car_id = c.id 
    WHERE 1=1
";
$params = [];

if ($filter !== 'all') {
    $query .= " AND b.status = ?";
    $params[] = $filter;
}

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR c.brand LIKE ? OR c.model LIKE ? OR c.license_plate LIKE ? OR b.id LIKE ?)";
    $search_term = "%$search%";
    for ($i = 0; $i < 6; $i++) {
        $params[] = $search_term;
    }
}

$query .= " ORDER BY 
    CASE b.status 
        WHEN 'pending' THEN 1 
        WHEN 'approved' THEN 2 
        WHEN 'completed' THEN 3
        WHEN 'cancelled' THEN 4
        WHEN 'rejected' THEN 5 
        ELSE 6 
    END,
    b.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Get statistics
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM bookings
")->fetch();
?>
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">Manage Bookings</h1>
        <p class="text-blue-200">Update booking status - the system handles everything else automatically</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <!-- Success/Error Messages -->
    <?php if($success): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg">
            <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
        </div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg">
            <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold">Booking Management</h2>
        <a href="dashboard.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">
            ← Back to Dashboard
        </a>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-4 text-center">
            <p class="text-2xl font-bold text-blue-600"><?php echo $stats['total']; ?></p>
            <p class="text-sm">Total</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
            <p class="text-2xl font-bold text-yellow-600"><?php echo $stats['pending']; ?></p>
            <p class="text-sm">Pending</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
            <p class="text-2xl font-bold text-green-600"><?php echo $stats['approved']; ?></p>
            <p class="text-sm">Approved</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
            <p class="text-2xl font-bold text-blue-600"><?php echo $stats['completed']; ?></p>
            <p class="text-sm">Completed</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
            <p class="text-2xl font-bold text-red-600"><?php echo $stats['cancelled']; ?></p>
            <p class="text-sm">Cancelled</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
            <p class="text-2xl font-bold text-red-600"><?php echo $stats['rejected']; ?></p>
            <p class="text-sm">Rejected</p>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <form method="GET" class="flex flex-wrap gap-4">
            <!-- Search -->
            <div class="flex-1">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Search by name, email, car, or booking ID..." 
                       class="w-full px-4 py-2 border rounded-lg">
            </div>
            
            <!-- Filter Tabs -->
            <div class="flex flex-wrap gap-2">
                <a href="?filter=all" class="px-3 py-2 rounded-lg <?php echo $filter === 'all' ? 'bg-blue-600 text-white' : 'bg-gray-200'; ?>">All</a>
                <a href="?filter=pending" class="px-3 py-2 rounded-lg <?php echo $filter === 'pending' ? 'bg-yellow-600 text-white' : 'bg-gray-200'; ?>">Pending</a>
                <a href="?filter=approved" class="px-3 py-2 rounded-lg <?php echo $filter === 'approved' ? 'bg-green-600 text-white' : 'bg-gray-200'; ?>">Approved</a>
                <a href="?filter=completed" class="px-3 py-2 rounded-lg <?php echo $filter === 'completed' ? 'bg-blue-600 text-white' : 'bg-gray-200'; ?>">Completed</a>
            </div>
            
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg">Search</button>
        </form>
    </div>

    <!-- Bookings Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left">Booking ID</th>
                    <th class="px-4 py-3 text-left">Customer</th>
                    <th class="px-4 py-3 text-left">Car</th>
                    <th class="px-4 py-3 text-left">Dates</th>
                    <th class="px-4 py-3 text-left">Total</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php if(empty($bookings)): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                            No bookings found
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach($bookings as $booking): 
                        $start = new DateTime($booking['start_date']);
                        $end = new DateTime($booking['end_date']);
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></td>
                        <td class="px-4 py-3">
                            <?php echo htmlspecialchars($booking['full_name']); ?><br>
                            <span class="text-sm text-gray-500"><?php echo htmlspecialchars($booking['email']); ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <?php echo $booking['brand'] . ' ' . $booking['model']; ?><br>
                            <span class="text-sm text-gray-500"><?php echo $booking['license_plate']; ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <?php echo $start->format('M d, Y'); ?> - <?php echo $end->format('M d, Y'); ?>
                        </td>
                        <td class="px-4 py-3 font-bold">₱<?php echo number_format($booking['total_price'], 2); ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs rounded-full 
                                <?php
                                switch($booking['status']) {
                                    case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                    case 'approved': echo 'bg-green-100 text-green-800'; break;
                                    case 'completed': echo 'bg-blue-100 text-blue-800'; break;
                                    default: echo 'bg-red-100 text-red-800';
                                }
                                ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex space-x-2">
                                <?php if($booking['status'] === 'pending'): ?>
                                    <!-- Pending: Show Approve/Reject -->
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <button type="submit" name="action" value="approved" 
                                                class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700"
                                                onclick="return confirm('Approve this booking?')">
                                            Approve
                                        </button>
                                    </form>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <button type="submit" name="action" value="rejected" 
                                                class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700"
                                                onclick="return confirm('Reject this booking?')">
                                            Reject
                                        </button>
                                    </form>
                                
                                <?php elseif($booking['status'] === 'approved'): ?>
                                    <!-- Approved: Show Mark as Completed -->
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <button type="submit" name="action" value="completed" 
                                                class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700"
                                                onclick="return confirm('Mark this booking as completed?')">
                                            Mark Completed
                                        </button>
                                    </form>
                                
                                <?php elseif($booking['status'] === 'completed'): ?>
                                    <!-- Completed: No actions needed -->
                                    <span class="text-gray-400 text-sm">Done</span>
                                
                                <?php else: ?>
                                    <!-- Rejected/Cancelled: No actions -->
                                    <span class="text-gray-400 text-sm">No actions</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Note about automatic system -->
    <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
        <p class="text-sm text-blue-800">
            <i class="fas fa-info-circle mr-2"></i>
            <strong>Note:</strong> Changing the status here will automatically update the system. 
            The car availability is managed automatically based on booking dates.
        </p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>