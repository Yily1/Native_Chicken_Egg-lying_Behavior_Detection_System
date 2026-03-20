<?php
session_start();
include '../../config/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager'){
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
    header("Location: chickens.php?success=added");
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
    header("Location: chickens.php?success=updated");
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
    
    header("Location: chickens.php?success=deleted");
    exit;
}

// Handle Bulk Action
if(isset($_POST['bulk_action']) && isset($_POST['selected_chickens'])){
    $action = $_POST['bulk_action'];
    $selected = $_POST['selected_chickens'];
    $ids = implode(',', array_map('intval', $selected));
    
    if($action == 'delete'){
        // Delete behaviors first
        $pdo->exec("DELETE FROM behaviors WHERE chicken_id IN ($ids)");
        // Then delete chickens
        $pdo->exec("DELETE FROM chickens WHERE id IN ($ids)");
        header("Location: chickens.php?success=bulk_deleted");
        exit;
    } elseif($action == 'activate'){
        $pdo->exec("UPDATE chickens SET status='active' WHERE id IN ($ids)");
        header("Location: chickens.php?success=bulk_activated");
        exit;
    } elseif($action == 'deactivate'){
        $pdo->exec("UPDATE chickens SET status='inactive' WHERE id IN ($ids)");
        header("Location: chickens.php?success=bulk_deactivated");
        exit;
    }
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Fetch chickens with search and filter
$query = "SELECT c.*, COUNT(b.id) as behavior_count 
          FROM chickens c 
          LEFT JOIN behaviors b ON c.id = b.chicken_id 
          WHERE 1=1";

$params = [];

if(!empty($search)){
    $query .= " AND (c.tag_number LIKE ? OR c.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if(!empty($status_filter)){
    $query .= " AND c.status = ?";
    $params[] = $status_filter;
}

$query .= " GROUP BY c.id ORDER BY c.id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$chickens = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$total_chickens = count($chickens);
$active_count = $pdo->query("SELECT COUNT(*) FROM chickens WHERE status='active'")->fetchColumn();
$inactive_count = $pdo->query("SELECT COUNT(*) FROM chickens WHERE status='inactive'")->fetchColumn();
$total_behaviors = $pdo->query("SELECT COUNT(*) FROM behaviors")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chicken Management - Chicken Systems</title>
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
    </style>
    
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
         <aside class="w-64 bg-gradient-to-b from-blue-800 to-blue-900 text-white h-full fixed overflow-y-auto">
    <div class="p-5">
        <h2 class="text-2xl font-bold mb-2">Chicken Systems</h2>
        <p class="text-blue-200 text-sm mb-6">Manager Panel</p>
        
        <nav class="space-y-2">

            <?php $current = basename($_SERVER['PHP_SELF']); ?>

            <!-- Dashboard -->
            <a href="manager_dashboard.php" 
               class="flex items-center space-x-3 p-3 rounded-lg <?= ($current == 'manager_dashboard.php') ? 'bg-blue-700' : 'hover:bg-blue-700 transition' ?>">
                <i class="fas fa-tachometer-alt w-5"></i>
                <span>Dashboard</span>
            </a>

            <!-- Chickens -->
            <a href="chickens.php" 
               class="flex items-center space-x-3 p-3 rounded-lg <?= ($current == 'chickens.php') ? 'bg-blue-700' : 'hover:bg-blue-700 transition' ?>">
                <i class="fas fa-drumstick-bite w-5"></i>
                <span>Chickens</span>
            </a>

            <!-- Behavior -->
            <a href="behavior_detection.php" 
               class="flex items-center space-x-3 p-3 rounded-lg <?= ($current == 'behavior_detection.php') ? 'bg-blue-700' : 'hover:bg-blue-700 transition' ?>">
                <i class="fas fa-chart-line w-5"></i>
                <span>Behavior Detection</span>
            </a>

            <!-- Reports -->
            <a href="reports.php" 
               class="flex items-center space-x-3 p-3 rounded-lg <?= ($current == 'reports.php') ? 'bg-blue-700' : 'hover:bg-blue-700 transition' ?>">
                <i class="fas fa-file-alt w-5"></i>
                <span>Reports</span>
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
            <!-- Header with Success Messages -->
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Chicken Management</h1>
                <div class="flex space-x-3">
                    <span class="bg-blue-100 text-blue-800 px-4 py-2 rounded-lg">
                        <i class="fas fa-drumstick-bite mr-2"></i><?= $total_chickens ?> Total
                    </span>
                </div>
            </div>

            <!-- Success Messages -->
            <?php if(isset($_GET['success'])): ?>
            <div class="mb-6 p-4 rounded-lg <?= strpos($_GET['success'], 'deleted') !== false ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' ?>">
                <i class="fas <?= strpos($_GET['success'], 'deleted') !== false ? 'fa-trash' : 'fa-check-circle' ?> mr-2"></i>
                <?php
                switch($_GET['success']){
                    case 'added':
                        echo "Chicken added successfully!";
                        break;
                    case 'updated':
                        echo "Chicken updated successfully!";
                        break;
                    case 'deleted':
                        echo "Chicken deleted successfully!";
                        break;
                    case 'bulk_deleted':
                        echo "Selected chickens deleted successfully!";
                        break;
                    case 'bulk_activated':
                        echo "Selected chickens activated successfully!";
                        break;
                    case 'bulk_deactivated':
                        echo "Selected chickens deactivated successfully!";
                        break;
                }
                ?>
            </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Total Chickens</p>
                            <p class="text-3xl font-bold"><?= $total_chickens ?></p>
                        </div>
                        <div class="text-blue-500 text-3xl">
                            <i class="fas fa-drumstick-bite"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Active</p>
                            <p class="text-3xl font-bold text-green-600"><?= $active_count ?></p>
                        </div>
                        <div class="text-green-500 text-3xl">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6 border-l-4 border-red-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Inactive</p>
                            <p class="text-3xl font-bold text-red-600"><?= $inactive_count ?></p>
                        </div>
                        <div class="text-red-500 text-3xl">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6 border-l-4 border-purple-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-gray-500 text-sm">Total Behaviors</p>
                            <p class="text-3xl font-bold"><?= $total_behaviors ?></p>
                        </div>
                        <div class="text-purple-500 text-3xl">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add New Chicken Button (Modal Trigger) -->
            <div class="mb-6 flex justify-between items-center">
                <button onclick="document.getElementById('addModal').classList.remove('hidden')" 
                        class="bg-green-500 text-white px-6 py-3 rounded-lg hover:bg-green-600 transition flex items-center">
                    <i class="fas fa-plus mr-2"></i>
                    Add New Chicken
                </button>
                
                <!-- Search and Filter -->
                <form method="GET" class="flex space-x-3">
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Search by tag or name..." 
                               class="pl-10 pr-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500 w-64">
                    </div>
                    <select name="status" onchange="this.form.submit()" class="border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">
                        <option value="">All Status</option>
                        <option value="active" <?= $status_filter == 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $status_filter == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </form>
            </div>

            <!-- Bulk Actions -->
            <form method="POST" id="bulkForm" class="mb-4">
                <div class="flex items-center space-x-3">
                    <select name="bulk_action" class="border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500" required>
                        <option value="">Bulk Actions</option>
                        <option value="activate">Activate Selected</option>
                        <option value="deactivate">Deactivate Selected</option>
                        <option value="delete">Delete Selected</option>
                    </select>
                    <button type="button" onclick="confirmBulkAction()" 
                            class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                        Apply
                    </button>
                </div>
            </form>

            <!-- Chickens Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left">
                                <input type="checkbox" onclick="toggleAll(this)" class="rounded">
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Photo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tag #</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Age</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Behaviors</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach($chickens as $c): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <input type="checkbox" name="selected_chickens[]" value="<?= $c['id'] ?>" 
                                       form="bulkForm" class="rounded">
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if($c['picture'] && file_exists('../../' . $c['picture'])): ?>
                                    <img src="../../<?= htmlspecialchars($c['picture']) ?>" 
                                         alt="<?= htmlspecialchars($c['name']) ?>" 
                                         class="w-10 h-10 rounded-full object-cover">
                                <?php else: ?>
                                    <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center">
                                        <i class="fas fa-drumstick-bite text-gray-400"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap font-mono text-sm">
                                <?= htmlspecialchars($c['tag_number']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap font-medium">
                                <?= htmlspecialchars($c['name']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?= $c['age'] ?> months
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs rounded-full <?= $c['status'] == 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                    <?= ucfirst($c['status']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs">
                                    <?= $c['behavior_count'] ?> records
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                <button onclick="openEditModal(<?= htmlspecialchars(json_encode($c)) ?>)" 
                                        class="text-yellow-600 hover:text-yellow-900">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="behavior_detection.php?chicken_id=<?= $c['id'] ?>" 
                                   class="text-blue-600 hover:text-blue-900">
                                    <i class="fas fa-chart-line"></i>
                                </a>
                                <a href="?delete=<?= $c['id'] ?>" 
                                   onclick="return confirm('Delete this chicken? This will also delete all behavior records.')"
                                   class="text-red-600 hover:text-red-900">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if(empty($chickens)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-drumstick-bite text-4xl mb-4 text-gray-300"></i>
                                <p class="text-lg">No chickens found</p>
                                <p class="text-sm">Click "Add New Chicken" to get started</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Add Modal -->
    <div id="addModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold">Add New Chicken</h3>
                <button onclick="document.getElementById('addModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tag Number</label>
                        <input type="text" name="tag_number" required 
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Name</label>
                        <input type="text" name="name" required 
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Age (months)</label>
                        <input type="number" name="age" required 
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select name="status" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Picture</label>
                        <input type="file" name="picture" accept="image/*" 
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div class="flex space-x-3 pt-4">
                        <button type="submit" name="add" 
                                class="flex-1 bg-green-500 text-white py-2 rounded-lg hover:bg-green-600">
                            Add Chicken
                        </button>
                        <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')" 
                                class="flex-1 bg-gray-300 text-gray-700 py-2 rounded-lg hover:bg-gray-400">
                            Cancel
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold">Edit Chicken</h3>
                <button onclick="document.getElementById('editModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" enctype="multipart/form-data" id="editForm">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tag Number</label>
                        <input type="text" name="tag_number" id="edit_tag" required 
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Name</label>
                        <input type="text" name="name" id="edit_name" required 
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Age (months)</label>
                        <input type="number" name="age" id="edit_age" required 
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select name="status" id="edit_status" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">New Picture (optional)</label>
                        <input type="file" name="picture" accept="image/*" 
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                    </div>
                    
                    <div class="flex space-x-3 pt-4">
                        <button type="submit" name="edit" 
                                class="flex-1 bg-blue-500 text-white py-2 rounded-lg hover:bg-blue-600">
                            Update Chicken
                        </button>
                        <button type="button" onclick="document.getElementById('editModal').classList.add('hidden')" 
                                class="flex-1 bg-gray-300 text-gray-700 py-2 rounded-lg hover:bg-gray-400">
                            Cancel
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Toggle all checkboxes
        function toggleAll(source) {
            checkboxes = document.getElementsByName('selected_chickens[]');
            for(var i=0; i<checkboxes.length; i++) {
                checkboxes[i].checked = source.checked;
            }
        }
        
        // Confirm bulk action
        function confirmBulkAction() {
            var action = document.querySelector('select[name="bulk_action"]').value;
            var checkboxes = document.querySelectorAll('input[name="selected_chickens[]"]:checked');
            
            if(checkboxes.length === 0) {
                alert('Please select at least one chicken.');
                return;
            }
            
            var message = '';
            if(action === 'delete') {
                message = 'Are you sure you want to delete the selected chickens? This will also delete all their behavior records.';
            } else if(action === 'activate') {
                message = 'Are you sure you want to activate the selected chickens?';
            } else if(action === 'deactivate') {
                message = 'Are you sure you want to deactivate the selected chickens?';
            } else {
                alert('Please select an action.');
                return;
            }
            
            if(confirm(message)) {
                document.getElementById('bulkForm').submit();
            }
        }
        
        // Open edit modal with data
        function openEditModal(chicken) {
            document.getElementById('edit_id').value = chicken.id;
            document.getElementById('edit_tag').value = chicken.tag_number;
            document.getElementById('edit_name').value = chicken.name;
            document.getElementById('edit_age').value = chicken.age;
            document.getElementById('edit_status').value = chicken.status;
            document.getElementById('editModal').classList.remove('hidden');
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if(event.target.classList.contains('fixed')) {
                event.target.classList.add('hidden');
            }
        }
    </script>
</body>
</html>