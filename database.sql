-- ============================================================================
-- UniConnect – Student Community Management System
-- Complete MySQL Database Schema & Realistic Demo Data
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `uniconnect`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `uniconnect`;

-- Disable FK checks during clean import
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `platform_settings`;
DROP TABLE IF EXISTS `academic_events`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `moderation_logs`;
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `conversation_members`;
DROP TABLE IF EXISTS `conversations`;
DROP TABLE IF EXISTS `follows`;
DROP TABLE IF EXISTS `friendships`;
DROP TABLE IF EXISTS `saved_resources`;
DROP TABLE IF EXISTS `resource_downloads`;
DROP TABLE IF EXISTS `resources`;
DROP TABLE IF EXISTS `saved_posts`;
DROP TABLE IF EXISTS `comment_likes`;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `post_likes`;
DROP TABLE IF EXISTS `post_images`;
DROP TABLE IF EXISTS `post_subjects`;
DROP TABLE IF EXISTS `community_posts`;
DROP TABLE IF EXISTS `posts`;
DROP TABLE IF EXISTS `community_join_requests`;
DROP TABLE IF EXISTS `community_members`;
DROP TABLE IF EXISTS `communities`;
DROP TABLE IF EXISTS `community_categories`;
DROP TABLE IF EXISTS `subjects`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `user_profiles`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `academic_years`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `faculties`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. ROLES
-- ----------------------------------------------------------------------------
CREATE TABLE `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. FACULTIES
-- ----------------------------------------------------------------------------
CREATE TABLE `faculties` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `code` VARCHAR(20) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_faculties_name` (`name`),
  UNIQUE KEY `uq_faculties_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. DEPARTMENTS
-- ----------------------------------------------------------------------------
CREATE TABLE `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `faculty_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `code` VARCHAR(20) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_departments_faculty` (`faculty_id`),
  UNIQUE KEY `uq_departments_faculty_name` (`faculty_id`, `name`),
  CONSTRAINT `fk_departments_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. ACADEMIC YEARS
-- ----------------------------------------------------------------------------
CREATE TABLE `academic_years` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `level_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_academic_years_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. USERS
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `student_id` VARCHAR(40) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `faculty_id` INT UNSIGNED DEFAULT NULL,
  `department_id` INT UNSIGNED DEFAULT NULL,
  `academic_year_id` INT UNSIGNED DEFAULT NULL,
  `profile_picture` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active', 'suspended', 'pending') NOT NULL DEFAULT 'active',
  `remember_token` VARCHAR(255) DEFAULT NULL,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_student_id` (`student_id`),
  KEY `idx_users_role` (`role_id`),
  KEY `idx_users_faculty` (`faculty_id`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_full_name` (`full_name`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_users_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_academic_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. USER PROFILES
-- ----------------------------------------------------------------------------
CREATE TABLE `user_profiles` (
  `user_id` INT UNSIGNED NOT NULL,
  `bio` TEXT DEFAULT NULL,
  `interests` VARCHAR(255) DEFAULT NULL,
  `cover_image` VARCHAR(255) DEFAULT NULL,
  `profile_visibility` ENUM('public', 'friends', 'private') NOT NULL DEFAULT 'public',
  `show_email` TINYINT(1) NOT NULL DEFAULT 0,
  `show_student_id` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_user_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. PASSWORD RESETS & LOGIN ATTEMPTS
-- ----------------------------------------------------------------------------
CREATE TABLE `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_password_resets_user` (`user_id`),
  KEY `idx_password_resets_token` (`token_hash`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `identifier` VARCHAR(160) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_identifier` (`identifier`, `attempted_at`),
  KEY `idx_login_attempts_ip` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. SUBJECTS & COMMUNITY CATEGORIES
-- ----------------------------------------------------------------------------
CREATE TABLE `subjects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `faculty_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(120) NOT NULL,
  `code` VARCHAR(30) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subjects_code` (`code`),
  KEY `idx_subjects_faculty` (`faculty_id`),
  CONSTRAINT `fk_subjects_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `community_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(90) NOT NULL,
  `icon` VARCHAR(60) DEFAULT 'fa-users',
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_community_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. COMMUNITIES
-- ----------------------------------------------------------------------------
CREATE TABLE `communities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `description` TEXT NOT NULL,
  `profile_image` VARCHAR(255) DEFAULT NULL,
  `cover_image` VARCHAR(255) DEFAULT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `faculty_id` INT UNSIGNED DEFAULT NULL,
  `privacy_type` ENUM('public', 'private') NOT NULL DEFAULT 'public',
  `rules` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('active', 'archived') NOT NULL DEFAULT 'active',
  `members_count` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_communities_slug` (`slug`),
  KEY `idx_communities_category` (`category_id`),
  KEY `idx_communities_faculty` (`faculty_id`),
  KEY `idx_communities_privacy` (`privacy_type`),
  KEY `idx_communities_members_count` (`members_count`),
  CONSTRAINT `fk_communities_category` FOREIGN KEY (`category_id`) REFERENCES `community_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_communities_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_communities_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `community_members` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `community_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `role` ENUM('member', 'moderator', 'owner') NOT NULL DEFAULT 'member',
  `joined_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_community_member` (`community_id`, `user_id`),
  KEY `idx_cm_user` (`user_id`),
  CONSTRAINT `fk_cm_community` FOREIGN KEY (`community_id`) REFERENCES `communities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `community_join_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `community_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `message` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cjr_pending` (`community_id`, `user_id`, `status`),
  KEY `idx_cjr_user` (`user_id`),
  CONSTRAINT `fk_cjr_community` FOREIGN KEY (`community_id`) REFERENCES `communities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cjr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cjr_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. POSTS & INTERACTIONS
-- ----------------------------------------------------------------------------
CREATE TABLE `posts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) DEFAULT NULL,
  `content` TEXT NOT NULL,
  `post_type` ENUM('text', 'image', 'resource', 'question', 'announcement') NOT NULL DEFAULT 'text',
  `visibility` ENUM('public', 'friends', 'community') NOT NULL DEFAULT 'public',
  `shared_post_id` INT UNSIGNED DEFAULT NULL,
  `likes_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `comments_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `shares_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('active', 'removed') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_posts_user` (`user_id`),
  KEY `idx_posts_type` (`post_type`),
  KEY `idx_posts_status_created` (`status`, `created_at`),
  KEY `idx_posts_likes` (`likes_count`),
  CONSTRAINT `fk_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_posts_shared` FOREIGN KEY (`shared_post_id`) REFERENCES `posts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `community_posts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `community_id` INT UNSIGNED NOT NULL,
  `post_id` INT UNSIGNED NOT NULL,
  `is_announcement` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_community_post` (`community_id`, `post_id`),
  KEY `idx_cp_post` (`post_id`),
  CONSTRAINT `fk_cp_community` FOREIGN KEY (`community_id`) REFERENCES `communities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cp_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `post_subjects` (
  `post_id` INT UNSIGNED NOT NULL,
  `subject_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`post_id`, `subject_id`),
  KEY `idx_ps_subject` (`subject_id`),
  CONSTRAINT `fk_ps_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ps_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `post_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `post_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_post_images_post` (`post_id`),
  CONSTRAINT `fk_post_images_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `post_likes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `post_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_post_like` (`post_id`, `user_id`),
  KEY `idx_post_likes_user` (`user_id`),
  CONSTRAINT `fk_post_likes_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_post_likes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `comments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `post_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `content` TEXT NOT NULL,
  `likes_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('active', 'removed') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comments_post` (`post_id`, `status`),
  KEY `idx_comments_user` (`user_id`),
  KEY `idx_comments_parent` (`parent_id`),
  CONSTRAINT `fk_comments_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comments_parent` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `comment_likes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `comment_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_comment_like` (`comment_id`, `user_id`),
  KEY `idx_comment_likes_user` (`user_id`),
  CONSTRAINT `fk_comment_likes_comment` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comment_likes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `saved_posts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `post_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_saved_post` (`user_id`, `post_id`),
  CONSTRAINT `fk_saved_posts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_saved_posts_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. EDUCATIONAL RESOURCES
-- ----------------------------------------------------------------------------
CREATE TABLE `resources` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `community_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `subject_id` INT UNSIGNED DEFAULT NULL,
  `academic_year_id` INT UNSIGNED DEFAULT NULL,
  `faculty_id` INT UNSIGNED DEFAULT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `file_ext` VARCHAR(15) NOT NULL,
  `mime_type` VARCHAR(120) NOT NULL,
  `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `download_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('active', 'removed') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_resources_user` (`user_id`),
  KEY `idx_resources_faculty` (`faculty_id`),
  KEY `idx_resources_subject` (`subject_id`),
  KEY `idx_resources_year` (`academic_year_id`),
  KEY `idx_resources_status` (`status`),
  CONSTRAINT `fk_resources_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_resources_community` FOREIGN KEY (`community_id`) REFERENCES `communities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_resources_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_resources_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_resources_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `resource_downloads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `resource_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `downloaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rd_resource` (`resource_id`),
  KEY `idx_rd_user` (`user_id`),
  CONSTRAINT `fk_rd_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rd_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `saved_resources` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `resource_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_saved_resource` (`user_id`, `resource_id`),
  CONSTRAINT `fk_sr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sr_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. FRIENDSHIPS & FOLLOWS
-- ----------------------------------------------------------------------------
CREATE TABLE `friendships` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `requester_id` INT UNSIGNED NOT NULL,
  `addressee_id` INT UNSIGNED NOT NULL,
  `status` ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_friendship_pair` (`requester_id`, `addressee_id`),
  KEY `idx_friendships_addressee` (`addressee_id`, `status`),
  CONSTRAINT `fk_friendships_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_friendships_addressee` FOREIGN KEY (`addressee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `follows` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `follower_id` INT UNSIGNED NOT NULL,
  `following_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_follow_pair` (`follower_id`, `following_id`),
  KEY `idx_follows_following` (`following_id`),
  CONSTRAINT `fk_follows_follower` FOREIGN KEY (`follower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_follows_following` FOREIGN KEY (`following_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. MESSAGING SYSTEM
-- ----------------------------------------------------------------------------
CREATE TABLE `conversations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` ENUM('direct') NOT NULL DEFAULT 'direct',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `conversation_members` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `last_read_at` TIMESTAMP NULL DEFAULT NULL,
  `joined_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_conv_member` (`conversation_id`, `user_id`),
  KEY `idx_conv_members_user` (`user_id`),
  CONSTRAINT `fk_cm_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cm_conv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `content` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_conv_created` (`conversation_id`, `created_at`),
  KEY `idx_messages_sender` (`sender_id`),
  CONSTRAINT `fk_messages_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. NOTIFICATIONS
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `actor_id` INT UNSIGNED DEFAULT NULL,
  `type` VARCHAR(50) NOT NULL,
  `title` VARCHAR(140) NOT NULL,
  `message` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notifications_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. REPORTS, MODERATION & ACTIVITY LOGS
-- ----------------------------------------------------------------------------
CREATE TABLE `reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reporter_id` INT UNSIGNED NOT NULL,
  `target_type` ENUM('post', 'comment', 'resource', 'user', 'community') NOT NULL,
  `target_id` INT UNSIGNED NOT NULL,
  `reason` VARCHAR(120) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `status` ENUM('pending', 'reviewed', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending',
  `reviewed_by` INT UNSIGNED DEFAULT NULL,
  `resolution_note` VARCHAR(255) DEFAULT NULL,
  `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reports_status` (`status`, `created_at`),
  KEY `idx_reports_target` (`target_type`, `target_id`),
  CONSTRAINT `fk_reports_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reports_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `moderation_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `moderator_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(80) NOT NULL,
  `target_type` VARCHAR(40) NOT NULL,
  `target_id` INT UNSIGNED NOT NULL,
  `details` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mod_logs_mod` (`moderator_id`),
  CONSTRAINT `fk_mod_logs_moderator` FOREIGN KEY (`moderator_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `details` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_user` (`user_id`),
  KEY `idx_activity_created` (`created_at`),
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. ACADEMIC EVENTS & PLATFORM SETTINGS
-- ----------------------------------------------------------------------------
CREATE TABLE `academic_events` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `event_date` DATETIME NOT NULL,
  `location` VARCHAR(140) DEFAULT NULL,
  `faculty_id` INT UNSIGNED DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_date` (`event_date`),
  CONSTRAINT `fk_events_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_events_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `platform_settings` (
  `setting_key` VARCHAR(80) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- INITIAL SEED & DEMO DATA
-- All demo accounts share the password: Password123!
-- Bcrypt hash ($2y$10$): $2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO
-- ============================================================================

INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'Student', 'Standard university student account'),
(2, 'Moderator', 'Community and content moderator'),
(3, 'Administrator', 'Full platform administrator');

INSERT INTO `faculties` (`id`, `name`, `code`, `description`) VALUES
(1, 'Computer Science & IT', 'CSIT', 'Software Engineering, AI, Cybersecurity, and Data Science'),
(2, 'Engineering', 'ENG', 'Electrical, Mechanical, Civil, and Mechatronics Engineering'),
(3, 'Business Administration', 'BUS', 'Finance, Marketing, Management, and Economics'),
(4, 'Science & Mathematics', 'SCI', 'Applied Mathematics, Physics, Chemistry, and Biotechnology'),
(5, 'Arts & Humanities', 'ART', 'Design, Media, Languages, and Social Sciences');

INSERT INTO `departments` (`id`, `faculty_id`, `name`, `code`) VALUES
(1, 1, 'Computer Science', 'CS'),
(2, 1, 'Artificial Intelligence', 'AI'),
(3, 1, 'Software Engineering', 'SE'),
(4, 2, 'Electrical Engineering', 'EE'),
(5, 2, 'Mechanical Engineering', 'ME'),
(6, 3, 'Business Analytics', 'BA'),
(7, 3, 'Finance & FinTech', 'FIN'),
(8, 4, 'Applied Mathematics', 'MATH'),
(9, 4, 'Physics', 'PHY'),
(10, 5, 'Digital Media & Design', 'DMD');

INSERT INTO `academic_years` (`id`, `name`, `level_order`) VALUES
(1, '1st Year (Freshman)', 1),
(2, '2nd Year (Sophomore)', 2),
(3, '3rd Year (Junior)', 3),
(4, '4th Year (Senior)', 4),
(5, 'Graduate / Master''s', 5);

INSERT INTO `subjects` (`id`, `faculty_id`, `name`, `code`, `description`) VALUES
(1, 1, 'Data Structures & Algorithms', 'CS201', 'Trees, graphs, dynamic programming, and complexity'),
(2, 1, 'Database Management Systems', 'CS302', 'Relational modeling, SQL, indexing, and transactions'),
(3, 1, 'Machine Learning', 'AI305', 'Supervised, unsupervised learning, and neural networks'),
(4, 1, 'Web Application Development', 'SE210', 'Frontend, backend, security, and REST APIs'),
(5, 1, 'Operating Systems', 'CS304', 'Processes, threads, memory, and file systems'),
(6, 2, 'Embedded Systems', 'EE310', 'Microcontrollers, RTOS, and hardware interfacing'),
(7, 2, 'Thermodynamics', 'ME204', 'Energy transfer, entropy, and power cycles'),
(8, 3, 'Corporate Finance', 'FIN202', 'Valuation, capital budgeting, and risk'),
(9, 4, 'Linear Algebra', 'MATH102', 'Vector spaces, eigenvalues, and matrix decompositions'),
(10, 4, 'Probability & Statistics', 'MATH205', 'Distributions, hypothesis testing, and regression'),
(11, 5, 'UI/UX Design Principles', 'DMD201', 'Human-centered design, wireframing, and prototyping'),
(12, 1, 'Graduation Project Seminar', 'CS499', 'Capstone research, architecture, and thesis writing');

INSERT INTO `community_categories` (`id`, `name`, `slug`, `icon`, `description`) VALUES
(1, 'Academic & Courses', 'academic-courses', 'fa-graduation-cap', 'Course discussions, study groups, and exam prep'),
(2, 'Technology & Coding', 'technology-coding', 'fa-code', 'Programming, AI, hackathons, and software engineering'),
(3, 'Research & Projects', 'research-projects', 'fa-flask', 'Graduation projects, papers, and lab collaborations'),
(4, 'Clubs & Societies', 'clubs-societies', 'fa-users', 'Student clubs, competitions, and campus organizations'),
(5, 'Career & Internships', 'career-internships', 'fa-briefcase', 'CV reviews, internships, and technical interviews'),
(6, 'Campus Life', 'campus-life', 'fa-campus', 'Events, announcements, and student life');

-- 18 Demo Users (1 Admin, 2 Moderators, 15 Students)
INSERT INTO `users` (`id`, `role_id`, `full_name`, `email`, `student_id`, `password_hash`, `faculty_id`, `department_id`, `academic_year_id`, `status`, `last_login_at`) VALUES
(1, 3, 'Dr. Adam Vance', 'admin@uniconnect.edu', 'ADM-0001', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 1, 1, 5, 'active', NOW()),
(2, 2, 'Sara Al-Mansoor', 'mod.sara@uniconnect.edu', 'MOD-1001', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 1, 2, 4, 'active', NOW()),
(3, 2, 'Omar Hassan', 'mod.omar@uniconnect.edu', 'MOD-1002', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 2, 4, 4, 'active', NOW()),
(4, 1, 'Moustafa Maher', 'moustafa@uniconnect.edu', '2023001', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 1, 1, 4, 'active', NOW()),
(5, 1, 'Laila Nour', 'laila.nour@uniconnect.edu', '2023002', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 1, 2, 3, 'active', NOW()),
(6, 1, 'Youssef Adel', 'youssef.adel@uniconnect.edu', '2023003', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 1, 3, 4, 'active', NOW()),
(7, 1, 'Nadia Karim', 'nadia.karim@uniconnect.edu', '2023004', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 4, 8, 3, 'active', NOW()),
(8, 1, 'Ziad Tarek', 'ziad.tarek@uniconnect.edu', '2023005', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 2, 4, 2, 'active', NOW()),
(9, 1, 'Hana Mostafa', 'hana.mostafa@uniconnect.edu', '2023006', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 5, 10, 3, 'active', NOW()),
(10, 1, 'Karim Samir', 'karim.samir@uniconnect.edu', '2023007', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 3, 6, 4, 'active', NOW()),
(11, 1, 'Salma Ibrahim', 'salma.ibrahim@uniconnect.edu', '2023008', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 1, 2, 2, 'active', NOW()),
(12, 1, 'Tarek Nabil', 'tarek.nabil@uniconnect.edu', '2023009', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 2, 5, 3, 'active', NOW()),
(13, 1, 'Mariam Ashraf', 'mariam.ashraf@uniconnect.edu', '2023010', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 1, 1, 1, 'active', NOW()),
(14, 1, 'Ahmed Sherif', 'ahmed.sherif@uniconnect.edu', '2023011', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 4, 9, 2, 'active', NOW()),
(15, 1, 'Dina Walid', 'dina.walid@uniconnect.edu', '2023012', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 3, 7, 3, 'active', NOW()),
(16, 1, 'Rami Fathy', 'rami.fathy@uniconnect.edu', '2023013', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 1, 3, 4, 'active', NOW()),
(17, 1, 'Nourhan Ehab', 'nourhan.ehab@uniconnect.edu', '2023014', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 1, 1, 3, 'active', NOW()),
(18, 1, 'Bilal Gamal', 'bilal.gamal@uniconnect.edu', '2023015', '$2y$10$0UNGqSmXSQE1pgphid.vDeD8NRxD6.ev95LctXzmku74zA5LbDvxO', 2, 4, 1, 'active', NOW());

INSERT INTO `user_profiles` (`user_id`, `bio`, `interests`, `profile_visibility`, `show_email`, `show_student_id`) VALUES
(1, 'Platform Administrator & Academic Coordinator for UniConnect.', 'EdTech, Distributed Systems, Academic Governance', 'public', 1, 0),
(2, 'Senior AI student and community moderator. Happy to help with ML projects and study groups!', 'Machine Learning, NLP, Python, Research', 'public', 0, 0),
(3, 'Electrical Engineering senior & robotics lab lead. Moderating Engineering Communities.', 'Embedded Systems, Robotics, IoT, PCB Design', 'public', 0, 0),
(4, 'Senior Computer Science student building full-stack web apps and graduation projects.', 'Full-Stack Web, Databases, System Design, Security', 'public', 1, 1),
(5, 'AI & Data Science enthusiast. Exploring transformers and computer vision.', 'Deep Learning, PyTorch, Data Visualization', 'public', 0, 0),
(6, 'Software Engineering senior passionate about clean architecture and DevOps.', 'Backend Engineering, Cloud, Algorithms', 'public', 0, 0),
(7, 'Applied Mathematics junior. Love linear algebra, optimization, and LaTeX.', 'Linear Algebra, Stochastic Processes, Statistics', 'public', 0, 0),
(8, 'Sophomore in Electrical Engineering. Working on solar MPPT controllers.', 'Power Electronics, Arduino, Signal Processing', 'public', 0, 0),
(9, 'Digital Media & Design student crafting clean SaaS and mobile interfaces.', 'UI/UX, Typography, Design Systems, Accessibility', 'public', 0, 0),
(10, 'Business Analytics senior interested in FinTech and product strategy.', 'FinTech, SQL, Product Management, Analytics', 'friends', 0, 0),
(11, '2nd-year AI student looking for hackathon teammates.', 'Computer Vision, Hackathons, Competitive Programming', 'public', 0, 0),
(12, 'Mechanical Engineering junior focused on CAD and thermodynamics.', 'CAD, SolidWorks, Renewable Energy', 'public', 0, 0),
(13, 'Freshman CS student excited to learn C++, web dev, and meet peers!', 'C++, Web Development, Open Source', 'public', 0, 0),
(14, 'Physics sophomore fascinated by quantum computing and simulation.', 'Quantum Mechanics, Simulation, LaTeX', 'public', 0, 0),
(15, 'Finance & FinTech junior. Preparing for CFA Level 1.', 'Corporate Finance, Quantitative Modeling', 'public', 0, 0),
(16, 4, 'Software Engineering senior working on distributed caching.', 'public', 0, 0),
(17, 3, 'CS junior, member of the University Programming Club.', 'public', 0, 0),
(18, 1, 'Freshman Electrical Engineering student.', 'public', 0, 0);

-- Fix user_profiles rows 16-18 (clean bios)
UPDATE `user_profiles` SET `bio` = 'Software Engineering senior working on distributed systems and security.', `interests` = 'Distributed Systems, Security, PHP, MySQL' WHERE `user_id` = 16;
UPDATE `user_profiles` SET `bio` = 'CS junior and active member of the University Programming Club.', `interests` = 'Algorithms, C++, Graph Theory' WHERE `user_id` = 17;
UPDATE `user_profiles` SET `bio` = 'Freshman Electrical Engineering student eager to join robotics.', `interests` = 'Robotics, Circuits, C' WHERE `user_id` = 18;

-- 7 Communities
INSERT INTO `communities` (`id`, `name`, `slug`, `description`, `category_id`, `faculty_id`, `privacy_type`, `rules`, `created_by`, `status`, `members_count`) VALUES
(1, 'Computer Science Community', 'computer-science-community', 'The central hub for CS students to discuss algorithms, OS, databases, and course projects.', 1, 1, 'public', '1. Be respectful to peers.\n2. Tag posts with the right subject.\n3. No sharing of paid/pirated textbooks.', 4, 'active', 9),
(2, 'Artificial Intelligence Community', 'artificial-intelligence-community', 'Explore machine learning, deep learning, NLP, and AI research papers with fellow students.', 2, 1, 'public', '1. Cite papers when discussing benchmarks.\n2. Share reproducible code when asking for debugging help.', 2, 'active', 7),
(3, 'Data Science Community', 'data-science-community', 'Statistics, data visualization, SQL, and analytics discussions across CS and Business.', 2, 1, 'public', '1. Keep datasets anonymized.\n2. Help beginners with constructive feedback.', 5, 'active', 6),
(4, 'Engineering Students', 'engineering-students', 'Connecting Electrical, Mechanical, and Mechatronics students for lab help and CAD resources.', 1, 2, 'public', '1. Follow lab safety guidelines.\n2. Share schematics and notes clearly.', 3, 'active', 5),
(5, 'University Programming Club', 'university-programming-club', 'Weekly competitive programming contests, ICPC prep, and hackathon team matching.', 4, 1, 'public', '1. No spoilers during active contests.\n2. Collaborate and mentor juniors.', 6, 'active', 7),
(6, 'Mathematics Discussion', 'mathematics-discussion', 'Proofs, linear algebra, calculus, and probability help for all faculties.', 1, 4, 'public', '1. Show your attempt before asking for a full solution.\n2. Use clear mathematical notation.', 7, 'active', 5),
(7, 'Graduation Projects Community', 'graduation-projects-community', 'Private workspace for 4th-year seniors to coordinate capstone teams, advisors, and thesis reviews.', 3, 1, 'private', '1. Only 4th-year or graduate students.\n2. Keep team IP and drafts confidential.', 4, 'active', 5);

INSERT INTO `community_members` (`community_id`, `user_id`, `role`) VALUES
(1, 4, 'owner'), (1, 2, 'moderator'), (1, 5, 'member'), (1, 6, 'member'), (1, 11, 'member'), (1, 13, 'member'), (1, 16, 'member'), (1, 17, 'member'), (1, 1, 'moderator'),
(2, 2, 'owner'), (2, 4, 'member'), (2, 5, 'moderator'), (2, 7, 'member'), (2, 11, 'member'), (2, 14, 'member'), (2, 17, 'member'),
(3, 5, 'owner'), (3, 4, 'member'), (3, 7, 'member'), (3, 10, 'member'), (3, 15, 'member'), (3, 2, 'moderator'),
(4, 3, 'owner'), (4, 8, 'member'), (4, 12, 'member'), (4, 18, 'member'), (4, 14, 'member'),
(5, 6, 'owner'), (5, 4, 'moderator'), (5, 5, 'member'), (5, 11, 'member'), (5, 13, 'member'), (5, 16, 'member'), (5, 17, 'member'),
(6, 7, 'owner'), (6, 4, 'member'), (6, 14, 'member'), (6, 13, 'member'), (6, 15, 'member'),
(7, 4, 'owner'), (7, 6, 'moderator'), (7, 10, 'member'), (7, 16, 'member'), (7, 2, 'moderator');

INSERT INTO `community_join_requests` (`community_id`, `user_id`, `message`, `status`) VALUES
(7, 5, 'Working on my AI capstone proposal early, would love to join!', 'pending'),
(7, 17, 'Preparing my graduation project team for next semester.', 'pending');

-- 22 Realistic Posts
INSERT INTO `posts` (`id`, `user_id`, `title`, `content`, `post_type`, `visibility`, `likes_count`, `comments_count`, `shares_count`, `is_pinned`, `created_at`) VALUES
(1, 4, 'Welcome to UniConnect – Fall/Spring Academic Hub!', 'Hey everyone! We just launched UniConnect to bring together our CS, Engineering, Business, Science, and Arts communities in one place. Join your faculty communities, upload lecture notes, and connect with study partners!', 'announcement', 'public', 14, 3, 2, 1, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(2, 2, 'CS302 Database Indexing Cheat Sheet & B-Tree Notes', 'I summarized the B+Tree vs Hash Indexing lecture from yesterday with concrete SQL EXPLAIN examples. Check out the Databases section in Academic Resources or ask any questions below!', 'resource', 'public', 11, 2, 1, 0, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3, 5, 'Best approach for fine-tuning small Vision Transformers on limited GPU?', 'For our AI305 term project we only have a single 8GB VRAM GPU. Should we freeze the backbone and train a linear head, or use LoRA / gradient accumulation? Looking for practical tips.', 'question', 'community', 8, 2, 0, 0, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4, 6, 'University Programming Club: Weekly Contest #4 This Friday!', 'Contest #4 kicks off Friday at 6:00 PM in Lab 3B and online. Topics: Graph Traversal, Dijkstra, and Greedy Algorithms. Open to all years!', 'announcement', 'community', 12, 2, 3, 0, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(5, 7, 'Intuition behind Singular Value Decomposition (SVD) in Linear Algebra', 'If anyone is struggling with MATH102 SVD proofs, think of it as rotating the input space, scaling along orthogonal axes, and rotating again. Happy to host a 30-min study session tomorrow!', 'text', 'community', 9, 1, 1, 0, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(6, 3, 'Embedded Systems Lab: STM32 Timer Interrupts Guide', 'Notice for Engineering students: when configuring PWM on Timer 2, make sure the APB1 prescaler clock is doubled before calculating your ARR register. Saved me 2 hours of debugging with the oscilloscope.', 'text', 'community', 7, 1, 0, 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(7, 9, 'UI/UX Critique Session for Graduation Projects', 'Hey seniors! If your graduation project needs a design review (color contrast, mobile responsiveness, or user flows), drop your screenshots in the comments and I will give structured feedback.', 'text', 'public', 10, 2, 1, 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(8, 13, 'First-year CS student: C++ pointers vs references?', 'I keep mixing up when to pass by reference (&) vs pointer (*) in CS101 assignments. Could someone explain the rule of thumb?', 'question', 'community', 6, 2, 0, 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(9, 10, 'SQL Window Functions for Business Analytics', 'RANK(), DENSE_RANK(), and LAG() completely changed how I write cohort retention queries. Sharing a quick pattern for anyone taking BA301.', 'text', 'community', 5, 0, 0, 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(10, 11, 'Looking for 2 teammates for the Campus AI Hackathon!', 'We already have an ML engineer and a backend developer. Looking for a frontend/UI designer and a presenter/pitch lead. Theme is Sustainable Smart Campuses!', 'text', 'public', 9, 1, 2, 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(11, 4, 'How to secure PHP PDO & prevent CSRF in Web Projects', 'Quick reminder for SE210 students: always use prepared statements with bindValue/execute, regenerate session IDs on login, and validate CSRF tokens on every state-changing POST request.', 'text', 'community', 13, 1, 2, 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(12, 8, 'Solar MPPT Buck Converter Simulation Results', 'Tested our Perturb & Observe algorithm in Simulink—tracking efficiency reached 97.4% under partial shading. Next step is soldering the PCB.', 'text', 'community', 6, 0, 0, 0, DATE_SUB(NOW(), INTERVAL 36 HOUR)),
(13, 14, 'Physics Study Group for Classical Mechanics Midterm', 'Meeting in Library Room 204 this Wednesday at 2 PM. Focusing on Lagrangian mechanics and central force problems.', 'announcement', 'public', 4, 0, 0, 0, DATE_SUB(NOW(), INTERVAL 30 HOUR)),
(14, 15, 'Corporate Finance: WACC & DCF Valuation Template', 'Uploaded a clean breakdown of Free Cash Flow to Firm (FCFF) and terminal value sensitivity analysis for FIN202.', 'resource', 'public', 7, 0, 1, 0, DATE_SUB(NOW(), INTERVAL 26 HOUR)),
(15, 16, 'Redis vs Memcached vs MySQL Query Caching for Student Projects', 'Before adding a caching layer, profile your slow queries with EXPLAIN and add composite indexes first. Most bottlenecks are missing indexes!', 'text', 'community', 8, 1, 0, 0, DATE_SUB(NOW(), INTERVAL 22 HOUR)),
(16, 17, 'Dynamic Programming: Memoization vs Tabulation', 'Which do you prefer during timed contests? I find top-down memoization faster to code, but bottom-up saves stack frames.', 'question', 'community', 5, 1, 0, 0, DATE_SUB(NOW(), INTERVAL 18 HOUR)),
(17, 12, 'Thermodynamics Cycle Comparison Notes', 'Comparing Otto, Diesel, and Brayton cycles with T-s and P-v diagrams for ME204.', 'text', 'community', 4, 0, 0, 0, DATE_SUB(NOW(), INTERVAL 15 HOUR)),
(18, 4, 'Graduation Project Proposal Deadlines Reminder', 'Seniors in the Graduation Projects Community: please submit your advisor-signed abstract by next Thursday at 5 PM.', 'announcement', 'community', 11, 0, 1, 0, DATE_SUB(NOW(), INTERVAL 12 HOUR)),
(19, 1, 'Platform Update: Dark Mode & Resource Filtering Live', 'You can now toggle Light/Dark mode from the top navigation bar, and filter Academic Resources by faculty, subject, and academic year.', 'announcement', 'public', 15, 0, 0, 0, DATE_SUB(NOW(), INTERVAL 9 HOUR)),
(20, 5, 'PyTorch DataLoader num_workers tip on macOS vs Linux', 'If your training loop hangs on macOS, wrap your entry script in if __name__ == "__main__": or set num_workers=0 during local debugging.', 'text', 'community', 6, 0, 0, 0, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(21, 7, 'Probability & Statistics: Bayes Theorem Real-World Pitfall', 'Always watch out for the base-rate fallacy when interpreting medical or spam-filter accuracy metrics!', 'text', 'community', 5, 0, 0, 0, DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(22, 6, 'Clean Code Tip: Early Returns Reduce Nesting', 'Instead of 4 nested if-else blocks, validate preconditions at the top of your function and return early. Your code reviewers will thank you.', 'text', 'public', 9, 0, 1, 0, DATE_SUB(NOW(), INTERVAL 2 HOUR));

INSERT INTO `community_posts` (`community_id`, `post_id`, `is_announcement`) VALUES
(1, 1, 1), (1, 2, 0), (2, 3, 0), (5, 4, 1), (6, 5, 0), (4, 6, 0), (1, 8, 0), (3, 9, 0),
(1, 11, 0), (4, 12, 0), (1, 15, 0), (5, 16, 0), (4, 17, 0), (7, 18, 1), (2, 20, 0), (6, 21, 0);

INSERT INTO `post_subjects` (`post_id`, `subject_id`) VALUES
(2, 2), (3, 3), (4, 1), (5, 9), (6, 6), (7, 11), (8, 1), (9, 2), (11, 4), (14, 8), (15, 2), (16, 1), (17, 7), (18, 12), (20, 3), (21, 10);

INSERT INTO `post_likes` (`post_id`, `user_id`) VALUES
(1, 2), (1, 3), (1, 5), (1, 6), (1, 7), (1, 9), (1, 11), (1, 13),
(2, 4), (2, 5), (2, 6), (2, 13), (2, 16),
(3, 2), (3, 4), (3, 11),
(4, 4), (4, 5), (4, 11), (4, 13), (4, 17),
(7, 4), (7, 6), (7, 10),
(11, 2), (11, 6), (11, 13), (11, 16),
(19, 4), (19, 5), (19, 6), (19, 7), (19, 9);

INSERT INTO `saved_posts` (`user_id`, `post_id`) VALUES
(4, 2), (4, 5), (4, 7), (5, 11), (13, 2), (13, 11);

-- 18 Comments (including nested replies)
INSERT INTO `comments` (`id`, `post_id`, `user_id`, `parent_id`, `content`, `likes_count`, `created_at`) VALUES
(1, 1, 2, NULL, 'Excited to moderate the AI & CS communities here! Welcome everyone.', 4, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 1, 5, NULL, 'The UI looks super clean! Already joined Data Science and AI.', 3, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3, 1, 4, 2, 'Thanks Laila! Let us know if you need any new subjects added.', 2, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4, 2, 4, NULL, 'This B+Tree diagram made clustered vs non-clustered indexes finally click.', 3, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(5, 2, 13, NULL, 'Thank you Sara! Downloading this before our quiz next week.', 2, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(6, 3, 2, NULL, 'Use gradient accumulation (e.g. batch_size=8, accum_steps=4) plus mixed precision (AMP). Works great on 8GB!', 5, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(7, 3, 5, 6, 'Tried AMP + accum_steps=4 and VRAM dropped from 9.2GB to 5.4GB. Lifesaver!', 2, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(8, 4, 4, NULL, 'Count me in! Will there be a beginner division for 1st-year students?', 2, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(9, 4, 6, 8, 'Yes! Problems A and B are tailored for 1st-year students.', 3, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(10, 5, 4, NULL, 'Would love to attend the SVD session tomorrow!', 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(11, 6, 8, NULL, 'Thanks Omar! That APB1 x2 timer rule got me last week too.', 2, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(12, 7, 4, NULL, 'Awesome initiative Hana! I will share our UniConnect dashboard screenshots.', 2, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(13, 7, 9, 12, 'Looking forward to reviewing them!', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(14, 8, 6, NULL, 'Use references (&) by default when the object must exist; use pointers (*) only when nullability or reassignment is needed.', 4, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(15, 8, 13, 14, 'That rule of thumb is crystal clear, thanks Youssef!', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(16, 10, 9, NULL, 'I can help with UI/UX design and the pitch deck! Sending you a message.', 3, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(17, 11, 16, NULL, 'Also remember SameSite=Lax/Strict and HttpOnly on session cookies.', 2, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(18, 15, 4, NULL, '100% agree—EXPLAIN ANALYZE first, cache second.', 2, DATE_SUB(NOW(), INTERVAL 20 HOUR));

INSERT INTO `comment_likes` (`comment_id`, `user_id`) VALUES
(1, 4), (6, 4), (6, 5), (14, 4), (14, 13);

-- Educational Resources (seeded with metadata; sample files will be created in uploads/resources/)
INSERT INTO `resources` (`id`, `user_id`, `community_id`, `title`, `description`, `subject_id`, `academic_year_id`, `faculty_id`, `file_path`, `original_name`, `file_ext`, `mime_type`, `file_size`, `download_count`) VALUES
(1, 2, 1, 'CS302 Database Normalization & Indexing Guide', 'Complete summary of 1NF to BCNF, B+Tree indexes, and SQL query optimization.', 2, 3, 1, 'uploads/resources/demo_db_indexing_guide.txt', 'CS302_Database_Indexing_Guide.txt', 'txt', 'text/plain', 1420, 28),
(2, 5, 2, 'AI305 Neural Networks & Backpropagation Notes', 'Step-by-step derivations of gradient descent, Adam optimizer, and regularization.', 3, 3, 1, 'uploads/resources/demo_ai_backprop_notes.txt', 'AI305_Backprop_Notes.txt', 'txt', 'text/plain', 1180, 19),
(3, 7, 6, 'MATH102 Linear Algebra Cheat Sheet', 'Eigenvalues, eigenvectors, orthogonality, and SVD quick reference.', 9, 1, 4, 'uploads/resources/demo_linear_algebra_sheet.txt', 'MATH102_Linear_Algebra_CheatSheet.txt', 'txt', 'text/plain', 980, 34),
(4, 4, 1, 'SE210 PHP & MySQL Security Checklist', 'OWASP Top 10 mitigations for native PHP 8 + PDO web applications.', 4, 4, 1, 'uploads/resources/demo_php_security_checklist.txt', 'SE210_PHP_Security_Checklist.txt', 'txt', 'text/plain', 1650, 41),
(5, 3, 4, 'EE310 STM32 Embedded C Starter Reference', 'GPIO, Timer PWM, UART, and I2C register configuration reference.', 6, 3, 2, 'uploads/resources/demo_stm32_reference.txt', 'EE310_STM32_Reference.txt', 'txt', 'text/plain', 1290, 15);

-- Friendships & Follows
INSERT INTO `friendships` (`requester_id`, `addressee_id`, `status`) VALUES
(4, 2, 'accepted'),
(4, 5, 'accepted'),
(4, 6, 'accepted'),
(4, 7, 'accepted'),
(4, 9, 'pending'),
(13, 4, 'pending'),
(5, 6, 'accepted'),
(5, 7, 'accepted'),
(6, 16, 'accepted'),
(3, 8, 'accepted');

INSERT INTO `follows` (`follower_id`, `following_id`) VALUES
(4, 2), (4, 5), (4, 6), (4, 7), (4, 9),
(5, 4), (6, 4), (13, 4), (13, 2), (11, 5);

-- Conversations & Messages
INSERT INTO `conversations` (`id`, `type`, `updated_at`) VALUES
(1, 'direct', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(2, 'direct', DATE_SUB(NOW(), INTERVAL 3 HOUR));

INSERT INTO `conversation_members` (`conversation_id`, `user_id`, `last_read_at`) VALUES
(1, 4, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(1, 5, NOW()),
(2, 4, NOW()),
(2, 6, DATE_SUB(NOW(), INTERVAL 4 HOUR));

INSERT INTO `messages` (`conversation_id`, `sender_id`, `content`, `created_at`) VALUES
(1, 4, 'Hey Laila! Saw your question about Vision Transformers on limited VRAM.', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(1, 5, 'Hey Moustafa! Yes, Sara''s AMP + gradient accumulation tip worked really well.', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(1, 5, 'Are you joining the Programming Club contest this Friday?', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(2, 6, 'Hey! Can you review our graduation project database schema when you have 10 mins?', DATE_SUB(NOW(), INTERVAL 3 HOUR));

-- Notifications
INSERT INTO `notifications` (`user_id`, `actor_id`, `type`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(4, 2, 'post_like', 'New Like on Your Post', 'Sara Al-Mansoor liked your post "Welcome to UniConnect – Fall/Spring Academic Hub!"', 'dashboard.php?post=1', 0, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(4, 13, 'friend_request', 'New Friend Request', 'Mariam Ashraf sent you a friend request.', 'pages/friends.php', 0, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(4, 5, 'message', 'New Private Message', 'Laila Nour sent you a message.', 'pages/messages.php?conv=1', 0, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(4, 16, 'comment', 'New Comment', 'Rami Fathy commented on your post about PHP PDO security.', 'dashboard.php?post=11', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 5, 'comment', 'New Reply', 'Laila Nour replied to your comment on AI305.', 'dashboard.php?post=3', 0, DATE_SUB(NOW(), INTERVAL 4 DAY));

-- Sample Reports & Logs
INSERT INTO `reports` (`reporter_id`, `target_type`, `target_id`, `reason`, `details`, `status`, `created_at`) VALUES
(6, 'post', 22, 'Off-topic', 'Demo report for testing the moderation queue.', 'pending', DATE_SUB(NOW(), INTERVAL 1 HOUR));

INSERT INTO `moderation_logs` (`moderator_id`, `action`, `target_type`, `target_id`, `details`) VALUES
(2, 'pin_post', 'post', 1, 'Pinned welcome announcement to main feed');

INSERT INTO `activity_logs` (`user_id`, `action`, `ip_address`, `details`) VALUES
(1, 'admin_login', '127.0.0.1', 'Administrator signed in'),
(4, 'create_post', '127.0.0.1', 'Published post #1');

-- Upcoming Academic Events
INSERT INTO `academic_events` (`title`, `description`, `event_date`, `location`, `faculty_id`, `created_by`) VALUES
('University Programming Contest #4', 'Competitive programming round hosted by UPC.', DATE_ADD(NOW(), INTERVAL 3 DAY), 'CS Building - Lab 3B', 1, 6),
('AI & Robotics Research Symposium', 'Student poster presentations and guest keynote.', DATE_ADD(NOW(), INTERVAL 7 DAY), 'Main Auditorium', 1, 2),
('Graduation Project Proposal Fair', 'Team matching and advisor speed-networking.', DATE_ADD(NOW(), INTERVAL 12 DAY), 'Innovation Hub', 2, 3),
('FinTech & Business Analytics Case Day', 'Live SQL and financial modeling challenge.', DATE_ADD(NOW(), INTERVAL 18 DAY), 'Business Hall 101', 3, 10);

-- Platform Settings
INSERT INTO `platform_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'X Students'),
('site_tagline', 'University Student Community Platform'),
('allow_registration', '1'),
('max_upload_mb', '10'),
('maintenance_mode', '0');
