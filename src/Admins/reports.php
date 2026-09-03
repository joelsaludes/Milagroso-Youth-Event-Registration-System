<?php
$pageTitle = "System Reports & Analytics";
require_once 'admin_header.php';

$startDate = $_GET['start_date'] ?? date('Y-01-01');
$endDate = $_GET['end_date'] ?? date('Y-12-31');
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

$whereClause = " WHERE 1=1";
$params = [];
$types = "";

if (!empty($startDate) && !empty($endDate)) {
    $whereClause .= " AND (ea.applied_at BETWEEN ? AND ? OR e.event_date BETWEEN ? AND ?)";
    $params[] = $startDate . " 00:00:00";
    $params[] = $endDate . " 23:59:59";
    $params[] = $startDate;
    $params[] = $endDate;
    $types .= "ssss";
}

if (!empty($statusFilter)) {
    $whereClause .= " AND ea.application_status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

if (!empty($search)) {
    $whereClause .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR e.event_title LIKE ?)";
    $searchTerm = "%" . $search . "%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ssss";
}

$summaryQuery = "
    SELECT 
        COUNT(ea.application_id) AS total_applications,
        SUM(CASE WHEN ea.application_status = 'Approved' THEN 1 ELSE 0 END) AS approved_count,
        SUM(CASE WHEN ea.application_status = 'Declined' THEN 1 ELSE 0 END) AS declined_count,
        SUM(CASE WHEN ea.application_status = 'Pending' THEN 1 ELSE 0 END) AS pending_count,
        (SELECT COUNT(*) FROM users) AS total_youth_members,
        (SELECT COUNT(*) FROM events) AS total_events
    FROM event_applications ea
    INNER JOIN events e ON e.event_id = ea.event_id
    INNER JOIN users u ON u.user_id = ea.user_id
    " . $whereClause;

$sumStmt = $conn->prepare($summaryQuery);
if (!empty($params)) {
    $sumStmt->bind_param($types, ...$params);
}
$sumStmt->execute();
$stats = $sumStmt->get_result()->fetch_assoc();
$sumStmt->close();

$detailsQuery = "
    SELECT ea.*, u.first_name, u.last_name, u.email, u.contact_number, u.purok, u.youth_classification, u.sk_voter, e.event_title, e.event_date 
    FROM event_applications ea
    INNER JOIN events e ON e.event_id = ea.event_id
    INNER JOIN users u ON u.user_id = ea.user_id
    " . $whereClause . "
    ORDER BY ea.applied_at DESC
";

$detStmt = $conn->prepare($detailsQuery);
if (!empty($params)) {
    $detStmt->bind_param($types, ...$params);
}
$detStmt->execute();
$detailsResult = $detStmt->get_result();
$detStmt->close();
?>

<link rel="stylesheet" href="../../CSS/Admins/reports.css">

<div class="reports-page-container">
    <div class="page-header-actions">
        <div>
            <p style="color: #64748b; font-size: 0.92rem; font-weight: 500; margin-top: 2px;">Generate, filter, and review comprehensive community event metrics and audit data.</p>
        </div>
        <div class="report-actions-group">
            <button type="button" class="btn-export-pdf" onclick="exportPDFReport()">
                <i class="fa-solid fa-file-pdf"></i> Export PDF
            </button>
            <button type="button" class="btn-print-report" onclick="printReportDocument()">
                <i class="fa-solid fa-print"></i> Print Report
            </button>
        </div>
    </div>

    <div class="search-toolbar-card">
        <form method="GET" action="reports.php" class="filter-toolbar-form" id="reportFilterForm">
            <div class="search-input-wrapper" style="flex: 1.5; min-width: 240px;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" id="reportSearchInput" placeholder="Live search member name, email, event..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <div class="filters-row-group" style="flex: 2; justify-content: flex-end;">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 0.78rem; font-weight: 700; color: #64748b;">From:</span>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" onchange="this.form.submit()" style="padding: 0.5rem; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc; font-size: 0.85rem; color: #0f172a;">
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 0.78rem; font-weight: 700; color: #64748b;">To:</span>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" onchange="this.form.submit()" style="padding: 0.5rem; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc; font-size: 0.85rem; color: #0f172a;">
                </div>

                <select name="status" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="Approved" <?= ($statusFilter === 'Approved') ? 'selected' : '' ?>>Approved</option>
                    <option value="Pending" <?= ($statusFilter === 'Pending') ? 'selected' : '' ?>>Pending</option>
                    <option value="Declined" <?= ($statusFilter === 'Declined') ? 'selected' : '' ?>>Declined</option>
                </select>

                <?php if (!empty($search) || !empty($statusFilter) || $startDate !== date('Y-01-01') || $endDate !== date('Y-12-31')): ?>
                    <a href="reports.php" class="btn-clear-filters">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 1.25rem; display: flex; align-items: center; gap: 1rem;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #0f172a; font-size: 1.2rem;">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <span style="display: block; font-size: 0.78rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Total Members</span>
                <strong style="font-size: 1.25rem; color: #0f172a;"><?= intval($stats['total_youth_members'] ?? 0) ?></strong>
            </div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 1.25rem; display: flex; align-items: center; gap: 1rem;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #0f172a; font-size: 1.2rem;">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
            <div>
                <span style="display: block; font-size: 0.78rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Total Events</span>
                <strong style="font-size: 1.25rem; color: #0f172a;"><?= intval($stats['total_events'] ?? 0) ?></strong>
            </div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 1.25rem; display: flex; align-items: center; gap: 1rem;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: #dcfce7; display: flex; align-items: center; justify-content: center; color: #16a34a; font-size: 1.2rem;">
                <i class="fa-solid fa-check"></i>
            </div>
            <div>
                <span style="display: block; font-size: 0.78rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Approved Applications</span>
                <strong style="font-size: 1.25rem; color: #16a34a;"><?= intval($stats['approved_count'] ?? 0) ?></strong>
            </div>
        </div>

        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 1.25rem; display: flex; align-items: center; gap: 1rem;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: #fee2e2; display: flex; align-items: center; justify-content: center; color: #dc2626; font-size: 1.2rem;">
                <i class="fa-solid fa-xmark"></i>
            </div>
            <div>
                <span style="display: block; font-size: 0.78rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Declined Applications</span>
                <strong style="font-size: 1.25rem; color: #dc2626;"><?= intval($stats['declined_count'] ?? 0) ?></strong>
            </div>
        </div>
    </div>

    <div class="youth-content-card" id="printableReportArea">
        <div class="pdf-report-header" style="display: none; padding: 20px 20px 10px 20px; text-align: center; border-bottom: 2px solid #0f172a; margin-bottom: 20px;">
            <h2 style="color: #0f172a; margin: 0; font-size: 22px;">Barangay Milagroso Youth Council</h2>
            <p style="color: #64748b; margin: 5px 0 0 0; font-size: 14px;">System Reports & Analytics Summary</p>
            <div style="display: flex; justify-content: space-between; margin-top: 15px; font-size: 12px; color: #334155; font-weight: bold;">
                <span>Date Range: <?= htmlspecialchars($startDate) ?> to <?= htmlspecialchars($endDate) ?></span>
                <span>Status Filter: <?= !empty($statusFilter) ? htmlspecialchars($statusFilter) : 'All Statuses' ?></span>
            </div>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 15px; text-align: left;">
                <div style="background: #f8fafc; padding: 8px; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <span style="font-size: 10px; color: #64748b; display: block;">TOTAL MEMBERS</span>
                    <strong style="font-size: 14px; color: #0f172a;"><?= intval($stats['total_youth_members'] ?? 0) ?></strong>
                </div>
                <div style="background: #f8fafc; padding: 8px; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <span style="font-size: 10px; color: #64748b; display: block;">TOTAL EVENTS</span>
                    <strong style="font-size: 14px; color: #0f172a;"><?= intval($stats['total_events'] ?? 0) ?></strong>
                </div>
                <div style="background: #f8fafc; padding: 8px; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <span style="font-size: 10px; color: #64748b; display: block;">APPROVED APPLICATIONS</span>
                    <strong style="font-size: 14px; color: #16a34a;"><?= intval($stats['approved_count'] ?? 0) ?></strong>
                </div>
                <div style="background: #f8fafc; padding: 8px; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <span style="font-size: 10px; color: #64748b; display: block;">DECLINED APPLICATIONS</span>
                    <strong style="font-size: 14px; color: #dc2626;"><?= intval($stats['declined_count'] ?? 0) ?></strong>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>Participant Name</th>
                        <th>Event Title</th>
                        <th>Classification</th>
                        <th>Purok</th>
                        <th>SK Voter</th>
                        <th>Applied Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($detailsResult && $detailsResult->num_rows > 0): ?>
                        <?php while ($row = $detailsResult->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></strong>
                                    <span style="display: block; font-size: 0.75rem; color: #64748b;"><?= htmlspecialchars($row['email']) ?></span>
                                </td>
                                <td><strong><?= htmlspecialchars($row['event_title']) ?></strong></td>
                                <td><span class="badge-classification"><?= htmlspecialchars($row['youth_classification']) ?></span></td>
                                <td><?= htmlspecialchars($row['purok']) ?></td>
                                <td><strong><?= htmlspecialchars($row['sk_voter']) ?></strong></td>
                                <td><?= date('M j, Y', strtotime($row['applied_at'])) ?></td>
                                <td>
                                    <span class="badge-status status-<?= strtolower($row['application_status']) ?>">
                                        <?= htmlspecialchars($row['application_status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-table-state">
                                <i class="fa-regular fa-folder-open"></i>
                                <p>No report records found within the selected date range and filters.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
let reportSearchTimeout;
document.getElementById('reportSearchInput').addEventListener('input', function() {
    clearTimeout(reportSearchTimeout);
    const form = document.getElementById('reportFilterForm');
    reportSearchTimeout = setTimeout(() => {
        form.submit();
    }, 400);
});

function exportPDFReport() {
    Swal.fire({
        title: 'Generating PDF Report...',
        text: 'Please wait while we format and compile your professional report document.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    const headerElem = document.querySelector('.pdf-report-header');
    headerElem.style.display = 'block';

    const element = document.getElementById('printableReportArea');
    const opt = {
        margin:       10,
        filename:     'Milagroso_Youth_System_Report_' + new Date().toISOString().slice(0,10) + '.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true },
        jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' }
    };

    html2pdf().from(element).set(opt).save().then(() => {
        headerElem.style.display = 'none';
        Swal.fire({
            title: 'Export Successful!',
            text: 'Your professional PDF report has been successfully downloaded.',
            icon: 'success',
            confirmButtonColor: '#f25c43'
        });
    });
}

function printReportDocument() {
    const headerElem = document.querySelector('.pdf-report-header');
    headerElem.style.display = 'block';
    window.print();
    setTimeout(() => {
        headerElem.style.display = 'none';
    }, 1000);
}
</script>

        </main>
    </div>
</body>
</html>