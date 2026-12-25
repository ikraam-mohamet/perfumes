<?php
session_start();
require_once "config/database.php";

// Get featured products
$query = "SELECT * FROM products ORDER BY id DESC LIMIT 4";
$result = mysqli_query($conn, $query);

// Get categories
$categoryQuery = "SELECT * FROM categories ORDER BY category_name ASC";
$categories = mysqli_query($conn, $categoryQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESSENCE. | Luxury Perfume Boutique</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body style="background:#fbf8f2;">

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg bg-white shadow-sm py-3 sticky-top">
    <div class="container">

        <a class="navbar-brand fw-bold fs-2" href="index.php"
           style="color:#b8860b; letter-spacing:3px;">
            ESSENCE.
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">

                <li class="nav-item">
                    <a class="nav-link fw-semibold" href="index.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link fw-semibold" href="products.php">Shop</a>
                </li>

                <?php if (isset($_SESSION['user_id'])): ?>

                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>

                        <li class="nav-item">
                            <a class="nav-link fw-bold"
                               style="color:#b8860b;"
                               href="admin/dashboard.php">
                                <i class="bi bi-speedometer2"></i>
                                Admin Dashboard
                            </a>
                        </li>

                    <?php else: ?>

                        <li class="nav-item">
                            <a class="nav-link fw-semibold" href="cart.php">
                                <i class="bi bi-bag"></i> My Cart
                            </a>
                        </li>

                    <?php endif; ?>

                    <li class="nav-item">
                        <span class="nav-link">
                            Hello, <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?>
                        </span>
                    </li>

                    <li class="nav-item">
                        <a class="btn btn-outline-dark px-4 rounded-pill"
                           href="logout.php">Logout</a>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="login.php">Login</a>
                    </li>

                    <li class="nav-item">
                        <a class="btn text-white px-4 rounded-pill"
                           style="background:#b8860b;"
                           href="register.php">Register</a>
                    </li>

                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>


<!-- HERO SECTION -->
<section class="container py-5">
    <div class="row align-items-center g-4">

        <div class="col-lg-6 py-4">

            <p class="text-uppercase fw-semibold"
               style="color:#b8860b; letter-spacing:4px;">
                Discover Your Signature Scent
            </p>

            <h1 class="display-3 fw-bold mb-4"
                style="color:#40352d;">
                Elegance in <br>
                Every <span style="color:#b8860b;">Drop.</span>
            </h1>

            <p class="text-secondary fs-5 mb-4">
                Discover our exclusive collection of luxury fragrances
                carefully selected to express your personality and style.
            </p>

            <a href="products.php"
               class="btn btn-lg text-white rounded-pill px-5 py-3"
               style="background:#b8860b;">
                Explore Collection
                <i class="bi bi-arrow-right ms-2"></i>
            </a>

        </div>

        <div class="col-lg-6">

            <img src="assets/images/hero-perfume.jpg"
                 onerror="this.src='https://placehold.co/800x600/f0e5d5/9b762b?text=ESSENCE+PERFUMES'"
                 class="img-fluid rounded-4 shadow"
                 style="width:100%; height:430px; object-fit:cover;"
                 alt="Luxury Perfume">

        </div>

    </div>
</section>


<!-- FEATURES -->
<section class="bg-white py-4">
    <div class="container">

        <div class="row text-center g-4">

            <div class="col-md-4">
                <i class="bi bi-gem fs-2" style="color:#b8860b;"></i>
                <h6 class="fw-bold mt-2">Premium Quality</h6>
                <p class="text-secondary small">Carefully selected fragrances.</p>
            </div>

            <div class="col-md-4">
                <i class="bi bi-truck fs-2" style="color:#b8860b;"></i>
                <h6 class="fw-bold mt-2">Reliable Delivery</h6>
                <p class="text-secondary small">Your order delivered to your door.</p>
            </div>

            <div class="col-md-4">
                <i class="bi bi-shield-check fs-2" style="color:#b8860b;"></i>
                <h6 class="fw-bold mt-2">Secure Shopping</h6>
                <p class="text-secondary small">A simple and secure shopping experience.</p>
            </div>

        </div>

    </div>
</section>


<!-- CATEGORIES -->
<section class="container py-5">

    <div class="text-center mb-5">
        <p class="text-uppercase fw-semibold"
           style="color:#b8860b; letter-spacing:3px;">
            Find Your Fragrance
        </p>

        <h2 class="fw-bold" style="color:#40352d;">
            Shop By Category
        </h2>

        <p class="text-secondary">
            Explore fragrances for every style and occasion.
        </p>
    </div>

    <div class="row g-4">

        <?php if ($categories && mysqli_num_rows($categories) > 0): ?>

            <?php while ($category = mysqli_fetch_assoc($categories)): ?>

                <div class="col-md-3 col-sm-6">

                    <a href="products.php?category=<?= (int)$category['id'] ?>"
                       class="text-decoration-none">

                        <div class="bg-white text-center p-4 rounded-4 shadow-sm h-100">

                            <i class="bi bi-flower1 display-4"
                               style="color:#b8860b;"></i>

                            <h5 class="fw-bold mt-3 text-dark">
                                <?= htmlspecialchars($category['category_name']) ?>
                            </h5>

                            <span class="small" style="color:#b8860b;">
                                Explore Collection
                            </span>

                        </div>

                    </a>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="col-12 text-center">
                <p class="text-secondary">No categories available yet.</p>
            </div>

        <?php endif; ?>

    </div>

</section>


<!-- FEATURED PRODUCTS -->
<section class="py-5 bg-white">

    <div class="container">

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>
                <p class="text-uppercase fw-semibold mb-1"
                   style="color:#b8860b; letter-spacing:3px;">
                    Our Selection
                </p>

                <h2 class="fw-bold" style="color:#40352d;">
                    Featured Perfumes
                </h2>
            </div>

            <a href="products.php"
               class="text-decoration-none fw-semibold"
               style="color:#b8860b;">
                View All <i class="bi bi-arrow-right"></i>
            </a>

        </div>

        <div class="row g-4">

            <?php if ($result && mysqli_num_rows($result) > 0): ?>

                <?php while ($product = mysqli_fetch_assoc($result)): ?>

                    <div class="col-lg-3 col-md-6">

                        <div class="card border-0 shadow-sm rounded-4 h-100">

                            <?php
                            $imagePath = "assets/images/" . $product['image'];

                            if (!empty($product['image']) && file_exists($imagePath)) {
                                $image = $imagePath;
                            } else {
                                $image = "https://placehold.co/500x500/f0e5d5/9b762b?text=Perfume";
                            }
                            ?>

                            <img src="<?= htmlspecialchars($image) ?>"
                                 class="card-img-top rounded-top-4"
                                 style="height:250px; object-fit:cover;"
                                 alt="<?= htmlspecialchars($product['product_name']) ?>">

                            <div class="card-body p-4">

                                <p class="small text-secondary mb-1">
                                    <?= htmlspecialchars($product['brand']) ?>
                                </p>

                                <h5 class="fw-bold">
                                    <?= htmlspecialchars($product['product_name']) ?>
                                </h5>

                                <div class="d-flex justify-content-between align-items-center mt-3">

                                    <h5 class="fw-bold mb-0"
                                        style="color:#b8860b;">
                                        $<?= number_format((float)$product['price'], 2) ?>
                                    </h5>

                                    <a href="products.php"
                                       class="btn btn-outline-warning rounded-pill btn-sm">
                                        View Product
                                    </a>

                                </div>

                            </div>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="col-12 text-center py-4">
                    <p class="text-secondary">No products available yet.</p>
                </div>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- FOOTER -->
<footer class="py-5" style="background:#40352d; color:white;">

    <div class="container">

        <div class="row g-4">

            <div class="col-md-6">

                <h2 class="fw-bold" style="color:#e5c17b;">
                    ESSENCE.
                </h2>

                <p class="text-light">
                    Discover elegance through our exclusive perfume collection.
                    Find a fragrance that represents you.
                </p>

            </div>

            <div class="col-md-3">

                <h6 class="fw-bold mb-3">Quick Links</h6>

                <p><a href="index.php" class="text-white text-decoration-none">Home</a></p>
                <p><a href="products.php" class="text-white text-decoration-none">Shop</a></p>
                <p><a href="login.php" class="text-white text-decoration-none">Login</a></p>

            </div>

            <div class="col-md-3">

                <h6 class="fw-bold mb-3">Contact</h6>

                <p><i class="bi bi-envelope me-2"></i> info@essence.com</p>
                <p><i class="bi bi-geo-alt me-2"></i> Mogadishu, Somalia</p>

            </div>

        </div>

        <hr class="border-light">

        <p class="text-center mb-0 small">
            © <?= date('Y') ?> ESSENCE. All Rights Reserved.
        </p>

    </div>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>