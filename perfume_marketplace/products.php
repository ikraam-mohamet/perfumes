<?php
session_start();
require_once "config/database.php";

// Search and category filter
$search = trim($_GET['search'] ?? '');
$category_id = $_GET['category'] ?? '';

$sql = "SELECT products.*, categories.category_name
        FROM products
        LEFT JOIN categories ON products.category_id = categories.id
        WHERE 1=1";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND (products.product_name LIKE ? OR products.brand LIKE ?)";
    $keyword = "%$search%";
    $params[] = $keyword;
    $params[] = $keyword;
    $types .= "ss";
}

if ($category_id !== '' && filter_var($category_id, FILTER_VALIDATE_INT) !== false) {
    $sql .= " AND products.category_id = ?";
    $params[] = (int)$category_id;
    $types .= "i";
}

$sql .= " ORDER BY products.id DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$products = mysqli_stmt_get_result($stmt);

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Our Perfumes | ESSENCE</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            background: #faf8f5;
            color: #333333;
        }

        .navbar {
            background: #ffffff;
        }

        .brand-logo {
            font-size: 27px;
            font-weight: 800;
            color: #333333;
            letter-spacing: 1px;
        }

        .brand-logo span {
            color: #c49a55;
        }

        .nav-link {
            color: #444 !important;
            font-weight: 500;
        }

        .nav-link:hover,
        .nav-link.active {
            color: #c49a55 !important;
        }

        .page-heading {
            color: #333333;
            font-weight: 700;
        }

        .gold-text {
            color: #c49a55;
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

        .filter-card {
            background: white;
            border: 1px solid #eee5d9;
            border-radius: 14px;
        }

        .product-card {
            background: white;
            border: 1px solid #eee5d9;
            border-radius: 16px;
            overflow: hidden;
            transition: 0.3s;
            height: 100%;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
        }

        .product-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background: #f5eee3;
        }

        .product-price {
            color: #b58a45;
            font-size: 21px;
            font-weight: 700;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #c49a55;
            box-shadow: 0 0 0 0.2rem rgba(196,154,85,0.15);
        }

        footer {
            background: #ffffff;
            border-top: 1px solid #eee5d9;
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg shadow-sm sticky-top">
    <div class="container">

        <a class="navbar-brand brand-logo" href="index.php">
            ESSENCE<span>.</span>
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav mx-auto gap-lg-3">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link active" href="products.php">Products</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="index.php#categories">Categories</a>
                </li>

            </ul>

            <div class="d-flex align-items-center gap-2">

                <?php if (isset($_SESSION['user_id'])): ?>

                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="admin/dashboard.php"
                           class="btn btn-outline-secondary btn-sm">
                            Admin Dashboard
                        </a>
                    <?php else: ?>
                        <a href="cart.php"
                           class="btn gold-btn btn-sm">
                            <i class="bi bi-bag me-1"></i> My Cart
                        </a>
                    <?php endif; ?>

                    <a href="logout.php"
                       class="btn btn-outline-secondary btn-sm">
                        Logout
                    </a>

                <?php else: ?>

                    <a href="login.php"
                       class="btn btn-outline-secondary btn-sm">
                        Login
                    </a>

                    <a href="register.php"
                       class="btn gold-btn btn-sm">
                        Register
                    </a>

                <?php endif; ?>

            </div>

        </div>
    </div>
</nav>


<!-- PAGE HEADER -->
<section class="py-5 text-center">
    <div class="container">

        <p class="gold-text fw-semibold text-uppercase"
           style="letter-spacing:3px;">
            Discover Your Fragrance
        </p>

        <h1 class="page-heading display-5">
            Our Perfume Collection
        </h1>

        <p class="text-secondary">
            Explore elegant fragrances for every personality and occasion.
        </p>

    </div>
</section>


<!-- FILTER SECTION -->
<section class="pb-4">
    <div class="container">

        <div class="filter-card p-3 p-md-4 shadow-sm">

            <form method="GET" action="products.php">

                <div class="row g-3 align-items-end">

                    <div class="col-md-6">

                        <label class="form-label fw-semibold">
                            Search Perfumes
                        </label>

                        <div class="input-group">
                            <span class="input-group-text bg-white">
                                <i class="bi bi-search gold-text"></i>
                            </span>

                            <input type="text"
                                   name="search"
                                   class="form-control"
                                   placeholder="Search by name or brand..."
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>

                    </div>

                    <div class="col-md-4">

                        <label class="form-label fw-semibold">
                            Category
                        </label>

                        <select name="category" class="form-select">

                            <option value="">All Categories</option>

                            <?php while ($category = mysqli_fetch_assoc($categories)): ?>

                                <option value="<?= (int)$category['id'] ?>"
                                    <?= (string)$category_id === (string)$category['id'] ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($category['category_name']) ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>

                    <div class="col-md-2 d-grid">

                        <button type="submit" class="btn gold-btn">
                            <i class="bi bi-funnel me-1"></i>
                            Filter
                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>
</section>


<!-- PRODUCTS -->
<section class="py-4 pb-5">
    <div class="container">

        <div class="d-flex justify-content-between align-items-center mb-4">

            <h4 class="fw-bold mb-0">
                <i class="bi bi-stars gold-text me-2"></i>
                Available Perfumes
            </h4>

            <span class="text-secondary">
                <?= $products ? mysqli_num_rows($products) : 0 ?> Products
            </span>

        </div>


        <div class="row g-4">

            <?php if ($products && mysqli_num_rows($products) > 0): ?>

                <?php while ($product = mysqli_fetch_assoc($products)): ?>

                    <?php
                    $imagePath = "assets/images/" . $product['image'];

                    if (!empty($product['image']) && file_exists($imagePath)) {
                        $image = $imagePath;
                    } else {
                        $image = "https://placehold.co/500x500/f5eee3/a77b35?text=ESSENCE";
                    }
                    ?>

                    <div class="col-xl-3 col-lg-4 col-md-6">

                        <div class="product-card">

                            <img src="<?= htmlspecialchars($image) ?>"
                                 class="product-image"
                                 alt="<?= htmlspecialchars($product['product_name']) ?>">

                            <div class="p-3">

                                <small class="gold-text fw-semibold">
                                    <?= htmlspecialchars($product['brand']) ?>
                                </small>

                                <h5 class="fw-bold mt-1 mb-2">
                                    <?= htmlspecialchars($product['product_name']) ?>
                                </h5>

                                <p class="text-secondary small mb-2">
                                    <?= htmlspecialchars($product['category_name'] ?? 'Perfume') ?>
                                </p>

                                <p class="product-price mb-3">
                                    $<?= number_format((float)$product['price'], 2) ?>
                                </p>

                                <?php if ((int)$product['stock'] > 0): ?>

                                    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer'): ?>

                                        <form action="add_to_cart.php" method="POST">

                                            <input type="hidden"
                                                   name="product_id"
                                                   value="<?= (int)$product['id'] ?>">

                                            <button type="submit"
                                                    class="btn gold-btn w-100">
                                                <i class="bi bi-bag-plus me-2"></i>
                                                Add to Cart
                                            </button>

                                        </form>

                                    <?php elseif (!isset($_SESSION['user_id'])): ?>

                                        <a href="login.php"
                                           class="btn gold-btn w-100">
                                            <i class="bi bi-bag-plus me-2"></i>
                                            Login to Purchase
                                        </a>

                                    <?php else: ?>

                                        <button class="btn btn-outline-secondary w-100" disabled>
                                            Admin Account
                                        </button>

                                    <?php endif; ?>

                                <?php else: ?>

                                    <button class="btn btn-secondary w-100" disabled>
                                        Out of Stock
                                    </button>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="col-12">

                    <div class="text-center bg-white rounded-4 p-5 shadow-sm">

                        <i class="bi bi-search display-3 gold-text"></i>

                        <h4 class="fw-bold mt-3">
                            No Perfumes Found
                        </h4>

                        <p class="text-secondary">
                            Try another product name or category.
                        </p>

                        <a href="products.php" class="btn gold-btn">
                            View All Products
                        </a>

                    </div>

                </div>

            <?php endif; ?>

        </div>

    </div>
</section>


<!-- FOOTER -->
<footer class="py-4 mt-4">
    <div class="container text-center">

        <h4 class="brand-logo mb-2">
            ESSENCE<span>.</span>
        </h4>

        <p class="text-secondary small mb-0">
            Discover elegance in every fragrance.
        </p>

        <p class="text-secondary small mt-3 mb-0">
            © <?= date('Y') ?> ESSENCE. All Rights Reserved.
        </p>

    </div>
</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>