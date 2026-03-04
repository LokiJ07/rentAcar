<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotAdmin();

// Get statistics
$total_cars = $pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn();
$available_cars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'available'")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$pending_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
$total_revenue = $pdo->query("SELECT SUM(total_price) FROM bookings WHERE status = 'approved'")->fetchColumn();
?>
<?php include '../includes/header.php'; ?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold">Admin Dashboard</h1>
    <div class="space-x-2">
        <a href="manage_cars.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Manage Cars</a>
        <a href="manage_bookings.php" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">Manage Bookings</a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-gray-500 text-sm mb-2">Total Cars</h3>
        <p class="text-3xl font-bold"><?php echo $total_cars; ?></p>
    </div>
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-gray-500 text-sm mb-2">Available Cars</h3>
        <p class="text-3xl font-bold text-green-600"><?php echo $available_cars; ?></p>
    </div>
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-gray-500 text-sm mb-2">Total Users</h3>
        <p class="text-3xl font-bold"><?php echo $total_users; ?></p>
    </div>
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-gray-500 text-sm mb-2">Pending Bookings</h3>
        <p class="text-3xl font-bold text-yellow-600"><?php echo $pending_bookings; ?></p>
    </div>
    <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-gray-500 text-sm mb-2">Total Revenue</h3>
        <p class="text-3xl font-bold text-blue-600">$<?php echo number_format($total_revenue ?: 0, 2); ?></p>
    </div>
</div>

<!-- Recent Bookings -->
<div class="bg-white rounded-lg shadow-md p-6">
    <h2 class="text-xl font-bold mb-4">Recent Bookings</h2>
    <?php
    $stmt = $pdo->query("
        SELECT b.*, u.username, u.full_name, c.brand, c.model, c.license_plate 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        JOIN cars c ON b.car_id = c.id 
        ORDER BY b.created_at DESC 
        LIMIT 10
    ");
    $recent_bookings = $stmt->fetchAll();
    ?>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Car</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dates</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach($recent_bookings as $booking): ?>
                <tr>
                    <td class="px-6 py-4">
                        <div class="font-medium"><?php echo htmlspecialchars($booking['full_name']); ?></div>
                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($booking['username']); ?></div>
                    </td>
                    <td class="px-6 py-4">
                        <div><?php echo $booking['brand'] . ' ' . $booking['model']; ?></div>
                        <div class="text-sm text-gray-500"><?php echo $booking['license_plate']; ?></div>
                    </td>
                    <td class="px-6 py-4">
                        <div><?php echo date('M d', strtotime($booking['start_date'])); ?> - <?php echo date('M d, Y', strtotime($booking['end_date'])); ?></div>
                    </td>
                    <td class="px-6 py-4 font-medium">$<?php echo number_format($booking['total_price'], 2); ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 text-xs rounded-full 
                            <?php 
                            switch($booking['status']) {
                                case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                case 'approved': echo 'bg-green-100 text-green-800'; break;
                                case 'rejected': echo 'bg-red-100 text-red-800'; break;
                                case 'completed': echo 'bg-blue-100 text-blue-800'; break;
                            }
                            ?>">
                            <?php echo ucfirst($booking['status']); ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>