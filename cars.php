<?php
require_once 'config/database.php';

// Get search parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$transmission = isset($_GET['transmission']) ? $_GET['transmission'] : '';
$check_availability = isset($_GET['check_availability']) ? true : false;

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
    // If no dates selected, show all cars but add availability info
    foreach ($all_cars as $car) {
        // Get next available date if car is currently rented
        if ($car['status'] === 'rented') {
            $stmt = $pdo->prepare("
                SELECT end_date FROM bookings 
                WHERE car_id = ? 
                AND status = 'approved'
                AND start_date <= CURDATE() 
                AND end_date >= CURDATE()
                ORDER BY end_date ASC
                LIMIT 1
            ");
            $stmt->execute([$car['id']]);
            $current_booking = $stmt->fetch();
            
            if ($current_booking) {
                $next_available = new DateTime($current_booking['end_date']);
                $next_available->modify('+1 day');
                $car['next_available'] = $next_available->format('M d, Y');
            } else {
                // Check for future bookings
                $stmt = $pdo->prepare("
                    SELECT MIN(start_date) as next_start FROM bookings 
                    WHERE car_id = ? 
                    AND status IN ('approved', 'pending')
                    AND start_date > CURDATE()
                ");
                $stmt->execute([$car['id']]);
                $future_booking = $stmt->fetch();
                
                if ($future_booking && $future_booking['next_start']) {
                    $car['next_available'] = 'After ' . date('M d, Y', strtotime($future_booking['next_start']));
                } else {
                    $car['next_available'] = 'Now';
                }
            }
        } else {
            $car['next_available'] = 'Now';
        }
        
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
        } else {
            $car['availability'] = 'partially_available';
        }
        
        $available_cars[] = $car;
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
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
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
                    <input type="date" name="start_date" id="start_date" value="<?php echo $start_date; ?>" 
                           min="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                </div>
                
                <div>
                    <label class="block text-gray-700 font-medium mb-2">End Date</label>
                    <input type="date" name="end_date" id="end_date" value="<?php echo $end_date; ?>" 
                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                </div>
                
                <div class="flex items-end">
                    <button type="submit" name="check_availability" value="1" 
                            class="w-full bg-yellow-500 text-blue-900 px-4 py-2 rounded-lg hover:bg-yellow-400 transition font-medium flex items-center justify-center">
                        <i class="fas fa-search mr-2"></i>Check Availability
                    </button>
                </div>
            </div>
            
            <!-- Quick Date Selectors -->
            <div class="flex flex-wrap gap-2 pt-2">
                <span class="text-sm text-gray-600 mr-2">Quick select:</span>
                <button type="button" onclick="setDates('weekend')" class="text-xs bg-gray-200 px-3 py-1 rounded-full hover:bg-gray-300">This Weekend</button>
                <button type="button" onclick="setDates('week')" class="text-xs bg-gray-200 px-3 py-1 rounded-full hover:bg-gray-300">Next Week</button>
                <button type="button" onclick="setDates('month')" class="text-xs bg-gray-200 px-3 py-1 rounded-full hover:bg-gray-300">Next Month</button>
                <button type="button" onclick="clearDates()" class="text-xs bg-red-100 text-red-600 px-3 py-1 rounded-full hover:bg-red-200">Clear Dates</button>
            </div>
        </form>
    </div>

    <!-- Results Info -->
    <div class="flex justify-between items-center mb-4">
        <p class="text-gray-600">
            <?php if (!empty($start_date) && !empty($end_date)): ?>
                <i class="fas fa-calendar-check text-green-600 mr-1"></i>
                Showing cars available from <span class="font-bold"><?php echo date('M d, Y', strtotime($start_date)); ?></span> to <span class="font-bold"><?php echo date('M d, Y', strtotime($end_date)); ?></span>
                <span class="ml-2 bg-green-100 text-green-800 px-2 py-1 rounded-full text-sm">
                    <?php echo count($available_cars); ?> available
                </span>
                <?php if (count($unavailable_cars) > 0): ?>
                    <span class="ml-2 bg-red-100 text-red-800 px-2 py-1 rounded-full text-sm">
                        <?php echo count($unavailable_cars); ?> booked
                    </span>
                <?php endif; ?>
            <?php else: ?>
                <i class="fas fa-info-circle text-blue-600 mr-1"></i>
                Select dates above and click <span class="font-bold text-yellow-600">"Check Availability"</span> to see real-time availability.
            <?php endif; ?>
        </p>
        
        <?php if (!empty($start_date) && !empty($end_date)): ?>
        <a href="cars.php" class="text-sm text-blue-600 hover:text-blue-800">
            <i class="fas fa-times mr-1"></i>Clear Search
        </a>
        <?php endif; ?>
    </div>

    <!-- Cars Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php if(empty($cars)): ?>
            <div class="col-span-3 text-center py-12">
                <i class="fas fa-car text-6xl text-gray-400 mb-4"></i>
                <p class="text-gray-500 text-xl">No cars found matching your criteria.</p>
                <a href="cars.php" class="mt-4 inline-block bg-blue-900 text-white px-6 py-3 rounded-lg hover:bg-blue-800">
                    View All Cars
                </a>
            </div>
        <?php else: ?>
            <?php foreach($cars as $car): 
                // Check availability for display
                $is_available_for_dates = true;
                $conflict_dates = [];
                $next_available_message = '';
                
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
                } else {
                    // Get next available date for display
                    if ($car['status'] === 'rented') {
                        $stmt = $pdo->prepare("
                            SELECT end_date FROM bookings 
                            WHERE car_id = ? 
                            AND status = 'approved'
                            AND start_date <= CURDATE() 
                            AND end_date >= CURDATE()
                            ORDER BY end_date ASC
                            LIMIT 1
                        ");
                        $stmt->execute([$car['id']]);
                        $current_booking = $stmt->fetch();
                        
                        if ($current_booking) {
                            $next_date = new DateTime($current_booking['end_date']);
                            $next_date->modify('+1 day');
                            $next_available_message = "Available from " . $next_date->format('M d, Y');
                        }
                    }
                }
            ?>
            <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition <?php echo !$is_available_for_dates ? 'opacity-75' : ''; ?>">
                <div class="relative">
                    <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                         class="w-full h-48 object-cover">
                    
                    <!-- Status Badge -->
                    <?php if(!$is_available_for_dates && !empty($start_date)): ?>
                        <div class="absolute top-2 right-2 bg-red-600 text-white px-3 py-1 rounded-full text-sm font-semibold">
                            Not Available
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
                    
                    <!-- Next Available Message -->
                    <?php if(!empty($next_available_message)): ?>
                        <div class="mt-2 bg-blue-50 p-2 rounded-lg">
                            <p class="text-xs text-blue-600">
                                <i class="fas fa-calendar-alt mr-1"></i>
                                <?php echo $next_available_message; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Availability Status for Selected Dates -->
                    <?php if(!empty($start_date) && !empty($end_date)): ?>
                        <div class="mt-2 <?php echo $is_available_for_dates ? 'bg-green-50' : 'bg-red-50'; ?> p-2 rounded-lg">
                            <?php if($is_available_for_dates): ?>
                                <p class="text-xs text-green-600">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    ✓ Available for selected dates
                                </p>
                            <?php else: ?>
                                <p class="text-xs text-red-600">
                                    <i class="fas fa-times-circle mr-1"></i>
                                    ✗ Not available for selected dates
                                </p>
                                <?php if(!empty($conflict_dates)): ?>
                                    <p class="text-xs text-red-600 mt-1">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        Booked: <?php echo implode(', ', $conflict_dates); ?>
                                    </p>
                                <?php endif; ?>
                            <?php endif; ?>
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
    
    <!-- Quick Date Selection JavaScript -->
    <script>
    function setDates(type) {
        const today = new Date();
        const startDate = document.getElementById('start_date');
        const endDate = document.getElementById('end_date');
        
        if (type === 'weekend') {
            // This weekend (Friday to Sunday)
            const friday = new Date(today);
            friday.setDate(today.getDate() + ((5 - today.getDay() + 7) % 7));
            const sunday = new Date(friday);
            sunday.setDate(friday.getDate() + 2);
            
            startDate.value = friday.toISOString().split('T')[0];
            endDate.value = sunday.toISOString().split('T')[0];
        } else if (type === 'week') {
            // Next week (7 days from now)
            const nextWeek = new Date(today);
            nextWeek.setDate(today.getDate() + 7);
            const nextWeekEnd = new Date(nextWeek);
            nextWeekEnd.setDate(nextWeek.getDate() + 3);
            
            startDate.value = nextWeek.toISOString().split('T')[0];
            endDate.value = nextWeekEnd.toISOString().split('T')[0];
        } else if (type === 'month') {
            // Next month
            const nextMonth = new Date(today);
            nextMonth.setMonth(today.getMonth() + 1);
            const nextMonthEnd = new Date(nextMonth);
            nextMonthEnd.setDate(nextMonth.getDate() + 3);
            
            startDate.value = nextMonth.toISOString().split('T')[0];
            endDate.value = nextMonthEnd.toISOString().split('T')[0];
        }
    }
    
    function clearDates() {
        document.getElementById('start_date').value = '';
        document.getElementById('end_date').value = '';
        window.location.href = 'cars.php';
    }
    </script>
    
    <!-- Availability Note -->
    <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-4">
        <h4 class="font-bold text-blue-900 mb-2 flex items-center">
            <i class="fas fa-info-circle mr-2"></i>
            About Availability
        </h4>
        <p class="text-sm text-blue-800">
            • Click <span class="font-bold text-yellow-600">"Check Availability"</span> after selecting your dates to see which cars are free.<br>
            • Cars marked as "Currently Rented" show when they'll be available again.<br>
            • You can book a car even if it's currently rented, as long as it's free on your chosen dates.<br>
            • Green badge = Available | Yellow badge = Currently Rented | Red badge = Not Available for selected dates.<br>
            • All bookings are subject to admin approval.
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>