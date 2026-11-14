<?php
session_start();
require '../includes/db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $pdo->prepare("
    SELECT u.*, t.name as favorite_team_name, t.logo as team_logo 
    FROM users u 
    LEFT JOIN teams t ON u.favorite_team_id = t.id 
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user predictions
$stmt = $pdo->prepare("
    SELECT up.*, m.match_date, m.venue, m.status, m.score1, m.score2,
           t1.name as team1_name, t2.name as team2_name,
           CASE 
               WHEN m.status = 'finished' THEN
                   CASE 
                       WHEN up.predicted_score1 = m.score1 AND up.predicted_score2 = m.score2 THEN 3
                       WHEN SIGN(up.predicted_score1 - up.predicted_score2) = SIGN(m.score1 - m.score2) THEN 1
                       ELSE 0
                   END
               ELSE 0
           END as calculated_points
    FROM user_predictions up
    JOIN matches m ON up.match_id = m.id
    JOIN teams t1 ON m.team1_id = t1.id
    JOIN teams t2 ON m.team2_id = t2.id
    WHERE up.user_id = ?
    ORDER BY m.match_date DESC
    LIMIT 10
");
$stmt->execute([$user_id]);
$predictions = $stmt->fetchAll();

// Get prediction stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_predictions,
        SUM(CASE WHEN m.status = 'finished' THEN 1 ELSE 0 END) as completed_predictions,
        SUM(up.points_earned) as total_points,
        AVG(CASE WHEN m.status = 'finished' THEN up.points_earned ELSE NULL END) as avg_points
    FROM user_predictions up
    JOIN matches m ON up.match_id = m.id
    WHERE up.user_id = ?
");
$stmt->execute([$user_id]);
$prediction_stats = $stmt->fetch();

// Get recent activity
$stmt = $pdo->prepare("
    SELECT activity_type, description, created_at 
    FROM user_activities 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$activities = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - Sports MS</title>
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
        <a href="../index.php" class="nav-link">Home</a>
        <a href="../fixtures.php" class="nav-link">Fixtures</a>
        <a href="../players/" class="nav-link">Players</a>
        <a href="../news/" class="nav-link">News</a>
        <a href="predictions.php" class="nav-link">My Predictions</a>
        <a href="profile.php" class="nav-link">My Profile</a>
        <a href="logout.php" class="nav-link logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Welcome, <?=htmlspecialchars($user['first_name'] ?: $user['username'])?>!</h2>
        <p class="page-subtitle">Your sports dashboard and prediction center</p>
    </div>

    <!-- User Stats -->
    <div class="card">
        <div class="card-header">
            <h3>My Prediction Stats</h3>
        </div>
        <div class="card-body">
            <div class="stats-overview">
                <div class="stat-item">
                    <div class="stat-number"><?=$prediction_stats['total_predictions'] ?? 0?></div>
                    <div class="stat-label">Total Predictions</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=$prediction_stats['completed_predictions'] ?? 0?></div>
                    <div class="stat-label">Completed</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=$prediction_stats['total_points'] ?? 0?></div>
                    <div class="stat-label">Total Points</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=number_format($prediction_stats['avg_points'] ?? 0, 1)?></div>
                    <div class="stat-label">Avg. Points</div>
                </div>
            </div>
        </div>
    </div>

    <div class="user-layout">
        <!-- Recent Predictions -->
        <div class="user-main">
            <div class="card">
                <div class="card-header">
                    <h3>Recent Predictions</h3>
                </div>
                <div class="card-body">
                    <?php if(empty($predictions)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">🎯</div>
                            <h4>No Predictions Yet</h4>
                            <p>Start predicting match outcomes to see your performance here.</p>
                            <a href="../fixtures.php" class="btn btn-primary">View Fixtures</a>
                        </div>
                    <?php else: ?>
                        <div class="predictions-list">
                            <?php foreach($predictions as $prediction): ?>
                            <div class="prediction-item">
                                <div class="prediction-match">
                                    <div class="teams">
                                        <?=htmlspecialchars($prediction['team1_name'])?> vs <?=htmlspecialchars($prediction['team2_name'])?>
                                    </div>
                                    <div class="match-date">
                                        <?=date('M j, Y', strtotime($prediction['match_date']))?>
                                    </div>
                                </div>
                                <div class="prediction-scores">
                                    <div class="predicted-score">
                                        Your prediction: 
                                        <strong><?=$prediction['predicted_score1']?> - <?=$prediction['predicted_score2']?></strong>
                                    </div>
                                    <?php if($prediction['status'] === 'finished'): ?>
                                        <div class="actual-score">
                                            Actual result: 
                                            <strong><?=$prediction['score1']?> - <?=$prediction['score2']?></strong>
                                        </div>
                                        <div class="points-earned">
                                            Points: <span class="points-badge"><?=$prediction['calculated_points']?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="match-status">
                                            <span class="status-badge status-<?=$prediction['status']?>">
                                                <?=ucfirst($prediction['status'])?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="view-all">
                            <a href="predictions.php" class="btn btn-primary">View All Predictions</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="user-sidebar">
            <!-- User Info -->
            <div class="card">
                <div class="card-header">
                    <h3>My Profile</h3>
                </div>
                <div class="card-body">
                    <div class="user-info">
                        <div class="user-avatar">
                            <div class="avatar-circle">
                                <?php
                                $initials = '';
                                if ($user['first_name'] && $user['last_name']) {
                                    $initials = strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1));
                                } else {
                                    $initials = strtoupper(substr($user['username'], 0, 2));
                                }
                                ?>
                                <?=$initials?>
                            </div>
                        </div>
                        <div class="user-details">
                            <div class="user-name">
                                <?=htmlspecialchars($user['first_name'] . ' ' . $user['last_name'])?>
                            </div>
                            <div class="user-username">@<?=htmlspecialchars($user['username'])?></div>
                            <?php if($user['favorite_team_name']): ?>
                                <div class="user-favorite-team">
                                    <span class="team-icon">⭐</span>
                                    <?=htmlspecialchars($user['favorite_team_name'])?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="user-actions">
                        <a href="profile.php" class="btn btn-primary btn-sm">Edit Profile</a>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="card">
                <div class="card-header">
                    <h3>Recent Activity</h3>
                </div>
                <div class="card-body">
                    <div class="activity-list">
                        <?php if(empty($activities)): ?>
                            <p class="no-activity">No recent activity</p>
                        <?php else: ?>
                            <?php foreach($activities as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <?php
                                    $icons = [
                                        'login' => '🔐',
                                        'prediction' => '🎯',
                                        'favorite' => '⭐',
                                        'view' => '👁️'
                                    ];
                                    echo $icons[$activity['activity_type']] ?? '📝';
                                    ?>
                                </div>
                                <div class="activity-details">
                                    <div class="activity-description"><?=htmlspecialchars($activity['description'])?></div>
                                    <div class="activity-time"><?=date('M j, g:i A', strtotime($activity['created_at']))?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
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