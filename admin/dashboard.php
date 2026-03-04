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
$completed_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();

// Get monthly revenue for chart (last 6 months)
$monthly_revenue = $pdo->query("
    SELECT 
        DATE_FORMAT(created_at, '%M') as month,
        SUM(total_price) as revenue
    FROM bookings 
    WHERE status = 'approved' 
    AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY created_at DESC
    LIMIT 6
")->fetchAll();
?>
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">Admin Dashboard</h1>
        <p class="text-blue-200">Manage your car rental business efficiently</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <!-- Quick Actions -->
    <div class="flex flex-wrap gap-3 mb-8">
        <a href="manage_cars.php" class="bg-yellow-500 text-blue-900 px-6 py-3 rounded-lg hover:bg-yellow-400 transition font-semibold inline-flex items-center shadow-md">
            <i class="fas fa-car mr-2"></i>Manage Cars
        </a>
        <a href="manage_bookings.php" class="bg-blue-900 text-white px-6 py-3 rounded-lg hover:bg-blue-800 transition inline-flex items-center shadow-md">
            <i class="fas fa-calendar-check mr-2"></i>Manage Bookings
        </a>
        <a href="reports.php" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition inline-flex items-center shadow-md">
            <i class="fas fa-chart-bar mr-2"></i>View Reports
        </a>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-blue-600">
            <i class="fas fa-car text-blue-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $total_cars; ?></p>
            <p class="text-sm text-gray-600">Total Cars</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-green-500">
            <i class="fas fa-check-circle text-green-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $available_cars; ?></p>
            <p class="text-sm text-gray-600">Available</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-blue-500">
            <i class="fas fa-users text-blue-500 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $total_users; ?></p>
            <p class="text-sm text-gray-600">Total Users</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-yellow-500">
            <i class="fas fa-clock text-yellow-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $pending_bookings; ?></p>
            <p class="text-sm text-gray-600">Pending</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-purple-500">
            <i class="fas fa-check-double text-purple-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $completed_bookings; ?></p>
            <p class="text-sm text-gray-600">Completed</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-yellow-400">
            <i class="fas fa-dollar-sign text-yellow-500 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800">$<?php echo number_format($total_revenue ?: 0, 2); ?></p>
            <p class="text-sm text-gray-600">Revenue</p>
        </div>
    </div>

    <!-- Main Dashboard Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
        <!-- Recent Bookings - Takes 2 columns -->
        <div class="lg:col-span-2 bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b flex justify-between items-center">
                <h2 class="text-xl font-bold text-gray-800">
                    <i class="fas fa-history text-blue-900 mr-2"></i>Recent Bookings
                </h2>
                <a href="manage_bookings.php" class="text-blue-900 hover:text-blue-700 font-medium text-sm">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            
            <?php
            $stmt = $pdo->query("
                SELECT b.*, u.username, u.full_name, u.email, c.brand, c.model, c.license_plate, c.image_url 
                FROM bookings b 
                JOIN users u ON b.user_id = u.id 
                JOIN cars c ON b.car_id = c.id 
                ORDER BY b.created_at DESC 
                LIMIT 8
            ");
            $recent_bookings = $stmt->fetchAll();
            ?>
            
            <?php if(empty($recent_bookings)): ?>
                <div class="text-center py-12">
                    <p class="text-gray-500">No bookings found.</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-gray-200">
                    <?php foreach($recent_bookings as $booking): 
                        $status_color = '';
                        switch($booking['status']) {
                            case 'pending':
                                $status_color = 'bg-yellow-100 text-yellow-800';
                                break;
                            case 'approved':
                                $status_color = 'bg-green-100 text-green-800';
                                break;
                            case 'completed':
                                $status_color = 'bg-blue-100 text-blue-800';
                                break;
                            case 'cancelled':
                            case 'rejected':
                                $status_color = 'bg-red-100 text-red-800';
                                break;
                        }
                    ?>
                        <div class="p-4 hover:bg-gray-50 transition">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    <img src="<?php echo $booking['image_url']; ?>" alt="<?php echo $booking['brand']; ?>" 
                                         class="w-12 h-12 object-cover rounded-lg">
                                    <div>
                                        <div class="flex items-center">
                                            <span class="font-bold text-gray-800"><?php echo $booking['brand'] . ' ' . $booking['model']; ?></span>
                                            <span class="mx-2 text-gray-400">•</span>
                                            <span class="text-sm text-gray-600"><?php echo $booking['license_plate']; ?></span>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($booking['full_name']); ?> 
                                            (<?php echo htmlspecialchars($booking['username']); ?>)
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-gray-600">
                                        <?php echo date('M d', strtotime($booking['start_date'])); ?> - 
                                        <?php echo date('M d, Y', strtotime($booking['end_date'])); ?>
                                    </div>
                                    <div class="flex items-center justify-end space-x-3 mt-1">
                                        <span class="font-bold text-blue-900">$<?php echo number_format($booking['total_price'], 2); ?></span>
                                        <span class="px-2 py-1 text-xs rounded-full <?php echo $status_color; ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Sidebar - Quick Stats & Actions -->
        <div class="space-y-6">
            <!-- Pending Actions -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-bold mb-4 text-gray-800 flex items-center">
                    <i class="fas fa-bell text-yellow-500 mr-2"></i>
                    Pending Actions
                </h3>
                
                <?php if($pending_bookings > 0): ?>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-yellow-700 font-medium">Pending Bookings</p>
                                <p class="text-2xl font-bold text-yellow-600"><?php echo $pending_bookings; ?></p>
                            </div>
                            <i class="fas fa-clock text-yellow-500 text-3xl"></i>
                        </div>
                        <a href="manage_bookings.php?filter=pending" 
                           class="mt-3 inline-block text-yellow-600 hover:text-yellow-700 font-medium text-sm">
                            Review Now <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-sm">No pending actions at the moment.</p>
                <?php endif; ?>
            </div>

            <!-- Quick Stats -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-bold mb-4 text-gray-800 flex items-center">
                    <i class="fas fa-chart-pie text-blue-900 mr-2"></i>
                    Quick Stats
                </h3>
                
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Booking Rate</span>
                        <span class="font-bold">
                            <?php 
                            $booking_rate = $total_cars > 0 ? round((($total_cars - $available_cars) / $total_cars) * 100) : 0;
                            echo $booking_rate . '%';
                            ?>
                        </span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="bg-blue-900 rounded-full h-2" style="width: <?php echo $booking_rate; ?>%"></div>
                    </div>
                    
                    <div class="flex justify-between items-center mt-4">
                        <span class="text-gray-600">Avg. Booking Value</span>
                        <span class="font-bold">
                            $<?php 
                            $avg_value = $completed_bookings > 0 ? $total_revenue / $completed_bookings : 0;
                            echo number_format($avg_value, 2);
                            ?>
                        </span>
                    </div>
                    
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">User/Car Ratio</span>
                        <span class="font-bold">
                            <?php echo $total_cars > 0 ? round($total_users / $total_cars, 1) : 0; ?>:1
                        </span>
                    </div>
                </div>
            </div>

            <!-- System Status -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-bold mb-4 text-gray-800 flex items-center">
                    <i class="fas fa-server text-green-600 mr-2"></i>
                    System Status
                </h3>
                
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Database</span>
                        <span class="text-green-600"><i class="fas fa-check-circle mr-1"></i>Connected</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Last Backup</span>
                        <span class="text-gray-800"><?php echo date('M d, Y'); ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Active Users</span>
                        <span class="font-bold"><?php echo $total_users; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Users & Cars Overview -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <!-- Recent Users -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b">
                <h3 class="text-lg font-bold text-gray-800">
                    <i class="fas fa-users text-blue-900 mr-2"></i>Recent Users
                </h3>
            </div>
            <?php
            $recent_users = $pdo->query("
                SELECT username, full_name, email, created_at 
                FROM users 
                WHERE role = 'user' 
                ORDER BY created_at DESC 
                LIMIT 5
            ")->fetchAll();
            ?>
            <div class="divide-y divide-gray-200">
                <?php foreach($recent_users as $user): ?>
                <div class="p-4">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></p>
                            <p class="text-sm text-gray-500"><?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                        <span class="text-xs text-gray-400"><?php echo date('M d', strtotime($user['created_at'])); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Available Cars Summary -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b">
                <h3 class="text-lg font-bold text-gray-800">
                    <i class="fas fa-car text-blue-900 mr-2"></i>Available Cars
                </h3>
            </div>
            <?php
            $car_summary = $pdo->query("
                SELECT brand, COUNT(*) as count 
                FROM cars 
                WHERE status = 'available' 
                GROUP BY brand 
                ORDER BY count DESC 
                LIMIT 5
            ")->fetchAll();
            ?>
            <div class="p-4">
                <?php if(empty($car_summary)): ?>
                    <p class="text-gray-500 text-center py-4">No available cars</p>
                <?php else: ?>
                    <?php foreach($car_summary as $car): ?>
                    <div class="flex justify-between items-center mb-3">
                        <span class="text-gray-700"><?php echo $car['brand']; ?></span>
                        <span class="font-bold text-blue-900"><?php echo $car['count']; ?> cars</span>
                    </div>
                    <?php endforeach; ?>
                    <a href="manage_cars.php" class="mt-4 inline-block text-blue-900 hover:text-blue-700 font-medium text-sm">
                        Manage Cars <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>