#!/bin/bash

# ===========================================
# ReeLoyal Backend - cPanel Setup Script
# Run this script after uploading files to cPanel
# ===========================================

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

echo -e "${BLUE}🚀 ReeLoyal Backend cPanel Setup Script${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""

# Function to print status
print_status() {
    echo -e "${GREEN}✅ $1${NC}"
}

print_warning() {
    echo -e "${YELLOW}⚠️  $1${NC}"
}

print_error() {
    echo -e "${RED}❌ $1${NC}"
}

print_info() {
    echo -e "${BLUE}ℹ️  $1${NC}"
}

# Step 1: Check if we're in the right directory
echo -e "${YELLOW}📋 Step 1: Checking directory structure...${NC}"
if [ ! -f "artisan" ]; then
    print_error "This script must be run from the Laravel backend directory!"
    exit 1
fi

if [ ! -f "composer.json" ]; then
    print_error "composer.json not found. Are you in the correct directory?"
    exit 1
fi

print_status "Directory structure verified"

# Step 2: Check if .env file exists
echo ""
echo -e "${YELLOW}📝 Step 2: Checking .env file...${NC}"
if [ ! -f ".env" ]; then
    print_error ".env file not found!"
    print_info "Please create .env file with the production configuration"
    print_info "You can copy from env-production-template.txt"
    exit 1
fi

print_status ".env file found"

# Step 3: Install Composer dependencies
echo ""
echo -e "${YELLOW}📦 Step 3: Installing Composer dependencies...${NC}"
composer install --no-dev --optimize-autoloader

if [ $? -eq 0 ]; then
    print_status "Composer dependencies installed"
else
    print_error "Failed to install Composer dependencies"
    exit 1
fi

# Step 4: Generate Application Key
echo ""
echo -e "${YELLOW}🔑 Step 4: Generating Application Key...${NC}"
php artisan key:generate

if [ $? -eq 0 ]; then
    print_status "Application key generated"
else
    print_error "Failed to generate application key"
    exit 1
fi

# Step 5: Generate JWT Secret
echo ""
echo -e "${YELLOW}🔐 Step 5: Generating JWT Secret...${NC}"
php artisan tinker --execute="echo 'JWT_SECRET=' . base64_encode(random_bytes(32));"

if [ $? -eq 0 ]; then
    print_status "JWT secret generated (copy it to your .env file)"
else
    print_warning "Failed to generate JWT secret via tinker"
    print_info "You can generate it manually with: php artisan tinker"
fi

# Step 6: Clear and cache configuration
echo ""
echo -e "${YELLOW}🗂️  Step 6: Clearing and caching configuration...${NC}"
php artisan config:clear
php artisan config:cache
php artisan route:clear
php artisan route:cache
php artisan view:clear
php artisan view:cache

print_status "Configuration cached"

# Step 7: Set proper permissions
echo ""
echo -e "${YELLOW}🔒 Step 7: Setting file permissions...${NC}"
chmod -R 755 storage/
chmod -R 755 bootstrap/cache/
chmod -R 644 storage/logs/
chmod -R 644 storage/framework/cache/
chmod -R 644 storage/framework/sessions/
chmod -R 644 storage/framework/views/

print_status "File permissions set"

# Step 8: Create storage link
echo ""
echo -e "${YELLOW}🔗 Step 8: Creating storage link...${NC}"
php artisan storage:link

if [ $? -eq 0 ]; then
    print_status "Storage link created"
else
    print_warning "Failed to create storage link (might already exist)"
fi

# Step 9: Run database migrations
echo ""
echo -e "${YELLOW}🗄️  Step 9: Running database migrations...${NC}"
print_info "Make sure your database is configured in .env file"
read -p "Do you want to run migrations now? (y/n): " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    php artisan migrate --force
    
    if [ $? -eq 0 ]; then
        print_status "Database migrations completed"
    else
        print_error "Failed to run migrations"
        print_info "Check your database configuration in .env file"
    fi
else
    print_info "Skipping migrations. Run manually with: php artisan migrate --force"
fi

# Step 10: Seed database (optional)
echo ""
echo -e "${YELLOW}🌱 Step 10: Database seeding...${NC}"
read -p "Do you want to seed the database with sample data? (y/n): " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    php artisan db:seed --force
    
    if [ $? -eq 0 ]; then
        print_status "Database seeded successfully"
    else
        print_error "Failed to seed database"
    fi
else
    print_info "Skipping database seeding"
fi

# Step 11: Final optimization
echo ""
echo -e "${YELLOW}⚡ Step 11: Final optimization...${NC}"
php artisan optimize
php artisan route:cache
php artisan view:cache

print_status "Application optimized"

# Step 12: Health check
echo ""
echo -e "${YELLOW}🏥 Step 12: Health check...${NC}"
if php artisan route:list | grep -q "health"; then
    print_status "Health check route available"
else
    print_warning "Health check route not found"
fi

# Final summary
echo ""
echo -e "${GREEN}🎉 Setup completed successfully!${NC}"
echo ""
echo -e "${YELLOW}📋 Next Steps:${NC}"
echo "1. Update your .env file with actual database credentials"
echo "2. Update your .env file with actual email credentials"
echo "3. Update your .env file with the JWT secret generated above"
echo "4. Test your API endpoints"
echo ""
echo -e "${GREEN}🌐 Your API will be available at:${NC}"
echo "   https://yourdomain.com/api"
echo "   https://yourdomain.com/api/documentation"
echo ""
echo -e "${YELLOW}⚠️  Important reminders:${NC}"
echo "- Make sure your domain points to the public/ directory"
echo "- Ensure SSL certificate is properly configured"
echo "- Set up proper database backup procedures"
echo "- Monitor your application logs"
echo ""
echo -e "${BLUE}📚 For more information, check:${NC}"
echo "   - API_DOCUMENTATION.md"
echo "   - DEPLOYMENT_INSTRUCTIONS.md" 