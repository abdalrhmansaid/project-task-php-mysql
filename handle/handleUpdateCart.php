<?php
session_start();
require_once __DIR__ . '/../config/db.php';
/** @var mysqli $conn */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location:../cart.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

if (!$id || !$quantity || $quantity < 1) {
    $_SESSION['errors'] = ['Invalid product ID or quantity'];
    header('location:../cart.php');
    exit;
}

if (!isset($_SESSION['cart'][$id])) {
    $_SESSION['errors'] = ['Product not found in cart'];
    header('location:../cart.php');
    exit;
}

$sql = "SELECT id, title, price, image, quantity FROM products WHERE id = ? AND is_active = 1 LIMIT 1";
$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    $_SESSION['errors'] = ['Product not found'];
} elseif ($quantity > $product['quantity']) {
    $_SESSION['errors'] = ['Requested quantity is not available'];
} else {
    $_SESSION['cart'][$id] = [
        'title' => $product['title'],
        'price' => (float) $product['price'],
        'image' => $product['image'] ?? '',
        'cart_quantity' => $quantity,
    ];
    $_SESSION['success'] = ['Cart updated successfully'];
}

header('location:../cart.php');
exit;
