<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotAdmin();

// Get date range from request
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-30 days'));
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'bookings';

// Build date condition
$date_condition = " AND DATE(b.created_at) BETWEEN ? AND ?";

// Get booking statistics by status
$stmt = $pdo->prepare("
    SELECT 
        status,
        COUNT(*) as count,
        SUM(total_price) as total
    FROM bookings
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY status
");
$stmt->execute([$date_from, $date_to]);
$status_stats = $stmt->fetchAll();

// Get daily booking counts
$daily_stats = $pdo->prepare("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as bookings,
        SUM(CASE WHEN status IN ('approved', 'completed') THEN total_price ELSE 0 END) as revenue
    FROM bookings
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY date DESC
");
$daily_stats->execute([$date_from, $date_to]);
$daily_data = $daily_stats->fetchAll();

// Get top performing cars
$top_cars = $pdo->prepare("
    SELECT 
        c.brand,
        c.model,
        c.license_plate,
        COUNT(b.id) as total_bookings,
        SUM(b.total_price) as total_revenue,
        AVG(b.total_price) as avg_booking_value
    FROM cars c
    LEFT JOIN bookings b ON c.id = b.car_id AND b.status IN ('approved', 'completed') AND DATE(b.created_at) BETWEEN ? AND ?
    GROUP BY c.id
    ORDER BY total_revenue DESC
    LIMIT 10
");
$top_cars->execute([$date_from, $date_to]);
$top_cars_data = $top_cars->fetchAll();

// Get top customers
$top_customers = $pdo->prepare("
    SELECT 
        u.full_name,
        u.email,
        COUNT(b.id) as total_bookings,
        SUM(b.total_price) as total_spent,
        AVG(b.total_price) as avg_booking
    FROM users u
    JOIN bookings b ON u.id = b.user_id AND b.status IN ('approved', 'completed') AND DATE(b.created_at) BETWEEN ? AND ?
    GROUP BY u.id
    ORDER BY total_spent DESC
    LIMIT 10
");
$top_customers->execute([$date_from, $date_to]);
$top_customers_data = $top_customers->fetchAll();

// Get monthly comparison
$monthly_comparison = $pdo->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as total_bookings,
        SUM(CASE WHEN status IN ('approved', 'completed') THEN total_price ELSE 0 END) as revenue,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed
    FROM bookings
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
")->fetchAll();

// Calculate totals
$total_bookings = 0;
$total_revenue = 0;
$total_pending = 0;
$total_approved = 0;
$total_completed = 0;

foreach ($status_stats as $stat) {
    if ($stat['status'] === 'pending') $total_pending = $stat['count'];
    if ($stat['status'] === 'approved') $total_approved = $stat['count'];
    if ($stat['status'] === 'completed') $total_completed = $stat['count'];
    if (in_array($stat['status'], ['approved', 'completed'])) {
        $total_revenue += $stat['total'];
    }
    $total_bookings += $stat['count'];
}
?>
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">Reports & Analytics</h1>
        <p class="text-blue-200">View business performance and booking statistics</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <!-- Navigation Tabs -->
    <div class="flex flex-wrap gap-2 mb-6">
        <a href="dashboard.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
        </a>
        <a href="?report_type=bookings" class="px-4 py-2 rounded-lg transition <?php echo $report_type === 'bookings' ? 'bg-blue-900 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            <i class="fas fa-calendar mr-2"></i>Booking Reports
        </a>
        <a href="?report_type=revenue" class="px-4 py-2 rounded-lg transition <?php echo $report_type === 'revenue' ? 'bg-blue-900 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            <i class="fas fa-chart-line mr-2"></i>Revenue Reports
        </a>
        <a href="?report_type=cars" class="px-4 py-2 rounded-lg transition <?php echo $report_type === 'cars' ? 'bg-blue-900 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            <i class="fas fa-car mr-2"></i>Car Performance
        </a>
        <a href="?report_type=customers" class="px-4 py-2 rounded-lg transition <?php echo $report_type === 'customers' ? 'bg-blue-900 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
            <i class="fas fa-users mr-2"></i>Customer Reports
        </a>
    </div>

    <!-- Date Range Filter -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <form method="GET" class="flex flex-wrap items-end gap-4">
            <input type="hidden" name="report_type" value="<?php echo $report_type; ?>">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                <input type="date" name="date_from" value="<?php echo $date_from; ?>" 
                       class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-400">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                <input type="date" name="date_to" value="<?php echo $date_to; ?>" 
                       class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-yellow-400">
            </div>
            
            <div>
                <button type="submit" class="bg-yellow-500 text-blue-900 px-6 py-2 rounded-lg hover:bg-yellow-400 transition font-medium">
                    <i class="fas fa-filter mr-2"></i>Apply Filter
                </button>
            </div>
            
            <div class="flex-1 text-right">
                <button onclick="exportToExcel()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                    <i class="fas fa-file-excel mr-2"></i>Export Report
                </button>
                <button onclick="window.print()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition ml-2">
                    <i class="fas fa-print mr-2"></i>Print
                </button>
            </div>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-md p-6">
            <p class="text-sm text-gray-500 mb-1">Total Bookings</p>
            <p class="text-3xl font-bold text-blue-900"><?php echo $total_bookings; ?></p>
            <p class="text-xs text-gray-400 mt-1">Selected period</p>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <p class="text-sm text-gray-500 mb-1">Total Revenue</p>
            <p class="text-3xl font-bold text-green-600">₱<?php echo number_format($total_revenue, 2); ?></p>
            <p class="text-xs text-gray-400 mt-1">Selected period</p>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <p class="text-sm text-gray-500 mb-1">Average Booking Value</p>
            <p class="text-3xl font-bold text-purple-600">
                ₱<?php echo $total_bookings > 0 ? number_format($total_revenue / $total_bookings, 2) : '0.00'; ?>
            </p>
        </div>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <p class="text-sm text-gray-500 mb-1">Success Rate</p>
            <p class="text-3xl font-bold text-yellow-600">
                <?php 
                $completed_rate = $total_bookings > 0 ? round(($total_completed / $total_bookings) * 100) : 0;
                echo $completed_rate . '%';
                ?>
            </p>
        </div>
    </div>

    <!-- Status Breakdown -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h3 class="text-lg font-bold mb-4">Booking Status Breakdown</h3>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="text-center p-3 bg-yellow-50 rounded-lg">
                <p class="text-2xl font-bold text-yellow-600"><?php echo $total_pending; ?></p>
                <p class="text-sm text-gray-600">Pending</p>
            </div>
            <div class="text-center p-3 bg-green-50 rounded-lg">
                <p class="text-2xl font-bold text-green-600"><?php echo $total_approved; ?></p>
                <p class="text-sm text-gray-600">Approved</p>
            </div>
            <div class="text-center p-3 bg-blue-50 rounded-lg">
                <p class="text-2xl font-bold text-blue-600"><?php echo $total_completed; ?></p>
                <p class="text-sm text-gray-600">Completed</p>
            </div>
        </div>
    </div>

    <?php if($report_type === 'bookings'): ?>
        <!-- Daily Bookings Table -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b">
                <h3 class="text-lg font-bold">Daily Booking Summary</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left">Date</th>
                            <th class="px-6 py-3 text-left">Number of Bookings</th>
                            <th class="px-6 py-3 text-left">Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach($daily_data as $day): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4"><?php echo date('F d, Y', strtotime($day['date'])); ?></td>
                            <td class="px-6 py-4"><?php echo $day['bookings']; ?> bookings</td>
                            <td class="px-6 py-4 font-bold">₱<?php echo number_format($day['revenue'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif($report_type === 'revenue'): ?>
        <!-- Monthly Revenue Chart -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-bold mb-4">Monthly Revenue (Last 12 Months)</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach($monthly_comparison as $month): ?>
                <div class="border rounded-lg p-4">
                    <p class="font-bold text-blue-900"><?php echo $month['month']; ?></p>
                    <p class="text-2xl font-bold text-green-600">₱<?php echo number_format($month['revenue'], 2); ?></p>
                    <div class="flex justify-between text-sm text-gray-600 mt-2">
                        <span>Bookings: <?php echo $month['total_bookings']; ?></span>
                        <span>Completed: <?php echo $month['completed']; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

    <?php elseif($report_type === 'cars'): ?>
        <!-- Top Performing Cars -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b">
                <h3 class="text-lg font-bold">Top Performing Cars</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left">Car</th>
                            <th class="px-6 py-3 text-left">License Plate</th>
                            <th class="px-6 py-3 text-left">Total Bookings</th>
                            <th class="px-6 py-3 text-left">Total Revenue</th>
                            <th class="px-6 py-3 text-left">Avg. per Booking</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach($top_cars_data as $car): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-bold"><?php echo $car['brand'] . ' ' . $car['model']; ?></td>
                            <td class="px-6 py-4"><?php echo $car['license_plate']; ?></td>
                            <td class="px-6 py-4"><?php echo $car['total_bookings'] ?: 0; ?> bookings</td>
                            <td class="px-6 py-4 font-bold text-green-600">₱<?php echo number_format($car['total_revenue'] ?: 0, 2); ?></td>
                            <td class="px-6 py-4">₱<?php echo number_format($car['avg_booking_value'] ?: 0, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif($report_type === 'customers'): ?>
        <!-- Top Customers -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b">
                <h3 class="text-lg font-bold">Top Customers</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left">Customer</th>
                            <th class="px-6 py-3 text-left">Email</th>
                            <th class="px-6 py-3 text-left">Total Bookings</th>
                            <th class="px-6 py-3 text-left">Total Spent</th>
                            <th class="px-6 py-3 text-left">Avg. per Booking</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach($top_customers_data as $customer): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-bold"><?php echo htmlspecialchars($customer['full_name']); ?></td>
                            <td class="px-6 py-4"><?php echo htmlspecialchars($customer['email']); ?></td>
                            <td class="px-6 py-4"><?php echo $customer['total_bookings']; ?> bookings</td>
                            <td class="px-6 py-4 font-bold text-green-600">₱<?php echo number_format($customer['total_spent'], 2); ?></td>
                            <td class="px-6 py-4">₱<?php echo number_format($customer['avg_booking'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Export Script -->
    <script>
    function exportToExcel() {
        // Get current report data based on active tab
        let data = [];
        let headers = [];
        
        <?php if($report_type === 'bookings'): ?>
            headers = ['Date', 'Bookings', 'Revenue'];
            data = <?php echo json_encode($daily_data); ?>;
        <?php elseif($report_type === 'cars'): ?>
            headers = ['Car', 'License Plate', 'Bookings', 'Revenue', 'Average Value'];
            data = <?php echo json_encode($top_cars_data); ?>;
        <?php elseif($report_type === 'customers'): ?>
            headers = ['Customer', 'Email', 'Bookings', 'Total Spent', 'Average'];
            data = <?php echo json_encode($top_customers_data); ?>;
        <?php endif; ?>
        
        // Convert to CSV
        let csv = headers.join(',') + '\n';
        data.forEach(row => {
            let rowData = [];
            if (<?php echo $report_type; ?> === 'bookings') {
                rowData = [row.date, row.bookings, row.revenue];
            } else if (<?php echo $report_type; ?> === 'cars') {
                rowData = [row.brand + ' ' + row.model, row.license_plate, row.total_bookings || 0, row.total_revenue || 0, row.avg_booking_value || 0];
            } else if (<?php echo $report_type; ?> === 'customers') {
                rowData = [row.full_name, row.email, row.total_bookings, row.total_spent, row.avg_booking];
            }
            csv += rowData.join(',') + '\n';
        });
        
        // Download CSV
        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = '<?php echo $report_type; ?>_report.csv';
        a.click();
    }
    </script>
</div>

<?php include '../includes/footer.php'; ?>