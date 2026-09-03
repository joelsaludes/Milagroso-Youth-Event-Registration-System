<?php
function generateFullDump(mysqli $conn): string {
    $dbNameResult = mysqli_query($conn, "SELECT DATABASE() AS db");
    $dbNameRow = $dbNameResult ? mysqli_fetch_assoc($dbNameResult) : null;
    $currentDb = $dbNameRow['db'] ?? '';

    $sql_dump = "-- Milagroso Event Youth DB Backup\n";
    $sql_dump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $sql_dump .= "SET FOREIGN_KEY_CHECKS=0;\n";
    $sql_dump .= "SET SQL_MODE=\"NO_AUTO_VALUE_ON_ZERO\";\n\n";

    $tables = [];
    $res = mysqli_query($conn, "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
    if ($res) {
        while ($row = mysqli_fetch_array($res)) {
            $tables[] = $row[0];
        }
    }

    foreach ($tables as $table) {
        $create = mysqli_query($conn, "SHOW CREATE TABLE `$table`");
        if ($create) {
            $create_row = mysqli_fetch_assoc($create);
            $sql_dump .= "DROP TABLE IF EXISTS `$table`;\n" . $create_row['Create Table'] . ";\n\n";

            $data = mysqli_query($conn, "SELECT * FROM `$table`");
            if ($data && mysqli_num_rows($data) > 0) {
                while ($row = mysqli_fetch_assoc($data)) {
                    $columns = array_keys($row);
                    $escaped = array_map(function ($val) use ($conn) {
                        if ($val === null) return "NULL";
                        return "'" . mysqli_real_escape_string($conn, $val) . "'";
                    }, array_values($row));
                    $sql_dump .= "INSERT INTO `$table` (`" . implode("`,`", $columns) . "`) VALUES (" . implode(",", $escaped) . ");\n";
                }
                $sql_dump .= "\n";
            }
        }
    }

    $sql_dump .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $sql_dump;
}

function restoreFullDump(mysqli $conn, string $sqlContent): array {
    $delimiter = ';';
    $buffer = '';
    $executed = 0;
    $lines = preg_split('/\r\n|\r|\n/', $sqlContent);

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ($trimmed === '' || strpos($trimmed, '--') === 0 || strpos($trimmed, '#') === 0) {
            continue;
        }

        if (preg_match('/^DELIMITER\s+(\S+)/i', $trimmed, $m)) {
            $delimiter = $m[1];
            continue;
        }

        $buffer .= $line . "\n";

        $delimLen = strlen($delimiter);
        $bufTrim = rtrim($buffer);
        if (substr($bufTrim, -$delimLen) === $delimiter) {
            $statement = trim(substr($bufTrim, 0, -$delimLen));
            $buffer = '';

            if ($statement === '') {
                continue;
            }

            if (!$conn->query($statement)) {
                return [
                    'success' => false,
                    'error' => 'Error near statement #' . ($executed + 1) . ': ' . $conn->error,
                    'executed' => $executed
                ];
            }
            $executed++;
        }
    }

    $leftover = trim($buffer);
    if ($leftover !== '') {
        if (!$conn->query($leftover)) {
            return [
                'success' => false,
                'error' => 'Error near final statement: ' . $conn->error,
                'executed' => $executed
            ];
        }
        $executed++;
    }

    return ['success' => true, 'error' => null, 'executed' => $executed];
}

function autoMonthlyBackupIfNeeded(mysqli $conn, string $monthlyDir, int $keepLast = 3): ?string {
    $currentMonth = date('Y-m');
    $expectedFile = $monthlyDir . "monthly_backup_{$currentMonth}.sql";

    if (file_exists($expectedFile)) {
        return null;
    }

    $sql_dump = generateFullDump($conn);
    if (file_put_contents($expectedFile, $sql_dump) === false) {
        return null;
    }

    enforceMonthlyRetention($monthlyDir, $keepLast);
    return $expectedFile;
}

function enforceMonthlyRetention(string $monthlyDir, int $keep = 3): void {
    $files = glob($monthlyDir . 'monthly_backup_*.sql');
    if (!$files) return;
    usort($files, fn($a, $b) => filemtime($b) - filemtime($a));
    $toDelete = array_slice($files, $keep);
    foreach ($toDelete as $f) {
        @unlink($f);
    }
}

function findMostRecentBackup(string $backupDir, string $monthlyDir): ?string {
    $all = array_merge(glob($backupDir . '*.sql') ?: [], glob($monthlyDir . '*.sql') ?: []);
    if (!$all) return null;
    usort($all, fn($a, $b) => filemtime($b) - filemtime($a));
    return basename($all[0]);
}

function loadBackupStatus(string $statusFile): array {
    if (file_exists($statusFile)) {
        $data = json_decode(file_get_contents($statusFile), true);
        if (is_array($data)) return $data;
    }
    return [
        'db_status' => 'up',
        'down_since' => null,
        'last_backup_before_crash' => null,
        'auto_restored' => false,
        'last_restore_at' => null,
        'last_health_check' => null,
        'incident_log' => []
    ];
}

function saveBackupStatus(string $statusFile, array $status): void {
    if (isset($status['incident_log']) && count($status['incident_log']) > 50) {
        $status['incident_log'] = array_slice($status['incident_log'], -50);
    }
    file_put_contents($statusFile, json_encode($status, JSON_PRETTY_PRINT));
}

function checkDatabaseHealthAndHandleEmergency(
    string $host,
    string $username,
    string $password,
    string $database,
    string $backupDir,
    string $monthlyDir,
    string $statusFile
): array {
    $status = loadBackupStatus($statusFile);
    $status['last_health_check'] = date('Y-m-d H:i:s');

    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli($host, $username, $password, $database, 3306);
    $isUp = $conn && !$conn->connect_error;

    if ($isUp) {
        $check = @mysqli_query($conn, "SHOW TABLES LIKE 'events'");
        if (!$check || mysqli_num_rows($check) === 0) {
            $isUp = false;
        }
    }

    if (!$isUp) {
        if ($status['db_status'] !== 'down') {
            $status['db_status'] = 'down';
            $status['down_since'] = date('Y-m-d H:i:s');
            $status['last_backup_before_crash'] = findMostRecentBackup($backupDir, $monthlyDir);
            $status['auto_restored'] = false;
            $status['incident_log'][] = [
                'event' => 'db_down_detected',
                'time' => date('Y-m-d H:i:s'),
                'restore_point' => $status['last_backup_before_crash']
            ];
        }

        if ($conn && !$conn->connect_error) {
            try {
                $conn->set_charset('utf8mb4');
                $dump = generateFullDump($conn);
                if (trim($dump) !== '') {
                    $emergencyFile = $backupDir . 'emergency_' . date('Y-m-d_H-i-s') . '.sql';
                    file_put_contents($emergencyFile, $dump);
                    $status['incident_log'][] = [
                        'event' => 'emergency_backup_saved',
                        'file' => basename($emergencyFile),
                        'time' => date('Y-m-d H:i:s')
                    ];
                }
            } catch (\Throwable $e) {
                $status['incident_log'][] = [
                    'event' => 'emergency_backup_failed',
                    'error' => $e->getMessage(),
                    'time' => date('Y-m-d H:i:s')
                ];
            }
        }

        saveBackupStatus($statusFile, $status);
        return $status;
    }

    if ($status['db_status'] === 'down' && !$status['auto_restored']) {
        $restoreFile = $status['last_backup_before_crash'];
        $restoredOk = false;
        $restoreError = null;

        if ($restoreFile) {
            $path = file_exists($backupDir . $restoreFile) ? $backupDir . $restoreFile : $monthlyDir . $restoreFile;
            if (file_exists($path)) {
                $conn->set_charset('utf8mb4');
                $conn->query("SET FOREIGN_KEY_CHECKS = 0");
                $sqlContent = file_get_contents($path);
                $result = restoreFullDump($conn, $sqlContent);
                $conn->query("SET FOREIGN_KEY_CHECKS = 1");

                $restoredOk = $result['success'];
                $restoreError = $result['error'];
            } else {
                $restoreError = 'Backup file not found: ' . $restoreFile;
            }
        } else {
            $restoreError = 'No prior backup was available to restore from.';
        }

        $status['auto_restored'] = true;
        $status['last_restore_at'] = date('Y-m-d H:i:s');
        $status['incident_log'][] = [
            'event' => $restoredOk ? 'auto_restore_success' : 'auto_restore_failed',
            'restored_from' => $restoreFile,
            'error' => $restoreError,
            'time' => date('Y-m-d H:i:s')
        ];
    }

    $status['db_status'] = 'up';
    $status['down_since'] = null;

    autoMonthlyBackupIfNeeded($conn, $monthlyDir, 3);
    saveBackupStatus($statusFile, $status);

    if ($conn) $conn->close();
    return $status;
}