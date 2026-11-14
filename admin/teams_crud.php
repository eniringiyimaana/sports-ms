<?php session_start(); if(!$_SESSION['admin']??false){header('Location: login.php');exit;}
require '../includes/db.php';
// add
if(isset($_POST['add'])){
  $logo='';
  if(!empty($_FILES['logo']['name'])){
    $ext=strtolower(pathinfo($_FILES['logo']['name'],PATHINFO_EXTENSION));
    if(in_array($ext,['jpg','jpeg','png'])){
      $logo='uploads/'.uniqid().'.'.$ext;
      move_uploaded_file($_FILES['logo']['tmp_name'],'../'.$logo);
    }
  }
  $pdo->prepare("INSERT INTO teams(name,logo,sport_id,captain) VALUES (?,?,?,?)")
       ->execute([$_POST['name'],$logo,$_POST['sport_id'],$_POST['captain']]);
  header("Location: teams_crud.php");exit;
}
// delete
if(isset($_GET['del'])){
  $pdo->prepare("DELETE FROM teams WHERE id=?")->execute([$_GET['del']]);
  header("Location: teams_crud.php");exit;
}
$teams=$pdo->query("SELECT t.*,s.name AS sport FROM teams t JOIN sports s ON s.id=t.sport_id ORDER BY t.id DESC")->fetchAll();
$sports=$pdo->query("SELECT * FROM sports")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teams Management - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Teams Management</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="dashboard.php" class="nav-link">← Back to Dashboard</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Manage Teams</h2>
        <p class="page-subtitle">Add, view, and manage team information</p>
    </div>

    <div class="admin-layout">
        <!-- Add Team Form -->
        <div class="admin-form-section">
            <div class="card">
                <div class="card-header">
                    <h3>Add New Team</h3>
                </div>
                <div class="card-body">
                    <form method="post" enctype="multipart/form-data" class="admin-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Team Name *</label>
                                <input type="text" id="name" name="name" placeholder="Enter team name" required>
                            </div>
                            <div class="form-group">
                                <label for="sport_id">Sport *</label>
                                <select id="sport_id" name="sport_id" required>
                                    <option value="">Select a sport</option>
                                    <?php foreach($sports as $sp): ?>
                                        <option value="<?=$sp['id']?>"><?=htmlspecialchars($sp['name'])?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="captain">Captain Name *</label>
                                <input type="text" id="captain" name="captain" placeholder="Enter captain's name" required>
                            </div>
                            <div class="form-group">
                                <label for="logo">Team Logo</label>
                                <input type="file" id="logo" name="logo" accept="image/jpeg,image/png" class="file-input">
                                <small class="file-hint">JPG or PNG, max 500KB</small>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="add" class="btn btn-primary">Add Team</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Teams List -->
        <div class="admin-list-section">
            <div class="card">
                <div class="card-header">
                    <h3>Existing Teams (<?=count($teams)?>)</h3>
                </div>
                <div class="card-body">
                    <?php if(empty($teams)): ?>
                        <div class="empty-state">
                            <h4>No Teams Found</h4>
                            <p>Get started by adding your first team using the form.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Logo</th>
                                        <th>Team Name</th>
                                        <th>Sport</th>
                                        <th>Captain</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($teams as $t): ?>
                                    <tr>
                                        <td class="team-logo-cell">
                                            <?php if($t['logo']): ?>
                                                <img src="../<?=$t['logo']?>" class="logo" onerror="this.style.display='none'">
                                            <?php else: ?>
                                                <div class="logo-placeholder">🏆</div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="team-name"><?=htmlspecialchars($t['name'])?></td>
                                        <td class="sport-name"><?=htmlspecialchars($t['sport'])?></td>
                                        <td class="captain-name"><?=htmlspecialchars($t['captain'])?></td>
                                        <td class="actions">
                                            <a href="?del=<?=$t['id']?>" 
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Are you sure you want to delete <?=htmlspecialchars(addslashes($t['name']))?>? This action cannot be undone.')">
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