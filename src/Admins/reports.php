<?php
$pageTitle = "System Reports & Analytics";
require_once 'admin_header.php';

$eventId = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
$startDate = trim($_GET['start_date'] ?? date('Y-01-01'));
$endDate = trim($_GET['end_date'] ?? date('Y-12-31'));
$statusFilter = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');
$reportPage = isset($_GET['report_page']) ? max(1, intval($_GET['report_page'])) : 1;
$perPage = 10;

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = date('Y-01-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = date('Y-12-31');
}

$eventsDropdown = [];
$evListRes = $conn->query("SELECT event_id, event_title, event_date, event_status FROM events ORDER BY event_date DESC, event_id DESC");
if ($evListRes) {
    while ($evRow = $evListRes->fetch_assoc()) {
        $eventsDropdown[] = $evRow;
    }
}

$whereClause = " WHERE 1=1";
$params = [];
$types = "";

if ($eventId > 0) {
    $whereClause .= " AND e.event_id = ?";
    $params[] = $eventId;
    $types .= "i";
} elseif (!empty($startDate) && !empty($endDate)) {
    $whereClause .= " AND (e.event_date BETWEEN ? AND ? OR DATE(ea.applied_at) BETWEEN ? AND ?)";
    $params[] = $startDate;
    $params[] = $endDate;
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
    $whereClause .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.purok LIKE ? OR e.event_title LIKE ?)";
    $searchTerm = "%" . $search . "%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "sssss";
}

$selectedEvent = null;
$eventEvaluationStats = [
    'total_evaluations' => 0,
    'avg_rating' => 0.0,
    'question_breakdown' => [],
    'feedback_list' => []
];
$eventStatusLogs = [];

if ($eventId > 0) {
    $evDetailStmt = $conn->prepare("
        SELECT e.*, c.category_name
        FROM events e
        LEFT JOIN event_categories c ON c.category_id = e.category_id
        WHERE e.event_id = ?
        LIMIT 1
    ");
    $evDetailStmt->bind_param("i", $eventId);
    $evDetailStmt->execute();
    $selectedEvent = $evDetailStmt->get_result()->fetch_assoc();
    $evDetailStmt->close();

    if ($selectedEvent) {
        $evalSumStmt = $conn->prepare("
            SELECT COUNT(*) AS total_evals, COALESCE(AVG(overall_rating), 0) AS avg_rating
            FROM event_evaluations
            WHERE event_id = ?
        ");
        $evalSumStmt->bind_param("i", $eventId);
        $evalSumStmt->execute();
        $evalSumRow = $evalSumStmt->get_result()->fetch_assoc();
        $eventEvaluationStats['total_evaluations'] = intval($evalSumRow['total_evals'] ?? 0);
        $eventEvaluationStats['avg_rating'] = round(floatval($evalSumRow['avg_rating'] ?? 0), 2);
        $evalSumStmt->close();

        $qBreakStmt = $conn->prepare("
            SELECT 
                eq.question_id,
                eq.question_text,
                eq.question_type,
                COUNT(eea.answer_id) AS response_count,
                AVG(eea.rating_value) AS avg_star,
                SUM(CASE WHEN eea.yes_no_value = 'Yes' THEN 1 ELSE 0 END) AS yes_count,
                SUM(CASE WHEN eea.yes_no_value = 'No' THEN 1 ELSE 0 END) AS no_count
            FROM evaluation_questions eq
            LEFT JOIN event_evaluation_answers eea ON eea.question_id = eq.question_id
            LEFT JOIN event_evaluations ee ON ee.evaluation_id = eea.evaluation_id AND ee.event_id = ?
            WHERE eq.is_active = 1
            GROUP BY eq.question_id, eq.question_text, eq.question_type
            ORDER BY eq.question_id ASC
        ");
        $qBreakStmt->bind_param("i", $eventId);
        $qBreakStmt->execute();
        $qBreakRes = $qBreakStmt->get_result();
        while ($qRow = $qBreakRes->fetch_assoc()) {
            $eventEvaluationStats['question_breakdown'][] = $qRow;
        }
        $qBreakStmt->close();

        $fbStmt = $conn->prepare("
            SELECT ee.evaluation_id, ee.overall_rating, ee.recommendations, ee.submitted_at, u.first_name, u.last_name, u.purok
            FROM event_evaluations ee
            INNER JOIN users u ON u.user_id = ee.user_id
            WHERE ee.event_id = ?
            ORDER BY ee.submitted_at DESC
        ");
        $fbStmt->bind_param("i", $eventId);
        $fbStmt->execute();
        $fbRes = $fbStmt->get_result();
        while ($fbRow = $fbRes->fetch_assoc()) {
            $eventEvaluationStats['feedback_list'][] = $fbRow;
        }
        $fbStmt->close();

        $histStmt = $conn->prepare("
            SELECT ash.old_status, ash.new_status, ash.changed_at, u.first_name, u.last_name
            FROM application_status_history ash
            INNER JOIN event_applications ea ON ea.application_id = ash.application_id
            INNER JOIN users u ON u.user_id = ea.user_id
            WHERE ea.event_id = ?
            ORDER BY ash.changed_at DESC
            LIMIT 25
        ");
        $histStmt->bind_param("i", $eventId);
        $histStmt->execute();
        $histRes = $histStmt->get_result();
        while ($hRow = $histRes->fetch_assoc()) {
            $eventStatusLogs[] = $hRow;
        }
        $histStmt->close();
    }
}

$summaryQuery = "
    SELECT 
        COUNT(DISTINCT ea.application_id) AS total_applications,
        SUM(CASE WHEN ea.application_status = 'Approved' THEN 1 ELSE 0 END) AS approved_count,
        SUM(CASE WHEN ea.application_status = 'Declined' THEN 1 ELSE 0 END) AS declined_count,
        SUM(CASE WHEN ea.application_status = 'Pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN ea.application_status = 'Cancelled' THEN 1 ELSE 0 END) AS cancelled_count,
        SUM(CASE WHEN a.attendance_status = 'Present' THEN 1 ELSE 0 END) AS present_count,
        SUM(CASE WHEN a.attendance_status = 'Absent' THEN 1 ELSE 0 END) AS absent_count,
        COUNT(DISTINCT ee.evaluation_id) AS evaluated_count,
        (SELECT COUNT(*) FROM users WHERE account_status = 'Active') AS total_youth_members,
        (SELECT COUNT(*) FROM events) AS total_events
    FROM event_applications ea
    INNER JOIN events e ON e.event_id = ea.event_id
    INNER JOIN users u ON u.user_id = ea.user_id
    LEFT JOIN attendance a ON a.event_id = ea.event_id AND a.user_id = ea.user_id
    LEFT JOIN event_evaluations ee ON ee.event_id = ea.event_id AND ee.user_id = ea.user_id
    " . $whereClause;

$sumStmt = $conn->prepare($summaryQuery);
if (!empty($params)) {
    $sumStmt->bind_param($types, ...$params);
}
$sumStmt->execute();
$stats = $sumStmt->get_result()->fetch_assoc();
$sumStmt->close();

$detailsQuery = "
    SELECT 
        ea.*,
        u.first_name,
        u.last_name,
        u.gender,
        u.birthday,
        u.email,
        u.contact_number,
        u.purok,
        u.barangay_address,
        u.youth_classification,
        u.sk_voter,
        e.event_title,
        e.event_date,
        e.start_time,
        e.end_time,
        e.location,
        e.event_status,
        a.attendance_status
    FROM event_applications ea
    INNER JOIN events e ON e.event_id = ea.event_id
    INNER JOIN users u ON u.user_id = ea.user_id
    LEFT JOIN attendance a ON a.event_id = ea.event_id AND a.user_id = ea.user_id
    " . $whereClause . "
    ORDER BY e.event_date DESC, ea.applied_at DESC
";

$detStmt = $conn->prepare($detailsQuery);
if (!empty($params)) {
    $detStmt->bind_param($types, ...$params);
}
$detStmt->execute();
$detailsResult = $detStmt->get_result();
$reportRows = [];
while ($r = $detailsResult->fetch_assoc()) {
    $reportRows[] = $r;
}
$detStmt->close();

$totalReportRows = count($reportRows);
$totalReportPages = max(1, (int)ceil($totalReportRows / $perPage));
if ($reportPage > $totalReportPages) {
    $reportPage = $totalReportPages;
}
$reportOffset = ($reportPage - 1) * $perPage;
$pagedReportRows = array_slice($reportRows, $reportOffset, $perPage);
$reportShowingStart = $totalReportRows > 0 ? $reportOffset + 1 : 0;
$reportShowingEnd = min($reportOffset + $perPage, $totalReportRows);

$baseQueryParams = [];
if ($eventId > 0) $baseQueryParams['event_id'] = $eventId;
if ($startDate !== date('Y-01-01')) $baseQueryParams['start_date'] = $startDate;
if ($endDate !== date('Y-12-31')) $baseQueryParams['end_date'] = $endDate;
if ($statusFilter !== '') $baseQueryParams['status'] = $statusFilter;
if ($search !== '') $baseQueryParams['search'] = $search;

function ms_report_page_url(int $p, array $baseParams): string {
    $q = $baseParams;
    $q['report_page'] = $p;
    return 'reports.php?' . http_build_query($q);
}

$totalApproved = intval($stats['approved_count'] ?? 0);
$totalPresent = intval($stats['present_count'] ?? 0);
$totalAbsent = intval($stats['absent_count'] ?? 0);
$totalEvaluated = intval($stats['evaluated_count'] ?? 0);
$attendanceRate = $totalApproved > 0 ? round(($totalPresent / $totalApproved) * 100, 1) : 0;
$evaluationRate = $totalPresent > 0 ? round(($totalEvaluated / $totalPresent) * 100, 1) : 0;
$totalAppsCount = intval($stats['total_applications'] ?? 0);
$pendingCountVal = intval($stats['pending_count'] ?? 0);
$declinedCountVal = intval($stats['declined_count'] ?? 0);
$approvalRateVal = $totalAppsCount > 0 ? round(($totalApproved / $totalAppsCount) * 100, 1) : 0;
?>

<link rel="stylesheet" href="../../CSS/Admins/reports.css">
<style>
.ms-report-hero {
    background: linear-gradient(125deg, #112335 0%, #193653 54%, #c2410c 100%);
    border-radius: 22px;
    padding: 24px 28px;
    margin-bottom: 18px;
    color: #ffffff;
    box-shadow: 0 14px 32px rgba(17, 35, 53, 0.16);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    position: relative;
    overflow: hidden;
}
.ms-report-hero::before {
    content: "";
    position: absolute;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    top: -90px;
    right: -55px;
    background: rgba(230, 126, 34, 0.22);
    pointer-events: none;
}
.ms-hero-kicker {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.22);
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.07em;
    text-transform: uppercase;
    color: #fed7aa;
    margin-bottom: 8px;
}
.ms-hero-title {
    margin: 0 0 5px 0;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.015em;
    color: #ffffff;
    position: relative;
    z-index: 1;
}
.ms-hero-sub {
    margin: 0;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.86);
    max-width: 680px;
    line-height: 1.45;
    position: relative;
    z-index: 1;
}
.ms-hero-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    position: relative;
    z-index: 1;
}
.ms-btn-pdf {
    background: #e67e22;
    color: #ffffff;
    border: none;
    padding: 10px 16px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 6px 16px rgba(230, 126, 34, 0.35);
    transition: transform 0.15s ease, background 0.15s ease;
}
.ms-btn-pdf:hover {
    background: #d35400;
    transform: translateY(-1px);
}
.ms-btn-print {
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.28);
    padding: 10px 16px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: transform 0.15s ease, background 0.15s ease;
}
.ms-btn-print:hover {
    background: rgba(255, 255, 255, 0.24);
    transform: translateY(-1px);
}
.ms-filter-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    padding: 16px 20px;
    margin-bottom: 18px;
    box-shadow: 0 6px 18px rgba(17, 35, 53, 0.04);
}
.ms-filter-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 12px;
    padding-bottom: 10px;
    border-bottom: 1px solid #f1f5f9;
}
.ms-filter-label {
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #193653;
    display: inline-flex;
    align-items: center;
    gap: 7px;
}
.ms-filter-chip {
    font-size: 11px;
    font-weight: 700;
    color: #c2410c;
    background: #fff7ed;
    border: 1px solid #fed7aa;
    padding: 3px 10px;
    border-radius: 999px;
}
.ms-kpi-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.ms-kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    padding: 16px 18px;
    box-shadow: 0 6px 18px rgba(17, 35, 53, 0.045);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    position: relative;
    overflow: hidden;
}
.ms-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px rgba(17, 35, 53, 0.08);
}
.ms-kpi-navy {
    background: linear-gradient(155deg, #ffffff 52%, #f0f9ff 100%);
    border-color: #bae6fd;
}
.ms-kpi-emerald {
    background: linear-gradient(155deg, #ffffff 52%, #ecfdf5 100%);
    border-color: #a7f3d0;
}
.ms-kpi-amber {
    background: linear-gradient(155deg, #ffffff 52%, #fffbeb 100%);
    border-color: #fde68a;
}
.ms-kpi-sky {
    background: linear-gradient(155deg, #ffffff 52%, #eff6ff 100%);
    border-color: #bfdbfe;
}
.ms-kpi-orange {
    background: linear-gradient(155deg, #ffffff 52%, #fff7ed 100%);
    border-color: #fed7aa;
}
.ms-kpi-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
}
.ms-kpi-title {
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #475569;
}
.ms-kpi-icon {
    width: 34px;
    height: 34px;
    border-radius: 11px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}
.ms-kpi-navy .ms-kpi-icon { background: #112335; color: #ffffff; }
.ms-kpi-emerald .ms-kpi-icon { background: #dcfce7; color: #15803d; }
.ms-kpi-amber .ms-kpi-icon { background: #fef3c7; color: #b45309; }
.ms-kpi-sky .ms-kpi-icon { background: #dbeafe; color: #1d4ed8; }
.ms-kpi-orange .ms-kpi-icon { background: #ffedd5; color: #e67e22; }
.ms-kpi-num {
    font-size: 24px;
    font-weight: 900;
    color: #112335;
    line-height: 1.1;
    letter-spacing: -0.02em;
}
.ms-kpi-foot {
    margin-top: 10px;
    padding-top: 8px;
    border-top: 1px dashed #e2e8f0;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
@media (max-width: 1180px) {
    .ms-kpi-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
@media (max-width: 720px) {
    .ms-kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 480px) {
    .ms-kpi-grid {
        grid-template-columns: 1fr;
    }
}
.report-event-banner {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 4px solid #e67e22;
    border-radius: 18px;
    padding: 22px 24px;
    margin-bottom: 1.5rem;
    box-shadow: 0 8px 22px rgba(17, 35, 53, 0.05);
}
.report-event-banner-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 12px;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 14px;
    margin-bottom: 16px;
}
.report-event-meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
    gap: 12px;
}
.report-meta-box {
    background: linear-gradient(155deg, #ffffff 40%, #f8fafc 100%);
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 11px 14px;
}
.report-meta-box span {
    display: block;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #193653;
    margin-bottom: 4px;
}
.report-meta-box strong {
    font-size: 13px;
    color: #112335;
}
.report-section-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    padding: 20px 24px;
    margin-bottom: 1.5rem;
    box-shadow: 0 6px 20px rgba(17, 35, 53, 0.04);
}
.ms-table-shell {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    overflow: hidden;
    margin-bottom: 1.5rem;
    box-shadow: 0 6px 20px rgba(17, 35, 53, 0.045);
}
.ms-table-headbar {
    background: linear-gradient(90deg, #112335 0%, #193653 100%);
    color: #ffffff;
    padding: 15px 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.ms-table-headbar h3 {
    margin: 0;
    font-size: 15px;
    font-weight: 800;
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    gap: 9px;
}
.ms-table-count {
    background: rgba(230, 126, 34, 0.24);
    border: 1px solid rgba(254, 215, 170, 0.35);
    color: #fed7aa;
    font-size: 11.5px;
    font-weight: 800;
    padding: 4px 11px;
    border-radius: 999px;
}
.report-section-title {
    margin: 0 0 14px 0;
    font-size: 15.5px;
    font-weight: 800;
    color: #112335;
    display: flex;
    align-items: center;
    gap: 8px;
}
.att-pill {
    display: inline-block;
    padding: 4px 11px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.02em;
}
.att-present {
    background: #dcfce7;
    color: #15803d;
}
.att-absent {
    background: #fee2e2;
    color: #b91c1c;
}
.att-none {
    background: #f1f5f9;
    color: #193653;
}
.ms-pagination-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px 22px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
}
.ms-pagination-meta {
    font-size: 12px;
    font-weight: 700;
    color: #193653;
}
.ms-pagination-links {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.ms-page-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 34px;
    height: 34px;
    padding: 0 10px;
    border-radius: 9px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #112335;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    transition: all 0.15s ease;
}
.ms-page-link:hover:not(.is-disabled):not(.is-active) {
    border-color: #e67e22;
    color: #c2410c;
    background: #fff7ed;
}
.ms-page-link.is-active {
    background: linear-gradient(135deg, #112335 0%, #e67e22 100%);
    color: #ffffff;
    border-color: transparent;
}
.ms-page-link.is-disabled {
    opacity: 0.45;
    pointer-events: none;
}
@media print {
    .admin-sidebar, .admin-topbar, .ms-report-hero, .ms-filter-panel, .ms-pagination-bar, .page-header-actions, .search-toolbar-card {
        display: none !important;
    }
    .admin-main-content {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }
    .pdf-report-header {
        display: block !important;
    }
    .report-section-card, .report-event-banner, .ms-table-shell, .ms-kpi-card, .youth-content-card {
        box-shadow: none !important;
        border: 1px solid #cbd5e1 !important;
        break-inside: avoid;
    }
}
</style>

<div class="reports-page-container">
    <div class="ms-report-hero">
        <div>
            <div class="ms-hero-kicker"><i class="fa-solid fa-chart-line"></i> Milagroso Youth Analytics Hub</div>
            <h2 class="ms-hero-title">System Reports &amp; Event Insights</h2>
            <p class="ms-hero-sub">Monitor youth registrations, attendance turnout, application statuses, and post-event evaluations across Barangay Milagroso.</p>
        </div>
        <div class="ms-hero-actions">
            <button type="button" class="ms-btn-pdf" onclick="exportPDFReport()">
                <i class="fa-solid fa-file-pdf"></i> Export PDF
            </button>
            <button type="button" class="ms-btn-print" onclick="printReportDocument()">
                <i class="fa-solid fa-print"></i> Print Report
            </button>
        </div>
    </div>

    <div class="ms-filter-panel">
        <div class="ms-filter-head">
            <span class="ms-filter-label"><i class="fa-solid fa-sliders" style="color: #e67e22;"></i> Report Filters &amp; Scope</span>
            <span class="ms-filter-chip"><?= $selectedEvent ? 'Event Mode: ' . htmlspecialchars($selectedEvent['event_title']) : 'Date Window: ' . htmlspecialchars($startDate) . ' to ' . htmlspecialchars($endDate) ?></span>
        </div>
        <form method="GET" action="reports.php" class="filter-toolbar-form" id="reportFilterForm">
            <div class="search-input-wrapper" style="flex: 1.3; min-width: 220px;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" id="reportSearchInput" placeholder="Search member, purok, email, or event..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <div class="filters-row-group" style="flex: 2.5; justify-content: flex-end; flex-wrap: wrap;">
                <select name="event_id" onchange="this.form.submit()" style="max-width: 240px;">
                    <option value="0">All Events (Date Range)</option>
                    <?php foreach ($eventsDropdown as $evOpt): ?>
                        <option value="<?= intval($evOpt['event_id']) ?>" <?= ($eventId === intval($evOpt['event_id'])) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($evOpt['event_title']) ?> (<?= date('M d, Y', strtotime($evOpt['event_date'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 0.78rem; font-weight: 700; color: #193653;">From:</span>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" onchange="this.form.submit()" <?= $eventId > 0 ? 'disabled' : '' ?> style="padding: 0.5rem; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc; font-size: 0.85rem; color: #112335;">
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 0.78rem; font-weight: 700; color: #193653;">To:</span>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" onchange="this.form.submit()" <?= $eventId > 0 ? 'disabled' : '' ?> style="padding: 0.5rem; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc; font-size: 0.85rem; color: #112335;">
                </div>

                <select name="status" onchange="this.form.submit()">
                    <option value="">All Application Statuses</option>
                    <option value="Approved" <?= ($statusFilter === 'Approved') ? 'selected' : '' ?>>Approved</option>
                    <option value="Pending" <?= ($statusFilter === 'Pending') ? 'selected' : '' ?>>Pending</option>
                    <option value="Declined" <?= ($statusFilter === 'Declined') ? 'selected' : '' ?>>Declined</option>
                    <option value="Cancelled" <?= ($statusFilter === 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>
                </select>

                <?php if ($eventId > 0 || !empty($search) || !empty($statusFilter) || $startDate !== date('Y-01-01') || $endDate !== date('Y-12-31')): ?>
                    <a href="reports.php" class="btn-clear-filters">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div id="printableReportArea">
        <div class="pdf-report-header" style="display: none; background: #ffffff; padding: 22px; border: 1px solid #e2e8f0; border-bottom: 3px solid #112335; border-radius: 12px 12px 0 0; margin-bottom: 16px; text-align: center;">
            <h2 style="color: #112335; margin: 0; font-size: 22px;">Barangay Milagroso Youth Council</h2>
            <p style="color: #475569; margin: 4px 0 0 0; font-size: 14px; font-weight: 600;">
                <?= $selectedEvent ? 'Comprehensive Event Accomplishment & Audit Report' : 'System-Wide Event Registration, Attendance & Evaluation Report' ?>
            </p>
            <div style="display: flex; justify-content: space-between; margin-top: 14px; padding-top: 10px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #193653; font-weight: 700;">
                <span>
                    Scope: <?= $selectedEvent ? htmlspecialchars($selectedEvent['event_title']) : htmlspecialchars($startDate) . ' to ' . htmlspecialchars($endDate) ?>
                </span>
                <span>Status Filter: <?= !empty($statusFilter) ? htmlspecialchars($statusFilter) : 'All Statuses' ?></span>
                <span>Generated: <?= date('F j, Y g:i A') ?></span>
            </div>
        </div>

        <?php if ($selectedEvent): ?>
            <div class="report-event-banner">
                <div class="report-event-banner-header">
                    <div>
                        <span class="badge-classification" style="margin-bottom: 6px; display: inline-block;"><?= htmlspecialchars($selectedEvent['category_name'] ?? 'Community Event') ?></span>
                        <h2 style="margin: 4px 0; color: #112335; font-size: 20px;"><?= htmlspecialchars($selectedEvent['event_title']) ?></h2>
                        <p style="margin: 4px 0 0 0; color: #475569; font-size: 13.5px;">
                            <?= htmlspecialchars($selectedEvent['short_description'] ?: ($selectedEvent['event_description'] ?? '')) ?>
                        </p>
                    </div>
                    <span class="badge-status status-<?= strtolower($selectedEvent['event_status'] ?? 'upcoming') ?>">
                        <?= htmlspecialchars($selectedEvent['event_status'] ?? 'Active') ?>
                    </span>
                </div>

                <div class="report-event-meta-grid">
                    <div class="report-meta-box">
                        <span>Event Date &amp; Schedule</span>
                        <strong>
                            <?= date('F d, Y', strtotime($selectedEvent['event_date'])) ?>
                            <?php if (!empty($selectedEvent['start_time'])): ?>
                                (<?= date('g:i A', strtotime($selectedEvent['start_time'])) ?><?= !empty($selectedEvent['end_time']) ? ' - ' . date('g:i A', strtotime($selectedEvent['end_time'])) : '' ?>)
                            <?php endif; ?>
                        </strong>
                    </div>
                    <div class="report-meta-box">
                        <span>Venue / Location</span>
                        <strong><?= htmlspecialchars($selectedEvent['location'] ?? 'N/A') ?></strong>
                    </div>
                    <div class="report-meta-box">
                        <span>Organizer</span>
                        <strong><?= htmlspecialchars($selectedEvent['organizer'] ?? 'Milagroso Youth Council') ?></strong>
                    </div>
                    <div class="report-meta-box">
                        <span>Target Age &amp; Capacity</span>
                        <strong>
                            Ages <?= intval($selectedEvent['min_age'] ?? 15) ?>–<?= intval($selectedEvent['max_age'] ?? 30) ?>
                            &bull; <?= !empty($selectedEvent['max_participants']) ? intval($selectedEvent['max_participants']) . ' Slots' : 'Unlimited Slots' ?>
                        </strong>
                    </div>
                    <div class="report-meta-box">
                        <span>Registration Window</span>
                        <strong>
                            <?= !empty($selectedEvent['registration_start']) ? date('M d, Y g:i A', strtotime($selectedEvent['registration_start'])) : 'Open' ?>
                            to
                            <?= !empty($selectedEvent['registration_deadline']) ? date('M d, Y g:i A', strtotime($selectedEvent['registration_deadline'])) : 'Event Date' ?>
                        </strong>
                    </div>
                    <div class="report-meta-box">
                        <span>Evaluation Score</span>
                        <strong>
                            <?= $eventEvaluationStats['total_evaluations'] > 0 ? number_format($eventEvaluationStats['avg_rating'], 2) . ' / 5.00 (' . $eventEvaluationStats['total_evaluations'] . ' responses)' : 'No evaluations yet' ?>
                        </strong>
                    </div>
                </div>

                <?php if (!empty($selectedEvent['event_description']) && $selectedEvent['event_description'] !== $selectedEvent['short_description']): ?>
                    <div style="margin-top: 14px; padding: 12px 14px; background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0; font-size: 13px; color: #193653;">
                        <strong style="display: block; font-size: 11px; text-transform: uppercase; color: #64748b; margin-bottom: 4px;">Event Full Details &amp; Guidelines</strong>
                        <?= nl2br(htmlspecialchars($selectedEvent['event_description'])) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="ms-kpi-grid">
            <div class="ms-kpi-card ms-kpi-navy">
                <div class="ms-kpi-top">
                    <span class="ms-kpi-title">Total Applications</span>
                    <div class="ms-kpi-icon"><i class="fa-solid fa-file-signature"></i></div>
                </div>
                <div class="ms-kpi-num"><?= $totalAppsCount ?></div>
                <div class="ms-kpi-foot">
                    <span>Youth entries</span>
                    <span><?= $approvalRateVal ?>% approved</span>
                </div>
            </div>

            <div class="ms-kpi-card ms-kpi-emerald">
                <div class="ms-kpi-top">
                    <span class="ms-kpi-title">Approved</span>
                    <div class="ms-kpi-icon"><i class="fa-solid fa-check"></i></div>
                </div>
                <div class="ms-kpi-num" style="color: #15803d;"><?= $totalApproved ?></div>
                <div class="ms-kpi-foot">
                    <span>Confirmed slots</span>
                    <span>Verified</span>
                </div>
            </div>

            <div class="ms-kpi-card ms-kpi-amber">
                <div class="ms-kpi-top">
                    <span class="ms-kpi-title">Pending / Declined</span>
                    <div class="ms-kpi-icon"><i class="fa-solid fa-hourglass-half"></i></div>
                </div>
                <div class="ms-kpi-num"><?= $pendingCountVal ?> <span style="font-size: 15px; font-weight: 700; color: #64748b;">/ <?= $declinedCountVal ?></span></div>
                <div class="ms-kpi-foot">
                    <span>Awaiting review</span>
                    <span>SK Queue</span>
                </div>
            </div>

            <div class="ms-kpi-card ms-kpi-sky">
                <div class="ms-kpi-top">
                    <span class="ms-kpi-title">Present (<?= $attendanceRate ?>%)</span>
                    <div class="ms-kpi-icon"><i class="fa-solid fa-user-check"></i></div>
                </div>
                <div class="ms-kpi-num" style="color: #1d4ed8;"><?= $totalPresent ?> <span style="font-size: 12px; font-weight: 700; color: #64748b;">(<?= $totalAbsent ?> Abs)</span></div>
                <div class="ms-kpi-foot">
                    <span>Actual turnout</span>
                    <span>Attendance</span>
                </div>
            </div>

            <div class="ms-kpi-card ms-kpi-orange">
                <div class="ms-kpi-top">
                    <span class="ms-kpi-title">Evaluated (<?= $evaluationRate ?>%)</span>
                    <div class="ms-kpi-icon"><i class="fa-solid fa-star"></i></div>
                </div>
                <div class="ms-kpi-num" style="color: #c2410c;"><?= $totalEvaluated ?></div>
                <div class="ms-kpi-foot">
                    <span>Post-event feedback</span>
                    <span>Ratings</span>
                </div>
            </div>
        </div>

        <div class="ms-table-shell">
            <div class="ms-table-headbar">
                <h3><i class="fa-solid fa-clipboard-list" style="color: #e67e22;"></i> Participant Registration &amp; Attendance Log</h3>
                <span class="ms-table-count"><?= $totalReportRows ?> Record<?= $totalReportRows === 1 ? '' : 's' ?></span>
            </div>
            <div class="table-responsive">
                <table class="admin-data-table">
                    <thead>
                        <tr>
                            <th>Participant</th>
                            <th>Demographics</th>
                            <th>Event &amp; Schedule</th>
                            <th>Application</th>
                            <th>Attendance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($pagedReportRows)): ?>
                            <?php foreach ($pagedReportRows as $row): ?>
                                <?php
                                    $attStatus = trim((string)($row['attendance_status'] ?? ''));
                                    $attClass = 'att-none';
                                    if (strcasecmp($attStatus, 'Present') === 0) $attClass = 'att-present';
                                    elseif (strcasecmp($attStatus, 'Absent') === 0) $attClass = 'att-absent';
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></strong>
                                        <span style="display: block; font-size: 0.75rem; color: #64748b;"><?= htmlspecialchars($row['email']) ?></span>
                                        <span style="display: block; font-size: 0.75rem; color: #64748b;"><?= htmlspecialchars($row['contact_number'] ?? '') ?></span>
                                    </td>
                                    <td>
                                        <span class="badge-classification"><?= htmlspecialchars($row['youth_classification']) ?></span>
                                        <span style="display: block; font-size: 0.76rem; color: #193653; margin-top: 4px;">
                                            <?= htmlspecialchars($row['purok'] . ', ' . ($row['barangay_address'] ?? 'Milagroso')) ?>
                                        </span>
                                        <span style="display: block; font-size: 0.74rem; color: #64748b;">
                                            SK Voter: <strong><?= htmlspecialchars($row['sk_voter']) ?></strong>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($row['event_title']) ?></strong>
                                        <span style="display: block; font-size: 0.75rem; color: #64748b;">
                                            <?= date('M j, Y', strtotime($row['event_date'])) ?> &bull; <?= htmlspecialchars($row['location'] ?? '') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-status status-<?= strtolower($row['application_status']) ?>">
                                            <?= htmlspecialchars($row['application_status']) ?>
                                        </span>
                                        <span style="display: block; font-size: 0.74rem; color: #64748b; margin-top: 4px;">
                                            Applied: <?= date('M j, Y', strtotime($row['applied_at'])) ?>
                                        </span>
                                        <?php if (!empty($row['shirt_size'])): ?>
                                            <span style="display: block; font-size: 0.73rem; color: #475569;">Shirt: <?= htmlspecialchars($row['shirt_size']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="att-pill <?= $attClass ?>">
                                            <?= $attStatus !== '' ? htmlspecialchars($attStatus) : 'Not Recorded' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-table-state">
                                    <i class="fa-regular fa-folder-open"></i>
                                    <p>No report records found within the selected event, date range, and filters.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($totalReportRows > 0): ?>
                <div class="ms-pagination-bar">
                    <div class="ms-pagination-meta">
                        Showing <?= $reportShowingStart ?>–<?= $reportShowingEnd ?> of <?= $totalReportRows ?> records (Page <?= $reportPage ?> of <?= $totalReportPages ?>)
                    </div>
                    <div class="ms-pagination-links">
                        <a href="<?= htmlspecialchars(ms_report_page_url(max(1, $reportPage - 1), $baseQueryParams)) ?>" class="ms-page-link <?= $reportPage <= 1 ? 'is-disabled' : '' ?>">Prev</a>
                        <?php for ($p = 1; $p <= $totalReportPages; $p++): ?>
                            <a href="<?= htmlspecialchars(ms_report_page_url($p, $baseQueryParams)) ?>" class="ms-page-link <?= $p === $reportPage ? 'is-active' : '' ?>"><?= $p ?></a>
                        <?php endfor; ?>
                        <a href="<?= htmlspecialchars(ms_report_page_url(min($totalReportPages, $reportPage + 1), $baseQueryParams)) ?>" class="ms-page-link <?= $reportPage >= $totalReportPages ? 'is-disabled' : '' ?>">Next</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($selectedEvent): ?>
            <div class="report-section-card">
                <h3 class="report-section-title"><i class="fa-solid fa-chart-bar" style="color: #e67e22;"></i> Post-Event Evaluation Question Breakdown</h3>
                <?php if (!empty($eventEvaluationStats['question_breakdown'])): ?>
                    <div class="table-responsive">
                        <table class="admin-data-table">
                            <thead>
                                <tr>
                                    <th>Evaluation Question</th>
                                    <th>Type</th>
                                    <th>Responses</th>
                                    <th>Summary Result</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($eventEvaluationStats['question_breakdown'] as $qb): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($qb['question_text']) ?></strong></td>
                                        <td><span class="badge-classification"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $qb['question_type']))) ?></span></td>
                                        <td><?= intval($qb['response_count']) ?></td>
                                        <td>
                                            <?php if ($qb['question_type'] === 'star_rating'): ?>
                                                <strong><?= intval($qb['response_count']) > 0 ? number_format(floatval($qb['avg_star']), 2) . ' / 5.00 Stars' : 'No ratings yet' ?></strong>
                                            <?php elseif ($qb['question_type'] === 'yes_no'): ?>
                                                <strong>Yes: <?= intval($qb['yes_count']) ?> &bull; No: <?= intval($qb['no_count']) ?></strong>
                                            <?php else: ?>
                                                <span>Open-ended feedback collected</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: #64748b; font-size: 13.5px; margin: 0;">No active evaluation questions configured.</p>
                <?php endif; ?>
            </div>

            <div class="report-section-card">
                <h3 class="report-section-title"><i class="fa-solid fa-comments" style="color: #e67e22;"></i> Attendee Evaluation Feedback &amp; Recommendations</h3>
                <?php if (!empty($eventEvaluationStats['feedback_list'])): ?>
                    <div class="table-responsive">
                        <table class="admin-data-table">
                            <thead>
                                <tr>
                                    <th>Attendee</th>
                                    <th>Overall Rating</th>
                                    <th>Recommendations / Remarks</th>
                                    <th>Submitted At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($eventEvaluationStats['feedback_list'] as $fb): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($fb['first_name'] . ' ' . $fb['last_name']) ?></strong>
                                            <span style="display: block; font-size: 0.75rem; color: #64748b;"><?= htmlspecialchars($fb['purok'] ?? '') ?></span>
                                        </td>
                                        <td><strong style="color: #d97706;"><?= intval($fb['overall_rating']) ?> / 5 <i class="fa-solid fa-star"></i></strong></td>
                                        <td><?= nl2br(htmlspecialchars($fb['recommendations'] ?? '')) ?></td>
                                        <td><?= date('M j, Y g:i A', strtotime($fb['submitted_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: #64748b; font-size: 13.5px; margin: 0;">No evaluation submissions recorded for this event yet.</p>
                <?php endif; ?>
            </div>

            <div class="report-section-card" style="margin-bottom: 0;">
                <h3 class="report-section-title"><i class="fa-solid fa-clock-rotate-left" style="color: #e67e22;"></i> Application Status Activity Log</h3>
                <?php if (!empty($eventStatusLogs)): ?>
                    <div class="table-responsive">
                        <table class="admin-data-table">
                            <thead>
                                <tr>
                                    <th>Applicant</th>
                                    <th>Transition</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($eventStatusLogs as $sl): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($sl['first_name'] . ' ' . $sl['last_name']) ?></strong></td>
                                        <td><?= htmlspecialchars($sl['old_status'] ?: 'New') ?> &rarr; <strong><?= htmlspecialchars($sl['new_status']) ?></strong></td>
                                        <td><?= date('M j, Y g:i A', strtotime($sl['changed_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: #64748b; font-size: 13.5px; margin: 0;">No application status transitions recorded for this event.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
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
        text: 'Please wait while we format and compile your report document.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    const headerElem = document.querySelector('.pdf-report-header');
    headerElem.style.display = 'block';

    const element = document.getElementById('printableReportArea');
    const opt = {
        margin:       8,
        filename:     'Milagroso_Youth_Event_Report_' + new Date().toISOString().slice(0,10) + '.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true },
        jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' },
        pagebreak:    { mode: ['avoid-all', 'css', 'legacy'] }
    };

    html2pdf().from(element).set(opt).save().then(() => {
        headerElem.style.display = 'none';
        Swal.fire({
            title: 'Export Successful!',
            text: 'Your PDF report has been downloaded.',
            icon: 'success',
            confirmButtonColor: '#e67e22'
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