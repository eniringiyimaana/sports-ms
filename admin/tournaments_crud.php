<?php
session_start();
if (!$_SESSION['admin'] ?? false) {
    header('Location: login.php');
    exit;
}
require '../includes/db.php';

// Handle form submissions
if ($_POST) {
    if (isset($_POST['create_tournament'])) {
        $name = $_POST['name'];
        $sport_type = $_POST['sport_type'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $max_teams = $_POST['max_teams'];
        $tournament_type = $_POST['tournament_type'];
        $description = $_POST['description'];
        
        $stmt = $pdo->prepare("INSERT INTO tournaments (name, sport_type, start_date, end_date, max_teams, tournament_type, description, status) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, 'upcoming')");
        if ($stmt->execute([$name, $sport_type, $start_date, $end_date, $max_teams, $tournament_type, $description])) {
            $_SESSION['success'] = "Tournament created successfully!";
        }
    }
    
    if (isset($_POST['update_tournament'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        // ... update logic
    }
    
    if (isset($_POST['delete_tournament'])) {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM tournaments WHERE id=?");
        if ($stmt->execute([$id])) {
            $_SESSION['success'] = "Tournament deleted successfully!";
        }
    }
    
    header("Location: tournaments_crud.php");
    exit;
}

// Get all tournaments
$tournaments = $pdo->query("
    SELECT t.*, 
           COUNT(tt.team_id) as registered_teams,
           (SELECT COUNT(*) FROM matches m WHERE m.tournament_id = t.id AND m.status = 'completed') as matches_played
    FROM tournaments t
    LEFT JOIN tournament_teams tt ON t.id = tt.tournament_id
    GROUP BY t.id
    ORDER BY t.start_date DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tournament Management - Sports MS</title>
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
        <a href="tournaments_crud.php" class="nav-link active">Tournaments</a>
        <a href="news_crud.php" class="nav-link">News</a>
        <a href="videos_crud.php" class="nav-link">Videos</a>
        <a href="logout.php" class="nav-link logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Tournament Management</h2>
        <button class="btn btn-primary" onclick="openModal('createTournamentModal')">Create Tournament</button>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Sport</th>
                    <th>Type</th>
                    <th>Teams</th>
                    <th>Start Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tournaments as $tournament): ?>
                <tr>
                    <td><?= $tournament['id'] ?></td>
                    <td><?= htmlspecialchars($tournament['name']) ?></td>
                    <td><?= ucfirst($tournament['sport_type']) ?></td>
                    <td><?= ucfirst($tournament['tournament_type']) ?></td>
                    <td><?= $tournament['registered_teams'] ?>/<?= $tournament['max_teams'] ?></td>
                    <td><?= date('M j, Y', strtotime($tournament['start_date'])) ?></td>
                    <td>
                        <span class="status-badge status-<?= $tournament['status'] ?>">
                            <?= ucfirst($tournament['status']) ?>
                        </span>
                    </td>
                    <td class="actions">
                        <a href="brackets.php?tournament_id=<?= $tournament['id'] ?>" class="btn btn-sm btn-info">Bracket</a>
                        <a href="group_stages.php?tournament_id=<?= $tournament['id'] ?>" class="btn btn-sm btn-secondary">Groups</a>
                        <button class="btn btn-sm btn-warning" onclick="editTournament(<?= htmlspecialchars(json_encode($tournament)) ?>)">Edit</button>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $tournament['id'] ?>">
                            <button type="submit" name="delete_tournament" class="btn btn-sm btn-danger" onclick="return confirm('Delete this tournament?')">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Tournament Modal -->
<div id="createTournamentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Create Tournament</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" class="admin-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Tournament Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Sport Type</label>
                        <select name="sport_type" class="form-control" required>
                            <option value="football">Football</option>
                            <option value="basketball">Basketball</option>
                            <option value="cricket">Cricket</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" name="end_date" class="form-control" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Max Teams</label>
                        <input type="number" name="max_teams" class="form-control" min="2" max="64" required>
                    </div>
                    <div class="form-group">
                        <label>Tournament Type</label>
                        <select name="tournament_type" class="form-control" required>
                            <option value="knockout">Knockout</option>
                            <option value="group_stage">Group Stage</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createTournamentModal')">Cancel</button>
                    <button type="submit" name="create_tournament" class="btn btn-primary">Create Tournament</button>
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

function editTournament(tournament) {
    // Implementation for editing tournaments
    alert('Edit tournament: ' + tournament.name);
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