<?php
session_start();
require_once "../config/database.php";

// Admin protection
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$error = "";

// Get product ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: manage_products.php");
    exit;
}

// Fetch product
$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);

if (!$product) {
    header("Location: manage_products.php");
    exit;
}

// Update product
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_id = (int)($_POST['category_id'] ?? 0);
    $product_name = trim($_POST['product_name'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);

    $imageName = $product['image'];

    if (
        $product_name === '' ||
        $brand === '' ||
        $category_id <= 0 ||
        $price <= 0 ||
        $stock === false ||
        $stock < 0
    ) {
        $error = "Please enter valid product information.";
    }

    // Check category
    if ($error === "") {
        $check = mysqli_prepare($conn, "SELECT id FROM categories WHERE id = ?");
        mysqli_stmt_bind_param($check, "i", $category_id);
        mysqli_stmt_execute($check);

        if (mysqli_stmt_get_result($check)->num_rows === 0) {
            $error = "Invalid category selected.";
        }
    }

    // Image upload (optional)
    if (
        $error === "" &&
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $error = "Image upload failed.";
        } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
            $error = "Image must be smaller than 3MB.";
        } else {
            $imageInfo = getimagesize($_FILES['image']['tmp_name']);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if ($imageInfo === false || !isset($allowed[$imageInfo['mime']])) {
                $error = "Only valid JPG, PNG and WEBP images are allowed.";
            } else {
                $imageName = uniqid("perfume_", true) . "." . $allowed[$imageInfo['mime']];

                if (!move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    "../assets/images/" . $imageName
                )) {
                    $error = "Unable to upload image.";
                    $imageName = $product['image'];
                }
            }
        }
    }

    // Update database
    if ($error === "") {
        $update = mysqli_prepare(
            $conn,
            "UPDATE products SET
             category_id = ?,
             product_name = ?,
             brand = ?,
             description = ?,
             price = ?,
             stock = ?,
             image = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $update,
            "isssdisi",
            $category_id,
            $product_name,
            $brand,
            $description,
            $price,
            $stock,
            $imageName,
            $id
        );

        if (mysqli_stmt_execute($update)) {

            if ($imageName !== $product['image'] && !empty($product['image'])) {
                $oldImage = "../assets/images/" . basename($product['image']);

                if (is_file($oldImage)) {
                    unlink($oldImage);
                }
            }

            header("Location: manage_products.php?updated=1");
            exit;

        } else {
            $error = "Product update failed.";

            if ($imageName !== $product['image']) {
                $newImage = "../assets/images/" . basename($imageName);

                if (is_file($newImage)) {
                    unlink($newImage);
                }
            }
        }
    }
}

// Fetch categories
$categories = mysqli_query(
    $conn,
    "SELECT * FROM categories ORDER BY category_name"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Product | ESSENCE</title>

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
    padding: 40px;
}

.form-card {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
    max-width: 850px;
}

.form-label {
    font-weight: 600;
}

.form-control,
.form-select {
    padding: 12px;
    border-radius: 8px;
    border: 1px solid #e5e0d8;
}

.form-control:focus,
.form-select:focus {
    border-color: #c49a55;
    box-shadow: 0 0 0 .2rem rgba(196,154,85,.15);
}

.btn-gold {
    background: #c49a55;
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 8px;
}

.btn-gold:hover {
    background: #a77b35;
    color: white;
}

.current-image {
    width: 120px;
    height: 120px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid #eee;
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
    <a href="manage_products.php" class="active">Products</a>
    <a href="manage_orders.php">Orders</a>
    <a href="manage_users.php">Customers</a>
    <a href="../index.php">View Store</a>
    <a href="../logout.php">Logout</a>
</div>

<div class="main">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-bold">Edit Product</h2>
            <p class="text-muted">Update perfume product information.</p>
        </div>

        <a href="manage_products.php" class="btn btn-outline-secondary">
            Back to Products
        </a>
    </div>

    <div class="form-card">

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="mb-3">
                <label class="form-label">Product Name</label>
                <input type="text" name="product_name"
                       class="form-control" required
                       value="<?= htmlspecialchars($_POST['product_name'] ?? $product['product_name']) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Brand</label>
                <input type="text" name="brand"
                       class="form-control" required
                       value="<?= htmlspecialchars($_POST['brand'] ?? $product['brand']) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Category</label>

                <select name="category_id" class="form-select" required>
                    <option value="">Choose Category</option>

                    <?php while ($category = mysqli_fetch_assoc($categories)): ?>
                        <option value="<?= $category['id'] ?>"
                            <?= (int)($_POST['category_id'] ?? $product['category_id']) === (int)$category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['category_name']) ?>
                        </option>
                    <?php endwhile; ?>

                </select>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Price ($)</label>
                    <input type="number" name="price"
                           class="form-control" step="0.01"
                           min="0.01" required
                           value="<?= htmlspecialchars($_POST['price'] ?? $product['price']) ?>">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Stock</label>
                    <input type="number" name="stock"
                           class="form-control" min="0"
                           step="1" required
                           value="<?= htmlspecialchars($_POST['stock'] ?? $product['stock']) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description"
                          class="form-control"
                          rows="4"><?= htmlspecialchars($_POST['description'] ?? $product['description']) ?></textarea>
            </div>

            <div class="mb-4">
                <label class="form-label d-block">Current Image</label>

                <?php if (!empty($product['image']) && is_file("../assets/images/" . basename($product['image']))): ?>
                    <img src="../assets/images/<?= htmlspecialchars(basename($product['image'])) ?>"
                         class="current-image mb-3" alt="Product image">
                <?php else: ?>
                    <p class="text-muted">No image available.</p>
                <?php endif; ?>

                <label class="form-label d-block">Choose New Image (Optional)</label>
                <input type="file" name="image" class="form-control"
                       accept=".jpg,.jpeg,.png,.webp">

                <small class="text-muted">JPG, PNG, WEBP — Maximum 3MB.</small>
            </div>

            <button type="submit" class="btn btn-gold">
                Save Changes
            </button>

            <a href="manage_products.php"
               class="btn btn-light border px-4 ms-2">
                Cancel
            </a>

        </form>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>