<?php
require_once 'config/database.php';

// Get search parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$transmission = isset($_GET['transmission']) ? $_GET['transmission'] : '';

// Base query - show all active cars regardless of status
$query = "SELECT * FROM cars WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (brand LIKE ? OR model LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($transmission)) {
    $query .= " AND transmission = ?";
    $params[] = $transmission;
}

$query .= " ORDER BY brand, model";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$all_cars = $stmt->fetchAll();

// Filter cars based on date availability if dates are provided
$available_cars = [];
$unavailable_cars = [];

if (!empty($start_date) && !empty($end_date)) {
    foreach ($all_cars as $car) {
        // Check if car is available for selected dates
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM bookings 
            WHERE car_id = ? 
            AND status IN ('approved', 'pending')
            AND (
                (start_date <= ? AND end_date >= ?) OR
                (start_date <= ? AND end_date >= ?) OR
                (start_date >= ? AND end_date <= ?)
            )
        ");
        $stmt->execute([
            $car['id'], 
            $start_date, $start_date, 
            $end_date, $end_date, 
            $start_date, $end_date
        ]);
        $conflict_count = $stmt->fetchColumn();
        
        if ($conflict_count == 0) {
            $available_cars[] = $car;
        } else {
            $unavailable_cars[] = $car;
        }
    }
} else {
    // If no dates selected, show all cars but mark availability
    foreach ($all_cars as $car) {
        // Check if car has any active bookings
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM bookings 
            WHERE car_id = ? 
            AND status IN ('approved', 'pending')
            AND end_date >= CURDATE()
        ");
        $stmt->execute([$car['id']]);
        $active_bookings = $stmt->fetchColumn();
        
        if ($active_bookings == 0) {
            $car['availability'] = 'available';
            $available_cars[] = $car;
        } else {
            $car['availability'] = 'partially_available';
            $available_cars[] = $car; // Still show but with note
        }
    }
}

// Merge arrays for display (available first, then unavailable)
$cars = array_merge($available_cars, $unavailable_cars);
?>
<?php include 'includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">Available Cars</h1>
        <p class="text-blue-200">Find your perfect vehicle for any date</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <!-- Search Form -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <form method="GET" action="" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-1">
                    <label class="block text-gray-700 font-medium mb-2">Search</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Brand or model..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Transmission</label>
                    <select name="transmission" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        <option value="">All</option>
                        <option value="Manual" <?php echo $transmission == 'Manual' ? 'selected' : ''; ?>>Manual</option>
                        <option value="Automatic" <?php echo $transmission == 'Automatic' ? 'selected' : ''; ?>>Automatic</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" 
                           min="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" 
                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                </div>
            </div>
            
            <div class="flex justify-end">
                <button type="submit" class="bg-yellow-500 text-blue-900 px-6 py-2 rounded-lg hover:bg-yellow-400 transition font-medium">
                    <i class="fas fa-search mr-2"></i>Search Available Cars
                </button>
            </div>
        </form>
    </div>

    <!-- Results Info -->
    <div class="flex justify-between items-center mb-4">
        <p class="text-gray-600">
            <?php if (!empty($start_date) && !empty($end_date)): ?>
                Showing cars available from <?php echo date('M d, Y', strtotime($start_date)); ?> to <?php echo date('M d, Y', strtotime($end_date)); ?>
                <span class="ml-2 bg-green-100 text-green-800 px-2 py-1 rounded-full text-sm">
                    <?php echo count($available_cars); ?> available
                </span>
                <?php if (count($unavailable_cars) > 0): ?>
                    <span class="ml-2 bg-red-100 text-red-800 px-2 py-1 rounded-full text-sm">
                        <?php echo count($unavailable_cars); ?> booked
                    </span>
                <?php endif; ?>
            <?php else: ?>
                Showing all cars. Select dates to check availability.
            <?php endif; ?>
        </p>
    </div>

    <!-- Cars Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php if(empty($cars)): ?>
            <div class="col-span-3 text-center py-12">
                <i class="fas fa-car text-6xl text-gray-400 mb-4"></i>
                <p class="text-gray-500 text-xl">No cars found matching your criteria.</p>
            </div>
        <?php else: ?>
            <?php foreach($cars as $car): 
                // Check availability for display
                $is_available_for_dates = true;
                $conflict_dates = [];
                
                if (!empty($start_date) && !empty($end_date)) {
                    $stmt = $pdo->prepare("
                        SELECT start_date, end_date FROM bookings 
                        WHERE car_id = ? 
                        AND status IN ('approved', 'pending')
                        AND (
                            (start_date <= ? AND end_date >= ?) OR
                            (start_date <= ? AND end_date >= ?) OR
                            (start_date >= ? AND end_date <= ?)
                        )
                    ");
                    $stmt->execute([
                        $car['id'], 
                        $start_date, $start_date, 
                        $end_date, $end_date, 
                        $start_date, $end_date
                    ]);
                    $conflicts = $stmt->fetchAll();
                    $is_available_for_dates = empty($conflicts);
                    
                    foreach ($conflicts as $conflict) {
                        $conflict_dates[] = date('M d', strtotime($conflict['start_date'])) . ' - ' . date('M d', strtotime($conflict['end_date']));
                    }
                }
            ?>
            <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition <?php echo !$is_available_for_dates ? 'opacity-75' : ''; ?>">
                <div class="relative">
                    <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                         class="w-full h-48 object-cover">
                    <?php if(!$is_available_for_dates && !empty($start_date)): ?>
                        <div class="absolute top-2 right-2 bg-red-600 text-white px-3 py-1 rounded-full text-sm font-semibold">
                            Booked for these dates
                        </div>
                    <?php elseif($car['status'] === 'rented' && empty($start_date)): ?>
                        <div class="absolute top-2 right-2 bg-yellow-500 text-blue-900 px-3 py-1 rounded-full text-sm font-semibold">
                            Currently Rented
                        </div>
                    <?php else: ?>
                        <div class="absolute top-2 right-2 bg-green-600 text-white px-3 py-1 rounded-full text-sm font-semibold">
                            Available
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="p-4">
                    <h3 class="text-xl font-bold text-blue-900"><?php echo $car['brand'] . ' ' . $car['model']; ?></h3>
                    
                    <div class="grid grid-cols-2 gap-2 mt-2">
                        <div class="flex items-center text-gray-600 text-sm">
                            <i class="fas fa-calendar text-blue-600 w-4 mr-1"></i>
                            <span><?php echo $car['year']; ?></span>
                        </div>
                        <div class="flex items-center text-gray-600 text-sm">
                            <i class="fas fa-cog text-blue-600 w-4 mr-1"></i>
                            <span><?php echo $car['transmission']; ?></span>
                        </div>
                        <div class="flex items-center text-gray-600 text-sm">
                            <i class="fas fa-user text-blue-600 w-4 mr-1"></i>
                            <span><?php echo $car['seats']; ?> seats</span>
                        </div>
                        <div class="flex items-center text-gray-600 text-sm">
                            <i class="fas fa-gas-pump text-blue-600 w-4 mr-1"></i>
                            <span><?php echo $car['fuel_type']; ?></span>
                        </div>
                    </div>
                    
                    <?php if(!empty($conflict_dates)): ?>
                        <div class="mt-2 bg-red-50 p-2 rounded-lg">
                            <p class="text-xs text-red-600">
                                <i class="fas fa-info-circle mr-1"></i>
                                Booked: <?php echo implode(', ', $conflict_dates); ?>
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="flex justify-between items-center mt-4 pt-4 border-t">
                        <div>
                            <span class="text-2xl font-bold text-blue-900">₱<?php echo number_format($car['price_per_day'], 2); ?></span>
                            <span class="text-sm text-gray-500">/day</span>
                        </div>
                        
                        <?php if(isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'user'): ?>
                            <?php if($is_available_for_dates || empty($start_date)): ?>
                                <a href="user/book_car.php?id=<?php echo $car['id']; ?><?php echo !empty($start_date) ? '&start_date='.$start_date.'&end_date='.$end_date : ''; ?>" 
                                   class="bg-yellow-500 text-blue-900 px-4 py-2 rounded-lg hover:bg-yellow-400 transition font-medium">
                                    Rent Now
                                </a>
                            <?php else: ?>
                                <button disabled class="bg-gray-400 text-white px-4 py-2 rounded-lg cursor-not-allowed">
                                    Not Available
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="login.php" class="bg-blue-900 text-white px-4 py-2 rounded-lg hover:bg-blue-800 transition">
                                Login to Rent
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Availability Note -->
    <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-4">
        <h4 class="font-bold text-blue-900 mb-2 flex items-center">
            <i class="fas fa-info-circle mr-2"></i>
            About Availability
        </h4>
        <p class="text-sm text-blue-800">
            • Cars marked as "Currently Rented" may still be available for future dates.<br>
            • Select your desired dates to see real-time availability.<br>
            • You can book a car even if it's currently rented, as long as it's free on your chosen dates.<br>
            • All bookings are subject to admin approval.
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>