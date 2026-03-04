<?php
require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address'] ?? '');
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
        $error = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if username or email already exists
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);
        
        if ($check->fetch()) {
            $error = "Username or email already exists.";
        } else {
            try {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, address) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$username, $email, $hashed_password, $full_name, $phone, $address]);
                
                header('Location: login.php?registered=1');
                exit();
            } catch(PDOException $e) {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-12 mb-8">
    <div class="container mx-auto px-4 text-center">
        <h1 class="text-4xl font-bold mb-2">Join AJ Car Rental</h1>
        <p class="text-xl text-blue-200">Create your account and start your journey</p>
    </div>
</div>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        <!-- Registration Card -->
        <div class="bg-white rounded-lg shadow-xl overflow-hidden">
            <!-- Card Header -->
            <div class="bg-gradient-to-r from-blue-800 to-blue-900 px-6 py-4">
                <h2 class="text-2xl font-bold text-white flex items-center justify-center">
                    <i class="fas fa-user-plus mr-2"></i>
                    Create New Account
                </h2>
            </div>
            
            <!-- Card Body -->
            <div class="p-8">
                <!-- Error Message -->
                <?php if($error): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg flex items-center">
                        <i class="fas fa-exclamation-circle text-red-600 mr-2"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>
                
                <!-- Registration Form -->
                <form method="POST" action="">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Username -->
                        <div class="md:col-span-2">
                            <label class="block text-gray-700 font-medium mb-2">
                                <i class="fas fa-user text-blue-900 mr-2"></i>
                                Username <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <i class="fas fa-user absolute left-3 top-3 text-gray-400"></i>
                                <input type="text" name="username" 
                                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                       required 
                                       class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                       placeholder="Choose a username">
                            </div>
                        </div>
                        
                        <!-- Full Name -->
                        <div class="md:col-span-2">
                            <label class="block text-gray-700 font-medium mb-2">
                                <i class="fas fa-id-card text-blue-900 mr-2"></i>
                                Full Name <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <i class="fas fa-user absolute left-3 top-3 text-gray-400"></i>
                                <input type="text" name="full_name" 
                                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>"
                                       required 
                                       class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                       placeholder="Enter your full name">
                            </div>
                        </div>
                        
                        <!-- Email -->
                        <div class="md:col-span-2">
                            <label class="block text-gray-700 font-medium mb-2">
                                <i class="fas fa-envelope text-blue-900 mr-2"></i>
                                Email Address <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <i class="fas fa-envelope absolute left-3 top-3 text-gray-400"></i>
                                <input type="email" name="email" 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                       required 
                                       class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                       placeholder="your@email.com">
                            </div>
                        </div>
                        
                        <!-- Phone -->
                        <div class="md:col-span-2">
                            <label class="block text-gray-700 font-medium mb-2">
                                <i class="fas fa-phone text-blue-900 mr-2"></i>
                                Phone Number <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <i class="fas fa-phone absolute left-3 top-3 text-gray-400"></i>
                                <input type="tel" name="phone" 
                                       value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                                       required 
                                       class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                       placeholder="0912 345 6789">
                            </div>
                        </div>
                        
                        <!-- Address (Optional) -->
                        <div class="md:col-span-2">
                            <label class="block text-gray-700 font-medium mb-2">
                                <i class="fas fa-map-marker-alt text-blue-900 mr-2"></i>
                                Address (Optional)
                            </label>
                            <div class="relative">
                                <i class="fas fa-map-marker-alt absolute left-3 top-3 text-gray-400"></i>
                                <textarea name="address" rows="2" 
                                          class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                          placeholder="Enter your address"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                            </div>
                        </div>
                        
                        <!-- Password -->
                        <div>
                            <label class="block text-gray-700 font-medium mb-2">
                                <i class="fas fa-lock text-blue-900 mr-2"></i>
                                Password <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <i class="fas fa-lock absolute left-3 top-3 text-gray-400"></i>
                                <input type="password" name="password" required 
                                       class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                       placeholder="Min. 6 characters">
                            </div>
                        </div>
                        
                        <!-- Confirm Password -->
                        <div>
                            <label class="block text-gray-700 font-medium mb-2">
                                <i class="fas fa-lock text-blue-900 mr-2"></i>
                                Confirm Password <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <i class="fas fa-lock absolute left-3 top-3 text-gray-400"></i>
                                <input type="password" name="confirm_password" required 
                                       class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                       placeholder="Re-enter password">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Terms and Conditions -->
                    <div class="mt-6">
                        <label class="flex items-center">
                            <input type="checkbox" name="terms" required class="mr-2">
                            <span class="text-sm text-gray-600">
                                I agree to the <a href="#" class="text-blue-900 hover:underline">Terms and Conditions</a> and 
                                <a href="#" class="text-blue-900 hover:underline">Privacy Policy</a>
                            </span>
                        </label>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" 
                            class="w-full bg-yellow-500 text-blue-900 font-bold py-3 px-4 rounded-lg hover:bg-yellow-400 transition duration-300 text-lg mt-6">
                        <i class="fas fa-user-plus mr-2"></i>
                        Create Account
                    </button>
                </form>
                
                <!-- Divider -->
                <div class="relative my-8">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-4 bg-white text-gray-500">Already have an account?</span>
                    </div>
                </div>
                
                <!-- Login Link -->
                <div class="text-center">
                    <a href="login.php" 
                       class="inline-block bg-blue-900 text-white px-6 py-3 rounded-lg hover:bg-blue-800 transition font-medium">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Sign In to Your Account
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Benefits Section -->
        <div class="mt-8 bg-blue-50 rounded-lg p-6 border border-blue-200">
            <h3 class="text-lg font-bold text-blue-900 mb-4 text-center">Why Join AJ Car Rental?</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="text-center">
                    <div class="bg-blue-900 text-white w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-car"></i>
                    </div>
                    <p class="font-medium">Wide Vehicle Selection</p>
                    <p class="text-sm text-gray-600">Choose from our diverse fleet</p>
                </div>
                <div class="text-center">
                    <div class="bg-blue-900 text-white w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-tag"></i>
                    </div>
                    <p class="font-medium">Best Price Guarantee</p>
                    <p class="text-sm text-gray-600">Competitive rates, no hidden fees</p>
                </div>
                <div class="text-center">
                    <div class="bg-blue-900 text-white w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-headset"></i>
                    </div>
                    <p class="font-medium">24/7 Customer Support</p>
                    <p class="text-sm text-gray-600">We're here to help anytime</p>
                </div>
            </div>
        </div>
        
        <!-- Contact Info -->
        <div class="mt-6 text-center text-sm text-gray-600">
            <p>Questions? Contact us at</p>
            <p class="font-bold text-blue-900">0955-715-9468</p>
            <p class="text-blue-900">AJCARRENTAL25@GMAIL.COM</p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>