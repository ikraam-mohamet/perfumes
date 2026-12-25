<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// REMOVE PRODUCT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_id'])) {

    $remove_id = (int)$_POST['remove_id'];

    $stmt = mysqli_prepare($conn,
        "DELETE FROM cart WHERE id = ? AND user_id = ?");

    mysqli_stmt_bind_param($stmt, "ii", $remove_id, $user_id);
    mysqli_stmt_execute($stmt);

    header("Location: cart.php?removed=1");
    exit;
}

// UPDATE QUANTITY
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'], $_POST['quantity'])) {

    $cart_id = (int)$_POST['update_id'];
    $quantity = filter_var($_POST['quantity'], FILTER_VALIDATE_INT);

    if (!$quantity || $quantity < 1) {
        header("Location: cart.php?error=quantity");
        exit;
    }

    // Check stock
    $check = mysqli_prepare($conn,
        "SELECT products.stock
         FROM cart
         INNER JOIN products ON cart.product_id = products.id
         WHERE cart.id = ? AND cart.user_id = ?");

    mysqli_stmt_bind_param($check, "ii", $cart_id, $user_id);
    mysqli_stmt_execute($check);

    $checkResult = mysqli_stmt_get_result($check);
    $product = mysqli_fetch_assoc($checkResult);

    if (!$product) {
        header("Location: cart.php?error=notfound");
        exit;
    }

    if ($quantity > (int)$product['stock']) {
        header("Location: cart.php?error=stock");
        exit;
    }

    // Save new quantity
    $update = mysqli_prepare($conn,
        "UPDATE cart
         SET quantity = ?
         WHERE id = ? AND user_id = ?");

    mysqli_stmt_bind_param($update, "iii", $quantity, $cart_id, $user_id);

    if (mysqli_stmt_execute($update)) {
        header("Location: cart.php?updated=1");
        exit;
    }

    header("Location: cart.php?error=update");
    exit;
}

// GET UPDATED CART DATA
$stmt = mysqli_prepare($conn,
    "SELECT
        cart.id AS cart_id,
        cart.quantity,
        products.product_name,
        products.brand,
        products.price,
        products.image,
        products.stock,
        (products.price * cart.quantity) AS subtotal
     FROM cart
     INNER JOIN products ON cart.product_id = products.id
     WHERE cart.user_id = ?");

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$items = [];
$total = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $row['subtotal'] = (float)$row['subtotal'];

    $total += $row['subtotal'];

    $items[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Shopping Cart | ESSENCE</title>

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

        .cart-card {
            border: none;
            border-radius: 18px;
        }

        .table th {
            color: #927039;
            white-space: nowrap;
        }

        .quantity-input {
            width: 75px;
            border: 1px solid #d9c59f;
        }

    </style>

</head>

<body>

<nav class="navbar bg-white shadow-sm py-3">

    <div class="container">

        <a href="index.php" class="navbar-brand fs-3 fw-bold gold">
            ESSENCE.
        </a>

        <div class="d-flex gap-2">

            <a href="products.php" class="btn btn-outline-warning">
                Continue Shopping
            </a>

            <a href="logout.php" class="btn btn-gold">
                Logout
            </a>

        </div>

    </div>

</nav>

<section class="py-5 text-center" style="background:#f0e8d9;">

    <div class="container">

        <p class="text-uppercase fw-semibold gold"
           style="letter-spacing:3px;">
            Your Selection
        </p>

        <h1 class="fw-bold">Shopping Cart</h1>

        <p class="text-secondary mb-0">
            Review your selected fragrances before checkout.
        </p>

    </div>

</section>

<div class="container py-5">

    <div class="card cart-card shadow-sm p-3 p-md-4">

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">
                Cart updated successfully!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['removed'])): ?>
            <div class="alert alert-success">
                Product removed successfully!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>

            <div class="alert alert-danger">

                <?php
                $errors = [
                    'quantity' => 'Please enter a valid quantity.',
                    'stock' => 'Quantity exceeds available stock.',
                    'notfound' => 'Product not found in your cart.',
                    'update' => 'Update failed. Please try again.'
                ];

                echo htmlspecialchars(
                    $errors[$_GET['error']] ?? 'Something went wrong.'
                );
                ?>

            </div>

        <?php endif; ?>

        <?php if (!empty($items)): ?>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>

                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($items as $item): ?>

                        <tr>

                            <td>

                                <div class="d-flex align-items-center gap-3">

                                    <?php
                                    $imagePath = "assets/images/" . $item['image'];
                                    ?>

                                    <?php if (!empty($item['image']) && file_exists($imagePath)): ?>

                                        <img src="<?php echo htmlspecialchars($imagePath); ?>"
                                             width="65" height="65"
                                             class="rounded-3"
                                             style="object-fit:cover;"
                                             alt="Perfume">

                                    <?php else: ?>

                                        <img src="https://placehold.co/100x100/f0e6d5/9b7841?text=Perfume"
                                             width="65" height="65"
                                             class="rounded-3"
                                             alt="Perfume">

                                    <?php endif; ?>

                                    <div>

                                        <strong>
                                            <?php echo htmlspecialchars($item['product_name']); ?>
                                        </strong>

                                        <div class="text-secondary small">
                                            <?php echo htmlspecialchars($item['brand']); ?>
                                        </div>

                                    </div>

                                </div>

                            </td>

                            <td>
                                $<?php echo number_format((float)$item['price'], 2); ?>
                            </td>

                            <td>

                                <form action="cart.php" method="POST"
                                      class="d-flex gap-2 align-items-center">

                                    <input type="number"
                                           name="quantity"
                                           class="form-control quantity-input"
                                           min="1"
                                           max="<?php echo (int)$item['stock']; ?>"
                                           value="<?php echo (int)$item['quantity']; ?>"
                                           required>

                                    <input type="hidden"
                                           name="update_id"
                                           value="<?php echo (int)$item['cart_id']; ?>">

                                    <button type="submit"
                                            class="btn btn-outline-warning btn-sm">
                                        Update
                                    </button>

                                </form>

                            </td>

                            <td class="fw-bold gold">

                                $<?php echo number_format((float)$item['subtotal'], 2); ?>

                            </td>

                            <td>

                                <form action="cart.php" method="POST"
                                      onsubmit="return confirm('Remove this product?');">

                                    <input type="hidden"
                                           name="remove_id"
                                           value="<?php echo (int)$item['cart_id']; ?>">

                                    <button type="submit"
                                            class="btn btn-outline-danger btn-sm">
                                        Remove
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="row justify-content-end mt-3">

                <div class="col-md-5 col-lg-4">

                    <div class="rounded-4 p-4" style="background:#f8f3e9;">

                        <h5 class="fw-bold">Order Summary</h5>

                        <div class="d-flex justify-content-between mt-3">

                            <span>Grand Total</span>

                            <h4 class="fw-bold gold">
                                $<?php echo number_format($total, 2); ?>
                            </h4>

                        </div>

                        <a href="checkout.php"
                           class="btn btn-gold btn-lg w-100 mt-3">
                            Proceed to Checkout
                        </a>

                    </div>

                </div>

            </div>

        <?php else: ?>

            <div class="text-center py-5">

                <div class="display-1">🛍️</div>

                <h3 class="fw-bold mt-3">
                    Your Cart is Empty
                </h3>

                <p class="text-secondary">
                    You haven't added any fragrances yet.
                </p>

                <a href="products.php" class="btn btn-gold px-4">
                    Explore Perfumes
                </a>

            </div>

        <?php endif; ?>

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