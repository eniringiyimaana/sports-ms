<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle prediction submission
if (isset($_POST['submit_prediction'])) {
    $match_id = $_POST['match_id'];
    $score1 = $_POST['score1'];
    $score2 = $_POST['score2'];
    
    // Check if prediction already exists
    $stmt = $pdo->prepare("SELECT id FROM user_predictions WHERE user_id = ? AND match_id = ?");
    $stmt->execute([$user_id, $match_id]);
    
    if ($stmt->fetch()) {
        // Update existing prediction
        $stmt = $pdo->prepare("UPDATE user_predictions SET predicted_score1 = ?, predicted_score2 = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND match_id = ?");
        $stmt->execute([$score1, $score2, $user_id, $match_id]);
    } else {
        // Insert new prediction
        $stmt = $pdo->prepare("INSERT INTO user_predictions (user_id, match_id, predicted_score1, predicted_score2) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $match_id, $score1, $score2]);
    }
    
    // Log activity
    $stmt = $pdo->prepare("INSERT INTO user_activities (user_id, activity_type, description, ip_address) VALUES (?, 'prediction', 'Made prediction for match #$match_id', ?)");
    $stmt->execute([$user_id, $_SERVER['REMOTE_ADDR']]);
    
    header("Location: predictions.php?success=1");
    exit;
}

// Get upcoming matches for predictions
$stmt = $pdo->prepare("
    SELECT m.*, t1.name as team1_name, t2.name as team2_name,
           up.predicted_score1, up.predicted_score2
    FROM matches m
    JOIN teams t1 ON m.team1_id = t1.id
    JOIN teams t2 ON m.team2_id = t2.id
    LEFT JOIN user_predictions up ON m.id = up.match_id AND up.user_id = ?
    WHERE m.status IN ('upcoming', 'live')
    AND m.match_date > NOW() - INTERVAL 1 DAY
    ORDER BY m.match_date ASC
");
$stmt->execute([$user_id]);
$upcoming_matches = $stmt->fetchAll();

// Get all user predictions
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
");
$stmt->execute([$user_id]);
$user_predictions = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Predictions - Sports MS</title>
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
        <a href="dashboard.php" class="nav-link">My Dashboard</a>
        <a href="profile.php" class="nav-link">My Profile</a>
        <a href="logout.php" class="nav-link logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Match Predictions</h2>
        <p class="page-subtitle">Predict match outcomes and earn points</p>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            Prediction saved successfully!
        </div>
    <?php endif; ?>

    <!-- Upcoming Matches for Prediction -->
    <div class="card">
        <div class="card-header">
            <h3>Predict Upcoming Matches</h3>
        </div>
        <div class="card-body">
            <?php if(empty($upcoming_matches)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📅</div>
                    <h4>No Upcoming Matches</h4>
                    <p>There are no matches available for prediction at the moment.</p>
                    <a href="../fixtures.php" class="btn btn-primary">View All Fixtures</a>
                </div>
            <?php else: ?>
                <div class="prediction-matches">
                    <?php foreach($upcoming_matches as $match): ?>
                    <form method="post" class="prediction-form">
                        <div class="prediction-match-card">
                            <div class="match-header">
                                <div class="match-date">
                                    <?=date('M j, Y', strtotime($match['match_date']))?>
                                    <div class="match-time"><?=date('H:i', strtotime($match['match_date']))?></div>
                                </div>
                                <div class="match-venue"><?=htmlspecialchars($match['venue'])?></div>
                                <div class="match-status status-<?=$match['status']?>">
                                    <?=ucfirst($match['status'])?>
                                </div>
                            </div>
                            
                            <div class="prediction-teams">
                                <div class="prediction-team">
                                    <div class="team-name"><?=htmlspecialchars($match['team1_name'])?></div>
                                    <input type="number" name="score1" value="<?=$match['predicted_score1'] ?? 0?>" min="0" max="10" class="score-input">
                                </div>
                                
                                <div class="prediction-vs">VS</div>
                                
                                <div class="prediction-team">
                                    <div class="team-name"><?=htmlspecialchars($match['team2_name'])?></div>
                                    <input type="number" name="score2" value="<?=$match['predicted_score2'] ?? 0?>" min="0" max="10" class="score-input">
                                </div>
                            </div>
                            
                            <input type="hidden" name="match_id" value="<?=$match['id']?>">
                            
                            <div class="prediction-actions">
                                <button type="submit" name="submit_prediction" class="btn btn-primary">
                                    <?=($match['predicted_score1'] !== null) ? 'Update Prediction' : 'Submit Prediction'?>
                                </button>
                            </div>
                        </div>
                    </form>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Prediction History -->
    <div class="card">
        <div class="card-header">
            <h3>Prediction History</h3>
        </div>
        <div class="card-body">
            <?php if(empty($user_predictions)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📊</div>
                    <h4>No Prediction History</h4>
                    <p>Start predicting matches to build your history.</p>
                </div>
            <?php else: ?>
                <div class="predictions-history">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Match</th>
                                <th>Date</th>
                                <th>Your Prediction</th>
                                <th>Actual Result</th>
                                <th>Points</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($user_predictions as $prediction): ?>
                            <tr>
                                <td class="match-info">
                                    <div class="teams"><?=htmlspecialchars($prediction['team1_name'])?> vs <?=htmlspecialchars($prediction['team2_name'])?></div>
                                    <div class="venue"><?=htmlspecialchars($prediction['venue'])?></div>
                                </td>
                                <td class="match-date">
                                    <?=date('M j, Y', strtotime($prediction['match_date']))?>
                                </td>
                                <td class="prediction-score">
                                    <strong><?=$prediction['predicted_score1']?> - <?=$prediction['predicted_score2']?></strong>
                                </td>
                                <td class="actual-score">
                                    <?php if($prediction['status'] === 'finished'): ?>
                                        <strong><?=$prediction['score1']?> - <?=$prediction['score2']?></strong>
                                    <?php else: ?>
                                        <em>Pending</em>
                                    <?php endif; ?>
                                </td>
                                <td class="points-earned">
                                    <?php if($prediction['status'] === 'finished'): ?>
                                        <span class="points-badge points-<?=$prediction['calculated_points']?>">
                                            <?=$prediction['calculated_points']?>
                                        </span>
                                    <?php else: ?>
                                        <em>-</em>
                                    <?php endif; ?>
                                </td>
                                <td class="match-status">
                                    <span class="status-badge status-<?=$prediction['status']?>">
                                        <?=ucfirst($prediction['status'])?>
                                    </span>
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

<footer>
    <div class="container">
        <p>&copy; <?=date('Y')?> Sports Management System</p>
    </div>
</footer>
</body>
</html>