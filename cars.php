<?php
require_once 'config/database.php';

// Get search parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Build query
$query = "SELECT * FROM cars WHERE status = 'available'";
$params = [];

if (!empty($search)) {
    $query .= " AND (brand LIKE ? OR model LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$cars = $stmt->fetchAll();
?>
<?php include 'includes/header.php'; ?>

<div class="mb-8">
    <h1 class="text-3xl font-bold mb-4">Available Cars</h1>
    
    <!-- Search Form -->
    <div class="bg-white p-4 rounded-lg shadow-md">
        <form method="GET" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Search</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Brand or model..." 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md">
            </div>
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Start Date</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md">
            </div>
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">End Date</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md">
            </div>
            <div class="flex items-end">
                <button type="submit" 
                        class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 w-full">
                    Search
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Cars Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php if(empty($cars)): ?>
        <div class="col-span-3 text-center py-12">
            <p class="text-gray-500 text-xl">No cars available at the moment.</p>
        </div>
    <?php else: ?>
        <?php foreach($cars as $car): ?>
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                 class="w-full h-48 object-cover">
            <div class="p-4">
                <h3 class="text-xl font-bold"><?php echo $car['brand'] . ' ' . $car['model']; ?></h3>
                <p class="text-gray-600"><?php echo $car['year']; ?> • <?php echo $car['transmission']; ?> • <?php echo $car['seats']; ?> seats</p>
                <p class="text-gray-600">Fuel: <?php echo $car['fuel_type']; ?></p>
                <p class="text-gray-600">License: <?php echo $car['license_plate']; ?></p>
                <div class="flex justify-between items-center mt-4">
                    <span class="text-2xl font-bold text-blue-600">$<?php echo $car['price_per_day']; ?>/day</span>
                    <?php if(isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'user'): ?>
                        <a href="user/book_car.php?id=<?php echo $car['id']; ?>" 
                           class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition duration-300">
                            Rent Now
                        </a>
                    <?php else: ?>
                        <a href="login.php" 
                           class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700 transition duration-300">
                            Login to Rent
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>