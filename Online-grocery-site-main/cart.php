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
$user_id = $_SESSION['userid'];

if (isset($_GET['remove'])) {
    $pid = intval($_GET['remove']);
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $pid);
    $stmt->execute();
    header("Location: Cart.php");
    exit();
}

if (isset($_GET['cart_to_wishlist'])) {
    $pid = intval($_GET['cart_to_wishlist']);
    $conn->query("DELETE FROM cart WHERE user_id=$user_id AND product_id=$pid");
    $check = $conn->query("SELECT * FROM wishlist WHERE user_id=$user_id AND product_id=$pid");
    if ($check->num_rows === 0) {
        $conn->query("INSERT INTO wishlist (user_id, product_id) VALUES ($user_id, $pid)");
    }
    header("Location: Cart.php");
    exit();
}

if (isset($_GET['wishlist_to_cart'])) {
    $pid = intval($_GET['wishlist_to_cart']);
    $conn->query("DELETE FROM wishlist WHERE user_id=$user_id AND product_id=$pid");
    $check = $conn->query("SELECT * FROM cart WHERE user_id=$user_id AND product_id=$pid");
    if ($check->num_rows === 0) {
        $conn->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $pid, 1)");
    }
    header("Location: Cart.php");
    exit();
}


if (isset($_GET['change_qty'])) {
    $pid = intval($_GET['product_id']);
    $action = $_GET['change_qty'];

    if ($action === "inc") {
        $conn->query("UPDATE cart SET quantity = quantity + 1 WHERE user_id = $user_id AND product_id = $pid");
    } elseif ($action === "dec") {
        $conn->query("UPDATE cart SET quantity = GREATEST(1, quantity - 1) WHERE user_id = $user_id AND product_id = $pid");
    }

    header("Location: Cart.php");
    exit();
}


$discount = 0;
if (isset($_POST['apply_coupon'])) {
    $coupon_code = $_POST['coupon_code'];
    $couponQuery = $conn->query("
        SELECT * FROM coupons
        WHERE code = '$coupon_code'
        AND status = 'active'
        AND valid_from <= CURDATE()
        AND valid_until >= CURDATE()
        AND usage_limit > 0
    ");
    if ($couponQuery->num_rows > 0) {
        $coupon = $couponQuery->fetch_assoc();
        $discount = $coupon['discount_percentage'];
    } else {
        $error_message = "Invalid or expired coupon.";
    }
}

$cartQuery = $conn->query("
    SELECT p.id, p.name, p.price, p.image, c.quantity 
    FROM cart c 
    JOIN products p ON p.id = c.product_id 
    WHERE c.user_id = $user_id
");

$wishlistQuery = null;
if ($user_id) {
    $wishlistQuery = $conn->query("
        SELECT p.id, p.name, p.price, p.image
        FROM wishlist w
        JOIN products p ON p.id = w.product_id
        WHERE w.user_id = $user_id
    ");
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>My Cart</title>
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
        }
        .cart-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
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
        <li><a href="cart.php" class="bg-green-700 px-3 py-1 rounded transition font-semibold">My Cart</a></li>
        <li><a href="orders.php" class="hover:bg-green-700 px-3 py-1 rounded transition">My Orders</a></li>
        <li><a href="userUpdate.php" class="hover:bg-green-700 px-3 py-1 rounded transition">My Account</a></li>
        <li><a href="logout.php" class="hover:bg-green-700 px-3 py-1 rounded transition">Logout</a></li>
    </ul>
</div>

<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-green-200">
        <h1 class="text-3xl font-bold text-gray-800 p-6 border-b border-green-200 flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-green-600 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            My Shopping Cart
        </h1>

        <?php if ($cartQuery->num_rows > 0): ?>
        <form method="POST">
            <div class="divide-y divide-green-100">
                <?php $grandTotal = 0; ?>
                <?php while ($row = $cartQuery->fetch_assoc()): ?>
                    <?php $total = $row['price'] * $row['quantity']; $grandTotal += $total; ?>
                    <div class="p-6 cart-item transition duration-300 hover:bg-green-50">
                        <div class="flex flex-col md:flex-row items-start md:items-center">
                            <div class="w-full md:w-1/4 mb-4 md:mb-0">
                                <img src="uploads/<?= htmlspecialchars($row['image']) ?>" alt="Product Image" class="h-32 w-full object-contain rounded-lg">
                            </div>
                            <div class="w-full md:w-3/4 md:pl-6">
                                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                                    <div class="mb-4 md:mb-0">
                                        <h3 class="text-xl font-semibold text-green-700"><?= htmlspecialchars($row['name']) ?></h3>
                                        <p class="text-green-600 font-bold mt-1">₹<?= number_format($row['price'], 2) ?></p>
                                    </div>
                                    
                                    <div class="flex items-center space-x-4">
                                        <div class="flex items-center border border-green-300 rounded-lg">
                                            <a href="?change_qty=dec&product_id=<?= $row['id'] ?>" class="px-3 py-1 text-gray-600 hover:bg-green-100 rounded-l-lg">-</a>
                                            <span class="px-4 py-1"><?= $row['quantity'] ?></span>
                                            <a href="?change_qty=inc&product_id=<?= $row['id'] ?>" class="px-3 py-1 text-gray-600 hover:bg-green-100 rounded-r-lg">+</a>
                                        </div>
                                        <p class="font-bold">₹<?= number_format($total, 2) ?></p>
                                    </div>
                                </div>
                                
                                <div class="flex space-x-4 mt-4">
                                    <a href="?remove=<?= $row['id'] ?>" class="text-red-600 hover:text-red-800 flex items-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                        Remove
                                    </a>
                                    <a href="?cart_to_wishlist=<?= $row['id'] ?>" class="text-blue-600 hover:text-blue-800 flex items-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                        </svg>
                                        Move to Wishlist
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
                
                <div class="p-6 bg-green-50">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                        <div class="mb-4 md:mb-0">
                            <label for="coupon_code" class="block text-sm font-medium text-gray-700 mb-1">Coupon Code</label>
                            <div class="flex">
                                <input type="text" name="coupon_code" id="coupon_code" class="px-4 py-2 border border-green-300 rounded-l-lg w-full" placeholder="Enter coupon code">
                                <button type="submit" name="apply_coupon" class="bg-green-600 text-white px-4 py-2 rounded-r-lg hover:bg-green-700">Apply</button>
                            </div>
                            <?php if (isset($error_message)): ?>
                                <p class="text-red-600 text-sm mt-1"><?= $error_message ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="text-right">
                            <?php if ($discount > 0): ?>
                                <p class="text-sm text-gray-600">Discount: <span class="font-bold text-green-600"><?= $discount ?>%</span></p>
                                <p class="text-sm text-gray-600 line-through">Original Total: ₹<?= number_format($grandTotal, 2) ?></p>
                                <p class="text-xl font-bold text-green-700">Discounted Total: ₹<?= number_format($grandTotal * (1 - $discount / 100), 2) ?></p>
                            <?php else: ?>
                                <p class="text-xl font-bold text-green-700">Total: ₹<?= number_format($grandTotal, 2) ?></p>
                            <?php endif; ?>
                            <button type="submit" name="place_order" class="mt-4 bg-green-600 text-white px-8 py-3 rounded-lg hover:bg-green-700 font-bold text-lg shadow-md hover:shadow-lg transition duration-300">
                                Place Order
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        <?php else: ?>
            <div class="p-8 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <h3 class="text-xl font-medium text-gray-700 mt-4">Your cart is empty</h3>
                <p class="text-gray-500 mt-2">Start shopping to add items to your cart</p>
                <a href="categories.php" class="inline-block mt-4 bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700">Browse Products</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-green-200 mt-8">
        <h2 class="text-2xl font-bold text-gray-800 p-6 border-b border-green-200 flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-600 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
            </svg>
            My Wishlist
        </h2>
        
        <?php if ($wishlistQuery && $wishlistQuery->num_rows > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 p-6">
                <?php while ($wishlistItem = $wishlistQuery->fetch_assoc()): ?>
                    <div class="border border-green-200 rounded-lg p-4 hover:shadow-md transition duration-300">
                        <div class="flex items-start">
                            <img src="uploads/<?= htmlspecialchars($wishlistItem['image']) ?>" alt="Product Image" class="h-16 w-16 object-cover rounded mr-4">
                            <div class="flex-1">
                                <h3 class="font-semibold text-green-700"><?= htmlspecialchars($wishlistItem['name']) ?></h3>
                                <p class="text-green-600 font-bold mt-1">₹<?= number_format($wishlistItem['price'], 2) ?></p>
                                <div class="flex space-x-3 mt-2">
                                    <a href="?wishlist_to_cart=<?= $wishlistItem['id'] ?>" class="text-sm text-blue-600 hover:text-blue-800 flex items-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                        </svg>
                                        Add to Cart
                                    </a>
                                    <a href="?remove=<?= $wishlistItem['id'] ?>" class="text-sm text-red-600 hover:text-red-800 flex items-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                        Remove
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="p-8 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                </svg>
                <h3 class="text-xl font-medium text-gray-700 mt-4">Your wishlist is empty</h3>
                <p class="text-gray-500 mt-2">Add products you love to your wishlist</p>
                <a href="categories.php" class="inline-block mt-4 bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700">Browse Products</a>
            </div>
        <?php endif; ?>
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