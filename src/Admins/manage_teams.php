<?php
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
        if ($teamName !== '') {
            $dupStmt = $conn->prepare("SELECT team_id FROM teams WHERE event_id = ? AND LOWER(TRIM(team_name)) = LOWER(?) LIMIT 1");
            $dupStmt->bind_param("is", $eventId, $teamName);
            $dupStmt->execute();
            $isDuplicate = $dupStmt->get_result()->num_rows > 0;
            $dupStmt->close();

            if ($isDuplicate) {
                $error = "A team named \"" . $teamName . "\" already exists for this event.";
            } else {
                try {
                    $tStmt = $conn->prepare("INSERT INTO teams (event_id, team_name, created_by) VALUES (?, ?, ?)");
                    $adminId = intval($_SESSION['admin_id'] ?? 1);
                    $tStmt->bind_param("isi", $eventId, $teamName, $adminId);
                    $tStmt->execute();
                    $tStmt->close();
                    $success = "Team created successfully!";
                } catch (mysqli_sql_exception $e) {
                    if (isset($tStmt) && $tStmt) {
                        $tStmt->close();
                    }
                    if ((int)$e->getCode() === 1062) {
                        $error = "A team named \"" . $teamName . "\" already exists for this event.";
                    } else {
                        $error = "Unable to create team right now. Please try again.";
                    }
                }
            }
        } else {
            $error = "Please provide a valid team name.";
        }
    } elseif ($action === 'rename_team') {
        $teamId = intval($_POST['team_id'] ?? 0);
        $newTeamName = trim($_POST['new_team_name'] ?? '');
        if ($teamId > 0 && $newTeamName !== '') {
            $curStmt = $conn->prepare("SELECT team_name FROM teams WHERE team_id = ? AND event_id = ? LIMIT 1");
            $curStmt->bind_param("ii", $teamId, $eventId);
            $curStmt->execute();
            $curRow = $curStmt->get_result()->fetch_assoc();
            $curStmt->close();

            if (!$curRow) {
                $error = "Team not found.";
            } elseif (trim($curRow['team_name']) === $newTeamName) {
                $error = "No changes detected in team name.";
            } else {
                $dupStmt = $conn->prepare("SELECT team_id FROM teams WHERE event_id = ? AND LOWER(TRIM(team_name)) = LOWER(?) AND team_id != ? LIMIT 1");
                $dupStmt->bind_param("isi", $eventId, $newTeamName, $teamId);
                $dupStmt->execute();
                $isDuplicate = $dupStmt->get_result()->num_rows > 0;
                $dupStmt->close();

                if ($isDuplicate) {
                    $error = "A team named \"" . $newTeamName . "\" already exists for this event.";
                } else {
                    try {
                        $uStmt = $conn->prepare("UPDATE teams SET team_name = ? WHERE team_id = ? AND event_id = ?");
                        $uStmt->bind_param("sii", $newTeamName, $teamId, $eventId);
                        $uStmt->execute();
                        $uStmt->close();
                        $success = "Team name updated successfully!";
                    } catch (mysqli_sql_exception $e) {
                        if (isset($uStmt) && $uStmt) {
                            $uStmt->close();
                        }
                        if ((int)$e->getCode() === 1062) {
                            $error = "A team named \"" . $newTeamName . "\" already exists for this event.";
                        } else {
                            $error = "Failed to update team name.";
                        }
                    }
                }
            }
        } else {
            $error = "Please enter a valid team name.";
        }
    } elseif ($action === 'assign_member') {
        $userId = intval($_POST['user_id'] ?? 0);
        $teamId = intval($_POST['team_id'] ?? 0);
        $adminId = intval($_SESSION['admin_id'] ?? 1);

        if ($userId > 0 && $teamId > 0) {
            try {
                $aStmt = $conn->prepare("INSERT INTO team_members (event_id, team_id, user_id, assigned_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE team_id = VALUES(team_id), assigned_by = VALUES(assigned_by)");
                $aStmt->bind_param("iiii", $eventId, $teamId, $userId, $adminId);
                $aStmt->execute();
                $aStmt->close();
                $success = "Member assigned to team successfully!";
            } catch (mysqli_sql_exception $e) {
                if (isset($aStmt) && $aStmt) {
                    $aStmt->close();
                }
                $error = "Failed to assign member to team.";
            }
        }
    } elseif ($action === 'remove_member') {
        $userId = intval($_POST['user_id'] ?? 0);
        if ($userId > 0) {
            try {
                $rStmt = $conn->prepare("DELETE FROM team_members WHERE event_id = ? AND user_id = ?");
                $rStmt->bind_param("ii", $eventId, $userId);
                $rStmt->execute();
                $rStmt->close();
                $success = "Member removed from team.";
            } catch (mysqli_sql_exception $e) {
                if (isset($rStmt) && $rStmt) {
                    $rStmt->close();
                }
                $error = "Failed to remove member.";
            }
        }
    } elseif ($action === 'delete_team') {
        $teamId = intval($_POST['team_id'] ?? 0);
        if ($teamId > 0) {
            try {
                $delMemStmt = $conn->prepare("DELETE FROM team_members WHERE team_id = ? AND event_id = ?");
                $delMemStmt->bind_param("ii", $teamId, $eventId);
                $delMemStmt->execute();
                $delMemStmt->close();

                $dStmt = $conn->prepare("DELETE FROM teams WHERE team_id = ? AND event_id = ?");
                $dStmt->bind_param("ii", $teamId, $eventId);
                $dStmt->execute();
                $dStmt->close();
                $success = "Team deleted successfully.";
            } catch (mysqli_sql_exception $e) {
                $error = "Failed to delete team.";
            }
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
                        $isYou = ($tm['user_id'] == $recipient['user_id']) ? ' <span style="display: inline-block; background-color: #ea580c; color: #ffffff; font-size: 10px; font-weight: 800; padding: 2px 8px; border-radius: 999px; margin-left: 6px; vertical-align: middle;">YOU</span>' : '';
                        $membersHtml .= '
                        <tr>
                            <td class="ev-mail-text ev-mail-row" style="padding: 11px 0; border-bottom: 1px solid #fed7aa; color: #0f172a; font-size: 13.5px;">
                                <strong class="ev-mail-text" style="color: #0f172a; font-size: 14px;">' . htmlspecialchars($tm['first_name'] . ' ' . $tm['last_name'], ENT_QUOTES, 'UTF-8') . '</strong>' . $isYou . '
                                <div class="ev-mail-sub" style="margin-top: 3px; font-size: 12px; font-weight: 600; color: #7c2d12;">
                                    Purok / Address: ' . htmlspecialchars((string)$tm['purok'], ENT_QUOTES, 'UTF-8') . ' &bull; Contact: ' . htmlspecialchars((string)$tm['contact_number'], ENT_QUOTES, 'UTF-8') . '
                                </div>
                            </td>
                        </tr>';
                    }

                    $safeEventTitle = htmlspecialchars((string)$event['event_title'], ENT_QUOTES, 'UTF-8');
                    $safeTeamName = htmlspecialchars((string)$teamName, ENT_QUOTES, 'UTF-8');
                    $safeFirstName = htmlspecialchars((string)$recipient['first_name'], ENT_QUOTES, 'UTF-8');
                    $safeSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
                    $memberCount = count($teamMembers);

                    $mail->Body = '
                    <!DOCTYPE html>
                    <html lang="en">
                    <head>
                        <meta charset="UTF-8">
                        <meta name="viewport" content="width=device-width, initial-scale=1.0">
                        <meta name="color-scheme" content="light dark">
                        <meta name="supported-color-schemes" content="light dark">
                        <title>' . $safeSubject . '</title>
                        <style>
                            :root {
                                color-scheme: light dark;
                                supported-color-schemes: light dark;
                            }
                            @media (prefers-color-scheme: dark) {
                                .ev-mail-outer {
                                    background-color: #111317 !important;
                                    color: #ffffff !important;
                                }
                                .ev-mail-card {
                                    background-color: #181a1f !important;
                                    border-color: #2f3542 !important;
                                }
                                .ev-mail-body {
                                    background-color: #181a1f !important;
                                    color: #ffffff !important;
                                }
                                .ev-mail-text {
                                    color: #ffffff !important;
                                }
                                .ev-mail-sub {
                                    color: #fed7aa !important;
                                }
                                .ev-mail-summary {
                                    background-color: #26160d !important;
                                    border-color: #ea580c !important;
                                }
                                .ev-mail-row {
                                    border-bottom-color: rgba(251, 146, 60, 0.28) !important;
                                }
                                .ev-mail-footer {
                                    background-color: #121418 !important;
                                    border-top-color: #2f3542 !important;
                                    color: #ffffff !important;
                                }
                            }
                        </style>
                    </head>
                    <body class="ev-mail-outer" style="margin: 0; padding: 24px 14px; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color: #0f172a;">
                        <div class="ev-mail-card" style="max-width: 580px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; box-shadow: 0 12px 32px rgba(15, 23, 42, 0.10);">
                            <div style="background: linear-gradient(135deg, #c2410c 0%, #ea580c 52%, #f97316 100%); padding: 26px 28px;">
                                <div style="display: inline-block; background-color: #ffedd5; color: #7c2d12; font-size: 11px; font-weight: 800; letter-spacing: 0.9px; text-transform: uppercase; padding: 5px 12px; border-radius: 999px; margin-bottom: 12px; border: 1px solid #fdba74;">
                                    OFFICIAL TEAM ASSIGNMENT
                                </div>
                                <h2 style="margin: 0; font-size: 23px; line-height: 1.25; font-weight: 800; color: #ffffff;">
                                    ' . $safeTeamName . '
                                </h2>
                                <p style="margin: 8px 0 0 0; font-size: 14px; line-height: 1.45; font-weight: 600; color: #ffffff;">
                                    ' . $safeEventTitle . '
                                </p>
                            </div>

                            <div class="ev-mail-body" style="padding: 28px; background-color: #ffffff; color: #0f172a; line-height: 1.65;">
                                <p class="ev-mail-text" style="margin: 0 0 14px 0; font-size: 15px; color: #0f172a;">
                                    Hello <strong class="ev-mail-text" style="color: #0f172a;">' . $safeFirstName . '</strong>,
                                </p>
                                <p class="ev-mail-text" style="margin: 0 0 20px 0; font-size: 14.5px; color: #0f172a;">
                                    Congratulations and thank you for taking part in <strong class="ev-mail-text" style="color: #0f172a;">' . $safeEventTitle . '</strong>. Your official team roster has been finalized, and you are assigned to <strong style="color: #ea580c;">' . $safeTeamName . '</strong> with <strong class="ev-mail-text" style="color: #0f172a;">' . $memberCount . ' member(s)</strong>.
                                </p>

                                <div class="ev-mail-summary" style="background-color: #fff7ed; border: 1.5px solid #fb923c; border-radius: 14px; padding: 18px 20px; margin-bottom: 22px;">
                                    <div style="display: inline-block; background-color: #ea580c; color: #ffffff; font-size: 11px; font-weight: 800; letter-spacing: 0.8px; text-transform: uppercase; padding: 4px 10px; border-radius: 6px; margin-bottom: 10px;">
                                        YOUR TEAM ROSTER &bull; ' . $safeTeamName . '
                                    </div>
                                    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
                                        ' . $membersHtml . '
                                    </table>
                                </div>

                                <p class="ev-mail-text" style="margin: 0 0 18px 0; font-size: 14px; color: #0f172a;">
                                    Please connect with your teammates early to plan ahead, share updates, and prepare together for the upcoming event.
                                </p>

                                <p class="ev-mail-text" style="margin: 0; font-size: 14px; color: #0f172a;">
                                    Warm regards,<br><strong class="ev-mail-text" style="color: #0f172a;">Milagroso Youth Event Registration Team</strong>
                                </p>
                            </div>

                            <div class="ev-mail-footer" style="padding: 14px 28px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #0f172a; text-align: center;">
                                Milagroso Youth Event Registration System &bull; Sogod, Southern Leyte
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
    box-sizing: border-box;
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
    transition: opacity 0.2s ease, filter 0.2s ease, background 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.btn-create-team:hover:not(:disabled) {
    background: #d94830;
}
.btn-create-team:disabled,
.btn-create-team.is-inactive {
    opacity: 0.45;
    filter: blur(0.6px);
    cursor: not-allowed;
    pointer-events: none;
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
    flex-direction: column;
    gap: 10px;
}
.team-header-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}
.team-title-group {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
}
.team-card-header h4 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.btn-edit-pencil {
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
    border: none;
    width: 28px;
    height: 28px;
    border-radius: 7px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 0.78rem;
    flex-shrink: 0;
    transition: background 0.2s ease, color 0.2s ease;
}
.btn-edit-pencil:hover,
.btn-edit-pencil.is-active {
    background: #f25c43;
    color: #ffffff;
}
.team-members-count {
    background: rgba(255, 255, 255, 0.15);
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    flex-shrink: 0;
}
.rename-team-form {
    display: none;
    gap: 8px;
    align-items: center;
}
.rename-team-form.is-open {
    display: flex;
}
.rename-team-input {
    flex: 1;
    min-width: 0;
    padding: 6px 10px;
    border: 1px solid rgba(255, 255, 255, 0.25);
    border-radius: 8px;
    font-size: 0.82rem;
    color: #0f172a;
    background: #ffffff;
    outline: none;
    box-sizing: border-box;
}
.btn-rename-team {
    background: #f25c43;
    color: #ffffff;
    border: none;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    transition: opacity 0.2s ease, filter 0.2s ease, background 0.2s ease;
    white-space: nowrap;
}
.btn-rename-team:hover:not(:disabled) {
    background: #d94830;
}
.btn-rename-team:disabled,
.btn-rename-team.is-inactive {
    opacity: 0.45;
    filter: blur(0.6px);
    cursor: not-allowed;
    pointer-events: none;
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
                    text: <?= json_encode($error) ?>,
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
                    text: <?= json_encode($success) ?>,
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
                <form action="manage_teams.php?event_id=<?= $eventId ?>" method="POST" id="createTeamForm">
                    <input type="hidden" name="action" value="create_team">
                    <div class="team-form-group">
                        <label for="team_name">Team Name *</label>
                        <input type="text" id="team_name" name="team_name" required placeholder="e.g. Red Dragons / Team Alpha">
                    </div>
                    <button type="submit" id="btnCreateTeam" class="btn-create-team is-inactive" disabled><i class="fa-solid fa-plus"></i> Add Team</button>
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
                                    <div class="team-header-top">
                                        <div class="team-title-group">
                                            <h4><?= htmlspecialchars($team['team_name']) ?></h4>
                                            <button type="button" class="btn-edit-pencil" title="Edit team name" aria-label="Edit team name">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                        </div>
                                        <span class="team-members-count"><?= count($team['members']) ?> Member(s)</span>
                                    </div>
                                    <form action="manage_teams.php?event_id=<?= $eventId ?>" method="POST" class="rename-team-form" data-original-name="<?= htmlspecialchars($team['team_name'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="rename_team">
                                        <input type="hidden" name="team_id" value="<?= $tId ?>">
                                        <input type="text" name="new_team_name" class="rename-team-input" value="<?= htmlspecialchars($team['team_name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="New team name">
                                        <button type="submit" class="btn-rename-team is-inactive" disabled>Save Name</button>
                                    </form>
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
function setButtonActiveState(btn, isActive) {
    if (!btn) return;
    btn.disabled = !isActive;
    btn.classList.toggle('is-inactive', !isActive);
}

document.addEventListener('DOMContentLoaded', function() {
    const teamNameInput = document.getElementById('team_name');
    const btnCreateTeam = document.getElementById('btnCreateTeam');

    function syncCreateButton() {
        const hasValue = teamNameInput && teamNameInput.value.trim().length > 0;
        setButtonActiveState(btnCreateTeam, hasValue);
    }

    if (teamNameInput) {
        teamNameInput.addEventListener('input', syncCreateButton);
        syncCreateButton();
    }

    document.querySelectorAll('.team-card-header').forEach(function(header) {
        const pencilBtn = header.querySelector('.btn-edit-pencil');
        const form = header.querySelector('.rename-team-form');
        if (!form) return;

        const originalName = (form.getAttribute('data-original-name') || '').trim();
        const input = form.querySelector('.rename-team-input');
        const submitBtn = form.querySelector('.btn-rename-team');

        function syncRenameButton() {
            const currentVal = input ? input.value.trim() : '';
            const isChangedAndValid = currentVal.length > 0 && currentVal !== originalName;
            setButtonActiveState(submitBtn, isChangedAndValid);
        }

        if (pencilBtn && input) {
            pencilBtn.addEventListener('click', function() {
                const isOpen = form.classList.toggle('is-open');
                pencilBtn.classList.toggle('is-active', isOpen);
                if (isOpen) {
                    input.focus();
                    input.select();
                }
            });
        }

        if (input) {
            input.addEventListener('input', syncRenameButton);
            syncRenameButton();
        }
    });
});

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