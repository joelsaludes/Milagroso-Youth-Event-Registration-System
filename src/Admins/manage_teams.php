<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$pageTitle = "Manage Teams";
require_once 'admin_header.php';

require_once '../../PHPMailer/src/Exception.php';
require_once '../../PHPMailer/src/PHPMailer.php';
require_once '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$eventId = intval($_GET['event_id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ?");
$stmt->bind_param("i", $eventId);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event || $event['participation_type'] !== 'Team-Based') {
    echo "<script>window.location.href='events_list.php';</script>";
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_team') {
        $teamName = trim($_POST['team_name'] ?? '');
        if (!empty($teamName)) {
            $tStmt = $conn->prepare("INSERT INTO teams (event_id, team_name, created_by) VALUES (?, ?, ?)");
            $adminId = $_SESSION['admin_id'] ?? 1;
            $tStmt->bind_param("isi", $eventId, $teamName, $adminId);
            if ($tStmt->execute()) {
                $success = "Team created successfully!";
            } else {
                $error = "Failed to create team or team name already exists.";
            }
            $tStmt->close();
        } else {
            $error = "Please provide a valid team name.";
        }
    } elseif ($action === 'assign_member') {
        $userId = intval($_POST['user_id'] ?? 0);
        $teamId = intval($_POST['team_id'] ?? 0);
        $adminId = $_SESSION['admin_id'] ?? 1;

        if ($userId > 0 && $teamId > 0) {
            $aStmt = $conn->prepare("INSERT INTO team_members (event_id, team_id, user_id, assigned_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE team_id = VALUES(team_id), assigned_by = VALUES(assigned_by)");
            $aStmt->bind_param("iiii", $eventId, $teamId, $userId, $adminId);
            if ($aStmt->execute()) {
                $success = "Member assigned to team successfully!";
            } else {
                $error = "Failed to assign member: " . $conn->error;
            }
            $aStmt->close();
        }
    } elseif ($action === 'remove_member') {
        $userId = intval($_POST['user_id'] ?? 0);
        if ($userId > 0) {
            $rStmt = $conn->prepare("DELETE FROM team_members WHERE event_id = ? AND user_id = ?");
            $rStmt->bind_param("ii", $eventId, $userId);
            if ($rStmt->execute()) {
                $success = "Member removed from team.";
            } else {
                $error = "Failed to remove member.";
            }
            $rStmt->close();
        }
    } elseif ($action === 'delete_team') {
        $teamId = intval($_POST['team_id'] ?? 0);
        if ($teamId > 0) {
            $dStmt = $conn->prepare("DELETE FROM teams WHERE team_id = ? AND event_id = ?");
            $dStmt->bind_param("ii", $teamId, $eventId);
            if ($dStmt->execute()) {
                $success = "Team deleted successfully.";
            } else {
                $error = "Failed to delete team.";
            }
            $dStmt->close();
        }
    } elseif ($action === 'send_team_emails') {
        $teamsQ = $conn->prepare("SELECT * FROM teams WHERE event_id = ?");
        $teamsQ->bind_param("i", $eventId);
        $teamsQ->execute();
        $tRes = $teamsQ->get_result();
        $allTeams = [];
        while ($t = $tRes->fetch_assoc()) {
            $allTeams[$t['team_id']] = [
                'team_name' => $t['team_name'],
                'members' => []
            ];
        }
        $teamsQ->close();

        $mQ = $conn->prepare("
            SELECT tm.team_id, u.user_id, u.email, u.first_name, u.last_name, u.purok, u.contact_number 
            FROM team_members tm 
            JOIN users u ON u.user_id = tm.user_id 
            WHERE tm.event_id = ?
        ");
        $mQ->bind_param("i", $eventId);
        $mQ->execute();
        $mRes = $mQ->get_result();
        while ($m = $mRes->fetch_assoc()) {
            if (isset($allTeams[$m['team_id']])) {
                $allTeams[$m['team_id']]['members'][] = $m;
            }
        }
        $mQ->close();

        $emailsSentCount = 0;

        foreach ($allTeams as $tId => $teamData) {
            $teamName = $teamData['team_name'];
            $teamMembers = $teamData['members'];

            if (empty($teamMembers)) continue;

            foreach ($teamMembers as $recipient) {
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'milagrosoeventregistration@gmail.com';
                    $mail->Password   = 'xmcxzymummieddsj';
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;
                    $mail->SMTPOptions = array('ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true));

                    $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
                    $mail->addAddress($recipient['email'], $recipient['first_name'] . ' ' . $recipient['last_name']);
                    $mail->isHTML(true);
                    
                    $subject = "Your Team Assignment: " . $teamName . " for " . $event['event_title'];
                    $mail->Subject = $subject;

                    $membersHtml = '';
                    foreach ($teamMembers as $tm) {
                        $isYou = ($tm['user_id'] == $recipient['user_id']) ? ' <span style="color: #0284c7; font-weight: bold;">(You)</span>' : '';
                        $membersHtml .= '<li style="padding: 8px 0; border-bottom: 1px solid #f1f5f9;"><strong>' . htmlspecialchars($tm['first_name'] . ' ' . $tm['last_name']) . '</strong>' . $isYou . '<br><span style="font-size: 12px; color: #64748b;">Address: ' . htmlspecialchars($tm['purok']) . ' | Contact: ' . htmlspecialchars($tm['contact_number']) . '</span></li>';
                    }

                    $mail->Body = '
                    <!DOCTYPE html>
                    <html>
                    <body style="margin: 0; padding: 0; background-color: #f4f7f6; font-family: sans-serif;">
                        <div style="max-width: 600px; margin: 40px auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                            <div style="background-color: #0f172a; padding: 25px; text-align: center;">
                                <h2 style="color: #ffffff; margin: 0; font-size: 20px;">Official Team Assignment</h2>
                                <p style="color: #94a3b8; margin: 5px 0 0 0; font-size: 13px;">' . htmlspecialchars($event['event_title']) . '</p>
                            </div>
                            <div style="padding: 30px; color: #334155; line-height: 1.6;">
                                <p>Hello <strong>' . htmlspecialchars($recipient['first_name']) . '</strong>,</p>
                                <p>Teams have been finalized for <strong>' . htmlspecialchars($event['event_title']) . '</strong>. You have been assigned to team: <strong style="color: #f25c43; font-size: 16px;">' . htmlspecialchars($teamName) . '</strong>.</p>
                                
                                <p style="margin-top: 20px; font-weight: bold; color: #1e293b;">Your Team Members:</p>
                                <ul style="list-style-type: none; padding: 0; margin: 0;">
                                    ' . $membersHtml . '
                                </ul>

                                <p style="margin-top: 30px; font-size: 14px; color: #64748b;">Please coordinate with your teammates for the upcoming event.<br><br>Best regards,<br><strong>Milagroso Youth Event Registration Team</strong></p>
                            </div>
                        </div>
                    </body>
                    </html>';

                    $mail->send();
                    $emailsSentCount++;
                } catch (Exception $e) {}
            }
        }
        $success = "Team rosters successfully emailed to " . $emailsSentCount . " participants!";
    }
}

$teamsQuery = $conn->prepare("SELECT * FROM teams WHERE event_id = ? ORDER BY created_at ASC");
$teamsQuery->bind_param("i", $eventId);
$teamsQuery->execute();
$teamsResult = $teamsQuery->get_result();
$teams = [];
while ($t = $teamsResult->fetch_assoc()) {
    $teams[$t['team_id']] = $t;
    $teams[$t['team_id']]['members'] = [];
}
$teamsQuery->close();

$memQuery = $conn->prepare("
    SELECT tm.*, u.first_name, u.last_name, u.profile_picture, u.purok, u.contact_number 
    FROM team_members tm 
    JOIN users u ON u.user_id = tm.user_id 
    WHERE tm.event_id = ?
");
$memQuery->bind_param("i", $eventId);
$memQuery->execute();
$memResult = $memQuery->get_result();
while ($m = $memResult->fetch_assoc()) {
    if (isset($teams[$m['team_id']])) {
        $teams[$m['team_id']]['members'][] = $m;
    }
}
$memQuery->close();

// FIXED: Replaced view query with direct table JOIN to bypass database view restrictions online
$unassignedQuery = $conn->prepare("
    SELECT ea.event_id, ea.application_id, u.user_id, u.first_name, u.last_name, u.gender, u.purok, u.contact_number, u.email, u.profile_picture 
    FROM event_applications ea 
    JOIN users u ON u.user_id = ea.user_id 
    LEFT JOIN team_members tm ON tm.event_id = ea.event_id AND tm.user_id = ea.user_id 
    WHERE ea.event_id = ? AND ea.application_status = 'Approved' AND tm.team_member_id IS NULL
");
$unassignedQuery->bind_param("i", $eventId);
$unassignedQuery->execute();
$unassignedResult = $unassignedQuery->get_result();
$unassignedMembers = [];
while ($ua = $unassignedResult->fetch_assoc()) {
    $unassignedMembers[] = $ua;
}
$unassignedQuery->close();
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
.manage-teams-wrapper {
    padding: 2rem;
    max-width: 1400px;
    margin: 0 auto;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #f8fafc;
    min-height: 100vh;
}
.teams-header-banner {
    background: #ffffff;
    border-radius: 16px;
    padding: 1.75rem 2rem;
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
    border: 1px solid #e2e8f0;
    margin-bottom: 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}
.teams-header-banner h2 {
    font-size: 1.5rem;
    color: #0f172a;
    font-weight: 700;
    margin: 0 0 0.35rem 0;
}
.teams-header-banner p {
    color: #64748b;
    font-size: 0.92rem;
    margin: 0;
}
.header-actions-group {
    display: flex;
    align-items: center;
    gap: 10px;
}
.back-hub-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #f1f5f9;
    color: #334155;
    padding: 0.6rem 1.1rem;
    border-radius: 10px;
    font-weight: 600;
    font-size: 0.88rem;
    text-decoration: none;
    transition: all 0.2s ease;
}
.back-hub-btn:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.btn-email-rosters {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #0284c7;
    color: #ffffff;
    padding: 0.6rem 1.2rem;
    border-radius: 10px;
    font-weight: 700;
    font-size: 0.88rem;
    border: none;
    cursor: pointer;
    transition: background 0.2s ease;
    box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2);
}
.btn-email-rosters:hover {
    background: #0369a1;
}
.teams-main-grid {
    display: grid;
    grid-template-columns: 380px 1fr;
    gap: 2rem;
    align-items: start;
}
@media (max-width: 1024px) {
    .teams-main-grid {
        grid-template-columns: 1fr;
    }
}
.sidebar-column {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.panel-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 1.5rem;
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
    border: 1px solid #e2e8f0;
}
.panel-card h3 {
    font-size: 1.1rem;
    color: #0f172a;
    font-weight: 700;
    margin-top: 0;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 8px;
}
.panel-card h3 i {
    color: #f25c43;
}
.team-form-group {
    margin-bottom: 1rem;
}
.team-form-group label {
    display: block;
    font-size: 0.82rem;
    font-weight: 700;
    color: #475569;
    margin-bottom: 6px;
}
.team-form-group input {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font-size: 0.9rem;
    outline: none;
    background: #f8fafc;
    color: #0f172a;
    transition: border-color 0.2s;
}
.team-form-group input:focus {
    border-color: #f25c43;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(242, 92, 67, 0.1);
}
.btn-create-team {
    width: 100%;
    background: #f25c43;
    color: #ffffff;
    border: none;
    padding: 0.75rem;
    border-radius: 10px;
    font-weight: 700;
    font-size: 0.9rem;
    cursor: pointer;
    transition: background 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.btn-create-team:hover {
    background: #d94830;
}
.unassigned-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    max-height: 450px;
    overflow-y: auto;
    padding-right: 4px;
}
.unassigned-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    padding: 10px 14px;
    border-radius: 12px;
    gap: 10px;
}
.user-mini-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.user-mini-avatar, .user-avatar-svg {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid #cbd5e1;
    background: #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #64748b;
    flex-shrink: 0;
}
.user-mini-text strong {
    display: block;
    font-size: 0.88rem;
    color: #0f172a;
}
.user-mini-text span {
    font-size: 0.75rem;
    color: #64748b;
}
.assign-inline-form {
    display: flex;
    align-items: center;
    gap: 6px;
}
.assign-inline-form select {
    padding: 6px 10px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 0.8rem;
    background: #ffffff;
    outline: none;
    cursor: pointer;
}
.assign-inline-form select:focus {
    border-color: #f25c43;
}
.btn-assign-sm {
    background: #0f172a;
    color: #ffffff;
    border: none;
    padding: 7px 12px;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s;
}
.btn-assign-sm:hover {
    background: #f25c43;
}
.teams-grid-container {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 1.5rem;
}
.team-card-box {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.team-card-header {
    background: #0f172a;
    color: #ffffff;
    padding: 1.25rem 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.team-card-header h4 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 700;
}
.team-members-count {
    background: rgba(255, 255, 255, 0.15);
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
}
.team-card-body {
    padding: 1.25rem;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
    gap: 10px;
    max-height: 380px;
    overflow-y: auto;
    background: #f8fafc;
}
.team-member-row {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    padding: 10px 12px;
    border-radius: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.btn-remove-member {
    background: none;
    border: none;
    color: #ef4444;
    cursor: pointer;
    font-size: 0.9rem;
    padding: 6px 10px;
    border-radius: 6px;
    transition: background 0.2s;
}
.btn-remove-member:hover {
    background: #fee2e2;
}
.team-card-footer {
    padding: 1rem 1.25rem;
    border-top: 1px solid #e2e8f0;
    background: #ffffff;
    display: flex;
    justify-content: flex-end;
}
.btn-delete-team {
    background: #fee2e2;
    color: #dc2626;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.btn-delete-team:hover {
    background: #dc2626;
    color: #ffffff;
}
.empty-team-notice {
    text-align: center;
    padding: 2rem 1rem;
    color: #94a3b8;
    font-style: italic;
    font-size: 0.88rem;
}
</style>

<div class="manage-teams-wrapper">
    <div class="teams-header-banner">
        <div>
            <h2>Team Management: <?= htmlspecialchars($event['event_title']) ?></h2>
            <p>Organize approved youth participants into competing teams for this tournament or group activity.</p>
        </div>
        <div class="header-actions-group">
            <form action="manage_teams.php?event_id=<?= $eventId ?>" method="POST" id="emailRostersForm" style="margin: 0;">
                <input type="hidden" name="action" value="send_team_emails">
                <button type="button" onclick="confirmSendEmails()" class="btn-email-rosters">
                    <i class="fa-solid fa-envelope-circle-check"></i> Save & Send Team Emails
                </button>
            </form>
            <a href="events_list.php" class="back-hub-btn"><i class="fa-solid fa-arrow-left"></i> Back to Events List</a>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Action Failed',
                    text: '<?= htmlspecialchars($error, ENT_QUOTES) ?>',
                    icon: 'error',
                    confirmButtonColor: '#f25c43'
                });
            });
        </script>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Success!',
                    text: '<?= htmlspecialchars($success, ENT_QUOTES) ?>',
                    icon: 'success',
                    confirmButtonColor: '#f25c43',
                    timer: 2500,
                    showConfirmButton: false
                });
            });
        </script>
    <?php endif; ?>

    <div class="teams-main-grid">
        <div class="sidebar-column">
            <div class="panel-card">
                <h3><i class="fa-solid fa-users-rectangle"></i> Create New Team</h3>
                <form action="manage_teams.php?event_id=<?= $eventId ?>" method="POST">
                    <input type="hidden" name="action" value="create_team">
                    <div class="team-form-group">
                        <label for="team_name">Team Name *</label>
                        <input type="text" id="team_name" name="team_name" required placeholder="e.g. Red Dragons / Team Alpha">
                    </div>
                    <button type="submit" class="btn-create-team"><i class="fa-solid fa-plus"></i> Add Team</button>
                </form>
            </div>

            <div class="panel-card">
                <h3><i class="fa-solid fa-user-clock"></i> Unassigned Approved Participants</h3>
                <div class="unassigned-list">
                    <?php if (!empty($unassignedMembers)): ?>
                        <?php foreach ($unassignedMembers as $m): ?>
                            <div class="unassigned-item">
                                <div class="user-mini-info">
                                    <?php 
                                        $mPic = !empty($m['profile_picture']) ? '../../' . ltrim($m['profile_picture'], '/') : '';
                                    ?>
                                    <?php if (!empty($m['profile_picture']) && file_exists('../../' . ltrim($m['profile_picture'], '/'))): ?>
                                        <img src="<?= htmlspecialchars($mPic) ?>" alt="Avatar" class="user-mini-avatar">
                                    <?php else: ?>
                                        <div class="user-avatar-svg">
                                            <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                                        </div>
                                    <?php endif; ?>
                                    <div class="user-mini-text">
                                        <strong><?= htmlspecialchars($m['first_name'] . ' ' . $m['last_name']) ?></strong>
                                        <span><?= htmlspecialchars($m['purok']) ?></span>
                                    </div>
                                </div>
                                <?php if (!empty($teams)): ?>
                                    <form action="manage_teams.php?event_id=<?= $eventId ?>" method="POST" class="assign-inline-form">
                                        <input type="hidden" name="action" value="assign_member">
                                        <input type="hidden" name="user_id" value="<?= $m['user_id'] ?>">
                                        <select name="team_id" required>
                                            <option value="">Select Team</option>
                                            <?php foreach ($teams as $tId => $tData): ?>
                                                <option value="<?= $tId ?>"><?= htmlspecialchars($tData['team_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn-assign-sm" title="Assign to team"><i class="fa-solid fa-arrow-right"></i></button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size: 0.75rem; color: #94a3b8;">Create team first</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: #94a3b8; font-size: 0.85rem; padding: 1.5rem 0; margin: 0;">All approved participants have been assigned to teams.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div>
            <div class="panel-card" style="background: transparent; padding: 0; box-shadow: none; border: none;">
                <h3 style="margin-bottom: 1.25rem;"><i class="fa-solid fa-shield-halved"></i> Competing Teams & Rosters</h3>
                <div class="teams-grid-container">
                    <?php if (!empty($teams)): ?>
                        <?php foreach ($teams as $tId => $team): ?>
                            <div class="team-card-box">
                                <div class="team-card-header">
                                    <h4><?= htmlspecialchars($team['team_name']) ?></h4>
                                    <span class="team-members-count"><?= count($team['members']) ?> Member(s)</span>
                                </div>
                                <div class="team-card-body">
                                    <?php if (!empty($team['members'])): ?>
                                        <?php foreach ($team['members'] as $member): ?>
                                            <div class="team-member-row">
                                                <div class="user-mini-info">
                                                    <?php 
                                                        $memPic = !empty($member['profile_picture']) ? '../../' . ltrim($member['profile_picture'], '/') : '';
                                                    ?>
                                                    <?php if (!empty($member['profile_picture']) && file_exists('../../' . ltrim($member['profile_picture'], '/'))): ?>
                                                        <img src="<?= htmlspecialchars($memPic) ?>" alt="Avatar" class="user-mini-avatar">
                                                    <?php else: ?>
                                                        <div class="user-avatar-svg">
                                                            <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="user-mini-text">
                                                        <strong><?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?></strong>
                                                        <span><?= htmlspecialchars($member['purok']) ?></span>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn-remove-member" onclick="confirmRemoveMember(<?= $eventId ?>, <?= $member['user_id'] ?>)" title="Remove member"><i class="fa-solid fa-user-minus"></i></button>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="empty-team-notice">No members assigned to this team yet.</div>
                                    <?php endif; ?>
                                </div>
                                <div class="team-card-footer">
                                    <button type="button" class="btn-delete-team" onclick="confirmDeleteTeam(<?= $eventId ?>, <?= $tId ?>)"><i class="fa-solid fa-trash-can"></i> Delete Team</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="panel-card" style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                            <i class="fa-solid fa-people-group" style="font-size: 2.5rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                            <h4 style="color: #0f172a; margin: 0 0 0.5rem 0;">No Teams Created Yet</h4>
                            <p style="color: #64748b; margin: 0; font-size: 0.9rem;">Use the form on the left to create team rosters for this event.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function confirmSendEmails() {
    Swal.fire({
        title: 'Send Team Rosters?',
        text: 'This will email each participant their official team assignment along with their specific teammate list.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0284c7',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Send Emails'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('emailRostersForm').submit();
        }
    });
}

function confirmDeleteTeam(eventId, teamId) {
    Swal.fire({
        title: 'Delete Team?',
        text: 'Are you sure you want to delete this team? All assigned members will become unassigned.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Delete Team'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'manage_teams.php?event_id=' + eventId;
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete_team';
            form.appendChild(actionInput);
            
            const teamInput = document.createElement('input');
            teamInput.type = 'hidden';
            teamInput.name = 'team_id';
            teamInput.value = teamId;
            form.appendChild(teamInput);
            
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function confirmRemoveMember(eventId, userId) {
    Swal.fire({
        title: 'Remove Member?',
        text: 'Are you sure you want to remove this member from the team?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Remove'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'manage_teams.php?event_id=' + eventId;
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'remove_member';
            form.appendChild(actionInput);
            
            const userInput = document.createElement('input');
            userInput.type = 'hidden';
            userInput.name = 'user_id';
            userInput.value = userId;
            form.appendChild(userInput);
            
            document.body.appendChild(form);
            form.submit();
        }
    });
}
</script>

        </main>
    </div>
</body>
</html>