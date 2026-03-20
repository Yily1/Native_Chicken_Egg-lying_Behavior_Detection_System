<?php
session_start();
include '../../config/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){
    header("Location: ../auth/login.php");
    exit;
}

// Handle User Operations
if(isset($_POST['add_user'])){
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    $send_verification = isset($_POST['send_verification']) ? 1 : 0;
    
    // Check if username exists
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    if($check->rowCount() > 0) {
        header("Location: users.php?error=Username already exists");
        exit;
    }
    
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role, verified) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $password, $role, $send_verification ? 0 : 1]);
    
    // If send verification is checked, you can add email sending logic here
    if($send_verification) {
        // Send verification email code here
        // mail($username, "Verify your account", "Click here to verify...");
    }
    
    header("Location: users.php?success=added");
    exit;
}

if(isset($_POST['edit_user'])){
    $id = $_POST['id'];
    $username = $_POST['username'];
    $role = $_POST['role'];
    
    // Check if username exists for another user
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $check->execute([$username, $id]);
    if($check->rowCount() > 0) {
        header("Location: users.php?error=Username already exists");
        exit;
    }
    
    if(!empty($_POST['password'])){
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET username=?, role=?, password=? WHERE id=?");
        $stmt->execute([$username, $role, $password, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET username=?, role=? WHERE id=?");
        $stmt->execute([$username, $role, $id]);
    }
    
    header("Location: users.php?success=updated");
    exit;
}

if(isset($_POST['delete_user'])){
    $id = $_POST['id'];
    
    // Prevent deleting yourself
    if($id == $_SESSION['user_id']) {
        header("Location: users.php?error=cannot_delete_self");
        exit;
    }
    
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    header("Location: users.php?success=deleted");
    exit;
}

// Fetch users
$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

$success_message = '';
if(isset($_GET['success'])) {
    switch($_GET['success']) {
        case 'added': $success_message = 'User added successfully!'; break;
        case 'updated': $success_message = 'User updated successfully!'; break;
        case 'deleted': $success_message = 'User deleted successfully!'; break;
    }
}

$error_message = '';
if(isset($_GET['error'])) {
    $error_message = $_GET['error'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-white shadow h-screen p-5">
        <h2 class="text-2xl font-bold mb-6">Admin</h2>
        <ul class="space-y-2">
            <li><a href="admin_dashboard.php" class="block p-2 rounded hover:bg-gray-200">Statistics</a></li>
            <li><a href="chickens.php" class="block p-2 rounded hover:bg-gray-200">Chickens Management</a></li>
            <li><a href="users.php" class="block p-2 rounded bg-gray-200 font-semibold">User Management</a></li>
            <li><a href="../auth/logout.php" class="block p-2 rounded hover:bg-gray-200 text-red-500">Logout</a></li>
        </ul>
    </aside>
    
    <main class="flex-1 p-10 overflow-auto">
        <h1 class="text-3xl font-bold mb-6">User Management</h1>
        
        <?php if($success_message): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <?= $success_message ?>
        </div>
        <?php endif; ?>
        
        <?php if($error_message): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 flex items-center">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?= $error_message ?>
        </div>
        <?php endif; ?>
        
        <!-- Create New User Card - Modern Design -->
        <div class="bg-white rounded-lg shadow-md p-8 mb-8 max-w-2xl">
            <h2 class="text-2xl font-semibold mb-6 text-gray-800">Create New User</h2>
            
            <form method="POST" class="space-y-6">
                <!-- Email Address -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Email Address:
                    </label>
                    <input type="email" name="username" placeholder="user@example.com" 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                           required>
                </div>
                
                <!-- Password -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Password:
                    </label>
                    <input type="password" name="password" placeholder="Enter password" 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                           required>
                </div>
                
                <!-- Role -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Role:
                    </label>
                    <select name="role" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" required>
                        <option value="admin">Administrator</option>
                        <option value="manager" selected>Manager</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>
                
                <!-- Email Verification Checkbox -->
                <div class="flex items-start">
                    <div class="flex items-center h-5">
                        <input type="checkbox" name="send_verification" id="verification" checked
                               class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    </div>
                    <div class="ml-3">
                        <label for="verification" class="text-sm font-medium text-gray-700">
                            Send email verification <span class="text-gray-500 font-normal">(recommended)</span>
                        </label>
                        <p class="text-xs text-gray-500 mt-1">
                            If unchecked, user will be verified immediately without email confirmation.
                        </p>
                    </div>
                </div>
                
                <!-- Create Button -->
                <div class="pt-4">
                    <button type="submit" name="add_user" 
                            class="w-full md:w-auto px-8 py-3 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                        CREATE USER
                    </button>
                </div>
            </form>
        </div>
        
        
    </main>
</body>
</html>