<?php
session_start();

if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}

$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "EGrocery";
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$categories = $conn->query("SELECT * FROM categories")->fetch_all(MYSQLI_ASSOC);
$brands = $conn->query("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand != ''")->fetch_all(MYSQLI_ASSOC);

$categoryFilter = $_GET['category'] ?? [];
$brandFilter = $_GET['brand'] ?? [];
$priceMin = $_GET['price_min'] ?? '';
$priceMax = $_GET['price_max'] ?? '';
$sort = $_GET['sort'] ?? '';

$query = "SELECT * FROM products";
$conditions = [];
$params = [];
$types = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_wishlist'])) {
    $user_id = $_SESSION['userid'];
    $product_id = (int)$_POST['product_id'];

    $stmt = $conn->prepare("SELECT * FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $user_id, $product_id);
        if ($stmt->execute()) {
            $_SESSION['wishlist_message'] = "Product added to wishlist!";
            $_SESSION['wishlist_status'] = "success";
        } else {
            $_SESSION['wishlist_message'] = "Failed to add product to wishlist. Please try again.";
            $_SESSION['wishlist_status'] = "failure";
        }
        $stmt->close();
    } else {
        $_SESSION['wishlist_message'] = "Product is already in your wishlist.";
        $_SESSION['wishlist_status'] = "failure";
    }

    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}



if (!empty($categoryFilter)) {
    $placeholders = implode(',', array_fill(0, count($categoryFilter), '?'));
    
    $conditions[] = "id IN (
        SELECT product_id 
        FROM product_categories 
        WHERE category_id IN (
            SELECT id 
            FROM categories 
            WHERE name IN ($placeholders)
        )
    )";
    
    $params = array_merge($params, $categoryFilter);
    
    $types .= str_repeat("s", count($categoryFilter));
}

if (!empty($brandFilter)) {
    $placeholders = implode(',', array_fill(0, count($brandFilter), '?'));
    $conditions[] = "brand IN ($placeholders)";
    $params = array_merge($params, $brandFilter);
    $types .= str_repeat("s", count($brandFilter));
}
if ($priceMin !== '') {
    $conditions[] = "price >= ?";
    $params[] = $priceMin;
    $types .= "d";
}
if ($priceMax !== '') {
    $conditions[] = "price <= ?";
    $params[] = $priceMax;
    $types .= "d";
}
if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

switch ($sort) {
    case "low":
        $query .= " ORDER BY price ASC";
        break;
    case "high":
        $query .= " ORDER BY price DESC";
        break;
    case "discount":
        $query .= " ORDER BY discount DESC";
        break;
    default:
        break;
}

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();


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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $user_id = $_SESSION['userid'];
    $product_id = (int)$_POST['product_id'];

    $stmt = $conn->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
        $stmt->bind_param("ii", $user_id, $product_id);
        if ($stmt->execute()) {
            $_SESSION['cart_message'] = "Product added to cart!";
            $_SESSION['cart_status'] = "success";
        } else {
            $_SESSION['cart_message'] = "Failed to add product to cart. Please try again.";
            $_SESSION['cart_status'] = "failure";
        }
        $stmt->close();
    } else {
        $stmt = $conn->prepare("UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        if ($stmt->execute()) {
            $_SESSION['cart_message'] = "Product quantity updated in cart.";
            $_SESSION['cart_status'] = "success";
        } else {
            $_SESSION['cart_message'] = "Failed to update cart. Please try again.";
            $_SESSION['cart_status'] = "failure";
        }
        $stmt->close();
    }

    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}


?>



<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <script>
        function toggleFilter(filterId, buttonId) {
            const filterSection = document.getElementById(filterId);
            const button = document.getElementById(buttonId);
            const arrowIcon = document.getElementById(buttonId + 'Arrow');

            if (filterSection.classList.contains('hidden')) {
                filterSection.classList.remove('hidden');
                arrowIcon.classList.remove('rotate-180');
            } else {
                filterSection.classList.add('hidden');
                arrowIcon.classList.add('rotate-180');
            }
        }
    </script>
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
 <div class="bg-green-600 text-white px-6 py-4 flex flex-col md:flex-row justify-between items-center shadow-md sticky top-0 z-40">
    <!-- Added eGrocery SVG Logo -->
    <div class="flex items-center mb-2 md:mb-0">
        <svg class="w-8 h-8 text-white mr-2" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
            <path d="M3 1a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 11.846 4.632 14 6.414 14H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 3H6.28l-.31-1.243A1 1 0 005 1H3zM16 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM6.5 18a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"/>
        </svg>
        <span class="text-xl font-bold">E<span class="text-green-200">Grocery</span></span>
    </div>

    <h2 class="text-lg font-semibold mb-2 md:mb-0">Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>

    <form method="GET" action="dashboard.php" class="flex items-center w-full md:w-auto my-2 md:my-0">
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
        <a href="categories.php" class="hover:bg-green-700 px-3 py-1 rounded transition flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            Categories
        </a>
        <a href="userWishlist.php" class="hover:bg-green-700 px-3 py-1 rounded transition flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
            </svg>
            Wishlist
        </a>
        <a href="cart.php" class="hover:bg-green-700 px-3 py-1 rounded transition flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            Cart
        </a>
        <a href="orders.php" class="hover:bg-green-700 px-3 py-1 rounded transition flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
            Orders
        </a>
        <a href="userUpdate.php" class="hover:bg-green-700 px-3 py-1 rounded transition flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
            Account
        </a>
        <a href="logout.php" class="hover:bg-green-700 px-3 py-1 rounded transition flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            Logout
        </a>
    </nav>
</div>
</div>
<div class="w-full h-[300px] bg-green-100 overflow-hidden relative" >
  <div class="scroll-container flex" style="animation: scrollChain 15s linear infinite;">
    <img src="img/1.jpg" class="h-80 w-auto object-contain mx-4 rounded-lg" alt="">
    <img src="img/2.jpg" class="h-80 w-auto object-contain mx-4 rounded-lg" alt="">
    <img src="img/3.jpg" class="h-80 w-auto object-contain mx-4 rounded-lg" alt="">

    <img src="img/1.jpg" class="h-80 w-auto object-contain mx-4 rounded-lg" alt="">
    <img src="img/2.jpg" class="h-80 w-auto object-contain mx-4 rounded-lg" alt="">
    <img src="img/3.jpg" class="h-80 w-auto object-contain mx-4 rounded-lg" alt="">
  </div>
</div>

<style>
@keyframes scrollChain {
  0%   { transform: translateX(0); }
  10%  { transform: translateX(-15%); }
  20%  { transform: translateX(-30%); }
  30%  { transform: translateX(-45%); }
  40%  { transform: translateX(-60%); }
  50%  { transform: translateX(-75%); }
  60%  { transform: translateX(-90%); }
  70%  { transform: translateX(-105%); }
  80%  { transform: translateX(-120%); }
  90%  { transform: translateX(-135%); }
  100% { transform: translateX(-150%); }
}
</style>


    <?php if (!empty($searchQuery)): ?>
        <?php if ($results && $results->num_rows > 0): ?>
            <ul>
            <?php while ($row = $results->fetch_assoc()): ?>
                <li>
                    <strong><?= htmlspecialchars($row['name']) ?></strong><br>
                    Price: $<?= htmlspecialchars($row['price']) ?><br>
                    <a href="productDetails.php?id=<?= $row['id'] ?>">View Details</a>
                </li>
            <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p>No products found matching your search.</p>
        <?php endif; ?>
    <?php endif; ?>
    <div class="absolute bottom-2 left-1/2 transform -translate-x-1/2 flex space-x-2">
        <template x-for="(img, index) in images" :key="index">
            <div @click="current = index"
                 :class="{'bg-green-500': current === index, 'bg-white': current !== index}"
                 class="w-3 h-3 rounded-full cursor-pointer border border-gray-300"></div>
        </template>
    </div>
</div>

<div class="flex px-4 mt-6 gap-4 ">

    <div class="w-full md:w-1/4 bg-white p-4 border border-green-200 rounded shadow overflow-y-auto text-sm sticky top-0" style="max-height: 900px;">
        <form method="GET" id="filterForm">

            <button type="button" id="toggleSortButton" class="text-green-700 font-bold mb-4 flex justify-between w-full" onclick="toggleFilter('sortSection', 'toggleSortButton')">
                <span>Sort By</span>
                <svg id="toggleSortButtonArrow" class="w-4 h-4 text-green-700 transform transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
            </button>
            <div id="sortSection" class="hidden">
                <select name="sort" class="w-full p-1 border border-green-300 rounded" onchange="document.getElementById('filterForm').submit()">
                    <option value="">-- Select --</option>
                    <option value="low" <?= $sort === 'low' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="high" <?= $sort === 'high' ? 'selected' : '' ?>>Price: High to Low</option>
                    <option value="discount" <?= $sort === 'discount' ? 'selected' : '' ?>>Most Discount</option>
                </select>
            </div>

            <button type="button" id="togglePriceButton" class="text-green-700 font-bold mb-4 mt-4 flex justify-between w-full" onclick="toggleFilter('priceSection', 'togglePriceButton')">
                <span>Price Range</span>
                <svg id="togglePriceButtonArrow" class="w-4 h-4 text-green-700 transform transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
            </button>
            <div id="priceSection" class="hidden">
                <input type="number" name="price_min" placeholder="Min" class="w-full mb-2 p-1 border border-green-300 rounded" value="<?= htmlspecialchars($priceMin) ?>" onchange="document.getElementById('filterForm').submit()">
                <input type="number" name="price_max" placeholder="Max" class="w-full mb-2 p-1 border border-green-300 rounded" value="<?= htmlspecialchars($priceMax) ?>" onchange="document.getElementById('filterForm').submit()">
            </div>

            <button type="button" id="toggleCategoryButton" class="text-green-700 font-bold mb-4 mt-4 flex justify-between w-full" onclick="toggleFilter('categorySection', 'toggleCategoryButton')">
                <span>Categories</span>
                <svg id="toggleCategoryButtonArrow" class="w-4 h-4 text-green-700 transform transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
            </button>
            <div id="categorySection" class="max-h-64 overflow-y-auto border border-gray-300 rounded p-4 space-y-2">
                <?php foreach ($categories as $cat): ?>
                    <div class="flex items-center space-x-2">
                        <input type="checkbox" name="category[]" value="<?= $cat['name'] ?>"
                            onchange="document.getElementById('filterForm').submit()"
                            <?= in_array($cat['name'], $categoryFilter) ? 'checked' : '' ?>
                            class="h-4 w-4 text-green-600 border-gray-300 rounded focus:ring-green-500">
                        <label class="text-sm text-gray-800"><?= htmlspecialchars($cat['name']) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" id="toggleBrandButton" class="text-green-700 font-bold mb-4 mt-4 flex justify-between w-full" onclick="toggleFilter('brandSection', 'toggleBrandButton')">
                <span>Brands</span>
                <svg id="toggleBrandButtonArrow" class="w-4 h-4 text-green-700 transform transition-transform duration-200" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
            </button>
            <div id="brandSection" class="hidden">
                <?php foreach ($brands as $brand): ?>
                    <label class="block mb-2">
                        <input type="checkbox" name="brand[]" value="<?= $brand['brand'] ?>" <?= in_array($brand['brand'], $brandFilter) ? 'checked' : '' ?> class="mr-2"> 
                        <?= htmlspecialchars($brand['brand']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </form>
    </div>

    <div class="w-full md:w-3/4">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
    <?php if (empty($products)): ?>
        <p class="text-gray-500 text-lg">No products found.</p>
    <?php else: ?>
        <?php foreach ($products as $product): ?>
            <div class="block bg-white border border-green-300 rounded-lg shadow-lg hover:scale-105 hover:shadow-2xl  transition-all duration-300 p-5 relative">

        
                    <form method="POST" style="display:inline;">
    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
    <input type="hidden" name="add_to_wishlist" value="1">
    <button 
        type="submit"
        class="absolute top-2 right-2 bg-green-600 p-1.5 rounded-full hover:bg-green-700 z-10"
        title="Add to Wishlist"
    >
        <svg xmlns="http://www.w3.org/2000/svg" 
             viewBox="0 0 24 24" 
             fill="white" 
             class="w-4 h-4 transition-colors duration-300">
            <path d="M12 .587l3.668 7.571L24 9.748l-6 5.854L19.335 24 12 19.897 4.665 24 6 15.602 0 9.748l8.332-1.59z"/>
        </svg>
    </button>
</form>



<script>
function toggleWishlist(button, productId) {
    const svg = button.querySelector('svg');
    const currentFill = svg.getAttribute('fill');

    if (currentFill === 'white') {
        svg.setAttribute('fill', '#facc15'); 
        alert("Added to wishlist!");
    } else {
        svg.setAttribute('fill', 'white');
        alert("Removed from wishlist!");
    }
}
</script>


                    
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
    <button type="submit" name="add_to_cart"
        class="bottom-4 left-0 w-full bg-green-600 text-white px-4 py-2 rounded-full hover:bg-green-700 z-10">
        Add to Cart
    </button>
</form>



                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function addToCart(productId) {
    fetch('addToCart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'product_id=' + productId
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
    })
    .catch(error => {
        alert('Error adding to cart');
        console.error(error);
    });
}
</script>

</div>
    <div>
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
</div>
</body>
</html>