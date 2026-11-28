<?php
session_start();

require_once 'config/db.php';

/** @var mysqli $conn */

if (!isset($_SESSION['logged_user'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['logged_user']['id'];

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId) {
    header('Location: myOrders.php');
    exit();
}
$sql = "SELECT * FROM orders WHERE id = ? AND user_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "ii", $orderId, $userId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$order = mysqli_fetch_assoc($result);

if (!$order) {
    header('Location: myOrders.php');
    exit();
}
$sql = "SELECT * FROM order_items WHERE order_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $orderId);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$orderItems = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<?php include 'inc/header.php'; ?>

<div class="container mt-5">

    <h2>Order Details #<?= htmlspecialchars($order['id']) ?></h2>

    <div class="card mt-4 p-3">
        <h4>Order Information</h4>

        <p><strong>Customer:</strong>
            <?= htmlspecialchars($order['customer_name']) ?>
        </p>

        <p><strong>Email:</strong>
            <?= htmlspecialchars($order['customer_email']) ?>
        </p>

        <p><strong>Phone:</strong>
            <?= htmlspecialchars($order['customer_phone']) ?>
        </p>

        <p><strong>Address:</strong>
            <?= htmlspecialchars($order['shipping_address']) ?>
        </p>

        <p><strong>Payment:</strong>
            <?= htmlspecialchars($order['payment_method']) ?>
        </p>

        <p><strong>Status:</strong>
            <?= htmlspecialchars($order['status']) ?>
        </p>

        <p><strong>Total:</strong>
            <?= htmlspecialchars($order['total']) ?> EGP
        </p>
    </div>

</div>

<?php include 'inc/footer.php'; ?>
<h4 class="mt-4">Products</h4>

<table class="table table-bordered mt-3">
    <thead>
        <tr>
            <th>Product</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($orderItems as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['product_title']) ?></td>
                <td><?= htmlspecialchars($item['unit_price']) ?> EGP</td>
                <td><?= htmlspecialchars($item['quantity']) ?></td>
                <td>
                    <?= htmlspecialchars($item['unit_price'] * $item['quantity']) ?> EGP
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include 'inc/footer.php'; ?>
