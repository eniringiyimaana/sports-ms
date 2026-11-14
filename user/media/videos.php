<?php
session_start();
require '../../includes/db.php';

$category = $_GET['category'] ?? 'all';
$tournament_id = $_GET['tournament'] ?? null;

$where_conditions = [];
$params = [];

if ($category !== 'all') {
    $where_conditions[] = "v.category = ?";
    $params[] = $category;
}

if ($tournament_id) {
    $where_conditions[] = "(v.match_id IN (SELECT id FROM matches WHERE tournament_id = ?) OR v.title LIKE ?)";
    $params[] = $tournament_id;
    $tournament_name = $pdo->prepare("SELECT name FROM tournaments WHERE id = ?")->execute([$tournament_id])->fetchColumn();
    $params[] = "%" . $tournament_name . "%";
}

$where_sql = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

$videos = $pdo->prepare("
    SELECT v.*, m.team1_id, m.team2_id, t1.name as team1_name, t2.name as team2_name,
           tr.name as tournament_name
    FROM videos v
    LEFT JOIN matches m ON v.match_id = m.id
    LEFT JOIN teams t1 ON m.team1_id = t1.id
    LEFT JOIN teams t2 ON m.team2_id = t2.id
    LEFT JOIN tournaments tr ON m.tournament_id = tr.id
    $where_sql
    ORDER BY v.created_at DESC
")->execute($params)->fetchAll();

$categories = $pdo->query("SELECT DISTINCT category FROM videos")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video Highlights - Sports MS</title>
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
        <a href="videos.php" class="nav-link active">Videos</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="../logout.php" class="nav-link logout">Logout</a>
        <?php else: ?>
            <a href="../../login.php" class="nav-link">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h1>🎥 Video Highlights</h1>
        <p class="page-subtitle">Watch the latest match highlights and interviews</p>
    </div>

    <!-- Category Filter -->
    <div class="category-filter">
        <div class="btn-group">
            <a href="?category=all" class="btn btn-<?= $category == 'all' ? 'primary' : 'outline-primary' ?>">All Videos</a>
            <?php foreach ($categories as $cat): ?>
            <a href="?category=<?= $cat['category'] ?>" 
               class="btn btn-<?= $category == $cat['category'] ? 'primary' : 'outline-primary' ?>">
                <?= ucfirst($cat['category']) ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Videos Grid -->
    <div class="videos-grid">
        <?php if (count($videos) > 0): ?>
            <?php foreach ($videos as $video): ?>
            <div class="card video-card">
                <div class="card-body">
                    <h3><?= htmlspecialchars($video['title']) ?></h3>
                    <p><?= htmlspecialchars($video['description']) ?></p>
                    
                    <?php if ($video['match_id']): ?>
                    <p class="text-muted">
                        <strong>Match:</strong> <?= htmlspecialchars($video['team1_name']) ?> vs <?= htmlspecialchars($video['team2_name']) ?>
                    </p>
                    <?php endif; ?>
                    
                    <?php if ($video['tournament_name']): ?>
                    <p class="text-muted">
                        <strong>Tournament:</strong> <?= htmlspecialchars($video['tournament_name']) ?>
                    </p>
                    <?php endif; ?>
                </div>
                
                <div class="video-container">
                    <?php if (strpos($video['video_url'], 'youtube') !== false): ?>
                        <iframe src="https://www.youtube.com/embed/<?= getYouTubeId($video['video_url']) ?>" 
                                frameborder="0" allowfullscreen></iframe>
                    <?php else: ?>
                        <video controls style="width:100%">
                            <source src="../../uploads/videos/<?= htmlspecialchars($video['video_url']) ?>" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    <?php endif; ?>
                </div>
                
                <div class="card-footer">
                    <small class="text-muted">
                        Posted <?= date('M j, Y', strtotime($video['created_at'])) ?>
                    </small>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🎥</div>
                <h4>No Videos Found</h4>
                <p>There are no videos matching your criteria at the moment.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; <?= date('Y') ?> Sports Management System</p>
    </div>
</footer>
</body>
</html>

<?php
function getYouTubeId($url) {
    preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $url, $matches);
    return $matches[1] ?? '';
}
?>