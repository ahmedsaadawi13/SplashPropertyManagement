# SplashProperty

A complete multi-tenant SaaS Property Management System built with PHP and MySQL.

## Overview

SplashProperty is a comprehensive real estate property management platform designed for property management companies, real estate firms, rental agencies, and building management departments. It provides a complete solution for managing properties, units, leases, rent collection, maintenance requests, and financial reporting in a multi-tenant architecture.

## Features

### Core Functionality
- **Multi-Tenant Architecture**: Each property management company operates as an isolated tenant with subscription-based access
- **Properties & Units Management**: Manage residential, commercial, and mixed-use properties with detailed unit tracking
- **Lease Management**: Complete lease lifecycle management from draft to termination with automatic rent schedule generation
- **Financial Management**: Invoice generation, payment processing (simulated), rent collection, and ledger tracking
- **Maintenance Requests**: Track and manage maintenance requests with work orders and vendor management
- **Tenant Portal**: Self-service portal for renters to view leases, pay rent, and submit maintenance requests
- **Owner Portal**: Basic portal for property owners to view income/expense statements
- **Reports & Analytics**: Rent roll, aged receivables, occupancy rates, income/expense reports
- **REST API**: Comprehensive API for third-party integrations

### Security Features
- Session-based authentication with password hashing (bcrypt)
- CSRF protection on all forms
- Login throttling and account lockout
- SQL injection prevention via PDO prepared statements
- XSS protection with output escaping
- Role-based access control (7 user roles)
- Strict tenant isolation in multi-tenant architecture

### Technical Highlights
- **PHP Compatibility**: Works with PHP 7.0+ through PHP 8.x
- **Custom MVC Framework**: Lightweight, no external framework dependencies
- **Database**: MySQL 5.7+ with InnoDB storage engine
- **Architecture**: Clean separation of concerns with Models, Views, Controllers
- **Helpers**: Reusable components for validation, pagination, file uploads, date/time, money calculations, notifications, and payments

## Architecture

### Directory Structure

```
├── app/
│   ├── core/              # Framework core (Router, Controller, Model, View, etc.)
│   ├── controllers/       # Application controllers
│   ├── models/           # Data models
│   ├── views/            # View templates
│   └── helpers/          # Helper classes
├── config/               # Configuration files
├── public/               # Public web root
│   ├── index.php        # Application entry point
│   ├── .htaccess        # Apache rewrite rules
│   └── assets/          # CSS, JS, images
├── storage/
│   ├── uploads/         # Uploaded files (organized by tenant)
│   └── logs/            # Application logs
├── tests/               # Test scripts
├── database.sql         # Database schema with seed data
├── .env.example         # Environment configuration template
└── README.md           # This file
```

### User Roles

1. **platform_admin**: SaaS platform administrator
2. **tenant_admin**: Property management company administrator
3. **property_manager**: Manages assigned properties and leases
4. **accountant**: Handles financial operations and reports
5. **maintenance_staff**: Manages work orders and maintenance
6. **tenant_user**: Renter with portal access
7. **owner_user**: Property owner with portal access

## Requirements

- **PHP**: 7.0 or higher (7.x - 8.x compatible)
- **MySQL**: 5.7 or higher
- **Web Server**: Apache 2.4+ (with mod_rewrite) or Nginx
- **PHP Extensions**: PDO, pdo_mysql, mbstring, openssl, json, fileinfo

## Installation

### 1. Clone or Download

```bash
git clone <repository-url> splashproperty
cd splashproperty
```

### 2. Configure Environment

```bash
cp .env.example .env
```

Edit `.env` and configure your database and application settings:

```env
APP_NAME=SplashProperty
APP_ENV=production
APP_DEBUG=false
BASE_URL=http://localhost

DB_HOST=localhost
DB_DATABASE=splashproperty
DB_USERNAME=root
DB_PASSWORD=your_password
```

### 3. Create Database

```bash
mysql -u root -p
```

```sql
CREATE DATABASE splashproperty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

### 4. Import Database Schema

```bash
mysql -u root -p splashproperty < database.sql
```

This will create all tables and insert seed data including demo users.

### 5. Set Permissions

```bash
chmod -R 755 storage/
chmod -R 755 storage/uploads/
chmod -R 755 storage/logs/
```

### 6. Configure Web Server

#### Apache

Point your DocumentRoot to the `public/` directory:

```apache
<VirtualHost *:80>
    ServerName splashproperty.local
    DocumentRoot /path/to/splashproperty/public

    <Directory /path/to/splashproperty/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/splashproperty_error.log
    CustomLog ${APACHE_LOG_DIR}/splashproperty_access.log combined
</VirtualHost>
```

Enable mod_rewrite:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

#### Nginx

```nginx
server {
    listen 80;
    server_name splashproperty.local;
    root /path/to/splashproperty/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 7. Test Installation

Run the database connection test:

```bash
php tests/test_db_connection.php
```

Visit your application in a web browser:
```
http://localhost (or your configured domain)
```

## Demo Credentials

After importing the database, you can login with these demo accounts:

**Platform Admin:**
- Email: `platform@splash.com`
- Password: `password`

**Tenant Admin:**
- Email: `admin@demo.com`
- Password: `password`

**Property Manager:**
- Email: `manager@demo.com`
- Password: `password`

**Accountant:**
- Email: `accountant@demo.com`
- Password: `password`

**Tenant Portal User:**
- Email: `tenant@demo.com`
- Password: `password`

## Usage Guide

### Creating a Property

1. Login as `tenant_admin` or `property_manager`
2. Navigate to **Properties** → **Create New**
3. Fill in property details (name, address, type, timezone)
4. Assign a property manager (optional)
5. Save the property

### Adding Units

1. Go to a property's detail page
2. Click **Add Unit**
3. Enter unit details (number, type, bedrooms, bathrooms, area, rent amount)
4. Save the unit

### Creating a Lease

1. Navigate to **Leases** → **Create New**
2. Select property and unit
3. Select or create a tenant (renter)
4. Enter lease details:
   - Start and end dates
   - Rent amount and frequency (monthly/quarterly/yearly)
   - Security deposit
   - Billing day of month
   - Late fee settings
5. Save as draft
6. Click **Activate** to activate the lease
   - This marks the unit as occupied
   - Generates automatic rent schedule based on frequency

### Rent Schedule & Invoices

Rent schedules are automatically generated when a lease is activated. The system creates:
- Monthly, quarterly, or yearly rent schedule entries
- Each entry includes period dates, due date, and amount
- Invoices can be generated from rent schedules
- Payments are applied to invoices and update their status

### Processing Payments

As an accountant or admin:
1. Navigate to an invoice
2. Click **Record Payment**
3. Enter payment details (amount, method, reference)
4. Payment is applied and invoice status updates automatically

As a tenant (via portal):
1. Login to tenant portal
2. Go to **Payments**
3. Select invoice to pay
4. Click **Pay Now** (simulated payment)
5. Payment is recorded automatically

### Maintenance Requests

**Tenants can submit via portal:**
1. Login to tenant portal
2. Go to **Maintenance**
3. Click **Submit Request**
4. Fill in category, priority, title, description
5. Upload photos if needed
6. Submit

**Staff can create internally:**
1. Navigate to **Maintenance**
2. Create new request
3. Assign to vendor or staff member
4. Create work order with costs
5. Update status as work progresses

### Reports

Access reports from the **Reports** menu:

- **Rent Roll**: Current tenant roster with rent amounts and status
- **Aged Receivables**: Outstanding balances by age (0-30, 31-60, 61-90, 90+ days)
- **Property Income/Expense**: Financial performance by property
- **Occupancy Report**: Vacancy rates and occupied units
- **Owner Statements**: Income and expense summaries for property owners

### REST API

The API requires an API key for authentication.

**Get API Key:**
1. Login as tenant_admin
2. Go to **Settings** → **API Keys**
3. Generate new API key

**Using the API:**

```bash
# Get properties
curl -H "X-API-KEY: your_api_key" \
     http://localhost/api/properties

# Create a lease
curl -X POST \
     -H "X-API-KEY: your_api_key" \
     -H "Content-Type: application/json" \
     -d '{
       "property_id": 1,
       "unit_id": 1,
       "tenant": {
         "name": "John Doe",
         "email": "john@example.com",
         "phone": "+1234567890"
       },
       "lease": {
         "start_date": "2025-01-01",
         "end_date": "2025-12-31",
         "rent_amount": 1500,
         "currency": "USD"
       }
     }' \
     http://localhost/api/leases/create

# Get lease balance
curl -H "X-API-KEY: your_api_key" \
     http://localhost/api/leases/1/balance
```

## Subscription & Quota Management

The system enforces subscription limits:

- **Properties**: Maximum properties per tenant
- **Units**: Maximum units per tenant
- **Users**: Maximum staff users
- **Storage**: File upload storage limits
- **Maintenance Requests**: Monthly request limits
- **API Calls**: API usage tracking

When limits are exceeded:
- Creation of new items is blocked
- User sees upgrade prompt
- Tenant admin can upgrade subscription plan

## Extending the System

### Adding Real Payment Gateway

Replace `PaymentHelper::processOnlinePayment()` with actual gateway integration:

```php
// In PaymentHelper.php
public static function processOnlinePayment($leaseId, $amount, $currency, $invoiceId = null, $method = 'online') {
    // Example: Stripe integration
    \Stripe\Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY']);

    $charge = \Stripe\Charge::create([
        'amount' => $amount * 100,
        'currency' => strtolower($currency),
        'source' => $_POST['stripeToken'],
        'description' => "Rent payment for invoice #$invoiceId"
    ]);

    return [
        'success' => true,
        'transaction_reference' => $charge->id,
        'message' => 'Payment processed successfully'
    ];
}
```

### Adding Real Email/SMS

Replace `NotificationHelper` methods with actual service integrations (SendGrid, Twilio, etc.)

### Adding Background Jobs

For production, move heavy operations to background jobs:
- Rent schedule generation
- Invoice creation
- Statement generation
- Email notifications

Recommended: Use a simple queue system or cron jobs

## Cron Jobs

Set up these cron jobs for automated tasks:

```cron
# Generate invoices for upcoming rent (daily at 1 AM)
0 1 * * * /usr/bin/php /path/to/splashproperty/cron/generate_invoices.php

# Send rent reminders (daily at 9 AM)
0 9 * * * /usr/bin/php /path/to/splashproperty/cron/send_reminders.php

# Generate monthly owner statements (1st of month at 2 AM)
0 2 1 * * /usr/bin/php /path/to/splashproperty/cron/generate_owner_statements.php

# Reset monthly usage counters (1st of month at 3 AM)
0 3 1 * * /usr/bin/php /path/to/splashproperty/cron/reset_monthly_usage.php
```

## Testing

Run the included test scripts:

```bash
# Test database connection
php tests/test_db_connection.php

# Test API endpoints
php tests/test_api_basic.php http://localhost
```

## Security Considerations

1. **Change Default Passwords**: Immediately change all demo passwords in production
2. **Enable HTTPS**: Always use SSL/TLS in production
3. **Secure .env**: Never commit `.env` to version control
4. **Database User**: Create limited MySQL user for the application (not root)
5. **File Permissions**: Ensure proper permissions on storage/ directories
6. **Session Security**: Configure secure session settings in php.ini
7. **Rate Limiting**: Implement rate limiting for API and login endpoints
8. **Input Validation**: All user input is validated and sanitized
9. **SQL Injection**: All queries use PDO prepared statements
10. **XSS Protection**: All output is escaped using htmlspecialchars

## Performance Optimization

For large-scale deployments:

1. **Database Indexing**: All foreign keys and frequently queried columns are indexed
2. **Query Optimization**: Use EXPLAIN to analyze slow queries
3. **Caching**: Implement Redis/Memcached for session and data caching
4. **CDN**: Serve static assets via CDN
5. **Database Replication**: Set up read replicas for reporting queries
6. **Horizontal Scaling**: Run multiple app servers behind load balancer
7. **Separate Databases**: For very large scale, separate databases per tenant

## Troubleshooting

### Database Connection Errors
- Verify MySQL is running
- Check database credentials in `.env`
- Ensure database exists and is accessible

### 500 Internal Server Error
- Check Apache/Nginx error logs
- Enable debug mode: `APP_DEBUG=true` in `.env`
- Verify file permissions on storage/ directories

### Routes Not Working
- Ensure mod_rewrite is enabled (Apache)
- Check .htaccess exists in public/
- Verify DocumentRoot points to public/ directory

### File Upload Failures
- Check storage/uploads/ permissions (755)
- Verify PHP upload_max_filesize and post_max_size settings
- Check disk space

## License

This project is provided as-is for educational and commercial use.

## Support

For issues and questions:
- Check the documentation above
- Review the code comments in /app directory
- Examine the database schema in database.sql

## Credits

Built with:
- PHP 7.x - 8.x
- MySQL 5.7+
- Vanilla JavaScript
- Custom MVC Framework

---

**SplashProperty** - Complete Multi-Tenant Property Management System
