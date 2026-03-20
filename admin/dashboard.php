<?php
session_start();
include '../../config/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../auth/login.php");
    exit;
}

// Handle Add Chicken
if(isset($_POST['add'])){
    $tag = $_POST['tag_number'];
    $name = $_POST['name'];
    $age = $_POST['age'];
    $status = $_POST['status'];

    // handle file upload
    $picture = '';
    if(!empty($_FILES['picture']['name'])){
        $fileName = time() . '_' . basename($_FILES['picture']['name']);
        $target = '../../uploads/' . $fileName;
        if(move_uploaded_file($_FILES['picture']['tmp_name'], $target)){
            $picture = 'uploads/' . $fileName;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO chickens (tag_number, name, age, picture, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$tag, $name, $age, $picture, $status]);
    header("Location: admin_dashboard.php");
    exit;
}

// Handle Edit Chicken
if(isset($_POST['edit'])){
    $id = $_POST['id'];
    $tag = $_POST['tag_number'];
    $name = $_POST['name'];
    $age = $_POST['age'];
    $status = $_POST['status'];

    if(!empty($_FILES['picture']['name'])){
        $fileName = time() . '_' . basename($_FILES['picture']['name']);
        $target = '../../uploads/' . $fileName;
        if(move_uploaded_file($_FILES['picture']['tmp_name'], $target)){
            $picture = 'uploads/' . $fileName;
            $stmt = $pdo->prepare("UPDATE chickens SET tag_number=?, name=?, age=?, status=?, picture=? WHERE id=?");
            $stmt->execute([$tag, $name, $age, $status, $picture, $id]);
        }
    } else {
        $stmt = $pdo->prepare("UPDATE chickens SET tag_number=?, name=?, age=?, status=? WHERE id=?");
        $stmt->execute([$tag, $name, $age, $status, $id]);
    }
    header("Location: admin_dashboard.php");
    exit;
}

// Handle Delete Chicken
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    
    // First delete related behaviors
    $stmt = $pdo->prepare("DELETE FROM behaviors WHERE chicken_id=?");
    $stmt->execute([$id]);
    
    // Then delete chicken
    $stmt = $pdo->prepare("DELETE FROM chickens WHERE id=?");
    $stmt->execute([$id]);
    
    header("Location: admin_dashboard.php");
    exit;
}

// Handle Add User
if(isset($_POST['add_user'])){
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    $send_verification = isset($_POST['send_verification']) ? 1 : 0;
    
    // Check if username exists
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    if($check->rowCount() > 0) {
        header("Location: admin_dashboard.php?error=Username already exists");
        exit;
    }
    
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role, verified) VALUES (?, ?, ?, ?)");
    $stmt->execute([$username, $password, $role, $send_verification ? 0 : 1]);
    
    header("Location: admin_dashboard.php?success=User added successfully");
    exit;
}

// Handle Edit User
if(isset($_POST['edit_user'])){
    $id = $_POST['id'];
    $username = $_POST['username'];
    $role = $_POST['role'];
    
    // Check if username exists for another user
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $check->execute([$username, $id]);
    if($check->rowCount() > 0) {
        header("Location: admin_dashboard.php?error=Username already exists");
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
    
    header("Location: admin_dashboard.php?success=User updated successfully");
    exit;
}

// Handle Delete User
if(isset($_GET['delete_user'])){
    $id = $_GET['delete_user'];
    
    // Prevent deleting yourself
    if($id == $_SESSION['user_id']) {
        header("Location: admin_dashboard.php?error=cannot_delete_self");
        exit;
    }
    
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    header("Location: admin_dashboard.php?success=User deleted successfully");
    exit;
}

// Fetch all chickens
$chickens = $pdo->query("SELECT * FROM chickens ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all users
$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch behavior counts per chicken
$behavior_counts = [];
$recent_behaviors = [];

foreach($chickens as $c){
    // Count behaviors
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM behaviors WHERE chicken_id=?");
    $stmt->execute([$c['id']]);
    $behavior_counts[$c['id']] = $stmt->fetchColumn();
    
    // Get latest behavior
    $stmt = $pdo->prepare("SELECT * FROM behaviors WHERE chicken_id=? ORDER BY date DESC LIMIT 1");
    $stmt->execute([$c['id']]);
    $recent_behaviors[$c['id']] = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get overall statistics
$total_chickens = count($chickens);
$active_chickens = $pdo->query("SELECT COUNT(*) FROM chickens WHERE status='active'")->fetchColumn();
$total_behaviors = $pdo->query("SELECT COUNT(*) FROM behaviors")->fetchColumn();
$total_users = count($users);

// Get current panel from URL
$current_panel = isset($_GET['panel']) ? $_GET['panel'] : 'statistics';

// Success/Error messages
$success_message = isset($_GET['success']) ? $_GET['success'] : '';
$error_message = isset($_GET['error']) ? $_GET['error'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Chicken Systems</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
        .growth-positive {
            color: #10b981;
        }
        .growth-negative {
            color: #ef4444;
        }
        .stat-card {
            border: 1px solid #e5e7eb;
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        .panel {
            display: none;
        }
        .panel.active {
            display: block;
        }
        .sidebar-link.active {
            background-color: #1e40af;
            border-left: 4px solid #fbbf24;
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar - Same as Manager Dashboard -->
        <aside class="w-64 bg-gradient-to-b from-blue-800 to-blue-900 text-white h-full fixed overflow-y-auto">
            <div class="p-5">
                <h2 class="text-2xl font-bold mb-2">Chicken Systems</h2>
                <p class="text-blue-200 text-sm mb-6">Admin Panel</p>
                
                <nav class="space-y-2">
                    <!-- Statistics -->
                    <a href="#" data-panel="statistics" 
                       class="sidebar-link flex items-center space-x-3 p-3 rounded-lg <?= $current_panel == 'statistics' ? 'active bg-blue-700' : 'hover:bg-blue-700 transition' ?>">
                        <i class="fas fa-chart-pie w-5"></i>
                        <span>Statistics</span>
                    </a>

                    <!-- Chickens Management -->
                    <a href="#" data-panel="chickens" 
                       class="sidebar-link flex items-center space-x-3 p-3 rounded-lg <?= $current_panel == 'chickens' ? 'active bg-blue-700' : 'hover:bg-blue-700 transition' ?>">
                        <i class="fas fa-drumstick-bite w-5"></i>
                        <span>Chickens Management</span>
                    </a>

                    <!-- User Management -->
                    <a href="#" data-panel="users" 
                       class="sidebar-link flex items-center space-x-3 p-3 rounded-lg <?= $current_panel == 'users' ? 'active bg-blue-700' : 'hover:bg-blue-700 transition' ?>">
                        <i class="fas fa-users w-5"></i>
                        <span>User Management</span>
                    </a>

                    <hr class="border-blue-700 my-4">

                    <!-- Logout -->
                    <a href="../auth/logout.php" 
                       class="flex items-center space-x-3 p-3 rounded-lg text-red-200 hover:bg-red-700 hover:text-white transition">
                        <i class="fas fa-sign-out-alt w-5"></i>
                        <span>Logout</span>
                    </a>
                </nav>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="ml-64 flex-1 p-8 overflow-auto">
            <!-- Header -->
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Admin Dashboard</h1>
                    <p class="text-gray-500 text-sm mt-1">Welcome back, Administrator</p>
                </div>
            </div>

            <!-- Success/Error Messages -->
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

            <!-- STATISTICS PANEL -->
            <div id="statistics-panel" class="panel <?= $current_panel == 'statistics' ? 'active' : '' ?>">
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-8">
                    <div class="bg-white rounded-xl stat-card p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Total Chickens</p>
                                <p class="text-2xl font-bold"><?= $total_chickens ?></p>
                            </div>
                            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center text-blue-600">
                                <i class="fas fa-drumstick-bite"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl stat-card p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Active</p>
                                <p class="text-2xl font-bold text-green-600"><?= $active_chickens ?></p>
                            </div>
                            <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center text-green-600">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl stat-card p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Inactive</p>
                                <p class="text-2xl font-bold text-red-600"><?= $total_chickens - $active_chickens ?></p>
                            </div>
                            <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center text-red-600">
                                <i class="fas fa-times-circle"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-xl stat-card p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Behaviors</p>
                                <p class="text-2xl font-bold"><?= $total_behaviors ?></p>
                            </div>
                            <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center text-purple-600">
                                <i class="fas fa-chart-line"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl stat-card p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-sm">Users</p>
                                <p class="text-2xl font-bold"><?= $total_users ?></p>
                            </div>
                            <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center text-yellow-600">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white rounded-xl stat-card p-6">
                        <h2 class="text-lg font-bold text-gray-800 mb-4">Recent Chickens</h2>
                        <div class="space-y-3">
                            <?php 
                            $recent = array_slice($chickens, 0, 5);
                            foreach($recent as $c): 
                            ?>
                            <div class="flex items-center justify-between p-2 hover:bg-gray-50 rounded">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 bg-gray-200 rounded-full overflow-hidden">
                                        <?php if($c['picture']): ?>
                                            <img src="../../<?= $c['picture'] ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <i class="fas fa-drumstick-bite text-gray-400 w-full h-full flex items-center justify-center"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium"><?= htmlspecialchars($c['name']) ?></p>
                                        <p class="text-xs text-gray-500">Tag: <?= $c['tag_number'] ?></p>
                                    </div>
                                </div>
                                <span class="text-xs px-2 py-1 rounded-full <?= $c['status'] == 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                    <?= ucfirst($c['status']) ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl stat-card p-6">
                        <h2 class="text-lg font-bold text-gray-800 mb-4">System Overview</h2>
                        <div class="space-y-4">
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="text-gray-600">Chicken Activity Rate</span>
                                    <span class="font-medium"><?= $total_chickens > 0 ? round(($active_chickens/$total_chickens)*100) : 0 ?>%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-green-500 h-2 rounded-full" style="width: <?= $total_chickens > 0 ? ($active_chickens/$total_chickens)*100 : 0 ?>%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="text-gray-600">Average Behaviors per Chicken</span>
                                    <span class="font-medium"><?= $total_chickens > 0 ? round($total_behaviors/$total_chickens, 1) : 0 ?></span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-blue-500 h-2 rounded-full" style="width: <?= $total_chickens > 0 ? min(($total_behaviors/$total_chickens)*10, 100) : 0 ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        
                <!-- Chickens Grid -->
                <div class="bg-white rounded-xl stat-card p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-lg font-bold text-gray-800">Chicken Records</h2>
                        <span class="text-sm text-gray-500"><?= count($chickens) ?> total</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                        <?php foreach($chickens as $c): ?>
                        <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition">
                            <div class="flex items-center space-x-3 mb-3">
                                <div class="w-12 h-12 bg-gray-200 rounded-full overflow-hidden flex-shrink-0">
                                    <?php if($c['picture'] && file_exists('../../' . $c['picture'])): ?>
                                        <img src="../../<?= htmlspecialchars($c['picture']) ?>" alt="<?= htmlspecialchars($c['name']) ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center bg-gray-300">
                                            <i class="fas fa-drumstick-bite text-gray-500"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate"><?= htmlspecialchars($c['name']) ?></p>
                                    <p class="text-xs text-gray-500">Tag: <?= htmlspecialchars($c['tag_number']) ?></p>
                                </div>
                            </div>
                            
                            <div class="space-y-2 mb-3">
                                <div class="flex justify-between text-xs">
                                    <span class="text-gray-500">Age:</span>
                                    <span class="font-medium"><?= $c['age'] ?> months</span>
                                </div>
                                <div class="flex justify-between text-xs">
                                    <span class="text-gray-500">Behaviors:</span>
                                    <span class="font-medium"><?= $behavior_counts[$c['id']] ?? 0 ?></span>
                                </div>
                                <div class="flex justify-between text-xs">
                                    <span class="text-gray-500">Status:</span>
                                    <span class="px-2 py-0.5 text-xs rounded-full <?= $c['status'] == 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                        <?= ucfirst($c['status']) ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="flex space-x-2">
                                <button onclick='openViewModal(<?= json_encode([
                                    'id' => $c['id'],
                                    'name' => $c['name'],
                                    'tag_number' => $c['tag_number'],
                                    'age' => $c['age'],
                                    'status' => $c['status'],
                                    'picture' => $c['picture'],
                                    'behavior_count' => $behavior_counts[$c['id']] ?? 0,
                                    'recent_behavior' => $recent_behaviors[$c['id']]['behavior_detected'] ?? 'No records'
                                ]) ?>)' 
                                        class="flex-1 bg-blue-50 text-blue-600 px-2 py-1 rounded text-xs hover:bg-blue-100 transition">
                                    <i class="fas fa-eye mr-1"></i> View
                                </button>
                                <button onclick="openEditModal(<?= $c['id'] ?>, '<?= addslashes($c['name']) ?>', '<?= $c['tag_number'] ?>', <?= $c['age'] ?>, '<?= $c['status'] ?>')" 
                                        class="flex-1 bg-yellow-50 text-yellow-600 px-2 py-1 rounded text-xs hover:bg-yellow-100 transition">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </button>
                                <a href="?delete=<?= $c['id'] ?>&panel=chickens" 
                                   onclick="return confirm('Delete this chicken?')"
                                   class="flex-1 bg-red-50 text-red-600 px-2 py-1 rounded text-xs hover:bg-red-100 transition text-center">
                                    <i class="fas fa-trash mr-1"></i> Delete
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if(empty($chickens)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-drumstick-bite text-gray-300 text-4xl mb-3"></i>
                        <p class="text-gray-500">No chickens added yet</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- USERS MANAGEMENT PANEL -->
            <div id="users-panel" class="panel <?= $current_panel == 'users' ? 'active' : '' ?>">
                <!-- Add User Form -->
                <div class="bg-white rounded-xl stat-card p-6 mb-8 max-w-2xl">
                    <h2 class="text-lg font-bold text-gray-800 mb-4">Create New User</h2>
                    
                    <form method="POST" class="space-y-4">
                        <!-- Email Address -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Email Address:
                            </label>
                            <input type="email" name="username" placeholder="user@example.com" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                   required>
                        </div>
                        
                        <!-- Password -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Password:
                            </label>
                            <input type="password" name="password" placeholder="Enter password" 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                   required>
                        </div>
                        
                        <!-- Role -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Role:
                            </label>
                            <select name="role" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" required>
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
                        <div class="pt-2">
                            <button type="submit" name="add_user" 
                                    class="px-6 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition">
                                <i class="fas fa-user-plus mr-2"></i> CREATE USER
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Users List -->
                <div class="bg-white rounded-xl stat-card p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-lg font-bold text-gray-800">User Accounts</h2>
                        <span class="text-sm text-gray-500"><?= count($users) ?> total</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach($users as $u): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <form method="POST" class="flex items-center space-x-2">
                                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                            <input type="email" name="username" value="<?= htmlspecialchars($u['username']) ?>" 
                                                   class="p-1 border border-gray-300 rounded text-sm w-48" required>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                            <select name="role" class="p-1 border border-gray-300 rounded text-sm">
                                                <option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>Admin</option>
                                                <option value="manager" <?= $u['role']=='manager'?'selected':'' ?>>Manager</option>
                                                <option value="staff" <?= $u['role']=='staff'?'selected':'' ?>>Staff</option>
                                            </select>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if(isset($u['verified']) && $u['verified']): ?>
                                            <span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full">Verified</span>
                                        <?php else: ?>
                                            <span class="px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center space-x-2">
                                            <input type="password" name="password" placeholder="New password" 
                                                   class="p-1 border border-gray-300 rounded text-sm w-24">
                                            <button type="submit" name="edit_user" 
                                                    class="text-blue-600 hover:text-blue-800" title="Update">
                                                <i class="fas fa-save"></i>
                                            </button>
                                            <?php if($u['id'] != $_SESSION['user_id']): ?>
                                            <a href="?delete_user=<?= $u['id'] ?>&panel=users" 
                                               onclick="return confirm('Delete this user?')"
                                               class="text-red-600 hover:text-red-800" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- View Modal - Same as Manager Dashboard -->
    <div id="viewModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-0 border w-[800px] shadow-xl rounded-xl bg-white overflow-hidden">
            
            <!-- Modal Header with Close Button -->
            <div class="flex justify-between items-center p-4 border-b bg-gray-50">
                <h3 class="text-lg font-bold text-gray-800">Chicken Information</h3>
                <button onclick="document.getElementById('viewModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <!-- Main Content - Picture Left, Details Right -->
            <div class="flex">
                <!-- LEFT SIDE - PICTURE (40% width) -->
                <div class="w-2/5 bg-gradient-to-b from-blue-50 to-indigo-50 p-6 flex flex-col items-center justify-center border-r">
                    <!-- Chicken Image -->
                    <div class="w-48 h-48 rounded-full overflow-hidden border-4 border-white shadow-lg mb-4">
                        <img id="modalChickenImage" src="" alt="Chicken" class="w-full h-full object-cover">
                    </div>
                    
                    <!-- Chicken Name and Tag under picture -->
                    <h2 class="text-2xl font-bold text-gray-800 text-center" id="modalChickenName"></h2>
                    <p class="text-sm text-gray-500 text-center" id="modalChickenTag"></p>
                    
                    <!-- Status Badge -->
                    <div class="mt-3" id="modalStatusBadgeContainer"></div>
                </div>
                
                <!-- RIGHT SIDE - DETAILS (60% width) -->
                <div class="w-3/5 p-6">
                    <!-- Quick Stats Grid -->
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500 mb-1">Age</p>
                            <p class="text-xl font-bold text-gray-800" id="modalAge">-</p>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500 mb-1">Total Behaviors</p>
                            <p class="text-xl font-bold text-gray-800" id="modalBehaviorCount">-</p>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500 mb-1">Latest Behavior</p>
                            <p class="text-sm font-bold text-gray-800" id="modalLatestBehavior">-</p>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-xs text-gray-500 mb-1">Last Recorded</p>
                            <p class="text-sm font-bold text-gray-800" id="modalLastDate">-</p>
                        </div>
                    </div>

                    <!-- Behavior Distribution -->
                    <div class="mb-4">
                        <h4 class="text-sm font-bold text-gray-800 mb-2">Behavior Distribution</h4>
                        <div class="space-y-2" id="behaviorDistribution">
                            <!-- Dynamic content will be inserted here -->
                        </div>
                    </div>

                    <!-- Total Production Card -->
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-4 mb-4 border border-blue-100">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-gray-600 text-xs font-medium uppercase tracking-wider mb-1">Activity Level</p>
                                <div class="flex items-baseline space-x-2">
                                    <span class="text-2xl font-bold text-gray-900" id="modalActivityScore">0</span>
                                    <span class="text-gray-500 text-xs">POINTS</span>
                                </div>
                            </div>
                            <div class="flex items-center" id="modalActivityBadge">
                                <!-- Dynamic badge based on activity -->
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-600 h-2 rounded-full" id="modalActivityBar" style="width: 0%"></div>
                            </div>
                            <p class="text-xs text-gray-500 mt-1" id="modalActivityText">Based on behavior frequency</p>
                        </div>
                    </div>

                    <!-- Sound Distribution -->
                    <div class="mb-4">
                        <h4 class="text-sm font-bold text-gray-800 mb-2">Sound Patterns</h4>
                        <div class="grid grid-cols-2 gap-2" id="soundDistribution">
                            <!-- Dynamic content will be inserted here -->
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex space-x-3 mt-4">
                        <a href="#" id="modalViewBehaviors" class="flex-1 bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition text-center text-sm">
                            <i class="fas fa-chart-line mr-1"></i> View All Behaviors
                        </a>
                        <button onclick="closeModalAndOpenEdit()" class="flex-1 bg-yellow-500 text-white py-2 rounded-lg hover:bg-yellow-600 transition text-center text-sm">
                            <i class="fas fa-edit mr-1"></i> Edit Chicken
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Footnote with Timestamp -->
            <div class="border-t p-3 bg-gray-50">
                <p class="text-xs text-gray-400 text-center">
                    <span class="font-medium">Last Updated:</span> <span id="modalTimestamp">Just now</span>
                </p>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Edit Chicken</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tag Number</label>
                        <input type="text" name="tag_number" id="edit_tag" class="w-full p-2 border border-gray-300 rounded" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                        <input type="text" name="name" id="edit_name" class="w-full p-2 border border-gray-300 rounded" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Age</label>
                        <input type="number" name="age" id="edit_age" class="w-full p-2 border border-gray-300 rounded" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" id="edit_status" class="w-full p-2 border border-gray-300 rounded">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Picture (optional)</label>
                        <input type="file" name="picture" class="w-full p-2 border border-gray-300 rounded">
                    </div>
                    
                    <div class="flex justify-end space-x-2">
                        <button type="button" onclick="document.getElementById('editModal').classList.add('hidden')" 
                                class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                            Cancel
                        </button>
                        <button type="submit" name="edit" 
                                class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Panel switching
        document.querySelectorAll('.sidebar-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Get panel to show
                const panelName = this.dataset.panel;
                
                // Hide all panels
                document.querySelectorAll('.panel').forEach(panel => {
                    panel.classList.remove('active');
                });
                
                // Show selected panel
                document.getElementById(panelName + '-panel').classList.add('active');
                
                // Update active class in sidebar
                document.querySelectorAll('.sidebar-link').forEach(l => {
                    l.classList.remove('active', 'bg-blue-700');
                });
                this.classList.add('active', 'bg-blue-700');
                
                // Update URL without page reload
                history.pushState({panel: panelName}, '', '?panel=' + panelName);
            });
        });

        // Open View Modal with Chicken Data
        function openViewModal(chicken) {
            // Set basic info
            document.getElementById('modalChickenName').textContent = chicken.name;
            document.getElementById('modalChickenTag').textContent = 'Tag #: ' + chicken.tag_number;
            document.getElementById('modalAge').textContent = chicken.age + ' months';
            document.getElementById('modalBehaviorCount').textContent = chicken.behavior_count;
            document.getElementById('modalLatestBehavior').textContent = chicken.recent_behavior;
            
            // Set status badge
            const statusContainer = document.getElementById('modalStatusBadgeContainer');
            if(chicken.status === 'active') {
                statusContainer.innerHTML = '<span class="px-3 py-1 text-sm rounded-full font-medium bg-green-100 text-green-800">Active</span>';
            } else {
                statusContainer.innerHTML = '<span class="px-3 py-1 text-sm rounded-full font-medium bg-red-100 text-red-800">Inactive</span>';
            }
            
            // Set image
            const imgElement = document.getElementById('modalChickenImage');
            if(chicken.picture && chicken.picture !== '') {
                imgElement.src = '../../' + chicken.picture;
            } else {
                imgElement.src = 'https://via.placeholder.com/200?text=No+Image';
            }
            
            // Set timestamp
            const now = new Date();
            document.getElementById('modalTimestamp').textContent = now.toLocaleString();
            
            // Set last date
            document.getElementById('modalLastDate').textContent = now.toLocaleDateString();
            
            // Calculate activity score
            const activityScore = Math.min(100, chicken.behavior_count * 10);
            document.getElementById('modalActivityScore').textContent = activityScore;
            document.getElementById('modalActivityBar').style.width = activityScore + '%';
            
            // Set activity badge
            const activityBadge = document.getElementById('modalActivityBadge');
            if(activityScore >= 80) {
                activityBadge.innerHTML = '<span class="text-green-600 bg-green-100 px-2 py-1 rounded-full text-xs font-medium">High Activity</span>';
            } else if(activityScore >= 40) {
                activityBadge.innerHTML = '<span class="text-yellow-600 bg-yellow-100 px-2 py-1 rounded-full text-xs font-medium">Medium Activity</span>';
            } else {
                activityBadge.innerHTML = '<span class="text-gray-600 bg-gray-100 px-2 py-1 rounded-full text-xs font-medium">Low Activity</span>';
            }
            
            document.getElementById('modalActivityText').textContent = `Based on ${chicken.behavior_count} behavior records`;
            
            // Set links
            document.getElementById('modalViewBehaviors').href = 'behavior_detection.php?chicken_id=' + chicken.id;
            
            // Store current chicken ID for edit
            window.currentChickenId = chicken.id;
            
            // Show modal
            document.getElementById('viewModal').classList.remove('hidden');
        }

        // Open Edit Modal
        function openEditModal(id, name, tag, age, status) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_tag').value = tag;
            document.getElementById('edit_age').value = age;
            document.getElementById('edit_status').value = status;
            document.getElementById('editModal').classList.remove('hidden');
        }

        // Close modal and open edit
        function closeModalAndOpenEdit() {
            document.getElementById('viewModal').classList.add('hidden');
            // You'll need to fetch chicken data or store it
            if(window.currentChickenId) {
                // Redirect to edit or open edit modal
                window.location.href = '?panel=chickens&edit=' + window.currentChickenId;
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if(event.target.classList.contains('fixed')) {
                event.target.classList.add('hidden');
            }
        }

        // Handle browser back/forward buttons
        window.addEventListener('popstate', function(event) {
            const params = new URLSearchParams(window.location.search);
            const panelName = params.get('panel') || 'statistics';
            
            // Hide all panels
            document.querySelectorAll('.panel').forEach(panel => {
                panel.classList.remove('active');
            });
            
            // Show selected panel
            document.getElementById(panelName + '-panel').classList.add('active');
            
            // Update active class in sidebar
            document.querySelectorAll('.sidebar-link').forEach(link => {
                link.classList.remove('active', 'bg-blue-700');
                if(link.dataset.panel === panelName) {
                    link.classList.add('active', 'bg-blue-700');
                }
            });
        });
    </script>
</body>
</html>