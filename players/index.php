<?php
require '../includes/db.php';

// Get all players with their teams
$players = $pdo->query("
    SELECT p.*, t.name as team_name, t.logo as team_logo 
    FROM players p 
    JOIN teams t ON p.team_id = t.id 
    ORDER BY p.name
")->fetchAll();

// Get players by position
$players_by_position = [];
foreach ($players as $player) {
    $players_by_position[$player['position']][] = $player;
}

// Get team counts
$team_counts = $pdo->query("
    SELECT t.name, COUNT(p.id) as player_count 
    FROM teams t 
    LEFT JOIN players p ON t.id = p.team_id 
    GROUP BY t.id 
    ORDER BY player_count DESC
")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Players - Sports MS</title>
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
        <a href="index.php" class="nav-link active">Players</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Players Directory</h2>
        <p class="page-subtitle">Browse all players by team and position</p>
    </div>

    <!-- Quick Stats -->
    <div class="card">
        <div class="card-header">
            <h3>Overview</h3>
        </div>
        <div class="card-body">
            <div class="stats-overview">
                <div class="stat-item">
                    <div class="stat-number"><?=count($players)?></div>
                    <div class="stat-label">Total Players</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=count($team_counts)?></div>
                    <div class="stat-label">Teams</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=count($players_by_position)?></div>
                    <div class="stat-label">Positions</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Teams Overview -->
    <div class="card">
        <div class="card-header">
            <h3>Teams</h3>
        </div>
        <div class="card-body">
            <div class="teams-grid">
                <?php foreach($team_counts as $team): ?>
                <div class="team-card">
                    <div class="team-name"><?=htmlspecialchars($team['name'])?></div>
                    <div class="team-player-count"><?=$team['player_count']?> players</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Players by Position -->
    <?php foreach($players_by_position as $position => $position_players): ?>
    <div class="card">
        <div class="card-header">
            <h3><?=$position?> (<?=count($position_players)?>)</h3>
        </div>
        <div class="card-body">
            <div class="players-grid">
                <?php foreach($position_players as $player): ?>
                <a href="profile.php?id=<?=$player['id']?>" class="player-card-link">
                    <div class="player-card">
                        <div class="player-avatar">
                            <?php
                            $initials = '';
                            $names = explode(' ', $player['name']);
                            foreach($names as $name) {
                                $initials .= strtoupper(substr($name, 0, 1));
                                if(strlen($initials) >= 2) break;
                            }
                            ?>
                            <div class="avatar-circle"><?=$initials?></div>
                        </div>
                        <div class="player-info">
                            <div class="player-name"><?=htmlspecialchars($player['name'])?></div>
                            <div class="player-details">
                                <?php if($player['jersey_number']): ?>
                                    <span class="jersey-number">#<?=$player['jersey_number']?></span>
                                <?php endif; ?>
                                <span class="team-name"><?=htmlspecialchars($player['team_name'])?></span>
                            </div>
                        </div>
                        <div class="player-position">
                            <span class="position-badge position-<?=strtolower($player['position'])?>">
                                <?=$player['position']?>
                            </span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<footer>
    <div class="container">
        <p>&copy; <?=date('Y')?> Sports Management System</p>
    </div>
</footer>
</body>
</html>