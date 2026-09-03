<?php
$pageTitle = "Member Badge Details";
require_once 'admin_header.php';

$userId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$userStmt = $conn->prepare("SELECT first_name, last_name, email, contact_number, barangay_address, profile_picture, created_at FROM users WHERE user_id = ?");
$userStmt->bind_param("i", $userId);
$userStmt->execute();
$userRes = $userStmt->get_result();
$member = $userRes->fetch_assoc();
$userStmt->close();

if (!$member) {
    echo '<div class="admin-card" style="text-align: center; padding: 40px;">
            <h3 style="color: #ef4444; margin-bottom: 10px;">Member Not Found</h3>
            <p style="color: #64748b; margin-bottom: 20px;">The requested youth member does not exist or has been removed.</p>
            <a href="manage_badges.php" style="background: #f25c43; color: #fff; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600;">Back to Manage Badges</a>
          </div>';
    echo '</main></div></body></html>';
    exit();
}

$rankStmt = $conn->prepare("
    SELECT COUNT(*) + 1 AS user_rank 
    FROM users u 
    WHERE (
        SELECT COUNT(*) FROM user_badges ub WHERE ub.user_id = u.user_id
    ) > (
        SELECT COUNT(*) FROM user_badges ub WHERE ub.user_id = ?
    ) OR (
        (SELECT COUNT(*) FROM user_badges ub WHERE ub.user_id = u.user_id) = (SELECT COUNT(*) FROM user_badges ub WHERE ub.user_id = ?)
        AND u.created_at < ?
    )
");
$rankStmt->bind_param("iis", $userId, $userId, $member['created_at']);
$rankStmt->execute();
$rankRes = $rankStmt->get_result()->fetch_assoc();
$userRank = $rankRes['user_rank'] ?? 1;
$rankStmt->close();

$attCountStmt = $conn->prepare("SELECT COUNT(DISTINCT event_id) AS cnt FROM attendance WHERE user_id = ? AND attendance_status = 'Present'");
$attCountStmt->bind_param("i", $userId);
$attCountStmt->execute();
$attendedTotal = (int)($attCountStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
$attCountStmt->close();

$badgesQuery = "
    SELECT b.*, 
    (SELECT ub.earned_at FROM user_badges ub WHERE ub.badge_id = b.badge_id AND ub.user_id = ?) AS earned_at
    FROM badges b
";
$bStmt = $conn->prepare($badgesQuery);
$bStmt->bind_param("i", $userId);
$bStmt->execute();
$badgesRes = $bStmt->get_result();

$earnedBadges = [];
$lockedBadges = [];

while ($row = $badgesRes->fetch_assoc()) {
    if (!empty($row['earned_at'])) {
        $earnedBadges[] = $row;
    } else {
        if ($row['badge_code'] === 'active_youth') {
            $rem = max(0, 3 - $attendedTotal);
            $row['lock_note'] = "Needs {$rem} more event attendance(s)";
        } elseif ($row['badge_code'] === 'community_supporter') {
            $rem = max(0, 5 - $attendedTotal);
            $row['lock_note'] = "Needs {$rem} more event attendance(s)";
        } elseif ($row['badge_code'] === 'youth_champion') {
            $rem = max(0, 10 - $attendedTotal);
            $row['lock_note'] = "Needs {$rem} more event attendance(s)";
        } else {
            $row['lock_note'] = $row['description'];
        }
        $lockedBadges[] = $row;
    }
}
$bStmt->close();

$profilePic = trim($member['profile_picture'] ?? '');
// Normalize path if stored in uploads directory
if (!empty($profilePic) && !preg_match('/^https?:\/\//i', $profilePic)) {
    $profilePic = '../../' . ltrim($profilePic, '/');
}
?>

<link rel="stylesheet" href="../../CSS/Admins/view_user_badges.css">

<div class="back-link-container">
    <a href="manage_badges.php" class="btn-back-link">
        <i class="fa-solid fa-arrow-left"></i> Back to Badge Management
    </a>
</div>

<div class="member-profile-summary-card">
    <div style="display: flex; align-items: center; gap: 18px;">
        <div style="width: 65px; height: 65px; border-radius: 50%; overflow: hidden; background: #e2e8f0; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 2px solid #cbd5e1;">
            <?php if (!empty($profilePic) && file_exists(__DIR__ . '/../../' . str_replace('../../', '', $profilePic))): ?>
                <img src="<?= htmlspecialchars($profilePic, ENT_QUOTES, 'UTF-8') ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover;">
            <?php else: ?>
                <i class="fa-solid fa-user" style="font-size: 1.6rem; color: #64748b;"></i>
            <?php endif; ?>
        </div>
        <div class="member-profile-info">
            <h2><?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?></h2>
            <p>📧 <?= htmlspecialchars($member['email']) ?> &bull; 📱 <?= htmlspecialchars($member['contact_number'] ?: 'N/A') ?> &bull; 📍 <?= htmlspecialchars($member['barangay_address'] ?: setting_html('system_short_name')) ?></p>
        </div>
    </div>
    <div style="display: flex; gap: 12px; align-items: center;">
        <div class="member-total-badge-box" style="background: #eff6ff; border-color: #dbeafe;">
            <span class="label" style="color: #1d4ed8;">Leaderboard Rank</span>
            <span class="value" style="color: #1e40af;">#<?= $userRank ?></span>
        </div>
        <div class="member-total-badge-box">
            <span class="label">Total Unlocked</span>
            <span class="value">🏆 <?= count($earnedBadges) ?> Badges</span>
        </div>
    </div>
</div>

<div style="margin-top: 24px;">
    <h3 class="badge-section-title">✅ Earned Badges (<?= count($earnedBadges) ?>)</h3>
    <div class="badges-grid-container">
        <?php if (!empty($earnedBadges)): ?>
            <?php foreach ($earnedBadges as $eb): ?>
                <div class="badge-item-card">
                    <div class="badge-emoji-box">
                        <?= htmlspecialchars($eb['icon_emoji']) ?>
                    </div>
                    <div class="badge-item-details">
                        <h4><?= htmlspecialchars($eb['badge_name']) ?></h4>
                        <p><?= htmlspecialchars($eb['description']) ?></p>
                        <span class="badge-unlocked-date">Unlocked: <?= date('M d, Y', strtotime($eb['earned_at'])) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-badges-notice">
                This member has not unlocked any badges yet.
            </div>
        <?php endif; ?>
    </div>
</div>

<div style="margin-top: 24px;">
    <h3 class="badge-section-title">🔒 Locked Badges</h3>
    <div class="badges-grid-container">
        <?php foreach ($lockedBadges as $lb): ?>
            <div class="badge-item-card locked">
                <div class="badge-emoji-box">
                    🔒
                </div>
                <div class="badge-item-details">
                    <h4><?= htmlspecialchars($lb['badge_name']) ?></h4>
                    <p><?= htmlspecialchars($lb['lock_note']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

</main>
</div>
</body>
</html>