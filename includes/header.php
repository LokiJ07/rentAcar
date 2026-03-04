<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Rental System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <nav class="bg-blue-600 text-white shadow-lg">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="index.php" class="text-2xl font-bold">CarRental</a>
                <div class="space-x-4">
                    <a href="cars.php" class="hover:text-blue-200">Cars</a>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($_SESSION['user_role'] === 'admin'): ?>
                            <a href="admin/dashboard.php" class="hover:text-blue-200">Admin Panel</a>
                        <?php else: ?>
                            <a href="user/dashboard.php" class="hover:text-blue-200">Dashboard</a>
                        <?php endif; ?>
                        <a href="logout.php" class="hover:text-blue-200">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="hover:text-blue-200">Login</a>
                        <a href="register.php" class="hover:text-blue-200">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <main class="container mx-auto px-4 py-8">