<?php
session_start();
require '../../includes/db.php';

$tournament_id = $_GET['id'] ?? null;
if (!$tournament_id) {
    header('Location: index.php');
    exit;
}

$tournament = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?")->execute([$tournament_id])->fetch();
if (!$tournament) {
    header('Location: index.php');
    exit;
}

$matches = $pdo->prepare("
    SELECT m.*, t1.name as team1_name, t2.name as team2_name 
    FROM matches m 
    LEFT JOIN teams t1 ON m.team1_id = t1.id 
    LEFT JOIN teams t2 ON m.team2_id = t2.id 
    WHERE m.tournament_id = ? 
    ORDER BY m.round, m.match_order
")->execute([$tournament_id])->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bracket - <?= htmlspecialchars($tournament['name']) ?> - Sports MS</title>
    <link rel="stylesheet" href="../../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Sports Management System</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="../../index.php" class="nav-link">Home</a>
        <a href="../../fixtures.php" class="nav-link">Fixtures</a>
        <a href="../dashboard.php" class="nav-link">My Dashboard</a>
        <a href="index.php" class="nav-link">Tournaments</a>
        <a href="view.php?id=<?= $tournament_id ?>" class="nav-link">Tournament View</a>
        <a href="../media/videos.php" class="nav-link">Videos</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="../logout.php" class="nav-link logout">Logout</a>
        <?php else: ?>
            <a href="../../login.php" class="nav-link">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
    <nav class="breadcrumb">
        <a href="index.php">Tournaments</a>
        <span class="breadcrumb-separator">/</span>
        <a href="view.php?id=<?= $tournament_id ?>"><?= htmlspecialchars($tournament['name']) ?></a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-active">Bracket</span>
    </nav>

    <div class="page-header">
        <h1>📊 Tournament Bracket: <?= htmlspecialchars($tournament['name']) ?></h1>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if (count($matches) > 0): ?>
                <div class="bracket-container">
                    <?php
                    $rounds = [];
                    foreach ($matches as $match) {
                        $rounds[$match['round']][] = $match;
                    }
                    
                    foreach ($rounds as $round => $roundMatches): ?>
                    <div class="bracket-round">
                        <h4>Round <?= $round ?></h4>
                        <div class="matches-list">
                            <?php foreach ($roundMatches as $match): ?>
                            <div class="match-card <?= $match['status'] == 'completed' ? 'completed' : '' ?>">
                                <div class="match-teams">
                                    <div class="team <?= $match['winner_id'] == $match['team1_id'] ? 'winner' : '' ?>">
                                        <span class="team-name"><?= htmlspecialchars($match['team1_name'] ?? 'TBD') ?></span>
                                        <span class="score"><?= $match['team1_score'] ?? '' ?></span>
                                    </div>
                                    <div class="team <?= $match['winner_id'] == $match['team2_id'] ? 'winner' : '' ?>">
                                        <span class="team-name"><?= htmlspecialchars($match['team2_name'] ?? 'TBD') ?></span>
                                        <span class="score"><?= $match['team2_score'] ?? '' ?></span>
                                    </div>
                                </div>
                                <div class="match-info">
                                    <small><?= date('M j', strtotime($match['match_date'])) ?></small>
                                    <?php if ($match['status'] === 'completed'): ?>
                                        <span class="status-badge status-finished">Final</span>
                                    <?php else: ?>
                                        <span class="status-badge status-upcoming">Upcoming</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📊</div>
                    <h4>Bracket Not Available</h4>
                    <p>The tournament bracket will be available once matches are scheduled.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; <?= date('Y') ?> Sports Management System</p>
    </div>
</footer>
</body>
</html>