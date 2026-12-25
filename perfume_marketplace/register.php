<?php
session_start();
require_once "config/database.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must contain at least 6 characters.";
    } else {

        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        $checkResult = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($checkResult) > 0) {
            $error = "This email is already registered.";
        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $role = "customer";

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $name,
                $email,
                $hashedPassword,
                $role
            );

            if (mysqli_stmt_execute($stmt)) {
                $success = "Account created successfully! You can now login.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Essence</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body style="background:#faf7f0;">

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
    <div class="row justify-content-center align-items-center" style="min-height:75vh;">
        <div class="col-md-7 col-lg-5">

            <div class="card border-0 shadow rounded-4 p-4 p-md-5">

                <div class="text-center mb-4">
                    <h2 class="fw-bold" style="color:#514638;">
                        Create Account
                    </h2>
                    <p class="text-secondary">
                        Join Essence and discover beautiful fragrances.
                    </p>
                </div>

                <?php if($error): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if($success): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success); ?>
                        <a href="login.php" class="fw-bold">Login here</a>
                    </div>
                <?php endif; ?>

                <form method="POST" action="register.php">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input type="text" name="name"
                               class="form-control form-control-lg"
                               placeholder="Enter your full name"
                               value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address</label>
                        <input type="email" name="email"
                               class="form-control form-control-lg"
                               placeholder="Enter your email"
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password"
                               class="form-control form-control-lg"
                               placeholder="Create a password"
                               required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Confirm Password</label>
                        <input type="password" name="confirm_password"
                               class="form-control form-control-lg"
                               placeholder="Confirm your password"
                               required>
                    </div>

                    <button type="submit" class="btn btn-warning btn-lg w-100">
                        Create Account
                    </button>

                </form>

                <div class="text-center mt-4">
                    <p class="text-secondary mb-0">
                        Already have an account?
                        <a href="login.php" class="fw-bold text-decoration-none"
                           style="color:#b18a45;">Login</a>
                    </p>
                </div>

            </div>
        </div>
    </div>
</div>

<footer class="text-center py-3">
    <small class="text-secondary">
        © <?php echo date("Y"); ?> Essence Perfume Boutique.
    </small>
</footer>

</body>
</html>