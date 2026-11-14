<?php
session_start();
require '../includes/db.php';
require '../includes/auth.php';

if (!isset($_SESSION['user_id']) || !isAdmin($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$tournament_id = $_GET['tournament_id'] ?? null;
if (!$tournament_id) {
    header('Location: tournaments_crud.php');
    exit;
}

$tournament = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?")->execute([$tournament_id])->fetch();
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
    <title>Tournament Bracket - Sports MS</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/brackets.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Tournament Bracket: <?= htmlspecialchars($tournament['name']) ?></h1>
                    <div>
                        <a href="tournaments_crud.php" class="btn btn-secondary">Back to Tournaments</a>
                        <a href="matches_crud.php?tournament_id=<?= $tournament_id ?>" class="btn btn-primary">Manage Matches</a>
                    </div>
                </div>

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
                            <div class="match-card <?= $match['winner_id'] ? 'completed' : '' ?>">
                                <div class="team <?= $match['winner_id'] == $match['team1_id'] ? 'winner' : '' ?>">
                                    <?= htmlspecialchars($match['team1_name'] ?? 'TBD') ?>
                                    <span class="score"><?= $match['team1_score'] ?? '' ?></span>
                                </div>
                                <div class="team <?= $match['winner_id'] == $match['team2_id'] ? 'winner' : '' ?>">
                                    <?= htmlspecialchars($match['team2_name'] ?? 'TBD') ?>
                                    <span class="score"><?= $match['team2_score'] ?? '' ?></span>
                                </div>
                                <div class="match-info">
                                    <small><?= date('M j', strtotime($match['match_date'])) ?></small>
                                    <a href="match_events.php?match_id=<?= $match['id'] ?>" class="btn btn-sm btn-outline-primary">Update</a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </main>
        </div>
    </div>
</body>
</html>