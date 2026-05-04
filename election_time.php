<?php
/**
 * election_time.php
 * Shared helper – fetches the active election window from the DB.
 * Include AFTER db.php / functions.php.
 *
 * Exposes:
 *   $electionName  – string
 *   $startTime     – Unix timestamp (null if not set)
 *   $endTime       – Unix timestamp (null if not set)
 *   $isOpen        – bool: current time is between start and end
 *   $hasStarted    – bool: election has begun
 *   $hasEnded      – bool: election is over
 */

global $conn;

$electionName = 'MUT General Election';
$startTime    = null;
$endTime      = null;
$isOpen       = false;
$hasStarted   = false;
$hasEnded     = false;

try {
    $stmt = $conn->query(
        "SELECT * FROM election_settings WHERE is_active = 1 ORDER BY id DESC LIMIT 1"
    );
    $setting = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($setting) {
        $electionName = $setting['election_name'];
        $startTime    = strtotime($setting['start_datetime']);
        $endTime      = strtotime($setting['end_datetime']);
        $now          = time();

        $hasStarted = $now >= $startTime;
        $hasEnded   = $now > $endTime;
        $isOpen     = $hasStarted && !$hasEnded;
    }
} catch (Exception $e) {
    // Table may not exist yet; fail silently so other pages still load
    $isOpen = false;
}
