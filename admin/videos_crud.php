<?php
session_start();
if (!$_SESSION['admin'] ?? false) {
    header('Location: login.php');
    exit;
}
require '../includes/db.php';

// Handle video operations
if ($_POST) {
    if (isset($_POST['add_video'])) {
        $title = $_POST['title'];
        $description = $_POST['description'];
        $video_url = $_POST['video_url'];
        $match_id = $_POST['match_id'] ?: null;
        $category = $_POST['category'];
        
        $stmt = $pdo->prepare("INSERT INTO videos (title, description, video_url, match_id, category, uploaded_by) 
                              VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $video_url, $match_id, $category, $_SESSION['user_id']]);
        
        $_SESSION['success'] = "Video added successfully!";
    }
    
    if (isset($_POST['delete_video'])) {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Video deleted successfully!";
    }
    
    header("Location: videos_crud.php");
    exit;
}

$videos = $pdo->query("
    SELECT v.*, m.team1_id, m.team2_id, t1.name as team1_name, t2.name as team2_name,
           u.username as uploaded_by_name
    FROM videos v
    LEFT JOIN matches m ON v.match_id = m.id
    LEFT JOIN teams t1 ON m.team1_id = t1.id
    LEFT JOIN teams t2 ON m.team2_id = t2.id
    LEFT JOIN users u ON v.uploaded_by = u.id
    ORDER BY v.created_at DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video Management - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Admin Dashboard</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="dashboard.php" class="nav-link">Dashboard</a>
        <a href="sports_crud.php" class="nav-link">Sports</a>
        <a href="teams_crud.php" class="nav-link">Teams</a>
        <a href="players_crud.php" class="nav-link">Players</a>
        <a href="matches_crud.php" class="nav-link">Matches</a>
        <a href="tournaments_crud.php" class="nav-link">Tournaments</a>
        <a href="news_crud.php" class="nav-link">News</a>
        <a href="videos_crud.php" class="nav-link active">Videos</a>
        <a href="logout.php" class="nav-link logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Video Management</h2>
        <button class="btn btn-primary" onclick="openModal('addVideoModal')">Add Video</button>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <div class="videos-grid">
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
                
                <div class="video-container">
                    <?php if (strpos($video['video_url'], 'youtube') !== false || strpos($video['video_url'], 'youtu.be') !== false): ?>
                        <iframe src="https://www.youtube.com/embed/<?= getYouTubeId($video['video_url']) ?>" 
                                frameborder="0" allowfullscreen></iframe>
                    <?php else: ?>
                        <video controls style="width:100%">
                            <source src="../uploads/videos/<?= htmlspecialchars($video['video_url']) ?>" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    <?php endif; ?>
                </div>
                
                <div class="card-footer">
                    <small class="text-muted">
                        By: <?= htmlspecialchars($video['uploaded_by_name']) ?> • 
                        <?= date('M j, Y', strtotime($video['created_at'])) ?>
                    </small>
                    <form method="POST" style="display:inline; float:right;">
                        <input type="hidden" name="id" value="<?= $video['id'] ?>">
                        <button type="submit" name="delete_video" class="btn btn-sm btn-danger" 
                                onclick="return confirm('Delete this video?')">Delete</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Add Video Modal -->
<div id="addVideoModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add Video</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" class="admin-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" class="form-control" required>
                            <option value="highlights">Highlights</option>
                            <option value="interview">Interview</option>
                            <option value="training">Training</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Video URL</label>
                    <input type="text" name="video_url" class="form-control" required 
                           placeholder="YouTube URL or file path">
                    <small class="form-hint">For YouTube: paste the full URL. For files: use /uploads/videos/filename.mp4</small>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addVideoModal')">Cancel</button>
                    <button type="submit" name="add_video" class="btn btn-primary">Add Video</button>
                </div>
            </form>
        </div>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; <?=date('Y')?> Sports Management System</p>
    </div>
</footer>

<script>
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Close modal when clicking X
document.querySelectorAll('.close').forEach(closeBtn => {
    closeBtn.onclick = function() {
        this.closest('.modal').style.display = 'none';
    }
});

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>
</body>
</html>

<?php
function getYouTubeId($url) {
    preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $url, $matches);
    return $matches[1] ?? '';
}
?>