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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['status'])) {
    $id = intval($_POST['id']);
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE shipping SET shipping_status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: manageShipping.php");
    exit;
}

$sql = "SELECT shipping.id, orders.id AS order_id, shipping.tracking_number, shipping.shipping_status, shipping.shipping_date
        FROM shipping
        JOIN orders ON shipping.order_id = orders.id
        ORDER BY shipping.shipping_date DESC";

$result = $conn->query($sql);
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Manage Shipping - EGrocery Admin</title>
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
                        <a href="#" class="text-gray-500 hover:text-green-500 px-3 py-2 text-sm font-medium">Products</a>
                        <a href="#" class="text-gray-500 hover:text-green-500 px-3 py-2 text-sm font-medium">Analytics</a>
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
            <h1 class="text-2xl font-bold text-gray-900">Shipping <span class="text-green-500">Management</span></h1>
            <p class="mt-1 text-sm text-gray-500">Track and update shipping status for customer orders</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="p-6 flex items-center border-b border-gray-200">
                <div class="p-3 rounded-full bg-blue-50">
                    <i class="fas fa-shipping-fast text-blue-500"></i>
                </div>
                <h2 class="ml-4 text-xl font-semibold text-gray-800">Order Shipments</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order ID</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tracking Number</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Shipping Status</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Shipping Date</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Update Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php while ($row = $result->fetch_assoc()) : ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= $row['order_id'] ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($row['tracking_number']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                    <?php
                                    switch($row['shipping_status']) {
                                        case 'pending': echo 'bg-yellow-100 text-yellow-800'; break;
                                        case 'shipped': echo 'bg-blue-100 text-blue-800'; break;
                                        case 'delivered': echo 'bg-green-100 text-green-800'; break;
                                        default: echo 'bg-gray-100 text-gray-800';
                                    }
                                    ?>">
                                    <?= htmlspecialchars($row['shipping_status']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $row['shipping_date'] ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <form method="POST" action="manageShipping.php" class="flex items-center space-x-2">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <select name="status" class="text-sm border border-gray-300 rounded-md px-3 py-1 focus:ring-green-500 focus:border-green-500">
                                        <option value="pending" <?= $row['shipping_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="shipped" <?= $row['shipping_status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                        <option value="delivered" <?= $row['shipping_status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                    </select>
                                    <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded-md text-sm transition-colors">Update</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-8">
            <a href="admin.php" class="text-green-600 hover:text-green-800 flex items-center w-max">
                <i class="fas fa-arrow-left mr-2"></i>
                Back to Admin Dashboard
            </a>
        </div>
    </div>

    <footer class="bg-white shadow-sm mt-8 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-gray-500 text-sm">
            <p>© 2025 <span class="font-semibold">E<span class="text-green-500">Grocery</span></span> Admin Dashboard. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>


<?php $conn->close(); ?>
