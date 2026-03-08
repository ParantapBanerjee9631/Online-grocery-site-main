<?php
require_once 'session_helper.php';
start_session_if_not_started();

if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['userid'];

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "EGrocery";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$stmt = $conn->prepare("SELECT address_line1, address_line2, city, state, postal_code, country FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($line1, $line2, $city, $state, $postal, $country);
$stmt->fetch();
$stmt->close();

$sql = "SELECT o.id, o.order_date, o.total_amount, o.status
        FROM orders o
        WHERE o.user_id = ?
        ORDER BY o.order_date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Orders</title>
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
        .order-card:hover {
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
        <li><a href="cart.php" class="hover:bg-green-700 px-3 py-1 rounded transition">My Cart</a></li>
        <li><a href="orders.php" class="bg-green-700 px-3 py-1 rounded transition font-semibold">My Orders</a></li>
        <li><a href="userUpdate.php" class="hover:bg-green-700 px-3 py-1 rounded transition">My Account</a></li>
        <li><a href="logout.php" class="hover:bg-green-700 px-3 py-1 rounded transition">Logout</a></li>
    </ul>
</div>

<div class="container mx-auto px-4 py-8">
    <div class="flex items-center mb-6">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-green-600 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
        </svg>
        <h1 class="text-3xl font-bold text-gray-800">My Orders</h1>
    </div>

    <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-green-200 mb-8">
        <div class="p-6">
            <div class="flex justify-between items-start">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Shipping Address</h3>
                    <address class="text-gray-600 not-italic">
                        <?= htmlspecialchars($line1) ?><br>
                        <?= htmlspecialchars($line2) ?><br>
                        <?= htmlspecialchars($city) ?>, <?= htmlspecialchars($state) ?> - <?= htmlspecialchars($postal) ?><br>
                        <?= htmlspecialchars($country) ?>
                    </address>
                </div>
                <a href="userUpdate.php" class="text-green-600 hover:text-green-800 flex items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    Update Address
                </a>
            </div>
        </div>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <div class="space-y-6">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-green-200 order-card transition duration-300">
                    <div class="p-6 border-b border-green-200">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                            <div class="mb-4 md:mb-0">
                                <h3 class="text-lg font-semibold text-gray-800">
                                    Order #<?= $row['id'] ?>
                                    <span class="ml-3 px-3 py-1 text-xs font-semibold rounded-full 
                                        <?php
                                        switch($row['status']) {
                                            case 'pending':
                                                echo 'bg-yellow-100 text-yellow-800';
                                                break;
                                            case 'shipped':
                                                echo 'bg-blue-100 text-blue-800';
                                                break;
                                            case 'completed':
                                                echo 'bg-green-100 text-green-800';
                                                break;
                                            case 'cancelled':
                                                echo 'bg-red-100 text-red-800';
                                                break;
                                            default:
                                                echo 'bg-gray-100 text-gray-800';
                                        }
                                        ?>">
                                        <?= ucfirst($row['status']) ?>
                                    </span>
                                </h3>
                                <p class="text-gray-500 text-sm mt-1">
                                    Ordered on <?= date('F j, Y', strtotime($row['order_date'])) ?>
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-lg font-bold text-green-600">
                                    ₹<?= number_format($row['total_amount'], 2) ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <h4 class="font-medium text-gray-700 mb-3">Order Details</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <div class="border border-green-200 rounded-lg p-4">
                                <h5 class="font-medium text-gray-600 mb-2">Payment Method</h5>
                                <p class="text-gray-800">Credit Card</p>
                            </div>
                            <div class="border border-green-200 rounded-lg p-4">
                                <h5 class="font-medium text-gray-600 mb-2">Delivery Method</h5>
                                <p class="text-gray-800">Standard Shipping</p>
                            </div>
                            <div class="border border-green-200 rounded-lg p-4">
                                <h5 class="font-medium text-gray-600 mb-2">Estimated Delivery</h5>
                                <p class="text-gray-800">
                                    <?= date('F j, Y', strtotime($row['order_date'] . ' + 5 days')) ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="mt-6">
                            <a href="orderDetails.php?id=<?= $row['id'] ?>" class="text-green-600 hover:text-green-800 flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                View Order Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-green-200 p-8 text-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
            <h3 class="text-xl font-medium text-gray-700 mt-4">No orders found</h3>
            <p class="text-gray-500 mt-2">Your order history is currently empty</p>
            <a href="categories.php" class="inline-block mt-4 bg-green-600 text-white px-6 py-2 rounded-md hover:bg-green-700">Start Shopping</a>
        </div>
    <?php endif; ?>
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
<?php $conn->close(); ?>
