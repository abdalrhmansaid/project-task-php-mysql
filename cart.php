<?php
include 'inc/header.php';
require_once 'config/db.php';

$cart = $_SESSION['cart'] ?? [];
$subTotal = 0;

/*
 * Normalize cart items.
 * Some cart handlers store quantity as an integer, while this page expects
 * each item to be an array with title, price, image and cart_quantity.
 */
$normalizedCart = [];

foreach ($cart as $id => $item) {
    $productId = (int) $id;
    $quantity = 1;
    $product = null;

    if (is_array($item)) {
        $quantity = (int) ($item['cart_quantity'] ?? $item['quantity'] ?? 1);

    } else {
        $quantity = (int) $item;
    }

    if ($product === null) {
        if (isset($pdo) && $pdo instanceof PDO) {
            $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
            $stmt->execute([$productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } elseif (isset($conn) && $conn instanceof mysqli) {
            $stmt = $conn->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $productId);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result ? $result->fetch_assoc() : null;
        }
    }

    if (!$product) {
        continue;
    }

    $normalizedCart[$productId] = [
        'title' => $product['title'] ?? 'Product',
        'price' => (float) ($product['price'] ?? 0),
        'image' => $product['image'] ?? '',
        'cart_quantity' => min($quantity, max(1, (int) ($product['quantity'] ?? $quantity))),
    ];
}

$cart = $normalizedCart;
$_SESSION['cart'] = $cart;
?>
<?php include 'inc/errors.php' ?>
<?php include 'inc/success.php' ?>
<section id="cart" class="section-p1">

    <table width="100%">

        <thead>
            <tr>
                <td>Remove</td>
                <td>Image</td>
                <td>Product</td>
                <td>Price</td>
                <td>Quantity</td>
                <td>Subtotal</td>
            </tr>
        </thead>


        <tbody>
    





            <?php if (!empty($cart)): ?>
                <?php foreach ($cart as $id => $item) : ?>
                    <?php 
                        
                    $itemTotal = $item['price'] * $item['cart_quantity'];
                    $subTotal += $itemTotal ;      
                    ?>
                    <tr>
                        <td>
                            <form action="handle/handleDeleteCart.php" method="POST">

                                <input type="hidden"
                                    name="id"
                                    value="<?= $id ?>">

                                <button type="submit" class="btn btn-danger"
                                    onclick="return confirm('Remove this product?')">
                                    <i class="far fa-times-circle"></i>
                                </button>

                            </form>
                        </td>

                        <td>
                            <img
                                src="admin/upload/products/<?= $item['image'] ?>"
                                width="80">
                        </td>


                        <td>
                            <?= $item['title'] ?>
                        </td>


                        <td>
                            <?= number_format($item['price'] , 2) ?>
                        </td>


                        <td>
                            <form action="handle/handleUpdateCart.php" method="POST">
                               <input type="hidden" name="id" value="<?= $id ?>">

                                <input
                                    type="number"
                                    name="quantity"
                                    value="<?= $item['cart_quantity'] ?>"
                                    min="1"
                                    style="width: 70px;"
                                        >

                                    <button type="submit" class="btn btn-primary">
                                        Update
                                    </button>
                                </form>
                        </td>

                        <td>
                            <?= number_format($itemTotal , 2 ) ?>
                        </td>


                    </tr>
                <?php endforeach ?>
            <?php else: ?>

                <tr>
                    <td colspan="6">
                        Cart Is Empty
                    </td>
                </tr>
            <?php endif; ?>


        </tbody>


    </table>

</section>


<section id="cart-add" class="section-p1">

        <?php
        $couponDiscount = 0;

if (isset($_SESSION['coupon'])) {
    $discountValue = (float) ($_SESSION['coupon']['discount_value'] ?? $_SESSION['coupon']['discount'] ?? 0);
    $discountType = strtolower((string) ($_SESSION['coupon']['discount_type'] ?? 'percent'));

    if ($discountType === 'fixed') {
        $couponDiscount = min($subTotal, $discountValue);
    } else {
        if ($discountValue <= 1) {
            $discountValue *= 100;
        }
        $couponDiscount = $subTotal * ($discountValue / 100);
    }
}

$shipping = $subTotal > 0 ? 50 : 0;

$afterDiscount = $subTotal - $couponDiscount;

$tax = $afterDiscount * 0.14;

$total = $afterDiscount + $shipping + $tax;
        ?>

                
    <div id="coupon">
    <h3>Coupon</h3>

    <form action="handle/handleCoupon.php" method="POST">
        <input
            type="text"
            name="coupon_code"
            placeholder="Enter coupon code"
            required
        >

        <button type="submit" class="normal">
            Apply
        </button>
    </form>
    </div>

    <div id="subTotal">

        <h3>Cart totals</h3>

        <table>

            <tr>
    <td>Subtotal</td>
    <td><?= number_format($subTotal, 2) ?></td>
</tr>

<tr>
    <td>Discount</td>
    <td><?= number_format($couponDiscount, 2) ?></td>
</tr>

<tr>
    <td>Shipping</td>
    <td><?= number_format($shipping, 2) ?></td>
</tr>

<tr>
    <td>Tax (14%)</td>
    <td><?= number_format($tax, 2) ?></td>
</tr>

<tr>
    <td><strong>Total</strong></td>
    <td>
        <strong><?= number_format($total, 2) ?></strong>
    </td>
</tr>

        </table>


        <a href="confirmOrder.php" class="btn btn-primary normal">proceed to checkout</a>


    </div>

</section>


<?php include 'inc/footer.php' ?>
