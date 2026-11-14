<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get user data
$stmt = $pdo->prepare("
    SELECT u.*, t.name as favorite_team_name, t.logo as team_logo 
    FROM users u 
    LEFT JOIN teams t ON u.favorite_team_id = t.id 
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Handle profile update
if (isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $favorite_team_id = $_POST['favorite_team_id'] ?? null;
    
    // Check if email is already taken by another user
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user_id]);
    
    if ($stmt->fetch()) {
        $error = 'Email address is already taken.';
    } else {
        // Update user profile
        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, favorite_team_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$first_name, $last_name, $email, $favorite_team_id, $user_id]);
        
        // Update session data
        $_SESSION['user_email'] = $email;
        $_SESSION['user_first_name'] = $first_name;
        $_SESSION['user_last_name'] = $last_name;
        $_SESSION['user_favorite_team'] = $favorite_team_id;
        
        $success = 'Profile updated successfully!';
        
        // Log activity
        $stmt = $pdo->prepare("INSERT INTO user_activities (user_id, activity_type, description, ip_address) VALUES (?, 'view', 'Updated profile', ?)");
        $stmt->execute([$user_id, $_SERVER['REMOTE_ADDR']]);
        
        // Refresh user data
        $stmt = $pdo->prepare("
            SELECT u.*, t.name as favorite_team_name, t.logo as team_logo 
            FROM users u 
            LEFT JOIN teams t ON u.favorite_team_id = t.id 
            WHERE u.id = ?
        ");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Please fill in all password fields.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif (!password_verify($current_password, $user['password_hash'])) {
        $error = 'Current password is incorrect.';
    } else {
        // Update password
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$new_password_hash, $user_id]);
        
        $success = 'Password changed successfully!';
        
        // Log activity
        $stmt = $pdo->prepare("INSERT INTO user_activities (user_id, activity_type, description, ip_address) VALUES (?, 'login', 'Changed password', ?)");
        $stmt->execute([$user_id, $_SERVER['REMOTE_ADDR']]);
    }
}

$stmt = $pdo->query("SELECT id, name FROM teams ORDER BY name");
$teams = $stmt->fetchAll();

// Get user stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(up.id) as total_predictions,
        SUM(up.points_earned) as total_points,
        COUNT(ua.id) as total_activities,
        (SELECT COUNT(*) FROM user_favorites WHERE user_id = ?) as total_favorites
    FROM users u
    LEFT JOIN user_predictions up ON u.id = up.user_id
    LEFT JOIN user_activities ua ON u.id = ua.user_id
    WHERE u.id = ?
    GROUP BY u.id
");
$stmt->execute([$user_id, $user_id]);
$user_stats = $stmt->fetch();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Sports Management System</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="../index.php" class="nav-link">Home</a>
        <a href="../fixtures.php" class="nav-link">Fixtures</a>
        <a href="../players/" class="nav-link">Players</a>
        <a href="../news/" class="nav-link">News</a>
        <a href="dashboard.php" class="nav-link">My Dashboard</a>
        <a href="predictions.php" class="nav-link">My Predictions</a>
        <a href="logout.php" class="nav-link logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>My Profile</h2>
        <p class="page-subtitle">Manage your account settings and preferences</p>
    </div>

    <?php if($error): ?>
        <div class="alert alert-error">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <?php if($success): ?>
        <div class="alert alert-success">
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <!-- User Stats -->
    <div class="card">
        <div class="card-header">
            <h3>My Statistics</h3>
        </div>
        <div class="card-body">
            <div class="stats-overview">
                <div class="stat-item">
                    <div class="stat-number"><?=$user_stats['total_predictions'] ?? 0?></div>
                    <div class="stat-label">Predictions</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=$user_stats['total_points'] ?? 0?></div>
                    <div class="stat-label">Points Earned</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=$user_stats['total_activities'] ?? 0?></div>
                    <div class="stat-label">Activities</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=$user_stats['total_favorites'] ?? 0?></div>
                    <div class="stat-label">Favorites</div>
                </div>
            </div>
        </div>
    </div>

    <div class="profile-layout">
        <!-- Profile Information -->
        <div class="profile-section">
            <div class="card">
                <div class="card-header">
                    <h3>Profile Information</h3>
                </div>
                <div class="card-body">
                    <form method="post" class="profile-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name">First Name</label>
                                <input type="text" id="first_name" name="first_name" value="<?=htmlspecialchars($user['first_name'] ?? '')?>" placeholder="Enter your first name">
                            </div>
                            <div class="form-group">
                                <label for="last_name">Last Name</label>
                                <input type="text" id="last_name" name="last_name" value="<?=htmlspecialchars($user['last_name'] ?? '')?>" placeholder="Enter your last name">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" value="<?=htmlspecialchars($user['username'])?>" disabled>
                            <small class="form-hint">Username cannot be changed</small>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" value="<?=htmlspecialchars($user['email'])?>" placeholder="Enter your email" required>
                        </div>

                        <div class="form-group">
                            <label for="favorite_team_id">Favorite Team</label>
                            <select id="favorite_team_id" name="favorite_team_id">
                                <option value="">No favorite team</option>
                                <?php foreach($teams as $team): ?>
                                    <option value="<?=$team['id']?>" <?=($user['favorite_team_id'] == $team['id']) ? 'selected' : ''?>>
                                        <?=htmlspecialchars($team['name'])?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="card">
                <div class="card-header">
                    <h3>Change Password</h3>
                </div>
                <div class="card-body">
                    <form method="post" class="profile-form">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" placeholder="Enter current password">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password" placeholder="Enter new password">
                            </div>
                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="change_password" class="btn btn-primary">
                                Change Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Account Info Sidebar -->
        <div class="profile-sidebar">
            <!-- User Summary -->
            <div class="card">
                <div class="card-header">
                    <h3>Account Summary</h3>
                </div>
                <div class="card-body">
                    <div class="user-summary">
                        <div class="user-avatar-large">
                            <?php
                            $initials = '';
                            if ($user['first_name'] && $user['last_name']) {
                                $initials = strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1));
                            } else {
                                $initials = strtoupper(substr($user['username'], 0, 2));
                            }
                            ?>
                            <div class="avatar-circle-large"><?=$initials?></div>
                        </div>
                        <div class="user-details-summary">
                            <div class="user-name"><?=htmlspecialchars($user['first_name'] . ' ' . $user['last_name'])?></div>
                            <div class="user-username">@<?=htmlspecialchars($user['username'])?></div>
                            <div class="user-email"><?=htmlspecialchars($user['email'])?></div>
                            <?php if($user['favorite_team_name']): ?>
                                <div class="user-favorite-team">
                                    <span class="team-icon">⭐</span>
                                    Supports <?=htmlspecialchars($user['favorite_team_name'])?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="account-meta">
                        <div class="meta-item">
                            <span class="meta-label">Member since:</span>
                            <span class="meta-value"><?=date('F j, Y', strtotime($user['created_at']))?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Last updated:</span>
                            <span class="meta-value"><?=date('F j, Y', strtotime($user['updated_at']))?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Account status:</span>
                            <span class="meta-value status-badge status-<?=$user['is_active'] ? 'active' : 'inactive'?>">
                                <?=$user['is_active'] ? 'Active' : 'Inactive'?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h3>Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <a href="dashboard.php" class="quick-action">
                            <span class="action-icon">📊</span>
                            <span class="action-text">My Dashboard</span>
                        </a>
                        <a href="predictions.php" class="quick-action">
                            <span class="action-icon">🎯</span>
                            <span class="action-text">Make Predictions</span>
                        </a>
                        <a href="../fixtures.php" class="quick-action">
                            <span class="action-icon">📅</span>
                            <span class="action-text">View Fixtures</span>
                        </a>
                        <a href="logout.php" class="quick-action logout">
                            <span class="action-icon">🚪</span>
                            <span class="action-text">Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; <?=date('Y')?> Sports Management System</p>
    </div>
</footer>
</body>
</html>