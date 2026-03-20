<?php
include 'config.php';

// Redirect Function
function redirect($url) {
    header("Location: $url");
    exit();
}

// Login Function (PDO)
function login($username, $password) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        return true;
    }
    return false;
}

// Logout Function
function logout() {
    session_destroy();
    redirect('auth/login.php');
}

// Add Activity Log
function logActivity($user_id, $activity) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, activity) VALUES (?, ?)");
    $stmt->execute([$user_id, $activity]);
}