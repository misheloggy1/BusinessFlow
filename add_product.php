<?php
session_start();
require_once 'db_connect.php';

// Security check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$role = htmlspecialchars($_SESSION['role']);
if ($role === 'cashier') {
    header("Location: pos.php?error=access_denied");
    exit;
}

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $category_id = trim($_POST['category_id']);
    $barcode = trim($_POST['barcode']);
    $price = trim($_POST['price']);
    $stock_quantity = trim($_POST['stock_quantity']);

    if (empty($name) || empty($category_id) || empty($barcode) || empty($price) || $stock_quantity === '') {
        $error_msg = "Please fill in all required fields.";
    } elseif (!is_numeric($price) || !is_numeric($stock_quantity)) {
        $error_msg = "Price and Stock Quantity must be numeric.";
    } else {
        $description = trim($_POST['description'] ?? '');
        $stmt = $conn->prepare("INSERT INTO Products (name, category_id, barcode, price, stock_quantity, description) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sisdis", $name, $category_id, $barcode, $price, $stock_quantity, $description);

        if ($stmt->execute()) {
            $success_msg = "Product added successfully!";
        } else {
            if ($conn->errno === 1062) {
                $error_msg = "Error: That barcode already exists!";
            } else {
                $error_msg = "Error adding product: " . $stmt->error;
            }
        }
        $stmt->close();
    }
}

// Fetch categories for dropdown
$categories = [];
$cat_result = $conn->query("SELECT id, name FROM Categories ORDER BY name ASC");
if ($cat_result && $cat_result->num_rows > 0) {
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - BusinessFlow</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .card { border-radius: 0.5rem; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'navbar.php'; ?>

    <div class="container mt-5 mb-5">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary text-white pt-3 pb-2">
                        <h5 class="fw-bold"><i class="bi bi-box-seam me-2"></i>Add New Product</h5>
                    </div>
                    <div class="card-body p-4">
                        <?php if(!empty($success_msg)): ?>
                            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                                <i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars($success_msg); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if(!empty($error_msg)): ?>
                            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($error_msg); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form action="add_product.php" method="POST">
                            <input type="hidden" name="add_product" value="1">
                            
                            <div class="mb-3">
                                <label for="name" class="form-label fw-semibold text-muted small text-uppercase">Product Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-lg" id="name" name="name" required placeholder="e.g. Wireless Mouse">
                                <div class="mt-2 text-end">
                                    <button type="button" class="btn btn-sm text-white fw-bold shadow-sm rounded-pill px-3 py-2" id="generate-ai-btn" style="background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%); border: none; transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 10px rgba(37, 117, 252, 0.3)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                                        <i class="bi bi-stars me-1 text-warning"></i> Generate AI Description
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label fw-semibold text-muted small text-uppercase">Product Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3" placeholder="AI description will appear here..."></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="category_id" class="form-label fw-semibold text-muted small text-uppercase">Category <span class="text-danger">*</span></label>
                                <select class="form-select form-select-lg" id="category_id" name="category_id" required>
                                    <option value="" disabled selected>Select a category</option>
                                    <?php foreach($categories as $category): ?>
                                        <option value="<?php echo htmlspecialchars($category['id']); ?>">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label for="barcode" class="form-label fw-semibold text-muted small text-uppercase">Barcode <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-upc"></i></span>
                                    <input type="text" class="form-control form-control-lg" id="barcode" name="barcode" required placeholder="Scan or type barcode">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="price" class="form-label fw-semibold text-muted small text-uppercase">Price ($) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0" class="form-control form-control-lg" id="price" name="price" required placeholder="0.00">
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label for="stock_quantity" class="form-label fw-semibold text-muted small text-uppercase">Initial Stock <span class="text-danger">*</span></label>
                                    <input type="number" min="0" class="form-control form-control-lg" id="stock_quantity" name="stock_quantity" required placeholder="0">
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg fw-bold shadow-sm">Save Product</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('generate-ai-btn').addEventListener('click', function() {
            const productName = document.getElementById('name').value.trim();
            const descBox = document.getElementById('description');
            
            if (!productName) {
                alert('Please enter a product name first.');
                return;
            }
            
            // Set loading state
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Generating...';
            
            // Fetch description and category suggestions simultaneously
            const fetchDesc = fetch('ai_describer.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'product_name=' + encodeURIComponent(productName)
            }).then(response => response.json());

            const fetchCat = fetch('ai_suggest_category.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'product_name=' + encodeURIComponent(productName)
            }).then(response => response.json());

            Promise.all([fetchDesc, fetchCat])
            .then(([descData, catData]) => {
                // Handle description
                if (descData.success) {
                    descBox.value = descData.description;
                } else {
                    alert('Error generating description: ' + descData.error);
                }

                // Handle category suggestion
                if (catData.success && catData.category_id) {
                    const categoryDropdown = document.getElementById('category_id');
                    if (categoryDropdown) {
                        categoryDropdown.value = catData.category_id;
                    }
                } else if (!catData.success) {
                    console.error('Category suggestion error:', catData.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An unexpected error occurred while contacting the server.');
            })
            .finally(() => {
                // Reset button state
                this.disabled = false;
                this.innerHTML = '<i class="bi bi-stars me-1 text-warning"></i> Generate AI Description';
            });
        });
    </script>
</body>
</html>
