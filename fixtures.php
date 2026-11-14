<?php
session_start();
require 'includes/db.php';

// Get upcoming matches
$upcoming_matches = $pdo->query("
    SELECT m.*, t1.name as team1_name, t1.logo as team1_logo, 
           t2.name as team2_name, t2.logo as team2_logo,
           s.name as sport_name
    FROM matches m
    JOIN teams t1 ON m.team1_id = t1.id
    JOIN teams t2 ON m.team2_id = t2.id
    JOIN sports s ON t1.sport_id = s.id
    WHERE m.status IN ('upcoming', 'live')
    ORDER BY m.match_date ASC
    LIMIT 20
")->fetchAll();

// Get recent results
$recent_results = $pdo->query("
    SELECT m.*, t1.name as team1_name, t1.logo as team1_logo, 
           t2.name as team2_name, t2.logo as team2_logo,
           s.name as sport_name
    FROM matches m
    JOIN teams t1 ON m.team1_id = t1.id
    JOIN teams t2 ON m.team2_id = t2.id
    JOIN sports s ON t1.sport_id = s.id
    WHERE m.status = 'finished'
    ORDER BY m.match_date DESC
    LIMIT 10
")->fetchAll();

// Get ongoing tournaments
$tournaments = $pdo->query("
    SELECT * FROM tournaments 
    WHERE status = 'ongoing' 
    ORDER BY start_date DESC 
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fixtures & Results - Sports MS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Sports Management System</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="index.php" class="nav-link">Home</a>
        <a href="fixtures.php" class="nav-link active">Fixtures & Results</a>
        <a href="players/" class="nav-link">Players</a>
        <a href="news/" class="nav-link">News</a>
        <a href="user/tournaments/" class="nav-link">Tournaments</a>
        <a href="user/media/videos.php" class="nav-link">Videos</a>
        <a href="user/polls/" class="nav-link">Polls</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="user/dashboard.php" class="nav-link">My Dashboard</a>
            <a href="user/logout.php" class="nav-link logout">Logout</a>
        <?php else: ?>
            <a href="login.php" class="nav-link">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h1>📅 Fixtures & Results</h1>
        <p class="page-subtitle">Stay updated with upcoming matches and recent results</p>
    </div>

    <!-- Ongoing Tournaments -->
    <?php if(count($tournaments) > 0): ?>
    <div class="card">
        <div class="card-header">
            <h3>🏆 Ongoing Tournaments</h3>
        </div>
        <div class="card-body">
            <div class="tournaments-grid">
                <?php foreach($tournaments as $tournament): ?>
                <div class="tournament-card">
                    <h4><?= htmlspecialchars($tournament['name']) ?></h4>
                    <p><?= htmlspecialchars($tournament['description']) ?></p>
                    <div class="tournament-meta">
                        <span>Ends: <?= date('M j, Y', strtotime($tournament['end_date'])) ?></span>
                    </div>
                    <a href="user/tournaments/view.php?id=<?= $tournament['id'] ?>" class="btn btn-sm btn-primary">View Tournament</a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="user-layout">
        <!-- Upcoming Matches -->
        <div class="user-main">
            <div class="card">
                <div class="card-header">
                    <h3>⏰ Upcoming Matches</h3>
                </div>
                <div class="card-body">
                    <?php if(empty($upcoming_matches)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">⏰</div>
                            <h4>No Upcoming Matches</h4>
                            <p>Check back later for new fixtures.</p>
                        </div>
                    <?php else: ?>
                        <div class="matches-grid">
                            <?php foreach($upcoming_matches as $match): ?>
                            <div class="match-card">
                                <div class="match-header">
                                    <div class="match-date">
                                        <div class="date"><?= date('M j, Y', strtotime($match['match_date'])) ?></div>
                                        <div class="time"><?= date('H:i', strtotime($match['match_date'])) ?></div>
                                    </div>
                                    <span class="sport-badge"><?= htmlspecialchars($match['sport_name']) ?></span>
                                    <span class="status-badge status-<?= $match['status'] ?>">
                                        <?= ucfirst($match['status']) ?>
                                    </span>
                                </div>
                                
                                <div class="match-teams-grid">
                                    <div class="team-column team-home">
                                        <div class="team-name"><?= htmlspecialchars($match['team1_name']) ?></div>
                                        <?php if($match['team1_logo']): ?>
                                            <img src="uploads/<?= htmlspecialchars($match['team1_logo']) ?>" alt="<?= htmlspecialchars($match['team1_name']) ?>" class="team-logo-sm">
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="vs-separator">
                                        <div class="vs-large">VS</div>
                                    </div>
                                    
                                    <div class="team-column team-away">
                                        <div class="team-name"><?= htmlspecialchars($match['team2_name']) ?></div>
                                        <?php if($match['team2_logo']): ?>
                                            <img src="uploads/<?= htmlspecialchars($match['team2_logo']) ?>" alt="<?= htmlspecialchars($match['team2_name']) ?>" class="team-logo-sm">
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="match-venue">
                                    <span class="venue-icon">🏟️</span>
                                    <?= htmlspecialchars($match['venue']) ?>
                                </div>
                                
                                <?php if(isset($_SESSION['user_id'])): ?>
                                <div class="match-actions">
                                    <a href="user/predictions.php" class="btn btn-sm btn-primary">Predict Score</a>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Results -->
        <div class="user-sidebar">
            <div class="card">
                <div class="card-header">
                    <h3>📊 Recent Results</h3>
                </div>
                <div class="card-body">
                    <?php if(empty($recent_results)): ?>
                        <div class="empty-state">
                            <p>No recent results available.</p>
                        </div>
                    <?php else: ?>
                        <div class="results-list">
                            <?php foreach($recent_results as $match): ?>
                            <div class="result-item">
                                <div class="teams">
                                    <?= htmlspecialchars($match['team1_name']) ?> vs <?= htmlspecialchars($match['team2_name']) ?>
                                </div>
                                <div class="score">
                                    <strong><?= $match['score1'] ?> - <?= $match['score2'] ?></strong>
                                </div>
                                <div class="match-date">
                                    <?= date('M j', strtotime($match['match_date'])) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="view-all">
                            <a href="user/tournaments/" class="btn btn-sm btn-outline-primary">All Results</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="card">
                <div class="card-header">
                    <h3>🔗 Quick Links</h3>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <a href="user/tournaments/" class="quick-action">
                            <span class="action-icon">🏆</span>
                            <span class="action-text">All Tournaments</span>
                        </a>
                        <a href="user/polls/" class="quick-action">
                            <span class="action-icon">🗳️</span>
                            <span class="action-text">Fan Polls</span>
                        </a>
                        <a href="user/media/videos.php" class="quick-action">
                            <span class="action-icon">🎥</span>
                            <span class="action-text">Video Highlights</span>
                        </a>
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <a href="user/fantasy/dashboard.php" class="quick-action">
                                <span class="action-icon">⭐</span>
                                <span class="action-text">Fantasy League</span>
                            </a>
                        <?php else: ?>
                            <a href="login.php" class="quick-action">
                                <span class="action-icon">🔐</span>
                                <span class="action-text">Login for Fantasy</span>
                            </a>
                        <?php endif; ?>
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