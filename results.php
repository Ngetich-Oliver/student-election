<?php
session_start();
require_once 'functions.php';

if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['Admin', 'Returning Officer'])) {
    header('Location: login.php');
    exit();
}

require_once 'election_time.php';

// ── Fetch results: count from votes table (authoritative) ─────────────────
global $conn;
$stmt = $conn->prepare("
    SELECT  c.id,
            c.party,
            c.candidate_name_president,
            c.candidate_name_deputy,
            c.profile_pic_president,
            c.profile_pic_deputy,
            COUNT(v.id) AS vote_count
    FROM    candidates c
    LEFT JOIN votes v ON v.candidate_id = c.id
    GROUP BY c.id, c.party, c.candidate_name_president,
             c.candidate_name_deputy, c.profile_pic_president, c.profile_pic_deputy
    ORDER BY vote_count DESC, c.party ASC
");
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Keep vote_count column in sync with real counts
foreach ($results as $r) {
    $sync = $conn->prepare('UPDATE candidates SET vote_count = :vc WHERE id = :id');
    $sync->bindValue(':vc', $r['vote_count'], PDO::PARAM_INT);
    $sync->bindValue(':id', $r['id'],         PDO::PARAM_INT);
    $sync->execute();
}

$totalVotes = array_sum(array_column($results, 'vote_count'));
$winner     = (!$isOpen && !empty($results) && $totalVotes > 0) ? $results[0] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Results – MUT</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="results.css">
</head>
<body>
<div class="header">
    <div class="header-top">
        <img src="download (2).jpeg" alt="MUT Logo" class="logo">
        <h1>Muranga University of Technology Election Portal</h1>
    </div>
</div>

<?php
// Use correct nav for the role
if ($_SESSION['role'] === 'Admin') {
    include 'admin_nav.php';
} else {
    include 'ro_nav.html';
}
?>

<div class="content">
<div class="container">
<div id="printable">

    <!-- Status Banner -->
    <div class="status-banner no-print">
        <h2>
            <i class="fas fa-chart-bar"></i>
            <?php echo $isOpen ? 'Live Election Results' : 'Final Election Results'; ?>
            <span class="status-badge">
                <?php
                if (!$startTime)          echo 'NOT SCHEDULED';
                elseif (!$hasStarted)     echo 'PENDING';
                elseif ($isOpen)          echo 'VOTING IN PROGRESS';
                else                      echo 'VOTING CLOSED';
                ?>
            </span>
        </h2>

        <?php if ($startTime && $hasStarted && $isOpen): ?>
            <div class="countdown-box">
                <i class="fas fa-clock"></i>
                <span>Voting closes in:</span>
                <span id="countdown">--:--</span>
            </div>
            <p style="margin-top:10px;opacity:.9;">
                <i class="fas fa-sync-alt"></i> Results refresh automatically every 10 seconds
            </p>
        <?php elseif ($endTime): ?>
            <p style="margin-top:10px;">
                <i class="fas fa-check-circle"></i>
                Voting closed: <?php echo date('H:i, d M Y', $endTime); ?>
            </p>
        <?php endif; ?>
    </div>

    <!-- Winner -->
    <?php if ($winner): ?>
        <div class="winner-announcement">
            <h3><i class="fas fa-trophy"></i> Election Winner</h3>
            <div class="winner-details">
                <div class="winner-candidate">
                    <img src="<?php echo htmlspecialchars($winner['profile_pic_president']); ?>"
                         alt="President" class="winner-pic"
                         onerror="this.src='https://via.placeholder.com/80'">
                    <h4><?php echo htmlspecialchars($winner['candidate_name_president']); ?></h4>
                    <p>President</p>
                </div>
                <div style="font-size:2rem;color:#2d5016;"><i class="fas fa-handshake"></i></div>
                <div class="winner-candidate">
                    <img src="<?php echo htmlspecialchars($winner['profile_pic_deputy']); ?>"
                         alt="Deputy" class="winner-pic"
                         onerror="this.src='https://via.placeholder.com/80'">
                    <h4><?php echo htmlspecialchars($winner['candidate_name_deputy']); ?></h4>
                    <p>Deputy President</p>
                </div>
            </div>
            <p style="margin-top:15px;font-size:1.3rem;color:#2d5016;">
                <strong><?php echo htmlspecialchars($winner['party']); ?></strong> –
                <?php echo number_format($winner['vote_count']); ?> votes
                (<?php echo round($winner['vote_count'] / $totalVotes * 100, 2); ?>%)
            </p>
        </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-container no-print">
        <div class="stat-card">
            <h3><?php echo number_format($totalVotes); ?></h3>
            <p><i class="fas fa-vote-yea"></i> Total Votes Cast</p>
        </div>
        <div class="stat-card">
            <h3><?php echo count($results); ?></h3>
            <p><i class="fas fa-users"></i> Participating Parties</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $isOpen ? 'Open' : ($hasEnded ? 'Closed' : 'Pending'); ?></h3>
            <p><i class="fas fa-info-circle"></i> Voting Status</p>
        </div>
    </div>

    <?php if (!$isOpen && $hasEnded): ?>
        <div class="button-container no-print">
            <button onclick="window.print()" class="print-btn">
                <i class="fas fa-print"></i> Print Final Results
            </button>
        </div>
    <?php endif; ?>

    <!-- Results Table -->
    <table class="results-table" id="resultsTable">
        <thead>
            <tr>
                <th style="width:60px;">Rank</th>
                <th>Party</th>
                <th>Presidential Candidate</th>
                <th>Deputy Candidate</th>
                <th style="width:120px;text-align:center;">Votes</th>
                <th style="width:200px;">Vote Share</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($results)): ?>
                <tr><td colspan="6" class="text-center"><i class="fas fa-inbox"></i> No candidates registered yet.</td></tr>
            <?php else: ?>
                <?php foreach ($results as $i => $c):
                    $rank       = $i + 1;
                    $rankClass  = $rank === 1 ? 'rank-1' : ($rank === 2 ? 'rank-2' : ($rank === 3 ? 'rank-3' : 'rank-other'));
                    $percentage = $totalVotes ? round($c['vote_count'] / $totalVotes * 100, 2) : 0;
                ?>
                    <tr>
                        <td class="num"><div class="rank-badge <?php echo $rankClass; ?>"><?php echo $rank; ?></div></td>
                        <td><span class="party-badge"><?php echo htmlspecialchars($c['party']); ?></span></td>
                        <td>
                            <div class="candidate-info">
                                <img src="<?php echo htmlspecialchars($c['profile_pic_president']); ?>"
                                     alt="President" class="candidate-pic"
                                     onerror="this.src='https://via.placeholder.com/50'">
                                <span class="candidate-name"><?php echo htmlspecialchars($c['candidate_name_president']); ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="candidate-info">
                                <img src="<?php echo htmlspecialchars($c['profile_pic_deputy']); ?>"
                                     alt="Deputy" class="candidate-pic"
                                     onerror="this.src='https://via.placeholder.com/50'">
                                <span class="candidate-name"><?php echo htmlspecialchars($c['candidate_name_deputy']); ?></span>
                            </div>
                        </td>
                        <td class="num"><div class="vote-count"><?php echo number_format($c['vote_count']); ?></div></td>
                        <td>
                            <div class="percentage-bar">
                                <div class="bar-container">
                                    <div class="bar-fill" style="width:<?php echo $percentage; ?>%"></div>
                                </div>
                                <span class="percentage-text"><?php echo $percentage; ?>%</span>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4" style="text-align:right;"><i class="fas fa-calculator"></i> Total Votes Cast</th>
                <th class="num" style="font-size:1.2rem;color:#3d6b1f;"><?php echo number_format($totalVotes); ?></th>
                <th></th>
            </tr>
        </tfoot>
    </table>
</div>
</div>
</div>

<?php if ($isOpen): ?>
<script>
    function updateCountdown() {
        const end  = <?php echo (int)$endTime * 1000; ?>;
        const diff = Math.floor((end - Date.now()) / 1000);
        if (diff <= 0) { document.getElementById('countdown').textContent = '00:00'; setTimeout(() => location.reload(), 1500); return; }
        const m = String(Math.floor(diff / 60)).padStart(2, '0');
        const s = String(diff % 60).padStart(2, '0');
        document.getElementById('countdown').textContent = m + ':' + s;
    }
    setInterval(updateCountdown, 1000);
    updateCountdown();

    // Live table refresh every 10 seconds
    setInterval(() => {
        fetch('results.php?ajax=1')
            .then(r => r.text())
            .then(html => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const tbl = doc.querySelector('#resultsTable');
                if (tbl) document.querySelector('#resultsTable').innerHTML = tbl.innerHTML;
            })
            .catch(console.error);
    }, 10000);
</script>
<?php endif; ?>

<?php
// AJAX endpoint – returns only the table contents
if (isset($_GET['ajax'])) {
    $stmt->execute();
    $results    = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalVotes = array_sum(array_column($results, 'vote_count'));

    echo '<thead><tr>
        <th style="width:60px;">Rank</th><th>Party</th>
        <th>Presidential Candidate</th><th>Deputy Candidate</th>
        <th style="width:120px;text-align:center;">Votes</th>
        <th style="width:200px;">Vote Share</th>
    </tr></thead><tbody>';

    if (empty($results)) {
        echo '<tr><td colspan="6" class="text-center">No candidates registered yet.</td></tr>';
    } else {
        foreach ($results as $i => $c) {
            $rank       = $i + 1;
            $rc         = $rank === 1 ? 'rank-1' : ($rank === 2 ? 'rank-2' : ($rank === 3 ? 'rank-3' : 'rank-other'));
            $pct        = $totalVotes ? round($c['vote_count'] / $totalVotes * 100, 2) : 0;
            echo "<tr>
                <td class='num'><div class='rank-badge {$rc}'>{$rank}</div></td>
                <td><span class='party-badge'>".htmlspecialchars($c['party'])."</span></td>
                <td><div class='candidate-info'>
                    <img src='".htmlspecialchars($c['profile_pic_president'])."' class='candidate-pic' onerror=\"this.src='https://via.placeholder.com/50'\">
                    <span class='candidate-name'>".htmlspecialchars($c['candidate_name_president'])."</span>
                </div></td>
                <td><div class='candidate-info'>
                    <img src='".htmlspecialchars($c['profile_pic_deputy'])."' class='candidate-pic' onerror=\"this.src='https://via.placeholder.com/50'\">
                    <span class='candidate-name'>".htmlspecialchars($c['candidate_name_deputy'])."</span>
                </div></td>
                <td class='num'><div class='vote-count'>".number_format($c['vote_count'])."</div></td>
                <td><div class='percentage-bar'>
                    <div class='bar-container'><div class='bar-fill' style='width:{$pct}%'></div></div>
                    <span class='percentage-text'>{$pct}%</span>
                </div></td>
            </tr>";
        }
    }
    echo "</tbody><tfoot><tr>
        <th colspan='4' style='text-align:right;'>Total Votes Cast</th>
        <th class='num' style='font-size:1.2rem;color:#3d6b1f;'>".number_format($totalVotes)."</th>
        <th></th>
    </tr></tfoot>";
    exit;
}
?>
</body>
</html>
