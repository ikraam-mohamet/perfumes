<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $address = trim($_POST['address'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';

    $allowedPayments = [
        'Cash on Delivery',
        'EVC Plus',
        'ZAAD'
    ];

    if ($address === '') {
        $error = "Please enter your delivery address.";
    } elseif (!in_array($payment_method, $allowedPayments, true)) {
        $error = "Please select a valid payment method.";
    } else {

        mysqli_begin_transaction($conn);

        try {

            $stmt = mysqli_prepare($conn,
                "SELECT cart.product_id, cart.quantity,
                        products.price, products.stock
                 FROM cart
                 JOIN products ON cart.product_id = products.id
                 WHERE cart.user_id = ?
                 FOR UPDATE");

            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);

            $cartResult = mysqli_stmt_get_result($stmt);

            $items = [];
            $total = 0;

            while ($item = mysqli_fetch_assoc($cartResult)) {

                if ($item['quantity'] > $item['stock']) {
                    throw new Exception("Insufficient product stock.");
                }

                $total += $item['price'] * $item['quantity'];
                $items[] = $item;
            }

            if (count($items) === 0) {
                throw new Exception("Your cart is empty.");
            }

            $status = "Pending";

            // CREATE ORDER WITH PAYMENT METHOD
            $orderStmt = mysqli_prepare($conn,
                "INSERT INTO orders
                (user_id, total_amount, status, address, payment_method)
                VALUES (?, ?, ?, ?, ?)");

            mysqli_stmt_bind_param(
                $orderStmt,
                "idsss",
                $user_id,
                $total,
                $status,
                $address,
                $payment_method
            );

            if (!mysqli_stmt_execute($orderStmt)) {
                throw new Exception("Could not create order.");
            }

            $order_id = mysqli_insert_id($conn);

            // SAVE ORDER ITEMS AND UPDATE STOCK
            foreach ($items as $item) {

                $product_id = (int)$item['product_id'];
                $quantity = (int)$item['quantity'];
                $price = (float)$item['price'];

                $itemStmt = mysqli_prepare($conn,
                    "INSERT INTO order_items
                    (order_id, product_id, quantity, price)
                    VALUES (?, ?, ?, ?)");

                mysqli_stmt_bind_param(
                    $itemStmt,
                    "iiid",
                    $order_id,
                    $product_id,
                    $quantity,
                    $price
                );

                if (!mysqli_stmt_execute($itemStmt)) {
                    throw new Exception("Could not save order items.");
                }

                $stockStmt = mysqli_prepare($conn,
                    "UPDATE products
                     SET stock = stock - ?
                     WHERE id = ? AND stock >= ?");

                mysqli_stmt_bind_param(
                    $stockStmt,
                    "iii",
                    $quantity,
                    $product_id,
                    $quantity
                );

                if (!mysqli_stmt_execute($stockStmt) ||
                    mysqli_stmt_affected_rows($stockStmt) !== 1) {
                    throw new Exception("Product stock could not be updated.");
                }
            }

            // CLEAR CART
            $clearStmt = mysqli_prepare($conn,
                "DELETE FROM cart WHERE user_id = ?");

            mysqli_stmt_bind_param($clearStmt, "i", $user_id);
            mysqli_stmt_execute($clearStmt);

            mysqli_commit($conn);

            header("Location: order_success.php?id=" . $order_id);
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

// GET CART SUMMARY
$stmt = mysqli_prepare($conn,
    "SELECT products.product_name,
            products.price,
            cart.quantity
     FROM cart
     JOIN products ON cart.product_id = products.id
     WHERE cart.user_id = ?");

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$items = [];
$total = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $row['subtotal'] = $row['price'] * $row['quantity'];

    $total += $row['subtotal'];
    $items[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | ESSENCE</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>

        body {
            background: #faf7f0;
            color: #514638;
        }

        .gold {
            color: #b18a45;
        }

        .btn-gold {
            background: #b18a45;
            color: white;
            border: none;
        }

        .btn-gold:hover {
            background: #927039;
            color: white;
        }

        .checkout-card {
            border: none;
            border-radius: 18px;
        }

        .payment-option {
            border: 1px solid #e5d8c0;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            cursor: pointer;
            background: white;
        }

        .payment-option:has(input:checked) {
            border: 2px solid #b18a45;
            background: #faf5eb;
        }

        .payment-option input {
            accent-color: #b18a45;
        }

    </style>

</head>

<body>

<nav class="navbar bg-white shadow-sm py-3">

    <div class="container">

        <a href="index.php" class="navbar-brand fs-3 fw-bold gold">
            ESSENCE.
        </a>

        <a href="cart.php" class="btn btn-outline-warning">
            Back to Cart
        </a>

    </div>

</nav>

<section class="text-center py-5" style="background:#f0e8d9;">

    <div class="container">

        <p class="text-uppercase fw-semibold gold"
           style="letter-spacing:3px;">
            Almost There
        </p>

        <h1 class="fw-bold">Checkout</h1>

        <p class="text-secondary mb-0">
            Complete your delivery and payment information.
        </p>

    </div>

</section>

<div class="container py-5">

    <div class="row g-4">

        <div class="col-lg-7">

            <div class="card checkout-card shadow-sm p-4">

                <h4 class="fw-bold mb-4">
                    Delivery Information
                </h4>

                <?php if ($error): ?>

                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>

                <?php endif; ?>

                <?php if (count($items) > 0): ?>

                    <form method="POST" action="checkout.php">

                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Full Name
                            </label>

                            <input type="text"
                                   class="form-control form-control-lg"
                                   value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>"
                                   readonly>

                        </div>

                        <div class="mb-4">

                            <label class="form-label fw-semibold">
                                Delivery Address
                            </label>

                            <textarea name="address"
                                      class="form-control"
                                      rows="3"
                                      placeholder="Enter your complete delivery address..."
                                      required><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>

                        </div>

                        <hr>

                        <h4 class="fw-bold mb-3">
                            <span class="gold">Payment Method</span>
                        </h4>

                        <p class="text-secondary small">
                            Select how you would like to pay.
                        </p>

                        <label class="payment-option d-flex align-items-center gap-3">

                            <input type="radio"
                                   name="payment_method"
                                   value="Cash on Delivery"
                                   required
                                   <?php echo (($_POST['payment_method'] ?? '') === 'Cash on Delivery') ? 'checked' : ''; ?>>

                            <div>
                                <strong>Cash on Delivery</strong>
                                <div class="small text-secondary">
                                    Pay when your perfume is delivered.
                                </div>
                            </div>

                        </label>

                        <label class="payment-option d-flex align-items-center gap-3">

                            <input type="radio"
                                   name="payment_method"
                                   value="EVC Plus"
                                   <?php echo (($_POST['payment_method'] ?? '') === 'EVC Plus') ? 'checked' : ''; ?>>

                            <div>
                                <strong>EVC Plus</strong>
                                <div class="small text-secondary">
                                    Mobile money payment option.
                                </div>
                            </div>

                        </label>

                        <label class="payment-option d-flex align-items-center gap-3">

                            <input type="radio"
                                   name="payment_method"
                                   value="ZAAD"
                                   <?php echo (($_POST['payment_method'] ?? '') === 'ZAAD') ? 'checked' : ''; ?>>

                            <div>
                                <strong>ZAAD</strong>
                                <div class="small text-secondary">
                                    Mobile money payment option.
                                </div>
                            </div>

                        </label>

                        <div class="alert alert-info small">
                            Demo payment selection only. EVC Plus and ZAAD
                            transactions are not processed or verified.
                        </div>

                        <button type="submit"
                                class="btn btn-gold btn-lg w-100 mt-2">
                            Confirm Order
                        </button>

                    </form>

                <?php else: ?>

                    <div class="text-center py-4">

                        <h5>Your cart is empty.</h5>

                        <a href="products.php" class="btn btn-gold mt-3">
                            Shop Now
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </div>

        <div class="col-lg-5">

            <div class="card checkout-card shadow-sm p-4">

                <h4 class="fw-bold mb-4">
                    Order Summary
                </h4>

                <?php foreach ($items as $item): ?>

                    <div class="d-flex justify-content-between mb-3">

                        <div>

                            <strong>
                                <?php echo htmlspecialchars($item['product_name']); ?>
                            </strong>

                            <div class="text-secondary small">
                                Quantity: <?php echo (int)$item['quantity']; ?>
                            </div>

                        </div>

                        <span>
                            $<?php echo number_format($item['subtotal'], 2); ?>
                        </span>

                    </div>

                <?php endforeach; ?>

                <hr>

                <div class="d-flex justify-content-between">

                    <strong>Total Amount</strong>

                    <h4 class="fw-bold gold">
                        $<?php echo number_format($total, 2); ?>
                    </h4>

                </div>

            </div>

        </div>

    </div>

</div>

<footer class="text-center py-4" style="background:#f0e8d9;">

    <h4 class="fw-bold gold">ESSENCE.</h4>

    <small class="text-secondary">
        © <?php echo date("Y"); ?> Essence Perfume Boutique.
    </small>

</footer>

</body>
</html>