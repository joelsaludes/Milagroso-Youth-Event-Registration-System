<?php
/**
 * cron_watchdog.php
 * -----------------------------------------------------------------------
 * THIS IS THE SCRIPT THAT MAKES AUTOMATION ACTUALLY RELIABLE.
 *
 * Run this on a schedule OUTSIDE the website (cron / Task Scheduler),
 * e.g. every 5 minutes. It does NOT depend on anyone visiting the site.
 *
 * Each run:
 *   1. Checks if the database is reachable and intact.
 *   2. If it just went down -> logs the incident and attempts an
 *      emergency backup of whatever is still accessible.
 *   3. If it just came back up after being down -> automatically restores
 *      from the last good backup taken before the crash.
 *   4. If everything is healthy -> makes sure this month's automatic
 *      backup exists (creates it if missing, and prunes old ones,
 *      keeping the last 3 monthly backups).
 *
 * -----------------------------------------------------------------------
 * HOW TO SCHEDULE THIS
 * -----------------------------------------------------------------------
 *
 * LINUX / cPanel (crontab -e):
 *   */5 * * * * /usr/bin/php /full/path/to/Admin/cron_watchdog.php >> /full/path/to/Admin/watchdog.log 2>&1
 *
 * WINDOWS / XAMPP (Task Scheduler):
 *   Program:   C:\xampp\php\php.exe
 *   Arguments: "C:\xampp\htdocs\your_project\Admin\cron_watchdog.php"
 *   Trigger:   Repeat every 5 minutes, indefinitely
 *
 * IMPORTANT: this file must be runnable from the command line, so it must
 * NOT require admin_header.php, sessions, or anything that assumes a
 * browser request. It only needs backup_functions.php.
 * -----------------------------------------------------------------------
 */

require_once __DIR__ . '/backup_functions.php';

// ---- Same DB credentials as your app uses ----
$host     = 'localhost';
$username = 'root';
$password = '';
$database = 'milagroso_event_youth_db';

// ---- Same folders your admin backup page uses ----
$backupDir  = dirname(__DIR__) . '/uploads/backups/';
$monthlyDir = $backupDir . 'monthly/';
$statusFile = $backupDir . 'backup_status.json';

if (!file_exists($backupDir)) {
    mkdir($backupDir, 0755, true);
}
if (!file_exists($monthlyDir)) {
    mkdir($monthlyDir, 0755, true);
}

date_default_timezone_set('Asia/Manila');

$status = checkDatabaseHealthAndHandleEmergency(
    $host,
    $username,
    $password,
    $database,
    $backupDir,
    $monthlyDir,
    $statusFile
);

// Simple line for your cron log so you can see it's running
echo '[' . date('Y-m-d H:i:s') . '] DB status: ' . $status['db_status'];
if (!empty($status['incident_log'])) {
    $latest = end($status['incident_log']);
    echo ' | latest event: ' . $latest['event'];
}
echo PHP_EOL;