<?php
session_start();
require_once 'functions.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Student') {
    header('Location: login.php');
    exit();
}

require_once 'election_time.php';

$error   = '';
$success = '';
$user_id = $_SESSION['user_id'];

global $conn;

// Check if student has already voted
$stmt = $conn->prepare('SELECT id FROM votes WHERE user_id = :user_id LIMIT 1');
$stmt->bindValue(':user_id', $user_id);
$stmt->execute();
$hasVoted = (bool) $stmt->fetch(PDO::FETCH_ASSOC);

// Handle vote submission
if ($isOpen && $_SERVER['REQUEST_METHOD'] === 'POST' && !$hasVoted) {
    if (isset($_POST['candidate_id'])) {
        $candidate_id = filter_input(INPUT_POST, 'candidate_id', FILTER_VALIDATE_INT);
        if ($candidate_id === false || $candidate_id < 1) {
            $error = 'Invalid candidate selection. Please try again.';
        } else {
            try {
                $stmt = $conn->prepare(
                    'INSERT INTO votes (user_id, candidate_id, voted_at) VALUES (:user_id, :candidate_id, NOW())'
                );
                $stmt->bindValue(':user_id',      $user_id);
                $stmt->bindValue(':candidate_id', $candidate_id);
                $stmt->execute();

                $upd = $conn->prepare(
                    'UPDATE candidates SET vote_count = vote_count + 1 WHERE id = :candidate_id'
                );
                $upd->bindValue(':candidate_id', $candidate_id);
                $upd->execute();

                $success  = 'Your vote has been successfully recorded. Thank you for participating!';
                $hasVoted = true;
            } catch (Exception $e) {
                $error = 'Failed to record your vote. Please try again.';
            }
        }
    } else {
        $error = 'Please select a candidate before submitting your vote.';
    }
}

$candidates = [];
if ($isOpen && !$hasVoted) {
    $stmt = $conn->prepare('SELECT * FROM candidates ORDER BY party ASC');
    $stmt->execute();
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote – MUT Election Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="vote.css?v=<?php echo time(); ?>">
    <style>
        .info-box{background:#fff3e0;border-left:4px solid #ff9800;padding:20px 25px;border-radius:8px;margin-bottom:25px;}
        .info-box.closed{background:#ffebee;border-color:#f44336;}
        .info-box.pending{background:#e3f2fd;border-color:#2196f3;}
        .info-box h3{margin-bottom:8px;}
        .info-box.closed h3{color:#c62828;}
        .info-box.pending h3{color:#1565c0;}
    </style>
    <script>
        function selectCard(radio) {
            document.querySelectorAll('.candidate-card').forEach(c => c.classList.remove('selected'));
            radio.closest('.candidate-card').classList.add('selected');
        }
    </script>
</head>
<body>
<div class="header">
    <div class="header-top">
        <img src="download (2).jpeg" alt="logo" class="logo">
        <h1>Muranga University of Technology Election Portal</h1>
    </div>
</div>
<?php include 'student_nav.php'; ?>
<div class="content">
<div class="container">
    <div class="user-info">
        Voting as: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
    </div>

    <?php if (!$startTime): ?>
        <div class="info-box pending">
            <h3><i class="fas fa-info-circle"></i> Election Not Yet Scheduled</h3>
            <p>The election dates have not been configured yet. Please check back later.</p>
        </div>

    <?php elseif (!$hasStarted): ?>
        <div class="info-box pending">
            <h3><i class="fas fa-clock"></i> Voting Has Not Started Yet</h3>
            <p>Polls open on <strong><?php echo date('l, d F Y \a\t H:i', $startTime); ?></strong>.</p>
        </div>

    <?php elseif ($hasEnded): ?>
        <div class="info-box closed">
            <h3><i class="fas fa-lock"></i> Voting Has Closed</h3>
            <p>Polls closed on <strong><?php echo date('l, d F Y \a\t H:i', $endTime); ?></strong>.</p>
            <p>Final results are available on the <a href="student_home.php">home page</a>.</p>
        </div>

    <?php elseif ($hasVoted): ?>
        <?php if ($success): ?>
            <div class="message success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php else: ?>
            <div class="message error"><i class="fas fa-info-circle"></i> You have already cast your vote. Each student may vote only once.</div>
        <?php endif; ?>
        <div style="text-align:center;padding:40px;">
            <h3>Thank you for participating!</h3>
            <p>Results will be available once polls close on <strong><?php echo date('d F Y \a\t H:i', $endTime); ?></strong>.</p>
            <a href="student_home.php" style="display:inline-block;margin-top:20px;padding:12px 28px;background:linear-gradient(135deg,#2d5016,#3d6b1f);color:#fff;border-radius:8px;text-decoration:none;font-weight:600;">
                <i class="fas fa-home"></i> Back to Home
            </a>
        </div>

    <?php else: ?>
        <div style="background:#e8f5e9;border-left:4px solid #4caf50;padding:15px 20px;border-radius:8px;margin-bottom:25px;">
            <strong><i class="fas fa-vote-yea" style="color:#2d5016;"></i> Polls are open!</strong>
            Voting closes on <strong><?php echo date('d F Y \a\t H:i', $endTime); ?></strong>.
        </div>

        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="post" id="voteForm">
            <div class="candidates-grid">
                <?php foreach ($candidates as $candidate): ?>
                    <div class="candidate-card">
                        <input type="radio" name="candidate_id"
                               value="<?php echo (int)$candidate['id']; ?>"
                               id="candidate_<?php echo (int)$candidate['id']; ?>"
                               onchange="selectCard(this)" required>
                        <div class="party-name"><?php echo htmlspecialchars($candidate['party']); ?></div>
                        <div class="candidate-section">
                            <div class="candidate-role">President:</div>
                            <img src="<?php echo htmlspecialchars($candidate['profile_pic_president']); ?>"
                                 alt="President" class="profile-pic"
                                 onerror="this.src='https://via.placeholder.com/120'">
                            <div class="candidate-name"><?php echo htmlspecialchars($candidate['candidate_name_president']); ?></div>
                        </div>
                        <div class="candidate-section">
                            <div class="candidate-role">Deputy President:</div>
                            <img src="<?php echo htmlspecialchars($candidate['profile_pic_deputy']); ?>"
                                 alt="Deputy" class="profile-pic"
                                 onerror="this.src='https://via.placeholder.com/120'">
                            <div class="candidate-name"><?php echo htmlspecialchars($candidate['candidate_name_deputy']); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="submit-section">
                <button type="submit" class="submit-btn"
                    onclick="return confirm('Are you sure you want to submit your vote? This cannot be undone.')">
                    <i class="fas fa-check-circle"></i> Submit Vote
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>
</div>
</body>
</html>
