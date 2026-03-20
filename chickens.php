<?php
session_start();
include '../../config/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){
    header("Location: ../auth/login.php");
    exit;
}

// Handle Chicken Operations
if(isset($_POST['add_chicken'])){
    $tag = $_POST['tag_number'];
    $name = $_POST['name'];
    $age = $_POST['age'];
    $status = $_POST['status'];
    $picture = '';
    
    if(!empty($_FILES['picture']['name'])){
        $fileName = time().'_'.basename($_FILES['picture']['name']);
        $target = '../../uploads/'.$fileName;
        move_uploaded_file($_FILES['picture']['tmp_name'], $target);
        $picture = 'uploads/'.$fileName;
    }
    
    $stmt = $pdo->prepare("INSERT INTO chickens (tag_number, name, age, picture, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$tag, $name, $age, $picture, $status]);
    header("Location: chickens.php?success=added");
    exit;
}

if(isset($_POST['edit_chicken'])){
    $id = $_POST['id'];
    $tag = $_POST['tag_number'];
    $name = $_POST['name'];
    $age = $_POST['age'];
    $status = $_POST['status'];
    
    if(!empty($_FILES['picture']['name'])){
        $fileName = time().'_'.basename($_FILES['picture']['name']);
        $target = '../../uploads/'.$fileName;
        move_uploaded_file($_FILES['picture']['tmp_name'], $target);
        $picture = 'uploads/'.$fileName;
        
        $stmt = $pdo->prepare("UPDATE chickens SET tag_number=?, name=?, age=?, status=?, picture=? WHERE id=?");
        $stmt->execute([$tag, $name, $age, $status, $picture, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE chickens SET tag_number=?, name=?, age=?, status=? WHERE id=?");
        $stmt->execute([$tag, $name, $age, $status, $id]);
    }
    
    header("Location: chickens.php?success=updated");
    exit;
}

if(isset($_POST['delete_chicken'])){
    $id = $_POST['id'];
    $pdo->prepare("DELETE FROM chickens WHERE id=?")->execute([$id]);
    header("Location: chickens.php?success=deleted");
    exit;
}

// Fetch chickens data
$chickens = $pdo->query("SELECT * FROM chickens ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get behavior count per chicken
$behavior_per_chicken = [];
foreach($chickens as $c){
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM behaviors WHERE chicken_id=?");
    $stmt->execute([$c['id']]);
    $behavior_per_chicken[$c['id']] = $stmt->fetchColumn();
}

$success_message = '';
if(isset($_GET['success'])) {
    switch($_GET['success']) {
        case 'added': $success_message = 'Chicken added successfully!'; break;
        case 'updated': $success_message = 'Chicken updated successfully!'; break;
        case 'deleted': $success_message = 'Chicken deleted successfully!'; break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chicken Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-white shadow h-screen p-5">
        <h2 class="text-2xl font-bold mb-6">Admin</h2>
        <ul class="space-y-2">
            <li><a href="admin_dashboard.php" class="block p-2 rounded hover:bg-gray-200">Statistics</a></li>
            <li><a href="chickens.php" class="block p-2 rounded bg-gray-200 font-semibold">Chickens Management</a></li>
            <li><a href="users.php" class="block p-2 rounded hover:bg-gray-200">User Management</a></li>
            <li><a href="../auth/logout.php" class="block p-2 rounded hover:bg-gray-200 text-red-500">Logout</a></li>
        </ul>
    </aside>
    
    <main class="flex-1 p-10 overflow-auto">
        <h1 class="text-3xl font-bold mb-6">Chicken Management</h1>
        
        <?php if($success_message): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?= $success_message ?>
        </div>
        <?php endif; ?>
        

        
        <!-- Chickens List -->
        <h2 class="text-2xl font-bold mb-4">All Chickens</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach($chickens as $c): ?>
            <div class="bg-white p-5 rounded shadow">
                <img src="<?= $c['picture'] ? '../../'.$c['picture'] : 'https://via.placeholder.com/150' ?>" 
                     class="w-full h-40 object-cover rounded mb-3">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    
                    <input type="text" name="tag_number" value="<?= htmlspecialchars($c['tag_number']) ?>" 
                           class="p-1 border rounded w-full mb-2" placeholder="Tag Number" required>
                    
                    <input type="text" name="name" value="<?= htmlspecialchars($c['name']) ?>" 
                           class="p-1 border rounded w-full mb-2" placeholder="Name" required>
                    
                    <input type="number" name="age" value="<?= $c['age'] ?>" 
                           class="p-1 border rounded w-full mb-2" placeholder="Age" required>
                    
                    <select name="status" class="p-1 border rounded w-full mb-2">
                        <option value="active" <?= $c['status']=='active'?'selected':'' ?>>Active</option>
                        <option value="inactive" <?= $c['status']=='inactive'?'selected':'' ?>>Inactive</option>
                    </select>
                    
                    <input type="file" name="picture" class="p-1 border rounded w-full mb-2 text-sm">
                    <p class="text-xs text-gray-500 mb-2">Behaviors: <?= $behavior_per_chicken[$c['id']] ?></p>
                    
                    <div class="flex gap-2">
                        <button type="submit" name="edit_chicken" class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 flex-1">
                            Update
                        </button>
                        <button type="submit" name="delete_chicken" class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 flex-1"
                                onclick="return confirm('Delete this chicken?')">
                            Delete
                        </button>
                    </div>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </main>
</body>
</html>