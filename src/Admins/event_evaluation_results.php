<?php
$pageTitle = "Events";
require_once 'admin_header.php';

$eventId = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
if ($eventId <= 0) {
    echo "<script>window.location.href='events_list.php';</script>";
    exit();
}

if (empty($_SESSION['eval_csrf_token'])) {
    $_SESSION['eval_csrf_token'] = bin2hex(random_bytes(32));
}
$evalCsrfToken = $_SESSION['eval_csrf_token'];

$allowedQuestionTypes = ['star_rating', 'yes_no', 'text_comment'];
$swalFlash = null;

$evStmt = $conn->prepare("SELECT event_title, event_date FROM events WHERE event_id = ?");
$evStmt->bind_param("i", $eventId);
$evStmt->execute();
$event = $evStmt->get_result()->fetch_assoc();
$evStmt->close();

if (!$event) {
    echo "<script>window.location.href='events_list.php';</script>";
    exit();
}

$statsStmt = $conn->prepare("SELECT COUNT(*) AS total_evals, AVG(overall_rating) AS avg_rating FROM event_evaluations WHERE event_id = ?");
$statsStmt->bind_param("i", $eventId);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

$totalSubmissions = (int)($stats['total_evals'] ?? 0);
$hasExistingSubmissions = ($totalSubmissions > 0);
$avgRatingVal = $stats['avg_rating'] ? (float)$stats['avg_rating'] : 0.0;
$ratingPercent = max(0, min(100, ($avgRatingVal / 5.0) * 100));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_question') {
    $postedCsrf = $_POST['csrf_token'] ?? '';
    $qText = trim($_POST['question_text'] ?? '');
    $qType = trim($_POST['question_type'] ?? '');

    if ($hasExistingSubmissions) {
        $swalFlash = [
            'title' => 'Adding Locked',
            'text' => 'You cannot add new questions because one or more youth participants have already submitted evaluations for this event.',
            'icon' => 'warning',
            'redirect' => "event_evaluation_results.php?event_id={$eventId}"
        ];
    } elseif (
        !empty($postedCsrf) &&
        hash_equals($_SESSION['eval_csrf_token'], $postedCsrf) &&
        $qText !== '' &&
        in_array($qType, $allowedQuestionTypes, true)
    ) {
        $insQ = $conn->prepare("INSERT INTO evaluation_questions (event_id, question_text, question_type, is_active) VALUES (?, ?, ?, 1)");
        if ($insQ) {
            $insQ->bind_param("iss", $eventId, $qText, $qType);
            $insQ->execute();
            $insQ->close();
        }
        $_SESSION['eval_csrf_token'] = bin2hex(random_bytes(32));
        $swalFlash = [
            'title' => 'Question Added!',
            'text' => 'The evaluation question has been added for this event.',
            'icon' => 'success',
            'redirect' => "event_evaluation_results.php?event_id={$eventId}"
        ];
    } else {
        $swalFlash = [
            'title' => 'Invalid Question',
            'text' => 'Please enter question text and select a valid question type.',
            'icon' => 'warning'
        ];
    }
}

if (isset($_GET['delete_q'])) {
    $qIdToDelete = intval($_GET['delete_q']);
    $tokenParam = $_GET['csrf_token'] ?? '';

    if (empty($tokenParam) || !hash_equals($_SESSION['eval_csrf_token'], $tokenParam)) {
        $swalFlash = [
            'title' => 'Invalid Request',
            'text' => 'Security token mismatch. Please refresh and try again.',
            'icon' => 'warning',
            'redirect' => "event_evaluation_results.php?event_id={$eventId}"
        ];
    } else {
        $checkSubs = $conn->prepare("SELECT COUNT(*) AS total FROM event_evaluations WHERE event_id = ?");
        $checkSubs->bind_param("i", $eventId);
        $checkSubs->execute();
        $subCount = (int)($checkSubs->get_result()->fetch_assoc()['total'] ?? 0);
        $checkSubs->close();

        if ($subCount > 0) {
            $swalFlash = [
                'title' => 'Deletion Locked',
                'text' => 'You cannot delete questions because participants have already submitted evaluations for this event.',
                'icon' => 'warning',
                'redirect' => "event_evaluation_results.php?event_id={$eventId}"
            ];
        } else {
            $delQ = $conn->prepare("DELETE FROM evaluation_questions WHERE question_id = ? AND event_id = ?");
            if ($delQ) {
                $delQ->bind_param("ii", $qIdToDelete, $eventId);
                $delQ->execute();
                $delQ->close();
            }
            $_SESSION['eval_csrf_token'] = bin2hex(random_bytes(32));
            $swalFlash = [
                'title' => 'Deleted!',
                'text' => 'The evaluation question has been removed from this event.',
                'icon' => 'success',
                'redirect' => "event_evaluation_results.php?event_id={$eventId}"
            ];
        }
    }
}

$qStmt = $conn->prepare("SELECT * FROM evaluation_questions WHERE event_id = ? AND is_active = 1 ORDER BY question_id ASC");
$qStmt->bind_param("i", $eventId);
$qStmt->execute();
$questionsResult = $qStmt->get_result();
$questionsList = [];
if ($questionsResult) {
    while ($qRow = $questionsResult->fetch_assoc()) {
        $questionsList[(int)$qRow['question_id']] = $qRow;
    }
}
$qStmt->close();

$recQuery = $conn->prepare("SELECT recommendations FROM event_evaluations WHERE event_id = ? AND recommendations != ''");
$recQuery->bind_param("i", $eventId);
$recQuery->execute();
$recResult = $recQuery->get_result();
$recommendationsList = [];
while ($recRow = $recResult->fetch_assoc()) {
    $recommendationsList[] = $recRow['recommendations'];
}
$recQuery->close();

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
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
    .eval-admin-container { padding: 30px; max-width: 1100px; margin: 0 auto; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    .top-header-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; background: #fff; padding: 20px 24px; border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03); }
    .center-title { text-align: center; flex: 1; }
    .center-title h2 { margin: 0; color: #0f172a; font-size: 22px; font-weight: 700; }
    .center-title p { margin: 4px 0 0 0; color: #64748b; font-size: 14px; }
    .btn-back { background: #64748b; color: #fff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; transition: background 0.2s; }
    .btn-back:hover { background: #475569; }
    .btn-pdf { background: #dc2626; color: #fff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; transition: background 0.2s; }
    .btn-pdf:hover { background: #b91c1c; }

    .stats-flex { display: flex; gap: 20px; margin-bottom: 25px; }
    .metric-card-clean { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 22px 24px; flex: 1; display: flex; flex-direction: column; gap: 14px; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04); }
    .metric-card-clean.is-submissions { background: linear-gradient(180deg, #fffaf5 0%, #ffffff 100%); border-color: #fed7aa; }
    .metric-card-clean.is-rating { background: linear-gradient(180deg, #f0f9ff 0%, #ffffff 100%); border-color: #bae6fd; }
    .metric-header-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .metric-pill { display: inline-flex; align-items: center; gap: 7px; padding: 5px 12px; border-radius: 999px; font-size: 11.5px; font-weight: 700; letter-spacing: 0.4px; text-transform: uppercase; background: #ffedd5; color: #c2410c; }
    .metric-card-clean.is-rating .metric-pill { background: #e0f2fe; color: #0369a1; }
    .metric-value-row { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; }
    .metric-num { margin: 0; font-size: 32px; font-weight: 800; color: #0f172a; line-height: 1.05; }
    .metric-denom { font-size: 14px; font-weight: 600; color: #64748b; }
    .metric-caption { font-size: 12.5px; font-weight: 500; color: #475569; }
    .rating-track { width: 100%; height: 7px; background: #e2e8f0; border-radius: 999px; overflow: hidden; }
    .rating-fill { height: 100%; background: linear-gradient(90deg, #0284c7 0%, #38bdf8 100%); border-radius: 999px; transition: width 0.25s ease; }

    .admin-card { background: #fff; border-radius: 14px; border: 1px solid #e2e8f0; padding: 28px; margin-bottom: 25px; box-shadow: 0 4px 10px rgba(15, 23, 42, 0.03); }
    .admin-card h3 { margin-top: 0; color: #0f172a; font-size: 18px; display: flex; align-items: center; gap: 10px; }

    .admin-notice-banner { display: flex; align-items: flex-start; gap: 12px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 14px 16px; color: #1e293b; font-size: 13.5px; line-height: 1.55; margin-bottom: 18px; }
    .admin-notice-banner.is-locked { background: #fff1f2; border-color: #fecdd3; color: #881337; margin-bottom: 0; }
    .notice-tag { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; background: #ffedd5; color: #c2410c; margin-right: 6px; }
    .admin-notice-banner.is-locked .notice-tag { background: #ffe4e6; color: #be123c; }
    
    .form-control { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 14px; box-sizing: border-box; font-family: inherit; font-size: 14px; }
    .form-control:focus { border-color: #ea580c; outline: none; box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.1); }
    .btn-submit { background: #cbd5e1; color: #64748b; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 700; cursor: not-allowed; opacity: 0.85; transition: background 0.2s, color 0.2s, opacity 0.2s; }
    .btn-submit.is-ready { background: #ea580c; color: #fff; cursor: pointer; opacity: 1; }
    .btn-submit.is-ready:hover { background: #c2410c; }
    
    .question-analysis-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 16px; }
    .q-text { font-weight: 600; color: #1e293b; font-size: 15px; margin-bottom: 12px; }
    
    .metric-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 12px; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 6px; font-size: 14px; }
    .metric-label { font-weight: 500; color: #475569; }
    .metric-value { font-weight: 700; color: #0f172a; background: #f1f5f9; padding: 2px 8px; border-radius: 6px; }
    
    .feedback-chip-card { background: #fff7ed; border: 1px solid #fed7aa; border-radius: 12px; padding: 14px 18px; margin-bottom: 10px; color: #1e293b; font-size: 14px; line-height: 1.5; }
    
    .question-row-item { display: flex; justify-content: space-between; align-items: center; background: #f8fafc; padding: 12px 16px; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 8px; }
    .btn-delete-q { background: #fee2e2; color: #dc2626; border: none; padding: 6px 12px; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 13px; }
    .btn-delete-q:hover { background: #fecaca; }
</style>

<div class="eval-admin-container">
    <div class="top-header-row">
        <div style="display: flex; gap: 10px;">
            <a href="events_list.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Back</a>
            <a href="event_evaluation_pdf.php?event_id=<?= $eventId ?>" target="_blank" class="btn-pdf"><i class="fa-solid fa-file-pdf"></i> Export PDF Report</a>
        </div>
        <div class="center-title">
            <h2>Event Evaluation Analytics</h2>
            <p>Event: <strong><?= htmlspecialchars($event['event_title']) ?></strong> &bull; Date: <?= date('F d, Y', strtotime($event['event_date'])) ?></p>
        </div>
        <div style="width: 190px;"></div>
    </div>

    <div class="stats-flex">
        <div class="metric-card-clean is-submissions">
            <div class="metric-header-row">
                <span class="metric-pill"><i class="fa-solid fa-users"></i> Total Submissions</span>
            </div>
            <div class="metric-value-row">
                <h3 class="metric-num"><?= $totalSubmissions ?></h3>
                <span class="metric-caption"><?= $totalSubmissions === 1 ? 'Youth evaluation received' : 'Youth evaluations received' ?></span>
            </div>
        </div>

        <div class="metric-card-clean is-rating">
            <div class="metric-header-row">
                <span class="metric-pill"><i class="fa-solid fa-star"></i> Average Overall Rating</span>
                <span class="metric-caption"><?= number_format($ratingPercent, 0) ?>% score</span>
            </div>
            <div class="metric-value-row">
                <h3 class="metric-num"><?= number_format($avgRatingVal, 2) ?> <span class="metric-denom">/ 5.00</span></h3>
                <span class="metric-caption">Overall satisfaction</span>
            </div>
            <div class="rating-track">
                <div class="rating-fill" style="width: <?= $ratingPercent ?>%;"></div>
            </div>
        </div>
    </div>

    <div class="admin-card">
        <h3><i class="fa-solid fa-list-check" style="color: #ea580c;"></i> Manage Evaluation Questions</h3>
        <div class="admin-notice-banner <?= $hasExistingSubmissions ? 'is-locked' : '' ?>">
            <div>
                <span class="notice-tag"><?= $hasExistingSubmissions ? 'Locked' : 'Admin Note' ?></span>
                New evaluation questions can only be added while <strong>no youth applicants or members</strong> have submitted evaluations for this event yet (current submissions: <strong><?= $totalSubmissions ?></strong>). Once at least one participant submits an evaluation, adding or deleting questions is automatically locked so results stay consistent for every admin.
            </div>
        </div>

        <?php if (!$hasExistingSubmissions): ?>
            <form method="POST" action="event_evaluation_results.php?event_id=<?= $eventId ?>" id="addQuestionForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($evalCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="add_question">
                <label for="questionTextInput" style="font-weight: 600; font-size: 14px; color: #334155;">Question Text:</label>
                <input type="text" id="questionTextInput" name="question_text" class="form-control" placeholder="e.g., Was the event venue comfortable and accessible?" required>
                
                <label for="questionTypeSelect" style="font-weight: 600; font-size: 14px; color: #334155;">Question Type:</label>
                <select id="questionTypeSelect" name="question_type" class="form-control" required>
                    <option value="" selected disabled>Select Question Type</option>
                    <option value="star_rating">Star Rating (1-5)</option>
                    <option value="yes_no">Yes / No</option>
                    <option value="text_comment">Text Comment / Opinion</option>
                </select>
                
                <button type="submit" id="addQuestionSubmitBtn" class="btn-submit" disabled><i class="fa-solid fa-plus"></i> Add Question</button>
            </form>
        <?php endif; ?>

        <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 24px 0;">
        
        <h4 style="color: #0f172a; margin-bottom: 12px;">Active Questions List:</h4>
        <div>
            <?php foreach ($questionsList as $qId => $q): ?>
                <div class="question-row-item">
                    <div>
                        <strong><?= htmlspecialchars($q['question_text']) ?></strong> 
                        <span style="font-size: 11px; color: #64748b; background: #e2e8f0; padding: 2px 6px; border-radius: 4px; margin-left: 8px; text-transform: uppercase;"><?= htmlspecialchars($q['question_type']) ?></span>
                    </div>
                    <?php if ($totalSubmissions === 0): ?>
                        <a href="event_evaluation_results.php?event_id=<?= $eventId ?>&delete_q=<?= $qId ?>&csrf_token=<?= urlencode($evalCsrfToken) ?>" class="btn-delete-q" data-delete-url="event_evaluation_results.php?event_id=<?= $eventId ?>&delete_q=<?= $qId ?>&csrf_token=<?= urlencode($evalCsrfToken) ?>">Delete</a>
                    <?php else: ?>
                        <span style="font-size: 12px; color: #94a3b8; font-style: italic;" title="Locked because submissions exist">Locked (Submissions Active)</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="admin-card">
        <h3><i class="fa-solid fa-chart-pie" style="color: #ea580c;"></i> Detailed Question Analytics & Breakdown</h3>
        <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 16px 0 24px 0;">

        <?php if (!empty($questionsList)): ?>
            <?php foreach ($questionsList as $qId => $q): ?>
                <div class="question-analysis-box">
                    <div class="q-text"><?= htmlspecialchars($q['question_text']) ?></div>
                    
                    <?php 
                        $answers = $questionAnswers[$qId] ?? [];
                        $type = $q['question_type'];
                    ?>

                    <?php if ($type === 'yes_no'): ?>
                        <?php 
                            $yesCount = 0;
                            $noCount = 0;
                            foreach ($answers as $ans) {
                                if (trim($ans['yes_no_value'] ?? '') === 'Yes') $yesCount++;
                                if (trim($ans['yes_no_value'] ?? '') === 'No') $noCount++;
                            }
                        ?>
                        <div class="metric-row">
                            <span class="metric-label"><i class="fa-solid fa-circle-check" style="color: #22c55e;"></i> Yes</span>
                            <span class="metric-value"><?= $yesCount ?> youth member(s)</span>
                        </div>
                        <div class="metric-row">
                            <span class="metric-label"><i class="fa-solid fa-circle-xmark" style="color: #ef4444;"></i> No</span>
                            <span class="metric-value"><?= $noCount ?> youth member(s)</span>
                        </div>

                    <?php elseif ($type === 'star_rating'): ?>
                        <?php 
                            $stars = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
                            foreach ($answers as $ans) {
                                $rVal = (int)($ans['rating_value'] ?? 0);
                                if (isset($stars[$rVal])) {
                                    $stars[$rVal]++;
                                }
                            }
                        ?>
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                            <div class="metric-row">
                                <span class="metric-label" style="color: #f59e0b;">
                                    <?php for ($i = 0; $i < $s; $i++): ?><i class="fa-solid fa-star"></i><?php endfor; ?>
                                    <span style="color: #475569; margin-left: 6px;"><?= $s ?> Star<?= $s > 1 ? 's' : '' ?></span>
                                </span>
                                <span class="metric-value"><?= $stars[$s] ?> youth member(s)</span>
                            </div>
                        <?php endfor; ?>

                    <?php elseif ($type === 'text_comment'): ?>
                        <?php if (!empty($answers)): ?>
                            <?php foreach ($answers as $ans): ?>
                                <?php if (!empty(trim($ans['text_answer'] ?? ''))): ?>
                                    <div class="feedback-chip-card">
                                        <i class="fa-solid fa-comment-dots" style="color: #ea580c; margin-right: 6px;"></i>
                                        <?= nl2br(htmlspecialchars($ans['text_answer'])) ?>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #64748b; font-size: 13px; font-style: italic; margin: 0;">No text feedback submitted for this question yet.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color: #64748b; text-align: center; padding: 20px;">No questions configured.</p>
        <?php endif; ?>
    </div>

    <div class="admin-card">
        <h3><i class="fa-solid fa-lightbulb" style="color: #ea580c;"></i> General Recommendations & Suggestions</h3>
        <p style="color: #64748b; font-size: 14px; margin-bottom: 18px;">All suggestions provided by youth participants for future community events:</p>
        <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 16px 0;">

        <?php if (!empty($recommendationsList)): ?>
            <?php foreach ($recommendationsList as $rec): ?>
                <div class="feedback-chip-card">
                    <i class="fa-solid fa-quote-left" style="color: #ea580c; margin-right: 6px;"></i>
                    <?= nl2br(htmlspecialchars($rec)) ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color: #64748b; text-align: center; padding: 20px;">No general recommendations submitted yet.</p>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const qTextInput = document.getElementById('questionTextInput');
    const qTypeSelect = document.getElementById('questionTypeSelect');
    const submitBtn = document.getElementById('addQuestionSubmitBtn');
    const addForm = document.getElementById('addQuestionForm');
    const validTypes = ['star_rating', 'yes_no', 'text_comment'];
    const isLockedBySubmissions = <?= $hasExistingSubmissions ? 'true' : 'false' ?>;

    function syncAddQuestionButton() {
        if (!qTextInput || !qTypeSelect || !submitBtn) return;
        if (isLockedBySubmissions) {
            submitBtn.disabled = true;
            submitBtn.classList.remove('is-ready');
            return;
        }
        const hasText = qTextInput.value.trim().length > 0;
        const hasType = validTypes.includes(qTypeSelect.value);
        const canSubmit = hasText && hasType;

        submitBtn.disabled = !canSubmit;
        submitBtn.classList.toggle('is-ready', canSubmit);
    }

    if (qTextInput) {
        qTextInput.addEventListener('input', syncAddQuestionButton);
        qTextInput.addEventListener('change', syncAddQuestionButton);
    }
    if (qTypeSelect) {
        qTypeSelect.addEventListener('change', syncAddQuestionButton);
    }
    if (addForm) {
        addForm.addEventListener('submit', function(e) {
            syncAddQuestionButton();
            if (submitBtn && submitBtn.disabled) {
                e.preventDefault();
            }
        });
    }

    syncAddQuestionButton();

    document.querySelectorAll('.btn-delete-q[data-delete-url]').forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetUrl = this.getAttribute('data-delete-url');
            Swal.fire({
                title: 'Delete Question?',
                text: 'Are you sure you want to delete this question?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ea580c',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete it',
                cancelButtonText: 'Cancel'
            }).then(function(result) {
                if (result.isConfirmed && targetUrl) {
                    window.location.href = targetUrl;
                }
            });
        });
    });

    <?php if ($swalFlash !== null): ?>
    Swal.fire({
        title: <?= json_encode($swalFlash['title']) ?>,
        text: <?= json_encode($swalFlash['text']) ?>,
        icon: <?= json_encode($swalFlash['icon']) ?>,
        confirmButtonColor: '#ea580c'
    }).then(function() {
        <?php if (!empty($swalFlash['redirect'])): ?>
        window.location.href = <?= json_encode($swalFlash['redirect']) ?>;
        <?php endif; ?>
    });
    <?php endif; ?>
});
</script>