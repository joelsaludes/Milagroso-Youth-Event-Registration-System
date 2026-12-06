-- SQL Dump for `milagroso_event_youth_db`
-- Generated (Asia/Manila): 2026-12-02 19:57:07

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Table structure for table `admin_activity_logs`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `admin_activity_logs`;
CREATE TABLE `admin_activity_logs` (
  `log_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int(10) unsigned NOT NULL,
  `action_type` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `related_table` varchar(100) DEFAULT NULL,
  `related_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `admin_id` (`admin_id`),
  CONSTRAINT `admin_activity_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `admins`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `admin_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `position` varchar(100) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `account_status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `admins`

INSERT INTO `admins` (`admin_id`, `first_name`, `last_name`, `position`, `email`, `contact_number`, `password`, `profile_picture`, `account_status`, `last_login_at`, `created_at`, `updated_at`) VALUES ('1', 'Joel', 'Saludes Sr', 'System  Developer', 'saludesjoeljr@gmail.com', '09262922789', '$2y$10$9cVNmIf1q4PyLfNk/GBJO.hVzQu3s.UmtgUkmoJ2tVdgaA7AmEw0W', 'public/uploads/admins/admin_1787572951.jpg', 'Active', NULL, '2026-08-24 10:04:42', '2026-12-02 12:59:07');
INSERT INTO `admins` (`admin_id`, `first_name`, `last_name`, `position`, `email`, `contact_number`, `password`, `profile_picture`, `account_status`, `last_login_at`, `created_at`, `updated_at`) VALUES ('4', 'Jessa', 'Saludes', 'SK Treasurer', 'saludesjessamae@gmail.com', '09435345435', '$2y$10$TYTBbw1J7vpRfQ6990UMMuDuMb9iE44HRyAk7FszpFcJ7d57fSSwm', 'public/uploads/admins/admin_1787578324.jpg', 'Active', NULL, '2026-08-24 21:31:52', '2026-11-15 22:21:11');
INSERT INTO `admins` (`admin_id`, `first_name`, `last_name`, `position`, `email`, `contact_number`, `password`, `profile_picture`, `account_status`, `last_login_at`, `created_at`, `updated_at`) VALUES ('6', 'Kyle', 'Santo', 'SK Secretary', 'milagrosoeventregistration@gmail.com', '09435345432', '$2y$10$EOIYmbYjkd9y7MsiHt6oju/NgzPVaJPNULl/93zd5uF60EKpRFCVO', '', 'Active', NULL, '2026-11-15 22:50:07', '2026-11-28 21:31:17');

-- --------------------------------------------------------
-- Table structure for table `announcements`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `announcements`;
CREATE TABLE `announcements` (
  `announcement_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `announcement_image` varchar(255) DEFAULT NULL,
  `audience` enum('All Users','Admins Only') NOT NULL DEFAULT 'All Users',
  `status` enum('Draft','Published','Archived') NOT NULL DEFAULT 'Draft',
  `published_at` datetime DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`announcement_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `admins` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `application_status_history`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `application_status_history`;
CREATE TABLE `application_status_history` (
  `history_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` int(10) unsigned NOT NULL,
  `old_status` enum('Pending','Approved','Declined','Cancelled') DEFAULT NULL,
  `new_status` enum('Pending','Approved','Declined','Cancelled') NOT NULL,
  `reason` text DEFAULT NULL,
  `changed_by` int(10) unsigned DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`history_id`),
  KEY `application_id` (`application_id`),
  KEY `changed_by` (`changed_by`),
  CONSTRAINT `application_status_history_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `event_applications` (`application_id`) ON DELETE CASCADE,
  CONSTRAINT `application_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `attendance`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `attendance`;
CREATE TABLE `attendance` (
  `attendance_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `attendance_status` enum('Not Recorded','Present','Absent') NOT NULL DEFAULT 'Not Recorded',
  `check_in_time` datetime DEFAULT NULL,
  `signature_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `recorded_by` int(10) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`attendance_id`),
  UNIQUE KEY `unique_attendance` (`event_id`,`user_id`),
  KEY `user_id` (`user_id`),
  KEY `recorded_by` (`recorded_by`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_ibfk_3` FOREIGN KEY (`recorded_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `backup_history`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `backup_history`;
CREATE TABLE `backup_history` (
  `backup_id` int(11) NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `backup_type` enum('Full Manual','Automatic Emergency','Scheduled') DEFAULT 'Full Manual',
  `status` enum('Success','Failed') DEFAULT 'Success',
  `file_size` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`backup_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `backup_history`

INSERT INTO `backup_history` (`backup_id`, `filename`, `file_path`, `backup_type`, `status`, `file_size`, `created_at`) VALUES ('1', 'monthly_backup_2026-11.sql', 'C:\\xampp\\htdocs\\Youth Event Registration System/uploads/backups/monthly/monthly_backup_2026-11.sql', 'Scheduled', 'Success', '106.97 KB', '2026-11-28 21:19:48');
INSERT INTO `backup_history` (`backup_id`, `filename`, `file_path`, `backup_type`, `status`, `file_size`, `created_at`) VALUES ('2', 'monthly_backup_2026-12.sql', 'C:\\xampp\\htdocs\\Youth Event Registration System/uploads/backups/monthly/monthly_backup_2026-12.sql', 'Scheduled', 'Success', '111.07 KB', '2026-12-01 09:44:37');

-- --------------------------------------------------------
-- Table structure for table `badges`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `badges`;
CREATE TABLE `badges` (
  `badge_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `badge_code` varchar(50) NOT NULL,
  `badge_name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `icon_emoji` varchar(20) NOT NULL,
  `category_type` varchar(50) DEFAULT 'general',
  `requirement_count` int(10) unsigned DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`badge_id`),
  UNIQUE KEY `badge_code` (`badge_code`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `badges`

INSERT INTO `badges` (`badge_id`, `badge_code`, `badge_name`, `description`, `icon_emoji`, `category_type`, `requirement_count`, `created_at`) VALUES ('1', 'first_step', 'First Step', 'Attended their first event', '🥇', 'count', '1', '2026-08-28 20:24:01');
INSERT INTO `badges` (`badge_id`, `badge_code`, `badge_name`, `description`, `icon_emoji`, `category_type`, `requirement_count`, `created_at`) VALUES ('2', 'active_youth', 'Active Youth', 'Attended 3 events', '🥈', 'count', '3', '2026-08-28 20:24:01');
INSERT INTO `badges` (`badge_id`, `badge_code`, `badge_name`, `description`, `icon_emoji`, `category_type`, `requirement_count`, `created_at`) VALUES ('3', 'community_supporter', 'Community Supporter', 'Attended 5 events', '🥉', 'count', '5', '2026-08-28 20:24:01');
INSERT INTO `badges` (`badge_id`, `badge_code`, `badge_name`, `description`, `icon_emoji`, `category_type`, `requirement_count`, `created_at`) VALUES ('4', 'youth_champion', 'Youth Champion', 'Attended 10 events', '🏆', 'count', '10', '2026-08-28 20:24:01');
INSERT INTO `badges` (`badge_id`, `badge_code`, `badge_name`, `description`, `icon_emoji`, `category_type`, `requirement_count`, `created_at`) VALUES ('5', 'sports_participant', 'Sports Participant', 'Attended a Sports event', '⚽', 'category', '1', '2026-08-28 20:24:01');
INSERT INTO `badges` (`badge_id`, `badge_code`, `badge_name`, `description`, `icon_emoji`, `category_type`, `requirement_count`, `created_at`) VALUES ('6', 'leadership_learner', 'Leadership Learner', 'Attended a Leadership event', '📚', 'category', '1', '2026-08-28 20:24:01');
INSERT INTO `badges` (`badge_id`, `badge_code`, `badge_name`, `description`, `icon_emoji`, `category_type`, `requirement_count`, `created_at`) VALUES ('7', 'eco_youth', 'Eco Youth', 'Attended an Environment event', '🌱', 'category', '1', '2026-08-28 20:24:01');
INSERT INTO `badges` (`badge_id`, `badge_code`, `badge_name`, `description`, `icon_emoji`, `category_type`, `requirement_count`, `created_at`) VALUES ('8', 'volunteer_spirit', 'Volunteer Spirit', 'Attended a Community Service event', '🤝', 'category', '1', '2026-08-28 20:24:01');
INSERT INTO `badges` (`badge_id`, `badge_code`, `badge_name`, `description`, `icon_emoji`, `category_type`, `requirement_count`, `created_at`) VALUES ('9', 'team_player', 'Team Player', 'Participated in a team-based event', '🛡️', 'type', '1', '2026-08-28 20:24:01');
INSERT INTO `badges` (`badge_id`, `badge_code`, `badge_name`, `description`, `icon_emoji`, `category_type`, `requirement_count`, `created_at`) VALUES ('10', 'event_explorer', 'Event Explorer', 'Joined events from 3 different categories', '🧭', 'explorer', '3', '2026-08-28 20:24:01');

-- --------------------------------------------------------
-- Table structure for table `email_logs`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `email_logs`;
CREATE TABLE `email_logs` (
  `email_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `event_id` int(10) unsigned DEFAULT NULL,
  `application_id` int(10) unsigned DEFAULT NULL,
  `notification_id` bigint(20) unsigned DEFAULT NULL,
  `recipient_email` varchar(150) NOT NULL,
  `email_type` enum('New Event','Application Approved','Application Declined','Event Updated','Event Cancelled','Event Reminder','Team Assignment','Team Updated','Announcement','General') NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `delivery_status` enum('Pending','Sent','Failed') NOT NULL DEFAULT 'Pending',
  `send_attempts` int(10) unsigned NOT NULL DEFAULT 0,
  `error_message` text DEFAULT NULL,
  `queued_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL,
  PRIMARY KEY (`email_id`),
  KEY `user_id` (`user_id`),
  KEY `event_id` (`event_id`),
  KEY `application_id` (`application_id`),
  KEY `notification_id` (`notification_id`),
  CONSTRAINT `email_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `email_logs_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE SET NULL,
  CONSTRAINT `email_logs_ibfk_3` FOREIGN KEY (`application_id`) REFERENCES `event_applications` (`application_id`) ON DELETE SET NULL,
  CONSTRAINT `email_logs_ibfk_4` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`notification_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=132 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `email_logs`

INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('1', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'New Event Posted: Milagroso Youth Basketball Tournament 2026', 'Hello Mark,\n\nA new community event has been posted: Milagroso Youth Basketball Tournament 2026.\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your account to apply!', 'Sent', '0', NULL, '2026-08-24 16:03:53', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('2', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Milagroso Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Milagroso Youth Basketball Tournament 2026\' is now Approved.', 'Sent', '0', NULL, '2026-08-24 16:55:28', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('3', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Event Update: Milagroso Youth Basketball Tournament 2027', 'Hello Mark,\n\nThe event \'Milagroso Youth Basketball Tournament 2027\' has been updated.', 'Sent', '0', NULL, '2026-08-24 17:11:18', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('4', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 17:15:07', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('5', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 17:19:28', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('6', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 17:19:58', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('7', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2028', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 17:25:12', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('8', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Important Youth Member Information Update', 'Good day!\r\n\r\nWe would like to remind all selected youth members to review and keep their personal information updated in the Milagroso Youth Event Registration System.\r\n\r\nPlease make sure that your address, Purok, contact number, youth classification, SK voter status, and other personal details are correct and complete.\r\n\r\nAccurate information helps us maintain reliable youth records and provide appropriate updates regarding upcoming community events and activities.\r\n\r\nThank you for your cooperation.\r\n\r\nMilagroso Youth Administration', 'Sent', '0', NULL, '2026-08-24 17:41:21', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('9', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Important Youth Member Information Update', 'Good day!\r\n\r\nWe would like to remind all selected youth members to review and keep their personal information updated in the Milagroso Youth Event Registration System.\r\n\r\nPlease make sure that your address, Purok, contact number, youth classification, SK voter status, and other personal details are correct and complete.\r\n\r\nAccurate information helps us maintain reliable youth records and provide appropriate updates regarding upcoming community events and activities.\r\n\r\nThank you for your cooperation.\r\n\r\nMilagroso Youth Administration', 'Sent', '0', NULL, '2026-08-24 17:44:59', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('10', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2028', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 20:37:43', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('11', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2028', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 20:37:47', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('12', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2028', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 20:37:51', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('13', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 20:39:01', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('14', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', '0', NULL, '2026-08-24 20:41:13', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('15', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', '0', NULL, '2026-08-24 20:41:18', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('16', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', '0', NULL, '2026-08-24 20:41:22', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('17', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.', 'Sent', '0', NULL, '2026-08-24 20:42:08', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('18', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Bayost', 'Wee Bayot', 'Sent', '0', NULL, '2026-08-24 21:36:20', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('19', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', '0', NULL, '2026-08-24 21:44:45', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('20', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.', 'Sent', '0', NULL, '2026-08-24 21:46:01', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('21', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Official Notice: Cancellation of Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe regret to inform you that the community event \'Youth Basketball Tournament 2026\' scheduled for September 20, 2026 has been officially cancelled. We apologize for any inconvenience caused.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 21:48:20', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('22', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Official Notice: Cancellation of Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe regret to inform you that the community event \'Youth Basketball Tournament 2026\' scheduled for September 20, 2026 has been officially cancelled. We apologize for any inconvenience caused.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 21:48:25', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('23', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 21:50:40', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('24', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', '0', NULL, '2026-08-24 22:02:52', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('25', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Fun Run 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Fun Run 2026\'.\n\nDate: August 28, 2026\nVenue: Barangay Milagroso Location will Annouce Later\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 22:16:21', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('26', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Fun Run 2026', 'Hello Mark, your application status for \'Fun Run 2026\' is now Approved.', 'Sent', '0', NULL, '2026-08-24 22:23:09', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('27', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.', 'Sent', '0', NULL, '2026-08-24 22:23:14', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('28', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 22:23:42', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('29', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 22:31:53', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('30', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Fun Run 2026', 'Hello Mark, your application status for \'Fun Run 2026\' is now Declined.', 'Sent', '0', NULL, '2026-08-24 22:32:09', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('31', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', '0', NULL, '2026-08-24 22:32:13', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('32', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', '0', NULL, '2026-08-24 22:32:17', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('33', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth VolleyballTournament 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth VolleyballTournament 2026\'.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 22:33:58', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('34', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.', 'Sent', '0', NULL, '2026-08-24 22:39:40', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('35', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Fun Run 2026', 'Hello Mark, your application status for \'Fun Run 2026\' is now Approved.', 'Sent', '0', NULL, '2026-08-24 22:39:47', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('36', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 22:40:51', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('37', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Youth Basketball Tournament 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Youth Basketball Tournament 2026\' has been cancelled.', 'Sent', '0', NULL, '2026-08-24 22:41:52', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('38', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Fun Run 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Fun Run 2026\' has been cancelled.', 'Sent', '0', NULL, '2026-08-24 22:42:10', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('39', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Youth Volleyball Tournament 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Youth Volleyball Tournament 2026\' has been cancelled.', 'Sent', '0', NULL, '2026-08-24 22:42:28', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('40', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth VolleyballTournament 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth VolleyballTournament 2026\'.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 22:46:34', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('41', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth VolleyballTournament 2026', 'Hello Mark, your application status for \'Youth VolleyballTournament 2026\' is now Approved.', 'Sent', '0', NULL, '2026-08-24 22:48:02', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('42', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 23:04:24', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('43', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-24 23:04:50', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('44', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-28 22:47:46', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('45', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-28 22:48:27', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('46', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-28 22:51:11', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('47', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-28 22:51:34', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('48', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-28 22:55:09', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('49', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-28 22:55:41', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('50', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-28 22:57:47', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('51', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-28 23:01:44', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('52', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-28 23:03:12', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('53', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-28 23:06:50', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('54', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-28 23:07:04', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('55', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth VolleyballTournament 2026', 'Hello Mark, your application status for \'Youth VolleyballTournament 2026\' is now Approved.', 'Sent', '0', NULL, '2026-08-29 00:11:47', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('56', NULL, '7', NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Basketball Cup 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Basketball Cup 2026\'.\n\nDate: September 5, 2026\nVenue: Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-31 11:06:13', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('57', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Basketball Cup 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Basketball Cup 2026\'.\n\nDate: August 31, 2026\nVenue: ddsfs\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-08-31 12:02:08', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('58', NULL, '7', NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Cup 2026', 'Hello Mark, your application status for \'Youth Basketball Cup 2026\' is now Approved.', 'Sent', '0', NULL, '2026-08-31 12:17:38', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('59', NULL, '7', NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Cup 2026', 'Hello Mark, your application status for \'Youth Basketball Cup 2026\' is now Declined.', 'Sent', '0', NULL, '2026-08-31 12:21:25', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('60', NULL, '7', NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Cup 2026', 'Hello Mark, your application status for \'Youth Basketball Cup 2026\' is now Approved.', 'Sent', '0', NULL, '2026-08-31 12:53:56', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('61', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth VolleyballTournament 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth VolleyballTournament 2026\'.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-09-14 14:57:43', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('62', NULL, NULL, NULL, NULL, 'santosmaria@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth VolleyballTournament 2026', 'Dear Maris Santos,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth VolleyballTournament 2026\'.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-09-14 14:57:48', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('63', NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Pending Residency Approval: Jessa Saludes', 'Dear Administrator,\n\nA new youth member, Jessa Saludes (collegeolivarez6@gmail.com), has successfully verified their email address and is requesting residency verification and account approval for Barangay Milagroso.\n\nPlease log in to the Milagroso Youth Event Registration System administration portal to review and verify their residency.\n\nSincerely,\nMilagroso Youth Administration System', 'Sent', '0', NULL, '2026-09-28 18:00:38', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('64', NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Pending Residency Approval: Jessa Saludes', 'Dear Administrator,\n\nA new youth member, Jessa Saludes (collegeolivarez6@gmail.com), has successfully verified their email address and is requesting residency verification and account approval for Barangay Milagroso.\n\nPlease log in to the administration portal to review and verify their residency against the official youth list.\n\nSincerely,\nMilagroso Youth Administration System', 'Sent', '0', NULL, '2026-09-28 18:30:16', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('65', NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Pending Residency Approval: Jessa Saludes', 'Dear Administrator,\n\nA new youth member, Jessa Saludes (collegeolivarez6@gmail.com), has successfully verified their email address and is requesting residency verification and account approval for Barangay Milagroso.\n\nPlease log in to the administration portal to review and verify their residency against the official youth list.\n\nSincerely,\nMilagroso Youth Administration System', 'Sent', '0', NULL, '2026-09-28 18:35:21', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('66', NULL, NULL, NULL, NULL, 'collegeolivarez6@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been successfully verified and approved by the administrator. You can now log in to your account and explore community events.', 'Sent', '0', NULL, '2026-09-28 18:57:58', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('67', NULL, NULL, NULL, NULL, 'collegeolivarez6@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been successfully verified and approved by the administrator. You can now log in to your account and explore community events.', 'Sent', '0', NULL, '2026-09-28 19:00:58', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('68', NULL, NULL, NULL, NULL, 'saludesjessamae@gmail.com', 'Announcement', 'Action Required: New Residency Verification Pending for Jessa Saludes', 'New youth member registration pending residency approval: Jessa Saludes (collegeolivarez6@gmail.com).', 'Sent', '0', NULL, '2026-09-28 19:29:35', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('69', NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Action Required: New Residency Verification Pending for Jessa Saludes', 'New youth member registration pending residency approval: Jessa Saludes (collegeolivarez6@gmail.com).', 'Sent', '0', NULL, '2026-09-28 19:29:40', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('70', NULL, NULL, NULL, NULL, 'collegeolivarez6@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been successfully verified and approved by the administrator. You can now log in to your account and explore community events.', 'Sent', '0', NULL, '2026-09-28 19:40:59', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('73', NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Residency Verification Update - Action Required', 'We regret to inform you that your residency could not be automatically verified against the official youth list of Barangay Milagroso. Please proceed to the Barangay Hall to present physical proof of residency to get your account approved.', 'Sent', '0', NULL, '2026-09-28 22:39:25', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('74', NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been successfully verified and approved by the administrator. You can now log in to your account and explore community events.', 'Sent', '0', NULL, '2026-09-28 22:42:16', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('80', NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been successfully verified and approved by the administrator. You can now log in to your account and explore community events.', 'Sent', '0', NULL, '2026-11-28 20:47:48', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('81', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Volleyball Tournament 2026\'.\n\nDate: December 1, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-11-28 20:48:48', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('82', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Volleyball Tournament 2026', 'Hello Mark, your application status for \'Youth Volleyball Tournament 2026\' is now Approved.', 'Sent', '0', NULL, '2026-11-28 21:49:20', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('83', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Youth Volleyball Tournament 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Youth Volleyball Tournament 2026\' has been cancelled.', 'Sent', '0', NULL, '2026-12-02 13:02:34', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('84', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Milagroso Youth Badminton Open 2026', 'Hello Mark, your application status for \'Milagroso Youth Badminton Open 2026\' is now Declined.', 'Sent', '0', NULL, '2026-12-02 13:20:50', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('85', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Milagroso Youth Badminton Open 2026', 'Hello Mark, your application status for \'Milagroso Youth Badminton Open 2026\' is now Approved.', 'Sent', '0', NULL, '2026-12-02 13:21:11', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('86', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'New Event Published: Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nGood news! The event \'Milagroso Youth Badminton Open 2026\' is now published and available on your Milagroso Youth dashboard, where you can view full details and submit your application.\n\nDate: December 2, 2026\nTime: 1:23 PM - 2:27 PM\nVenue: Barangay Milagroso Covered Court\nParticipation Type: Individual\nRegistration Status: Closed\n\nLog in to your dashboard to check availability and apply.', 'Sent', '0', NULL, '2026-12-02 13:41:53', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('87', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Milagroso Youth Event Lineup & Court Perks!', 'Hello Mark,\n\nEvent Spotlight: Milagroso Youth Badminton Open 2026\nDate: December 2, 2026 (1:23 PM - 1:44 PM)\nVenue: Barangay Milagroso Covered Court\n\nGet ready for an exciting day with fellow Milagroso youth! Arrive early for check-in and warm-ups, bring your valid ID, water bottle, and game spirit, and don\'t miss out on the friendly matches, community energy, and post-event perks. See you on the court!\n\nSee you there!\nMilagroso Youth Event Registration Team', 'Sent', '0', NULL, '2026-12-02 13:52:02', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('88', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\'.\n\nDate: December 3, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-12-02 14:11:33', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('89', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Hello Mark, your application status for \'Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\' is now Approved.', 'Sent', '0', NULL, '2026-12-02 14:53:02', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('90', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Registration Status Updated (Open): Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Hello Mark,\n\nUpdate for \'Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\': Registration Status changed from Closed to Open.\n\nEvent Status: Upcoming\nRegistration Status: Open\nDate: December 3, 2026\nTime (PHT): 8:30 AM - 11:00 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', '0', NULL, '2026-12-02 15:12:48', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('91', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Ongoing): Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Hello Mark,\n\nUpdate for \'Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\': Event Status changed from Upcoming to Ongoing; Schedule/Time updated (December 2, 2026, 8:30 AM - 3:14 PM at Barangay Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Closed\nDate: December 2, 2026\nTime (PHT): 8:30 AM - 3:14 PM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', '0', NULL, '2026-12-02 15:14:05', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('92', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Upcoming): Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nUpdate for \'Milagroso Youth Badminton Open 2026\': Event Status changed from Completed to Upcoming; Schedule/Time updated (December 3, 2026, 8:30 AM - 10:59 AM at Barangay Milagroso Covered Court).\n\nEvent Status: Upcoming\nRegistration Status: Closed\nDate: December 3, 2026\nTime (PHT): 8:30 AM - 10:59 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', '0', NULL, '2026-12-02 15:15:21', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('93', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nWe are writing to inform you (Approved Participant) that \'Milagroso Youth Badminton Open 2026\' has been CANCELLED and registration is now Closed.\n\nEvent Status: Cancelled\nRegistration Status: Closed\nDate: December 3, 2026\nTime (PHT): 8:30 AM - 10:59 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', '0', NULL, '2026-12-02 15:15:51', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('94', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Upcoming): Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nUpdate for \'Milagroso Youth Badminton Open 2026\': Event Status changed from Cancelled to Upcoming.\n\nEvent Status: Upcoming\nRegistration Status: Closed\nDate: December 3, 2026\nTime (PHT): 8:30 AM - 10:59 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', '0', NULL, '2026-12-02 15:17:00', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('95', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Registration Status Updated (Open): Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nUpdate for \'Milagroso Youth Badminton Open 2026\': Registration Status changed from Closed to Open.\n\nEvent Status: Upcoming\nRegistration Status: Open\nDate: December 3, 2026\nTime (PHT): 8:30 AM - 10:59 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', '0', NULL, '2026-12-02 15:18:01', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('96', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso  Relay 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Milagroso  Relay 2026\'.\n\nDate: December 3, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-12-02 16:02:09', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('97', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Milagroso  Relay 2026', 'Hello Mark, your application status for \'Milagroso  Relay 2026\' is now Declined.', 'Sent', '0', NULL, '2026-12-02 16:10:56', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('98', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Milagroso Youth Badminton Open 2026\' has been cancelled.', 'Sent', '0', NULL, '2026-12-02 16:13:27', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('99', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Inter-Purok Quiz Bee 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Milagroso Youth Inter-Purok Quiz Bee 2026\'.\n\nDate: December 3, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-12-02 16:16:29', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('100', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Volleyball Tournament 2026\'.\n\nDate: December 10, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-12-02 16:52:46', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('101', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Volleyball Tournament 2026\'.\n\nDate: December 10, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-12-02 17:21:49', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('102', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Volleyball Tournament 2026\'.\n\nDate: December 10, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-12-02 17:23:17', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('103', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2027', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Volleyball Tournament 2027\'.\n\nDate: December 4, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', '0', NULL, '2026-12-02 18:07:13', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('104', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2028', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Youth Volleyball Tournament 2028.\n\nDate: December 4, 2026\nTime: 7:17 AM - 9:20 AM\nVenue: Barangay Milagroso Covered Court\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 8:19 PM\n\nLog in to your portal to reserve your slot.', 'Sent', '0', NULL, '2026-12-02 18:16:44', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('105', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Youth Volleyball Tournament 2027', 'Hello Mark,\n\nWe regret to inform you that the event \'Youth Volleyball Tournament 2027\' has been cancelled.', 'Sent', '0', NULL, '2026-12-02 18:17:00', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('106', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2028', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Youth Volleyball Tournament 2028.\n\nDate: December 4, 2026\nTime: 7:22 AM - 10:25 AM\nVenue: Barangay Milagroso Covered Court\nFormat & Age: Individual · Ages 12-18\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 8:23 PM\n\nLog in to your portal to reserve your slot.', 'Sent', '0', NULL, '2026-12-02 18:21:40', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('107', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\' has been cancelled.', 'Sent', '0', NULL, '2026-12-02 18:24:24', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('108', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2028', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Youth Volleyball Tournament 2028.\n\nDate: December 4, 2026\nTime: 7:31 AM - 8:32 AM\nVenue: Barangay Milagroso Covered Court\nFormat & Age: Individual · Ages 12-20\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 7:40 PM\n\nLog in to your portal to reserve your slot.', 'Sent', '0', NULL, '2026-12-02 18:30:11', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('109', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Registration Status Updated (Open): Youth Volleyball Tournament 2028', 'Hello Mark,\n\nUpdate for \'Youth Volleyball Tournament 2028\': Registration Status changed from Not Yet Open to Open.\n\nEvent Status: Upcoming\nRegistration Status: Open\nDate: December 4, 2026\nTime (PHT): 7:31 AM - 8:32 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', '0', NULL, '2026-12-02 18:31:06', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('110', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Volleyball Tournament 2028', 'Hello Mark, your application status for \'Youth Volleyball Tournament 2028\' is now Approved.', 'Sent', '0', NULL, '2026-12-02 18:32:16', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('111', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Official Notice of Event Cancellation: Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nWe regret to inform you that the scheduled event \'Youth Volleyball Tournament 2028\' (December 4, 2026 at 7:31 AM, Barangay Milagroso Covered Court) has been officially cancelled and removed by the administration.\n\nThank you for your understanding.', 'Sent', '0', NULL, '2026-12-02 18:33:15', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('112', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2028', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Youth Volleyball Tournament 2028.\n\nDate: December 4, 2026\nTime: 7:38 AM - 8:39 AM\nVenue: Barangay Milagroso Covered Court\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 8:39 PM\n\nLog in to your portal to reserve your slot.', 'Sent', '0', NULL, '2026-12-02 18:36:34', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('113', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Application Update (Declined): Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Declined by the Milagroso Youth Event Registration Team.\n\nWe truly appreciate your enthusiasm to take part in our community initiatives and encourage you to apply for our upcoming youth events.', 'Sent', '0', NULL, '2026-12-02 18:37:49', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('114', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Attend the Event 2026', 'Greetings! You are invited to attend Attend the Event 2026 hosted by the Milagroso Youth Council. Kindly check the event portal for the full schedule and venue details, and let us know if you have any questions.\r\n\r\nThank you, and we hope to see you at the event!', 'Sent', '0', NULL, '2026-12-02 18:49:11', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('115', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Application Approved: Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Approved by the Milagroso Youth Event Registration Team.\n\nPlease arrive on time at the scheduled venue and keep an eye out for any further announcements from the organizing committee.', 'Sent', '0', NULL, '2026-12-02 18:56:20', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('116', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Upcoming): Youth Volleyball Tournament 2028', 'Hello Mark,\n\nUpdate for \'Youth Volleyball Tournament 2028\': Schedule/Time updated (December 4, 2026, 7:38 AM - 8:39 AM at Barangay Milagroso Covered Court).\n\nEvent Status: Upcoming\nRegistration Status: Open\nDate: December 4, 2026\nTime (PHT): 7:38 AM - 8:39 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', '0', NULL, '2026-12-02 18:56:40', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('117', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Application Update (Declined): Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Declined by the Milagroso Youth Event Registration Team.\n\nWe truly appreciate your enthusiasm to take part in our community initiatives and encourage you to apply for our upcoming youth events.', 'Sent', '0', NULL, '2026-12-02 18:57:37', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('118', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Application Approved: Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Approved by the Milagroso Youth Event Registration Team.\n\nPlease arrive on time at the scheduled venue and keep an eye out for any further announcements from the organizing committee.', 'Sent', '0', NULL, '2026-12-02 18:58:42', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('119', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Application Update (Declined): Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Declined by the Milagroso Youth Event Registration Team.\n\nWe truly appreciate your enthusiasm to take part in our community initiatives and encourage you to apply for our upcoming youth events.', 'Sent', '0', NULL, '2026-12-02 19:02:18', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('120', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Application Approved: Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Approved by the Milagroso Youth Event Registration Team.\n\nPlease arrive on time at the scheduled venue and keep an eye out for any further announcements from the organizing committee.', 'Sent', '0', NULL, '2026-12-02 19:07:33', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('121', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Basketball Tournament 2025', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso Youth Basketball Tournament 2025.\n\nDate: December 17, 2026\nTime: 7:10 AM - 7:16 PM\nVenue: Barangay Milagroso Location will Annouce Later\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 7:38 PM\n\nLog in to your portal to reserve your slot.', 'Sent', '0', NULL, '2026-12-02 19:10:28', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('122', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Youth Volleyball Tournament 2028', 'Hello Mark,\n\nWe are writing to inform you (Approved Participant) that \'Youth Volleyball Tournament 2028\' has been CANCELLED and registration is now Closed.\n\nEvent Status: Cancelled\nRegistration Status: Closed\nDate: December 4, 2026\nTime (PHT): 7:38 AM - 8:39 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', '0', NULL, '2026-12-02 19:14:12', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('123', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Upcoming): Youth Volleyball Tournament 2028', 'Hello Mark,\n\nUpdate for \'Youth Volleyball Tournament 2028\': Event Status changed from Cancelled to Upcoming; Registration Status changed from Closed to Open.\n\nEvent Status: Upcoming\nRegistration Status: Open\nDate: December 4, 2026\nTime (PHT): 7:38 AM - 8:39 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', '0', NULL, '2026-12-02 19:14:53', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('124', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Ongoing): Youth Volleyball Tournament 2028', 'Hello Mark,\n\nUpdate for \'Youth Volleyball Tournament 2028\': Event Status changed from Upcoming to Ongoing; Schedule/Time updated (December 2, 2026, 7:38 AM - 7:17 PM at Barangay Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 7:38 AM - 7:17 PM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', '0', NULL, '2026-12-02 19:16:24', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('125', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Milagroso Youth Event Lineup & Court Perks!', 'Hello Mark,\n\nEvent Spotlight: Youth Volleyball Tournament 2028\nDate: December 2, 2026 (7:38 AM - 7:17 PM)\nVenue: Barangay Milagroso Covered Court\n\nWEjbdvwevwevcvewvcvwevc\n\nSee you there!\nMilagroso Youth Event Registration Team', 'Sent', '0', NULL, '2026-12-02 19:17:18', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('126', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Milagroso Youth Event Lineup & Court Perks!', 'Hello Mark,\n\nEvent Spotlight: Youth Volleyball Tournament 2028\nDate: December 2, 2026 (7:38 AM - 7:17 PM)\nVenue: Barangay Milagroso Covered Court\n\ndhdhfhfhfhfghfgh\n\nSee you there!\nMilagroso Youth Event Registration Team', 'Sent', '0', NULL, '2026-12-02 19:17:46', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('127', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Milagroso Youth Event Lineup & Court Perks!', 'Hello Mark Saludes,\n\nExciting Event Update: Youth Volleyball Tournament 2028\nDate & Time: December 2, 2026 (7:38 AM – 7:17 PM)\nVenue: Barangay Milagroso Covered Court\n\nPlease atte d\n\nWe look forward to seeing you there and making this event memorable!\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', '0', NULL, '2026-12-02 19:22:27', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('128', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Your Official Certificate for Youth Volleyball Tournament 2028 - Milagroso Youth', 'Hello Mark Saludes,\n\nCongratulations! Your official participation certificate for \'Youth Volleyball Tournament 2028\' is now ready and uploaded to your Milagroso Youth Event Registration account.\n\nEvent: Youth Volleyball Tournament 2028\nDate: December 2, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your youth portal and visit the Badges & Certificates section to view and download your PDF certificate.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', '0', NULL, '2026-12-02 19:26:38', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('129', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Milagroso Youth Event Lineup & Court Perks!', 'Hello Mark Saludes,\n\nMilagroso Youth Event Update: Youth Volleyball Tournament 2028\nDate & Time: December 2, 2026 (7:38 AM – 7:17 PM)\nVenue: Barangay Milagroso Covered Court\n\nPleaseeee\n\nThank you for being an active part of our youth community. We look forward to seeing you!\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', '0', NULL, '2026-12-02 19:26:55', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('130', '18', NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Your Official Certificate for Youth Volleyball Tournament 2028 - Milagroso Youth', 'Hello Mark Saludes,\n\nCongratulations! Your official participation certificate for \'Youth Volleyball Tournament 2028\' is now ready and uploaded to your Milagroso Youth Event Registration account.\n\nEvent: Youth Volleyball Tournament 2028\nDate: December 2, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your youth portal and visit the Badges & Certificates section to view and download your PDF certificate.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', '0', NULL, '2026-12-02 19:27:57', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES ('131', '18', NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Basketball Tournament 2025', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso Youth Basketball Tournament 2025.\n\nDate: December 17, 2026\nTime: 7:50 AM - 9:54 AM\nVenue: Barangay Milagroso Location will Annouce Later\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 9:53 PM\n\nLog in to your portal to reserve your slot.', 'Sent', '0', NULL, '2026-12-02 19:50:53', NULL);

-- --------------------------------------------------------
-- Table structure for table `evaluation_questions`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `evaluation_questions`;
CREATE TABLE `evaluation_questions` (
  `question_id` int(11) NOT NULL AUTO_INCREMENT,
  `question_text` text NOT NULL,
  `question_type` enum('star_rating','yes_no','text_comment') NOT NULL DEFAULT 'star_rating',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`question_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `evaluation_questions`

INSERT INTO `evaluation_questions` (`question_id`, `question_text`, `question_type`, `is_active`, `created_at`) VALUES ('1', 'How would you rate the overall organization and execution of this event?', 'star_rating', '1', '2026-09-28 19:51:59');
INSERT INTO `evaluation_questions` (`question_id`, `question_text`, `question_type`, `is_active`, `created_at`) VALUES ('3', 'How would you rate the speakers, facilitators, or presenters?', 'star_rating', '1', '2026-09-28 19:51:59');
INSERT INTO `evaluation_questions` (`question_id`, `question_text`, `question_type`, `is_active`, `created_at`) VALUES ('4', 'Was the venue, audio-visual setup, and logistics comfortable and effective?', 'yes_no', '1', '2026-09-28 19:51:59');
INSERT INTO `evaluation_questions` (`question_id`, `question_text`, `question_type`, `is_active`, `created_at`) VALUES ('5', 'Would you recommend similar community events in the future?', 'yes_no', '1', '2026-09-28 19:51:59');
INSERT INTO `evaluation_questions` (`question_id`, `question_text`, `question_type`, `is_active`, `created_at`) VALUES ('6', 'Please provide your recommendations, suggestions, or topics for future events.', 'text_comment', '1', '2026-09-28 19:51:59');
INSERT INTO `evaluation_questions` (`question_id`, `question_text`, `question_type`, `is_active`, `created_at`) VALUES ('10', 'What was your favorite part during the event?', 'text_comment', '1', '2026-12-02 19:41:36');

-- --------------------------------------------------------
-- Table structure for table `event_applications`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `event_applications`;
CREATE TABLE `event_applications` (
  `application_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `application_status` enum('Pending','Approved','Declined','Cancelled') NOT NULL DEFAULT 'Pending',
  `application_message` text DEFAULT NULL,
  `emergency_contact_name` varchar(150) DEFAULT NULL,
  `emergency_contact_number` varchar(20) DEFAULT NULL,
  `shirt_size` enum('XS','S','M','L','XL','XXL','Not Applicable') DEFAULT NULL,
  `joined_event_before` enum('Yes','No') DEFAULT NULL,
  `reason_for_joining` text DEFAULT NULL,
  `terms_agreed` tinyint(1) NOT NULL DEFAULT 1,
  `decline_reason` text DEFAULT NULL,
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cancelled_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`application_id`),
  UNIQUE KEY `unique_application` (`event_id`,`user_id`),
  KEY `user_id` (`user_id`),
  KEY `reviewed_by` (`reviewed_by`),
  KEY `idx_application_status` (`application_status`),
  KEY `idx_event_application_status` (`event_id`,`application_status`),
  CONSTRAINT `event_applications_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  CONSTRAINT `event_applications_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `event_applications_ibfk_3` FOREIGN KEY (`reviewed_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `event_categories`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `event_categories`;
CREATE TABLE `event_categories` (
  `category_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `category_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `event_categories`

INSERT INTO `event_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('1', 'Sports', 'Sports, tournaments and physical activities', '1', '2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('2', 'Seminar', 'Seminars and workshops', '1', '2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('3', 'Community Service', 'Community and volunteer activities', '1', '2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('4', 'Education', 'Educational programs and activities', '1', '2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('5', 'Leadership', 'Leadership activities and programs', '1', '2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('6', 'Environment', 'Environmental activities', '1', '2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('7', 'Youth Development', 'Youth development programs', '1', '2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES ('8', 'Others', 'Other youth activities', '1', '2026-08-22 16:10:12');

-- --------------------------------------------------------
-- Table structure for table `event_evaluation_answers`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `event_evaluation_answers`;
CREATE TABLE `event_evaluation_answers` (
  `answer_id` int(11) NOT NULL AUTO_INCREMENT,
  `evaluation_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `rating_value` int(11) DEFAULT NULL,
  `yes_no_value` varchar(3) DEFAULT NULL,
  `text_answer` text DEFAULT NULL,
  PRIMARY KEY (`answer_id`),
  KEY `evaluation_id` (`evaluation_id`),
  KEY `question_id` (`question_id`),
  CONSTRAINT `event_evaluation_answers_ibfk_1` FOREIGN KEY (`evaluation_id`) REFERENCES `event_evaluations` (`evaluation_id`) ON DELETE CASCADE,
  CONSTRAINT `event_evaluation_answers_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `evaluation_questions` (`question_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `event_evaluation_answers`

INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('2', '1', '4', NULL, 'Yes', NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('3', '1', '5', NULL, 'Yes', NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('4', '1', '1', '5', NULL, NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('5', '1', '3', '5', NULL, NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('6', '1', '6', NULL, NULL, '');
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('7', '2', '4', NULL, 'No', NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('8', '2', '5', NULL, 'Yes', NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('9', '2', '1', '3', NULL, NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('10', '2', '3', '5', NULL, NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('11', '2', '6', NULL, NULL, 'Add More Games.');
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('13', '3', '4', NULL, 'No', NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('14', '3', '5', NULL, 'Yes', NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('15', '3', '1', '3', NULL, NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('16', '3', '3', '4', NULL, NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('17', '3', '6', NULL, NULL, 'None');
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('19', '4', '4', NULL, 'Yes', NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('20', '4', '5', NULL, 'Yes', NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('21', '4', '1', '5', NULL, NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('22', '4', '3', '4', NULL, NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('23', '4', '6', NULL, NULL, 'Consider hosting a friendly badminton and basketball mini-league, a basic web/digital skills workshop, and more weekend youth activities with clear schedules and enough hydration stations.');
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('25', '5', '4', NULL, 'Yes', NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('26', '5', '5', NULL, 'No', NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('27', '5', '1', '4', NULL, NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('28', '5', '3', '5', NULL, NULL);
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('29', '5', '6', NULL, NULL, 'None');
INSERT INTO `event_evaluation_answers` (`answer_id`, `evaluation_id`, `question_id`, `rating_value`, `yes_no_value`, `text_answer`) VALUES ('30', '5', '10', NULL, NULL, 'Amazing');

-- --------------------------------------------------------
-- Table structure for table `event_evaluations`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `event_evaluations`;
CREATE TABLE `event_evaluations` (
  `evaluation_id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `overall_rating` int(11) DEFAULT 5,
  `recommendations` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`evaluation_id`),
  UNIQUE KEY `unique_user_event_eval` (`event_id`,`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `event_evaluations`

INSERT INTO `event_evaluations` (`evaluation_id`, `event_id`, `user_id`, `overall_rating`, `recommendations`, `submitted_at`) VALUES ('1', '7', '15', '5', '', '2026-09-28 21:01:36');
INSERT INTO `event_evaluations` (`evaluation_id`, `event_id`, `user_id`, `overall_rating`, `recommendations`, `submitted_at`) VALUES ('2', '10', '15', '4', 'Professional Host', '2026-09-28 23:04:10');
INSERT INTO `event_evaluations` (`evaluation_id`, `event_id`, `user_id`, `overall_rating`, `recommendations`, `submitted_at`) VALUES ('3', '13', '18', '4', 'None', '2026-11-28 23:58:35');
INSERT INTO `event_evaluations` (`evaluation_id`, `event_id`, `user_id`, `overall_rating`, `recommendations`, `submitted_at`) VALUES ('4', '14', '18', '5', 'Sharing bracket schedules and event reminders a day ahead, along with keeping check-in lines organized, would make future activities even smoother.', '2026-12-02 13:29:54');
INSERT INTO `event_evaluations` (`evaluation_id`, `event_id`, `user_id`, `overall_rating`, `recommendations`, `submitted_at`) VALUES ('5', '25', '18', '5', 'None', '2026-12-02 19:46:03');

-- --------------------------------------------------------
-- Table structure for table `event_highlights`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `event_highlights`;
CREATE TABLE `event_highlights` (
  `highlight_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `highlight_text` varchar(255) NOT NULL,
  `display_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`highlight_id`),
  KEY `event_id` (`event_id`),
  CONSTRAINT `event_highlights_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `event_reminders`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `event_reminders`;
CREATE TABLE `event_reminders` (
  `reminder_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `reminder_title` varchar(200) DEFAULT NULL,
  `reminder_message` text DEFAULT NULL,
  `remind_before_hours` int(10) unsigned NOT NULL DEFAULT 24,
  `send_notification` tinyint(1) NOT NULL DEFAULT 1,
  `send_email` tinyint(1) NOT NULL DEFAULT 1,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `last_sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`reminder_id`),
  KEY `event_id` (`event_id`),
  CONSTRAINT `event_reminders_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `event_requirements`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `event_requirements`;
CREATE TABLE `event_requirements` (
  `requirement_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `requirement_name` varchar(255) NOT NULL,
  `requirement_description` text DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `display_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`requirement_id`),
  KEY `event_id` (`event_id`),
  CONSTRAINT `event_requirements_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `event_updates`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `event_updates`;
CREATE TABLE `event_updates` (
  `update_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `update_type` enum('Announcement','Schedule Change','Location Change','Registration Change','Cancellation','Other') NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `notify_participants` tinyint(1) NOT NULL DEFAULT 1,
  `send_email` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`update_id`),
  KEY `event_id` (`event_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `event_updates_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  CONSTRAINT `event_updates_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `admins` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `events`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `events`;
CREATE TABLE `events` (
  `event_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned DEFAULT NULL,
  `event_title` varchar(200) NOT NULL,
  `short_description` varchar(255) DEFAULT NULL,
  `event_description` text NOT NULL,
  `event_image` varchar(255) DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `location` varchar(255) NOT NULL,
  `organizer_name` varchar(150) DEFAULT NULL,
  `contact_person` varchar(150) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `minimum_age` int(10) unsigned DEFAULT NULL,
  `maximum_age` int(10) unsigned DEFAULT NULL,
  `dress_code` varchar(255) DEFAULT NULL,
  `what_to_bring` text DEFAULT NULL,
  `additional_information` text DEFAULT NULL,
  `registration_start` datetime NOT NULL,
  `registration_deadline` datetime NOT NULL,
  `maximum_participants` int(10) unsigned NOT NULL,
  `participation_type` varchar(50) NOT NULL DEFAULT 'Individual',
  `registration_method` enum('Requires Approval','Instant Registration') NOT NULL DEFAULT 'Requires Approval',
  `team_creation_method` enum('Not Applicable','Admin Assigns') NOT NULL DEFAULT 'Not Applicable',
  `number_of_teams` int(10) unsigned DEFAULT NULL,
  `minimum_team_members` int(10) unsigned DEFAULT NULL,
  `maximum_team_members` int(10) unsigned DEFAULT NULL,
  `team_leader_required` tinyint(1) NOT NULL DEFAULT 0,
  `registration_status` enum('Not Yet Open','Open','Full','Closed') NOT NULL DEFAULT 'Not Yet Open',
  `event_status` enum('Upcoming','Ongoing','Completed','Cancelled') NOT NULL DEFAULT 'Upcoming',
  `cancellation_reason` text DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `organizer` varchar(255) DEFAULT 'Milagroso Youth Council',
  `age_requirement` varchar(100) DEFAULT '12 – 30 years old',
  `certificate_pdf` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`event_id`),
  KEY `category_id` (`category_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_event_date` (`event_date`),
  KEY `idx_event_status` (`event_status`,`registration_status`),
  CONSTRAINT `events_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `event_categories` (`category_id`) ON DELETE SET NULL,
  CONSTRAINT `events_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `admins` (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `events`

INSERT INTO `events` (`event_id`, `category_id`, `event_title`, `short_description`, `event_description`, `event_image`, `event_date`, `start_time`, `end_time`, `location`, `organizer_name`, `contact_person`, `contact_number`, `minimum_age`, `maximum_age`, `dress_code`, `what_to_bring`, `additional_information`, `registration_start`, `registration_deadline`, `maximum_participants`, `participation_type`, `registration_method`, `team_creation_method`, `number_of_teams`, `minimum_team_members`, `maximum_team_members`, `team_leader_required`, `registration_status`, `event_status`, `cancellation_reason`, `is_published`, `published_at`, `created_by`, `created_at`, `updated_at`, `organizer`, `age_requirement`, `certificate_pdf`) VALUES ('7', '1', 'Youth Basketball Cup 2026', 'An inter-barangay team basketball tournament for local youth development.', 'Join us for the annual Youth Basketball Cup! Gather your teammates, showcase your sportsmanship, and compete for the championship trophy. Team rosters must be fully organized before the event kickoff.', 'uploads/events/1788145568_OIP.jfif', '2026-09-27', '08:03:00', '21:50:00', 'Milagroso Covered Court', 'Milagroso Youth Council', 'SK Chairperson 0934345454', NULL, '12', '25', 'Casual / Comfortable', 'Valid ID, Water Bottle', NULL, '2026-09-27 11:04:00', '2026-09-30 23:04:00', '20', 'Team-Based', 'Requires Approval', 'Not Applicable', NULL, NULL, NULL, '0', 'Closed', 'Completed', NULL, '1', '2026-08-31 11:06:08', '1', '2026-08-31 11:06:08', '2026-12-02 13:03:17', 'Milagroso Youth Council', '12 – 30 years old', NULL);

-- --------------------------------------------------------
-- Table structure for table `generated_reports`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `generated_reports`;
CREATE TABLE `generated_reports` (
  `report_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `report_type` enum('Participant List','Attendance Sheet','Attendance Report','Event Report','Application Report','Youth Report','Team Report') NOT NULL,
  `event_id` int(10) unsigned DEFAULT NULL,
  `generated_by` int(10) unsigned NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`report_id`),
  KEY `event_id` (`event_id`),
  KEY `generated_by` (`generated_by`),
  CONSTRAINT `generated_reports_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE SET NULL,
  CONSTRAINT `generated_reports_ibfk_2` FOREIGN KEY (`generated_by`) REFERENCES `admins` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `notification_recipients`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `notification_recipients`;
CREATE TABLE `notification_recipients` (
  `recipient_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `notification_id` bigint(20) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `delivery_status` enum('Pending','Delivered') NOT NULL DEFAULT 'Pending',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `delivered_at` datetime DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`recipient_id`),
  UNIQUE KEY `unique_notification_recipient` (`notification_id`,`user_id`),
  KEY `idx_user_notifications` (`user_id`,`is_read`),
  CONSTRAINT `notification_recipients_ibfk_1` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`notification_id`) ON DELETE CASCADE,
  CONSTRAINT `notification_recipients_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `notification_recipients`

INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('15', '15', '18', 'Delivered', '1', NULL, '2026-11-28 23:30:14', '2026-11-28 21:45:36');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('16', '16', '18', 'Delivered', '1', NULL, '2026-12-02 13:59:09', '2026-12-02 13:19:03');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('17', '17', '18', 'Pending', '1', NULL, '2026-12-02 13:59:09', '2026-12-02 13:52:56');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('18', '18', '18', 'Delivered', '1', NULL, '2026-12-02 15:32:55', '2026-12-02 14:45:50');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('19', '19', '18', 'Pending', '1', NULL, '2026-12-02 15:32:55', '2026-12-02 14:46:52');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('20', '21', '18', 'Pending', '1', NULL, '2026-12-02 15:32:55', '2026-12-02 15:12:44');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('21', '22', '18', 'Pending', '1', NULL, '2026-12-02 15:32:55', '2026-12-02 15:14:02');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('22', '23', '18', 'Pending', '1', NULL, '2026-12-02 15:32:55', '2026-12-02 15:15:16');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('23', '24', '18', 'Pending', '1', NULL, '2026-12-02 15:32:55', '2026-12-02 15:15:47');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('24', '25', '18', 'Pending', '1', NULL, '2026-12-02 15:32:55', '2026-12-02 15:16:57');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('25', '26', '18', 'Pending', '1', NULL, '2026-12-02 15:32:55', '2026-12-02 15:17:58');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('26', '27', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:10:15');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('27', '28', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:18:38');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('28', '29', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:21:50');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('29', '30', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:26:27');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('30', '31', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:27:58');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('31', '32', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:31:49');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('32', '33', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:34:59');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('33', '34', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:35:23');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('34', '35', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:40:26');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('35', '36', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:40:47');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('36', '37', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:41:02');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('37', '38', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:47:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('38', '39', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:50:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('39', '40', '18', 'Delivered', '1', NULL, '2026-12-02 16:58:47', '2026-12-02 16:54:48');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('40', '41', '18', 'Delivered', '1', NULL, '2026-12-02 17:37:06', '2026-12-02 17:00:26');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('41', '42', '18', 'Delivered', '1', NULL, '2026-12-02 17:47:54', '2026-12-02 17:01:04');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('42', '43', '18', 'Delivered', '1', NULL, '2026-12-02 17:37:06', '2026-12-02 17:02:48');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('43', '44', '18', 'Delivered', '1', NULL, '2026-12-02 17:37:06', '2026-12-02 17:05:12');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('44', '45', '18', 'Delivered', '1', NULL, '2026-12-02 17:37:06', '2026-12-02 17:07:34');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('45', '46', '18', 'Delivered', '1', NULL, '2026-12-02 17:37:06', '2026-12-02 17:08:08');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('46', '47', '18', 'Delivered', '1', NULL, '2026-12-02 17:37:06', '2026-12-02 17:10:02');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('47', '48', '18', 'Delivered', '1', NULL, '2026-12-02 17:37:06', '2026-12-02 17:12:45');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('48', '49', '18', 'Delivered', '1', NULL, '2026-12-02 17:37:06', '2026-12-02 17:15:08');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('49', '50', '18', 'Delivered', '1', NULL, '2026-12-02 17:40:34', '2026-12-02 17:30:08');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('50', '51', '18', 'Pending', '1', NULL, '2026-12-02 17:57:06', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('51', '52', '18', 'Pending', '1', NULL, '2026-12-02 17:48:25', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('52', '53', '18', 'Pending', '1', NULL, '2026-12-02 17:44:09', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('53', '54', '18', 'Pending', '1', NULL, '2026-12-02 17:44:09', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('54', '55', '18', 'Pending', '1', NULL, '2026-12-02 17:47:48', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('55', '56', '18', 'Pending', '1', NULL, '2026-12-02 17:44:09', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('56', '57', '18', 'Pending', '1', NULL, '2026-12-02 17:47:25', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('57', '58', '18', 'Pending', '1', NULL, '2026-12-02 17:44:09', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('58', '59', '18', 'Pending', '1', NULL, '2026-12-02 17:44:09', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('59', '60', '18', 'Pending', '1', NULL, '2026-12-02 17:44:09', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('60', '61', '18', 'Pending', '1', NULL, '2026-12-02 17:47:34', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('61', '62', '18', 'Pending', '1', NULL, '2026-12-02 17:44:09', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('62', '63', '18', 'Pending', '1', NULL, '2026-12-02 17:44:09', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('63', '64', '18', 'Pending', '1', NULL, '2026-12-02 17:48:01', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('64', '65', '18', 'Pending', '1', NULL, '2026-12-02 17:44:09', '2026-12-02 17:40:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('65', '66', '18', 'Pending', '1', NULL, '2026-12-02 17:50:59', '2026-12-02 17:46:59');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('66', '67', '18', 'Pending', '1', NULL, '2026-12-02 17:50:59', '2026-12-02 17:46:59');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('67', '68', '18', 'Pending', '1', NULL, '2026-12-02 17:49:27', '2026-12-02 17:46:59');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('68', '69', '18', 'Pending', '1', NULL, '2026-12-02 17:50:59', '2026-12-02 17:46:59');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('69', '70', '18', 'Delivered', '1', NULL, '2026-12-02 17:54:19', '2026-12-02 17:51:36');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('70', '71', '18', 'Pending', '1', NULL, '2026-12-02 17:54:19', '2026-12-02 17:52:33');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('71', '72', '18', 'Pending', '1', NULL, '2026-12-02 17:52:48', '2026-12-02 17:52:33');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('72', '73', '18', 'Pending', '1', NULL, '2026-12-02 18:07:30', '2026-12-02 18:07:22');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('73', '74', '18', 'Delivered', '1', NULL, '2026-12-02 18:14:35', '2026-12-02 18:10:36');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('74', '75', '18', 'Pending', '1', NULL, '2026-12-02 18:14:35', '2026-12-02 18:10:47');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('75', '76', '18', 'Pending', '1', NULL, '2026-12-02 18:14:35', '2026-12-02 18:10:47');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('76', '77', '18', 'Pending', '1', NULL, '2026-12-02 18:14:35', '2026-12-02 18:10:47');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('77', '78', '18', 'Pending', '1', NULL, '2026-12-02 18:22:23', '2026-12-02 18:19:53');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('78', '79', '18', 'Pending', '1', NULL, '2026-12-02 18:31:16', '2026-12-02 18:31:01');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('79', '80', '18', 'Delivered', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 18:31:46');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('80', '81', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 18:31:55');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('81', '82', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 18:31:55');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('82', '83', '18', 'Delivered', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 18:37:34');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('83', '84', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 18:42:30');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('84', '85', '18', 'Pending', '1', NULL, '2026-12-02 18:42:33', '2026-12-02 18:42:30');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('85', '86', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 18:42:30');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('86', '87', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 18:55:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('87', '88', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 18:56:36');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('88', '89', '18', 'Delivered', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:11:43');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('89', '90', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:13:04');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('90', '91', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:13:04');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('91', '92', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:13:04');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('92', '93', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:14:07');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('93', '94', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:14:48');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('94', '95', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:14:48');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('95', '96', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:16:20');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('96', '97', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:22:56');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('97', '98', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:26:33');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('98', '99', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:27:53');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('99', '100', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:46:17');
INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES ('100', '101', '18', 'Pending', '1', NULL, '2026-12-02 19:46:26', '2026-12-02 19:46:17');

-- --------------------------------------------------------
-- Table structure for table `notifications`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `notification_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `notification_type` enum('New Event','Application Submitted','Application Approved','Application Declined','Application Cancelled','Event Updated','Event Cancelled','Event Reminder','Team Assignment','Team Updated','Announcement','General') NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `event_id` int(10) unsigned DEFAULT NULL,
  `application_id` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `event_id` (`event_id`),
  KEY `application_id` (`application_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE SET NULL,
  CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`application_id`) REFERENCES `event_applications` (`application_id`) ON DELETE SET NULL,
  CONSTRAINT `notifications_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=102 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `notifications`

INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('1', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Basketball Tournament 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-08-24 16:35:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('2', 'Application Submitted', 'Application Submitted', 'Your application for \"Fun Run 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-08-24 22:18:26');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('3', 'Application Submitted', 'Application Submitted', 'Your application for \"Youth VolleyballTournament 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-08-24 22:47:21');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('4', 'Announcement', '🏅 New Badge Earned!', 'You earned the First Step badge for your active community participation!', NULL, NULL, '1', '2026-08-28 20:33:31');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('5', 'Announcement', '🏅 New Badge Earned!', 'You earned the Sports Participant badge for your active community participation!', NULL, NULL, '1', '2026-08-28 20:33:31');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('6', '', 'Certificate Available!', 'Your official participation certificate for Youth Volleyball Tournament 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-08-28 22:24:48');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('7', 'Application Submitted', 'Application Submitted', 'Your application for \"Youth VolleyballTournament 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-08-29 00:10:38');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('8', 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Basketball Cup 2026\" has been submitted and is pending review.', '7', NULL, '1', '2026-08-31 12:14:33');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('9', '', 'Certificate Available!', 'Your official participation certificate for Youth Basketball Cup 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-08-31 12:54:45');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('10', 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Basketball Cup 2026\" has been submitted and is pending review.', '7', NULL, '1', '2026-09-28 20:40:38');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('11', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Table Tennis 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-09-28 22:53:57');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('12', '', 'Certificate Available!', 'Your official participation certificate for Milagroso Table Tennis 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-09-28 23:07:48');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('13', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Table Tennis 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-09-29 10:36:27');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('14', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Table Tennis 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-09-29 10:42:25');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('15', 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Volleyball Tournament 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-11-28 21:45:36');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('16', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Badminton Open 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-12-02 13:19:03');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('17', '', 'Certificate Available!', 'Your official participation certificate for Milagroso Youth Badminton Open 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 13:52:56');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('18', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-12-02 14:45:50');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('19', '', 'Certificate Available!', 'Your official participation certificate for Milagroso Youth Badminton Open 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 14:46:52');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('21', '', 'Registration Open: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Registration for \"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\" is now Open (Event Status: Upcoming, Date: December 3, 2026).', NULL, NULL, '1', '2026-12-02 15:12:44');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('22', '', 'Event Update: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', '\"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\" is now Ongoing (Registration: Closed) on December 2, 2026 (8:30 AM - 3:14 PM) at Barangay Milagroso Covered Court.', NULL, NULL, '1', '2026-12-02 15:14:02');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('23', '', 'Event Update: Milagroso Youth Badminton Open 2026', '\"Milagroso Youth Badminton Open 2026\" is now Upcoming (Registration: Closed) on December 3, 2026 (8:30 AM - 10:59 AM) at Barangay Milagroso Covered Court.', NULL, NULL, '1', '2026-12-02 15:15:16');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('24', '', 'Event Cancelled: Milagroso Youth Badminton Open 2026', 'Notice: The event \"Milagroso Youth Badminton Open 2026\" (December 3, 2026 at Barangay Milagroso Covered Court) has been CANCELLED due to an urgent/emergency update. Registration is now Closed.', NULL, NULL, '1', '2026-12-02 15:15:47');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('25', '', 'Event Update: Milagroso Youth Badminton Open 2026', '\"Milagroso Youth Badminton Open 2026\" is now Upcoming (Registration: Closed) on December 3, 2026 (8:30 AM - 10:59 AM) at Barangay Milagroso Covered Court.', NULL, NULL, '1', '2026-12-02 15:16:57');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('26', '', 'Registration Open: Milagroso Youth Badminton Open 2026', 'Registration for \"Milagroso Youth Badminton Open 2026\" is now Open (Event Status: Upcoming, Date: December 3, 2026).', NULL, NULL, '1', '2026-12-02 15:17:58');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('27', 'Application Approved', 'Registration Successful', 'Your registration for \"Milagroso  Relay 2026\" has been approved instantly.', NULL, NULL, '1', '2026-12-02 16:10:15');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('28', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-12-02 16:18:38');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('29', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is pending review.', NULL, NULL, '1', '2026-12-02 16:21:50');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('30', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 16:26:27');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('31', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 16:27:58');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('32', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 16:31:48');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('33', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 16:34:59');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('34', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 16:35:23');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('35', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 16:40:26');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('36', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 16:40:47');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('37', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 16:41:02');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('38', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 16:47:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('39', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 16:50:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('40', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 16:54:48');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('41', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 17:00:26');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('42', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 17:01:04');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('43', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 17:02:48');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('44', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 17:05:12');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('45', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 17:07:34');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('46', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 17:08:08');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('47', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 17:10:02');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('48', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 17:12:45');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('49', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 17:15:08');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('50', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 17:30:08');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('51', 'Application Submitted', 'Application Submitted: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'You submitted an application for \"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\". Current status: Approved.', NULL, NULL, NULL, '2026-12-02 14:45:50');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('52', 'Application Approved', 'Approved: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Your application for \"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\" was APPROVED by the admin/organization.', NULL, NULL, NULL, '2026-12-02 14:52:58');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('53', 'Event Updated', 'Event Updated: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Information for \"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\" was updated. Date: Dec 2, 2026 • Time: 8:30 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 15:15:16');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('54', '', 'Email Sent: New Event Posted: Milagroso Youth Basketball Tournament 2026', '[New Event] Hello Mark,\n\nA new community event has been posted: Milagroso Youth Basketball Tournament 2026.\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your account to apply!', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('55', '', 'Email Sent: Event Application Update: Milagroso Youth Basketball Tournament 2026', '[Application Approved] Hello Mark, your application status for \'Milagroso Youth Basketball Tournament 2026\' is now Approved.', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('56', '', 'Email Sent: Event Update: Milagroso Youth Basketball Tournament 2027', '[Event Updated] Hello Mark,\n\nThe event \'Milagroso Youth Basketball Tournament 2027\' has been updated.', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('57', '', 'Email Sent: Official Update Notice: Milagroso Youth Basketball Tournament 2026', '[Event Updated] Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagr...', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('58', '', 'Email Sent: Official Update Notice: Milagroso Youth Basketball Tournament 2028', '[Event Updated] Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagr...', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('59', '', 'Email Sent: Important Youth Member Information Update', '[] Good day!\r\n\r\nWe would like to remind all selected youth members to review and keep their personal information updated in the Milagroso Youth Event Registration System.\r\n\r\nPlease make sure that your address, Purok, con...', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('60', '', 'Email Sent: Official Update Notice: Youth Basketball Tournament 2026', '[Event Updated] Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covere...', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('61', '', 'Email Sent: Event Application Update: Youth Basketball Tournament 2026', '[Application Declined] Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('62', '', 'Email Sent: Event Application Update: Youth Basketball Tournament 2026', '[Application Approved] Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('63', '', 'Email Sent: Bayost', '[] Wee Bayot', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('64', '', 'Email Sent: Official Notice: Cancellation of Youth Basketball Tournament 2026', '[Event Cancelled] Dear Mark Matiro,\n\nWe regret to inform you that the community event \'Youth Basketball Tournament 2026\' scheduled for September 20, 2026 has been officially cancelled. We apologize for any inconvenience caused.\n\nSincer...', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('65', '', 'Email Sent: Official Invitation: New Community Event - Fun Run 2026', '[New Event] Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Fun Run 2026\'.\n\nDate: August 28, 2026\nVenue: Barangay Milagroso Location will Annouce Later\n\nLog in to your member po...', NULL, NULL, NULL, '2026-12-02 17:40:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('66', 'New Event', 'Published Event: Youth Volleyball Tournament 2026', 'Published event on Dec 10, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 17:46:59');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('67', 'New Event', 'Published Event: Milagroso Youth Inter-Purok Quiz Bee 2026', 'Published event on Dec 3, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 17:46:59');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('68', 'New Event', 'Published Event: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Published event on Dec 2, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 17:46:59');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('69', 'New Event', 'Published Event: Youth Basketball Cup 2026', 'Published event on Sep 27, 2026 at Milagroso Covered Court. Open Event Details to check slots.', '7', NULL, NULL, '2026-12-02 17:46:59');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('70', 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Volleyball Tournament 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 17:51:36');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('71', 'Application Submitted', 'Application Submitted: Youth Volleyball Tournament 2026', 'You submitted an application for \"Youth Volleyball Tournament 2026\". Current status: Pending.', NULL, NULL, NULL, '2026-12-02 17:51:36');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('72', 'Event Updated', 'Event Updated: Youth Volleyball Tournament 2026', 'Information for \"Youth Volleyball Tournament 2026\" was updated. Date: Dec 10, 2026 • Time: 5:24 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 17:51:09');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('73', 'New Event', 'Published Event: Youth Volleyball Tournament 2027', 'Published event on Dec 4, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 18:07:22');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('74', 'Application Approved', 'Registration Successful', 'Your registration for \"Youth Volleyball Tournament 2027\" has been approved instantly.', NULL, NULL, '1', '2026-12-02 18:10:36');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('75', 'Application Submitted', 'Application Submitted: Youth Volleyball Tournament 2027', 'You submitted an application for \"Youth Volleyball Tournament 2027\". Current status: Approved.', NULL, NULL, NULL, '2026-12-02 18:10:36');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('76', 'Application Approved', 'Approved: Youth Volleyball Tournament 2027', 'Your application for \"Youth Volleyball Tournament 2027\" was APPROVED by the admin/organization.', NULL, NULL, NULL, '2026-12-02 18:10:36');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('77', 'Event Updated', 'Event Updated: Youth Volleyball Tournament 2027', 'Information for \"Youth Volleyball Tournament 2027\" was updated. Date: Dec 4, 2026 • Time: 6:08 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 18:10:17');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('78', 'New Event', 'Published Event: Youth Volleyball Tournament 2028', 'Published event on Dec 4, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 18:19:53');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('79', '', 'Registration Open: Youth Volleyball Tournament 2028', 'Registration for \"Youth Volleyball Tournament 2028\" is now Open (Event Status: Upcoming, Date: December 4, 2026).', NULL, NULL, '1', '2026-12-02 18:31:01');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('80', 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Volleyball Tournament 2028\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 18:31:46');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('81', 'Application Submitted', 'Application Submitted: Youth Volleyball Tournament 2028', 'You submitted an application for \"Youth Volleyball Tournament 2028\". Current status: Pending.', NULL, NULL, NULL, '2026-12-02 18:31:46');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('82', 'Event Updated', 'Event Updated: Youth Volleyball Tournament 2028', 'Information for \"Youth Volleyball Tournament 2028\" was updated. Date: Dec 4, 2026 • Time: 7:31 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 18:31:01');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('83', 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Volleyball Tournament 2028\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 18:37:34');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('84', 'Application Submitted', 'Application Submitted: Youth Volleyball Tournament 2028', 'You submitted an application for \"Youth Volleyball Tournament 2028\". Current status: Declined.', NULL, NULL, NULL, '2026-12-02 18:37:34');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('85', 'Application Declined', 'Declined: Youth Volleyball Tournament 2028', 'Your application for \"Youth Volleyball Tournament 2028\" was Declined by the admin/organization.', NULL, NULL, NULL, '2026-12-02 18:37:45');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('86', 'Event Updated', 'Event Updated: Youth Volleyball Tournament 2028', 'Information for \"Youth Volleyball Tournament 2028\" was updated. Date: Dec 4, 2026 • Time: 7:38 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 18:37:14');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('87', '', 'Event Update: Youth Volleyball Tournament 2028', '\"Youth Volleyball Tournament 2028\" is now Upcoming (Registration: Open) on December 5, 2026 (7:38 AM - 8:39 AM) at Barangay Milagroso Covered Court.', NULL, NULL, '1', '2026-12-02 18:55:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('88', '', 'Event Update: Youth Volleyball Tournament 2028', '\"Youth Volleyball Tournament 2028\" is now Upcoming (Registration: Open) on December 4, 2026 (7:38 AM - 8:39 AM) at Barangay Milagroso Covered Court.', NULL, NULL, '1', '2026-12-02 18:56:36');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('89', 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Basketball Tournament 2025\" has been submitted and is waiting for review from the organizer.', NULL, NULL, '1', '2026-12-02 19:11:43');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('90', 'Application Submitted', 'Application Submitted: Youth Volleyball Tournament 2028', 'You submitted an application for \"Youth Volleyball Tournament 2028\". Current status: Approved.', NULL, NULL, NULL, '2026-12-02 18:37:34');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('91', 'Application Approved', 'Approved: Youth Volleyball Tournament 2028', 'Your application for \"Youth Volleyball Tournament 2028\" was APPROVED by the admin/organization.', NULL, NULL, NULL, '2026-12-02 19:07:29');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('92', 'New Event', 'Published Event: Milagroso Youth Basketball Tournament 2025', 'Published event on Dec 17, 2026 at Barangay Milagroso Location will Annouce Later. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 19:13:04');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('93', '', 'Event Cancelled: Youth Volleyball Tournament 2028', 'Notice: The event \"Youth Volleyball Tournament 2028\" (December 4, 2026 at Barangay Milagroso Covered Court) has been CANCELLED due to an urgent/emergency update. Registration is now Closed.', NULL, NULL, '1', '2026-12-02 19:14:07');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('94', '', 'Event Update: Youth Volleyball Tournament 2028', '\"Youth Volleyball Tournament 2028\" is now Upcoming (Registration: Open) on December 4, 2026 (7:38 AM - 8:39 AM) at Barangay Milagroso Covered Court.', NULL, NULL, '1', '2026-12-02 19:14:48');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('95', '', 'Registration Open: Youth Volleyball Tournament 2028', 'Registration for \"Youth Volleyball Tournament 2028\" is now Open (Event Status: Upcoming, Date: December 4, 2026).', NULL, NULL, '1', '2026-12-02 19:14:48');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('96', '', 'Event Update: Youth Volleyball Tournament 2028', '\"Youth Volleyball Tournament 2028\" is now Ongoing (Registration: Open) on December 2, 2026 (7:38 AM - 7:17 PM) at Barangay Milagroso Covered Court.', NULL, NULL, '1', '2026-12-02 19:16:20');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('97', '', 'Certificate Available!', 'Your official participation certificate for Youth Volleyball Tournament 2028 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 19:22:56');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('98', '', 'Certificate Available!', 'Your official participation certificate for Youth Volleyball Tournament 2028 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 19:26:33');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('99', '', 'Certificate Available!', 'Your official participation certificate for Youth Volleyball Tournament 2028 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 19:27:53');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('100', 'Event Updated', 'Event Updated: Youth Volleyball Tournament 2028', 'Information for \"Youth Volleyball Tournament 2028\" was updated. Date: Dec 2, 2026 • Time: 7:38 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 19:21:28');
INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES ('101', 'New Event', 'Published Event: Youth Volleyball Tournament 2028', 'Published event on Dec 2, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 19:46:17');

-- --------------------------------------------------------
-- Table structure for table `participant_certificates`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `participant_certificates`;
CREATE TABLE `participant_certificates` (
  `cert_id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `certificate_pdf` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`cert_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `participant_certificates`

INSERT INTO `participant_certificates` (`cert_id`, `event_id`, `user_id`, `certificate_pdf`, `uploaded_at`) VALUES ('3', '7', '1', 'uploads/certificates/cert_user_1_event_7_1788152085.pdf', '2026-08-31 12:54:45');
INSERT INTO `participant_certificates` (`cert_id`, `event_id`, `user_id`, `certificate_pdf`, `uploaded_at`) VALUES ('4', '10', '15', 'uploads/certificates/cert_user_15_event_10_1790608068.pdf', '2026-09-28 23:07:48');
INSERT INTO `participant_certificates` (`cert_id`, `event_id`, `user_id`, `certificate_pdf`, `uploaded_at`) VALUES ('8', '25', '18', 'uploads/certificates/cert_user_18_event_25_1796210873.pdf', '2026-12-02 19:27:53');

-- --------------------------------------------------------
-- Table structure for table `system_settings`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `setting_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `system_name` varchar(200) NOT NULL,
  `system_short_name` varchar(100) NOT NULL,
  `system_description` text DEFAULT NULL,
  `system_logo` varchar(255) DEFAULT NULL,
  `favicon` varchar(255) DEFAULT NULL,
  `barangay_name` varchar(150) NOT NULL,
  `barangay_address` varchar(255) DEFAULT NULL,
  `municipality` varchar(150) DEFAULT NULL,
  `province` varchar(150) DEFAULT NULL,
  `official_name` varchar(150) DEFAULT NULL,
  `official_position` varchar(150) DEFAULT NULL,
  `official_email` varchar(150) DEFAULT NULL,
  `official_contact_number` varchar(20) DEFAULT NULL,
  `facebook_page_name` varchar(150) DEFAULT NULL,
  `facebook_page_url` varchar(500) DEFAULT NULL,
  `instagram_url` varchar(500) DEFAULT NULL,
  `twitter_url` varchar(500) DEFAULT NULL,
  `website_url` varchar(500) DEFAULT NULL,
  `hero_title` varchar(255) DEFAULT NULL,
  `hero_subtitle` text DEFAULT NULL,
  `about_title` varchar(255) DEFAULT NULL,
  `about_description` text DEFAULT NULL,
  `footer_description` text DEFAULT NULL,
  `footer_address` varchar(255) DEFAULT NULL,
  `footer_email` varchar(150) DEFAULT NULL,
  `footer_contact` varchar(20) DEFAULT NULL,
  `footer_copyright` varchar(255) DEFAULT NULL,
  `allow_user_registration` tinyint(1) NOT NULL DEFAULT 1,
  `require_terms_agreement` tinyint(1) NOT NULL DEFAULT 1,
  `notify_new_event` tinyint(1) NOT NULL DEFAULT 1,
  `notify_application_approved` tinyint(1) NOT NULL DEFAULT 1,
  `notify_application_declined` tinyint(1) NOT NULL DEFAULT 1,
  `notify_event_updated` tinyint(1) NOT NULL DEFAULT 1,
  `notify_event_cancelled` tinyint(1) NOT NULL DEFAULT 1,
  `notify_team_assignment` tinyint(1) NOT NULL DEFAULT 1,
  `notify_event_reminder` tinyint(1) NOT NULL DEFAULT 1,
  `email_notifications_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `sender_name` varchar(150) DEFAULT NULL,
  `sender_email` varchar(150) DEFAULT NULL,
  `maintenance_mode` tinyint(1) NOT NULL DEFAULT 0,
  `maintenance_message` text DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_id`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `system_settings_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `system_settings`

INSERT INTO `system_settings` (`setting_id`, `system_name`, `system_short_name`, `system_description`, `system_logo`, `favicon`, `barangay_name`, `barangay_address`, `municipality`, `province`, `official_name`, `official_position`, `official_email`, `official_contact_number`, `facebook_page_name`, `facebook_page_url`, `instagram_url`, `twitter_url`, `website_url`, `hero_title`, `hero_subtitle`, `about_title`, `about_description`, `footer_description`, `footer_address`, `footer_email`, `footer_contact`, `footer_copyright`, `allow_user_registration`, `require_terms_agreement`, `notify_new_event`, `notify_application_approved`, `notify_application_declined`, `notify_event_updated`, `notify_event_cancelled`, `notify_team_assignment`, `notify_event_reminder`, `email_notifications_enabled`, `sender_name`, `sender_email`, `maintenance_mode`, `maintenance_message`, `updated_by`, `created_at`, `updated_at`) VALUES ('1', 'Milagroso Youth Event Registration System', 'Milagroso Youth', 'A centralized system for youth event registration and management.', 'public/logo_1787570062.png', 'public/MYER_Logo.png', 'Barangay Milagroso', 'Barangay Milagroso', 'Sogod', 'Southern Leyte', 'Barangay Official', 'SK Chairperson', 'contact@milagrosoyouth.ph', '09660210804', 'Milagroso Youth', 'https://www.facebook.com/profile.php?id=61554576793516', NULL, NULL, NULL, 'Empowering Milagroso Youth through Community Events', 'Discover and register for youth activities, sports, seminars and community events.', 'Building a Brighter Future for Barangay Milagroso', 'The Milagroso Youth Event Registration System connects young people with community activities and opportunities.', 'Empowering the youth of Barangay Milagroso through community events and active participation.', 'Barangay Milagroso, PH', 'contact@milagrosoyouth.ph', '09660210804', '© 2026 Milagroso Youth. All rights reserved.', '1', '1', '1', '1', '1', '1', '1', '1', '1', '1', 'Milagroso Youth', 'contact@milagrosoyouth.ph', '0', NULL, NULL, '2026-08-22 16:10:12', '2026-08-24 19:14:22');

-- --------------------------------------------------------
-- Table structure for table `team_assignment_history`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `team_assignment_history`;
CREATE TABLE `team_assignment_history` (
  `history_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `old_team_id` int(10) unsigned DEFAULT NULL,
  `new_team_id` int(10) unsigned DEFAULT NULL,
  `action_type` enum('Assigned','Moved','Removed','Leader Assigned','Leader Removed') NOT NULL,
  `changed_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`history_id`),
  KEY `event_id` (`event_id`),
  KEY `user_id` (`user_id`),
  KEY `old_team_id` (`old_team_id`),
  KEY `new_team_id` (`new_team_id`),
  KEY `changed_by` (`changed_by`),
  CONSTRAINT `team_assignment_history_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  CONSTRAINT `team_assignment_history_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `team_assignment_history_ibfk_3` FOREIGN KEY (`old_team_id`) REFERENCES `teams` (`team_id`) ON DELETE SET NULL,
  CONSTRAINT `team_assignment_history_ibfk_4` FOREIGN KEY (`new_team_id`) REFERENCES `teams` (`team_id`) ON DELETE SET NULL,
  CONSTRAINT `team_assignment_history_ibfk_5` FOREIGN KEY (`changed_by`) REFERENCES `admins` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `team_members`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `team_members`;
CREATE TABLE `team_members` (
  `team_member_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `team_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `member_role` enum('Leader','Member') NOT NULL DEFAULT 'Member',
  `assigned_by` int(10) unsigned NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`team_member_id`),
  UNIQUE KEY `unique_user_event_team` (`event_id`,`user_id`),
  KEY `team_id` (`team_id`),
  KEY `user_id` (`user_id`),
  KEY `assigned_by` (`assigned_by`),
  CONSTRAINT `team_members_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  CONSTRAINT `team_members_ibfk_2` FOREIGN KEY (`team_id`) REFERENCES `teams` (`team_id`) ON DELETE CASCADE,
  CONSTRAINT `team_members_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `team_members_ibfk_4` FOREIGN KEY (`assigned_by`) REFERENCES `admins` (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `teams`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `teams`;
CREATE TABLE `teams` (
  `team_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `team_number` int(10) unsigned DEFAULT NULL,
  `team_name` varchar(100) NOT NULL,
  `leader_user_id` int(10) unsigned DEFAULT NULL,
  `maximum_members` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`team_id`),
  UNIQUE KEY `unique_team_name` (`event_id`,`team_name`),
  KEY `leader_user_id` (`leader_user_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `teams_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  CONSTRAINT `teams_ibfk_2` FOREIGN KEY (`leader_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `teams_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `admins` (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `teams`

INSERT INTO `teams` (`team_id`, `event_id`, `team_number`, `team_name`, `leader_user_id`, `maximum_members`, `created_by`, `created_at`, `updated_at`) VALUES ('5', '7', NULL, 'Team 1', NULL, NULL, '1', '2026-08-31 12:18:33', '2026-08-31 12:18:33');

-- --------------------------------------------------------
-- Table structure for table `user_activity_logs`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `user_activity_logs`;
CREATE TABLE `user_activity_logs` (
  `log_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `action_type` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `related_table` varchar(100) DEFAULT NULL,
  `related_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `user_activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `user_badges`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `user_badges`;
CREATE TABLE `user_badges` (
  `user_badge_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `badge_id` int(10) unsigned NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_badge_id`),
  UNIQUE KEY `unique_user_badge` (`user_id`,`badge_id`),
  KEY `badge_id` (`badge_id`),
  CONSTRAINT `user_badges_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `user_badges_ibfk_2` FOREIGN KEY (`badge_id`) REFERENCES `badges` (`badge_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `birthday` date NOT NULL,
  `barangay_address` varchar(255) NOT NULL,
  `purok` enum('Purok 1','Purok 2','Purok 3','Purok 4','Purok 5') NOT NULL,
  `civil_status` enum('Single','Married','Widowed','Separated') NOT NULL,
  `youth_classification` enum('In-School Youth','Out-of-School Youth','Working Student','Employed Youth') NOT NULL,
  `sk_voter` enum('Yes','No') NOT NULL,
  `contact_number` varchar(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `terms_agreed` tinyint(1) NOT NULL DEFAULT 0,
  `terms_agreed_at` datetime DEFAULT NULL,
  `account_status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_user_name` (`last_name`,`first_name`),
  KEY `idx_user_purok` (`purok`),
  KEY `idx_user_classification` (`youth_classification`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `users`

INSERT INTO `users` (`user_id`, `first_name`, `last_name`, `gender`, `birthday`, `barangay_address`, `purok`, `civil_status`, `youth_classification`, `sk_voter`, `contact_number`, `email`, `password`, `profile_picture`, `terms_agreed`, `terms_agreed_at`, `account_status`, `email_verified`, `last_login_at`, `created_at`, `updated_at`) VALUES ('18', 'Mark', 'Saludes', 'Male', '2006-07-18', 'Milagroso', 'Purok 1', 'Single', 'In-School Youth', 'Yes', '09546464564', 'matiromark@gmail.com', '$2y$10$BRi3ru3tX0azqHriV4DBYeEnSFzkQUo1VIyglzi0DPdTwGxi7B2Hy', 'uploads/user_18_1796196169.png', '1', '2026-11-28 20:46:51', 'Active', '1', NULL, '2026-11-28 20:46:51', '2026-12-02 15:22:49');

-- --------------------------------------------------------
-- Structure for view `approved_event_participants`
-- --------------------------------------------------------

DROP VIEW IF EXISTS `approved_event_participants`;
DROP TABLE IF EXISTS `approved_event_participants`;
CREATE OR REPLACE VIEW `approved_event_participants` AS select `ea`.`application_id` AS `application_id`,`ea`.`event_id` AS `event_id`,`ea`.`user_id` AS `user_id`,`u`.`first_name` AS `first_name`,`u`.`last_name` AS `last_name`,`u`.`gender` AS `gender`,`u`.`purok` AS `purok`,`u`.`contact_number` AS `contact_number`,`u`.`email` AS `email`,`ea`.`applied_at` AS `applied_at`,`ea`.`reviewed_at` AS `reviewed_at` from (`event_applications` `ea` join `users` `u` on(`u`.`user_id` = `ea`.`user_id`)) where `ea`.`application_status` = 'Approved';

-- --------------------------------------------------------
-- Structure for view `available_team_participants`
-- --------------------------------------------------------

DROP VIEW IF EXISTS `available_team_participants`;
DROP TABLE IF EXISTS `available_team_participants`;
CREATE OR REPLACE VIEW `available_team_participants` AS select `ea`.`event_id` AS `event_id`,`ea`.`application_id` AS `application_id`,`u`.`user_id` AS `user_id`,`u`.`first_name` AS `first_name`,`u`.`last_name` AS `last_name`,`u`.`gender` AS `gender`,`u`.`purok` AS `purok`,`u`.`contact_number` AS `contact_number`,`u`.`email` AS `email` from ((`event_applications` `ea` join `users` `u` on(`u`.`user_id` = `ea`.`user_id`)) left join `team_members` `tm` on(`tm`.`event_id` = `ea`.`event_id` and `tm`.`user_id` = `ea`.`user_id`)) where `ea`.`application_status` = 'Approved' and `tm`.`team_member_id` is null;

-- --------------------------------------------------------
-- Structure for view `event_application_summary`
-- --------------------------------------------------------

DROP VIEW IF EXISTS `event_application_summary`;
DROP TABLE IF EXISTS `event_application_summary`;
CREATE OR REPLACE VIEW `event_application_summary` AS select `e`.`event_id` AS `event_id`,`e`.`event_title` AS `event_title`,`e`.`maximum_participants` AS `maximum_participants`,count(`ea`.`application_id`) AS `total_applications`,sum(case when `ea`.`application_status` = 'Pending' then 1 else 0 end) AS `pending_applications`,sum(case when `ea`.`application_status` = 'Approved' then 1 else 0 end) AS `approved_applications`,sum(case when `ea`.`application_status` = 'Declined' then 1 else 0 end) AS `declined_applications`,sum(case when `ea`.`application_status` = 'Cancelled' then 1 else 0 end) AS `cancelled_applications`,greatest(`e`.`maximum_participants` - sum(case when `ea`.`application_status` = 'Approved' then 1 else 0 end),0) AS `remaining_slots` from (`events` `e` left join `event_applications` `ea` on(`ea`.`event_id` = `e`.`event_id`)) group by `e`.`event_id`,`e`.`event_title`,`e`.`maximum_participants`;

-- --------------------------------------------------------
-- Structure for view `event_attendance_summary`
-- --------------------------------------------------------

DROP VIEW IF EXISTS `event_attendance_summary`;
DROP TABLE IF EXISTS `event_attendance_summary`;
CREATE OR REPLACE VIEW `event_attendance_summary` AS select `e`.`event_id` AS `event_id`,`e`.`event_title` AS `event_title`,sum(case when `a`.`attendance_status` = 'Present' then 1 else 0 end) AS `total_present`,sum(case when `a`.`attendance_status` = 'Absent' then 1 else 0 end) AS `total_absent`,sum(case when `a`.`attendance_status` = 'Not Recorded' then 1 else 0 end) AS `not_recorded` from (`events` `e` left join `attendance` `a` on(`a`.`event_id` = `e`.`event_id`)) group by `e`.`event_id`,`e`.`event_title`;

SET FOREIGN_KEY_CHECKS = 1;
