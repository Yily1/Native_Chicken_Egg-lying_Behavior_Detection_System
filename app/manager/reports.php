<?php
session_start();
include '../../config/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager'){
    header("Location: ../auth/login.php");
    exit;
}

// Get date range filter
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-30 days'));
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$chicken_filter = isset($_GET['chicken_id']) ? $_GET['chicken_id'] : '';

// Fetch all chickens for dropdown
$chickens = $pdo->query("SELECT id, name, tag_number FROM chickens ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Build query based on filters
$query = "SELECT b.*, c.name as chicken_name, c.tag_number 
          FROM behaviors b 
          JOIN chickens c ON b.chicken_id = c.id 
          WHERE DATE(b.date) BETWEEN ? AND ?";

$params = [$date_from, $date_to];

if(!empty($chicken_filter)){
    $query .= " AND b.chicken_id = ?";
    $params[] = $chicken_filter;
}

$query .= " ORDER BY b.date DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$behaviors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_recordings = count($behaviors);

// Sound distribution
$sound_stats = [
    'noise' => 0,
    'crackling' => 0,
    'clucking' => 0,
    'silent' => 0
];

// Behavior distribution
$behavior_stats = [
    'active/alert' => 0,
    'possible egg laying' => 0,
    'nesting' => 0,
    'resting' => 0
];

// Daily trends
$daily_trends = [];
$chicken_activity = [];

foreach($behaviors as $b){
    // Count sounds
    $sound_stats[$b['sound']]++;
    
    // Count behaviors
    $behavior_stats[$b['behavior_detected']]++;
    
    // Daily trends
    $date = date('Y-m-d', strtotime($b['date']));
    if(!isset($daily_trends[$date])){
        $daily_trends[$date] = 0;
    }
    $daily_trends[$date]++;
    
    // Chicken activity
    $chicken_key = $b['chicken_name'] . ' (' . $b['tag_number'] . ')';
    if(!isset($chicken_activity[$chicken_key])){
        $chicken_activity[$chicken_key] = 0;
    }
    $chicken_activity[$chicken_key]++;
}

// Sort daily trends by date
ksort($daily_trends);

// Get top active chickens
arsort($chicken_activity);
$top_chickens = array_slice($chicken_activity, 0, 5, true);

// Calculate percentages
$total = $total_recordings ?: 1; // Prevent division by zero

// Get behavior patterns by hour
$hourly_pattern = [];
for($i = 0; $i < 24; $i++){
    $hourly_pattern[$i] = 0;
}

$hour_query = "SELECT HOUR(date) as hour, COUNT(*) as count 
               FROM behaviors 
               WHERE DATE(date) BETWEEN ? AND ?";
$hour_params = [$date_from, $date_to];

if(!empty($chicken_filter)){
    $hour_query .= " AND chicken_id = ?";
    $hour_params[] = $chicken_filter;
}

$hour_query .= " GROUP BY HOUR(date)";
$stmt = $pdo->prepare($hour_query);
$stmt->execute($hour_params);
$hourly_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach($hourly_data as $h){
    $hourly_pattern[$h['hour']] = $h['count'];
}

// Get behavior sequences (common patterns)
$sequence_query = "SELECT b1.behavior_detected as behavior1, 
                          b2.behavior_detected as behavior2,
                          COUNT(*) as frequency
                   FROM behaviors b1
                   JOIN behaviors b2 ON b1.chicken_id = b2.chicken_id 
                       AND b2.date > b1.date 
                       AND TIMESTAMPDIFF(MINUTE, b1.date, b2.date) < 30
                   WHERE DATE(b1.date) BETWEEN ? AND ?";
$seq_params = [$date_from, $date_to];

if(!empty($chicken_filter)){
    $sequence_query .= " AND b1.chicken_id = ?";
    $seq_params[] = $chicken_filter;
}

$sequence_query .= " GROUP BY b1.behavior_detected, b2.behavior_detected 
                     ORDER BY frequency DESC LIMIT 5";
$stmt = $pdo->prepare($sequence_query);
$stmt->execute($seq_params);
$behavior_sequences = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Chicken Systems</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <h1 class="text-3xl font-bold text-gray-800">Reports & Analytics</h1>
                <button onclick="window.print()" class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 transition flex items-center">
                    <i class="fas fa-print mr-2"></i>
                    Print Report
                </button>
            </div>

            <!-- Filter Section -->
            <div class="bg-white rounded-lg shadow mb-8">
                <div class="p-6 border-b">
                    <h2 class="text-xl font-bold text-gray-800 flex items-center">
                        <i class="fas fa-filter text-blue-500 mr-2"></i>
                        Filter Reports
                    </h2>
                </div>
                <div class="p-6">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Date From</label>
                            <input type="date" name="date_from" value="<?= $date_from ?>" 
                                   class="w-full p-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Date To</label>
                            <input type="date" name="date_to" value="<?= $date_to ?>" 
                                   class="w-full p-2 border rounded-lg focus:outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Select Chicken</label>
                            <select name="chicken_id" class="w-full p-2 border rounded-lg focus:outline-none focus:border-blue-500">
                                <option value="">All Chickens</option>
                                <?php foreach($chickens as $chicken): ?>
                                <option value="<?= $chicken['id'] ?>" <?= $chicken_filter == $chicken['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($chicken['name']) ?> (<?= htmlspecialchars($chicken['tag_number']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full bg-blue-500 text-white p-2 rounded-lg hover:bg-blue-600 transition">
                                <i class="fas fa-search mr-2"></i>
                                Generate Report
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-blue-100 rounded-full mr-4">
                            <i class="fas fa-chart-line text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 text-sm">Total Recordings</p>
                            <p class="text-2xl font-bold"><?= $total_recordings ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-green-100 rounded-full mr-4">
                            <i class="fas fa-calendar-alt text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 text-sm">Date Range</p>
                            <p class="text-sm font-bold"><?= date('M d, Y', strtotime($date_from)) ?> - <?= date('M d, Y', strtotime($date_to)) ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-purple-100 rounded-full mr-4">
                            <i class="fas fa-drumstick-bite text-purple-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 text-sm">Active Chickens</p>
                            <p class="text-2xl font-bold"><?= count(array_unique(array_column($behaviors, 'chicken_id'))) ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-3 bg-yellow-100 rounded-full mr-4">
                            <i class="fas fa-clock text-yellow-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-gray-500 text-sm">Avg Daily</p>
                            <p class="text-2xl font-bold"><?= $total_recordings > 0 ? round($total_recordings / max(1, count($daily_trends)), 1) : 0 ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row 1 -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Sound Distribution Chart -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-bold mb-4">Sound Distribution</h3>
                    <canvas id="soundChart" height="200"></canvas>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
                        <?php foreach($sound_stats as $sound => $count): ?>
                        <div class="flex justify-between items-center">
                            <span class="capitalize"><?= $sound ?>:</span>
                            <span class="font-bold"><?= $count ?> (<?= round(($count/$total)*100, 1) ?>%)</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Behavior Distribution Chart -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-bold mb-4">Behavior Patterns</h3>
                    <canvas id="behaviorChart" height="200"></canvas>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
                        <?php foreach($behavior_stats as $behavior => $count): ?>
                        <div class="flex justify-between items-center">
                            <span class="capitalize"><?= str_replace('_', ' ', $behavior) ?>:</span>
                            <span class="font-bold"><?= $count ?> (<?= round(($count/$total)*100, 1) ?>%)</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Charts Row 2 -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Daily Trends Chart -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-bold mb-4">Daily Activity Trends</h3>
                    <canvas id="dailyChart" height="200"></canvas>
                </div>

                <!-- Hourly Pattern Chart -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-bold mb-4">Hourly Activity Pattern</h3>
                    <canvas id="hourlyChart" height="200"></canvas>
                </div>
            </div>

            <!-- Top Chickens and Behavior Sequences -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Most Active Chickens -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-bold mb-4">Most Active Chickens</h3>
                    <div class="space-y-3">
                        <?php if(empty($top_chickens)): ?>
                            <p class="text-gray-500 text-center py-4">No data available</p>
                        <?php else: ?>
                            <?php foreach($top_chickens as $chicken => $count): ?>
                            <div class="flex items-center">
                                <span class="flex-1"><?= htmlspecialchars($chicken) ?></span>
                                <span class="text-sm text-gray-600 mr-4"><?= $count ?> recordings</span>
                                <div class="w-32 bg-gray-200 rounded-full h-2">
                                    <div class="bg-blue-600 h-2 rounded-full" style="width: <?= ($count/max($top_chickens))*100 ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Common Behavior Sequences -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-bold mb-4">Common Behavior Sequences</h3>
                    <div class="space-y-4">
                        <?php if(empty($behavior_sequences)): ?>
                            <p class="text-gray-500 text-center py-4">No sequence data available</p>
                        <?php else: ?>
                            <?php foreach($behavior_sequences as $seq): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div class="flex items-center space-x-2">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-sm">
                                        <?= str_replace('_', ' ', $seq['behavior1']) ?>
                                    </span>
                                    <i class="fas fa-arrow-right text-gray-400"></i>
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-sm">
                                        <?= str_replace('_', ' ', $seq['behavior2']) ?>
                                    </span>
                                </div>
                                <span class="text-sm font-bold"><?= $seq['frequency'] ?> times</span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Detailed Data Table -->
            <div class="bg-white rounded-lg shadow mb-8">
                <div class="p-6 border-b flex justify-between items-center">
                    <h3 class="text-lg font-bold">Detailed Behavior Records</h3>
                    <span class="text-sm text-gray-500"><?= count($behaviors) ?> records found</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Chicken</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tag</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sound</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Behavior</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach(array_slice($behaviors, 0, 20) as $b): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <?= date('M d, Y h:i A', strtotime($b['date'])) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium">
                                    <?= htmlspecialchars($b['chicken_name']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap font-mono text-sm">
                                    <?= htmlspecialchars($b['tag_number']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs rounded-full 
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
                                    <span class="px-2 py-1 text-xs rounded-full 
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
                                        <?= ucfirst(str_replace('_', ' ', $b['behavior_detected'])) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if(empty($behaviors)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-chart-line text-4xl mb-4 text-gray-300"></i>
                                    <p>No behavior records found for the selected period</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <?php if(count($behaviors) > 20): ?>
                    <div class="p-4 text-center border-t">
                        <span class="text-sm text-gray-500">Showing 20 of <?= count($behaviors) ?> records</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Export Options -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-bold mb-4">Export Report</h3>
                <div class="flex space-x-4">
                    <a href="export_csv.php?date_from=<?= $date_from ?>&date_to=<?= $date_to ?>&chicken_id=<?= $chicken_filter ?>" 
                       class="bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 transition flex items-center">
                        <i class="fas fa-file-csv mr-2"></i>
                        Export as CSV
                    </a>
                    <a href="export_pdf.php?date_from=<?= $date_from ?>&date_to=<?= $date_to ?>&chicken_id=<?= $chicken_filter ?>" 
                       class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 transition flex items-center">
                        <i class="fas fa-file-pdf mr-2"></i>
                        Export as PDF
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Sound Distribution Chart
        new Chart(document.getElementById('soundChart'), {
            type: 'pie',
            data: {
                labels: ['Noise', 'Crackling', 'Clucking', 'Silent'],
                datasets: [{
                    data: [<?= $sound_stats['noise'] ?>, <?= $sound_stats['crackling'] ?>, <?= $sound_stats['clucking'] ?>, <?= $sound_stats['silent'] ?>],
                    backgroundColor: ['#EF4444', '#F59E0B', '#10B981', '#6B7280']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Behavior Distribution Chart
        new Chart(document.getElementById('behaviorChart'), {
            type: 'doughnut',
            data: {
                labels: ['Active/Alert', 'Egg Laying', 'Nesting', 'Resting'],
                datasets: [{
                    data: [<?= $behavior_stats['active/alert'] ?>, <?= $behavior_stats['possible egg laying'] ?>, <?= $behavior_stats['nesting'] ?>, <?= $behavior_stats['resting'] ?>],
                    backgroundColor: ['#10B981', '#F59E0B', '#3B82F6', '#8B5CF6']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Daily Trends Chart
        new Chart(document.getElementById('dailyChart'), {
            type: 'line',
            data: {
                labels: [<?php foreach(array_keys($daily_trends) as $date): ?>'<?= date('M d', strtotime($date)) ?>',<?php endforeach; ?>],
                datasets: [{
                    label: 'Behavior Recordings',
                    data: [<?= implode(',', array_values($daily_trends)) ?>],
                    borderColor: '#3B82F6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        // Hourly Pattern Chart
        new Chart(document.getElementById('hourlyChart'), {
            type: 'bar',
            data: {
                labels: ['12am', '1am', '2am', '3am', '4am', '5am', '6am', '7am', '8am', '9am', '10am', '11am', '12pm', '1pm', '2pm', '3pm', '4pm', '5pm', '6pm', '7pm', '8pm', '9pm', '10pm', '11pm'],
                datasets: [{
                    label: 'Activity Count',
                    data: [<?= implode(',', array_values($hourly_pattern)) ?>],
                    backgroundColor: '#8B5CF6'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>

    <style>
        @media print {
            .no-print, .sidebar, button, .filter-section, .export-options {
                display: none !important;
            }
            .ml-64 {
                margin-left: 0 !important;
            }
            main {
                padding: 20px !important;
            }
        }
    </style>
</body>
</html>