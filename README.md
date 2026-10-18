# SplashProperty

SplashProperty is a multi-tenant SaaS platform for property management companies, real estate firms, rental agencies and building management departments, in the spirit of Buildium, AppFolio and Propertyware. Each property management company is one **tenant** of the platform and its data is isolated from every other company in a single shared MySQL database.

Plain PHP (7.0 through 8.x) and MySQL, with a small custom MVC framework. No Composer dependencies and no JavaScript framework.

## Features

- **Properties, buildings and units**: residential, commercial and mixed-use properties, optional buildings, and units with status (vacant, occupied, reserved), market rent, photos and floor plans.
- **Owners**: owners linked to properties with ownership percentages and a per-owner management fee.
- **Tenants (renters)**: renter profiles, extra occupants and contacts, and portal access.
- **Leases**: draft → active → terminated or expired. Activation marks the unit occupied, builds the rent schedule (monthly, quarterly or yearly, with a prorated final period) and records the security deposit. Leases can store PDF contracts and other documents.
- **Billing**: rent invoices are generated from the schedule a few days before each due date. You can also create one-off invoices with line items. Invoices can be issued and canceled, and late fees (fixed or percentage) are charged once per overdue invoice.
- **Payments**: cash, check and bank-transfer payments recorded by staff, plus simulated online card payments from the tenant portal. Partial payments, overpayment protection and receipts are included.
- **General ledger**: a simplified double-entry ledger. Invoices, payments, deposits, refunds and completed work orders are posted automatically.
- **Maintenance**: requests from staff, the tenant portal or the API; priorities and statuses; tenant-visible replies and internal notes; attachments; vendors; and work orders with labor and materials costs, assigned to maintenance staff.
- **Tenant portal**: active leases, next payment due, a running ledger, online payment, receipts, contract downloads, and maintenance requests with photos and replies.
- **Owner portal**: owned properties with occupancy, monthly figures and downloadable owner statements.
- **Reports** (all exportable to CSV): rent roll, aged receivables (0–30, 31–60, 61–90, 90+), income and expense per property, occupancy and vacancy, and owner statements.
- **SaaS layer**: plans with limits and feature flags, subscriptions (trialing, active, past_due, canceled), usage tracking, quota enforcement, read-only mode when a subscription lapses, SaaS invoices and payments, and a platform admin console.
- **REST API**: `X-API-KEY` authentication, per-tenant rate limiting and usage counting.
- **Notifications**: in-app notifications, plus simulated email and SMS written to log files.
- **Audit log**: logins, logouts, CRUD on core entities, status changes, invoices and payments.

## Architecture

```
app/
  bootstrap.php          Loads .env, autoloader, error logging (shared by web, cron and tests)
  core/                  Router, Controller, Model, View, Database, Auth, Session, Request, Response, CSRF
  controllers/           One controller per area (properties, leases, invoices, portals, API...)
  models/                Data access + business rules (lease activation, invoicing, ledger, reports)
  helpers/               Validation, Paginator, FileUpload, DateTime, Money, Notification, Payment
  views/                 PHP templates (layouts/, partials/, one folder per area)
config/                  app.php, database.php, routes.php
cron/                    Scheduled jobs (billing, reminders, statements, subscription billing, usage reset)
public/                  Web root: index.php, .htaccess, assets/
storage/uploads/         Uploaded files, outside the web root: {tenant_id}/{units|leases|maintenance}/YYYY/MM/
storage/statements/      Generated owner statements (HTML)
storage/logs/            email_log.txt, sms_log.txt, payments_log.txt, cron.log, php_errors.log
tests/                   CLI test scripts (run_all.php runs everything)
database.sql             Schema, indexes and demo seed data
```

### Multi-tenancy

Every business table has a `tenant_id`. The base `Model` adds `tenant_id = <current tenant>` to every `find/all/count/update/delete` and sets it on every insert. If code runs without a tenant context, the query throws instead of returning all tenants' data. Raw SQL in models always includes the tenant filter explicitly. Controllers also verify that every foreign ID submitted in a form (unit, renter, vendor, manager...) belongs to the current tenant before using it, to prevent IDOR through foreign keys.

> **Naming note.** The spec uses "tenant" both for the SaaS customer and for the renter. In the schema, `tenants` holds SaaS customers and renters live in **`tenant_renters`**, referenced by `tenant_renter_id`. SaaS billing uses `saas_invoices` and `saas_payments`, so it doesn't clash with the rent tables `invoices` and `payments_lease`.

### Roles

| Role | Access |
|---|---|
| `platform_admin` | Platform console: tenants, plans, subscriptions, global settings. Has no tenant data access. |
| `tenant_admin` | Everything in their company: users, properties, owners, leases, finance, settings, API keys, billing. |
| `property_manager` | Properties assigned to them, plus their units, leases, tenants and maintenance. Can view financials for those properties. |
| `accountant` | Invoices, payments, deposits, reports, owner statements, billing. Read-only on properties and leases. |
| `maintenance_staff` | Work orders assigned to them: status, costs, notes, attachments. |
| `tenant_user` | Tenant portal for their own renter profile only. |
| `owner_user` | Owner portal for their own owner profile only. |

## Requirements

- PHP 7.0 – 8.x with `pdo_mysql`, `mbstring`, `json`, `fileinfo` and `openssl` (for `random_bytes`)
- MySQL 5.7+ or MariaDB 10.3+ (InnoDB, utf8mb4)
- Apache 2.4 with `mod_rewrite` (and optionally `mod_headers`), or Nginx with PHP-FPM

## Installation

```bash
git clone <your-repo-url> splashproperty
cd splashproperty
cp .env.example .env            # then edit DB_* and BASE_URL
```

Create the database and a dedicated user:

```sql
CREATE DATABASE splashproperty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'splashproperty'@'localhost' IDENTIFIED BY 'change-me';
GRANT SELECT, INSERT, UPDATE, DELETE ON splashproperty.* TO 'splashproperty'@'localhost';
```

Import the schema and demo data. `database.sql` drops and recreates all tables, so use an account with `CREATE`/`DROP` rights for this step:

```bash
mysql -u root -p splashproperty < database.sql
```

Make storage writable by the web server user:

```bash
chown -R www-data:www-data storage
chmod -R 750 storage
```

Point your virtual host's `DocumentRoot` at `public/` (examples in [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md)). For a quick local run:

```bash
php -S 127.0.0.1:8000 -t public public/index.php   # set BASE_URL=http://127.0.0.1:8000
```

## Demo credentials

All demo accounts use the password **`password`**. Change or delete them before going live. The login page only shows this list when `APP_ENV` is not `production`.

| Role | Email |
|---|---|
| Platform admin | `platform@splash.com` |
| Tenant admin | `admin@demo.com` |
| Property manager | `manager@demo.com` (manages Sunset Apartments only) |
| Accountant | `accountant@demo.com` |
| Maintenance staff | `maintenance@demo.com` |
| Tenant portal | `tenant@demo.com` |
| Owner portal | `owner@demo.com` |

Demo API key: `demo_api_key_12345`. Only its SHA-256 hash is stored.

The seed data uses dates relative to the import date: two active leases, invoices for the last few months (some paid, some partial, some overdue), a work order, ledger entries and notifications. Reports show meaningful numbers right after installation.

## User guide

**Property → units → tenant → lease.**
1. As `tenant_admin`, go to Properties → New property and assign a manager and owner.
2. On the property page, click Add unit. Units start vacant (or reserved) and only become occupied through an active lease.
3. Under Tenants → New tenant, add the renter. On their profile, click Enable portal access to create a login; the temporary password is "emailed" to `storage/logs/email_log.txt`.
4. Under Leases → New lease, pick the unit and tenant and enter the term, rent, frequency, billing day (1–28), deposit and late-fee rule. The lease is saved as a draft.
5. Click Activate lease. The unit becomes occupied, the rent schedule is built, the deposit is recorded (Dr Cash, Cr Deposits Held), and any rent already due is invoiced immediately.

**Rent schedules and invoices.** Each schedule row is one rent period. The billing job (`cron/generate_invoices.php`, or Invoices → Run billing now) issues an invoice for each row due within `INVOICE_LEAD_DAYS`. A unique key on `rent_schedule_id` makes this safe to run repeatedly. Issuing an invoice posts Dr Accounts Receivable, Cr Rental Income. More than 5 days after the due date, a late-fee invoice is created once per overdue rent invoice. One-off charges use Invoices → New invoice with line items and income accounts. Canceling an unpaid invoice reverses its ledger entries.

**Payments.** Accountants record payments on the invoice page. Payments lock the invoice row (`SELECT … FOR UPDATE`), reject amounts that are zero, negative or larger than the balance, update the invoice and schedule status, post Dr Cash, Cr Accounts Receivable, and notify the tenant.

**Maintenance.** Requests come from staff, the tenant portal or the API, and the plan's monthly request limit is enforced. Managers triage them, add work orders (vendor and/or maintenance staff, schedule, costs) and reply to the tenant; internal notes are hidden from tenants. Maintenance staff see only requests with a work order assigned to them. When a work order is completed, its cost is posted to Repairs & Maintenance for that property.

**Tenant portal.** `/portal/tenant/login` (or `/login`). Tenants see their leases and documents, the next amount due, a running ledger, and receipts. They can pay any open invoice (partial payments allowed) and submit or follow maintenance requests. Online payments are simulated: any 12–19 digit card number works, and numbers ending in `0002` are declined.

**Owner portal.** `/portal/owner/login`. Owners see their properties with occupancy, month-to-date and last-month figures, and generated statements. Statements are created monthly by cron or on demand under Reports → Owner statements.

**Reports.** Reports → Rent roll / Aged receivables / Income & expense / Occupancy / Owner statements. Each has filters and an Export CSV button (values that look like spreadsheet formulas are neutralised). Property managers only see their own properties.

**Subscriptions.** The platform admin sets each tenant's plan, status and renewal date, and can suspend a tenant entirely. Past-due or canceled subscriptions, and expired trials, make the tenant read-only except for Billing, where the SaaS invoices can be paid; paying all of them reactivates a past-due subscription. Creating properties, units, staff users or maintenance requests beyond plan limits is blocked with an upgrade message.

## REST API

Send `X-API-KEY: <key>`. Create keys under Settings → API keys (requires a plan with `api_access`). Responses are JSON; errors look like `{"status":"error","message":"...","code":400}`. Every call increments `tenant_usage.api_calls_this_month`, and each tenant is limited to `API_RATE_LIMIT_PER_MINUTE` requests (429 with `Retry-After` when exceeded).

| Method | Path | Notes |
|---|---|---|
| GET | `/api/properties` | Active properties |
| GET | `/api/properties/{id}` | One property |
| GET | `/api/properties/{id}/units` | Units of a property |
| POST | `/api/leases/create` | Creates a renter and a draft lease. Add `"activate": true` to activate immediately. |
| GET | `/api/leases/{id}/balance` | Invoiced, paid, balance and overdue |
| POST | `/api/maintenance/create` | `property_id`, optional `unit_id`, `title`, `description`, `category`, `priority` |

```bash
curl -H "X-API-KEY: demo_api_key_12345" http://localhost/api/properties

curl -X POST -H "X-API-KEY: demo_api_key_12345" -H "Content-Type: application/json" \
  -d '{"property_id":1,"unit_id":2,"tenant":{"name":"John Doe","email":"john@example.com","phone":"+123456"},
       "lease":{"start_date":"2026-11-01","end_date":"2027-10-31","rent_amount":1000,"currency":"USD","billing_day_of_month":1}}' \
  http://localhost/api/leases/create
```

## Scheduled jobs

| Script | When | What |
|---|---|---|
| `cron/generate_invoices.php` | nightly | Issue rent invoices due soon, apply late fees |
| `cron/send_reminders.php` | daily | Expire ended leases; lease start/end reminders; late notices on days 1, 7, 14 and 30 |
| `cron/subscription_billing.php` | daily | Invoice SaaS renewals, mark overdue SaaS invoices, move non-payers and expired trials to past_due |
| `cron/generate_owner_statements.php` | 1st of month | Last month's statement for every owner |
| `cron/reset_monthly_usage.php` | 1st of month | Reset monthly counters, purge old login attempts and rate-limit windows |

The tenant-level jobs use each tenant's timezone to decide what "today" is.

## Tests

```bash
php tests/run_all.php
```

The tests use a separate database (`DB_TEST_DATABASE`, default `<DB_DATABASE>_test`). It is dropped and rebuilt from `database.sql` on every run, so the database user needs `CREATE`/`DROP` on it. `test_api_basic.php` starts PHP's built-in server against that database automatically. The suite covers the schema, tenant isolation, quotas and read-only mode, schedule maths and the lease lifecycle, invoicing, payments, late fees and ledger balance, maintenance and work orders, login throttling and suspension, and the API including rate limiting.

## Extending

**Real payment gateway.** Replace the body of `PaymentHelper::processOnlinePayment()` with a call to your gateway (for example, create and confirm a Stripe PaymentIntent from a client-side token; never send raw card numbers to your server in production). Return the gateway's transaction ID as `transaction_reference`. `payInvoiceOnline()` already wraps the charge and the ledger write in one transaction with the invoice row locked. For asynchronous gateways, record the payment from a signed webhook instead.

**Email and SMS.** Replace `NotificationHelper::sendEmail()` and `sendSms()` with your provider (SMTP via PHPMailer, SES, SendGrid, Twilio...). For volume, put messages on a queue and send them from a worker so web requests never wait on a third-party API.

See [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md) for the code review, testing checklist and production deployment steps.
