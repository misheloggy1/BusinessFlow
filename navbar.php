<?php
$current_page = basename($_SERVER['PHP_SELF']);
$username = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : '';
$role = isset($_SESSION['role']) ? htmlspecialchars($_SESSION['role']) : '';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="dashboard.php">BusinessFlow</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active fw-semibold' : ''; ?>" href="dashboard.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'pos.php' ? 'active fw-semibold' : ''; ?>" href="pos.php">POS</a>
                </li>
                <?php if($role === 'admin' || $role === 'manager'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'products.php' ? 'active fw-semibold' : ''; ?>" href="products.php">Inventory</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'categories.php' ? 'active fw-semibold' : ''; ?>" href="categories.php">Categories</a>
                </li>
                <?php endif; ?>
                <?php if($role === 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'users.php' ? 'active fw-semibold' : ''; ?>" href="users.php">Manage Users</a>
                </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center">
                <div class="text-light me-3">
                    <span class="me-1">User:</span>
                    <strong class="me-2"><?php echo $username; ?></strong>
                    <span class="badge bg-light text-primary text-uppercase"><?php echo $role; ?></span>
                </div>
                <a href="logout.php" class="btn btn-outline-light btn-sm fw-bold">Logout</a>
            </div>
        </div>
    </div>
</nav>
