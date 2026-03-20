<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: ../auth/login.php');
    exit;
}
include '../config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tag_number = $_POST['tag_number'];
    $age = $_POST['age'];
    $status = $_POST['status'];

    $picture = $_FILES['picture']['name'];
    $target_dir = "../uploads/chickens/";
    $target_file = $target_dir . basename($picture);
    move_uploaded_file($_FILES['picture']['tmp_name'], $target_file);

    $stmt = $pdo->prepare("INSERT INTO chickens (tag_number, age, picture, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$tag_number, $age, $picture, $status]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chicken CRUD</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="flex">
        <div class="w-1/4 bg-gray-800 text-white p-4">
            <h2 class="text-2xl font-bold mb-6">Manager Dashboard</h2>
            <ul>
                <li class="mb-2"><a href="chicken_crud.php" class="block p-2 hover:bg-gray-700">Chicken List</a></li>
                <li class="mb-2"><a href="#" class="block p-2 hover:bg-gray-700">Chicken Behavior</a></li>
                <li class="mb-2"><a href="../auth/logout.php" class="block p-2 hover:bg-gray-700">Logout</a></li>
            </ul>
        </div>
        <div class="w-3/4 p-4">
            <h1 class="text-3xl font-bold mb-6">Chicken List</h1>
            <form method="POST" enctype="multipart/form-data" class="mb-6">
                <input type="text" name="tag_number" placeholder="Tag Number" class="border p-2 rounded">
                <input type="number" name="age" placeholder="Age" class="border p-2 rounded">
                <input type="file" name="picture" class="border p-2 rounded">
                <select name="status" class="border p-2 rounded">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded">Add Chicken</button>
            </form>
            <div class="grid grid-cols-3 gap-4">
                <?php
                $stmt = $pdo->query("SELECT * FROM chickens");
                while ($row = $stmt->fetch()) {
                    echo "<div class='bg-white p-4 rounded shadow'>";
                    echo "<h3 class='text-xl font-bold'>{$row['tag_number']}</h3>";
                    echo "<img src='../uploads/chickens/{$row['picture']}' class='w-full h-48 object-cover'>";
                    echo "<p>Status: {$row['status']}</p>";
                    echo "</div>";
                }
                ?>
            </div>
        </div>
    </div>
</body>
</html>