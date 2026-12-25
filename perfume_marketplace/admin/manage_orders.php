<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$message = "";

// Update order status
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_status'])) {
    $order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';

    $allowed_statuses = ['Pending', 'Processing', 'Completed', 'Cancelled'];

    if ($order_id && in_array($status, $allowed_statuses, true)) {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE orders SET status = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "si", $status, $order_id);

        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) >= 0) {
            header("Location: manage_orders.php?updated=1");
            exit;
        } else {
            $message = "Unable to update order status.";
        }
    } else {
        $message = "Invalid order information.";
    }
}

// Statistics
$totalOrders = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders")
)['total'];

$pendingOrders = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE status='Pending'")
)['total'];

$completedOrders = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE status='Completed'")
)['total'];

$totalSales = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COALESCE(SUM(total_amount),0) AS total FROM orders WHERE status='Completed'")
)['total'];

// Search orders
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT orders.*, users.name, users.email
         FROM orders
         JOIN users ON orders.user_id = users.id
         WHERE users.name LIKE ? OR users.email LIKE ? OR CAST(orders.id AS CHAR) LIKE ?
         ORDER BY orders.created_at DESC"
    );

    $term = "%$search%";
    mysqli_stmt_bind_param($stmt, "sss", $term, $term, $term);
    mysqli_stmt_execute($stmt);
    $orders = mysqli_stmt_get_result($stmt);
} else {
    $orders = mysqli_query(
        $conn,
        "SELECT orders.*, users.name, users.email
         FROM orders
         JOIN users ON orders.user_id = users.id
         ORDER BY orders.created_at DESC"
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Orders | ESSENCE</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #faf8f5;
    font-family: Arial, sans-serif;
    color: #333;
}

.sidebar {
    width: 250px;
    min-height: 100vh;
    background: white;
    border-right: 1px solid #eee;
    position: fixed;
    padding: 30px 20px;
}

.brand {
    color: #c49a55;
    font-size: 25px;
    font-weight: bold;
    margin-bottom: 40px;
}

.sidebar a {
    display: block;
    text-decoration: none;
    color: #555;
    padding: 13px 15px;
    border-radius: 8px;
    margin-bottom: 8px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #f5eee3;
    color: #a77b35;
}

.main {
    margin-left: 250px;
    padding: 35px;
}

.stat-card, .content-card {
    background: white;
    border-radius: 14px;
    padding: 22px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
}

.stat-card h3 {
    color: #c49a55;
    font-weight: bold;
}

.gold-btn {
    background: #c49a55;
    color: white;
    border: none;
}

.gold-btn:hover {
    background: #a77b35;
    color: white;
}

.table th {
    color: #8b6b39;
    background: #f8f4ed;
    white-space: nowrap;
}

.table td {
    vertical-align: middle;
}

.status {
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.Pending { background: #fff3cd; color: #856404; }
.Processing { background: #dbeafe; color: #1e40af; }
.Completed { background: #d1e7dd; color: #146c43; }
.Cancelled { background: #f8d7da; color: #842029; }

@media(max-width: 768px) {
    .sidebar {
        position: relative;
        width: 100%;
        min-height: auto;
    }
    .main {
        margin-left: 0;
        padding: 20px;
    }
}
</style>
</head>

<body>

<div class="sidebar">
    <div class="brand">ESSENCE.</div>
    <a href="dashboard.php">Dashboard</a>
    <a href="manage_products.php">Products</a>
    <a href="manage_orders.php" class="active">Orders</a>
    <a href="manage_users.php">Customers</a>
    <a href="../index.php">View Store</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <div class="mb-4">
        <h2 class="fw-bold">Manage Orders</h2>
        <p class="text-muted">View and manage customer orders.</p>
    </div>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Order status updated successfully!</div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <p class="text-muted mb-1">Total Orders</p>
                <h3><?= $totalOrders ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <p class="text-muted mb-1">Pending Orders</p>
                <h3><?= $pendingOrders ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <p class="text-muted mb-1">Completed Orders</p>
                <h3><?= $completedOrders ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <p class="text-muted mb-1">Completed Sales</p>
                <h3>$<?= number_format((float)$totalSales, 2) ?></h3>
            </div>
        </div>
    </div>

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h5 class="fw-bold mb-0">All Customer Orders</h5>

            <form method="GET" class="d-flex gap-2">
                <input type="text" name="search"
                       class="form-control"
                       placeholder="Search customer or order..."
                       value="<?= htmlspecialchars($search) ?>">
                <button class="btn gold-btn">Search</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th>Update Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($orders && mysqli_num_rows($orders) > 0): ?>
                    <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                    <tr>
                        <td>#<?= $order['id'] ?></td>
                        <td><?= htmlspecialchars($order['name']) ?></td>
                        <td><?= htmlspecialchars($order['email']) ?></td>
                        <td>$<?= number_format((float)$order['total_amount'], 2) ?></td>
                        <td><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
                        <td><?= htmlspecialchars($order['address']) ?></td>
                        <td>
                            <span class="status <?= htmlspecialchars($order['status']) ?>">
                                <?= htmlspecialchars($order['status']) ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" class="d-flex gap-2">
                                <input type="hidden" name="order_id"
                                       value="<?= $order['id'] ?>">

                                <select name="status" class="form-select form-select-sm">
                                    <?php foreach (['Pending','Processing','Completed','Cancelled'] as $status): ?>
                                        <option value="<?= $status ?>"
                                            <?= $order['status'] === $status ? 'selected' : '' ?>>
                                            <?= $status ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button type="submit" name="update_status"
                                        class="btn gold-btn btn-sm">
                                    Save
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No orders found.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>