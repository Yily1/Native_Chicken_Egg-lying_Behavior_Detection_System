<?php
session_start();
include '../../config/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager'){
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$chicken_id = isset($_GET['chicken_id']) ? intval($_GET['chicken_id']) : 0;

if($chicken_id === 0) {
    echo json_encode(['error' => 'Invalid chicken ID']);
    exit;
}

// Get total behaviors count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM behaviors WHERE chicken_id = ?");
$stmt->execute([$chicken_id]);
$total_behaviors = $stmt->fetchColumn();

// Get latest behavior
$stmt = $pdo->prepare("SELECT * FROM behaviors WHERE chicken_id = ? ORDER BY date DESC LIMIT 1");
$stmt->execute([$chicken_id]);
$latest_behavior = $stmt->fetch(PDO::FETCH_ASSOC);

// Get behavior statistics
$stmt = $pdo->prepare("SELECT behavior_detected, COUNT(*) as count FROM behaviors WHERE chicken_id = ? GROUP BY behavior_detected");
$stmt->execute([$chicken_id]);
$behavior_stats = [];
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $behavior_stats[$row['behavior_detected']] = $row['count'];
}

// Get sound statistics
$stmt = $pdo->prepare("SELECT sound, COUNT(*) as count FROM behaviors WHERE chicken_id = ? GROUP BY sound");
$stmt->execute([$chicken_id]);
$sound_stats = [];
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $sound_stats[$row['sound']] = $row['count'];
}

// Get daily activity for the last 7 days
$stmt = $pdo->prepare("
    SELECT DATE(date) as day, COUNT(*) as count 
    FROM behaviors 
    WHERE chicken_id = ? AND date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(date)
    ORDER BY day DESC
");
$stmt->execute([$chicken_id]);
$daily_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Return JSON response
echo json_encode([
    'total_behaviors' => $total_behaviors,
    'latest_behavior' => $latest_behavior,
    'behavior_stats' => $behavior_stats,
    'sound_stats' => $sound_stats,
    'daily_activity' => $daily_activity
]);
?>