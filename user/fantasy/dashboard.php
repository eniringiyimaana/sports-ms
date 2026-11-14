<?php
session_start();
require '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user's fantasy teams
$fantasy_teams = $pdo->prepare("
    SELECT ft.*, fl.name as league_name, fl.code as league_code,
           (SELECT COUNT(*) FROM fantasy_teams WHERE league_id = fl.id) as league_members,
           (SELECT COUNT(*) FROM fantasy_team_players WHERE fantasy_team_id = ft.id) as squad_size
    FROM fantasy_teams ft
    JOIN fantasy_leagues fl ON ft.league_id = fl.id
    WHERE ft.user_id = ?
    ORDER BY ft.total_points DESC
")->execute([$user_id])->fetchAll();

// Get available public leagues
$available_leagues = $pdo->query("
    SELECT fl.*, 
           COUNT(ft.id) as current_players,
           u.username as created_by_username
    FROM fantasy_leagues fl
    LEFT JOIN fantasy_teams ft ON fl.id = ft.league_id
    LEFT JOIN users u ON fl.created_by = u.id
    WHERE fl.is_public = TRUE 
    AND fl.max_players > (SELECT COUNT(*) FROM fantasy_teams WHERE league_id = fl.id)
    AND fl.id NOT IN (SELECT league_id FROM fantasy_teams WHERE user_id = $user_id)
    GROUP BY fl.id
    ORDER BY fl.created_at DESC
    LIMIT 5
")->fetchAll();

// Get global leaderboard
$global_leaderboard = $pdo->query("
    SELECT ft.team_name, u.username, ft.total_points, fl.name as league_name,
           RANK() OVER (ORDER BY ft.total_points DESC) as rank
    FROM fantasy_teams ft
    JOIN users u ON ft.user_id = u.id
    JOIN fantasy_leagues fl ON ft.league_id = fl.id
    ORDER BY ft.total_points DESC
    LIMIT 10
")->fetchAll();

// Calculate user's overall rank
$user_rank = $pdo->prepare("
    SELECT COUNT(*) + 1 as rank
    FROM fantasy_teams 
    WHERE total_points > (SELECT COALESCE(MAX(total_points), 0) FROM fantasy_teams WHERE user_id = ?)
")->execute([$user_id])->fetch()['rank'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fantasy League - Sports MS</title>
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
        <a href="../../players/" class="nav-link">Players</a>
        <a href="../../news/" class="nav-link">News</a>
        <a href="../dashboard.php" class="nav-link">My Dashboard</a>
        <a href="../predictions.php" class="nav-link">Predictions</a>
        <a href="dashboard.php" class="nav-link active">Fantasy</a>
        <a href="../logout.php" class="nav-link logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Fantasy League</h2>
        <p class="page-subtitle">Build your dream team and compete with other fans</p>
    </div>

    <!-- Quick Stats -->
    <div class="card">
        <div class="card-header">
            <h3>My Fantasy Overview</h3>
        </div>
        <div class="card-body">
            <div class="stats-overview">
                <div class="stat-item">
                    <div class="stat-number">#<?=$user_rank?></div>
                    <div class="stat-label">Global Rank</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=count($fantasy_teams)?></div>
                    <div class="stat-label">Teams</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">
                        <?=array_sum(array_column($fantasy_teams, 'total_points'))?>
                    </div>
                    <div class="stat-label">Total Points</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">
                        <?=count($fantasy_teams) > 0 ? 
                          round(array_sum(array_column($fantasy_teams, 'total_points')) / count($fantasy_teams), 1) : 0?>
                    </div>
                    <div class="stat-label">Avg. Points/Team</div>
                </div>
            </div>
        </div>
    </div>

    <div class="fantasy-layout">
        <!-- My Fantasy Teams -->
        <div class="fantasy-main">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-row">
                        <h3>My Fantasy Teams</h3>
                        <a href="create_team.php" class="btn btn-primary">
                            <span class="btn-icon">➕</span>
                            Create New Team
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if(empty($fantasy_teams)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">🏆</div>
                            <h4>No Fantasy Teams Yet</h4>
                            <p>Create your first fantasy team to start competing in leagues.</p>
                            <a href="create_team.php" class="btn btn-primary">Create Your First Team</a>
                        </div>
                    <?php else: ?>
                        <div class="fantasy-teams-grid">
                            <?php foreach($fantasy_teams as $team): ?>
                            <div class="fantasy-team-card">
                                <div class="team-header">
                                    <h4 class="team-name"><?=htmlspecialchars($team['team_name'])?></h4>
                                    <div class="team-points">
                                        <span class="points-badge"><?=$team['total_points']?> pts</span>
                                    </div>
                                </div>
                                <div class="team-details">
                                    <div class="team-league">
                                        <span class="league-name"><?=htmlspecialchars($team['league_name'])?></span>
                                        <span class="league-code">(<?=$team['league_code']?>)</span>
                                    </div>
                                    <div class="team-meta">
                                        <span class="squad-size"><?=$team['squad_size']?>/15 players</span>
                                        <span class="league-members"><?=$team['league_members']?> members</span>
                                    </div>
                                </div>
                                <div class="team-actions">
                                    <a href="team.php?id=<?=$team['id']?>" class="btn btn-success btn-sm">
                                        <span class="btn-icon">👁️</span>
                                        View Team
                                    </a>
                                    <a href="manage_team.php?id=<?=$team['id']?>" class="btn btn-primary btn-sm">
                                        <span class="btn-icon">⚙️</span>
                                        Manage
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Global Leaderboard -->
            <div class="card">
                <div class="card-header">
                    <h3>Global Leaderboard</h3>
                </div>
                <div class="card-body">
                    <div class="leaderboard">
                        <?php foreach($global_leaderboard as $index => $leader): ?>
                        <div class="leaderboard-item <?=$leader['username'] == $_SESSION['username'] ? 'current-user' : ''?>">
                            <div class="leaderboard-rank">#<?=$index + 1?></div>
                            <div class="leaderboard-user">
                                <div class="user-team"><?=htmlspecialchars($leader['team_name'])?></div>
                                <div class="user-name">@<?=htmlspecialchars($leader['username'])?></div>
                            </div>
                            <div class="leaderboard-points">
                                <span class="points"><?=$leader['total_points']?> pts</span>
                            </div>
                            <div class="leaderboard-league">
                                <span class="league-badge"><?=htmlspecialchars($leader['league_name'])?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fantasy Sidebar -->
        <div class="fantasy-sidebar">
            <!-- Available Leagues -->
            <div class="card">
                <div class="card-header">
                    <h3>Join a League</h3>
                </div>
                <div class="card-body">
                    <?php if(empty($available_leagues)): ?>
                        <p class="no-leagues">No public leagues available at the moment.</p>
                    <?php else: ?>
                        <div class="available-leagues">
                            <?php foreach($available_leagues as $league): ?>
                            <div class="league-card">
                                <div class="league-info">
                                    <h4 class="league-name"><?=htmlspecialchars($league['name'])?></h4>
                                    <div class="league-meta">
                                        <span class="league-code">Code: <?=$league['code']?></span>
                                        <span class="league-members"><?=$league['current_players']?>/<?=$league['max_players']?> players</span>
                                    </div>
                                    <?php if($league['description']): ?>
                                        <p class="league-description"><?=htmlspecialchars($league['description'])?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="league-actions">
                                    <a href="create_team.php?league=<?=$league['id']?>" class="btn btn-primary btn-sm">
                                        Join League
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="create-league-link">
                        <a href="create_league.php" class="btn btn-secondary btn-sm">
                            <span class="btn-icon">➕</span>
                            Create Private League
                        </a>
                    </div>
                </div>
            </div>

            <!-- Fantasy Rules -->
            <div class="card">
                <div class="card-header">
                    <h3>Fantasy Rules</h3>
                </div>
                <div class="card-body">
                    <div class="fantasy-rules">
                        <div class="rule-item">
                            <span class="rule-icon">👥</span>
                            <span class="rule-text">15 players max per team</span>
                        </div>
                        <div class="rule-item">
                            <span class="rule-icon">💰</span>
                            <span class="rule-text">$100M budget</span>
                        </div>
                        <div class="rule-item">
                            <span class="rule-icon">⚽</span>
                            <span class="rule-text">Points for goals, assists, clean sheets</span>
                        </div>
                        <div class="rule-item">
                            <span class="rule-icon">🔄</span>
                            <span class="rule-text">Weekly transfers allowed</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h3>Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div class="fantasy-actions">
                        <a href="players.php" class="quick-action">
                            <span class="action-icon">👥</span>
                            <span class="action-text">Player Market</span>
                        </a>
                        <a href="leagues.php" class="quick-action">
                            <span class="action-icon">🏆</span>
                            <span class="action-text">All Leagues</span>
                        </a>
                        <a href="transfers.php" class="quick-action">
                            <span class="action-icon">🔄</span>
                            <span class="action-text">Make Transfers</span>
                        </a>
                        <a href="rules.php" class="quick-action">
                            <span class="action-icon">📋</span>
                            <span class="action-text">Full Rules</span>
                        </a>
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