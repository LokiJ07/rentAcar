<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
redirectIfNotUser();

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_bookings,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_bookings
    FROM bookings 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    if (empty($full_name)) {
        $error = "Full name is required.";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
        if ($stmt->execute([$full_name, $phone, $address, $user_id])) {
            $_SESSION['user_fullname'] = $full_name;
            $message = "Profile updated successfully!";
            
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } else {
            $error = "Failed to update profile. Please try again.";
        }
    }
}
?>
<?php include '../includes/header.php'; ?>

<!-- Page Header -->
<div class="bg-blue-900 text-white py-8 mb-8">
    <div class="container mx-auto px-4">
        <h1 class="text-3xl font-bold mb-2">My Profile</h1>
        <p class="text-blue-200">Manage your personal information and account settings</p>
    </div>
</div>

<div class="container mx-auto px-4 py-4">
    <div class="max-w-3xl mx-auto">
        <!-- Breadcrumb -->
        <div class="flex items-center text-sm text-gray-600 mb-6">
            <a href="dashboard.php" class="hover:text-blue-900 transition">Dashboard</a>
            <i class="fas fa-chevron-right mx-2 text-xs"></i>
            <span class="text-blue-900 font-medium">Profile</span>
        </div>

        <!-- Profile Content -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <!-- Profile Header -->
            <div class="bg-gradient-to-r from-blue-800 to-blue-900 px-6 py-8 text-white">
                <div class="flex items-center">
                    <div class="bg-yellow-500 w-20 h-20 rounded-full flex items-center justify-center">
                        <i class="fas fa-user text-blue-900 text-4xl"></i>
                    </div>
                    <div class="ml-6">
                        <h2 class="text-2xl font-bold"><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></h2>
                        <p class="text-blue-200">Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="grid grid-cols-2 gap-4 p-6 bg-gray-50 border-b">
                <div class="bg-white rounded-lg p-4 text-center shadow-sm">
                    <p class="text-3xl font-bold text-blue-900"><?php echo $stats['total_bookings'] ?: 0; ?></p>
                    <p class="text-sm text-gray-600">Total Bookings</p>
                </div>
                <div class="bg-white rounded-lg p-4 text-center shadow-sm">
                    <p class="text-3xl font-bold text-green-600"><?php echo $stats['completed_bookings'] ?: 0; ?></p>
                    <p class="text-sm text-gray-600">Completed</p>
                </div>
            </div>
            
            <!-- Messages -->
            <?php if($message): ?>
                <div class="mx-6 mt-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg flex items-center">
                    <i class="fas fa-check-circle mr-2 text-green-600"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="mx-6 mt-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg flex items-center">
                    <i class="fas fa-exclamation-circle mr-2 text-red-600"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Profile Form -->
            <form method="POST" class="p-6">
                <h3 class="text-xl font-bold mb-6 text-gray-800">Personal Information</h3>
                
                <div class="space-y-6">
                    <!-- Username (Read-only) -->
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">
                            <i class="fas fa-user-circle text-blue-900 mr-2"></i>Username
                        </label>
                        <div class="relative">
                            <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled 
                                   class="w-full px-4 py-3 bg-gray-100 border border-gray-300 rounded-lg text-gray-600">
                            <span class="absolute right-3 top-3 text-gray-400 text-sm">(cannot be changed)</span>
                        </div>
                    </div>
                    
                    <!-- Email (Read-only) -->
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">
                            <i class="fas fa-envelope text-blue-900 mr-2"></i>Email Address
                        </label>
                        <div class="relative">
                            <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled 
                                   class="w-full px-4 py-3 bg-gray-100 border border-gray-300 rounded-lg text-gray-600">
                            <span class="absolute right-3 top-3 text-gray-400 text-sm">(cannot be changed)</span>
                        </div>
                    </div>
                    
                    <!-- Full Name -->
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">
                            <i class="fas fa-user text-blue-900 mr-2"></i>Full Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                               placeholder="Enter your full name">
                    </div>
                    
                    <!-- Phone Number -->
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">
                            <i class="fas fa-phone text-blue-900 mr-2"></i>Phone Number
                        </label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                               placeholder="Enter your phone number">
                    </div>
                    
                    <!-- Address -->
                    <div>
                        <label class="block text-gray-700 font-medium mb-2">
                            <i class="fas fa-map-marker-alt text-blue-900 mr-2"></i>Address
                        </label>
                        <textarea name="address" rows="3" 
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent"
                                  placeholder="Enter your address"><?php echo htmlspecialchars($user['address']); ?></textarea>
                    </div>
                    
                    <!-- Account Info (Read-only) -->
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <h4 class="font-medium text-blue-900 mb-3">Account Information</h4>
                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-600">Account Type</p>
                                <p class="font-medium text-gray-800"><?php echo ucfirst($user['role']); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600">Member Since</p>
                                <p class="font-medium text-gray-800"><?php echo date('F d, Y', strtotime($user['created_at'])); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="flex justify-end space-x-3 pt-4 border-t">
                        <a href="dashboard.php" 
                           class="bg-gray-500 text-white px-6 py-3 rounded-lg hover:bg-gray-600 transition font-medium">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </a>
                        <button type="submit" 
                                class="bg-yellow-500 text-blue-900 px-8 py-3 rounded-lg hover:bg-yellow-400 transition font-bold">
                            <i class="fas fa-save mr-2"></i>Update Profile
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Security Section -->
        <div class="bg-white rounded-lg shadow-md p-6 mt-6">
            <h3 class="text-xl font-bold mb-4 text-gray-800">
                <i class="fas fa-shield-alt text-blue-900 mr-2"></i>Security
            </h3>
            <div class="flex items-center justify-between">
                <div>
                    <p class="font-medium">Password</p>
                    <p class="text-sm text-gray-500">Last changed: Not available</p>
                </div>
                <button onclick="alert('Password change feature coming soon!')" 
                        class="bg-blue-900 text-white px-4 py-2 rounded-lg hover:bg-blue-800 transition">
                    <i class="fas fa-key mr-2"></i>Change Password
                </button>
            </div>
        </div>
        
        <!-- Danger Zone (Optional - for account deletion) -->
        <!-- <div class="bg-white rounded-lg shadow-md p-6 mt-6 border-l-4 border-red-500">
            <h3 class="text-xl font-bold mb-4 text-red-600">
                <i class="fas fa-exclamation-triangle mr-2"></i>Danger Zone
            </h3>
            <div class="flex items-center justify-between">
                <div>
                    <p class="font-medium">Delete Account</p>
                    <p class="text-sm text-gray-500">Once deleted, all your data will be permanently removed</p>
                </div>
                <button onclick="if(confirm('Are you sure you want to delete your account? This action cannot be undone.')) alert('Account deletion feature coming soon!')" 
                        class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">
                    Delete Account
                </button>
            </div>
        </div> -->
    </div>
</div>

<?php include '../includes/footer.php'; ?>