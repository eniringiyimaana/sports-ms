<?php
session_start();
if (!$_SESSION['admin'] ?? false) {
    header('Location: login.php');
    exit;
}
require '../includes/db.php';

// Handle user operations
if ($_POST) {
    if (isset($_POST['create_user'])) {
        $username = $_POST['username'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $role = $_POST['role'];
        $favorite_team_id = $_POST['favorite_team_id'] ?: null;
        
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, first_name, last_name, role, favorite_team_id, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        if ($stmt->execute([$username, $email, $password, $first_name, $last_name, $role, $favorite_team_id])) {
            $_SESSION['success'] = "User created successfully!";
        } else {
            $_SESSION['error'] = "Failed to create user. Username or email may already exist.";
        }
    }
    
    if (isset($_POST['update_user'])) {
        $id = $_POST['id'];
        $username = $_POST['username'];
        $email = $_POST['email'];
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $role = $_POST['role'];
        $favorite_team_id = $_POST['favorite_team_id'] ?: null;
        $status = $_POST['status'];
        
        // Build update query
        $update_fields = "username = ?, email = ?, first_name = ?, last_name = ?, role = ?, favorite_team_id = ?, status = ?";
        $params = [$username, $email, $first_name, $last_name, $role, $favorite_team_id, $status];
        
        // If password is provided, update it too
        if (!empty($_POST['password'])) {
            $update_fields .= ", password = ?";
            $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
        
        $params[] = $id;
        
        $stmt = $pdo->prepare("UPDATE users SET $update_fields WHERE id = ?");
        if ($stmt->execute($params)) {
            $_SESSION['success'] = "User updated successfully!";
        } else {
            $_SESSION['error'] = "Failed to update user.";
        }
    }
    
    if (isset($_POST['delete_user'])) {
        $id = $_POST['id'];
        
        // Prevent admin from deleting their own account
        if ($id == $_SESSION['user_id']) {
            $_SESSION['error'] = "You cannot delete your own account!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$id])) {
                $_SESSION['success'] = "User deleted successfully!";
            } else {
                $_SESSION['error'] = "Failed to delete user.";
            }
        }
    }
    
    header("Location: users_crud.php");
    exit;
}

// Get all users with team information
$users = $pdo->query("
    SELECT u.*, t.name as favorite_team_name,
           (SELECT COUNT(*) FROM user_predictions up WHERE up.user_id = u.id) as prediction_count,
           (SELECT COUNT(*) FROM fantasy_teams ft WHERE ft.user_id = u.id) as fantasy_teams_count
    FROM users u
    LEFT JOIN teams t ON u.favorite_team_id = t.id
    ORDER BY u.created_at DESC
")->fetchAll();

// Get teams for dropdown
$teams = $pdo->query("SELECT id, name FROM teams ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Sports MS</title>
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
        <a href="sports_crud.php" class="nav-link">Sports</a>
        <a href="teams_crud.php" class="nav-link">Teams</a>
        <a href="players_crud.php" class="nav-link">Players</a>
        <a href="matches_crud.php" class="nav-link">Matches</a>
        <a href="tournaments_crud.php" class="nav-link">Tournaments</a>
        <a href="news_crud.php" class="nav-link">News</a>
        <a href="videos_crud.php" class="nav-link">Videos</a>
        <a href="users_crud.php" class="nav-link active">User Management</a>
        <a href="create_admin.php" class="nav-link">Create Admin</a>
        <a href="logout.php" class="nav-link logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>User Management</h2>
        <div>
            <a href="create_admin.php" class="btn btn-success">Create Admin</a>
            <button class="btn btn-primary" onclick="openModal('createUserModal')">Create User</button>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User Info</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Favorite Team</th>
                    <th>Activity</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td class="user-id">#<?= $user['id'] ?></td>
                    <td>
                        <div class="user-info">
                            <div class="user-avatar">
                                <div class="avatar-circle">
                                    <?= strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)) ?>
                                </div>
                            </div>
                            <div class="user-details">
                                <div class="user-name">
                                    <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-primary">You</span>
                                    <?php endif; ?>
                                </div>
                                <div class="user-username">@<?= htmlspecialchars($user['username']) ?></div>
                                <div class="user-email"><?= htmlspecialchars($user['email']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="role-badge role-<?= $user['role'] ?>">
                            <?= ucfirst($user['role']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="status-badge status-<?= $user['status'] ?>">
                            <?= ucfirst($user['status']) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($user['favorite_team_name']): ?>
                            <span class="team-badge">
                                <span class="team-icon">🏈</span>
                                <?= htmlspecialchars($user['favorite_team_name']) ?>
                            </span>
                        <?php else: ?>
                            <span class="text-muted">None</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="user-activity">
                            <div class="activity-item">
                                <span class="activity-label">Predictions:</span>
                                <span class="activity-value"><?= $user['prediction_count'] ?></span>
                            </div>
                            <div class="activity-item">
                                <span class="activity-label">Fantasy Teams:</span>
                                <span class="activity-value"><?= $user['fantasy_teams_count'] ?></span>
                            </div>
                        </div>
                    </td>
                    <td class="join-date">
                        <?= date('M j, Y', strtotime($user['created_at'])) ?>
                    </td>
                    <td class="actions">
                        <button class="btn btn-sm btn-info" onclick="viewUser(<?= $user['id'] ?>)">View</button>
                        <button class="btn btn-sm btn-warning" onclick="editUser(<?= htmlspecialchars(json_encode($user)) ?>)">Edit</button>
                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                <button type="submit" name="delete_user" class="btn btn-sm btn-danger" 
                                        onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                    Delete
                                </button>
                            </form>
                        <?php else: ?>
                            <button class="btn btn-sm btn-secondary" disabled>Delete</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create User Modal -->
<div id="createUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Create New User</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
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
                        <input type="text" name="username" class="form-control" required>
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
                    </div>
                    <div class="form-group">
                        <label>Role *</label>
                        <select name="role" class="form-control" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                            <option value="moderator">Moderator</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Favorite Team (Optional)</label>
                    <select name="favorite_team_id" class="form-control">
                        <option value="">Select Team</option>
                        <?php foreach ($teams as $team): ?>
                            <option value="<?= $team['id'] ?>"><?= htmlspecialchars($team['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createUserModal')">Cancel</button>
                    <button type="submit" name="create_user" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit User</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" class="admin-form">
                <input type="hidden" name="id" id="edit_user_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" id="edit_username" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>New Password (Leave blank to keep current)</label>
                        <input type="password" name="password" class="form-control" minlength="6">
                        <small class="form-hint">Minimum 6 characters</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Role *</label>
                        <select name="role" id="edit_role" class="form-control" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                            <option value="moderator">Moderator</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status *</label>
                        <select name="status" id="edit_status" class="form-control" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Favorite Team</label>
                    <select name="favorite_team_id" id="edit_favorite_team_id" class="form-control">
                        <option value="">Select Team</option>
                        <?php foreach ($teams as $team): ?>
                            <option value="<?= $team['id'] ?>"><?= htmlspecialchars($team['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editUserModal')">Cancel</button>
                    <button type="submit" name="update_user" class="btn btn-primary">Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; <?= date('Y') ?> Sports Management System</p>
    </div>
</footer>

<script>
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function editUser(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_first_name').value = user.first_name;
    document.getElementById('edit_last_name').value = user.last_name;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_status').value = user.status;
    document.getElementById('edit_favorite_team_id').value = user.favorite_team_id || '';
    
    openModal('editUserModal');
}

function viewUser(userId) {
    // In a real application, this would redirect to a user profile page
    // or fetch user details via AJAX
    alert('View user details for ID: ' + userId + '\n\nThis would show detailed user information, activity logs, etc.');
}

// Close modal when clicking X
document.querySelectorAll('.close').forEach(closeBtn => {
    closeBtn.onclick = function() {
        this.closest('.modal').style.display = 'none';
    }
});

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>
</body>
</html>