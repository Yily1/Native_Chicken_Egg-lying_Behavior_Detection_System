<?php
session_start();
include '../../config/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager'){
    header("Location: ../auth/login.php");
    exit;
}

$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Fetch chicken data
$stmt = $pdo->prepare("SELECT * FROM chickens WHERE id=?");
$stmt->execute([$id]);
$chicken = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$chicken){
    header("Location: manager_dashboard.php");
    exit;
}

// Handle Update
if(isset($_POST['update'])){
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
    
    header("Location: manager_dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Chicken - Chicken Systems</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar (same as before) -->
        <aside class="w-64 bg-white border-r border-gray-200 h-full fixed">
            <div class="p-6">
                <div class="flex items-center space-x-2 mb-8">
                    <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-drumstick-bite text-white text-sm"></i>
                    </div>
                    <span class="text-xl font-bold text-gray-800">ChickenSys</span>
                </div>
                
                <nav class="space-y-1">
                    <a href="manager_dashboard.php" class="flex items-center space-x-3 p-3 rounded-lg hover:bg-gray-50 transition text-gray-600">
                        <i class="fas fa-tachometer-alt w-5"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="chickens.php" class="flex items-center space-x-3 p-3 rounded-lg bg-blue-50 text-blue-600 font-medium">
                        <i class="fas fa-drumstick-bite w-5"></i>
                        <span>Chickens</span>
                    </a>
                    <a href="behavior_detection.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-600 hover:bg-gray-50 transition">
                        <i class="fas fa-chart-line w-5"></i>
                        <span>Behavior</span>
                    </a>
                    <a href="reports.php" class="flex items-center space-x-3 p-3 rounded-lg text-gray-600 hover:bg-gray-50 transition">
                        <i class="fas fa-file-alt w-5"></i>
                        <span>Reports</span>
                    </a>
                    <hr class="my-4">
                    <a href="../auth/logout.php" class="flex items-center space-x-3 p-3 rounded-lg text-red-600 hover:bg-red-50 transition">
                        <i class="fas fa-sign-out-alt w-5"></i>
                        <span>Logout</span>
                    </a>
                </nav>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="ml-64 flex-1 p-8">
            <div class="max-w-2xl mx-auto">
                <div class="mb-6">
                    <a href="manager_dashboard.php" class="text-blue-600 hover:text-blue-700">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                    </a>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h1 class="text-2xl font-bold text-gray-800">Edit Chicken</h1>
                    </div>
                    
                    <div class="p-6">
                        <!-- Current Image -->
                        <?php if($chicken['picture'] && file_exists('../../' . $chicken['picture'])): ?>
                        <div class="mb-6 text-center">
                            <img src="../../<?= htmlspecialchars($chicken['picture']) ?>" 
                                 alt="<?= htmlspecialchars($chicken['name']) ?>"
                                 class="w-32 h-32 rounded-full object-cover mx-auto border-4 border-blue-100">
                            <p class="text-sm text-gray-500 mt-2">Current Photo</p>
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tag Number</label>
                                <input type="text" name="tag_number" value="<?= htmlspecialchars($chicken['tag_number']) ?>" 
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500" required>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Name</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($chicken['name']) ?>" 
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500" required>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Age (months)</label>
                                <input type="number" name="age" value="<?= htmlspecialchars($chicken['age']) ?>" 
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500" required>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                                <select name="status" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500" required>
                                    <option value="active" <?= $chicken['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $chicken['status'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">New Picture (optional)</label>
                                <input type="file" name="picture" accept="image/*" 
                                       class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                                <p class="text-xs text-gray-500 mt-1">Leave empty to keep current picture</p>
                            </div>
                            
                            <div class="flex space-x-3 pt-4">
                                <button type="submit" name="update" 
                                        class="flex-1 bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">
                                    <i class="fas fa-save mr-2"></i>Update Chicken
                                </button>
                                <a href="manager_dashboard.php" 
                                   class="flex-1 bg-gray-200 text-gray-700 py-2 rounded-lg hover:bg-gray-300 transition text-center">
                                    Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>