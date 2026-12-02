-- ============================================================================
-- UK Accounting Practice Management System - Full MySQL Schema (22 Modules)
-- Compatible with Laravel 10 (InnoDB, utf8mb4_unicode_ci)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `management_web`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `management_web`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================================
-- MODULE 1: USER MANAGEMENT, ROLES, PERMISSIONS & MULTI-LEVEL APPROVALS
-- ============================================================================

CREATE TABLE IF NOT EXISTS `roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `hierarchy_level` TINYINT UNSIGNED NOT NULL DEFAULT 10 COMMENT '1=Partner/Owner, 2=Manager, 3=Accountant, 4=Jr Accountant, 5=Bookkeeper, 9=Client',
  `description` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `module` VARCHAR(80) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` BIGINT UNSIGNED NOT NULL,
  `permission_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(40) NULL,
  `job_title` VARCHAR(100) NULL,
  `hourly_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Default TnM billing rate',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `remember_token` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` VARCHAR(191) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` VARCHAR(191) NOT NULL,
  `connection` TEXT NOT NULL,
  `queue` TEXT NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `exception` LONGTEXT NOT NULL,
  `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tokenable_type` VARCHAR(191) NOT NULL,
  `tokenable_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `token` VARCHAR(64) NOT NULL,
  `abilities` TEXT NULL,
  `last_used_at` TIMESTAMP NULL DEFAULT NULL,
  `expires_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_index` (`tokenable_type`, `tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` VARCHAR(191) NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL,
  `reserved_at` INT UNSIGNED NULL,
  `available_at` INT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `approval_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `action_type` VARCHAR(80) NOT NULL COMMENT 'e.g. cancel_invoice, delete_client, write_off_time',
  `approvable_type` VARCHAR(191) NOT NULL,
  `approvable_id` BIGINT UNSIGNED NOT NULL,
  `requested_by` BIGINT UNSIGNED NOT NULL,
  `required_role_level` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '1=Partner approval required',
  `reviewed_by` BIGINT UNSIGNED NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `request_notes` TEXT NULL,
  `review_notes` TEXT NULL,
  `payload` JSON NULL,
  `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_approval_target` (`approvable_type`, `approvable_id`),
  KEY `idx_approval_status` (`status`),
  CONSTRAINT `fk_approval_req_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_approval_rev_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 2, 4, 5, 6: CLIENT TYPES, CLIENT MANAGEMENT, ONBOARDING & BULK IMPORT
-- ============================================================================

CREATE TABLE IF NOT EXISTS `client_types` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT 'Solo Practice, Limited Company, Partnership',
  `slug` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NULL,
  `required_fields_schema` JSON NULL COMMENT 'Dynamic form fields per client type',
  `default_deadlines` JSON NULL COMMENT 'e.g. ["self_assessment"] vs ["corp_tax","confirmation_statement"]',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `client_types_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clients` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_type_id` BIGINT UNSIGNED NOT NULL,
  `account_manager_id` BIGINT UNSIGNED NULL,
  `company_name` VARCHAR(191) NOT NULL,
  `trading_name` VARCHAR(191) NULL,
  `company_number` VARCHAR(32) NULL COMMENT 'UK Companies House number',
  `company_status` VARCHAR(60) NULL COMMENT 'Active, Dissolved, etc.',
  `incorporation_date` DATE NULL,
  `accounting_ref_date` VARCHAR(10) NULL COMMENT 'MM-DD year-end reference',
  `utr_number` VARCHAR(30) NULL COMMENT 'HMRC Unique Taxpayer Reference',
  `vat_number` VARCHAR(30) NULL,
  `vat_scheme` ENUM('none', 'standard', 'flat_rate', 'cash_accounting') NOT NULL DEFAULT 'none',
  `paye_reference` VARCHAR(40) NULL,
  `address_line_1` VARCHAR(191) NULL,
  `address_line_2` VARCHAR(191) NULL,
  `city` VARCHAR(100) NULL,
  `postcode` VARCHAR(20) NULL,
  `country` VARCHAR(80) NOT NULL DEFAULT 'United Kingdom',
  `email` VARCHAR(191) NULL,
  `phone` VARCHAR(40) NULL,
  `onboarding_status` ENUM('lead', 'proposal_sent', 'onboarding', 'active', 'inactive') NOT NULL DEFAULT 'lead',
  `companies_house_payload` JSON NULL,
  `companies_house_synced_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_clients_company_number` (`company_number`),
  KEY `idx_clients_status` (`onboarding_status`),
  CONSTRAINT `fk_clients_type` FOREIGN KEY (`client_type_id`) REFERENCES `client_types` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_clients_manager` FOREIGN KEY (`account_manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `client_contacts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `portal_user_id` BIGINT UNSIGNED NULL COMMENT 'Linked client login user if enabled',
  `name` VARCHAR(191) NOT NULL,
  `role_title` VARCHAR(100) NULL COMMENT 'Director, Partner, Owner',
  `email` VARCHAR(191) NULL,
  `phone` VARCHAR(40) NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_contacts_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_contacts_user` FOREIGN KEY (`portal_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `client_notes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `note` TEXT NOT NULL,
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_notes_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `companies_house_alerts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `change_type` VARCHAR(80) NOT NULL COMMENT 'address_changed, director_appointed, confirmation_due',
  `old_value` TEXT NULL,
  `new_value` TEXT NULL,
  `is_acknowledged` TINYINT(1) NOT NULL DEFAULT 0,
  `acknowledged_by` BIGINT UNSIGNED NULL,
  `acknowledged_at` TIMESTAMP NULL DEFAULT NULL,
  `detected_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_ch_alert_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ch_alert_user` FOREIGN KEY (`acknowledged_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bulk_import_batches` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uploaded_by` BIGINT UNSIGNED NOT NULL,
  `filename` VARCHAR(255) NOT NULL,
  `total_rows` INT UNSIGNED NOT NULL DEFAULT 0,
  `valid_rows` INT UNSIGNED NOT NULL DEFAULT 0,
  `error_rows` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('uploaded', 'validated', 'importing', 'completed', 'failed') NOT NULL DEFAULT 'uploaded',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_bulk_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bulk_import_rows` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `batch_id` BIGINT UNSIGNED NOT NULL,
  `row_number` INT UNSIGNED NOT NULL,
  `raw_data` JSON NOT NULL,
  `validation_errors` JSON NULL,
  `status` ENUM('valid', 'error', 'imported', 'skipped') NOT NULL DEFAULT 'valid',
  `created_client_id` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_bulk_row_batch` FOREIGN KEY (`batch_id`) REFERENCES `bulk_import_batches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bulk_row_client` FOREIGN KEY (`created_client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 13 & 7: DOCUMENT MANAGEMENT (VAULT/VERSIONING) & AML/KYC COMPLIANCE
-- ============================================================================

CREATE TABLE IF NOT EXISTS `document_folders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `parent_id` BIGINT UNSIGNED NULL,
  `name` VARCHAR(120) NOT NULL COMMENT 'e.g. Accounts, Tax Returns, AML & ID, Engagement Letters',
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_folder_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_folder_parent` FOREIGN KEY (`parent_id`) REFERENCES `document_folders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `folder_id` BIGINT UNSIGNED NULL,
  `uploaded_by` BIGINT UNSIGNED NULL,
  `title` VARCHAR(191) NOT NULL,
  `category` ENUM('general', 'receipt', 'bank_statement', 'accounts', 'tax', 'kyc_id', 'kyc_address', 'proposal', 'signed_agreement') NOT NULL DEFAULT 'general',
  `current_version` INT UNSIGNED NOT NULL DEFAULT 1,
  `is_client_visible` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_docs_client_cat` (`client_id`, `category`),
  CONSTRAINT `fk_docs_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_docs_folder` FOREIGN KEY (`folder_id`) REFERENCES `document_folders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_docs_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `document_versions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `document_id` BIGINT UNSIGNED NOT NULL,
  `version_number` INT UNSIGNED NOT NULL,
  `storage_disk` VARCHAR(40) NOT NULL DEFAULT 'private',
  `file_path` VARCHAR(500) NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(120) NULL,
  `file_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `checksum_sha256` VARCHAR(64) NULL,
  `uploaded_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `doc_version_unique` (`document_id`, `version_number`),
  CONSTRAINT `fk_docver_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_docver_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `document_access_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `document_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `action` ENUM('viewed', 'downloaded', 'uploaded', 'deleted') NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `accessed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_doc_access` (`document_id`, `accessed_at`),
  CONSTRAINT `fk_docacc_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_docacc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `aml_checks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `subject_name` VARCHAR(191) NOT NULL COMMENT 'Director / Sole Trader / Beneficial Owner name',
  `id_document_id` BIGINT UNSIGNED NULL COMMENT 'Passport or Driving Licence',
  `poa_document_id` BIGINT UNSIGNED NULL COMMENT 'Proof of Address',
  `verification_status` ENUM('pending_docs', 'in_review', 'verified', 'failed', 'expired') NOT NULL DEFAULT 'pending_docs',
  `risk_level` ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'low',
  `questionnaire_answers` JSON NULL,
  `verification_provider` VARCHAR(80) NOT NULL DEFAULT 'manual',
  `external_reference` VARCHAR(120) NULL,
  `verified_by` BIGINT UNSIGNED NULL,
  `verified_at` TIMESTAMP NULL DEFAULT NULL,
  `next_review_at` DATE NULL COMMENT 'More frequent for High risk clients',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_aml_next_review` (`next_review_at`),
  CONSTRAINT `fk_aml_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aml_id_doc` FOREIGN KEY (`id_document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_aml_poa_doc` FOREIGN KEY (`poa_document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_aml_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `aml_audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `aml_check_id` BIGINT UNSIGNED NOT NULL,
  `actor_id` BIGINT UNSIGNED NULL,
  `event` VARCHAR(100) NOT NULL COMMENT 'Immutable event: id_uploaded, risk_scored, verified, recheck_triggered',
  `notes` TEXT NULL,
  `snapshot` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_aml_audit_check` FOREIGN KEY (`aml_check_id`) REFERENCES `aml_checks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aml_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 8, 9, 10, 11, 19: WORKFLOWS, JOBS, TASKS, DEADLINES & REMINDERS
-- ============================================================================

CREATE TABLE IF NOT EXISTS `workflow_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL COMMENT 'e.g. Yearly Accounts, Quarterly VAT, Self Assessment',
  `client_type_id` BIGINT UNSIGNED NULL,
  `recurrence` ENUM('one_off', 'monthly', 'quarterly', 'yearly') NOT NULL DEFAULT 'yearly',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_wf_client_type` FOREIGN KEY (`client_type_id`) REFERENCES `client_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_wf_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `workflow_template_steps` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `workflow_template_id` BIGINT UNSIGNED NOT NULL,
  `step_order` SMALLINT UNSIGNED NOT NULL,
  `title` VARCHAR(191) NOT NULL COMMENT 'e.g. Collect records, Prepare, Review, Send to client, File',
  `description` TEXT NULL,
  `default_role_id` BIGINT UNSIGNED NULL,
  `duration_days` SMALLINT UNSIGNED NOT NULL DEFAULT 3,
  `requires_client_upload` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_wfs_template` FOREIGN KEY (`workflow_template_id`) REFERENCES `workflow_templates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wfs_role` FOREIGN KEY (`default_role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `practice_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `workflow_template_id` BIGINT UNSIGNED NULL,
  `owner_id` BIGINT UNSIGNED NULL COMMENT 'NULL = unassigned job shown on dashboard',
  `title` VARCHAR(191) NOT NULL COMMENT 'e.g. VAT Return Q1 2026',
  `period_label` VARCHAR(60) NULL,
  `scheduled_start_date` DATE NULL,
  `due_date` DATE NULL,
  `recurrence` ENUM('one_off', 'monthly', 'quarterly', 'yearly') NOT NULL DEFAULT 'one_off',
  `next_recurrence_date` DATE NULL,
  `status` ENUM('planned', 'in_progress', 'waiting_client', 'in_review', 'completed', 'cancelled') NOT NULL DEFAULT 'planned',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pjobs_schedule` (`scheduled_start_date`, `due_date`, `owner_id`),
  CONSTRAINT `fk_pjobs_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pjobs_wf` FOREIGN KEY (`workflow_template_id`) REFERENCES `workflow_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pjobs_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tasks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `practice_job_id` BIGINT UNSIGNED NULL,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `assignee_id` BIGINT UNSIGNED NULL COMMENT 'NULL = unassigned task',
  `created_by` BIGINT UNSIGNED NULL,
  `title` VARCHAR(191) NOT NULL,
  `description` TEXT NULL,
  `status` ENUM('to_do', 'working', 'waiting_for_client', 'done') NOT NULL DEFAULT 'to_do',
  `priority` ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
  `due_date` DATE NULL,
  `started_at` TIMESTAMP NULL DEFAULT NULL,
  `completed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tasks_status_due` (`status`, `due_date`),
  KEY `idx_tasks_assignee` (`assignee_id`),
  CONSTRAINT `fk_tasks_job` FOREIGN KEY (`practice_job_id`) REFERENCES `practice_jobs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tasks_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasks_assignee` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tasks_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `deadlines` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `practice_job_id` BIGINT UNSIGNED NULL,
  `deadline_type` ENUM('vat', 'payroll', 'tax_return', 'self_assessment', 'corporation_tax', 'confirmation_statement', 'annual_accounts') NOT NULL,
  `period_end_date` DATE NULL,
  `due_date` DATE NOT NULL,
  `status` ENUM('upcoming', 'due_soon', 'overdue', 'filed') NOT NULL DEFAULT 'upcoming',
  `filing_reference` VARCHAR(120) NULL,
  `filed_by` BIGINT UNSIGNED NULL,
  `filed_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_deadlines_due` (`due_date`, `status`),
  CONSTRAINT `fk_deadlines_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_deadlines_job` FOREIGN KEY (`practice_job_id`) REFERENCES `practice_jobs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_deadlines_filed_by` FOREIGN KEY (`filed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reminder_rules` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `trigger_type` ENUM('deadline', 'missing_document', 'signature_pending', 'tax_payment', 'overdue_invoice') NOT NULL,
  `recipient_type` ENUM('client', 'staff', 'both') NOT NULL DEFAULT 'client',
  `days_before_json` JSON NOT NULL COMMENT 'e.g. [14, 7, 3]',
  `escalate_to_manager_after_days` SMALLINT UNSIGNED NULL DEFAULT 14,
  `channel` ENUM('email', 'portal', 'both') NOT NULL DEFAULT 'both',
  `message_template` TEXT NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reminder_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reminder_rule_id` BIGINT UNSIGNED NULL,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `deadline_id` BIGINT UNSIGNED NULL,
  `recipient_user_id` BIGINT UNSIGNED NULL,
  `recipient_email` VARCHAR(191) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `status` ENUM('scheduled', 'sent', 'stopped_resolved', 'escalated', 'failed') NOT NULL DEFAULT 'scheduled',
  `sent_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_remlog_rule` FOREIGN KEY (`reminder_rule_id`) REFERENCES `reminder_rules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_remlog_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_remlog_deadline` FOREIGN KEY (`deadline_id`) REFERENCES `deadlines` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_remlog_user` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 12, 14, 15: CLIENT PORTAL, PROPOSALS, ENGAGEMENT LETTERS & E-SIGNATURES
-- ============================================================================

CREATE TABLE IF NOT EXISTS `portal_magic_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `token` VARCHAR(128) NOT NULL,
  `expires_at` TIMESTAMP NOT NULL,
  `used_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `portal_magic_token_unique` (`token`),
  CONSTRAINT `fk_magic_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_magic_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `portal_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `sender_id` BIGINT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `attachment_document_id` BIGINT UNSIGNED NULL,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_pmsg_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pmsg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pmsg_doc` FOREIGN KEY (`attachment_document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `proposal_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `type` ENUM('proposal', 'engagement_letter', 'client_letter') NOT NULL DEFAULT 'engagement_letter',
  `client_type_id` BIGINT UNSIGNED NULL,
  `body_html` LONGTEXT NOT NULL COMMENT 'Supports merge tags like {{company_name}}, {{total_fee}}',
  `default_services_json` JSON NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_ptpl_ctype` FOREIGN KEY (`client_type_id`) REFERENCES `client_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ptpl_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `proposals` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `template_id` BIGINT UNSIGNED NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `reference_no` VARCHAR(50) NOT NULL,
  `title` VARCHAR(191) NOT NULL,
  `services_json` JSON NULL,
  `billing_frequency` ENUM('one_off', 'monthly', 'quarterly', 'annual') NOT NULL DEFAULT 'monthly',
  `total_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `rendered_html` LONGTEXT NOT NULL,
  `status` ENUM('draft', 'sent', 'viewed', 'signed', 'declined', 'expired') NOT NULL DEFAULT 'draft',
  `sent_at` TIMESTAMP NULL DEFAULT NULL,
  `accepted_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `proposals_ref_unique` (`reference_no`),
  CONSTRAINT `fk_prop_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prop_tpl` FOREIGN KEY (`template_id`) REFERENCES `proposal_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_prop_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `signature_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `document_id` BIGINT UNSIGNED NULL,
  `proposal_id` BIGINT UNSIGNED NULL,
  `signed_document_id` BIGINT UNSIGNED NULL COMMENT 'Final signed PDF saved in Documents vault',
  `sent_by` BIGINT UNSIGNED NULL,
  `signer_name` VARCHAR(191) NOT NULL,
  `signer_email` VARCHAR(191) NOT NULL,
  `token` VARCHAR(128) NOT NULL,
  `status` ENUM('pending', 'opened', 'signed', 'declined', 'expired') NOT NULL DEFAULT 'pending',
  `sent_at` TIMESTAMP NULL DEFAULT NULL,
  `opened_at` TIMESTAMP NULL DEFAULT NULL,
  `signed_at` TIMESTAMP NULL DEFAULT NULL,
  `signer_ip` VARCHAR(45) NULL,
  `signer_user_agent` VARCHAR(255) NULL,
  `signature_image_path` VARCHAR(500) NULL,
  `audit_certificate_path` VARCHAR(500) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sig_token_unique` (`token`),
  CONSTRAINT `fk_sig_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sig_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sig_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposals` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sig_signed_doc` FOREIGN KEY (`signed_document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sig_sent_by` FOREIGN KEY (`sent_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 16, 17, 20: TIME & BILLING, INVOICES, ACCOUNTING INTEGRATIONS & COMMERCIAL
-- ============================================================================

CREATE TABLE IF NOT EXISTS `client_rate_overrides` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL COMMENT 'NULL = flat override for all staff on this client',
  `hourly_rate` DECIMAL(10,2) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_cro_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cro_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `invoice_number` VARCHAR(60) NOT NULL,
  `issue_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `vat_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `amount_paid` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('draft', 'pending_cancel_approval', 'sent', 'part_paid', 'paid', 'overdue', 'cancelled') NOT NULL DEFAULT 'draft',
  `external_provider` ENUM('none', 'xero', 'quickbooks', 'freeagent') NOT NULL DEFAULT 'none',
  `external_invoice_id` VARCHAR(120) NULL,
  `notes` TEXT NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `approved_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_number_unique` (`invoice_number`),
  KEY `idx_invoices_status_due` (`status`, `due_date`),
  CONSTRAINT `fk_inv_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inv_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_inv_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` BIGINT UNSIGNED NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `quantity` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `vat_rate` DECIMAL(5,2) NOT NULL DEFAULT 20.00,
  `line_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_invitem_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `time_entries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `practice_job_id` BIGINT UNSIGNED NULL,
  `task_id` BIGINT UNSIGNED NULL,
  `invoice_id` BIGINT UNSIGNED NULL COMMENT 'Set once included on an invoice',
  `work_date` DATE NOT NULL,
  `started_at` TIMESTAMP NULL DEFAULT NULL,
  `ended_at` TIMESTAMP NULL DEFAULT NULL,
  `duration_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
  `hourly_rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `is_billable` TINYINT(1) NOT NULL DEFAULT 1,
  `description` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_time_unbilled` (`client_id`, `is_billable`, `invoice_id`),
  CONSTRAINT `fk_time_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_time_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_time_job` FOREIGN KEY (`practice_job_id`) REFERENCES `practice_jobs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_time_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_time_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` BIGINT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_date` DATE NOT NULL,
  `method` ENUM('bank_transfer', 'card', 'direct_debit', 'cash', 'xero_sync', 'quickbooks_sync') NOT NULL DEFAULT 'bank_transfer',
  `reference` VARCHAR(120) NULL,
  `recorded_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_pay_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `accounting_integrations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `provider` ENUM('xero', 'quickbooks', 'freeagent') NOT NULL,
  `tenant_id` VARCHAR(191) NULL,
  `tenant_name` VARCHAR(191) NULL,
  `access_token_encrypted` TEXT NULL,
  `refresh_token_encrypted` TEXT NULL,
  `token_expires_at` TIMESTAMP NULL DEFAULT NULL,
  `is_connected` TINYINT(1) NOT NULL DEFAULT 0,
  `last_synced_at` TIMESTAMP NULL DEFAULT NULL,
  `connected_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `acc_int_provider_unique` (`provider`),
  CONSTRAINT `fk_accint_user` FOREIGN KEY (`connected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `accounting_sync_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `integration_id` BIGINT UNSIGNED NOT NULL,
  `client_id` BIGINT UNSIGNED NULL,
  `invoice_id` BIGINT UNSIGNED NULL,
  `direction` ENUM('push', 'pull') NOT NULL,
  `entity_type` VARCHAR(60) NOT NULL COMMENT 'client, invoice, payment',
  `status` ENUM('success', 'failed') NOT NULL,
  `error_message` TEXT NULL,
  `payload` JSON NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_sync_int` FOREIGN KEY (`integration_id`) REFERENCES `accounting_integrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sync_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sync_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- STAGE 2 (MODULES 18, 21, 22) & GLOBAL AUDIT LOGS
-- ============================================================================

CREATE TABLE IF NOT EXISTS `dashboard_layouts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL DEFAULT 'My Performance View',
  `widgets_config` JSON NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_dash_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `engagement_surveys` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(191) NOT NULL,
  `questions_json` JSON NOT NULL,
  `period_month` CHAR(7) NOT NULL COMMENT 'YYYY-MM',
  `status` ENUM('draft', 'open', 'closed') NOT NULL DEFAULT 'draft',
  `created_by` BIGINT UNSIGNED NULL,
  `closes_at` DATE NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_survey_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `engagement_survey_responses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `survey_id` BIGINT UNSIGNED NOT NULL,
  `overall_score` TINYINT UNSIGNED NOT NULL COMMENT '1 to 5',
  `answers_json` JSON NULL,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_sresp_survey` FOREIGN KEY (`survey_id`) REFERENCES `engagement_surveys` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `engagement_survey_participants` (
  `survey_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `completed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`survey_id`, `user_id`),
  CONSTRAINT `fk_spart_survey` FOREIGN KEY (`survey_id`) REFERENCES `engagement_surveys` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_spart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_practice_reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `generated_for_user_id` BIGINT UNSIGNED NULL,
  `report_type` ENUM('weekly_summary', 'adhoc_qa') NOT NULL DEFAULT 'weekly_summary',
  `prompt_question` TEXT NULL,
  `summary_markdown` LONGTEXT NOT NULL,
  `metrics_snapshot` JSON NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_airep_user` FOREIGN KEY (`generated_for_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `subject_type` VARCHAR(120) NULL,
  `subject_id` BIGINT UNSIGNED NULL,
  `action` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_act_subject` (`subject_type`, `subject_id`),
  CONSTRAINT `fk_act_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- STARTER SEED DATA (MODULE 1 ROLES & MODULE 2 CLIENT TYPES)
-- ============================================================================

INSERT IGNORE INTO `roles` (`name`, `slug`, `hierarchy_level`, `description`) VALUES
  ('Owner / Partner', 'partner', 1, 'Full system access and final multi-level approval authority'),
  ('Manager', 'manager', 2, 'Manage teams, assign jobs/tasks, review work, approve operations'),
  ('Accountant', 'accountant', 3, 'Manage assigned clients, accounts, tax filings, and billing'),
  ('Junior Accountant', 'junior_accountant', 4, 'Prepare work and tasks; major deletions/cancellations require approval'),
  ('Bookkeeper', 'bookkeeper', 5, 'Manage bookkeeping records, receipts, and client bank entries'),
  ('Client', 'client', 9, 'Client portal access restricted strictly to own company records');

INSERT IGNORE INTO `client_types` (`name`, `slug`, `description`, `required_fields_schema`, `default_deadlines`) VALUES
  (
    'Solo Practice',
    'solo_practice',
    'Sole trader / self-employed individual',
    '[{"name":"utr_number","label":"UTR Number","required":true},{"name":"trading_name","label":"Trading Name","required":false}]',
    '["self_assessment", "vat", "payroll"]'
  ),
  (
    'Limited Company',
    'company',
    'UK private limited company registered at Companies House',
    '[{"name":"company_number","label":"Companies House Number","required":true},{"name":"utr_number","label":"Corporation Tax UTR","required":true},{"name":"accounting_ref_date","label":"Year-End Date (MM-DD)","required":true}]',
    '["annual_accounts", "corporation_tax", "confirmation_statement", "vat", "payroll"]'
  ),
  (
    'Partnership',
    'partnership',
    'General or limited liability partnership (LLP)',
    '[{"name":"utr_number","label":"Partnership UTR","required":true},{"name":"company_number","label":"LLP Number (if LLP)","required":false}]',
    '["self_assessment", "tax_return", "vat", "payroll"]'
  );
