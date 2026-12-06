<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../Database/db_connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

$userId = $_SESSION['user_id'] ?? null;
$eventId = isset($_POST['event_id']) ? (int) $_POST['event_id'] : 0;

if (!$userId || $eventId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

$stmt = $conn->prepare("
    UPDATE event_applications
    SET added_to_calendar = 1,
        added_to_calendar_at = COALESCE(added_to_calendar_at, NOW())
    WHERE user_id = ? AND event_id = ?
");
$stmt->bind_param('ii', $userId, $eventId);
$ok = $stmt->execute();
$stmt->close();

echo json_encode(['ok' => $ok]);