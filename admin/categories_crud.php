<?php session_start(); if(!$_SESSION['admin']??false){header('Location: login.php');exit;}
require '../includes/db.php';

// Handle category operations
if(isset($_POST['add_category'])){
    $slug = createSlug($_POST['name']);
    $pdo->prepare("INSERT INTO news_categories (name, slug, description) VALUES (?,?,?)")
         ->execute([$_POST['name'], $slug, $_POST['description']]);
    header("Location: categories_crud.php?success=1");exit;
}

if(isset($_POST['update_category'])){
    $slug = createSlug($_POST['name']);
    $pdo->prepare("UPDATE news_categories SET name=?, slug=?, description=? WHERE id=?")
         ->execute([$_POST['name'], $slug, $_POST['description'], $_POST['category_id']]);
    header("Location: categories_crud.php?success=1");exit;
}

if(isset($_GET['delete_category'])){
    $pdo->prepare("DELETE FROM news_categories WHERE id=?")->execute([$_GET['delete_category']]);
    header("Location: categories_crud.php?success=1");exit;
}

function createSlug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return $text ?: 'category';
}

$categories = $pdo->query("SELECT nc.*, COUNT(na.id) as article_count FROM news_categories nc LEFT JOIN news_articles na ON nc.id = na.category_id GROUP BY nc.id ORDER BY nc.name")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Categories - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>News Categories Management</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="dashboard.php" class="nav-link">← Back to Dashboard</a>
        <a href="news_crud.php" class="nav-link">Manage Articles</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>News Categories</h2>
        <p class="page-subtitle">Organize your news content into categories</p>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            Category updated successfully!
        </div>
    <?php endif; ?>

    <div class="admin-layout">
        <!-- Add Category Form -->
        <div class="admin-form-section">
            <div class="card">
                <div class="card-header">
                    <h3>Add New Category</h3>
                </div>
                <div class="card-body">
                    <form method="post" class="admin-form">
                        <div class="form-group">
                            <label for="name">Category Name *</label>
                            <input type="text" id="name" name="name" placeholder="Enter category name" required>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" placeholder="Category description" rows="3"></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="add_category" class="btn btn-primary">
                                <span class="btn-icon">➕</span>
                                Add Category
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Categories List -->
        <div class="admin-list-section">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-row">
                        <h3>Categories (<?=count($categories)?>)</h3>
                    </div>
                </div>
                <div class="card-body">
                    <?php if(empty($categories)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">📂</div>
                            <h4>No Categories Found</h4>
                            <p>Create categories to organize your news articles.</p>
                        </div>
                    <?php else: ?>
                        <div class="categories-list">
                            <?php foreach($categories as $category): ?>
                            <div class="category-item">
                                <div class="category-info">
                                    <h4 class="category-name"><?=htmlspecialchars($category['name'])?></h4>
                                    <div class="category-meta">
                                        <span class="category-slug"><?=$category['slug']?></span>
                                        <span class="category-count"><?=$category['article_count']?> articles</span>
                                    </div>
                                    <?php if($category['description']): ?>
                                        <p class="category-description"><?=htmlspecialchars($category['description'])?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="category-actions">
                                    <a href="?delete_category=<?=$category['id']?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Are you sure you want to delete this category?')">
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