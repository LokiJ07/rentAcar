<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotAdmin();

// Handle booking status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id']) && isset($_POST['action'])) {
    $booking_id = $_POST['booking_id'];
    $action = $_POST['action'];
    
    if (in_array($action, ['approved', 'rejected', 'completed'])) {
        $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->execute([$action, $booking_id]);
        
        // If booking is approved or completed, update car status
        if ($action === 'approved') {
            $stmt = $pdo->prepare("
                UPDATE cars c 
                JOIN bookings b ON c.id = b.car_id 
                SET c.status = 'rented' 
                WHERE b.id = ?
            ");
            $stmt->execute([$booking_id]);
        } elseif ($action === 'completed') {
            $stmt = $pdo->prepare("
                UPDATE cars c 
                JOIN bookings b ON c.id = b.car_id 
                SET c.status = 'available' 
                WHERE b.id = ? AND b.status = 'completed'
            ");
            $stmt->execute([$booking_id]);
        }
        
        header('Location: manage_bookings.php?success=1');
        exit();
    }
}

// Get all bookings
$stmt = $pdo->query("
    SELECT b.*, u.username, u.full_name, u.email, u.phone, 
           c.brand, c.model, c.license_plate, c.price_per_day
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    JOIN cars c ON b.car_id = c.id 
    ORDER BY 
        CASE b.status 
            WHEN 'pending' THEN 1 
            WHEN 'approved' THEN 2 
            ELSE 3 
        END,
        b.created_at DESC
");
$bookings = $stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold">Manage Bookings</h1>
    <div class="space-x-2">
        <a href="dashboard.php" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">Back to Dashboard</a>
    </div>
</div>

<?php if(isset($_GET['success'])): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        Booking status updated successfully!
    </div>
<?php endif; ?>

<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User Details</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Car Details</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Booking Dates</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach($bookings as $booking): ?>
                <tr>
                    <td class="px-6 py-4">
                        <div class="font-medium"><?php echo htmlspecialchars($booking['full_name']); ?></div>
                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($booking['email']); ?></div>
                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($booking['phone']); ?></div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="font-medium"><?php echo $booking['brand'] . ' ' . $booking['model']; ?></div>
                        <div class="text-sm text-gray-500"><?php echo $booking['license_plate']; ?></div>
                        <div class="text-sm text-gray-500">$<?php echo $booking['price_per_day']; ?>/day</div>
                    </td>
                    <td class="px-6 py-4">
                        <div>Start: <?php echo date('M d, Y', strtotime($booking['start_date'])); ?></div>
                        <div>End: <?php echo date('M d, Y', strtotime($booking['end_date'])); ?></div>
                        <div class="text-sm text-gray-500">Booked: <?php echo date('M d, Y', strtotime($booking['created_at'])); ?></div>
                    </td>
                    <td class="px-6 py-4 font-bold">$<?php echo number_format($booking['total_price'], 2); ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 text-xs rounded-full 
                            <?php 
                            switch($booking['status']) {
                                case 'pending':
                                    echo 'bg-yellow-100 text-yellow-800';
                                    break;
                                case 'approved':
                                    echo 'bg-green-100 text-green-800';
                                    break;
                                case 'rejected':
                                    echo 'bg-red-100 text-red-800';
                                    break;
                                case 'completed':
                                    echo 'bg-blue-100 text-blue-800';
                                    break;
                            }
                            ?>">
                            <?php echo ucfirst($booking['status']); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <?php if($booking['status'] === 'pending'): ?>
                            <form method="POST" class="space-x-2">
                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                <button type="submit" name="action" value="approved" 
                                        class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                                    Approve
                                </button>
                                <button type="submit" name="action" value="rejected" 
                                        class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700">
                                    Reject
                                </button>
                            </form>
                        <?php elseif($booking['status'] === 'approved'): ?>
                            <form method="POST">
                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                <button type="submit" name="action" value="completed" 
                                        class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                                    Mark Completed
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="text-gray-400">No actions</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>