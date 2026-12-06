<?php
date_default_timezone_set('Asia/Manila');

$backupDir = dirname(__DIR__, 2) . '/uploads/backups/';
$monthlyDir = $backupDir . 'monthly/';
$statusFile = $backupDir . 'backup_status.json';

if (!is_dir($backupDir)) {
    @mkdir($backupDir, 0755, true);
}
if (!is_dir($monthlyDir)) {
    @mkdir($monthlyDir, 0755, true);
}

function br_load_status(string $statusFile): array {
    $default = [
        'db_status' => 'up',
        'down_since' => null,
        'last_health_check' => date('Y-m-d H:i:s'),
        'last_restore_at' => null,
        'incident_log' => []
    ];
    if (!file_exists($statusFile)) {
        return $default;
    }
    $raw = @file_get_contents($statusFile);
    $decoded = json_decode($raw ?: '', true);
    if (!is_array($decoded)) {
        return $default;
    }
    return array_merge($default, $decoded);
}

function br_save_status(string $statusFile, array $status): bool {
    $dir = dirname($statusFile);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return @file_put_contents($statusFile, json_encode($status, JSON_PRETTY_PRINT)) !== false;
}

function br_log_incident(string $statusFile, array $status, string $event, array $extra = []): array {
    if (!isset($status['incident_log']) || !is_array($status['incident_log'])) {
        $status['incident_log'] = [];
    }
    $status['incident_log'][] = array_merge([
        'time' => date('Y-m-d H:i:s'),
        'event' => $event
    ], $extra);
    if (count($status['incident_log']) > 50) {
        $status['incident_log'] = array_slice($status['incident_log'], -50);
    }
    br_save_status($statusFile, $status);
    return $status;
}

function br_format_bytes(int $bytes): string {
    if ($bytes <= 0) return '0 B';
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024, 2) . ' KB';
    if ($bytes < 1073741824) return round($bytes / 1048576, 2) . ' MB';
    return round($bytes / 1073741824, 2) . ' GB';
}

function br_enforce_monthly_retention(string $monthlyDir, int $keepCount = 3): void {
    $files = glob($monthlyDir . '*.sql') ?: [];
    if (count($files) <= $keepCount) {
        return;
    }
    usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
    foreach (array_slice($files, $keepCount) as $oldFile) {
        @unlink($oldFile);
    }
}

function br_get_db_connection(): ?mysqli {
    $dbFile = dirname(__DIR__) . '/Database/db_connection.php';
    if (file_exists($dbFile)) {
        require_once $dbFile;
    }

    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $conn->set_charset('utf8mb4');
        return $conn;
    }

    $candidates = [
        ['127.0.0.1', 'root', '', 'milagroso_event_youth_db', 3306],
        ['localhost', 'root', '', 'milagroso_event_youth_db', 3306],
        ['sql303.infinityfree.com', 'if0_42761725', 'AUT5UA0qLh', 'if0_42761725_Milagroso_Youth_Event_DB', 3306]
    ];

    foreach ($candidates as [$host, $user, $pass, $db, $port]) {
        $tmp = @new mysqli($host, $user, $pass, $db, $port);
        if ($tmp && !$tmp->connect_error) {
            $tmp->set_charset('utf8mb4');
            return $tmp;
        }
    }

    return null;
}

function br_record_history(mysqli $conn, string $filename, string $filepath, string $backupType, string $status = 'Success'): void {
    $check = @$conn->query("SHOW TABLES LIKE 'backup_history'");
    if (!$check || $check->num_rows === 0) {
        return;
    }
    $sizeStr = is_file($filepath) ? br_format_bytes((int)@filesize($filepath)) : '0 B';
    $stmt = @$conn->prepare(
        "INSERT INTO `backup_history` (`filename`, `file_path`, `backup_type`, `status`, `file_size`) VALUES (?, ?, ?, ?, ?)"
    );
    if ($stmt) {
        $stmt->bind_param("sssss", $filename, $filepath, $backupType, $status, $sizeStr);
        @$stmt->execute();
        $stmt->close();
    }
}

function br_generate_full_sql_dump(mysqli $conn): string {
    $dbRow = $conn->query("SELECT DATABASE() AS dbname");
    $dbName = $dbRow ? (string)($dbRow->fetch_assoc()['dbname'] ?? 'milagroso_event_youth_db') : 'milagroso_event_youth_db';
    $safeDb = str_replace('`', '``', $dbName);

    $out = "-- SQL Dump for `{$safeDb}`\n";
    $out .= "-- Generated (Asia/Manila): " . date('Y-m-d H:i:s') . "\n\n";
    $out .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
    $out .= "SET NAMES utf8mb4;\n";
    $out .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

    $tables = [];
    $tblRes = $conn->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
    if ($tblRes) {
        while ($row = $tblRes->fetch_array(MYSQLI_NUM)) {
            $tables[] = (string)$row[0];
        }
    }

    foreach ($tables as $table) {
        $safeTable = str_replace('`', '``', $table);
        $out .= "-- --------------------------------------------------------\n";
        $out .= "-- Table structure for table `{$safeTable}`\n";
        $out .= "-- --------------------------------------------------------\n\n";
        $out .= "DROP TABLE IF EXISTS `{$safeTable}`;\n";

        $createRes = $conn->query("SHOW CREATE TABLE `{$safeTable}`");
        if ($createRes && ($createRow = $createRes->fetch_assoc())) {
            $createSql = $createRow['Create Table'] ?? '';
            $out .= $createSql . ";\n\n";
        }

        $dataRes = $conn->query("SELECT * FROM `{$safeTable}`");
        if ($dataRes && $dataRes->num_rows > 0) {
            $out .= "-- Dumping data for table `{$safeTable}`\n\n";
            while ($dataRow = $dataRes->fetch_assoc()) {
                $cols = [];
                $vals = [];
                foreach ($dataRow as $colName => $val) {
                    $cols[] = '`' . str_replace('`', '``', (string)$colName) . '`';
                    if ($val === null) {
                        $vals[] = 'NULL';
                    } else {
                        $vals[] = "'" . $conn->real_escape_string((string)$val) . "'";
                    }
                }
                $out .= "INSERT INTO `{$safeTable}` (" . implode(", ", $cols) . ") VALUES (" . implode(", ", $vals) . ");\n";
            }
            $out .= "\n";
        }
    }

    $views = [];
    $viewRes = $conn->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'");
    if ($viewRes) {
        while ($vRow = $viewRes->fetch_array(MYSQLI_NUM)) {
            $views[] = (string)$vRow[0];
        }
    }

    foreach ($views as $view) {
        $safeView = str_replace('`', '``', $view);
        $out .= "-- --------------------------------------------------------\n";
        $out .= "-- Structure for view `{$safeView}`\n";
        $out .= "-- --------------------------------------------------------\n\n";
        $out .= "DROP VIEW IF EXISTS `{$safeView}`;\n";
        $out .= "DROP TABLE IF EXISTS `{$safeView}`;\n";

        $showViewRes = $conn->query("SHOW CREATE VIEW `{$safeView}`");
        if ($showViewRes && ($showViewRow = $showViewRes->fetch_assoc())) {
            $viewSql = $showViewRow['Create View'] ?? '';
            $viewSql = preg_replace('/^CREATE\s+ALGORITHM=\S+\s+DEFINER=`[^`]+`@`[^`]+`\s+SQL SECURITY DEFINER\s+/i', 'CREATE OR REPLACE ', $viewSql);
            $out .= $viewSql . ";\n\n";
        }
    }

    $out .= "SET FOREIGN_KEY_CHECKS = 1;\n";
    return $out;
}

function br_split_sql_statements(string $sql): array {
    $statements = [];
    $current = '';
    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if (!$inSingle && !$inDouble && !$inBacktick) {
            if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
                $nl = strpos($sql, "\n", $i);
                if ($nl === false) break;
                $i = $nl;
                continue;
            }
            if ($ch === '#') {
                $nl = strpos($sql, "\n", $i);
                if ($nl === false) break;
                $i = $nl;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $endComment = strpos($sql, '*/', $i + 2);
                if ($endComment === false) break;
                $i = $endComment + 1;
                continue;
            }
        }

        if ($ch === "'" && !$inDouble && !$inBacktick) {
            $backslashes = 0;
            $k = $i - 1;
            while ($k >= 0 && $sql[$k] === '\\') {
                $backslashes++;
                $k--;
            }
            if ($backslashes % 2 === 0) {
                $inSingle = !$inSingle;
            }
        } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
            $backslashes = 0;
            $k = $i - 1;
            while ($k >= 0 && $sql[$k] === '\\') {
                $backslashes++;
                $k--;
            }
            if ($backslashes % 2 === 0) {
                $inDouble = !$inDouble;
            }
        } elseif ($ch === '`' && !$inSingle && !$inDouble) {
            $inBacktick = !$inBacktick;
        }

        if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
            $trimmed = trim($current);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $current = '';
            continue;
        }

        $current .= $ch;
    }

    $tail = trim($current);
    if ($tail !== '') {
        $statements[] = $tail;
    }

    return $statements;
}

function br_restore_sql_dump(mysqli $conn, string $sqlContent): array {
    $statements = br_split_sql_statements($sqlContent);
    if (empty($statements)) {
        return ['success' => false, 'error' => 'The SQL file contains no executable statements.', 'executed' => 0];
    }

    $executed = 0;
    foreach ($statements as $stmtSql) {
        if (preg_match('/^(CREATE\s+DATABASE|DROP\s+DATABASE|USE\s+|START\s+TRANSACTION|COMMIT|ROLLBACK|SET\s+@OLD_|SET\s+time_zone)/i', $stmtSql)) {
            continue;
        }
        if (preg_match('/^CREATE\s+(OR\s+REPLACE\s+)?(ALGORITHM=\S+\s+)?(DEFINER=`[^`]+`@`[^`]+`\s+)?(SQL SECURITY \S+\s+)?VIEW\s+`?([A-Za-z0-9_]+)`?/i', $stmtSql, $m)) {
            $viewName = str_replace('`', '', $m[5]);
            @$conn->query("DROP VIEW IF EXISTS `{$viewName}`");
            @$conn->query("DROP TABLE IF EXISTS `{$viewName}`");
        }
        if (!$conn->query($stmtSql)) {
            return [
                'success' => false,
                'error' => 'SQL Error: ' . $conn->error . ' near: ' . mb_substr($stmtSql, 0, 140),
                'executed' => $executed
            ];
        }
        $executed++;
    }

    return ['success' => true, 'executed' => $executed];
}

function br_auto_monthly_backup(mysqli $conn, string $monthlyDir, int $keepCount = 3): ?string {
    $filename = 'monthly_backup_' . date('Y-m') . '.sql';
    $filepath = $monthlyDir . $filename;
    if (is_file($filepath) && filesize($filepath) > 0) {
        br_enforce_monthly_retention($monthlyDir, $keepCount);
        return null;
    }
    $dump = br_generate_full_sql_dump($conn);
    if (@file_put_contents($filepath, $dump) !== false) {
        br_enforce_monthly_retention($monthlyDir, $keepCount);
        br_record_history($conn, $filename, $filepath, 'Scheduled', 'Success');
        return $filename;
    }
    return null;
}

function br_resolve_backup_path(string $filename, string $backupDir, string $monthlyDir): ?string {
    $safeName = basename($filename);
    if ($safeName === '' || $safeName === '.' || $safeName === '..') {
        return null;
    }
    if (strtolower(pathinfo($safeName, PATHINFO_EXTENSION)) !== 'sql') {
        return null;
    }

    $realBackupBase = realpath($backupDir);
    $realMonthlyBase = realpath($monthlyDir);

    $cand1 = $backupDir . $safeName;
    if (is_file($cand1)) {
        $r1 = realpath($cand1);
        if ($realBackupBase && $r1 && str_starts_with($r1, $realBackupBase . DIRECTORY_SEPARATOR)) {
            return $r1;
        }
    }

    $cand2 = $monthlyDir . $safeName;
    if (is_file($cand2)) {
        $r2 = realpath($cand2);
        if ($realMonthlyBase && $r2 && str_starts_with($r2, $realMonthlyBase . DIRECTORY_SEPARATOR)) {
            return $r2;
        }
    }

    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $action = (string)$_POST['action'];
    $health = br_load_status($statusFile);
    $conn = br_get_db_connection();

    if (!$conn) {
        $health['db_status'] = 'down';
        if (empty($health['down_since'])) {
            $health['down_since'] = date('Y-m-d H:i:s');
        }
        $health['last_health_check'] = date('Y-m-d H:i:s');
        $health = br_log_incident($statusFile, $health, "Database connection failed during '{$action}'");

        if ($action === 'get_health_status') {
            echo json_encode(['success' => true, 'status' => $health]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
        }
        exit;
    }

    $health['db_status'] = 'up';
    $health['down_since'] = null;
    $health['last_health_check'] = date('Y-m-d H:i:s');
    br_save_status($statusFile, $health);

    if ($action === 'generate_backup' || $action === 'create_monthly_backup') {
        $timestamp = date('Y-m-d_H-i-s');
        if ($action === 'create_monthly_backup') {
            $filename = 'monthly_backup_' . date('Y-m') . '.sql';
            $filepath = $monthlyDir . $filename;
            $historyType = 'Scheduled';
            $eventLabel = 'Monthly backup created';
        } else {
            $filename = "backup_{$timestamp}.sql";
            $filepath = $backupDir . $filename;
            $historyType = 'Full Manual';
            $eventLabel = 'Full backup generated';
        }

        $sqlDump = br_generate_full_sql_dump($conn);
        if (@file_put_contents($filepath, $sqlDump) !== false) {
            if ($action === 'create_monthly_backup') {
                br_enforce_monthly_retention($monthlyDir, 3);
            }
            br_record_history($conn, $filename, $filepath, $historyType, 'Success');
            $health = br_log_incident($statusFile, $health, $eventLabel, ['file' => $filename]);

            echo json_encode([
                'success' => true,
                'message' => 'Backup created successfully with full schema and data!',
                'filename' => $filename,
                'size' => filesize($filepath)
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to write backup file to server.']);
        }
        exit;
    }

    if ($action === 'restore_backup') {
        $targetFile = '';
        $sourceLabel = '';

        if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['backup_file']['tmp_name'];
            $fileName = basename((string)$_FILES['backup_file']['name']);
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if ($fileExtension !== 'sql') {
                echo json_encode(['success' => false, 'message' => 'Only .sql files are allowed for restoration.']);
                exit;
            }

            $targetFile = $backupDir . 'restore_' . date('Y-m-d_H-i-s') . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $fileName);
            if (!@move_uploaded_file($fileTmpPath, $targetFile)) {
                echo json_encode(['success' => false, 'message' => 'Failed to move uploaded SQL file.']);
                exit;
            }
            $sourceLabel = basename($targetFile);
        } elseif (!empty($_POST['filename'])) {
            $resolved = br_resolve_backup_path((string)$_POST['filename'], $backupDir, $monthlyDir);
            if (!$resolved) {
                echo json_encode(['success' => false, 'message' => 'Backup file not found.']);
                exit;
            }
            $targetFile = $resolved;
            $sourceLabel = basename($resolved);
        } else {
            echo json_encode(['success' => false, 'message' => 'Please select or upload a valid .sql backup file.']);
            exit;
        }

        $sqlContent = (string)@file_get_contents($targetFile);
        if (trim($sqlContent) === '') {
            echo json_encode(['success' => false, 'message' => 'Backup file is empty.']);
            exit;
        }

        $conn->query("SET FOREIGN_KEY_CHECKS = 0");
        $result = br_restore_sql_dump($conn, $sqlContent);
        $conn->query("SET FOREIGN_KEY_CHECKS = 1");

        if (!$result['success']) {
            echo json_encode(['success' => false, 'message' => $result['error']]);
            exit;
        }

        $health['last_restore_at'] = date('Y-m-d H:i:s');
        $health = br_log_incident($statusFile, $health, 'Database restored', ['restored_from' => $sourceLabel]);

        echo json_encode([
            'success' => true,
            'message' => 'Database successfully restored from ' . $sourceLabel . ' (' . $result['executed'] . ' SQL statements executed).'
        ]);
        exit;
    }

    if ($action === 'list_backups') {
        $files = glob($backupDir . '*.sql') ?: [];
        $monthlyFiles = glob($monthlyDir . '*.sql') ?: [];
        $allFiles = array_merge($files, $monthlyFiles);
        $backups = [];

        foreach ($allFiles as $file) {
            if (!is_file($file)) continue;
            $sizeBytes = (int)@filesize($file);
            $base = basename($file);
            $type = 'regular';
            if (strpos($base, 'emergency_') !== false) {
                $type = 'emergency';
            } elseif (strpos($base, 'monthly_') !== false) {
                $type = 'monthly';
            }

            $backups[] = [
                'filename' => $base,
                'date' => date('Y-m-d H:i:s', (int)@filemtime($file)),
                'size' => br_format_bytes($sizeBytes),
                'size_bytes' => $sizeBytes,
                'type' => $type
            ];
        }

        usort($backups, fn($a, $b) => strtotime($b['date']) <=> strtotime($a['date']));
        echo json_encode(['success' => true, 'backups' => $backups]);
        exit;
    }

    if ($action === 'delete_backup') {
        $reqName = (string)($_POST['filename'] ?? '');
        $filepath = br_resolve_backup_path($reqName, $backupDir, $monthlyDir);
        if ($filepath && @unlink($filepath)) {
            $health = br_log_incident($statusFile, $health, 'Backup deleted', ['file' => basename($filepath)]);
            echo json_encode(['success' => true, 'message' => 'Backup deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'File not found or failed to delete.']);
        }
        exit;
    }

    if ($action === 'get_health_status') {
        echo json_encode(['success' => true, 'status' => $health]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    exit;
}

if (isset($_GET['download'])) {
    $filepath = br_resolve_backup_path((string)$_GET['download'], $backupDir, $monthlyDir);
    if ($filepath) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $dlName = basename($filepath);
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $dlName . '"');
        header('Content-Length: ' . (string)filesize($filepath));
        readfile($filepath);
        exit;
    }
    http_response_code(404);
    die('Invalid backup file');
}

$pageTitle = "Backup & Recovery";
require_once 'admin_header.php';

$healthStatus = br_load_status($statusFile);
$initConn = br_get_db_connection();

if ($initConn) {
    $createdMonthly = br_auto_monthly_backup($initConn, $monthlyDir, 3);
    if ($createdMonthly) {
        $healthStatus = br_log_incident($statusFile, $healthStatus, 'Automatic monthly backup created', ['file' => $createdMonthly]);
    }

    if (($healthStatus['db_status'] ?? 'up') !== 'up') {
        $checkTbl = @$initConn->query("SHOW TABLES LIKE 'events'");
        if ($checkTbl && $checkTbl->num_rows > 0) {
            $healthStatus['db_status'] = 'up';
            $healthStatus['down_since'] = null;
            $healthStatus['last_health_check'] = date('Y-m-d H:i:s');
            br_save_status($statusFile, $healthStatus);
        }
    }
} else {
    $healthStatus['db_status'] = 'down';
    if (empty($healthStatus['down_since'])) {
        $healthStatus['down_since'] = date('Y-m-d H:i:s');
    }
    $healthStatus['last_health_check'] = date('Y-m-d H:i:s');
    $healthStatus = br_log_incident($statusFile, $healthStatus, 'Database offline during page load');
}

$allFiles = array_merge(glob($backupDir . '*.sql') ?: [], glob($monthlyDir . '*.sql') ?: []);
$allBackupEvents = [];
foreach ($allFiles as $file) {
    if (!is_file($file)) continue;
    $base = basename($file);
    $type = 'regular';
    if (strpos($base, 'emergency_') !== false) {
        $type = 'emergency';
    } elseif (strpos($base, 'monthly_') !== false) {
        $type = 'monthly';
    }
    $allBackupEvents[] = [
        'date' => date('Y-m-d', (int)@filemtime($file)),
        'type' => $type,
        'filename' => $base
    ];
}
$backupEventsJson = json_encode($allBackupEvents);
?>

<link rel="stylesheet" href="../../CSS/Admins/backup_recovery.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 24px;
}

.br-clean-card {
    position: relative;
    overflow: hidden;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    padding: 18px 20px;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.045);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 136px;
}

.br-clean-card::before {
    content: "";
    position: absolute;
    width: 92px;
    height: 92px;
    border-radius: 999px;
    top: -32px;
    right: -24px;
    pointer-events: none;
}

.br-clean-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
}

.br-clean-coral {
    background: linear-gradient(155deg, #ffffff 48%, #fff7ed 100%);
    border-color: #fed7aa;
}
.br-clean-coral::before {
    background: rgba(242, 92, 67, 0.09);
}
.br-clean-coral:hover {
    border-color: #f25c43;
}

.br-clean-navy {
    background: linear-gradient(155deg, #ffffff 48%, #f0f9ff 100%);
    border-color: #bae6fd;
}
.br-clean-navy::before {
    background: rgba(2, 132, 199, 0.09);
}
.br-clean-navy:hover {
    border-color: #0284c7;
}

.br-clean-emerald {
    background: linear-gradient(155deg, #ffffff 48%, #ecfdf5 100%);
    border-color: #a7f3d0;
}
.br-clean-emerald::before {
    background: rgba(16, 185, 129, 0.09);
}
.br-clean-emerald:hover {
    border-color: #10b981;
}

.br-clean-amber {
    background: linear-gradient(155deg, #ffffff 48%, #fff1f2 100%);
    border-color: #fecdd3;
}
.br-clean-amber::before {
    background: rgba(225, 29, 72, 0.08);
}
.br-clean-amber:hover {
    border-color: #e11d48;
}

.br-clean-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    position: relative;
    z-index: 1;
}

.br-clean-label {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.07em;
    text-transform: uppercase;
    color: #475569;
}

.br-clean-icon {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
}

.br-clean-coral .br-clean-icon {
    background: #fff7ed;
    color: #f25c43;
    border: 1px solid #fed7aa;
}

.br-clean-navy .br-clean-icon {
    background: #f0f9ff;
    color: #0284c7;
    border: 1px solid #bae6fd;
}

.br-clean-emerald .br-clean-icon {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
}

.br-clean-amber .br-clean-icon {
    background: #fff1f2;
    color: #e11d48;
    border: 1px solid #fecdd3;
}

.br-clean-mid {
    margin: 10px 0 10px 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    position: relative;
    z-index: 1;
}

.br-clean-value {
    font-size: 28px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.1;
    letter-spacing: -0.02em;
}

.br-clean-tag {
    font-size: 10.5px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 999px;
    white-space: nowrap;
}

.br-clean-coral .br-clean-tag {
    background: #ffedd5;
    color: #c2410c;
}

.br-clean-navy .br-clean-tag {
    background: #e0f2fe;
    color: #0369a1;
}

.br-clean-emerald .br-clean-tag {
    background: #d1fae5;
    color: #047857;
}

.br-clean-amber .br-clean-tag {
    background: #ffe4e6;
    color: #be123c;
}

.br-clean-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 11.5px;
    font-weight: 600;
    color: #64748b;
    padding-top: 8px;
    border-top: 1px dashed #e2e8f0;
    position: relative;
    z-index: 1;
}

.br-clean-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
    margin-right: 6px;
}

.br-clean-coral .br-clean-dot { background: #f25c43; }
.br-clean-navy .br-clean-dot { background: #0284c7; }
.br-clean-emerald .br-clean-dot { background: #10b981; }
.br-clean-amber .br-clean-dot { background: #e11d48; }

@media (max-width: 1100px) {
    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

.br-right-stack {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.br-vault-card {
    background: linear-gradient(165deg, #ffffff 0%, #fffaf5 65%, #f0f9ff 100%);
    border: 1.5px solid #e2e8f0;
    border-radius: 20px;
    padding: 20px;
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.06);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.br-vault-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
}

.br-vault-title {
    font-size: 15.5px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 4px 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.br-vault-sub {
    font-size: 12px;
    color: #64748b;
    margin: 0;
    line-height: 1.4;
}

.br-vault-chip {
    background: linear-gradient(135deg, #f25c43 0%, #f59e0b 100%);
    color: #ffffff;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 5px 10px;
    border-radius: 999px;
    white-space: nowrap;
    box-shadow: 0 4px 10px rgba(242, 92, 67, 0.25);
}

.br-drop-stage {
    border: 2px dashed #38bdf8;
    background: linear-gradient(135deg, rgba(224, 242, 254, 0.65) 0%, rgba(255, 247, 237, 0.8) 100%);
    border-radius: 16px;
    padding: 18px 14px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
}

.br-drop-stage:hover {
    border-color: #f25c43;
    background: linear-gradient(135deg, rgba(255, 247, 237, 0.9) 0%, rgba(224, 242, 254, 0.85) 100%);
    transform: translateY(-1px);
}

.br-drop-icon-ring {
    width: 48px;
    height: 48px;
    margin: 0 auto 10px auto;
    border-radius: 16px;
    background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 50%, #f25c43 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    box-shadow: 0 8px 18px rgba(2, 132, 199, 0.25);
}

.br-vault-specs {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    margin-top: 12px;
}

.br-vault-spec-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 9px 11px;
    font-size: 11px;
}

.br-vault-spec-box span {
    display: block;
    color: #64748b;
    font-weight: 600;
    margin-bottom: 2px;
}

.br-vault-spec-box strong {
    color: #0f172a;
    font-weight: 800;
    font-size: 11.5px;
}

.br-pagination-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px solid #e2e8f0;
}

.br-pagination-info {
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
}

.br-pagination-controls {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.br-page-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    font-size: 12px;
    font-weight: 700;
    padding: 6px 11px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.15s ease;
}

.br-page-btn:hover:not(:disabled) {
    border-color: #f25c43;
    color: #f25c43;
    background: #fff7ed;
}

.br-page-btn.active {
    background: linear-gradient(135deg, #f25c43 0%, #0284c7 100%);
    color: #ffffff;
    border-color: transparent;
}

.br-page-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.btn-restore-row {
    background: #0ea5e9;
    color: #ffffff;
    border: none;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease;
}
.btn-restore-row:hover {
    background: #0284c7;
}
</style>

<div class="backup-page-container">
    <div class="page-header-actions">
        <div>
            <h2>Backup &amp; Recovery Management</h2>
            <p>Perform full system database backups, monitor recovery logs, and manage SQL data restoration securely.</p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="br-clean-card br-clean-coral">
            <div class="br-clean-top">
                <span class="br-clean-label">TOTAL BACKUPS</span>
                <div class="br-clean-icon"><i class="fa-solid fa-database"></i></div>
            </div>
            <div class="br-clean-mid">
                <div class="br-clean-value" id="statTotalCount">0</div>
                <span class="br-clean-tag">SQL Dumps</span>
            </div>
            <div class="br-clean-foot">
                <span><i class="br-clean-dot"></i>Stored snapshots</span>
                <span>Active</span>
            </div>
        </div>

        <div class="br-clean-card br-clean-navy">
            <div class="br-clean-top">
                <span class="br-clean-label">STORAGE SIZE</span>
                <div class="br-clean-icon"><i class="fa-solid fa-hard-drive"></i></div>
            </div>
            <div class="br-clean-mid">
                <div class="br-clean-value" id="statTotalSize">0 B</div>
                <span class="br-clean-tag">UTF-8 MB4</span>
            </div>
            <div class="br-clean-foot">
                <span><i class="br-clean-dot"></i>Archive footprint</span>
                <span>Verified</span>
            </div>
        </div>

        <div class="br-clean-card br-clean-emerald">
            <div class="br-clean-top">
                <span class="br-clean-label">MONTHLY BACKUPS</span>
                <div class="br-clean-icon"><i class="fa-solid fa-calendar-check"></i></div>
            </div>
            <div class="br-clean-mid">
                <div class="br-clean-value" id="statMonthlyCount">0</div>
                <span class="br-clean-tag">Auto-Cycle</span>
            </div>
            <div class="br-clean-foot">
                <span><i class="br-clean-dot"></i>Retention cap: 3</span>
                <span>Synced</span>
            </div>
        </div>

        <div class="br-clean-card br-clean-amber">
            <div class="br-clean-top">
                <span class="br-clean-label">EMERGENCY BACKUPS</span>
                <div class="br-clean-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
            </div>
            <div class="br-clean-mid">
                <div class="br-clean-value" id="statEmergencyCount">0</div>
                <span class="br-clean-tag">Fail-Safe</span>
            </div>
            <div class="br-clean-foot">
                <span><i class="br-clean-dot"></i>Crash recovery</span>
                <span>Guarded</span>
            </div>
        </div>
    </div>

    <div class="health-status-card">
        <div class="health-header-flex">
            <div class="health-title-wrap">
                <div class="health-icon-box">
                    <i class="fa-solid fa-heart-pulse"></i>
                </div>
                <div>
                    <h3 style="font-size: 17px; font-weight: 700; color: #0f172a; margin: 0;">Automatic Backup &amp; Crash Recovery Status</h3>
                    <p style="margin: 2px 0 0 0; color: #64748b; font-size: 13px;">Real-time system health and synchronization metrics</p>
                </div>
            </div>
            <div class="health-badge">
                <span></span>
                <?= ($healthStatus['db_status'] ?? 'up') === 'up' ? 'SYSTEM HEALTHY' : 'SYSTEM DOWN / EMERGENCY' ?>
            </div>
        </div>

        <div class="health-meta-grid">
            <div class="health-meta-item">
                Database Operational Status
                <strong><?= ($healthStatus['db_status'] ?? 'up') === 'up' ? 'Online & Stable' : 'Offline / Error' ?></strong>
            </div>
            <div class="health-meta-item">
                Last Health Verification
                <strong><?= htmlspecialchars((string)($healthStatus['last_health_check'] ?? 'Never checked')) ?></strong>
            </div>
            <?php if (!empty($healthStatus['last_restore_at'])): ?>
            <div class="health-meta-item">
                Last Automated Restore
                <strong><?= htmlspecialchars((string)$healthStatus['last_restore_at']) ?></strong>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($healthStatus['incident_log'])): ?>
        <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #e2e8f0;">
            <details style="cursor: pointer;">
                <summary style="font-size: 13px; font-weight: 600; color: #0f172a;">View incident event logs (<?= count($healthStatus['incident_log']) ?>)</summary>
                <ul style="margin-top: 8px; font-size: 12px; color: #64748b; padding-left: 20px;">
                    <?php foreach (array_reverse($healthStatus['incident_log']) as $log): ?>
                        <li><?= htmlspecialchars((string)($log['time'] ?? '')) ?> — <?= htmlspecialchars((string)($log['event'] ?? '')) ?><?= isset($log['file']) ? ' (' . htmlspecialchars((string)$log['file']) . ')' : '' ?><?= isset($log['restored_from']) ? ' (from ' . htmlspecialchars((string)$log['restored_from']) . ')' : '' ?></li>
                    <?php endforeach; ?>
                </ul>
            </details>
        </div>
        <?php endif; ?>
    </div>

    <div class="backup-main-grid">
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <div class="youth-content-card" style="padding: 20px;">
                <h3 style="font-size: 16px; color: #0f172a; margin-bottom: 15px;">Backup Control Hub</h3>
                <p style="color:#64748b; font-size: 13px; margin-top:-8px; margin-bottom:15px;">Monthly backups happen automatically — these buttons are for manual/on-demand backups.</p>
                <div style="display: flex; gap: 12px; margin-bottom: 15px; flex-wrap: wrap;">
                    <button type="button" class="btn-monthly" style="margin-bottom:0;" id="generateBackupBtn">
                        <i class="fa-solid fa-cloud-arrow-down"></i> Generate Full Backup Now
                    </button>
                    <button type="button" class="btn-monthly btn-monthly-alt" id="monthlyBackupBtn">
                        <i class="fa-solid fa-calendar-days"></i> Force Monthly Backup Now
                    </button>
                </div>
            </div>

            <div class="youth-content-card" style="padding: 20px;">
                <h3 style="font-size: 16px; color: #0f172a; margin-bottom: 15px;">Backup History Logs</h3>
                <div class="table-responsive">
                    <table class="backup-list-table">
                        <thead>
                            <tr>
                                <th>Filename</th>
                                <th>Type</th>
                                <th>Size</th>
                                <th>Date Generated</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="backupTableBody">
                            <tr>
                                <td colspan="5" style="text-align: center; color: #94a3b8;">Loading backup history...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="br-pagination-bar" id="backupPaginationBar" style="display: none;">
                    <span class="br-pagination-info" id="backupPaginationInfo"></span>
                    <div class="br-pagination-controls" id="backupPaginationControls"></div>
                </div>
            </div>
        </div>

        <div class="br-right-stack">
            <div class="calendar-container" style="margin-top: 0;">
                <div class="calendar-header">
                    <button type="button" class="calendar-nav" id="calPrev">&#8249;</button>
                    <span class="calendar-month" id="calMonthLabel"></span>
                    <button type="button" class="calendar-nav" id="calNext">&#8250;</button>
                </div>
                <div class="calendar-weekdays">
                    <div class="calendar-weekday">Sun</div>
                    <div class="calendar-weekday">Mon</div>
                    <div class="calendar-weekday">Tue</div>
                    <div class="calendar-weekday">Wed</div>
                    <div class="calendar-weekday">Thu</div>
                    <div class="calendar-weekday">Fri</div>
                    <div class="calendar-weekday">Sat</div>
                </div>
                <div class="calendar-days" id="calDaysGrid"></div>
                <div class="backup-indicators">
                    <div class="indicator"><div class="indicator-color regular"></div><span>Backup</span></div>
                    <div class="indicator"><div class="indicator-color monthly"></div><span>Monthly</span></div>
                    <div class="indicator"><div class="indicator-color emergency"></div><span>Emergency</span></div>
                </div>
            </div>

            <div class="br-vault-card">
                <div class="br-vault-top">
                    <div>
                        <h3 class="br-vault-title"><i class="fa-solid fa-wand-magic-sparkles" style="color: #f25c43;"></i> SQL Recovery Dropzone</h3>
                        <p class="br-vault-sub">Import an external or archived <strong>.sql</strong> dump to restore tables, views, and records safely.</p>
                    </div>
                    <span class="br-vault-chip">.SQL ONLY</span>
                </div>

                <div class="upload-zone br-drop-stage" id="uploadZone" ondragover="event.preventDefault(); this.style.borderColor='#f25c43';" ondragleave="this.style.borderColor='#38bdf8';" ondrop="handleFileDrop(event)">
                    <div class="br-drop-icon-ring"><i class="fa-solid fa-file-arrow-up"></i></div>
                    <div class="upload-text" id="uploadText" style="font-weight: 700; color: #0f172a; font-size: 13px;">Click or drag &amp; drop a .sql database file here</div>
                    <div class="upload-sub" style="font-size: 11.5px; color: #64748b; margin-top: 3px;">Foreign key checks automatically managed during import</div>
                    <input type="file" id="sqlFileInput" accept=".sql" style="display: none;" onchange="handleFileSelect(this)">
                </div>

                <div class="br-vault-specs">
                    <div class="br-vault-spec-box">
                        <span>LAST RESTORE</span>
                        <strong><?= htmlspecialchars((string)($healthStatus['last_restore_at'] ?? 'No restore yet')) ?></strong>
                    </div>
                    <div class="br-vault-spec-box">
                        <span>RECOVERY MODE</span>
                        <strong>Full Schema + Data</strong>
                    </div>
                </div>

                <button type="button" class="btn-monthly btn-restore-action" style="margin-top: 14px; margin-bottom: 0; width: 100%; justify-content: center;" id="executeUploadRestoreBtn">
                    <i class="fa-solid fa-rotate-left"></i> Execute Database Restore
                </button>
            </div>
        </div>
    </div>
</div>

<script>
const PAGE_URL = window.location.pathname;
const BACKUP_EVENTS = <?= $backupEventsJson ?>;
const BACKUP_PAGE_SIZE = 5;
let allBackupRows = [];
let currentBackupPage = 1;

let backupEventMap = {};
BACKUP_EVENTS.forEach(ev => {
    if (!backupEventMap[ev.date]) backupEventMap[ev.date] = [];
    backupEventMap[ev.date].push(ev.type);
});

function getBackupType(dateStr) {
    const types = backupEventMap[dateStr];
    if (!types || !types.length) return null;
    if (types.includes('emergency')) return 'backup-emergency';
    if (types.includes('monthly')) return 'backup-monthly';
    return 'backup-regular';
}

const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
let now = new Date();
let calYear = now.getFullYear();
let calMonth = now.getMonth();

function renderCalendar() {
    document.getElementById('calMonthLabel').textContent = MONTHS[calMonth] + ' ' + calYear;
    const grid = document.getElementById('calDaysGrid');
    const firstDay = new Date(calYear, calMonth, 1).getDay();
    const daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();

    let html = '';
    for (let i = 0; i < firstDay; i++) {
        html += '<div class="calendar-day other-month"></div>';
    }

    for (let d = 1; d <= daysInMonth; d++) {
        const dateStr = `${calYear}-${String(calMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        const typeClass = getBackupType(dateStr);
        let cls = 'calendar-day';
        if (typeClass) cls += ' ' + typeClass;
        html += `<div class="${cls}">${d}</div>`;
    }
    grid.innerHTML = html;
}

document.getElementById('calPrev').onclick = () => {
    calMonth--;
    if (calMonth < 0) { calMonth = 11; calYear--; }
    renderCalendar();
};
document.getElementById('calNext').onclick = () => {
    calMonth++;
    if (calMonth > 11) { calMonth = 0; calYear++; }
    renderCalendar();
};

function fmtBytes(b) {
    if (b == null || b === 0) return '0 B';
    if (b < 1024) return b + ' B';
    if (b < 1048576) return (b / 1024).toFixed(1) + ' KB';
    if (b < 1073741824) return (b / 1048576).toFixed(2) + ' MB';
    return (b / 1073741824).toFixed(2) + ' GB';
}

async function postBackupAction(paramsOrFormData) {
    const isForm = paramsOrFormData instanceof FormData;
    const res = await fetch(PAGE_URL, {
        method: 'POST',
        headers: isForm ? {} : { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: paramsOrFormData
    });
    const rawText = await res.text();
    try {
        return JSON.parse(rawText);
    } catch (e) {
        throw new Error(rawText.slice(0, 200) || 'Invalid server response');
    }
}

function renderBackupPage(pageNum) {
    const tbody = document.getElementById('backupTableBody');
    const bar = document.getElementById('backupPaginationBar');
    const infoEl = document.getElementById('backupPaginationInfo');
    const controlsEl = document.getElementById('backupPaginationControls');

    if (!Array.isArray(allBackupRows) || allBackupRows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: #94a3b8;">No backup records found.</td></tr>';
        bar.style.display = 'none';
        return;
    }

    const totalItems = allBackupRows.length;
    const totalPages = Math.max(1, Math.ceil(totalItems / BACKUP_PAGE_SIZE));
    currentBackupPage = Math.min(Math.max(1, pageNum), totalPages);

    const startIdx = (currentBackupPage - 1) * BACKUP_PAGE_SIZE;
    const endIdx = Math.min(startIdx + BACKUP_PAGE_SIZE, totalItems);
    const pageSlice = allBackupRows.slice(startIdx, endIdx);

    let html = '';
    pageSlice.forEach(b => {
        let badgeClass = 'badge-regular';
        if (b.type === 'monthly') badgeClass = 'badge-monthly';
        if (b.type === 'emergency') badgeClass = 'badge-emergency';

        const safeJsName = encodeURIComponent(b.filename);
        html += `<tr>
            <td><strong>${b.filename}</strong></td>
            <td><span class="table-badge ${badgeClass}">${b.type.toUpperCase()}</span></td>
            <td>${b.size}</td>
            <td>${b.date}</td>
            <td style="text-align: right;">
                <div class="action-buttons" style="justify-content: flex-end; gap: 6px;">
                    <button type="button" class="btn-restore-row" onclick="confirmRestoreFile(decodeURIComponent('${safeJsName}'))">Restore</button>
                    <button type="button" class="btn-download-backup" onclick="window.location.href='?download=${safeJsName}'">Download</button>
                    <button type="button" class="btn-delete" onclick="confirmDelete(decodeURIComponent('${safeJsName}'))">Delete</button>
                </div>
            </td>
        </tr>`;
    });
    tbody.innerHTML = html;

    bar.style.display = 'flex';
    infoEl.textContent = `Showing ${startIdx + 1}–${endIdx} of ${totalItems} backups (Page ${currentBackupPage} of ${totalPages})`;

    let btnHtml = `<button type="button" class="br-page-btn" ${currentBackupPage <= 1 ? 'disabled' : ''} onclick="renderBackupPage(${currentBackupPage - 1})">Prev</button>`;
    for (let p = 1; p <= totalPages; p++) {
        btnHtml += `<button type="button" class="br-page-btn ${p === currentBackupPage ? 'active' : ''}" onclick="renderBackupPage(${p})">${p}</button>`;
    }
    btnHtml += `<button type="button" class="br-page-btn" ${currentBackupPage >= totalPages ? 'disabled' : ''} onclick="renderBackupPage(${currentBackupPage + 1})">Next</button>`;
    controlsEl.innerHTML = btnHtml;
}

async function loadBackupsTable() {
    try {
        const fd = new URLSearchParams();
        fd.append('action', 'list_backups');
        const data = await postBackupAction(fd);
        if (data.success && Array.isArray(data.backups) && data.backups.length > 0) {
            let totalBytes = 0;
            let monthly = 0, emergency = 0;
            data.backups.forEach(b => {
                totalBytes += (b.size_bytes || 0);
                if (b.type === 'monthly') monthly++;
                if (b.type === 'emergency') emergency++;
            });
            document.getElementById('statTotalCount').textContent = data.backups.length;
            document.getElementById('statTotalSize').textContent = fmtBytes(totalBytes);
            document.getElementById('statMonthlyCount').textContent = monthly;
            document.getElementById('statEmergencyCount').textContent = emergency;

            allBackupRows = data.backups;
            renderBackupPage(currentBackupPage);
        } else {
            document.getElementById('statTotalCount').textContent = '0';
            document.getElementById('statTotalSize').textContent = '0 B';
            document.getElementById('statMonthlyCount').textContent = '0';
            document.getElementById('statEmergencyCount').textContent = '0';
            allBackupRows = [];
            renderBackupPage(1);
        }
    } catch (e) {
        console.error(e);
        document.getElementById('backupTableBody').innerHTML = '<tr><td colspan="5" style="text-align: center; color: #dc2626;">Failed to load backup logs.</td></tr>';
    }
}

document.getElementById('generateBackupBtn').onclick = async () => {
    const confirmRes = await Swal.fire({
        title: 'Generate Full Backup',
        text: 'Create a full database backup (all tables, views, data, and constraints) now?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0ea5e9',
        confirmButtonText: 'Yes, Generate'
    });
    if (!confirmRes.isConfirmed) return;

    Swal.fire({ title: 'Generating Backup...', text: 'Please wait...', didOpen: () => Swal.showLoading(), allowOutsideClick: false });
    try {
        const fd = new URLSearchParams();
        fd.append('action', 'generate_backup');
        const data = await postBackupAction(fd);
        if (data.success) {
            Swal.fire('Success!', data.message, 'success').then(() => location.reload());
        } else {
            Swal.fire('Error', data.message || 'Backup failed.', 'error');
        }
    } catch (err) {
        Swal.fire('Error', err.message || 'Connection failed.', 'error');
    }
};

document.getElementById('monthlyBackupBtn').onclick = async () => {
    const confirmRes = await Swal.fire({
        title: 'Force Monthly Backup',
        text: "This will overwrite this month's automatic backup with a fresh one. Continue?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#0ea5e9',
        confirmButtonText: 'Yes, Force Backup'
    });
    if (!confirmRes.isConfirmed) return;

    Swal.fire({ title: 'Creating Monthly Backup...', text: 'Please wait...', didOpen: () => Swal.showLoading(), allowOutsideClick: false });
    try {
        const fd = new URLSearchParams();
        fd.append('action', 'create_monthly_backup');
        const data = await postBackupAction(fd);
        if (data.success) {
            Swal.fire('Success!', data.message, 'success').then(() => location.reload());
        } else {
            Swal.fire('Error', data.message || 'Monthly backup failed.', 'error');
        }
    } catch (err) {
        Swal.fire('Error', err.message || 'Connection failed.', 'error');
    }
};

async function confirmDelete(filename) {
    const confirmRes = await Swal.fire({
        title: 'Delete Backup',
        text: `Permanently delete backup file "${filename}"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Yes, Delete'
    });
    if (!confirmRes.isConfirmed) return;

    try {
        const fd = new URLSearchParams();
        fd.append('action', 'delete_backup');
        fd.append('filename', filename);
        const data = await postBackupAction(fd);
        if (data.success) {
            Swal.fire('Deleted', data.message, 'success').then(() => location.reload());
        } else {
            Swal.fire('Error', data.message || 'Delete failed.', 'error');
        }
    } catch (err) {
        Swal.fire('Error', err.message || 'Connection failed.', 'error');
    }
}

async function confirmRestoreFile(filename) {
    const confirmRes = await Swal.fire({
        title: 'Restore From Backup',
        text: `Restore database from "${filename}"? Current tables/rows may be overwritten.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Yes, Restore'
    });
    if (!confirmRes.isConfirmed) return;

    Swal.fire({ title: 'Restoring Database...', text: 'Please wait...', didOpen: () => Swal.showLoading(), allowOutsideClick: false });
    try {
        const fd = new URLSearchParams();
        fd.append('action', 'restore_backup');
        fd.append('filename', filename);
        const data = await postBackupAction(fd);
        if (data.success) {
            Swal.fire('Restored Successfully!', data.message, 'success').then(() => location.reload());
        } else {
            Swal.fire('Restore Failed', data.message || 'Restore failed.', 'error');
        }
    } catch (err) {
        Swal.fire('Error', err.message || 'Connection failed.', 'error');
    }
}

const uploadZone = document.getElementById('uploadZone');
uploadZone.onclick = () => document.getElementById('sqlFileInput').click();

function handleFileSelect(input) {
    if (input.files && input.files[0]) {
        document.getElementById('uploadText').textContent = 'Selected File: ' + input.files[0].name;
    }
}

function handleFileDrop(e) {
    e.preventDefault();
    uploadZone.style.borderColor = '#38bdf8';
    if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        document.getElementById('sqlFileInput').files = e.dataTransfer.files;
        handleFileSelect(document.getElementById('sqlFileInput'));
    }
}

document.getElementById('executeUploadRestoreBtn').onclick = async () => {
    const fileInput = document.getElementById('sqlFileInput');
    if (!fileInput.files.length) {
        Swal.fire('No File Selected', 'Please choose or drop a .sql backup file to import.', 'warning');
        return;
    }

    const confirmRes = await Swal.fire({
        title: 'Import & Restore Database',
        text: 'Are you sure you want to restore the database using this uploaded SQL file?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Yes, Restore'
    });
    if (!confirmRes.isConfirmed) return;

    Swal.fire({ title: 'Restoring from File...', text: 'Please wait...', didOpen: () => Swal.showLoading(), allowOutsideClick: false });
    try {
        const formData = new FormData();
        formData.append('action', 'restore_backup');
        formData.append('backup_file', fileInput.files[0]);
        const data = await postBackupAction(formData);
        if (data.success) {
            Swal.fire('Restored Successfully!', data.message, 'success').then(() => location.reload());
        } else {
            Swal.fire('Restore Failed', data.message || 'Restore failed.', 'error');
        }
    } catch (err) {
        Swal.fire('Error', err.message || 'Connection failed.', 'error');
    }
};

renderCalendar();
loadBackupsTable();
</script>