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

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['name'])) {
    $name = trim($_POST['name']);
    $desc = trim($_POST['description']);

    if (!empty($name)) {
        $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $desc);
        $stmt->execute();
        $stmt->close();
        header("Location: manageCategories.php");
        exit;
    }
}

if (isset($_GET['delete'])) {
    $deleteId = intval($_GET['delete']);

    $check = $conn->prepare("SELECT COUNT(*) FROM product_categories WHERE category_id = ?");
    $check->bind_param("i", $deleteId);
    $check->execute();
    $check->bind_result($count);
    $check->fetch();
    $check->close();

    if ($count == 0) {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $deleteId);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: manageCategories.php");
    exit;
}

$categoryCounts = [];
$totalProducts = 0;

$catQuery = $conn->query("
    SELECT c.name AS category, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN product_categories pc ON c.id = pc.category_id
    LEFT JOIN products p ON pc.product_id = p.id
    GROUP BY c.id
");

while ($row = $catQuery->fetch_assoc()) {
    $categoryCounts[] = $row;
    $totalProducts += $row['product_count'];
}

$result = $conn->query("SELECT * FROM categories");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Manage Categories - EGrocery Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet" />
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0fdf4;
            background-image: url("data:image/svg+xml,%3Csvg width='20' height='20' viewBox='0 0 20 20' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='%2322c55e' fill-opacity='0.05' fill-rule='evenodd'%3E%3Ccircle cx='3' cy='3' r='3'/%3E%3Ccircle cx='13' cy='13' r='3'/%3E%3C/g%3E%3C/svg%3E");
        }
    </style>
</head>
<body class="min-h-screen">
    <nav class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <i class="fas fa-shopping-basket text-green-500 text-2xl mr-2"></i>
                        <span class="text-xl font-semibold">E<span class="text-green-500">Grocery</span></span>
                    </div>
                    <div class="hidden sm:ml-6 sm:flex sm:space-x-8">
                        <a href="manageProducts.php" class="text-gray-500 hover:text-green-500 px-3 py-2 text-sm font-medium">Products</a>
                        <a href="manageCategories.php" class="text-gray-500 hover:text-green-500 px-3 py-2 text-sm font-medium">Categories</a>
                        <a href="manageOrders.php" class="text-gray-500 hover:text-green-500 px-3 py-2 text-sm font-medium">Orders</a>
                        <a href="manageCoupons.php" class="text-gray-500 hover:text-green-500 px-3 py-2 text-sm font-medium">Coupons</a>
                    </div>
                </div>
                <div class="flex items-center">
                    <div class="flex items-center">
                        <i class="fas fa-user-circle text-gray-400 text-xl mr-2"></i>
                        <span class="text-sm text-gray-500">Logged in as</span>
                        <span class="text-sm font-medium text-gray-900 ml-1">Admin <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                    </div>
                    <a href="logout.php" class="ml-4 px-4 py-2 text-sm font-medium text-white bg-green-500 rounded-md hover:bg-green-600">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900">Category <span class="text-green-500">Management</span></h1>
            <p class="mt-1 text-sm text-gray-500">Add, edit and manage product categories</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-8">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Products Per Category</h3>

                <div class="relative flex">
                    <div class="flex flex-col justify-end pr-2 text-sm text-gray-600 h-64 space-y-4">
                        <?php
                            $maxHeight = 200;
                            $steps = 5;
                            for ($i = $steps; $i >= 0; $i--):
                                $value = intval(($i / $steps) * $totalProducts);
                        ?>
                            <div style="height: <?= $maxHeight / $steps ?>px;" class="flex items-center justify-end"><?= $value ?></div>
                        <?php endfor; ?>
                    </div>

                    <div class="overflow-x-auto w-full">
                        <div class="flex items-end space-x-4 h-64 border-b border-gray-300 pb-4 pr-4 min-w-[640px]">
                            <?php foreach ($categoryCounts as $cat): ?>
                                <?php
                                    $height = $totalProducts > 0 ? ($cat['product_count'] / $totalProducts) * $maxHeight : 0;
                                ?>
                                <div class="flex flex-col items-center w-20">
                                    <div class="bg-green-500 w-full rounded-t-lg transition-all duration-500" style="height: <?= $height ?>px"></div>

                                    <div class="mt-2 text-xs text-center break-words w-full truncate">
                                        <?= htmlspecialchars($cat['category']) ?>
                                    </div>

                                    <div class="text-xs text-gray-600"><?= $cat['product_count'] ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center mb-6">
                        <div class="p-3 rounded-full bg-green-50">
                            <i class="fas fa-plus text-green-500"></i>
                        </div>
                        <h2 class="text-xl font-semibold ml-4 text-gray-900">Add Category</h2>
                    </div>

                    <form method="POST" class="space-y-6">
                        <div class="space-y-2">
                            <label class="block text-gray-700 font-medium">Category Name:</label>
                            <input type="text" name="name" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        <div class="space-y-2">
                            <label class="block text-gray-700 font-medium">Description:</label>
                            <textarea name="description" rows="3" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
                        </div>

                        <div class="pt-4">
                            <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-medium transition-colors w-full">
                                Add Category
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="md:col-span-2">
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div class="p-6">
                        <div class="flex items-center mb-6">
                            <div class="p-3 rounded-full bg-green-50">
                                <i class="fas fa-tag text-green-500"></i>
                            </div>
                            <h2 class="text-xl font-semibold ml-4 text-gray-900">Manage Categories</h2>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php while ($row = $result->fetch_assoc()) : ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?= htmlspecialchars($row['id']) ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($row['name']) ?></div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-500"><?= htmlspecialchars($row['description']) ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <a href="manageCategories.php?delete=<?= $row['id'] ?>" 
                                                   onclick="return confirm('Delete this category?')" 
                                                   class="text-red-600 hover:text-red-900">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8">
            <a href="admin.php" class="flex items-center text-green-500 hover:text-green-600 font-medium">
                <i class="fas fa-arrow-left mr-2"></i>
                Back to Admin Dashboard
            </a>
        </div>
    </div>

    <footer class="bg-white border-t border-gray-200 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="text-center text-sm text-gray-500">
                <p>© 2025 E<span class="text-green-500">Grocery</span> Admin Dashboard. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>
