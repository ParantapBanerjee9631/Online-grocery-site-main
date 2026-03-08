<?php
session_start();
include 'db.php'; 
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];

$query = "SELECT w.id, p.name, p.price, pi.image_path 
          FROM wishlist w
          JOIN products p ON w.product_id = p.id
          LEFT JOIN product_images pi ON p.id = pi.product_id
          WHERE w.user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Your Wishlist</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    <div class="container">
        <h2>Your Wishlist</h2>
        <?php while($row = $result->fetch_assoc()): ?>
            <div class="product">
                <img src="<?= $row['image_path'] ?>" width="100" alt="">
                <p><?= $row['name'] ?> - $<?= $row['price'] ?></p>
            </div>
        <?php endwhile; ?>
    </div>
    <?php include 'footer.php'; ?>     
</body>
</html>
