<?php
require_once 'config/database.php';

if (!isset($_GET['id'])) {
    header('Location: cars.php');
    exit();
}

$car_id = $_GET['id'];

// Get car details
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->execute([$car_id]);
$car = $stmt->fetch();

if (!$car) {
    header('Location: cars.php');
    exit();
}

// Get car availability for the next 30 days
$stmt = $pdo->prepare("
    SELECT start_date, end_date, status 
    FROM bookings 
    WHERE car_id = ? 
    AND status IN ('approved', 'pending')
    AND end_date >= CURDATE()
    ORDER BY start_date
");
$stmt->execute([$car_id]);
$bookings = $stmt->fetchAll();

// Create array of booked dates
$booked_dates = [];
foreach ($bookings as $booking) {
    $start = new DateTime($booking['start_date']);
    $end = new DateTime($booking['end_date']);
    $interval = new DateInterval('P1D');
    $period = new DatePeriod($start, $interval, $end->modify('+1 day'));
    
    foreach ($period as $date) {
        $booked_dates[] = $date->format('Y-m-d');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $car['brand'] . ' ' . $car['model']; ?> - Car Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <!-- Navigation -->
    <nav class="bg-blue-600 text-white shadow-lg">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="index.php" class="text-2xl font-bold">CarRental</a>
                <div class="space-x-6">
                    <a href="index.php" class="hover:text-blue-200">Home</a>
                    <a href="cars.php" class="hover:text-blue-200">Cars</a>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="user/dashboard.php" class="hover:text-blue-200">Dashboard</a>
                        <a href="logout.php" class="hover:text-blue-200">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="hover:text-blue-200">Login</a>
                        <a href="register.php" class="hover:text-blue-200">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8">
        <!-- Back Button -->
        <a href="cars.php" class="inline-flex items-center text-blue-600 hover:text-blue-800 mb-6">
            <i class="fas fa-arrow-left mr-2"></i> Back to Cars
        </a>

        <!-- Car Details -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-2">
                <!-- Car Image -->
                <div class="h-96 lg:h-auto">
                    <img src="<?php echo $car['image_url']; ?>" alt="<?php echo $car['brand'] . ' ' . $car['model']; ?>" 
                         class="w-full h-full object-cover">
                </div>
                
                <!-- Car Info -->
                <div class="p-8">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h1 class="text-3xl font-bold mb-2"><?php echo $car['brand'] . ' ' . $car['model']; ?></h1>
                            <p class="text-gray-600"><?php echo $car['year']; ?> Model</p>
                        </div>
                        <span class="bg-green-100 text-green-800 text-sm font-semibold px-3 py-1 rounded-full">
                            <?php echo ucfirst($car['status']); ?>
                        </span>
                    </div>
                    
                    <!-- Specifications Grid -->
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <i class="fas fa-cog text-blue-600 text-xl mb-2"></i>
                            <p class="text-sm text-gray-600">Transmission</p>
                            <p class="font-bold"><?php echo $car['transmission']; ?></p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <i class="fas fa-user text-blue-600 text-xl mb-2"></i>
                            <p class="text-sm text-gray-600">Seats</p>
                            <p class="font-bold"><?php echo $car['seats']; ?> Persons</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <i class="fas fa-gas-pump text-blue-600 text-xl mb-2"></i>
                            <p class="text-sm text-gray-600">Fuel Type</p>
                            <p class="font-bold"><?php echo $car['fuel_type']; ?></p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <i class="fas fa-id-card text-blue-600 text-xl mb-2"></i>
                            <p class="text-sm text-gray-600">License Plate</p>
                            <p class="font-bold"><?php echo $car['license_plate']; ?></p>
                        </div>
                    </div>
                    
                    <!-- Price -->
                    <div class="mb-6">
                        <p class="text-gray-600 mb-2">Price per day</p>
                        <p class="text-4xl font-bold text-blue-600">$<?php echo number_format($car['price_per_day'], 2); ?></p>
                    </div>
                    
                    <!-- Booking Button -->
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="user/book_car.php?id=<?php echo $car['id']; ?>" 
                           class="block w-full bg-blue-600 text-white text-center font-bold py-4 px-6 rounded-lg hover:bg-blue-700 transition duration-300 text-lg">
                            <i class="fas fa-calendar-check mr-2"></i> Book This Car
                        </a>
                    <?php else: ?>
                        <a href="login.php" 
                           class="block w-full bg-gray-600 text-white text-center font-bold py-4 px-6 rounded-lg hover:bg-gray-700 transition duration-300 text-lg">
                            <i class="fas fa-sign-in-alt mr-2"></i> Login to Book
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Availability Calendar -->
        <div class="bg-white rounded-lg shadow-md p-8 mt-8">
            <h2 class="text-2xl font-bold mb-6">Availability Calendar</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Next 30 days availability -->
                <div>
                    <h3 class="font-bold mb-4">Next 30 Days</h3>
                    <div class="space-y-2">
                        <?php
                        $today = new DateTime();
                        $thirty_days = new DateInterval('P30D');
                        $end_date = (new DateTime())->add($thirty_days);
                        
                        for ($date = clone $today; $date <= $end_date; $date->modify('+1 day')) {
                            $date_str = $date->format('Y-m-d');
                            $is_booked = in_array($date_str, $booked_dates);
                            ?>
                            <div class="flex items-center justify-between p-2 <?php echo $is_booked ? 'bg-red-50' : 'bg-green-50'; ?> rounded">
                                <span><?php echo $date->format('M d, Y'); ?></span>
                                <span class="text-sm font-semibold <?php echo $is_booked ? 'text-red-600' : 'text-green-600'; ?>">
                                    <?php echo $is_booked ? 'Booked' : 'Available'; ?>
                                </span>
                            </div>
                            <?php
                        }
                        ?>
                    </div>
                </div>
                
                <!-- Legend -->
                <div>
                    <h3 class="font-bold mb-4">Status Guide</h3>
                    <div class="space-y-4">
                        <div class="flex items-center">
                            <div class="w-6 h-6 bg-green-50 border border-green-200 rounded mr-3"></div>
                            <div>
                                <p class="font-medium">Available</p>
                                <p class="text-sm text-gray-600">Car is available for booking on this date</p>
                            </div>
                        </div>
                        <div class="flex items-center">
                            <div class="w-6 h-6 bg-red-50 border border-red-200 rounded mr-3"></div>
                            <div>
                                <p class="font-medium">Booked</p>
                                <p class="text-sm text-gray-600">Car is already booked for this date</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Features List -->
                    <div class="mt-8">
                        <h3 class="font-bold mb-4">Features</h3>
                        <ul class="space-y-2">
                            <li class="flex items-center text-gray-700">
                                <i class="fas fa-check-circle text-green-500 mr-3"></i>
                                Free cancellation within 24 hours
                            </li>
                            <li class="flex items-center text-gray-700">
                                <i class="fas fa-check-circle text-green-500 mr-3"></i>
                                Unlimited mileage
                            </li>
                            <li class="flex items-center text-gray-700">
                                <i class="fas fa-check-circle text-green-500 mr-3"></i>
                                Insurance included
                            </li>
                            <li class="flex items-center text-gray-700">
                                <i class="fas fa-check-circle text-green-500 mr-3"></i>
                                24/7 roadside assistance
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6 mt-12">
        <div class="container mx-auto px-4 text-center">
            <p>&copy; 2024 CarRental. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>