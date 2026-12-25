<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$message = "";

// Delete product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {

    $product_id = (int)($_POST['product_id'] ?? 0);

    $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $product_id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: manage_products.php?deleted=1");
        exit();
    } else {
        $message = "This product cannot be deleted because it may be connected to an order or cart.";
    }
}

// Search
$search = trim($_GET['search'] ?? '');

$sql = "SELECT products.*, categories.category_name
        FROM products
        LEFT JOIN categories ON products.category_id = categories.id
        WHERE products.product_name LIKE ?
        OR products.brand LIKE ?
        ORDER BY products.id DESC";

$stmt = mysqli_prepare($conn, $sql);

$keyword = "%".$search."%";

mysqli_stmt_bind_param($stmt, "ss", $keyword, $keyword);
mysqli_stmt_execute($stmt);

$products = mysqli_stmt_get_result($stmt);

$totalProducts = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM products")
)['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Products | ESSENCE</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>

body {
    background: #faf8f5;
    color: #333;
}

.sidebar {
    background: #ffffff;
    border-right: 1px solid #eee5d9;
    min-height: 100vh;
}

.brand-logo {
    font-size: 27px;
    font-weight: 800;
    color: #333;
}

.brand-logo span {
    color: #c49a55;
}

.menu-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 15px;
    border-radius: 10px;
    color: #555;
    text-decoration: none;
    margin-bottom: 7px;
    transition: 0.2s;
}

.menu-link:hover,
.menu-link.active {
    background: #f5eee3;
    color: #a77b35;
}

.gold-btn {
    background: #c49a55;
    color: white;
    border: 1px solid #c49a55;
}

.gold-btn:hover {
    background: #a77b35;
    color: white;
    border-color: #a77b35;
}

.content-card {
    background: white;
    border: 1px solid #eee5d9;
    border-radius: 16px;
}

.product-image {
    width: 55px;
    height: 55px;
    object-fit: cover;
    border-radius: 9px;
    background: #f5eee3;
}

.table thead th {
    background: #faf8f5;
    color: #80663f;
    font-size: 13px;
    white-space: nowrap;
    padding: 16px;
}

.table tbody td {
    padding: 15px 16px;
}

.table tbody tr:hover {
    background: #fdfbf8;
}

.form-control:focus {
    border-color: #c49a55;
    box-shadow: 0 0 0 0.2rem rgba(196,154,85,0.15);
}

@media(max-width:767px) {
    .sidebar {
        min-height: auto;
    }
}

</style>

</head>

<body>

<div class="container-fluid">

<div class="row">

<!-- SIDEBAR -->
<aside class="col-lg-2 col-md-3 p-0 sidebar">

    <div class="p-4 border-bottom">

        <h3 class="brand-logo mb-0">
            ESSENCE<span>.</span>
        </h3>

        <small style="color:#a28b69;letter-spacing:2px;">
            ADMINISTRATION
        </small>

    </div>

    <div class="p-3">

        <p class="small fw-bold mt-3 mb-2"
           style="color:#b29b78;">
            MAIN MENU
        </p>

        <a href="dashboard.php" class="menu-link">
            <i class="bi bi-grid-1x2-fill"></i>
            Dashboard
        </a>

        <a href="manage_products.php" class="menu-link active">
            <i class="bi bi-box-seam"></i>
            Products
        </a>

        <a href="manage_orders.php" class="menu-link">
            <i class="bi bi-bag-check"></i>
            Orders
        </a>

        <a href="manage_users.php" class="menu-link">
            <i class="bi bi-people"></i>
            Customers
        </a>

        <hr style="border-color:#eee5d9;">

        <p class="small fw-bold mb-2"
           style="color:#b29b78;">
            OTHER
        </p>

        <a href="../index.php" class="menu-link">
            <i class="bi bi-shop"></i>
            View Store
        </a>

        <a href="../logout.php" class="menu-link"
           style="color:#b94b4b;">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>

    </div>

</aside>


<!-- MAIN CONTENT -->
<main class="col-lg-10 col-md-9 p-4">

    <!-- HEADER -->
    <div class="content-card shadow-sm p-4 mb-4">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>

                <h3 class="fw-bold mb-1">
                    Product Management
                </h3>

                <p class="text-secondary mb-0">
                    Manage your perfume collection and inventory.
                </p>

            </div>

            <a href="add_product.php" class="btn gold-btn px-4 py-2">
                <i class="bi bi-plus-lg me-2"></i>
                Add New Product
            </a>

        </div>

    </div>


    <!-- MESSAGES -->
    <?php if (isset($_GET['deleted'])): ?>

        <div class="alert alert-success alert-dismissible fade show">
            Product deleted successfully!

            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>

    <?php if ($message !== ""): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>


    <!-- STATISTICS -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">

            <div class="content-card shadow-sm p-4">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <p class="text-secondary mb-1">
                            Total Products
                        </p>

                        <h3 class="fw-bold mb-0">
                            <?= (int)$totalProducts ?>
                        </h3>
                    </div>

                    <div class="rounded-3 p-3"
                         style="background:#f5eee3;color:#b58a45;">

                        <i class="bi bi-box-seam fs-3"></i>

                    </div>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="content-card shadow-sm p-4">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <p class="text-secondary mb-1">
                            Available Products
                        </p>

                        <?php
                        $available = mysqli_fetch_assoc(
                            mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE stock > 0")
                        )['total'];
                        ?>

                        <h3 class="fw-bold mb-0">
                            <?= (int)$available ?>
                        </h3>
                    </div>

                    <div class="rounded-3 p-3"
                         style="background:#eaf4eb;color:#43834b;">

                        <i class="bi bi-check-circle fs-3"></i>

                    </div>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="content-card shadow-sm p-4">

                <div class="d-flex justify-content-between align-items-center">

                    <div>
                        <p class="text-secondary mb-1">
                            Out of Stock
                        </p>

                        <?php
                        $outOfStock = mysqli_fetch_assoc(
                            mysqli_query($conn, "SELECT COUNT(*) AS total FROM products WHERE stock = 0")
                        )['total'];
                        ?>

                        <h3 class="fw-bold mb-0">
                            <?= (int)$outOfStock ?>
                        </h3>
                    </div>

                    <div class="rounded-3 p-3"
                         style="background:#fbe9e7;color:#b94b4b;">

                        <i class="bi bi-exclamation-circle fs-3"></i>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- PRODUCTS TABLE -->
    <div class="content-card shadow-sm p-4">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

            <div>

                <h5 class="fw-bold mb-1">
                    <i class="bi bi-box-seam gold-text me-2"></i>
                    All Products
                </h5>

                <small class="text-secondary">
                    View and manage your products.
                </small>

            </div>

            <form method="GET" class="d-flex gap-2">

                <input type="text"
                       name="search"
                       class="form-control"
                       placeholder="Search products..."
                       value="<?= htmlspecialchars($search) ?>">

                <button type="submit" class="btn gold-btn">
                    <i class="bi bi-search"></i>
                </button>

            </form>

        </div>


        <div class="table-responsive">

            <table class="table align-middle">

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>PRODUCT</th>
                        <th>BRAND</th>
                        <th>CATEGORY</th>
                        <th>PRICE</th>
                        <th>STOCK</th>
                        <th>ACTIONS</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($products && mysqli_num_rows($products) > 0): ?>

                    <?php while ($product = mysqli_fetch_assoc($products)): ?>

                        <?php
                        $imagePath = "../assets/images/" . $product['image'];

                        if (!empty($product['image']) && file_exists($imagePath)) {
                            $image = $imagePath;
                        } else {
                            $image = "https://placehold.co/100x100/f5eee3/a77b35?text=Perfume";
                        }
                        ?>

                        <tr>

                            <td class="fw-semibold">
                                #<?= (int)$product['id'] ?>
                            </td>

                            <td>

                                <div class="d-flex align-items-center gap-3">

                                    <img src="<?= htmlspecialchars($image) ?>"
                                         class="product-image"
                                         alt="Perfume">

                                    <span class="fw-semibold">
                                        <?= htmlspecialchars($product['product_name']) ?>
                                    </span>

                                </div>

                            </td>

                            <td>
                                <?= htmlspecialchars($product['brand']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?>
                            </td>

                            <td class="fw-bold" style="color:#b58a45;">
                                $<?= number_format((float)$product['price'], 2) ?>
                            </td>

                            <td>

                                <?php if ((int)$product['stock'] > 0): ?>

                                    <span class="badge rounded-pill px-3 py-2"
                                          style="background:#eaf4eb;color:#43834b;">
                                        <?= (int)$product['stock'] ?> Available
                                    </span>

                                <?php else: ?>

                                    <span class="badge rounded-pill px-3 py-2"
                                          style="background:#fbe9e7;color:#b94b4b;">
                                        Out of Stock
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <div class="d-flex gap-2">

                                    <a href="edit_product.php?id=<?= (int)$product['id'] ?>"
                                       class="btn btn-sm"
                                       style="background:#f5eee3;color:#a77b35;"
                                       title="Edit Product">

                                        <i class="bi bi-pencil-square"></i>

                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this product?');">

                                        <input type="hidden"
                                               name="product_id"
                                               value="<?= (int)$product['id'] ?>">

                                        <button type="submit"
                                                name="delete_product"
                                                class="btn btn-sm btn-danger"
                                                title="Delete Product">

                                            <i class="bi bi-trash"></i>

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7" class="text-center py-5">

                            <i class="bi bi-box-seam display-4"
                               style="color:#c49a55;"></i>

                            <h5 class="mt-3 fw-bold">
                                No Products Found
                            </h5>

                            <p class="text-secondary">
                                Add a new perfume to your collection.
                            </p>

                            <a href="add_product.php" class="btn gold-btn">
                                Add New Product
                            </a>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <p class="text-center text-secondary small mt-4">
        © <?= date('Y') ?> ESSENCE. All Rights Reserved.
    </p>

</main>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>