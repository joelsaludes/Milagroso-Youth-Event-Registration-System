<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../Database/db_connection.php';
require_once __DIR__ . '/system_settings.php';

if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    if (!class_exists('PHPMailer\PHPMailer\Exception')) {
        require_once __DIR__ . '/../PHPMailer/src/Exception.php';
    }
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
    }
    if (!class_exists('PHPMailer\PHPMailer\SMTP')) {
        require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
    }
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function syncUserBadges($userId, $conn = null) {
    if (!is_numeric($userId)) {
        if (is_object($userId) && isset($conn) && is_numeric($conn)) {
            $temp = $userId;
            $userId = $conn;
            $conn = $temp;
        } else {
            return;
        }
    }

    $userId = (int)$userId;
    if (!$conn || !($conn instanceof mysqli)) {
        global $conn;
        if (!$conn) { return; }
    }

    $attStmt = $conn->prepare("SELECT COUNT(DISTINCT event_id) AS cnt FROM attendance WHERE user_id = ? AND attendance_status = 'Present'");
    $attStmt->bind_param("i", $userId);
    $attStmt->execute();
    $attendedTotal = (int)($attStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
    $attStmt->close();

    $badgesStmt = $conn->prepare("SELECT badge_id, badge_code FROM badges");
    $badgesStmt->execute();
    $badgesRes = $badgesStmt->get_result();

    while ($badge = $badgesRes->fetch_assoc()) {
        $badgeId = (int)$badge['badge_id'];
        $badgeCode = $badge['badge_code'];

        $shouldAward = false;

        if ($badgeCode === 'first_step' && $attendedTotal >= 1) {
            $shouldAward = true;
        } elseif ($badgeCode === 'active_youth' && $attendedTotal >= 3) {
            $shouldAward = true;
        } elseif ($badgeCode === 'community_supporter' && $attendedTotal >= 5) {
            $shouldAward = true;
        } elseif ($badgeCode === 'youth_champion' && $attendedTotal >= 10) {
            $shouldAward = true;
        }

        if ($shouldAward) {
            $checkUserBadge = $conn->prepare("SELECT 1 FROM user_badges WHERE user_id = ? AND badge_id = ?");
            $checkUserBadge->bind_param("ii", $userId, $badgeId);
            $checkUserBadge->execute();
            $checkUserBadge->store_result();

            if ($checkUserBadge->num_rows === 0) {
                $insertBadge = $conn->prepare("INSERT INTO user_badges (user_id, badge_id, earned_at) VALUES (?, ?, NOW())");
                $insertBadge->bind_param("ii", $userId, $badgeId);
                $insertBadge->execute();
                $insertBadge->close();
            }
            $checkUserBadge->close();
        } else {
            $deleteBadge = $conn->prepare("DELETE FROM user_badges WHERE user_id = ? AND badge_id = ?");
            $deleteBadge->bind_param("ii", $userId, $badgeId);
            $deleteBadge->execute();
            $deleteBadge->close();
        }
    }
    $badgesStmt->close();

    $totalBadgesQuery = $conn->query("SELECT COUNT(*) AS cnt FROM badges");
    $totalBadgesCount = (int)$totalBadgesQuery->fetch_assoc()['cnt'];

    $userBadgesQuery = $conn->prepare("SELECT COUNT(*) AS cnt FROM user_badges WHERE user_id = ?");
    $userBadgesQuery->bind_param("i", $userId);
    $userBadgesQuery->execute();
    $userBadgesCount = (int)$userBadgesQuery->get_result()->fetch_assoc()['cnt'];
    $userBadgesQuery->close();

    $notifKey = "badge_completion_email_sent_" . $userId;

    if ($userBadgesCount < $totalBadgesCount || $totalBadgesCount === 0) {
        unset($_SESSION[$notifKey]);
    } elseif ($userBadgesCount >= $totalBadgesCount && $totalBadgesCount > 0) {
        if (!isset($_SESSION[$notifKey])) {
            $_SESSION[$notifKey] = true;

            $uStmt = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE user_id = ?");
            $uStmt->bind_param("i", $userId);
            $uStmt->execute();
            $userData = $uStmt->get_result()->fetch_assoc();
            $uStmt->close();

            if ($userData) {
                $userName = $userData['first_name'] . ' ' . $userData['last_name'];
                
                $adminRes = $conn->query("SELECT email, first_name FROM admins");
                while ($admin = $adminRes->fetch_assoc()) {
                    $adminEmail = $admin['email'];
                    $adminName = $admin['first_name'];

                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host       = 'smtp.gmail.com';
                        $mail->SMTPAuth   = true;
                        $mail->Username   = 'milagrosoeventregistration@gmail.com';
                        $mail->Password   = 'xmcxzymummieddsj';
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port       = 587;

                        $mail->SMTPOptions = array(
                            'ssl' => array(
                                'verify_peer' => false,
                                'verify_peer_name' => false,
                                'allow_self_signed' => true
                            )
                        );

                        $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Event Registration System');
                        $mail->addAddress($adminEmail, $adminName);

                        $mail->isHTML(true);
                        $mail->Subject = 'Milestone Achieved: Youth Member Completed All Badges - ' . setting('system_short_name');
                        $mail->Body    = '
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <meta charset="UTF-8">
                            <title>Achievement Milestone Notification</title>
                        </head>
                        <body style="margin: 0; padding: 0; background-color: #f4f7f6; font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif;">
                            <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; margin: 40px auto; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                                <tr>
                                    <td style="background-color: #0f172a; padding: 30px; text-align: center;">
                                        <h1 style="color: #ffffff; margin: 0; font-size: 18px; font-weight: 700; letter-spacing: 0.5px;">Milagroso Youth Event Registration</h1>
                                        <p style="color: #94a3b8; margin: 2px 0 0 0; font-size: 12px; letter-spacing: 0.3px;">Administrative Notification System</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 40px 30px; color: #334155;">
                                        <h2 style="margin-top: 0; color: #1e293b; font-size: 20px;">Hello, ' . htmlspecialchars($adminName) . '!</h2>
                                        <p style="line-height: 1.6; font-size: 15px; color: #475569;">We are pleased to inform you that a youth member has successfully fulfilled all community participation criteria and unlocked <strong>100% of all available badges</strong> in the system.</p>
                                        
                                        <table align="center" border="0" cellpadding="0" cellspacing="0" style="margin: 30px 0; width: 100%;">
                                            <tr>
                                                <td style="background-color: #fff7ed; border: 2px dashed #fed7aa; border-radius: 8px; padding: 18px 25px; text-align: center;">
                                                    <span style="font-size: 13px; font-weight: bold; color: #c2410c; text-transform: uppercase; display: block; margin-bottom: 5px;">Member Recognition</span>
                                                    <span style="font-size: 22px; font-weight: bold; color: #9a3412; display: block;">' . htmlspecialchars($userName) . '</span>
                                                    <span style="font-size: 13px; color: #64748b; display: block; margin-top: 5px;">Email: ' . htmlspecialchars($userData['email']) . '</span>
                                                </td>
                                            </tr>
                                        </table>

                                        <p style="line-height: 1.6; font-size: 14px; color: #64748b;">You may log in to the administrative panel to inspect their detailed achievements, view their leaderboard standing, and review their records.</p>
                                        
                                        <p style="margin-top: 30px; margin-bottom: 0; font-size: 15px; color: #334155;">Best regards,<br><strong>' . setting_html('system_name') . ' Automated System</strong></p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="background-color: #f8fafc; padding: 20px 30px; text-align: center; border-top: 1px solid #e2e8f0;">
                                        <p style="margin: 0; font-size: 12px; color: #94a3b8;">&copy; ' . date('Y') . ' ' . setting_html('system_name') . '. All rights reserved.</p>
                                    </td>
                                </tr>
                            </table>
                        </body>
                        </html>
                        ';

                        $mail->send();
                    } catch (Exception $e) {
                    }
                }
            }
        }
    }
}

function checkAndAwardBadges($userId, $conn = null) {
    syncUserBadges($userId, $conn);
}
?>