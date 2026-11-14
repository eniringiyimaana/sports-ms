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

// Get tournament matches
$matches = $pdo->prepare("
    SELECT m.*, t1.name as team1_name, t1.logo as team1_logo, 
           t2.name as team2_name, t2.logo as team2_logo,
           t1.id as team1_id, t2.id as team2_id
    FROM matches m
    LEFT JOIN teams t1 ON m.team1_id = t1.id
    LEFT JOIN teams t2 ON m.team2_id = t2.id
    WHERE m.tournament_id = ?
    ORDER BY m.match_date ASC
")->execute([$tournament_id])->fetchAll();

// Get participating teams
$teams = $pdo->prepare("
    SELECT t.* FROM teams t
    JOIN tournament_teams tt ON t.id = tt.team_id
    WHERE tt.tournament_id = ?
    ORDER BY t.name
")->execute([$tournament_id])->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tournament['name']) ?> - Sports MS</title>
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
        <span class="breadcrumb-active"><?= htmlspecialchars($tournament['name']) ?></span>
    </nav>

    <div class="tournament-header text-center mb-5">
        <h1><?= htmlspecialchars($tournament['name']) ?></h1>
        <p class="lead"><?= htmlspecialchars($tournament['description']) ?></p>
        <div class="tournament-meta">
            <span class="tournament-status status-<?= $tournament['status'] ?>">
                <?= ucfirst($tournament['status']) ?>
            </span>
            <span class="mx-2">•</span>
            <span><?= date('M j, Y', strtotime($tournament['start_date'])) ?> - <?= date('M j, Y', strtotime($tournament['end_date'])) ?></span>
            <span class="mx-2">•</span>
            <span><?= count($teams) ?> Teams</span>
        </div>
    </div>

    <div class="user-layout">
        <!-- Main Content -->
        <div class="user-main">
            <!-- Tournament Matches -->
            <div class="card">
                <div class="card-header">
                    <h3>📅 Tournament Matches</h3>
                </div>
                <div class="card-body">
                    <?php if (count($matches) > 0): ?>
                        <div class="matches-grid">
                            <?php foreach ($matches as $match): ?>
                            <div class="match-card">
                                <div class="match-header">
                                    <div class="match-date">
                                        <div class="date"><?= date('M j, Y', strtotime($match['match_date'])) ?></div>
                                        <div class="time"><?= date('g:i A', strtotime($match['match_date'])) ?></div>
                                    </div>
                                    <span class="status-badge status-<?= $match['status'] ?>">
                                        <?= ucfirst($match['status']) ?>
                                    </span>
                                </div>
                                
                                <div class="match-teams-grid">
                                    <div class="team-column team-home">
                                        <div class="team-name"><?= htmlspecialchars($match['team1_name']) ?></div>
                                        <?php if ($match['team1_logo']): ?>
                                            <img src="../../uploads/<?= htmlspecialchars($match['team1_logo']) ?>" alt="<?= htmlspecialchars($match['team1_name']) ?>" class="team-logo-sm">
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="vs-separator">
                                        <div class="vs-large">VS</div>
                                        <?php if ($match['status'] === 'completed'): ?>
                                            <div class="score-result">
                                                <?= $match['team1_score'] ?? '0' ?> - <?= $match['team2_score'] ?? '0' ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="team-column team-away">
                                        <div class="team-name"><?= htmlspecialchars($match['team2_name']) ?></div>
                                        <?php if ($match['team2_logo']): ?>
                                            <img src="../../uploads/<?= htmlspecialchars($match['team2_logo']) ?>" alt="<?= htmlspecialchars($match['team2_name']) ?>" class="team-logo-sm">
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="match-venue">
                                    <span class="venue-icon">🏟️</span>
                                    <?= htmlspecialchars($match['venue']) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">⚽</div>
                            <h4>No Matches Scheduled</h4>
                            <p>No matches have been scheduled for this tournament yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="user-sidebar">
            <!-- Participating Teams -->
            <div class="card">
                <div class="card-header">
                    <h4>👥 Participating Teams</h4>
                </div>
                <div class="card-body">
                    <div class="teams-list">
                        <?php foreach ($teams as $team): ?>
                        <div class="team-item">
                            <?php if ($team['logo']): ?>
                                <img src="../../uploads/<?= htmlspecialchars($team['logo']) ?>" alt="<?= htmlspecialchars($team['name']) ?>" class="team-logo-xs">
                            <?php endif; ?>
                            <span class="team-name"><?= htmlspecialchars($team['name']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="card">
                <div class="card-header">
                    <h4>🔗 Quick Links</h4>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <a href="bracket.php?id=<?= $tournament_id ?>" class="quick-action">
                            <span class="action-icon">📊</span>
                            <span class="action-text">View Bracket</span>
                        </a>
                        <a href="../media/videos.php?tournament=<?= $tournament_id ?>" class="quick-action">
                            <span class="action-icon">🎥</span>
                            <span class="action-text">Tournament Videos</span>
                        </a>
                        <a href="../../fixtures.php" class="quick-action">
                            <span class="action-icon">📅</span>
                            <span class="action-text">All Fixtures</span>
                        </a>
                    </div>
                </div>
            </div>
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