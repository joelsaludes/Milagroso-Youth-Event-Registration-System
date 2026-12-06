<?php
session_start();
date_default_timezone_set('Asia/Manila');

require_once '../../Database/db_connection.php';
require_once '../system_settings.php';
if (isset($_SESSION['user_id'])) {
    require_once 'eval_middleware.php';
}

function setting_asset($path, $default = '') {
    if (empty($path)) {
        $path = $default;
    }
    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }
    return '../../' . ltrim($path, '/');
}

$systemLogo = setting_asset(setting('system_logo'), 'public/MYER_Logo.png');
$favicon = setting_asset(setting('favicon'), 'public/MYER_Logo.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms and Conditions | Milagroso Youth</title>
    <link rel="icon" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>" type="image/png">
    <link rel="stylesheet" href="../../CSS/Users/register.css">
    <style>
        .terms-page-wrapper {
            width: 100%;
            max-width: 800px;
            background: #ffffff;
            border-radius: 24px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 20px 40px rgba(37, 40, 54, 0.08);
            padding: 3rem 2.5rem;
            margin: auto;
        }
        .terms-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .terms-header img {
            width: 64px;
            height: 64px;
            object-fit: contain;
            margin-bottom: 0.75rem;
        }
        .terms-header h1 {
            font-size: 1.75rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
            margin-bottom: 0.25rem;
        }
        .last-updated {
            font-size: 0.82rem;
            color: #64748b;
        }
        .terms-content {
            font-size: 0.92rem;
            color: #334155;
            line-height: 1.7;
            max-height: 400px;
            overflow-y: auto;
            padding-right: 10px;
            margin-bottom: 2rem;
        }
        .terms-content h2 {
            font-size: 1.1rem;
            color: #0f172a;
            margin-top: 1.25rem;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }
        .terms-content p {
            margin-bottom: 1rem;
        }
        .terms-footer {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .terms-footer button {
            background-color: #252836;
            color: #ffffff;
            font-weight: 700;
            padding: 0.75rem 1.75rem;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(37, 40, 54, 0.15);
            font-family: inherit;
            font-size: 0.9rem;
        }
        .terms-footer button:hover {
            background-color: #f25c43;
            box-shadow: 0 4px 14px rgba(242, 92, 67, 0.3);
        }
    </style>
</head>
<body style="display: flex; justify-content: center; align-items: center; min-height: 100vh; background-color: #f8f6f0; padding: 1.5rem;">
    <div class="terms-page-wrapper">
        <div class="terms-header">
            <img src="<?= htmlspecialchars($systemLogo, ENT_QUOTES, 'UTF-8') ?>" alt="Logo">
            <h1>Terms and Conditions</h1>
            <p class="last-updated">Last updated: August 17, 2026</p>
        </div>

        <div class="terms-content">
            <h2>1. Acceptance of Terms</h2>
            <p>By registering for an account or applying to join community events through the Milagroso Youth Event Registration System, you agree to comply with and be bound by these terms. If you do not agree, please do not proceed with your registration or event application.</p>

            <h2>2. User Responsibility & Event Applications</h2>
            <p>Users are responsible for providing accurate, current, and complete information during both account registration and event application processes. You are also responsible for maintaining the confidentiality of your account credentials and fulfilling any participation commitments you submit for community events.</p>

            <h2>3. Data Privacy</h2>
            <p>Your personal information and event application details are collected solely for the purpose of managing community events, attendance tracking, and youth profiles. We are committed to protecting your data and will not share it with third parties without your explicit consent.</p>

            <h2>4. Prohibited Conduct</h2>
            <p>You agree not to use this system for any unlawful purpose, to distribute harmful content, or to attempt to gain unauthorized access to our secure servers and event databases.</p>

            <h2>5. Limitation of Liability</h2>
            <p>Milagroso Youth is not liable for any damages arising from the use of this system, participation in community events, or the inability to access our services due to technical maintenance or unforeseen outages.</p>

            <h2>6. Changes to Terms</h2>
            <p>We reserve the right to modify these terms at any time. Continued use of the platform and participation in event applications after changes constitutes acceptance of the new terms.</p>

            <h2>7. Account and Application Termination</h2>
            <p>We reserve the right to suspend or terminate your account or event application at any time if you violate these terms or engage in behavior deemed detrimental to the Milagroso Youth community.</p>

            <h2>8. Community Guidelines</h2>
            <p>Members are expected to interact respectfully, uphold community values, and foster a safe and inclusive environment for all fellow youth participants during online interactions and live community events.</p>

            <h2>9. Third-Party Assets & Media Disclaimer</h2>
            <p>Please note that certain visual assets utilized across this platform including but not limited to flat vector graphics and video animations are not owned by the Milagroso Youth organization. These materials belong to their respective creators and copyright holders and are used solely for illustrative, educational, and non-commercial design purposes.</p>
        </div>

        <div class="terms-footer">
            <button onclick="window.history.back()">Close</button>
        </div>
    </div>
</body>
</html>