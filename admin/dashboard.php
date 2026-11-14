<?php session_start(); if(!$_SESSION['admin']??false){header('Location: login.php');exit;} ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sports MS</title>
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
        <a href="sports_crud.php" class="nav-link">Sports</a>
        <a href="teams_crud.php" class="nav-link">Teams</a>
        <a href="players_crud.php" class="nav-link">Players</a>
        <a href="matches_crud.php" class="nav-link">Matches</a>
        <a href="tournaments_crud.php" class="nav-link">Tournaments</a>
        <a href="news_crud.php" class="nav-link">News</a>
        <a href="videos_crud.php" class="nav-link">Videos</a>
        <a href="users_crud.php" class="nav-link">Users</a>
        <a href="logout.php" class="nav-link logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Welcome, Administrator</h2>
        <p class="page-subtitle">Manage your sports management system content</p>
    </div>
    
    <div class="card">
        <div class="dashboard-welcome">
            <h3>Quick Actions</h3>
            <p>Use the navigation above to manage different aspects of your sports management system:</p>
            
            <div class="dashboard-grid">
                <div class="dashboard-card">
                    <h4>🏆 Sports</h4>
                    <p>Manage sports categories and types</p>
                    <a href="sports_crud.php" class="btn">Manage Sports</a>
                </div>
                
                <div class="dashboard-card">
                    <h4>👥 Teams</h4>
                    <p>Manage teams and their information</p>
                    <a href="teams_crud.php" class="btn">Manage Teams</a>
                </div>
                
                <div class="dashboard-card">
                    <h4>⛹️ Players</h4>
                    <p>Manage player profiles and details</p>
                    <a href="players_crud.php" class="btn">Manage Players</a>
                </div>
                
                <div class="dashboard-card">
                    <h4>⚽ Matches</h4>
                    <p>Schedule and manage matches</p>
                    <a href="matches_crud.php" class="btn">Manage Matches</a>
                </div>

                <div class="dashboard-card">
                    <h4>📊 Player Stats</h4>
                    <p>Manage player statistics and performance</p>
                    <a href="player_stats.php" class="btn">Manage Stats</a>
                </div>

                <div class="dashboard-card">
                    <h4>⚽ Match Events</h4>
                    <p>Record goals, cards, and match timeline</p>
                    <a href="match_events.php" class="btn">Manage Events</a>
                </div>

                <div class="dashboard-card">
                    <h4>🏅 Tournaments</h4>
                    <p>Create and manage tournaments & brackets</p>
                    <a href="tournaments_crud.php" class="btn">Manage Tournaments</a>
                </div>

                <div class="dashboard-card">
                    <h4>📰 News Articles</h4>
                    <p>Create and publish news content</p>
                    <a href="news_crud.php" class="btn">Manage News</a>
                </div>

                <div class="dashboard-card">
                    <h4>🎥 Video Gallery</h4>
                    <p>Manage video highlights and content</p>
                    <a href="videos_crud.php" class="btn">Manage Videos</a>
                </div>

                <div class="dashboard-card">
                    <h4>👤 User Management</h4>
                    <p>Manage system users and permissions</p>
                    <a href="users_crud.php" class="btn">Manage Users</a>
                </div>

                <div class="dashboard-card">
                    <h4>📊 Categories</h4>
                    <p>Manage content categories</p>
                    <a href="categories_crud.php" class="btn">Manage Categories</a>
                </div>

                <div class="dashboard-card">
                    <h4>📊 Polls</h4>
                    <p>Create and manage user polls</p>
                    <a href="polls_crud.php" class="btn">Manage Polls</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats Section -->
    <div class="dashboard-grid">
        <?php
        require '../includes/db.php';
        
        // Get quick stats
        $sports_count = $pdo->query("SELECT COUNT(*) FROM sports")->fetchColumn();
        $teams_count = $pdo->query("SELECT COUNT(*) FROM teams")->fetchColumn();
        $players_count = $pdo->query("SELECT COUNT(*) FROM players")->fetchColumn();
        $matches_count = $pdo->query("SELECT COUNT(*) FROM matches")->fetchColumn();
        $tournaments_count = $pdo->query("SELECT COUNT(*) FROM tournaments")->fetchColumn();
        $news_count = $pdo->query("SELECT COUNT(*) FROM news_articles")->fetchColumn();
        $videos_count = $pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn();
        $users_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        ?>
        
        <div class="stat-card">
            <div class="stat-number"><?= $sports_count ?></div>
            <div class="stat-label">Sports</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?= $teams_count ?></div>
            <div class="stat-label">Teams</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?= $players_count ?></div>
            <div class="stat-label">Players</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?= $matches_count ?></div>
            <div class="stat-label">Matches</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?= $tournaments_count ?></div>
            <div class="stat-label">Tournaments</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?= $news_count ?></div>
            <div class="stat-label">News Articles</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?= $videos_count ?></div>
            <div class="stat-label">Videos</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-number"><?= $users_count ?></div>
            <div class="stat-label">Users</div>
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