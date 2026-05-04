<?php
session_start();
require_once 'functions.php';

// Only admin can access
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'Admin') {
    header('Location: admin_login.php');
    exit();
}

global $conn;
$error   = '';
$success = '';

// Ensure the election_settings table exists
try {
    $conn->exec("
        CREATE TABLE IF NOT EXISTS election_settings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            election_name VARCHAR(255) NOT NULL DEFAULT 'MUT General Election',
            start_datetime DATETIME NOT NULL,
            end_datetime   DATETIME NOT NULL,
            is_active      TINYINT(1) NOT NULL DEFAULT 1,
            created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $electionName = trim(filter_input(INPUT_POST, 'election_name', FILTER_SANITIZE_SPECIAL_CHARS));
    $startRaw     = filter_input(INPUT_POST, 'start_datetime', FILTER_SANITIZE_SPECIAL_CHARS);
    $endRaw       = filter_input(INPUT_POST, 'end_datetime',   FILTER_SANITIZE_SPECIAL_CHARS);

    if (!$electionName || !$startRaw || !$endRaw) {
        $error = 'All fields are required.';
    } elseif (strtotime($startRaw) === false || strtotime($endRaw) === false) {
        $error = 'Invalid date/time format.';
    } elseif (strtotime($endRaw) <= strtotime($startRaw)) {
        $error = 'Closing date/time must be after the opening date/time.';
    } else {
        try {
            // Deactivate any previous settings
            $conn->exec("UPDATE election_settings SET is_active = 0");

            // Insert new active setting
            $stmt = $conn->prepare("
                INSERT INTO election_settings (election_name, start_datetime, end_datetime, is_active)
                VALUES (:name, :start, :end, 1)
            ");
            $stmt->bindValue(':name',  $electionName);
            $stmt->bindValue(':start', date('Y-m-d H:i:s', strtotime($startRaw)));
            $stmt->bindValue(':end',   date('Y-m-d H:i:s', strtotime($endRaw)));
            $stmt->execute();

            $success = 'Election schedule saved successfully. All polls will open and close automatically.';
        } catch (Exception $e) {
            $error = 'Failed to save settings: ' . $e->getMessage();
        }
    }
}

// Fetch current active setting
$current = null;
try {
    $stmt    = $conn->query("SELECT * FROM election_settings WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
    $current = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) { /* table may be empty */ }

// Fetch history
$history = [];
try {
    $stmt    = $conn->query("SELECT * FROM election_settings ORDER BY id DESC LIMIT 10");
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { /* ignore */ }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Election Schedule – Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <style>
        .settings-card {
            background: #fff;
            border-radius: 12px;
            padding: 35px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .settings-card h2 {
            color: #2d5016;
            font-size: 1.7rem;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .settings-card .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 0.95rem;
        }
        .form-group {
            margin-bottom: 22px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #2d5016;
            margin-bottom: 7px;
            font-size: 0.95rem;
        }
        .form-group input[type="text"],
        .form-group input[type="datetime-local"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s;
            box-sizing: border-box;
        }
        .form-group input:focus {
            outline: none;
            border-color: #3d6b1f;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 700px) { .form-row { grid-template-columns: 1fr; } }
        .btn-save {
            background: linear-gradient(135deg, #2d5016, #3d6b1f);
            color: #fff;
            border: none;
            padding: 14px 35px;
            border-radius: 8px;
            font-size: 1.05rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: transform 0.2s, box-shadow 0.2s;
            box-shadow: 0 4px 12px rgba(45,80,22,0.3);
        }
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(45,80,22,0.4);
        }
        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert.success { background: #e8f5e9; color: #2d5016; border-left: 4px solid #4caf50; }
        .alert.error   { background: #ffebee; color: #c62828; border-left: 4px solid #f44336; }
        .current-setting {
            background: linear-gradient(135deg, #e8f5e9, #f1f8e9);
            border: 2px solid #a5d6a7;
            border-radius: 10px;
            padding: 20px 25px;
            margin-bottom: 30px;
        }
        .current-setting h3 {
            color: #2d5016;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .current-setting .info-row {
            display: flex;
            gap: 35px;
            flex-wrap: wrap;
        }
        .current-setting .info-item {
            display: flex;
            flex-direction: column;
        }
        .current-setting .info-item span:first-child {
            font-size: 0.8rem;
            text-transform: uppercase;
            color: #666;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .current-setting .info-item span:last-child {
            font-size: 1.05rem;
            color: #2d5016;
            font-weight: 700;
            margin-top: 3px;
        }
        .status-pill {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .pill-open    { background: #c8e6c9; color: #1b5e20; }
        .pill-closed  { background: #ffcdd2; color: #b71c1c; }
        .pill-pending { background: #fff9c4; color: #f57f17; }
        .history-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.92rem;
        }
        .history-table th {
            background: linear-gradient(135deg, #2d5016, #3d6b1f);
            color: #fff;
            padding: 11px 14px;
            text-align: left;
        }
        .history-table td {
            padding: 11px 14px;
            border-bottom: 1px solid #e0e0e0;
        }
        .history-table tbody tr:hover { background: #f5f5f5; }
    </style>
</head>
<body>
<div class="header">
    <div class="header-top">
        <img src="download (2).jpeg" alt="MUT Logo" class="logo">
        <h1>Muranga University of Technology Election Portal</h1>
    </div>
</div>

<?php include 'admin_nav.php'; ?>

<div class="content">

    <?php if ($error): ?>
        <div class="alert error"><i class="fas fa-times-circle"></i> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <!-- Current Schedule -->
    <?php if ($current): ?>
        <?php
            $now       = time();
            $sTime     = strtotime($current['start_datetime']);
            $eTime     = strtotime($current['end_datetime']);
            $pollOpen  = $now >= $sTime && $now <= $eTime;
            $pollEnded = $now > $eTime;
            $statusLabel = $pollOpen ? 'OPEN' : ($pollEnded ? 'CLOSED' : 'PENDING');
            $statusClass = $pollOpen ? 'pill-open' : ($pollEnded ? 'pill-closed' : 'pill-pending');
        ?>
        <div class="current-setting">
            <h3><i class="fas fa-calendar-check"></i> Active Election Schedule
                <span class="status-pill <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
            </h3>
            <div class="info-row">
                <div class="info-item">
                    <span>Election Name</span>
                    <span><?php echo htmlspecialchars($current['election_name']); ?></span>
                </div>
                <div class="info-item">
                    <span>Polls Open</span>
                    <span><?php echo date('D, d M Y \a\t H:i', $sTime); ?></span>
                </div>
                <div class="info-item">
                    <span>Polls Close</span>
                    <span><?php echo date('D, d M Y \a\t H:i', $eTime); ?></span>
                </div>
                <div class="info-item">
                    <span>Duration</span>
                    <span><?php
                        $diff = $eTime - $sTime;
                        $days = floor($diff / 86400);
                        $hrs  = floor(($diff % 86400) / 3600);
                        $mins = floor(($diff % 3600) / 60);
                        echo ($days ? "{$days}d " : '') . ($hrs ? "{$hrs}h " : '') . "{$mins}m";
                    ?></span>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert error"><i class="fas fa-exclamation-triangle"></i>
            No election schedule is set. Please set the election dates below before students can vote.
        </div>
    <?php endif; ?>

    <!-- Set New Schedule -->
    <div class="settings-card">
        <h2><i class="fas fa-calendar-alt"></i> Set Election Schedule</h2>
        <p class="subtitle">
            Set a new schedule to replace the current one. Polls will open and close automatically
            at the times you specify. Students cannot vote outside this window.
        </p>

        <form method="POST">
            <div class="form-group">
                <label for="election_name"><i class="fas fa-tag"></i> Election Name</label>
                <input type="text" id="election_name" name="election_name" required
                       placeholder="e.g. MUT General Election 2026"
                       value="<?php echo $current ? htmlspecialchars($current['election_name']) : 'MUT General Election'; ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="start_datetime"><i class="fas fa-door-open"></i> Polls Open (Start Date &amp; Time)</label>
                    <input type="datetime-local" id="start_datetime" name="start_datetime" required
                           value="<?php echo $current ? date('Y-m-d\TH:i', strtotime($current['start_datetime'])) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="end_datetime"><i class="fas fa-door-closed"></i> Polls Close (End Date &amp; Time)</label>
                    <input type="datetime-local" id="end_datetime" name="end_datetime" required
                           value="<?php echo $current ? date('Y-m-d\TH:i', strtotime($current['end_datetime'])) : ''; ?>">
                </div>
            </div>

            <button type="submit" class="btn-save">
                <i class="fas fa-save"></i> Save Election Schedule
            </button>
        </form>
    </div>

    <!-- History -->
    <?php if (!empty($history)): ?>
    <div class="settings-card">
        <h2><i class="fas fa-history"></i> Schedule History</h2>
        <p class="subtitle">Previous election schedules (most recent first).</p>
        <table class="history-table">
            <thead>
                <tr>
                    <th>Election Name</th>
                    <th>Polls Open</th>
                    <th>Polls Close</th>
                    <th>Status</th>
                    <th>Set On</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $h):
                    $hs = strtotime($h['start_datetime']);
                    $he = strtotime($h['end_datetime']);
                    $hn = time();
                    $hl = $hn >= $hs && $hn <= $he ? 'OPEN' : ($hn > $he ? 'CLOSED' : 'PENDING');
                    $hc = $hl === 'OPEN' ? 'pill-open' : ($hl === 'CLOSED' ? 'pill-closed' : 'pill-pending');
                    if (!$h['is_active']) { $hl = 'ARCHIVED'; $hc = 'pill-closed'; }
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($h['election_name']); ?></td>
                    <td><?php echo date('d M Y, H:i', $hs); ?></td>
                    <td><?php echo date('d M Y, H:i', $he); ?></td>
                    <td><span class="status-pill <?php echo $hc; ?>"><?php echo $hl; ?></span></td>
                    <td><?php echo date('d M Y, H:i', strtotime($h['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
