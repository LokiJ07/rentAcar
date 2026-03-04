<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

// Get user's active bookings
$stmt = $pdo->prepare("
    SELECT b.*, c.brand, c.model, c.license_plate, c.image_url 
    FROM bookings b 
    JOIN cars c ON b.car_id = c.id 
    WHERE b.user_id = ? 
    ORDER BY b.created_at DESC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>

<div class="bg-white rounded-lg shadow-md p-6 mb-8">
    <h2 class="text-2xl font-bold mb-4">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
    <p class="text-gray-600">Manage your bookings and account information.</p>
</div>

<!-- User Stats -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-blue-600 text-white rounded-lg p-6">
        <h3 class="text-xl font-bold mb-2">Total Bookings</h3>
        <p class="text-3xl"><?php echo count($bookings); ?></p>
    </div>
    <div class="bg-green-600 text-white rounded-lg p-6">
        <h3 class="text-xl font-bold mb-2">Active Bookings</h3>
        <?php 
        $active = array_filter($bookings, function($b) {
            return $b['status'] === 'approved' && strtotime($b['end_date']) >= time();
        });
        ?>
        <p class="text-3xl"><?php echo count($active); ?></p>
    </div>
    <div class="bg-yellow-600 text-white rounded-lg p-6">
        <h3 class="text-xl font-bold mb-2">Pending</h3>
        <?php 
        $pending = array_filter($bookings, function($b) {
            return $b['status'] === 'pending';
        });
        ?>
        <p class="text-3xl"><?php echo count($pending); ?></p>
    </div>
</div>

<!-- My Bookings -->
<h3 class="text-2xl font-bold mb-4">My Bookings</h3>
<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <?php if(empty($bookings)): ?>
        <div class="text-center py-12">
            <p class="text-gray-500 mb-4">You haven't made any bookings yet.</p>
            <a href="../cars.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700">
                Browse Cars
            </a>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Car</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dates</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Price</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach($bookings as $booking): ?>
                    <tr>
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <img src="<?php echo $booking['image_url']; ?>" alt="<?php echo $booking['brand']; ?>" 
                                     class="w-16 h-16 object-cover rounded mr-4">
                                <div>
                                    <div class="font-bold"><?php echo $booking['brand'] . ' ' . $booking['model']; ?></div>
                                    <div class="text-sm text-gray-500"><?php echo $booking['license_plate']; ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div><?php echo date('M d, Y', strtotime($booking['start_date'])); ?></div>
                            <div class="text-sm text-gray-500">to <?php echo date('M d, Y', strtotime($booking['end_date'])); ?></div>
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
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>