SET FOREIGN_KEY_CHECKS=0;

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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admins` (`admin_id`,`first_name`,`last_name`,`position`,`email`,`contact_number`,`password`,`profile_picture`,`account_status`,`last_login_at`,`created_at`,`updated_at`) VALUES ('1','Joel','Saludes Jr.','System  Developer','saludesjoeljr@gmail.com','09262922789','$2y$10$3HvFVu6b6UpUsKhSf2mosOZ.P3IixCCfXbMX/h08D7YnaGvvtWf8W','public/uploads/admins/admin_1787572951.jpg','Active',NULL,'2026-08-24 10:04:42','2026-08-24 20:02:31');
INSERT INTO `admins` (`admin_id`,`first_name`,`last_name`,`position`,`email`,`contact_number`,`password`,`profile_picture`,`account_status`,`last_login_at`,`created_at`,`updated_at`) VALUES ('4','Jessa','Saludes','SK Treasurer','saludesjessamae@gmail.com','09435345435','$2y$10$RcXRSxMbPaFL0dVe7PcwCeE7PTTuZ3FZj2AeGCAEN2VP1qU2FZLpq','public/uploads/admins/admin_1787578324.jpg','Active',NULL,'2026-08-24 21:31:52','2026-08-24 21:32:04');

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
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('1','1','Pending','Approved',NULL,'1','2026-08-24 16:55:23');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('2','1','Approved','Declined',NULL,'1','2026-08-24 20:41:08');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('3','1','Declined','Declined',NULL,'1','2026-08-24 20:41:13');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('4','1','Declined','Declined',NULL,'1','2026-08-24 20:41:18');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('5','1','Declined','Approved',NULL,'1','2026-08-24 20:42:03');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('6','1','Approved','Declined',NULL,'1','2026-08-24 21:44:41');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('7','1','Declined','Cancelled',NULL,'1','2026-08-24 21:44:58');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('8','1','Cancelled','Approved',NULL,'1','2026-08-24 21:45:57');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('9','1','Approved','Declined',NULL,'1','2026-08-24 22:02:48');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('10','1','Declined','Cancelled',NULL,'1','2026-08-24 22:03:31');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('11','2','Pending','Approved',NULL,'1','2026-08-24 22:22:35');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('12','1','Cancelled','Approved',NULL,'1','2026-08-24 22:23:09');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('13','2','Approved','Declined',NULL,'1','2026-08-24 22:32:05');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('14','1','Approved','Declined',NULL,'1','2026-08-24 22:32:09');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('15','1','Declined','Declined',NULL,'1','2026-08-24 22:32:13');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('16','1','Declined','Approved',NULL,'1','2026-08-24 22:39:36');
INSERT INTO `application_status_history` (`history_id`,`application_id`,`old_status`,`new_status`,`reason`,`changed_by`,`changed_at`) VALUES ('17','2','Declined','Approved',NULL,'1','2026-08-24 22:39:42');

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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `attendance` (`attendance_id`,`event_id`,`user_id`,`attendance_status`,`check_in_time`,`signature_confirmed`,`recorded_by`,`notes`,`recorded_at`,`created_at`,`updated_at`) VALUES ('1','1','1','Present',NULL,'0','1',NULL,'2026-08-24 22:23:58','2026-08-24 16:56:47','2026-08-24 22:23:58');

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('1','1','1',NULL,NULL,'matiromark@gmail.com','New Event','New Event Posted: Milagroso Youth Basketball Tournament 2026','Hello Mark,\n\nA new community event has been posted: Milagroso Youth Basketball Tournament 2026.\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your account to apply!','Sent','0',NULL,'2026-08-24 16:03:53',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('2','1','1','1',NULL,'matiromark@gmail.com','Application Approved','Event Application Update: Milagroso Youth Basketball Tournament 2026','Hello Mark, your application status for \'Milagroso Youth Basketball Tournament 2026\' is now Approved.','Sent','0',NULL,'2026-08-24 16:55:28',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('3','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Event Update: Milagroso Youth Basketball Tournament 2027','Hello Mark,\n\nThe event \'Milagroso Youth Basketball Tournament 2027\' has been updated.','Sent','0',NULL,'2026-08-24 17:11:18',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('4','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Milagroso Youth Basketball Tournament 2026','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 17:15:07',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('5','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Milagroso Youth Basketball Tournament 2026','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 17:19:28',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('6','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Milagroso Youth Basketball Tournament 2026','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 17:19:58',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('7','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Milagroso Youth Basketball Tournament 2028','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 17:25:12',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('8','1',NULL,NULL,NULL,'matiromark@gmail.com','','Important Youth Member Information Update','Good day!\r\n\r\nWe would like to remind all selected youth members to review and keep their personal information updated in the Milagroso Youth Event Registration System.\r\n\r\nPlease make sure that your address, Purok, contact number, youth classification, SK voter status, and other personal details are correct and complete.\r\n\r\nAccurate information helps us maintain reliable youth records and provide appropriate updates regarding upcoming community events and activities.\r\n\r\nThank you for your cooperation.\r\n\r\nMilagroso Youth Administration','Sent','0',NULL,'2026-08-24 17:41:21',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('9','1',NULL,NULL,NULL,'matiromark@gmail.com','','Important Youth Member Information Update','Good day!\r\n\r\nWe would like to remind all selected youth members to review and keep their personal information updated in the Milagroso Youth Event Registration System.\r\n\r\nPlease make sure that your address, Purok, contact number, youth classification, SK voter status, and other personal details are correct and complete.\r\n\r\nAccurate information helps us maintain reliable youth records and provide appropriate updates regarding upcoming community events and activities.\r\n\r\nThank you for your cooperation.\r\n\r\nMilagroso Youth Administration','Sent','0',NULL,'2026-08-24 17:44:59',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('10','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Milagroso Youth Basketball Tournament 2028','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 20:37:43',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('11','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Milagroso Youth Basketball Tournament 2028','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 20:37:47',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('12','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Milagroso Youth Basketball Tournament 2028','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Milagroso Youth Basketball Tournament 2028\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 20:37:51',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('13','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Youth Basketball Tournament 2026','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 20:39:01',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('14','1','1','1',NULL,'matiromark@gmail.com','Application Declined','Event Application Update: Youth Basketball Tournament 2026','Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.','Sent','0',NULL,'2026-08-24 20:41:13',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('15','1','1','1',NULL,'matiromark@gmail.com','Application Declined','Event Application Update: Youth Basketball Tournament 2026','Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.','Sent','0',NULL,'2026-08-24 20:41:18',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('16','1','1','1',NULL,'matiromark@gmail.com','Application Declined','Event Application Update: Youth Basketball Tournament 2026','Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.','Sent','0',NULL,'2026-08-24 20:41:22',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('17','1','1','1',NULL,'matiromark@gmail.com','Application Approved','Event Application Update: Youth Basketball Tournament 2026','Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.','Sent','0',NULL,'2026-08-24 20:42:08',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('18','1',NULL,NULL,NULL,'matiromark@gmail.com','','Bayost','Wee Bayot','Sent','0',NULL,'2026-08-24 21:36:20',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('19','1','1','1',NULL,'matiromark@gmail.com','Application Declined','Event Application Update: Youth Basketball Tournament 2026','Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.','Sent','0',NULL,'2026-08-24 21:44:45',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('20','1','1','1',NULL,'matiromark@gmail.com','Application Approved','Event Application Update: Youth Basketball Tournament 2026','Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.','Sent','0',NULL,'2026-08-24 21:46:01',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('21','1','1',NULL,NULL,'matiromark@gmail.com','Event Cancelled','Official Notice: Cancellation of Youth Basketball Tournament 2026','Dear Mark Matiro,\n\nWe regret to inform you that the community event \'Youth Basketball Tournament 2026\' scheduled for September 20, 2026 has been officially cancelled. We apologize for any inconvenience caused.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 21:48:20',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('22','1','1',NULL,NULL,'matiromark@gmail.com','Event Cancelled','Official Notice: Cancellation of Youth Basketball Tournament 2026','Dear Mark Matiro,\n\nWe regret to inform you that the community event \'Youth Basketball Tournament 2026\' scheduled for September 20, 2026 has been officially cancelled. We apologize for any inconvenience caused.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 21:48:25',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('23','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Youth Basketball Tournament 2026','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 21:50:40',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('24','1','1','1',NULL,'matiromark@gmail.com','Application Declined','Event Application Update: Youth Basketball Tournament 2026','Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.','Sent','0',NULL,'2026-08-24 22:02:52',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('25','1','3',NULL,NULL,'matiromark@gmail.com','New Event','Official Invitation: New Community Event - Fun Run 2026','Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Fun Run 2026\'.\n\nDate: August 28, 2026\nVenue: Barangay Milagroso Location will Annouce Later\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 22:16:21',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('26','1','3','2',NULL,'matiromark@gmail.com','Application Approved','Event Application Update: Fun Run 2026','Hello Mark, your application status for \'Fun Run 2026\' is now Approved.','Sent','0',NULL,'2026-08-24 22:23:09',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('27','1','1','1',NULL,'matiromark@gmail.com','Application Approved','Event Application Update: Youth Basketball Tournament 2026','Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.','Sent','0',NULL,'2026-08-24 22:23:14',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('28','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Youth Basketball Tournament 2026','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 22:23:42',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('29','1','1',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Youth Basketball Tournament 2026','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Basketball Tournament 2026\' have been updated by the administration.\n\nDate: September 20, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 22:31:53',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('30','1','3','2',NULL,'matiromark@gmail.com','Application Declined','Event Application Update: Fun Run 2026','Hello Mark, your application status for \'Fun Run 2026\' is now Declined.','Sent','0',NULL,'2026-08-24 22:32:09',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('31','1','1','1',NULL,'matiromark@gmail.com','Application Declined','Event Application Update: Youth Basketball Tournament 2026','Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.','Sent','0',NULL,'2026-08-24 22:32:13',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('32','1','1','1',NULL,'matiromark@gmail.com','Application Declined','Event Application Update: Youth Basketball Tournament 2026','Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Declined.','Sent','0',NULL,'2026-08-24 22:32:17',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('33','1','4',NULL,NULL,'matiromark@gmail.com','New Event','Official Invitation: New Community Event - Youth VolleyballTournament 2026','Dear Mark Matiro,\n\nYou are cordially invited to participate in our newly launched community event: \'Youth VolleyballTournament 2026\'.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nLog in to your member portal to submit your application.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 22:33:58',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('34','1','1','1',NULL,'matiromark@gmail.com','Application Approved','Event Application Update: Youth Basketball Tournament 2026','Hello Mark, your application status for \'Youth Basketball Tournament 2026\' is now Approved.','Sent','0',NULL,'2026-08-24 22:39:40',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('35','1','3','2',NULL,'matiromark@gmail.com','Application Approved','Event Application Update: Fun Run 2026','Hello Mark, your application status for \'Fun Run 2026\' is now Approved.','Sent','0',NULL,'2026-08-24 22:39:47',NULL);
INSERT INTO `email_logs` (`email_id`,`user_id`,`event_id`,`application_id`,`notification_id`,`recipient_email`,`email_type`,`subject`,`message`,`delivery_status`,`send_attempts`,`error_message`,`queued_at`,`sent_at`) VALUES ('36','1','4',NULL,NULL,'matiromark@gmail.com','Event Updated','Official Update Notice: Youth Volleyball Tournament 2026','Dear Mark Matiro,\n\nWe would like to formally inform you that the event details for \'Youth Volleyball Tournament 2026\' have been updated by the administration.\n\nDate: August 26, 2026\nVenue: Barangay Milagroso Covered Court\n\nPlease review your participant dashboard for complete details.\n\nSincerely,\nMilagroso Youth Council','Sent','0',NULL,'2026-08-24 22:40:51',NULL);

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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `event_applications` (`application_id`,`event_id`,`user_id`,`application_status`,`application_message`,`emergency_contact_name`,`emergency_contact_number`,`shirt_size`,`joined_event_before`,`reason_for_joining`,`terms_agreed`,`decline_reason`,`reviewed_by`,`reviewed_at`,`applied_at`,`cancelled_at`,`updated_at`) VALUES ('1','1','1','Approved',NULL,'Merly Matiro','09450896162','Not Applicable','Yes','Karun Na Please Allow me','1',NULL,'1','2026-08-24 22:39:36','2026-08-24 16:35:07',NULL,'2026-08-24 22:39:36');
INSERT INTO `event_applications` (`application_id`,`event_id`,`user_id`,`application_status`,`application_message`,`emergency_contact_name`,`emergency_contact_number`,`shirt_size`,`joined_event_before`,`reason_for_joining`,`terms_agreed`,`decline_reason`,`reviewed_by`,`reviewed_at`,`applied_at`,`cancelled_at`,`updated_at`) VALUES ('2','3','1','Approved',NULL,'Merly Matiro','09450896162','M','Yes','Please let me join this time Please. Thank you','1',NULL,'1','2026-08-24 22:39:42','2026-08-24 22:18:26',NULL,'2026-08-24 22:39:42');
INSERT INTO `event_applications` (`application_id`,`event_id`,`user_id`,`application_status`,`application_message`,`emergency_contact_name`,`emergency_contact_number`,`shirt_size`,`joined_event_before`,`reason_for_joining`,`terms_agreed`,`decline_reason`,`reviewed_by`,`reviewed_at`,`applied_at`,`cancelled_at`,`updated_at`) VALUES ('3','4','1','Approved',NULL,'Joel Saludes Jr.','09450896162','M','Yes','Plea form now','1',NULL,NULL,'2026-08-24 22:37:30','2026-08-24 22:37:30',NULL,'2026-08-24 22:37:30');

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

INSERT INTO `event_categories` (`category_id`,`category_name`,`description`,`is_active`,`created_at`) VALUES ('1','Sports','Sports, tournaments and physical activities','1','2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`,`category_name`,`description`,`is_active`,`created_at`) VALUES ('2','Seminar','Seminars and workshops','1','2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`,`category_name`,`description`,`is_active`,`created_at`) VALUES ('3','Community Service','Community and volunteer activities','1','2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`,`category_name`,`description`,`is_active`,`created_at`) VALUES ('4','Education','Educational programs and activities','1','2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`,`category_name`,`description`,`is_active`,`created_at`) VALUES ('5','Leadership','Leadership activities and programs','1','2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`,`category_name`,`description`,`is_active`,`created_at`) VALUES ('6','Environment','Environmental activities','1','2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`,`category_name`,`description`,`is_active`,`created_at`) VALUES ('7','Youth Development','Youth development programs','1','2026-08-22 16:10:12');
INSERT INTO `event_categories` (`category_id`,`category_name`,`description`,`is_active`,`created_at`) VALUES ('8','Others','Other youth activities','1','2026-08-22 16:10:12');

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
  `participation_type` enum('Individual','Team-Based') NOT NULL DEFAULT 'Individual',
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
  PRIMARY KEY (`event_id`),
  KEY `category_id` (`category_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_event_date` (`event_date`),
  KEY `idx_event_status` (`event_status`,`registration_status`),
  CONSTRAINT `events_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `event_categories` (`category_id`) ON DELETE SET NULL,
  CONSTRAINT `events_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `admins` (`admin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `events` (`event_id`,`category_id`,`event_title`,`short_description`,`event_description`,`event_image`,`event_date`,`start_time`,`end_time`,`location`,`organizer_name`,`contact_person`,`contact_number`,`minimum_age`,`maximum_age`,`dress_code`,`what_to_bring`,`additional_information`,`registration_start`,`registration_deadline`,`maximum_participants`,`participation_type`,`registration_method`,`team_creation_method`,`number_of_teams`,`minimum_team_members`,`maximum_team_members`,`team_leader_required`,`registration_status`,`event_status`,`cancellation_reason`,`is_published`,`published_at`,`created_by`,`created_at`,`updated_at`,`organizer`,`age_requirement`) VALUES ('1','1','Youth Basketball Tournament 2026','Join the Milagroso Youth Basketball Tournament and showcase your skills, teamwork, and sportsmanship.','The Milagroso Youth Basketball Tournament 2026 is a community sports event for young residents. Participants will register individually and approved participants will be organized into teams by the administrator. The event aims to promote teamwork, sportsmanship, friendship, and active youth participation in the community.','uploads/events/1787558629_121991a40151cf3ad47ae68d0eae3cf9.jpg','2026-09-20','08:00:00','17:00:00','Barangay Milagroso Covered Court','Milagroso SK Officials','SK Chairperson (0934545343)',NULL,'12','20','Comfortable','Water Bottle,',NULL,'2026-08-24 16:08:00','2026-09-15 23:59:00','5','','Instant Registration','Not Applicable',NULL,NULL,NULL,'0','Open','Upcoming',NULL,'1','2026-08-24 16:03:49','1','2026-08-24 16:03:49','2026-08-24 22:31:49','Milagroso Youth Council','12 – 25 years old');
INSERT INTO `events` (`event_id`,`category_id`,`event_title`,`short_description`,`event_description`,`event_image`,`event_date`,`start_time`,`end_time`,`location`,`organizer_name`,`contact_person`,`contact_number`,`minimum_age`,`maximum_age`,`dress_code`,`what_to_bring`,`additional_information`,`registration_start`,`registration_deadline`,`maximum_participants`,`participation_type`,`registration_method`,`team_creation_method`,`number_of_teams`,`minimum_team_members`,`maximum_team_members`,`team_leader_required`,`registration_status`,`event_status`,`cancellation_reason`,`is_published`,`published_at`,`created_by`,`created_at`,`updated_at`,`organizer`,`age_requirement`) VALUES ('3','7','Fun Run 2026','fsf','sfdsfsd',NULL,'2026-08-28','22:07:00','22:10:00','Barangay Milagroso Location will Annouce Later','Milagroso Youth Council','SK Chairperson',NULL,'12','30','Casual / Comfortable','Valid ID, Water Bottle',NULL,'2026-08-24 22:07:00','2026-08-24 00:09:00','50','Individual','Requires Approval','Not Applicable',NULL,NULL,NULL,'0','Open','Upcoming',NULL,'1','2026-08-24 22:16:18','1','2026-08-24 22:16:18','2026-08-24 22:16:18','Milagroso Youth Council','12 – 30 years old');
INSERT INTO `events` (`event_id`,`category_id`,`event_title`,`short_description`,`event_description`,`event_image`,`event_date`,`start_time`,`end_time`,`location`,`organizer_name`,`contact_person`,`contact_number`,`minimum_age`,`maximum_age`,`dress_code`,`what_to_bring`,`additional_information`,`registration_start`,`registration_deadline`,`maximum_participants`,`participation_type`,`registration_method`,`team_creation_method`,`number_of_teams`,`minimum_team_members`,`maximum_team_members`,`team_leader_required`,`registration_status`,`event_status`,`cancellation_reason`,`is_published`,`published_at`,`created_by`,`created_at`,`updated_at`,`organizer`,`age_requirement`) VALUES ('4','1','Youth Volleyball Tournament 2026','Join the Milagroso Youth Basketball Tournament and showcase your skills, teamwork, and sportsmanship.','Go Go Join na','uploads/events/1787582034_MYER_Logo.png','2026-08-26','10:32:00','11:36:00','Barangay Milagroso Covered Court','Milagroso Youth Council','SK Chairperson (0934545343)',NULL,'12','30','Casual / Comfortable','Water Bottle',NULL,'2026-08-24 22:34:00','2026-08-24 22:36:00','10','','Instant Registration','Not Applicable',NULL,NULL,NULL,'0','Open','Upcoming',NULL,'1','2026-08-24 22:33:54','1','2026-08-24 22:33:54','2026-08-24 22:40:47','Milagroso Youth Council','12 – 30 years old');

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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `notification_recipients` (`recipient_id`,`notification_id`,`user_id`,`delivery_status`,`is_read`,`delivered_at`,`read_at`,`created_at`) VALUES ('1','1','1','Delivered','1',NULL,'2026-08-24 16:38:13','2026-08-24 16:35:07');
INSERT INTO `notification_recipients` (`recipient_id`,`notification_id`,`user_id`,`delivery_status`,`is_read`,`delivered_at`,`read_at`,`created_at`) VALUES ('2','2','1','Delivered','1',NULL,'2026-08-24 22:38:43','2026-08-24 22:18:26');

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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `notifications` (`notification_id`,`notification_type`,`title`,`message`,`event_id`,`application_id`,`created_by`,`created_at`) VALUES ('1','Application Submitted','Application Submitted','Your application for \"Milagroso Youth Basketball Tournament 2026\" has been submitted and is pending review.','1','1','1','2026-08-24 16:35:07');
INSERT INTO `notifications` (`notification_id`,`notification_type`,`title`,`message`,`event_id`,`application_id`,`created_by`,`created_at`) VALUES ('2','Application Submitted','Application Submitted','Your application for \"Fun Run 2026\" has been submitted and is pending review.','3','2','1','2026-08-24 22:18:26');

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

INSERT INTO `system_settings` (`setting_id`,`system_name`,`system_short_name`,`system_description`,`system_logo`,`favicon`,`barangay_name`,`barangay_address`,`municipality`,`province`,`official_name`,`official_position`,`official_email`,`official_contact_number`,`facebook_page_name`,`facebook_page_url`,`instagram_url`,`twitter_url`,`website_url`,`hero_title`,`hero_subtitle`,`about_title`,`about_description`,`footer_description`,`footer_address`,`footer_email`,`footer_contact`,`footer_copyright`,`allow_user_registration`,`require_terms_agreement`,`notify_new_event`,`notify_application_approved`,`notify_application_declined`,`notify_event_updated`,`notify_event_cancelled`,`notify_team_assignment`,`notify_event_reminder`,`email_notifications_enabled`,`sender_name`,`sender_email`,`maintenance_mode`,`maintenance_message`,`updated_by`,`created_at`,`updated_at`) VALUES ('1','Milagroso Youth Event Registration System','Milagroso Youth','A centralized system for youth event registration and management.','public/logo_1787570062.png','public/MYER_Logo.png','Barangay Milagroso','Barangay Milagroso','Sogod','Southern Leyte','Barangay Official','SK Chairperson','contact@milagrosoyouth.ph','09660210804','Milagroso Youth','https://www.facebook.com/profile.php?id=61554576793516',NULL,NULL,NULL,'Empowering Milagroso Youth through Community Events','Discover and register for youth activities, sports, seminars and community events.','Building a Brighter Future for Barangay Milagroso','The Milagroso Youth Event Registration System connects young people with community activities and opportunities.','Empowering the youth of Barangay Milagroso through community events and active participation.','Barangay Milagroso, PH','contact@milagrosoyouth.ph','09660210804','© 2026 Milagroso Youth. All rights reserved.','1','1','1','1','1','1','1','1','1','1','Milagroso Youth','contact@milagrosoyouth.ph','0',NULL,NULL,'2026-08-22 16:10:12','2026-08-24 19:14:22');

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`user_id`,`first_name`,`last_name`,`gender`,`birthday`,`barangay_address`,`purok`,`civil_status`,`youth_classification`,`sk_voter`,`contact_number`,`email`,`password`,`profile_picture`,`terms_agreed`,`terms_agreed_at`,`account_status`,`email_verified`,`last_login_at`,`created_at`,`updated_at`) VALUES ('1','Mark','Matiro','Male','2006-07-08','Milagroso','Purok 2','Married','In-School Youth','Yes','09262922789','matiromark@gmail.com','$2y$10$CLccThIkTNb7C00SdO4tvOtnVGVdd1L/4IuFQTv66DyRaCwPKtjDq','uploads/user_1_1787390035.jpg','1','2026-08-22 16:46:39','Active','1',NULL,'2026-08-22 16:46:39','2026-08-24 20:48:59');

SET FOREIGN_KEY_CHECKS=1;
