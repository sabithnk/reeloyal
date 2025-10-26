# 🚀 ReeLoyal Backend - cPanel Setup Guide

## 📋 Prerequisites
- cPanel access with SSH or Terminal
- Database created in cPanel
- Domain configured
- SSL certificate installed

## 🔧 Step-by-Step Setup

### Step 1: Upload Files
1. Upload all backend files to your cPanel
2. Make sure the structure looks like this:
   ```
   your-domain.com/
   ├── app/
   ├── config/
   ├── database/
   ├── public/
   ├── routes/
   ├── storage/
   ├── vendor/
   ├── .env (you'll create this)
   ├── artisan
   └── composer.json
   ```

### Step 2: Create .env File
1. In your cPanel file manager, create a new file called `.env`
2. Copy the complete content from `env-production-template.txt`
3. Update the following values with your actual information:

```env
# Database Configuration
DB_DATABASE=your_database_name
DB_USERNAME=your_database_username
DB_PASSWORD=your_database_password

# Email Configuration
MAIL_HOST=mail.yourdomain.com
MAIL_USERNAME=noreply@yourdomain.com
MAIL_PASSWORD=your_email_password

# Domain Configuration
APP_URL=https://yourdomain.com
SANCTUM_STATEFUL_DOMAINS=yourdomain.com,www.yourdomain.com
CORS_ALLOWED_ORIGINS=https://yourdomain.com,https://www.yourdomain.com
SESSION_DOMAIN=.yourdomain.com
STORAGE_URL=https://yourdomain.com/storage
```

### Step 3: Set Document Root
1. In cPanel, go to "Domains" or "Domain Manager"
2. Set the document root to point to the `public` folder
3. Example: If your files are in `/home/username/public_html/backend/`, set document root to `/home/username/public_html/backend/public/`

### Step 4: Run Setup Commands
Open SSH/Terminal in cPanel and run these commands:

```bash
# Navigate to your backend directory
cd /home/username/public_html/backend/

# Install dependencies
composer install --no-dev --optimize-autoloader

# Generate application key
php artisan key:generate

# Generate JWT secret (copy this to your .env file)
php artisan tinker --execute="echo 'JWT_SECRET=' . base64_encode(random_bytes(32));"

# Clear and cache configuration
php artisan config:clear
php artisan config:cache
php artisan route:clear
php artisan route:cache
php artisan view:clear
php artisan view:cache

# Set proper permissions
chmod -R 755 storage/
chmod -R 755 bootstrap/cache/
chmod -R 644 storage/logs/
chmod -R 644 storage/framework/cache/
chmod -R 644 storage/framework/sessions/
chmod -R 644 storage/framework/views/

# Create storage link
php artisan storage:link

# Run database migrations
php artisan migrate --force

# Optional: Seed database with sample data
php artisan db:seed --force

# Final optimization
php artisan optimize
```

### Step 5: Update .env with Generated Values
1. Copy the JWT_SECRET generated in Step 4
2. Update your `.env` file with the actual JWT_SECRET
3. Update database and email credentials

### Step 6: Test Your Setup
1. Visit your domain: `https://yourdomain.com`
2. Test API endpoints: `https://yourdomain.com/api/health`
3. Check API documentation: `https://yourdomain.com/api/documentation`

## 🔍 Troubleshooting

### Common Issues:

#### 1. "500 Internal Server Error"
- Check file permissions
- Check `.env` file exists and is configured
- Check error logs in cPanel

#### 2. "Database Connection Failed"
- Verify database credentials in `.env`
- Check if database exists
- Check if user has proper permissions

#### 3. "Permission Denied"
- Set proper file permissions:
  ```bash
  chmod -R 755 storage/
  chmod -R 755 bootstrap/cache/
  ```

#### 4. "Route Not Found"
- Clear route cache: `php artisan route:clear`
- Check if `.htaccess` file exists in public folder

#### 5. "Storage Link Failed"
- Create storage link manually: `php artisan storage:link`
- Check if symbolic links are allowed in your hosting

## 📞 Support

If you encounter issues:
1. Check cPanel error logs
2. Check Laravel logs: `storage/logs/laravel.log`
3. Enable debug mode temporarily in `.env`: `APP_DEBUG=true`
4. Contact your hosting provider for server-specific issues

## ✅ Verification Checklist

- [ ] Files uploaded to cPanel
- [ ] `.env` file created and configured
- [ ] Document root set to `public/` folder
- [ ] Composer dependencies installed
- [ ] Application key generated
- [ ] JWT secret generated and added to `.env`
- [ ] Database migrations run successfully
- [ ] File permissions set correctly
- [ ] Storage link created
- [ ] SSL certificate installed
- [ ] API endpoints responding
- [ ] Debug mode disabled (`APP_DEBUG=false`)

## 🌐 Final URLs

After setup, your API will be available at:
- **Main API**: `https://yourdomain.com/api`
- **API Documentation**: `https://yourdomain.com/api/documentation`
- **Health Check**: `https://yourdomain.com/api/health`
- **Storage Files**: `https://yourdomain.com/storage/`

## 🔒 Security Checklist

- [ ] `.env` file not accessible via web
- [ ] `APP_DEBUG=false` in production
- [ ] Strong database passwords
- [ ] SSL certificate installed
- [ ] File permissions set correctly
- [ ] Sensitive files excluded from public access 