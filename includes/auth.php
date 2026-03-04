<?php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isUser() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'user';
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        // Get the correct path for redirection
        $current_dir = dirname($_SERVER['SCRIPT_NAME']);
        $root_path = str_repeat('../', substr_count($current_dir, '/') - 1);
        
        if ($current_dir == '/' || $current_dir == '\\') {
            $root_path = '';
        }
        
        header('Location: ' . $root_path . 'login.php');
        exit();
    }
}

function redirectIfNotAdmin() {
    if (!isAdmin()) {
        // Get the correct path for redirection
        $current_dir = dirname($_SERVER['SCRIPT_NAME']);
        $root_path = str_repeat('../', substr_count($current_dir, '/') - 1);
        
        if ($current_dir == '/' || $current_dir == '\\') {
            $root_path = '';
        }
        
        header('Location: ' . $root_path . 'index.php');
        exit();
    }
}

function redirectIfNotUser() {
    if (!isUser()) {
        // Get the correct path for redirection
        $current_dir = dirname($_SERVER['SCRIPT_NAME']);
        $root_path = str_repeat('../', substr_count($current_dir, '/') - 1);
        
        if ($current_dir == '/' || $current_dir == '\\') {
            $root_path = '';
        }
        
        header('Location: ' . $root_path . 'login.php');
        exit();
    }
}

function getCurrentUser($pdo) {
    if (isLoggedIn()) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
    return null;
}

function getUserFullName() {
    return isset($_SESSION['user_fullname']) ? $_SESSION['user_fullname'] : $_SESSION['username'];
}

function getRootPath() {
    $current_dir = dirname($_SERVER['SCRIPT_NAME']);
    $root_path = str_repeat('../', substr_count($current_dir, '/') - 1);
    
    if ($current_dir == '/' || $current_dir == '\\') {
        $root_path = '';
    }
    
    return $root_path;
}
?>