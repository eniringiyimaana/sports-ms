<?php session_start(); if(!$_SESSION['admin']??false){header('Location: login.php');exit;}
require '../includes/db.php';
if(isset($_POST['add'])){
  $pdo->prepare("INSERT INTO players(name,age,position,team_id,jersey_number,nationality,height,weight,bio) VALUES (?,?,?,?,?,?,?,?,?)")
       ->execute([$_POST['name'],$_POST['age'],$_POST['position'],$_POST['team_id'],$_POST['jersey_number'],$_POST['nationality'],$_POST['height'],$_POST['weight'],$_POST['bio']]);
  header("Location: players_crud.php");exit;
}
if(isset($_GET['del'])){
  $pdo->prepare("DELETE FROM players WHERE id=?")->execute([$_GET['del']]);
  header("Location: players_crud.php");exit;
}
$players=$pdo->query("SELECT p.*,t.name AS team FROM players p JOIN teams t ON t.id=p.team_id ORDER BY p.id DESC")->fetchAll();
$teams=$pdo->query("SELECT * FROM teams ORDER BY name")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Players Management - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Players Management</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="dashboard.php" class="nav-link">← Back to Dashboard</a>
        <a href="player_stats.php" class="nav-link">Player Stats</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Manage Players</h2>
        <p class="page-subtitle">Add and manage player profiles and team assignments</p>
    </div>

    <div class="admin-layout">
        <!-- Add Player Form -->
        <div class="admin-form-section">
            <div class="card">
                <div class="card-header">
                    <h3>Add New Player</h3>
                </div>
                <div class="card-body">
                    <form method="post" class="admin-form">
                        <div class="form-group">
                            <label for="name">Player Name *</label>
                            <input type="text" id="name" name="name" placeholder="Enter player's full name" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="jersey_number">Jersey Number</label>
                                <input type="number" id="jersey_number" name="jersey_number" placeholder="e.g., 7" min="1" max="99">
                            </div>
                            
                            <div class="form-group">
                                <label for="age">Age</label>
                                <input type="number" id="age" name="age" placeholder="Age" min="15" max="50">
                                <small class="form-hint">15-50 years</small>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="height">Height (cm)</label>
                                <input type="number" id="height" name="height" placeholder="e.g., 180" min="100" max="250">
                            </div>
                            
                            <div class="form-group">
                                <label for="weight">Weight (kg)</label>
                                <input type="number" id="weight" name="weight" placeholder="e.g., 75" min="40" max="150">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="nationality">Nationality</label>
                            <input type="text" id="nationality" name="nationality" placeholder="e.g., English, Brazilian">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="position">Position *</label>
                                <select id="position" name="position" required>
                                    <option value="">Select Position</option>
                                    <option value="Goalkeeper">Goalkeeper</option>
                                    <option value="Defender">Defender</option>
                                    <option value="Midfielder">Midfielder</option>
                                    <option value="Forward">Forward</option>
                                    <option value="Striker">Striker</option>
                                    <option value="Captain">Captain</option>
                                    <option value="Utility">Utility Player</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="team_id">Team *</label>
                                <select id="team_id" name="team_id" required>
                                    <option value="">Select Team</option>
                                    <?php foreach($teams as $t): ?>
                                        <option value="<?=$t['id']?>"><?=htmlspecialchars($t['name'])?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="bio">Biography</label>
                            <textarea id="bio" name="bio" placeholder="Player biography and background information" rows="4"></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="add" class="btn btn-primary">
                                <span class="btn-icon">👤</span>
                                Add Player
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Players List -->
        <div class="admin-list-section">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-row">
                        <h3>Player Roster (<?=count($players)?>)</h3>
                        <div class="players-count">
                            <span class="count-badge"><?=count($players)?> players</span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if(empty($players)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">⛹️</div>
                            <h4>No Players Found</h4>
                            <p>Get started by adding your first player to the system.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table players-table">
                                <thead>
                                    <tr>
                                        <th>Player</th>
                                        <th>Jersey</th>
                                        <th>Position</th>
                                        <th>Team</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($players as $p): ?>
                                    <tr>
                                        <td class="player-info">
                                            <div class="player-avatar">
                                                <?php
                                                $initials = '';
                                                $names = explode(' ', $p['name']);
                                                foreach($names as $name) {
                                                    $initials .= strtoupper(substr($name, 0, 1));
                                                    if(strlen($initials) >= 2) break;
                                                }
                                                ?>
                                                <div class="avatar-circle"><?=$initials?></div>
                                            </div>
                                            <div class="player-details">
                                                <div class="player-name"><?=htmlspecialchars($p['name'])?></div>
                                                <div class="player-meta">
                                                    <?php if($p['nationality']): ?>
                                                        <span class="player-nationality"><?=htmlspecialchars($p['nationality'])?></span>
                                                    <?php endif; ?>
                                                    <?php if($p['age']): ?>
                                                        <span class="player-age">Age: <?=$p['age']?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="player-jersey">
                                            <?php if($p['jersey_number']): ?>
                                                <span class="jersey-badge">#<?=$p['jersey_number']?></span>
                                            <?php else: ?>
                                                <span class="jersey-missing">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="player-position">
                                            <span class="position-badge position-<?=strtolower($p['position'])?>">
                                                <?=htmlspecialchars($p['position'])?>
                                            </span>
                                        </td>
                                        <td class="player-team">
                                            <div class="team-badge">
                                                <span class="team-icon">🏆</span>
                                                <?=htmlspecialchars($p['team'])?>
                                            </div>
                                        </td>
                                        <td class="actions">
                                            <a href="../players/profile.php?id=<?=$p['id']?>" class="btn btn-success btn-sm" target="_blank">
                                                <span class="btn-icon">👁️</span>
                                                View
                                            </a>
                                            <a href="?del=<?=$p['id']?>" 
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Are you sure you want to delete player \"<?=htmlspecialchars(addslashes($p['name']))?>\"? This action cannot be undone.')">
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