-- FILE: /database.sql
-- SplashProperty Multi-Tenant Property Management System
-- Database Schema for MySQL 5.7+

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- Database creation (uncomment if needed)
-- CREATE DATABASE IF NOT EXISTS splashproperty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE splashproperty;

-- ============================================================================
-- 1. CORE TENANT MANAGEMENT
-- ============================================================================

-- Plans (subscription plans for SaaS)
CREATE TABLE IF NOT EXISTS `plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `billing_cycle` enum('monthly','yearly') NOT NULL DEFAULT 'monthly',
  `max_properties` int(11) NOT NULL DEFAULT 10,
  `max_units` int(11) NOT NULL DEFAULT 100,
  `max_users` int(11) NOT NULL DEFAULT 5,
  `max_storage_bytes` bigint(20) NOT NULL DEFAULT 1073741824,
  `max_maintenance_requests_per_month` int(11) NOT NULL DEFAULT 100,
  `features_json` text,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tenants (property management companies)
CREATE TABLE IF NOT EXISTS `tenants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_name` varchar(200) NOT NULL,
  `contact_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tenant Subscriptions
CREATE TABLE IF NOT EXISTS `tenant_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `status` enum('trialing','active','past_due','canceled') NOT NULL DEFAULT 'trialing',
  `start_date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `renewal_date` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_plan_id` (`plan_id`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tenant Usage Tracking
CREATE TABLE IF NOT EXISTS `tenant_usage` (
  `tenant_id` int(11) NOT NULL,
  `properties_count` int(11) NOT NULL DEFAULT 0,
  `units_count` int(11) NOT NULL DEFAULT 0,
  `active_leases_count` int(11) NOT NULL DEFAULT 0,
  `maintenance_requests_this_month` int(11) NOT NULL DEFAULT 0,
  `storage_bytes_used` bigint(20) NOT NULL DEFAULT 0,
  `api_calls_this_month` int(11) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`tenant_id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. USER MANAGEMENT
-- ============================================================================

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('platform_admin','tenant_admin','property_manager','accountant','maintenance_staff','tenant_user','owner_user') NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_email_tenant` (`email`, `tenant_id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_role` (`role`),
  KEY `idx_is_active` (`is_active`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. PROPERTY MANAGEMENT
-- ============================================================================

CREATE TABLE IF NOT EXISTS `properties` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `type` enum('residential','commercial','mixed_use') NOT NULL DEFAULT 'residential',
  `address_line1` varchar(255) NOT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `postal_code` varchar(20) NOT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'USA',
  `timezone` varchar(50) NOT NULL DEFAULT 'America/New_York',
  `manager_user_id` int(11) DEFAULT NULL,
  `owner_entity_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_manager_user_id` (`manager_user_id`),
  KEY `idx_is_active` (`is_active`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`manager_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `buildings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `address_line1` varchar(255) DEFAULT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `floors_count` int(11) DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_property_id` (`property_id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `units` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `building_id` int(11) DEFAULT NULL,
  `unit_number` varchar(50) NOT NULL,
  `unit_type` enum('apartment','office','shop','warehouse','parking') NOT NULL DEFAULT 'apartment',
  `bedrooms` int(11) DEFAULT 0,
  `bathrooms` decimal(3,1) DEFAULT 0.0,
  `area_sq_m` decimal(10,2) DEFAULT NULL,
  `floor` int(11) DEFAULT NULL,
  `status` enum('vacant','occupied','reserved') NOT NULL DEFAULT 'vacant',
  `market_rent_amount` decimal(10,2) DEFAULT NULL,
  `market_rent_currency` varchar(3) DEFAULT 'USD',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_property_id` (`property_id`),
  KEY `idx_building_id` (`building_id`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `unit_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `size_bytes` bigint(20) NOT NULL,
  `uploaded_by_user_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_unit_id` (`unit_id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. OWNERS
-- ============================================================================

CREATE TABLE IF NOT EXISTS `owners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `type` enum('individual','company') NOT NULL DEFAULT 'individual',
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text,
  `tax_id` varchar(50) DEFAULT NULL,
  `notes` text,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_properties` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `ownership_percentage` decimal(5,2) NOT NULL DEFAULT 100.00,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_owner_id` (`owner_id`),
  KEY `idx_property_id` (`property_id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. TENANTS (RENTERS)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `tenant_renters` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL COMMENT 'System tenant ID',
  `primary_contact_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `national_id_or_passport` varchar(100) DEFAULT NULL,
  `address` text,
  `tenant_portal_user_id` int(11) DEFAULT NULL,
  `notes` text,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_tenant_portal_user_id` (`tenant_portal_user_id`),
  FOREIGN KEY (`tenant_portal_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tenant_contacts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL COMMENT 'System tenant ID',
  `tenant_renter_id` int(11) NOT NULL COMMENT 'Renter entity ID',
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `relationship` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. LEASES
-- ============================================================================

CREATE TABLE IF NOT EXISTS `leases` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL COMMENT 'System tenant ID',
  `property_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `tenant_renter_id` int(11) NOT NULL COMMENT 'Renter entity ID',
  `lease_number` varchar(50) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `rent_amount` decimal(10,2) NOT NULL,
  `rent_currency` varchar(3) NOT NULL DEFAULT 'USD',
  `rent_frequency` enum('monthly','quarterly','yearly') NOT NULL DEFAULT 'monthly',
  `deposit_amount` decimal(10,2) DEFAULT 0.00,
  `deposit_currency` varchar(3) DEFAULT 'USD',
  `billing_day_of_month` int(11) DEFAULT 1,
  `status` enum('draft','active','terminated','expired') NOT NULL DEFAULT 'draft',
  `termination_date` date DEFAULT NULL,
  `late_fee_type` enum('none','fixed','percentage') NOT NULL DEFAULT 'none',
  `late_fee_value` decimal(10,2) DEFAULT 0.00,
  `notes` text,
  `contract_file_path` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_property_id` (`property_id`),
  KEY `idx_unit_id` (`unit_id`),
  KEY `idx_status` (`status`),
  KEY `idx_start_date` (`start_date`),
  KEY `idx_end_date` (`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rent_schedules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `lease_id` int(11) NOT NULL,
  `period_start_date` date NOT NULL,
  `period_end_date` date NOT NULL,
  `due_date` date NOT NULL,
  `amount_due` decimal(10,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `status` enum('pending','partially_paid','paid','overdue','written_off') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_lease_id` (`lease_id`),
  KEY `idx_due_date` (`due_date`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lease_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `lease_id` int(11) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `size_bytes` bigint(20) NOT NULL,
  `uploaded_by_user_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_lease_id` (`lease_id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lease_deposits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `lease_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `received_date` date NOT NULL,
  `refunded_date` date DEFAULT NULL,
  `status` enum('held','refunded','applied') NOT NULL DEFAULT 'held',
  `notes` text,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_lease_id` (`lease_id`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. INVOICES & PAYMENTS
-- ============================================================================

CREATE TABLE IF NOT EXISTS `invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `lease_id` int(11) DEFAULT NULL,
  `rent_schedule_id` int(11) DEFAULT NULL,
  `property_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `tenant_renter_id` int(11) NOT NULL COMMENT 'Renter entity ID',
  `invoice_number` varchar(50) NOT NULL,
  `issue_date` date NOT NULL,
  `due_date` date NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `status` enum('draft','issued','partially_paid','paid','canceled') NOT NULL DEFAULT 'draft',
  `notes` text,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_lease_id` (`lease_id`),
  KEY `idx_due_date` (`due_date`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `account_code` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_invoice_id` (`invoice_id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments_lease` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `lease_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `unit_id` int(11) NOT NULL,
  `tenant_renter_id` int(11) NOT NULL COMMENT 'Renter entity ID',
  `invoice_id` int(11) DEFAULT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'USD',
  `method` enum('cash','bank_transfer','check','online','card') NOT NULL,
  `reference_number` varchar(100) DEFAULT NULL,
  `notes` text,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_lease_id` (`lease_id`),
  KEY `idx_payment_date` (`payment_date`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payment_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `amount_applied` decimal(10,2) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_payment_id` (`payment_id`),
  KEY `idx_invoice_id` (`invoice_id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`payment_id`) REFERENCES `payments_lease` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. MAINTENANCE
-- ============================================================================

CREATE TABLE IF NOT EXISTS `maintenance_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `lease_id` int(11) DEFAULT NULL,
  `tenant_renter_id` int(11) DEFAULT NULL COMMENT 'Renter entity ID',
  `category` enum('plumbing','electrical','hvac','general','other') NOT NULL DEFAULT 'general',
  `priority` enum('low','normal','high','emergency') NOT NULL DEFAULT 'normal',
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `status` enum('new','in_review','assigned','in_progress','completed','closed','canceled') NOT NULL DEFAULT 'new',
  `requested_by_user_id` int(11) DEFAULT NULL,
  `requested_via` enum('tenant_portal','phone','email','internal','api') NOT NULL DEFAULT 'internal',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `closed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_property_id` (`property_id`),
  KEY `idx_unit_id` (`unit_id`),
  KEY `idx_status` (`status`),
  KEY `idx_priority` (`priority`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `maintenance_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `maintenance_request_id` int(11) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `size_bytes` bigint(20) NOT NULL,
  `uploaded_by_user_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_maintenance_request_id` (`maintenance_request_id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`maintenance_request_id`) REFERENCES `maintenance_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `contact_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text,
  `vendor_type` varchar(100) DEFAULT NULL,
  `notes` text,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `work_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `maintenance_request_id` int(11) NOT NULL,
  `vendor_id` int(11) DEFAULT NULL,
  `assigned_to_user_id` int(11) DEFAULT NULL,
  `scheduled_date` date DEFAULT NULL,
  `completed_date` date DEFAULT NULL,
  `labor_cost` decimal(10,2) DEFAULT 0.00,
  `materials_cost` decimal(10,2) DEFAULT 0.00,
  `total_cost` decimal(10,2) DEFAULT 0.00,
  `currency` varchar(3) DEFAULT 'USD',
  `status` enum('open','in_progress','completed','billed','canceled') NOT NULL DEFAULT 'open',
  `notes` text,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_maintenance_request_id` (`maintenance_request_id`),
  KEY `idx_vendor_id` (`vendor_id`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`maintenance_request_id`) REFERENCES `maintenance_requests` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. ACCOUNTING
-- ============================================================================

CREATE TABLE IF NOT EXISTS `chart_of_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `name` varchar(200) NOT NULL,
  `type` enum('income','expense','asset','liability','equity') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_code` (`code`),
  KEY `idx_type` (`type`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gl_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `description` varchar(255) NOT NULL,
  `account_code` varchar(50) NOT NULL,
  `debit_amount` decimal(10,2) DEFAULT 0.00,
  `credit_amount` decimal(10,2) DEFAULT 0.00,
  `property_id` int(11) DEFAULT NULL,
  `unit_id` int(11) DEFAULT NULL,
  `lease_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_date` (`date`),
  KEY `idx_account_code` (`account_code`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owner_statements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `period_start_date` date NOT NULL,
  `period_end_date` date NOT NULL,
  `total_income` decimal(10,2) DEFAULT 0.00,
  `total_expenses` decimal(10,2) DEFAULT 0.00,
  `net_income` decimal(10,2) DEFAULT 0.00,
  `currency` varchar(3) DEFAULT 'USD',
  `statement_html_path` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_owner_id` (`owner_id`),
  KEY `idx_period` (`period_start_date`, `period_end_date`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. SYSTEM TABLES
-- ============================================================================

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `read_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_is_read` (`is_read`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tenant_api_keys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `api_key` varchar(255) NOT NULL,
  `label` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_api_key` (`api_key`),
  KEY `idx_is_active` (`is_active`),
  FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `description` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tenant_id` (`tenant_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_entity` (`entity_type`, `entity_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- ============================================================================

-- Insert default plans
INSERT INTO `plans` (`id`, `name`, `price`, `billing_cycle`, `max_properties`, `max_units`, `max_users`, `max_storage_bytes`, `max_maintenance_requests_per_month`, `features_json`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Starter', 49.00, 'monthly', 5, 50, 3, 1073741824, 50, '{"tenant_portal":true,"owner_portal":false,"online_payments":true,"advanced_reports":false,"api_access":false}', 1, NOW(), NOW()),
(2, 'Professional', 99.00, 'monthly', 20, 200, 10, 5368709120, 200, '{"tenant_portal":true,"owner_portal":true,"online_payments":true,"advanced_reports":true,"api_access":false}', 1, NOW(), NOW()),
(3, 'Enterprise', 249.00, 'monthly', 100, 1000, 50, 21474836480, 1000, '{"tenant_portal":true,"owner_portal":true,"online_payments":true,"advanced_reports":true,"api_access":true}', 1, NOW(), NOW());

-- Insert demo tenant
INSERT INTO `tenants` (`id`, `company_name`, `contact_name`, `email`, `phone`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Demo Property Management', 'John Admin', 'admin@demo.com', '+1-555-0100', 1, NOW(), NOW());

-- Insert demo tenant subscription
INSERT INTO `tenant_subscriptions` (`tenant_id`, `plan_id`, `status`, `start_date`, `renewal_date`, `created_at`, `updated_at`) VALUES
(1, 2, 'active', NOW(), DATE_ADD(NOW(), INTERVAL 1 MONTH), NOW(), NOW());

-- Insert demo tenant usage
INSERT INTO `tenant_usage` (`tenant_id`, `properties_count`, `units_count`, `active_leases_count`, `maintenance_requests_this_month`, `storage_bytes_used`, `api_calls_this_month`, `updated_at`) VALUES
(1, 0, 0, 0, 0, 0, 0, NOW());

-- Insert demo users with different roles
INSERT INTO `users` (`tenant_id`, `name`, `email`, `password`, `role`, `phone`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Platform Admin', 'platform@splash.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'platform_admin', '+1-555-0101', 1, NOW(), NOW()),
(1, 'Demo Admin', 'admin@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tenant_admin', '+1-555-0102', 1, NOW(), NOW()),
(1, 'Property Manager', 'manager@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'property_manager', '+1-555-0103', 1, NOW(), NOW()),
(1, 'Accountant User', 'accountant@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'accountant', '+1-555-0104', 1, NOW(), NOW()),
(1, 'Maintenance Staff', 'maintenance@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'maintenance_staff', '+1-555-0105', 1, NOW(), NOW()),
(1, 'Tenant Portal User', 'tenant@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tenant_user', '+1-555-0106', 1, NOW(), NOW());

-- Note: All demo passwords are 'password'

-- Insert demo property
INSERT INTO `properties` (`tenant_id`, `name`, `code`, `type`, `address_line1`, `city`, `state`, `postal_code`, `country`, `timezone`, `manager_user_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Sunset Apartments', 'SA-001', 'residential', '123 Main Street', 'New York', 'NY', '10001', 'USA', 'America/New_York', 3, 1, NOW(), NOW()),
(1, 'Downtown Office Plaza', 'DOP-001', 'commercial', '456 Business Ave', 'New York', 'NY', '10002', 'USA', 'America/New_York', 3, 1, NOW(), NOW());

-- Insert demo units
INSERT INTO `units` (`tenant_id`, `property_id`, `unit_number`, `unit_type`, `bedrooms`, `bathrooms`, `area_sq_m`, `floor`, `status`, `market_rent_amount`, `market_rent_currency`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, '101', 'apartment', 2, 1.0, 75.5, 1, 'vacant', 1500.00, 'USD', 1, NOW(), NOW()),
(1, 1, '102', 'apartment', 2, 1.0, 75.5, 1, 'vacant', 1500.00, 'USD', 1, NOW(), NOW()),
(1, 1, '201', 'apartment', 3, 2.0, 95.0, 2, 'vacant', 2000.00, 'USD', 1, NOW(), NOW()),
(1, 2, '100', 'office', 0, 1.0, 150.0, 1, 'vacant', 3500.00, 'USD', 1, NOW(), NOW());

-- Insert demo owner
INSERT INTO `owners` (`tenant_id`, `name`, `type`, `email`, `phone`, `address`, `created_at`, `updated_at`) VALUES
(1, 'ABC Real Estate Holdings', 'company', 'contact@abcrealestate.com', '+1-555-0200', '789 Investment Blvd, New York, NY 10003', NOW(), NOW());

-- Insert demo renter (tenant entity)
INSERT INTO `tenant_renters` (`tenant_id`, `primary_contact_name`, `email`, `phone`, `tenant_portal_user_id`, `created_at`, `updated_at`) VALUES
(1, 'Jane Smith', 'tenant@demo.com', '+1-555-0300', 6, NOW(), NOW());

-- Insert demo lease
INSERT INTO `leases` (`tenant_id`, `property_id`, `unit_id`, `tenant_renter_id`, `lease_number`, `start_date`, `end_date`, `rent_amount`, `rent_currency`, `rent_frequency`, `deposit_amount`, `billing_day_of_month`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'LSE-2025-001', '2025-01-01', '2025-12-31', 1500.00, 'USD', 'monthly', 1500.00, 1, 'active', NOW(), NOW());

-- Insert demo invoice
INSERT INTO `invoices` (`tenant_id`, `lease_id`, `property_id`, `unit_id`, `tenant_renter_id`, `invoice_number`, `issue_date`, `due_date`, `total_amount`, `currency`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 1, 'INV-2025-001', '2025-01-01', '2025-01-05', 1500.00, 'USD', 'issued', NOW(), NOW());

-- Insert demo invoice item
INSERT INTO `invoice_items` (`tenant_id`, `invoice_id`, `description`, `amount`, `currency`, `created_at`, `updated_at`) VALUES
(1, 1, 'Monthly Rent - January 2025', 1500.00, 'USD', NOW(), NOW());

-- Insert demo maintenance request
INSERT INTO `maintenance_requests` (`tenant_id`, `property_id`, `unit_id`, `tenant_renter_id`, `category`, `priority`, `title`, `description`, `status`, `requested_by_user_id`, `requested_via`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'plumbing', 'normal', 'Leaky Kitchen Faucet', 'The kitchen faucet has been dripping constantly for the past week.', 'new', 6, 'tenant_portal', NOW(), NOW());

-- Insert demo vendor
INSERT INTO `vendors` (`tenant_id`, `name`, `contact_name`, `email`, `phone`, `vendor_type`, `created_at`, `updated_at`) VALUES
(1, 'Quick Fix Plumbing', 'Mike Johnson', 'mike@quickfixplumbing.com', '+1-555-0400', 'Plumbing', NOW(), NOW());

-- Insert demo API key
INSERT INTO `tenant_api_keys` (`tenant_id`, `api_key`, `label`, `is_active`, `created_at`) VALUES
(1, SHA2('demo_api_key_12345', 256), 'Demo API Key', 1, NOW());

-- Update tenant usage counts
UPDATE `tenant_usage` SET
  `properties_count` = 2,
  `units_count` = 4,
  `active_leases_count` = 1,
  `updated_at` = NOW()
WHERE `tenant_id` = 1;

-- ============================================================================
-- END OF DATABASE SCHEMA
-- ============================================================================
