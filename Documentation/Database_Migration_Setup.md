# Database Migration Setup: XAMPP Environment

## Overview
**Database**: n_reeloyal_s
**Server**: 127.0.0.1 (XAMPP)
**Environment**: Local Development

## 1. Database Configuration

### 1.1 Laravel Environment Configuration

**File**: `.env`
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=n_reeloyal_s
DB_USERNAME=root
DB_PASSWORD=
```

### 1.2 Database Connection Verification

**File**: `config/database.php`
```php
'mysql' => [
    'driver' => 'mysql',
    'url' => env('DATABASE_URL'),
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE', 'n_reeloyal_s'),
    'username' => env('DB_USERNAME', 'root'),
    'password' => env('DB_PASSWORD', ''),
    'unix_socket' => env('DB_SOCKET', ''),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
    'prefix_indexes' => true,
    'strict' => true,
    'engine' => null,
    'options' => extension_loaded('pdo_mysql') ? array_filter([
        PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
    ]) : [],
],
```

## 2. Migration Files to Run

### 2.1 Core Migration Files

**Migration Order**:
1. `2024_01_15_000001_create_order_tracking_table.php`
2. `2024_01_15_000002_create_driver_locations_table.php`
3. `2024_01_15_000003_create_push_tokens_table.php`
4. `2024_01_15_000004_create_real_time_events_table.php`
5. `2024_01_15_000005_create_notification_history_table.php`

### 2.2 Migration Commands

```bash
# Navigate to Laravel project directory
cd /path/to/your/laravel/project

# Clear any cached configurations
php artisan config:clear
php artisan cache:clear

# Test database connection
php artisan tinker
# In tinker: DB::connection()->getPdo();

# Run migrations
php artisan migrate

# If you need to rollback and re-run
php artisan migrate:rollback
php artisan migrate

# To see migration status
php artisan migrate:status

# To run specific migration
php artisan migrate --path=database/migrations/2024_01_15_000001_create_order_tracking_table.php
```

## 3. XAMPP Setup Verification

### 3.1 MySQL Service Check
1. Open XAMPP Control Panel
2. Ensure MySQL service is running
3. Check port 3306 is available
4. Verify root user has no password (default XAMPP setup)

### 3.2 Database Creation
```sql
-- Connect to MySQL via phpMyAdmin or command line
CREATE DATABASE IF NOT EXISTS n_reeloyal_s CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3.3 User Permissions
```sql
-- Grant permissions to root user (if needed)
GRANT ALL PRIVILEGES ON n_reeloyal_s.* TO 'root'@'localhost';
FLUSH PRIVILEGES;
```

## 4. Migration Execution Steps

### Step 1: Verify XAMPP Setup
```bash
# Check if MySQL is running
netstat -an | findstr :3306

# Test MySQL connection
mysql -u root -h 127.0.0.1 -e "SHOW DATABASES;"
```

### Step 2: Configure Laravel
```bash
# Copy environment file
cp .env.example .env

# Edit .env file with database settings
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=n_reeloyal_s
DB_USERNAME=root
DB_PASSWORD=
```

### Step 3: Generate Application Key
```bash
php artisan key:generate
```

### Step 4: Test Database Connection
```bash
php artisan tinker
# Test connection
DB::connection()->getPdo();
# Should return PDO object if successful
```

### Step 5: Run Migrations
```bash
# Run all migrations
php artisan migrate

# Check migration status
php artisan migrate:status
```

## 5. Troubleshooting

### Common Issues

#### Issue 1: Connection Refused
```
SQLSTATE[HY000] [2002] Connection refused
```
**Solution**:
- Check if MySQL service is running in XAMPP
- Verify port 3306 is not blocked
- Check firewall settings

#### Issue 2: Access Denied
```
SQLSTATE[HY000] [1045] Access denied for user 'root'@'localhost'
```
**Solution**:
- Verify root password in XAMPP (usually empty)
- Check .env file credentials
- Reset MySQL root password if needed

#### Issue 3: Database Not Found
```
SQLSTATE[HY000] [1049] Unknown database 'n_reeloyal_s'
```
**Solution**:
- Create database manually in phpMyAdmin
- Or run: `CREATE DATABASE n_reeloyal_s;`

#### Issue 4: Migration Table Not Found
```
SQLSTATE[42S02]: Base table or view not found: 1146 Table 'n_reeloyal_s.migrations' doesn't exist
```
**Solution**:
```bash
# Create migrations table
php artisan migrate:install

# Or run migrations with fresh start
php artisan migrate:fresh
```

## 6. Verification Commands

### Database Verification
```bash
# Check if tables were created
php artisan tinker
DB::select('SHOW TABLES');

# Check specific table structure
DB::select('DESCRIBE order_tracking');
DB::select('DESCRIBE driver_locations');
DB::select('DESCRIBE push_tokens');
DB::select('DESCRIBE real_time_events');
DB::select('DESCRIBE notification_history');
```

### Migration Status Check
```bash
# Check migration status
php artisan migrate:status

# Expected output should show all migrations as "Ran"
```

## 7. Post-Migration Setup

### 7.1 Seed Data (Optional)
```bash
# If you have seeders
php artisan db:seed

# Or run specific seeder
php artisan db:seed --class=OrderTrackingSeeder
```

### 7.2 Cache Configuration
```bash
# Clear and cache configurations
php artisan config:clear
php artisan config:cache
php artisan route:clear
php artisan route:cache
```

## 8. Success Verification

### Expected Tables After Migration
1. `order_tracking` - Order tracking information
2. `driver_locations` - Driver location data
3. `push_tokens` - Device push notification tokens
4. `real_time_events` - Real-time event data
5. `notification_history` - Notification delivery history
6. `migrations` - Laravel migration tracking table

### Verification Query
```sql
-- Run in phpMyAdmin or MySQL command line
USE n_reeloyal_s;
SHOW TABLES;
SELECT COUNT(*) as migration_count FROM migrations;
```

This setup will create all the necessary database tables for the eMart Firebase migration project in your XAMPP environment. 