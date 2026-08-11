<?php
session_start();
require_once 'db_connect.php';

// Security check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$username = htmlspecialchars($_SESSION['username']);
$role = htmlspecialchars($_SESSION['role']);

if (isset($_SESSION['role']) && $_SESSION['role'] === 'cashier') {
    header("Location: pos.php?error=access_denied");
    exit;
}

$success_msg = '';
$error_msg = '';

// Handle form submission for adding a product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $category_id = trim($_POST['category_id']);
    $barcode = trim($_POST['barcode'] ?? '');
    $price = trim($_POST['price']);
    $stock_quantity = trim($_POST['stock_quantity']);

    if (empty($name) || empty($category_id) || empty($price) || $stock_quantity === '') {
        $error_msg = "Please fill in all required fields.";
    } elseif (!is_numeric($price) || !is_numeric($stock_quantity)) {
        $error_msg = "Price and Stock Quantity must be numeric.";
    } else {
        $barcode_val = !empty($barcode) ? $barcode : null;
        $description = trim($_POST['description'] ?? '');
        
        $stmt = $conn->prepare("INSERT INTO Products (name, category_id, barcode, price, stock_quantity, description) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sisdis", $name, $category_id, $barcode_val, $price, $stock_quantity, $description);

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

// Fetch all products with their category names via JOIN
$products = [];
$sql = "SELECT p.id, p.name, p.price, p.stock_quantity, c.name as category_name 
        FROM Products p 
        LEFT JOIN Categories c ON p.category_id = c.id 
        ORDER BY p.id DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - BusinessFlow</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .navbar-brand { font-weight: bold; letter-spacing: 0.5px; }
        .card { border-radius: 0.5rem; }
        .table th { background-color: #f8f9fa; font-weight: 600; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'navbar.php'; ?>

    <!-- Main Content -->
    <div class="container mt-4 mb-5">
        
        <?php if(!empty($success_msg)): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars($success_msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if(!empty($error_msg)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($error_msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Add Product Form -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                        <h5 class="card-title fw-bold text-dark mb-0"><i class="bi bi-plus-circle text-primary me-2"></i>Add New Product</h5>
                    </div>
                    <div class="card-body pt-3">
                        <form action="products.php" method="POST">
                            <input type="hidden" name="add_product" value="1">
                            
                            <div class="mb-3">
                                <label for="name" class="form-label fw-semibold text-muted small text-uppercase">Product Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. Wireless Mouse">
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
                                <select class="form-select" id="category_id" name="category_id" required>
                                    <option value="" disabled selected>Select a category</option>
                                    <?php foreach($categories as $category): ?>
                                        <option value="<?php echo htmlspecialchars($category['id']); ?>">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="barcode" class="form-label fw-semibold text-muted small text-uppercase">Barcode</label>
                                <input type="text" class="form-control" id="barcode" name="barcode" placeholder="Optional">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="price" class="form-label fw-semibold text-muted small text-uppercase">Price ($) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" required placeholder="0.00">
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label for="stock_quantity" class="form-label fw-semibold text-muted small text-uppercase">Stock <span class="text-danger">*</span></label>
                                    <input type="number" min="0" class="form-control" id="stock_quantity" name="stock_quantity" required placeholder="0">
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary fw-bold">Save Product</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Inventory List -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                        <h5 class="card-title fw-bold text-dark mb-0"><i class="bi bi-box-seam text-primary me-2"></i>Current Inventory</h5>
                        <span class="badge bg-primary rounded-pill"><?php echo count($products); ?> Items</span>
                    </div>
                    <div class="card-body pt-3">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="text-muted small text-uppercase">ID</th>
                                        <th scope="col" class="text-muted small text-uppercase">Name</th>
                                        <th scope="col" class="text-muted small text-uppercase">Category</th>
                                        <th scope="col" class="text-muted small text-uppercase text-end">Price</th>
                                        <th scope="col" class="text-muted small text-uppercase text-center">Stock</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($products) > 0): ?>
                                        <?php foreach($products as $product): ?>
                                            <tr>
                                                <td class="text-secondary fw-semibold">#<?php echo htmlspecialchars($product['id']); ?></td>
                                                <td class="fw-bold text-dark"><?php echo htmlspecialchars($product['name']); ?></td>
                                                <td>
                                                    <?php if(!empty($product['category_name'])): ?>
                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary-subtle"><?php echo htmlspecialchars($product['category_name']); ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-muted border">Uncategorized</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end fw-semibold text-success">$<?php echo number_format($product['price'], 2); ?></td>
                                                <td class="text-center">
                                                    <?php 
                                                        $stock = $product['stock_quantity'];
                                                        $badge_class = 'bg-success';
                                                        if($stock == 0) $badge_class = 'bg-danger';
                                                        elseif($stock < 10) $badge_class = 'bg-warning text-dark';
                                                    ?>
                                                    <span class="badge <?php echo $badge_class; ?> rounded-pill px-3"><?php echo htmlspecialchars($stock); ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted">
                                                <i class="bi bi-inbox fs-1 d-block mb-3 text-secondary opacity-50"></i>
                                                <p class="mb-0 fs-5">No products found.</p>
                                                <small>Add your first product using the form!</small>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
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
