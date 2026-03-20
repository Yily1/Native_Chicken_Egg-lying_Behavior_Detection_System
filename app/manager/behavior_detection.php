<?php
session_start();
include '../../config/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager'){
    header("Location: ../auth/login.php");
    exit;
}

// Handle Add Behavior
if(isset($_POST['add_behavior'])){
    $chicken_id = $_POST['chicken_id'];
    $sound = $_POST['sound'];
    $behavior = $_POST['behavior_detected'];
    
    $stmt = $pdo->prepare("INSERT INTO behaviors (chicken_id, sound, behavior_detected) VALUES (?, ?, ?)");
    $stmt->execute([$chicken_id, $sound, $behavior]);
    
    header("Location: behavior_detection.php?success=1");
    exit;
}

// Handle Delete Behavior
if(isset($_GET['delete_behavior'])){
    $id = $_GET['delete_behavior'];
    $stmt = $pdo->prepare("DELETE FROM behaviors WHERE id=?");
    $stmt->execute([$id]);
    header("Location: behavior_detection.php");
    exit;
}

// Get selected chicken
$selected_chicken_id = isset($_GET['chicken_id']) ? $_GET['chicken_id'] : null;

// Fetch all chickens for dropdown
$chickens = $pdo->query("SELECT id, name, tag_number FROM chickens ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch behaviors
$query = "SELECT b.*, c.name as chicken_name, c.tag_number 
          FROM behaviors b 
          JOIN chickens c ON b.chicken_id = c.id";
          
if($selected_chicken_id){
    $query .= " WHERE b.chicken_id = " . intval($selected_chicken_id);
}

$query .= " ORDER BY b.date DESC";
$behaviors = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Get behavior statistics
$stats = [
    'noise' => $pdo->query("SELECT COUNT(*) FROM behaviors WHERE sound='noise'")->fetchColumn(),
    'crackling' => $pdo->query("SELECT COUNT(*) FROM behaviors WHERE sound='crackling'")->fetchColumn(),
    'clucking' => $pdo->query("SELECT COUNT(*) FROM behaviors WHERE sound='clucking'")->fetchColumn(),
    'silent' => $pdo->query("SELECT COUNT(*) FROM behaviors WHERE sound='silent'")->fetchColumn(),
    'active' => $pdo->query("SELECT COUNT(*) FROM behaviors WHERE behavior_detected='active/alert'")->fetchColumn(),
    'egg_laying' => $pdo->query("SELECT COUNT(*) FROM behaviors WHERE behavior_detected='possible egg laying'")->fetchColumn(),
    'nesting' => $pdo->query("SELECT COUNT(*) FROM behaviors WHERE behavior_detected='nesting'")->fetchColumn(),
    'resting' => $pdo->query("SELECT COUNT(*) FROM behaviors WHERE behavior_detected='resting'")->fetchColumn(),
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Behavior Detection - Chicken Systems</title>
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
            <!-- Header -->
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Behavior Detection</h1>
                <?php if(isset($_GET['success'])): ?>
                <div class="bg-green-100 text-green-700 px-4 py-2 rounded-lg">
                    Behavior recorded successfully!
                </div>
                <?php endif; ?>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="text-sm text-gray-500">Total Recordings</div>
                    <div class="text-2xl font-bold"><?= array_sum($stats) ?></div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="text-sm text-gray-500">Active/Alert</div>
                    <div class="text-2xl font-bold text-green-600"><?= $stats['active'] ?></div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="text-sm text-gray-500">Egg Laying</div>
                    <div class="text-2xl font-bold text-yellow-600"><?= $stats['egg_laying'] ?></div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="text-sm text-gray-500">Resting</div>
                    <div class="text-2xl font-bold text-blue-600"><?= $stats['resting'] ?></div>
                </div>
            </div>

            <!-- Add Behavior Form -->
            <div class="bg-white rounded-lg shadow mb-8">
                <div class="p-6 border-b">
                    <h2 class="text-xl font-bold text-gray-800 flex items-center">
                        <i class="fas fa-plus-circle text-green-500 mr-2"></i>
                        Record New Behavior
                    </h2>
                </div>
                <div class="p-6">
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Select Chicken</label>
                            <select name="chicken_id" class="w-full p-3 border rounded-lg focus:outline-none focus:border-blue-500" required>
                                <option value="">Choose a chicken...</option>
                                <?php foreach($chickens as $chicken): ?>
                                <option value="<?= $chicken['id'] ?>" <?= $selected_chicken_id == $chicken['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($chicken['name']) ?> (<?= htmlspecialchars($chicken['tag_number']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Sound Detected</label>
                            <select name="sound" class="w-full p-3 border rounded-lg focus:outline-none focus:border-blue-500" required>
                                <option value="noise">Noise</option>
                                <option value="crackling">Crackling</option>
                                <option value="clucking">Clucking</option>
                                <option value="silent">Silent</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Behavior Detected</label>
                            <select name="behavior_detected" class="w-full p-3 border rounded-lg focus:outline-none focus:border-blue-500" required>
                                <option value="active/alert">Active/Alert</option>
                                <option value="possible egg laying">Possible Egg Laying</option>
                                <option value="nesting">Nesting</option>
                                <option value="resting">Resting</option>
                            </select>
                        </div>
                        
                        <div class="flex items-end">
                            <button type="submit" name="add_behavior" 
                                    class="w-full bg-blue-500 text-white p-3 rounded-lg hover:bg-blue-600 transition flex items-center justify-center">
                                <i class="fas fa-save mr-2"></i>
                                Record Behavior
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Filter Dropdown -->
            <div class="mb-4 flex justify-between items-center">
                <h2 class="text-xl font-bold text-gray-800">Behavior History</h2>
                <select onchange="window.location.href='?chicken_id='+this.value" class="p-2 border rounded-lg">
                    <option value="">All Chickens</option>
                    <?php foreach($chickens as $chicken): ?>
                    <option value="<?= $chicken['id'] ?>" <?= $selected_chicken_id == $chicken['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($chicken['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Behaviors Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date/Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Chicken</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sound</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Behavior</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach($behaviors as $b): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?= date('M d, Y h:i A', strtotime($b['date'])) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($b['chicken_name']) ?></div>
                                <div class="text-sm text-gray-500"><?= htmlspecialchars($b['tag_number']) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    <?php
                                    switch($b['sound']){
                                        case 'noise':
                                            echo 'bg-red-100 text-red-800';
                                            break;
                                        case 'crackling':
                                            echo 'bg-yellow-100 text-yellow-800';
                                            break;
                                        case 'clucking':
                                            echo 'bg-green-100 text-green-800';
                                            break;
                                        case 'silent':
                                            echo 'bg-gray-100 text-gray-800';
                                            break;
                                    }
                                    ?>">
                                    <?= ucfirst($b['sound']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    <?php
                                    switch($b['behavior_detected']){
                                        case 'active/alert':
                                            echo 'bg-green-100 text-green-800';
                                            break;
                                        case 'possible egg laying':
                                            echo 'bg-yellow-100 text-yellow-800';
                                            break;
                                        case 'nesting':
                                            echo 'bg-blue-100 text-blue-800';
                                            break;
                                        case 'resting':
                                            echo 'bg-purple-100 text-purple-800';
                                            break;
                                    }
                                    ?>">
                                    <?= ucfirst($b['behavior_detected']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <a href="?delete_behavior=<?= $b['id'] ?>&chicken_id=<?= $selected_chicken_id ?>" 
                                   onclick="return confirm('Delete this behavior record?')"
                                   class="text-red-600 hover:text-red-900">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if(empty($behaviors)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-chart-line text-4xl mb-4 text-gray-300"></i>
                                <p>No behavior records found</p>
                                <p class="text-sm">Use the form above to record chicken behaviors</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>