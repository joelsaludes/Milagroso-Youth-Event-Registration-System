<?php
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'milagroso_event_youth_db';

$message = '';
$error = '';
$dbExists = true;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $testConn = new mysqli($host, $username, $password, $database, 3306);
    $testConn->close();
} catch (\mysqli_sql_exception $e) {
    $dbExists = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['sql_file'])) {
    if ($_FILES['sql_file']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['sql_file']['tmp_name'];
        $sqlContent = file_get_contents($tmpName);
        
        if ($sqlContent !== false) {
            try {
                $conn = new mysqli($host, $username, $password, '', 3306);
                $conn->set_charset("utf8mb4");
                
                $queries = [];
                $len = strlen($sqlContent);
                $i = 0;
                $inSingleQuote = false;
                $inDoubleQuote = false;
                $inBacktick = false;
                $inLineComment = false;
                $inBlockComment = false;
                $query = '';
                
                while ($i < $len) {
                    $char = $sqlContent[$i];
                    $nextChar = ($i + 1 < $len) ? $sqlContent[$i + 1] : '';
                    if (!$inSingleQuote && !$inDoubleQuote && !$inBacktick && !$inBlockComment && $char == '-' && $nextChar == '-') {
                        $inLineComment = true; $query .= $char; $i++; continue;
                    }
                    if ($inLineComment) { $query .= $char; if ($char == "\n") $inLineComment = false; $i++; continue; }
                    if (!$inSingleQuote && !$inDoubleQuote && !$inBacktick && !$inLineComment && $char == '/' && $nextChar == '*') {
                        $inBlockComment = true; $query .= $char; $i++; continue;
                    }
                    if ($inBlockComment) { $query .= $char; if ($char == '/' && $sqlContent[$i-1] == '*') $inBlockComment = false; $i++; continue; }
                    if (!$inLineComment && !$inBlockComment) {
                        if ($char == "'" && !$inDoubleQuote && !$inBacktick) $inSingleQuote = !$inSingleQuote;
                        elseif ($char == '"' && !$inSingleQuote && !$inBacktick) $inDoubleQuote = !$inDoubleQuote;
                        elseif ($char == '`' && !$inSingleQuote && !$inDoubleQuote) $inBacktick = !$inBacktick;
                    }
                    $query .= $char;
                    if (!$inSingleQuote && !$inDoubleQuote && !$inBacktick && !$inLineComment && !$inBlockComment && $char == ';') {
                        $trimmed = trim($query);
                        if (!empty($trimmed)) { $cleanQuery = rtrim($trimmed, ';'); if (!empty($cleanQuery)) $queries[] = $cleanQuery; }
                        $query = '';
                    }
                    $i++;
                }
                $trimmed = trim($query);
                if (!empty($trimmed)) { $cleanQuery = rtrim($trimmed, ';'); if (!empty($cleanQuery)) $queries[] = $cleanQuery; }

                $conn->begin_transaction();
                foreach ($queries as $q) {
                    $q = trim($q);
                    if (!empty($q)) {
                        $conn->query($q);
                    }
                }
                $conn->commit();
                $conn->close();

                $message = "Database successfully imported and restored!";
                $dbExists = true;
            } catch (Exception $ex) {
                $error = "Import failed: " . $ex->getMessage();
            }
        } else {
            $error = "Failed to read uploaded SQL file.";
        }
    } else {
        $error = "File upload error occurred.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Setup & Recovery - Milagroso Youth</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'DM Sans', sans-serif; }
        body { background: #fdfbf7; color: #0f172a; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 24px; }
        .setup-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 24px; padding: 48px; max-width: 600px; width: 100%; box-shadow: 0 12px 30px rgba(0,0,0,0.03); text-align: center; }
        .logo-area { display: flex; align-items: center; justify-content: center; gap: 12px; margin-bottom: 24px; }
        .logo-area i { font-size: 32px; color: #0f172a; }
        h1 { font-size: 26px; font-weight: 800; color: #0f172a; margin-bottom: 10px; letter-spacing: -0.02em; }
        p { font-size: 15px; color: #64748b; margin-bottom: 28px; line-height: 1.6; }
        .alert-success { background: #d1fae5; color: #065f46; padding: 16px; border-radius: 14px; font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .alert-error { background: #ffe4e6; color: #9f1239; padding: 16px; border-radius: 14px; font-size: 14px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .status-badge { display: inline-flex; align-items: center; gap: 8px; padding: 8px 18px; border-radius: 30px; font-size: 13px; font-weight: 700; margin-bottom: 28px; }
        .status-ok { background: #d1fae5; color: #065f46; }
        .status-missing { background: #ffe4e6; color: #9f1239; }
        .upload-zone { border: 2.5px dashed #cbd5e1; border-radius: 18px; padding: 45px 24px; background: #f8fafc; cursor: pointer; margin-bottom: 24px; transition: all 0.2s ease; display: flex; flex-direction: column; align-items: center; gap: 10px; }
        .upload-zone.dragover { border-color: #0f172a; background: #f1f5f9; }
        .upload-zone i { font-size: 38px; color: #0f172a; margin-bottom: 4px; }
        .upload-text { font-size: 16px; font-weight: 700; color: #0f172a; }
        .upload-sub { font-size: 13px; color: #64748b; }
        .btn { background: #0f172a; color: #ffffff; border: none; padding: 16px 28px; border-radius: 14px; font-size: 15px; font-weight: 700; cursor: pointer; width: 100%; transition: background 0.2s, transform 0.1s; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 4px 12px rgba(15,23,42,0.15); }
        .btn:hover { background: #1e293b; }
        .btn:active { transform: scale(0.98); }
        .btn-success { background: #10b981; color: #ffffff; margin-top: 14px; box-shadow: 0 4px 12px rgba(16,185,129,0.2); }
        .btn-success:hover { background: #059669; }
    </style>
</head>
<body>
    <div class="setup-card">
        <div class="logo-area">
            <i class="fa-solid fa-shield-halved"></i>
            <h1>Milagroso Youth System</h1>
        </div>
        <p>Database initialization and emergency backup restoration interface. Upload your system SQL backup to restore full functionality.</p>
        
        <?php if ($dbExists): ?>
            <div><span class="status-badge status-ok"><i class="fa-solid fa-circle-check"></i> Database Status: Connected & Operational</span></div>
        <?php else: ?>
            <div><span class="status-badge status-missing"><i class="fa-solid fa-triangle-exclamation"></i> Database Status: Missing or Unreachable</span></div>
        <?php endif; ?>

        <?php if (!empty($message)): ?>
            <div class="alert-success"><i class="fa-solid fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data" id="importForm">
            <div class="upload-zone" id="dropZone">
                <i class="fa-solid fa-cloud-arrow-up"></i>
                <div class="upload-text" id="fileLabel">Drag & drop your .sql file here or click to browse</div>
                <div class="upload-sub">Accepts valid MySQL system database schema backups</div>
                <input type="file" id="sql_file" name="sql_file" accept=".sql" style="display: none;">
            </div>
            <button type="submit" class="btn"><i class="fa-solid fa-rotate-left"></i> Import & Restore Database</button>
        </form>

        <?php if ($dbExists): ?>
            <a href="index.php" class="btn btn-success"><i class="fa-solid fa-house"></i> Proceed to System Home</a>
        <?php endif; ?>
    </div>

    <script>
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('sql_file');
        const fileLabel = document.getElementById('fileLabel');

        dropZone.addEventListener('click', () => fileInput.click());

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                fileLabel.textContent = 'Selected File: ' + e.target.files[0].name;
            }
        });

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.add('dragover');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.remove('dragover');
            }, false);
        });

        dropZone.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files.length > 0) {
                fileInput.files = files;
                fileLabel.textContent = 'Selected File: ' + files[0].name;
            }
        }, false);
    </script>
</body>
</html>