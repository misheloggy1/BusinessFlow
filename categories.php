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

// Ensure cashiers cannot access this page
if (isset($_SESSION['role']) && $_SESSION['role'] === 'cashier') {
    header("Location: pos.php?error=access_denied");
    exit;
}

$success_msg = '';
$error_msg = '';

// Handle form submission for adding a category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name']);

    if (empty($name)) {
        $error_msg = "Please enter a category name.";
    } else {
        $stmt = $conn->prepare("INSERT INTO Categories (name) VALUES (?)");
        $stmt->bind_param("s", $name);

        if ($stmt->execute()) {
            $success_msg = "Category added successfully!";
        } else {
            // Check for duplicate entry error (1062)
            if ($conn->errno === 1062) {
                $error_msg = "Category already exists.";
            } else {
                $error_msg = "Error adding category: " . $stmt->error;
            }
        }
        $stmt->close();
    }
}

// Fetch all categories
$categories = [];
$result = $conn->query("SELECT id, name FROM Categories ORDER BY name ASC");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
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
    <title>Categories - BusinessFlow</title>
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
            <!-- Add Category Form -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                        <h5 class="card-title fw-bold text-dark mb-0"><i class="bi bi-tags text-primary me-2"></i>Add New Category</h5>
                    </div>
                    <div class="card-body pt-3">
                        <form action="categories.php" method="POST">
                            <input type="hidden" name="add_category" value="1">
                            
                            <div class="mb-4">
                                <label for="name" class="form-label fw-semibold text-muted small text-uppercase">Category Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. Beverages">
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary fw-bold">Save Category</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Categories List -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                        <h5 class="card-title fw-bold text-dark mb-0"><i class="bi bi-list-ul text-primary me-2"></i>Manage Categories</h5>
                        <span class="badge bg-primary rounded-pill"><?php echo count($categories); ?> Categories</span>
                    </div>
                    <div class="card-body pt-3">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="text-muted small text-uppercase">ID</th>
                                        <th scope="col" class="text-muted small text-uppercase">Name</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($categories) > 0): ?>
                                        <?php foreach($categories as $category): ?>
                                            <tr>
                                                <td class="text-secondary fw-semibold">#<?php echo htmlspecialchars($category['id']); ?></td>
                                                <td class="fw-bold text-dark"><?php echo htmlspecialchars($category['name']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="2" class="text-center py-5 text-muted">
                                                <i class="bi bi-inbox fs-1 d-block mb-3 text-secondary opacity-50"></i>
                                                <p class="mb-0 fs-5">No categories found.</p>
                                                <small>Add your first category using the form!</small>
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
</body>
</html>
