# XAMPP Database Migration Setup

## Database Configuration
**Database**: n_reeloyal_s
**Server**: 127.0.0.1
**Username**: root
**Password**: (empty - default XAMPP)

## Step 1: Create Database

### Option A: Using phpMyAdmin
1. Open XAMPP Control Panel
2. Start Apache and MySQL services
3. Click "Admin" next to MySQL (opens phpMyAdmin)
4. Click "New" on the left sidebar
5. Enter database name: `n_reeloyal_s`
6. Select collation: `utf8mb4_unicode_ci`
7. Click "Create"

### Option B: Using MySQL Command Line
```sql
mysql -u root -h 127.0.0.1
CREATE DATABASE n_reeloyal_s CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

## Step 2: Configure Laravel Environment

### Create .env file in Admin Panel
Navigate to: `Landing Page - Admin Panel - Store Panel - Website Panel/Admin Panel/`

Create a new file named `.env` with the following content:

```env
APP_NAME="eMart Admin Panel"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=n_reeloyal_s
DB_USERNAME=root
DB_PASSWORD=

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

MEMCACHED_HOST=127.0.0.1

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=
PUSHER_HOST=
PUSHER_PORT=443
PUSHER_SCHEME=https
PUSHER_APP_CLUSTER=mt1

VITE_APP_NAME="${APP_NAME}"
VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
VITE_PUSHER_HOST="${PUSHER_HOST}"
VITE_PUSHER_PORT="${PUSHER_PORT}"
VITE_PUSHER_SCHEME="${PUSHER_SCHEME}"
VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"
```

## Step 3: Run Migration Commands

### Open Command Prompt/Terminal
Navigate to the Admin Panel directory:
```bash
cd "Landing Page - Admin Panel - Store Panel - Website Panel/Admin Panel/"
```

### Generate Application Key
```bash
php artisan key:generate
```

### Clear Configuration Cache
```bash
php artisan config:clear
php artisan cache:clear
```

### Test Database Connection
```bash
php artisan tinker
```
In tinker, run:
```php
DB::connection()->getPdo();
```
If successful, you'll see a PDO object. Exit tinker with `exit`.

### Run Migrations
```bash
php artisan migrate
```

### Check Migration Status
```bash
php artisan migrate:status
```

## Step 4: Verify Migration Success

### Check Database Tables
In phpMyAdmin or MySQL command line:
```sql
USE n_reeloyal_s;
SHOW TABLES;
```

Expected tables:
- `order_tracking`
- `driver_locations`
- `push_tokens`
- `real_time_events`
- `notification_history`
- `migrations`

### Check Migration Records
```sql
SELECT * FROM migrations WHERE migration LIKE '2024_01_15%';
```

## Step 5: Troubleshooting

### Common Issues:

#### 1. Connection Refused
**Error**: `SQLSTATE[HY000] [2002] Connection refused`
**Solution**: 
- Check if MySQL is running in XAMPP Control Panel
- Verify port 3306 is not blocked

#### 2. Access Denied
**Error**: `SQLSTATE[HY000] [1045] Access denied for user 'root'@'localhost'`
**Solution**:
- Verify root password is empty in XAMPP
- Check .env file credentials

#### 3. Database Not Found
**Error**: `SQLSTATE[HY000] [1049] Unknown database 'n_reeloyal_s'`
**Solution**:
- Create database manually in phpMyAdmin
- Or run: `CREATE DATABASE n_reeloyal_s;`

#### 4. Foreign Key Constraints
**Error**: Foreign key constraint failures
**Solution**:
- Ensure `users` and `vendors` tables exist
- If they don't exist, you may need to run existing migrations first

## Step 6: Post-Migration Setup

### Clear All Caches
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

### Optional: Run Seeders (if available)
```bash
php artisan db:seed
```

## Success Indicators

✅ Database `n_reeloyal_s` created
✅ All 5 migration files executed successfully
✅ Tables created with proper structure
✅ Foreign key constraints established
✅ Indexes created for performance
✅ Laravel application key generated

## Next Steps

After successful migration:
1. Configure Firebase credentials
2. Set up Laravel Echo Server
3. Configure push notification services
4. Test real-time functionality

The migration setup is now complete for your XAMPP environment! 