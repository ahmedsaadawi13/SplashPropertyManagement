-- FILE: /database.sql
-- SplashProperty - multi-tenant property management SaaS
-- MySQL 5.7+ / MariaDB 10.3+, InnoDB, utf8mb4. All DATETIME values are UTC.
--
-- Deleting a row in `tenants` cascades to all of that company's data (offboarding).
-- Inside a tenant, the application refuses to delete properties, units or renters
-- that have lease history, so financial records are never removed by normal use.
--
-- Naming note: the spec uses "tenant" for both the SaaS customer (a property
-- management company) and the renter. To keep them apart:
--   tenants          = SaaS customers (every business row has tenant_id -> tenants.id)
--   tenant_renters   = renter profiles (referenced as tenant_renter_id)
--   saas_invoices / saas_payments = SaaS billing (invoices / payments_lease = rent)

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS activity_logs, platform_settings, api_rate_limits, login_attempts,
  tenant_api_keys, notifications, owner_statements, gl_transactions, chart_of_accounts,
  work_orders, vendors, maintenance_comments, maintenance_files, maintenance_requests,
  payment_applications, payments_lease, invoice_items, invoices, lease_deposits, lease_files,
  rent_schedules, leases, tenant_contacts, tenant_renters, owner_properties, owners,
  unit_files, units, buildings, properties, saas_payments, saas_invoices, tenant_usage,
  tenant_subscriptions, users, tenants, plans;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- SAAS: PLANS, TENANTS, SUBSCRIPTIONS, USAGE, BILLING
-- ============================================================================

CREATE TABLE plans (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  billing_cycle ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly',
  max_properties INT UNSIGNED NOT NULL DEFAULT 5,
  max_units INT UNSIGNED NOT NULL DEFAULT 50,
  max_users INT UNSIGNED NOT NULL DEFAULT 5,
  max_storage_bytes BIGINT UNSIGNED NOT NULL DEFAULT 1073741824,
  max_maintenance_requests_per_month INT UNSIGNED NOT NULL DEFAULT 50,
  features_json TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_plans_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenants (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_name VARCHAR(200) NOT NULL,
  contact_name VARCHAR(100) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(50) NULL,
  address TEXT NULL,
  timezone VARCHAR(64) NOT NULL DEFAULT 'UTC',
  default_currency CHAR(3) NOT NULL DEFAULT 'USD',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_tenants_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenant_subscriptions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  status ENUM('trialing','active','past_due','canceled') NOT NULL DEFAULT 'trialing',
  start_date DATE NOT NULL,
  end_date DATE NULL,
  renewal_date DATE NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_subs_tenant (tenant_id),
  KEY idx_subs_status (status),
  CONSTRAINT fk_subs_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_subs_plan FOREIGN KEY (plan_id) REFERENCES plans (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenant_usage (
  tenant_id INT UNSIGNED NOT NULL,
  properties_count INT UNSIGNED NOT NULL DEFAULT 0,
  units_count INT UNSIGNED NOT NULL DEFAULT 0,
  active_leases_count INT UNSIGNED NOT NULL DEFAULT 0,
  maintenance_requests_this_month INT UNSIGNED NOT NULL DEFAULT 0,
  storage_bytes_used BIGINT UNSIGNED NOT NULL DEFAULT 0,
  api_calls_this_month INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (tenant_id),
  CONSTRAINT fk_usage_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE saas_invoices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  subscription_id INT UNSIGNED NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  due_date DATE NOT NULL,
  status ENUM('unpaid','paid','overdue') NOT NULL DEFAULT 'unpaid',
  description VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_saas_inv_tenant (tenant_id),
  KEY idx_saas_inv_status_due (status, due_date),
  CONSTRAINT fk_saas_inv_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE saas_payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  invoice_id INT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  method VARCHAR(30) NOT NULL DEFAULT 'online',
  transaction_reference VARCHAR(100) NOT NULL,
  paid_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_saas_pay_tenant (tenant_id),
  KEY idx_saas_pay_invoice (invoice_id),
  CONSTRAINT fk_saas_pay_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_saas_pay_invoice FOREIGN KEY (invoice_id) REFERENCES saas_invoices (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- USERS & SECURITY
-- ============================================================================

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NULL COMMENT 'NULL only for platform_admin',
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('platform_admin','tenant_admin','property_manager','accountant','maintenance_staff','tenant_user','owner_user') NOT NULL,
  phone VARCHAR(50) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_tenant_role (tenant_id, role),
  CONSTRAINT fk_users_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_login_email_time (email, attempted_at),
  KEY idx_login_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenant_api_keys (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  api_key CHAR(64) NOT NULL COMMENT 'SHA-256 of the plaintext key; plaintext is shown once',
  key_prefix VARCHAR(16) NOT NULL,
  label VARCHAR(100) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_api_key (api_key),
  KEY idx_api_keys_tenant (tenant_id),
  CONSTRAINT fk_api_keys_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE api_rate_limits (
  tenant_id INT UNSIGNED NOT NULL,
  window_start DATETIME NOT NULL,
  request_count INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (tenant_id, window_start),
  CONSTRAINT fk_rate_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE platform_settings (
  setting_key VARCHAR(100) NOT NULL,
  setting_value TEXT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- PROPERTIES, BUILDINGS, UNITS
-- ============================================================================

CREATE TABLE owners (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(200) NOT NULL,
  type ENUM('individual','company') NOT NULL DEFAULT 'individual',
  email VARCHAR(190) NULL,
  phone VARCHAR(50) NULL,
  address TEXT NULL,
  tax_id VARCHAR(50) NULL,
  management_fee_percent DECIMAL(5,2) NOT NULL DEFAULT 8.00,
  portal_user_id INT UNSIGNED NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_owners_tenant (tenant_id),
  KEY idx_owners_portal_user (portal_user_id),
  CONSTRAINT fk_owners_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_owners_user FOREIGN KEY (portal_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE properties (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(200) NOT NULL,
  code VARCHAR(50) NULL,
  type ENUM('residential','commercial','mixed_use') NOT NULL DEFAULT 'residential',
  address_line1 VARCHAR(255) NOT NULL,
  address_line2 VARCHAR(255) NULL,
  city VARCHAR(100) NOT NULL,
  state VARCHAR(100) NULL,
  postal_code VARCHAR(20) NULL,
  country VARCHAR(100) NOT NULL DEFAULT 'USA',
  timezone VARCHAR(64) NOT NULL DEFAULT 'UTC',
  manager_user_id INT UNSIGNED NULL,
  owner_entity_id INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_properties_tenant_active (tenant_id, is_active),
  KEY idx_properties_manager (manager_user_id),
  KEY idx_properties_owner (owner_entity_id),
  CONSTRAINT fk_properties_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_properties_manager FOREIGN KEY (manager_user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_properties_owner FOREIGN KEY (owner_entity_id) REFERENCES owners (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE owner_properties (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  owner_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  ownership_percentage DECIMAL(5,2) NOT NULL DEFAULT 100.00,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_owner_property (owner_id, property_id),
  KEY idx_owner_props_tenant (tenant_id),
  KEY idx_owner_props_property (property_id),
  CONSTRAINT fk_op_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_op_owner FOREIGN KEY (owner_id) REFERENCES owners (id) ON DELETE CASCADE,
  CONSTRAINT fk_op_property FOREIGN KEY (property_id) REFERENCES properties (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE buildings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  name VARCHAR(200) NOT NULL,
  code VARCHAR(50) NULL,
  address_line1 VARCHAR(255) NULL,
  address_line2 VARCHAR(255) NULL,
  floors_count INT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_buildings_tenant (tenant_id),
  KEY idx_buildings_property (property_id),
  CONSTRAINT fk_buildings_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_buildings_property FOREIGN KEY (property_id) REFERENCES properties (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE units (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  building_id INT UNSIGNED NULL,
  unit_number VARCHAR(50) NOT NULL,
  unit_type ENUM('apartment','office','shop','warehouse','parking') NOT NULL DEFAULT 'apartment',
  bedrooms INT UNSIGNED NOT NULL DEFAULT 0,
  bathrooms DECIMAL(3,1) NOT NULL DEFAULT 0.0,
  area_sq_m DECIMAL(10,2) NULL,
  floor INT NULL,
  status ENUM('vacant','occupied','reserved') NOT NULL DEFAULT 'vacant',
  market_rent_amount DECIMAL(12,2) NULL,
  market_rent_currency CHAR(3) NOT NULL DEFAULT 'USD',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_units_property_number (property_id, unit_number),
  KEY idx_units_tenant_status (tenant_id, status),
  KEY idx_units_building (building_id),
  CONSTRAINT fk_units_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_units_property FOREIGN KEY (property_id) REFERENCES properties (id) ON DELETE CASCADE,
  CONSTRAINT fk_units_building FOREIGN KEY (building_id) REFERENCES buildings (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE unit_files (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  unit_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  size_bytes BIGINT UNSIGNED NOT NULL,
  uploaded_by_user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_unit_files_tenant (tenant_id),
  KEY idx_unit_files_unit (unit_id),
  CONSTRAINT fk_unit_files_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_unit_files_unit FOREIGN KEY (unit_id) REFERENCES units (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- RENTERS
-- ============================================================================

CREATE TABLE tenant_renters (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  primary_contact_name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(50) NULL,
  national_id_or_passport VARCHAR(100) NULL,
  address TEXT NULL,
  tenant_portal_user_id INT UNSIGNED NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_renters_tenant (tenant_id),
  KEY idx_renters_email (tenant_id, email),
  UNIQUE KEY uq_renters_portal_user (tenant_portal_user_id),
  CONSTRAINT fk_renters_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_renters_user FOREIGN KEY (tenant_portal_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenant_contacts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  tenant_renter_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(50) NULL,
  relationship VARCHAR(50) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_contacts_tenant (tenant_id),
  KEY idx_contacts_renter (tenant_renter_id),
  CONSTRAINT fk_contacts_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_contacts_renter FOREIGN KEY (tenant_renter_id) REFERENCES tenant_renters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- LEASES
-- ============================================================================

CREATE TABLE leases (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  unit_id INT UNSIGNED NOT NULL,
  tenant_renter_id INT UNSIGNED NOT NULL,
  lease_number VARCHAR(50) NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  rent_amount DECIMAL(12,2) NOT NULL,
  rent_currency CHAR(3) NOT NULL DEFAULT 'USD',
  rent_frequency ENUM('monthly','quarterly','yearly') NOT NULL DEFAULT 'monthly',
  deposit_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  deposit_currency CHAR(3) NOT NULL DEFAULT 'USD',
  billing_day_of_month TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status ENUM('draft','active','terminated','expired') NOT NULL DEFAULT 'draft',
  termination_date DATE NULL,
  late_fee_type ENUM('none','fixed','percentage') NOT NULL DEFAULT 'none',
  late_fee_value DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  notes TEXT NULL,
  contract_file_path VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_leases_number (tenant_id, lease_number),
  KEY idx_leases_tenant_status (tenant_id, status),
  KEY idx_leases_property (property_id),
  KEY idx_leases_unit (unit_id, status),
  KEY idx_leases_renter (tenant_renter_id),
  KEY idx_leases_dates (start_date, end_date),
  CONSTRAINT fk_leases_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_leases_property FOREIGN KEY (property_id) REFERENCES properties (id) ON DELETE CASCADE,
  CONSTRAINT fk_leases_unit FOREIGN KEY (unit_id) REFERENCES units (id) ON DELETE CASCADE,
  CONSTRAINT fk_leases_renter FOREIGN KEY (tenant_renter_id) REFERENCES tenant_renters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rent_schedules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  lease_id INT UNSIGNED NOT NULL,
  period_start_date DATE NOT NULL,
  period_end_date DATE NOT NULL,
  due_date DATE NOT NULL,
  amount_due DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  status ENUM('pending','partially_paid','paid','overdue','written_off') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_schedule_period (lease_id, period_start_date),
  KEY idx_schedules_tenant_due (tenant_id, due_date),
  KEY idx_schedules_status (status),
  CONSTRAINT fk_schedules_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_schedules_lease FOREIGN KEY (lease_id) REFERENCES leases (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lease_files (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  lease_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  size_bytes BIGINT UNSIGNED NOT NULL,
  uploaded_by_user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_lease_files_tenant (tenant_id),
  KEY idx_lease_files_lease (lease_id),
  CONSTRAINT fk_lease_files_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_lease_files_lease FOREIGN KEY (lease_id) REFERENCES leases (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lease_deposits (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  lease_id INT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  received_date DATE NOT NULL,
  refunded_date DATE NULL,
  status ENUM('held','refunded','applied') NOT NULL DEFAULT 'held',
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_deposits_tenant (tenant_id),
  KEY idx_deposits_lease (lease_id),
  KEY idx_deposits_status (status),
  CONSTRAINT fk_deposits_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_deposits_lease FOREIGN KEY (lease_id) REFERENCES leases (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- INVOICES, PAYMENTS
-- ============================================================================

CREATE TABLE invoices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  lease_id INT UNSIGNED NULL,
  rent_schedule_id INT UNSIGNED NULL,
  late_fee_for_invoice_id INT UNSIGNED NULL,
  property_id INT UNSIGNED NOT NULL,
  unit_id INT UNSIGNED NOT NULL,
  tenant_renter_id INT UNSIGNED NOT NULL,
  invoice_number VARCHAR(50) NOT NULL,
  issue_date DATE NOT NULL,
  due_date DATE NOT NULL,
  total_amount DECIMAL(12,2) NOT NULL,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  status ENUM('draft','issued','partially_paid','paid','canceled') NOT NULL DEFAULT 'draft',
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_invoices_number (tenant_id, invoice_number),
  UNIQUE KEY uq_invoices_schedule (rent_schedule_id),
  UNIQUE KEY uq_invoices_late_fee (late_fee_for_invoice_id),
  KEY idx_invoices_tenant_status_due (tenant_id, status, due_date),
  KEY idx_invoices_lease (lease_id),
  KEY idx_invoices_property (property_id),
  KEY idx_invoices_renter (tenant_renter_id),
  CONSTRAINT fk_invoices_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_invoices_lease FOREIGN KEY (lease_id) REFERENCES leases (id) ON DELETE SET NULL,
  CONSTRAINT fk_invoices_schedule FOREIGN KEY (rent_schedule_id) REFERENCES rent_schedules (id) ON DELETE SET NULL,
  CONSTRAINT fk_invoices_late_fee FOREIGN KEY (late_fee_for_invoice_id) REFERENCES invoices (id) ON DELETE SET NULL,
  CONSTRAINT fk_invoices_property FOREIGN KEY (property_id) REFERENCES properties (id) ON DELETE CASCADE,
  CONSTRAINT fk_invoices_unit FOREIGN KEY (unit_id) REFERENCES units (id) ON DELETE CASCADE,
  CONSTRAINT fk_invoices_renter FOREIGN KEY (tenant_renter_id) REFERENCES tenant_renters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoice_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  invoice_id INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  account_code VARCHAR(20) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_items_tenant (tenant_id),
  KEY idx_items_invoice (invoice_id),
  CONSTRAINT fk_items_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_items_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments_lease (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  lease_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  unit_id INT UNSIGNED NOT NULL,
  tenant_renter_id INT UNSIGNED NOT NULL,
  invoice_id INT UNSIGNED NULL,
  payment_date DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  method ENUM('cash','bank_transfer','check','online') NOT NULL,
  reference_number VARCHAR(100) NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_payments_tenant_date (tenant_id, payment_date),
  KEY idx_payments_lease (lease_id),
  KEY idx_payments_property (property_id),
  KEY idx_payments_renter (tenant_renter_id),
  KEY idx_payments_invoice (invoice_id),
  CONSTRAINT fk_payments_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_lease FOREIGN KEY (lease_id) REFERENCES leases (id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE SET NULL,
  CONSTRAINT fk_payments_renter FOREIGN KEY (tenant_renter_id) REFERENCES tenant_renters (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_applications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  payment_id INT UNSIGNED NOT NULL,
  invoice_id INT UNSIGNED NOT NULL,
  amount_applied DECIMAL(12,2) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_applications_tenant (tenant_id),
  KEY idx_applications_payment (payment_id),
  KEY idx_applications_invoice (invoice_id),
  CONSTRAINT fk_applications_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_applications_payment FOREIGN KEY (payment_id) REFERENCES payments_lease (id) ON DELETE CASCADE,
  CONSTRAINT fk_applications_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MAINTENANCE
-- ============================================================================

CREATE TABLE maintenance_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  unit_id INT UNSIGNED NULL,
  lease_id INT UNSIGNED NULL,
  tenant_renter_id INT UNSIGNED NULL,
  category ENUM('plumbing','electrical','hvac','general','other') NOT NULL DEFAULT 'general',
  priority ENUM('low','normal','high','emergency') NOT NULL DEFAULT 'normal',
  title VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('new','in_review','assigned','in_progress','completed','closed','canceled') NOT NULL DEFAULT 'new',
  requested_by_user_id INT UNSIGNED NULL,
  requested_via ENUM('tenant_portal','phone','email','internal','api') NOT NULL DEFAULT 'internal',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  closed_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_mr_tenant_status (tenant_id, status),
  KEY idx_mr_property (property_id),
  KEY idx_mr_unit (unit_id),
  KEY idx_mr_renter (tenant_renter_id),
  KEY idx_mr_created (tenant_id, created_at),
  CONSTRAINT fk_mr_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_mr_property FOREIGN KEY (property_id) REFERENCES properties (id) ON DELETE CASCADE,
  CONSTRAINT fk_mr_unit FOREIGN KEY (unit_id) REFERENCES units (id) ON DELETE SET NULL,
  CONSTRAINT fk_mr_lease FOREIGN KEY (lease_id) REFERENCES leases (id) ON DELETE SET NULL,
  CONSTRAINT fk_mr_renter FOREIGN KEY (tenant_renter_id) REFERENCES tenant_renters (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE maintenance_comments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  maintenance_request_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  comment TEXT NOT NULL,
  is_internal TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_mc_tenant (tenant_id),
  KEY idx_mc_request (maintenance_request_id),
  CONSTRAINT fk_mc_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_mc_request FOREIGN KEY (maintenance_request_id) REFERENCES maintenance_requests (id) ON DELETE CASCADE,
  CONSTRAINT fk_mc_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE maintenance_files (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  maintenance_request_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  size_bytes BIGINT UNSIGNED NOT NULL,
  uploaded_by_user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_mf_tenant (tenant_id),
  KEY idx_mf_request (maintenance_request_id),
  CONSTRAINT fk_mf_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_mf_request FOREIGN KEY (maintenance_request_id) REFERENCES maintenance_requests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vendors (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(200) NOT NULL,
  contact_name VARCHAR(100) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(50) NULL,
  address TEXT NULL,
  vendor_type VARCHAR(100) NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_vendors_tenant (tenant_id),
  CONSTRAINT fk_vendors_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE work_orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  maintenance_request_id INT UNSIGNED NOT NULL,
  vendor_id INT UNSIGNED NULL,
  assigned_to_user_id INT UNSIGNED NULL,
  scheduled_date DATE NULL,
  completed_date DATE NULL,
  labor_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  materials_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  status ENUM('open','in_progress','completed','billed','canceled') NOT NULL DEFAULT 'open',
  notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_wo_tenant_status (tenant_id, status),
  KEY idx_wo_request (maintenance_request_id),
  KEY idx_wo_vendor (vendor_id),
  KEY idx_wo_assignee (assigned_to_user_id),
  KEY idx_wo_completed (tenant_id, completed_date),
  CONSTRAINT fk_wo_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_wo_request FOREIGN KEY (maintenance_request_id) REFERENCES maintenance_requests (id) ON DELETE CASCADE,
  CONSTRAINT fk_wo_vendor FOREIGN KEY (vendor_id) REFERENCES vendors (id) ON DELETE SET NULL,
  CONSTRAINT fk_wo_user FOREIGN KEY (assigned_to_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- ACCOUNTING & OWNER STATEMENTS
-- ============================================================================

CREATE TABLE chart_of_accounts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  code VARCHAR(20) NOT NULL,
  name VARCHAR(200) NOT NULL,
  type ENUM('income','expense','asset','liability','equity') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_coa_code (tenant_id, code),
  KEY idx_coa_type (tenant_id, type),
  CONSTRAINT fk_coa_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gl_transactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  date DATE NOT NULL,
  description VARCHAR(255) NOT NULL,
  account_code VARCHAR(20) NOT NULL,
  debit_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  credit_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  property_id INT UNSIGNED NULL,
  unit_id INT UNSIGNED NULL,
  lease_id INT UNSIGNED NULL,
  source_type VARCHAR(30) NULL,
  source_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_gl_tenant_date (tenant_id, date),
  KEY idx_gl_account (tenant_id, account_code),
  KEY idx_gl_property (property_id, date),
  KEY idx_gl_source (source_type, source_id),
  CONSTRAINT fk_gl_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE owner_statements (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  owner_id INT UNSIGNED NOT NULL,
  period_start_date DATE NOT NULL,
  period_end_date DATE NOT NULL,
  total_income DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_expenses DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  net_income DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  statement_html_path VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_statement_period (owner_id, period_start_date, period_end_date),
  KEY idx_statements_tenant (tenant_id),
  CONSTRAINT fk_statements_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_statements_owner FOREIGN KEY (owner_id) REFERENCES owners (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- NOTIFICATIONS & AUDIT
-- ============================================================================

CREATE TABLE notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  type VARCHAR(50) NOT NULL,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  read_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_notifications_user_read (user_id, is_read),
  KEY idx_notifications_tenant (tenant_id, created_at),
  CONSTRAINT fk_notifications_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE CASCADE,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tenant_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  entity_type VARCHAR(30) NOT NULL,
  entity_id INT UNSIGNED NULL,
  action VARCHAR(30) NOT NULL,
  description TEXT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_activity_tenant_created (tenant_id, created_at),
  KEY idx_activity_entity (entity_type, entity_id),
  KEY idx_activity_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- Demo password for every account: password
-- Seeded dates are relative to the import date so the demo never goes stale.
-- ============================================================================

SET @now = UTC_TIMESTAMP();
SET @m0 = DATE_FORMAT(UTC_DATE(), '%Y-%m-01');
SET @l1_start = DATE_SUB(@m0, INTERVAL 3 MONTH);
SET @l2_start = DATE_SUB(@m0, INTERVAL 1 MONTH);
SET @pw = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

INSERT INTO plans (id, name, price, billing_cycle, max_properties, max_units, max_users, max_storage_bytes, max_maintenance_requests_per_month, features_json, is_active, created_at, updated_at) VALUES
(1, 'Starter', 49.00, 'monthly', 5, 50, 5, 1073741824, 50, '{"tenant_portal":true,"owner_portal":false,"online_payments":true,"advanced_reports":false,"api_access":false}', 1, @now, @now),
(2, 'Professional', 99.00, 'monthly', 25, 250, 15, 5368709120, 250, '{"tenant_portal":true,"owner_portal":true,"online_payments":true,"advanced_reports":true,"api_access":true}', 1, @now, @now),
(3, 'Enterprise', 249.00, 'monthly', 200, 2000, 100, 21474836480, 2000, '{"tenant_portal":true,"owner_portal":true,"online_payments":true,"advanced_reports":true,"api_access":true}', 1, @now, @now);

INSERT INTO platform_settings (setting_key, setting_value, updated_at) VALUES
('trial_days', '14', @now),
('support_email', 'support@splashproperty.example', @now);

INSERT INTO tenants (id, company_name, contact_name, email, phone, address, timezone, default_currency, is_active, created_at, updated_at) VALUES
(1, 'Demo Property Management', 'Dana Admin', 'admin@demo.com', '+1-555-0100', '1 Demo Plaza, New York, NY', 'America/New_York', 'USD', 1, @now, @now);

INSERT INTO tenant_subscriptions (tenant_id, plan_id, status, start_date, renewal_date, created_at, updated_at) VALUES
(1, 2, 'active', DATE_SUB(@m0, INTERVAL 6 MONTH), DATE_ADD(@m0, INTERVAL 1 MONTH), @now, @now);

INSERT INTO tenant_usage (tenant_id, updated_at) VALUES (1, @now);

INSERT INTO saas_invoices (id, tenant_id, subscription_id, amount, currency, due_date, status, description, created_at, updated_at) VALUES
(1, 1, 1, 99.00, 'USD', DATE_SUB(@m0, INTERVAL 1 MONTH), 'paid', 'Professional plan - previous month', @now, @now),
(2, 1, 1, 99.00, 'USD', DATE_ADD(@m0, INTERVAL 14 DAY), 'unpaid', 'Professional plan - current month', @now, @now);

INSERT INTO saas_payments (tenant_id, invoice_id, amount, currency, method, transaction_reference, paid_at, created_at) VALUES
(1, 1, 99.00, 'USD', 'online', 'TXN-SEED-SAAS-1', DATE_SUB(@now, INTERVAL 1 MONTH), @now);

INSERT INTO users (id, tenant_id, name, email, password, role, phone, is_active, created_at, updated_at) VALUES
(1, NULL, 'Platform Admin', 'platform@splash.com', @pw, 'platform_admin', '+1-555-0101', 1, @now, @now),
(2, 1, 'Dana Admin', 'admin@demo.com', @pw, 'tenant_admin', '+1-555-0102', 1, @now, @now),
(3, 1, 'Morgan Manager', 'manager@demo.com', @pw, 'property_manager', '+1-555-0103', 1, @now, @now),
(4, 1, 'Avery Accountant', 'accountant@demo.com', @pw, 'accountant', '+1-555-0104', 1, @now, @now),
(5, 1, 'Sam Maintenance', 'maintenance@demo.com', @pw, 'maintenance_staff', '+1-555-0105', 1, @now, @now),
(6, 1, 'Jane Smith', 'tenant@demo.com', @pw, 'tenant_user', '+1-555-0106', 1, @now, @now),
(7, 1, 'Oliver Owner', 'owner@demo.com', @pw, 'owner_user', '+1-555-0107', 1, @now, @now);

INSERT INTO tenant_api_keys (tenant_id, api_key, key_prefix, label, is_active, created_at) VALUES
(1, SHA2('demo_api_key_12345', 256), 'demo_api', 'Demo API Key', 1, @now);

INSERT INTO chart_of_accounts (tenant_id, code, name, type, is_active, created_at, updated_at) VALUES
(1, '1000', 'Cash', 'asset', 1, @now, @now),
(1, '1100', 'Accounts Receivable', 'asset', 1, @now, @now),
(1, '2000', 'Security Deposits Held', 'liability', 1, @now, @now),
(1, '2100', 'Accounts Payable', 'liability', 1, @now, @now),
(1, '3000', 'Owner Equity', 'equity', 1, @now, @now),
(1, '4000', 'Rental Income', 'income', 1, @now, @now),
(1, '4100', 'Late Fee Income', 'income', 1, @now, @now),
(1, '4200', 'Other Income', 'income', 1, @now, @now),
(1, '5000', 'Repairs & Maintenance', 'expense', 1, @now, @now),
(1, '5100', 'Management Fees', 'expense', 1, @now, @now);

INSERT INTO owners (id, tenant_id, name, type, email, phone, address, tax_id, management_fee_percent, portal_user_id, created_at, updated_at) VALUES
(1, 1, 'ABC Real Estate Holdings', 'company', 'owner@demo.com', '+1-555-0200', '789 Investment Blvd, New York, NY', '12-3456789', 8.00, 7, @now, @now);

INSERT INTO properties (id, tenant_id, name, code, type, address_line1, city, state, postal_code, country, timezone, manager_user_id, owner_entity_id, is_active, created_at, updated_at) VALUES
(1, 1, 'Sunset Apartments', 'SUN', 'residential', '123 Main Street', 'New York', 'NY', '10001', 'USA', 'America/New_York', 3, 1, 1, @now, @now),
(2, 1, 'Downtown Office Plaza', 'DOP', 'commercial', '456 Business Ave', 'New York', 'NY', '10002', 'USA', 'America/New_York', NULL, 1, 1, @now, @now);

INSERT INTO owner_properties (tenant_id, owner_id, property_id, ownership_percentage, created_at) VALUES
(1, 1, 1, 100.00, @now),
(1, 1, 2, 100.00, @now);

INSERT INTO buildings (id, tenant_id, property_id, name, code, floors_count, created_at, updated_at) VALUES
(1, 1, 1, 'Building A', 'A', 3, @now, @now);

INSERT INTO units (id, tenant_id, property_id, building_id, unit_number, unit_type, bedrooms, bathrooms, area_sq_m, floor, status, market_rent_amount, market_rent_currency, is_active, created_at, updated_at) VALUES
(1, 1, 1, 1, 'A-101', 'apartment', 2, 1.0, 75.50, 1, 'occupied', 1500.00, 'USD', 1, @now, @now),
(2, 1, 1, 1, 'A-102', 'apartment', 2, 1.0, 75.50, 1, 'vacant', 1500.00, 'USD', 1, @now, @now),
(3, 1, 1, 1, 'A-201', 'apartment', 3, 2.0, 95.00, 2, 'reserved', 2000.00, 'USD', 1, @now, @now),
(4, 1, 2, NULL, '100', 'office', 0, 1.0, 150.00, 1, 'occupied', 3500.00, 'USD', 1, @now, @now),
(5, 1, 2, NULL, 'P-01', 'parking', 0, 0.0, 12.00, -1, 'vacant', 150.00, 'USD', 1, @now, @now);

INSERT INTO tenant_renters (id, tenant_id, primary_contact_name, email, phone, national_id_or_passport, address, tenant_portal_user_id, created_at, updated_at) VALUES
(1, 1, 'Jane Smith', 'tenant@demo.com', '+1-555-0300', 'P1234567', '123 Main Street, Apt A-101, New York, NY', 6, @now, @now),
(2, 1, 'Acme Consulting LLC', 'billing@acme.example', '+1-555-0301', NULL, '456 Business Ave, Suite 100, New York, NY', NULL, @now, @now);

INSERT INTO tenant_contacts (tenant_id, tenant_renter_id, name, email, phone, relationship, created_at, updated_at) VALUES
(1, 1, 'John Smith', 'john.smith@example.com', '+1-555-0310', 'Spouse', @now, @now);

INSERT INTO leases (id, tenant_id, property_id, unit_id, tenant_renter_id, lease_number, start_date, end_date, rent_amount, rent_currency, rent_frequency, deposit_amount, deposit_currency, billing_day_of_month, status, late_fee_type, late_fee_value, created_at, updated_at) VALUES
(1, 1, 1, 1, 1, 'LSE-000001', @l1_start, DATE_SUB(DATE_ADD(@l1_start, INTERVAL 12 MONTH), INTERVAL 1 DAY), 1500.00, 'USD', 'monthly', 1500.00, 'USD', 1, 'active', 'fixed', 50.00, @now, @now),
(2, 1, 2, 4, 2, 'LSE-000002', @l2_start, DATE_SUB(DATE_ADD(@l2_start, INTERVAL 12 MONTH), INTERVAL 1 DAY), 3500.00, 'USD', 'monthly', 7000.00, 'USD', 1, 'active', 'percentage', 5.00, @now, @now);

INSERT INTO lease_deposits (tenant_id, lease_id, amount, currency, received_date, status, created_at, updated_at) VALUES
(1, 1, 1500.00, 'USD', @l1_start, 'held', @now, @now),
(1, 2, 7000.00, 'USD', @l2_start, 'held', @now, @now);

-- 12 monthly schedule rows per lease
INSERT INTO rent_schedules (tenant_id, lease_id, period_start_date, period_end_date, due_date, amount_due, currency, status, created_at, updated_at)
SELECT 1, l.id,
       DATE_ADD(l.start_date, INTERVAL n.n MONTH),
       DATE_SUB(DATE_ADD(l.start_date, INTERVAL n.n + 1 MONTH), INTERVAL 1 DAY),
       DATE_ADD(l.start_date, INTERVAL n.n MONTH),
       l.rent_amount, l.rent_currency, 'pending', @now, @now
FROM leases l
CROSS JOIN (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
            UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11) n;

-- Invoices for every schedule already due
INSERT INTO invoices (tenant_id, lease_id, rent_schedule_id, property_id, unit_id, tenant_renter_id, invoice_number, issue_date, due_date, total_amount, amount_paid, currency, status, created_at, updated_at)
SELECT 1, l.id, rs.id, l.property_id, l.unit_id, l.tenant_renter_id,
       CONCAT('INV-', LPAD(rs.id, 6, '0')), DATE_SUB(rs.due_date, INTERVAL 5 DAY), rs.due_date,
       rs.amount_due, 0.00, rs.currency, 'issued', @now, @now
FROM rent_schedules rs JOIN leases l ON l.id = rs.lease_id
WHERE rs.due_date <= @m0;

INSERT INTO invoice_items (tenant_id, invoice_id, description, amount, currency, account_code, created_at, updated_at)
SELECT 1, i.id, CONCAT('Rent ', DATE_FORMAT(rs.period_start_date, '%b %Y')), i.total_amount, i.currency, '4000', @now, @now
FROM invoices i JOIN rent_schedules rs ON rs.id = i.rent_schedule_id;

-- Lease 1: first two months paid in full, third partially (500); lease 2: nothing paid (gives aging data)
INSERT INTO payments_lease (tenant_id, lease_id, property_id, unit_id, tenant_renter_id, invoice_id, payment_date, amount, currency, method, reference_number, created_at, updated_at)
SELECT 1, i.lease_id, i.property_id, i.unit_id, i.tenant_renter_id, i.id, DATE_ADD(i.due_date, INTERVAL 2 DAY),
       CASE WHEN i.due_date < DATE_SUB(@m0, INTERVAL 1 MONTH) THEN i.total_amount ELSE 500.00 END,
       i.currency, CASE WHEN i.due_date = @l1_start THEN 'bank_transfer' ELSE 'online' END,
       CONCAT('SEED-', i.id), @now, @now
FROM invoices i
WHERE i.lease_id = 1 AND i.due_date <= DATE_SUB(@m0, INTERVAL 1 MONTH);

INSERT INTO payment_applications (tenant_id, payment_id, invoice_id, amount_applied, created_at)
SELECT 1, p.id, p.invoice_id, p.amount, @now FROM payments_lease p;

UPDATE invoices i JOIN (SELECT invoice_id, SUM(amount_applied) paid FROM payment_applications GROUP BY invoice_id) pa ON pa.invoice_id = i.id
SET i.amount_paid = pa.paid,
    i.status = CASE WHEN pa.paid >= i.total_amount THEN 'paid' ELSE 'partially_paid' END;

UPDATE rent_schedules rs JOIN invoices i ON i.rent_schedule_id = rs.id
SET rs.status = CASE i.status WHEN 'paid' THEN 'paid' WHEN 'partially_paid' THEN 'partially_paid'
                              ELSE IF(rs.due_date < UTC_DATE(), 'overdue', 'pending') END;

-- General ledger: invoice = Dr AR / Cr Rental Income, payment = Dr Cash / Cr AR, deposit = Dr Cash / Cr Deposits Held
INSERT INTO gl_transactions (tenant_id, date, description, account_code, debit_amount, credit_amount, property_id, unit_id, lease_id, source_type, source_id, created_at, updated_at)
SELECT 1, i.issue_date, CONCAT('Invoice ', i.invoice_number), '1100', i.total_amount, 0, i.property_id, i.unit_id, i.lease_id, 'invoice', i.id, @now, @now FROM invoices i
UNION ALL
SELECT 1, i.issue_date, CONCAT('Invoice ', i.invoice_number), '4000', 0, i.total_amount, i.property_id, i.unit_id, i.lease_id, 'invoice', i.id, @now, @now FROM invoices i
UNION ALL
SELECT 1, p.payment_date, CONCAT('Payment ', p.reference_number), '1000', p.amount, 0, p.property_id, p.unit_id, p.lease_id, 'payment', p.id, @now, @now FROM payments_lease p
UNION ALL
SELECT 1, p.payment_date, CONCAT('Payment ', p.reference_number), '1100', 0, p.amount, p.property_id, p.unit_id, p.lease_id, 'payment', p.id, @now, @now FROM payments_lease p
UNION ALL
SELECT 1, d.received_date, 'Security deposit received', '1000', d.amount, 0, l.property_id, l.unit_id, l.id, 'deposit', d.id, @now, @now FROM lease_deposits d JOIN leases l ON l.id = d.lease_id
UNION ALL
SELECT 1, d.received_date, 'Security deposit received', '2000', 0, d.amount, l.property_id, l.unit_id, l.id, 'deposit', d.id, @now, @now FROM lease_deposits d JOIN leases l ON l.id = d.lease_id;

INSERT INTO vendors (id, tenant_id, name, contact_name, email, phone, address, vendor_type, created_at, updated_at) VALUES
(1, 1, 'Quick Fix Plumbing', 'Mike Johnson', 'mike@quickfix.example', '+1-555-0400', '22 Pipe St, New York, NY', 'plumbing', @now, @now),
(2, 1, 'Bright Spark Electric', 'Lena Ortiz', 'lena@brightspark.example', '+1-555-0401', '9 Volt Ave, New York, NY', 'electrical', @now, @now);

INSERT INTO maintenance_requests (id, tenant_id, property_id, unit_id, lease_id, tenant_renter_id, category, priority, title, description, status, requested_by_user_id, requested_via, created_at, updated_at, closed_at) VALUES
(1, 1, 1, 1, 1, 1, 'plumbing', 'normal', 'Leaky kitchen faucet', 'The kitchen faucet has been dripping constantly for a week.', 'assigned', 6, 'tenant_portal', DATE_SUB(@now, INTERVAL 3 DAY), @now, NULL),
(2, 1, 2, 4, 2, 2, 'electrical', 'high', 'Flickering office lights', 'Overhead lights in the main office flicker throughout the day.', 'completed', 2, 'phone', DATE_SUB(@now, INTERVAL 20 DAY), @now, NULL),
(3, 1, 1, NULL, NULL, NULL, 'general', 'low', 'Repaint lobby', 'Lobby walls need a fresh coat of paint.', 'new', 3, 'internal', DATE_SUB(@now, INTERVAL 1 DAY), @now, NULL);

INSERT INTO maintenance_comments (tenant_id, maintenance_request_id, user_id, comment, is_internal, created_at, updated_at) VALUES
(1, 1, 3, 'Plumber scheduled. We will confirm the visit time by email.', 0, DATE_SUB(@now, INTERVAL 2 DAY), @now),
(1, 1, 3, 'Vendor quoted $180 including parts.', 1, DATE_SUB(@now, INTERVAL 2 DAY), @now);

INSERT INTO work_orders (id, tenant_id, maintenance_request_id, vendor_id, assigned_to_user_id, scheduled_date, completed_date, labor_cost, materials_cost, total_cost, currency, status, notes, created_at, updated_at) VALUES
(1, 1, 1, 1, 5, DATE_ADD(UTC_DATE(), INTERVAL 2 DAY), NULL, 120.00, 60.00, 180.00, 'USD', 'open', 'Replace cartridge', @now, @now),
(2, 1, 2, 2, 5, DATE_SUB(UTC_DATE(), INTERVAL 15 DAY), DATE_SUB(UTC_DATE(), INTERVAL 14 DAY), 250.00, 85.00, 335.00, 'USD', 'completed', 'Replaced two ballasts', @now, @now);

INSERT INTO gl_transactions (tenant_id, date, description, account_code, debit_amount, credit_amount, property_id, unit_id, lease_id, source_type, source_id, created_at, updated_at)
SELECT 1, w.completed_date, CONCAT('Work order #', w.id), '5000', w.total_cost, 0, m.property_id, m.unit_id, m.lease_id, 'work_order', w.id, @now, @now
FROM work_orders w JOIN maintenance_requests m ON m.id = w.maintenance_request_id WHERE w.status = 'completed'
UNION ALL
SELECT 1, w.completed_date, CONCAT('Work order #', w.id), '2100', 0, w.total_cost, m.property_id, m.unit_id, m.lease_id, 'work_order', w.id, @now, @now
FROM work_orders w JOIN maintenance_requests m ON m.id = w.maintenance_request_id WHERE w.status = 'completed';

INSERT INTO notifications (tenant_id, user_id, type, title, message, is_read, created_at) VALUES
(1, 2, 'maintenance_new', 'New maintenance request', 'Leaky kitchen faucet (Sunset Apartments A-101)', 0, @now),
(1, 6, 'maintenance_updated', 'Maintenance request updated', 'Your request "Leaky kitchen faucet" is now assigned.', 0, @now);

UPDATE tenant_usage SET
  properties_count = (SELECT COUNT(*) FROM properties WHERE tenant_id = 1),
  units_count = (SELECT COUNT(*) FROM units WHERE tenant_id = 1),
  active_leases_count = (SELECT COUNT(*) FROM leases WHERE tenant_id = 1 AND status = 'active'),
  maintenance_requests_this_month = (SELECT COUNT(*) FROM maintenance_requests WHERE tenant_id = 1 AND created_at >= @m0),
  updated_at = @now
WHERE tenant_id = 1;
