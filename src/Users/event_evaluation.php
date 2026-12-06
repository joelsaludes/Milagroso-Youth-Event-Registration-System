<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once '../../Database/db_connection.php';
require_once '../system_settings.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = intval($_SESSION['user_id']);
$eventId = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;

if ($eventId <= 0) {
    header("Location: home.php?no_eval_redirect=1");
    exit;
}

function asset_path($path) {
    if (empty($path)) return '';
    if (preg_match('/^https?:\/\//i', $path)) return $path;
    return '../../' . ltrim($path, '/');
}

function resolve_event_end_timestamp($eventDate, $endTime) {
    $datePart = trim((string)($eventDate ?? ''));
    if ($datePart === '') {
        return null;
    }

    $timePart = trim((string)($endTime ?? ''));
    if ($timePart === '') {
        $endDateTimeStr = $datePart . ' 23:59:59';
    } else {
        $endDateTimeStr = $datePart . ' ' . $timePart;
    }

    $ts = strtotime($endDateTimeStr);
    return ($ts !== false) ? $ts : null;
}

$favicon = function_exists('setting') ? asset_path(setting('favicon')) : '';
$systemLogo = function_exists('setting') ? asset_path(setting('system_logo')) : '';
$systemNameEscaped = function_exists('setting_html') ? setting_html('system_name') : 'Milagroso Youth Event Evaluation';

$chkStmt = $conn->prepare("
    SELECT e.event_id, e.event_title, e.event_date, e.start_time, e.end_time, e.location, e.event_description, a.attendance_status
    FROM events e
    INNER JOIN attendance a ON e.event_id = a.event_id AND a.user_id = ?
    WHERE e.event_id = ?
    LIMIT 1
");
$chkStmt->bind_param("ii", $userId, $eventId);
$chkStmt->execute();
$eventData = $chkStmt->get_result()->fetch_assoc();
$chkStmt->close();

if (!$eventData || strcasecmp(trim($eventData['attendance_status'] ?? ''), 'Present') !== 0) {
    header("Location: home.php?no_eval_redirect=1");
    exit;
}

$eventEndTimestamp = resolve_event_end_timestamp($eventData['event_date'] ?? '', $eventData['end_time'] ?? '');

$evalCheck = $conn->prepare("SELECT evaluation_id FROM event_evaluations WHERE event_id = ? AND user_id = ?");
$evalCheck->bind_param("ii", $eventId, $userId);
$evalCheck->execute();
$alreadyEvaluated = $evalCheck->get_result()->num_rows > 0;
$evalCheck->close();

$successMsg = '';
$errorMsg = '';

$yesNoQuestions = [];
$starQuestions = [];
$textQuestions = [];

$qStmt = $conn->prepare("SELECT * FROM evaluation_questions WHERE event_id = ? AND is_active = 1 ORDER BY question_id ASC");
$qStmt->bind_param("i", $eventId);
$qStmt->execute();
$qResult = $qStmt->get_result();
if ($qResult) {
    while ($row = $qResult->fetch_assoc()) {
        $qId = (int)$row['question_id'];
        if ($row['question_type'] === 'yes_no') {
            $yesNoQuestions[$qId] = $row;
        } elseif ($row['question_type'] === 'star_rating') {
            $starQuestions[$qId] = $row;
        } else {
            $textQuestions[$qId] = $row;
        }
    }
}
$qStmt->close();

$totalRequiredItems = count($yesNoQuestions) + 1 + count($starQuestions) + count($textQuestions) + 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadyEvaluated) {
    $verifyPresentStmt = $conn->prepare("
        SELECT 1
        FROM attendance
        WHERE event_id = ? AND user_id = ? AND attendance_status = 'Present'
        LIMIT 1
    ");
    $verifyPresentStmt->bind_param("ii", $eventId, $userId);
    $verifyPresentStmt->execute();
    $isStrictlyPresent = $verifyPresentStmt->get_result()->num_rows > 0;
    $verifyPresentStmt->close();

    if (!$isStrictlyPresent) {
        header("Location: home.php?no_eval_redirect=1");
        exit;
    }

    $overallRating = intval($_POST['overall_rating'] ?? 0);
    $recommendations = trim($_POST['recommendations'] ?? '');
    $answers = isset($_POST['answers']) && is_array($_POST['answers']) ? $_POST['answers'] : [];

    $allQuestionsCombined = $yesNoQuestions + $starQuestions + $textQuestions;

    $missingFields = false;
    if ($overallRating < 1 || $overallRating > 5) {
        $missingFields = true;
    }
    if ($recommendations === '') {
        $missingFields = true;
    }

    foreach ($allQuestionsCombined as $qIdKey => $qDetails) {
        if (!isset($answers[$qIdKey]) || trim((string)$answers[$qIdKey]) === '') {
            $missingFields = true;
            break;
        }
    }

    if ($missingFields) {
        $errorMsg = "Please answer all required evaluation questions and provide your recommendations before submitting.";
    } else {
        $conn->begin_transaction();
        try {
            $insEval = $conn->prepare("INSERT INTO event_evaluations (event_id, user_id, overall_rating, recommendations) VALUES (?, ?, ?, ?)");
            $insEval->bind_param("iiis", $eventId, $userId, $overallRating, $recommendations);
            $insEval->execute();
            $evaluationId = (int)$insEval->insert_id;
            $insEval->close();

            $insAns = $conn->prepare("INSERT INTO event_evaluation_answers (evaluation_id, question_id, rating_value, yes_no_value, text_answer) VALUES (?, ?, ?, ?, ?)");

            foreach ($answers as $qId => $val) {
                $qIdInt = intval($qId);
                if (!isset($allQuestionsCombined[$qIdInt])) {
                    continue;
                }

                $rVal = null;
                $ynVal = null;
                $tVal = null;

                $qType = $allQuestionsCombined[$qIdInt]['question_type'];
                if ($qType === 'star_rating') {
                    $rVal = intval($val);
                } elseif ($qType === 'yes_no') {
                    $ynVal = ($val === 'Yes') ? 'Yes' : 'No';
                } else {
                    $tVal = trim((string)$val);
                }

                $insAns->bind_param("iiiss", $evaluationId, $qIdInt, $rVal, $ynVal, $tVal);
                $insAns->execute();
            }
            $insAns->close();

            $conn->commit();
            $alreadyEvaluated = true;
            $successMsg = "Thank you! Your event evaluation has been successfully submitted.";
        } catch (Exception $e) {
            $conn->rollback();
            if ($e instanceof mysqli_sql_exception && (int)$e->getCode() === 1062) {
                $alreadyEvaluated = true;
            } else {
                $errorMsg = "An error occurred while saving your evaluation. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Milagroso Youth Event Evaluation | <?= $systemNameEscaped ?></title>
    <?php if (!empty($favicon)): ?>
        <link rel="icon" type="image/png" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html {
            overflow-x: hidden;
        }
        body {
            background: radial-gradient(circle at top left, #fff7ed 0%, #f0f9ff 48%, #f8fafc 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            color: #1e293b;
            min-height: 100vh;
            overflow-x: hidden;
        }
        .eval-wrapper {
            width: 100%;
            max-width: 880px;
            margin: 24px auto 48px auto;
            padding: 0 14px;
            min-width: 0;
        }
        @media (min-width: 1220px) {
            body.has-active-eval {
                padding-right: 304px;
            }
            body.has-active-eval .eval-wrapper {
                margin: 32px auto 56px auto;
            }
        }
        .eval-card {
            background: #ffffff;
            border-radius: 22px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 16px 36px rgba(15, 23, 42, 0.08);
            width: 100%;
            min-width: 0;
        }
        .eval-hero {
            background: linear-gradient(125deg, #c2410c 0%, #ea580c 48%, #0284c7 100%);
            color: #ffffff;
            padding: 24px 22px;
            border-radius: 22px 22px 0 0;
            position: relative;
            min-width: 0;
        }
        .eval-brand-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }
        .eval-brand-identity {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.28);
            backdrop-filter: blur(6px);
            padding: 8px 12px;
            border-radius: 16px;
            max-width: 100%;
            min-width: 0;
        }
        .eval-brand-identity > div:last-child {
            min-width: 0;
        }
        .eval-logo-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.16);
        }
        .eval-logo-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 4px;
        }
        .eval-brand-name {
            font-size: 12.5px;
            font-weight: 800;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #ffffff;
            line-height: 1.25;
            overflow-wrap: anywhere;
        }
        .eval-brand-sub {
            font-size: 11px;
            color: #ffedd5;
            font-weight: 500;
            overflow-wrap: anywhere;
        }
        .eval-vibe-badge {
            background: #fef3c7;
            color: #78350f;
            font-size: 12px;
            font-weight: 800;
            padding: 7px 14px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
            flex-shrink: 0;
        }
        .eval-hero h2 {
            margin: 0 0 10px 0;
            font-size: clamp(20px, 4vw, 27px);
            font-weight: 800;
            letter-spacing: -0.3px;
            color: #ffffff;
            line-height: 1.2;
            overflow-wrap: anywhere;
        }
        .eval-meta-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }
        .eval-meta-pill {
            background: rgba(15, 23, 42, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #ffffff;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            max-width: 100%;
            overflow-wrap: anywhere;
        }
        .eval-body-inner {
            padding: 20px 18px 28px 18px;
            min-width: 0;
        }
        .eval-progress-card {
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 16px;
            padding: 14px 16px;
            margin-bottom: 16px;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
            position: sticky;
            top: 10px;
            z-index: 45;
            width: 100%;
            min-width: 0;
        }
        .eval-progress-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 10px;
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
        }
        .eval-progress-top > span:first-child {
            min-width: 0;
        }
        .eval-progress-count {
            background: #ffedd5;
            color: #c2410c;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;
        }
        .eval-progress-track {
            width: 100%;
            height: 9px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
        }
        .eval-progress-fill {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #f97316 0%, #0284c7 100%);
            border-radius: 999px;
            transition: width 0.25s ease;
        }
        .eval-progress-hint {
            margin-top: 8px;
            font-size: 11.5px;
            color: #64748b;
            font-weight: 600;
            line-height: 1.35;
        }
        @media (min-width: 1080px) {
            .eval-progress-card {
                position: fixed;
                top: 24px;
                right: 20px;
                width: 268px;
                margin-bottom: 0;
                z-index: 60;
            }
            .eval-progress-top {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
        }
        .anon-banner,
        .verified-banner {
            padding: 14px 16px;
            border-radius: 16px;
            margin-bottom: 16px;
            display: flex;
            gap: 12px;
            align-items: flex-start;
            font-size: 13px;
            line-height: 1.55;
            min-width: 0;
        }
        .anon-banner {
            background: linear-gradient(135deg, #eff6ff 0%, #f0f9ff 100%);
            border: 1px solid #bae6fd;
            color: #0c4a6e;
        }
        .anon-banner > div,
        .verified-banner > div {
            min-width: 0;
            overflow-wrap: anywhere;
        }
        .anon-banner i {
            font-size: 17px;
            margin-top: 2px;
            color: #0284c7;
            flex-shrink: 0;
        }
        .verified-banner {
            background: linear-gradient(135deg, #f0fdf4 0%, #ecfeff 100%);
            border: 1px solid #bbf7d0;
            color: #14532d;
            margin-bottom: 20px;
        }
        .verified-banner i {
            font-size: 17px;
            margin-top: 2px;
            color: #16a34a;
            flex-shrink: 0;
        }
        .section-pill-header {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 800;
            margin: 22px 0 12px 0;
            letter-spacing: 0.2px;
            max-width: 100%;
            overflow-wrap: anywhere;
        }
        .section-pill-header.part-one {
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }
        .section-pill-header.part-two {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        .section-pill-header.part-three {
            background: #ffedd5;
            color: #c2410c;
            border: 1px solid #fed7aa;
        }
        .question-box {
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 14px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            min-width: 0;
        }
        .question-box:hover {
            border-color: #fdba74;
            box-shadow: 0 8px 18px rgba(234, 88, 12, 0.07);
        }
        .question-box.is-answered {
            border-color: #86efac;
            background: #fafffb;
        }
        .question-title {
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 12px;
            font-size: 14.5px;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }
        .star-group {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 26px;
            color: #cbd5e1;
        }
        .star-group i {
            cursor: pointer;
            transition: transform 0.15s ease, color 0.15s ease;
        }
        .star-group i:hover {
            transform: scale(1.14);
            color: #fbbf24;
        }
        .star-group i.active {
            color: #f59e0b;
        }
        .rating-badge-label {
            margin-left: 4px;
            font-size: 12px;
            font-weight: 700;
            color: #92400e;
            background: #fef3c7;
            padding: 4px 10px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .yes-no-options {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .choice-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            border-radius: 999px;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .choice-chip:hover {
            border-color: #0284c7;
            background: #f0f9ff;
            color: #0369a1;
        }
        .choice-chip input[type="radio"] {
            accent-color: #ea580c;
            width: 16px;
            height: 16px;
            cursor: pointer;
            margin: 0;
        }
        textarea.eval-input {
            width: 100%;
            max-width: 100%;
            padding: 13px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 12px;
            font-family: inherit;
            font-size: 14px;
            line-height: 1.55;
            color: #0f172a;
            background: #f8fafc;
            resize: vertical;
            min-height: 100px;
            outline: none;
            transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
        }
        textarea.eval-input:focus {
            background: #ffffff;
            border-color: #ea580c;
            box-shadow: 0 0 0 4px rgba(234, 88, 12, 0.12);
        }
        .btn-submit-eval {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
            color: #fff;
            border: none;
            padding: 14px 22px;
            border-radius: 14px;
            font-weight: 800;
            width: 100%;
            cursor: pointer;
            font-size: 15.5px;
            box-shadow: 0 10px 22px rgba(234, 88, 12, 0.25);
            transition: transform 0.15s ease, box-shadow 0.2s ease, opacity 0.2s ease, filter 0.2s ease;
            margin-top: 20px;
        }
        .btn-submit-eval:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 14px 26px rgba(234, 88, 12, 0.32);
        }
        .btn-submit-eval:disabled,
        .btn-submit-eval.is-inactive {
            opacity: 0.45;
            filter: blur(0.6px);
            cursor: not-allowed;
            pointer-events: none;
            box-shadow: none;
        }
        .success-card {
            text-align: center;
            padding: 36px 16px;
        }
        @media (min-width: 641px) {
            .eval-wrapper {
                margin: 34px auto 56px auto;
                padding: 0 18px;
            }
            .eval-hero {
                padding: 30px 32px 26px 32px;
            }
            .eval-body-inner {
                padding: 28px 32px 34px 32px;
            }
            .question-box {
                padding: 20px 22px;
                margin-bottom: 16px;
            }
            .star-group {
                gap: 10px;
                font-size: 28px;
            }
        }
    </style>
</head>
<body class="<?= (empty($successMsg) && !$alreadyEvaluated) ? 'has-active-eval' : '' ?>">

<div class="eval-wrapper">
    <div class="eval-card">
        <div class="eval-hero">
            <div class="eval-brand-bar">
                <div class="eval-brand-identity">
                    <div class="eval-logo-box">
                        <?php if (!empty($systemLogo)): ?>
                            <img src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>" alt="Milagroso Youth Event Evaluation Logo">
                        <?php else: ?>
                            <i class="fa-solid fa-sparkles" style="color: #ea580c; font-size: 22px;"></i>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div class="eval-brand-name">Milagroso Youth Event Evaluation</div>
                        <div class="eval-brand-sub"><?= $systemNameEscaped ?> &bull; Youth Voice &amp; Feedback</div>
                    </div>
                </div>
                <div class="eval-vibe-badge">
                    <i class="fa-solid fa-bolt"></i> Post-Event Feedback
                </div>
            </div>

            <h2>Share Your Event Experience!</h2>
            <div class="eval-meta-pills">
                <span class="eval-meta-pill"><i class="fa-solid fa-calendar-star"></i> <?= htmlspecialchars($eventData['event_title'] ?? '') ?></span>
                <span class="eval-meta-pill"><i class="fa-regular fa-calendar"></i> <?= date('F d, Y', strtotime($eventData['event_date'])) ?></span>
                <?php if (!empty($eventData['location'])): ?>
                    <span class="eval-meta-pill"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($eventData['location']) ?></span>
                <?php endif; ?>
                <?php if (!empty($eventData['end_time'])): ?>
                    <span class="eval-meta-pill"><i class="fa-regular fa-clock"></i> Ended <?= date('g:i A', strtotime($eventData['end_time'])) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="eval-body-inner">
            <div class="anon-banner" role="note">
                <i class="fa-solid fa-user-secret"></i>
                <div>
                    <strong>Anonymous Evaluation Notice:</strong><br>
                    Your answers and feedback are recorded anonymously so your personal identity is not tied to your evaluation comments. Please answer honestly and avoid writing your full name or personal contact details inside open-ended text boxes.
                </div>
            </div>

            <?php if (!empty($successMsg) || $alreadyEvaluated): ?>
                <div class="success-card">
                    <i class="fa-solid fa-circle-check" style="font-size: 56px; color: #16a34a; margin-bottom: 16px;"></i>
                    <h3 style="color: #0f172a; margin: 0 0 8px 0; font-size: 22px;">Evaluation Completed Successfully!</h3>
                    <p style="color: #64748b; margin: 0 0 24px 0;">Thank you for helping make Milagroso youth activities even better.</p>
                    <a href="home.php?no_eval_redirect=1" class="btn-submit-eval" style="text-decoration: none; display: inline-block; max-width: 260px; margin-top: 0;">Back to Home</a>
                </div>
            <?php else: ?>
                <div class="verified-banner">
                    <i class="fa-solid fa-clipboard-check"></i>
                    <div>
                        <strong>Present Attendance Verified:</strong><br>
                        The event is wrapped up—now it's your turn to shine! Complete all required items below to submit your anonymous evaluation.
                    </div>
                </div>

                <div class="eval-progress-card" aria-live="polite">
                    <div class="eval-progress-top">
                        <span><i class="fa-solid fa-chart-simple" style="color: #ea580c; margin-right: 6px;"></i> Your Completion Progress</span>
                        <span class="eval-progress-count" id="evalProgressText">0 / <?= (int)$totalRequiredItems ?> Answered (0%)</span>
                    </div>
                    <div class="eval-progress-track">
                        <div class="eval-progress-fill" id="evalProgressBar"></div>
                    </div>
                    <div class="eval-progress-hint">Stays visible as you scroll through all questions.</div>
                </div>

                <?php if (!empty($errorMsg)): ?>
                    <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:12px; margin-bottom:20px;"><?= htmlspecialchars($errorMsg) ?></div>
                <?php endif; ?>

                <form method="POST" action="event_evaluation.php?event_id=<?= $eventId ?>" id="evaluationForm" onsubmit="return validateEvaluationForm()">

                    <?php if (!empty($yesNoQuestions)): ?>
                        <div class="section-pill-header part-one"><i class="fa-solid fa-circle-check"></i> Part I: Relevance &amp; Logistics</div>
                        <?php foreach ($yesNoQuestions as $q): ?>
                            <div class="question-box eval-item-card" data-eval-type="yes_no">
                                <div class="question-title"><?= htmlspecialchars($q['question_text'] ?? '') ?> <span style="color: #dc2626;">*</span></div>
                                <div class="yes-no-options">
                                    <label class="choice-chip"><input type="radio" name="answers[<?= (int)$q['question_id'] ?>]" value="Yes"> Yes</label>
                                    <label class="choice-chip"><input type="radio" name="answers[<?= (int)$q['question_id'] ?>]" value="No"> No</label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="section-pill-header part-two"><i class="fa-solid fa-star"></i> Part II: Performance &amp; Quality Ratings</div>

                    <div class="question-box eval-item-card" data-eval-type="star" data-target-input="overall_rating" data-label-id="overallStarLabel">
                        <div class="question-title">Overall Event Rating (1 to 5 Stars) <span style="color: #dc2626;">*</span></div>
                        <div class="star-group" id="overallStars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fa-solid fa-star" data-value="<?= $i ?>" onclick="setRating('overall_rating', <?= $i ?>)"></i>
                            <?php endfor; ?>
                            <span class="rating-badge-label" id="overallStarLabel">Tap a star</span>
                        </div>
                        <input type="hidden" name="overall_rating" id="overall_rating" value="">
                    </div>

                    <?php foreach ($starQuestions as $q): ?>
                        <?php $qidInt = (int)$q['question_id']; ?>
                        <div class="question-box eval-item-card" data-eval-type="star" data-target-input="q_val_<?= $qidInt ?>" data-label-id="q_star_label_<?= $qidInt ?>">
                            <div class="question-title"><?= htmlspecialchars($q['question_text'] ?? '') ?> <span style="color: #dc2626;">*</span></div>
                            <div class="star-group" data-qid="<?= $qidInt ?>">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fa-solid fa-star" data-value="<?= $i ?>" onclick="setQuestionRating(<?= $qidInt ?>, <?= $i ?>)"></i>
                                <?php endfor; ?>
                                <span class="rating-badge-label" id="q_star_label_<?= $qidInt ?>">Tap a star</span>
                            </div>
                            <input type="hidden" name="answers[<?= $qidInt ?>]" id="q_val_<?= $qidInt ?>" value="">
                        </div>
                    <?php endforeach; ?>

                    <div class="section-pill-header part-three"><i class="fa-solid fa-comments"></i> Part III: Comments &amp; Recommendations</div>

                    <?php foreach ($textQuestions as $q): ?>
                        <div class="question-box eval-item-card" data-eval-type="text">
                            <div class="question-title"><?= htmlspecialchars($q['question_text'] ?? '') ?> <span style="color: #dc2626;">*</span></div>
                            <textarea class="eval-input required-eval-text" name="answers[<?= (int)$q['question_id'] ?>]" placeholder="Provide your detailed feedback anonymously..." required></textarea>
                        </div>
                    <?php endforeach; ?>

                    <div class="question-box eval-item-card" data-eval-type="text">
                        <div class="question-title">Additional Recommendations / Suggestions for Future Events <span style="color: #dc2626;">*</span></div>
                        <textarea class="eval-input required-eval-text" name="recommendations" placeholder="Share your suggestions for upcoming programs anonymously..." required></textarea>
                    </div>

                    <button type="submit" id="submitEvalBtn" class="btn-submit-eval is-inactive" disabled><i class="fa-solid fa-paper-plane"></i> Submit Evaluation</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const starMoodLabels = {
    1: '1 / 5 • Needs Work',
    2: '2 / 5 • Fair',
    3: '3 / 5 • Good',
    4: '4 / 5 • Great',
    5: '5 / 5 • Awesome!'
};

function countCompletedItems() {
    const cards = document.querySelectorAll('.eval-item-card');
    let completed = 0;

    cards.forEach(function(card) {
        const type = card.getAttribute('data-eval-type');
        let isDone = false;

        if (type === 'star') {
            const inputId = card.getAttribute('data-target-input');
            const inputEl = inputId ? document.getElementById(inputId) : null;
            const val = inputEl ? parseInt(inputEl.value, 10) : 0;
            isDone = (val >= 1 && val <= 5);
        } else if (type === 'yes_no') {
            isDone = !!card.querySelector('input[type="radio"]:checked');
        } else if (type === 'text') {
            const ta = card.querySelector('textarea.required-eval-text');
            isDone = !!(ta && ta.value.trim() !== '');
        }

        card.classList.toggle('is-answered', isDone);
        if (isDone) completed++;
    });

    return { completed: completed, total: cards.length };
}

function areAllRequiredFieldsFilled() {
    const status = countCompletedItems();
    return status.total > 0 && status.completed === status.total;
}

function syncSubmitButtonState() {
    const btn = document.getElementById('submitEvalBtn');
    const status = countCompletedItems();
    const pct = status.total > 0 ? Math.round((status.completed / status.total) * 100) : 0;

    const progressText = document.getElementById('evalProgressText');
    const progressBar = document.getElementById('evalProgressBar');
    if (progressText) {
        progressText.textContent = status.completed + ' / ' + status.total + ' Answered (' + pct + '%)';
    }
    if (progressBar) {
        progressBar.style.width = pct + '%';
    }

    if (!btn) return;
    const canSubmit = areAllRequiredFieldsFilled();
    btn.disabled = !canSubmit;
    btn.classList.toggle('is-inactive', !canSubmit);
}

function paintStars(container, rating, labelId) {
    if (!container) return;
    container.querySelectorAll('i').forEach((star, idx) => {
        star.classList.toggle('active', idx < rating);
    });
    if (labelId) {
        const lbl = document.getElementById(labelId);
        if (lbl) {
            lbl.textContent = starMoodLabels[rating] || (rating + ' / 5');
        }
    }
}

function setRating(fieldId, rating) {
    const field = document.getElementById(fieldId);
    if (field) field.value = rating;
    const container = document.getElementById('overallStars');
    if (container) paintStars(container, rating, 'overallStarLabel');
    syncSubmitButtonState();
}

function setQuestionRating(qid, rating) {
    const input = document.getElementById('q_val_' + qid);
    if (input) input.value = rating;
    const container = document.querySelector('[data-qid="' + qid + '"]');
    if (container) paintStars(container, rating, 'q_star_label_' + qid);
    syncSubmitButtonState();
}

function validateEvaluationForm() {
    if (!areAllRequiredFieldsFilled()) {
        alert("Please complete all required ratings, Yes/No questions, and text fields before submitting.");
        syncSubmitButtonState();
        return false;
    }

    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.yes-no-options input[type="radio"]').forEach(function(radio) {
        radio.addEventListener('change', syncSubmitButtonState);
    });

    document.querySelectorAll('textarea.required-eval-text').forEach(function(textarea) {
        textarea.addEventListener('input', syncSubmitButtonState);
        textarea.addEventListener('change', syncSubmitButtonState);
    });

    syncSubmitButtonState();
});
</script>
</body>
</html>