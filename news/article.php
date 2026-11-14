<?php
require '../includes/db.php';

$slug = $_GET['slug'] ?? '';

if (!$slug) {
    header('Location: index.php');
    exit;
}

// Get the article
$article = $pdo->prepare("
    SELECT na.*, nc.name as category_name, nc.slug as category_slug
    FROM news_articles na 
    LEFT JOIN news_categories nc ON na.category_id = nc.id 
    WHERE na.slug = ? AND na.is_published = 1
")->execute([$slug])->fetch();

if (!$article) {
    header('Location: index.php');
    exit;
}

// Get related articles
$related_articles = $pdo->query("
    SELECT na.*, nc.name as category_name
    FROM news_articles na 
    LEFT JOIN news_categories nc ON na.category_id = nc.id 
    WHERE na.category_id = {$article['category_id']} 
    AND na.id != {$article['id']}
    AND na.is_published = 1
    ORDER BY na.published_at DESC 
    LIMIT 3
")->fetchAll();

// Update view count (you can add this column later)
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?=htmlspecialchars($article['title'])?> - Sports MS</title>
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
        <a href="../players/" class="nav-link">Players</a>
        <a href="index.php" class="nav-link active">News</a>
    </div>
</nav>

<div class="container">
    <article class="news-article-single">
        <header class="article-header">
            <div class="article-meta">
                <span class="article-category"><?=htmlspecialchars($article['category_name'])?></span>
                <span class="article-date"><?=date('F j, Y', strtotime($article['published_at']))?></span>
            </div>
            <h1 class="article-title"><?=htmlspecialchars($article['title'])?></h1>
            <?php if($article['excerpt']): ?>
                <p class="article-excerpt"><?=htmlspecialchars($article['excerpt'])?></p>
            <?php endif; ?>
        </header>

        <?php if($article['featured_image']): ?>
            <div class="article-featured-image">
                <img src="<?=htmlspecialchars($article['featured_image'])?>" alt="<?=htmlspecialchars($article['title'])?>">
            </div>
        <?php endif; ?>

        <div class="article-content">
            <?=nl2br(htmlspecialchars($article['content']))?>
        </div>

        <footer class="article-footer">
            <a href="index.php" class="btn btn-primary">← Back to News</a>
        </footer>
    </article>

    <!-- Related Articles -->
    <?php if(!empty($related_articles)): ?>
    <div class="card">
        <div class="card-header">
            <h3>Related Articles</h3>
        </div>
        <div class="card-body">
            <div class="related-articles">
                <?php foreach($related_articles as $related): ?>
                <article class="related-article">
                    <h4 class="related-title">
                        <a href="article.php?slug=<?=$related['slug']?>"><?=htmlspecialchars($related['title'])?></a>
                    </h4>
                    <div class="related-meta">
                        <span class="related-category"><?=htmlspecialchars($related['category_name'])?></span>
                        <span class="related-date"><?=date('M j, Y', strtotime($related['published_at']))?></span>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<footer>
    <div class="container">
        <p>&copy; <?=date('Y')?> Sports Management System</p>
    </div>
</footer>
</body>
</html>