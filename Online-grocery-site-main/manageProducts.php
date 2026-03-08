<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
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
    $deleteId = intval($_GET['delete']);

    $conn->query("DELETE FROM cart WHERE product_id = $deleteId");
    $conn->query("DELETE FROM wishlist WHERE product_id = $deleteId");
    $conn->query("DELETE FROM order_items WHERE product_id = $deleteId");
    $conn->query("DELETE FROM product_attributes WHERE product_id = $deleteId");
    $conn->query("DELETE FROM product_images WHERE product_id = $deleteId");
    $conn->query("DELETE FROM reviews WHERE product_id = $deleteId");
    $conn->query("DELETE FROM product_categories WHERE product_id = $deleteId");

    $conn->query("DELETE FROM products WHERE id = $deleteId");

    header("Location: manageProducts.php");
    exit;
}


$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';

$whereClauses = [];
if ($search !== '') $whereClauses[] = "products.name LIKE '%" . $conn->real_escape_string($search) . "%'";
if ($category !== '') $whereClauses[] = "categories.name = '" . $conn->real_escape_string($category) . "'";
if ($status !== '') $whereClauses[] = "products.status = '" . $conn->real_escape_string($status) . "'";
$whereSQL = $whereClauses ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

$result = $conn->query("
    SELECT products.id, products.name, price, stock_count, status,
           GROUP_CONCAT(categories.name SEPARATOR ', ') AS category
    FROM products
    LEFT JOIN product_categories ON products.id = product_categories.product_id
    LEFT JOIN categories ON product_categories.category_id = categories.id
    $whereSQL
    GROUP BY products.id
");

$catOptions = $conn->query("SELECT DISTINCT name FROM categories");

$categoryCounts = [];
$catQuery = $conn->query("
    SELECT categories.name AS category, COUNT(products.id) AS product_count
    FROM categories
    LEFT JOIN product_categories ON categories.id = product_categories.category_id
    LEFT JOIN products ON product_categories.product_id = products.id
    GROUP BY categories.id
");

while ($row = $catQuery->fetch_assoc()) {
    $categoryCounts[] = $row;
}


$totalProducts = $conn->query("SELECT COUNT(*) FROM products")->fetch_row()[0];
$activeProducts = $conn->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetch_row()[0];
$lowStock = $conn->query("SELECT COUNT(*) FROM products WHERE stock_count < 10")->fetch_row()[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Manage Products - EGrocery Admin</title>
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
            <h1 class="text-2xl font-bold text-gray-900">Product <span class="text-green-500">Management</span></h1>
            <p class="mt-1 text-sm text-gray-500">Add, edit and manage products across the platform</p>
        </div>

        <div class="flex justify-between items-center mb-6">
            <div></div>
            <div class="space-x-3">
                <a href="addProduct.php" class="px-4 py-2 text-sm font-medium text-white bg-green-500 rounded-md hover:bg-green-600">Add Product</a>
                <a href="admin.php" class="flex items-center text-green-500 hover:text-green-600 font-medium">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to Admin Dashboard
                </a>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl p-6 shadow-sm">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-50">
                        <i class="fas fa-box text-blue-500"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-blue-500">Total Products</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= $totalProducts ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl p-6 shadow-sm">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-50">
                        <i class="fas fa-check-circle text-green-500"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-green-500">Active Products</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= $activeProducts ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl p-6 shadow-sm">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-red-50">
                        <i class="fas fa-exclamation-triangle text-red-500"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-red-500">Low Stock</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= $lowStock ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 mb-8">
            <form method="GET" class="flex flex-col sm:flex-row gap-4">
                <div class="flex-1">
                    <div class="relative">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500" 
                               placeholder="Search products...">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                    </div>
                </div>
                <select name="category" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-green-500 focus:border-green-500">
                    <option value="">All Categories</option>
                    <?php while ($row = $catOptions->fetch_assoc()): ?>
                        <option value="<?= $row['name'] ?>" <?= $row['name'] === $category ? 'selected' : '' ?>><?= $row['name'] ?></option>
                    <?php endwhile; ?>
                </select>
                <select name="status" class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-green-500 focus:border-green-500">
                    <option value="">All Status</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    <option value="sale" <?= $status === 'sale' ? 'selected' : '' ?>>On Sale</option>
                </select>
                <button type="submit" class="bg-green-500 text-white px-6 py-2 rounded-lg hover:bg-green-600 transition-colors">
                    Apply Filters
                </button>
            </form>
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Categories</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($row['name']) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">$<?= number_format($row['price'], 2) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-500"><?= $row['stock_count'] ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($row['status'] == 'active') : ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                <?php elseif ($row['status'] == 'sale') : ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">On Sale</span>
                                <?php else : ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-500"><?= htmlspecialchars($row['category']) ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <a href="editProduct.php?id=<?= $row['id'] ?>" class="text-green-600 hover:text-green-900 mr-3">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?delete=<?= $row['id'] ?>" 
                                   onclick="return confirm('Are you sure?')"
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
</body>
</html>