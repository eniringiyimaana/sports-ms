<?php session_start(); if(!$_SESSION['admin']??false){header('Location: login.php');exit;}
require '../includes/db.php';
if(isset($_POST['add'])){
  $pdo->prepare("INSERT INTO matches(match_date,venue,team1_id,team2_id,status) VALUES (?,?,?,?,'upcoming')")
       ->execute([$_POST['match_date'],$_POST['venue'],$_POST['team1_id'],$_POST['team2_id']]);
  header("Location: matches_crud.php");exit;
}
if(isset($_GET['del'])){
  $pdo->prepare("DELETE FROM matches WHERE id=?")->execute([$_GET['del']]);
  header("Location: matches_crud.php");exit;
}
$matches=$pdo->query("SELECT m.*,t1.name AS team1,t2.name AS team2
                      FROM matches m
                      JOIN teams t1 ON t1.id=m.team1_id
                      JOIN teams t2 ON t2.id=m.team2_id
                      ORDER BY m.match_date DESC")->fetchAll();
$teams=$pdo->query("SELECT * FROM teams ORDER BY name")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matches Management - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Matches Management</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="dashboard.php" class="nav-link">← Back to Dashboard</a>
        <a href="result_entry.php" class="nav-link">Enter Results</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Schedule & Manage Matches</h2>
        <p class="page-subtitle">Create new matches and manage existing fixtures</p>
    </div>

    <div class="admin-layout">
        <!-- Add Match Form -->
        <div class="admin-form-section">
            <div class="card">
                <div class="card-header">
                    <h3>Schedule New Match</h3>
                </div>
                <div class="card-body">
                    <form method="post" class="admin-form">
                        <div class="form-group">
                            <label for="match_date">Match Date & Time *</label>
                            <input type="datetime-local" id="match_date" name="match_date" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="venue">Venue *</label>
                            <input type="text" id="venue" name="venue" placeholder="Enter match venue" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="team1_id">Home Team *</label>
                                <select id="team1_id" name="team1_id" required>
                                    <option value="">Select Home Team</option>
                                    <?php foreach($teams as $t): ?>
                                        <option value="<?=$t['id']?>"><?=htmlspecialchars($t['name'])?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="team2_id">Away Team *</label>
                                <select id="team2_id" name="team2_id" required>
                                    <option value="">Select Away Team</option>
                                    <?php foreach($teams as $t): ?>
                                        <option value="<?=$t['id']?>"><?=htmlspecialchars($t['name'])?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="add" class="btn btn-primary">
                                <span class="btn-icon">📅</span>
                                Schedule Match
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Matches List -->
        <div class="admin-list-section">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-row">
                        <h3>Scheduled Matches (<?=count($matches)?>)</h3>
                        <div class="matches-stats">
                            <?php 
                            $upcoming = array_filter($matches, fn($m) => $m['status'] === 'upcoming');
                            $live = array_filter($matches, fn($m) => $m['status'] === 'live');
                            $finished = array_filter($matches, fn($m) => $m['status'] === 'finished');
                            ?>
                            <span class="stat-badge upcoming"><?=count($upcoming)?> upcoming</span>
                            <span class="stat-badge live"><?=count($live)?> live</span>
                            <span class="stat-badge finished"><?=count($finished)?> finished</span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php if(empty($matches)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">⚽</div>
                            <h4>No Matches Scheduled</h4>
                            <p>Get started by scheduling your first match using the form.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table matches-table">
                                <thead>
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>Venue</th>
                                        <th>Match</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($matches as $m): ?>
                                    <tr class="match-status-<?=$m['status']?>">
                                        <td class="match-date-cell">
                                            <div class="match-date"><?=date('d M Y',strtotime($m['match_date']))?></div>
                                            <div class="match-time"><?=date('H:i',strtotime($m['match_date']))?></div>
                                        </td>
                                        <td class="venue-cell">
                                            <span class="venue-icon">📍</span>
                                            <?=htmlspecialchars($m['venue'])?>
                                        </td>
                                        <td class="match-fixture">
                                            <div class="team-matchup">
                                                <span class="team home-team"><?=htmlspecialchars($m['team1'])?></span>
                                                <span class="vs">vs</span>
                                                <span class="team away-team"><?=htmlspecialchars($m['team2'])?></span>
                                            </div>
                                            <?php if($m['status'] === 'finished'): ?>
                                                <div class="match-result">
                                                    <span class="score"><?=$m['score1']?> - <?=$m['score2']?></span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="status-cell">
                                            <span class="status-badge status-<?=$m['status']?>">
                                                <?=ucfirst($m['status'])?>
                                            </span>
                                        </td>
                                        <td class="actions">
                                            <?php if($m['status'] !== 'finished'): ?>
                                                <a href="result_entry.php" class="btn btn-success btn-sm">
                                                    <span class="btn-icon">📝</span>
                                                    Enter Score
                                                </a>
                                            <?php endif; ?>
                                            <a href="?del=<?=$m['id']?>" 
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Are you sure you want to delete this match between <?=htmlspecialchars(addslashes($m['team1']))?> and <?=htmlspecialchars(addslashes($m['team2']))?>?')">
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

<script>
// Set min datetime to current time for the date picker
document.addEventListener('DOMContentLoaded', function() {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById('match_date').min = now.toISOString().slice(0, 16);
});
</script>
</body>
</html>