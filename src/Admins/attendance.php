<?php
$pageTitle = "Event Attendance Sheet";
require_once 'admin_header.php';
require_once __DIR__ . '/../badge_helper.php';

$event_id = intval($_GET['event_id'] ?? $_GET['id'] ?? 0);

$eventQuery = mysqli_query($conn, "SELECT * FROM events WHERE event_id = '$event_id' LIMIT 1");
$event = $eventQuery ? mysqli_fetch_assoc($eventQuery) : null;

if (!$event) {
    echo "<script>location.href='events_list.php';</script>";
    exit();
}

$currentDate = date('Y-m-d');
$eventDate = $event['event_date'] ?? '';
$isEventPassed = ($currentDate > $eventDate);

$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_attendance') {
    if ($isEventPassed) {
        $errorMsg = "Attendance status can no longer be modified because this event has already concluded.";
    } else {
        $user_id = intval($_POST['participant_id']);
        $status = mysqli_real_escape_string($conn, $_POST['status']);

        $checkExisting = mysqli_query($conn, "SELECT attendance_id FROM attendance WHERE event_id = '$event_id' AND user_id = '$user_id' LIMIT 1");
        if ($checkExisting && mysqli_num_rows($checkExisting) > 0) {
            mysqli_query($conn, "UPDATE attendance SET attendance_status = '$status', recorded_at = NOW(), recorded_by = '" . $_SESSION['admin_id'] . "' WHERE event_id = '$event_id' AND user_id = '$user_id'");
        } else {
            mysqli_query($conn, "INSERT INTO attendance (event_id, user_id, attendance_status, recorded_at, recorded_by) VALUES ('$event_id', '$user_id', '$status', NOW(), '" . $_SESSION['admin_id'] . "')");
        }

        if (strcasecmp($status, 'Present') === 0) {
            checkAndAwardBadges($conn, $user_id);
        }

        echo "<script>location.href='attendance.php?event_id=$event_id';</script>";
        exit();
    }
}

$participantsQuery = mysqli_query($conn, "SELECT u.user_id as id, u.first_name, u.last_name, u.purok, u.contact_number, COALESCE(t.team_name, 'No Team Assigned') as team_name, COALESCE(a.attendance_status, 'Not Recorded') as attendance_status FROM users u INNER JOIN event_applications ea ON u.user_id = ea.user_id AND ea.event_id = '$event_id' AND ea.application_status = 'Approved' LEFT JOIN team_members tm ON tm.event_id = '$event_id' AND tm.user_id = u.user_id LEFT JOIN teams t ON t.team_id = tm.team_id LEFT JOIN attendance a ON a.event_id = '$event_id' AND a.user_id = u.user_id ORDER BY u.last_name ASC");

$actualEventId = $event['event_id'] ?? $event_id;
$eventTime = $event['start_time'] ?? '';
$eventVenue = $event['location'] ?? 'N/A';
$eventTitle = $event['event_title'] ?? 'Event';
?>

<link rel="stylesheet" href="../../CSS/Admins/attendance.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="attendance-page-container">
    <div class="attendance-header-card no-print">
        <div>
            <h2>Attendance: <?= htmlspecialchars($eventTitle) ?></h2>
            <p>Record participant check-ins or export the printable attendance sheet.</p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <button type="button" class="btn-print-sheet" onclick="window.print()">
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

    <div class="attendance-table-card printable-attendance-area" id="printableArea">
        <div class="print-event-meta" style="display: block !important; margin-bottom: 25px; border-bottom: 2px solid #0f172a; padding-bottom: 15px;">
            <h2 style="font-size: 1.6rem; color: #0f172a; font-weight: 800; margin-bottom: 8px;"><?= htmlspecialchars($eventTitle) ?></h2>
            <p style="font-size: 0.95rem; color: #334155; font-weight: 600; margin-bottom: 4px;"><i class="fa-solid fa-calendar-days"></i> Date & Time: <strong><?= htmlspecialchars($eventDate) ?><?= !empty($eventTime) ? ' at ' . htmlspecialchars($eventTime) : '' ?></strong></p>
            <p style="font-size: 0.95rem; color: #334155; font-weight: 600; margin-bottom: 4px;"><i class="fa-solid fa-location-dot"></i> Venue: <strong><?= htmlspecialchars($eventVenue) ?></strong></p>
        </div>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Participant Name</th>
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
                    if ($participantsQuery && mysqli_num_rows($participantsQuery) > 0) {
                        while ($row = mysqli_fetch_assoc($participantsQuery)): 
                            $status = trim($row['attendance_status'] ?? 'Not Recorded');
                            $badgeClass = (strcasecmp($status, 'Present') === 0) ? 'table-badge-present' : ((strcasecmp($status, 'Absent') === 0) ? 'table-badge-absent' : 'table-badge-absent');
                    ?>
                        <tr>
                            <td><?= $count++ ?></td>
                            <td><strong><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></strong></td>
                            <td><?= htmlspecialchars($row['purok'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($row['contact_number'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($row['team_name'] ?? 'No Team Assigned') ?></td>
                            <td><span class="<?= $badgeClass ?>"><?= strtoupper($status) ?></span></td>
                            <td class="no-print" style="text-align: right;">
                                <?php if ($isEventPassed): ?>
                                    <span style="color: #64748b; font-size: 0.8rem; font-style: italic;">Locked (Event Concluded)</span>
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
                        endwhile;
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
        filename:    'Attendance_<?= preg_replace('/[^a-zA-Z0-9]/', '_', $eventTitle) ?>.pdf',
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