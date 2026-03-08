<?php
require_once 'session_helper.php';
start_session_if_not_started();

$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "EGrocery";
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$query = "
    SELECT c.*, COUNT(pc.product_id) as product_count 
    FROM categories c
    LEFT JOIN product_categories pc ON c.id = pc.category_id
    GROUP BY c.id
    ORDER BY c.name ASC
";
$categories = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

$selected_category = isset($_GET['category']) ? $_GET['category'] : null;

$products = [];
if ($selected_category) {
    $stmt = $conn->prepare("
        SELECT p.* 
        FROM products p
        JOIN product_categories pc ON p.id = pc.product_id
        JOIN categories c ON pc.category_id = c.id
        WHERE c.name = ? AND p.status = 'active'
    ");
    $stmt->bind_param("s", $selected_category);
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Categories - EcoShop</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-image: 
                url('https://www.transparenttextures.com/patterns/food.png'),
                linear-gradient(135deg, #e6fffa, #f0fff4, #fffaf0);
            background-repeat: repeat, no-repeat;
            background-size: auto, cover;
            background-attachment: fixed;
            position: relative;
            overflow-x: hidden;
        }
    </style>
</head>
<body class="bg-gray-50">

<div class="bg-green-600 text-white px-6 py-4 flex justify-between items-center shadow-md">
    <h2 class="text-lg font-semibold">Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>

    <form method="GET" action="searchResults.php" class="flex items-center space-x-2">
        <input type="text" name="q" placeholder="Search products..." class="px-4 py-2 rounded-md text-gray-800 focus:outline-none focus:ring-2 focus:ring-green-500 w-64" />
        <input type="submit" value="Search" class="bg-green-700 text-white px-6 py-2 rounded-md hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-500 cursor-pointer" />
    </form>

    <ul class="flex space-x-6">
        <li><a href="categories.php" class="hover:bg-green-700 px-3 py-1 rounded transition">Categories</a></li>
        <li><a href="userWishlist.php" class="hover:bg-green-700 px-3 py-1 rounded transition">My Wishlist</a></li>
        <li><a href="cart.php" class="hover:bg-green-700 px-3 py-1 rounded transition">My Cart</a></li>
        <li><a href="orders.php" class="hover:bg-green-700 px-3 py-1 rounded transition">My Orders</a></li>
        <li><a href="userUpdate.php" class="hover:bg-green-700 px-3 py-1 rounded transition">My Account</a></li>
        <li><a href="logout.php" class="hover:bg-green-700 px-3 py-1 rounded transition">Logout</a></li>
    </ul>
</div>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-8">Categories</h1>
    
    <div class="flex px-4 mt-6 gap-4">
        <div class="w-full md:w-1/4 bg-white p-4 border border-green-200 rounded shadow overflow-y-auto text-sm sticky top-0" style="max-height: 900px;">
            <h2 class="text-xl font-semibold mb-4 text-green-700">Browse Categories</h2>
            <ul class="space-y-2">
                <?php foreach ($categories as $category): ?>
                    <li>
                        <a href="?category=<?= urlencode($category['name']) ?>" 
                           class="block px-4 py-2 rounded-lg <?= $selected_category === $category['name'] ? 'bg-green-600 text-white' : 'hover:bg-green-100' ?>">
                            <?= htmlspecialchars($category['name']) ?>
                            <span class="float-right text-sm <?= $selected_category === $category['name'] ? 'text-white' : 'text-gray-500' ?>">
                                (<?= $category['product_count'] ?>)
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="w-full md:w-3/4">
            <?php if ($selected_category): ?>
                <h2 class="text-2xl font-semibold mb-4 text-gray-800">
                    Products in <?= htmlspecialchars($selected_category) ?>
                </h2>
                <?php if (empty($products)): ?>
                    <p class="text-gray-500">No products found in this category.</p>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                        <?php foreach ($products as $product): ?>
                            <div class="block bg-white border border-green-300 rounded-lg shadow-lg hover:scale-105 hover:shadow-2xl transition-all duration-300 p-5 relative">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <input type="hidden" name="add_to_wishlist" value="1">
                                    <button type="submit" class="absolute top-2 right-2 bg-green-600 p-1.5 rounded-full hover:bg-green-700 z-10" title="Add to Wishlist">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="w-4 h-4 transition-colors duration-300">
                                            <path d="M12 .587l3.668 7.571L24 9.748l-6 5.854L19.335 24 12 19.897 4.665 24 6 15.602 0 9.748l8.332-1.59z"/>
                                        </svg>
                                    </button>
                                </form>
                                
                                <a href="productDetails.php?id=<?= $product['id'] ?>" class="relative h-48 block z-0">
                                    <img src="uploads/<?= htmlspecialchars($product['image']) ?>" 
                                         style="position: absolute; top: 50%; left: 50%; height: 100%; object-fit: cover; transform: translate(-50%, -50%); border-radius: 0.5rem;" 
                                         alt="<?= $product['name'] ?>">
                                </a>

                                <div class="mt-4 z-10">
                                    <h4 class="text-green-700 font-semibold text-xl"><?= htmlspecialchars($product['name']) ?>
                                        <br> Price: <span class="font-bold text-green-600"><?= number_format($product['price'], 2) ?></span>
                                    </h4>
                                    <p class="text-sm text-gray-600">Stock: <span class="font-bold"><?= $product['stock_count'] ?></span></p>
                                    <p class="text-sm text-gray-600">Discount: <span class="font-bold text-green-600"><?= $product['discount'] ?>%</span></p>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                        <button type="submit" name="add_to_cart" class="bottom-4 left-0 w-full bg-green-600 text-white px-4 py-2 rounded-full hover:bg-green-700 z-10">
                                            Add to Cart
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center text-gray-500 py-12">
                    <p class="text-lg">Please select a category to view products</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer class="bg-green-600 text-white py-8 mt-12">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
                <h3 class="text-lg font-bold mb-4">EcoShop</h3>
                <p class="text-sm">Your one-stop shop for sustainable and eco-friendly products.</p>
            </div>
            <div>
                <h3 class="text-lg font-bold mb-4">Quick Links</h3>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="hover:text-yellow-300">About Us</a></li>
                    <li><a href="#" class="hover:text-yellow-300">Contact</a></li>
                    <li><a href="#" class="hover:text-yellow-300">FAQs</a></li>
                    <li><a href="#" class="hover:text-yellow-300">Privacy Policy</a></li>
                </ul>
            </div>
            <div>
                <h3 class="text-lg font-bold mb-4">Categories</h3>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="hover:text-yellow-300">Electronics</a></li>
                    <li><a href="#" class="hover:text-yellow-300">Clothing</a></li>
                    <li><a href="#" class="hover:text-yellow-300">Home & Garden</a></li>
                    <li><a href="#" class="hover:text-yellow-300">Books</a></li>
                </ul>
            </div>
            <div>
                <h3 class="text-lg font-bold mb-4">Newsletter</h3>
                <p class="text-sm mb-2">Subscribe to get updates on new products and special offers.</p>
                <form class="flex">
                    <input type="email" placeholder="Your email" class="px-4 py-2 w-full rounded-l-lg text-gray-800">
                    <button type="submit" class="bg-yellow-500 hover:bg-yellow-600 px-4 py-2 rounded-r-lg transition duration-300">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
        <div class="border-t border-green-500 mt-8 pt-6 text-center">
            <p>© 2025 EcoShop. All rights reserved.</p>
        </div>
    </div>
</footer>
</body>
</html>