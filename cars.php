<?php
require_once 'config/database.php';

// Get search parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$transmission = isset($_GET['transmission']) ? $_GET['transmission'] : '';

// Build query
$query = "SELECT * FROM cars WHERE status = 'available'";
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
$cars = $stmt->fetchAll();

// Get unique brands for filter (optional)
$brands = $pdo->query("SELECT DISTINCT brand FROM cars WHERE status = 'available' ORDER BY brand")->fetchAll(PDO::FETCH_COLUMN);
?>
<?php include 'includes/header.php'; ?>

<!-- Page Header with Hero Style -->
<div class="bg-blue-900 text-white py-12 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-4xl font-bold mb-2">Available Cars</h1>
        <p class="text-xl text-blue-200">Choose from our wide selection of quality vehicles</p>
    </div>
</div>

<div class="container mx-auto px-4 py-8">
    <!-- Search and Filter Section -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h2 class="text-xl font-bold mb-4 text-blue-900">Find Your Perfect Car</h2>
        <form method="GET" action="" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="lg:col-span-2">
                    <label class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-search text-blue-600 mr-1"></i>Search
                    </label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Brand or model..." 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                </div>
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-cog text-blue-600 mr-1"></i>Transmission
                    </label>
                    <select name="transmission" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        <option value="">All Types</option>
                        <option value="Manual" <?php echo $transmission == 'Manual' ? 'selected' : ''; ?>>Manual</option>
                        <option value="Automatic" <?php echo $transmission == 'Automatic' ? 'selected' : ''; ?>>Automatic</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-calendar-alt text-blue-600 mr-1"></i>Start Date
                    </label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" 
                           min="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                </div>
                
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-calendar-alt text-blue-600 mr-1"></i>End Date
                    </label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" 
                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                </div>
            </div>
            
            <div class="flex justify-end">
                <button type="submit" 
                        class="bg-yellow-500 text-blue-900 font-bold px-8 py-2 rounded-lg hover:bg-yellow-400 transition">
                    <i class="fas fa-search mr-2"></i>Search Cars
                </button>
            </div>
        </form>
    </div>

    <!-- Results Count -->
    <div class="flex justify-between items-center mb-6">
        <p class="text-gray-600">
            <span class="font-bold text-blue-900"><?php echo count($cars); ?></span> cars available
        </p>
        <div class="flex space-x-2">
            <button onclick="toggleView('grid')" class="p-2 bg-gray-200 rounded hover:bg-gray-300 transition" id="gridViewBtn">
                <i class="fas fa-th-large"></i>
            </button>
            <button onclick="toggleView('list')" class="p-2 bg-gray-200 rounded hover:bg-gray-300 transition" id="listViewBtn">
                <i class="fas fa-list"></i>
            </button>
        </div>
    </div>

    <!-- Cars Grid/List View -->
    <?php if(empty($cars)): ?>
        <div class="bg-white rounded-lg shadow-md p-12 text-center">
            <i class="fas fa-car text-6xl text-gray-400 mb-4"></i>
            <h3 class="text-xl font-bold text-gray-600 mb-2">No Cars Available</h3>
            <p class="text-gray-500 mb-6">Try adjusting your search filters or check back later.</p>
            <a href="cars.php" class="inline-block bg-blue-900 text-white px-6 py-3 rounded-lg hover:bg-blue-800 transition">
                Clear Filters
            </a>
        </div>
    <?php else: ?>
        <!-- Grid View -->
        <div id="gridView" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach($cars as $car): ?>
            <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition group">
                <div class="relative">
                    <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                         class="w-full h-48 object-cover group-hover:scale-105 transition duration-300">
                    <div class="absolute top-2 right-2 bg-blue-900 text-white px-2 py-1 rounded text-sm">
                        $<?php echo $car['price_per_day']; ?>/day
                    </div>
                </div>
                <div class="p-4">
                    <h3 class="text-xl font-bold text-blue-900 mb-2"><?php echo $car['brand'] . ' ' . $car['model']; ?></h3>
                    
                    <div class="grid grid-cols-2 gap-2 mb-4">
                        <div class="flex items-center text-gray-600 text-sm">
                            <i class="fas fa-calendar text-blue-600 mr-2"></i>
                            <span><?php echo $car['year']; ?></span>
                        </div>
                        <div class="flex items-center text-gray-600 text-sm">
                            <i class="fas fa-cog text-blue-600 mr-2"></i>
                            <span><?php echo $car['transmission']; ?></span>
                        </div>
                        <div class="flex items-center text-gray-600 text-sm">
                            <i class="fas fa-user text-blue-600 mr-2"></i>
                            <span><?php echo $car['seats']; ?> seats</span>
                        </div>
                        <div class="flex items-center text-gray-600 text-sm">
                            <i class="fas fa-gas-pump text-blue-600 mr-2"></i>
                            <span><?php echo $car['fuel_type']; ?></span>
                        </div>
                    </div>
                    
                    <div class="flex justify-between items-center pt-4 border-t">
                        <span class="text-sm text-gray-500">
                            <i class="fas fa-id-card text-blue-600 mr-1"></i>
                            <?php echo $car['license_plate']; ?>
                        </span>
                        
                        <?php if(isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'user'): ?>
                            <a href="user/book_car.php?id=<?php echo $car['id']; ?>" 
                               class="bg-yellow-500 text-blue-900 px-4 py-2 rounded-lg hover:bg-yellow-400 transition font-semibold">
                                Rent Now
                            </a>
                        <?php else: ?>
                            <a href="login.php" 
                               class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                                Login to Rent
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- List View (Hidden by default) -->
        <div id="listView" class="hidden space-y-4">
            <?php foreach($cars as $car): ?>
            <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition">
                <div class="flex flex-col md:flex-row">
                    <div class="md:w-64 h-48 md:h-auto">
                        <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                             class="w-full h-full object-cover">
                    </div>
                    <div class="flex-1 p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="text-2xl font-bold text-blue-900"><?php echo $car['brand'] . ' ' . $car['model']; ?></h3>
                                <p class="text-gray-600"><?php echo $car['year']; ?> • <?php echo $car['license_plate']; ?></p>
                            </div>
                            <div class="text-right">
                                <span class="text-3xl font-bold text-blue-900">$<?php echo $car['price_per_day']; ?></span>
                                <span class="text-gray-500">/day</span>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                            <div class="flex items-center text-gray-600">
                                <i class="fas fa-cog text-blue-600 w-6"></i>
                                <span><?php echo $car['transmission']; ?></span>
                            </div>
                            <div class="flex items-center text-gray-600">
                                <i class="fas fa-user text-blue-600 w-6"></i>
                                <span><?php echo $car['seats']; ?> seats</span>
                            </div>
                            <div class="flex items-center text-gray-600">
                                <i class="fas fa-gas-pump text-blue-600 w-6"></i>
                                <span><?php echo $car['fuel_type']; ?></span>
                            </div>
                        </div>
                        
                        <div class="flex justify-end">
                            <?php if(isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'user'): ?>
                                <a href="user/book_car.php?id=<?php echo $car['id']; ?>" 
                                   class="bg-yellow-500 text-blue-900 px-6 py-2 rounded-lg hover:bg-yellow-400 transition font-semibold">
                                    <i class="fas fa-calendar-check mr-2"></i>Rent Now
                                </a>
                            <?php else: ?>
                                <a href="login.php" 
                                   class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700 transition">
                                    <i class="fas fa-sign-in-alt mr-2"></i>Login to Rent
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Quick Contact Banner -->
<div class="bg-blue-900 text-white py-8 mt-12">
    <div class="container mx-auto px-4 text-center">
        <h2 class="text-2xl font-bold mb-4">Need Help Choosing?</h2>
        <p class="text-lg mb-4">Contact us for personalized recommendations!</p>
        <div class="flex justify-center space-x-6">
            <div class="flex items-center">
                <i class="fas fa-phone-alt text-yellow-400 mr-2"></i>
                <span>09557159468</span>
            </div>
            <div class="flex items-center">
                <i class="fas fa-envelope text-yellow-400 mr-2"></i>
                <span>AJCARRENTAL25@GMAIL.COM</span>
            </div>
        </div>
    </div>
</div>

<script>
function toggleView(view) {
    const gridView = document.getElementById('gridView');
    const listView = document.getElementById('listView');
    const gridBtn = document.getElementById('gridViewBtn');
    const listBtn = document.getElementById('listViewBtn');
    
    if (view === 'grid') {
        gridView.classList.remove('hidden');
        listView.classList.add('hidden');
        gridBtn.classList.add('bg-blue-900', 'text-white');
        gridBtn.classList.remove('bg-gray-200', 'hover:bg-gray-300');
        listBtn.classList.remove('bg-blue-900', 'text-white');
        listBtn.classList.add('bg-gray-200', 'hover:bg-gray-300');
    } else {
        gridView.classList.add('hidden');
        listView.classList.remove('hidden');
        listBtn.classList.add('bg-blue-900', 'text-white');
        listBtn.classList.remove('bg-gray-200', 'hover:bg-gray-300');
        gridBtn.classList.remove('bg-blue-900', 'text-white');
        gridBtn.classList.add('bg-gray-200', 'hover:bg-gray-300');
    }
}
</script>

<?php include 'includes/footer.php'; ?>