<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "EGrocery";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$categories = [];
$categoryQuery = $conn->query("SELECT id, name FROM categories");
while ($cat = $categoryQuery->fetch_assoc()) {
    $categories[] = $cat;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $brand = trim($_POST['brand']);
    $weight = trim($_POST['weight']);
    $dimensions = trim($_POST['dimensions']);
    $discount = floatval($_POST['discount']);
    $sku = trim($_POST['sku']);
    $status = $_POST['status'];
    $category_ids = $_POST['categories'] ?? [];

    $imageTmp = $_FILES['image']['tmp_name'];
    $imageExt = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $newImageName = $sku . '.' . $imageExt;
    $targetDir = "uploads/";
    $targetFile = $targetDir . $newImageName;

    if (move_uploaded_file($imageTmp, $targetFile)) {
        $stmt = $conn->prepare("INSERT INTO products (name, description, price, stock_count, image, created_at, updated_at, status, weight, dimensions, brand, discount, sku) VALUES (?, ?, ?, ?, ?, NOW(), NOW(), ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdisssdsds", $name, $description, $price, $stock, $newImageName, $status, $weight, $dimensions, $brand, $discount, $sku);

        if ($stmt->execute()) {
            $product_id = $stmt->insert_id;

            foreach ($category_ids as $catid) {
                $catStmt = $conn->prepare("INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)");
                $catStmt->bind_param("ii", $product_id, $catid);
                $catStmt->execute();
                $catStmt->close();
            }

            $message = "Product added successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $message = "Failed to upload image.";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Add Product - EGrocery Admin</title>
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
                        <a href="#" class="text-gray-500 hover:text-green-500 px-3 py-2 text-sm font-medium">Home</a>
                        <a href="#" class="text-green-500 border-b-2 border-green-500 px-3 py-2 text-sm font-medium">Products</a>
                        <a href="#" class="text-gray-500 hover:text-green-500 px-3 py-2 text-sm font-medium">Categories</a>
                        <a href="#" class="text-gray-500 hover:text-green-500 px-3 py-2 text-sm font-medium">Users</a>
                        <a href="#" class="text-gray-500 hover:text-green-500 px-3 py-2 text-sm font-medium">Settings</a>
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
            <h1 class="text-2xl font-bold text-gray-900">Add <span class="text-green-500">Product</span></h1>
            <p class="mt-1 text-sm text-gray-500">Create a new product for your store</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden max-w-3xl mx-auto">
            <div class="p-6">
                <div class="flex items-center mb-6">
                    <div class="p-3 rounded-full bg-green-50">
                        <i class="fas fa-plus text-green-500"></i>
                    </div>
                    <h2 class="text-xl font-semibold ml-4 text-gray-900">Add Product</h2>
                </div>

                <?php if ($message): ?>
                    <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 mb-6 rounded-md" role="alert">
                        <p><?= $message ?></p>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" action="addProduct.php" class="space-y-6">
                    <div class="space-y-2">
                        <label class="block text-gray-700 font-medium">Name:</label>
                        <input type="text" name="name" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>

                    <div class="space-y-2">
                        <label class="block text-gray-700 font-medium">Description:</label>
                        <textarea name="description" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500 h-32"></textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-gray-700 font-medium">Price:</label>
                            <input type="number" step="0.01" name="price" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        <div class="space-y-2">
                            <label class="block text-gray-700 font-medium">Stock Count:</label>
                            <input type="number" name="stock" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-gray-700 font-medium">Brand:</label>
                            <input type="text" name="brand" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        <div class="space-y-2">
                            <label class="block text-gray-700 font-medium">Weight:</label>
                            <input type="text" name="weight" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-gray-700 font-medium">Dimensions:</label>
                            <input type="text" name="dimensions" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        <div class="space-y-2">
                            <label class="block text-gray-700 font-medium">Discount (%):</label>
                            <input type="number" step="0.01" name="discount" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-gray-700 font-medium">SKU:</label>
                            <input type="text" name="sku" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        <div class="space-y-2">
                            <label class="block text-gray-700 font-medium">Status:</label>
                            <select name="status" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-gray-700 font-medium">Categories:</label>
                        <div class="bg-gray-50 p-4 rounded-lg border border-gray-300 max-h-48 overflow-y-auto">
                            <?php foreach ($categories as $cat): ?>
                                <label class="flex items-center space-x-2 py-1">
                                    <input type="checkbox" name="categories[]" value="<?= $cat['id'] ?>" class="rounded text-green-600 focus:ring-green-500">
                                    <span><?= htmlspecialchars($cat['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-gray-700 font-medium">Image:</label>
                        <input type="file" name="image" accept="image/*" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                    </div>
                    
                    <div class="flex items-center justify-between pt-4">
                        <a href="admin.php" class="flex items-center text-green-500 hover:text-green-600 font-medium">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Back to Admin Dashboard
                        </a>
                        <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-medium transition-colors">
                            Add Product
                        </button>
                    </div>
                </form>
            </div>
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