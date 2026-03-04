<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotAdmin();

if (!isset($_GET['id'])) {
    header('Location: manage_cars.php');
    exit();
}

$car_id = $_GET['id'];
$error = '';
$success = '';

// Get car details
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->execute([$car_id]);
$car = $stmt->fetch();

if (!$car) {
    header('Location: manage_cars.php');
    exit();
}

// Get common brands for suggestions
$brands = ['Toyota', 'Honda', 'Mitsubishi', 'Nissan', 'Suzuki', 'Ford', 'Hyundai', 'Kia', 'Mazda', 'BMW', 'Mercedes', 'Audi', 'Isuzu', 'Foton'];

// Create upload directory if it doesn't exist
$upload_dir = '../uploads/cars/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $year = $_POST['year'];
    $license_plate = strtoupper(trim($_POST['license_plate']));
    $price_per_day = $_POST['price_per_day'];
    $transmission = $_POST['transmission'];
    $seats = $_POST['seats'];
    $fuel_type = $_POST['fuel_type'];
    $status = $_POST['status'];
    $description = trim($_POST['description'] ?? '');
    
    // Handle image upload
    $image_url = $car['image_url']; // Keep old image by default
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $file_name = $file['name'];
        $file_tmp = $file['tmp_name'];
        $file_size = $file['size'];
        
        // Get file extension
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        // Validate file type
        if (in_array($file_ext, $allowed_ext)) {
            // Validate file size (max 5MB)
            if ($file_size <= 5 * 1024 * 1024) {
                // Generate unique filename
                $new_file_name = uniqid('car_') . '.' . $file_ext;
                $upload_path = $upload_dir . $new_file_name;
                
                // Delete old image if it exists and is not a URL
                if (!empty($car['image_url']) && strpos($car['image_url'], 'uploads/') === 0) {
                    $old_image_path = '../' . $car['image_url'];
                    if (file_exists($old_image_path)) {
                        unlink($old_image_path);
                    }
                }
                
                // Upload new file
                if (move_uploaded_file($file_tmp, $upload_path)) {
                    $image_url = 'uploads/cars/' . $new_file_name;
                } else {
                    $error = "Failed to upload image.";
                }
            } else {
                $error = "Image size must be less than 5MB.";
            }
        } else {
            $error = "Only JPG, JPEG, PNG, GIF, and WEBP files are allowed.";
        }
    } elseif (isset($_POST['image_url']) && !empty($_POST['image_url']) && $_POST['image_url'] !== $car['image_url']) {
        // Use new URL if provided and different from old
        $image_url = trim($_POST['image_url']);
        
        // Delete old image if it was a local file
        if (!empty($car['image_url']) && strpos($car['image_url'], 'uploads/') === 0) {
            $old_image_path = '../' . $car['image_url'];
            if (file_exists($old_image_path)) {
                unlink($old_image_path);
            }
        }
    }
    
    // Check if license plate already exists (excluding current car)
    if ($license_plate !== $car['license_plate']) {
        $check = $pdo->prepare("SELECT id FROM cars WHERE license_plate = ? AND id != ?");
        $check->execute([$license_plate, $car_id]);
        if ($check->fetch()) {
            $error = "A car with this license plate already exists.";
        }
    }
    
    // Validation
    if (empty($brand) || empty($model) || empty($license_plate)) {
        $error = "Please fill in all required fields.";
    } elseif (empty($error)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE cars SET 
                    brand = ?, model = ?, year = ?, license_plate = ?, 
                    price_per_day = ?, transmission = ?, seats = ?, 
                    fuel_type = ?, image_url = ?, description = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $brand, $model, $year, $license_plate, 
                $price_per_day, $transmission, $seats, 
                $fuel_type, $image_url, $description, $status,
                $car_id
            ]);
            
            $success = "Car updated successfully!";
            
            // Refresh car data
            $stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
            $stmt->execute([$car_id]);
            $car = $stmt->fetch();
            
        } catch(PDOException $e) {
            $error = "Error updating car: " . $e->getMessage();
        }
    }
}

// Get booking stats for this car
$stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total_bookings,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_bookings,
        SUM(CASE WHEN status IN ('approved', 'completed') THEN total_price ELSE 0 END) as total_revenue
    FROM bookings 
    WHERE car_id = ?
");
$stats->execute([$car_id]);
$car_stats = $stats->fetch();
?>
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">Edit Car</h1>
        <p class="text-blue-200">Update vehicle information and specifications</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <div class="max-w-4xl mx-auto">
        <!-- Navigation -->
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-4">
                <a href="manage_cars.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition inline-flex items-center">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Manage Cars
                </a>
                <a href="car_history.php?id=<?php echo $car_id; ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition inline-flex items-center">
                    <i class="fas fa-history mr-2"></i> View History
                </a>
            </div>
        </div>

        <!-- Main Form Card -->
        <div class="bg-white rounded-lg shadow-xl overflow-hidden">
            <!-- Form Header -->
            <div class="bg-gradient-to-r from-blue-800 to-blue-900 px-6 py-4">
                <h2 class="text-xl font-bold text-white flex items-center">
                    <i class="fas fa-edit mr-2"></i>
                    Edit Car Information
                </h2>
            </div>
            
            <!-- Success/Error Messages -->
            <?php if($success): ?>
                <div class="mx-6 mt-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-2"></i>
                        <span><?php echo $success; ?></span>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="mx-6 mt-6 bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Car Stats Summary -->
            <div class="mx-6 mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-blue-50 rounded-lg p-3 text-center">
                    <p class="text-sm text-blue-600">Total Bookings</p>
                    <p class="text-2xl font-bold text-blue-900"><?php echo $car_stats['total_bookings'] ?: 0; ?></p>
                </div>
                <div class="bg-green-50 rounded-lg p-3 text-center">
                    <p class="text-sm text-green-600">Completed Rentals</p>
                    <p class="text-2xl font-bold text-green-700"><?php echo $car_stats['completed_bookings'] ?: 0; ?></p>
                </div>
                <div class="bg-purple-50 rounded-lg p-3 text-center">
                    <p class="text-sm text-purple-600">Total Revenue</p>
                    <p class="text-2xl font-bold text-purple-700">₱<?php echo number_format($car_stats['total_revenue'] ?: 0, 2); ?></p>
                </div>
            </div>
            
            <!-- Form -->
            <form method="POST" action="" class="p-6" id="editCarForm" enctype="multipart/form-data">
                <div class="space-y-6">
                    <!-- Basic Information -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-info-circle text-blue-900 mr-2"></i>
                            Basic Information
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Brand -->
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">
                                    Brand <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="fas fa-tag absolute left-3 top-3 text-gray-400"></i>
                                    <input type="text" name="brand" id="brand" 
                                           value="<?php echo htmlspecialchars($car['brand']); ?>"
                                           list="brands"
                                           required 
                                           class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                           placeholder="e.g., Toyota">
                                    <datalist id="brands">
                                        <?php foreach($brands as $b): ?>
                                            <option value="<?php echo $b; ?>">
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                            </div>
                            
                            <!-- Model -->
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">
                                    Model <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="fas fa-car absolute left-3 top-3 text-gray-400"></i>
                                    <input type="text" name="model" 
                                           value="<?php echo htmlspecialchars($car['model']); ?>"
                                           required 
                                           class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                           placeholder="e.g., Camry">
                                </div>
                            </div>
                            
                            <!-- Year -->
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">
                                    Year <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="fas fa-calendar absolute left-3 top-3 text-gray-400"></i>
                                    <select name="year" required 
                                            class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent appearance-none">
                                        <option value="">Select Year</option>
                                        <?php for($y = date('Y') + 1; $y >= 2000; $y--): ?>
                                            <option value="<?php echo $y; ?>" <?php echo $car['year'] == $y ? 'selected' : ''; ?>>
                                                <?php echo $y; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                    <i class="fas fa-chevron-down absolute right-3 top-3 text-gray-400"></i>
                                </div>
                            </div>
                            
                            <!-- License Plate -->
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">
                                    License Plate <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="fas fa-id-card absolute left-3 top-3 text-gray-400"></i>
                                    <input type="text" name="license_plate" 
                                           value="<?php echo strtoupper(htmlspecialchars($car['license_plate'])); ?>"
                                           required 
                                           class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent uppercase"
                                           placeholder="ABC-1234">
                                </div>
                                <p class="text-xs text-gray-500 mt-1">Format: ABC-1234 (auto-capitalized)</p>
                            </div>
                        </div>
                    </div>

                    <!-- Specifications -->
                    <div class="border-t pt-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-cogs text-blue-900 mr-2"></i>
                            Specifications
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                            <!-- Transmission -->
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">
                                    Transmission <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="fas fa-cog absolute left-3 top-3 text-gray-400"></i>
                                    <select name="transmission" required 
                                            class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent appearance-none">
                                        <option value="Manual" <?php echo $car['transmission'] == 'Manual' ? 'selected' : ''; ?>>Manual</option>
                                        <option value="Automatic" <?php echo $car['transmission'] == 'Automatic' ? 'selected' : ''; ?>>Automatic</option>
                                    </select>
                                    <i class="fas fa-chevron-down absolute right-3 top-3 text-gray-400"></i>
                                </div>
                            </div>
                            
                            <!-- Seats -->
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">
                                    Seats <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="fas fa-user absolute left-3 top-3 text-gray-400"></i>
                                    <select name="seats" required 
                                            class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent appearance-none">
                                        <?php for($s = 2; $s <= 9; $s++): ?>
                                            <option value="<?php echo $s; ?>" <?php echo $car['seats'] == $s ? 'selected' : ''; ?>>
                                                <?php echo $s; ?> seats
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                    <i class="fas fa-chevron-down absolute right-3 top-3 text-gray-400"></i>
                                </div>
                            </div>
                            
                            <!-- Fuel Type -->
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">
                                    Fuel Type <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="fas fa-gas-pump absolute left-3 top-3 text-gray-400"></i>
                                    <select name="fuel_type" required 
                                            class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent appearance-none">
                                        <option value="Petrol" <?php echo $car['fuel_type'] == 'Petrol' ? 'selected' : ''; ?>>Petrol</option>
                                        <option value="Diesel" <?php echo $car['fuel_type'] == 'Diesel' ? 'selected' : ''; ?>>Diesel</option>
                                        <option value="Electric" <?php echo $car['fuel_type'] == 'Electric' ? 'selected' : ''; ?>>Electric</option>
                                        <option value="Hybrid" <?php echo $car['fuel_type'] == 'Hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                                    </select>
                                    <i class="fas fa-chevron-down absolute right-3 top-3 text-gray-400"></i>
                                </div>
                            </div>
                            
                            <!-- Status -->
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">
                                    Status <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="fas fa-circle absolute left-3 top-3 text-gray-400"></i>
                                    <select name="status" required 
                                            class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent appearance-none">
                                        <option value="available" <?php echo $car['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                        <option value="rented" <?php echo $car['status'] == 'rented' ? 'selected' : ''; ?>>Rented</option>
                                        <option value="maintenance" <?php echo $car['status'] == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                    </select>
                                    <i class="fas fa-chevron-down absolute right-3 top-3 text-gray-400"></i>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">Note: Status is automatically managed by the booking system</p>
                            </div>
                        </div>
                    </div>

                    <!-- Pricing & Image -->
                    <div class="border-t pt-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Price per Day -->
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">
                                    <i class="fas fa-peso-sign text-blue-900 mr-2"></i>Price per Day (₱) <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3 top-3 text-gray-400 font-bold text-lg">₱</span>
                                    <input type="number" name="price_per_day" 
                                           value="<?php echo $car['price_per_day']; ?>"
                                           required min="0" step="0.01" 
                                           class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                           placeholder="1500.00">
                                </div>
                            </div>
                            
                            <!-- Current Image Preview -->
                            <div class="md:col-span-2">
                                <label class="block text-gray-700 font-medium mb-2">Current Image</label>
                                <div class="flex items-center space-x-4">
                                    <img src="<?php echo $car['image_url']; ?>" alt="Current car image" 
                                         class="w-32 h-32 object-cover rounded-lg border">
                                    <div class="text-sm text-gray-500">
                                        <p><i class="fas fa-info-circle mr-1"></i> Current image path: <?php echo basename($car['image_url']); ?></p>
                                        <p class="mt-1">Upload a new image below to replace it.</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Image Upload Section -->
                            <div class="md:col-span-2">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <!-- File Upload -->
                                    <div>
                                        <label class="block text-gray-700 font-medium mb-2">
                                            <i class="fas fa-upload text-blue-900 mr-2"></i>Upload New Image
                                        </label>
                                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center hover:border-yellow-400 transition" id="dropZone">
                                            <input type="file" name="image" id="imageFile" accept="image/*" class="hidden">
                                            <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-2"></i>
                                            <p class="text-sm text-gray-600 mb-1">Drag & drop or <span class="text-blue-900 font-medium cursor-pointer" onclick="document.getElementById('imageFile').click()">browse</span></p>
                                            <p class="text-xs text-gray-500">JPG, JPEG, PNG, GIF, WEBP (Max 5MB)</p>
                                            <div id="fileInfo" class="mt-2 text-sm text-green-600 hidden"></div>
                                        </div>
                                    </div>
                                    
                                    <!-- OR Divider -->
                                    <div class="flex items-center justify-center">
                                        <div class="border-t border-gray-300 flex-1"></div>
                                        <span class="px-3 text-gray-500 font-medium">OR</span>
                                        <div class="border-t border-gray-300 flex-1"></div>
                                    </div>
                                    
                                    <!-- Image URL -->
                                    <div>
                                        <label class="block text-gray-700 font-medium mb-2">
                                            <i class="fas fa-link text-blue-900 mr-2"></i>Image URL
                                        </label>
                                        <div class="relative">
                                            <i class="fas fa-image absolute left-3 top-3 text-gray-400"></i>
                                            <input type="url" name="image_url" id="image_url"
                                                   value="<?php echo htmlspecialchars($car['image_url']); ?>"
                                                   class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                                   placeholder="https://example.com/car-image.jpg">
                                        </div>
                                        <p class="text-xs text-gray-500 mt-1">Leave unchanged to keep current image</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- New Image Preview -->
                            <div class="md:col-span-2" id="imagePreviewContainer" style="display: none;">
                                <label class="block text-gray-700 font-medium mb-2">New Image Preview</label>
                                <div class="relative">
                                    <img id="imagePreview" src="" alt="Preview" class="w-full h-64 object-cover rounded-lg border">
                                    <button type="button" onclick="clearImage()" class="absolute top-2 right-2 bg-red-600 text-white rounded-full w-8 h-8 flex items-center justify-center hover:bg-red-700">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Description -->
                            <div class="md:col-span-2">
                                <label class="block text-gray-700 font-medium mb-2">
                                    Description
                                </label>
                                <textarea name="description" rows="4" 
                                          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                          placeholder="Enter car description, features, or special notes..."><?php echo htmlspecialchars($car['description'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="border-t pt-6 flex justify-end space-x-3">
                        <a href="manage_cars.php" 
                           class="bg-gray-500 text-white px-6 py-3 rounded-lg hover:bg-gray-600 transition font-medium inline-flex items-center">
                            <i class="fas fa-times mr-2"></i>
                            Cancel
                        </a>
                        <button type="submit" 
                                class="bg-yellow-500 text-blue-900 px-8 py-3 rounded-lg hover:bg-yellow-400 transition font-bold inline-flex items-center">
                            <i class="fas fa-save mr-2"></i>
                            Update Car
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Danger Zone (Delete Car) -->
        <?php if($car_stats['total_bookings'] == 0): ?>
        <div class="mt-6 bg-red-50 border border-red-200 rounded-lg p-6">
            <h4 class="font-bold text-red-800 mb-2 flex items-center">
                <i class="fas fa-exclamation-triangle mr-2"></i>
                Danger Zone
            </h4>
            <p class="text-sm text-red-700 mb-4">This car has no booking history and can be safely deleted.</p>
            <a href="manage_cars.php?delete=<?php echo $car_id; ?>" 
               onclick="return confirm('Are you absolutely sure you want to delete this car? This action cannot be undone.')"
               class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition inline-flex items-center">
                <i class="fas fa-trash mr-2"></i>
                Delete Car
            </a>
        </div>
        <?php else: ?>
        <div class="mt-6 bg-yellow-50 border border-yellow-200 rounded-lg p-6">
            <h4 class="font-bold text-yellow-800 mb-2 flex items-center">
                <i class="fas fa-info-circle mr-2"></i>
                Cannot Delete
            </h4>
            <p class="text-sm text-yellow-700">
                This car has <?php echo $car_stats['total_bookings']; ?> booking(s) in its history. 
                To maintain data integrity, cars with booking history cannot be deleted. 
                You can mark it as "Maintenance" instead if it's temporarily unavailable.
            </p>
        </div>
        <?php endif; ?>

        <!-- Help Card -->
        <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-6">
            <h4 class="font-bold text-blue-900 mb-2 flex items-center">
                <i class="fas fa-lightbulb text-yellow-500 mr-2"></i>
                Editing Tips
            </h4>
            <ul class="text-sm text-blue-800 space-y-1">
                <li>• Changes will be reflected immediately in the system</li>
                <li>• License plate changes will affect future bookings</li>
                <li>• Existing bookings will retain the original car details for record-keeping</li>
                <li>• You can upload a new image or keep the existing one</li>
                <li>• Status changes may affect availability in the booking system</li>
            </ul>
        </div>
    </div>
</div>

<script>
// File upload handling
document.getElementById('imageFile').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Validate file size (5MB)
        if (file.size > 5 * 1024 * 1024) {
            alert('File size must be less than 5MB');
            this.value = '';
            return;
        }
        
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            alert('Only JPG, JPEG, PNG, GIF, and WEBP files are allowed');
            this.value = '';
            return;
        }
        
        // Show file info
        const fileInfo = document.getElementById('fileInfo');
        fileInfo.innerHTML = `<i class="fas fa-check-circle mr-1"></i> Selected: ${file.name} (${(file.size / 1024).toFixed(2)} KB)`;
        fileInfo.classList.remove('hidden');
        
        // Preview image
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('imagePreview');
            const container = document.getElementById('imagePreviewContainer');
            preview.src = e.target.result;
            container.style.display = 'block';
            
            // Clear URL field
            document.getElementById('image_url').value = '';
        };
        reader.readAsDataURL(file);
    }
});

// Drag and drop functionality
const dropZone = document.getElementById('dropZone');

dropZone.addEventListener('dragover', function(e) {
    e.preventDefault();
    this.classList.add('border-yellow-400', 'bg-yellow-50');
});

dropZone.addEventListener('dragleave', function(e) {
    e.preventDefault();
    this.classList.remove('border-yellow-400', 'bg-yellow-50');
});

dropZone.addEventListener('drop', function(e) {
    e.preventDefault();
    this.classList.remove('border-yellow-400', 'bg-yellow-50');
    
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        document.getElementById('imageFile').files = files;
        // Trigger change event
        const event = new Event('change', { bubbles: true });
        document.getElementById('imageFile').dispatchEvent(event);
    }
});

// Image URL preview
document.getElementById('image_url').addEventListener('input', function(e) {
    const url = e.target.value;
    const preview = document.getElementById('imagePreview');
    const container = document.getElementById('imagePreviewContainer');
    
    if (url && url !== '<?php echo $car['image_url']; ?>' && (url.startsWith('http://') || url.startsWith('https://'))) {
        preview.src = url;
        container.style.display = 'block';
        
        // Clear file input
        document.getElementById('imageFile').value = '';
        document.getElementById('fileInfo').classList.add('hidden');
        
        // Handle image load error
        preview.onerror = function() {
            container.style.display = 'none';
            alert('Invalid image URL. Please check and try again.');
        };
    } else if (!url) {
        container.style.display = 'none';
    }
});

// Clear image
function clearImage() {
    document.getElementById('imagePreviewContainer').style.display = 'none';
    document.getElementById('imagePreview').src = '';
    document.getElementById('imageFile').value = '';
    document.getElementById('image_url').value = '<?php echo $car['image_url']; ?>';
    document.getElementById('fileInfo').classList.add('hidden');
}

// Form validation
document.getElementById('editCarForm').addEventListener('submit', function(e) {
    const price = document.querySelector('input[name="price_per_day"]').value;
    if (price <= 0) {
        e.preventDefault();
        alert('Price must be greater than 0');
    }
});

// Auto-capitalize license plate
document.querySelector('input[name="license_plate"]').addEventListener('input', function(e) {
    this.value = this.value.toUpperCase();
});

// Warn before leaving with unsaved changes
let formChanged = false;
document.querySelectorAll('#editCarForm input, #editCarForm select, #editCarForm textarea').forEach(element => {
    element.addEventListener('change', () => formChanged = true);
});

window.addEventListener('beforeunload', function(e) {
    if (formChanged) {
        e.preventDefault();
        e.returnValue = '';
    }
});
</script>

<?php include '../includes/footer.php'; ?>