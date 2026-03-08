<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "EGrocery";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$searchQuery = "";
$results = [];

if ($_SERVER["REQUEST_METHOD"] == "GET" && !empty($_GET['q'])) {
    $searchQuery = trim($_GET['q']);
    $likeQuery = "%" . $searchQuery . "%";

    $stmt = $conn->prepare("
        SELECT DISTINCT p.* 
        FROM products p
        LEFT JOIN product_categories pc ON p.id = pc.product_id
        WHERE p.status = 'active' AND p.name LIKE ?
    ");
    $stmt->bind_param("s", $likeQuery);
    $stmt->execute();
    $results = $stmt->get_result();
}
?><!DOCTYPE html>
<html>
<head>
    <title>Search Results - EcoShop</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="bg-gray-50">

<!-- Header -->
<div class="bg-green-600 text-white px-6 py-4 flex flex-col md:flex-row justify-between items-center shadow-md sticky top-0 z-40">
    <h2 class="text-lg font-semibold mb-2 md:mb-0">Search Results</h2>

    <form method="GET" action="searchResults.php" class="flex items-center w-full md:w-auto my-2 md:my-0">
        <input type="text" name="q" placeholder="Search products..." value="<?= htmlspecialchars($searchQuery) ?>" 
            class="px-4 py-2 rounded-l-lg text-gray-800 focus:outline-none focus:ring-2 focus:ring-green-500 w-full md:w-64">
        <button type="submit" 
            class="bg-green-700 text-white px-4 py-2 rounded-r-lg hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-500">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </button>
    </form>

    <nav class="flex flex-wrap justify-center gap-2 md:gap-4 mt-2 md:mt-0">
        <a href="dashboard.php" class="hover:bg-green-700 px-3 py-1 rounded transition flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            Dashboard
        </a>
        <a href="categories.php" class="hover:bg-green-700 px-3 py-1 rounded transition flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            Browse Products
        </a>
        <a href="cart.php" class="hover:bg-green-700 px-3 py-1 rounded transition flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            My Cart
        </a>
    </nav>
</div>

<!-- Main Content -->
<div class="container mx-auto px-4 py-8">
    <?php if (!empty($searchQuery)): ?>
        <?php if ($results && $results->num_rows > 0): ?>
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-green-800 mb-2">Search Results for "<?= htmlspecialchars($searchQuery) ?>"</h2>
                <p class="text-gray-600">Found <?= $results->num_rows ?> matching products</p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php while ($row = $results->fetch_assoc()): ?>
                    <div class="product-card bg-white border border-green-200 rounded-lg shadow-md hover:shadow-lg transition-all duration-300 p-4 relative">
                        <?php if ($row['discount'] > 0): ?>
                            <span class="absolute top-2 left-2 bg-yellow-500 text-white text-xs font-bold px-2 py-1 rounded">
                                <?= $row['discount'] ?>% OFF
                            </span>
                        <?php endif; ?>
                        
                        <form method="POST" class="absolute top-2 right-2 z-10">
                            <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                            <input type="hidden" name="add_to_wishlist" value="1">
                            <button type="submit" class="bg-green-600 p-1.5 rounded-full hover:bg-green-700 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="w-4 h-4">
                                    <path d="M12 .587l3.668 7.571L24 9.748l-6 5.854L19.335 24 12 19.897 4.665 24 6 15.602 0 9.748l8.332-1.59z"/>
                                </svg>
                            </button>
                        </form>
                        
                        <a href="productDetails.php?id=<?= $row['id'] ?>" class="block h-48 mb-4">
                            <img src="uploads/<?= htmlspecialchars($row['image']) ?>" 
                                 class="h-full w-full object-contain" 
                                 alt="<?= htmlspecialchars($row['name']) ?>">
                        </a>
                        
                        <div>
                            <h3 class="text-green-700 font-semibold"><?= htmlspecialchars($row['name']) ?></h3>
                            <div class="flex items-center my-2">
                                <?php if ($row['discount'] > 0): ?>
                                    <span class="text-green-600 font-bold mr-2">
                                        ₹<?= number_format($row['price'] * (1 - $row['discount'] / 100), 2) ?>
                                    </span>
                                    <span class="text-gray-400 text-sm line-through">
                                        ₹<?= number_format($row['price'], 2) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-green-600 font-bold">₹<?= number_format($row['price'], 2) ?></span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs text-gray-500 mb-3">
                                <?php if ($row['stock_count'] > 10): ?>
                                    <span class="text-green-500">In Stock</span>
                                <?php elseif ($row['stock_count'] > 0): ?>
                                    <span class="text-yellow-500">Only <?= $row['stock_count'] ?> left</span>
                                <?php else: ?>
                                    <span class="text-red-500">Out of Stock</span>
                                <?php endif; ?>
                            </p>
                            
                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                <button type="submit" name="add_to_cart" 
                                        class="w-full bg-green-600 text-white py-2 rounded hover:bg-green-700 transition flex items-center justify-center"
                                        <?= $row['stock_count'] <= 0 ? 'disabled' : '' ?>>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    Add to Cart
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-lg shadow-md p-8 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h3 class="text-xl font-medium text-gray-700 mt-4">No results found for "<?= htmlspecialchars($searchQuery) ?>"</h3>
                <p class="text-gray-500 mt-2">Try different keywords or browse our categories</p>
                <a href="categories.php" class="inline-block mt-4 bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition">
                    Browse Products
                </a>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="bg-white rounded-lg shadow-md p-8 text-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
            </svg>
            <h3 class="text-xl font-medium text-gray-700 mt-4">Enter a search term</h3>
            <p class="text-gray-500 mt-2">Search for products using the search bar above</p>
        </div>
    <?php endif; ?>

    <div class="mt-8 text-center">
        <a href="dashboard.php" class="inline-flex items-center text-green-700 hover:text-green-800 font-medium">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd" />
            </svg>
            Back to Dashboard
        </a>
    </div>
</div>

<!-- Footer -->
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

<script>
    function toggleWishlist(button, productId) {
        const svg = button.querySelector('svg');
        const currentFill = svg.getAttribute('fill');
        
        if (currentFill === 'white') {
            svg.setAttribute('fill', '#facc15');
            addToWishlist(productId);
        } else {
            svg.setAttribute('fill', 'white');
            removeFromWishlist(productId);
        }
    }

    function addToWishlist(productId) {
        fetch('addToWishlist.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }

    function removeFromWishlist(productId) {
        fetch('removeFromWishlist.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }

    function addToCart(productId) {
        fetch('addToCart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }
</script>
</body>
</html>

<?php if (isset($stmt)) $stmt->close(); $conn->close(); ?>
