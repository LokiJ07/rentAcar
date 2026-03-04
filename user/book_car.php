<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotLoggedIn();

$car_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$error = '';

// Get car details
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->execute([$car_id]);
$car = $stmt->fetch();

if (!$car) {
    header('Location: ../cars.php');
    exit();
}

// Pre-fill dates from URL if provided
$preset_start = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$preset_end = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Get all bookings for this car to check availability
$stmt = $pdo->prepare("
    SELECT id, start_date, end_date, status 
    FROM bookings 
    WHERE car_id = ? 
    AND status IN ('approved', 'pending')
    ORDER BY start_date
");
$stmt->execute([$car_id]);
$existing_bookings = $stmt->fetchAll();

// Create array of booked periods
$booked_periods = [];
foreach ($existing_bookings as $booking) {
    $booked_periods[] = [
        'start' => $booking['start_date'],
        'end' => $booking['end_date'],
        'status' => $booking['status']
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    // Validate dates
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $today = new DateTime();
    $today->setTime(0, 0, 0);
    
    if ($start < $today) {
        $error = "Start date cannot be in the past";
    } elseif ($end <= $start) {
        $error = "End date must be after start date";
    } else {
        // Check if dates are available
        $available = true;
        $conflict_message = '';
        
        foreach ($booked_periods as $period) {
            $period_start = new DateTime($period['start']);
            $period_end = new DateTime($period['end']);
            
            // Check for overlap - FIXED: Proper date range overlap check
            if ($start <= $period_end && $end >= $period_start) {
                $available = false;
                $conflict_message = "Car is booked from " . 
                    $period_start->format('M d, Y') . " to " . 
                    $period_end->format('M d, Y');
                break;
            }
        }
        
        if (!$available) {
            $error = "Selected dates are not available. $conflict_message";
        } else {
            // Calculate total price
            $interval = $start->diff($end);
            $days = $interval->days;
            $total_price = $car['price_per_day'] * $days;
            
            // Create booking
            $stmt = $pdo->prepare("
                INSERT INTO bookings (user_id, car_id, start_date, end_date, total_price, status) 
                VALUES (?, ?, ?, ?, ?, 'pending')
            ");
            
            if ($stmt->execute([$user_id, $car_id, $start_date, $end_date, $total_price])) {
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
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">Book Your Car</h1>
        <p class="text-blue-200">Select your rental dates</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <div class="max-w-4xl mx-auto">
        <!-- Back Button -->
        <a href="javascript:history.back()" class="inline-flex items-center text-blue-600 hover:text-blue-800 mb-4">
            <i class="fas fa-arrow-left mr-2"></i> Back to Cars
        </a>
        
        <!-- Car Summary -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex items-center">
                <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                     class="w-24 h-24 object-cover rounded-lg">
                <div class="ml-6">
                    <h2 class="text-2xl font-bold text-blue-900"><?php echo $car['brand'] . ' ' . $car['model']; ?></h2>
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span class="text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded"><?php echo $car['year']; ?></span>
                        <span class="text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded"><?php echo $car['transmission']; ?></span>
                        <span class="text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded"><?php echo $car['seats']; ?> seats</span>
                        <span class="text-sm bg-blue-100 text-blue-800 px-2 py-1 rounded"><?php echo $car['fuel_type']; ?></span>
                    </div>
                    <p class="text-2xl font-bold text-blue-900 mt-2">₱<?php echo number_format($car['price_per_day'], 2); ?><span class="text-sm text-gray-500 font-normal">/day</span></p>
                </div>
            </div>
            
            <!-- Current Status -->
            <div class="mt-4 p-3 bg-<?php echo $car['status'] === 'available' ? 'green' : 'yellow'; ?>-50 rounded-lg">
                <p class="text-sm text-<?php echo $car['status'] === 'available' ? 'green' : 'yellow'; ?>-800">
                    <i class="fas fa-info-circle mr-2"></i>
                    This car is currently <strong><?php echo $car['status']; ?></strong>. 
                    You can still book it for future available dates.
                </p>
            </div>
        </div>

        <!-- Booking Form -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <?php if($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="bookingForm">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">
                            <i class="fas fa-calendar-alt text-blue-900 mr-2"></i>Pick-up Date
                        </label>
                        <input type="date" name="start_date" id="start_date" required 
                               value="<?php echo $preset_start; ?>"
                               min="<?php echo date('Y-m-d'); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">
                            <i class="fas fa-calendar-alt text-blue-900 mr-2"></i>Return Date
                        </label>
                        <input type="date" name="end_date" id="end_date" required 
                               value="<?php echo $preset_end; ?>"
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400">
                    </div>
                </div>
                
                <!-- Availability Calendar -->
                <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-bold mb-3 flex items-center">
                        <i class="fas fa-calendar-check text-blue-900 mr-2"></i>
                        Availability Calendar
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-600 mb-2">Booked Dates:</p>
                            <div class="space-y-2 max-h-40 overflow-y-auto">
                                <?php if(empty($booked_periods)): ?>
                                    <p class="text-sm text-green-600">✓ No bookings yet - fully available!</p>
                                <?php else: ?>
                                    <?php foreach($booked_periods as $period): 
                                        $start = new DateTime($period['start']);
                                        $end = new DateTime($period['end']);
                                    ?>
                                        <div class="text-sm bg-red-50 p-2 rounded border border-red-100">
                                            <span class="font-medium"><?php echo $start->format('M d, Y'); ?> - <?php echo $end->format('M d, Y'); ?></span>
                                            <span class="ml-2 text-xs px-2 py-1 rounded-full 
                                                <?php echo $period['status'] === 'approved' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                                <?php echo ucfirst($period['status']); ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600 mb-2">Legend:</p>
                            <div class="space-y-2">
                                <div class="flex items-center text-sm">
                                    <span class="w-4 h-4 bg-green-100 border border-green-300 rounded mr-2"></span>
                                    Available
                                </div>
                                <div class="flex items-center text-sm">
                                    <span class="w-4 h-4 bg-red-100 border border-red-300 rounded mr-2"></span>
                                    Booked (Approved)
                                </div>
                                <div class="flex items-center text-sm">
                                    <span class="w-4 h-4 bg-yellow-100 border border-yellow-300 rounded mr-2"></span>
                                    Pending Approval
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Price Summary -->
                <div id="priceSummary" class="bg-blue-50 p-4 rounded-lg mb-6 hidden">
                    <h3 class="font-bold mb-2 flex items-center">
                        <i class="fas fa-peso-sign text-blue-900 mr-2"></i>
                        Price Summary
                    </h3>
                    <div class="flex justify-between mb-2">
                        <span>Daily Rate:</span>
                        <span>₱<?php echo number_format($car['price_per_day'], 2); ?> × <span id="daysCount">0</span> days</span>
                    </div>
                    <div class="flex justify-between font-bold text-lg pt-2 border-t border-blue-200">
                        <span>Total Amount:</span>
                        <span class="text-blue-900" id="totalPrice">₱0.00</span>
                    </div>
                </div>
                
                <!-- Terms and Conditions -->
                <div class="mb-6">
                    <label class="flex items-center">
                        <input type="checkbox" name="terms" required class="mr-2">
                        <span class="text-sm text-gray-600">I agree to the <a href="#" class="text-blue-900 hover:underline">terms and conditions</a> and <a href="#" class="text-blue-900 hover:underline">cancellation policy</a></span>
                    </label>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="w-full bg-yellow-500 text-blue-900 font-bold py-3 px-6 rounded-lg hover:bg-yellow-400 transition">
                    <i class="fas fa-check-circle mr-2"></i>
                    Confirm Booking
                </button>
            </form>
        </div>
        
        <!-- Important Notes -->
        <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
            <h4 class="font-bold text-blue-900 mb-2 flex items-center">
                <i class="fas fa-info-circle mr-2"></i>
                Important Information
            </h4>
            <ul class="text-sm text-blue-800 space-y-1">
                <li>• Your booking will be pending admin approval</li>
                <li>• You'll receive a confirmation once approved</li>
                <li>• Free cancellation up to 24 hours before pick-up</li>
                <li>• Please bring valid ID and driver's license upon pick-up</li>
            </ul>
        </div>
    </div>
</div>

<script>
const bookedPeriods = <?php echo json_encode($booked_periods); ?>;
const pricePerDay = <?php echo $car['price_per_day']; ?>;

// Helper function to compare dates without time
function parseDate(dateStr) {
    const parts = dateStr.split('-');
    return new Date(parts[0], parts[1] - 1, parts[2]);
}

function checkDateAvailability(dateStr) {
    const checkDate = parseDate(dateStr);
    
    for (let period of bookedPeriods) {
        const start = parseDate(period.start);
        const end = parseDate(period.end);
        
        // Check if date is within booked range (inclusive)
        if (checkDate >= start && checkDate <= end) {
            return false;
        }
    }
    return true;
}

function calculateTotal() {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    if (startDate && endDate) {
        const start = parseDate(startDate);
        const end = parseDate(endDate);
        
        // Calculate days difference correctly
        const diffTime = end.getTime() - start.getTime();
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        
        if (diffDays > 0) {
            // Check if all dates in range are available
            let available = true;
            let currentDate = new Date(start);
            
            while (currentDate <= end) {
                const year = currentDate.getFullYear();
                const month = String(currentDate.getMonth() + 1).padStart(2, '0');
                const day = String(currentDate.getDate()).padStart(2, '0');
                const dateStr = `${year}-${month}-${day}`;
                
                if (!checkDateAvailability(dateStr)) {
                    available = false;
                    break;
                }
                
                // Move to next day
                currentDate.setDate(currentDate.getDate() + 1);
            }
            
            if (available) {
                const total = diffDays * pricePerDay;
                document.getElementById('daysCount').textContent = diffDays;
                document.getElementById('totalPrice').textContent = '₱' + total.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                document.getElementById('priceSummary').classList.remove('hidden');
            } else {
                document.getElementById('priceSummary').classList.add('hidden');
                alert('Selected dates include booked periods. Please choose different dates.');
                document.getElementById('end_date').value = '';
            }
        } else {
            document.getElementById('priceSummary').classList.add('hidden');
        }
    }
}

document.getElementById('start_date').addEventListener('change', calculateTotal);
document.getElementById('end_date').addEventListener('change', calculateTotal);

// Set min end date based on start date
document.getElementById('start_date').addEventListener('change', function() {
    const start = parseDate(this.value);
    start.setDate(start.getDate() + 1);
    
    const year = start.getFullYear();
    const month = String(start.getMonth() + 1).padStart(2, '0');
    const day = String(start.getDate()).padStart(2, '0');
    const minEndDate = `${year}-${month}-${day}`;
    
    document.getElementById('end_date').min = minEndDate;
    
    // Clear end date if it's before new min
    if (document.getElementById('end_date').value) {
        const currentEnd = parseDate(document.getElementById('end_date').value);
        if (currentEnd < start) {
            document.getElementById('end_date').value = '';
            document.getElementById('priceSummary').classList.add('hidden');
        }
    }
});

// Validate on form submit
document.getElementById('bookingForm').addEventListener('submit', function(e) {
    const terms = document.querySelector('input[name="terms"]');
    if (!terms.checked) {
        e.preventDefault();
        alert('Please agree to the terms and conditions');
    }
});
</script>

<?php include '../includes/footer.php'; ?>