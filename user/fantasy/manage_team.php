<?php
session_start();
require '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$team_id = $_GET['id'] ?? null;

if (!$team_id) {
    header('Location: dashboard.php');
    exit;
}

// Get team information
$team = $pdo->prepare("
    SELECT ft.*, fl.name as league_name, fl.scoring_system,
           u.username, u.first_name, u.last_name
    FROM fantasy_teams ft
    JOIN fantasy_leagues fl ON ft.league_id = fl.id
    JOIN users u ON ft.user_id = u.id
    WHERE ft.id = ? AND ft.user_id = ?
")->execute([$team_id, $user_id])->fetch();

if (!$team) {
    header('Location: dashboard.php');
    exit;
}

// Get current squad
$squad = $pdo->prepare("
    SELECT ftp.*, p.name as player_name, p.jersey_number, p.fantasy_position, p.fantasy_price,
           t.name as team_name, t.logo as team_logo
    FROM fantasy_team_players ftp
    JOIN players p ON ftp.player_id = p.id
    JOIN teams t ON p.team_id = t.id
    WHERE ftp.fantasy_team_id = ?
    ORDER BY 
        CASE ftp.position 
            WHEN 'goalkeeper' THEN 1
            WHEN 'defender' THEN 2
            WHEN 'midfielder' THEN 3
            WHEN 'forward' THEN 4
        END,
        p.name
")->execute([$team_id])->fetchAll();

// Calculate squad statistics
$squad_stats = [
    'goalkeepers' => 0,
    'defenders' => 0,
    'midfielders' => 0,
    'forwards' => 0,
    'total_cost' => 0,
    'remaining_budget' => $team['budget']
];

foreach ($squad as $player) {
    $squad_stats[$player['fantasy_position'] . 's']++;
    $squad_stats['total_cost'] += $player['purchase_price'];
    $squad_stats['remaining_budget'] -= $player['purchase_price'];
}

// Handle player transfers
if (isset($_POST['transfer_out'])) {
    $player_out_id = $_POST['player_out_id'];
    $player_in_id = $_POST['player_in_id'];
    
    // Validate transfer
    $player_out = $pdo->prepare("SELECT * FROM fantasy_team_players WHERE id = ? AND fantasy_team_id = ?")->execute([$player_out_id, $team_id])->fetch();
    $player_in = $pdo->prepare("SELECT * FROM players WHERE id = ?")->execute([$player_in_id])->fetch();
    
    if ($player_out && $player_in) {
        $transfer_cost = $player_in['fantasy_price'] - $player_out['purchase_price'];
        
        if ($squad_stats['remaining_budget'] >= $transfer_cost) {
            // Perform transfer
            $pdo->beginTransaction();
            
            try {
                // Remove player from squad
                $pdo->prepare("DELETE FROM fantasy_team_players WHERE id = ?")->execute([$player_out_id]);
                
                // Add new player
                $pdo->prepare("INSERT INTO fantasy_team_players (fantasy_team_id, player_id, position, purchase_price) VALUES (?, ?, ?, ?)")
                     ->execute([$team_id, $player_in_id, $player_in['fantasy_position'], $player_in['fantasy_price']]);
                
                // Update budget
                $pdo->prepare("UPDATE fantasy_teams SET budget = budget - ? WHERE id = ?")
                     ->execute([$transfer_cost, $team_id]);
                
                $pdo->commit();
                
                // Log activity
                $pdo->prepare("INSERT INTO user_activities (user_id, activity_type, description, ip_address) VALUES (?, 'view', 'Made transfer in fantasy team', ?)")
                     ->execute([$user_id, $_SERVER['REMOTE_ADDR']]);
                
                header("Location: manage_team.php?id=$team_id&success=1");
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Transfer failed: " . $e->getMessage();
            }
        } else {
            $error = "Insufficient budget for this transfer.";
        }
    } else {
        $error = "Invalid player selection.";
    }
}

// Handle captain change
if (isset($_POST['set_captain'])) {
    $player_id = $_POST['player_id'];
    
    // Reset all captains
    $pdo->prepare("UPDATE fantasy_team_players SET is_captain = FALSE, is_vice_captain = FALSE WHERE fantasy_team_id = ?")
         ->execute([$team_id]);
    
    // Set new captain and vice captain
    $pdo->prepare("UPDATE fantasy_team_players SET is_captain = TRUE WHERE id = ?")
         ->execute([$player_id]);
    
    // Log activity
    $pdo->prepare("INSERT INTO user_activities (user_id, activity_type, description, ip_address) VALUES (?, 'view', 'Changed fantasy team captain', ?)")
         ->execute([$user_id, $_SERVER['REMOTE_ADDR']]);
    
    header("Location: manage_team.php?id=$team_id&success=1");
    exit;
}

// Get available players for transfer
$available_players = $pdo->query("
    SELECT p.*, t.name as team_name, t.logo as team_logo,
           (SELECT COUNT(*) FROM fantasy_team_players ftp2 WHERE ftp2.player_id = p.id) as in_teams_count
    FROM players p
    JOIN teams t ON p.team_id = t.id
    WHERE p.id NOT IN (SELECT player_id FROM fantasy_team_players WHERE fantasy_team_id = $team_id)
    ORDER BY p.fantasy_position, p.fantasy_price DESC
    LIMIT 50
")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Team - Sports MS</title>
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
        <h2>Manage Team: <?=htmlspecialchars($team['team_name'])?></h2>
        <p class="page-subtitle">League: <?=htmlspecialchars($team['league_name'])?></p>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            Team updated successfully!
        </div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert alert-error">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- Team Overview -->
    <div class="card">
        <div class="card-header">
            <h3>Team Overview</h3>
        </div>
        <div class="card-body">
            <div class="team-overview">
                <div class="team-stats">
                    <div class="stat-item">
                        <div class="stat-number">$<?=number_format($squad_stats['remaining_budget'], 1)?>M</div>
                        <div class="stat-label">Remaining Budget</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?=count($squad)?>/15</div>
                        <div class="stat-label">Squad Size</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?=$squad_stats['goalkeepers']?></div>
                        <div class="stat-label">Goalkeepers</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?=$squad_stats['defenders']?></div>
                        <div class="stat-label">Defenders</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?=$squad_stats['midfielders']?></div>
                        <div class="stat-label">Midfielders</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?=$squad_stats['forwards']?></div>
                        <div class="stat-label">Forwards</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="manage-team-layout">
        <!-- Current Squad -->
        <div class="squad-section">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-row">
                        <h3>Current Squad</h3>
                        <span class="formation-badge">Formation: <?=$team['formation']?></span>
                    </div>
                </div>
                <div class="card-body">
                    <?php if(empty($squad)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">👥</div>
                            <h4>Empty Squad</h4>
                            <p>Your team has no players yet. Start building your squad!</p>
                            <a href="players.php?team=<?=$team_id?>" class="btn btn-primary">Add Players</a>
                        </div>
                    <?php else: ?>
                        <div class="squad-formation">
                            <!-- Goalkeepers -->
                            <div class="position-row goalkeepers">
                                <h4 class="position-title">Goalkeepers (<?=$squad_stats['goalkeepers']?>)</h4>
                                <div class="players-grid">
                                    <?php foreach(array_filter($squad, fn($p) => $p['fantasy_position'] === 'goalkeeper') as $player): ?>
                                    <div class="squad-player <?=$player['is_captain'] ? 'captain' : ''?> <?=$player['is_vice_captain'] ? 'vice-captain' : ''?>">
                                        <div class="player-card">
                                            <div class="player-header">
                                                <div class="player-team-logo">
                                                    <?php if($player['team_logo']): ?>
                                                        <img src="../../<?=$player['team_logo']?>" alt="<?=htmlspecialchars($player['team_name'])?>">
                                                    <?php endif; ?>
                                                </div>
                                                <div class="player-price">$<?=$player['purchase_price']?>M</div>
                                            </div>
                                            <div class="player-info">
                                                <div class="player-name"><?=htmlspecialchars($player['player_name'])?></div>
                                                <div class="player-details">
                                                    <span class="player-team"><?=htmlspecialchars($player['team_name'])?></span>
                                                    <span class="player-jersey">#<?=$player['jersey_number']?></span>
                                                </div>
                                            </div>
                                            <div class="player-actions">
                                                <?php if(!$player['is_captain']): ?>
                                                    <form method="post" class="captain-form">
                                                        <input type="hidden" name="player_id" value="<?=$player['id']?>">
                                                        <button type="submit" name="set_captain" class="btn btn-sm btn-success">
                                                            Make Captain
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="captain-badge">👑 Captain</span>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-danger transfer-out-btn" 
                                                        data-player-id="<?=$player['id']?>" 
                                                        data-player-name="<?=htmlspecialchars($player['player_name'])?>">
                                                    Transfer Out
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Defenders -->
                            <div class="position-row defenders">
                                <h4 class="position-title">Defenders (<?=$squad_stats['defenders']?>)</h4>
                                <div class="players-grid">
                                    <?php foreach(array_filter($squad, fn($p) => $p['fantasy_position'] === 'defender') as $player): ?>
                                    <div class="squad-player <?=$player['is_captain'] ? 'captain' : ''?> <?=$player['is_vice_captain'] ? 'vice-captain' : ''?>">
                                        <div class="player-card">
                                            <div class="player-header">
                                                <div class="player-team-logo">
                                                    <?php if($player['team_logo']): ?>
                                                        <img src="../../<?=$player['team_logo']?>" alt="<?=htmlspecialchars($player['team_name'])?>">
                                                    <?php endif; ?>
                                                </div>
                                                <div class="player-price">$<?=$player['purchase_price']?>M</div>
                                            </div>
                                            <div class="player-info">
                                                <div class="player-name"><?=htmlspecialchars($player['player_name'])?></div>
                                                <div class="player-details">
                                                    <span class="player-team"><?=htmlspecialchars($player['team_name'])?></span>
                                                    <span class="player-jersey">#<?=$player['jersey_number']?></span>
                                                </div>
                                            </div>
                                            <div class="player-actions">
                                                <?php if(!$player['is_captain']): ?>
                                                    <form method="post" class="captain-form">
                                                        <input type="hidden" name="player_id" value="<?=$player['id']?>">
                                                        <button type="submit" name="set_captain" class="btn btn-sm btn-success">
                                                            Make Captain
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="captain-badge">👑 Captain</span>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-danger transfer-out-btn" 
                                                        data-player-id="<?=$player['id']?>" 
                                                        data-player-name="<?=htmlspecialchars($player['player_name'])?>">
                                                    Transfer Out
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Midfielders -->
                            <div class="position-row midfielders">
                                <h4 class="position-title">Midfielders (<?=$squad_stats['midfielders']?>)</h4>
                                <div class="players-grid">
                                    <?php foreach(array_filter($squad, fn($p) => $p['fantasy_position'] === 'midfielder') as $player): ?>
                                    <div class="squad-player <?=$player['is_captain'] ? 'captain' : ''?> <?=$player['is_vice_captain'] ? 'vice-captain' : ''?>">
                                        <div class="player-card">
                                            <div class="player-header">
                                                <div class="player-team-logo">
                                                    <?php if($player['team_logo']): ?>
                                                        <img src="../../<?=$player['team_logo']?>" alt="<?=htmlspecialchars($player['team_name'])?>">
                                                    <?php endif; ?>
                                                </div>
                                                <div class="player-price">$<?=$player['purchase_price']?>M</div>
                                            </div>
                                            <div class="player-info">
                                                <div class="player-name"><?=htmlspecialchars($player['player_name'])?></div>
                                                <div class="player-details">
                                                    <span class="player-team"><?=htmlspecialchars($player['team_name'])?></span>
                                                    <span class="player-jersey">#<?=$player['jersey_number']?></span>
                                                </div>
                                            </div>
                                            <div class="player-actions">
                                                <?php if(!$player['is_captain']): ?>
                                                    <form method="post" class="captain-form">
                                                        <input type="hidden" name="player_id" value="<?=$player['id']?>">
                                                        <button type="submit" name="set_captain" class="btn btn-sm btn-success">
                                                            Make Captain
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="captain-badge">👑 Captain</span>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-danger transfer-out-btn" 
                                                        data-player-id="<?=$player['id']?>" 
                                                        data-player-name="<?=htmlspecialchars($player['player_name'])?>">
                                                    Transfer Out
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Forwards -->
                            <div class="position-row forwards">
                                <h4 class="position-title">Forwards (<?=$squad_stats['forwards']?>)</h4>
                                <div class="players-grid">
                                    <?php foreach(array_filter($squad, fn($p) => $p['fantasy_position'] === 'forward') as $player): ?>
                                    <div class="squad-player <?=$player['is_captain'] ? 'captain' : ''?> <?=$player['is_vice_captain'] ? 'vice-captain' : ''?>">
                                        <div class="player-card">
                                            <div class="player-header">
                                                <div class="player-team-logo">
                                                    <?php if($player['team_logo']): ?>
                                                        <img src="../../<?=$player['team_logo']?>" alt="<?=htmlspecialchars($player['team_name'])?>">
                                                    <?php endif; ?>
                                                </div>
                                                <div class="player-price">$<?=$player['purchase_price']?>M</div>
                                            </div>
                                            <div class="player-info">
                                                <div class="player-name"><?=htmlspecialchars($player['player_name'])?></div>
                                                <div class="player-details">
                                                    <span class="player-team"><?=htmlspecialchars($player['team_name'])?></span>
                                                    <span class="player-jersey">#<?=$player['jersey_number']?></span>
                                                </div>
                                            </div>
                                            <div class="player-actions">
                                                <?php if(!$player['is_captain']): ?>
                                                    <form method="post" class="captain-form">
                                                        <input type="hidden" name="player_id" value="<?=$player['id']?>">
                                                        <button type="submit" name="set_captain" class="btn btn-sm btn-success">
                                                            Make Captain
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="captain-badge">👑 Captain</span>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-danger transfer-out-btn" 
                                                        data-player-id="<?=$player['id']?>" 
                                                        data-player-name="<?=htmlspecialchars($player['player_name'])?>">
                                                    Transfer Out
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Transfer Panel -->
        <div class="transfer-section">
            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h3>Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div class="quick-actions">
                        <a href="players.php?team=<?=$team_id?>" class="btn btn-primary">
                            <span class="btn-icon">➕</span>
                            Add Players
                        </a>
                        <a href="transfers.php?team=<?=$team_id?>" class="btn btn-success">
                            <span class="btn-icon">🔄</span>
                            Make Transfers
                        </a>
                        <a href="team.php?id=<?=$team_id?>" class="btn btn-info">
                            <span class="btn-icon">👁️</span>
                            View Team
                        </a>
                    </div>
                </div>
            </div>

            <!-- Transfer Market -->
            <div class="card">
                <div class="card-header">
                    <h3>Available Players</h3>
                </div>
                <div class="card-body">
                    <div class="available-players">
                        <?php foreach($available_players as $player): ?>
                        <div class="available-player">
                            <div class="player-info-compact">
                                <div class="player-main">
                                    <div class="player-name"><?=htmlspecialchars($player['player_name'])?></div>
                                    <div class="player-details">
                                        <span class="player-team"><?=htmlspecialchars($player['team_name'])?></span>
                                        <span class="player-position"><?=ucfirst($player['fantasy_position'])?></span>
                                    </div>
                                </div>
                                <div class="player-price">$<?=$player['fantasy_price']?>M</div>
                            </div>
                            <div class="player-ownership">
                                <span class="ownership-badge">In <?=$player['in_teams_count']?> teams</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary transfer-in-btn"
                                    data-player-id="<?=$player['id']?>"
                                    data-player-name="<?=htmlspecialchars($player['player_name'])?>"
                                    data-player-price="<?=$player['fantasy_price']?>">
                                Add to Team
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="view-all-players">
                        <a href="players.php?team=<?=$team_id?>" class="btn btn-secondary btn-sm">
                            View All Players
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Transfer Modal -->
<div id="transferModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Make Transfer</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <form method="post" id="transferForm">
                <input type="hidden" name="player_out_id" id="player_out_id">
                <input type="hidden" name="player_in_id" id="player_in_id">
                
                <div class="transfer-details">
                    <div class="transfer-out">
                        <h4>Transfer Out</h4>
                        <div id="transferOutDetails" class="player-details-transfer"></div>
                    </div>
                    
                    <div class="transfer-arrow">➡️</div>
                    
                    <div class="transfer-in">
                        <h4>Transfer In</h4>
                        <div id="transferInDetails" class="player-details-transfer"></div>
                    </div>
                </div>
                
                <div class="transfer-summary">
                    <div class="transfer-cost">
                        <strong>Net Cost: <span id="netCost">$0.0M</span></strong>
                    </div>
                    <div class="remaining-budget">
                        Remaining Budget: <span id="remainingBudget">$<?=number_format($squad_stats['remaining_budget'], 1)?>M</span>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" id="cancelTransfer">Cancel</button>
                    <button type="submit" name="transfer_out" class="btn btn-primary">Confirm Transfer</button>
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
// Transfer modal functionality
const modal = document.getElementById('transferModal');
const closeBtn = document.querySelector('.close');
const cancelBtn = document.getElementById('cancelTransfer');

let currentPlayerOut = null;
let currentPlayerOutPrice = 0;

// Transfer out buttons
document.querySelectorAll('.transfer-out-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        currentPlayerOut = this.getAttribute('data-player-id');
        const playerName = this.getAttribute('data-player-name');
        
        document.getElementById('player_out_id').value = currentPlayerOut;
        document.getElementById('transferOutDetails').innerHTML = `
            <div class="transfer-player-card">
                <div class="transfer-player-name">${playerName}</div>
                <div class="transfer-player-price">Price: $${currentPlayerOutPrice}M</div>
            </div>
        `;
        
        modal.style.display = 'block';
    });
});

// Transfer in buttons
document.querySelectorAll('.transfer-in-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        if (!currentPlayerOut) {
            alert('Please select a player to transfer out first.');
            return;
        }
        
        const playerInId = this.getAttribute('data-player-id');
        const playerName = this.getAttribute('data-player-name');
        const playerPrice = parseFloat(this.getAttribute('data-player-price'));
        
        document.getElementById('player_in_id').value = playerInId;
        document.getElementById('transferInDetails').innerHTML = `
            <div class="transfer-player-card">
                <div class="transfer-player-name">${playerName}</div>
                <div class="transfer-player-price">Price: $${playerPrice}M</div>
            </div>
        `;
        
        const netCost = playerPrice - currentPlayerOutPrice;
        document.getElementById('netCost').textContent = `$${netCost.toFixed(1)}M`;
        document.getElementById('netCost').className = netCost > 0 ? 'cost-positive' : netCost < 0 ? 'cost-negative' : '';
        
        const remainingBudget = <?=$squad_stats['remaining_budget']?> - netCost;
        document.getElementById('remainingBudget').textContent = `$${remainingBudget.toFixed(1)}M`;
        document.getElementById('remainingBudget').className = remainingBudget >= 0 ? 'budget-ok' : 'budget-warning';
    });
});

// Close modal
closeBtn.onclick = cancelBtn.onclick = function() {
    modal.style.display = 'none';
    currentPlayerOut = null;
}

window.onclick = function(event) {
    if (event.target == modal) {
        modal.style.display = 'none';
        currentPlayerOut = null;
    }
}

// Get player prices for transfer out
document.querySelectorAll('.transfer-out-btn').forEach(btn => {
    const playerCard = btn.closest('.player-card');
    const priceText = playerCard.querySelector('.player-price').textContent;
    const price = parseFloat(priceText.replace('$', '').replace('M', ''));
    btn.setAttribute('data-player-price', price);
    
    // Store for modal use
    if (btn.getAttribute('data-player-id') === currentPlayerOut) {
        currentPlayerOutPrice = price;
    }
});
</script>
</body>
</html>