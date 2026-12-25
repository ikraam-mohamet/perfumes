<?php
require_once "config/database.php";

$name = "ESSENCE Admin";
$email = "admin@essence.com";
$password = password_hash("123", PASSWORD_DEFAULT);
$role = "admin";

$sql = "INSERT INTO users (name, email, password, role)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
        name = VALUES(name),
        password = VALUES(password),
        role = 'admin'";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "ssss",
    $name,
    $email,
    $password,
    $role
);

if (mysqli_stmt_execute($stmt)) {
    echo "Admin account created/updated successfully!";
    echo "<br>Email: admin@essence.com";
    echo "<br>Password: 123";
} else {
    echo "Error: " . mysqli_error($conn);
}
?>