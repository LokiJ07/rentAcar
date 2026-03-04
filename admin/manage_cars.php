<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotAdmin();

// Handle car deletion
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check if car has any bookings before deleting
    $check = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE car_id = ?");
    $check->execute([$id]);
    $booking_count = $check->fetchColumn();
    
    if ($booking_count > 0) {
        // Soft delete or prevent deletion
        header('Location: manage_cars.php?error=has_bookings');
        exit();
    } else {
        $stmt = $pdo->prepare("DELETE FROM cars WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: manage_cars.php?deleted=1');
        exit();
    }
}

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build query
$query = "SELECT * FROM cars";
$params = [];

if ($filter !== 'all') {
    $query .= " WHERE status = ?";
    $params[] = $filter;
}

$query .= " ORDER BY brand, model";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$cars = $stmt->fetchAll();

// Get statistics
$total_cars = count($cars);
$available_cars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'available'")->fetchColumn();
$rented_cars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'rented'")->fetchColumn();
$maintenance_cars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'maintenance'")->fetchColumn();
?>
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">Manage Cars</h1>
        <p class="text-blue-200">Add, edit, or remove vehicles from your fleet</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <!-- Header with Actions -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
        <div class="flex items-center space-x-4 mb-4 md:mb-0">
            <h2 class="text-2xl font-bold text-gray-800">Car Fleet</h2>
            <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-semibold">
                Total: <?php echo $total_cars; ?> cars
            </span>
        </div>
        <div class="flex space-x-2">
            <a href="add_car.php" class="bg-yellow-500 text-blue-900 px-4 py-2 rounded-lg hover:bg-yellow-400 transition font-semibold inline-flex items-center">
                <i class="fas fa-plus mr-2"></i> Add New Car
            </a>
            <a href="dashboard.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-md p-4 text-center border-t-4 border-blue-600">
            <p class="text-2xl font-bold text-blue-600"><?php echo $total_cars; ?></p>
            <p class="text-sm text-gray-600">Total Cars</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-4 text-center border-t-4 border-green-500">
            <p class="text-2xl font-bold text-green-600"><?php echo $available_cars; ?></p>
            <p class="text-sm text-gray-600">Available</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-4 text-center border-t-4 border-yellow-500">
            <p class="text-2xl font-bold text-yellow-600"><?php echo $rented_cars; ?></p>
            <p class="text-sm text-gray-600">Rented</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-4 text-center border-t-4 border-red-500">
            <p class="text-2xl font-bold text-red-600"><?php echo $maintenance_cars; ?></p>
            <p class="text-sm text-gray-600">Maintenance</p>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="bg-white rounded-lg shadow-md p-4 mb-6">
        <div class="flex flex-wrap gap-2">
            <a href="?filter=all" 
               class="px-4 py-2 rounded-lg transition font-medium <?php echo $filter === 'all' ? 'bg-blue-900 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                All (<?php echo $total_cars; ?>)
            </a>
            <a href="?filter=available" 
               class="px-4 py-2 rounded-lg transition font-medium <?php echo $filter === 'available' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Available (<?php echo $available_cars; ?>)
            </a>
            <a href="?filter=rented" 
               class="px-4 py-2 rounded-lg transition font-medium <?php echo $filter === 'rented' ? 'bg-yellow-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Rented (<?php echo $rented_cars; ?>)
            </a>
            <a href="?filter=maintenance" 
               class="px-4 py-2 rounded-lg transition font-medium <?php echo $filter === 'maintenance' ? 'bg-red-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                Maintenance (<?php echo $maintenance_cars; ?>)
            </a>
        </div>
    </div>

    <!-- Messages -->
    <?php if(isset($_GET['deleted'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-center">
            <i class="fas fa-check-circle mr-2 text-green-600"></i>
            Car deleted successfully!
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['added'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-center">
            <i class="fas fa-check-circle mr-2 text-green-600"></i>
            Car added successfully!
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['updated'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-center">
            <i class="fas fa-check-circle mr-2 text-green-600"></i>
            Car updated successfully!
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['error']) && $_GET['error'] == 'has_bookings'): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-center">
            <i class="fas fa-exclamation-circle mr-2 text-red-600"></i>
            Cannot delete car with existing bookings. Archive it instead.
        </div>
    <?php endif; ?>

    <!-- Cars Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Car</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Specifications</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price/Day</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if(empty($cars)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <i class="fas fa-car text-4xl text-gray-400 mb-3"></i>
                                <p class="text-gray-500">No cars found</p>
                                <a href="add_car.php" class="mt-3 inline-block text-blue-900 hover:text-blue-700">
                                    Add your first car <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($cars as $car): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                                         class="w-16 h-16 object-cover rounded-lg shadow-sm">
                                    <div class="ml-3">
                                        <div class="font-bold text-gray-800"><?php echo $car['brand'] . ' ' . $car['model']; ?></div>
                                        <div class="text-xs text-gray-500">ID: #<?php echo str_pad($car['id'], 4, '0', STR_PAD_LEFT); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="space-y-1">
                                    <div class="flex items-center text-sm">
                                        <i class="fas fa-calendar text-blue-600 w-4 mr-2"></i>
                                        <span>Year: <?php echo $car['year']; ?></span>
                                    </div>
                                    <div class="flex items-center text-sm">
                                        <i class="fas fa-id-card text-blue-600 w-4 mr-2"></i>
                                        <span>Plate: <?php echo $car['license_plate']; ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="space-y-1">
                                    <div class="flex items-center text-sm">
                                        <i class="fas fa-cog text-blue-600 w-4 mr-2"></i>
                                        <span><?php echo $car['transmission']; ?></span>
                                    </div>
                                    <div class="flex items-center text-sm">
                                        <i class="fas fa-user text-blue-600 w-4 mr-2"></i>
                                        <span><?php echo $car['seats']; ?> seats</span>
                                    </div>
                                    <div class="flex items-center text-sm">
                                        <i class="fas fa-gas-pump text-blue-600 w-4 mr-2"></i>
                                        <span><?php echo $car['fuel_type']; ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-center">
                                    <span class="text-2xl font-bold text-blue-900">$<?php echo number_format($car['price_per_day'], 2); ?></span>
                                    <span class="text-xs text-gray-500 block">per day</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 text-xs font-semibold rounded-full 
                                    <?php 
                                    switch($car['status']) {
                                        case 'available':
                                            echo 'bg-green-100 text-green-800';
                                            break;
                                        case 'rented':
                                            echo 'bg-yellow-100 text-yellow-800';
                                            break;
                                        case 'maintenance':
                                            echo 'bg-red-100 text-red-800';
                                            break;
                                        default:
                                            echo 'bg-gray-100 text-gray-800';
                                    }
                                    ?>">
                                    <i class="fas fa-circle mr-1 text-xs"></i>
                                    <?php echo ucfirst($car['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex space-x-2">
                                    <a href="edit_car.php?id=<?php echo $car['id']; ?>" 
                                       class="bg-blue-100 text-blue-700 px-3 py-1 rounded-lg hover:bg-blue-200 transition text-sm"
                                       title="Edit Car">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?delete=<?php echo $car['id']; ?>" 
                                       onclick="return confirm('Are you sure you want to delete this car? This action cannot be undone.')"
                                       class="bg-red-100 text-red-700 px-3 py-1 rounded-lg hover:bg-red-200 transition text-sm"
                                       title="Delete Car">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <a href="car_history.php?id=<?php echo $car['id']; ?>" 
                                       class="bg-gray-100 text-gray-700 px-3 py-1 rounded-lg hover:bg-gray-200 transition text-sm"
                                       title="View History">
                                        <i class="fas fa-history"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Export Options -->
    <div class="mt-6 flex justify-end space-x-2">
        <button onclick="exportTableToCSV()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition text-sm inline-flex items-center">
            <i class="fas fa-file-csv mr-2"></i> Export to CSV
        </button>
        <button onclick="window.print()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition text-sm inline-flex items-center">
            <i class="fas fa-print mr-2"></i> Print
        </button>
    </div>
</div>

<script>
function exportTableToCSV() {
    // Get table data
    const rows = document.querySelectorAll('table tbody tr');
    const csv = [];
    
    // Add headers
    csv.push(['Car', 'Year', 'License Plate', 'Transmission', 'Seats', 'Fuel', 'Price/Day', 'Status'].join(','));
    
    // Add data rows
    rows.forEach(row => {
        if (row.querySelector('td[colspan]')) return; // Skip empty state row
        
        const carCell = row.cells[0].querySelector('.font-bold')?.textContent || '';
        const year = row.cells[1].querySelector('.flex span')?.textContent.replace('Year: ', '') || '';
        const plate = row.cells[1].querySelectorAll('.flex span')[1]?.textContent.replace('Plate: ', '') || '';
        const trans = row.cells[2].querySelector('.flex span')?.textContent || '';
        const seats = row.cells[2].querySelectorAll('.flex span')[1]?.textContent || '';
        const fuel = row.cells[2].querySelectorAll('.flex span')[2]?.textContent || '';
        const price = row.cells[3].querySelector('.font-bold')?.textContent || '';
        const status = row.cells[4].querySelector('span')?.textContent.trim() || '';
        
        csv.push([`"${carCell}"`, year, `"${plate}"`, trans, seats, fuel, price, `"${status}"`].join(','));
    });
    
    // Download CSV
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'cars_export.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}

// Quick status filter on page load
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const filter = urlParams.get('filter');
    if (filter) {
        const filterButtons = document.querySelectorAll('.filter-tab');
        filterButtons.forEach(btn => {
            if (btn.dataset.filter === filter) {
                btn.classList.add('active');
            }
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>