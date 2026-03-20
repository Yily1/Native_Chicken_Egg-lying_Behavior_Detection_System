<?php
include '../../config/config.php';

if(isset($_POST['register'])){
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    try {
        $stmt->execute([$username, $password, $role]);
        $success = "Registered successfully! <a href='login.php' class='text-blue-500'>Login here</a>";
    } catch(PDOException $e) {
        $error = "Username already exists!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Register</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
<div class="bg-white p-10 rounded shadow-lg w-96">
    <h2 class="text-2xl font-bold mb-5 text-center">Register</h2>
    <?php if(isset($success)) echo "<div class='bg-green-100 text-green-700 p-2 mb-4 rounded'>$success</div>"; ?>
    <?php if(isset($error)) echo "<div class='bg-red-100 text-red-700 p-2 mb-4 rounded'>$error</div>"; ?>
    <form method="POST" class="space-y-4">
        <input type="text" name="username" placeholder="Username" class="w-full p-2 border rounded" required>
        <input type="password" name="password" placeholder="Password" class="w-full p-2 border rounded" required>
        <select name="role" class="w-full p-2 border rounded" required>
            <option value="">Select Role</option>
            <option value="admin">Admin</option>
            <option value="manager">Manager</option>
        </select>
        <button type="submit" name="register" class="w-full bg-green-500 text-white p-2 rounded hover:bg-green-600">Register</button>
    </form>
    <p class="mt-4 text-center">Already have an account? <a href="login.php" class="text-blue-500">Login</a></p>
</div>
</body>
</html>