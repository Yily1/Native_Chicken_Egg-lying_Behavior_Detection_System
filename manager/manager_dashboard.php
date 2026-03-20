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
    header("Location: manager_dashboard.php");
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
    header("Location: manager_dashboard.php");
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
    
    header("Location: manager_dashboard.php");
    exit;
}

// Fetch all chickens
$chickens = $pdo->query("SELECT * FROM chickens ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard - Chicken Systems</title>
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
</aside><body class="bg-gray-100">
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
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Dashboard Overview</h1>
                    <p class="text-gray-500 text-sm mt-1">Welcome back, Manager</p>
                </div>
            </div>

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
                            <a href="edit_chicken.php?id=<?= $c['id'] ?>" 
                               class="flex-1 bg-yellow-50 text-yellow-600 px-2 py-1 rounded text-xs hover:bg-yellow-100 transition text-center">
                                <i class="fas fa-edit mr-1"></i> Edit
                            </a>
                            <a href="?delete=<?= $c['id'] ?>" 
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
                    <button onclick="document.getElementById('addModal').classList.remove('hidden')" class="mt-3 text-sm text-blue-600 hover:text-blue-700">
                        <i class="fas fa-plus mr-1"></i>Add your first chicken
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    
    <!-- View Modal - Eto yung layout na gaya ng picture -->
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
                <!-- Quick Stats Grid - DYNAMIC based on chicken data -->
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

                <!-- Behavior Distribution - DYNAMIC based on actual behaviors -->
                <div class="mb-4">
                    <h4 class="text-sm font-bold text-gray-800 mb-2">Behavior Distribution</h4>
                    <div class="space-y-2" id="behaviorDistribution">
                        <!-- Dynamic content will be inserted here -->
                    </div>
                </div>

                <!-- Total Production Card - DYNAMIC based on behaviors -->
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

                <!-- Sound Distribution - DYNAMIC based on actual sounds -->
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
                    <a href="#" id="modalEditChicken" class="flex-1 bg-yellow-500 text-white py-2 rounded-lg hover:bg-yellow-600 transition text-center text-sm">
                        <i class="fas fa-edit mr-1"></i> Edit Chicken
                    </a>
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

    <script>
        // Open View Modal with Chicken Data
function openViewModal(chicken) {
    // Set basic info
    document.getElementById('modalChickenName').textContent = chicken.name;
    document.getElementById('modalChickenTag').textContent = 'Tag #: ' + chicken.tag_number;
    document.getElementById('modalAge').textContent = chicken.age + ' months';
    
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
    
    // ===== DYNAMIC BEHAVIOR DATA =====
    // Fetch behavior data for this chicken via AJAX
    fetch(`get_chicken_behaviors.php?chicken_id=${chicken.id}`)
        .then(response => response.json())
        .then(data => {
            // Update behavior count
            document.getElementById('modalBehaviorCount').textContent = data.total_behaviors;
            
            // Update latest behavior
            if(data.latest_behavior) {
                document.getElementById('modalLatestBehavior').textContent = data.latest_behavior.behavior_detected;
                document.getElementById('modalLastDate').textContent = new Date(data.latest_behavior.date).toLocaleDateString();
            } else {
                document.getElementById('modalLatestBehavior').textContent = 'No records';
                document.getElementById('modalLastDate').textContent = 'N/A';
            }
            
            // Calculate activity score based on behavior count
            const activityScore = Math.min(100, data.total_behaviors * 10);
            document.getElementById('modalActivityScore').textContent = activityScore;
            
            // Set activity badge
            const activityBadge = document.getElementById('modalActivityBadge');
            if(activityScore >= 80) {
                activityBadge.innerHTML = '<span class="text-green-600 bg-green-100 px-2 py-1 rounded-full text-xs font-medium">High Activity</span>';
            } else if(activityScore >= 40) {
                activityBadge.innerHTML = '<span class="text-yellow-600 bg-yellow-100 px-2 py-1 rounded-full text-xs font-medium">Medium Activity</span>';
            } else {
                activityBadge.innerHTML = '<span class="text-gray-600 bg-gray-100 px-2 py-1 rounded-full text-xs font-medium">Low Activity</span>';
            }
            
            // Set activity bar
            document.getElementById('modalActivityBar').style.width = activityScore + '%';
            document.getElementById('modalActivityText').textContent = `Based on ${data.total_behaviors} behavior records`;
            
            // ===== BEHAVIOR DISTRIBUTION =====
            const behaviorDist = document.getElementById('behaviorDistribution');
            if(data.behavior_stats && Object.keys(data.behavior_stats).length > 0) {
                let html = '';
                for(const [behavior, count] of Object.entries(data.behavior_stats)) {
                    const percentage = Math.round((count / data.total_behaviors) * 100);
                    let color = 'bg-blue-500';
                    if(behavior.includes('egg')) color = 'bg-yellow-500';
                    else if(behavior.includes('nest')) color = 'bg-green-500';
                    else if(behavior.includes('rest')) color = 'bg-purple-500';
                    
                    html += `
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-gray-600">${behavior}</span>
                                <span class="font-medium">${count} (${percentage}%)</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-1.5">
                                <div class="${color} h-1.5 rounded-full" style="width: ${percentage}%"></div>
                            </div>
                        </div>
                    `;
                }
                behaviorDist.innerHTML = html;
            } else {
                behaviorDist.innerHTML = '<p class="text-xs text-gray-400 text-center py-2">No behavior data available</p>';
            }
            
            // ===== SOUND DISTRIBUTION =====
            const soundDist = document.getElementById('soundDistribution');
            if(data.sound_stats && Object.keys(data.sound_stats).length > 0) {
                let html = '';
                for(const [sound, count] of Object.entries(data.sound_stats)) {
                    const percentage = Math.round((count / data.total_behaviors) * 100);
                    let bgColor = 'bg-gray-100';
                    let textColor = 'text-gray-800';
                    
                    if(sound === 'noise') { bgColor = 'bg-red-100'; textColor = 'text-red-800'; }
                    else if(sound === 'crackling') { bgColor = 'bg-yellow-100'; textColor = 'text-yellow-800'; }
                    else if(sound === 'clucking') { bgColor = 'bg-green-100'; textColor = 'text-green-800'; }
                    else if(sound === 'silent') { bgColor = 'bg-blue-100'; textColor = 'text-blue-800'; }
                    
                    html += `
                        <div class="${bgColor} rounded-lg p-2 text-center">
                            <p class="text-xs font-medium ${textColor}">${sound}</p>
                            <p class="text-sm font-bold ${textColor}">${count}</p>
                            <p class="text-xs ${textColor} opacity-75">${percentage}%</p>
                        </div>
                    `;
                }
                soundDist.innerHTML = html;
            } else {
                soundDist.innerHTML = '<p class="text-xs text-gray-400 col-span-2 text-center py-2">No sound data</p>';
            }
        })
        .catch(error => {
            console.error('Error fetching behavior data:', error);
            // Set default values if fetch fails
            document.getElementById('modalBehaviorCount').textContent = chicken.behavior_count || 0;
            document.getElementById('modalLatestBehavior').textContent = chicken.recent_behavior || 'No data';
            document.getElementById('modalLastDate').textContent = 'N/A';
        });
    
    // Set links
    document.getElementById('modalViewBehaviors').href = 'behavior_detection.php?chicken_id=' + chicken.id;
    document.getElementById('modalEditChicken').href = 'edit_chicken.php?id=' + chicken.id;
    
    // Show modal
    document.getElementById('viewModal').classList.remove('hidden');
}
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if(event.target.classList.contains('fixed')) {
                event.target.classList.add('hidden');
            }
        }
    </script>
</body>
</html>