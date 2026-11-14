<?php session_start(); if(!$_SESSION['admin']??false){header('Location: login.php');exit;}
require '../includes/db.php';

// Handle event additions
if(isset($_POST['add_event'])){
    $pdo->prepare("INSERT INTO match_events (match_id, player_id, team_id, event_type, minute, description, related_player_id) VALUES (?,?,?,?,?,?,?)")
         ->execute([$_POST['match_id'], $_POST['player_id'], $_POST['team_id'], $_POST['event_type'], $_POST['minute'], $_POST['description'], $_POST['related_player_id']]);
    header("Location: match_events.php?success=1");exit;
}

if(isset($_GET['delete_event'])){
    $pdo->prepare("DELETE FROM match_events WHERE id=?")->execute([$_GET['delete_event']]);
    header("Location: match_events.php?success=1");exit;
}

// Get data
$matches = $pdo->query("
    SELECT m.*, t1.name as team1_name, t2.name as team2_name 
    FROM matches m 
    JOIN teams t1 ON m.team1_id = t1.id 
    JOIN teams t2 ON m.team2_id = t2.id 
    WHERE m.status IN ('upcoming', 'live', 'finished')
    ORDER BY m.match_date DESC
")->fetchAll();

// FIXED QUERY: Removed the JOIN on team_id since it might not exist yet
$match_events = $pdo->query("
    SELECT me.*, 
           p.name as player_name, p.jersey_number, p.team_id as player_team_id,
           t.name as team_name,
           rp.name as related_player_name,
           m.match_date, m.team1_id, m.team2_id,
           t1.name as team1_name, t2.name as team2_name,
           m.score1, m.score2
    FROM match_events me
    JOIN players p ON me.player_id = p.id
    LEFT JOIN teams t ON me.team_id = t.id  -- LEFT JOIN in case team_id is null
    JOIN matches m ON me.match_id = m.id
    JOIN teams t1 ON m.team1_id = t1.id
    JOIN teams t2 ON m.team2_id = t2.id
    LEFT JOIN players rp ON me.related_player_id = rp.id
    ORDER BY m.match_date DESC, me.minute ASC
")->fetchAll();

// Get players for selected match
$players = [];
if(isset($_GET['match_id']) && $_GET['match_id']) {
    $match_id = $_GET['match_id'];
    $players = $pdo->query("
        SELECT p.*, t.name as team_name, t.id as team_id
        FROM players p 
        JOIN teams t ON p.team_id = t.id 
        WHERE p.team_id IN (
            SELECT team1_id FROM matches WHERE id = $match_id
            UNION 
            SELECT team2_id FROM matches WHERE id = $match_id
        )
        ORDER BY t.name, p.jersey_number
    ")->fetchAll();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Match Events - Sports MS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <div class="container">
        <h1>Match Events Management</h1>
    </div>
</header>
<nav>
    <div class="container">
        <a href="dashboard.php" class="nav-link">← Back to Dashboard</a>
        <a href="matches_crud.php" class="nav-link">Manage Matches</a>
        <a href="player_stats.php" class="nav-link">Player Stats</a>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h2>Match Events & Timeline</h2>
        <p class="page-subtitle">Record goals, cards, substitutions and other match events</p>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            Event updated successfully!
        </div>
    <?php endif; ?>

    <div class="admin-layout">
        <!-- Add Event Form -->
        <div class="admin-form-section">
            <div class="card">
                <div class="card-header">
                    <h3>Add Match Event</h3>
                </div>
                <div class="card-body">
                    <form method="post" class="admin-form" id="eventForm">
                        <div class="form-group">
                            <label for="match_id">Match *</label>
                            <select id="match_id" name="match_id" required onchange="this.form.submit()">
                                <option value="">Select Match</option>
                                <?php foreach($matches as $match): ?>
                                    <option value="<?=$match['id']?>" <?=(isset($_GET['match_id']) && $_GET['match_id'] == $match['id']) ? 'selected' : ''?>>
                                        <?=date('M j', strtotime($match['match_date']))?>: <?=htmlspecialchars($match['team1_name'])?> vs <?=htmlspecialchars($match['team2_name'])?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if(!empty($players)): ?>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="team_id">Team *</label>
                                <select id="team_id" name="team_id" required>
                                    <option value="">Select Team</option>
                                    <?php 
                                    $teams = [];
                                    foreach($players as $player) {
                                        if(!in_array($player['team_id'], array_column($teams, 'id'))) {
                                            $teams[] = ['id' => $player['team_id'], 'name' => $player['team_name']];
                                        }
                                    }
                                    foreach($teams as $team): ?>
                                        <option value="<?=$team['id']?>"><?=htmlspecialchars($team['name'])?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="minute">Minute *</label>
                                <input type="number" id="minute" name="minute" required min="1" max="120" placeholder="e.g., 23">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="event_type">Event Type *</label>
                            <select id="event_type" name="event_type" required onchange="toggleRelatedPlayer()">
                                <option value="">Select Event Type</option>
                                <option value="goal">⚽ Goal</option>
                                <option value="assist">🎯 Assist</option>
                                <option value="penalty">⏱️ Penalty</option>
                                <option value="own_goal">🚫 Own Goal</option>
                                <option value="missed_penalty">❌ Missed Penalty</option>
                                <option value="yellow_card">🟨 Yellow Card</option>
                                <option value="red_card">🟥 Red Card</option>
                                <option value="substitution_in">🔄 Substitution In</option>
                                <option value="substitution_out">🔄 Substitution Out</option>
                                <option value="injury">🤕 Injury</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="player_id">Player *</label>
                            <select id="player_id" name="player_id" required>
                                <option value="">Select Player</option>
                                <?php foreach($players as $player): ?>
                                    <option value="<?=$player['id']?>" data-team="<?=$player['team_id']?>">
                                        #<?=$player['jersey_number']?> <?=htmlspecialchars($player['name'])?> (<?=$player['team_name']?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group" id="relatedPlayerGroup" style="display: none;">
                            <label for="related_player_id">Related Player</label>
                            <select id="related_player_id" name="related_player_id">
                                <option value="">Select Related Player</option>
                                <?php foreach($players as $player): ?>
                                    <option value="<?=$player['id']?>">
                                        #<?=$player['jersey_number']?> <?=htmlspecialchars($player['name'])?> (<?=$player['team_name']?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-hint">For assists: who provided the assist. For substitutions: who was substituted in/out</small>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" placeholder="Additional details about the event" rows="3"></textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="add_event" class="btn btn-primary">
                                <span class="btn-icon">➕</span>
                                Add Event
                            </button>
                        </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <p>Please select a match to add events</p>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <!-- Events Timeline -->
        <div class="admin-list-section">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-row">
                        <h3>Match Events (<?=count($match_events)?>)</h3>
                    </div>
                </div>
                <div class="card-body">
                    <?php if(empty($match_events)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">⚽</div>
                            <h4>No Events Recorded</h4>
                            <p>Start building match timelines by adding events using the form.</p>
                        </div>
                    <?php else: ?>
                        <div class="events-timeline">
                            <?php 
                            $current_match = null;
                            foreach($match_events as $event): 
                                if($current_match != $event['match_id']): 
                                    $current_match = $event['match_id'];
                            ?>
                                <div class="match-header">
                                    <h4><?=htmlspecialchars($event['team1_name'])?> vs <?=htmlspecialchars($event['team2_name'])?></h4>
                                    <div class="match-meta">
                                        <span class="match-date"><?=date('M j, Y', strtotime($event['match_date']))?></span>
                                        <span class="match-score"><?=$event['score1']?> - <?=$event['score2']?></span>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="event-item event-<?=$event['event_type']?>">
                                <div class="event-minute">
                                    <span class="minute-badge"><?=$event['minute']?>′</span>
                                </div>
                                <div class="event-icon">
                                    <?php
                                    $icons = [
                                        'goal' => '⚽',
                                        'assist' => '🎯',
                                        'penalty' => '⏱️',
                                        'own_goal' => '🚫',
                                        'missed_penalty' => '❌',
                                        'yellow_card' => '🟨',
                                        'red_card' => '🟥',
                                        'substitution_in' => '⬆️',
                                        'substitution_out' => '⬇️',
                                        'injury' => '🤕'
                                    ];
                                    echo $icons[$event['event_type']] ?? '⚽';
                                    ?>
                                </div>
                                <div class="event-details">
                                    <div class="event-player">
                                        <strong><?=htmlspecialchars($event['player_name'])?></strong>
                                        <span class="jersey-number">#<?=$event['jersey_number']?></span>
                                        <span class="team-name">(<?=htmlspecialchars($event['team_name'] ?? 'Unknown Team')?>)</span>
                                    </div>
                                    <div class="event-description">
                                        <?php
                                        $descriptions = [
                                            'goal' => 'scored a goal',
                                            'assist' => 'assisted a goal',
                                            'penalty' => 'scored a penalty',
                                            'own_goal' => 'scored an own goal',
                                            'missed_penalty' => 'missed a penalty',
                                            'yellow_card' => 'received a yellow card',
                                            'red_card' => 'received a red card',
                                            'substitution_in' => 'substituted in',
                                            'substitution_out' => 'substituted out',
                                            'injury' => 'suffered an injury'
                                        ];
                                        echo $descriptions[$event['event_type']] ?? $event['event_type'];
                                        ?>
                                        <?php if($event['related_player_name']): ?>
                                            <span class="related-player">
                                                (<?=htmlspecialchars($event['related_player_name'])?>)
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if($event['description']): ?>
                                        <div class="event-notes"><?=htmlspecialchars($event['description'])?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="event-actions">
                                    <a href="?delete_event=<?=$event['id']?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Are you sure you want to delete this event?')">
                                        🗑️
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

<script>
function toggleRelatedPlayer() {
    const eventType = document.getElementById('event_type').value;
    const relatedPlayerGroup = document.getElementById('relatedPlayerGroup');
    
    if (eventType === 'assist' || eventType === 'substitution_in' || eventType === 'substitution_out') {
        relatedPlayerGroup.style.display = 'block';
    } else {
        relatedPlayerGroup.style.display = 'none';
    }
}

// Auto-set team when player is selected
document.getElementById('player_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const teamId = selectedOption.getAttribute('data-team');
    if (teamId) {
        document.getElementById('team_id').value = teamId;
    }
});

// Auto-submit form when match is selected
document.getElementById('match_id').addEventListener('change', function() {
    const matchId = this.value;
    if (matchId) {
        window.location.href = 'match_events.php?match_id=' + matchId;
    }
});
</script>
</body>
</html>