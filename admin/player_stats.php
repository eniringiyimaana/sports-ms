<?php session_start(); if(!$_SESSION['admin']??false){header('Location: login.php');exit;}
require '../includes/db.php';

// Handle stat additions
if(isset($_POST['add_stats'])){
    $pdo->prepare("INSERT INTO player_stats (player_id, match_id, goals, assists, yellow_cards, red_cards, minutes_played, position_played, rating) VALUES (?,?,?,?,?,?,?,?,?)")
         ->execute([$_POST['player_id'], $_POST['match_id'], $_POST['goals'], $_POST['assists'], $_POST['yellow_cards'], $_POST['red_cards'], $_POST['minutes_played'], $_POST['position_played'], $_POST['rating']]);
    header("Location: player_stats.php?success=1");exit;
}

if(isset($_POST['update_stats'])){
    $pdo->prepare("UPDATE player_stats SET goals=?, assists=?, yellow_cards=?, red_cards=?, minutes_played=?, position_played=?, rating=? WHERE id=?")
         ->execute([$_POST['goals'], $_POST['assists'], $_POST['yellow_cards'], $_POST['red_cards'], $_POST['minutes_played'], $_POST['position_played'], $_POST['rating'], $_POST['stats_id']]);
    header("Location: player_stats.php?success=1");exit;
}

if(isset($_GET['delete_stats'])){
    $pdo->prepare("DELETE FROM player_stats WHERE id=?")->execute([$_GET['delete_stats']]);
    header("Location: player_stats.php?success=1");exit;
}

// Get data
$players = $pdo->query("SELECT * FROM players ORDER BY name")->fetchAll();
$matches = $pdo->query("SELECT m.*, t1.name as team1, t2.name as team2 FROM matches m JOIN teams t1 ON m.team1_id=t1.id JOIN teams t2 ON m.team2_id=t2.id ORDER BY m.match_date DESC")->fetchAll();
$player_stats = $pdo->query("
    SELECT ps.*, p.name as player_name, p.jersey_number, 
           t.name as team_name, m.match_date, m.team1_id, m.team2_id,
           t1.name as team1_name, t2.name as team2_name
    FROM player_stats ps
    JOIN players p ON ps.player_id = p.id
    JOIN teams t ON p.team_id = t.id
    JOIN matches m ON ps.match_id = m.id
    JOIN teams t1 ON m.team1_id = t1.id
    JOIN teams t2 ON m.team2_id = t2.id
    ORDER BY m.match_date DESC, p.name
")->fetchAll();

// Calculate totals
$total_stats = $pdo->query("
    SELECT 
        COUNT(DISTINCT player_id) as total_players,
        SUM(goals) as total_goals,
        SUM(assists) as total_assists,
        SUM(yellow_cards) as total_yellows,
        SUM(red_cards) as total_reds
    FROM player_stats
")->fetch();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Statistics - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Player Statistics Management</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="dashboard.php" class="nav-link">← Back to Dashboard</a>
        <a href="players_crud.php" class="nav-link">Manage Players</a>
        <a href="match_events.php" class="nav-link">Match Events</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Player Match Statistics</h2>
        <p class="page-subtitle">Track player performance and match statistics</p>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            Statistics updated successfully!
        </div>
    <?php endif; ?>

    <!-- Statistics Overview -->
    <div class="card">
        <div class="card-header">
            <h3>Statistics Overview</h3>
        </div>
        <div class="card-body">
            <div class="stats-overview">
                <div class="stat-item">
                    <div class="stat-number"><?=$total_stats['total_players']?></div>
                    <div class="stat-label">Players Tracked</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=$total_stats['total_goals']?></div>
                    <div class="stat-label">Total Goals</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=$total_stats['total_assists']?></div>
                    <div class="stat-label">Total Assists</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=$total_stats['total_yellows']?></div>
                    <div class="stat-label">Yellow Cards</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=$total_stats['total_reds']?></div>
                    <div class="stat-label">Red Cards</div>
                </div>
            </div>
        </div>
    </div>

    <div class="admin-layout">
        <!-- Add Stats Form -->
        <div class="admin-form-section">
            <div class="card">
                <div class="card-header">
                    <h3>Add Player Statistics</h3>
                </div>
                <div class="card-body">
                    <form method="post" class="admin-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="player_id">Player *</label>
                                <select id="player_id" name="player_id" required>
                                    <option value="">Select Player</option>
                                    <?php foreach($players as $player): ?>
                                        <option value="<?=$player['id']?>">
                                            #<?=$player['jersey_number']?> <?=htmlspecialchars($player['name'])?> (<?=$player['position']?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="match_id">Match *</label>
                                <select id="match_id" name="match_id" required>
                                    <option value="">Select Match</option>
                                    <?php foreach($matches as $match): ?>
                                        <option value="<?=$match['id']?>">
                                            <?=date('M j', strtotime($match['match_date']))?>: <?=htmlspecialchars($match['team1'])?> vs <?=htmlspecialchars($match['team2'])?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="goals">Goals</label>
                                <input type="number" id="goals" name="goals" value="0" min="0" max="10">
                            </div>
                            <div class="form-group">
                                <label for="assists">Assists</label>
                                <input type="number" id="assists" name="assists" value="0" min="0" max="10">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="yellow_cards">Yellow Cards</label>
                                <input type="number" id="yellow_cards" name="yellow_cards" value="0" min="0" max="2">
                            </div>
                            <div class="form-group">
                                <label for="red_cards">Red Cards</label>
                                <input type="number" id="red_cards" name="red_cards" value="0" min="0" max="1">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="minutes_played">Minutes Played</label>
                                <input type="number" id="minutes_played" name="minutes_played" value="90" min="0" max="120">
                            </div>
                            <div class="form-group">
                                <label for="position_played">Position Played</label>
                                <select id="position_played" name="position_played">
                                    <option value="Goalkeeper">Goalkeeper</option>
                                    <option value="Defender">Defender</option>
                                    <option value="Midfielder">Midfielder</option>
                                    <option value="Forward" selected>Forward</option>
                                    <option value="Striker">Striker</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="rating">Player Rating (1-10)</label>
                            <input type="number" id="rating" name="rating" value="6" min="1" max="10" step="0.1">
                            <small class="form-hint">Rate player performance from 1 (poor) to 10 (excellent)</small>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="add_stats" class="btn btn-primary">
                                <span class="btn-icon">➕</span>
                                Add Statistics
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Statistics List -->
        <div class="admin-list-section">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-row">
                        <h3>Player Statistics (<?=count($player_stats)?>)</h3>
                    </div>
                </div>
                <div class="card-body">
                    <?php if(empty($player_stats)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">📊</div>
                            <h4>No Statistics Recorded</h4>
                            <p>Start tracking player performance by adding statistics using the form.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table stats-table">
                                <thead>
                                    <tr>
                                        <th>Player</th>
                                        <th>Match</th>
                                        <th>Goals</th>
                                        <th>Assists</th>
                                        <th>Cards</th>
                                        <th>Minutes</th>
                                        <th>Rating</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($player_stats as $stats): ?>
                                    <tr>
                                        <td class="player-info">
                                            <div class="player-avatar">
                                                <?php
                                                $initials = '';
                                                $names = explode(' ', $stats['player_name']);
                                                foreach($names as $name) {
                                                    $initials .= strtoupper(substr($name, 0, 1));
                                                    if(strlen($initials) >= 2) break;
                                                }
                                                ?>
                                                <div class="avatar-circle"><?=$initials?></div>
                                            </div>
                                            <div class="player-details">
                                                <div class="player-name"><?=htmlspecialchars($stats['player_name'])?></div>
                                                <div class="player-meta">
                                                    <span class="jersey-number">#<?=$stats['jersey_number']?></span>
                                                    <span class="player-team"><?=htmlspecialchars($stats['team_name'])?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="match-info">
                                            <div class="match-teams">
                                                <?=htmlspecialchars($stats['team1_name'])?> vs <?=htmlspecialchars($stats['team2_name'])?>
                                            </div>
                                            <div class="match-date">
                                                <?=date('M j, Y', strtotime($stats['match_date']))?>
                                            </div>
                                        </td>
                                        <td class="goals-cell">
                                            <?php if($stats['goals'] > 0): ?>
                                                <span class="stat-badge goals"><?=$stats['goals']?> ⚽</span>
                                            <?php else: ?>
                                                <span class="stat-zero">0</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="assists-cell">
                                            <?php if($stats['assists'] > 0): ?>
                                                <span class="stat-badge assists"><?=$stats['assists']?> 🎯</span>
                                            <?php else: ?>
                                                <span class="stat-zero">0</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="cards-cell">
                                            <?php if($stats['yellow_cards'] > 0 || $stats['red_cards'] > 0): ?>
                                                <div class="cards-display">
                                                    <?php if($stats['yellow_cards'] > 0): ?>
                                                        <span class="card-yellow"><?=$stats['yellow_cards']?>🟨</span>
                                                    <?php endif; ?>
                                                    <?php if($stats['red_cards'] > 0): ?>
                                                        <span class="card-red"><?=$stats['red_cards']?>🟥</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="stat-zero">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="minutes-cell">
                                            <span class="minutes-played"><?=$stats['minutes_played']?>′</span>
                                        </td>
                                        <td class="rating-cell">
                                            <span class="player-rating rating-<?=floor($stats['rating'])?>">
                                                <?=number_format($stats['rating'], 1)?>
                                            </span>
                                        </td>
                                        <td class="actions">
                                            <a href="?delete_stats=<?=$stats['id']?>" 
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Are you sure you want to delete these statistics?')">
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