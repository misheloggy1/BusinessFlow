<?php
session_start();
require_once 'db_connect.php';

// Security check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    die("Access Denied: You must be an administrator to manage users.");
}

$username_sess = htmlspecialchars($_SESSION['username']);
$role_sess = htmlspecialchars($_SESSION['role']);

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $new_username = trim($_POST['username']);
    $new_password = $_POST['password'];
    $new_role = $_POST['role'];

    if (empty($new_username) || empty($new_password) || empty($new_role)) {
        $error_msg = "Please fill in all required fields.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO Users (username, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $new_username, $hashed_password, $new_role);

        if ($stmt->execute()) {
            $success_msg = "User created successfully!";
        } else {
            if ($conn->errno === 1062) {
                $error_msg = "Username already exists.";
            } else {
                $error_msg = "Error creating user: " . $stmt->error;
            }
        }
        $stmt->close();
    }
}

// Fetch all users
$users = [];
$result = $conn->query("SELECT id, username, role, created_at FROM Users ORDER BY id DESC");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - BusinessFlow</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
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
            <!-- Add User Form -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                        <h5 class="card-title fw-bold text-dark mb-0"><i class="bi bi-person-plus text-primary me-2"></i>Add New User</h5>
                    </div>
                    <div class="card-body pt-3">
                        <form action="users.php" method="POST">
                            <input type="hidden" name="add_user" value="1">
                            
                            <div class="mb-3">
                                <label for="username" class="form-label fw-semibold text-muted small text-uppercase">Username <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold text-muted small text-uppercase">Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>

                            <div class="mb-4">
                                <label for="role" class="form-label fw-semibold text-muted small text-uppercase">Role <span class="text-danger">*</span></label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="" disabled selected>Select a role</option>
                                    <option value="admin">Admin</option>
                                    <option value="manager">Manager</option>
                                    <option value="cashier">Cashier</option>
                                </select>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary fw-bold">Create User</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Users List -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                        <h5 class="card-title fw-bold text-dark mb-0"><i class="bi bi-people text-primary me-2"></i>Manage Users</h5>
                        <span class="badge bg-primary rounded-pill"><?php echo count($users); ?> Users</span>
                    </div>
                    <div class="card-body pt-3">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="text-muted small text-uppercase">ID</th>
                                        <th scope="col" class="text-muted small text-uppercase">Username</th>
                                        <th scope="col" class="text-muted small text-uppercase">Role</th>
                                        <th scope="col" class="text-muted small text-uppercase text-end">Joined</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($users as $user): ?>
                                        <tr>
                                            <td class="text-secondary fw-semibold">#<?php echo htmlspecialchars($user['id']); ?></td>
                                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td>
                                                <?php 
                                                    $user_role = $user['role'];
                                                    $badge_color = 'bg-secondary';
                                                    if ($user_role === 'admin') $badge_color = 'bg-danger';
                                                    elseif ($user_role === 'manager') $badge_color = 'bg-warning text-dark';
                                                    elseif ($user_role === 'cashier') $badge_color = 'bg-success';
                                                ?>
                                                <span class="badge <?php echo $badge_color; ?> text-uppercase"><?php echo htmlspecialchars($user_role); ?></span>
                                            </td>
                                            <td class="text-end text-muted small"><?php echo htmlspecialchars(date('M d, Y', strtotime($user['created_at']))); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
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
