<?php
require_once __DIR__ . '/backup_functions.php';

$backupDir = dirname(__DIR__, 2) . '/uploads/backups/';
$monthlyDir = $backupDir . 'monthly/';
$statusFile = $backupDir . 'backup_status.json';

if (!file_exists($backupDir)) {
    mkdir($backupDir, 0755, true);
}
if (!file_exists($monthlyDir)) {
    mkdir($monthlyDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    $dbFile = dirname(__DIR__) . '/Database/db_connection.php';
    if (file_exists($dbFile)) {
        require_once $dbFile;
    }
    
    if (!isset($conn) || !$conn) {
        $host = 'sql303.infinityfree.com';
        $username = 'if0_42761725';
        $password = 'AUT5UA0qLh';
        $database = 'if0_42761725_Milagroso_Youth_Event_DB';
        $conn = @new mysqli($host, $username, $password, $database, 3306);
    }

    if (!isset($conn) || $conn->connect_error) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    }

    $conn->set_charset("utf8mb4");
    $action = $_POST['action'];

    if ($action === 'generate_backup' || $action === 'create_monthly_backup') {
        date_default_timezone_set('Asia/Manila');
        $timestamp = date('Y-m-d_H-i-s');
        
        if ($action === 'create_monthly_backup') {
            $filename = "monthly_backup_" . date('Y-m') . ".sql";
            $filepath = $monthlyDir . $filename;
        } else {
            $filename = "backup_{$timestamp}.sql";
            $filepath = $backupDir . $filename;
        }

        $sql_dump = generateFullDump($conn);

        if (file_put_contents($filepath, $sql_dump) !== false) {
            if ($action === 'create_monthly_backup') {
                enforceMonthlyRetention($monthlyDir, 3);
            }
            echo json_encode(['success' => true, 'message' => 'Backup created successfully!', 'filename' => $filename, 'size' => filesize($filepath)]);
            exit;
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to generate backup file']);
            exit;
        }
    }

    if ($action === 'restore_backup') {
        $targetFile = '';
        if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['backup_file']['tmp_name'];
            $fileName = $_FILES['backup_file']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if ($fileExtension === 'sql') {
                $targetFile = $backupDir . 'restore_' . time() . '_' . basename($fileName);
                move_uploaded_file($fileTmpPath, $targetFile);
            }
        }

        if (!empty($targetFile) && file_exists($targetFile)) {
            $sqlContent = file_get_contents($targetFile);

            $conn->query("SET FOREIGN_KEY_CHECKS = 0");
            $result = restoreFullDump($conn, $sqlContent);
            $conn->query("SET FOREIGN_KEY_CHECKS = 1");

            if (!$result['success']) {
                echo json_encode(['success' => false, 'message' => $result['error']]);
                exit;
            }

            echo json_encode(['success' => true, 'message' => 'Database successfully restored from backup file (' . $result['executed'] . ' statements executed).']);
            exit;
        } else {
            echo json_encode(['success' => false, 'message' => 'Please select or upload a valid .sql backup file.']);
            exit;
        }
    }

    if ($action === 'list_backups') {
        $files = glob($backupDir . "*.sql");
        $monthly_files = glob($monthlyDir . "*.sql");
        $all_files = array_merge($files ?: [], $monthly_files ?: []);
        $backups = [];
        foreach ($all_files as $file) {
            $size_bytes = filesize($file);
            $size_str = $size_bytes < 1024 ? $size_bytes . ' B'
                : ($size_bytes < 1048576 ? round($size_bytes/1024, 2) . ' KB'
                : ($size_bytes < 1073741824 ? round($size_bytes/1048576, 2) . ' MB' : round($size_bytes/1073741824, 2) . ' GB'));
            $base = basename($file);
            $type = 'regular';
            if (strpos($base, 'emergency_') !== false) $type = 'emergency';
            elseif (strpos($base, 'monthly_') !== false) $type = 'monthly';
            $backups[] = [
                'filename' => $base,
                'date' => date('Y-m-d H:i:s', filemtime($file)),
                'size' => $size_str,
                'size_bytes' => $size_bytes,
                'type' => $type
            ];
        }
        usort($backups, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));
        echo json_encode(['success' => true, 'backups' => $backups]);
        exit;
    }

    if ($action === 'delete_backup') {
        $filename = basename($_POST['filename']);
        $filepath = $backupDir . $filename;
        if (!file_exists($filepath)) $filepath = $monthlyDir . $filename;
        if (file_exists($filepath) && unlink($filepath)) {
            echo json_encode(['success' => true, 'message' => 'Backup deleted successfully']);
            exit;
        } else {
            echo json_encode(['success' => false, 'message' => 'File not found or failed to delete']);
            exit;
        }
    }

    if ($action === 'get_health_status') {
        $status = loadBackupStatus($statusFile);
        echo json_encode(['success' => true, 'status' => $status]);
        exit;
    }
}

if (isset($_GET['download'])) {
    $file = basename($_GET['download']);
    $filepath = $backupDir . $file;
    if (!file_exists($filepath)) {
        $filepath = $monthlyDir . $file;
    }
    if (file_exists($filepath)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        readfile($filepath);
        exit;
    }
    die('Invalid backup file');
}

date_default_timezone_set('Asia/Manila');
try {
    $dbFile = dirname(__DIR__) . '/Database/db_connection.php';
    if (file_exists($dbFile)) {
        require_once $dbFile;
    }
    if (!isset($conn) || !$conn) {
        $conn = @new mysqli('localhost', 'root', '', 'milagroso_event_youth_db', 3306);
    }
    if (isset($conn) && !$conn->connect_error) {
        $conn->set_charset('utf8mb4');
        autoMonthlyBackupIfNeeded($conn, $monthlyDir, 3);
    }
} catch (\Throwable $e) {
}

$healthStatus = loadBackupStatus($statusFile);

if ($healthStatus['db_status'] !== 'up') {
    $dbFile = dirname(__DIR__) . '/Database/db_connection.php';
    if (file_exists($dbFile)) {
        @include_once $dbFile;
    }
    if (!isset($conn) || !$conn || $conn->connect_error) {
        $conn = @new mysqli('localhost', 'root', '', 'milagroso_event_youth_db', 3306);
    }
    if ($conn && !$conn->connect_error) {
        $checkTbl = @mysqli_query($conn, "SHOW TABLES LIKE 'events'");
        if ($checkTbl && mysqli_num_rows($checkTbl) > 0) {
            $healthStatus['db_status'] = 'up';
            $healthStatus['down_since'] = null;
            saveBackupStatus($statusFile, $healthStatus);
        }
    }
}

$pageTitle = "Backup & Recovery";
require_once 'admin_header.php';

$all_files = array_merge(glob($backupDir . "*.sql") ?: [], glob($monthlyDir . "*.sql") ?: []);
$all_backup_events = [];
foreach ($all_files as $file) {
    $base = basename($file);
    $type = 'regular';
    if (strpos($base, 'emergency_') !== false) $type = 'emergency';
    elseif (strpos($base, 'monthly_') !== false) $type = 'monthly';
    $all_backup_events[] = ['date' => date('Y-m-d', filemtime($file)), 'type' => $type, 'filename' => $base];
}
$backup_events_json = json_encode($all_backup_events);
?>

<link rel="stylesheet" href="../../CSS/Admins/backup_recovery.css">

<style>
</style>

<div class="backup-page-container">
    <div class="page-header-actions">
        <div>
            <h2>Backup & Recovery Management</h2>
            <p>Perform full system database backups, monitor recovery logs, and manage SQL data restoration securely.</p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="unique-stat-card unique-stat-blue">
            <div class="unique-stat-header">
                <span class="unique-stat-title">TOTAL BACKUPS</span>
                <div class="unique-stat-icon"><i class="fa-solid fa-database"></i></div>
            </div>
            <div class="unique-stat-value" id="statTotalCount">0</div>
        </div>
        <div class="unique-stat-card unique-stat-teal">
            <div class="unique-stat-header">
                <span class="unique-stat-title">STORAGE SIZE</span>
                <div class="unique-stat-icon"><i class="fa-solid fa-hard-drive"></i></div>
            </div>
            <div class="unique-stat-value" id="statTotalSize">0 B</div>
        </div>
        <div class="unique-stat-card unique-stat-green">
            <div class="unique-stat-header">
                <span class="unique-stat-title">MONTHLY BACKUPS</span>
                <div class="unique-stat-icon"><i class="fa-solid fa-calendar-check"></i></div>
            </div>
            <div class="unique-stat-value" id="statMonthlyCount">0</div>
        </div>
        <div class="unique-stat-card unique-stat-coral">
            <div class="unique-stat-header">
                <span class="unique-stat-title">EMERGENCY BACKUPS</span>
                <div class="unique-stat-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
            </div>
            <div class="unique-stat-value" id="statEmergencyCount">0</div>
        </div>
    </div>

    <div class="health-status-card">
        <div class="health-header-flex">
            <div class="health-title-wrap">
                <div class="health-icon-box">
                    <i class="fa-solid fa-heart-pulse"></i>
                </div>
                <div>
                    <h3 style="font-size: 17px; font-weight: 700; color: #0f172a; margin: 0;">Automatic Backup & Crash Recovery Status</h3>
                    <p style="margin: 2px 0 0 0; color: #64748b; font-size: 13px;">Real-time system health and synchronization metrics</p>
                </div>
            </div>
            <div class="health-badge">
                <span></span>
                <?= $healthStatus['db_status'] === 'up' ? 'SYSTEM HEALTHY' : 'SYSTEM DOWN / EMERGENCY' ?>
            </div>
        </div>

        <div class="health-meta-grid">
            <div class="health-meta-item">
                Database Operational Status
                <strong><?= $healthStatus['db_status'] === 'up' ? 'Online & Stable' : 'Offline / Error' ?></strong>
            </div>
            <div class="health-meta-item">
                Last Health Verification
                <strong><?= htmlspecialchars($healthStatus['last_health_check'] ?? 'Never checked') ?></strong>
            </div>
            <?php if (!empty($healthStatus['last_restore_at'])): ?>
            <div class="health-meta-item">
                Last Automated Restore
                <strong><?= htmlspecialchars($healthStatus['last_restore_at']) ?></strong>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($healthStatus['incident_log'])): ?>
        <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #e2e8f0;">
            <details style="cursor: pointer;">
                <summary style="font-size: 13px; font-weight: 600; color: #0f172a;">View incident event logs (<?= count($healthStatus['incident_log']) ?>)</summary>
                <ul style="margin-top: 8px; font-size: 12px; color: #64748b; padding-left: 20px;">
                    <?php foreach (array_reverse($healthStatus['incident_log']) as $log): ?>
                        <li><?= htmlspecialchars($log['time'] ?? '') ?> — <?= htmlspecialchars($log['event'] ?? '') ?><?= isset($log['file']) ? ' (' . htmlspecialchars($log['file']) . ')' : '' ?><?= isset($log['restored_from']) ? ' (from ' . htmlspecialchars($log['restored_from'] ?? '') . ')' : '' ?></li>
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
            </div>

            <div class="youth-content-card" style="padding: 20px;">
                <h3 style="font-size: 16px; color: #0f172a; margin-bottom: 15px;">Restore Database from SQL File</h3>
                <div class="upload-zone" id="uploadZone" ondragover="event.preventDefault(); this.style.borderColor='#0ea5e9';" dragleave="this.style.borderColor='#cbd5e1';" ondrop="handleFileDrop(event)">
                    <i class="fa-solid fa-file-arrow-up" style="font-size: 28px; color: #38bdf8; margin-bottom: 8px;"></i>
                    <div class="upload-text" id="uploadText">Click or drag & drop a .sql database file here</div>
                    <div class="upload-sub">Secure recovery imports complete SQL database definitions</div>
                    <input type="file" id="sqlFileInput" accept=".sql" style="display: none;" onchange="handleFileSelect(this)">
                </div>
                <button type="button" class="btn-monthly btn-restore-action" style="margin-top: 15px; margin-bottom: 0; width: 100%; justify-content: center;" id="executeUploadRestoreBtn">
                    <i class="fa-solid fa-rotate-left"></i> Execute Database Restore
                </button>
            </div>
        </div>

        <div>
            <div class="calendar-container" style="margin-top: 0;">
                <div class="calendar-header">
                    <button class="calendar-nav" id="calPrev">&#8249;</button>
                    <span class="calendar-month" id="calMonthLabel"></span>
                    <button class="calendar-nav" id="calNext">&#8250;</button>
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
        </div>
    </div>
</div>

<div class="modal" id="actionModal">
    <div class="modal-content">
        <h3 id="modalTitle" style="color: #0f172a; margin-bottom: 10px;">Confirm Action</h3>
        <p id="modalBody" style="color: #64748b; margin-bottom: 20px;">Are you sure you want to proceed?</p>
        <div style="display: flex; justify-content: center; gap: 10px;">
            <button type="button" class="modal-cancel" id="modalCancelBtn">Cancel</button>
            <button type="button" class="modal-confirm" id="modalConfirmBtn">Confirm</button>
        </div>
    </div>
</div>

<script>
const PAGE_URL = window.location.href.split('?')[0];
const BACKUP_EVENTS = <?= $backup_events_json ?>;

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
        const dateStr = `${calYear}-${String(calMonth+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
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
    if (b < 1048576) return (b/1024).toFixed(1) + ' KB';
    if (b < 1073741824) return (b/1048576).toFixed(2) + ' MB';
    return (b/1073741824).toFixed(2) + ' GB';
}

async function loadBackupsTable() {
    try {
        const fd = new URLSearchParams();
        fd.append('action', 'list_backups');
        const res = await fetch(PAGE_URL, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: fd });
        const data = await res.json();
        const tbody = document.getElementById('backupTableBody');
        if (data.success && data.backups.length > 0) {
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

            let html = '';
            data.backups.forEach(b => {
                let badgeClass = 'badge-regular';
                if (b.type === 'monthly') badgeClass = 'badge-monthly';
                if (b.type === 'emergency') badgeClass = 'badge-emergency';

                html += `<tr>
                    <td><strong>${b.filename}</strong></td>
                    <td><span class="table-badge ${badgeClass}">${b.type.toUpperCase()}</span></td>
                    <td>${b.size}</td>
                    <td>${b.date}</td>
                    <td style="text-align: right;">
                        <div class="action-buttons" style="justify-content: flex-end;">
                            <button type="button" class="btn-download-backup" onclick="window.location.href='?download=${encodeURIComponent(b.filename)}'">Download</button>
                            <button type="button" class="btn-delete" onclick="confirmDelete('${b.filename}')">Delete</button>
                        </div>
                    </td>
                </tr>`;
            });
            tbody.innerHTML = html;
        } else {
            document.getElementById('statTotalCount').textContent = '0';
            document.getElementById('statTotalSize').textContent = '0 B';
            document.getElementById('statMonthlyCount').textContent = '0';
            document.getElementById('statEmergencyCount').textContent = '0';
            tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: #94a3b8;">No backup records found.</td></tr>';
        }
    } catch (e) {
        console.error(e);
        document.getElementById('backupTableBody').innerHTML = '<tr><td colspan="5" style="text-align: center; color: #dc2626;">Failed to load backup logs.</td></tr>';
    }
}

let activeModalCallback = null;
function openModal(title, body, cb) {
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalBody').textContent = body;
    document.getElementById('actionModal').style.display = 'flex';
    activeModalCallback = cb;
}
document.getElementById('modalCancelBtn').onclick = () => {
    document.getElementById('actionModal').style.display = 'none';
    activeModalCallback = null;
};
document.getElementById('modalConfirmBtn').onclick = () => {
    document.getElementById('actionModal').style.display = 'none';
    if (activeModalCallback) activeModalCallback();
};

document.getElementById('generateBackupBtn').onclick = () => {
    openModal('Generate Full Backup', 'Are you sure you want to create a full system database backup now?', async () => {
        Swal.fire({ title: 'Generating Backup...', text: 'Please wait...', didOpen: () => Swal.showLoading(), allowOutsideClick: false });
        try {
            const fd = new URLSearchParams(); fd.append('action', 'generate_backup');
            const res = await fetch(PAGE_URL, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: fd });
            const data = await res.json();
            if (data.success) {
                Swal.fire('Success!', data.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        } catch (err) {
            Swal.fire('Error', 'Connection failed', 'error');
        }
    });
};

document.getElementById('monthlyBackupBtn').onclick = () => {
    openModal('Force Monthly Backup', 'This will overwrite this month\'s automatic backup with a fresh one. Continue?', async () => {
        Swal.fire({ title: 'Creating Monthly Backup...', text: 'Please wait...', didOpen: () => Swal.showLoading(), allowOutsideClick: false });
        try {
            const fd = new URLSearchParams(); fd.append('action', 'create_monthly_backup');
            const res = await fetch(PAGE_URL, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: fd });
            const data = await res.json();
            if (data.success) {
                Swal.fire('Success!', data.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        } catch (err) {
            Swal.fire('Error', 'Connection failed', 'error');
        }
    });
};

function confirmDelete(filename) {
    openModal('Delete Backup', `Permanently delete backup file "${filename}"?`, async () => {
        try {
            const fd = new URLSearchParams(); fd.append('action', 'delete_backup'); fd.append('filename', filename);
            const res = await fetch(PAGE_URL, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: fd });
            const data = await res.json();
            if (data.success) {
                Swal.fire('Deleted', data.message, 'success');
                loadBackupsTable();
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        } catch (err) {
            Swal.fire('Error', 'Connection failed', 'error');
        }
    });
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
    uploadZone.style.borderColor = '#cbd5e1';
    if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        document.getElementById('sqlFileInput').files = e.dataTransfer.files;
        handleFileSelect(document.getElementById('sqlFileInput'));
    }
}

document.getElementById('executeUploadRestoreBtn').onclick = () => {
    const fileInput = document.getElementById('sqlFileInput');
    if (!fileInput.files.length) {
        Swal.fire('No File Selected', 'Please choose or drop a .sql backup file to import.', 'warning');
        return;
    }
    openModal('Import & Restore Database', 'Are you sure you want to restore the database using this uploaded SQL file?', async () => {
        Swal.fire({ title: 'Restoring from File...', text: 'Please wait...', didOpen: () => Swal.showLoading(), allowOutsideClick: false });
        try {
            const formData = new FormData();
            formData.append('action', 'restore_backup');
            formData.append('backup_file', fileInput.files[0]);
            const res = await fetch(PAGE_URL, { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                Swal.fire('Restored Successfully!', data.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Restore Failed', data.message, 'error');
            }
        } catch (err) {
            Swal.fire('Error', 'Connection failed', 'error');
        }
    });
};

renderCalendar();
loadBackupsTable();
</script>