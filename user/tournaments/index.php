<?php
session_start();
require '../../includes/db.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tournaments - Sports MS</title>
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
        <a href="../predictions.php" class="nav-link">Predictions</a>
        <a href="../fantasy/dashboard.php" class="nav-link">Fantasy</a>
        <a href="index.php" class="nav-link active">Tournaments</a>
        <a href="../media/videos.php" class="nav-link">Videos</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="../logout.php" class="nav-link logout">Logout</a>
        <?php else: ?>
            <a href="../../login.php" class="nav-link">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h1>🏆 Tournaments</h1>
        <p class="page-subtitle">Browse all ongoing and upcoming tournaments</p>
    </div>

    <?php
    $status = $_GET['status'] ?? 'all';
    $where = "";
    if ($status !== 'all') {
        $where = "WHERE t.status = ?";
    }
    
    $tournaments = $pdo->prepare("
        SELECT t.*, 
               COUNT(tt.team_id) as registered_teams,
               COUNT(DISTINCT m.id) as matches_played
        FROM tournaments t
        LEFT JOIN tournament_teams tt ON t.id = tt.tournament_id
        LEFT JOIN matches m ON t.id = m.tournament_id AND m.status = 'completed'
        $where
        GROUP BY t.id
        ORDER BY 
            CASE t.status 
                WHEN 'ongoing' THEN 1
                WHEN 'upcoming' THEN 2
                ELSE 3
            END,
            t.start_date ASC
    ");
    
    if ($status !== 'all') {
        $tournaments->execute([$status]);
    } else {
        $tournaments->execute();
    }
    $tournaments = $tournaments->fetchAll();
    ?>

    <!-- Status Filter -->
    <div class="category-filter">
        <div class="btn-group">
            <a href="?status=all" class="btn btn-<?= $status == 'all' ? 'primary' : 'outline-primary' ?>">All Tournaments</a>
            <a href="?status=ongoing" class="btn btn-<?= $status == 'ongoing' ? 'primary' : 'outline-primary' ?>">Ongoing</a>
            <a href="?status=upcoming" class="btn btn-<?= $status == 'upcoming' ? 'primary' : 'outline-primary' ?>">Upcoming</a>
            <a href="?status=completed" class="btn btn-<?= $status == 'completed' ? 'primary' : 'outline-primary' ?>">Completed</a>
        </div>
    </div>

    <!-- Tournaments Grid -->
    <div class="tournaments-grid">
        <?php if (count($tournaments) > 0): ?>
            <?php foreach ($tournaments as $tournament): ?>
            <div class="tournament-card">
                <div class="card-header">
                    <h3><?= htmlspecialchars($tournament['name']) ?></h3>
                    <span class="tournament-status status-<?= $tournament['status'] ?>">
                        <?= ucfirst($tournament['status']) ?>
                    </span>
                </div>
                <div class="card-body">
                    <p class="tournament-description"><?= htmlspecialchars($tournament['description']) ?></p>
                    
                    <div class="tournament-meta">
                        <div class="meta-item">
                            <strong>Sport:</strong> <?= ucfirst($tournament['sport_type']) ?>
                        </div>
                        <div class="meta-item">
                            <strong>Type:</strong> <?= ucfirst(str_replace('_', ' ', $tournament['tournament_type'])) ?>
                        </div>
                        <div class="meta-item">
                            <strong>Teams:</strong> <?= $tournament['registered_teams'] ?>/<?= $tournament['max_teams'] ?>
                        </div>
                        <div class="meta-item">
                            <strong>Dates:</strong> <?= date('M j', strtotime($tournament['start_date'])) ?> - <?= date('M j, Y', strtotime($tournament['end_date'])) ?>
                        </div>
                    </div>
                    
                    <div class="tournament-actions">
                        <a href="view.php?id=<?= $tournament['id'] ?>" class="btn btn-primary">View Tournament</a>
                        <a href="bracket.php?id=<?= $tournament['id'] ?>" class="btn btn-outline-primary">View Bracket</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🏆</div>
                <h4>No Tournaments Found</h4>
                <p>There are no tournaments matching your criteria at the moment.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; <?= date('Y') ?> Sports Management System</p>
    </div>
</footer>
</body>
</html>