<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_cancel'])) {
    $booking_id = $_POST['booking_id'];
    $user_id = $_SESSION['user_id'];
    
    // Verify booking belongs to user and is pending
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ? AND status = 'pending'");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch();
    
    if ($booking) {
        // Update booking status to cancelled/rejected
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?");
        $stmt->execute([$booking_id]);
        
        // Also make the car available again (if it was marked as rented)
        $stmt = $pdo->prepare("UPDATE cars SET status = 'available' WHERE id = ?");
        $stmt->execute([$booking['car_id']]);
    }
}

header('Location: my_bookings.php?cancelled=1');
exit();
?>