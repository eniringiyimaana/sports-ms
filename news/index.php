<?php
require '../includes/db.php';

// Get featured articles
$featured_articles = $pdo->query("
    SELECT na.*, nc.name as category_name, nc.slug as category_slug
    FROM news_articles na 
    LEFT JOIN news_categories nc ON na.category_id = nc.id 
    WHERE na.is_published = 1 AND na.is_featured = 1
    ORDER BY na.published_at DESC 
    LIMIT 3
")->fetchAll();

// Get recent articles
$recent_articles = $pdo->query("
    SELECT na.*, nc.name as category_name, nc.slug as category_slug
    FROM news_articles na 
    LEFT JOIN news_categories nc ON na.category_id = nc.id 
    WHERE na.is_published = 1
    ORDER BY na.published_at DESC 
    LIMIT 12
")->fetchAll();

// Get categories with article counts
$categories = $pdo->query("
    SELECT nc.*, COUNT(na.id) as article_count
    FROM news_categories nc
    LEFT JOIN news_articles na ON nc.id = na.category_id AND na.is_published = 1
    GROUP BY nc.id
    ORDER BY nc.name
")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News - Sports MS</title>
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
    <div class="page-header">
        <h2>Latest News</h2>
        <p class="page-subtitle">Stay updated with the latest sports news and match coverage</p>
    </div>

    <!-- Featured Articles -->
    <?php if(!empty($featured_articles)): ?>
    <div class="card">
        <div class="card-header">
            <h3>Featured Stories</h3>
        </div>
        <div class="card-body">
            <div class="featured-articles">
                <?php foreach($featured_articles as $article): ?>
                <article class="featured-article">
                    <?php if($article['featured_image']): ?>
                        <div class="article-image">
                            <img src="<?=htmlspecialchars($article['featured_image'])?>" alt="<?=htmlspecialchars($article['title'])?>">
                        </div>
                    <?php endif; ?>
                    <div class="article-content">
                        <div class="article-meta">
                            <span class="article-category"><?=htmlspecialchars($article['category_name'])?></span>
                            <span class="article-date"><?=date('F j, Y', strtotime($article['published_at']))?></span>
                        </div>
                        <h3 class="article-title">
                            <a href="article.php?slug=<?=$article['slug']?>"><?=htmlspecialchars($article['title'])?></a>
                        </h3>
                        <?php if($article['excerpt']): ?>
                            <p class="article-excerpt"><?=htmlspecialchars($article['excerpt'])?></p>
                        <?php endif; ?>
                        <a href="article.php?slug=<?=$article['slug']?>" class="read-more">Read More →</a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="news-layout">
        <!-- Recent Articles -->
        <div class="news-main">
            <div class="card">
                <div class="card-header">
                    <h3>Recent News</h3>
                </div>
                <div class="card-body">
                    <?php if(empty($recent_articles)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">📰</div>
                            <h4>No News Articles</h4>
                            <p>Check back later for the latest sports news and updates.</p>
                        </div>
                    <?php else: ?>
                        <div class="articles-grid">
                            <?php foreach($recent_articles as $article): ?>
                            <article class="news-article">
                                <?php if($article['featured_image']): ?>
                                    <div class="article-thumbnail">
                                        <img src="<?=htmlspecialchars($article['featured_image'])?>" alt="<?=htmlspecialchars($article['title'])?>">
                                    </div>
                                <?php endif; ?>
                                <div class="article-info">
                                    <div class="article-meta">
                                        <span class="article-category"><?=htmlspecialchars($article['category_name'])?></span>
                                        <span class="article-date"><?=date('M j, Y', strtotime($article['published_at']))?></span>
                                    </div>
                                    <h4 class="article-title">
                                        <a href="article.php?slug=<?=$article['slug']?>"><?=htmlspecialchars($article['title'])?></a>
                                    </h4>
                                    <?php if($article['excerpt']): ?>
                                        <p class="article-excerpt"><?=htmlspecialchars($article['excerpt'])?></p>
                                    <?php endif; ?>
                                </div>
                            </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="news-sidebar">
            <!-- Categories -->
            <div class="card">
                <div class="card-header">
                    <h3>Categories</h3>
                </div>
                <div class="card-body">
                    <div class="categories-list">
                        <?php foreach($categories as $category): ?>
                        <div class="category-item">
                            <span class="category-name"><?=htmlspecialchars($category['name'])?></span>
                            <span class="category-count"><?=$category['article_count']?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="card">
                <div class="card-header">
                    <h3>Quick Links</h3>
                </div>
                <div class="card-body">
                    <div class="quick-links">
                        <a href="../index.php" class="quick-link">🏆 League Table</a>
                        <a href="../fixtures.php" class="quick-link">📅 Upcoming Fixtures</a>
                        <a href="../players/" class="quick-link">👥 Players Directory</a>
                        <a href="../admin/login.php" class="quick-link">🔐 Admin Login</a>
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