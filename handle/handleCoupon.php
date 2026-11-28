<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('location:../cart.php');
    exit;
}

$code = strtoupper(trim($_POST['coupon_code'] ?? ''));

if ($code === '') {
    $_SESSION['errors'] = ['Invalid coupon code'];
    header('location:../cart.php');
    exit;
}

// Load the database connection used by the project.
$dbFiles = [
    __DIR__ . '/../config/db.php',
    __DIR__ . '/../inc/db.php',
    __DIR__ . '/../config/connection.php',
    __DIR__ . '/../db.php',
];

foreach ($dbFiles as $dbFile) {
    if (file_exists($dbFile)) {
        require_once $dbFile;
        break;
    }
}

function findCoupon($code)
{
    global $pdo, $conn;

    $codeColumns = ['code', 'coupon_code'];

    if (isset($pdo) && $pdo instanceof PDO) {
        foreach ($codeColumns as $column) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM coupons WHERE UPPER({$column}) = ? LIMIT 1");
                $stmt->execute([$code]);
                $coupon = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($coupon) {
                    return $coupon;
                }
            } catch (PDOException $e) {
                continue;
            }
        }

        return null;
    }

    if (isset($conn) && $conn instanceof mysqli) {
        foreach ($codeColumns as $column) {
            $stmt = $conn->prepare("SELECT * FROM coupons WHERE UPPER({$column}) = ? LIMIT 1");

            if (!$stmt) {
                continue;
            }

            $stmt->bind_param('s', $code);
            $stmt->execute();
            $result = $stmt->get_result();
            $coupon = $result ? $result->fetch_assoc() : null;

            if ($coupon) {
                return $coupon;
            }
        }
    }

    return null;
}

$coupon = findCoupon($code);

if (!$coupon) {
    $_SESSION['errors'] = ['Invalid coupon code'];
    header('location:../cart.php');
    exit;
}

if (isset($coupon['is_active']) && (int) $coupon['is_active'] === 0) {
    $_SESSION['errors'] = ['Invalid coupon code'];
    header('location:../cart.php');
    exit;
}

if (isset($coupon['status']) && !in_array(strtolower((string) $coupon['status']), ['active', '1'], true)) {
    $_SESSION['errors'] = ['Invalid coupon code'];
    header('location:../cart.php');
    exit;
}

$expiresAt = $coupon['expires_at'] ?? $coupon['expiry_date'] ?? $coupon['end_date'] ?? null;
if (!empty($expiresAt) && strtotime($expiresAt) < time()) {
    $_SESSION['errors'] = ['Invalid coupon code'];
    header('location:../cart.php');
    exit;
}

if (isset($coupon['usage_limit'], $coupon['used_count']) && $coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
    $_SESSION['errors'] = ['Invalid coupon code'];
    header('location:../cart.php');
    exit;
}

$discount = (float) ($coupon['discount'] ?? $coupon['discount_value'] ?? $coupon['discount_percentage'] ?? $coupon['percentage'] ?? $coupon['value'] ?? 0);
$discountType = strtolower((string) ($coupon['discount_type'] ?? $coupon['type'] ?? 'percent'));

if ($discount <= 0) {
    $_SESSION['errors'] = ['Invalid coupon code'];
    header('location:../cart.php');
    exit;
}

// Some coupon tables store 10% as 0.10 instead of 10.
if ($discountType !== 'fixed' && $discount <= 1) {
    $discount *= 100;
}

$_SESSION['coupon'] = [
    'id' => isset($coupon['id']) ? (int) $coupon['id'] : null,
    'code' => $code,
    'discount' => $discount,
    'discount_type' => $discountType === 'fixed' ? 'fixed' : 'percent',
    'discount_value' => $discount
];

$_SESSION['success'] = ['Coupon applied successfully'];

header('location:../cart.php');
exit;
