<?php

require_once __DIR__ . '/../Database/db_connection.php';

$systemSettings = [
    'system_name' => 'Milagroso Youth Event Registration System',
    'system_short_name' => 'Milagroso Youth',
    'system_description' => 'A centralized system for youth event registration and management.',

    'system_logo' => 'public/MYER_Logo.png',
    'favicon' => 'public/MYER_Logo.png',

    'barangay_name' => 'Barangay Milagroso',
    'barangay_address' => 'Barangay Milagroso',
    'municipality' => 'Sogod',
    'province' => 'Southern Leyte',

    'official_name' => 'Barangay Official',
    'official_position' => 'SK Chairperson',
    'official_email' => 'contact@milagrosoyouth.ph',
    'official_contact_number' => '',

    'facebook_page_name' => 'Milagroso Youth',
    'facebook_page_url' => 'https://www.facebook.com/profile.php?id=61554576793516',
    'instagram_url' => '',
    'twitter_url' => '',
    'website_url' => '',

    'hero_title' => 'Empowering Milagroso Youth through Community Events',
    'hero_subtitle' => 'Discover and register for youth activities, sports, seminars and community events.',

    'about_title' => 'Building a Brighter Future for Barangay Milagroso',
    'about_description' => 'The Milagroso Youth Event Registration System connects young people with community activities and opportunities.',

    'footer_description' => 'Empowering the youth of Barangay Milagroso through community events and active participation.',
    'footer_address' => 'Barangay Milagroso, PH',
    'footer_email' => 'contact@milagrosoyouth.ph',
    'footer_contact' => '',
    'footer_copyright' => '© ' . date('Y') . ' Milagroso Youth. All rights reserved.',

    'allow_user_registration' => 1,
    'require_terms_agreement' => 1,

    'notify_new_event' => 1,
    'notify_application_approved' => 1,
    'notify_application_declined' => 1,
    'notify_event_updated' => 1,
    'notify_event_cancelled' => 1,
    'notify_team_assignment' => 1,
    'notify_event_reminder' => 1,

    'email_notifications_enabled' => 1,
    'sender_name' => 'Milagroso Youth',
    'sender_email' => 'contact@milagrosoyouth.ph',

    'maintenance_mode' => 0,
    'maintenance_message' => 'The system is currently under maintenance. Please try again later.'
];

$sql = "
    SELECT *
    FROM system_settings
    ORDER BY setting_id ASC
    LIMIT 1
";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $databaseSettings = $result->fetch_assoc();

    $systemSettings = array_merge(
        $systemSettings,
        $databaseSettings
    );
}

if (!function_exists('setting')) {
    function setting($key, $default = '')
    {
        global $systemSettings;

        if (
            isset($systemSettings[$key]) &&
            $systemSettings[$key] !== null &&
            $systemSettings[$key] !== ''
        ) {
            return $systemSettings[$key];
        }

        return $default;
    }
}

if (!function_exists('setting_html')) {
    function setting_html($key, $default = '')
    {
        return htmlspecialchars(
            setting($key, $default),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}
?>