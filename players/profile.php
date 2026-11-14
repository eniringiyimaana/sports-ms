<?php
require '../includes/db.php';
$player_id = $_GET['id'] ?? null;

if (!$player_id) {
    header('Location: ../index.php');
    exit;
}

$player = $pdo->prepare("
    SELECT p.*, t.name as team_name, t.logo as team_logo 
    FROM players p 
    LEFT JOIN teams t ON p.team_id = t.id 
    WHERE p.id = ?
")->execute([$player_id])->fetch();

if (!$player) {
    header('Location: ../index.php');
    exit;
}

// Get player statistics
$career_stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total_matches,
        SUM(goals) as total_goals,
        SUM(assists) as total_assists,
        SUM(yellow_cards) as total_yellow_cards,
        SUM(red_cards) as total_red_cards,
        AVG(rating) as average_rating,
        SUM(minutes_played) as total_minutes
    FROM player_stats 
    WHERE player_id = ?
")->execute([$player_id])->fetch();

$recent_matches = $pdo->prepare("
    SELECT ps.*, m.match_date, m.team1_id, m.team2_id, m.score1, m.score2,
           t1.name as team1_name, t2.name as team2_name,
           CASE 
               WHEN p.team_id = m.team1_id THEN m.team2_id
               ELSE m.team1_id
           END as opponent_id,
           CASE 
               WHEN p.team_id = m.team1_id THEN t2.name
               ELSE t1.name
           END as opponent_name
    FROM player_stats ps
    JOIN matches m ON ps.match_id = m.id
    JOIN teams t1 ON m.team1_id = t1.id
    JOIN teams t2 ON m.team2_id = t2.id
    WHERE ps.player_id = ?
    ORDER BY m.match_date DESC
    LIMIT 10
")->execute([$player_id])->fetchAll();

// Get top performers for comparison
$top_scorers = $pdo->query("
    SELECT p.name, p.jersey_number, t.name as team_name, SUM(ps.goals) as total_goals
    FROM player_stats ps
    JOIN players p ON ps.player_id = p.id
    JOIN teams t ON p.team_id = t.id
    GROUP BY p.id
    ORDER BY total_goals DESC
    LIMIT 5
")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?=htmlspecialchars($player['name'])?> - Player Profile - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Sports Management System</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="../index.php" class="nav-link">League Table</a>
        <a href="../fixtures.php" class="nav-link">Fixtures</a>
    </div>
</nav>

<div class="container">
    <!-- Player Header -->
    <div class="card player-header-card">
        <div class="player-header">
            <div class="player-avatar-large">
                <?php
                $initials = '';
                $names = explode(' ', $player['name']);
                foreach($names as $name) {
                    $initials .= strtoupper(substr($name, 0, 1));
                    if(strlen($initials) >= 2) break;
                }
                ?>
                <div class="avatar-circle-large"><?=$initials?></div>
            </div>
            <div class="player-info-main">
                <h1 class="player-name-large"><?=htmlspecialchars($player['name'])?></h1>
                <div class="player-details-grid">
                    <?php if($player['jersey_number']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Jersey Number</span>
                            <span class="detail-value jersey-number-large">#<?=$player['jersey_number']?></span>
                        </div>
                    <?php endif; ?>
                    <div class="detail-item">
                        <span class="detail-label">Position</span>
                        <span class="detail-value position-badge position-<?=strtolower($player['position'])?>">
                            <?=htmlspecialchars($player['position'])?>
                        </span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Team</span>
                        <span class="detail-value">
                            <?php if($player['team_logo']): ?>
                                <img src="../<?=$player['team_logo']?>" class="team-logo-small" onerror="this.style.display='none'">
                            <?php endif; ?>
                            <?=htmlspecialchars($player['team_name'])?>
                        </span>
                    </div>
                    <?php if($player['age']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Age</span>
                            <span class="detail-value"><?=$player['age']?> years</span>
                        </div>
                    <?php endif; ?>
                    <?php if($player['nationality']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Nationality</span>
                            <span class="detail-value"><?=htmlspecialchars($player['nationality'])?></span>
                        </div>
                    <?php endif; ?>
                    <?php if($player['height']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Height</span>
                            <span class="detail-value"><?=$player['height']?> cm</span>
                        </div>
                    <?php endif; ?>
                    <?php if($player['weight']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Weight</span>
                            <span class="detail-value"><?=$player['weight']?> kg</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="player-layout">
        <!-- Career Statistics -->
        <div class="player-stats-section">
            <div class="card">
                <div class="card-header">
                    <h3>Career Statistics</h3>
                </div>
                <div class="card-body">
                    <?php if($career_stats['total_matches'] > 0): ?>
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-number"><?=$career_stats['total_matches']?></div>
                                <div class="stat-label">Matches Played</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?=$career_stats['total_goals']?></div>
                                <div class="stat-label">Goals</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?=$career_stats['total_assists']?></div>
                                <div class="stat-label">Assists</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?=$career_stats['total_yellow_cards']?></div>
                                <div class="stat-label">Yellow Cards</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?=$career_stats['total_red_cards']?></div>
                                <div class="stat-label">Red Cards</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number"><?=number_format($career_stats['average_rating'], 1)?></div>
                                <div class="stat-label">Average Rating</div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">📊</div>
                            <h4>No Statistics Available</h4>
                            <p>No match statistics have been recorded for this player yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Matches -->
            <?php if(!empty($recent_matches)): ?>
            <div class="card">
                <div class="card-header">
                    <h3>Recent Matches</h3>
                </div>
                <div class="card-body">
                    <div class="recent-matches">
                        <?php foreach($recent_matches as $match): ?>
                        <div class="match-performance">
                            <div class="match-header">
                                <div class="match-date"><?=date('M j, Y', strtotime($match['match_date']))?></div>
                                <div class="match-opponent">vs <?=htmlspecialchars($match['opponent_name'])?></div>
                            </div>
                            <div class="performance-stats">
                                <div class="performance-item">
                                    <span class="performance-label">Goals</span>
                                    <span class="performance-value"><?=$match['goals']?></span>
                                </div>
                                <div class="performance-item">
                                    <span class="performance-label">Assists</span>
                                    <span class="performance-value"><?=$match['assists']?></span>
                                </div>
                                <div class="performance-item">
                                    <span class="performance-label">Rating</span>
                                    <span class="performance-value rating-<?=floor($match['rating'])?>"><?=number_format($match['rating'], 1)?></span>
                                </div>
                                <div class="performance-item">
                                    <span class="performance-label">Minutes</span>
                                    <span class="performance-value"><?=$match['minutes_played']?>′</span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Player Bio & Top Performers -->
        <div class="player-sidebar">
            <?php if($player['bio']): ?>
            <div class="card">
                <div class="card-header">
                    <h3>Biography</h3>
                </div>
                <div class="card-body">
                    <div class="player-bio">
                        <?=nl2br(htmlspecialchars($player['bio']))?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Top Scorers -->
            <div class="card">
                <div class="card-header">
                    <h3>League Top Scorers</h3>
                </div>
                <div class="card-body">
                    <div class="top-scorers">
                        <?php foreach($top_scorers as $index => $scorer): ?>
                        <div class="scorer-item <?=($scorer['name'] == $player['name']) ? 'current-player' : ''?>">
                            <div class="scorer-rank">#<?=$index + 1?></div>
                            <div class="scorer-info">
                                <div class="scorer-name"><?=htmlspecialchars($scorer['name'])?></div>
                                <div class="scorer-team"><?=htmlspecialchars($scorer['team_name'])?></div>
                            </div>
                            <div class="scorer-goals"><?=$scorer['total_goals']?> ⚽</div>
                        </div>
                        <?php endforeach; ?>
                    </div>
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