<?php
session_start();
require_once 'functions.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Student') {
    header('Location: login.php');
    exit();
}

require_once 'election_time.php';

// Fetch results – count from votes table (authoritative)
$results    = [];
$totalVotes = 0;
$winner     = null;

if ($hasEnded && !$isOpen) {
    global $conn;
    $stmt = $conn->prepare("
        SELECT  c.party,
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
    $results    = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalVotes = array_sum(array_column($results, 'vote_count'));
    $winner     = !empty($results) && $totalVotes > 0 ? $results[0] : null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Home – MUT Elections</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;background:#f0f2f5;color:#333;line-height:1.6;}
        .content{max-width:1400px;margin:30px auto;padding:0 20px;}
        .welcome-banner{background:linear-gradient(135deg,#2d5016,#3d6b1f);color:#fff;padding:25px;border-radius:12px;margin-bottom:30px;box-shadow:0 4px 15px rgba(45,80,22,.2);}
        .welcome-banner h2{font-size:1.8rem;margin-bottom:10px;}
        .welcome-banner p{font-size:1.1rem;opacity:.95;}
        .welcome-banner .username{font-weight:bold;color:#ffeb3b;}
        .info-section{background:#fff;padding:30px;border-radius:12px;margin-bottom:30px;box-shadow:0 2px 10px rgba(0,0,0,.1);}
        .info-section h2{color:#2d5016;margin-bottom:20px;font-size:1.8rem;}
        .info-section p{margin-bottom:15px;color:#555;}
        .info-section ul{margin-left:25px;color:#555;}
        .info-section li{margin-bottom:10px;padding-left:10px;}
        .info-section li::marker{color:#3d6b1f;}
        .elect-card{background:linear-gradient(135deg,#ffd700,#ffed4e);border:3px solid #ffa000;border-radius:12px;padding:30px;text-align:center;margin-bottom:30px;box-shadow:0 4px 20px rgba(255,215,0,.3);}
        .elect-card h3{font-size:2.5rem;color:#d84315;margin-bottom:10px;}
        .elect-card p{font-size:1.3rem;color:#2d5016;font-weight:600;}
        .results-section{background:#fff;padding:30px;border-radius:12px;margin-bottom:30px;box-shadow:0 2px 10px rgba(0,0,0,.1);}
        .results-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;flex-wrap:wrap;gap:15px;}
        .results-header h2{color:#2d5016;font-size:2rem;display:flex;align-items:center;gap:10px;}
        .print-btn,.view-details-btn{display:inline-flex;align-items:center;gap:8px;padding:12px 25px;background:linear-gradient(135deg,#2d5016,#3d6b1f);color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:1rem;font-weight:600;text-decoration:none;transition:transform .2s,box-shadow .2s;box-shadow:0 4px 10px rgba(45,80,22,.3);}
        .print-btn:hover,.view-details-btn:hover{transform:translateY(-2px);box-shadow:0 6px 15px rgba(45,80,22,.4);}
        .winner-announcement{background:linear-gradient(135deg,#ffd700,#ffed4e);border:3px solid #ffa000;border-radius:12px;padding:30px;margin-bottom:25px;text-align:center;box-shadow:0 4px 20px rgba(255,215,0,.3);}
        .winner-announcement h3{font-size:2rem;color:#d84315;margin-bottom:20px;}
        .winner-details{display:flex;justify-content:center;align-items:center;gap:30px;flex-wrap:wrap;}
        .winner-candidate{text-align:center;}
        .winner-pic{width:100px;height:100px;border-radius:50%;border:4px solid #fff;box-shadow:0 4px 10px rgba(0,0,0,.2);margin-bottom:10px;object-fit:cover;}
        .winner-candidate h4{font-size:1.3rem;color:#2d5016;margin-bottom:5px;}
        .winner-candidate p{color:#555;font-weight:600;}
        .winner-stats{margin-top:20px;font-size:1.2rem;color:#2d5016;font-weight:bold;}
        .quick-results{width:100%;border-collapse:collapse;margin-top:20px;}
        .quick-results th,.quick-results td{padding:12px;text-align:left;border-bottom:1px solid #e0e0e0;}
        .quick-results thead{background:linear-gradient(135deg,#2d5016,#3d6b1f);color:#fff;}
        .quick-results tbody tr:hover{background:#f5f5f5;}
        .quick-results tbody tr:first-child{background:#e8f5e9;font-weight:600;}
        .rank-badge{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:50%;font-weight:bold;}
        .rank-1{background:#ffd700;color:#d84315;}
        .rank-2{background:#c0c0c0;color:#333;}
        .rank-3{background:#cd7f32;color:#fff;}
        .rank-other{background:#e0e0e0;color:#666;}
        .candidate-cell{display:flex;align-items:center;gap:10px;}
        .candidate-pic-small{width:40px;height:40px;border-radius:50%;border:2px solid #3d6b1f;object-fit:cover;}
        .party-badge{display:inline-block;padding:4px 12px;background:#e8f5e9;color:#2d5016;border-radius:15px;font-size:.85rem;font-weight:600;}
        .vote-count{font-weight:bold;color:#3d6b1f;font-size:1.1rem;}
        .voting-status{background:#e3f2fd;border-left:4px solid #2196f3;padding:20px;border-radius:8px;margin-bottom:30px;}
        .voting-status.closed{background:#fff3e0;border-left-color:#ff9800;}
        .voting-status.pending{background:#f3e5f5;border-left-color:#9c27b0;}
        .voting-status h3{color:#1976d2;margin-bottom:10px;display:flex;align-items:center;gap:10px;}
        .voting-status.closed h3{color:#f57c00;}
        .voting-status.pending h3{color:#6a1b9a;}
        @media print{body *{visibility:hidden;}.results-section,.results-section *{visibility:visible;}.results-section{position:absolute;left:0;top:0;width:100%;}.print-btn,.view-details-btn,.header,nav{display:none!important;}.winner-announcement{background:#ffd700!important;-webkit-print-color-adjust:exact;print-color-adjust:exact;}.quick-results thead{background:#2d5016!important;-webkit-print-color-adjust:exact;print-color-adjust:exact;}}
        @media(max-width:768px){.welcome-banner h2{font-size:1.5rem;}.elect-card h3{font-size:2rem;}.results-header{flex-direction:column;align-items:flex-start;}.winner-details{flex-direction:column;}}
    </style>
</head>
<body>
<div class="header">
    <div class="header-top">
        <img src="download (2).jpeg" alt="MUT Logo" class="logo">
        <h1>Muranga University of Technology Election Portal</h1>
    </div>
</div>

<?php include 'student_nav.php'; ?>

<div class="content">
    <!-- Welcome Banner -->
    <div class="welcome-banner">
        <h2><i class="fas fa-user-circle"></i> Welcome, <span class="username"><?php echo htmlspecialchars($_SESSION['username']); ?></span>!</h2>
        <p>Thank you for participating in our democratic process.</p>
    </div>

    <!-- Voting Status -->
    <?php if (!$startTime): ?>
        <div class="voting-status pending">
            <h3><i class="fas fa-calendar-times"></i> Election Not Yet Scheduled</h3>
            <p>The election dates have not been configured yet. Check back later.</p>
        </div>
    <?php elseif (!$hasStarted): ?>
        <div class="voting-status pending">
            <h3><i class="fas fa-clock"></i> Polls Open Soon</h3>
            <p>Voting begins on <strong><?php echo date('l, d F Y \a\t H:i', $startTime); ?></strong>.
               Come back then to cast your vote.</p>
        </div>
    <?php elseif ($isOpen): ?>
        <div class="voting-status">
            <h3><i class="fas fa-vote-yea"></i> Voting is Currently Open</h3>
            <p>Polls close on <strong><?php echo date('l, d F Y \a\t H:i', $endTime); ?></strong>.
               Don't miss your chance – go to <strong>Cast Vote</strong> now!</p>
        </div>
    <?php else: ?>
        <div class="voting-status closed">
            <h3><i class="fas fa-check-circle"></i> Voting Has Closed</h3>
            <p>Polls closed on <strong><?php echo date('l, d F Y \a\t H:i', $endTime); ?></strong>.
               Final results are displayed below.</p>
        </div>
    <?php endif; ?>

    <!-- Final Results (shown only after voting closes) -->
    <?php if ($hasEnded && !empty($results)): ?>
        <div class="results-section">
            <div class="results-header">
                <h2><i class="fas fa-trophy"></i> Final Election Results</h2>
                <div>
                    <button onclick="window.print()" class="print-btn">
                        <i class="fas fa-print"></i> Print Results
                    </button>
                    <a href="results.php" class="view-details-btn">
                        <i class="fas fa-chart-bar"></i> Detailed Results
                    </a>
                </div>
            </div>

            <?php if ($winner): ?>
                <div class="winner-announcement">
                    <h3><i class="fas fa-crown"></i> Election Winner Announced!</h3>
                    <div class="winner-details">
                        <div class="winner-candidate">
                            <img src="<?php echo htmlspecialchars($winner['profile_pic_president']); ?>"
                                 alt="President" class="winner-pic"
                                 onerror="this.src='https://via.placeholder.com/100'">
                            <h4><?php echo htmlspecialchars($winner['candidate_name_president']); ?></h4>
                            <p>President</p>
                        </div>
                        <div style="font-size:2.5rem;color:#2d5016;"><i class="fas fa-handshake"></i></div>
                        <div class="winner-candidate">
                            <img src="<?php echo htmlspecialchars($winner['profile_pic_deputy']); ?>"
                                 alt="Deputy" class="winner-pic"
                                 onerror="this.src='https://via.placeholder.com/100'">
                            <h4><?php echo htmlspecialchars($winner['candidate_name_deputy']); ?></h4>
                            <p>Deputy President</p>
                        </div>
                    </div>
                    <div class="winner-stats">
                        <span class="party-badge" style="font-size:1rem;padding:6px 16px;">
                            <?php echo htmlspecialchars($winner['party']); ?>
                        </span>
                        <br><br>
                        <i class="fas fa-vote-yea"></i>
                        <?php echo number_format($winner['vote_count']); ?> votes
                        (<?php echo round($winner['vote_count'] / $totalVotes * 100, 2); ?>%)
                    </div>
                </div>
            <?php endif; ?>

            <table class="quick-results">
                <thead>
                    <tr>
                        <th style="width:60px;">Rank</th>
                        <th>Party</th>
                        <th>Presidential Candidate</th>
                        <th>Deputy Candidate</th>
                        <th style="width:100px;text-align:center;">Votes</th>
                        <th style="width:80px;text-align:center;">%</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $i => $c):
                        $rank       = $i + 1;
                        $rankClass  = $rank === 1 ? 'rank-1' : ($rank === 2 ? 'rank-2' : ($rank === 3 ? 'rank-3' : 'rank-other'));
                        $percentage = $totalVotes ? round($c['vote_count'] / $totalVotes * 100, 2) : 0;
                    ?>
                        <tr>
                            <td style="text-align:center;"><div class="rank-badge <?php echo $rankClass; ?>"><?php echo $rank; ?></div></td>
                            <td><span class="party-badge"><?php echo htmlspecialchars($c['party']); ?></span></td>
                            <td>
                                <div class="candidate-cell">
                                    <img src="<?php echo htmlspecialchars($c['profile_pic_president']); ?>"
                                         alt="President" class="candidate-pic-small"
                                         onerror="this.src='https://via.placeholder.com/40'">
                                    <span><?php echo htmlspecialchars($c['candidate_name_president']); ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="candidate-cell">
                                    <img src="<?php echo htmlspecialchars($c['profile_pic_deputy']); ?>"
                                         alt="Deputy" class="candidate-pic-small"
                                         onerror="this.src='https://via.placeholder.com/40'">
                                    <span><?php echo htmlspecialchars($c['candidate_name_deputy']); ?></span>
                                </div>
                            </td>
                            <td style="text-align:center;"><span class="vote-count"><?php echo number_format($c['vote_count']); ?></span></td>
                            <td style="text-align:center;font-weight:600;color:#3d6b1f;"><?php echo $percentage; ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background:#f5f5f5;font-weight:bold;">
                        <td colspan="4" style="text-align:right;"><i class="fas fa-calculator"></i> Total Votes Cast</td>
                        <td style="text-align:center;color:#3d6b1f;font-size:1.2rem;"><?php echo number_format($totalVotes); ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>

    <div class="elect-card">
        <h3>Muranga Decides</h3>
        <p>Your vote, your leader, Muranga's future</p>
    </div>

    <div class="info-section">
        <h2>Muranga University of Technology Elections Commission</h2>
        <p>Muranga University of Technology prides itself as the only university in Kenya that allows
           its students to vote online. Our primary goal is to ensure that:</p>
        <ul>
            <li><i class="fas fa-check-circle" style="color:#3d6b1f;"></i> Each student can vote conveniently from home for maximum participation</li>
            <li><i class="fas fa-check-circle" style="color:#3d6b1f;"></i> Each student exercises the one person, one vote principle</li>
            <li><i class="fas fa-check-circle" style="color:#3d6b1f;"></i> Students have the right to field and elect candidates of their choice</li>
            <li><i class="fas fa-check-circle" style="color:#3d6b1f;"></i> Students participate in the running of the University</li>
            <li><i class="fas fa-check-circle" style="color:#3d6b1f;"></i> Prepares students to exercise their democratic duty in general elections</li>
        </ul>
    </div>
</div>
</body>
</html>
