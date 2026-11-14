<?php
session_start();
require '../../includes/db.php';

$images = $pdo->query("
    SELECT g.*, u.username as uploaded_by_name 
    FROM gallery g 
    LEFT JOIN users u ON g.uploaded_by = u.id 
    ORDER BY g.created_at DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Photo Gallery - Sports MS</title>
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
        <a href="videos.php" class="nav-link">Videos</a>
        <a href="gallery.php" class="nav-link active">Gallery</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="../logout.php" class="nav-link logout">Logout</a>
        <?php else: ?>
            <a href="../../login.php" class="nav-link">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h1>📸 Photo Gallery</h1>
        <p class="page-subtitle">Explore photos from matches and events</p>
    </div>

    <div class="videos-grid">
        <?php foreach ($images as $image): ?>
        <div class="card gallery-card">
            <img src="../../uploads/gallery/<?= htmlspecialchars($image['image_path']) ?>" 
                 class="card-img-top" 
                 alt="<?= htmlspecialchars($image['title']) ?>"
                 style="height: 200px; object-fit: cover;">
            <div class="card-body">
                <h3><?= htmlspecialchars($image['title']) ?></h3>
                <p><?= htmlspecialchars($image['description']) ?></p>
                <small class="text-muted">
                    By <?= htmlspecialchars($image['uploaded_by_name']) ?> • 
                    <?= date('M j, Y', strtotime($image['created_at'])) ?>
                </small>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; <?= date('Y') ?> Sports Management System</p>
    </div>
</footer>
</body>
</html>