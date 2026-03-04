<?php
require_once 'config/database.php';

header('Content-Type: application/json');

if (!isset($_GET['car_id']) || !isset($_GET['start_date']) || !isset($_GET['end_date'])) {
    echo json_encode(['error' => 'Missing parameters']);
    exit();
}

$car_id = $_GET['car_id'];
$start_date = $_GET['start_date'];
$end_date = $_GET['end_date'];

// Validate dates
$start = new DateTime($start_date);
$end = new DateTime($end_date);
$today = new DateTime();

if ($start < $today || $end <= $start) {
    echo json_encode(['error' => 'Invalid dates']);
    exit();
}

// Check availability
$stmt = $pdo->prepare("
    SELECT COUNT(*) as conflict_count 
    FROM bookings 
    WHERE car_id = ? 
    AND status IN ('approved', 'pending')
    AND (
        (start_date <= ? AND end_date >= ?) OR
        (start_date <= ? AND end_date >= ?) OR
        (start_date >= ? AND end_date <= ?)
    )
");

$stmt->execute([
    $car_id, 
    $start_date, $start_date, 
    $end_date, $end_date, 
    $start_date, $end_date
]);

$result = $stmt->fetch();

if ($result['conflict_count'] > 0) {
    echo json_encode([
        'available' => false,
        'message' => 'Car is not available for selected dates'
    ]);
} else {
    // Calculate price
    $car_stmt = $pdo->prepare("SELECT price_per_day FROM cars WHERE id = ?");
    $car_stmt->execute([$car_id]);
    $car = $car_stmt->fetch();
    
    $interval = $start->diff($end);
    $days = $interval->days;
    $total_price = $car['price_per_day'] * $days;
    
    echo json_encode([
        'available' => true,
        'days' => $days,
        'total_price' => $total_price,
        'formatted_price' => '₱' . number_format($total_price, 2)
    ]);
}
?>