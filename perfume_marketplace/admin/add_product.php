<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$message = "";
$messageType = "";

$product_name = "";
$brand = "";
$description = "";
$price = "";
$stock = "";
$category_id = "";

// Get categories
$categories = mysqli_query(
    $conn,
    "SELECT * FROM categories ORDER BY category_name"
);

// Save product
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $product_name = trim($_POST['product_name'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? '';
    $stock = $_POST['stock'] ?? '';
    $category_id = $_POST['category_id'] ?? '';

    if (
        $product_name === '' ||
        $brand === '' ||
        $price === '' ||
        $stock === '' ||
        $category_id === ''
    ) {
        $message = "Please complete all required fields.";
        $messageType = "danger";

    } elseif (
        !is_numeric($price) ||
        (float)$price < 0 ||
        filter_var($stock, FILTER_VALIDATE_INT) === false ||
        (int)$stock < 0 ||
        filter_var($category_id, FILTER_VALIDATE_INT) === false
    ) {
        $message = "Please enter valid product information.";
        $messageType = "danger";

    } else {

        // Check category
        $categoryCheck = mysqli_prepare(
            $conn,
            "SELECT id FROM categories WHERE id = ?"
        );

        mysqli_stmt_bind_param($categoryCheck, "i", $category_id);
        mysqli_stmt_execute($categoryCheck);

        $categoryResult = mysqli_stmt_get_result($categoryCheck);

        if (mysqli_num_rows($categoryResult) === 0) {

            $message = "Please select a valid category.";
            $messageType = "danger";

        } else {

            $imageName = "";

            // Image upload
            if (
                isset($_FILES['image']) &&
                $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {

                    $message = "Image upload failed.";
                    $messageType = "danger";

                } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {

                    $message = "Image must be smaller than 3MB.";
                    $messageType = "danger";

                } else {

                    $imageInfo = getimagesize($_FILES['image']['tmp_name']);

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (
                        $imageInfo === false ||
                        !isset($allowedTypes[$imageInfo['mime']])
                    ) {

                        $message = "Only valid JPG, PNG or WEBP images are allowed.";
                        $messageType = "danger";

                    } else {

                        $imageName = uniqid('perfume_', true) . '.' .
                            $allowedTypes[$imageInfo['mime']];

                        $uploadDirectory = "../assets/images/";

                        if (!is_dir($uploadDirectory)) {
                            mkdir($uploadDirectory, 0755, true);
                        }

                        if (!move_uploaded_file(
                            $_FILES['image']['tmp_name'],
                            $uploadDirectory . $imageName
                        )) {
                            $message = "Could not upload image.";
                            $messageType = "danger";
                        }
                    }
                }
            }

            // Insert product
            if ($message === "") {

                $sql = "INSERT INTO products
                        (category_id, product_name, brand, description, price, stock, image)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "isssdis",
                    $category_id,
                    $product_name,
                    $brand,
                    $description,
                    $price,
                    $stock,
                    $imageName
                );

                if (mysqli_stmt_execute($stmt)) {

                    header("Location: manage_products.php?added=1");
                    exit();

                } else {

                    if (
                        $imageName !== "" &&
                        file_exists("../assets/images/" . $imageName)
                    ) {
                        unlink("../assets/images/" . $imageName);
                    }

                    $message = "Could not save product. Please try again.";
                    $messageType = "danger";
                }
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

<title>Add Product | ESSENCE</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>

body {
    background: #faf8f5;
    color: #333;
}

.brand-logo {
    font-size: 27px;
    font-weight: 800;
    color: #333;
}

.brand-logo span {
    color: #c49a55;
}

.form-card {
    background: white;
    border: 1px solid #eee5d9;
    border-radius: 18px;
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

.form-control:focus,
.form-select:focus {
    border-color: #c49a55;
    box-shadow: 0 0 0 0.2rem rgba(196,154,85,0.15);
}

.form-label {
    font-weight: 600;
    color: #444;
}

</style>

</head>

<body>

<div class="container py-5">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h3 class="brand-logo mb-1">
                ESSENCE<span>.</span>
            </h3>

            <p class="text-secondary mb-0">
                Administration / Add New Product
            </p>

        </div>

        <a href="manage_products.php"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-2"></i>
            Back to Products

        </a>

    </div>


    <!-- FORM CARD -->
    <div class="row justify-content-center">

        <div class="col-lg-9">

            <div class="form-card shadow-sm overflow-hidden">

                <div class="p-4"
                     style="background:#f5eee3;border-bottom:1px solid #eee5d9;">

                    <h4 class="fw-bold mb-1">
                        <i class="bi bi-plus-circle gold-text me-2"
                           style="color:#c49a55;"></i>
                        Add New Product
                    </h4>

                    <p class="text-secondary mb-0">
                        Enter perfume information and add it to your store.
                    </p>

                </div>


                <div class="p-4 p-md-5">

                    <?php if ($message !== ""): ?>

                        <div class="alert alert-<?= $messageType ?>">
                            <?= htmlspecialchars($message) ?>
                        </div>

                    <?php endif; ?>


                    <form method="POST" enctype="multipart/form-data">

                        <div class="row g-4">

                            <!-- PRODUCT NAME -->
                            <div class="col-md-6">

                                <label class="form-label">
                                    Product Name *
                                </label>

                                <input type="text"
                                       name="product_name"
                                       class="form-control form-control-lg"
                                       placeholder="Example: Dior Sauvage"
                                       value="<?= htmlspecialchars($product_name) ?>"
                                       required>

                            </div>


                            <!-- BRAND -->
                            <div class="col-md-6">

                                <label class="form-label">
                                    Brand *
                                </label>

                                <input type="text"
                                       name="brand"
                                       class="form-control form-control-lg"
                                       placeholder="Example: Dior"
                                       value="<?= htmlspecialchars($brand) ?>"
                                       required>

                            </div>


                            <!-- CATEGORY -->
                            <div class="col-md-6">

                                <label class="form-label">
                                    Category *
                                </label>

                                <select name="category_id"
                                        class="form-select form-select-lg"
                                        required>

                                    <option value="">
                                        Select Category
                                    </option>

                                    <?php while ($category = mysqli_fetch_assoc($categories)): ?>

                                        <option value="<?= (int)$category['id'] ?>"
                                            <?= (string)$category_id === (string)$category['id'] ? 'selected' : '' ?>>

                                            <?= htmlspecialchars($category['category_name']) ?>

                                        </option>

                                    <?php endwhile; ?>

                                </select>

                            </div>


                            <!-- PRICE -->
                            <div class="col-md-3">

                                <label class="form-label">
                                    Price ($) *
                                </label>

                                <input type="number"
                                       name="price"
                                       class="form-control form-control-lg"
                                       placeholder="85.00"
                                       min="0"
                                       step="0.01"
                                       value="<?= htmlspecialchars((string)$price) ?>"
                                       required>

                            </div>


                            <!-- STOCK -->
                            <div class="col-md-3">

                                <label class="form-label">
                                    Stock *
                                </label>

                                <input type="number"
                                       name="stock"
                                       class="form-control form-control-lg"
                                       placeholder="20"
                                       min="0"
                                       step="1"
                                       value="<?= htmlspecialchars((string)$stock) ?>"
                                       required>

                            </div>


                            <!-- DESCRIPTION -->
                            <div class="col-12">

                                <label class="form-label">
                                    Product Description
                                </label>

                                <textarea name="description"
                                          class="form-control"
                                          rows="4"
                                          placeholder="Describe the fragrance..."><?= htmlspecialchars($description) ?></textarea>

                            </div>


                            <!-- IMAGE -->
                            <div class="col-12">

                                <label class="form-label">
                                    Product Image
                                </label>

                                <input type="file"
                                       name="image"
                                       class="form-control form-control-lg"
                                       accept=".jpg,.jpeg,.png,.webp">

                                <small class="text-secondary">
                                    JPG, PNG or WEBP. Maximum file size: 3MB.
                                </small>

                            </div>


                            <!-- BUTTONS -->
                            <div class="col-12">

                                <hr style="border-color:#eee5d9;">

                                <div class="d-flex justify-content-end gap-2">

                                    <a href="manage_products.php"
                                       class="btn btn-light px-4">

                                        Cancel

                                    </a>

                                    <button type="submit"
                                            class="btn gold-btn px-4">

                                        <i class="bi bi-check-circle me-2"></i>
                                        Save Product

                                    </button>

                                </div>

                            </div>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>


    <p class="text-center text-secondary small mt-4">
        © <?= date('Y') ?> ESSENCE. All Rights Reserved.
    </p>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>