<?php
session_start();
require_once '../../Database/db_connection.php';
require_once '../system_settings.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$eventId = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
if ($eventId <= 0) {
    header("Location: events_list.php");
    exit();
}

// Fetch event details
$evStmt = $conn->prepare("SELECT event_title, event_date, location FROM events WHERE event_id = ?");
$evStmt->bind_param("i", $eventId);
$evStmt->execute();
$event = $evStmt->get_result()->fetch_assoc();
$evStmt->close();

if (!$event) {
    header("Location: events_list.php");
    exit();
}

// Fetch stats
$statsStmt = $conn->prepare("SELECT COUNT(*) AS total_evals, AVG(overall_rating) AS avg_rating FROM event_evaluations WHERE event_id = ?");
$statsStmt->bind_param("i", $eventId);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();
$totalSubmissions = (int)$stats['total_evals'];
$avgRatingNum = $stats['avg_rating'] ? (float)$stats['avg_rating'] : 0.0;
$avgRating = number_format($avgRatingNum, 2);
$ratingPercent = max(0, min(100, ($avgRatingNum / 5.0) * 100));

// Fetch questions scoped to this event
$qStmt = $conn->prepare("SELECT * FROM evaluation_questions WHERE event_id = ? AND is_active = 1 ORDER BY question_id ASC");
$qStmt->bind_param("i", $eventId);
$qStmt->execute();
$questionsResult = $qStmt->get_result();
$questionsList = [];
while ($qRow = $questionsResult->fetch_assoc()) {
    $questionsList[(int)$qRow['question_id']] = $qRow;
}
$qStmt->close();

// Fetch general recommendations
$recQuery = $conn->prepare("SELECT recommendations FROM event_evaluations WHERE event_id = ? AND recommendations != ''");
$recQuery->bind_param("i", $eventId);
$recQuery->execute();
$recResult = $recQuery->get_result();
$recommendationsList = [];
while ($recRow = $recResult->fetch_assoc()) {
    $recommendationsList[] = $recRow['recommendations'];
}
$recQuery->close();

// Fetch answers scoped to this event
$answersQuery = $conn->prepare("
    SELECT q.question_id, q.question_type, a.rating_value, a.yes_no_value, a.text_answer 
    FROM event_evaluation_answers a
    JOIN event_evaluations ev ON a.evaluation_id = ev.evaluation_id
    JOIN evaluation_questions q ON a.question_id = q.question_id
    WHERE ev.event_id = ? AND q.event_id = ?
");
$answersQuery->bind_param("ii", $eventId, $eventId);
$answersQuery->execute();
$ansRes = $answersQuery->get_result();
$questionAnswers = [];
while ($ans = $ansRes->fetch_assoc()) {
    $qId = (int)$ans['question_id'];
    $questionAnswers[$qId][] = $ans;
}
$answersQuery->close();

$systemLogo = '../../' . ltrim(setting('system_logo'), '/');
$systemName = setting('system_name');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Evaluation Report - <?= htmlspecialchars($event['event_title']) ?></title>
    <style>
        @page {
            size: A4;
            margin: 10mm 15mm;
        }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #1e293b; background: #fff; margin: 0; padding: 20px; }
        .report-container { max-width: 800px; margin: 0 auto; }
        .report-header { display: flex; align-items: center; justify-content: space-between; border-bottom: 3px solid #ea580c; padding-bottom: 20px; margin-bottom: 25px; }
        .logo-area { display: flex; align-items: center; gap: 14px; }
        .logo-area img { height: 48px; width: auto; object-fit: contain; }
        .logo-area h2 { margin: 0; font-size: 18px; color: #0f172a; }
        .logo-area p { margin: 2px 0 0 0; font-size: 12px; color: #64748b; }
        .report-title-area { text-align: right; }
        .report-title-area h1 { margin: 0; font-size: 18px; color: #0f172a; text-transform: uppercase; }
        .report-title-area p { margin: 4px 0 0 0; font-size: 11px; color: #64748b; }
        
        .stats-grid { display: flex; gap: 16px; margin-bottom: 25px; }
        .stat-box { background: #fffaf5; border: 1px solid #fed7aa; border-radius: 14px; padding: 16px 18px; flex: 1; display: flex; flex-direction: column; gap: 10px; }
        .stat-box.is-rating { background: #f0f9ff; border-color: #bae6fd; }
        .stat-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .stat-badge { display: inline-block; background: #ffedd5; color: #c2410c; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; padding: 4px 10px; border-radius: 999px; }
        .stat-box.is-rating .stat-badge { background: #e0f2fe; color: #0369a1; }
        .stat-sub { font-size: 11px; font-weight: 600; color: #475569; }
        .stat-main { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
        .stat-box h3 { margin: 0; font-size: 24px; font-weight: 800; color: #0f172a; line-height: 1.1; }
        .stat-scale { font-size: 12px; font-weight: 600; color: #64748b; }
        .stat-meter { width: 100%; height: 6px; background: #e2e8f0; border-radius: 999px; overflow: hidden; }
        .stat-meter-fill { height: 100%; background: #0284c7; border-radius: 999px; }
        
        .section-title { font-size: 14px; font-weight: 700; color: #0f172a; background: #f1f5f9; padding: 8px 12px; border-left: 4px solid #0f172a; margin: 20px 0 12px 0; }
        .question-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px; margin-bottom: 10px; page-break-inside: avoid; }
        .q-title { font-weight: 600; color: #1e293b; font-size: 13px; margin-bottom: 8px; }
        .metric-row { display: flex; justify-content: space-between; padding: 6px 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; margin-bottom: 4px; font-size: 12px; }
        .rec-item { background: #f8fafc; border-left: 3px solid #ea580c; border: 1px solid #e2e8f0; padding: 10px 14px; border-radius: 0 6px 6px 0; font-size: 12px; color: #334155; margin-bottom: 6px; }
        
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body onload="window.print()">

<div class="report-container">
    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="background: #ea580c; color: #fff; border: none; padding: 10px 20px; border-radius: 6px; font-weight: 700; cursor: pointer;">Print / Save as PDF</button>
        <button onclick="window.close()" style="background: #64748b; color: #fff; border: none; padding: 10px 20px; border-radius: 6px; font-weight: 700; cursor: pointer; margin-left: 8px;">Close Window</button>
    </div>

    <div class="report-header">
        <div class="logo-area">
            <?php if (!empty(setting('system_logo'))): ?>
                <img src="<?= htmlspecialchars($systemLogo) ?>" alt="Logo">
            <?php endif; ?>
            <div>
                <h2><?= htmlspecialchars($systemName) ?></h2>
                <p>Official Event Evaluation System</p>
            </div>
        </div>
        <div class="report-title-area">
            <h1>Evaluation Report</h1>
            <p>Generated on: <?= date('F d, Y') ?></p>
        </div>
    </div>

    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px; margin-bottom: 20px;">
        <p style="margin: 0; font-size: 13px; color: #334155;">Event Title: <strong><?= htmlspecialchars($event['event_title']) ?></strong></p>
        <p style="margin: 4px 0 0 0; font-size: 12px; color: #64748b;">Event Date: <?= date('F d, Y', strtotime($event['event_date'])) ?> &bull; Venue: <?= htmlspecialchars($event['location']) ?></p>
    </div>

    <div class="stats-grid">
        <div class="stat-box">
            <div class="stat-top">
                <span class="stat-badge">Total Submissions</span>
            </div>
            <div class="stat-main">
                <h3><?= $totalSubmissions ?></h3>
                <span class="stat-sub"><?= $totalSubmissions === 1 ? 'Youth response' : 'Youth responses' ?></span>
            </div>
        </div>
        <div class="stat-box is-rating">
            <div class="stat-top">
                <span class="stat-badge">Average Overall Rating</span>
                <span class="stat-sub"><?= number_format($ratingPercent, 0) ?>% score</span>
            </div>
            <div class="stat-main">
                <h3><?= $avgRating ?> <span class="stat-scale">/ 5.00</span></h3>
                <span class="stat-sub">Satisfaction</span>
            </div>
            <div class="stat-meter">
                <div class="stat-meter-fill" style="width: <?= $ratingPercent ?>%;"></div>
            </div>
        </div>
    </div>

    <div class="section-title">1. Question-by-Question Analytics Breakdown</div>

    <?php if (!empty($questionsList)): ?>
        <?php foreach ($questionsList as $qId => $q): ?>
            <div class="question-card">
                <div class="q-title"><?= htmlspecialchars($q['question_text']) ?></div>
                <?php 
                    $answers = $questionAnswers[$qId] ?? [];
                    $type = $q['question_type'];
                ?>
                <?php if ($type === 'yes_no'): ?>
                    <?php 
                        $yesCount = 0; $noCount = 0;
                        foreach ($answers as $ans) {
                            if (trim($ans['yes_no_value']) === 'Yes') $yesCount++;
                            if (trim($ans['yes_no_value']) === 'No') $noCount++;
                        }
                    ?>
                    <div class="metric-row"><span>Yes Voted</span> <strong><?= $yesCount ?> youth participant(s)</strong></div>
                    <div class="metric-row"><span>No Voted</span> <strong><?= $noCount ?> youth participant(s)</strong></div>
                <?php elseif ($type === 'star_rating'): ?>
                    <?php 
                        $stars = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
                        foreach ($answers as $ans) {
                            $rVal = (int)$ans['rating_value'];
                            if (isset($stars[$rVal])) $stars[$rVal]++;
                        }
                    ?>
                    <?php for ($s = 5; $s >= 1; $s--): ?>
                        <div class="metric-row"><span><?= $s ?> Star(s)</span> <strong><?= $stars[$s] ?> youth participant(s)</strong></div>
                    <?php endfor; ?>
                <?php elseif ($type === 'text_comment'): ?>
                    <?php if (!empty($answers)): ?>
                        <?php foreach ($answers as $ans): ?>
                            <?php if (!empty(trim($ans['text_answer']))): ?>
                                <div class="rec-item">&bull; <?= htmlspecialchars($ans['text_answer']) ?></div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="font-size: 12px; color: #64748b; font-style: italic; margin: 0;">No comments submitted.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="section-title">2. General Participant Recommendations & Suggestions</div>
    <?php if (!empty($recommendationsList)): ?>
        <?php foreach ($recommendationsList as $rec): ?>
            <div class="rec-item">&ldquo; <?= htmlspecialchars($rec) ?> &rdquo;</div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="font-size: 12px; color: #64748b; font-style: italic; padding: 6px;">No general recommendations submitted yet.</p>
    <?php endif; ?>
</div>

</body>
</html>