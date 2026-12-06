<?php
$pageTitle = "Event Attendance Sheet";
require_once 'admin_header.php';
require_once __DIR__ . '/../badge_helper.php';

date_default_timezone_set('Asia/Manila');

$event_id = intval($_GET['event_id'] ?? $_GET['id'] ?? 0);

$eventQuery = mysqli_query($conn, "SELECT * FROM events WHERE event_id = '$event_id' LIMIT 1");
$event = $eventQuery ? mysqli_fetch_assoc($eventQuery) : null;

if (!$event) {
    echo "<script>location.href='events_list.php';</script>";
    exit();
}

$eventDate = trim($event['event_date'] ?? '');
$eventTime = trim($event['start_time'] ?? '');
$manilaNow = new DateTime('now', new DateTimeZone('Asia/Manila'));
$currentDate = $manilaNow->format('Y-m-d');
$currentTime = $manilaNow->format('H:i:s');

$startNorm = ($eventTime !== '') ? (strlen($eventTime) === 5 ? $eventTime . ':00' : $eventTime) : '00:00:00';
$hasEventStarted = ($eventDate !== '') && (
    ($currentDate > $eventDate) ||
    ($currentDate === $eventDate && $currentTime >= $startNorm)
);
$isEventPassed = ($currentDate > $eventDate);

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_attendance') {
    if (!$hasEventStarted) {
        $errorMsg = "Attendance action controls are locked because the event date and start time have not started yet.";
    } elseif ($isEventPassed) {
        $errorMsg = "Attendance status can no longer be modified because this event has already concluded.";
    } else {
        $user_id = intval($_POST['participant_id']);
        $rawStatus = trim((string)($_POST['status'] ?? ''));
        $status = (strcasecmp($rawStatus, 'Present') === 0) ? 'Present' : 'Absent';
        $adminId = intval($_SESSION['admin_id'] ?? 0);

        $conn->begin_transaction();
        try {
            $checkStmt = $conn->prepare("SELECT attendance_id FROM attendance WHERE event_id = ? AND user_id = ? LIMIT 1");
            $checkStmt->bind_param("ii", $event_id, $user_id);
            $checkStmt->execute();
            $checkRes = $checkStmt->get_result();
            $exists = ($checkRes && $checkRes->num_rows > 0);
            $checkStmt->close();

            if ($exists) {
                $updStmt = $conn->prepare("UPDATE attendance SET attendance_status = ?, recorded_at = NOW(), recorded_by = ? WHERE event_id = ? AND user_id = ?");
                $updStmt->bind_param("siii", $status, $adminId, $event_id, $user_id);
                $updStmt->execute();
                $updStmt->close();
            } else {
                $insStmt = $conn->prepare("INSERT INTO attendance (event_id, user_id, attendance_status, recorded_at, recorded_by) VALUES (?, ?, ?, NOW(), ?)");
                $insStmt->bind_param("iisi", $event_id, $user_id, $status, $adminId);
                $insStmt->execute();
                $insStmt->close();
            }

            if ($status === 'Absent') {
                $delEvalStmt = $conn->prepare("DELETE FROM event_evaluations WHERE event_id = ? AND user_id = ?");
                $delEvalStmt->bind_param("ii", $event_id, $user_id);
                $delEvalStmt->execute();
                $delEvalStmt->close();
            }

            $conn->commit();

            if ($status === 'Present') {
                checkAndAwardBadges($conn, $user_id);
            }

            echo "<script>location.href='attendance.php?event_id=$event_id';</script>";
            exit();
        } catch (Throwable $e) {
            $conn->rollback();
            $errorMsg = "Unable to update attendance and evaluation records.";
        }
    }
}

$participantsQuery = mysqli_query($conn, "SELECT u.user_id as id, u.first_name, u.last_name, u.purok, u.contact_number, COALESCE(t.team_name, 'No Team Assigned') as team_name, COALESCE(a.attendance_status, 'Not Recorded') as attendance_status FROM users u INNER JOIN event_applications ea ON u.user_id = ea.user_id AND ea.event_id = '$event_id' AND ea.application_status = 'Approved' LEFT JOIN team_members tm ON tm.event_id = '$event_id' AND tm.user_id = u.user_id LEFT JOIN teams t ON t.team_id = tm.team_id LEFT JOIN attendance a ON a.event_id = '$event_id' AND a.user_id = u.user_id ORDER BY LOWER(TRIM(u.last_name)) ASC, LOWER(TRIM(u.first_name)) ASC");

$participantRows = [];
$presentCount = 0;
$absentCount = 0;

if ($participantsQuery && mysqli_num_rows($participantsQuery) > 0) {
    while ($pRow = mysqli_fetch_assoc($participantsQuery)) {
        $pStatus = trim($pRow['attendance_status'] ?? 'Not Recorded');
        if (strcasecmp($pStatus, 'Present') === 0) {
            $presentCount++;
        } elseif (strcasecmp($pStatus, 'Absent') === 0) {
            $absentCount++;
        }
        $participantRows[] = $pRow;
    }
}

usort($participantRows, function ($a, $b) {
    $lastCmp = strnatcasecmp(trim((string)($a['last_name'] ?? '')), trim((string)($b['last_name'] ?? '')));
    if ($lastCmp !== 0) {
        return $lastCmp;
    }
    return strnatcasecmp(trim((string)($a['first_name'] ?? '')), trim((string)($b['first_name'] ?? '')));
});

$actualEventId = $event['event_id'] ?? $event_id;
$eventVenue = $event['location'] ?? 'N/A';
$eventTitle = $event['event_title'] ?? 'Event';
$systemFormalName = function_exists('setting') ? (trim((string)setting('system_name')) ?: 'Milagroso Youth Event Registration System') : 'Milagroso Youth Event Registration System';
$systemLogoRaw = function_exists('setting') ? trim((string)setting('system_logo')) : '';
$systemLogoUrl = '';
if ($systemLogoRaw !== '') {
    $systemLogoUrl = preg_match('/^https?:\/\//i', $systemLogoRaw) ? $systemLogoRaw : '../../' . ltrim($systemLogoRaw, '/');
}
?>

<link rel="stylesheet" href="../../CSS/Admins/attendance.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
.action-btn-not-started {
    opacity: 0.45;
    cursor: not-allowed;
    pointer-events: none;
}
.attendance-formal-banner {
    background: linear-gradient(135deg, #112335 0%, #193653 65%, #c2410c 100%);
    color: #ffffff;
    border-radius: 16px;
    padding: 22px 26px;
    margin-bottom: 18px;
    box-shadow: 0 10px 24px rgba(17, 35, 53, 0.14);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}
.attendance-formal-banner h2 {
    margin: 0 0 6px 0;
    font-size: 1.45rem;
    font-weight: 800;
    color: #ffffff;
}
.attendance-formal-banner p {
    margin: 0;
    font-size: 0.9rem;
    color: #e2e8f0;
}
.btn-print-sheet-custom {
    background: #ffffff;
    color: #112335;
    border: 1.5px solid #e2e8f0;
    padding: 9px 15px;
    border-radius: 10px;
    font-size: 0.88rem;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    transition: all 0.18s ease;
}
.btn-print-sheet-custom:hover {
    background: #f8fafc;
    border-color: #f59e0b;
    color: #c2410c;
    transform: translateY(-1px);
}
.attendance-summary-bar {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 22px;
}
.attendance-stat-tile {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 18px 20px;
    box-shadow: 0 6px 18px rgba(17, 35, 53, 0.05);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
}
.attendance-stat-label {
    font-size: 0.78rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    margin-bottom: 6px;
}
.attendance-stat-number {
    font-size: 1.75rem;
    font-weight: 800;
    color: #112335;
    line-height: 1;
}
.attendance-stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    flex-shrink: 0;
}
.attendance-stat-icon.present {
    background: #15803d;
    color: #ffffff;
}
.attendance-stat-icon.absent {
    background: #b91c1c;
    color: #ffffff;
}
.attendance-stat-icon.total {
    background: #e67e22;
    color: #ffffff;
}
.print-official-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    border-bottom: 2.5px solid #112335;
    padding-bottom: 16px;
    margin-bottom: 20px;
}
.print-brand-box {
    display: flex;
    align-items: center;
    gap: 14px;
}
.print-brand-logo {
    width: 58px;
    height: 58px;
    object-fit: contain;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    padding: 4px;
    background: #ffffff;
}
.print-brand-seal {
    width: 58px;
    height: 58px;
    border-radius: 12px;
    background: #112335;
    color: #f59e0b;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: 800;
    flex-shrink: 0;
}
.print-doc-badge {
    background: #fff7ed;
    border: 1.5px solid #e67e22;
    color: #112335;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
</style>

<div class="attendance-page-container">
    <div class="attendance-formal-banner no-print">
        <div>
            <h2><i class="fa-solid fa-clipboard-user" style="color: #f59e0b; margin-right: 8px;"></i>Attendance Sheet: <?= htmlspecialchars($eventTitle) ?></h2>
            <p><?= htmlspecialchars($systemFormalName) ?> &bull; Alphabetical Roster (A–Z) &bull; <?= htmlspecialchars($eventVenue) ?></p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <button type="button" class="btn-print-sheet-custom" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Print Sheet
            </button>
            <button type="button" class="btn-export-pdf" onclick="exportToPDF()">
                <i class="fa-solid fa-file-pdf"></i> Export to PDF
            </button>
            <a href="manage_event.php?id=<?= $actualEventId ?>" class="btn-back-hub">
                <i class="fa-solid fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <div class="attendance-summary-bar no-print">
        <div class="attendance-stat-tile">
            <div>
                <div class="attendance-stat-label">Total Present</div>
                <div class="attendance-stat-number"><?= $presentCount ?></div>
            </div>
            <span class="attendance-stat-icon present"><i class="fa-solid fa-user-check"></i></span>
        </div>
        <div class="attendance-stat-tile">
            <div>
                <div class="attendance-stat-label">Total Absent</div>
                <div class="attendance-stat-number"><?= $absentCount ?></div>
            </div>
            <span class="attendance-stat-icon absent"><i class="fa-solid fa-user-xmark"></i></span>
        </div>
        <div class="attendance-stat-tile">
            <div>
                <div class="attendance-stat-label">Total Approved Roster (A–Z)</div>
                <div class="attendance-stat-number"><?= count($participantRows) ?></div>
            </div>
            <span class="attendance-stat-icon total"><i class="fa-solid fa-users"></i></span>
        </div>
    </div>

    <div class="attendance-table-card printable-attendance-area" id="printableArea">
        <div class="print-event-meta" style="display: block !important; margin-bottom: 22px;">
            <div class="print-official-header">
                <div class="print-brand-box">
                    <?php if ($systemLogoUrl !== ''): ?>
                        <img src="<?= htmlspecialchars($systemLogoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="System Logo" class="print-brand-logo" crossorigin="anonymous">
                    <?php else: ?>
                        <span class="print-brand-seal"><i class="fa-solid fa-shield-halved"></i></span>
                    <?php endif; ?>
                    <div>
                        <div style="font-size: 0.78rem; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #c2410c;">Official Record &bull; Barangay Milagroso, Sogod, Southern Leyte</div>
                        <div style="font-size: 1.15rem; font-weight: 800; color: #112335; line-height: 1.2;"><?= htmlspecialchars($systemFormalName) ?></div>
                        <div style="font-size: 0.82rem; color: #475569; font-weight: 600;">Official Youth Event Attendance &amp; Evaluation Eligibility Record</div>
                    </div>
                </div>
                <div class="print-doc-badge">Official Attendance PDF</div>
            </div>

            <h2 style="font-size: 1.45rem; color: #0f172a; font-weight: 800; margin-bottom: 6px;"><?= htmlspecialchars($eventTitle) ?></h2>
            <p style="font-size: 0.92rem; color: #334155; font-weight: 600; margin-bottom: 4px;"><i class="fa-solid fa-calendar-days"></i> Date &amp; Time: <strong><?= htmlspecialchars($eventDate) ?><?= !empty($eventTime) ? ' at ' . htmlspecialchars($eventTime) : '' ?></strong></p>
            <p style="font-size: 0.92rem; color: #334155; font-weight: 600; margin-bottom: 8px;"><i class="fa-solid fa-location-dot"></i> Venue: <strong><?= htmlspecialchars($eventVenue) ?></strong></p>
            <p style="font-size: 0.95rem; color: #0f172a; font-weight: 700; margin-bottom: 0; padding: 8px 12px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px;">Total Present: <strong><?= $presentCount ?></strong> &nbsp;|&nbsp; Total Absent: <strong><?= $absentCount ?></strong> &nbsp;|&nbsp; Total Listed: <strong><?= count($participantRows) ?></strong></p>
        </div>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Participant Name (A–Z)</th>
                        <th>Purok</th>
                        <th>Contact Number</th>
                        <th>Team</th>
                        <th>Attendance Status</th>
                        <th class="no-print" style="text-align: right;">Action Controls</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $count = 1;
                    if (!empty($participantRows)) {
                        foreach ($participantRows as $row):
                            $status = trim($row['attendance_status'] ?? 'Not Recorded');
                            $badgeClass = (strcasecmp($status, 'Present') === 0) ? 'table-badge-present' : ((strcasecmp($status, 'Absent') === 0) ? 'table-badge-absent' : 'table-badge-absent');
                            $displayName = trim(($row['last_name'] ?? '') . ', ' . ($row['first_name'] ?? ''), ', ');
                    ?>
                        <tr>
                            <td><?= $count++ ?></td>
                            <td><strong><?= htmlspecialchars($displayName) ?></strong></td>
                            <td><?= htmlspecialchars($row['purok'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($row['contact_number'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($row['team_name'] ?? 'No Team Assigned') ?></td>
                            <td><span class="<?= $badgeClass ?>"><?= strtoupper($status) ?></span></td>
                            <td class="no-print" style="text-align: right;">
                                <?php if ($isEventPassed): ?>
                                    <span style="color: #64748b; font-size: 0.8rem; font-style: italic;">Locked (Event Concluded)</span>
                                <?php elseif (!$hasEventStarted): ?>
                                    <?php if (strcasecmp($status, 'Present') === 0): ?>
                                        <button type="button" class="btn-action-absent action-btn-not-started" disabled aria-disabled="true">Mark Absent</button>
                                    <?php else: ?>
                                        <button type="button" class="btn-action-present action-btn-not-started" disabled aria-disabled="true">Mark Present</button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <form action="" method="POST" style="display: inline-block;">
                                        <input type="hidden" name="action" value="update_attendance">
                                        <input type="hidden" name="participant_id" value="<?= $row['id'] ?>">
                                        <?php if (strcasecmp($status, 'Present') === 0): ?>
                                            <button type="submit" name="status" value="Absent" class="btn-action-absent">Mark Absent</button>
                                        <?php else: ?>
                                            <button type="submit" name="status" value="Present" class="btn-action-present">Mark Present</button>
                                        <?php endif; ?>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php 
                        endforeach;
                    } else {
                    ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #64748b; padding: 2rem;">No approved participants found for this event.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
function exportToPDF() {
    const element = document.getElementById('printableArea');
    const opt = {
        margin:      10,
        filename:    '<?= preg_replace('/[^a-zA-Z0-9]/', '_', $systemFormalName) ?>_Attendance_<?= preg_replace('/[^a-zA-Z0-9]/', '_', $eventTitle) ?>.pdf',
        image:       { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true, ignoreElements: (node) => node.classList && node.classList.contains('no-print') },
        jsPDF:       { unit: 'mm', format: 'a4', orientation: 'landscape' }
    };
    html2pdf().from(element).set(opt).save();
}

<?php if (!empty($errorMsg)): ?>
    Swal.fire({ icon: 'error', title: 'Action Denied', text: '<?= htmlspecialchars($errorMsg, ENT_QUOTES) ?>' });
<?php endif; ?>
</script>