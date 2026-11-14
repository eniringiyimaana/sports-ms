<?php
session_start();
require '../includes/db.php';
require '../includes/auth.php';

if (!isset($_SESSION['user_id']) || !isAdmin($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$tournament_id = $_GET['tournament_id'] ?? null;
if (!$tournament_id) {
    header('Location: tournaments_crud.php');
    exit;
}

// Handle group creation
if (isset($_POST['create_group'])) {
    $group_name = $_POST['group_name'];
    $stmt = $pdo->prepare("INSERT INTO tournament_groups (tournament_id, group_name) VALUES (?, ?)");
    $stmt->execute([$tournament_id, $group_name]);
}

// Handle team assignment to group
if (isset($_POST['assign_team'])) {
    $group_id = $_POST['group_id'];
    $team_id = $_POST['team_id'];
    $stmt = $pdo->prepare("INSERT INTO group_teams (group_id, team_id) VALUES (?, ?)");
    $stmt->execute([$group_id, $team_id]);
}

$tournament = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?")->execute([$tournament_id])->fetch();
$groups = $pdo->prepare("SELECT * FROM tournament_groups WHERE tournament_id = ?")->execute([$tournament_id])->fetchAll();
$available_teams = $pdo->prepare("
    SELECT t.* FROM teams t
    JOIN tournament_teams tt ON t.id = tt.team_id
    WHERE tt.tournament_id = ? AND t.id NOT IN (
        SELECT team_id FROM group_teams gt 
        JOIN tournament_groups tg ON gt.group_id = tg.id 
        WHERE tg.tournament_id = ?
    )
")->execute([$tournament_id, $tournament_id])->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Group Stages - Sports MS</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Group Stages: <?= htmlspecialchars($tournament['name']) ?></h1>
                    <div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createGroupModal">Create Group</button>
                        <a href="brackets.php?tournament_id=<?= $tournament_id ?>" class="btn btn-info">View Bracket</a>
                    </div>
                </div>

                <div class="row">
                    <?php foreach ($groups as $group): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Group <?= $group['group_name'] ?></h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $group_teams = $pdo->prepare("
                                    SELECT t.* FROM teams t
                                    JOIN group_teams gt ON t.id = gt.team_id
                                    WHERE gt.group_id = ?
                                ")->execute([$group['id']])->fetchAll();
                                ?>
                                
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Team</th>
                                            <th>P</th>
                                            <th>W</th>
                                            <th>D</th>
                                            <th>L</th>
                                            <th>Pts</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($group_teams as $team): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($team['name']) ?></td>
                                            <td>0</td>
                                            <td>0</td>
                                            <td>0</td>
                                            <td>0</td>
                                            <td>0</td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                
                                <button class="btn btn-sm btn-outline-primary" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#assignTeamModal"
                                        data-group-id="<?= $group['id'] ?>">
                                    Add Team
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Create Group Modal -->
    <div class="modal fade" id="createGroupModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Create Group</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Group Name</label>
                            <input type="text" name="group_name" class="form-control" required placeholder="e.g., A, B, C">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_group" class="btn btn-primary">Create</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Assign Team Modal -->
    <div class="modal fade" id="assignTeamModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="group_id" id="assign_group_id">
                    <div class="modal-header">
                        <h5 class="modal-title">Assign Team to Group</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Team</label>
                            <select name="team_id" class="form-control" required>
                                <?php foreach ($available_teams as $team): ?>
                                <option value="<?= $team['id'] ?>"><?= htmlspecialchars($team['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="assign_team" class="btn btn-primary">Assign</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
    document.getElementById('assignTeamModal').addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var groupId = button.getAttribute('data-group-id');
        document.getElementById('assign_group_id').value = groupId;
    });
    </script>
</body>
</html>