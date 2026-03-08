<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "EGrocery";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM reviews WHERE id = $id");
    header("Location: manageReviews.php");
    exit;
}

$sql = "SELECT reviews.id, users.username, products.name AS product_name, reviews.rating, reviews.review, reviews.created_at
        FROM reviews
        JOIN users ON reviews.user_id = users.id
        JOIN products ON reviews.product_id = products.id
        ORDER BY reviews.created_at DESC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Reviews</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50 min-h-screen">

<nav class="bg-green-600 text-white shadow-lg">
    <div class="container mx-auto px-4 py-3 flex justify-between items-center">
        <div class="font-bold text-xl">Admin Dashboard</div>
        <div class="flex items-center space-x-4">
            <span>Welcome, Admin <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>!</span>
            <a href="logout.php" class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded-lg font-medium transition duration-300">Logout</a>
        </div>
    </div>
</nav>

<div class="container mx-auto px-4 py-8">
    <div class="bg-white p-6 rounded-lg shadow-md border-l-4 border-green-500">
        <h2 class="text-2xl font-bold mb-6 text-gray-800">Manage Reviews</h2>

        <div class="overflow-x-auto">
            <table class="min-w-full bg-white border border-gray-200">
                <thead class="bg-gray-100 text-gray-700">
                    <tr>
                        <th class="py-3 px-4 text-left font-medium">User</th>
                        <th class="py-3 px-4 text-left font-medium">Product</th>
                        <th class="py-3 px-4 text-left font-medium">Rating</th>
                        <th class="py-3 px-4 text-left font-medium">Review</th>
                        <th class="py-3 px-4 text-left font-medium">Date</th>
                        <th class="py-3 px-4 text-center font-medium">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php while ($row = $result->fetch_assoc()) : ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4"><?= htmlspecialchars($row['username']) ?></td>
                            <td class="py-3 px-4"><?= htmlspecialchars($row['product_name']) ?></td>
                            <td class="py-3 px-4"><?= $row['rating'] ?></td>
                            <td class="py-3 px-4"><?= htmlspecialchars($row['review']) ?></td>
                            <td class="py-3 px-4"><?= $row['created_at'] ?></td>
                            <td class="py-3 px-4 text-center">
                                <a href="manageReviews.php?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this review?')" class="text-red-600 hover:underline">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            <a href="admin.php" class="text-green-600 hover:text-green-800 flex items-center w-max mt-4">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Back to Admin Dashboard
            </a>
        </div>
    </div>
</div>

<footer class="bg-green-600 text-white py-4 mt-8">
    <div class="container mx-auto px-4 text-center">
        <p>© 2025 Admin Dashboard. All rights reserved.</p>
    </div>
</footer>

</body>
</html>

<?php $conn->close(); ?>
