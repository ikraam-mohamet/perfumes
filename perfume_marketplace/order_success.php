<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($conn,
    "SELECT * FROM orders WHERE id = ? AND user_id = ?");

mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);

if (!$order) {
    die("Order not found.");
}

$itemStmt = mysqli_prepare($conn,
    "SELECT order_items.quantity, order_items.price,
            products.product_name, products.brand
     FROM order_items
     JOIN products ON order_items.product_id = products.id
     WHERE order_items.order_id = ?");

mysqli_stmt_bind_param($itemStmt, "i", $order_id);
mysqli_stmt_execute($itemStmt);

$items = mysqli_stmt_get_result($itemStmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Successful | Essence</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body style="background:#faf7f0; color:#514638;">

<nav class="navbar bg-white shadow-sm py-3">
    <div class="container">
        <a href="index.php" class="navbar-brand fs-3 fw-bold"
           style="color:#b18a45;">ESSENCE.</a>

        <a href="products.php" class="btn btn-outline-warning">
            Continue Shopping
        </a>
    </div>
</nav>

<div class="container py-5">

    <div class="text-center mb-5">

        <div class="display-1" style="color:#b18a45;">✓</div>

        <h1 class="fw-bold mt-3">Order Placed Successfully!</h1>

        <p class="text-secondary">
            Thank you for shopping with Essence Perfume Boutique.
        </p>

        <span class="badge bg-success fs-6 px-3 py-2">
            Order Confirmed
        </span>

    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">

            <div class="card border-0 shadow-sm rounded-4 p-4">

                <h4 class="fw-bold mb-4">Order Details</h4>

                <div class="row mb-3">
                    <div class="col-6 text-secondary">Order Number</div>
                    <div class="col-6 fw-bold text-end">
                        #<?php echo $order['id']; ?>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-6 text-secondary">Order Date</div>
                    <div class="col-6 text-end">
                        <?php echo date("d M Y", strtotime($order['created_at'])); ?>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-6 text-secondary">Order Status</div>
                    <div class="col-6 text-end">
                        <span class="badge bg-warning text-dark">
                            <?php echo htmlspecialchars($order['status']); ?>
                        </span>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-6 text-secondary">Delivery Address</div>
                    <div class="col-6 text-end">
                        <?php echo nl2br(htmlspecialchars($order['address'])); ?>
                    </div>
                </div>

                <hr>

                <h5 class="fw-bold mb-3">Purchased Products</h5>

                <?php while($item = mysqli_fetch_assoc($items)): ?>

                    <div class="d-flex justify-content-between mb-3">
                        <div>
                            <strong>
                                <?php echo htmlspecialchars($item['product_name']); ?>
                            </strong>

                            <div class="text-secondary small">
                                <?php echo htmlspecialchars($item['brand']); ?>
                                × <?php echo $item['quantity']; ?>
                            </div>
                        </div>

                        <strong>
                            $<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                        </strong>
                    </div>

                <?php endwhile; ?>

                <hr>

                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold">Total Amount</h5>

                    <h4 class="fw-bold" style="color:#b18a45;">
                        $<?php echo number_format($order['total_amount'], 2); ?>
                    </h4>
                </div>

                <div class="text-center mt-4">
                    <a href="products.php" class="btn btn-warning btn-lg px-5">
                        Continue Shopping
                    </a>
                </div>

            </div>

        </div>
    </div>
</div>

<footer class="text-center py-4 mt-4" style="background:#f0e8d9;">
    <h4 class="fw-bold" style="color:#b18a45;">ESSENCE.</h4>
    <small class="text-secondary">
        © <?php echo date("Y"); ?> Essence Perfume Boutique.
    </small>
</footer>

</body>
</html>