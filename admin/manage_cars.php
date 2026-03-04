<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotAdmin();

// Handle car deletion
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM cars WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: manage_cars.php?deleted=1');
    exit();
}

// Get all cars
$stmt = $pdo->query("SELECT * FROM cars ORDER BY brand, model");
$cars = $stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold">Manage Cars</h1>
    <div class="space-x-2">
        <a href="add_car.php" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
            <i class="fas fa-plus"></i> Add New Car
        </a>
        <a href="dashboard.php" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">Back to Dashboard</a>
    </div>
</div>

<?php if(isset($_GET['deleted'])): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        Car deleted successfully!
    </div>
<?php endif; ?>

<?php if(isset($_GET['added'])): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        Car added successfully!
    </div>
<?php endif; ?>

<?php if(isset($_GET['updated'])): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        Car updated successfully!
    </div>
<?php endif; ?>

<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Image</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Car Details</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Specifications</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Price/Day</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach($cars as $car): ?>
                <tr>
                    <td class="px-6 py-4">
                        <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                             class="w-20 h-20 object-cover rounded">
                    </td>
                    <td class="px-6 py-4">
                        <div class="font-bold"><?php echo $car['brand'] . ' ' . $car['model']; ?></div>
                        <div class="text-sm text-gray-500">Year: <?php echo $car['year']; ?></div>
                        <div class="text-sm text-gray-500">License: <?php echo $car['license_plate']; ?></div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm">Transmission: <?php echo $car['transmission']; ?></div>
                        <div class="text-sm">Seats: <?php echo $car['seats']; ?></div>
                        <div class="text-sm">Fuel: <?php echo $car['fuel_type']; ?></div>
                    </td>
                    <td class="px-6 py-4 font-bold">$<?php echo number_format($car['price_per_day'], 2); ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 text-xs rounded-full 
                            <?php echo $car['status'] === 'available' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                            <?php echo ucfirst($car['status']); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <a href="edit_car.php?id=<?php echo $car['id']; ?>" 
                           class="text-blue-600 hover:text-blue-900 mr-3">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="?delete=<?php echo $car['id']; ?>" 
                           onclick="return confirm('Are you sure you want to delete this car?')"
                           class="text-red-600 hover:text-red-900">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>