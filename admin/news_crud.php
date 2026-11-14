<?php session_start(); if(!$_SESSION['admin']??false){header('Location: login.php');exit;}
require '../includes/db.php';

// Handle article operations
if(isset($_POST['add_article'])){
    $slug = createSlug($_POST['title']);
    $published_at = $_POST['is_published'] ? date('Y-m-d H:i:s') : null;
    
    $pdo->prepare("INSERT INTO news_articles (title, slug, content, excerpt, featured_image, category_id, is_published, is_featured, published_at) VALUES (?,?,?,?,?,?,?,?,?)")
         ->execute([$_POST['title'], $slug, $_POST['content'], $_POST['excerpt'], $_POST['featured_image'], $_POST['category_id'], $_POST['is_published'], $_POST['is_featured'], $published_at]);
    header("Location: news_crud.php?success=1");exit;
}

if(isset($_POST['update_article'])){
    $slug = createSlug($_POST['title']);
    $published_at = $_POST['is_published'] ? ($_POST['published_at'] ?: date('Y-m-d H:i:s')) : null;
    
    $pdo->prepare("UPDATE news_articles SET title=?, slug=?, content=?, excerpt=?, featured_image=?, category_id=?, is_published=?, is_featured=?, published_at=? WHERE id=?")
         ->execute([$_POST['title'], $slug, $_POST['content'], $_POST['excerpt'], $_POST['featured_image'], $_POST['category_id'], $_POST['is_published'], $_POST['is_featured'], $published_at, $_POST['article_id']]);
    header("Location: news_crud.php?success=1");exit;
}

if(isset($_GET['delete_article'])){
    $pdo->prepare("DELETE FROM news_articles WHERE id=?")->execute([$_GET['delete_article']]);
    header("Location: news_crud.php?success=1");exit;
}

if(isset($_GET['toggle_feature'])){
    $pdo->prepare("UPDATE news_articles SET is_featured = NOT is_featured WHERE id=?")->execute([$_GET['toggle_feature']]);
    header("Location: news_crud.php?success=1");exit;
}

// Helper function to create slugs
function createSlug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return $text ?: 'news-article';
}

// Get data
$articles = $pdo->query("
    SELECT na.*, nc.name as category_name 
    FROM news_articles na 
    LEFT JOIN news_categories nc ON na.category_id = nc.id 
    ORDER BY na.created_at DESC
")->fetchAll();

$categories = $pdo->query("SELECT * FROM news_categories ORDER BY name")->fetchAll();

$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_articles,
        SUM(is_published) as published_articles,
        SUM(is_featured) as featured_articles
    FROM news_articles
")->fetch();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Management - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>News Management</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="dashboard.php" class="nav-link">← Back to Dashboard</a>
        <a href="categories_crud.php" class="nav-link">Manage Categories</a>
        <a href="../news/" class="nav-link">View News</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>News Articles</h2>
        <p class="page-subtitle">Create and manage news content for your sports website</p>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            Article updated successfully!
        </div>
    <?php endif; ?>

    <!-- News Stats -->
    <div class="card">
        <div class="card-header">
            <h3>Overview</h3>
        </div>
        <div class="card-body">
            <div class="stats-overview">
                <div class="stat-item">
                    <div class="stat-number"><?=$stats['total_articles']?></div>
                    <div class="stat-label">Total Articles</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=$stats['published_articles']?></div>
                    <div class="stat-label">Published</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?=$stats['featured_articles']?></div>
                    <div class="stat-label">Featured</div>
                </div>
            </div>
        </div>
    </div>

    <div class="admin-layout">
        <!-- Add Article Form -->
        <div class="admin-form-section">
            <div class="card">
                <div class="card-header">
                    <h3>Create New Article</h3>
                </div>
                <div class="card-body">
                    <form method="post" class="admin-form">
                        <div class="form-group">
                            <label for="title">Article Title *</label>
                            <input type="text" id="title" name="title" placeholder="Enter article title" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="category_id">Category</label>
                                <select id="category_id" name="category_id">
                                    <option value="">Select Category</option>
                                    <?php foreach($categories as $category): ?>
                                        <option value="<?=$category['id']?>"><?=htmlspecialchars($category['name'])?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="featured_image">Featured Image URL</label>
                                <input type="url" id="featured_image" name="featured_image" placeholder="https://example.com/image.jpg">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="excerpt">Excerpt</label>
                            <textarea id="excerpt" name="excerpt" placeholder="Brief summary of the article" rows="3"></textarea>
                            <small class="form-hint">This will be shown in article previews</small>
                        </div>

                        <div class="form-group">
                            <label for="content">Content *</label>
                            <textarea id="content" name="content" placeholder="Article content" rows="10" required></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="is_published" value="1">
                                    <span class="checkmark"></span>
                                    Publish Immediately
                                </label>
                                <small class="form-hint">Make article visible to public</small>
                            </div>
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="is_featured" value="1">
                                    <span class="checkmark"></span>
                                    Feature Article
                                </label>
                                <small class="form-hint">Show on homepage featured section</small>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="add_article" class="btn btn-primary">
                                <span class="btn-icon">📝</span>
                                Create Article
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Articles List -->
        <div class="admin-list-section">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-row">
                        <h3>Articles (<?=count($articles)?>)</h3>
                    </div>
                </div>
                <div class="card-body">
                    <?php if(empty($articles)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">📰</div>
                            <h4>No Articles Found</h4>
                            <p>Get started by creating your first news article.</p>
                        </div>
                    <?php else: ?>
                        <div class="articles-list">
                            <?php foreach($articles as $article): ?>
                            <div class="article-item <?=$article['is_published'] ? 'published' : 'draft'?>">
                                <div class="article-header">
                                    <h4 class="article-title"><?=htmlspecialchars($article['title'])?></h4>
                                    <div class="article-meta">
                                        <span class="article-category"><?=htmlspecialchars($article['category_name'])?></span>
                                        <span class="article-date"><?=date('M j, Y', strtotime($article['created_at']))?></span>
                                        <?php if($article['is_featured']): ?>
                                            <span class="featured-badge">Featured</span>
                                        <?php endif; ?>
                                        <span class="status-badge status-<?=$article['is_published'] ? 'published' : 'draft'?>">
                                            <?=$article['is_published'] ? 'Published' : 'Draft'?>
                                        </span>
                                    </div>
                                </div>
                                <?php if($article['excerpt']): ?>
                                    <div class="article-excerpt"><?=htmlspecialchars($article['excerpt'])?></div>
                                <?php endif; ?>
                                <div class="article-actions">
                                    <a href="../news/article.php?slug=<?=$article['slug']?>" class="btn btn-success btn-sm" target="_blank">
                                        <span class="btn-icon">👁️</span>
                                        View
                                    </a>
                                    <a href="?toggle_feature=<?=$article['id']?>" class="btn btn-warning btn-sm">
                                        <span class="btn-icon">⭐</span>
                                        <?=$article['is_featured'] ? 'Unfeature' : 'Feature'?>
                                    </a>
                                    <a href="?delete_article=<?=$article['id']?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Are you sure you want to delete this article?')">
                                        <span class="btn-icon">🗑️</span>
                                        Delete
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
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