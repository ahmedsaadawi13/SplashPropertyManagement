# SplashProperty - Code Review, Testing Checklist & Deployment Guide

## 1. Self Code Review

### Security Considerations

#### ✅ Implemented Security Features

1. **Authentication & Session Management**
   - Password hashing using bcrypt (`password_hash()` with `PASSWORD_DEFAULT`)
   - Session regeneration on login to prevent session fixation
   - Login throttling with 5 attempt limit and 15-minute lockout
   - Secure session configuration needed in production

2. **CSRF Protection**
   - CSRF tokens on all non-GET forms
   - Token validation middleware in core
   - Meta tag support for AJAX requests
   - 1-hour token expiry with automatic regeneration

3. **SQL Injection Prevention**
   - 100% PDO prepared statements throughout the application
   - No string concatenation in SQL queries
   - Parameterized queries in all model operations
   - Type-safe parameter binding

4. **XSS Prevention**
   - All user output escaped using `htmlspecialchars()` via `View::escape()`
   - Content-Type headers set correctly
   - X-Content-Type-Options: nosniff header in .htaccess
   - X-Frame-Options: SAMEORIGIN to prevent clickjacking

5. **Multi-Tenant Isolation**
   - Strict `tenant_id` filtering in all model queries
   - Tenant isolation enforced at model layer
   - Prevents cross-tenant data access (IDOR protection)
   - Automatic tenant_id injection in create operations

6. **Role-Based Access Control**
   - 7 distinct user roles with granular permissions
   - Role checks in controllers before sensitive operations
   - Platform admin separated from tenant operations
   - Portal users restricted to own data

7. **File Upload Security**
   - MIME type validation using `finfo_file()`
   - File size limits enforced
   - Unique filenames to prevent overwrites
   - Directory traversal prevention in FileUploadHelper
   - Per-tenant upload directories for isolation
   - Whitelist of allowed MIME types

8. **API Security**
   - API key authentication (SHA-256 hashed)
   - Per-tenant API keys
   - API usage tracking and quota enforcement
   - Rate limiting foundation in place

#### 🔒 Additional Security Recommendations for Production

1. **HTTP Headers**
   ```apache
   # Add to .htaccess or virtual host config
   Header set Content-Security-Policy "default-src 'self'"
   Header set Strict-Transport-Security "max-age=31536000; includeSubDomains"
   Header set X-Content-Type-Options "nosniff"
   Header set X-Frame-Options "SAMEORIGIN"
   Header set X-XSS-Protection "1; mode=block"
   ```

2. **Session Security**
   ```php
   // In php.ini or .htaccess
   session.cookie_httponly = 1
   session.cookie_secure = 1  // HTTPS only
   session.cookie_samesite = "Strict"
   session.use_strict_mode = 1
   ```

3. **Rate Limiting**
   - Implement IP-based rate limiting for login attempts
   - API rate limiting per tenant (e.g., 1000 requests/hour)
   - Use Redis for distributed rate limiting

4. **Secrets Management**
   - Never commit `.env` to version control
   - Use environment variables in production
   - Rotate API keys periodically
   - Consider using a secrets manager (AWS Secrets Manager, HashiCorp Vault)

5. **Database Security**
   - Create limited MySQL user (not root)
   - Grant only necessary privileges (SELECT, INSERT, UPDATE, DELETE)
   - Enable MySQL SSL connections
   - Regular backups with encryption

6. **Input Validation**
   - Server-side validation is implemented
   - Add client-side validation for better UX
   - Validate file uploads beyond MIME checking
   - Sanitize all user input

### Database Indexing & Performance

#### ✅ Implemented Indexes

All tables include appropriate indexes on:
- Primary keys (`id`)
- Foreign keys (all `tenant_id`, `property_id`, `unit_id`, etc.)
- Status fields frequently used in WHERE clauses
- Date fields used for range queries (`due_date`, `start_date`, `end_date`)
- Composite indexes where needed

#### 📊 Performance Optimization Notes

1. **Query Optimization**
   - Use `EXPLAIN` to analyze slow queries
   - Add covering indexes for frequently joined tables
   - Consider partitioning large tables (activity_logs, gl_transactions)

2. **Caching Strategy**
   ```php
   // Recommended: Add Redis/Memcached for:
   - Session storage
   - Frequently accessed data (user info, tenant settings)
   - API response caching
   - Query result caching
   ```

3. **Database Connection Pooling**
   - Use persistent connections sparingly
   - Implement connection pooling with ProxySQL or MySQL Router
   - Monitor connection limits

4. **Read Replicas**
   - For read-heavy operations (reports, analytics)
   - Route SELECT queries to replicas
   - Master for writes, replicas for reads

### Scalability Suggestions

#### Horizontal Scaling

1. **Application Servers**
   - Stateless design allows multiple app servers
   - Load balancer (HAProxy, Nginx) in front
   - Shared session storage (Redis, Memcached)
   - Sticky sessions not required

2. **Database Scaling**
   ```
   Small Scale (< 1000 tenants):
   - Single MySQL server
   - Regular backups
   - Vertical scaling (more CPU/RAM)

   Medium Scale (1000 - 10,000 tenants):
   - Master-slave replication
   - Read replicas for reports
   - Database connection pooling

   Large Scale (10,000+ tenants):
   - Tenant sharding (separate DB per tenant group)
   - Distributed caching layer
   - Asynchronous job processing
   ```

3. **File Storage**
   - Move uploads to S3/MinIO/Object Storage
   - Update FileUploadHelper to support cloud storage
   - Enable CDN for static assets

4. **Background Jobs**
   - Move heavy operations to queues:
     * Invoice generation
     * Email/SMS notifications
     * Report generation
     * Data exports
   - Use Beanstalkd, RabbitMQ, or Amazon SQS
   - Implement worker processes

#### Vertical Scaling

```
Recommended Server Specs by Tenant Count:

< 100 tenants:
- 2 CPU cores, 4GB RAM
- 50GB SSD storage
- MySQL on same server

100 - 1000 tenants:
- 4 CPU cores, 8GB RAM
- 100GB SSD storage
- Separate database server

1000 - 10,000 tenants:
- 8 CPU cores, 16GB RAM
- 500GB SSD storage
- Database cluster
- Redis/Memcached cluster
- Load balancer

10,000+ tenants:
- Multiple app servers (4+ cores, 16GB each)
- Database sharding
- Dedicated cache cluster
- CDN for assets
- Background job workers
```

### Integration with Real Payment Gateways

#### Stripe Integration Example

```php
// In PaymentHelper.php

public static function processOnlinePayment($leaseId, $amount, $currency, $invoiceId = null, $method = 'online') {
    require_once '/path/to/stripe/init.php';

    \Stripe\Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY']);

    try {
        $charge = \Stripe\Charge::create([
            'amount' => round($amount * 100), // Convert to cents
            'currency' => strtolower($currency),
            'source' => Request::post('stripe_token'),
            'description' => "Rent payment - Lease #$leaseId, Invoice #$invoiceId",
            'metadata' => [
                'lease_id' => $leaseId,
                'invoice_id' => $invoiceId,
                'tenant_id' => Session::get('tenant_id')
            ]
        ]);

        return [
            'success' => true,
            'transaction_reference' => $charge->id,
            'message' => 'Payment processed successfully',
            'charge' => $charge
        ];
    } catch (\Stripe\Exception\CardException $e) {
        error_log("Stripe card error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    } catch (Exception $e) {
        error_log("Stripe error: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Payment processing failed'
        ];
    }
}
```

#### PayPal Integration Example

```php
public static function processPayPalPayment($leaseId, $amount, $currency, $invoiceId = null) {
    $paypalUrl = $_ENV['PAYPAL_MODE'] === 'live'
        ? 'https://api-m.paypal.com'
        : 'https://api-m.sandbox.paypal.com';

    // OAuth token
    $ch = curl_init($paypalUrl . '/v1/oauth2/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $_ENV['PAYPAL_CLIENT_ID'] . ':' . $_ENV['PAYPAL_SECRET']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');

    $response = curl_exec($ch);
    $token = json_decode($response)->access_token;

    // Create payment
    $payment = [
        'intent' => 'CAPTURE',
        'purchase_units' => [[
            'amount' => [
                'currency_code' => $currency,
                'value' => number_format($amount, 2, '.', '')
            ],
            'description' => "Rent payment - Lease #$leaseId"
        ]]
    ];

    // Process payment...
}
```

### Email & SMS Integration

#### SendGrid Email Example

```php
// In NotificationHelper.php

public static function sendEmail($to, $subject, $body, $from = null) {
    require_once '/path/to/sendgrid/sendgrid-php.php';

    $from = new \SendGrid\Mail\From(
        $_ENV['MAIL_FROM'],
        $_ENV['MAIL_FROM_NAME'] ?? 'SplashProperty'
    );
    $to = new \SendGrid\Mail\To($to);
    $content = new \SendGrid\Mail\Content("text/html", $body);

    $mail = new \SendGrid\Mail\Mail($from, $to, $subject, null, $content);

    $sendgrid = new \SendGrid($_ENV['SENDGRID_API_KEY']);

    try {
        $response = $sendgrid->send($mail);
        return $response->statusCode() === 202;
    } catch (Exception $e) {
        error_log("SendGrid error: " . $e->getMessage());
        return false;
    }
}
```

#### Twilio SMS Example

```php
public static function sendSms($to, $message) {
    require_once '/path/to/twilio/autoload.php';

    $sid = $_ENV['TWILIO_SID'];
    $token = $_ENV['TWILIO_TOKEN'];
    $from = $_ENV['TWILIO_FROM'];

    $client = new \Twilio\Rest\Client($sid, $token);

    try {
        $client->messages->create($to, [
            'from' => $from,
            'body' => $message
        ]);
        return true;
    } catch (Exception $e) {
        error_log("Twilio error: " . $e->getMessage());
        return false;
    }
}
```

---

## 2. Testing Checklist

### Authentication & Authorization Tests

- [ ] Login with valid credentials
- [ ] Login with invalid credentials (should fail)
- [ ] Login attempt throttling (5 failed attempts triggers lockout)
- [ ] Logout functionality
- [ ] Session persistence across requests
- [ ] Session expiry after inactivity
- [ ] Password change functionality
- [ ] Each role can only access permitted resources
- [ ] Cross-tenant access prevention (user from tenant A cannot access tenant B data)

### Tenant Isolation Tests

- [ ] Create data as Tenant A
- [ ] Login as Tenant B
- [ ] Verify Tenant B cannot see Tenant A's data
- [ ] Attempt direct access to Tenant A resources via URL manipulation
- [ ] Verify API isolates tenants correctly

### Property & Unit Management

- [ ] Create property (within quota)
- [ ] Create property (exceeding quota should fail)
- [ ] Edit property details
- [ ] Delete property (should cascade or warn about dependencies)
- [ ] Add units to property
- [ ] Mark unit as occupied/vacant
- [ ] Unit status updates when lease is activated

### Lease Lifecycle

- [ ] Create lease in draft status
- [ ] Activate lease:
  * Unit marked as occupied
  * Rent schedule generated correctly
- [ ] Verify rent schedule dates align with frequency (monthly/quarterly/yearly)
- [ ] Terminate lease:
  * Unit marked as vacant
  * Lease status updates
- [ ] Expire lease automatically (requires cron job)

### Financial Operations

- [ ] Generate invoice from rent schedule
- [ ] Create manual invoice
- [ ] Record payment against invoice
- [ ] Verify payment application reduces invoice balance
- [ ] Invoice status changes: issued → partially_paid → paid
- [ ] Multiple payments against single invoice
- [ ] Payment against multiple invoices
- [ ] Late fee calculation (fixed & percentage)
- [ ] Security deposit tracking

### Maintenance Requests

- [ ] Create maintenance request (internal)
- [ ] Create maintenance request (tenant portal)
- [ ] Assign request to staff/vendor
- [ ] Create work order from request
- [ ] Update work order with costs
- [ ] Change request status through workflow
- [ ] Upload attachments to request
- [ ] Email notifications (if configured)

### Tenant Portal

- [ ] Tenant login
- [ ] View active leases
- [ ] View upcoming invoices
- [ ] Make simulated payment
- [ ] Payment recorded correctly in system
- [ ] Submit maintenance request
- [ ] View maintenance request status
- [ ] Download lease documents

### API Tests

- [ ] API authentication with valid key
- [ ] API authentication with invalid key (should fail)
- [ ] GET /api/properties returns tenant-specific data
- [ ] POST /api/leases/create successfully creates lease
- [ ] API respects tenant isolation
- [ ] API usage counted in tenant_usage
- [ ] API rate limiting (if implemented)

### Subscription & Quotas

- [ ] Create tenant with subscription
- [ ] Subscription limits properties correctly
- [ ] Subscription limits units correctly
- [ ] Subscription limits users correctly
- [ ] Attempt to create beyond quota shows error
- [ ] Upgrade subscription increases quotas
- [ ] Downgrade subscription enforces new limits

### Reports

- [ ] Rent roll shows accurate current tenants
- [ ] Aged receivables calculates aging correctly
- [ ] Property income/expense report sums correctly
- [ ] Occupancy report calculates vacancy rate
- [ ] Owner statements show correct income and expenses
- [ ] Export reports to CSV

### File Uploads

- [ ] Upload allowed file types (images, PDF)
- [ ] Upload prohibited file types (should fail)
- [ ] Upload file exceeding size limit (should fail)
- [ ] Files stored in correct tenant directory
- [ ] File download requires authentication
- [ ] Cross-tenant file access prevented
- [ ] Delete file removes from filesystem

### Security Tests

- [ ] CSRF token validation on forms
- [ ] SQL injection attempts fail (try common payloads)
- [ ] XSS attempts are escaped in output
- [ ] Session fixation attacks prevented
- [ ] Password reset flow (if implemented)
- [ ] Brute force protection on login
- [ ] HTTPS redirect (if configured)
- [ ] Secure headers present in responses

### Performance Tests

- [ ] Dashboard loads in < 2 seconds with normal data
- [ ] Property list with 1000+ properties paginates correctly
- [ ] Invoice generation for 100 leases completes reasonably
- [ ] Database queries use indexes (check with EXPLAIN)
- [ ] No N+1 query problems
- [ ] File upload handles 10MB files
- [ ] API responds in < 500ms

---

## 3. Deployment Guide

### Pre-Deployment Checklist

- [ ] All tests passing
- [ ] Database schema finalized
- [ ] Security review completed
- [ ] Environment variables configured
- [ ] SSL certificate obtained
- [ ] Backup strategy in place
- [ ] Monitoring tools configured

### Server Requirements

**Minimum (Small Scale < 100 tenants):**
- 2 CPU cores
- 4GB RAM
- 50GB SSD storage
- Ubuntu 20.04 / CentOS 8 / Debian 11

**Recommended (Medium Scale 100-1000 tenants):**
- 4 CPU cores
- 8GB RAM
- 100GB SSD storage
- Separate database server

### Step-by-Step Production Deployment

#### 1. Server Preparation

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install required packages
sudo apt install -y apache2 mysql-server php7.4 \
  php7.4-mysql php7.4-mbstring php7.4-xml \
  php7.4-curl php7.4-zip php7.4-gd \
  php7.4-bcmath php7.4-json

# Install Composer (optional, for future dependencies)
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install Git
sudo apt install -y git
```

#### 2. Clone & Configure Application

```bash
# Clone repository
cd /var/www
sudo git clone <repository-url> splashproperty
cd splashproperty

# Set ownership
sudo chown -R www-data:www-data /var/www/splashproperty

# Create .env from template
sudo cp .env.example .env
sudo nano .env
```

Configure `.env`:
```env
APP_NAME=SplashProperty
APP_ENV=production
APP_DEBUG=false
BASE_URL=https://yourdomain.com

DB_HOST=localhost
DB_DATABASE=splashproperty_prod
DB_USERNAME=splashproperty_user
DB_PASSWORD=STRONG_PASSWORD_HERE

# Production mail settings
MAIL_FROM=noreply@yourdomain.com
```

#### 3. Database Setup

```bash
# Login to MySQL
sudo mysql -u root -p
```

```sql
-- Create production database
CREATE DATABASE splashproperty_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Create limited user
CREATE USER 'splashproperty_user'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD_HERE';

-- Grant only necessary privileges
GRANT SELECT, INSERT, UPDATE, DELETE ON splashproperty_prod.* TO 'splashproperty_user'@'localhost';

FLUSH PRIVILEGES;
EXIT;
```

```bash
# Import schema
mysql -u splashproperty_user -p splashproperty_prod < database.sql

# IMPORTANT: Delete demo users in production
mysql -u splashproperty_user -p splashproperty_prod <<EOF
DELETE FROM users WHERE email LIKE '%@demo.com';
DELETE FROM users WHERE email = 'platform@splash.com';
-- Create actual admin user with strong password
-- INSERT INTO users ...
EOF
```

#### 4. Configure Apache

Create virtual host:

```bash
sudo nano /etc/apache2/sites-available/splashproperty.conf
```

```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com

    DocumentRoot /var/www/splashproperty/public

    <Directory /var/www/splashproperty/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Logging
    ErrorLog ${APACHE_LOG_DIR}/splashproperty_error.log
    CustomLog ${APACHE_LOG_DIR}/splashproperty_access.log combined

    # Security headers
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-XSS-Protection "1; mode=block"
</VirtualHost>
```

Enable site and modules:

```bash
sudo a2enmod rewrite headers ssl
sudo a2ensite splashproperty.conf
sudo systemctl reload apache2
```

#### 5. SSL Setup with Let's Encrypt

```bash
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d yourdomain.com -d www.yourdomain.com

# Auto-renewal test
sudo certbot renew --dry-run
```

#### 6. Set Permissions

```bash
# Application files
sudo chown -R www-data:www-data /var/www/splashproperty

# Storage directories need write access
sudo chmod -R 775 /var/www/splashproperty/storage
sudo chmod -R 775 /var/www/splashproperty/storage/uploads
sudo chmod -R 775 /var/www/splashproperty/storage/logs

# Protect sensitive files
sudo chmod 600 /var/www/splashproperty/.env
```

#### 7. PHP Configuration

Edit `/etc/php/7.4/apache2/php.ini`:

```ini
# Security
expose_php = Off
display_errors = Off
log_errors = On
error_log = /var/log/php/error.log

# Uploads
upload_max_filesize = 10M
post_max_size = 12M
max_file_uploads = 10

# Session security
session.cookie_httponly = 1
session.cookie_secure = 1
session.cookie_samesite = "Strict"
session.use_strict_mode = 1
session.gc_maxlifetime = 3600

# Memory
memory_limit = 256M
```

Restart Apache:
```bash
sudo systemctl restart apache2
```

#### 8. Setup Cron Jobs

```bash
sudo crontab -e -u www-data
```

Add:
```cron
# Generate rent invoices daily at 1 AM
0 1 * * * /usr/bin/php /var/www/splashproperty/cron/generate_invoices.php >> /var/www/splashproperty/storage/logs/cron.log 2>&1

# Send rent reminders daily at 9 AM
0 9 * * * /usr/bin/php /var/www/splashproperty/cron/send_reminders.php >> /var/www/splashproperty/storage/logs/cron.log 2>&1

# Generate monthly owner statements on 1st at 2 AM
0 2 1 * * /usr/bin/php /var/www/splashproperty/cron/generate_owner_statements.php >> /var/www/splashproperty/storage/logs/cron.log 2>&1

# Reset monthly usage counters on 1st at 3 AM
0 3 1 * * /usr/bin/php /var/www/splashproperty/cron/reset_monthly_usage.php >> /var/www/splashproperty/storage/logs/cron.log 2>&1

# Database backup daily at 2 AM
0 2 * * * /usr/bin/mysqldump -u backup_user -p'password' splashproperty_prod | gzip > /backups/splashproperty_$(date +\%Y\%m\%d).sql.gz 2>> /var/www/splashproperty/storage/logs/backup.log
```

#### 9. Monitoring & Logging

```bash
# Install monitoring tools (optional but recommended)
sudo apt install -y monit

# Configure log rotation
sudo nano /etc/logrotate.d/splashproperty
```

```
/var/www/splashproperty/storage/logs/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
}
```

#### 10. Firewall Configuration

```bash
# UFW firewall
sudo ufw allow 22/tcp    # SSH
sudo ufw allow 80/tcp    # HTTP
sudo ufw allow 443/tcp   # HTTPS
sudo ufw enable
```

#### 11. Database Backups

Create backup script:

```bash
sudo nano /usr/local/bin/backup-splashproperty.sh
```

```bash
#!/bin/bash
BACKUP_DIR="/backups/splashproperty"
DATE=$(date +%Y%m%d_%H%M%S)
DB_NAME="splashproperty_prod"

mkdir -p $BACKUP_DIR

# Database backup
mysqldump -u backup_user -p'password' $DB_NAME | gzip > $BACKUP_DIR/db_$DATE.sql.gz

# Files backup
tar -czf $BACKUP_DIR/files_$DATE.tar.gz /var/www/splashproperty/storage/uploads/

# Keep only last 30 days
find $BACKUP_DIR -type f -mtime +30 -delete

echo "Backup completed: $DATE"
```

```bash
sudo chmod +x /usr/local/bin/backup-splashproperty.sh
```

#### 12. Final Security Hardening

```bash
# Disable directory listing
sudo nano /var/www/splashproperty/public/.htaccess
```

Add:
```apache
Options -Indexes
```

```bash
# Hide server signature
sudo nano /etc/apache2/conf-available/security.conf
```

Set:
```apache
ServerTokens Prod
ServerSignature Off
```

```bash
sudo systemctl reload apache2
```

### Post-Deployment Verification

```bash
# Test database connection
cd /var/www/splashproperty
sudo -u www-data php tests/test_db_connection.php

# Check logs for errors
tail -f storage/logs/*.log
tail -f /var/log/apache2/splashproperty_error.log

# Verify SSL
curl -I https://yourdomain.com

# Test application
# Visit https://yourdomain.com in browser
```

### Monitoring Checklist

- [ ] Application accessible via HTTPS
- [ ] All HTTP traffic redirects to HTTPS
- [ ] Database connections working
- [ ] File uploads functional
- [ ] Email notifications working (if configured)
- [ ] Cron jobs running
- [ ] Backups completing successfully
- [ ] Error logs being written
- [ ] No PHP errors in logs
- [ ] Performance acceptable
- [ ] SSL certificate valid

---

## 4. Maintenance & Support

### Regular Maintenance Tasks

**Daily:**
- Monitor error logs
- Check application availability
- Verify cron job execution

**Weekly:**
- Review activity logs for anomalies
- Check database size and growth
- Verify backup integrity

**Monthly:**
- Update dependencies (if any)
- Review security advisories
- Optimize database (OPTIMIZE TABLE)
- Clean old logs and temporary files

**Quarterly:**
- Security audit
- Performance review
- Capacity planning

### Troubleshooting Common Issues

**Issue: 500 Internal Server Error**
- Check Apache error log: `tail -f /var/log/apache2/splashproperty_error.log`
- Check PHP error log: `tail -f /var/log/php/error.log`
- Verify file permissions on storage directories
- Enable debug mode temporarily: `APP_DEBUG=true` in `.env`

**Issue: Database Connection Failed**
- Verify MySQL is running: `sudo systemctl status mysql`
- Check credentials in `.env`
- Test connection: `mysql -u username -p database_name`
- Check MySQL error log: `sudo tail -f /var/log/mysql/error.log`

**Issue: Routes Not Working (404 on all pages)**
- Verify mod_rewrite enabled: `sudo a2enmod rewrite`
- Check .htaccess in public/ directory exists
- Verify AllowOverride All in virtual host config
- Restart Apache: `sudo systemctl restart apache2`

**Issue: File Uploads Failing**
- Check storage/uploads permissions: `ls -la storage/uploads`
- Verify PHP upload limits in php.ini
- Check available disk space: `df -h`
- Review PHP error logs for specific error

**Issue: Slow Performance**
- Check database query performance with EXPLAIN
- Verify indexes exist on frequently queried columns
- Monitor server resources: `htop`
- Consider adding caching layer (Redis/Memcached)
- Optimize images and static assets

### Upgrading the Application

```bash
# Backup before upgrade
/usr/local/bin/backup-splashproperty.sh

# Pull latest code
cd /var/www/splashproperty
sudo git pull origin main

# Run database migrations (if any)
# mysql -u username -p database < migrations/001_add_feature.sql

# Clear cache (if implemented)
# sudo -u www-data php artisan cache:clear

# Restart web server
sudo systemctl reload apache2

# Verify upgrade
php tests/test_db_connection.php
```

---

**END OF DEPLOYMENT GUIDE**

This comprehensive guide covers all aspects of deploying, securing, and maintaining SplashProperty in a production environment. Follow each step carefully and adapt configurations to your specific requirements.
