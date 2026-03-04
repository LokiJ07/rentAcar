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

// Get car details
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->execute([$car_id]);
$car = $stmt->fetch();

if (!$car) {
    header('Location: ../cars.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    
    // Calculate number of days
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $interval = $start->diff($end);
    $days = $interval->days;
    
    if ($days <= 0) {
        $error = "End date must be after start date";
    } else {
        // Check if car is available for these dates
        $stmt = $pdo->prepare("
            SELECT * FROM bookings 
            WHERE car_id = ? 
            AND status IN ('approved', 'pending')
            AND (
                (start_date <= ? AND end_date >= ?) OR
                (start_date <= ? AND end_date >= ?) OR
                (start_date >= ? AND end_date <= ?)
            )
        ");
        $stmt->execute([$car_id, $start_date, $start_date, $end_date, $end_date, $start_date, $end_date]);
        $conflict = $stmt->fetch();
        
        if ($conflict) {
            $error = "Car is not available for the selected dates";
        } else {
            $total_price = $car['price_per_day'] * $days;
            
            $stmt = $pdo->prepare("
                INSERT INTO bookings (user_id, car_id, start_date, end_date, total_price) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $car_id, $start_date, $end_date, $total_price]);
            
            header('Location: my_bookings.php?success=1');
            exit();
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6">
            <h2 class="text-2xl font-bold mb-6">Book Car</h2>
            
            <!-- Car Summary -->
            <div class="flex items-center mb-6 p-4 bg-gray-50 rounded-lg">
                <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                     class="w-24 h-24 object-cover rounded">
                <div class="ml-4">
                    <h3 class="text-xl font-bold"><?php echo $car['brand'] . ' ' . $car['model']; ?></h3>
                    <p class="text-gray-600"><?php echo $car['year']; ?> • <?php echo $car['transmission']; ?> • <?php echo $car['seats']; ?> seats</p>
                    <p class="text-2xl font-bold text-blue-600">$<?php echo $car['price_per_day']; ?>/day</p>
                </div>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Start Date</label>
                    <input type="date" name="start_date" required 
                           min="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-bold mb-2">End Date</label>
                    <input type="date" name="end_date" required 
                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div id="pricePreview" class="mb-6 p-4 bg-blue-50 rounded-lg hidden">
                    <p class="text-lg">Total Price: <span class="font-bold text-blue-600" id="totalPrice">$0.00</span></p>
                </div>
                
                <button type="submit" 
                        class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-md hover:bg-blue-700 transition duration-300">
                    Confirm Booking
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const startDate = document.querySelector('input[name="start_date"]');
    const endDate = document.querySelector('input[name="end_date"]');
    const pricePreview = document.getElementById('pricePreview');
    const totalPriceSpan = document.getElementById('totalPrice');
    const pricePerDay = <?php echo $car['price_per_day']; ?>;
    
    function calculateTotal() {
        if (startDate.value && endDate.value) {
            const start = new Date(startDate.value);
            const end = new Date(endDate.value);
            const diffTime = Math.abs(end - start);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            
            if (diffDays > 0) {
                const total = diffDays * pricePerDay;
                totalPriceSpan.textContent = '$' + total.toFixed(2);
                pricePreview.classList.remove('hidden');
            } else {
                pricePreview.classList.add('hidden');
            }
        }
    }
    
    startDate.addEventListener('change', calculateTotal);
    endDate.addEventListener('change', calculateTotal);
});
</script>

<?php include '../includes/footer.php'; ?>