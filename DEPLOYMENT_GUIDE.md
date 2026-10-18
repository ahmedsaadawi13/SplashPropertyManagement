# SplashProperty – Code Review, Testing Checklist & Deployment Guide

## 1. Code review

### What the review of the first version found (and how it was fixed)

The first commit described itself as complete and production-ready. It wasn't. This list is kept so reviewers know what changed.

| Area | Problem | Fix |
|---|---|---|
| Runtime | Dashboard, tenant portal and API crashed: controllers used an undefined `$this->db`. 11+ views were referenced but missing. | Base `Controller` exposes `$this->db`. Every route now has a view, and a crawler checked every page for every role. |
| Schema | Renter tables reused the name `tenants`, and several tables declared `tenant_id` twice. Queries joined the SaaS `tenants` table instead of renters. | Renters live in `tenant_renters` (`tenant_renter_id`). SaaS billing moved to `saas_invoices`/`saas_payments`. All joins were corrected and foreign keys added. |
| Tenant isolation | `Model` skipped the tenant filter for `users`, so any tenant could read any user. A missing tenant context silently queried all tenants. | Only `tenants` and `plans` are global. Scoped queries without a tenant context throw. Covered by tests. |
| IDOR | Unit, property, renter, vendor and manager IDs from forms and the API were trusted. The tenant portal could pay or comment on other renters' records, and it overwrote the company `tenant_id` with the renter ID. | Every foreign ID is checked against the current tenant (and property scope / renter ownership) before use. Portal lookups are pinned to the logged-in renter. |
| Auth | Login throttling was stored in the session, so dropping the cookie bypassed it. Unknown users answered faster than wrong passwords. Deactivated users and suspended tenants kept their sessions. Logout ran on GET. | Throttling uses the `login_attempts` table (per email and per IP). Unknown emails are checked against a dummy hash. The user and tenant are re-validated on every request. Logout requires POST with CSRF. |
| API | API calls wrote `tenant_id` into the caller's session, so a browser session could switch tenants. No rate limit. `TenantApiKey::generate()` lost the plaintext key. | The API is stateless (no session started) and acts through `Auth::actAsTenant()`. There is a per-tenant per-minute limit (429 + `Retry-After`) and feature/read-only checks. Keys are shown once and stored as SHA-256. |
| Uploads | The client-supplied file extension was kept (e.g. `.php`). The tenant came from the session. No storage quota. | Extension is derived from the MIME type detected by `finfo`, names are random, files live outside the web root, and paths are checked with `realpath`. Downloads are permission-checked and sent with `nosniff` (only images inline). Storage is counted against the plan. |
| Money | `PaymentHelper::recordPayment()` inserted `tenant_id` twice (SQL error). Negative payments and overpayment were accepted. The lease balance double-counted (JOIN fan-out). bcmath was required but not listed. | Payments run in one transaction with the invoice row locked (`FOR UPDATE`), amount and balance are validated, and the schedule and ledger are updated. Balances come from single aggregates. Money math uses integer cents. |
| Dates | Calendar dates (due dates) were "converted" UTC→local and shifted a day back in US timezones. Jan 31 + 1 month overflowed to March. | DATE columns are never shifted, and DATETIME is converted to the tenant timezone. Month arithmetic clamps to month end. |
| PHP 7.0 | `array_key_first()` (7.3+) was used in validation. | Removed. The code was scanned with PHPCompatibility for `testVersion 7.0-`. |
| Missing features | No invoice generation, invoice/payment UI, maintenance UI, work orders, reports, owner portal, platform admin, user management, API key UI, read-only mode, quotas for units/users/maintenance, ledger postings, cron jobs, or 5 of the 7 tests. | Implemented (see README). |

### Security considerations (current state)

- **Passwords**: `password_hash()`/`password_verify()` with transparent rehash. Policy: at least 8 characters with letters and digits.
- **Sessions**: HttpOnly, SameSite=Lax, Secure when `BASE_URL` is https, strict mode, ID regenerated on login and password change. A per-session CSRF token is rotated at login.
- **CSRF**: every POST route checks the token (`guardPost()`); a failure returns 419. Logout is POST-only.
- **SQL**: PDO with native prepared statements (`ATTR_EMULATE_PREPARES=false`). Column names in `Model` are whitelisted by `$fillable` and validated identifiers. `ORDER BY` values are validated.
- **XSS**: all output goes through `View::escape()`. The CSP is `default-src 'self'` with no inline scripts or styles. Owner statements are standalone HTML files served with `default-src 'none'`.
- **Clickjacking and sniffing**: `X-Frame-Options: SAMEORIGIN`, `frame-ancestors 'self'`, `X-Content-Type-Options: nosniff`.
- **RBAC**: `requireRole()` on every action. Property managers are scoped to their own properties, maintenance staff to their own work orders, and portal users to their own renter or owner record.
- **Read-only mode**: `guardPost()` blocks writes for inactive subscriptions (billing excepted). The API returns 402 for writes.
- **CSV injection**: exported values that start with `= + - @` are prefixed with `'`.
- **Open redirect**: `Response::redirect()` only accepts internal paths.
- **Audit**: `activity_logs` records the user, IP and user agent for logins, logouts, CRUD and status changes.
- **Card data**: the simulated gateway logs only the last 4 digits. A real integration should tokenize client-side so card numbers never reach the server (PCI SAQ-A).

**Known limitations and recommended next steps**

- No password-reset email flow and no 2FA. Add a signed, expiring reset token table and TOTP for staff.
- Portal accounts are created with a random temporary password sent by (simulated) email. Force a change on first login.
- The fixed-window rate limiter is in MySQL. At scale, move it to Redis.
- Owner statements are HTML (print to PDF in the browser). Add a PDF renderer (e.g. wkhtmltopdf or Dompdf) if true PDFs are required.

### Database indexing & performance

- Every table is InnoDB/utf8mb4 with `tenant_id` indexed. Composite indexes lead with `tenant_id` where queries filter by tenant plus status or date: `invoices (tenant_id, status, due_date)`, `rent_schedules (tenant_id, due_date)`, `leases (tenant_id, status)`, `maintenance_requests (tenant_id, status)` and `(tenant_id, created_at)`, `gl_transactions (tenant_id, date)`, `activity_logs (tenant_id, created_at)`.
- Uniqueness enforces business rules: `rent_schedules (lease_id, period_start_date)`, `invoices (rent_schedule_id)` (no double billing), `invoices (late_fee_for_invoice_id)` (one late fee per invoice), `invoices (tenant_id, invoice_number)`, `units (property_id, unit_number)`, `users (email)`.
- `invoices.amount_paid` is maintained transactionally, so balances and aging never need to join payments.
- Lists are paginated; dashboards and reports use aggregate queries rather than looping in PHP.
- Archive or partition `activity_logs`, `gl_transactions` and `notifications` by date once they grow large.

### Scalability suggestions

- **Queues**: move invoice generation, late fees, owner statements, report exports and email/SMS sending to a queue (Redis, Beanstalkd, SQS) with worker processes. The cron scripts already isolate work per tenant, so they map directly to one job per tenant.
- **Read replicas**: send report and dashboard queries to a replica (add a second PDO connection in `Database`) and keep writes and payment transactions on the primary.
- **Sessions and cache**: store sessions in Redis so web nodes are stateless behind a load balancer. Cache plan and subscription lookups.
- **Files**: move `storage/uploads` to S3-compatible object storage behind the same `FileUploadHelper` interface and serve downloads through short-lived signed URLs.
- **Sharding**: every query is already keyed by `tenant_id`, so large tenants can move to dedicated databases with a tenant→DSN map resolved at login or API-key lookup.

### Real payment gateways and messaging

- **Payments**: implement `PaymentHelper::processOnlinePayment()` with Stripe PaymentIntents (or Adyen/Braintree), passing a client-side token instead of a card number. Store the gateway charge ID in `reference_number`, verify webhooks with the signing secret, and make the webhook handler idempotent on the charge ID. Use Stripe Billing for SaaS subscriptions and map its webhooks to `tenant_subscriptions.status`.
- **Email**: replace `NotificationHelper::sendEmail()` with SMTP (PHPMailer) or an API (SES, SendGrid, Postmark). Add SPF, DKIM and DMARC.
- **SMS**: replace `sendSms()` with Twilio or MessageBird and respect opt-out keywords.

---

## 2. Testing checklist

Automated: `php tests/run_all.php` (7 files). Manual checks below.

**Authentication & roles**
- [ ] Each demo account logs in and lands on its home (platform → `/platform`, staff → `/dashboard`, portals → their dashboards).
- [ ] Wrong password and unknown email show the same message. The 6th attempt within 15 minutes is locked even with the right password.
- [ ] Deactivated users and users of suspended tenants are logged out on their next request.
- [ ] Each role gets 403 or 404 on pages outside its scope (e.g. manager on `/properties/2`, maintenance on `/invoices`).

**Tenant isolation**
- [ ] Register a second company. It sees none of the demo data, and demo record IDs in URLs return 404.
- [ ] The second company's API key can't read demo properties or leases.

**Properties & units**
- [ ] Create, edit and delete properties and units, and add and remove buildings.
- [ ] Duplicate unit numbers in a property are rejected. "Occupied" can't be set manually.
- [ ] A property or unit with lease history can't be deleted.

**Lease lifecycle**
- [ ] Create a draft, edit it, then activate it: the unit becomes occupied, 12 schedule rows exist, the deposit is held, and any rent due now is invoiced.
- [ ] Activating a second lease on the same unit fails.
- [ ] Terminate: future uninvoiced rows are written off and the unit is vacant. Refund the deposit.
- [ ] Set an active lease's end date in the past and run `send_reminders.php`: the lease expires.

**Rent schedule & invoices**
- [ ] Invoices → Run billing now issues upcoming rent; running it again creates nothing new.
- [ ] An overdue invoice gets exactly one late-fee invoice.
- [ ] A manual invoice with several lines: total = sum of lines. Draft → issue → cancel reverses the ledger.

**Payments & ledger**
- [ ] A partial payment gives `partially_paid`; the remainder gives `paid`. Overpayment and negative amounts are rejected.
- [ ] `SELECT SUM(debit_amount)-SUM(credit_amount) FROM gl_transactions` = 0. AR (account 1100) = open invoice balances = the aged receivables total.

**Maintenance**
- [ ] Create a request (staff and portal). Add a work order assigned to maintenance staff, who sees it on their dashboard.
- [ ] Internal notes are invisible in the portal. Completing a work order posts its cost once.
- [ ] Reaching the plan's monthly request limit blocks new requests.

**Tenant portal**
- [ ] Shows only the tenant's own leases, invoices and requests. Pays an invoice (4242… works, …0002 declines) and gets a receipt.
- [ ] Downloads lease documents. Changing IDs in URLs to other records returns 404.

**Owner portal**
- [ ] Shows only linked properties. Month figures match Reports → Owner statements. Generated statements open and download.

**File uploads**
- [ ] Images and PDF upload. `.php` and other disallowed types are rejected. Stored names are random with MIME-based extensions.
- [ ] Downloads require login plus permission for that record. `storage/` isn't reachable over HTTP. Storage usage increases.

**API**
- [ ] Missing or invalid key → 401. Bad JSON → 400. Validation → 422. Foreign records → 404. Unit conflict → 409.
- [ ] More than `API_RATE_LIMIT_PER_MINUTE` calls → 429. `api_calls_this_month` increases.

**Subscriptions & quotas**
- [ ] Past due, canceled or expired trial → read-only banner, and writes are redirected to billing. Paying all SaaS invoices reactivates the subscription.
- [ ] Plan limits on properties, units, staff users and maintenance requests per month are enforced. Feature flags (owner portal, API, online payments, tenant portal) are respected.

---

## 3. GitHub commands

```bash
git init
git add .
git commit -m "Initial commit"
git branch -M main
gh repo create splash-property --public --source=. --remote=origin
git push -u origin main
```

`.env` and the contents of `storage/` are ignored by `.gitignore`.

---

## 4. Deployment guide

### Server packages (Ubuntu 22.04/24.04 example)

```bash
sudo apt update
sudo apt install -y apache2 mariadb-server php php-mysql php-mbstring php-xml libapache2-mod-php
# Nginx alternative: nginx php-fpm php-mysql php-mbstring
php -m | grep -E 'pdo_mysql|mbstring|json|fileinfo|openssl'
```

Required PHP extensions: **pdo_mysql, mbstring, json, fileinfo, openssl**. No Composer packages are needed.

### Code and configuration

```bash
sudo git clone <repo-url> /var/www/splashproperty
cd /var/www/splashproperty
sudo cp .env.example .env
sudo nano .env      # APP_ENV=production, APP_DEBUG=false, BASE_URL=https://your-domain, DB_*
sudo chown -R root:www-data /var/www/splashproperty
sudo chown -R www-data:www-data storage
sudo find storage -type d -exec chmod 750 {} \; && sudo find storage -type f -exec chmod 640 {} \;
sudo chmod 640 .env
```

### MySQL database and user

```sql
CREATE DATABASE splashproperty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'splashproperty'@'localhost' IDENTIFIED BY 'a-long-random-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON splashproperty.* TO 'splashproperty'@'localhost';
FLUSH PRIVILEGES;
```

```bash
# database.sql drops and recreates tables: run it with an admin account, once.
sudo mysql splashproperty < database.sql
```

Before going live, remove the demo company and create your platform admin:

```sql
DELETE FROM tenants WHERE id = 1;            -- cascades to all demo data
UPDATE users SET email = 'you@your-domain', password = '<output of php -r "echo password_hash(\'NEW-PASSWORD\', PASSWORD_DEFAULT);">'
WHERE role = 'platform_admin';
```

### Apache virtual host

```apache
<VirtualHost *:443>
    ServerName app.your-domain.com
    DocumentRoot /var/www/splashproperty/public

    <Directory /var/www/splashproperty/public>
        AllowOverride All
        Require all granted
    </Directory>
    <Directory /var/www/splashproperty>
        Options -Indexes
    </Directory>

    SSLEngine on
    SSLCertificateFile    /etc/letsencrypt/live/app.your-domain.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/app.your-domain.com/privkey.pem
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"

    ErrorLog  ${APACHE_LOG_DIR}/splashproperty_error.log
    CustomLog ${APACHE_LOG_DIR}/splashproperty_access.log combined
</VirtualHost>
```

```bash
sudo a2enmod rewrite headers ssl && sudo systemctl reload apache2
sudo apt install -y certbot python3-certbot-apache && sudo certbot --apache -d app.your-domain.com
```

### Nginx server block

```nginx
server {
    listen 443 ssl http2;
    server_name app.your-domain.com;
    root /var/www/splashproperty/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/app.your-domain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/app.your-domain.com/privkey.pem;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    client_max_body_size 12m;

    location / {
        try_files $uri /index.php?$query_string;
    }
    location ~ ^/index\.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }
    location ~ \.php$ { return 404; }
    location ~ /\. { deny all; }
}
server {
    listen 80;
    server_name app.your-domain.com;
    return 301 https://$host$request_uri;
}
```

### PHP settings (php.ini)

```ini
display_errors = Off
log_errors = On
expose_php = Off
upload_max_filesize = 10M
post_max_size = 12M
session.use_strict_mode = 1
date.timezone = UTC
```

### Cron jobs (`sudo crontab -u www-data -e`)

```cron
# Rent invoices + late fees (nightly)
15 1 * * * /usr/bin/php /var/www/splashproperty/cron/generate_invoices.php >/dev/null 2>&1
# Lease expiry, lease reminders, late notices (daily)
0 8 * * * /usr/bin/php /var/www/splashproperty/cron/send_reminders.php >/dev/null 2>&1
# SaaS renewals and past-due handling (daily)
30 2 * * * /usr/bin/php /var/www/splashproperty/cron/subscription_billing.php >/dev/null 2>&1
# Owner statements for the previous month (1st of month)
0 3 1 * * /usr/bin/php /var/www/splashproperty/cron/generate_owner_statements.php >/dev/null 2>&1
# Reset monthly usage counters (1st of month, just after midnight UTC)
5 0 1 * * /usr/bin/php /var/www/splashproperty/cron/reset_monthly_usage.php >/dev/null 2>&1
```

Each job logs to `storage/logs/cron.log`. Rotate logs with logrotate:

```
/var/www/splashproperty/storage/logs/*.log /var/www/splashproperty/storage/logs/*.txt {
    weekly
    rotate 12
    compress
    missingok
    notifempty
    copytruncate
}
```

### Backups

```bash
mysqldump --single-transaction --routines splashproperty | gzip > /backups/splash-$(date +%F).sql.gz
tar czf /backups/splash-files-$(date +%F).tgz -C /var/www/splashproperty storage/uploads storage/statements
```

Keep backups off-site and test restores regularly.

### Post-deploy checks

```bash
curl -I https://app.your-domain.com/login                # 200, security headers present
curl -I https://app.your-domain.com/../.env              # must not return the file
curl -H "X-API-KEY: wrong" https://app.your-domain.com/api/properties   # 401 JSON
sudo -u www-data php /var/www/splashproperty/cron/generate_invoices.php   # runs without errors
tail -f /var/www/splashproperty/storage/logs/php_errors.log
```
