<?php
require_once 'session_helper.php';
start_session_if_not_started();

if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "EGrocery";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['userid'];
$msg = "";
$msgType = "";

$stmt = $conn->prepare("SELECT username, email, address_line1, address_line2, city, state, postal_code, country FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $newEmail = trim($_POST["email"]);
    $address1 = trim($_POST["address1"]);
    $address2 = trim($_POST["address2"]);
    $city     = trim($_POST["city"]);
    $state    = trim($_POST["state"]);
    $postal   = trim($_POST["postal"]);
    $country  = trim($_POST["country"]);

    if (!empty($newEmail)) {
        $stmt = $conn->prepare("UPDATE users SET email = ?, address_line1 = ?, address_line2 = ?, city = ?, state = ?, postal_code = ?, country = ? WHERE id = ?");
        $stmt->bind_param("sssssssi", $newEmail, $address1, $address2, $city, $state, $postal, $country, $user_id);

        if ($stmt->execute()) {
            $msg = "Profile updated successfully!";
            $msgType = "success";
            $user['email'] = $newEmail;
            $user['address_line1'] = $address1;
            $user['address_line2'] = $address2;
            $user['city'] = $city;
            $user['state'] = $state;
            $user['postal_code'] = $postal;
            $user['country'] = $country;
        } else {
            $msg = "Error updating profile.";
            $msgType = "error";
        }
        $stmt->close();
    } else {
        $msg = "Please fill in all required fields.";
        $msgType = "error";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Update Profile - EcoShop</title>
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
        .form-input:focus {
            box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.2);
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
        <li><a href="userUpdate.php" class="bg-green-700 px-3 py-1 rounded transition font-semibold">My Account</a></li>
        <li><a href="logout.php" class="hover:bg-green-700 px-3 py-1 rounded transition">Logout</a></li>
    </ul>
</div>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        <div class="flex items-center mb-6">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-green-600 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            <h1 class="text-3xl font-bold text-gray-800">Update Your Profile</h1>
        </div>

        <?php if ($msg): ?>
            <div class="mb-6 p-4 rounded-lg border <?= $msgType === 'success' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700' ?> flex items-start">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $msgType === 'success' ? 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' : 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z' ?>" />
                </svg>
                <div><?= htmlspecialchars($msg) ?></div>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-green-200">
            <form method="POST" class="p-6 space-y-6">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                        <div class="relative">
                            <input type="text" value="<?= htmlspecialchars($user['username']) ?>" disabled
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-600">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required
                                   class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-t border-green-200 pt-6">
                    <div class="flex items-center mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-600 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <h3 class="text-lg font-semibold text-gray-800">Shipping Address</h3>
                    </div>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Address Line 1</label>
                            <input type="text" name="address1" value="<?= htmlspecialchars($user['address_line1']) ?>"
                                   class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Address Line 2</label>
                            <input type="text" name="address2" value="<?= htmlspecialchars($user['address_line2']) ?>"
                                   class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">City</label>
                                <input type="text" name="city" value="<?= htmlspecialchars($user['city']) ?>"
                                       class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">State</label>
                                <input type="text" name="state" value="<?= htmlspecialchars($user['state']) ?>"
                                       class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Postal Code</label>
                                <input type="text" name="postal" value="<?= htmlspecialchars($user['postal_code']) ?>"
                                       class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Country</label>
                                <input type="text" name="country" value="<?= htmlspecialchars($user['country']) ?>"
                                       class="form-input w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <a href="dashboard.php" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition duration-300">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium transition duration-300 flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Update Profile
                    </button>
                </div>
            </form>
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
<?php $conn->close(); ?>
