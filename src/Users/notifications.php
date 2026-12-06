<?php
session_start();
date_default_timezone_set('Asia/Manila');

require_once '../../Database/db_connection.php';
require_once '../system_settings.php';
require_once 'eval_middleware.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['notif_csrf_token'])) {
    $_SESSION['notif_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['notif_csrf_token'];

$userId = (int) $_SESSION['user_id'];

$userEmail = '';
$userCheckStmt = $conn->prepare("SELECT user_id, email FROM users WHERE user_id = ? AND account_status = 'Active' LIMIT 1");
if ($userCheckStmt) {
    $userCheckStmt->bind_param("i", $userId);
    $userCheckStmt->execute();
    $userCheckResult = $userCheckStmt->get_result();
    if ($userRow = $userCheckResult->fetch_assoc()) {
        $userEmail = trim((string)($userRow['email'] ?? ''));
    } else {
        $userCheckStmt->close();
        if (file_exists(__DIR__ . '/users_logout.php')) {
            header("Location: users_logout.php");
        } else {
            session_unset();
            session_destroy();
            header("Location: login.php");
        }
        exit();
    }
    $userCheckStmt->close();
}

function asset_path($path) {
    if (empty($path)) return '';
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return '../../' . ltrim($path, '/');
}

function isAllowedSafeRedirect(string $target): bool {
    if ($target === '' || strpos($target, '://') !== false || strpos($target, '//') === 0) {
        return false;
    }
    return (bool)preg_match('/^[a-zA-Z0-9_\-\.\?\=\&]+$/', $target);
}

function smartTableExists(mysqli $conn, string $tableName): bool {
    $safe = $conn->real_escape_string($tableName);
    $res = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return ($res && $res->num_rows > 0);
}

function smartGetColumns(mysqli $conn, string $tableName): array {
    $cols = [];
    $safe = $conn->real_escape_string($tableName);
    $res = $conn->query("SHOW COLUMNS FROM `{$safe}`");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            if (!empty($row['Field'])) {
                $cols[strtolower((string)$row['Field'])] = (string)$row['Field'];
            }
        }
    }
    return $cols;
}

function smartEnsureNotificationTable(mysqli $conn): array {
    if (!smartTableExists($conn, 'notifications')) {
        $conn->query("
            CREATE TABLE IF NOT EXISTS `notifications` (
                `notification_id` INT AUTO_INCREMENT PRIMARY KEY,
                `event_id` INT NULL,
                `notification_type` VARCHAR(100) NOT NULL DEFAULT 'General',
                `title` VARCHAR(255) NOT NULL,
                `message` TEXT NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY `idx_notif_event` (`event_id`),
                KEY `idx_notif_type_time` (`notification_type`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    if (!smartTableExists($conn, 'notification_recipients')) {
        $conn->query("
            CREATE TABLE IF NOT EXISTS `notification_recipients` (
                `recipient_id` INT AUTO_INCREMENT PRIMARY KEY,
                `notification_id` INT NOT NULL,
                `user_id` INT NOT NULL,
                `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                `read_at` DATETIME NULL,
                UNIQUE KEY `uniq_notif_user` (`notification_id`, `user_id`),
                KEY `idx_user_read` (`user_id`, `is_read`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    $nCols = smartGetColumns($conn, 'notifications');
    if (!isset($nCols['event_id'])) {
        $conn->query("ALTER TABLE `notifications` ADD COLUMN `event_id` INT NULL");
    }

    $nrCols = smartGetColumns($conn, 'notification_recipients');
    if (!isset($nrCols['is_read'])) {
        $conn->query("ALTER TABLE `notification_recipients` ADD COLUMN `is_read` TINYINT(1) NOT NULL DEFAULT 0");
    }
    if (!isset($nrCols['read_at'])) {
        $conn->query("ALTER TABLE `notification_recipients` ADD COLUMN `read_at` DATETIME NULL");
    }

    return [
        'nCols' => smartGetColumns($conn, 'notifications'),
        'nrCols' => smartGetColumns($conn, 'notification_recipients'),
    ];
}

function smartInsertUserNotification(
    mysqli $conn,
    array $schema,
    int $targetUserId,
    ?int $eventId,
    string $type,
    string $title,
    string $message,
    ?string $timestamp = null
): void {
    $nCols = $schema['nCols'];
    $nrCols = $schema['nrCols'];

    $typeCol = $nCols['notification_type'] ?? ($nCols['type'] ?? null);
    $titleCol = $nCols['title'] ?? ($nCols['subject'] ?? null);
    $msgCol = $nCols['message'] ?? ($nCols['body'] ?? ($nCols['content'] ?? null));
    $createdCol = $nCols['created_at'] ?? ($nCols['date_created'] ?? null);
    $eventCol = $nCols['event_id'] ?? null;

    if (!$titleCol || !$msgCol) {
        return;
    }

    $ts = $timestamp ?: date('Y-m-d H:i:s');

    $checkSql = "SELECT n.notification_id FROM `notifications` n
                 JOIN `notification_recipients` nr ON nr.notification_id = n.notification_id
                 WHERE nr.user_id = ? AND n.`{$titleCol}` = ? AND n.`{$msgCol}` = ? LIMIT 1";
    $chk = $conn->prepare($checkSql);
    if ($chk) {
        $chk->bind_param("iss", $targetUserId, $title, $message);
        $chk->execute();
        $exists = ($chk->get_result()->num_rows > 0);
        $chk->close();
        if ($exists) {
            return;
        }
    }

    $cols = [];
    $placeholders = [];
    $types = "";
    $vals = [];

    if ($eventCol && $eventId !== null && $eventId > 0) {
        $cols[] = "`{$eventCol}`";
        $placeholders[] = "?";
        $types .= "i";
        $vals[] = $eventId;
    }
    if ($typeCol) {
        $cols[] = "`{$typeCol}`";
        $placeholders[] = "?";
        $types .= "s";
        $vals[] = $type;
    }
    $cols[] = "`{$titleCol}`";
    $placeholders[] = "?";
    $types .= "s";
    $vals[] = $title;

    $cols[] = "`{$msgCol}`";
    $placeholders[] = "?";
    $types .= "s";
    $vals[] = $message;

    if ($createdCol) {
        $cols[] = "`{$createdCol}`";
        $placeholders[] = "?";
        $types .= "s";
        $vals[] = $ts;
    }

    $insSql = "INSERT INTO `notifications` (" . implode(", ", $cols) . ") VALUES (" . implode(", ", $placeholders) . ")";
    $ins = $conn->prepare($insSql);
    if (!$ins) {
        return;
    }
    $ins->bind_param($types, ...$vals);
    if (!$ins->execute()) {
        $ins->close();
        return;
    }
    $notifId = (int)$ins->insert_id;
    $ins->close();

    if ($notifId <= 0) {
        return;
    }

    $nrUserCol = $nrCols['user_id'] ?? null;
    $nrNotifCol = $nrCols['notification_id'] ?? null;
    $nrReadCol = $nrCols['is_read'] ?? null;

    if ($nrUserCol && $nrNotifCol) {
        if ($nrReadCol) {
            $rec = $conn->prepare("INSERT IGNORE INTO `notification_recipients` (`{$nrNotifCol}`, `{$nrUserCol}`, `{$nrReadCol}`) VALUES (?, ?, 0)");
            if ($rec) {
                $rec->bind_param("ii", $notifId, $targetUserId);
                $rec->execute();
                $rec->close();
            }
        } else {
            $rec = $conn->prepare("INSERT IGNORE INTO `notification_recipients` (`{$nrNotifCol}`, `{$nrUserCol}`) VALUES (?, ?)");
            if ($rec) {
                $rec->bind_param("ii", $notifId, $targetUserId);
                $rec->execute();
                $rec->close();
            }
        }
    }
}

function smartSyncUserActivity(mysqli $conn, array $schema, int $userId, string $userEmail): void {
    if (smartTableExists($conn, 'event_applications')) {
        $appCols = smartGetColumns($conn, 'event_applications');
        $hasEvTable = smartTableExists($conn, 'events');
        $evCols = $hasEvTable ? smartGetColumns($conn, 'events') : [];

        $statusCol = $appCols['application_status'] ?? ($appCols['status'] ?? null);
        $appliedCol = $appCols['applied_at'] ?? ($appCols['created_at'] ?? null);
        $updatedCol = $appCols['updated_at'] ?? ($appCols['reviewed_at'] ?? null);
        $remarksCol = $appCols['admin_remarks'] ?? ($appCols['remarks'] ?? ($appCols['reason'] ?? null));
        $evTitleCol = $evCols['event_title'] ?? ($evCols['title'] ?? null);

        $selectParts = ["ea.event_id"];
        $selectParts[] = $statusCol ? "ea.`{$statusCol}` AS app_status" : "'Pending' AS app_status";
        $selectParts[] = $appliedCol ? "ea.`{$appliedCol}` AS applied_ts" : "NOW() AS applied_ts";
        $selectParts[] = $updatedCol ? "ea.`{$updatedCol}` AS updated_ts" : "NULL AS updated_ts";
        $selectParts[] = $remarksCol ? "ea.`{$remarksCol}` AS admin_note" : "'' AS admin_note";
        $selectParts[] = ($hasEvTable && $evTitleCol) ? "e.`{$evTitleCol}` AS event_title" : "'Community Event' AS event_title";

        $joinSql = $hasEvTable ? "LEFT JOIN `events` e ON e.event_id = ea.event_id" : "";
        $sql = "SELECT " . implode(", ", $selectParts) . " FROM `event_applications` ea {$joinSql} WHERE ea.user_id = ?";
        $st = $conn->prepare($sql);
        if ($st) {
            $st->bind_param("i", $userId);
            $st->execute();
            $res = $st->get_result();
            while ($row = $res->fetch_assoc()) {
                $eid = isset($row['event_id']) ? (int)$row['event_id'] : 0;
                $evTitle = trim((string)($row['event_title'] ?? 'Event'));
                $appStatus = trim((string)($row['app_status'] ?? 'Pending'));
                $appLower = strtolower($appStatus);
                $note = trim((string)($row['admin_note'] ?? ''));
                $ts = !empty($row['updated_ts']) ? (string)$row['updated_ts'] : (!empty($row['applied_ts']) ? (string)$row['applied_ts'] : date('Y-m-d H:i:s'));

                smartInsertUserNotification(
                    $conn,
                    $schema,
                    $userId,
                    $eid > 0 ? $eid : null,
                    'Application Submitted',
                    "Application Submitted: {$evTitle}",
                    "You submitted an application for \"{$evTitle}\". Current status: {$appStatus}.",
                    !empty($row['applied_ts']) ? (string)$row['applied_ts'] : $ts
                );

                if ($appLower === 'approved') {
                    $msg = "Your application for \"{$evTitle}\" was APPROVED by the admin/organization.";
                    if ($note !== '') $msg .= " Note: {$note}";
                    smartInsertUserNotification($conn, $schema, $userId, $eid > 0 ? $eid : null, 'Application Approved', "Approved: {$evTitle}", $msg, $ts);
                } elseif (in_array($appLower, ['rejected', 'disapproved', 'declined'], true)) {
                    $msg = "Your application for \"{$evTitle}\" was {$appStatus} by the admin/organization.";
                    if ($note !== '') $msg .= " Reason: {$note}";
                    smartInsertUserNotification($conn, $schema, $userId, $eid > 0 ? $eid : null, 'Application Declined', "{$appStatus}: {$evTitle}", $msg, $ts);
                } elseif (strpos($appLower, 'cancel') !== false) {
                    $msg = "Your application for \"{$evTitle}\" is marked as {$appStatus}.";
                    if ($note !== '') $msg .= " Details: {$note}";
                    smartInsertUserNotification($conn, $schema, $userId, $eid > 0 ? $eid : null, 'Application Cancelled', "Application Cancelled: {$evTitle}", $msg, $ts);
                }
            }
            $st->close();
        }
    }

    $hasCalTable = smartTableExists($conn, 'calendar_saved_events');
    $hasEvTableForCal = smartTableExists($conn, 'events');
    if ($hasCalTable && $hasEvTableForCal) {
        $calCols = smartGetColumns($conn, 'calendar_saved_events');
        $evCols = smartGetColumns($conn, 'events');
        $evTitleCol = $evCols['event_title'] ?? ($evCols['title'] ?? null);
        $evDateCol = $evCols['event_date'] ?? null;
        $savedAtCol = $calCols['saved_at'] ?? ($calCols['created_at'] ?? null);

        if ($evTitleCol) {
            $sel = [
                "cse.event_id",
                "e.`{$evTitleCol}` AS event_title",
                $evDateCol ? "e.`{$evDateCol}` AS ev_date" : "'' AS ev_date",
                $savedAtCol ? "cse.`{$savedAtCol}` AS saved_ts" : "NOW() AS saved_ts"
            ];
            $calSql = "SELECT " . implode(", ", $sel) . "
                       FROM `calendar_saved_events` cse
                       JOIN `events` e ON e.event_id = cse.event_id
                       WHERE cse.user_id = ?";
            $cst = $conn->prepare($calSql);
            if ($cst) {
                $cst->bind_param("i", $userId);
                $cst->execute();
                $cres = $cst->get_result();
                while ($crow = $cres->fetch_assoc()) {
                    $eid = (int)$crow['event_id'];
                    $evTitle = trim((string)($crow['event_title'] ?? 'Event'));
                    $evDate = trim((string)($crow['ev_date'] ?? ''));
                    $savedTs = !empty($crow['saved_ts']) ? (string)$crow['saved_ts'] : date('Y-m-d H:i:s');
                    $dateText = ($evDate !== '' && strtotime($evDate) !== false) ? ' on ' . date('M j, Y', strtotime($evDate)) : '';

                    smartInsertUserNotification(
                        $conn,
                        $schema,
                        $userId,
                        $eid > 0 ? $eid : null,
                        'Google Calendar',
                        "Added to Google Calendar: {$evTitle}",
                        "You added \"{$evTitle}\"{$dateText} to your Google Calendar.",
                        $savedTs
                    );
                }
                $cst->close();
            }
        }
    }

    if (smartTableExists($conn, 'events')) {
        $evCols = smartGetColumns($conn, 'events');
        $titleCol = $evCols['event_title'] ?? ($evCols['title'] ?? null);
        $evStatusCol = $evCols['event_status'] ?? ($evCols['status'] ?? null);
        $pubCol = $evCols['is_published'] ?? null;
        $dateCol = $evCols['event_date'] ?? null;
        $startCol = $evCols['start_time'] ?? null;
        $locCol = $evCols['location'] ?? ($evCols['venue'] ?? null);
        $updCol = $evCols['updated_at'] ?? null;
        $createdCol = $evCols['created_at'] ?? null;

        if ($titleCol) {
            $hasAppTable = smartTableExists($conn, 'event_applications');
            $appCols = $hasAppTable ? smartGetColumns($conn, 'event_applications') : [];
            $appStatusCol = $appCols['application_status'] ?? ($appCols['status'] ?? null);

            if ($hasAppTable && $appStatusCol) {
                $sel = [
                    "e.event_id",
                    "e.`{$titleCol}` AS event_title",
                    "ea.`{$appStatusCol}` AS my_app_status"
                ];
                $sel[] = $evStatusCol ? "e.`{$evStatusCol}` AS ev_status" : "'Upcoming' AS ev_status";
                $sel[] = $dateCol ? "e.`{$dateCol}` AS ev_date" : "'' AS ev_date";
                $sel[] = $startCol ? "e.`{$startCol}` AS ev_time" : "'' AS ev_time";
                $sel[] = $locCol ? "e.`{$locCol}` AS ev_loc" : "'' AS ev_loc";
                $sel[] = $updCol ? "e.`{$updCol}` AS ev_updated" : "NOW() AS ev_updated";

                $evSql = "SELECT " . implode(", ", $sel) . "
                          FROM `event_applications` ea
                          JOIN `events` e ON e.event_id = ea.event_id
                          WHERE ea.user_id = ?";
                $est = $conn->prepare($evSql);
                if ($est) {
                    $est->bind_param("i", $userId);
                    $est->execute();
                    $eres = $est->get_result();
                    while ($erow = $eres->fetch_assoc()) {
                        $eid = (int)$erow['event_id'];
                        $evTitle = trim((string)($erow['event_title'] ?? 'Event'));
                        $evStatus = trim((string)($erow['ev_status'] ?? ''));
                        $myAppStatus = strtolower(trim((string)($erow['my_app_status'] ?? '')));
                        $evDate = trim((string)($erow['ev_date'] ?? ''));
                        $evTime = trim((string)($erow['ev_time'] ?? ''));
                        $evLoc = trim((string)($erow['ev_loc'] ?? ''));
                        $ts = !empty($erow['ev_updated']) ? (string)$erow['ev_updated'] : date('Y-m-d H:i:s');

                        $detailsSummary = "Open Event Details for the latest schedule, venue, and updates.";
                        $parts = [];
                        if ($evDate !== '') $parts[] = "Date: " . date('M j, Y', strtotime($evDate));
                        if ($evTime !== '') $parts[] = "Time: " . date('g:i A', strtotime($evTime));
                        if ($evLoc !== '') $parts[] = "Venue: {$evLoc}";
                        if (!empty($parts)) {
                            $detailsSummary = implode(" • ", $parts) . ". Open Event Details to review full changes.";
                        }

                        if (strtolower($evStatus) === 'cancelled' && $myAppStatus === 'approved') {
                            smartInsertUserNotification(
                                $conn,
                                $schema,
                                $userId,
                                $eid,
                                'Event Cancelled',
                                "Event Cancelled: {$evTitle}",
                                "Notice for approved participants: \"{$evTitle}\" has been cancelled. Open Event Details for full information.",
                                $ts
                            );
                        } elseif ($updCol && !empty($erow['ev_updated']) && strtolower($evStatus) !== 'cancelled') {
                            smartInsertUserNotification(
                                $conn,
                                $schema,
                                $userId,
                                $eid,
                                'Event Updated',
                                "Event Updated: {$evTitle}",
                                "Information for \"{$evTitle}\" was updated. {$detailsSummary}",
                                $ts
                            );
                        }
                    }
                    $est->close();
                }
            }

            if ($pubCol) {
                $pubSql = "SELECT event_id, `{$titleCol}` AS event_title" .
                          ($dateCol ? ", `{$dateCol}` AS ev_date" : ", '' AS ev_date") .
                          ($locCol ? ", `{$locCol}` AS ev_loc" : ", '' AS ev_loc") .
                          ($createdCol ? ", `{$createdCol}` AS ev_created" : ", NOW() AS ev_created") .
                          " FROM `events` WHERE `{$pubCol}` = 1 ORDER BY event_id DESC LIMIT 10";
                $pst = $conn->prepare($pubSql);
                if ($pst) {
                    $pst->execute();
                    $pres = $pst->get_result();
                    while ($prow = $pres->fetch_assoc()) {
                        $eid = (int)$prow['event_id'];
                        $evTitle = trim((string)($prow['event_title'] ?? 'Event'));
                        $evDate = trim((string)($prow['ev_date'] ?? ''));
                        $evLoc = trim((string)($prow['ev_loc'] ?? ''));
                        $evCreated = !empty($prow['ev_created']) ? (string)$prow['ev_created'] : date('Y-m-d H:i:s');
                        $info = "Published event available to view.";
                        if ($evDate !== '' || $evLoc !== '') {
                            $info = "Published event" . ($evDate !== '' ? " on " . date('M j, Y', strtotime($evDate)) : "") . ($evLoc !== '' ? " at {$evLoc}" : "") . ". Open Event Details to check slots.";
                        }
                        smartInsertUserNotification(
                            $conn,
                            $schema,
                            $userId,
                            $eid,
                            'New Event',
                            "Published Event: {$evTitle}",
                            $info,
                            $evCreated
                        );
                    }
                    $pst->close();
                }
            }
        }
    }

    if ($userEmail !== '' && smartTableExists($conn, 'email_logs')) {
        $elCols = smartGetColumns($conn, 'email_logs');
        $recipCol = $elCols['recipient_email'] ?? ($elCols['to_email'] ?? ($elCols['email'] ?? null));
        $subjCol = $elCols['subject'] ?? ($elCols['title'] ?? null);
        $msgCol = $elCols['message'] ?? ($elCols['body'] ?? null);
        $typeCol = $elCols['email_type'] ?? ($elCols['type'] ?? null);
        $evCol = $elCols['event_id'] ?? null;
        $sentCol = $elCols['sent_at'] ?? ($elCols['created_at'] ?? null);

        if ($recipCol && ($subjCol || $msgCol)) {
            $sel = [];
            $sel[] = $subjCol ? "`{$subjCol}` AS mail_subj" : "'Email Update' AS mail_subj";
            $sel[] = $msgCol ? "`{$msgCol}` AS mail_msg" : "'' AS mail_msg";
            $sel[] = $typeCol ? "`{$typeCol}` AS mail_type" : "'Email Sent' AS mail_type";
            $sel[] = $evCol ? "`{$evCol}` AS mail_event_id" : "NULL AS mail_event_id";
            $sel[] = $sentCol ? "`{$sentCol}` AS mail_ts" : "NOW() AS mail_ts";

            $mailSql = "SELECT " . implode(", ", $sel) . " FROM `email_logs` WHERE LOWER(`{$recipCol}`) = LOWER(?)";
            if ($sentCol) {
                $mailSql .= " ORDER BY `{$sentCol}` DESC LIMIT 25";
            } else {
                $mailSql .= " LIMIT 25";
            }

            $mst = $conn->prepare($mailSql);
            if ($mst) {
                $mst->bind_param("s", $userEmail);
                $mst->execute();
                $mres = $mst->get_result();
                while ($mrow = $mres->fetch_assoc()) {
                    $mSubj = trim((string)($mrow['mail_subj'] ?? 'Email Notification'));
                    $mBody = trim((string)($mrow['mail_msg'] ?? ''));
                    $mType = trim((string)($mrow['mail_type'] ?? 'Email Sent'));
                    $mEvId = isset($mrow['mail_event_id']) && (int)$mrow['mail_event_id'] > 0 ? (int)$mrow['mail_event_id'] : null;
                    $mTs = !empty($mrow['mail_ts']) ? (string)$mrow['mail_ts'] : date('Y-m-d H:i:s');

                    $shortBody = $mBody !== '' ? (mb_strlen($mBody) > 220 ? mb_substr($mBody, 0, 217) . '...' : $mBody) : 'An official email was sent to your registered email address.';

                    smartInsertUserNotification(
                        $conn,
                        $schema,
                        $userId,
                        $mEvId,
                        'Email Sent',
                        "Email Sent: {$mSubj}",
                        "[{$mType}] {$shortBody}",
                        $mTs
                    );
                }
                $mst->close();
            }
        }
    }
}

$schema = smartEnsureNotificationTable($conn);
smartSyncUserActivity($conn, $schema, $userId, $userEmail);

$nCols = $schema['nCols'];
$nrCols = $schema['nrCols'];

$idCol = $nCols['notification_id'] ?? 'notification_id';
$eventIdCol = $nCols['event_id'] ?? null;
$typeCol = $nCols['notification_type'] ?? ($nCols['type'] ?? 'notification_type');
$titleCol = $nCols['title'] ?? ($nCols['subject'] ?? 'title');
$msgCol = $nCols['message'] ?? ($nCols['body'] ?? 'message');
$createdCol = $nCols['created_at'] ?? 'created_at';

$nrNotifCol = $nrCols['notification_id'] ?? 'notification_id';
$nrUserCol = $nrCols['user_id'] ?? 'user_id';
$nrReadCol = $nrCols['is_read'] ?? 'is_read';
$nrReadAtCol = $nrCols['read_at'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $postedToken = (string)($_POST['csrf_token'] ?? '');
    $isAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_POST['ajax']) && $_POST['ajax'] === '1');

    if (!hash_equals($csrfToken, $postedToken)) {
        if ($isAjax) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => 'Invalid request token.']);
            exit();
        }
        header("Location: notifications.php");
        exit();
    }

    if ($_POST['action'] === 'mark_all_read') {
        $setSql = "`{$nrReadCol}` = 1" . ($nrReadAtCol ? ", `{$nrReadAtCol}` = NOW()" : "");
        $upStmt = $conn->prepare("UPDATE `notification_recipients` SET {$setSql} WHERE `{$nrUserCol}` = ? AND `{$nrReadCol}` = 0");
        $updatedCount = 0;
        if ($upStmt) {
            $upStmt->bind_param("i", $userId);
            if ($upStmt->execute()) {
                $updatedCount = (int)$upStmt->affected_rows;
            }
            $upStmt->close();
        }
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'updated' => $updatedCount, 'unread' => 0]);
            exit();
        }
        header("Location: notifications.php");
        exit();
    }

    if ($_POST['action'] === 'mark_one_read') {
        $targetNotifId = isset($_POST['notification_id']) ? (int)$_POST['notification_id'] : 0;
        if ($targetNotifId > 0) {
            $setSql = "`{$nrReadCol}` = 1" . ($nrReadAtCol ? ", `{$nrReadAtCol}` = NOW()" : "");
            $oneStmt = $conn->prepare("UPDATE `notification_recipients` SET {$setSql} WHERE `{$nrUserCol}` = ? AND `{$nrNotifCol}` = ?");
            if ($oneStmt) {
                $oneStmt->bind_param("ii", $userId, $targetNotifId);
                $oneStmt->execute();
                $oneStmt->close();
            }
        }
        if ($isAjax) {
            $cntStmt = $conn->prepare("SELECT COUNT(*) AS unread FROM `notification_recipients` WHERE `{$nrUserCol}` = ? AND `{$nrReadCol}` = 0");
            $remUnread = 0;
            if ($cntStmt) {
                $cntStmt->bind_param("i", $userId);
                $cntStmt->execute();
                if ($r = $cntStmt->get_result()->fetch_assoc()) {
                    $remUnread = (int)$r['unread'];
                }
                $cntStmt->close();
            }
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'unread' => $remUnread]);
            exit();
        }
        $redirectTarget = trim((string)($_POST['redirect'] ?? ''));
        if (isAllowedSafeRedirect($redirectTarget)) {
            header("Location: " . $redirectTarget);
            exit();
        }
        header("Location: notifications.php");
        exit();
    }
}

$filter = (isset($_GET['filter']) && $_GET['filter'] === 'unread') ? 'unread' : 'all';

function detectSoftTheme(string $rawType, string $title, string $message): string {
    $t = strtolower(trim($rawType));
    $h = strtolower($title . ' ' . $message);

    if (strpos($h, 'cancel') !== false || strpos($t, 'declin') !== false || strpos($t, 'reject') !== false || strpos($t, 'disapprov') !== false) {
        return 'coral';
    }
    if (strpos($t, 'approv') !== false || strpos($h, 'approved') !== false) {
        return 'sage';
    }
    if (strpos($t, 'calendar') !== false || strpos($h, 'google calendar') !== false) {
        return 'sage';
    }
    if (strpos($t, 'email') !== false || strpos($h, 'email sent') !== false) {
        return 'ochre';
    }
    if (strpos($t, 'updat') !== false || strpos($t, 'edit') !== false || strpos($t, 'announc') !== false || strpos($h, 'updated') !== false || strpos($h, 'edited') !== false) {
        return 'sand';
    }
    if (strpos($t, 'remind') !== false) {
        return 'apricot';
    }
    return 'slate';
}

function resolveSmartEventId(mysqli $conn, ?int $directEventId, string $title, string $message): ?int {
    if ($directEventId !== null && $directEventId > 0) {
        return $directEventId;
    }
    if (!smartTableExists($conn, 'events')) {
        return null;
    }
    $evCols = smartGetColumns($conn, 'events');
    $evTitleCol = $evCols['event_title'] ?? ($evCols['title'] ?? null);
    if (!$evTitleCol) {
        return null;
    }

    $res = $conn->query("SELECT event_id, `{$evTitleCol}` AS ev_title FROM `events`");
    if ($res) {
        $text = strtolower($title . ' ' . $message);
        while ($row = $res->fetch_assoc()) {
            $evName = trim((string)($row['ev_title'] ?? ''));
            if ($evName !== '' && mb_strlen($evName) >= 4 && strpos($text, strtolower($evName)) !== false) {
                return (int)$row['event_id'];
            }
        }
    }
    return null;
}

function normalizeDisplayTitle(string $rawType, string $title, string $message): string {
    $cleanTitle = trim($title);
    $lowerTitle = strtolower($cleanTitle);
    $lowerType = strtolower(trim($rawType));
    $lowerMsg = strtolower($message);

    if (
        strpos($lowerType, 'submi') !== false ||
        strpos($lowerTitle, 'application submitted') !== false ||
        strpos($lowerMsg, 'has been submitted') !== false ||
        strpos($lowerMsg, 'submitted an application') !== false
    ) {
        if (preg_match('/"([^"]+)"/', $message, $m)) {
            return 'Application Submitted: ' . trim($m[1]);
        }
        if (preg_match('/for\s+(.+?)\s+(?:has been submitted|is waiting)/i', $message, $m)) {
            return 'Application Submitted: ' . trim($m[1]);
        }
        return 'Application Submitted';
    }

    return $cleanTitle !== '' ? $cleanTitle : 'Notification';
}

function classifyTimeGroup(?string $createdAt): string {
    if (empty($createdAt)) {
        return 'Earlier';
    }
    $ts = strtotime($createdAt);
    if ($ts === false) {
        return 'Earlier';
    }
    $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
    $todayStart = (clone $now)->setTime(0, 0, 0)->getTimestamp();
    $yesterdayStart = $todayStart - 86400;
    $weekStart = $todayStart - (6 * 86400);

    if ($ts >= $todayStart) {
        return 'New Today';
    }
    if ($ts >= $yesterdayStart) {
        return 'Yesterday';
    }
    if ($ts >= $weekStart) {
        return 'Earlier This Week';
    }
    return 'Earlier';
}

$selectCols = [
    "n.`{$idCol}` AS notification_id",
    "n.`{$typeCol}` AS notification_type",
    "n.`{$titleCol}` AS title",
    "n.`{$msgCol}` AS message",
    "n.`{$createdCol}` AS created_at",
    "nr.`{$nrReadCol}` AS is_read"
];
$selectCols[] = $eventIdCol ? "n.`{$eventIdCol}` AS event_id" : "NULL AS event_id";

$sql = "SELECT " . implode(", ", $selectCols) . "
        FROM `notifications` n
        JOIN `notification_recipients` nr ON nr.`{$nrNotifCol}` = n.`{$idCol}`
        WHERE nr.`{$nrUserCol}` = ?
        ORDER BY n.`{$createdCol}` DESC, n.`{$idCol}` DESC";

$stmt = $conn->prepare($sql);
$allFetched = [];
$unreadNotifCount = 0;

if ($stmt) {
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $seenSubmissionKeys = [];

    while ($row = $res->fetch_assoc()) {
        $isUnread = ((int)($row['is_read'] ?? 0) === 0);
        $rawType = (string)($row['notification_type'] ?? 'General');
        $rawTitle = (string)($row['title'] ?? 'Notification');
        $message = (string)($row['message'] ?? '');
        $displayTitle = normalizeDisplayTitle($rawType, $rawTitle, $message);
        $resolvedEvId = resolveSmartEventId($conn, isset($row['event_id']) && $row['event_id'] !== null ? (int)$row['event_id'] : null, $rawTitle . ' ' . $displayTitle, $message);

        $isSubmission = (
            strpos(strtolower($rawType), 'submi') !== false ||
            strpos(strtolower($displayTitle), 'application submitted') !== false
        );
        if ($isSubmission) {
            $subKey = 'sub_' . ($resolvedEvId !== null && $resolvedEvId > 0 ? 'ev_' . $resolvedEvId : md5(strtolower($displayTitle)));
            if (isset($seenSubmissionKeys[$subKey])) {
                continue;
            }
            $seenSubmissionKeys[$subKey] = true;
        }

        $theme = detectSoftTheme($rawType, $displayTitle . ' ' . $rawTitle, $message);
        $createdRaw = (string)($row['created_at'] ?? '');

        $row['display_title'] = $displayTitle;
        $row['theme'] = $theme;
        $row['resolved_event_id'] = $resolvedEvId;
        $row['time_group'] = classifyTimeGroup($createdRaw);
        $row['sort_ts'] = $createdRaw !== '' ? (strtotime($createdRaw) ?: 0) : 0;
        $allFetched[] = $row;

        if ($isUnread) {
            $unreadNotifCount++;
        }
    }
    $stmt->close();
}

usort($allFetched, function ($a, $b) {
    $cmp = ($b['sort_ts'] ?? 0) <=> ($a['sort_ts'] ?? 0);
    if ($cmp !== 0) {
        return $cmp;
    }
    return ((int)($b['notification_id'] ?? 0)) <=> ((int)($a['notification_id'] ?? 0));
});

$notifications = ($filter === 'unread')
    ? array_values(array_filter($allFetched, fn($item) => ((int)($item['is_read'] ?? 0) === 0)))
    : $allFetched;

$pageSize = 8;
$totalFilteredCount = count($notifications);
$initialNotifications = array_slice($notifications, 0, $pageSize);
$remainingCount = max(0, $totalFilteredCount - count($initialNotifications));

$groupedNotifications = [];
foreach ($initialNotifications as $item) {
    $grp = (string)($item['time_group'] ?? 'Earlier');
    if (!isset($groupedNotifications[$grp])) {
        $groupedNotifications[$grp] = [];
    }
    $groupedNotifications[$grp][] = $item;
}

$systemLogo = asset_path(setting('system_logo'));
$favicon = asset_path(setting('favicon'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | <?= setting_html('system_name') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (!empty($favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="../../CSS/Users/notifications.css">
    <style>
        .notif-page-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .btn-mark-all-read {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 8px !important;
            white-space: nowrap !important;
            flex-shrink: 0 !important;
            padding: 10px 18px !important;
            border-radius: 999px !important;
            border: 1px solid #fed7aa !important;
            background: #ffffff !important;
            color: #c2410c !important;
            font-size: 0.85rem !important;
            font-weight: 800 !important;
            line-height: 1 !important;
            cursor: pointer !important;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05) !important;
            transition: all 0.16s ease !important;
        }
        .btn-mark-all-read:hover:not(:disabled) {
            background: #ea580c !important;
            border-color: #ea580c !important;
            color: #ffffff !important;
        }
        .btn-mark-all-read:disabled {
            opacity: 0.55 !important;
            cursor: default !important;
        }

        .fb-style-switchbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }
        .fb-two-pills {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .fb-pill-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 18px;
            border-radius: 999px;
            text-decoration: none;
            font-size: 0.86rem;
            font-weight: 800;
            background: #fff7ed;
            color: #334155;
            border: 1px solid #fed7aa;
            transition: all 0.16s ease;
        }
        .fb-pill-btn:hover {
            background: #ffedd5;
            color: #c2410c;
        }
        .fb-pill-btn.active {
            background: #ea580c;
            border-color: #ea580c;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.24);
        }
        .fb-pill-count {
            padding: 1px 8px;
            border-radius: 999px;
            font-size: 0.74rem;
            background: rgba(15, 23, 42, 0.08);
        }
        .fb-pill-btn.active .fb-pill-count {
            background: rgba(255, 255, 255, 0.24);
            color: #ffffff;
        }
        .fb-sort-hint {
            font-size: 0.78rem;
            font-weight: 700;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .fb-group-block {
            margin-bottom: 18px;
        }
        .fb-group-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.82rem;
            font-weight: 800;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: #475569;
            margin: 0 0 10px 4px;
        }
        .fb-group-count {
            font-size: 0.72rem;
            font-weight: 700;
            color: #64748b;
            text-transform: none;
            letter-spacing: 0;
        }

        .fb-feed-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 16px;
            border-radius: 16px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            margin-bottom: 10px;
            transition: background 0.16s ease, transform 0.16s ease, border-color 0.16s ease;
        }
        .fb-feed-card:hover {
            background: #fafaf9;
            transform: translateY(-1px);
        }
        .fb-feed-card.is-unread {
            background: #fffbf5;
            border-color: #fdba74;
        }
        .fb-feed-card.is-unread:hover {
            background: #fff7ed;
        }
        .fb-feed-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            flex: 1;
        }
        .fb-avatar-badge {
            position: relative;
            width: 50px;
            height: 50px;
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.12rem;
            color: #ffffff;
            flex-shrink: 0;
        }
        .fb-avatar-badge.sage { background: linear-gradient(135deg, #4d7c6f, #3b6358); }
        .fb-avatar-badge.coral { background: linear-gradient(135deg, #c95b48, #a64434); }
        .fb-avatar-badge.ochre { background: linear-gradient(135deg, #c27838, #9e5d24); }
        .fb-avatar-badge.sand { background: linear-gradient(135deg, #b5895a, #8f683f); }
        .fb-avatar-badge.apricot { background: linear-gradient(135deg, #d97736, #b45d24); }
        .fb-avatar-badge.slate { background: linear-gradient(135deg, #475569, #334155); }

        .fb-mini-corner {
            position: absolute;
            right: -2px;
            bottom: -2px;
            width: 20px;
            height: 20px;
            border-radius: 999px;
            background: #ffffff;
            color: #334155;
            border: 2px solid #ffffff;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.14);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.6rem;
        }
        .fb-feed-content {
            min-width: 0;
            flex: 1;
        }
        .fb-feed-title {
            margin: 0 0 3px;
            font-size: 0.94rem;
            font-weight: 800;
            color: #1e293b;
        }
        .fb-feed-msg {
            margin: 0 0 6px;
            font-size: 0.84rem;
            line-height: 1.45;
            color: #475569;
        }
        .fb-feed-sub {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .fb-time-label.unread-time {
            color: #c2410c;
        }
        .fb-time-label.read-time {
            color: #64748b;
        }
        .fb-tag-chip {
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 800;
        }
        .fb-tag-chip.sage { background: #e6f0ec; color: #2f5248; }
        .fb-tag-chip.coral { background: #fbeae6; color: #963b2c; }
        .fb-tag-chip.ochre { background: #f9eee3; color: #8c521e; }
        .fb-tag-chip.sand { background: #f4ede4; color: #755432; }
        .fb-tag-chip.apricot { background: #ffedd5; color: #9a3412; }
        .fb-tag-chip.slate { background: #f1f5f9; color: #334155; }

        .fb-feed-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        .fb-open-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 13px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 0.78rem;
            font-weight: 800;
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fed7aa;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .fb-open-btn:hover {
            background: #ea580c;
            border-color: #ea580c;
            color: #ffffff;
        }
        .fb-unread-dot {
            width: 11px;
            height: 11px;
            border-radius: 999px;
            background: #ea580c;
            flex-shrink: 0;
        }

        .fb-show-more-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            margin-top: 16px;
            margin-bottom: 24px;
        }
        .fb-show-more-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 22px;
            border-radius: 999px;
            border: 1px solid #fed7aa;
            background: #ffffff;
            color: #c2410c;
            font-size: 0.85rem;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
            transition: all 0.16s ease;
        }
        .fb-show-more-btn:hover {
            background: #ea580c;
            border-color: #ea580c;
            color: #ffffff;
        }
        .fb-show-more-meta {
            font-size: 0.76rem;
            font-weight: 700;
            color: #64748b;
        }

        @media (max-width: 640px) {
            .fb-feed-card {
                flex-direction: column;
                align-items: stretch;
            }
            .fb-feed-right {
                justify-content: flex-end;
            }
        }
    </style>
</head>
<body>
    <header class="main-header">
        <div class="logo-section">
            <a href="home.php" class="logo-brand-link">
                <?php if (!empty($systemLogo)): ?>
                    <img src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" class="site-logo">
                <?php endif; ?>
                <div class="logo-text-group">
                    <span class="logo-stacked"><strong><?= strtoupper(setting_html('system_short_name')) ?></strong></span>
                    <span class="logo-divider">|</span>
                    <span class="logo-subtitle">Event Registration System</span>
                </div>
            </a>
        </div>
        <div class="header-right-actions">
            <a href="notifications.php" class="notification-bell-btn">
                <i class="fa-solid fa-bell"></i>
                <span class="notification-badge" id="headerBellBadge" style="<?= $unreadNotifCount > 0 ? '' : 'display:none;' ?>"><?= $unreadNotifCount ?></span>
            </a>
        </div>
    </header>

    <main class="main-notif-container">
        <div class="notif-page-header-row">
            <div>
                <h1>Notifications</h1>
                <p>Submissions, admin decisions, published events, approved-participant cancellations, Google Calendar saves, and sent emails.</p>
            </div>
            <form method="POST" action="notifications.php" id="markAllReadForm" style="margin:0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn-mark-all-read" id="markAllReadBtn" <?= $unreadNotifCount === 0 ? 'disabled' : '' ?>>
                    <i class="fa-solid fa-check-double"></i>
                    <span>Mark all as read</span>
                </button>
            </form>
        </div>

        <div class="fb-style-switchbar">
            <div class="fb-two-pills">
                <a href="notifications.php?filter=all" class="fb-pill-btn <?= $filter === 'all' ? 'active' : '' ?>">
                    All <span class="fb-pill-count"><?= count($allFetched) ?></span>
                </a>
                <a href="notifications.php?filter=unread" class="fb-pill-btn <?= $filter === 'unread' ? 'active' : '' ?>">
                    Unread <span class="fb-pill-count" id="unreadPillCount"><?= $unreadNotifCount ?></span>
                </a>
            </div>
            <span class="fb-sort-hint"><i class="fa-solid fa-arrow-down-short-wide"></i> Newest first</span>
        </div>

        <div class="notifications-list-wrapper" id="notificationsListWrapper">
            <?php if (!empty($groupedNotifications)): ?>
                <?php foreach ($groupedNotifications as $groupLabel => $groupItems): ?>
                    <section class="fb-group-block" data-group-label="<?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="fb-group-heading">
                            <span><?= htmlspecialchars($groupLabel, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="fb-group-count"><?= count($groupItems) ?></span>
                        </div>
                        <?php foreach ($groupItems as $n): ?>
                            <?php
                                $notifId = (int)$n['notification_id'];
                                $isUnread = ((int)($n['is_read'] ?? 0) === 0);
                                $theme = (string)($n['theme'] ?? 'slate');
                                $rawType = (string)($n['notification_type'] ?? 'General');
                                $displayTitle = (string)($n['display_title'] ?? $n['title'] ?? 'Notification');
                                $evId = isset($n['resolved_event_id']) && (int)$n['resolved_event_id'] > 0 ? (int)$n['resolved_event_id'] : null;

                                $hasActionButton = false;
                                $destinationUrl = '';
                                $actionLabel = '';
                                $actionIcon = '';

                                if ($evId !== null) {
                                    $hasActionButton = true;
                                    $destinationUrl = 'event-details.php?id=' . $evId;
                                    $actionLabel = 'Event Details';
                                    $actionIcon = 'fa-arrow-up-right-from-square';
                                } elseif (strtolower($rawType) === 'certificate') {
                                    $hasActionButton = true;
                                    $destinationUrl = 'badges.php';
                                    $actionLabel = 'Badges';
                                    $actionIcon = 'fa-award';
                                } elseif ($isUnread) {
                                    $hasActionButton = true;
                                    $destinationUrl = '';
                                    $actionLabel = 'Mark Read';
                                    $actionIcon = 'fa-check';
                                }

                                $mainIcon = 'fa-bell';
                                $cornerIcon = 'fa-bolt';
                                if ($theme === 'sage') {
                                    $mainIcon = (strpos(strtolower($rawType), 'calendar') !== false) ? 'fa-calendar-check' : 'fa-circle-check';
                                    $cornerIcon = 'fa-check';
                                } elseif ($theme === 'coral') {
                                    $mainIcon = 'fa-ban';
                                    $cornerIcon = 'fa-exclamation';
                                } elseif ($theme === 'ochre') {
                                    $mainIcon = 'fa-envelope';
                                    $cornerIcon = 'fa-paper-plane';
                                } elseif ($theme === 'sand') {
                                    $mainIcon = 'fa-pen-to-square';
                                    $cornerIcon = 'fa-rotate';
                                } elseif ($theme === 'apricot') {
                                    $mainIcon = 'fa-clock';
                                    $cornerIcon = 'fa-bell';
                                }
                            ?>
                            <article class="fb-feed-card <?= $isUnread ? 'is-unread' : '' ?>" data-notif-id="<?= $notifId ?>">
                                <div class="fb-feed-left">
                                    <div class="fb-avatar-badge <?= htmlspecialchars($theme) ?>">
                                        <i class="fa-solid <?= $mainIcon ?>"></i>
                                        <span class="fb-mini-corner"><i class="fa-solid <?= $cornerIcon ?>"></i></span>
                                    </div>
                                    <div class="fb-feed-content">
                                        <h3 class="fb-feed-title"><?= htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8') ?></h3>
                                        <p class="fb-feed-msg"><?= htmlspecialchars((string)$n['message'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <div class="fb-feed-sub">
                                            <span class="fb-time-label <?= $isUnread ? 'unread-time' : 'read-time' ?>">
                                                <?= !empty($n['created_at']) ? date('M d, Y · g:i A', strtotime((string)$n['created_at'])) : 'Just now' ?>
                                            </span>
                                            <span class="fb-tag-chip <?= htmlspecialchars($theme) ?>">
                                                <?= htmlspecialchars($rawType, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="fb-feed-right">
                                    <?php if ($hasActionButton): ?>
                                        <button type="button"
                                                class="fb-open-btn js-notif-action-btn"
                                                data-notif-id="<?= $notifId ?>"
                                                data-redirect="<?= htmlspecialchars($destinationUrl, ENT_QUOTES, 'UTF-8') ?>"
                                                data-mode="<?= $destinationUrl !== '' ? 'navigate' : 'mark_only' ?>">
                                            <i class="fa-solid <?= $actionIcon ?>"></i> <?= htmlspecialchars($actionLabel) ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($isUnread): ?>
                                        <span class="fb-unread-dot" title="Unread"></span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state-card">
                    <i class="fa-regular fa-bell-slash"></i>
                    <h3>No Notifications</h3>
                    <p>You are all caught up right now.</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($remainingCount > 0): ?>
            <div class="fb-show-more-wrap" id="showMoreWrap">
                <button type="button" class="fb-show-more-btn" id="showMoreBtn">
                    <i class="fa-solid fa-chevron-down"></i>
                    <span>Show more</span>
                </button>
                <span class="fb-show-more-meta" id="showMoreMeta">
                    Showing <?= count($initialNotifications) ?> of <?= $totalFilteredCount ?> notifications
                </span>
            </div>
        <?php endif; ?>
    </main>

    <nav class="user-bottom-nav">
        <a href="home.php" class="nav-item">
            <i class="fa-solid fa-house"></i>
            <span>Home</span>
        </a>
        <a href="events.php" class="nav-item">
            <i class="fa-solid fa-calendar-days"></i>
            <span>Events</span>
        </a>
        <a href="badges.php" class="nav-item">
            <i class="fa-solid fa-award"></i>
            <span>Badges</span>
        </a>
        <a href="notifications.php" class="nav-item active">
            <i class="fa-solid fa-bell"></i>
            <span class="badge-dot" id="bottomNavBadge" style="<?= $unreadNotifCount > 0 ? '' : 'display:none;' ?>"><?= $unreadNotifCount ?></span>
            <span>Notifications</span>
        </a>
        <a href="profile.php" class="nav-item">
            <i class="fa-solid fa-user"></i>
            <span>Profile</span>
        </a>
    </nav>

    <script>
    (function () {
        const csrfToken = <?= json_encode($csrfToken) ?>;
        const activeFilter = <?= json_encode($filter) ?>;
        const allItems = <?= json_encode(array_values($notifications), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const pageSize = <?= (int)$pageSize ?>;
        let visibleCount = Math.min(pageSize, allItems.length);

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatTimestamp(raw) {
            if (!raw) return 'Just now';
            const normalized = raw.replace(' ', 'T');
            const dt = new Date(normalized);
            if (isNaN(dt.getTime())) return escapeHtml(raw);
            const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            const m = months[dt.getMonth()];
            const d = String(dt.getDate()).padStart(2, '0');
            const y = dt.getFullYear();
            let hours = dt.getHours();
            const mins = String(dt.getMinutes()).padStart(2, '0');
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            if (hours === 0) hours = 12;
            return `${m} ${d}, ${y} · ${hours}:${mins} ${ampm}`;
        }

        function renderCardHtml(n) {
            const notifId = Number(n.notification_id) || 0;
            const isUnread = Number(n.is_read || 0) === 0;
            const theme = ['sage','coral','ochre','sand','apricot','slate'].includes(n.theme) ? n.theme : 'slate';
            const rawType = String(n.notification_type || 'General');
            const displayTitle = String(n.display_title || n.title || 'Notification');
            const message = String(n.message || '');
            const evId = (n.resolved_event_id && Number(n.resolved_event_id) > 0) ? Number(n.resolved_event_id) : null;

            let hasActionButton = false;
            let destinationUrl = '';
            let actionLabel = '';
            let actionIcon = '';

            if (evId !== null) {
                hasActionButton = true;
                destinationUrl = 'event-details.php?id=' + evId;
                actionLabel = 'Event Details';
                actionIcon = 'fa-arrow-up-right-from-square';
            } else if (rawType.toLowerCase() === 'certificate') {
                hasActionButton = true;
                destinationUrl = 'badges.php';
                actionLabel = 'Badges';
                actionIcon = 'fa-award';
            } else if (isUnread) {
                hasActionButton = true;
                destinationUrl = '';
                actionLabel = 'Mark Read';
                actionIcon = 'fa-check';
            }

            let mainIcon = 'fa-bell';
            let cornerIcon = 'fa-bolt';
            if (theme === 'sage') {
                mainIcon = rawType.toLowerCase().indexOf('calendar') !== -1 ? 'fa-calendar-check' : 'fa-circle-check';
                cornerIcon = 'fa-check';
            } else if (theme === 'coral') {
                mainIcon = 'fa-ban';
                cornerIcon = 'fa-exclamation';
            } else if (theme === 'ochre') {
                mainIcon = 'fa-envelope';
                cornerIcon = 'fa-paper-plane';
            } else if (theme === 'sand') {
                mainIcon = 'fa-pen-to-square';
                cornerIcon = 'fa-rotate';
            } else if (theme === 'apricot') {
                mainIcon = 'fa-clock';
                cornerIcon = 'fa-bell';
            }

            const actionHtml = hasActionButton
                ? `<button type="button" class="fb-open-btn js-notif-action-btn" data-notif-id="${notifId}" data-redirect="${escapeHtml(destinationUrl)}" data-mode="${destinationUrl !== '' ? 'navigate' : 'mark_only'}"><i class="fa-solid ${actionIcon}"></i> ${escapeHtml(actionLabel)}</button>`
                : '';

            const dotHtml = isUnread ? `<span class="fb-unread-dot" title="Unread"></span>` : '';

            return `
                <article class="fb-feed-card ${isUnread ? 'is-unread' : ''}" data-notif-id="${notifId}">
                    <div class="fb-feed-left">
                        <div class="fb-avatar-badge ${theme}">
                            <i class="fa-solid ${mainIcon}"></i>
                            <span class="fb-mini-corner"><i class="fa-solid ${cornerIcon}"></i></span>
                        </div>
                        <div class="fb-feed-content">
                            <h3 class="fb-feed-title">${escapeHtml(displayTitle)}</h3>
                            <p class="fb-feed-msg">${escapeHtml(message)}</p>
                            <div class="fb-feed-sub">
                                <span class="fb-time-label ${isUnread ? 'unread-time' : 'read-time'}">${formatTimestamp(n.created_at)}</span>
                                <span class="fb-tag-chip ${theme}">${escapeHtml(rawType)}</span>
                            </div>
                        </div>
                    </div>
                    <div class="fb-feed-right">
                        ${actionHtml}
                        ${dotHtml}
                    </div>
                </article>
            `;
        }

        function refreshShowMoreControl() {
            const wrap = document.getElementById('showMoreWrap');
            const meta = document.getElementById('showMoreMeta');
            if (!wrap) return;
            const total = allItems.length;
            if (visibleCount >= total) {
                wrap.style.display = 'none';
                return;
            }
            wrap.style.display = '';
            if (meta) {
                meta.textContent = `Showing ${visibleCount} of ${total} notifications`;
            }
        }

        const showMoreBtn = document.getElementById('showMoreBtn');
        if (showMoreBtn) {
            showMoreBtn.addEventListener('click', function () {
                const nextSlice = allItems.slice(visibleCount, visibleCount + pageSize);
                if (nextSlice.length === 0) {
                    refreshShowMoreControl();
                    return;
                }
                const wrapper = document.getElementById('notificationsListWrapper');
                if (!wrapper) return;

                nextSlice.forEach(item => {
                    const grpName = String(item.time_group || 'Earlier');
                    let section = wrapper.querySelector(`.fb-group-block[data-group-label="${CSS.escape(grpName)}"]`);
                    if (!section) {
                        section = document.createElement('section');
                        section.className = 'fb-group-block';
                        section.setAttribute('data-group-label', grpName);
                        section.innerHTML = `<div class="fb-group-heading"><span>${escapeHtml(grpName)}</span><span class="fb-group-count">0</span></div>`;
                        wrapper.appendChild(section);
                    }
                    section.insertAdjacentHTML('beforeend', renderCardHtml(item));
                    const countEl = section.querySelector('.fb-group-count');
                    if (countEl) {
                        countEl.textContent = String(section.querySelectorAll('.fb-feed-card').length);
                    }
                });

                visibleCount += nextSlice.length;
                refreshShowMoreControl();
            });
        }

        function syncUnreadUi(unreadCount) {
            const safeUnread = Math.max(0, Number(unreadCount) || 0);
            const unreadPill = document.getElementById('unreadPillCount');
            const bellBadge = document.getElementById('headerBellBadge');
            const navBadge = document.getElementById('bottomNavBadge');
            const markAllBtn = document.getElementById('markAllReadBtn');

            if (unreadPill) unreadPill.textContent = String(safeUnread);
            if (bellBadge) {
                bellBadge.textContent = String(safeUnread);
                bellBadge.style.display = safeUnread > 0 ? '' : 'none';
            }
            if (navBadge) {
                navBadge.textContent = String(safeUnread);
                navBadge.style.display = safeUnread > 0 ? '' : 'none';
            }
            if (markAllBtn) {
                markAllBtn.disabled = (safeUnread === 0);
            }
        }

        function markCardAsRead(cardEl) {
            if (!cardEl) return;
            cardEl.classList.remove('is-unread');
            const dot = cardEl.querySelector('.fb-unread-dot');
            if (dot) dot.remove();
            const timeLabel = cardEl.querySelector('.fb-time-label');
            if (timeLabel) {
                timeLabel.classList.remove('unread-time');
                timeLabel.classList.add('read-time');
            }
            const btn = cardEl.querySelector('.js-notif-action-btn');
            if (btn && btn.getAttribute('data-mode') === 'mark_only') {
                btn.remove();
            }
            if (activeFilter === 'unread') {
                const section = cardEl.closest('.fb-group-block');
                cardEl.remove();
                if (section) {
                    const remainingInGroup = section.querySelectorAll('.fb-feed-card').length;
                    const countEl = section.querySelector('.fb-group-count');
                    if (countEl) countEl.textContent = String(remainingInGroup);
                    if (remainingInGroup === 0) section.remove();
                }
                const wrapper = document.getElementById('notificationsListWrapper');
                if (wrapper && wrapper.querySelectorAll('.fb-feed-card').length === 0) {
                    wrapper.innerHTML = '<div class="empty-state-card"><i class="fa-regular fa-bell-slash"></i><h3>No Notifications</h3><p>You are all caught up right now.</p></div>';
                }
            }
        }

        const markAllForm = document.getElementById('markAllReadForm');
        if (markAllForm) {
            markAllForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const body = new URLSearchParams();
                body.append('csrf_token', csrfToken);
                body.append('action', 'mark_all_read');
                body.append('ajax', '1');

                fetch('notifications.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: body.toString()
                })
                .then(r => r.json())
                .then(data => {
                    if (!data || !data.ok) {
                        markAllForm.submit();
                        return;
                    }
                    allItems.forEach(item => { item.is_read = 1; });
                    document.querySelectorAll('.fb-feed-card.is-unread').forEach(markCardAsRead);
                    syncUnreadUi(data.unread ?? 0);
                })
                .catch(() => {
                    markAllForm.submit();
                });
            });
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.js-notif-action-btn');
            if (!btn) return;

            const notifId = btn.getAttribute('data-notif-id');
            const redirectUrl = btn.getAttribute('data-redirect') || '';
            const mode = btn.getAttribute('data-mode') || 'mark_only';
            const cardEl = btn.closest('.fb-feed-card');

            if (!notifId) return;

            const body = new URLSearchParams();
            body.append('csrf_token', csrfToken);
            body.append('action', 'mark_one_read');
            body.append('notification_id', notifId);
            body.append('ajax', '1');

            if (mode === 'navigate' && redirectUrl !== '') {
                e.preventDefault();
                fetch('notifications.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: body.toString(),
                    keepalive: true
                })
                .finally(() => {
                    window.location.href = redirectUrl;
                });
                return;
            }

            fetch('notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: body.toString()
            })
            .then(r => r.json())
            .then(data => {
                if (data && data.ok) {
                    const found = allItems.find(item => String(item.notification_id) === String(notifId));
                    if (found) found.is_read = 1;
                    markCardAsRead(cardEl);
                    syncUnreadUi(data.unread ?? 0);
                }
            })
            .catch(() => {});
        });
    })();
    </script>
</body>
</html>