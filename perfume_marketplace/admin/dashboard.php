<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Statistics
$productsCount = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM products")
)['total'];

$customersCount = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role='customer'")
)['total'];

$ordersCount = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders")
)['total'];

$salesResult = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total_amount), 0) AS total
     FROM orders WHERE status != 'Cancelled'"
);
$totalSales = mysqli_fetch_assoc($salesResult)['total'];

// Recent Orders
$latestOrders = mysqli_query(
    $conn,
    "SELECT orders.*, users.name
     FROM orders
     JOIN users ON orders.user_id = users.id
     ORDER BY orders.id DESC LIMIT 5"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ESSENCE | Admin Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body style="background:#faf8f5;">

<div class="container-fluid">
<div class="row">

<!-- SIDEBAR -->
<aside class="col-lg-2 col-md-3 p-0 min-vh-100"
       style="background:#ffffff;border-right:1px solid #eee5d9;">

    <div class="p-4 border-bottom">
        <h3 class="fw-bold mb-0" style="color:#333333;">
            ESSENCE<span style="color:#c49a55;">.</span>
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

        <a href="dashboard.php"
           class="d-flex align-items-center gap-3 p-3 rounded-3 text-decoration-none mb-2"
           style="background:#f5eee3;color:#a77b35;">
            <i class="bi bi-grid-1x2-fill"></i>
            Dashboard
        </a>

        <a href="manage_products.php"
           class="d-flex align-items-center gap-3 p-3 rounded-3 text-decoration-none mb-2"
           style="color:#555;">
            <i class="bi bi-box-seam"></i>
            Products
        </a>

        <a href="manage_orders.php"
           class="d-flex align-items-center gap-3 p-3 rounded-3 text-decoration-none mb-2"
           style="color:#555;">
            <i class="bi bi-bag-check"></i>
            Orders
        </a>

        <a href="manage_users.php"
           class="d-flex align-items-center gap-3 p-3 rounded-3 text-decoration-none mb-2"
           style="color:#555;">
            <i class="bi bi-people"></i>
            Customers
        </a>

        <hr style="border-color:#eee5d9;">

        <p class="small fw-bold mb-2"
           style="color:#b29b78;">
            OTHER
        </p>

        <a href="../index.php"
           class="d-flex align-items-center gap-3 p-3 rounded-3 text-decoration-none mb-2"
           style="color:#555;">
            <i class="bi bi-shop"></i>
            View Store
        </a>

        <a href="../logout.php"
           class="d-flex align-items-center gap-3 p-3 rounded-3 text-decoration-none"
           style="color:#b94b4b;">
            <i class="bi bi-box-arrow-right"></i>
            Logout
        </a>

    </div>
</aside>


<!-- MAIN CONTENT -->
<main class="col-lg-10 col-md-9 p-4">

    <!-- HEADER -->
    <div class="bg-white rounded-4 shadow-sm p-4 mb-4
                d-flex justify-content-between align-items-center">

        <div>
            <h4 class="fw-bold mb-1" style="color:#333;">
                Dashboard Overview
            </h4>

            <small class="text-secondary">
                Welcome back to ESSENCE Administration Panel.
            </small>
        </div>

        <div class="text-end">
            <span class="badge rounded-pill px-3 py-2"
                  style="background:#f5eee3;color:#a77b35;">
                <i class="bi bi-shield-check"></i> ADMIN
            </span>

            <div class="small fw-semibold mt-2" style="color:#444;">
                <?= htmlspecialchars($_SESSION['user_name'] ?? 'Administrator') ?>
            </div>
        </div>

    </div>


    <!-- STATISTICS -->
    <div class="row g-4 mb-4">

        <div class="col-xl-3 col-sm-6">
            <div class="bg-white rounded-4 shadow-sm p-4 h-100">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-secondary mb-2">Total Products</p>
                        <h2 class="fw-bold" style="color:#333;">
                            <?= $productsCount ?>
                        </h2>
                    </div>

                    <div class="rounded-3 p-3 align-self-start"
                         style="background:#f5eee3;color:#b58a45;">
                        <i class="bi bi-box-seam fs-3"></i>
                    </div>
                </div>
                <small class="text-secondary">Products in store</small>
            </div>
        </div>


        <div class="col-xl-3 col-sm-6">
            <div class="bg-white rounded-4 shadow-sm p-4 h-100">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-secondary mb-2">Customers</p>
                        <h2 class="fw-bold" style="color:#333;">
                            <?= $customersCount ?>
                        </h2>
                    </div>

                    <div class="rounded-3 p-3 align-self-start"
                         style="background:#f7f1e8;color:#a77b35;">
                        <i class="bi bi-people fs-3"></i>
                    </div>
                </div>
                <small class="text-secondary">Registered customers</small>
            </div>
        </div>


        <div class="col-xl-3 col-sm-6">
            <div class="bg-white rounded-4 shadow-sm p-4 h-100">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-secondary mb-2">Total Orders</p>
                        <h2 class="fw-bold" style="color:#333;">
                            <?= $ordersCount ?>
                        </h2>
                    </div>

                    <div class="rounded-3 p-3 align-self-start"
                         style="background:#f5eee3;color:#b58a45;">
                        <i class="bi bi-bag-check fs-3"></i>
                    </div>
                </div>
                <small class="text-secondary">All customer orders</small>
            </div>
        </div>


        <div class="col-xl-3 col-sm-6">
            <div class="bg-white rounded-4 shadow-sm p-4 h-100">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-secondary mb-2">Total Sales</p>
                        <h2 class="fw-bold" style="color:#333;">
                            $<?= number_format((float)$totalSales, 2) ?>
                        </h2>
                    </div>

                    <div class="rounded-3 p-3 align-self-start"
                         style="background:#f5eee3;color:#b58a45;">
                        <i class="bi bi-currency-dollar fs-3"></i>
                    </div>
                </div>
                <small class="text-secondary">Excluding cancelled orders</small>
            </div>
        </div>

    </div>


    <!-- QUICK ACTIONS -->
    <div class="bg-white rounded-4 shadow-sm p-4 mb-4">

        <h5 class="fw-bold mb-3" style="color:#333;">
            Quick Actions
        </h5>

        <div class="row g-3">

            <div class="col-md-4">
                <a href="manage_products.php"
                   class="btn w-100 p-3 text-start rounded-3 text-white"
                   style="background:#b58a45;">
                    <i class="bi bi-box-seam me-2"></i>
                    Manage Products
                </a>
            </div>

            <div class="col-md-4">
                <a href="manage_orders.php"
                   class="btn w-100 p-3 text-start rounded-3"
                   style="background:#f5eee3;color:#8e692f;">
                    <i class="bi bi-bag-check me-2"></i>
                    Manage Orders
                </a>
            </div>

            <div class="col-md-4">
                <a href="manage_users.php"
                   class="btn w-100 p-3 text-start rounded-3"
                   style="background:#f5eee3;color:#8e692f;">
                    <i class="bi bi-people me-2"></i>
                    Manage Customers
                </a>
            </div>

        </div>
    </div>


    <!-- RECENT ORDERS -->
    <div class="bg-white rounded-4 shadow-sm p-4">

        <div class="d-flex justify-content-between align-items-center mb-4">

            <h5 class="fw-bold mb-0" style="color:#333;">
                Recent Orders
            </h5>

            <a href="manage_orders.php"
               class="text-decoration-none fw-semibold"
               style="color:#b58a45;">
                View All <i class="bi bi-arrow-right"></i>
            </a>

        </div>

        <div class="table-responsive">

            <table class="table align-middle">

                <thead style="background:#faf8f5;">
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($latestOrders && mysqli_num_rows($latestOrders) > 0): ?>

                    <?php while ($order = mysqli_fetch_assoc($latestOrders)): ?>

                        <tr>
                            <td class="fw-bold">
                                #<?= (int)$order['id'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($order['name']) ?>
                            </td>

                            <td>
                                <?= date('d M Y', strtotime($order['created_at'])) ?>
                            </td>

                            <td class="fw-bold">
                                $<?= number_format((float)$order['total_amount'], 2) ?>
                            </td>

                            <td>
                                <?php
                                $status = $order['status'];
                                $badgeClass = 'background:#f5eee3;color:#98702f;';

                                if ($status === 'Completed') {
                                    $badgeClass = 'background:#e8f4e9;color:#347747;';
                                } elseif ($status === 'Cancelled') {
                                    $badgeClass = 'background:#fbe9e7;color:#b94b4b;';
                                } elseif ($status === 'Processing') {
                                    $badgeClass = 'background:#e8f0f7;color:#456b8a;';
                                }
                                ?>

                                <span class="badge rounded-pill px-3 py-2"
                                      style="<?= $badgeClass ?>">
                                    <?= htmlspecialchars($status) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="text-center text-secondary py-4">
                            No orders available yet.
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