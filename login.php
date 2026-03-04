<?php
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_fullname'] = $user['full_name'];
        
        if ($user['role'] === 'admin') {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: index.php');
        }
        exit();
    } else {
        $error = "Invalid username or password";
    }
}
?>
<?php include 'includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-12 mb-8">
    <div class="container mx-auto px-4 text-center">
        <h1 class="text-4xl font-bold mb-2">Welcome Back!</h1>
        <p class="text-xl text-blue-200">Login to access your account</p>
    </div>
</div>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-md mx-auto">
        <!-- Login Card -->
        <div class="bg-white rounded-lg shadow-xl overflow-hidden">
            <!-- Card Header -->
            <div class="bg-gradient-to-r from-blue-800 to-blue-900 px-6 py-4">
                <h2 class="text-2xl font-bold text-white flex items-center justify-center">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Login to AJ Car Rental
                </h2>
            </div>
            
            <!-- Card Body -->
            <div class="p-8">
                <!-- Success Message (from registration) -->
                <?php if(isset($_GET['registered'])): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg flex items-center">
                        <i class="fas fa-check-circle text-green-600 mr-2"></i>
                        <span>Registration successful! Please login.</span>
                    </div>
                <?php endif; ?>
                
                <!-- Error Message -->
                <?php if(isset($error)): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg flex items-center">
                        <i class="fas fa-exclamation-circle text-red-600 mr-2"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>
                
                <!-- Login Form -->
                <form method="POST" action="">
                    <!-- Username/Email Field -->
                    <div class="mb-6">
                        <label class="block text-gray-700 font-medium mb-2">
                            <i class="fas fa-user text-blue-900 mr-2"></i>
                            Username or Email
                        </label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-3 top-3 text-gray-400"></i>
                            <input type="text" name="username" required 
                                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                   class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                   placeholder="Enter your username or email">
                        </div>
                    </div>
                    
                    <!-- Password Field -->
                    <div class="mb-6">
                        <label class="block text-gray-700 font-medium mb-2">
                            <i class="fas fa-lock text-blue-900 mr-2"></i>
                            Password
                        </label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3 top-3 text-gray-400"></i>
                            <input type="password" name="password" required 
                                   class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                   placeholder="Enter your password">
                        </div>
                    </div>
                    
                    <!-- Remember Me & Forgot Password -->
                    <div class="flex items-center justify-between mb-6">
                        <label class="flex items-center">
                            <input type="checkbox" name="remember" class="mr-2">
                            <span class="text-sm text-gray-600">Remember me</span>
                        </label>
                        <a href="forgot_password.php" class="text-sm text-blue-900 hover:text-blue-700">
                            Forgot Password?
                        </a>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" 
                            class="w-full bg-yellow-500 text-blue-900 font-bold py-3 px-4 rounded-lg hover:bg-yellow-400 transition duration-300 text-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Login
                    </button>
                </form>
                
                <!-- Divider -->
                <div class="relative my-8">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-4 bg-white text-gray-500">New to AJ Car Rental?</span>
                    </div>
                </div>
                
                <!-- Register Link -->
                <div class="text-center">
                    <p class="text-gray-600 mb-3">Don't have an account yet?</p>
                    <a href="register.php" 
                       class="inline-block bg-blue-900 text-white px-6 py-3 rounded-lg hover:bg-blue-800 transition font-medium">
                        <i class="fas fa-user-plus mr-2"></i>
                        Create an Account
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Features/Benefits Section -->
        <div class="mt-8 grid grid-cols-3 gap-4 text-center">
            <div class="bg-white rounded-lg p-4 shadow-sm">
                <i class="fas fa-car text-blue-900 text-2xl mb-2"></i>
                <p class="text-sm font-medium">Wide Selection</p>
            </div>
            <div class="bg-white rounded-lg p-4 shadow-sm">
                <i class="fas fa-tag text-blue-900 text-2xl mb-2"></i>
                <p class="text-sm font-medium">Best Prices</p>
            </div>
            <div class="bg-white rounded-lg p-4 shadow-sm">
                <i class="fas fa-headset text-blue-900 text-2xl mb-2"></i>
                <p class="text-sm font-medium">24/7 Support</p>
            </div>
        </div>
        
        <!-- Contact Info -->
        <div class="mt-6 text-center text-sm text-gray-600">
            <p>Need help? Contact us at</p>
            <p class="font-bold text-blue-900">0955-715-9468</p>
            <p class="text-blue-900">AJCARRENTAL25@GMAIL.COM</p>
        </div>
    </div>
</div>

<!-- Optional: Add this if you want a demo admin login hint -->
<div class="fixed bottom-4 left-4 bg-yellow-100 border border-yellow-300 rounded-lg p-3 text-xs text-yellow-800 shadow-lg">
    <p class="font-bold">Demo Admin:</p>
    <p>Username: admin</p>
    <p>Password: admin123</p>
</div>

<?php include 'includes/footer.php'; ?>