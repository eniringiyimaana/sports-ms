<?php session_start(); if(!$_SESSION['admin']??false){header('Location: login.php');exit;}
require '../includes/db.php';
if(isset($_POST['add'])){
  $pdo->prepare("INSERT INTO sports(name) VALUES (?)")->execute([$_POST['name']]);
  header("Location: sports_crud.php");exit;
}
if(isset($_GET['del'])){
  $pdo->prepare("DELETE FROM sports WHERE id=?")->execute([$_GET['del']]);
  header("Location: sports_crud.php");exit;
}
$sports=$pdo->query("SELECT * FROM sports ORDER BY id DESC")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sports Management - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Sports Management</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="dashboard.php" class="nav-link">← Back to Dashboard</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Manage Sports Categories</h2>
        <p class="page-subtitle">Add and manage different sports types in the system</p>
    </div>

    <div class="admin-layout">
        <!-- Add Sport Form -->
        <div class="admin-form-section">
            <div class="card">
                <div class="card-header">
                    <h3>Add New Sport</h3>
                </div>
                <div class="card-body">
                    <form method="post" class="admin-form">
                        <div class="form-group">
                            <label for="name">Sport Name *</label>
                            <input type="text" id="name" name="name" placeholder="Enter sport name (e.g., Football, Basketball)" required>
                            <small class="form-hint">This will be used to categorize teams and matches</small>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="add" class="btn btn-primary">
                                <span class="btn-icon">➕</span>
                                Add Sport
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sports List -->
        <div class="admin-list-section">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-row">
                        <h3>Existing Sports (<?=count($sports)?>)</h3>
                        <div class="sports-count">
                            <span class="count-badge"><?=count($sports)?></span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if(empty($sports)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">🏆</div>
                            <h4>No Sports Found</h4>
                            <p>Get started by adding your first sport category using the form.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Sport Name</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($sports as $s): ?>
                                    <tr>
                                        <td class="sport-id">#<?=$s['id']?></td>
                                        <td class="sport-name-cell">
                                            <div class="sport-icon">
                                                <?php
                                                // Dynamic sports icons based on sport name
                                                $sportName = strtolower($s['name']);
                                                $icon = '⚽'; // default
                                                if (strpos($sportName, 'basket') !== false) $icon = '🏀';
                                                elseif (strpos($sportName, 'cricket') !== false) $icon = '🏏';
                                                elseif (strpos($sportName, 'tennis') !== false) $icon = '🎾';
                                                elseif (strpos($sportName, 'volley') !== false) $icon = '🏐';
                                                elseif (strpos($sportName, 'baseball') !== false) $icon = '⚾';
                                                elseif (strpos($sportName, 'hockey') !== false) $icon = '🏒';
                                                elseif (strpos($sportName, 'rugby') !== false) $icon = '🏉';
                                                echo $icon;
                                                ?>
                                            </div>
                                            <span class="sport-name"><?=htmlspecialchars($s['name'])?></span>
                                        </td>
                                        <td class="actions">
                                            <a href="?del=<?=$s['id']?>" 
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Are you sure you want to delete \"<?=htmlspecialchars(addslashes($s['name']))?>\"? This will also remove all associated teams and matches.')">
                                                <span class="btn-icon">🗑️</span>
                                                Delete
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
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