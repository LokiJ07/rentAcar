<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotAdmin();

if (!isset($_GET['id'])) {
    header('Location: manage_cars.php');
    exit();
}

$car_id = $_GET['id'];

// Get car details
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->execute([$car_id]);
$car = $stmt->fetch();

if (!$car) {
    header('Location: manage_cars.php');
    exit();
}

// Get filter for booking history
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$year_filter = isset($_GET['year']) ? $_GET['year'] : 'all';

// Build query for booking history
$query = "
    SELECT b.*, u.username, u.full_name, u.email, u.phone,
           DATEDIFF(b.end_date, b.start_date) as rental_days
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    WHERE b.car_id = ?
";
$params = [$car_id];

if ($status_filter !== 'all') {
    $query .= " AND b.status = ?";
    $params[] = $status_filter;
}

if ($year_filter !== 'all') {
    $query .= " AND YEAR(b.start_date) = ?";
    $params[] = $year_filter;
}

$query .= " ORDER BY b.start_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Get statistics
$stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total_bookings,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_bookings,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_bookings,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_bookings,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_bookings,
        SUM(CASE WHEN status IN ('approved', 'completed') THEN total_price ELSE 0 END) as total_revenue,
        AVG(CASE WHEN status IN ('approved', 'completed') THEN total_price ELSE NULL END) as avg_booking_value,
        MIN(start_date) as first_booking,
        MAX(end_date) as last_booking
    FROM bookings 
    WHERE car_id = ?
");
$stats->execute([$car_id]);
$stats = $stats->fetch();

// Get available years for filter
$years = $pdo->prepare("
    SELECT DISTINCT YEAR(start_date) as year 
    FROM bookings 
    WHERE car_id = ? 
    ORDER BY year DESC
");
$years->execute([$car_id]);
$available_years = $years->fetchAll();

// Calculate utilization rate
$utilization_rate = 0;
if ($stats['first_booking'] && $stats['last_booking']) {
    $first = new DateTime($stats['first_booking']);
    $last = new DateTime($stats['last_booking']);
    $total_days = $first->diff($last)->days + 1;
    
    $booked_days = 0;
    foreach ($bookings as $booking) {
        if (in_array($booking['status'], ['approved', 'completed'])) {
            $start = new DateTime($booking['start_date']);
            $end = new DateTime($booking['end_date']);
            $booked_days += $start->diff($end)->days + 1;
        }
    }
    
    if ($total_days > 0) {
        $utilization_rate = round(($booked_days / $total_days) * 100, 1);
    }
}

// Get monthly breakdown for chart
$monthly_data = $pdo->prepare("
    SELECT 
        DATE_FORMAT(start_date, '%Y-%m') as month,
        COUNT(*) as bookings_count,
        SUM(total_price) as revenue
    FROM bookings 
    WHERE car_id = ? AND status IN ('approved', 'completed')
    GROUP BY DATE_FORMAT(start_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
$monthly_data->execute([$car_id]);
$monthly_stats = $monthly_data->fetchAll();
?>
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">Car History</h1>
        <p class="text-blue-200">View complete rental history and statistics</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <!-- Navigation -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center space-x-4">
            <a href="manage_cars.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Manage Cars
            </a>
            <a href="dashboard.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition inline-flex items-center">
                <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
            </a>
        </div>
        <button onclick="window.print()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition inline-flex items-center">
            <i class="fas fa-print mr-2"></i> Print Report
        </button>
    </div>

    <!-- Car Summary Card -->
    <div class="bg-white rounded-lg shadow-xl overflow-hidden mb-8">
        <div class="bg-gradient-to-r from-blue-800 to-blue-900 px-6 py-4">
            <h2 class="text-xl font-bold text-white flex items-center">
                <i class="fas fa-car mr-2"></i>
                Car Information
            </h2>
        </div>
        <div class="p-6">
            <div class="flex flex-col md:flex-row">
                <!-- Car Image -->
                <div class="md:w-64 mb-4 md:mb-0">
                    <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                         class="w-full h-48 object-cover rounded-lg shadow-md">
                </div>
                
                <!-- Car Details -->
                <div class="md:ml-6 flex-1">
                    <h3 class="text-2xl font-bold text-blue-900 mb-2"><?php echo $car['brand'] . ' ' . $car['model']; ?></h3>
                    
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                        <div>
                            <p class="text-sm text-gray-500">Year</p>
                            <p class="font-semibold"><?php echo $car['year']; ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">License Plate</p>
                            <p class="font-semibold"><?php echo $car['license_plate']; ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Transmission</p>
                            <p class="font-semibold"><?php echo $car['transmission']; ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Fuel Type</p>
                            <p class="font-semibold"><?php echo $car['fuel_type']; ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Seats</p>
                            <p class="font-semibold"><?php echo $car['seats']; ?> seats</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Daily Rate</p>
                            <p class="font-semibold text-blue-900">₱<?php echo number_format($car['price_per_day'], 2); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Current Status</p>
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                <?php echo $car['status'] === 'available' ? 'bg-green-100 text-green-800' : 
                                    ($car['status'] === 'rented' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'); ?>">
                                <?php echo ucfirst($car['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-blue-600">
            <i class="fas fa-calendar-check text-blue-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $stats['total_bookings'] ?: 0; ?></p>
            <p class="text-sm text-gray-600">Total Bookings</p>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-green-500">
            <i class="fas fa-check-circle text-green-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $stats['completed_bookings'] ?: 0; ?></p>
            <p class="text-sm text-gray-600">Completed Rentals</p>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-yellow-500">
            <i class="fas fa-clock text-yellow-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800"><?php echo $stats['approved_bookings'] ?: 0; ?></p>
            <p class="text-sm text-gray-600">Upcoming Bookings</p>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6 text-center border-t-4 border-purple-500">
            <i class="fas fa-peso-sign text-purple-600 text-3xl mb-2"></i>
            <p class="text-3xl font-bold text-gray-800">₱<?php echo number_format($stats['total_revenue'] ?: 0, 2); ?></p>
            <p class="text-sm text-gray-600">Total Revenue</p>
        </div>
    </div>

    <!-- Performance Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <!-- Utilization Rate -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h4 class="font-bold text-gray-700 mb-3 flex items-center">
                <i class="fas fa-chart-pie text-blue-900 mr-2"></i>
                Utilization Rate
            </h4>
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm text-gray-600">Overall</span>
                <span class="text-2xl font-bold text-blue-900"><?php echo $utilization_rate; ?>%</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2.5">
                <div class="bg-blue-900 h-2.5 rounded-full" style="width: <?php echo $utilization_rate; ?>%"></div>
            </div>
            <p class="text-xs text-gray-500 mt-2">Based on total days since first booking</p>
        </div>

        <!-- Average Booking Value -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h4 class="font-bold text-gray-700 mb-3 flex items-center">
                <i class="fas fa-chart-line text-green-600 mr-2"></i>
                Average Booking Value
            </h4>
            <p class="text-3xl font-bold text-green-600">₱<?php echo number_format($stats['avg_booking_value'] ?: 0, 2); ?></p>
            <p class="text-sm text-gray-500 mt-2">Per completed rental</p>
        </div>

        <!-- Rental Period -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h4 class="font-bold text-gray-700 mb-3 flex items-center">
                <i class="fas fa-calendar-alt text-yellow-600 mr-2"></i>
                Rental Period
            </h4>
            <?php if($stats['first_booking']): ?>
                <p class="text-sm text-gray-600">First Booking: <span class="font-semibold"><?php echo date('M d, Y', strtotime($stats['first_booking'])); ?></span></p>
                <p class="text-sm text-gray-600">Last Booking: <span class="font-semibold"><?php echo date('M d, Y', strtotime($stats['last_booking'])); ?></span></p>
            <?php else: ?>
                <p class="text-gray-500">No bookings yet</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Monthly Performance Chart -->
    <?php if(!empty($monthly_stats)): ?>
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h3 class="text-lg font-bold mb-4 flex items-center">
            <i class="fas fa-chart-bar text-blue-900 mr-2"></i>
            Monthly Performance (Last 12 Months)
        </h3>
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
            <?php foreach($monthly_stats as $month): ?>
            <div class="text-center p-3 bg-gray-50 rounded-lg">
                <div class="text-sm font-medium text-gray-600"><?php echo date('M Y', strtotime($month['month'] . '-01')); ?></div>
                <div class="text-lg font-bold text-blue-900">₱<?php echo number_format($month['revenue'], 2); ?></div>
                <div class="text-xs text-gray-500"><?php echo $month['bookings_count']; ?> bookings</div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-md p-4 mb-6">
        <form method="GET" class="flex flex-wrap gap-4">
            <input type="hidden" name="id" value="<?php echo $car_id; ?>">
            
            <!-- Status Filter -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </div>
            
            <!-- Year Filter -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                <select name="year" class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                    <option value="all" <?php echo $year_filter === 'all' ? 'selected' : ''; ?>>All Years</option>
                    <?php foreach($available_years as $y): ?>
                        <option value="<?php echo $y['year']; ?>" <?php echo $year_filter == $y['year'] ? 'selected' : ''; ?>>
                            <?php echo $y['year']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Filter Button -->
            <div class="flex items-end">
                <button type="submit" class="bg-yellow-500 text-blue-900 px-6 py-2 rounded-lg hover:bg-yellow-400 transition font-medium">
                    <i class="fas fa-filter mr-2"></i>Apply Filters
                </button>
            </div>
        </form>
    </div>

    <!-- Booking History Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="px-6 py-4 bg-gray-50 border-b">
            <h3 class="text-lg font-bold text-gray-800 flex items-center">
                <i class="fas fa-history text-blue-900 mr-2"></i>
                Booking History
                <span class="ml-3 text-sm font-normal text-gray-500">(<?php echo count($bookings); ?> records found)</span>
            </h3>
        </div>
        
        <?php if(empty($bookings)): ?>
            <div class="text-center py-12">
                <i class="fas fa-calendar-times text-4xl text-gray-400 mb-3"></i>
                <p class="text-gray-500">No booking history found for this car</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Booking ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rental Period</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Duration</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Booked On</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach($bookings as $booking): 
                            $start = new DateTime($booking['start_date']);
                            $end = new DateTime($booking['end_date']);
                            
                            // Status color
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
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4">
                                <span class="font-mono font-bold">#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium"><?php echo htmlspecialchars($booking['full_name']); ?></div>
                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($booking['email']); ?></div>
                                <div class="text-xs text-gray-400"><?php echo htmlspecialchars($booking['phone']); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="space-y-1">
                                    <div class="flex items-center text-sm">
                                        <i class="fas fa-calendar-check text-green-600 w-4 mr-2"></i>
                                        <span><?php echo $start->format('M d, Y'); ?></span>
                                    </div>
                                    <div class="flex items-center text-sm">
                                        <i class="fas fa-calendar-times text-red-600 w-4 mr-2"></i>
                                        <span><?php echo $end->format('M d, Y'); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-semibold"><?php echo $booking['rental_days']; ?> days</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-lg font-bold text-blue-900">₱<?php echo number_format($booking['total_price'], 2); ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 text-xs font-semibold rounded-full <?php echo $status_color; ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                <?php echo date('M d, Y', strtotime($booking['created_at'])); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Summary Footer -->
            <div class="px-6 py-4 bg-gray-50 border-t">
                <div class="flex justify-between items-center">
                    <span class="text-sm text-gray-600">
                        <i class="fas fa-info-circle mr-1"></i>
                        Showing <?php echo count($bookings); ?> booking records
                    </span>
                    <span class="text-sm font-bold text-blue-900">
                        Total Revenue: ₱<?php echo number_format($stats['total_revenue'] ?: 0, 2); ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Export Options -->
    <div class="mt-6 flex justify-end space-x-2">
        <button onclick="exportToCSV()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition text-sm inline-flex items-center">
            <i class="fas fa-file-csv mr-2"></i> Export to CSV
        </button>
        <button onclick="window.print()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition text-sm inline-flex items-center">
            <i class="fas fa-print mr-2"></i> Print History
        </button>
    </div>
</div>

<script>
function exportToCSV() {
    const rows = document.querySelectorAll('table tbody tr');
    if (rows.length === 0) return;
    
    let csv = [];
    
    // Headers
    csv.push(['Booking ID', 'Customer', 'Email', 'Phone', 'Start Date', 'End Date', 'Duration (Days)', 'Total (₱)', 'Status', 'Booked On']);
    
    // Data rows
    rows.forEach(row => {
        const cols = row.querySelectorAll('td');
        const bookingId = cols[0]?.textContent?.trim() || '';
        const customer = cols[1]?.querySelector('.font-medium')?.textContent?.trim() || '';
        const email = cols[1]?.querySelector('.text-sm')?.textContent?.trim() || '';
        const phone = cols[1]?.querySelector('.text-xs')?.textContent?.trim() || '';
        
        // Extract dates
        const dateSpans = cols[2]?.querySelectorAll('span');
        const startDate = dateSpans?.[0]?.textContent?.trim() || '';
        const endDate = dateSpans?.[1]?.textContent?.trim() || '';
        
        const duration = cols[3]?.textContent?.trim() || '';
        const total = cols[4]?.textContent?.trim() || '';
        const status = cols[5]?.textContent?.trim() || '';
        const bookedOn = cols[6]?.textContent?.trim() || '';
        
        csv.push([
            `"${bookingId}"`, `"${customer}"`, `"${email}"`, `"${phone}"`,
            startDate, endDate, duration, total.replace('₱', ''), `"${status}"`, bookedOn
        ]);
    });
    
    // Download CSV
    const csvContent = csv.map(row => row.join(',')).join('\n');
    const blob = new Blob(["\uFEFF" + csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', 'car_history_<?php echo $car['license_plate']; ?>.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<?php include '../includes/footer.php'; ?>