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

$where_conditions = [];
$params = [];
$param_types = '';

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $where_conditions[] = "(users.username LIKE ? OR audit_logs.activity LIKE ?)";
    $search_term = "%" . $_GET['search'] . "%";
    $params[] = $search_term;
    $params[] = $search_term;
    $param_types .= 'ss';
}

if (isset($_GET['user']) && !empty($_GET['user'])) {
    $where_conditions[] = "users.id = ?";
    $params[] = $_GET['user'];
    $param_types .= 'i';
}

if (isset($_GET['date_filter'])) {
    switch($_GET['date_filter']) {
        case 'today':
            $where_conditions[] = "DATE(audit_logs.timestamp) = CURDATE()";
            break;
        case 'yesterday':
            $where_conditions[] = "DATE(audit_logs.timestamp) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
            break;
        case 'last7days':
            $where_conditions[] = "audit_logs.timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'last30days':
            $where_conditions[] = "audit_logs.timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
    }
}

$users_sql = "SELECT id, username FROM users ORDER BY username";
$users_result = $conn->query($users_sql);

$sql = "SELECT audit_logs.id, users.username, audit_logs.activity, audit_logs.timestamp
        FROM audit_logs
        JOIN users ON audit_logs.user_id = users.id";

if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}

$sql .= " ORDER BY audit_logs.timestamp DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$count_sql = "SELECT COUNT(*) as total FROM audit_logs";
$count_result = $conn->query($count_sql);
$total_records = $count_result->fetch_assoc()['total'];

$records_per_page = 10;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $records_per_page;

$sql = "SELECT audit_logs.id, users.username, audit_logs.activity, audit_logs.timestamp 
        FROM audit_logs 
        JOIN users ON audit_logs.user_id = users.id 
        ORDER BY audit_logs.timestamp DESC 
        LIMIT $records_per_page OFFSET $offset";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Manage Audit Logs - EGrocery Admin</title>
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
<body class=" bg-gray-50 min-h-screen flex flex-col">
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

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-grow">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900">Audit <span class="text-green-500">Logs</span></h1>
            <p class="mt-1 text-sm text-gray-500">Review system activity and user actions</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 mb-8">
            <form method="GET" class="flex flex-col sm:flex-row gap-4">
                <div class="flex-1">
                    <div class="relative">
                        <input type="text" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" 
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500" 
                               placeholder="Search audit logs...">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                    </div>
                </div>
                <button type="button" class="bg-white border border-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-50 transition-colors flex items-center">
                    <i class="fas fa-filter mr-2"></i>
                    Filter
                </button>
                <button type="submit" class="bg-green-500 text-white px-6 py-2 rounded-lg hover:bg-green-600 transition-colors">
                    Search
                </button>
            </form>
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-50">
                        <i class="fas fa-history text-purple-500"></i>
                    </div>
                    <h2 class="ml-4 text-xl font-semibold text-gray-800">Activity Logs</h2>
                </div>
            </div>
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Activity</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php while ($row = $result->fetch_assoc()) : ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($row['username']) ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($row['activity']) ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= date('Y-m-d H:i:s', strtotime($row['timestamp'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-8 flex justify-between items-center">
            <span class="text-sm text-gray-500">
                Showing <?= ($offset + 1) ?> to <?= min($offset + $records_per_page, $total_records) ?> of <?= $total_records ?> results
            </span>
            <div class="flex space-x-1">
                <?php
                $total_pages = ceil($total_records / $records_per_page);
                
                if ($current_page > 1) {
                    echo "<a href='?page=".($current_page-1)."' class='px-3 py-2 rounded-md text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50'>Previous</a>";
                } else {
                    echo "<span class='px-3 py-2 rounded-md text-sm font-medium text-gray-300 bg-white border border-gray-200'>Previous</span>";
                }
                
                for ($i = 1; $i <= $total_pages; $i++) {
                    if ($i == $current_page) {
                        echo "<span class='px-3 py-2 rounded-md text-sm font-medium text-white bg-green-500'>$i</span>";
                    } else {
                        if ($total_pages > 7 && (
                            ($i > 2 && $i < $current_page - 1) ||
                            ($i > $current_page + 1 && $i < $total_pages - 1)
                        )) {
                            if ($i == 3 || $i == $total_pages - 2) {
                                echo "<span class='px-2 py-2 text-gray-500'>...</span>";
                            }
                            continue;
                        }
                        echo "<a href='?page=$i' class='px-3 py-2 rounded-md text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50'>$i</a>";
                    }
                }
                
                if ($current_page < $total_pages) {
                    echo "<a href='?page=".($current_page+1)."' class='px-3 py-2 rounded-md text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50'>Next</a>";
                } else {
                    echo "<span class='px-3 py-2 rounded-md text-sm font-medium text-gray-300 bg-white border border-gray-200'>Next</span>";
                }
                ?>
            </div>
        </div>

        <div class="mt-8">
            <a href="admin.php" class="text-green-600 hover:text-green-800 flex items-center w-max">
                <i class="fas fa-arrow-left mr-2"></i>
                Back to Admin Dashboard
            </a>
        </div>
    </div>

    <footer class="bg-white shadow-sm py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-gray-500 text-sm">
            <p>© 2025 <span class="font-semibold">E<span class="text-green-500">Grocery</span></span> Admin Dashboard. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
<?php 
$stmt->close();
$conn->close(); 
?>
