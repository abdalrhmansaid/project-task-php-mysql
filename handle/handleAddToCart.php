<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location:../shop.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

if (!$id || !$quantity || $quantity < 1) {
    $_SESSION['errors'] = ['Invalid product ID or quantity'];
    header('location:../shop.php');
    exit;
}

$stmt = $conn->prepare('SELECT id, title, price, image, quantity FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result ? $result->fetch_assoc() : null;

if (!$product) {
    $_SESSION['errors'] = ['product not exist'];
    header('location:../shop.php');
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$currentQuantity = 0;
if (isset($_SESSION['cart'][$id])) {
    $currentQuantity = is_array($_SESSION['cart'][$id])
        ? (int) ($_SESSION['cart'][$id]['cart_quantity'] ?? $_SESSION['cart'][$id]['quantity'] ?? 0)
        : (int) $_SESSION['cart'][$id];
}

$newQuantity = $currentQuantity + $quantity;
if ($newQuantity > (int) $product['quantity']) {
    $_SESSION['errors'] = ['Requested quantity is not available'];
    header("location:../product.php?id=$id");
    exit;
}

$_SESSION['cart'][$id] = [
    'title' => $product['title'],
    'price' => (float) $product['price'],
    'image' => $product['image'] ?? '',
    'cart_quantity' => $newQuantity,
];

$_SESSION['success'] = ['product added to cart success'];

header("location:../product.php?id=$id");
exit;
