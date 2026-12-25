<?php
session_start();

require_once "config/database.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: products.php");
    exit();
}

// Get product ID
$product_id = (int)($_POST['product_id'] ?? 0);
$user_id = (int)$_SESSION['user_id'];

if ($product_id <= 0) {
    header("Location: products.php");
    exit();
}

// Check product and stock
$sql = "SELECT id, stock FROM products WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);

$productResult = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($productResult);

if (!$product || $product['stock'] < 1) {
    header("Location: products.php?error=unavailable");
    exit();
}

// Check if product already exists in cart
$sql = "SELECT id, quantity FROM cart
        WHERE user_id = ? AND product_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
mysqli_stmt_execute($stmt);

$cartResult = mysqli_stmt_get_result($stmt);
$cartItem = mysqli_fetch_assoc($cartResult);

if ($cartItem) {

    $newQuantity = (int)$cartItem['quantity'] + 1;

    if ($newQuantity > (int)$product['stock']) {
        header("Location: cart.php?error=stock");
        exit();
    }

    $sql = "UPDATE cart SET quantity = ? WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $newQuantity,
        $cartItem['id']
    );

} else {

    $quantity = 1;

    $sql = "INSERT INTO cart (user_id, product_id, quantity)
            VALUES (?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param(
        $stmt,
        "iii",
        $user_id,
        $product_id,
        $quantity
    );
}

if (mysqli_stmt_execute($stmt)) {
    header("Location: cart.php?added=1");
    exit();
}

die("Failed to add product to cart.");
?>