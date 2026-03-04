<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotLoggedIn();

if (!isset($_GET['id'])) {
    header('Location: ../cars.php');
    exit();
}

$car_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get car details
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->execute([$car_id]);
$car = $stmt->fetch();

if (!$car) {
    header('Location: ../cars.php');
    exit();
}

// Get user details for pre-filling form
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get existing bookings for this car to check availability
$stmt = $pdo->prepare("
    SELECT start_date, end_date 
    FROM bookings 
    WHERE car_id = ? 
    AND status IN ('approved', 'pending')
    AND end_date >= CURDATE()
");
$stmt->execute([$car_id]);
$existing_bookings = $stmt->fetchAll();

// Create array of booked date ranges
$booked_ranges = [];
foreach ($existing_bookings as $booking) {
    $booked_ranges[] = [
        'start' => $booking['start_date'],
        'end' => $booking['end_date']
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $pickup_location = $_POST['pickup_location'];
    $dropoff_location = $_POST['dropoff_location'];
    $special_requests = $_POST['special_requests'];
    
    // Validation
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $today = new DateTime();
    $today->setTime(0, 0, 0);
    
    if ($start < $today) {
        $error = "Start date cannot be in the past";
    } elseif ($end <= $start) {
        $error = "End date must be after start date";
    } else {
        // Check if car is available for these dates
        $available = true;
        foreach ($booked_ranges as $range) {
            $range_start = new DateTime($range['start']);
            $range_end = new DateTime($range['end']);
            
            if (($start >= $range_start && $start <= $range_end) ||
                ($end >= $range_start && $end <= $range_end) ||
                ($start <= $range_start && $end >= $range_end)) {
                $available = false;
                break;
            }
        }
        
        if (!$available) {
            $error = "Car is not available for the selected dates. Please choose different dates.";
        } else {
            // Calculate total price
            $interval = $start->diff($end);
            $days = $interval->days;
            $total_price = $car['price_per_day'] * $days;
            
            // Insert booking
            $stmt = $pdo->prepare("
                INSERT INTO bookings (user_id, car_id, start_date, end_date, total_price, pickup_location, dropoff_location, special_requests, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            
            if ($stmt->execute([$user_id, $car_id, $start_date, $end_date, $total_price, $pickup_location, $dropoff_location, $special_requests])) {
                $booking_id = $pdo->lastInsertId();
                header('Location: booking_confirmation.php?id=' . $booking_id);
                exit();
            } else {
                $error = "Booking failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book <?php echo $car['brand'] . ' ' . $car['model']; ?> - CarRental</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white shadow-lg">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="../index.php" class="text-2xl font-bold">CarRental</a>
                <div class="space-x-6">
                    <a href="../index.php" class="hover:text-blue-200">Home</a>
                    <a href="../cars.php" class="hover:text-blue-200">Cars</a>
                    <a href="dashboard.php" class="hover:text-blue-200">Dashboard</a>
                    <a href="../logout.php" class="hover:text-blue-200">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <!-- Back Button -->
            <a href="javascript:history.back()" class="inline-flex items-center text-blue-600 hover:text-blue-800 mb-6">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>

            <!-- Booking Form -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="p-6 bg-blue-600 text-white">
                    <h1 class="text-2xl font-bold">Book Your Car</h1>
                    <p class="text-blue-100">Complete the form below to reserve your vehicle</p>
                </div>
                
                <div class="p-6">
                    <?php if($error): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Car Summary -->
                    <div class="flex items-center bg-gray-50 p-4 rounded-lg mb-6">
                        <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                             class="w-24 h-24 object-cover rounded-lg">
                        <div class="ml-4 flex-1">
                            <h2 class="text-xl font-bold"><?php echo $car['brand'] . ' ' . $car['model']; ?></h2>
                            <p class="text-gray-600"><?php echo $car['year']; ?> • <?php echo $car['transmission']; ?> • <?php echo $car['seats']; ?> seats</p>
                            <p class="text-2xl font-bold text-blue-600">$<?php echo number_format($car['price_per_day'], 2); ?><span class="text-sm text-gray-500 font-normal">/day</span></p>
                        </div>
                    </div>
                    
                    <form method="POST" action="" id="bookingForm">
                        <!-- Rental Dates -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-gray-700 font-bold mb-2" for="start_date">
                                    <i class="fas fa-calendar-alt mr-2 text-blue-600"></i>Pick-up Date *
                                </label>
                                <input type="date" id="start_date" name="start_date" required 
                                       min="<?php echo date('Y-m-d'); ?>"
                                       value="<?php echo isset($_POST['start_date']) ? $_POST['start_date'] : ''; ?>"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 font-bold mb-2" for="end_date">
                                    <i class="fas fa-calendar-alt mr-2 text-blue-600"></i>Return Date *
                                </label>
                                <input type="date" id="end_date" name="end_date" required 
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                       value="<?php echo isset($_POST['end_date']) ? $_POST['end_date'] : ''; ?>"
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <!-- Locations -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-gray-700 font-bold mb-2" for="pickup_location">
                                    <i class="fas fa-map-marker-alt mr-2 text-blue-600"></i>Pick-up Location *
                                </label>
                                <select id="pickup_location" name="pickup_location" required 
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select location</option>
                                    <option value="Airport" <?php echo (isset($_POST['pickup_location']) && $_POST['pickup_location'] == 'Airport') ? 'selected' : ''; ?>>Airport</option>
                                    <option value="Downtown" <?php echo (isset($_POST['pickup_location']) && $_POST['pickup_location'] == 'Downtown') ? 'selected' : ''; ?>>Downtown</option>
                                    <option value="City Center" <?php echo (isset($_POST['pickup_location']) && $_POST['pickup_location'] == 'City Center') ? 'selected' : ''; ?>>City Center</option>
                                    <option value="Train Station" <?php echo (isset($_POST['pickup_location']) && $_POST['pickup_location'] == 'Train Station') ? 'selected' : ''; ?>>Train Station</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 font-bold mb-2" for="dropoff_location">
                                    <i class="fas fa-map-marker-alt mr-2 text-blue-600"></i>Drop-off Location *
                                </label>
                                <select id="dropoff_location" name="dropoff_location" required 
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select location</option>
                                    <option value="Airport" <?php echo (isset($_POST['dropoff_location']) && $_POST['dropoff_location'] == 'Airport') ? 'selected' : ''; ?>>Airport</option>
                                    <option value="Downtown" <?php echo (isset($_POST['dropoff_location']) && $_POST['dropoff_location'] == 'Downtown') ? 'selected' : ''; ?>>Downtown</option>
                                    <option value="City Center" <?php echo (isset($_POST['dropoff_location']) && $_POST['dropoff_location'] == 'City Center') ? 'selected' : ''; ?>>City Center</option>
                                    <option value="Train Station" <?php echo (isset($_POST['dropoff_location']) && $_POST['dropoff_location'] == 'Train Station') ? 'selected' : ''; ?>>Train Station</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Special Requests -->
                        <div class="mb-6">
                            <label class="block text-gray-700 font-bold mb-2" for="special_requests">
                                <i class="fas fa-comment mr-2 text-blue-600"></i>Special Requests (Optional)
                            </label>
                            <textarea id="special_requests" name="special_requests" rows="3" 
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo isset($_POST['special_requests']) ? htmlspecialchars($_POST['special_requests']) : ''; ?></textarea>
                            <p class="text-sm text-gray-500 mt-1">e.g., child seat, additional driver, etc.</p>
                        </div>
                        
                        <!-- Price Summary -->
                        <div id="priceSummary" class="bg-blue-50 p-6 rounded-lg mb-6 hidden">
                            <h3 class="text-lg font-bold mb-4">Price Summary</h3>
                            <div class="flex justify-between mb-2">
                                <span>Daily Rate:</span>
                                <span>$<?php echo number_format($car['price_per_day'], 2); ?> x <span id="daysCount">0</span> days</span>
                            </div>
                            <div class="flex justify-between text-xl font-bold mt-4 pt-4 border-t border-blue-200">
                                <span>Total:</span>
                                <span class="text-blue-600" id="totalPrice">$0.00</span>
                            </div>
                        </div>
                        
                        <!-- Terms and Conditions -->
                        <div class="mb-6">
                            <label class="flex items-center">
                                <input type="checkbox" name="terms" required class="mr-2">
                                <span class="text-gray-700">I agree to the <a href="#" class="text-blue-600 hover:underline">terms and conditions</a> and <a href="#" class="text-blue-600 hover:underline">rental policy</a></span>
                            </label>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" 
                                class="w-full bg-blue-600 text-white font-bold py-4 px-6 rounded-lg hover:bg-blue-700 transition duration-300 text-lg">
                            <i class="fas fa-check-circle mr-2"></i> Confirm Booking
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const startDate = document.getElementById('start_date');
        const endDate = document.getElementById('end_date');
        const priceSummary = document.getElementById('priceSummary');
        const daysCount = document.getElementById('daysCount');
        const totalPrice = document.getElementById('totalPrice');
        const pricePerDay = <?php echo $car['price_per_day']; ?>;
        
        // Booked dates from server
        const bookedRanges = <?php echo json_encode($booked_ranges); ?>;
        
        function isDateBooked(date) {
            const checkDate = new Date(date);
            for (let range of bookedRanges) {
                const start = new Date(range.start);
                const end = new Date(range.end);
                if (checkDate >= start && checkDate <= end) {
                    return true;
                }
            }
            return false;
        }
        
        function calculateTotal() {
            if (startDate.value && endDate.value) {
                const start = new Date(startDate.value);
                const end = new Date(endDate.value);
                const diffTime = Math.abs(end - start);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                
                if (diffDays > 0) {
                    // Check if any date in range is booked
                    let hasConflict = false;
                    let currentDate = new Date(start);
                    while (currentDate <= end) {
                        const dateStr = currentDate.toISOString().split('T')[0];
                        if (isDateBooked(dateStr)) {
                            hasConflict = true;
                            break;
                        }
                        currentDate.setDate(currentDate.getDate() + 1);
                    }
                    
                    if (hasConflict) {
                        alert('Selected dates include booked periods. Please choose different dates.');
                        return;
                    }
                    
                    const total = diffDays * pricePerDay;
                    daysCount.textContent = diffDays;
                    totalPrice.textContent = '$' + total.toFixed(2);
                    priceSummary.classList.remove('hidden');
                } else {
                    priceSummary.classList.add('hidden');
                }
            }
        }
        
        startDate.addEventListener('change', calculateTotal);
        endDate.addEventListener('change', calculateTotal);
        
        // Set minimum end date based on start date
        startDate.addEventListener('change', function() {
            const start = new Date(this.value);
            start.setDate(start.getDate() + 1);
            const minEndDate = start.toISOString().split('T')[0];
            endDate.min = minEndDate;
            
            if (endDate.value && new Date(endDate.value) <= new Date(this.value)) {
                endDate.value = '';
                priceSummary.classList.add('hidden');
            }
        });
    });
    </script>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6 mt-12">
        <div class="container mx-auto px-4 text-center">
            <p>&copy; 2024 CarRental. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>