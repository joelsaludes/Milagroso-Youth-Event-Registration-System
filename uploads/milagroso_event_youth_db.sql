-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2026 at 03:43 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `milagroso_event_youth_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(10) UNSIGNED NOT NULL,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `first_name`, `last_name`, `position`, `email`, `contact_number`, `password`, `profile_picture`, `account_status`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 'Joel', 'Saludes Jr.', 'System  Developer', 'saludesjoeljr@gmail.com', '09262922789', '$2y$10$9cVNmIf1q4PyLfNk/GBJO.hVzQu3s.UmtgUkmoJ2tVdgaA7AmEw0W', 'public/uploads/admins/admin_1787572951.jpg', 'Active', NULL, '2026-08-24 02:04:42', '2026-12-02 13:28:12'),
(4, 'Jessa', 'Saludes', 'SK Treasurer', 'saludesjessamae@gmail.com', '09435345435', '$2y$10$TYTBbw1J7vpRfQ6990UMMuDuMb9iE44HRyAk7FszpFcJ7d57fSSwm', 'public/uploads/admins/admin_1787578324.jpg', 'Active', NULL, '2026-08-24 13:31:52', '2026-11-15 14:21:11'),
(6, 'Kyle', 'Santo', 'SK Secretary', 'milagrosoeventregistration@gmail.com', '09435345432', '$2y$10$EOIYmbYjkd9y7MsiHt6oju/NgzPVaJPNULl/93zd5uF60EKpRFCVO', '', 'Active', NULL, '2026-11-15 14:50:07', '2026-11-28 13:31:17');

-- --------------------------------------------------------

--
-- Table structure for table `admin_activity_logs`
--

CREATE TABLE `admin_activity_logs` (
  `log_id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `action_type` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `related_table` varchar(100) DEFAULT NULL,
  `related_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `announcement_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `announcement_image` varchar(255) DEFAULT NULL,
  `audience` enum('All Users','Admins Only') NOT NULL DEFAULT 'All Users',
  `status` enum('Draft','Published','Archived') NOT NULL DEFAULT 'Draft',
  `published_at` datetime DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `application_status_history`
--

CREATE TABLE `application_status_history` (
  `history_id` bigint(20) UNSIGNED NOT NULL,
  `application_id` int(10) UNSIGNED NOT NULL,
  `old_status` enum('Pending','Approved','Declined','Cancelled') DEFAULT NULL,
  `new_status` enum('Pending','Approved','Declined','Cancelled') NOT NULL,
  `reason` text DEFAULT NULL,
  `changed_by` int(10) UNSIGNED DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `application_status_history`
--

INSERT INTO `application_status_history` (`history_id`, `application_id`, `old_status`, `new_status`, `reason`, `changed_by`, `changed_at`) VALUES
(56, 47, 'Pending', 'Approved', NULL, 1, '2026-12-02 15:20:09'),
(67, 49, 'Pending', 'Approved', NULL, 1, '2026-12-05 16:01:28'),
(68, 50, 'Pending', 'Approved', NULL, 1, '2026-12-09 09:18:07');

-- --------------------------------------------------------

--
-- Stand-in structure for view `approved_event_participants`
-- (See below for the actual view)
--
CREATE TABLE `approved_event_participants` (
`application_id` int(10) unsigned
,`event_id` int(10) unsigned
,`user_id` int(10) unsigned
,`first_name` varchar(100)
,`last_name` varchar(100)
,`gender` enum('Male','Female')
,`purok` enum('Purok 1','Purok 2','Purok 3','Purok 4','Purok 5')
,`contact_number` varchar(11)
,`email` varchar(150)
,`applied_at` timestamp
,`reviewed_at` datetime
);

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `attendance_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `attendance_status` enum('Not Recorded','Present','Absent') NOT NULL DEFAULT 'Not Recorded',
  `check_in_time` datetime DEFAULT NULL,
  `signature_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `recorded_by` int(10) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `available_team_participants`
-- (See below for the actual view)
--
CREATE TABLE `available_team_participants` (
`event_id` int(10) unsigned
,`application_id` int(10) unsigned
,`user_id` int(10) unsigned
,`first_name` varchar(100)
,`last_name` varchar(100)
,`gender` enum('Male','Female')
,`purok` enum('Purok 1','Purok 2','Purok 3','Purok 4','Purok 5')
,`contact_number` varchar(11)
,`email` varchar(150)
);

-- --------------------------------------------------------

--
-- Table structure for table `backup_history`
--

CREATE TABLE `backup_history` (
  `backup_id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `backup_type` enum('Full Manual','Automatic Emergency','Scheduled') DEFAULT 'Full Manual',
  `status` enum('Success','Failed') DEFAULT 'Success',
  `file_size` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `backup_history`
--

INSERT INTO `backup_history` (`backup_id`, `filename`, `file_path`, `backup_type`, `status`, `file_size`, `created_at`) VALUES
(1, 'monthly_backup_2026-11.sql', 'C:\\xampp\\htdocs\\Youth Event Registration System/uploads/backups/monthly/monthly_backup_2026-11.sql', 'Scheduled', 'Success', '106.97 KB', '2026-11-28 13:19:48'),
(2, 'monthly_backup_2026-12.sql', 'C:\\xampp\\htdocs\\Youth Event Registration System/uploads/backups/monthly/monthly_backup_2026-12.sql', 'Scheduled', 'Success', '111.07 KB', '2026-12-01 01:44:37');

-- --------------------------------------------------------

--
-- Table structure for table `badges`
--

CREATE TABLE `badges` (
  `badge_id` int(10) UNSIGNED NOT NULL,
  `badge_code` varchar(50) NOT NULL,
  `badge_name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `icon_emoji` varchar(20) NOT NULL,
  `category_type` varchar(50) DEFAULT 'general',
  `requirement_count` int(10) UNSIGNED DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `badges`
--

INSERT INTO `badges` (`badge_id`, `badge_code`, `badge_name`, `description`, `icon_emoji`, `category_type`, `requirement_count`, `created_at`) VALUES
(1, 'first_step', 'First Step', 'Attended their first event', '🥇', 'count', 1, '2026-08-28 12:24:01'),
(2, 'active_youth', 'Active Youth', 'Attended 3 events', '🥈', 'count', 3, '2026-08-28 12:24:01'),
(3, 'community_supporter', 'Community Supporter', 'Attended 5 events', '🥉', 'count', 5, '2026-08-28 12:24:01'),
(4, 'youth_champion', 'Youth Champion', 'Attended 10 events', '🏆', 'count', 10, '2026-08-28 12:24:01'),
(5, 'sports_participant', 'Sports Participant', 'Attended a Sports event', '⚽', 'category', 1, '2026-08-28 12:24:01'),
(6, 'leadership_learner', 'Leadership Learner', 'Attended a Leadership event', '📚', 'category', 1, '2026-08-28 12:24:01'),
(7, 'eco_youth', 'Eco Youth', 'Attended an Environment event', '🌱', 'category', 1, '2026-08-28 12:24:01'),
(8, 'volunteer_spirit', 'Volunteer Spirit', 'Attended a Community Service event', '🤝', 'category', 1, '2026-08-28 12:24:01'),
(9, 'team_player', 'Team Player', 'Participated in a team-based event', '🛡️', 'type', 1, '2026-08-28 12:24:01'),
(10, 'event_explorer', 'Event Explorer', 'Joined events from 3 different categories', '🧭', 'explorer', 3, '2026-08-28 12:24:01');

-- --------------------------------------------------------

--
-- Table structure for table `calendar_saved_events`
--

CREATE TABLE `calendar_saved_events` (
  `calendar_save_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `saved_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `calendar_saved_events`
--

INSERT INTO `calendar_saved_events` (`calendar_save_id`, `user_id`, `event_id`, `saved_at`) VALUES
(1, 18, 32, '2026-12-05 21:05:07'),
(2, 18, 33, '2026-12-05 21:33:40'),
(3, 18, 34, '2026-12-06 00:02:18'),
(5, 18, 35, '2026-12-09 17:16:53');

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

CREATE TABLE `email_logs` (
  `email_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `event_id` int(10) UNSIGNED DEFAULT NULL,
  `application_id` int(10) UNSIGNED DEFAULT NULL,
  `notification_id` bigint(20) UNSIGNED DEFAULT NULL,
  `recipient_email` varchar(150) NOT NULL,
  `email_type` enum('New Event','Application Approved','Application Declined','Event Updated','Event Cancelled','Event Reminder','Team Assignment','Team Updated','Announcement','General') NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `delivery_status` enum('Pending','Sent','Failed') NOT NULL DEFAULT 'Pending',
  `send_attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `error_message` text DEFAULT NULL,
  `queued_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `email_logs`
--

INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES
(1, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'New Event Posted: Milagroso Youth Basketball Tournament 2026', 'Hello Mark,\n\nA new community event has been posted: Milagroso Youth Basketball Tournament 2026.\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your account to apply!', 'Sent', 0, NULL, '2026-08-24 08:03:53', NULL),
(2, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Milagroso Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Milagroso Youth Basketball Tournament 2026\' is now Approved.', 'Sent', 0, NULL, '2026-08-24 08:55:28', NULL),
(3, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Event Update: Milagroso Youth Basketball Tournament 2027', 'Hello Mark,\n\nThe event \'Milagroso Youth Basketball Tournament 2027\' has been updated.', 'Sent', 0, NULL, '2026-08-24 09:11:18', NULL),
(4, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 09:15:07', NULL),
(5, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 09:19:28', NULL),
(6, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 09:19:58', NULL),
(7, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2028', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 09:25:12', NULL),
(8, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Important Youth Member Information Update', 'Good day!\r\n\r\nWe would like to remind all selected youth members to review and keep their personal information updated in the Milagroso Youth Event Registration System.\r\n\r\nPlease make sure that your address, Purok, contact number, youth classification, SK voter status, and other personal details are correct and complete.\r\n\r\nAccurate information helps us maintain reliable youth records and provide appropriate updates regarding upcoming community events and activities.\r\n\r\nThank you for your cooperation.\r\n\r\nMilagroso Youth Administration', 'Sent', 0, NULL, '2026-08-24 09:41:21', NULL),
(9, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Important Youth Member Information Update', 'Good day!\r\n\r\nWe would like to remind all selected youth members to review and keep their personal information updated in the Milagroso Youth Event Registration System.\r\n\r\nPlease make sure that your address, Purok, contact number, youth classification, SK voter status, and other personal details are correct and complete.\r\n\r\nAccurate information helps us maintain reliable youth records and provide appropriate updates regarding upcoming community events and activities.\r\n\r\nThank you for your cooperation.\r\n\r\nMilagroso Youth Administration', 'Sent', 0, NULL, '2026-08-24 09:44:59', NULL),
(10, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2028', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 12:37:43', NULL),
(11, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2028', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 12:37:47', NULL),
(12, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Milagroso Youth Basketball Tournament 2028', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 12:37:51', NULL),
(13, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 12:39:01', NULL),
(14, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', 0, NULL, '2026-08-24 12:41:13', NULL),
(15, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', 0, NULL, '2026-08-24 12:41:18', NULL),
(16, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', 0, NULL, '2026-08-24 12:41:22', NULL),
(17, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.', 'Sent', 0, NULL, '2026-08-24 12:42:08', NULL),
(18, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Bayost', 'Wee Bayot', 'Sent', 0, NULL, '2026-08-24 13:36:20', NULL),
(19, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', 0, NULL, '2026-08-24 13:44:45', NULL),
(20, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.', 'Sent', 0, NULL, '2026-08-24 13:46:01', NULL),
(21, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Official Notice: Cancellation of Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe regret to inform you that the community event \'Youth Basketball Tournament 2026\' scheduled for September 20, 2026 has been officially cancelled. We apologize for any inconvenience caused.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 13:48:20', NULL),
(22, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Official Notice: Cancellation of Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe regret to inform you that the community event \'Youth Basketball Tournament 2026\' scheduled for September 20, 2026 has been officially cancelled. We apologize for any inconvenience caused.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 13:48:25', NULL),
(23, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 13:50:40', NULL),
(24, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', 0, NULL, '2026-08-24 14:02:52', NULL),
(25, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Fun Run 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Fun Run 2026\'.\n\nDate: August 28, 2026\nVenue: Barangay Milagroso Location will Annouce Later\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 14:16:21', NULL),
(26, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Fun Run 2026', 'Hello Mark, your application status for \'Fun Run 2026\' is now Approved.', 'Sent', 0, NULL, '2026-08-24 14:23:09', NULL),
(27, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.', 'Sent', 0, NULL, '2026-08-24 14:23:14', NULL),
(28, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 14:23:42', NULL),
(29, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Basketball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 14:31:53', NULL),
(30, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Fun Run 2026', 'Hello Mark, your application status for \'Fun Run 2026\' is now Declined.', 'Sent', 0, NULL, '2026-08-24 14:32:09', NULL),
(31, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', 0, NULL, '2026-08-24 14:32:13', NULL),
(32, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', 'Sent', 0, NULL, '2026-08-24 14:32:17', NULL),
(33, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth VolleyballTournament 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth VolleyballTournament 2026\'.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 14:33:58', NULL),
(34, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Tournament 2026', 'Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.', 'Sent', 0, NULL, '2026-08-24 14:39:40', NULL),
(35, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Fun Run 2026', 'Hello Mark, your application status for \'Fun Run 2026\' is now Approved.', 'Sent', 0, NULL, '2026-08-24 14:39:47', NULL),
(36, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 14:40:51', NULL),
(37, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Youth Basketball Tournament 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Youth Basketball Tournament 2026\' has been cancelled.', 'Sent', 0, NULL, '2026-08-24 14:41:52', NULL),
(38, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Fun Run 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Fun Run 2026\' has been cancelled.', 'Sent', 0, NULL, '2026-08-24 14:42:10', NULL),
(39, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Youth Volleyball Tournament 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Youth Volleyball Tournament 2026\' has been cancelled.', 'Sent', 0, NULL, '2026-08-24 14:42:28', NULL),
(40, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth VolleyballTournament 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth VolleyballTournament 2026\'.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 14:46:34', NULL),
(41, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth VolleyballTournament 2026', 'Hello Mark, your application status for \'Youth VolleyballTournament 2026\' is now Approved.', 'Sent', 0, NULL, '2026-08-24 14:48:02', NULL),
(42, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 15:04:24', NULL),
(43, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-24 15:04:50', NULL),
(44, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-28 14:47:46', NULL),
(45, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-28 14:48:27', NULL),
(46, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-28 14:51:11', NULL),
(47, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-28 14:51:34', NULL),
(48, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-28 14:55:09', NULL),
(49, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-28 14:55:41', NULL),
(50, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-28 14:57:47', NULL),
(51, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-28 15:01:44', NULL),
(52, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-28 15:03:12', NULL),
(53, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-28 15:06:50', NULL),
(54, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Updated', 'Official Update Notice: Youth Volleyball Tournament 2026', 'Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 29, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-28 15:07:04', NULL),
(55, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth VolleyballTournament 2026', 'Hello Mark, your application status for \'Youth VolleyballTournament 2026\' is now Approved.', 'Sent', 0, NULL, '2026-08-28 16:11:47', NULL),
(56, NULL, 7, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Basketball Cup 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Basketball Cup 2026\'.\n\nDate: September 5, 2026\nVenue: Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-31 03:06:13', NULL),
(57, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Basketball Cup 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Basketball Cup 2026\'.\n\nDate: August 31, 2026\nVenue: ddsfs\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-08-31 04:02:08', NULL),
(58, NULL, 7, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Cup 2026', 'Hello Mark, your application status for \'Youth Basketball Cup 2026\' is now Approved.', 'Sent', 0, NULL, '2026-08-31 04:17:38', NULL),
(59, NULL, 7, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Youth Basketball Cup 2026', 'Hello Mark, your application status for \'Youth Basketball Cup 2026\' is now Declined.', 'Sent', 0, NULL, '2026-08-31 04:21:25', NULL),
(60, NULL, 7, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Basketball Cup 2026', 'Hello Mark, your application status for \'Youth Basketball Cup 2026\' is now Approved.', 'Sent', 0, NULL, '2026-08-31 04:53:56', NULL),
(61, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth VolleyballTournament 2026', 'Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth VolleyballTournament 2026\'.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-09-14 06:57:43', NULL),
(62, NULL, NULL, NULL, NULL, 'santosmaria@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth VolleyballTournament 2026', 'Dear Maris Santos,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth VolleyballTournament 2026\'.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-09-14 06:57:48', NULL),
(63, NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Pending Residency Approval: Jessa Saludes', 'Dear Administrator,\n\nA new youth member, Jessa Saludes (collegeolivarez6@gmail.com), has successfully verified their email address and is requesting residency verification and account approval for Barangay Milagroso.\n\nPlease log in to the Milagroso Youth Event Registration System administration portal to review and verify their residency.\n\nSincerely,\nMilagroso Youth Administration System', 'Sent', 0, NULL, '2026-09-28 10:00:38', NULL),
(64, NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Pending Residency Approval: Jessa Saludes', 'Dear Administrator,\n\nA new youth member, Jessa Saludes (collegeolivarez6@gmail.com), has successfully verified their email address and is requesting residency verification and account approval for Barangay Milagroso.\n\nPlease log in to the administration portal to review and verify their residency against the official youth list.\n\nSincerely,\nMilagroso Youth Administration System', 'Sent', 0, NULL, '2026-09-28 10:30:16', NULL),
(65, NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Pending Residency Approval: Jessa Saludes', 'Dear Administrator,\n\nA new youth member, Jessa Saludes (collegeolivarez6@gmail.com), has successfully verified their email address and is requesting residency verification and account approval for Barangay Milagroso.\n\nPlease log in to the administration portal to review and verify their residency against the official youth list.\n\nSincerely,\nMilagroso Youth Administration System', 'Sent', 0, NULL, '2026-09-28 10:35:21', NULL),
(66, NULL, NULL, NULL, NULL, 'collegeolivarez6@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been successfully verified and approved by the administrator. You can now log in to your account and explore community events.', 'Sent', 0, NULL, '2026-09-28 10:57:58', NULL),
(67, NULL, NULL, NULL, NULL, 'collegeolivarez6@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been successfully verified and approved by the administrator. You can now log in to your account and explore community events.', 'Sent', 0, NULL, '2026-09-28 11:00:58', NULL),
(68, NULL, NULL, NULL, NULL, 'saludesjessamae@gmail.com', 'Announcement', 'Action Required: New Residency Verification Pending for Jessa Saludes', 'New youth member registration pending residency approval: Jessa Saludes (collegeolivarez6@gmail.com).', 'Sent', 0, NULL, '2026-09-28 11:29:35', NULL),
(69, NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Action Required: New Residency Verification Pending for Jessa Saludes', 'New youth member registration pending residency approval: Jessa Saludes (collegeolivarez6@gmail.com).', 'Sent', 0, NULL, '2026-09-28 11:29:40', NULL),
(70, NULL, NULL, NULL, NULL, 'collegeolivarez6@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been successfully verified and approved by the administrator. You can now log in to your account and explore community events.', 'Sent', 0, NULL, '2026-09-28 11:40:59', NULL),
(73, NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Residency Verification Update - Action Required', 'We regret to inform you that your residency could not be automatically verified against the official youth list of Barangay Milagroso. Please proceed to the Barangay Hall to present physical proof of residency to get your account approved.', 'Sent', 0, NULL, '2026-09-28 14:39:25', NULL),
(74, NULL, NULL, NULL, NULL, 'saludesjoeljr@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been successfully verified and approved by the administrator. You can now log in to your account and explore community events.', 'Sent', 0, NULL, '2026-09-28 14:42:16', NULL),
(80, NULL, NULL, NULL, NULL, 'matiromark@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been successfully verified and approved by the administrator. You can now log in to your account and explore community events.', 'Sent', 0, NULL, '2026-11-28 12:47:48', NULL),
(81, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Volleyball Tournament 2026\'.\n\nDate: December 1, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-11-28 12:48:48', NULL),
(82, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Volleyball Tournament 2026', 'Hello Mark, your application status for \'Youth Volleyball Tournament 2026\' is now Approved.', 'Sent', 0, NULL, '2026-11-28 13:49:20', NULL),
(83, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Youth Volleyball Tournament 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Youth Volleyball Tournament 2026\' has been cancelled.', 'Sent', 0, NULL, '2026-12-02 05:02:34', NULL),
(84, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Milagroso Youth Badminton Open 2026', 'Hello Mark, your application status for \'Milagroso Youth Badminton Open 2026\' is now Declined.', 'Sent', 0, NULL, '2026-12-02 05:20:50', NULL),
(85, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Milagroso Youth Badminton Open 2026', 'Hello Mark, your application status for \'Milagroso Youth Badminton Open 2026\' is now Approved.', 'Sent', 0, NULL, '2026-12-02 05:21:11', NULL),
(86, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'New Event Published: Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nGood news! The event \'Milagroso Youth Badminton Open 2026\' is now published and available on your Milagroso Youth dashboard, where you can view full details and submit your application.\n\nDate: December 2, 2026\nTime: 1:23 PM - 2:27 PM\nVenue: Barangay Milagroso Covered Court\nParticipation Type: Individual\nRegistration Status: Closed\n\nLog in to your dashboard to check availability and apply.', 'Sent', 0, NULL, '2026-12-02 05:41:53', NULL),
(87, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Milagroso Youth Event Lineup & Court Perks!', 'Hello Mark,\n\nEvent Spotlight: Milagroso Youth Badminton Open 2026\nDate: December 2, 2026 (1:23 PM - 1:44 PM)\nVenue: Barangay Milagroso Covered Court\n\nGet ready for an exciting day with fellow Milagroso youth! Arrive early for check-in and warm-ups, bring your valid ID, water bottle, and game spirit, and don\'t miss out on the friendly matches, community energy, and post-event perks. See you on the court!\n\nSee you there!\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 05:52:02', NULL),
(88, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\'.\n\nDate: December 3, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-12-02 06:11:33', NULL),
(89, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Hello Mark, your application status for \'Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\' is now Approved.', 'Sent', 0, NULL, '2026-12-02 06:53:02', NULL),
(90, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Registration Status Updated (Open): Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Hello Mark,\n\nUpdate for \'Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\': Registration Status changed from Closed to Open.\n\nEvent Status: Upcoming\nRegistration Status: Open\nDate: December 3, 2026\nTime (PHT): 8:30 AM - 11:00 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 07:12:48', NULL),
(91, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Ongoing): Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Hello Mark,\n\nUpdate for \'Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\': Event Status changed from Upcoming to Ongoing; Schedule/Time updated (December 2, 2026, 8:30 AM - 3:14 PM at Barangay Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Closed\nDate: December 2, 2026\nTime (PHT): 8:30 AM - 3:14 PM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 07:14:05', NULL),
(92, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Upcoming): Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nUpdate for \'Milagroso Youth Badminton Open 2026\': Event Status changed from Completed to Upcoming; Schedule/Time updated (December 3, 2026, 8:30 AM - 10:59 AM at Barangay Milagroso Covered Court).\n\nEvent Status: Upcoming\nRegistration Status: Closed\nDate: December 3, 2026\nTime (PHT): 8:30 AM - 10:59 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 07:15:21', NULL),
(93, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nWe are writing to inform you (Approved Participant) that \'Milagroso Youth Badminton Open 2026\' has been CANCELLED and registration is now Closed.\n\nEvent Status: Cancelled\nRegistration Status: Closed\nDate: December 3, 2026\nTime (PHT): 8:30 AM - 10:59 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 07:15:51', NULL),
(94, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Upcoming): Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nUpdate for \'Milagroso Youth Badminton Open 2026\': Event Status changed from Cancelled to Upcoming.\n\nEvent Status: Upcoming\nRegistration Status: Closed\nDate: December 3, 2026\nTime (PHT): 8:30 AM - 10:59 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 07:17:00', NULL),
(95, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Registration Status Updated (Open): Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nUpdate for \'Milagroso Youth Badminton Open 2026\': Registration Status changed from Closed to Open.\n\nEvent Status: Upcoming\nRegistration Status: Open\nDate: December 3, 2026\nTime (PHT): 8:30 AM - 10:59 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 07:18:01', NULL),
(96, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso  Relay 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Milagroso  Relay 2026\'.\n\nDate: December 3, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-12-02 08:02:09', NULL),
(97, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Application Update: Milagroso  Relay 2026', 'Hello Mark, your application status for \'Milagroso  Relay 2026\' is now Declined.', 'Sent', 0, NULL, '2026-12-02 08:10:56', NULL),
(98, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Milagroso Youth Badminton Open 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Milagroso Youth Badminton Open 2026\' has been cancelled.', 'Sent', 0, NULL, '2026-12-02 08:13:27', NULL),
(99, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Inter-Purok Quiz Bee 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Milagroso Youth Inter-Purok Quiz Bee 2026\'.\n\nDate: December 3, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-12-02 08:16:29', NULL),
(100, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Volleyball Tournament 2026\'.\n\nDate: December 10, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-12-02 08:52:46', NULL),
(101, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Volleyball Tournament 2026\'.\n\nDate: December 10, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-12-02 09:21:49', NULL),
(102, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2026', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Volleyball Tournament 2026\'.\n\nDate: December 10, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-12-02 09:23:17', NULL),
(103, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2027', 'Dear Mark Saludes,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth Volleyball Tournament 2027\'.\n\nDate: December 4, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council', 'Sent', 0, NULL, '2026-12-02 10:07:13', NULL),
(104, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2028', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Youth Volleyball Tournament 2028.\n\nDate: December 4, 2026\nTime: 7:17 AM - 9:20 AM\nVenue: Barangay Milagroso Covered Court\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 8:19 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-02 10:16:44', NULL),
(105, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Youth Volleyball Tournament 2027', 'Hello Mark,\n\nWe regret to inform you that the event \'Youth Volleyball Tournament 2027\' has been cancelled.', 'Sent', 0, NULL, '2026-12-02 10:17:00', NULL),
(106, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2028', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Youth Volleyball Tournament 2028.\n\nDate: December 4, 2026\nTime: 7:22 AM - 10:25 AM\nVenue: Barangay Milagroso Covered Court\nFormat & Age: Individual · Ages 12-18\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 8:23 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-02 10:21:40', NULL),
(107, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Hello Mark,\n\nWe regret to inform you that the event \'Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\' has been cancelled.', 'Sent', 0, NULL, '2026-12-02 10:24:24', NULL),
(108, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2028', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Youth Volleyball Tournament 2028.\n\nDate: December 4, 2026\nTime: 7:31 AM - 8:32 AM\nVenue: Barangay Milagroso Covered Court\nFormat & Age: Individual · Ages 12-20\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 7:40 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-02 10:30:11', NULL),
(109, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Registration Status Updated (Open): Youth Volleyball Tournament 2028', 'Hello Mark,\n\nUpdate for \'Youth Volleyball Tournament 2028\': Registration Status changed from Not Yet Open to Open.\n\nEvent Status: Upcoming\nRegistration Status: Open\nDate: December 4, 2026\nTime (PHT): 7:31 AM - 8:32 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 10:31:06', NULL),
(110, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Application Update: Youth Volleyball Tournament 2028', 'Hello Mark, your application status for \'Youth Volleyball Tournament 2028\' is now Approved.', 'Sent', 0, NULL, '2026-12-02 10:32:16', NULL),
(111, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Official Notice of Event Cancellation: Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nWe regret to inform you that the scheduled event \'Youth Volleyball Tournament 2028\' (December 4, 2026 at 7:31 AM, Barangay Milagroso Covered Court) has been officially cancelled and removed by the administration.\n\nThank you for your understanding.', 'Sent', 0, NULL, '2026-12-02 10:33:15', NULL),
(112, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth Volleyball Tournament 2028', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Youth Volleyball Tournament 2028.\n\nDate: December 4, 2026\nTime: 7:38 AM - 8:39 AM\nVenue: Barangay Milagroso Covered Court\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 8:39 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-02 10:36:34', NULL),
(113, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Application Update (Declined): Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Declined by the Milagroso Youth Event Registration Team.\n\nWe truly appreciate your enthusiasm to take part in our community initiatives and encourage you to apply for our upcoming youth events.', 'Sent', 0, NULL, '2026-12-02 10:37:49', NULL),
(114, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Attend the Event 2026', 'Greetings! You are invited to attend Attend the Event 2026 hosted by the Milagroso Youth Council. Kindly check the event portal for the full schedule and venue details, and let us know if you have any questions.\r\n\r\nThank you, and we hope to see you at the event!', 'Sent', 0, NULL, '2026-12-02 10:49:11', NULL),
(115, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Application Approved: Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Approved by the Milagroso Youth Event Registration Team.\n\nPlease arrive on time at the scheduled venue and keep an eye out for any further announcements from the organizing committee.', 'Sent', 0, NULL, '2026-12-02 10:56:20', NULL),
(116, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Upcoming): Youth Volleyball Tournament 2028', 'Hello Mark,\n\nUpdate for \'Youth Volleyball Tournament 2028\': Schedule/Time updated (December 4, 2026, 7:38 AM - 8:39 AM at Barangay Milagroso Covered Court).\n\nEvent Status: Upcoming\nRegistration Status: Open\nDate: December 4, 2026\nTime (PHT): 7:38 AM - 8:39 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 10:56:40', NULL),
(117, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Application Update (Declined): Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Declined by the Milagroso Youth Event Registration Team.\n\nWe truly appreciate your enthusiasm to take part in our community initiatives and encourage you to apply for our upcoming youth events.', 'Sent', 0, NULL, '2026-12-02 10:57:37', NULL),
(118, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Application Approved: Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Approved by the Milagroso Youth Event Registration Team.\n\nPlease arrive on time at the scheduled venue and keep an eye out for any further announcements from the organizing committee.', 'Sent', 0, NULL, '2026-12-02 10:58:42', NULL),
(119, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Application Update (Declined): Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Declined by the Milagroso Youth Event Registration Team.\n\nWe truly appreciate your enthusiasm to take part in our community initiatives and encourage you to apply for our upcoming youth events.', 'Sent', 0, NULL, '2026-12-02 11:02:18', NULL),
(120, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Application Approved: Youth Volleyball Tournament 2028', 'Hello Mark Saludes,\n\nYour application status for \'Youth Volleyball Tournament 2028\' has been updated to: Approved by the Milagroso Youth Event Registration Team.\n\nPlease arrive on time at the scheduled venue and keep an eye out for any further announcements from the organizing committee.', 'Sent', 0, NULL, '2026-12-02 11:07:33', NULL),
(121, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Basketball Tournament 2025', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso Youth Basketball Tournament 2025.\n\nDate: December 17, 2026\nTime: 7:10 AM - 7:16 PM\nVenue: Barangay Milagroso Location will Annouce Later\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 7:38 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-02 11:10:28', NULL);
INSERT INTO `email_logs` (`email_id`, `user_id`, `event_id`, `application_id`, `notification_id`, `recipient_email`, `email_type`, `subject`, `message`, `delivery_status`, `send_attempts`, `error_message`, `queued_at`, `sent_at`) VALUES
(122, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Event Cancelled', 'Event Cancelled: Youth Volleyball Tournament 2028', 'Hello Mark,\n\nWe are writing to inform you (Approved Participant) that \'Youth Volleyball Tournament 2028\' has been CANCELLED and registration is now Closed.\n\nEvent Status: Cancelled\nRegistration Status: Closed\nDate: December 4, 2026\nTime (PHT): 7:38 AM - 8:39 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 11:14:12', NULL),
(123, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Upcoming): Youth Volleyball Tournament 2028', 'Hello Mark,\n\nUpdate for \'Youth Volleyball Tournament 2028\': Event Status changed from Cancelled to Upcoming; Registration Status changed from Closed to Open.\n\nEvent Status: Upcoming\nRegistration Status: Open\nDate: December 4, 2026\nTime (PHT): 7:38 AM - 8:39 AM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 11:14:53', NULL),
(124, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Ongoing): Youth Volleyball Tournament 2028', 'Hello Mark,\n\nUpdate for \'Youth Volleyball Tournament 2028\': Event Status changed from Upcoming to Ongoing; Schedule/Time updated (December 2, 2026, 7:38 AM - 7:17 PM at Barangay Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 7:38 AM - 7:17 PM\nVenue: Barangay Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 11:16:24', NULL),
(125, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Milagroso Youth Event Lineup & Court Perks!', 'Hello Mark,\n\nEvent Spotlight: Youth Volleyball Tournament 2028\nDate: December 2, 2026 (7:38 AM - 7:17 PM)\nVenue: Barangay Milagroso Covered Court\n\nWEjbdvwevwevcvewvcvwevc\n\nSee you there!\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 11:17:18', NULL),
(126, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Milagroso Youth Event Lineup & Court Perks!', 'Hello Mark,\n\nEvent Spotlight: Youth Volleyball Tournament 2028\nDate: December 2, 2026 (7:38 AM - 7:17 PM)\nVenue: Barangay Milagroso Covered Court\n\ndhdhfhfhfhfghfgh\n\nSee you there!\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 11:17:46', NULL),
(127, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Milagroso Youth Event Lineup & Court Perks!', 'Hello Mark Saludes,\n\nExciting Event Update: Youth Volleyball Tournament 2028\nDate & Time: December 2, 2026 (7:38 AM – 7:17 PM)\nVenue: Barangay Milagroso Covered Court\n\nPlease atte d\n\nWe look forward to seeing you there and making this event memorable!\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 11:22:27', NULL),
(128, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Your Official Certificate for Youth Volleyball Tournament 2028 - Milagroso Youth', 'Hello Mark Saludes,\n\nCongratulations! Your official participation certificate for \'Youth Volleyball Tournament 2028\' is now ready and uploaded to your Milagroso Youth Event Registration account.\n\nEvent: Youth Volleyball Tournament 2028\nDate: December 2, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your youth portal and visit the Badges & Certificates section to view and download your PDF certificate.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 11:26:38', NULL),
(129, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Milagroso Youth Event Lineup & Court Perks!', 'Hello Mark Saludes,\n\nMilagroso Youth Event Update: Youth Volleyball Tournament 2028\nDate & Time: December 2, 2026 (7:38 AM – 7:17 PM)\nVenue: Barangay Milagroso Covered Court\n\nPleaseeee\n\nThank you for being an active part of our youth community. We look forward to seeing you!\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 11:26:55', NULL),
(130, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Your Official Certificate for Youth Volleyball Tournament 2028 - Milagroso Youth', 'Hello Mark Saludes,\n\nCongratulations! Your official participation certificate for \'Youth Volleyball Tournament 2028\' is now ready and uploaded to your Milagroso Youth Event Registration account.\n\nEvent: Youth Volleyball Tournament 2028\nDate: December 2, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your youth portal and visit the Badges & Certificates section to view and download your PDF certificate.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 11:27:57', NULL),
(131, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Basketball Tournament 2025', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso Youth Basketball Tournament 2025.\n\nDate: December 17, 2026\nTime: 7:50 AM - 9:54 AM\nVenue: Barangay Milagroso Location will Annouce Later\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 9:53 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-02 11:50:53', NULL),
(132, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'New Event Published: Inter-Purok Junior High Quiz Bee 2026', 'Hello Mark,\n\nGood news! The event \'Inter-Purok Junior High Quiz Bee 2026\' is now published and available on your Milagroso Youth dashboard, where you can view full details and submit your application.\n\nDate: December 3, 2026\nTime: 8:30 AM - 11:50 AM\nVenue: Barangay Milagroso Covered Court\nParticipation Type: Team-Based\nRegistration Status: Open\n\nLog in to your dashboard to check availability and apply.', 'Sent', 0, NULL, '2026-12-02 12:46:25', NULL),
(133, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Youth VolleyballTournament 2026', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Youth VolleyballTournament 2026.\n\nDate: December 4, 2026\nTime: 9:00 AM - 11:03 AM\nVenue: Milagroso Covered Court\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 10:02 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-02 13:01:47', NULL),
(134, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Ongoing): Youth VolleyballTournament 2026', 'Hello Mark,\n\nUpdate for \'Youth VolleyballTournament 2026\': Event Status changed from Upcoming to Ongoing; Registration Status changed from Not Yet Open to Open; Schedule/Time updated (December 2, 2026, 9:00 AM - 9:08 PM at Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 9:08 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 13:04:24', NULL),
(135, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Application Approved: Youth VolleyballTournament 2026', 'Hello Mark Saludes,\n\nYour application status for \'Youth VolleyballTournament 2026\' has been updated to: Approved by the Milagroso Youth Event Registration Team.\n\nPlease arrive on time at the scheduled venue and keep an eye out for any further announcements from the organizing committee.', 'Sent', 0, NULL, '2026-12-02 13:05:25', NULL),
(136, NULL, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Verification Update - Action Required', 'After a careful review of your submission, we regret to share that your residency could not yet be verified against the official youth records of Barangay Milagroso. Please visit the Barangay Hall at your convenience with valid proof of residency so our team can assist you in completing your verification.', 'Sent', 0, NULL, '2026-12-02 13:36:02', NULL),
(137, NULL, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been thoughtfully reviewed and officially approved by our administration and organizing team. Your account is now active, so you can log in anytime and join upcoming community events and youth initiatives.', 'Sent', 0, NULL, '2026-12-02 13:37:05', NULL),
(138, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Your Official Certificate for Youth VolleyballTournament 2026 - Milagroso Youth', 'Hello Mark Saludes,\n\nCongratulations! Your official participation certificate for \'Youth VolleyballTournament 2026\' is now ready and uploaded to your Milagroso Youth Event Registration account.\n\nEvent: Youth VolleyballTournament 2026\nDate: December 2, 2026\nVenue: Milagroso Covered Court\n\nLog in to your youth portal and visit the Badges & Certificates section to view and download your PDF certificate.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 13:44:11', NULL),
(139, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Your Official Certificate for Youth VolleyballTournament 2026 - Milagroso Youth', 'Hello Mark Saludes,\n\nCongratulations! Your official participation certificate for \'Youth VolleyballTournament 2026\' is now ready and uploaded to your Milagroso Youth Event Registration account.\n\nEvent: Youth VolleyballTournament 2026\nDate: December 2, 2026\nVenue: Milagroso Covered Court\n\nLog in to your youth portal and visit the Badges & Certificates section to view and download your PDF certificate.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 13:45:23', NULL),
(140, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Your Official Certificate for Youth VolleyballTournament 2026 - Milagroso Youth', 'Hello Mark Saludes,\n\nCongratulations! Your official participation certificate for \'Youth VolleyballTournament 2026\' is now ready and uploaded to your Milagroso Youth Event Registration account.\n\nEvent: Youth VolleyballTournament 2026\nDate: December 2, 2026\nVenue: Milagroso Covered Court\n\nLog in to your youth portal and visit the Badges & Certificates section to view and download your PDF certificate.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 13:45:57', NULL),
(141, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Application Update (Declined): Youth VolleyballTournament 2026', 'Hello Mark Saludes,\n\nYour application status for \'Youth VolleyballTournament 2026\' has been updated to: Declined by the Milagroso Youth Event Registration Team.\n\nWe truly appreciate your enthusiasm to take part in our community initiatives and encourage you to apply for our upcoming youth events.', 'Sent', 0, NULL, '2026-12-02 13:46:58', NULL),
(142, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Registration Status Updated (Open): Youth VolleyballTournament 2026', 'Hello Mark,\n\nUpdate for \'Youth VolleyballTournament 2026\': Registration Status changed from Closed to Open.\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 11:10 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 13:47:56', NULL),
(143, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Application Approved: Youth VolleyballTournament 2026', 'Hello Mark Saludes,\n\nYour application status for \'Youth VolleyballTournament 2026\' has been updated to: Approved by the Milagroso Youth Event Registration Team.\n\nPlease arrive on time at the scheduled venue and keep an eye out for any further announcements from the organizing committee.', 'Sent', 0, NULL, '2026-12-02 13:51:56', NULL),
(144, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Application Update (Declined): Youth VolleyballTournament 2026', 'Hello Mark Saludes,\n\nYour application status for \'Youth VolleyballTournament 2026\' has been updated to: Declined by the Milagroso Youth Event Registration Team.\n\nWe truly appreciate your enthusiasm to take part in our community initiatives and encourage you to apply for our upcoming youth events.', 'Sent', 0, NULL, '2026-12-02 13:54:43', NULL),
(145, NULL, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Verification Approved - Milagroso Youth Portal', 'Your residency for Barangay Milagroso has been thoughtfully reviewed and officially approved by our administration and organizing team. Your account is now active, so you can log in anytime and join upcoming community events and youth initiatives.', 'Sent', 0, NULL, '2026-12-02 13:55:57', NULL),
(146, NULL, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Verification Update - Action Required', 'After a careful review of your submission, we regret to share that your residency could not yet be verified against the official youth records of Barangay Milagroso. Please visit the Barangay Hall at your convenience with valid proof of residency so our team can assist you in completing your verification.', 'Sent', 0, NULL, '2026-12-02 14:00:53', NULL),
(147, NULL, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Verification Update - Action Required', 'After a careful review of your submission, we regret to share that your residency could not yet be verified against the official youth records of Barangay Milagroso. Please visit the Barangay Hall at your convenience with valid proof of residency so our team can assist you in completing your verification.', 'Sent', 0, NULL, '2026-12-02 14:05:29', NULL),
(148, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Application Approved: Youth VolleyballTournament 2026', 'Hello Mark Saludes,\n\nYour application status for \'Youth VolleyballTournament 2026\' has been updated to: Approved by the Milagroso Youth Event Registration Team.\n\nPlease arrive on time at the scheduled venue and keep an eye out for any further announcements from the organizing committee.', 'Sent', 0, NULL, '2026-12-02 14:07:31', NULL),
(149, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Application Update (Declined): Youth VolleyballTournament 2026', 'Hello Mark Saludes,\n\nYour application status for \'Youth VolleyballTournament 2026\' has been updated to: Declined by the Milagroso Youth Event Registration Team.\n\nWe truly appreciate your enthusiasm to take part in our community initiatives and encourage you to apply for our upcoming youth events.', 'Sent', 0, NULL, '2026-12-02 14:08:07', NULL),
(150, NULL, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Update (Declined): Barangay Milagroso Youth Membership', 'Hello Jake Matiro,\n\nThank you for registering with the Milagroso Youth Event Registration System. After reviewing your residency details, our administrative team could not complete your residency approval at this time. Please visit the Barangay Milagroso Hall with a valid ID or proof of residency so our team can assist you.\n\nApplicant: Jake Matiro\nAddress: Purok 1, Milagroso\nDecision Status: Declined\n\nPlease visit the Barangay Milagroso Hall at your convenience with a valid ID or proof of residency so our team can assist you with your registration.\n\nWarm regards,\nJoel Saludes Jr. (System  Developer)\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:08:36', NULL),
(151, NULL, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Update (Declined): Barangay Milagroso Youth Membership', 'Hello Jake Matiro,\n\nThank you for registering with the Milagroso Youth Event Registration System. After reviewing your residency details, our administrative team could not complete your residency approval at this time. Please visit the Barangay Milagroso Hall with a valid ID or proof of residency so our team can assist you.\n\nApplicant: Jake Matiro\nAddress: Purok 1, Milagroso\nDecision Status: Declined\n\nPlease visit the Barangay Milagroso Hall at your convenience with a valid ID or proof of residency so our team can assist you with your registration.\n\nWarm regards,\nJoel Saludes Jr. (System  Developer)\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:08:53', NULL),
(152, NULL, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Update (Declined): Barangay Milagroso Youth Membership', 'Hello Jake Matiro,\n\nThank you for registering with the Milagroso Youth Event Registration System. After reviewing your residency details, our administrative team could not complete your residency approval at this time. Please visit the Barangay Milagroso Hall with a valid ID or proof of residency so our team can assist you.\n\nApplicant: Jake Matiro\nAddress: Purok 1, Milagroso\nDecision Status: Declined\n\nPlease visit the Barangay Milagroso Hall at your convenience with a valid ID or proof of residency so our team can assist you with your registration.\n\nWarm regards,\nJoel Saludes Jr. (System  Developer)\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:10:47', NULL),
(153, NULL, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Update (Declined): Barangay Milagroso Youth Membership', 'Hello Jake Matiro,\n\nThank you for registering with the Milagroso Youth Event Registration System. After reviewing your residency details, our administrative team could not complete your residency approval at this time. Please visit the Barangay Milagroso Hall with a valid ID or proof of residency so our team can assist you.\n\nApplicant: Jake Matiro\nAddress: Purok 1, Milagroso\nDecision Status: Declined\n\nPlease visit the Barangay Milagroso Hall at your convenience with a valid ID or proof of residency so our team can assist you with your registration.\n\nWarm regards,\nJoel Saludes Jr. (System  Developer)\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:12:23', NULL),
(154, NULL, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Update (Declined): Barangay Milagroso Youth Membership', 'Hello Jake Matiro,\n\nThank you for registering with the Milagroso Youth Event Registration System. After reviewing your residency details, our administrative team could not complete your residency approval at this time. Please visit the Barangay Milagroso Hall with a valid ID or proof of residency so our team can assist you.\n\nApplicant: Jake Matiro\nAddress: Purok 1, Milagroso\nDecision Status: Declined\n\nPlease visit the Barangay Milagroso Hall at your convenience with a valid ID or proof of residency so our team can assist you with your registration.\n\nWarm regards,\nJoel Saludes Jr. (System  Developer)\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:13:01', NULL),
(155, NULL, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Approved: Barangay Milagroso Youth Membership', 'Hello Jake Matiro,\n\nYour residency registration for Barangay Milagroso has been reviewed and approved by the Sangguniang Kabataan administration. Your youth account is now active, and you can log in anytime to browse upcoming youth programs and register for community events.\n\nApplicant: Jake Matiro\nAddress: Purok 1, Milagroso\nDecision Status: Approved\n\nYou can now sign in using your registered email address (jakematiro@gmail.com) to browse open events and submit applications.\n\nWarm regards,\nJoel Saludes Jr. (System  Developer)\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:13:20', NULL),
(156, 22, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Update (Declined): Milagroso Youth Event Registration System', 'Hello Jake Matiro,\n\nThank you for registering with Milagroso Youth Event Registration System. After reviewing your residency details, our team could not complete your residency approval at this time. Please visit the Barangay Milagroso Hall with a valid ID or proof of residency so our team can assist you with your registration.\n\nApplicant: Jake Matiro\nAddress: Purok 1, Milagroso\nDecision Status: Declined\n\nPlease visit the Barangay Milagroso Hall at your convenience with a valid ID or proof of residency so our team can assist you with your registration.\n\nWarm regards,\nMilagroso Youth Event Registration System', 'Sent', 0, NULL, '2026-12-02 14:18:54', NULL),
(157, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Application Approved: Youth VolleyballTournament 2026', 'Hello Mark Saludes,\n\nYour application status for \'Youth VolleyballTournament 2026\' has been updated to: Approved by the Milagroso Youth Event Registration Team.\n\nPlease arrive on time at the scheduled venue and keep an eye out for any further announcements from the organizing committee.', 'Sent', 0, NULL, '2026-12-02 14:20:22', NULL),
(158, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Application Update (Declined): Youth VolleyballTournament 2026', 'Hello Mark Saludes,\n\nYour application status for \'Youth VolleyballTournament 2026\' has been updated to: Declined by the Milagroso Youth Event Registration Team.\n\nWe truly appreciate your enthusiasm to take part in our community initiatives and encourage you to apply for our upcoming youth events.', 'Sent', 0, NULL, '2026-12-02 14:23:03', NULL),
(159, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Registration Update: Youth VolleyballTournament 2026', 'Hello Mark Saludes,\n\nEvent: Youth VolleyballTournament 2026\nStatus: Declined\n\nYour application for Youth VolleyballTournament 2026 was marked as DECLINED for this event schedule as available slots were filled or criteria were not met.\nYou are welcome to submit an application for future activities organized by our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:24:17', NULL),
(160, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Registration Approved: Youth VolleyballTournament 2026', 'Hello Mark Saludes,\n\nEvent: Youth VolleyballTournament 2026\nStatus: Approved\n\nYour application for Youth VolleyballTournament 2026 has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on time at the scheduled venue and check for any updates from our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:24:34', NULL),
(161, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Table Tennis 2026', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso Table Tennis 2026.\n\nDate: December 2, 2026\nTime: 10:27 PM - 10:32 PM\nVenue: Milagroso Covered Court\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 2, 2026 10:28 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-02 14:27:24', NULL),
(162, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Registration Update: Milagroso Table Tennis 2026', 'Hello Mark Saludes,\n\nEvent: Milagroso Table Tennis 2026\nStatus: Declined\n\nYour application for Milagroso Table Tennis 2026 was marked as DECLINED for this event schedule as available slots were filled or criteria were not met.\nYou are welcome to submit an application for future activities organized by our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:28:27', NULL),
(163, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Registration Approved: Milagroso Table Tennis 2026', 'Hello Mark Saludes,\n\nEvent: Milagroso Table Tennis 2026\nStatus: Approved\n\nYour application for Milagroso Table Tennis 2026 has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on time at the scheduled venue and check for any updates from our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:29:00', NULL),
(164, 22, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Announcement', 'Residency Approved: Milagroso Youth Event Registration System', 'Hello Jake Matiro,\n\nYour residency registration for Barangay Milagroso has been reviewed and approved by Milagroso Youth Event Registration System. Your youth account is now active, and you can log in anytime to browse upcoming youth programs and register for community events.\n\nApplicant: Jake Matiro\nAddress: Purok 1, Milagroso\nDecision Status: Approved\n\nYou can now sign in using your registered email address (jakematiro@gmail.com) to browse open events and submit applications.\n\nWarm regards,\nMilagroso Youth Event Registration System', 'Sent', 0, NULL, '2026-12-02 14:30:03', NULL),
(165, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Ongoing): Youth VolleyballTournament 2026', 'Hello Mark,\n\nUpdate for \'Youth VolleyballTournament 2026\': Event Status changed from Completed to Ongoing; Registration Status changed from Closed to Open; Schedule/Time updated (December 2, 2026, 9:00 AM - 10:50 PM at Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 10:50 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 14:42:09', NULL),
(166, 22, NULL, NULL, NULL, 'jakematiro@gmail.com', '', 'Event Status Update (Ongoing): Youth VolleyballTournament 2026', 'Hello Jake,\n\nUpdate for \'Youth VolleyballTournament 2026\': Event Status changed from Completed to Ongoing; Registration Status changed from Closed to Open; Schedule/Time updated (December 2, 2026, 9:00 AM - 10:50 PM at Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 10:50 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 14:42:12', NULL),
(167, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Registration Status Updated (Open): Youth VolleyballTournament 2026', 'Hello Mark,\n\nUpdate for \'Youth VolleyballTournament 2026\': Registration Status changed from Closed to Open.\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 10:50 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 14:43:52', NULL),
(168, 22, NULL, NULL, NULL, 'jakematiro@gmail.com', '', 'Registration Status Updated (Open): Youth VolleyballTournament 2026', 'Hello Jake,\n\nUpdate for \'Youth VolleyballTournament 2026\': Registration Status changed from Closed to Open.\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 10:50 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 14:43:56', NULL),
(169, 22, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Application Approved', 'Event Registration Approved: Youth VolleyballTournament 2026', 'Hello Jake Matiro,\n\nEvent: Youth VolleyballTournament 2026\nStatus: Approved\n\nYour application for Youth VolleyballTournament 2026 has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on time at the scheduled venue and check for any updates from our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:50:00', NULL),
(170, 22, NULL, NULL, NULL, 'jakematiro@gmail.com', '', 'Event Status Update (Ongoing): Youth VolleyballTournament 2026', 'Hello Jake,\n\nUpdate for \'Youth VolleyballTournament 2026\': Event Status changed from Completed to Ongoing; Registration Status changed from Closed to Open; Schedule/Time updated (December 2, 2026, 9:00 AM - 10:55 PM at Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 10:55 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 14:52:16', NULL),
(171, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Ongoing): Youth VolleyballTournament 2026', 'Hello Mark,\n\nUpdate for \'Youth VolleyballTournament 2026\': Event Status changed from Completed to Ongoing; Registration Status changed from Closed to Open; Schedule/Time updated (December 2, 2026, 9:00 AM - 10:55 PM at Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 10:55 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 14:52:20', NULL),
(172, 22, NULL, NULL, NULL, 'jakematiro@gmail.com', '', 'Event Status Update (Ongoing): Youth VolleyballTournament 2026', 'Hello Jake,\n\nUpdate for \'Youth VolleyballTournament 2026\': Event Status changed from Completed to Ongoing; Registration Status changed from Closed to Open; Schedule/Time updated (December 2, 2026, 9:00 AM - 11:05 PM at Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 11:05 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 14:57:47', NULL),
(173, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Ongoing): Youth VolleyballTournament 2026', 'Hello Mark,\n\nUpdate for \'Youth VolleyballTournament 2026\': Event Status changed from Completed to Ongoing; Registration Status changed from Closed to Open; Schedule/Time updated (December 2, 2026, 9:00 AM - 11:05 PM at Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 11:05 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 14:57:51', NULL),
(174, 22, NULL, NULL, NULL, 'jakematiro@gmail.com', 'Application Declined', 'Event Registration Update: Youth VolleyballTournament 2026', 'Hello Jake Matiro,\n\nEvent: Youth VolleyballTournament 2026\nStatus: Declined\n\nYour application for Youth VolleyballTournament 2026 was marked as DECLINED for this event schedule as available slots were filled or criteria were not met.\nYou are welcome to submit an application for future activities organized by our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 14:58:26', NULL),
(175, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Ongoing): Youth VolleyballTournament 2026', 'Hello Mark,\n\nUpdate for \'Youth VolleyballTournament 2026\': Registration Status changed from Closed to Open; Schedule/Time updated (December 2, 2026, 9:00 AM - 11:08 PM at Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 11:08 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 15:05:28', NULL),
(176, 22, NULL, NULL, NULL, 'jakematiro@gmail.com', '', 'Event Status Update (Ongoing): Youth VolleyballTournament 2026', 'Hello Jake,\n\nUpdate for \'Youth VolleyballTournament 2026\': Registration Status changed from Closed to Open; Schedule/Time updated (December 2, 2026, 9:00 AM - 11:08 PM at Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 11:08 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 15:05:32', NULL),
(177, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Ongoing): Youth VolleyballTournament 2026', 'Hello Mark,\n\nUpdate for \'Youth VolleyballTournament 2026\': Schedule/Time updated (December 2, 2026, 9:00 AM - 11:07 PM at Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Closed\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 11:07 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-02 15:07:11', NULL),
(178, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Registration Update: Milagroso Table Tennis 2026', 'Hello Mark Saludes,\n\nEvent: Milagroso Table Tennis 2026\nStatus: Declined\n\nYour application for Milagroso Table Tennis 2026 was marked as DECLINED for this event schedule as available slots were filled or criteria were not met.\nYou are welcome to submit an application for future activities organized by our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 15:08:20', NULL),
(179, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Registration Approved: Milagroso Table Tennis 2026', 'Hello Mark Saludes,\n\nEvent: Milagroso Table Tennis 2026\nStatus: Approved\n\nYour application for Milagroso Table Tennis 2026 has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on time at the scheduled venue and check for any updates from our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 15:09:17', NULL),
(180, 18, 31, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Quiz Bee 2026: History, Science & Current Affairs', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso Youth Quiz Bee 2026: History, Science & Current Affairs.\n\nDate: December 4, 2026\nTime: 8:30 AM - 11:59 AM\nVenue: Milagroso Covered Court\nFormat & Age: Team-Based · Ages 12-18\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 3, 2026 11:59 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-02 15:12:40', NULL),
(181, 22, 31, NULL, NULL, 'jakematiro@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Quiz Bee 2026: History, Science & Current Affairs', 'Hello, Jake Matiro!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso Youth Quiz Bee 2026: History, Science & Current Affairs.\n\nDate: December 4, 2026\nTime: 8:30 AM - 11:59 AM\nVenue: Milagroso Covered Court\nFormat & Age: Team-Based · Ages 12-18\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 3, 2026 11:59 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-02 15:12:44', NULL),
(182, 22, 31, 47, NULL, 'jakematiro@gmail.com', 'Application Approved', 'Event Registration Approved: Milagroso Youth Quiz Bee 2026: History, Science & Current Affairs', 'Hello Jake Matiro,\n\nEvent: Milagroso Youth Quiz Bee 2026: History, Science & Current Affairs\nStatus: Approved\n\nYour application for Milagroso Youth Quiz Bee 2026: History, Science &amp; Current Affairs has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on time at the scheduled venue and check for any updates from our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-02 15:20:13', NULL),
(183, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso History, Science & Current Affairs', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso History, Science & Current Affairs.\n\nDate: December 6, 2026\nTime: 8:38 AM - 10:40 AM\nVenue: Milagroso Covered Court\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 5, 2026 8:59 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-05 12:37:55', NULL),
(184, 22, NULL, NULL, NULL, 'jakematiro@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso History, Science & Current Affairs', 'Hello, Jake Matiro!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso History, Science & Current Affairs.\n\nDate: December 6, 2026\nTime: 8:38 AM - 10:40 AM\nVenue: Milagroso Covered Court\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 5, 2026 8:59 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-05 12:37:59', NULL),
(185, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso History, Science & Current Affairs', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso History, Science & Current Affairs.\n\nDate: December 6, 2026\nTime: 8:31 AM - 11:34 PM\nVenue: Milagroso Covered Court\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 5, 2026 9:38 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-05 13:33:00', NULL),
(186, 22, NULL, NULL, NULL, 'jakematiro@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso History, Science & Current Affairs', 'Hello, Jake Matiro!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso History, Science & Current Affairs.\n\nDate: December 6, 2026\nTime: 8:31 AM - 11:34 PM\nVenue: Milagroso Covered Court\nFormat & Age: Individual · Ages 12-30\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 5, 2026 9:38 PM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-05 13:33:05', NULL),
(187, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Registration Update: Milagroso History, Science & Current Affairs', 'Hello Mark Saludes,\n\nEvent: Milagroso History, Science & Current Affairs\nStatus: Declined\n\nYour application for Milagroso History, Science &amp; Current Affairs was marked as DECLINED for this event schedule as available slots were filled or criteria were not met.\nYou are welcome to submit an application for future activities organized by our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-05 13:35:33', NULL),
(188, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Registration Approved: Milagroso History, Science & Current Affairs', 'Hello Mark Saludes,\n\nEvent: Milagroso History, Science & Current Affairs\nStatus: Approved\n\nYour application for Milagroso History, Science &amp; Current Affairs has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on time at the scheduled venue and check for any updates from our team.\nAdd to Google Calendar: https://calendar.google.com/calendar/render?action=TEMPLATE&text=Milagroso%20History%2C%20Science%20%26%20Current%20Affairs&dates=20261206T003100Z%2F20261206T153400Z&details=Fast-paced%20barangay%20quiz%20bee%20testing%20local%20history%2C%20general%20knowledge%2C%20and%20logical%20problem-solving%20for%20Milagroso%20youth.%0A%0AOrganizer%3A%20Milagroso%20Youth%20Council%0A%0ADress%20Code%3A%20Casual%20%2F%20Comfortable%0A%0AWhat%20to%20Bring%3A%20Valid%20ID%2C%20Water%20Bottle%0A%0AReminder%3A%20Event%20scheduled%20in%20Barangay%20Milagroso%2C%20Sogod%2C%20Southern%20Leyte.&location=Milagroso%20Covered%20Court&ctz=Asia%2FManila\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-05 13:35:59', NULL),
(189, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Registration Update: Milagroso History, Science & Current Affairs', 'Hello Mark Saludes,\n\nEvent: Milagroso History, Science & Current Affairs\nStatus: Declined\n\nYour application for Milagroso History, Science &amp; Current Affairs was marked as DECLINED for this event schedule as available slots were filled or criteria were not met.\nYou are welcome to submit an application for future activities organized by our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-05 13:44:07', NULL),
(190, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Registration Approved: Milagroso History, Science & Current Affairs', 'Hello Mark Saludes,\n\nEvent: Milagroso History, Science & Current Affairs\nStatus: Approved\n\nYour application for Milagroso History, Science &amp; Current Affairs has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on time at the scheduled venue and check for any updates from our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-05 13:45:51', NULL),
(191, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Registration Update: Milagroso History, Science & Current Affairs', 'Hello Mark Saludes,\n\nEvent: Milagroso History, Science & Current Affairs\nStatus: Declined\n\nYour application for Milagroso History, Science &amp; Current Affairs was marked as DECLINED for this event schedule as available slots were filled or criteria were not met.\nYou are welcome to submit an application for future activities organized by our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-05 13:46:23', NULL),
(192, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Registration Update: Milagroso History, Science & Current Affairs', 'Hello Mark Saludes,\n\nEvent: Milagroso History, Science & Current Affairs\nStatus: Declined\n\nYour application for Milagroso History, Science &amp; Current Affairs was marked as DECLINED for this event schedule as available slots were filled or criteria were not met.\nYou are welcome to submit an application for future activities organized by our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-05 13:47:23', NULL),
(193, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Registration Approved: Milagroso History, Science & Current Affairs', 'Hello Mark Saludes,\n\nEvent: Milagroso History, Science & Current Affairs\nStatus: Approved\n\nYour application for Milagroso History, Science &amp; Current Affairs has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on time at the scheduled venue and check for any updates from our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-05 13:47:34', NULL),
(194, 18, NULL, NULL, NULL, 'matiromark@gmail.com', '', 'Event Status Update (Ongoing): Milagroso History, Science & Current Affairs', 'Hello Mark,\n\nUpdate for \'Milagroso History, Science & Current Affairs\': Event Status changed from Upcoming to Ongoing; Schedule/Time updated (December 5, 2026, 8:31 AM - 10:00 PM at Milagroso Covered Court).\n\nEvent Status: Ongoing\nRegistration Status: Closed\nDate: December 5, 2026\nTime (PHT): 8:31 AM - 10:00 PM\nVenue: Milagroso Covered Court\n\nPlease check your notifications or dashboard for any further announcements.', 'Sent', 0, NULL, '2026-12-05 13:48:27', NULL),
(195, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Declined', 'Event Registration Update: Milagroso Youth Digital & Research Innovation Workshop', 'Hello Mark Saludes,\n\nEvent: Milagroso Youth Digital & Research Innovation Workshop\nStatus: Declined\n\nYour application for Milagroso Youth Digital &amp; Research Innovation Workshop was marked as DECLINED for this event schedule as available slots were filled or criteria were not met.\nYou are welcome to submit an application for future activities organized by our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-05 15:44:44', NULL),
(196, 18, NULL, NULL, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Registration Approved: Milagroso Youth Digital & Research Innovation Workshop', 'Hello Mark Saludes,\n\nEvent: Milagroso Youth Digital & Research Innovation Workshop\nStatus: Approved\n\nYour application for Milagroso Youth Digital &amp; Research Innovation Workshop has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on time at the scheduled venue and check for any updates from our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-05 15:44:53', NULL),
(197, 18, 34, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Digital & Research Innovation Workshop', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso Youth Digital & Research Innovation Workshop.\n\nDate: December 6, 2026\nTime: 7:00 AM - 9:00 AM\nVenue: Milagroso Covered Court\nFormat & Age: Individual · Ages 12-18\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 6, 2026 5:00 AM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-05 15:55:48', NULL),
(198, 22, 34, NULL, NULL, 'jakematiro@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Digital & Research Innovation Workshop', 'Hello, Jake Matiro!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso Youth Digital & Research Innovation Workshop.\n\nDate: December 6, 2026\nTime: 7:00 AM - 9:00 AM\nVenue: Milagroso Covered Court\nFormat & Age: Individual · Ages 12-18\nDress Code: Casual / Comfortable\nWhat to Bring: Valid ID, Water Bottle\nRegistration Deadline: December 6, 2026 5:00 AM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-05 15:55:52', NULL),
(199, 18, 34, 49, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Registration Approved: Milagroso Youth Digital & Research Innovation Workshop', 'Hello Mark Saludes,\n\nEvent: Milagroso Youth Digital & Research Innovation Workshop\nStatus: Approved\n\nYour application for Milagroso Youth Digital &amp; Research Innovation Workshop has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on time at the scheduled venue and check for any updates from our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-05 16:01:34', NULL),
(200, 18, 35, NULL, NULL, 'matiromark@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Leadership & Skills Bootcamp 2026', 'Hello, Mark Saludes!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso Youth Leadership & Skills Bootcamp 2026.\n\nDate: December 11, 2026\nTime: 8:00 AM - 11:59 AM\nVenue: Barangay Milagroso Covered Court\nFormat & Age: Individual · Ages 12-24\nDress Code: Casual / Comfortable (Athletic or camp-friendly wear)\nWhat to Bring: Notebook, Pen, Water Bottle, Valid ID\nRegistration Deadline: December 10, 2026 7:20 AM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-09 09:13:38', NULL),
(201, 22, 35, NULL, NULL, 'jakematiro@gmail.com', 'New Event', 'Official Invitation: New Community Event - Milagroso Youth Leadership & Skills Bootcamp 2026', 'Hello, Jake Matiro!\n\nThe Milagroso Youth Council warmly invites you to join our upcoming youth event: Milagroso Youth Leadership & Skills Bootcamp 2026.\n\nDate: December 11, 2026\nTime: 8:00 AM - 11:59 AM\nVenue: Barangay Milagroso Covered Court\nFormat & Age: Individual · Ages 12-24\nDress Code: Casual / Comfortable (Athletic or camp-friendly wear)\nWhat to Bring: Notebook, Pen, Water Bottle, Valid ID\nRegistration Deadline: December 10, 2026 7:20 AM\n\nLog in to your portal to reserve your slot.', 'Sent', 0, NULL, '2026-12-09 09:13:43', NULL),
(202, 18, 35, 50, NULL, 'matiromark@gmail.com', 'Application Approved', 'Event Registration Approved: Milagroso Youth Leadership & Skills Bootcamp 2026', 'Hello Mark Saludes,\n\nEvent: Milagroso Youth Leadership & Skills Bootcamp 2026\nStatus: Approved\n\nYour application for Milagroso Youth Leadership &amp; Skills Bootcamp 2026 has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on time at the scheduled venue and check for any updates from our team.\n\nWarm regards,\nMilagroso Youth Event Registration Team', 'Sent', 0, NULL, '2026-12-09 09:18:11', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `evaluation_questions`
--

CREATE TABLE `evaluation_questions` (
  `question_id` int(11) NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `question_text` text NOT NULL,
  `question_type` enum('star_rating','yes_no','text_comment') NOT NULL DEFAULT 'star_rating',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `evaluation_questions`
--

INSERT INTO `evaluation_questions` (`question_id`, `event_id`, `question_text`, `question_type`, `is_active`, `created_at`) VALUES
(23, 31, 'Was the event well-organized, clear, and easy to follow?', 'yes_no', 1, '2026-12-02 15:12:35'),
(24, 31, 'Were the venue, schedule, and event materials appropriate for the activity?', 'yes_no', 1, '2026-12-02 15:12:35'),
(25, 31, 'How relevant and engaging was this event to your interests and needs?', 'star_rating', 1, '2026-12-02 15:12:35'),
(26, 31, 'How would you rate the overall facilitation and event experience?', 'star_rating', 1, '2026-12-02 15:12:35'),
(27, 31, 'What part of the event stood out most, and what could be improved?', 'text_comment', 1, '2026-12-02 15:12:35'),
(38, 34, 'Was the event well-organized, clear, and easy to follow?', 'yes_no', 1, '2026-12-05 15:55:44'),
(39, 34, 'Were the venue, schedule, and event materials appropriate for the activity?', 'yes_no', 1, '2026-12-05 15:55:44'),
(40, 34, 'How relevant and engaging was this event to your interests and needs?', 'star_rating', 1, '2026-12-05 15:55:44'),
(41, 34, 'How would you rate the overall facilitation and event experience?', 'star_rating', 1, '2026-12-05 15:55:44'),
(42, 34, 'What part of the event stood out most, and what could be improved?', 'text_comment', 1, '2026-12-05 15:55:44'),
(43, 35, 'Was the event well-organized, clear, and easy to follow?', 'yes_no', 1, '2026-12-09 09:13:33'),
(44, 35, 'Were the venue, schedule, and event materials appropriate for the activity?', 'yes_no', 1, '2026-12-09 09:13:33'),
(45, 35, 'How relevant and engaging was this event to your interests and needs?', 'star_rating', 1, '2026-12-09 09:13:33'),
(46, 35, 'How would you rate the overall facilitation and event experience?', 'star_rating', 1, '2026-12-09 09:13:33'),
(47, 35, 'What part of the event stood out most, and what could be improved?', 'text_comment', 1, '2026-12-09 09:13:33');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `event_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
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
  `minimum_age` int(10) UNSIGNED DEFAULT NULL,
  `maximum_age` int(10) UNSIGNED DEFAULT NULL,
  `dress_code` varchar(255) DEFAULT NULL,
  `what_to_bring` text DEFAULT NULL,
  `additional_information` text DEFAULT NULL,
  `registration_start` datetime NOT NULL,
  `registration_deadline` datetime NOT NULL,
  `maximum_participants` int(10) UNSIGNED NOT NULL,
  `participation_type` varchar(50) NOT NULL DEFAULT 'Individual',
  `registration_method` enum('Requires Approval','Instant Registration') NOT NULL DEFAULT 'Requires Approval',
  `team_creation_method` enum('Not Applicable','Admin Assigns') NOT NULL DEFAULT 'Not Applicable',
  `number_of_teams` int(10) UNSIGNED DEFAULT NULL,
  `minimum_team_members` int(10) UNSIGNED DEFAULT NULL,
  `maximum_team_members` int(10) UNSIGNED DEFAULT NULL,
  `team_leader_required` tinyint(1) NOT NULL DEFAULT 0,
  `registration_status` enum('Not Yet Open','Open','Full','Closed') NOT NULL DEFAULT 'Not Yet Open',
  `event_status` enum('Upcoming','Ongoing','Completed','Cancelled') NOT NULL DEFAULT 'Upcoming',
  `cancellation_reason` text DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `organizer` varchar(255) DEFAULT 'Milagroso Youth Council',
  `age_requirement` varchar(100) DEFAULT '12 – 30 years old',
  `certificate_pdf` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`event_id`, `category_id`, `event_title`, `short_description`, `event_description`, `event_image`, `event_date`, `start_time`, `end_time`, `location`, `organizer_name`, `contact_person`, `contact_number`, `minimum_age`, `maximum_age`, `dress_code`, `what_to_bring`, `additional_information`, `registration_start`, `registration_deadline`, `maximum_participants`, `participation_type`, `registration_method`, `team_creation_method`, `number_of_teams`, `minimum_team_members`, `maximum_team_members`, `team_leader_required`, `registration_status`, `event_status`, `cancellation_reason`, `is_published`, `published_at`, `created_by`, `created_at`, `updated_at`, `organizer`, `age_requirement`, `certificate_pdf`) VALUES
(7, 1, 'Youth Basketball Cup 2026', 'An inter-barangay team basketball tournament for local youth development.', 'Join us for the annual Youth Basketball Cup! Gather your teammates, showcase your sportsmanship, and compete for the championship trophy. Team rosters must be fully organized before the event kickoff.', 'uploads/events/1788145568_OIP.jfif', '2026-09-27', '08:03:00', '21:50:00', 'Milagroso Covered Court', 'Milagroso Youth Council', 'SK Chairperson 0934345454', NULL, 12, 25, 'Casual / Comfortable', 'Valid ID, Water Bottle', NULL, '2026-09-27 11:04:00', '2026-09-30 23:04:00', 20, 'Team-Based', 'Requires Approval', 'Not Applicable', NULL, NULL, NULL, 0, 'Closed', 'Completed', NULL, 1, '2026-08-31 11:06:08', 1, '2026-08-31 03:06:08', '2026-12-02 05:03:17', 'Milagroso Youth Council', '12 – 30 years old', NULL),
(31, 4, 'Milagroso Youth Quiz Bee 2026: History, Science & Current Affairs', 'Fast-paced barangay quiz bee testing local history, general knowledge, and logical problem-solving for Milagroso youth.', 'Join the Milagroso Youth Quiz Bee 2026 at the Milagroso Covered Court! Open to youth residents of Barangay Milagroso, this three-round academic challenge (Easy, Average, and Clincher) covers Southern Leyte and Philippine history, science and technology, civic awareness, and current events. Top finishers will receive certificates, medals, and cash/gift prizes from the organizers.', 'uploads/events/1796224355_Illustrated_Filipino_Quiz_Bee_1.jpg', '2026-12-04', '08:30:00', '11:59:00', 'Milagroso Covered Court', 'Milagroso Youth Council', 'SK Chairperson', NULL, 12, 18, 'Casual / Comfortable', 'Valid ID, Water Bottle', NULL, '2026-12-02 23:15:00', '2026-12-03 23:59:00', 30, 'Team-Based', 'Requires Approval', 'Not Applicable', NULL, NULL, NULL, 0, 'Closed', 'Completed', NULL, 1, '2026-12-02 23:12:35', 1, '2026-12-02 15:12:35', '2026-12-05 12:36:37', 'Milagroso Youth Council', '12 – 30 years old', NULL),
(34, 2, 'Milagroso Youth Digital & Research Innovation Workshop', 'Hands-on barangay workshop for youth in Barangay Milagroso covering digital tools, basic research habits, and practical application for community solutions.', 'A focused youth session designed to help participants build practical digital skills, organize research ideas, and collaborate on useful solutions for Barangay Milagroso, Sogod, Southern Leyte. Participants will take part in guided mini-activities, group brainstorming, and a short wrap-up feedback session.', 'uploads/events/1796486143_Gemini_Generated_Image_cyjwo2cyjwo2cyjw.jfif', '2026-12-06', '07:00:00', '09:00:00', 'Milagroso Covered Court', 'Milagroso Youth Council', 'SK Chairperson', NULL, 12, 18, 'Casual / Comfortable', 'Valid ID, Water Bottle', NULL, '2026-12-06 00:00:00', '2026-12-06 05:00:00', 5, 'Individual', 'Requires Approval', 'Not Applicable', NULL, NULL, NULL, 0, 'Closed', 'Completed', NULL, 1, '2026-12-05 23:55:44', 1, '2026-12-05 15:55:44', '2026-12-09 09:10:11', 'Milagroso Youth Council', '12 – 30 years old', NULL),
(35, 2, 'Milagroso Youth Leadership & Skills Bootcamp 2026', 'An interactive half-day camp for Barangay Milagroso youth on team building, basic leadership skills, public speaking, and community project planning.', 'Unlock your potential and make an impact! This high-energy, interactive morning camp is designed to foster teamwork, self-confidence, and community leadership among youth residents of Barangay Milagroso, Sogod, Southern Leyte. Participants will engage in dynamic team challenges, collaborative brainstorming, and public speaking exercises. Free snacks, learning materials, attendance badges, and downloadable certificates will be provided to all attendees. Slots are limited register early!', 'uploads/events/1796807613_Gemini_Generated_Image_9pz9689pz9689pz9.jpeg', '2026-12-11', '08:00:00', '11:59:00', 'Barangay Milagroso Covered Court', 'Milagroso Youth Council', 'SK Chairperson', NULL, 12, 24, 'Casual / Comfortable (Athletic or camp-friendly wear)', 'Notebook, Pen, Water Bottle, Valid ID', NULL, '2026-12-09 17:16:00', '2026-12-10 07:20:00', 50, 'Individual', 'Requires Approval', 'Not Applicable', NULL, NULL, NULL, 0, 'Open', 'Upcoming', NULL, 1, '2026-12-09 17:13:33', 1, '2026-12-09 09:13:33', '2026-12-09 09:16:07', 'Milagroso Youth Council', '12 – 30 years old', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `event_applications`
--

CREATE TABLE `event_applications` (
  `application_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `application_status` enum('Pending','Approved','Declined','Cancelled') NOT NULL DEFAULT 'Pending',
  `application_message` text DEFAULT NULL,
  `emergency_contact_name` varchar(150) DEFAULT NULL,
  `emergency_contact_number` varchar(20) DEFAULT NULL,
  `shirt_size` enum('XS','S','M','L','XL','XXL','Not Applicable') DEFAULT NULL,
  `joined_event_before` enum('Yes','No') DEFAULT NULL,
  `reason_for_joining` text DEFAULT NULL,
  `terms_agreed` tinyint(1) NOT NULL DEFAULT 1,
  `decline_reason` text DEFAULT NULL,
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cancelled_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `added_to_calendar` tinyint(1) NOT NULL DEFAULT 0,
  `added_to_calendar_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event_applications`
--

INSERT INTO `event_applications` (`application_id`, `event_id`, `user_id`, `application_status`, `application_message`, `emergency_contact_name`, `emergency_contact_number`, `shirt_size`, `joined_event_before`, `reason_for_joining`, `terms_agreed`, `decline_reason`, `reviewed_by`, `reviewed_at`, `applied_at`, `cancelled_at`, `updated_at`, `added_to_calendar`, `added_to_calendar_at`) VALUES
(47, 31, 22, 'Approved', NULL, 'Melre Matiro', '09834574574', 'Not Applicable', 'Yes', '', 1, NULL, 1, '2026-12-02 23:20:09', '2026-12-02 15:20:00', NULL, '2026-12-02 15:20:09', 0, NULL),
(49, 34, 18, 'Approved', NULL, 'Jessa', '09834574574', 'M', 'No', '', 1, NULL, 1, '2026-12-06 00:01:28', '2026-12-05 16:01:10', NULL, '2026-12-05 16:02:18', 1, '2026-12-06 00:02:18'),
(50, 35, 18, 'Approved', NULL, 'Karl Saludes', '09834574556', 'M', 'Yes', '', 1, NULL, 1, '2026-12-09 17:18:06', '2026-12-09 09:17:50', NULL, '2026-12-09 09:18:06', 0, NULL);

-- --------------------------------------------------------

--
-- Stand-in structure for view `event_application_summary`
-- (See below for the actual view)
--
CREATE TABLE `event_application_summary` (
`event_id` int(10) unsigned
,`event_title` varchar(200)
,`maximum_participants` int(10) unsigned
,`total_applications` bigint(21)
,`pending_applications` decimal(22,0)
,`approved_applications` decimal(22,0)
,`declined_applications` decimal(22,0)
,`cancelled_applications` decimal(22,0)
,`remaining_slots` decimal(23,0)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `event_attendance_summary`
-- (See below for the actual view)
--
CREATE TABLE `event_attendance_summary` (
`event_id` int(10) unsigned
,`event_title` varchar(200)
,`total_present` decimal(22,0)
,`total_absent` decimal(22,0)
,`not_recorded` decimal(22,0)
);

-- --------------------------------------------------------

--
-- Table structure for table `event_categories`
--

CREATE TABLE `event_categories` (
  `category_id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event_categories`
--

INSERT INTO `event_categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`) VALUES
(1, 'Sports', 'Sports, tournaments and physical activities', 1, '2026-08-22 08:10:12'),
(2, 'Seminar', 'Seminars and workshops', 1, '2026-08-22 08:10:12'),
(3, 'Community Service', 'Community and volunteer activities', 1, '2026-08-22 08:10:12'),
(4, 'Education', 'Educational programs and activities', 1, '2026-08-22 08:10:12'),
(5, 'Leadership', 'Leadership activities and programs', 1, '2026-08-22 08:10:12'),
(6, 'Environment', 'Environmental activities', 1, '2026-08-22 08:10:12'),
(7, 'Youth Development', 'Youth development programs', 1, '2026-08-22 08:10:12'),
(8, 'Others', 'Other youth activities', 1, '2026-08-22 08:10:12');

-- --------------------------------------------------------

--
-- Table structure for table `event_evaluations`
--

CREATE TABLE `event_evaluations` (
  `evaluation_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `overall_rating` int(11) DEFAULT 5,
  `recommendations` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `event_evaluations`
--

INSERT INTO `event_evaluations` (`evaluation_id`, `event_id`, `user_id`, `overall_rating`, `recommendations`, `submitted_at`) VALUES
(1, 7, 15, 5, '', '2026-09-28 13:01:36'),
(2, 10, 15, 4, 'Professional Host', '2026-09-28 15:04:10'),
(3, 13, 18, 4, 'None', '2026-11-28 15:58:35'),
(4, 14, 18, 5, 'Sharing bracket schedules and event reminders a day ahead, along with keeping check-in lines organized, would make future activities even smoother.', '2026-12-02 05:29:54'),
(5, 25, 18, 5, 'None', '2026-12-02 11:46:03'),
(6, 29, 18, 5, 'None', '2026-12-02 13:07:03'),
(9, 33, 18, 5, 'jghj', '2026-12-05 14:16:36');

-- --------------------------------------------------------

--
-- Table structure for table `event_evaluation_answers`
--

CREATE TABLE `event_evaluation_answers` (
  `answer_id` int(11) NOT NULL,
  `evaluation_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `rating_value` int(11) DEFAULT NULL,
  `yes_no_value` varchar(3) DEFAULT NULL,
  `text_answer` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `event_highlights`
--

CREATE TABLE `event_highlights` (
  `highlight_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `highlight_text` varchar(255) NOT NULL,
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `event_reminders`
--

CREATE TABLE `event_reminders` (
  `reminder_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `reminder_title` varchar(200) DEFAULT NULL,
  `reminder_message` text DEFAULT NULL,
  `remind_before_hours` int(10) UNSIGNED NOT NULL DEFAULT 24,
  `send_notification` tinyint(1) NOT NULL DEFAULT 1,
  `send_email` tinyint(1) NOT NULL DEFAULT 1,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `last_sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `event_requirements`
--

CREATE TABLE `event_requirements` (
  `requirement_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `requirement_name` varchar(255) NOT NULL,
  `requirement_description` text DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `event_updates`
--

CREATE TABLE `event_updates` (
  `update_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `update_type` enum('Announcement','Schedule Change','Location Change','Registration Change','Cancellation','Other') NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `notify_participants` tinyint(1) NOT NULL DEFAULT 1,
  `send_email` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `generated_reports`
--

CREATE TABLE `generated_reports` (
  `report_id` bigint(20) UNSIGNED NOT NULL,
  `report_type` enum('Participant List','Attendance Sheet','Attendance Report','Event Report','Application Report','Youth Report','Team Report') NOT NULL,
  `event_id` int(10) UNSIGNED DEFAULT NULL,
  `generated_by` int(10) UNSIGNED NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` bigint(20) UNSIGNED NOT NULL,
  `notification_type` enum('New Event','Application Submitted','Application Approved','Application Declined','Application Cancelled','Event Updated','Event Cancelled','Event Reminder','Team Assignment','Team Updated','Announcement','General') NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `event_id` int(10) UNSIGNED DEFAULT NULL,
  `application_id` int(10) UNSIGNED DEFAULT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `notification_type`, `title`, `message`, `event_id`, `application_id`, `created_by`, `created_at`) VALUES
(1, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Basketball Tournament 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-08-24 08:35:07'),
(2, 'Application Submitted', 'Application Submitted', 'Your application for \"Fun Run 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-08-24 14:18:26'),
(3, 'Application Submitted', 'Application Submitted', 'Your application for \"Youth VolleyballTournament 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-08-24 14:47:21'),
(4, 'Announcement', '🏅 New Badge Earned!', 'You earned the First Step badge for your active community participation!', NULL, NULL, 1, '2026-08-28 12:33:31'),
(5, 'Announcement', '🏅 New Badge Earned!', 'You earned the Sports Participant badge for your active community participation!', NULL, NULL, 1, '2026-08-28 12:33:31'),
(6, '', 'Certificate Available!', 'Your official participation certificate for Youth Volleyball Tournament 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-08-28 14:24:48'),
(7, 'Application Submitted', 'Application Submitted', 'Your application for \"Youth VolleyballTournament 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-08-28 16:10:38'),
(8, 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Basketball Cup 2026\" has been submitted and is pending review.', 7, NULL, 1, '2026-08-31 04:14:33'),
(9, '', 'Certificate Available!', 'Your official participation certificate for Youth Basketball Cup 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-08-31 04:54:45'),
(10, 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Basketball Cup 2026\" has been submitted and is pending review.', 7, NULL, 1, '2026-09-28 12:40:38'),
(11, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Table Tennis 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-09-28 14:53:57'),
(12, '', 'Certificate Available!', 'Your official participation certificate for Milagroso Table Tennis 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-09-28 15:07:48'),
(13, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Table Tennis 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-09-29 02:36:27'),
(14, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Table Tennis 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-09-29 02:42:25'),
(15, 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Volleyball Tournament 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-11-28 13:45:36'),
(16, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Badminton Open 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-12-02 05:19:03'),
(17, '', 'Certificate Available!', 'Your official participation certificate for Milagroso Youth Badminton Open 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 05:52:56'),
(18, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-12-02 06:45:50'),
(19, '', 'Certificate Available!', 'Your official participation certificate for Milagroso Youth Badminton Open 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 06:46:52'),
(21, '', 'Registration Open: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Registration for \"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\" is now Open (Event Status: Upcoming, Date: December 3, 2026).', NULL, NULL, 1, '2026-12-02 07:12:44'),
(22, '', 'Event Update: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', '\"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\" is now Ongoing (Registration: Closed) on December 2, 2026 (8:30 AM - 3:14 PM) at Barangay Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 07:14:02'),
(23, '', 'Event Update: Milagroso Youth Badminton Open 2026', '\"Milagroso Youth Badminton Open 2026\" is now Upcoming (Registration: Closed) on December 3, 2026 (8:30 AM - 10:59 AM) at Barangay Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 07:15:16'),
(24, '', 'Event Cancelled: Milagroso Youth Badminton Open 2026', 'Notice: The event \"Milagroso Youth Badminton Open 2026\" (December 3, 2026 at Barangay Milagroso Covered Court) has been CANCELLED due to an urgent/emergency update. Registration is now Closed.', NULL, NULL, 1, '2026-12-02 07:15:47'),
(25, '', 'Event Update: Milagroso Youth Badminton Open 2026', '\"Milagroso Youth Badminton Open 2026\" is now Upcoming (Registration: Closed) on December 3, 2026 (8:30 AM - 10:59 AM) at Barangay Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 07:16:57'),
(26, '', 'Registration Open: Milagroso Youth Badminton Open 2026', 'Registration for \"Milagroso Youth Badminton Open 2026\" is now Open (Event Status: Upcoming, Date: December 3, 2026).', NULL, NULL, 1, '2026-12-02 07:17:58'),
(27, 'Application Approved', 'Registration Successful', 'Your registration for \"Milagroso  Relay 2026\" has been approved instantly.', NULL, NULL, 1, '2026-12-02 08:10:15'),
(28, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-12-02 08:18:38'),
(29, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is pending review.', NULL, NULL, 1, '2026-12-02 08:21:50'),
(30, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 08:26:27'),
(31, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 08:27:58'),
(32, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 08:31:48'),
(33, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 08:34:59'),
(34, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 08:35:23'),
(35, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 08:40:26'),
(36, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 08:40:47'),
(37, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 08:41:02'),
(38, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 08:47:07'),
(39, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 08:50:07'),
(40, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 08:54:48'),
(41, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 09:00:26'),
(42, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 09:01:04'),
(43, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 09:02:48'),
(44, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 09:05:12'),
(45, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 09:07:34'),
(46, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 09:08:08'),
(47, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 09:10:02'),
(48, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 09:12:45'),
(49, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 09:15:08'),
(50, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Inter-Purok Quiz Bee 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 09:30:08'),
(51, 'Application Submitted', 'Application Submitted: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'You submitted an application for \"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\". Current status: Approved.', NULL, NULL, NULL, '2026-12-02 06:45:50'),
(52, 'Application Approved', 'Approved: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Your application for \"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\" was APPROVED by the admin/organization.', NULL, NULL, NULL, '2026-12-02 06:52:58'),
(53, 'Event Updated', 'Event Updated: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Information for \"Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026\" was updated. Date: Dec 2, 2026 • Time: 8:30 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 07:15:16'),
(54, '', 'Email Sent: New Event Posted: Milagroso Youth Basketball Tournament 2026', '[New Event] Hello Mark,\n\nA new community event has been posted: Milagroso Youth Basketball Tournament 2026.\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your account to apply!', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(55, '', 'Email Sent: Event Application Update: Milagroso Youth Basketball Tournament 2026', '[Application Approved] Hello Mark, your application status for \'Milagroso Youth Basketball Tournament 2026\' is now Approved.', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(56, '', 'Email Sent: Event Update: Milagroso Youth Basketball Tournament 2027', '[Event Updated] Hello Mark,\n\nThe event \'Milagroso Youth Basketball Tournament 2027\' has been updated.', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(57, '', 'Email Sent: Official Update Notice: Milagroso Youth Basketball Tournament 2026', '[Event Updated] Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagr...', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(58, '', 'Email Sent: Official Update Notice: Milagroso Youth Basketball Tournament 2028', '[Event Updated] Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagr...', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(59, '', 'Email Sent: Important Youth Member Information Update', '[] Good day!\r\n\r\nWe would like to remind all selected youth members to review and keep their personal information updated in the Milagroso Youth Event Registration System.\r\n\r\nPlease make sure that your address, Purok, con...', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(60, '', 'Email Sent: Official Update Notice: Youth Basketball Tournament 2026', '[Event Updated] Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covere...', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(61, '', 'Email Sent: Event Application Update: Youth Basketball Tournament 2026', '[Application Declined] Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(62, '', 'Email Sent: Event Application Update: Youth Basketball Tournament 2026', '[Application Approved] Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(63, '', 'Email Sent: Bayost', '[] Wee Bayot', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(64, '', 'Email Sent: Official Notice: Cancellation of Youth Basketball Tournament 2026', '[Event Cancelled] Dear Mark Matiro,\n\nWe regret to inform you that the community event \'Youth Basketball Tournament 2026\' scheduled for September 20, 2026 has been officially cancelled. We apologize for any inconvenience caused.\n\nSincer...', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(65, '', 'Email Sent: Official Invitation: New Community Event - Fun Run 2026', '[New Event] Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Fun Run 2026\'.\n\nDate: August 28, 2026\nVenue: Barangay Milagroso Location will Annouce Later\n\nLog in to your member po...', NULL, NULL, NULL, '2026-12-02 09:40:07'),
(66, 'New Event', 'Published Event: Youth Volleyball Tournament 2026', 'Published event on Dec 10, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 09:46:59'),
(67, 'New Event', 'Published Event: Milagroso Youth Inter-Purok Quiz Bee 2026', 'Published event on Dec 3, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 09:46:59'),
(68, 'New Event', 'Published Event: Milagroso Youth Inter-Purok Quiz & Innovation Relay 2026', 'Published event on Dec 2, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 09:46:59'),
(69, 'New Event', 'Published Event: Youth Basketball Cup 2026', 'Published event on Sep 27, 2026 at Milagroso Covered Court. Open Event Details to check slots.', 7, NULL, NULL, '2026-12-02 09:46:59'),
(70, 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Volleyball Tournament 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 09:51:36'),
(71, 'Application Submitted', 'Application Submitted: Youth Volleyball Tournament 2026', 'You submitted an application for \"Youth Volleyball Tournament 2026\". Current status: Pending.', NULL, NULL, NULL, '2026-12-02 09:51:36'),
(72, 'Event Updated', 'Event Updated: Youth Volleyball Tournament 2026', 'Information for \"Youth Volleyball Tournament 2026\" was updated. Date: Dec 10, 2026 • Time: 5:24 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 09:51:09'),
(73, 'New Event', 'Published Event: Youth Volleyball Tournament 2027', 'Published event on Dec 4, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 10:07:22'),
(74, 'Application Approved', 'Registration Successful', 'Your registration for \"Youth Volleyball Tournament 2027\" has been approved instantly.', NULL, NULL, 1, '2026-12-02 10:10:36'),
(75, 'Application Submitted', 'Application Submitted: Youth Volleyball Tournament 2027', 'You submitted an application for \"Youth Volleyball Tournament 2027\". Current status: Approved.', NULL, NULL, NULL, '2026-12-02 10:10:36'),
(76, 'Application Approved', 'Approved: Youth Volleyball Tournament 2027', 'Your application for \"Youth Volleyball Tournament 2027\" was APPROVED by the admin/organization.', NULL, NULL, NULL, '2026-12-02 10:10:36'),
(77, 'Event Updated', 'Event Updated: Youth Volleyball Tournament 2027', 'Information for \"Youth Volleyball Tournament 2027\" was updated. Date: Dec 4, 2026 • Time: 6:08 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 10:10:17'),
(78, 'New Event', 'Published Event: Youth Volleyball Tournament 2028', 'Published event on Dec 4, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 10:19:53'),
(79, '', 'Registration Open: Youth Volleyball Tournament 2028', 'Registration for \"Youth Volleyball Tournament 2028\" is now Open (Event Status: Upcoming, Date: December 4, 2026).', NULL, NULL, 1, '2026-12-02 10:31:01'),
(80, 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Volleyball Tournament 2028\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 10:31:46'),
(81, 'Application Submitted', 'Application Submitted: Youth Volleyball Tournament 2028', 'You submitted an application for \"Youth Volleyball Tournament 2028\". Current status: Pending.', NULL, NULL, NULL, '2026-12-02 10:31:46'),
(82, 'Event Updated', 'Event Updated: Youth Volleyball Tournament 2028', 'Information for \"Youth Volleyball Tournament 2028\" was updated. Date: Dec 4, 2026 • Time: 7:31 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 10:31:01'),
(83, 'Application Submitted', 'Application Submitted', 'Your application for \"Youth Volleyball Tournament 2028\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 10:37:34'),
(84, 'Application Submitted', 'Application Submitted: Youth Volleyball Tournament 2028', 'You submitted an application for \"Youth Volleyball Tournament 2028\". Current status: Declined.', NULL, NULL, NULL, '2026-12-02 10:37:34'),
(85, 'Application Declined', 'Declined: Youth Volleyball Tournament 2028', 'Your application for \"Youth Volleyball Tournament 2028\" was Declined by the admin/organization.', NULL, NULL, NULL, '2026-12-02 10:37:45'),
(86, 'Event Updated', 'Event Updated: Youth Volleyball Tournament 2028', 'Information for \"Youth Volleyball Tournament 2028\" was updated. Date: Dec 4, 2026 • Time: 7:38 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 10:37:14'),
(87, '', 'Event Update: Youth Volleyball Tournament 2028', '\"Youth Volleyball Tournament 2028\" is now Upcoming (Registration: Open) on December 5, 2026 (7:38 AM - 8:39 AM) at Barangay Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 10:55:07'),
(88, '', 'Event Update: Youth Volleyball Tournament 2028', '\"Youth Volleyball Tournament 2028\" is now Upcoming (Registration: Open) on December 4, 2026 (7:38 AM - 8:39 AM) at Barangay Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 10:56:36'),
(89, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Basketball Tournament 2025\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 11:11:43'),
(90, 'Application Submitted', 'Application Submitted: Youth Volleyball Tournament 2028', 'You submitted an application for \"Youth Volleyball Tournament 2028\". Current status: Approved.', NULL, NULL, NULL, '2026-12-02 10:37:34'),
(91, 'Application Approved', 'Approved: Youth Volleyball Tournament 2028', 'Your application for \"Youth Volleyball Tournament 2028\" was APPROVED by the admin/organization.', NULL, NULL, NULL, '2026-12-02 11:07:29'),
(92, 'New Event', 'Published Event: Milagroso Youth Basketball Tournament 2025', 'Published event on Dec 17, 2026 at Barangay Milagroso Location will Annouce Later. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 11:13:04'),
(93, '', 'Event Cancelled: Youth Volleyball Tournament 2028', 'Notice: The event \"Youth Volleyball Tournament 2028\" (December 4, 2026 at Barangay Milagroso Covered Court) has been CANCELLED due to an urgent/emergency update. Registration is now Closed.', NULL, NULL, 1, '2026-12-02 11:14:07'),
(94, '', 'Event Update: Youth Volleyball Tournament 2028', '\"Youth Volleyball Tournament 2028\" is now Upcoming (Registration: Open) on December 4, 2026 (7:38 AM - 8:39 AM) at Barangay Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 11:14:48'),
(95, '', 'Registration Open: Youth Volleyball Tournament 2028', 'Registration for \"Youth Volleyball Tournament 2028\" is now Open (Event Status: Upcoming, Date: December 4, 2026).', NULL, NULL, 1, '2026-12-02 11:14:48'),
(96, '', 'Event Update: Youth Volleyball Tournament 2028', '\"Youth Volleyball Tournament 2028\" is now Ongoing (Registration: Open) on December 2, 2026 (7:38 AM - 7:17 PM) at Barangay Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 11:16:20'),
(97, '', 'Certificate Available!', 'Your official participation certificate for Youth Volleyball Tournament 2028 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 11:22:56'),
(98, '', 'Certificate Available!', 'Your official participation certificate for Youth Volleyball Tournament 2028 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 11:26:33'),
(99, '', 'Certificate Available!', 'Your official participation certificate for Youth Volleyball Tournament 2028 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 11:27:53'),
(100, 'Event Updated', 'Event Updated: Youth Volleyball Tournament 2028', 'Information for \"Youth Volleyball Tournament 2028\" was updated. Date: Dec 2, 2026 • Time: 7:38 AM • Venue: Barangay Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 11:21:28'),
(101, 'New Event', 'Published Event: Youth Volleyball Tournament 2028', 'Published event on Dec 2, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 11:46:17'),
(102, 'New Event', 'Published Event: Inter-Purok Junior High Quiz Bee 2026', 'Published event on Dec 3, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 12:47:09'),
(103, '', 'Registration Open: Youth VolleyballTournament 2026', 'Registration for \"Youth VolleyballTournament 2026\" is now Open (Event Status: Ongoing, Date: December 2, 2026).', NULL, NULL, 1, '2026-12-02 13:04:19'),
(104, 'Application Submitted', 'Application Submitted', 'Your application for \"Youth VolleyballTournament 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 13:05:11'),
(105, 'Application Submitted', 'Application Submitted: Youth VolleyballTournament 2026', 'You submitted an application for \"Youth VolleyballTournament 2026\". Current status: Approved.', NULL, NULL, NULL, '2026-12-02 13:05:11'),
(106, 'Application Approved', 'Approved: Youth VolleyballTournament 2026', 'Your application for \"Youth VolleyballTournament 2026\" was APPROVED by the admin/organization.', NULL, NULL, NULL, '2026-12-02 13:05:20'),
(107, 'Event Updated', 'Event Updated: Youth VolleyballTournament 2026', 'Information for \"Youth VolleyballTournament 2026\" was updated. Date: Dec 2, 2026 • Time: 9:00 AM • Venue: Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 13:04:19'),
(108, 'New Event', 'Published Event: Youth VolleyballTournament 2026', 'Published event on Dec 2, 2026 at Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 13:08:08'),
(109, '', 'Certificate Available!', 'Your official participation certificate for Youth VolleyballTournament 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 13:44:07'),
(110, '', 'Certificate Available!', 'Your official participation certificate for Youth VolleyballTournament 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 13:45:19'),
(111, '', 'Certificate Available!', 'Your official participation certificate for Youth VolleyballTournament 2026 is now available. You can view and download it in your Badges & Certificates page.', NULL, NULL, NULL, '2026-12-02 13:45:52'),
(112, '', 'Event Update: Youth VolleyballTournament 2026', '\"Youth VolleyballTournament 2026\" is now Ongoing (Registration: Closed) on December 2, 2026 (9:00 AM - 11:10 PM) at Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 13:47:18'),
(113, '', 'Registration Open: Youth VolleyballTournament 2026', 'Registration for \"Youth VolleyballTournament 2026\" is now Open (Event Status: Ongoing, Date: December 2, 2026).', NULL, NULL, 1, '2026-12-02 13:47:51'),
(114, 'Application Submitted', 'Application Submitted: Youth VolleyballTournament 2026', 'You submitted an application for \"Youth VolleyballTournament 2026\". Current status: Declined.', NULL, NULL, NULL, '2026-12-02 13:05:11'),
(115, 'Application Declined', 'Declined: Youth VolleyballTournament 2026', 'Your application for \"Youth VolleyballTournament 2026\" was Declined by the admin/organization.', NULL, NULL, NULL, '2026-12-02 13:46:54'),
(116, '', 'Event Update: Youth VolleyballTournament 2026', '\"Youth VolleyballTournament 2026\" is now Completed (Registration: Closed) on December 2, 2026 (9:00 AM - 9:13 PM) at Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 13:51:06'),
(117, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Table Tennis 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 14:28:04'),
(118, 'Application Submitted', 'Application Submitted: Milagroso Table Tennis 2026', 'You submitted an application for \"Milagroso Table Tennis 2026\". Current status: Approved.', NULL, NULL, NULL, '2026-12-02 14:28:04'),
(119, 'Application Approved', 'Approved: Milagroso Table Tennis 2026', 'Your application for \"Milagroso Table Tennis 2026\" was APPROVED by the admin/organization.', NULL, NULL, NULL, '2026-12-02 14:28:56'),
(120, 'Event Updated', 'Event Updated: Milagroso Table Tennis 2026', 'Information for \"Milagroso Table Tennis 2026\" was updated. Date: Dec 2, 2026 • Time: 10:27 PM • Venue: Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 14:27:20'),
(121, 'New Event', 'Published Event: Milagroso Table Tennis 2026', 'Published event on Dec 2, 2026 at Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 14:29:19'),
(122, 'New Event', 'Published Event: Milagroso Table Tennis 2026', 'Published event on Dec 2, 2026 at Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 14:31:04'),
(123, 'New Event', 'Published Event: Youth VolleyballTournament 2026', 'Published event on Dec 2, 2026 at Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-02 14:31:04'),
(124, 'New Event', 'Published Event: Youth Basketball Cup 2026', 'Published event on Sep 27, 2026 at Milagroso Covered Court. Open Event Details to check slots.', 7, NULL, NULL, '2026-12-02 14:31:04'),
(125, '', 'Email Sent: Residency Verification Update - Action Required', '[Announcement] After a careful review of your submission, we regret to share that your residency could not yet be verified against the official youth records of Barangay Milagroso. Please visit the Barangay Hall at your convenience ...', NULL, NULL, NULL, '2026-12-02 14:31:04'),
(126, '', 'Email Sent: Residency Verification Approved - Milagroso Youth Portal', '[Announcement] Your residency for Barangay Milagroso has been thoughtfully reviewed and officially approved by our administration and organizing team. Your account is now active, so you can log in anytime and join upcoming community...', NULL, NULL, NULL, '2026-12-02 14:31:04'),
(127, '', 'Email Sent: Residency Update (Declined): Barangay Milagroso Youth Membership', '[Announcement] Hello Jake Matiro,\n\nThank you for registering with the Milagroso Youth Event Registration System. After reviewing your residency details, our administrative team could not complete your residency approval at this time...', NULL, NULL, NULL, '2026-12-02 14:31:04'),
(128, '', 'Email Sent: Residency Approved: Barangay Milagroso Youth Membership', '[Announcement] Hello Jake Matiro,\n\nYour residency registration for Barangay Milagroso has been reviewed and approved by the Sangguniang Kabataan administration. Your youth account is now active, and you can log in anytime to browse ...', NULL, NULL, NULL, '2026-12-02 14:31:04'),
(129, '', 'Email Sent: Residency Update (Declined): Milagroso Youth Event Registration System', '[Announcement] Hello Jake Matiro,\n\nThank you for registering with Milagroso Youth Event Registration System. After reviewing your residency details, our team could not complete your residency approval at this time. Please visit the ...', NULL, NULL, NULL, '2026-12-02 14:31:04'),
(130, '', 'Email Sent: Residency Approved: Milagroso Youth Event Registration System', '[Announcement] Hello Jake Matiro,\n\nYour residency registration for Barangay Milagroso has been reviewed and approved by Milagroso Youth Event Registration System. Your youth account is now active, and you can log in anytime to brows...', NULL, NULL, NULL, '2026-12-02 14:31:04'),
(131, '', 'Event Update: Youth VolleyballTournament 2026', '\"Youth VolleyballTournament 2026\" is now Ongoing (Registration: Open) on December 2, 2026 (9:00 AM - 10:50 PM) at Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 14:42:05'),
(132, '', 'Registration Open: Youth VolleyballTournament 2026', 'Registration for \"Youth VolleyballTournament 2026\" is now Open (Event Status: Ongoing, Date: December 2, 2026).', NULL, NULL, 1, '2026-12-02 14:42:05'),
(133, '', 'Registration Open: Youth VolleyballTournament 2026', 'Registration for \"Youth VolleyballTournament 2026\" is now Open (Event Status: Ongoing, Date: December 2, 2026).', NULL, NULL, 1, '2026-12-02 14:43:48'),
(134, 'Application Submitted', 'Application Submitted', 'Your application for \"Youth VolleyballTournament 2026\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-02 14:44:16'),
(135, 'Application Submitted', 'Application Submitted: Youth VolleyballTournament 2026', 'You submitted an application for \"Youth VolleyballTournament 2026\". Current status: Pending.', NULL, NULL, NULL, '2026-12-02 14:44:16'),
(136, 'Event Updated', 'Event Updated: Youth VolleyballTournament 2026', 'Information for \"Youth VolleyballTournament 2026\" was updated. Date: Dec 2, 2026 • Time: 9:00 AM • Venue: Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-02 14:43:48'),
(137, '', 'Email Sent: Event Status Update (Ongoing): Youth VolleyballTournament 2026', '[] Hello Jake,\n\nUpdate for \'Youth VolleyballTournament 2026\': Event Status changed from Completed to Ongoing; Registration Status changed from Closed to Open; Schedule/Time updated (December 2, 2026, 9:00 AM - 10:50 PM a...', NULL, NULL, NULL, '2026-12-02 14:44:37'),
(138, '', 'Email Sent: Registration Status Updated (Open): Youth VolleyballTournament 2026', '[] Hello Jake,\n\nUpdate for \'Youth VolleyballTournament 2026\': Registration Status changed from Closed to Open.\n\nEvent Status: Ongoing\nRegistration Status: Open\nDate: December 2, 2026\nTime (PHT): 9:00 AM - 10:50 PM\nVenue:...', NULL, NULL, NULL, '2026-12-02 14:44:37'),
(139, 'Application Submitted', 'Application Submitted: Youth VolleyballTournament 2026', 'You submitted an application for \"Youth VolleyballTournament 2026\". Current status: Approved.', NULL, NULL, NULL, '2026-12-02 14:44:16'),
(140, 'Application Approved', 'Approved: Youth VolleyballTournament 2026', 'Your application for \"Youth VolleyballTournament 2026\" was APPROVED by the admin/organization.', NULL, NULL, NULL, '2026-12-02 14:49:55'),
(141, '', 'Email Sent: Event Registration Approved: Youth VolleyballTournament 2026', '[Application Approved] Hello Jake Matiro,\n\nEvent: Youth VolleyballTournament 2026\nStatus: Approved\n\nYour application for Youth VolleyballTournament 2026 has been APPROVED. Your slot is reserved for the upcoming activity.\nPlease arrive on ti...', NULL, NULL, NULL, '2026-12-02 14:51:36'),
(142, '', 'Event Update: Youth VolleyballTournament 2026', '\"Youth VolleyballTournament 2026\" is now Ongoing (Registration: Open) on December 2, 2026 (9:00 AM - 10:55 PM) at Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 14:52:11'),
(143, '', 'Registration Open: Youth VolleyballTournament 2026', 'Registration for \"Youth VolleyballTournament 2026\" is now Open (Event Status: Ongoing, Date: December 2, 2026).', NULL, NULL, 1, '2026-12-02 14:52:12'),
(144, '', 'Email Sent: Event Status Update (Ongoing): Youth VolleyballTournament 2026', '[] Hello Jake,\n\nUpdate for \'Youth VolleyballTournament 2026\': Event Status changed from Completed to Ongoing; Registration Status changed from Closed to Open; Schedule/Time updated (December 2, 2026, 9:00 AM - 10:55 PM a...', NULL, NULL, NULL, '2026-12-02 14:52:31'),
(145, '', 'Event Update: Youth VolleyballTournament 2026', '\"Youth VolleyballTournament 2026\" is now Ongoing (Registration: Open) on December 2, 2026 (9:00 AM - 11:05 PM) at Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 14:57:43'),
(146, '', 'Registration Open: Youth VolleyballTournament 2026', 'Registration for \"Youth VolleyballTournament 2026\" is now Open (Event Status: Ongoing, Date: December 2, 2026).', NULL, NULL, 1, '2026-12-02 14:57:43'),
(147, '', 'Event Update: Youth VolleyballTournament 2026', '\"Youth VolleyballTournament 2026\" is now Ongoing (Registration: Open) on December 2, 2026 (9:00 AM - 11:08 PM) at Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 15:05:24'),
(148, '', 'Registration Open: Youth VolleyballTournament 2026', 'Registration for \"Youth VolleyballTournament 2026\" is now Open (Event Status: Ongoing, Date: December 2, 2026).', NULL, NULL, 1, '2026-12-02 15:05:24'),
(149, '', 'Event Update: Youth VolleyballTournament 2026', '\"Youth VolleyballTournament 2026\" is now Ongoing (Registration: Closed) on December 2, 2026 (9:00 AM - 11:07 PM) at Milagroso Covered Court.', NULL, NULL, 1, '2026-12-02 15:07:07'),
(150, 'New Event', 'Published Event: Milagroso Youth Quiz Bee 2026: History, Science & Current Affairs', 'Published event on Dec 4, 2026 at Milagroso Covered Court. Open Event Details to check slots.', 31, NULL, NULL, '2026-12-02 15:13:40'),
(151, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Quiz Bee 2026: History, Science & Current Affairs\" has been submitted and is waiting for review from the organizer.', 31, NULL, 1, '2026-12-02 15:18:32'),
(152, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Quiz Bee 2026: History, Science & Current Affairs\" has been submitted and is waiting for review from the organizer.', 31, 47, 1, '2026-12-02 15:20:00'),
(153, 'New Event', 'Published Event: Milagroso History, Science & Current Affairs', 'Published event on Dec 6, 2026 at Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-05 13:12:12'),
(154, '', 'Added to Google Calendar: Milagroso History, Science & Current Affairs', 'You added \"Milagroso History, Science & Current Affairs\" on Dec 6, 2026 to your Google Calendar.', NULL, NULL, NULL, '2026-12-05 13:05:07'),
(155, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso History, Science & Current Affairs\" has been submitted and is waiting for review from the organizer.', NULL, NULL, 1, '2026-12-05 13:34:28'),
(156, 'Application Submitted', 'Application Submitted: Milagroso History, Science & Current Affairs', 'You submitted an application for \"Milagroso History, Science & Current Affairs\". Current status: Pending.', NULL, NULL, NULL, '2026-12-05 13:34:28'),
(157, 'Event Updated', 'Event Updated: Milagroso History, Science & Current Affairs', 'Information for \"Milagroso History, Science & Current Affairs\" was updated. Date: Dec 6, 2026 • Time: 8:31 AM • Venue: Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-05 13:34:11'),
(158, 'Application Submitted', 'Application Submitted: Milagroso History, Science & Current Affairs', 'You submitted an application for \"Milagroso History, Science & Current Affairs\". Current status: Approved.', NULL, NULL, NULL, '2026-12-05 13:34:28'),
(159, 'Application Approved', 'Approved: Milagroso History, Science & Current Affairs', 'Your application for \"Milagroso History, Science & Current Affairs\" was APPROVED by the admin/organization.', NULL, NULL, NULL, '2026-12-05 13:35:55'),
(160, 'Application Submitted', 'Application Submitted: Milagroso History, Science & Current Affairs', 'You submitted an application for \"Milagroso History, Science & Current Affairs\". Current status: Declined.', NULL, NULL, NULL, '2026-12-05 13:34:28'),
(161, 'Application Declined', 'Declined: Milagroso History, Science & Current Affairs', 'Your application for \"Milagroso History, Science & Current Affairs\" was Declined by the admin/organization.', NULL, NULL, NULL, '2026-12-05 13:46:17'),
(162, 'Application Submitted', 'Application Submitted: Milagroso History, Science & Current Affairs', 'You submitted an application for \"Milagroso History, Science & Current Affairs\". Current status: Cancelled.', NULL, NULL, NULL, '2026-12-05 13:34:28'),
(163, 'Application Cancelled', 'Application Cancelled: Milagroso History, Science & Current Affairs', 'Your application for \"Milagroso History, Science & Current Affairs\" is marked as Cancelled.', NULL, NULL, NULL, '2026-12-05 13:46:45'),
(164, '', 'Event Update: Milagroso History, Science & Current Affairs', '\"Milagroso History, Science & Current Affairs\" is now Ongoing (Registration: Closed) on December 5, 2026 (8:31 AM - 10:00 PM) at Milagroso Covered Court.', NULL, NULL, 1, '2026-12-05 13:48:22'),
(165, '', 'Added to Google Calendar: Milagroso History, Science & Current Affairs', 'You added \"Milagroso History, Science & Current Affairs\" on Dec 5, 2026 to your Google Calendar.', NULL, NULL, NULL, '2026-12-05 13:33:40'),
(166, 'Event Updated', 'Event Updated: Milagroso History, Science & Current Affairs', 'Information for \"Milagroso History, Science & Current Affairs\" was updated. Date: Dec 5, 2026 • Time: 8:31 AM • Venue: Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-05 13:48:22'),
(167, 'New Event', 'Published Event: Milagroso History, Science & Current Affairs', 'Published event on Dec 5, 2026 at Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-05 13:32:55'),
(168, 'Application Submitted', 'Application Submitted: Milagroso Youth Digital & Research Innovation Workshop', 'You submitted an application for \"Milagroso Youth Digital & Research Innovation Workshop\". Current status: Approved.', NULL, NULL, NULL, '2026-12-05 13:34:28'),
(169, 'Application Approved', 'Approved: Milagroso Youth Digital & Research Innovation Workshop', 'Your application for \"Milagroso Youth Digital & Research Innovation Workshop\" was APPROVED by the admin/organization.', NULL, NULL, NULL, '2026-12-05 13:47:29'),
(170, '', 'Added to Google Calendar: Milagroso Youth Digital & Research Innovation Workshop', 'You added \"Milagroso Youth Digital & Research Innovation Workshop\" on Dec 5, 2026 to your Google Calendar.', NULL, NULL, NULL, '2026-12-05 13:33:40'),
(171, 'Event Updated', 'Event Updated: Milagroso Youth Digital & Research Innovation Workshop', 'Information for \"Milagroso Youth Digital & Research Innovation Workshop\" was updated. Date: Dec 5, 2026 • Time: 8:31 AM • Venue: Milagroso Covered Court. Open Event Details to review full changes.', NULL, NULL, NULL, '2026-12-05 14:22:10'),
(172, 'New Event', 'Published Event: Milagroso Youth Digital & Research Innovation Workshop', 'Published event on Dec 5, 2026 at Milagroso Covered Court. Open Event Details to check slots.', NULL, NULL, NULL, '2026-12-05 13:32:55'),
(173, 'New Event', 'Published Event: Milagroso Youth Digital & Research Innovation Workshop', 'Published event on Dec 6, 2026 at Milagroso Covered Court. Open Event Details to check slots.', 34, NULL, NULL, '2026-12-05 15:55:44'),
(174, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Digital & Research Innovation Workshop\" has been submitted and is waiting for review from the organizer.', 34, 49, 1, '2026-12-05 16:01:10'),
(175, '', 'Added to Google Calendar: Milagroso Youth Digital & Research Innovation Workshop', 'You added \"Milagroso Youth Digital & Research Innovation Workshop\" on Dec 6, 2026 to your Google Calendar.', 34, NULL, NULL, '2026-12-05 16:02:18'),
(176, 'Event Updated', 'Event Updated: Milagroso Youth Digital & Research Innovation Workshop', 'Information for \"Milagroso Youth Digital & Research Innovation Workshop\" was updated. Date: Dec 6, 2026 • Time: 7:00 AM • Venue: Milagroso Covered Court. Open Event Details to review full changes.', 34, NULL, NULL, '2026-12-05 16:00:41'),
(177, 'New Event', 'Published Event: Milagroso Youth Leadership & Skills Bootcamp 2026', 'Published event on Dec 11, 2026 at Barangay Milagroso Covered Court. Open Event Details to check slots.', 35, NULL, NULL, '2026-12-09 09:13:33'),
(178, 'Application Submitted', 'Application Submitted', 'Your application for \"Milagroso Youth Leadership & Skills Bootcamp 2026\" has been submitted and is waiting for review from the organizer.', 35, 50, 1, '2026-12-09 09:17:50');

-- --------------------------------------------------------

--
-- Table structure for table `notification_recipients`
--

CREATE TABLE `notification_recipients` (
  `recipient_id` bigint(20) UNSIGNED NOT NULL,
  `notification_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `delivery_status` enum('Pending','Delivered') NOT NULL DEFAULT 'Pending',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `delivered_at` datetime DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_recipients`
--

INSERT INTO `notification_recipients` (`recipient_id`, `notification_id`, `user_id`, `delivery_status`, `is_read`, `delivered_at`, `read_at`, `created_at`) VALUES
(15, 15, 18, 'Delivered', 1, NULL, '2026-11-28 23:30:14', '2026-11-28 13:45:36'),
(16, 16, 18, 'Delivered', 1, NULL, '2026-12-02 13:59:09', '2026-12-02 05:19:03'),
(17, 17, 18, 'Pending', 1, NULL, '2026-12-02 13:59:09', '2026-12-02 05:52:56'),
(18, 18, 18, 'Delivered', 1, NULL, '2026-12-02 15:32:55', '2026-12-02 06:45:50'),
(19, 19, 18, 'Pending', 1, NULL, '2026-12-02 15:32:55', '2026-12-02 06:46:52'),
(20, 21, 18, 'Pending', 1, NULL, '2026-12-02 15:32:55', '2026-12-02 07:12:44'),
(21, 22, 18, 'Pending', 1, NULL, '2026-12-02 15:32:55', '2026-12-02 07:14:02'),
(22, 23, 18, 'Pending', 1, NULL, '2026-12-02 15:32:55', '2026-12-02 07:15:16'),
(23, 24, 18, 'Pending', 1, NULL, '2026-12-02 15:32:55', '2026-12-02 07:15:47'),
(24, 25, 18, 'Pending', 1, NULL, '2026-12-02 15:32:55', '2026-12-02 07:16:57'),
(25, 26, 18, 'Pending', 1, NULL, '2026-12-02 15:32:55', '2026-12-02 07:17:58'),
(26, 27, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:10:15'),
(27, 28, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:18:38'),
(28, 29, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:21:50'),
(29, 30, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:26:27'),
(30, 31, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:27:58'),
(31, 32, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:31:49'),
(32, 33, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:34:59'),
(33, 34, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:35:23'),
(34, 35, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:40:26'),
(35, 36, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:40:47'),
(36, 37, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:41:02'),
(37, 38, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:47:07'),
(38, 39, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:50:07'),
(39, 40, 18, 'Delivered', 1, NULL, '2026-12-02 16:58:47', '2026-12-02 08:54:48'),
(40, 41, 18, 'Delivered', 1, NULL, '2026-12-02 17:37:06', '2026-12-02 09:00:26'),
(41, 42, 18, 'Delivered', 1, NULL, '2026-12-02 17:47:54', '2026-12-02 09:01:04'),
(42, 43, 18, 'Delivered', 1, NULL, '2026-12-02 17:37:06', '2026-12-02 09:02:48'),
(43, 44, 18, 'Delivered', 1, NULL, '2026-12-02 17:37:06', '2026-12-02 09:05:12'),
(44, 45, 18, 'Delivered', 1, NULL, '2026-12-02 17:37:06', '2026-12-02 09:07:34'),
(45, 46, 18, 'Delivered', 1, NULL, '2026-12-02 17:37:06', '2026-12-02 09:08:08'),
(46, 47, 18, 'Delivered', 1, NULL, '2026-12-02 17:37:06', '2026-12-02 09:10:02'),
(47, 48, 18, 'Delivered', 1, NULL, '2026-12-02 17:37:06', '2026-12-02 09:12:45'),
(48, 49, 18, 'Delivered', 1, NULL, '2026-12-02 17:37:06', '2026-12-02 09:15:08'),
(49, 50, 18, 'Delivered', 1, NULL, '2026-12-02 17:40:34', '2026-12-02 09:30:08'),
(50, 51, 18, 'Pending', 1, NULL, '2026-12-02 17:57:06', '2026-12-02 09:40:07'),
(51, 52, 18, 'Pending', 1, NULL, '2026-12-02 17:48:25', '2026-12-02 09:40:07'),
(52, 53, 18, 'Pending', 1, NULL, '2026-12-02 17:44:09', '2026-12-02 09:40:07'),
(53, 54, 18, 'Pending', 1, NULL, '2026-12-02 17:44:09', '2026-12-02 09:40:07'),
(54, 55, 18, 'Pending', 1, NULL, '2026-12-02 17:47:48', '2026-12-02 09:40:07'),
(55, 56, 18, 'Pending', 1, NULL, '2026-12-02 17:44:09', '2026-12-02 09:40:07'),
(56, 57, 18, 'Pending', 1, NULL, '2026-12-02 17:47:25', '2026-12-02 09:40:07'),
(57, 58, 18, 'Pending', 1, NULL, '2026-12-02 17:44:09', '2026-12-02 09:40:07'),
(58, 59, 18, 'Pending', 1, NULL, '2026-12-02 17:44:09', '2026-12-02 09:40:07'),
(59, 60, 18, 'Pending', 1, NULL, '2026-12-02 17:44:09', '2026-12-02 09:40:07'),
(60, 61, 18, 'Pending', 1, NULL, '2026-12-02 17:47:34', '2026-12-02 09:40:07'),
(61, 62, 18, 'Pending', 1, NULL, '2026-12-02 17:44:09', '2026-12-02 09:40:07'),
(62, 63, 18, 'Pending', 1, NULL, '2026-12-02 17:44:09', '2026-12-02 09:40:07'),
(63, 64, 18, 'Pending', 1, NULL, '2026-12-02 17:48:01', '2026-12-02 09:40:07'),
(64, 65, 18, 'Pending', 1, NULL, '2026-12-02 17:44:09', '2026-12-02 09:40:07'),
(65, 66, 18, 'Pending', 1, NULL, '2026-12-02 17:50:59', '2026-12-02 09:46:59'),
(66, 67, 18, 'Pending', 1, NULL, '2026-12-02 17:50:59', '2026-12-02 09:46:59'),
(67, 68, 18, 'Pending', 1, NULL, '2026-12-02 17:49:27', '2026-12-02 09:46:59'),
(68, 69, 18, 'Pending', 1, NULL, '2026-12-02 17:50:59', '2026-12-02 09:46:59'),
(69, 70, 18, 'Delivered', 1, NULL, '2026-12-02 17:54:19', '2026-12-02 09:51:36'),
(70, 71, 18, 'Pending', 1, NULL, '2026-12-02 17:54:19', '2026-12-02 09:52:33'),
(71, 72, 18, 'Pending', 1, NULL, '2026-12-02 17:52:48', '2026-12-02 09:52:33'),
(72, 73, 18, 'Pending', 1, NULL, '2026-12-02 18:07:30', '2026-12-02 10:07:22'),
(73, 74, 18, 'Delivered', 1, NULL, '2026-12-02 18:14:35', '2026-12-02 10:10:36'),
(74, 75, 18, 'Pending', 1, NULL, '2026-12-02 18:14:35', '2026-12-02 10:10:47'),
(75, 76, 18, 'Pending', 1, NULL, '2026-12-02 18:14:35', '2026-12-02 10:10:47'),
(76, 77, 18, 'Pending', 1, NULL, '2026-12-02 18:14:35', '2026-12-02 10:10:47'),
(77, 78, 18, 'Pending', 1, NULL, '2026-12-02 18:22:23', '2026-12-02 10:19:53'),
(78, 79, 18, 'Pending', 1, NULL, '2026-12-02 18:31:16', '2026-12-02 10:31:01'),
(79, 80, 18, 'Delivered', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 10:31:46'),
(80, 81, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 10:31:55'),
(81, 82, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 10:31:55'),
(82, 83, 18, 'Delivered', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 10:37:34'),
(83, 84, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 10:42:30'),
(84, 85, 18, 'Pending', 1, NULL, '2026-12-02 18:42:33', '2026-12-02 10:42:30'),
(85, 86, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 10:42:30'),
(86, 87, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 10:55:07'),
(87, 88, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 10:56:36'),
(88, 89, 18, 'Delivered', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:11:43'),
(89, 90, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:13:04'),
(90, 91, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:13:04'),
(91, 92, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:13:04'),
(92, 93, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:14:07'),
(93, 94, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:14:48'),
(94, 95, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:14:48'),
(95, 96, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:16:20'),
(96, 97, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:22:56'),
(97, 98, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:26:33'),
(98, 99, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:27:53'),
(99, 100, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:46:17'),
(100, 101, 18, 'Pending', 1, NULL, '2026-12-02 19:46:26', '2026-12-02 11:46:17'),
(101, 102, 18, 'Pending', 1, NULL, '2026-12-02 21:08:10', '2026-12-02 12:47:09'),
(102, 103, 18, 'Pending', 1, NULL, '2026-12-02 21:08:10', '2026-12-02 13:04:19'),
(103, 104, 18, 'Delivered', 1, NULL, '2026-12-02 21:08:10', '2026-12-02 13:05:11'),
(104, 105, 18, 'Pending', 1, NULL, '2026-12-02 21:08:10', '2026-12-02 13:08:08'),
(105, 106, 18, 'Pending', 1, NULL, '2026-12-02 21:08:10', '2026-12-02 13:08:08'),
(106, 107, 18, 'Pending', 1, NULL, '2026-12-02 21:08:10', '2026-12-02 13:08:08'),
(107, 108, 18, 'Pending', 1, NULL, '2026-12-02 21:08:10', '2026-12-02 13:08:08'),
(108, 109, 18, 'Pending', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 13:44:07'),
(109, 110, 18, 'Pending', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 13:45:19'),
(110, 111, 18, 'Pending', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 13:45:52'),
(111, 112, 18, 'Pending', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 13:47:18'),
(112, 113, 18, 'Pending', 1, NULL, '2026-12-02 21:48:15', '2026-12-02 13:47:51'),
(113, 114, 18, 'Pending', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 13:48:12'),
(114, 115, 18, 'Pending', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 13:48:12'),
(115, 116, 18, 'Pending', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 13:51:06'),
(116, 117, 18, 'Delivered', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 14:28:04'),
(117, 118, 18, 'Pending', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 14:29:19'),
(118, 119, 18, 'Pending', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 14:29:19'),
(119, 120, 18, 'Pending', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 14:29:19'),
(120, 121, 18, 'Pending', 1, NULL, '2026-12-02 22:29:35', '2026-12-02 14:29:19'),
(121, 122, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:31:04'),
(122, 123, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:31:04'),
(123, 124, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:31:04'),
(124, 125, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:31:04'),
(125, 126, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:31:04'),
(126, 127, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:31:04'),
(127, 128, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:31:04'),
(128, 129, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:31:04'),
(129, 130, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:31:04'),
(130, 131, 18, 'Pending', 1, NULL, '2026-12-02 23:13:42', '2026-12-02 14:42:05'),
(131, 132, 18, 'Pending', 1, NULL, '2026-12-02 23:13:42', '2026-12-02 14:42:05'),
(132, 132, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:42:05'),
(133, 133, 18, 'Pending', 1, NULL, '2026-12-02 23:13:42', '2026-12-02 14:43:48'),
(134, 133, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:43:48'),
(135, 134, 22, 'Delivered', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:44:16'),
(136, 135, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:44:37'),
(137, 136, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:44:37'),
(138, 137, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:44:37'),
(139, 138, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:44:37'),
(140, 139, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:51:36'),
(141, 140, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:51:36'),
(142, 141, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:51:36'),
(143, 142, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:52:12'),
(144, 142, 18, 'Pending', 1, NULL, '2026-12-02 23:13:42', '2026-12-02 14:52:12'),
(145, 143, 18, 'Pending', 1, NULL, '2026-12-02 23:13:42', '2026-12-02 14:52:12'),
(146, 143, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:52:12'),
(147, 144, 22, 'Pending', 1, NULL, '2026-12-02 22:52:36', '2026-12-02 14:52:31'),
(148, 145, 22, 'Pending', 0, NULL, NULL, '2026-12-02 14:57:43'),
(149, 145, 18, 'Pending', 1, NULL, '2026-12-02 23:13:42', '2026-12-02 14:57:43'),
(150, 146, 18, 'Pending', 1, NULL, '2026-12-02 23:13:42', '2026-12-02 14:57:43'),
(151, 146, 22, 'Pending', 0, NULL, NULL, '2026-12-02 14:57:43'),
(152, 147, 22, 'Pending', 0, NULL, NULL, '2026-12-02 15:05:24'),
(153, 147, 18, 'Pending', 1, NULL, '2026-12-02 23:13:42', '2026-12-02 15:05:24'),
(154, 148, 18, 'Pending', 1, NULL, '2026-12-02 23:13:42', '2026-12-02 15:05:24'),
(155, 148, 22, 'Pending', 0, NULL, NULL, '2026-12-02 15:05:24'),
(156, 149, 22, 'Pending', 0, NULL, NULL, '2026-12-02 15:07:07'),
(157, 149, 18, 'Pending', 1, NULL, '2026-12-02 23:13:42', '2026-12-02 15:07:07'),
(158, 150, 18, 'Pending', 1, NULL, '2026-12-02 23:13:42', '2026-12-02 15:13:40'),
(159, 151, 22, 'Delivered', 0, NULL, NULL, '2026-12-02 15:18:32'),
(160, 152, 22, 'Delivered', 0, NULL, NULL, '2026-12-02 15:20:00'),
(161, 153, 18, 'Pending', 1, NULL, '2026-12-05 21:19:50', '2026-12-05 13:12:12'),
(162, 154, 18, 'Pending', 1, NULL, '2026-12-05 21:14:58', '2026-12-05 13:14:52'),
(163, 155, 18, 'Delivered', 1, NULL, '2026-12-05 21:36:21', '2026-12-05 13:34:28'),
(164, 156, 18, 'Pending', 1, NULL, '2026-12-05 21:36:21', '2026-12-05 13:34:57'),
(165, 157, 18, 'Pending', 1, NULL, '2026-12-05 21:36:21', '2026-12-05 13:34:57'),
(166, 158, 18, 'Pending', 1, NULL, '2026-12-05 21:36:21', '2026-12-05 13:36:18'),
(167, 159, 18, 'Pending', 1, NULL, '2026-12-05 21:36:21', '2026-12-05 13:36:18'),
(168, 160, 18, 'Pending', 1, NULL, '2026-12-05 21:49:01', '2026-12-05 13:46:23'),
(169, 161, 18, 'Pending', 1, NULL, '2026-12-05 21:49:01', '2026-12-05 13:46:23'),
(170, 162, 18, 'Pending', 1, NULL, '2026-12-05 21:49:01', '2026-12-05 13:46:53'),
(171, 163, 18, 'Pending', 1, NULL, '2026-12-05 21:49:01', '2026-12-05 13:46:53'),
(172, 164, 18, 'Pending', 1, NULL, '2026-12-05 21:49:01', '2026-12-05 13:48:22'),
(173, 165, 18, 'Pending', 1, NULL, '2026-12-05 21:49:01', '2026-12-05 13:48:56'),
(174, 166, 18, 'Pending', 1, NULL, '2026-12-05 21:49:02', '2026-12-05 13:48:56'),
(175, 167, 18, 'Pending', 1, NULL, '2026-12-05 21:49:01', '2026-12-05 13:48:56'),
(176, 168, 18, 'Pending', 1, NULL, '2026-12-05 23:56:27', '2026-12-05 14:23:46'),
(177, 169, 18, 'Pending', 1, NULL, '2026-12-05 23:56:27', '2026-12-05 14:23:47'),
(178, 170, 18, 'Pending', 1, NULL, '2026-12-05 23:56:27', '2026-12-05 14:23:47'),
(179, 171, 18, 'Pending', 1, NULL, '2026-12-05 23:56:27', '2026-12-05 14:23:47'),
(180, 172, 18, 'Pending', 1, NULL, '2026-12-05 23:56:27', '2026-12-05 14:23:47'),
(181, 173, 18, 'Pending', 1, NULL, '2026-12-05 23:56:14', '2026-12-05 15:56:10'),
(182, 174, 18, 'Delivered', 0, NULL, NULL, '2026-12-05 16:01:10'),
(183, 175, 18, 'Pending', 0, NULL, NULL, '2026-12-05 16:02:57'),
(184, 176, 18, 'Pending', 0, NULL, NULL, '2026-12-05 16:02:57'),
(185, 177, 18, 'Pending', 0, NULL, NULL, '2026-12-09 09:14:28'),
(186, 178, 18, 'Delivered', 0, NULL, NULL, '2026-12-09 09:17:50');

-- --------------------------------------------------------

--
-- Table structure for table `participant_certificates`
--

CREATE TABLE `participant_certificates` (
  `cert_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `certificate_pdf` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `participant_certificates`
--

INSERT INTO `participant_certificates` (`cert_id`, `event_id`, `user_id`, `certificate_pdf`, `uploaded_at`) VALUES
(3, 7, 1, 'uploads/certificates/cert_user_1_event_7_1788152085.pdf', '2026-08-31 04:54:45'),
(4, 10, 15, 'uploads/certificates/cert_user_15_event_10_1790608068.pdf', '2026-09-28 15:07:48'),
(8, 25, 18, 'uploads/certificates/cert_user_18_event_25_1796210873.pdf', '2026-12-02 11:27:53'),
(9, 29, 18, 'uploads/certificates/cert_user_18_event_29_1796219152.pdf', '2026-12-02 13:44:07');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_id` int(10) UNSIGNED NOT NULL,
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
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_id`, `system_name`, `system_short_name`, `system_description`, `system_logo`, `favicon`, `barangay_name`, `barangay_address`, `municipality`, `province`, `official_name`, `official_position`, `official_email`, `official_contact_number`, `facebook_page_name`, `facebook_page_url`, `instagram_url`, `twitter_url`, `website_url`, `hero_title`, `hero_subtitle`, `about_title`, `about_description`, `footer_description`, `footer_address`, `footer_email`, `footer_contact`, `footer_copyright`, `allow_user_registration`, `require_terms_agreement`, `notify_new_event`, `notify_application_approved`, `notify_application_declined`, `notify_event_updated`, `notify_event_cancelled`, `notify_team_assignment`, `notify_event_reminder`, `email_notifications_enabled`, `sender_name`, `sender_email`, `maintenance_mode`, `maintenance_message`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'Milagroso Youth Event Registration System', 'Milagroso Youth', 'A centralized system for youth event registration and management.', 'public/logo_1787570062.png', 'public/MYER_Logo.png', 'Barangay Milagroso', 'Barangay Milagroso', 'Sogod', 'Southern Leyte', 'Barangay Official', 'SK Chairperson', 'contact@milagrosoyouth.ph', '09660210804', 'Milagroso Youth', 'https://www.facebook.com/profile.php?id=61554576793516', NULL, NULL, NULL, 'Empowering Milagroso Youth through Community Events', 'Discover and register for youth activities, sports, seminars and community events.', 'Building a Brighter Future for Barangay Milagroso', 'The Milagroso Youth Event Registration System connects young people with community activities and opportunities.', 'Empowering the youth of Barangay Milagroso through community events and active participation.', 'Barangay Milagroso, PH', 'contact@milagrosoyouth.ph', '09660210804', '© 2026 Milagroso Youth. All rights reserved.', 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 'Milagroso Youth', 'contact@milagrosoyouth.ph', 0, NULL, NULL, '2026-08-22 08:10:12', '2026-08-24 11:14:22');

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `team_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `team_number` int(10) UNSIGNED DEFAULT NULL,
  `team_name` varchar(100) NOT NULL,
  `leader_user_id` int(10) UNSIGNED DEFAULT NULL,
  `maximum_members` int(10) UNSIGNED DEFAULT NULL,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teams`
--

INSERT INTO `teams` (`team_id`, `event_id`, `team_number`, `team_name`, `leader_user_id`, `maximum_members`, `created_by`, `created_at`, `updated_at`) VALUES
(5, 7, NULL, 'Team 1', NULL, NULL, 1, '2026-08-31 04:18:33', '2026-08-31 04:18:33'),
(12, 31, NULL, 'Team 1', NULL, NULL, 1, '2026-12-02 15:14:09', '2026-12-02 15:14:09'),
(13, 31, NULL, 'Team 2', NULL, NULL, 1, '2026-12-02 15:14:13', '2026-12-02 15:14:13'),
(14, 31, NULL, 'Team 3', NULL, NULL, 1, '2026-12-02 15:14:18', '2026-12-02 15:14:18'),
(15, 31, NULL, 'Team 4', NULL, NULL, 1, '2026-12-02 15:14:25', '2026-12-02 15:14:25'),
(16, 31, NULL, 'Team 5', NULL, NULL, 1, '2026-12-02 15:14:31', '2026-12-02 15:14:31');

-- --------------------------------------------------------

--
-- Table structure for table `team_assignment_history`
--

CREATE TABLE `team_assignment_history` (
  `history_id` bigint(20) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `old_team_id` int(10) UNSIGNED DEFAULT NULL,
  `new_team_id` int(10) UNSIGNED DEFAULT NULL,
  `action_type` enum('Assigned','Moved','Removed','Leader Assigned','Leader Removed') NOT NULL,
  `changed_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `team_members`
--

CREATE TABLE `team_members` (
  `team_member_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `team_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `member_role` enum('Leader','Member') NOT NULL DEFAULT 'Member',
  `assigned_by` int(10) UNSIGNED NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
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
  `account_status` enum('Pending','Active','Declined','Inactive') NOT NULL DEFAULT 'Pending',
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `first_name`, `last_name`, `gender`, `birthday`, `barangay_address`, `purok`, `civil_status`, `youth_classification`, `sk_voter`, `contact_number`, `email`, `password`, `profile_picture`, `terms_agreed`, `terms_agreed_at`, `account_status`, `email_verified`, `last_login_at`, `created_at`, `updated_at`) VALUES
(18, 'Mark', 'Saludes', 'Male', '2006-07-18', 'Milagroso', 'Purok 1', 'Single', 'In-School Youth', 'Yes', '09546464564', 'matiromark@gmail.com', '$2y$10$BRi3ru3tX0azqHriV4DBYeEnSFzkQUo1VIyglzi0DPdTwGxi7B2Hy', 'uploads/user_18_1796196169.png', 1, '2026-11-28 20:46:51', 'Active', 1, NULL, '2026-11-28 12:46:51', '2026-12-02 07:22:49'),
(22, 'Jake', 'Matiro', 'Male', '2005-06-08', 'Milagroso', 'Purok 1', 'Single', 'Out-of-School Youth', 'Yes', '09564565665', 'jakematiro@gmail.com', '$2y$10$QWBdE/J267YAaxdbsi.yJeBWkxhjuo3UNrAOl/vw1qaNEXOJpsIXy', NULL, 1, '2026-12-02 22:18:04', 'Active', 1, NULL, '2026-12-02 14:18:04', '2026-12-02 14:29:59');

-- --------------------------------------------------------

--
-- Table structure for table `user_activity_logs`
--

CREATE TABLE `user_activity_logs` (
  `log_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `action_type` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `related_table` varchar(100) DEFAULT NULL,
  `related_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_badges`
--

CREATE TABLE `user_badges` (
  `user_badge_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `badge_id` int(10) UNSIGNED NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure for view `approved_event_participants`
--
DROP TABLE IF EXISTS `approved_event_participants`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `approved_event_participants`  AS SELECT `ea`.`application_id` AS `application_id`, `ea`.`event_id` AS `event_id`, `ea`.`user_id` AS `user_id`, `u`.`first_name` AS `first_name`, `u`.`last_name` AS `last_name`, `u`.`gender` AS `gender`, `u`.`purok` AS `purok`, `u`.`contact_number` AS `contact_number`, `u`.`email` AS `email`, `ea`.`applied_at` AS `applied_at`, `ea`.`reviewed_at` AS `reviewed_at` FROM (`event_applications` `ea` join `users` `u` on(`u`.`user_id` = `ea`.`user_id`)) WHERE `ea`.`application_status` = 'Approved' ;

-- --------------------------------------------------------

--
-- Structure for view `available_team_participants`
--
DROP TABLE IF EXISTS `available_team_participants`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `available_team_participants`  AS SELECT `ea`.`event_id` AS `event_id`, `ea`.`application_id` AS `application_id`, `u`.`user_id` AS `user_id`, `u`.`first_name` AS `first_name`, `u`.`last_name` AS `last_name`, `u`.`gender` AS `gender`, `u`.`purok` AS `purok`, `u`.`contact_number` AS `contact_number`, `u`.`email` AS `email` FROM ((`event_applications` `ea` join `users` `u` on(`u`.`user_id` = `ea`.`user_id`)) left join `team_members` `tm` on(`tm`.`event_id` = `ea`.`event_id` and `tm`.`user_id` = `ea`.`user_id`)) WHERE `ea`.`application_status` = 'Approved' AND `tm`.`team_member_id` is null ;

-- --------------------------------------------------------

--
-- Structure for view `event_application_summary`
--
DROP TABLE IF EXISTS `event_application_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `event_application_summary`  AS SELECT `e`.`event_id` AS `event_id`, `e`.`event_title` AS `event_title`, `e`.`maximum_participants` AS `maximum_participants`, count(`ea`.`application_id`) AS `total_applications`, sum(case when `ea`.`application_status` = 'Pending' then 1 else 0 end) AS `pending_applications`, sum(case when `ea`.`application_status` = 'Approved' then 1 else 0 end) AS `approved_applications`, sum(case when `ea`.`application_status` = 'Declined' then 1 else 0 end) AS `declined_applications`, sum(case when `ea`.`application_status` = 'Cancelled' then 1 else 0 end) AS `cancelled_applications`, greatest(`e`.`maximum_participants` - sum(case when `ea`.`application_status` = 'Approved' then 1 else 0 end),0) AS `remaining_slots` FROM (`events` `e` left join `event_applications` `ea` on(`ea`.`event_id` = `e`.`event_id`)) GROUP BY `e`.`event_id`, `e`.`event_title`, `e`.`maximum_participants` ;

-- --------------------------------------------------------

--
-- Structure for view `event_attendance_summary`
--
DROP TABLE IF EXISTS `event_attendance_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `event_attendance_summary`  AS SELECT `e`.`event_id` AS `event_id`, `e`.`event_title` AS `event_title`, sum(case when `a`.`attendance_status` = 'Present' then 1 else 0 end) AS `total_present`, sum(case when `a`.`attendance_status` = 'Absent' then 1 else 0 end) AS `total_absent`, sum(case when `a`.`attendance_status` = 'Not Recorded' then 1 else 0 end) AS `not_recorded` FROM (`events` `e` left join `attendance` `a` on(`a`.`event_id` = `e`.`event_id`)) GROUP BY `e`.`event_id`, `e`.`event_title` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `admin_activity_logs`
--
ALTER TABLE `admin_activity_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`announcement_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `application_status_history`
--
ALTER TABLE `application_status_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `application_id` (`application_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendance_id`),
  ADD UNIQUE KEY `unique_attendance` (`event_id`,`user_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indexes for table `backup_history`
--
ALTER TABLE `backup_history`
  ADD PRIMARY KEY (`backup_id`);

--
-- Indexes for table `badges`
--
ALTER TABLE `badges`
  ADD PRIMARY KEY (`badge_id`),
  ADD UNIQUE KEY `badge_code` (`badge_code`);

--
-- Indexes for table `calendar_saved_events`
--
ALTER TABLE `calendar_saved_events`
  ADD PRIMARY KEY (`calendar_save_id`),
  ADD UNIQUE KEY `uq_user_event_calendar` (`user_id`,`event_id`),
  ADD KEY `idx_calendar_saved_event` (`event_id`);

--
-- Indexes for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`email_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `application_id` (`application_id`),
  ADD KEY `notification_id` (`notification_id`);

--
-- Indexes for table `evaluation_questions`
--
ALTER TABLE `evaluation_questions`
  ADD PRIMARY KEY (`question_id`),
  ADD KEY `idx_eval_q_event` (`event_id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`event_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_event_date` (`event_date`),
  ADD KEY `idx_event_status` (`event_status`,`registration_status`);

--
-- Indexes for table `event_applications`
--
ALTER TABLE `event_applications`
  ADD PRIMARY KEY (`application_id`),
  ADD UNIQUE KEY `unique_application` (`event_id`,`user_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `reviewed_by` (`reviewed_by`),
  ADD KEY `idx_application_status` (`application_status`),
  ADD KEY `idx_event_application_status` (`event_id`,`application_status`);

--
-- Indexes for table `event_categories`
--
ALTER TABLE `event_categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `event_evaluations`
--
ALTER TABLE `event_evaluations`
  ADD PRIMARY KEY (`evaluation_id`),
  ADD UNIQUE KEY `unique_user_event_eval` (`event_id`,`user_id`);

--
-- Indexes for table `event_evaluation_answers`
--
ALTER TABLE `event_evaluation_answers`
  ADD PRIMARY KEY (`answer_id`),
  ADD KEY `evaluation_id` (`evaluation_id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `event_highlights`
--
ALTER TABLE `event_highlights`
  ADD PRIMARY KEY (`highlight_id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `event_reminders`
--
ALTER TABLE `event_reminders`
  ADD PRIMARY KEY (`reminder_id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `event_requirements`
--
ALTER TABLE `event_requirements`
  ADD PRIMARY KEY (`requirement_id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `event_updates`
--
ALTER TABLE `event_updates`
  ADD PRIMARY KEY (`update_id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `generated_reports`
--
ALTER TABLE `generated_reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `generated_by` (`generated_by`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `application_id` (`application_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `notification_recipients`
--
ALTER TABLE `notification_recipients`
  ADD PRIMARY KEY (`recipient_id`),
  ADD UNIQUE KEY `unique_notification_recipient` (`notification_id`,`user_id`),
  ADD KEY `idx_user_notifications` (`user_id`,`is_read`);

--
-- Indexes for table `participant_certificates`
--
ALTER TABLE `participant_certificates`
  ADD PRIMARY KEY (`cert_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_id`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`team_id`),
  ADD UNIQUE KEY `unique_team_name` (`event_id`,`team_name`),
  ADD KEY `leader_user_id` (`leader_user_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `team_assignment_history`
--
ALTER TABLE `team_assignment_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `old_team_id` (`old_team_id`),
  ADD KEY `new_team_id` (`new_team_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `team_members`
--
ALTER TABLE `team_members`
  ADD PRIMARY KEY (`team_member_id`),
  ADD UNIQUE KEY `unique_user_event_team` (`event_id`,`user_id`),
  ADD KEY `team_id` (`team_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `assigned_by` (`assigned_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_user_name` (`last_name`,`first_name`),
  ADD KEY `idx_user_purok` (`purok`),
  ADD KEY `idx_user_classification` (`youth_classification`);

--
-- Indexes for table `user_activity_logs`
--
ALTER TABLE `user_activity_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_badges`
--
ALTER TABLE `user_badges`
  ADD PRIMARY KEY (`user_badge_id`),
  ADD UNIQUE KEY `unique_user_badge` (`user_id`,`badge_id`),
  ADD KEY `badge_id` (`badge_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `admin_activity_logs`
--
ALTER TABLE `admin_activity_logs`
  MODIFY `log_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `announcement_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `application_status_history`
--
ALTER TABLE `application_status_history`
  MODIFY `history_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `attendance_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `backup_history`
--
ALTER TABLE `backup_history`
  MODIFY `backup_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `badges`
--
ALTER TABLE `badges`
  MODIFY `badge_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `calendar_saved_events`
--
ALTER TABLE `calendar_saved_events`
  MODIFY `calendar_save_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `email_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=203;

--
-- AUTO_INCREMENT for table `evaluation_questions`
--
ALTER TABLE `evaluation_questions`
  MODIFY `question_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `event_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `event_applications`
--
ALTER TABLE `event_applications`
  MODIFY `application_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `event_categories`
--
ALTER TABLE `event_categories`
  MODIFY `category_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `event_evaluations`
--
ALTER TABLE `event_evaluations`
  MODIFY `evaluation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `event_evaluation_answers`
--
ALTER TABLE `event_evaluation_answers`
  MODIFY `answer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `event_highlights`
--
ALTER TABLE `event_highlights`
  MODIFY `highlight_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `event_reminders`
--
ALTER TABLE `event_reminders`
  MODIFY `reminder_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `event_requirements`
--
ALTER TABLE `event_requirements`
  MODIFY `requirement_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `event_updates`
--
ALTER TABLE `event_updates`
  MODIFY `update_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `generated_reports`
--
ALTER TABLE `generated_reports`
  MODIFY `report_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=179;

--
-- AUTO_INCREMENT for table `notification_recipients`
--
ALTER TABLE `notification_recipients`
  MODIFY `recipient_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=187;

--
-- AUTO_INCREMENT for table `participant_certificates`
--
ALTER TABLE `participant_certificates`
  MODIFY `cert_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `setting_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `team_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `team_assignment_history`
--
ALTER TABLE `team_assignment_history`
  MODIFY `history_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `team_members`
--
ALTER TABLE `team_members`
  MODIFY `team_member_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `user_activity_logs`
--
ALTER TABLE `user_activity_logs`
  MODIFY `log_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_badges`
--
ALTER TABLE `user_badges`
  MODIFY `user_badge_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_activity_logs`
--
ALTER TABLE `admin_activity_logs`
  ADD CONSTRAINT `admin_activity_logs_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE CASCADE;

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `admins` (`admin_id`);

--
-- Constraints for table `application_status_history`
--
ALTER TABLE `application_status_history`
  ADD CONSTRAINT `application_status_history_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `event_applications` (`application_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `application_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_3` FOREIGN KEY (`recorded_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL;

--
-- Constraints for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD CONSTRAINT `email_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `email_logs_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `email_logs_ibfk_3` FOREIGN KEY (`application_id`) REFERENCES `event_applications` (`application_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `email_logs_ibfk_4` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`notification_id`) ON DELETE SET NULL;

--
-- Constraints for table `evaluation_questions`
--
ALTER TABLE `evaluation_questions`
  ADD CONSTRAINT `fk_eval_q_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `event_categories` (`category_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `events_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `admins` (`admin_id`);

--
-- Constraints for table `event_applications`
--
ALTER TABLE `event_applications`
  ADD CONSTRAINT `event_applications_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_applications_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_applications_ibfk_3` FOREIGN KEY (`reviewed_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL;

--
-- Constraints for table `event_evaluation_answers`
--
ALTER TABLE `event_evaluation_answers`
  ADD CONSTRAINT `event_evaluation_answers_ibfk_1` FOREIGN KEY (`evaluation_id`) REFERENCES `event_evaluations` (`evaluation_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_evaluation_answers_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `evaluation_questions` (`question_id`) ON DELETE CASCADE;

--
-- Constraints for table `event_highlights`
--
ALTER TABLE `event_highlights`
  ADD CONSTRAINT `event_highlights_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE;

--
-- Constraints for table `event_reminders`
--
ALTER TABLE `event_reminders`
  ADD CONSTRAINT `event_reminders_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE;

--
-- Constraints for table `event_requirements`
--
ALTER TABLE `event_requirements`
  ADD CONSTRAINT `event_requirements_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE;

--
-- Constraints for table `event_updates`
--
ALTER TABLE `event_updates`
  ADD CONSTRAINT `event_updates_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_updates_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `admins` (`admin_id`);

--
-- Constraints for table `generated_reports`
--
ALTER TABLE `generated_reports`
  ADD CONSTRAINT `generated_reports_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `generated_reports_ibfk_2` FOREIGN KEY (`generated_by`) REFERENCES `admins` (`admin_id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`application_id`) REFERENCES `event_applications` (`application_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `notifications_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL;

--
-- Constraints for table `notification_recipients`
--
ALTER TABLE `notification_recipients`
  ADD CONSTRAINT `notification_recipients_ibfk_1` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`notification_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notification_recipients_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD CONSTRAINT `system_settings_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL;

--
-- Constraints for table `teams`
--
ALTER TABLE `teams`
  ADD CONSTRAINT `teams_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teams_ibfk_2` FOREIGN KEY (`leader_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `teams_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `admins` (`admin_id`);

--
-- Constraints for table `team_assignment_history`
--
ALTER TABLE `team_assignment_history`
  ADD CONSTRAINT `team_assignment_history_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `team_assignment_history_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `team_assignment_history_ibfk_3` FOREIGN KEY (`old_team_id`) REFERENCES `teams` (`team_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `team_assignment_history_ibfk_4` FOREIGN KEY (`new_team_id`) REFERENCES `teams` (`team_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `team_assignment_history_ibfk_5` FOREIGN KEY (`changed_by`) REFERENCES `admins` (`admin_id`);

--
-- Constraints for table `team_members`
--
ALTER TABLE `team_members`
  ADD CONSTRAINT `team_members_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `team_members_ibfk_2` FOREIGN KEY (`team_id`) REFERENCES `teams` (`team_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `team_members_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `team_members_ibfk_4` FOREIGN KEY (`assigned_by`) REFERENCES `admins` (`admin_id`);

--
-- Constraints for table `user_activity_logs`
--
ALTER TABLE `user_activity_logs`
  ADD CONSTRAINT `user_activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_badges`
--
ALTER TABLE `user_badges`
  ADD CONSTRAINT `user_badges_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_badges_ibfk_2` FOREIGN KEY (`badge_id`) REFERENCES `badges` (`badge_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
