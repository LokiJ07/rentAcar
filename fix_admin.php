<?php
// fix_admin.php
require_once 'config/database.php';

echo "<h2>Fixing Admin Account</h2>";

// First, check current admin
$check = $pdo->query("SELECT * FROM users WHERE username = 'admin'");
$existing = $check->fetch();

if ($existing) {
    echo "<p>Found existing admin: " . $existing['username'] . " (ID: " . $existing['id'] . ")</p>";
    echo "<p>Current role: " . $existing['role'] . "</p>";
    echo "<p>Current password hash: " . $existing['password'] . "</p>";
    
    // Delete existing admin
    $pdo->exec("DELETE FROM users WHERE username = 'admin'");
    echo "<p>✓ Deleted existing admin</p>";
}

// Create new password hash for 'admin123'
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<p>New password hash for 'admin123': " . $hash . "</p>";

// Insert new admin
$stmt = $pdo->prepare("
    INSERT INTO users (username, email, password, full_name, role, created_at) 
    VALUES (?, ?, ?, ?, ?, NOW())
");

$result = $stmt->execute(['admin', 'admin@carrental.com', $hash, 'Administrator', 'admin']);

if ($result) {
    echo "<p style='color:green'>✓ Admin created successfully!</p>";
    echo "<p>Username: <strong>admin</strong></p>";
    echo "<p>Password: <strong>admin123</strong></p>";
} else {
    echo "<p style='color:red'>✗ Failed to create admin</p>";
}

// Verify the admin was created
$verify = $pdo->query("SELECT * FROM users WHERE username = 'admin'");
$new_admin = $verify->fetch();

if ($new_admin) {
    echo "<h3>Verification:</h3>";
    echo "<p>✓ Admin exists in database</p>";
    echo "<p>ID: " . $new_admin['id'] . "</p>";
    echo "<p>Username: " . $new_admin['username'] . "</p>";
    echo "<p>Email: " . $new_admin['email'] . "</p>";
    echo "<p>Role: " . $new_admin['role'] . "</p>";
    echo "<p>Full Name: " . $new_admin['full_name'] . "</p>";
    echo "<p>Created: " . $new_admin['created_at'] . "</p>";
    
    // Test password verification
    if (password_verify('admin123', $new_admin['password'])) {
        echo "<p style='color:green'>✓ Password 'admin123' works correctly!</p>";
    } else {
        echo "<p style='color:red'>✗ Password verification failed!</p>";
    }
}

// Show all users
echo "<h3>All Users in Database:</h3>";
$all_users = $pdo->query("SELECT id, username, email, role FROM users");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th></tr>";
while ($user = $all_users->fetch()) {
    echo "<tr>";
    echo "<td>" . $user['id'] . "</td>";
    echo "<td>" . $user['username'] . "</td>";
    echo "<td>" . $user['email'] . "</td>";
    echo "<td>" . $user['role'] . "</td>";
    echo "</tr>";
}
echo "</table>";
?>