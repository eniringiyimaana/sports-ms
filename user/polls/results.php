<?php
session_start();
require '../../includes/db.php';

$poll_id = $_GET['id'] ?? null;
if (!$poll_id) {
    header('Location: index.php');
    exit;
}

// Get poll details
$poll = $pdo->prepare("
    SELECT p.*, 
           u.username as created_by_name,
           COUNT(DISTINCT pv.id) as total_votes
    FROM polls p
    LEFT JOIN users u ON p.created_by = u.id
    LEFT JOIN poll_votes pv ON p.id = pv.poll_id
    WHERE p.id = ?
    GROUP BY p.id
")->execute([$poll_id])->fetch();

if (!$poll) {
    header('Location: index.php');
    exit;
}

// Get detailed results
$results = $pdo->prepare("
    SELECT po.option_text, COUNT(pv.id) as vote_count,
           GROUP_CONCAT(DISTINCT u.username ORDER BY pv.created_at DESC LIMIT 5) as recent_voters
    FROM poll_options po
    LEFT JOIN poll_votes pv ON po.id = pv.option_id
    LEFT JOIN users u ON pv.user_id = u.id
    WHERE po.poll_id = ?
    GROUP BY po.id
    ORDER BY vote_count DESC
")->execute([$poll_id])->fetchAll();

// Check if user voted
$user_vote = null;
if (isset($_SESSION['user_id'])) {
    $user_vote = $pdo->prepare("
        SELECT po.option_text 
        FROM poll_votes pv 
        JOIN poll_options po ON pv.option_id = po.id 
        WHERE pv.poll_id = ? AND pv.user_id = ?
    ")->execute([$poll_id, $_SESSION['user_id']])->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poll Results - Sports MS</title>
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
        <a href="index.php" class="nav-link">Polls</a>
        <a href="results.php?id=<?= $poll_id ?>" class="nav-link active">Results</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="../logout.php" class="nav-link logout">Logout</a>
        <?php else: ?>
            <a href="../../login.php" class="nav-link">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
    <nav class="breadcrumb">
        <a href="index.php">Polls</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-active">Results</span>
    </nav>

    <div class="page-header">
        <h1>📊 Poll Results</h1>
        <p class="page-subtitle"><?= htmlspecialchars($poll['question']) ?></p>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if ($poll['description']): ?>
                <p class="poll-description"><?= htmlspecialchars($poll['description']) ?></p>
            <?php endif; ?>
            
            <div class="poll-stats">
                <div class="stat-item">
                    <div class="stat-number"><?= $poll['total_votes'] ?></div>
                    <div class="stat-label">Total Votes</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?= count($results) ?></div>
                    <div class="stat-label">Options</div>
                </div>
                <?php if ($user_vote): ?>
                <div class="stat-item">
                    <div class="stat-number">✓</div>
                    <div class="stat-label">You Voted</div>
                </div>
                <?php endif; ?>
            </div>

            <div class="detailed-results">
                <h3>Detailed Breakdown</h3>
                <?php foreach ($results as $result): ?>
                <div class="detailed-result-item">
                    <div class="result-header">
                        <div class="option-name"><?= htmlspecialchars($result['option_text']) ?></div>
                        <div class="vote-stats">
                            <strong><?= $result['vote_count'] ?></strong> votes
                            <?php if ($poll['total_votes'] > 0): ?>
                                (<?= round(($result['vote_count'] / $poll['total_votes']) * 100, 1) ?>%)
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="result-bar">
                        <div class="result-fill" style="width: <?= $poll['total_votes'] > 0 ? ($result['vote_count'] / $poll['total_votes']) * 100 : 0 ?>%"></div>
                    </div>
                    
                    <?php if ($result['recent_voters']): ?>
                    <div class="recent-voters">
                        <small class="text-muted">
                            Recent voters: <?= htmlspecialchars($result['recent_voters']) ?>
                            <?php if ($result['vote_count'] > 5): ?>
                                and <?= $result['vote_count'] - 5 ?> more...
                            <?php endif; ?>
                        </small>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if ($user_vote): ?>
                <div class="user-vote-info">
                    <div class="info-box">
                        <h4>✅ Your Vote</h4>
                        <p>You voted for: <strong>"<?= htmlspecialchars($user_vote['option_text']) ?>"</strong></p>
                    </div>
                </div>
            <?php elseif (isset($_SESSION['user_id'])): ?>
                <div class="vote-cta">
                    <p>You haven't voted in this poll yet!</p>
                    <a href="index.php" class="btn btn-primary">Vote Now</a>
                </div>
            <?php else: ?>
                <div class="login-cta">
                    <div class="info-box">
                        <h4>🔐 Login to Vote</h4>
                        <p>You need to be logged in to participate in polls.</p>
                        <a href="../../login.php" class="btn btn-primary">Login Now</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="action-buttons">
        <a href="index.php" class="btn btn-secondary">← Back to Polls</a>
        <a href="index.php" class="btn btn-primary">View All Polls</a>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; <?= date('Y') ?> Sports Management System</p>
    </div>
</footer>
</body>
</html>