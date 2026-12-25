<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Customer statistics
$totalCustomers = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role='customer'")
)['total'];

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, name, email, created_at
         FROM users
         WHERE role = 'customer'
         AND (name LIKE ? OR email LIKE ?)
         ORDER BY created_at DESC"
    );

    $term = "%$search%";
    mysqli_stmt_bind_param($stmt, "ss", $term, $term);
    mysqli_stmt_execute($stmt);
    $customers = mysqli_stmt_get_result($stmt);
} else {
    $customers = mysqli_query(
        $conn,
        "SELECT id, name, email, created_at
         FROM users
         WHERE role = 'customer'
         ORDER BY created_at DESC"
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Customers | ESSENCE</title>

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

.stat-card,
.content-card {
    background: white;
    border-radius: 14px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
}

.stat-card h2 {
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
    background: #f8f4ed;
    color: #8b6b39;
    white-space: nowrap;
}

.table td {
    vertical-align: middle;
}

.customer-avatar {
    width: 38px;
    height: 38px;
    background: #f5eee3;
    color: #a77b35;
    border-radius: 50%;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    font-weight: bold;
    margin-right: 10px;
}

@media(max-width:768px) {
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
    <a href="manage_orders.php">Orders</a>
    <a href="manage_users.php" class="active">Customers</a>
    <a href="../index.php">View Store</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <div class="mb-4">
        <h2 class="fw-bold">Manage Customers</h2>
        <p class="text-muted">View and manage your registered customers.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <p class="text-muted mb-2">Total Customers</p>
                <h2><?= $totalCustomers ?></h2>
                <small class="text-muted">Registered customer accounts</small>
            </div>
        </div>
    </div>

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <h5 class="fw-bold mb-0">Customer List</h5>

            <form method="GET" class="d-flex gap-2">
                <input type="text"
                       name="search"
                       class="form-control"
                       placeholder="Search name or email..."
                       value="<?= htmlspecialchars($search) ?>">

                <button class="btn gold-btn">Search</button>

                <?php if ($search !== ''): ?>
                    <a href="manage_users.php" class="btn btn-outline-secondary">
                        Reset
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Email Address</th>
                        <th>Registration Date</th>
                        <th>Account Type</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($customers && mysqli_num_rows($customers) > 0): ?>

                    <?php while ($customer = mysqli_fetch_assoc($customers)): ?>
                    <tr>
                        <td>#<?= $customer['id'] ?></td>

                        <td>
                            <span class="customer-avatar">
                                <?= strtoupper(substr($customer['name'], 0, 1)) ?>
                            </span>
                            <?= htmlspecialchars($customer['name']) ?>
                        </td>

                        <td><?= htmlspecialchars($customer['email']) ?></td>

                        <td>
                            <?= date('M d, Y', strtotime($customer['created_at'])) ?>
                        </td>

                        <td>
                            <span class="badge bg-light text-dark border">
                                Customer
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            No customers found.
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