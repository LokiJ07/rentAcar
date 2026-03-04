<?php
require_once 'config/database.php';

// Get available cars for homepage
$stmt = $pdo->query("SELECT * FROM cars WHERE status = 'available' LIMIT 6");
$featured_cars = $stmt->fetchAll();
?>
<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<div class="bg-blue-600 text-white py-16 rounded-lg mb-12">
    <div class="text-center">
        <h1 class="text-4xl font-bold mb-4">Welcome to CarRental</h1>
        <p class="text-xl mb-8">Rent your dream car today at affordable prices</p>
        <a href="cars.php" class="bg-white text-blue-600 px-8 py-3 rounded-lg font-bold hover:bg-gray-100 transition duration-300">
            Browse Cars
        </a>
    </div>
</div>

<!-- Featured Cars -->
<h2 class="text-3xl font-bold mb-6">Featured Cars</h2>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php foreach($featured_cars as $car): ?>
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
             class="w-full h-48 object-cover">
        <div class="p-4">
            <h3 class="text-xl font-bold"><?php echo $car['brand'] . ' ' . $car['model']; ?></h3>
            <p class="text-gray-600"><?php echo $car['year']; ?> • <?php echo $car['transmission']; ?> • <?php echo $car['seats']; ?> seats</p>
            <div class="flex justify-between items-center mt-4">
                <span class="text-2xl font-bold text-blue-600">$<?php echo $car['price_per_day']; ?>/day</span>
                <a href="car_details.php?id=<?php echo $car['id']; ?>" 
                   class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition duration-300">
                    View Details
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>