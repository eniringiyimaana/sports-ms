<?php
session_start();
if (!$_SESSION['admin'] ?? false) {
    header('Location: login.php');
    exit;
}
require '../includes/db.php';

// Handle poll operations
if ($_POST) {
    if (isset($_POST['create_poll'])) {
        $question = $_POST['question'];
        $description = $_POST['description'];
        $options = $_POST['options'];
        $status = $_POST['status'];
        $ends_at = $_POST['ends_at'] ?: null;
        
        $stmt = $pdo->prepare("INSERT INTO polls (question, description, status, ends_at, created_by, created_at) 
                              VALUES (?, ?, ?, ?, ?, NOW())");
        if ($stmt->execute([$question, $description, $status, $ends_at, $_SESSION['user_id']])) {
            $poll_id = $pdo->lastInsertId();
            
            // Insert poll options
            foreach ($options as $option_text) {
                if (!empty(trim($option_text))) {
                    $stmt = $pdo->prepare("INSERT INTO poll_options (poll_id, option_text, created_at) VALUES (?, ?, NOW())");
                    $stmt->execute([$poll_id, trim($option_text)]);
                }
            }
            
            $_SESSION['success'] = "Poll created successfully!";
        }
    }
    
    if (isset($_POST['update_poll'])) {
        $id = $_POST['id'];
        $question = $_POST['question'];
        $description = $_POST['description'];
        $status = $_POST['status'];
        $ends_at = $_POST['ends_at'] ?: null;
        
        $stmt = $pdo->prepare("UPDATE polls SET question = ?, description = ?, status = ?, ends_at = ? WHERE id = ?");
        if ($stmt->execute([$question, $description, $status, $ends_at, $id])) {
            $_SESSION['success'] = "Poll updated successfully!";
        }
    }
    
    if (isset($_POST['delete_poll'])) {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM polls WHERE id = ?");
        if ($stmt->execute([$id])) {
            $_SESSION['success'] = "Poll deleted successfully!";
        }
    }
    
    header("Location: polls_crud.php");
    exit;
}

// Get all polls with vote counts
$polls = $pdo->query("
    SELECT p.*, 
           u.username as created_by_name,
           COUNT(DISTINCT pv.id) as total_votes,
           (SELECT COUNT(*) FROM poll_options po WHERE po.poll_id = p.id) as option_count
    FROM polls p
    LEFT JOIN users u ON p.created_by = u.id
    LEFT JOIN poll_votes pv ON p.id = pv.poll_id
    GROUP BY p.id
    ORDER BY p.created_at DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Polls Management - Sports MS</title>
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
        <a href="videos_crud.php" class="nav-link">Videos</a>
        <a href="users_crud.php" class="nav-link">Users</a>
        <a href="polls_crud.php" class="nav-link active">Polls</a>
        <a href="logout.php" class="nav-link logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Polls Management</h2>
        <button class="btn btn-primary" onclick="openModal('createPollModal')">Create Poll</button>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <div class="polls-grid">
        <?php foreach ($polls as $poll): ?>
        <div class="poll-card">
            <div class="card-header">
                <h3><?= htmlspecialchars($poll['question']) ?></h3>
                <span class="poll-status status-<?= $poll['status'] ?>">
                    <?= ucfirst($poll['status']) ?>
                </span>
            </div>
            <div class="card-body">
                <p class="poll-description"><?= htmlspecialchars($poll['description']) ?></p>
                
                <div class="poll-meta">
                    <div class="meta-item">
                        <strong>Options:</strong> <?= $poll['option_count'] ?>
                    </div>
                    <div class="meta-item">
                        <strong>Votes:</strong> <?= $poll['total_votes'] ?>
                    </div>
                    <div class="meta-item">
                        <strong>Created by:</strong> <?= htmlspecialchars($poll['created_by_name']) ?>
                    </div>
                    <?php if ($poll['ends_at']): ?>
                    <div class="meta-item">
                        <strong>Ends:</strong> <?= date('M j, Y', strtotime($poll['ends_at'])) ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php
                // Get poll results
                $results = $pdo->prepare("
                    SELECT po.option_text, COUNT(pv.id) as vote_count
                    FROM poll_options po
                    LEFT JOIN poll_votes pv ON po.id = pv.option_id
                    WHERE po.poll_id = ?
                    GROUP BY po.id
                    ORDER BY vote_count DESC
                ")->execute([$poll['id']])->fetchAll();
                
                $total_votes = $poll['total_votes'];
                ?>
                
                <?php if ($total_votes > 0): ?>
                <div class="poll-results">
                    <h4>Results:</h4>
                    <?php foreach ($results as $result): ?>
                    <div class="result-item">
                        <div class="result-option"><?= htmlspecialchars($result['option_text']) ?></div>
                        <div class="result-bar">
                            <div class="result-fill" style="width: <?= ($result['vote_count'] / $total_votes) * 100 ?>%"></div>
                        </div>
                        <div class="result-count">
                            <?= $result['vote_count'] ?> (<?= round(($result['vote_count'] / $total_votes) * 100, 1) ?>%)
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-footer">
                <div class="poll-actions">
                    <button class="btn btn-sm btn-info" onclick="viewPoll(<?= $poll['id'] ?>)">View</button>
                    <button class="btn btn-sm btn-warning" onclick="editPoll(<?= htmlspecialchars(json_encode($poll)) ?>)">Edit</button>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="id" value="<?= $poll['id'] ?>">
                        <button type="submit" name="delete_poll" class="btn btn-sm btn-danger" 
                                onclick="return confirm('Delete this poll?')">Delete</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Create Poll Modal -->
<div id="createPollModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Create New Poll</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" class="admin-form">
                <div class="form-group">
                    <label>Poll Question *</label>
                    <input type="text" name="question" class="form-control" required placeholder="e.g., Who will win the championship?">
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Optional description for the poll"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Poll Options *</label>
                    <div id="poll-options">
                        <div class="option-group">
                            <input type="text" name="options[]" class="form-control" placeholder="Option 1" required>
                            <button type="button" class="btn btn-sm btn-danger remove-option" style="display:none;">×</button>
                        </div>
                        <div class="option-group">
                            <input type="text" name="options[]" class="form-control" placeholder="Option 2" required>
                            <button type="button" class="btn btn-sm btn-danger remove-option" style="display:none;">×</button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addOption()">+ Add Option</button>
                    <small class="form-hint">Minimum 2 options required</small>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Status *</label>
                        <select name="status" class="form-control" required>
                            <option value="active">Active</option>
                            <option value="draft">Draft</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>End Date (Optional)</label>
                        <input type="date" name="ends_at" class="form-control">
                        <small class="form-hint">Leave empty for no end date</small>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createPollModal')">Cancel</button>
                    <button type="submit" name="create_poll" class="btn btn-primary">Create Poll</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Poll Modal -->
<div id="editPollModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Poll</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" class="admin-form">
                <input type="hidden" name="id" id="edit_poll_id">
                
                <div class="form-group">
                    <label>Poll Question *</label>
                    <input type="text" name="question" id="edit_question" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Status *</label>
                        <select name="status" id="edit_status" class="form-control" required>
                            <option value="active">Active</option>
                            <option value="draft">Draft</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" name="ends_at" id="edit_ends_at" class="form-control">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editPollModal')">Cancel</button>
                    <button type="submit" name="update_poll" class="btn btn-primary">Update Poll</button>
                </div>
            </form>
        </div>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; <?= date('Y') ?> Sports Management System</p>
    </div>
</footer>

<script>
let optionCount = 2;

function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function addOption() {
    optionCount++;
    const optionsContainer = document.getElementById('poll-options');
    const optionGroup = document.createElement('div');
    optionGroup.className = 'option-group';
    optionGroup.innerHTML = `
        <input type="text" name="options[]" class="form-control" placeholder="Option ${optionCount}" required>
        <button type="button" class="btn btn-sm btn-danger remove-option" onclick="this.parentElement.remove()">×</button>
    `;
    optionsContainer.appendChild(optionGroup);
    
    // Show remove buttons for all options
    document.querySelectorAll('.remove-option').forEach(btn => {
        btn.style.display = 'inline-block';
    });
}

function editPoll(poll) {
    document.getElementById('edit_poll_id').value = poll.id;
    document.getElementById('edit_question').value = poll.question;
    document.getElementById('edit_description').value = poll.description;
    document.getElementById('edit_status').value = poll.status;
    document.getElementById('edit_ends_at').value = poll.ends_at ? poll.ends_at.split(' ')[0] : '';
    
    openModal('editPollModal');
}

function viewPoll(pollId) {
    alert('View detailed results for poll ID: ' + pollId);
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

// Show remove buttons if there are more than 2 options
document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelectorAll('.option-group').length > 2) {
        document.querySelectorAll('.remove-option').forEach(btn => {
            btn.style.display = 'inline-block';
        });
    }
});
</script>
</body>
</html>