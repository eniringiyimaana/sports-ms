<?php
session_start();
if (!$_SESSION['admin'] ?? false) {
    header('Location: login.php');
    exit;
}
require '../includes/db.php';

if ($_POST) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $role = 'admin'; // Force admin role for this page
    
    // Check if username or email already exists
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $check->execute([$username, $email]);
    
    if ($check->fetch()) {
        $error = "Username or email already exists!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, first_name, last_name, role, status, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, 'active', NOW())");
        if ($stmt->execute([$username, $email, $password, $first_name, $last_name, $role])) {
            $_SESSION['success'] = "Admin user created successfully!";
            header("Location: users_crud.php");
            exit;
        } else {
            $error = "Failed to create admin user.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Admin Dashboard</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="dashboard.php" class="nav-link">Dashboard</a>
        <a href="users_crud.php" class="nav-link">User Management</a>
        <a href="create_admin.php" class="nav-link active">Create Admin</a>
        <a href="logout.php" class="nav-link logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Create Admin User</h2>
        <p class="page-subtitle">Create a new administrator account</p>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <div class="form-box">
        <form method="POST" class="admin-form">
            <div class="form-row">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" class="form-control" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" class="form-control" required minlength="3">
                    <small class="form-hint">Minimum 3 characters</small>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" class="form-control" required minlength="6">
                    <small class="form-hint">Minimum 6 characters</small>
                </div>
                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                </div>
            </div>
            
            <div class="form-group">
                <div class="info-box">
                    <h4>⚠️ Important Note</h4>
                    <p>This form creates an <strong>administrator account</strong> with full system access.</p>
                    <p>Normal users should register through the public registration page.</p>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="users_crud.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Create Admin User</button>
            </div>
        </form>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; <?= date('Y') ?> Sports Management System</p>
    </div>
</footer>

<script>
// Password confirmation validation
document.querySelector('form').addEventListener('submit', function(e) {
    const password = document.querySelector('input[name="password"]');
    const confirmPassword = document.querySelector('input[name="confirm_password"]');
    
    if (password.value !== confirmPassword.value) {
        e.preventDefault();
        alert('Passwords do not match!');
        confirmPassword.focus();
    }
});
</script>
</body>
</html>