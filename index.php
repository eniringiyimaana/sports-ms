<?php
require 'includes/db.php';
$standings=$pdo->query("
  SELECT t.id, t.name, t.logo, t.captain,
         SUM(CASE WHEN m.status='finished' AND 
              ((m.team1_id=t.id AND m.score1>m.score2) OR (m.team2_id=t.id AND m.score2>m.score1)) THEN 3
              WHEN m.status='finished' AND m.score1=m.score2 THEN 1 ELSE 0 END) AS pts,
         COUNT(CASE WHEN m.status='finished' THEN 1 END) AS played,
         SUM(CASE WHEN m.status='finished' AND 
              ((m.team1_id=t.id AND m.score1>m.score2) OR (m.team2_id=t.id AND m.score2>m.score1)) THEN 1 ELSE 0 END) AS won,
         SUM(CASE WHEN m.status='finished' AND m.score1=m.score2 THEN 1 ELSE 0 END) AS drawn,
         SUM(CASE WHEN m.status='finished' AND 
              ((m.team1_id=t.id AND m.score1<m.score2) OR (m.team2_id=t.id AND m.score2<m.score1)) THEN 1 ELSE 0 END) AS lost,
         SUM(CASE WHEN m.team1_id=t.id AND m.status='finished' THEN m.score1 WHEN m.team2_id=t.id AND m.status='finished' THEN m.score2 ELSE 0 END) AS gf,
         SUM(CASE WHEN m.team1_id=t.id AND m.status='finished' THEN m.score2 WHEN m.team2_id=t.id AND m.status='finished' THEN m.score1 ELSE 0 END) AS ga,
         (SUM(CASE WHEN m.team1_id=t.id AND m.status='finished' THEN m.score1 WHEN m.team2_id=t.id AND m.status='finished' THEN m.score2 ELSE 0 END) - 
          SUM(CASE WHEN m.team1_id=t.id AND m.status='finished' THEN m.score2 WHEN m.team2_id=t.id AND m.status='finished' THEN m.score1 ELSE 0 END)) AS gd
  FROM teams t
  LEFT JOIN matches m ON ((m.team1_id=t.id OR m.team2_id=t.id)) AND m.status='finished'
  GROUP BY t.id
  ORDER BY pts DESC, gd DESC
")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>League Table - Sports MS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
  <div class="container">
    <h1>Sports Management System</h1>
  </div>
</header>
<nav>
    <div class="container">
        <a href="index.php" class="nav-link active">League Table</a>
        <a href="fixtures.php" class="nav-link">Fixtures</a>
        <a href="players/" class="nav-link">Players</a>
        <a href="news/" class="nav-link">News</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <!-- Logged-in User Menu -->
            <div class="nav-dropdown">
                <a href="user/dashboard.php" class="nav-link">My Dashboard ▼</a>
                <div class="dropdown-content">
                    <a href="user/predictions.php" class="nav-link">My Predictions</a>
                    <a href="user/profile.php" class="nav-link">My Profile</a>
                    <a href="user/fantasy/dashboard.php" class="nav-link">Fantasy</a>
                    <a href="user/media/gallery.php" class="nav-link">Media</a>
                    <a href="user/polls/index.php" class="nav-link">Polls</a>
                    <a href="user/tournaments/index.php" class="nav-link">Tournaments</a>
                </div>
            </div>
            <a href="user/logout.php" class="nav-link logout">Logout</a>
        <?php else: ?>
            <!-- Guest Menu -->
            <a href="login.php" class="nav-link">Login</a>
            <a href="register.php" class="nav-link">Register</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
  <div class="page-header">
    <h2>League Table</h2>
  </div>
  
  <div class="card">
    <div class="table-responsive">
      <table class="league-table">
        <thead>
          <tr>
            <th>Pos</th>
            <th>Team</th>
            <th>P</th>
            <th>W</th>
            <th>D</th>
            <th>L</th>
            <th>GF</th>
            <th>GA</th>
            <th>GD</th>
            <th>Pts</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($standings as $idx=>$s): ?>
          <tr>
            <td class="position"><?=$idx+1?></td>
            <td class="team-cell">
              <img src="<?=$s['logo']??'#'?>" class="logo" onerror="this.style.display='none'">
              <span class="team-name"><?=htmlspecialchars($s['name'])?></span>
            </td>
            <td><?=$s['played']?></td>
            <td><?=$s['won']?></td>
            <td><?=$s['drawn']?></td>
            <td><?=$s['lost']?></td>
            <td><?=$s['gf']?></td>
            <td><?=$s['ga']?></td>
            <td class="goal-diff"><?=$s['gd']?></td>
            <td class="points"><strong><?=$s['pts']?></strong></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<footer>
  <div class="container">
    <p>&copy; <?=date('Y')?> Sports Management System - <a href="admin/login.php">Admin</a></p>
  </div>
</footer>
</body>
</html>