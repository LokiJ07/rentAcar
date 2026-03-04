<?php
require_once 'config/database.php';

// Update cars to available if no active bookings
$stmt = $pdo->exec("
    UPDATE cars c
    SET c.status = 'available'
    WHERE NOT EXISTS (
        SELECT 1 FROM bookings b 
        WHERE b.car_id = c.id 
        AND b.status = 'approved'
        AND b.start_date <= CURDATE() 
        AND b.end_date >= CURDATE()
    )
");

// Update cars to rented if they have active bookings
$stmt = $pdo->exec("
    UPDATE cars c
    SET c.status = 'rented'
    WHERE EXISTS (
        SELECT 1 FROM bookings b 
        WHERE b.car_id = c.id 
        AND b.status = 'approved'
        AND b.start_date <= CURDATE() 
        AND b.end_date >= CURDATE()
    )
");

echo "Car statuses updated successfully!";
?><?php
require_once 'config/database.php';

// Update cars to available if no active bookings
$stmt = $pdo->exec("
    UPDATE cars c
    SET c.status = 'available'
    WHERE NOT EXISTS (
        SELECT 1 FROM bookings b 
        WHERE b.car_id = c.id 
        AND b.status = 'approved'
        AND b.start_date <= CURDATE() 
        AND b.end_date >= CURDATE()
    )
");

// Update cars to rented if they have active bookings
$stmt = $pdo->exec("
    UPDATE cars c
    SET c.status = 'rented'
    WHERE EXISTS (
        SELECT 1 FROM bookings b 
        WHERE b.car_id = c.id 
        AND b.status = 'approved'
        AND b.start_date <= CURDATE() 
        AND b.end_date >= CURDATE()
    )
");

echo "Car statuses updated successfully!";
?>