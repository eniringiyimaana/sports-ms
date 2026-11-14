<?php
session_start();
require '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get league if specified
$league_id = $_GET['league'] ?? null;
if ($league_id) {
    $league = $pdo->prepare("SELECT * FROM fantasy_leagues WHERE id = ? AND is_public = TRUE")->execute([$league_id])->fetch();
    if (!$league) {
        $error = 'Invalid league specified.';
    }
}

// Handle team creation
if (isset($_POST['create_team'])) {
    $team_name = trim($_POST['team_name']);
    $league_code = trim($_POST['league_code']);
    $formation = $_POST['formation'] ?? '4-4-2';
    
    if (empty($team_name) || empty($league_code)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Get league by code
        $league = $pdo->prepare("SELECT * FROM fantasy_leagues WHERE code = ?")->execute([$league_code])->fetch();
        
        if (!$league) {
            $error = 'Invalid league code.';
        } else {
            // Check if league is full
            $member_count = $pdo->prepare("SELECT COUNT(*) FROM fantasy_teams WHERE league_id = ?")->execute([$league['id']])->fetchColumn();
            if ($member_count >= $league['max_players']) {
                $error = 'This league is already full.';
            } else {
                // Check if user already has a team in this league
                $existing_team = $pdo->prepare("SELECT id FROM fantasy_teams WHERE user_id = ? AND league_id = ?")->execute([$user_id, $league['id']])->fetch();
                if ($existing_team) {
                    $error = 'You already have a team in this league.';
                } else {
                    // Create the fantasy team
                    $pdo->prepare("INSERT INTO fantasy_teams (user_id, league_id, team_name, formation, budget) VALUES (?, ?, ?, ?, 100.00)")
                         ->execute([$user_id, $league['id'], $team_name, $formation]);
                    
                    $team_id = $pdo->lastInsertId();
                    $success = "Team '$team_name' created successfully in {$league['name']}!";
                    
                    // Log activity
                    $pdo->prepare("INSERT INTO user_activities (user_id, activity_type, description, ip_address) VALUES (?, 'view', 'Created fantasy team: $team_name', ?)")
                         ->execute([$user_id, $_SERVER['REMOTE_ADDR']]);
                    
                    // Redirect to team management
                    header("Location: manage_team.php?id=$team_id");
                    exit;
                }
            }
        }
    }
}

// Get popular public leagues
$popular_leagues = $pdo->query("
    SELECT fl.*, COUNT(ft.id) as member_count
    FROM fantasy_leagues fl
    LEFT JOIN fantasy_teams ft ON fl.id = ft.league_id
    WHERE fl.is_public = TRUE
    GROUP BY fl.id
    ORDER BY member_count DESC
    LIMIT 5
")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Fantasy Team - Sports MS</title>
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
        <a href="../../players/" class="nav-link">Players</a>
        <a href="../../news/" class="nav-link">News</a>
        <a href="../dashboard.php" class="nav-link">My Dashboard</a>
        <a href="../predictions.php" class="nav-link">Predictions</a>
        <a href="dashboard.php" class="nav-link active">Fantasy</a>
        <a href="../logout.php" class="nav-link logout">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Create Fantasy Team</h2>
        <p class="page-subtitle">Build your dream team and join a league</p>
    </div>

    <?php if($error): ?>
        <div class="alert alert-error">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <?php if($success): ?>
        <div class="alert alert-success">
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <div class="create-team-layout">
        <!-- Create Team Form -->
        <div class="create-team-main">
            <div class="card">
                <div class="card-header">
                    <h3>Team Information</h3>
                </div>
                <div class="card-body">
                    <form method="post" class="create-team-form">
                        <div class="form-group">
                            <label for="team_name">Team Name *</label>
                            <input type="text" id="team_name" name="team_name" value="<?=htmlspecialchars($_POST['team_name'] ?? '')?>" placeholder="Enter your team name" required>
                            <small class="form-hint">Choose a creative name for your fantasy team</small>
                        </div>

                        <div class="form-group">
                            <label for="league_code">League Code *</label>
                            <input type="text" id="league_code" name="league_code" value="<?=htmlspecialchars($league['code'] ?? ($_POST['league_code'] ?? ''))?>" placeholder="Enter league code" required>
                            <small class="form-hint">Enter the code of the league you want to join</small>
                        </div>

                        <div class="form-group">
                            <label for="formation">Preferred Formation</label>
                            <select id="formation" name="formation">
                                <option value="4-4-2" <?=($_POST['formation'] ?? '4-4-2') == '4-4-2' ? 'selected' : ''?>>4-4-2 (Balanced)</option>
                                <option value="4-3-3" <?=($_POST['formation'] ?? '') == '4-3-3' ? 'selected' : ''?>>4-3-3 (Attacking)</option>
                                <option value="4-5-1" <?=($_POST['formation'] ?? '') == '4-5-1' ? 'selected' : ''?>>4-5-1 (Defensive)</option>
                                <option value="3-5-2" <?=($_POST['formation'] ?? '') == '3-5-2' ? 'selected' : ''?>>3-5-2 (Midfield Control)</option>
                                <option value="5-3-2" <?=($_POST['formation'] ?? '') == '5-3-2' ? 'selected' : ''?>>5-3-2 (Ultra Defensive)</option>
                            </select>
                            <small class="form-hint">You can change this later when building your squad</small>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="create_team" class="btn btn-primary btn-large">
                                <span class="btn-icon">🏆</span>
                                Create Team & Build Squad
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- League Information -->
        <div class="create-team-sidebar">
            <!-- Popular Leagues -->
            <div class="card">
                <div class="card-header">
                    <h3>Popular Leagues</h3>
                </div>
                <div class="card-body">
                    <div class="popular-leagues">
                        <?php foreach($popular_leagues as $league): ?>
                        <div class="popular-league">
                            <div class="league-name"><?=htmlspecialchars($league['name'])?></div>
                            <div class="league-details">
                                <span class="league-code">Code: <strong><?=$league['code']?></strong></span>
                                <span class="league-members"><?=$league['member_count']?> teams</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline use-code" data-code="<?=$league['code']?>">
                                Use Code
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Team Requirements -->
            <div class="card">
                <div class="card-header">
                    <h3>Team Requirements</h3>
                </div>
                <div class="card-body">
                    <div class="requirements-list">
                        <div class="requirement-item">
                            <span class="requirement-icon">💰</span>
                            <span class="requirement-text"><strong>$100M</strong> budget</span>
                        </div>
                        <div class="requirement-item">
                            <span class="requirement-icon">👥</span>
                            <span class="requirement-text"><strong>15 players</strong> maximum</span>
                        </div>
                        <div class="requirement-item">
                            <span class="requirement-icon">⚽</span>
                            <span class="requirement-text"><strong>2 goalkeepers</strong> required</span>
                        </div>
                        <div class="requirement-item">
                            <span class="requirement-icon">🛡️</span>
                            <span class="requirement-text"><strong>5 defenders</strong> minimum</span>
                        </div>
                        <div class="requirement-item">
                            <span class="requirement-icon">🎯</span>
                            <span class="requirement-text"><strong>3 forwards</strong> minimum</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Tips -->
            <div class="card">
                <div class="card-header">
                    <h3>Quick Tips</h3>
                </div>
                <div class="card-body">
                    <div class="tips-list">
                        <div class="tip-item">
                            <span class="tip-icon">💡</span>
                            <span class="tip-text">Balance your squad across all positions</span>
                        </div>
                        <div class="tip-item">
                            <span class="tip-icon">💡</span>
                            <span class="tip-text">Consider player form and fixtures</span>
                        </div>
                        <div class="tip-item">
                            <span class="tip-icon">💡</span>
                            <span class="tip-text">Save budget for premium players</span>
                        </div>
                        <div class="tip-item">
                            <span class="tip-icon">💡</span>
                            <span class="tip-text">Check for injured players</span>
                        </div>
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

<script>
// Auto-fill league code when clicking "Use Code"
document.querySelectorAll('.use-code').forEach(button => {
    button.addEventListener('click', function() {
        const code = this.getAttribute('data-code');
        document.getElementById('league_code').value = code;
        this.textContent = 'Code Applied!';
        this.classList.add('btn-success');
        setTimeout(() => {
            this.textContent = 'Use Code';
            this.classList.remove('btn-success');
        }, 2000);
    });
});

// Team name suggestions
const teamNameSuggestions = [
    'Dream Team', 'Victory XI', 'Champions United', 'Goal Hunters',
    'Net Busters', 'The Invincibles', 'Golden Boot FC', 'Top Corner FC'
];

document.getElementById('team_name').addEventListener('focus', function() {
    if (!this.value) {
        const randomSuggestion = teamNameSuggestions[Math.floor(Math.random() * teamNameSuggestions.length)];
        this.placeholder = `e.g., ${randomSuggestion}`;
    }
});
</script>
</body>
</html>