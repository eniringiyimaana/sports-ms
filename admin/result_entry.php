<?php session_start(); if(!$_SESSION['admin']??false){header('Location: login.php');exit;}
require '../includes/db.php';
// update score + mark finished
if(isset($_POST['save'])){
  $pdo->prepare("UPDATE matches SET score1=?, score2=?, status='finished' WHERE id=?")
       ->execute([$_POST['score1'],$_POST['score2'],$_POST['id']]);
  header("Location: result_entry.php");exit;
}

$live=$pdo->query("SELECT m.id,m.match_date,m.venue,m.status,m.score1,m.score2,t1.name AS team1,t2.name AS team2
                   FROM matches m
                   JOIN teams t1 ON t1.id=m.team1_id
                   JOIN teams t2 ON t2.id=m.team2_id
                   WHERE m.status IN ('upcoming','live')
                   ORDER BY m.match_date")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Result Entry - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Result Entry</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="dashboard.php" class="nav-link">← Back to Dashboard</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Enter Match Results</h2>
        <p class="page-subtitle">Update scores and finalize match outcomes</p>
    </div>

    <?php if(!$live): ?>
        <div class="card">
            <div class="empty-state">
                <div class="empty-icon">🏆</div>
                <h3>No Pending Matches</h3>
                <p>All matches have been completed or there are no upcoming matches scheduled.</p>
                <a href="matches_crud.php" class="btn btn-primary">Manage Matches</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-header">
                <div class="card-header-row">
                    <h3>Pending Matches (<?=count($live)?>)</h3>
                    <div class="matches-count">
                        <span class="count-badge"><?=count($live)?> pending</span>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="matches-grid">
                    <?php foreach($live as $m): ?>
                    <form method="post" class="match-card">
                        <div class="match-header">
                            <div class="match-date">
                                <div class="date"><?=date('d M Y',strtotime($m['match_date']))?></div>
                                <div class="time"><?=date('H:i',strtotime($m['match_date']))?></div>
                            </div>
                            <div class="match-venue">
                                <span class="venue-icon">📍</span>
                                <?=htmlspecialchars($m['venue'])?>
                            </div>
                            <div class="match-status status-<?=$m['status']?>">
                                <?=ucfirst($m['status'])?>
                            </div>
                        </div>
                        
                        <div class="match-teams">
                            <div class="team team-home">
                                <div class="team-name"><?=htmlspecialchars($m['team1'])?></div>
                                <div class="score-input">
                                    <input type="number" name="score1" value="<?=$m['score1']?>" min="0" max="99" placeholder="0">
                                </div>
                            </div>
                            
                            <div class="vs-separator">
                                <span class="vs">VS</span>
                            </div>
                            
                            <div class="team team-away">
                                <div class="team-name"><?=htmlspecialchars($m['team2'])?></div>
                                <div class="score-input">
                                    <input type="number" name="score2" value="<?=$m['score2']?>" min="0" max="99" placeholder="0">
                                </div>
                            </div>
                        </div>
                        
                        <div class="match-actions">
                            <input type="hidden" name="id" value="<?=$m['id']?>">
                            <button type="submit" name="save" class="btn btn-success btn-save">
                                <span class="btn-icon">✅</span>
                                Save Result & Finalize
                            </button>
                        </div>
                    </form>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<footer>
    <div class="container">
        <p>&copy; <?=date('Y')?> Sports Management System</p>
    </div>
</footer>
</body>
</html>