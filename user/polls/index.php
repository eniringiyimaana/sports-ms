<?php
session_start();
require '../../includes/db.php';

// Handle voting
if ($_POST && isset($_POST['vote']) && isset($_SESSION['user_id'])) {
    $poll_id = $_POST['poll_id'];
    $option_id = $_POST['option_id'];
    $user_id = $_SESSION['user_id'];
    
    // Check if user already voted
    $check = $pdo->prepare("SELECT id FROM poll_votes WHERE poll_id = ? AND user_id = ?");
    $check->execute([$poll_id, $user_id]);
    
    if ($check->fetch()) {
        $_SESSION['error'] = "You have already voted in this poll!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO poll_votes (poll_id, option_id, user_id) VALUES (?, ?, ?)");
        if ($stmt->execute([$poll_id, $option_id, $user_id])) {
            $_SESSION['success'] = "Your vote has been recorded!";
        } else {
            $_SESSION['error'] = "Failed to record your vote.";
        }
    }
    
    header("Location: index.php");
    exit;
}

// Get active polls with user's vote status
$user_id = $_SESSION['user_id'] ?? null;
$polls = $pdo->query("
    SELECT p.*, 
           u.username as created_by_name,
           COUNT(DISTINCT pv.id) as total_votes,
           (SELECT COUNT(*) FROM poll_options po WHERE po.poll_id = p.id) as option_count
    FROM polls p
    LEFT JOIN users u ON p.created_by = u.id
    LEFT JOIN poll_votes pv ON p.id = pv.poll_id
    WHERE p.status = 'active' AND (p.ends_at IS NULL OR p.ends_at > NOW())
    GROUP BY p.id
    ORDER BY p.created_at DESC
")->fetchAll();

// Check if user has voted in each poll
foreach ($polls as &$poll) {
    if ($user_id) {
        $vote_check = $pdo->prepare("SELECT option_id FROM poll_votes WHERE poll_id = ? AND user_id = ?");
        $vote_check->execute([$poll['id'], $user_id]);
        $poll['user_voted'] = $vote_check->fetch();
        $poll['user_vote_option'] = $poll['user_voted'] ? $poll['user_voted']['option_id'] : null;
    } else {
        $poll['user_voted'] = false;
        $poll['user_vote_option'] = null;
    }
    
    // Get poll options with vote counts
    $poll['options'] = $pdo->prepare("
        SELECT po.*, COUNT(pv.id) as vote_count
        FROM poll_options po
        LEFT JOIN poll_votes pv ON po.id = pv.option_id
        WHERE po.poll_id = ?
        GROUP BY po.id
        ORDER BY po.id
    ")->execute([$poll['id']])->fetchAll();
}
unset($poll); // Break reference
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Polls - Sports MS</title>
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
        <a href="../tournaments/index.php" class="nav-link">Tournaments</a>
        <a href="../media/videos.php" class="nav-link">Videos</a>
        <a href="index.php" class="nav-link active">Polls</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="../logout.php" class="nav-link logout">Logout</a>
        <?php else: ?>
            <a href="../../login.php" class="nav-link">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h1>🗳️ Fan Polls</h1>
        <p class="page-subtitle">Vote on the latest sports topics and see what other fans think!</p>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <?php if (count($polls) > 0): ?>
        <div class="polls-grid">
            <?php foreach ($polls as $poll): ?>
            <div class="poll-card">
                <div class="card-header">
                    <h3><?= htmlspecialchars($poll['question']) ?></h3>
                    <div class="poll-badges">
                        <span class="badge bg-primary"><?= $poll['total_votes'] ?> votes</span>
                        <?php if ($poll['ends_at']): ?>
                            <span class="badge bg-warning">Ends <?= date('M j', strtotime($poll['ends_at'])) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card-body">
                    <?php if ($poll['description']): ?>
                        <p class="poll-description"><?= htmlspecialchars($poll['description']) ?></p>
                    <?php endif; ?>
                    
                    <?php if ($poll['user_voted'] || !isset($_SESSION['user_id'])): ?>
                        <!-- Show results if voted or not logged in -->
                        <div class="poll-results">
                            <h4>Results:</h4>
                            <?php foreach ($poll['options'] as $option): ?>
                            <div class="result-item <?= $option['id'] == $poll['user_vote_option'] ? 'user-vote' : '' ?>">
                                <div class="result-option">
                                    <?= htmlspecialchars($option['option_text']) ?>
                                    <?php if ($option['id'] == $poll['user_vote_option']): ?>
                                        <span class="your-vote-badge">Your vote</span>
                                    <?php endif; ?>
                                </div>
                                <div class="result-bar">
                                    <div class="result-fill" style="width: <?= $poll['total_votes'] > 0 ? ($option['vote_count'] / $poll['total_votes']) * 100 : 0 ?>%"></div>
                                </div>
                                <div class="result-count">
                                    <?= $option['vote_count'] ?> 
                                    <?php if ($poll['total_votes'] > 0): ?>
                                        (<?= round(($option['vote_count'] / $poll['total_votes']) * 100, 1) ?>%)
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if (!isset($_SESSION['user_id'])): ?>
                            <div class="login-prompt">
                                <p>💡 <a href="../../login.php">Login</a> to participate in polls!</p>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Show voting form if not voted -->
                        <form method="POST" class="poll-vote-form">
                            <input type="hidden" name="poll_id" value="<?= $poll['id'] ?>">
                            <div class="vote-options">
                                <?php foreach ($poll['options'] as $option): ?>
                                <label class="vote-option">
                                    <input type="radio" name="option_id" value="<?= $option['id'] ?>" required>
                                    <span class="option-text"><?= htmlspecialchars($option['option_text']) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                            <button type="submit" name="vote" class="btn btn-primary btn-vote">Submit Vote</button>
                        </form>
                    <?php endif; ?>
                </div>
                
                <div class="card-footer">
                    <div class="poll-meta">
                        <small class="text-muted">
                            Created by <?= htmlspecialchars($poll['created_by_name']) ?> • 
                            <?= $poll['total_votes'] ?> total votes
                        </small>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">🗳️</div>
            <h4>No Active Polls</h4>
            <p>There are no active polls at the moment. Check back later for new polls!</p>
        </div>
    <?php endif; ?>
</div>

<footer>
    <div class="container">
        <p>&copy; <?= date('Y') ?> Sports Management System</p>
    </div>
</footer>
</body>
</html>