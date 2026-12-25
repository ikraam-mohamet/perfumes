<?php
session_start();
require_once "config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT id, name, email, password, role FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: index.php");
            }
            exit;
        }
    }

    $error = "Invalid email or password.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Essence</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body style="background:#faf7f0;">

<nav class="navbar bg-white shadow-sm py-3">
    <div class="container">
        <a href="index.php" class="navbar-brand fs-3 fw-bold"
           style="color:#b18a45;">ESSENCE.</a>
        <a href="products.php" class="btn btn-outline-warning">Continue Shopping</a>
    </div>
</nav>

<div class="container py-5">
    <div class="row justify-content-center align-items-center" style="min-height:70vh;">
        <div class="col-md-6 col-lg-5">

            <div class="card border-0 shadow rounded-4 p-4 p-md-5">

                <div class="text-center mb-4">
                    <h2 class="fw-bold" style="color:#514638;">Welcome Back</h2>
                    <p class="text-secondary">Login to your Essence account.</p>
                </div>

                <?php if($error): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="email"
                               class="form-control form-control-lg"
                               placeholder="Enter your email" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password"
                               class="form-control form-control-lg"
                               placeholder="Enter your password" required>
                    </div>

                    <button type="submit" class="btn btn-warning btn-lg w-100">
                        Login
                    </button>

                </form>

                <div class="text-center mt-4">
                    <p class="text-secondary mb-0">
                        Don't have an account?
                        <a href="register.php" class="fw-bold text-decoration-none"
                           style="color:#b18a45;">Register</a>
                    </p>
                </div>

            </div>

        </div>
    </div>
</div>

<footer class="text-center py-3">
    <small class="text-secondary">© <?php echo date("Y"); ?> Essence Perfume Boutique.</small>
</footer>

</body>
</html>