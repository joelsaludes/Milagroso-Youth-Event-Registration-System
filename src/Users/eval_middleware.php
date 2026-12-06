<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Manila');

$currentScript = basename($_SERVER['PHP_SELF'] ?? '');

if (
    $currentScript === 'event_evaluation.php' ||
    $currentScript === 'users_logout.php' ||
    (isset($_GET['action']) && $_GET['action'] === 'logout')
) {
    return;
}

if (!isset($_SESSION['user_id']) || !isset($conn) || !($conn instanceof mysqli)) {
    return;
}

$evalUserId = (int) $_SESSION['user_id'];
if ($evalUserId <= 0) {
    return;
}

$sql = "
    SELECT e.event_id
    FROM attendance a
    INNER JOIN events e ON e.event_id = a.event_id
    WHERE a.user_id = ?
      AND a.attendance_status = 'Present'
      AND e.event_status != 'Cancelled'
      AND NOT EXISTS (
          SELECT 1
          FROM event_evaluations ee
          WHERE ee.event_id = e.event_id
            AND ee.user_id = ?
      )
    ORDER BY e.event_id DESC
    LIMIT 1
";

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("ii", $evalUserId, $evalUserId);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $pendingEventId = (int) $row['event_id'];
        $stmt->close();
        header("Location: event_evaluation.php?event_id=" . $pendingEventId);
        exit();
    }
    $stmt->close();
}