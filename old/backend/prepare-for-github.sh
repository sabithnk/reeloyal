#!/bin/bash

# ===========================================
# ReeLoyal Backend - GitHub Preparation Script
# This script cleans up the backend for production deployment
# ===========================================

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuration
REPO_NAME="reeloyal-backend"
BRANCH_NAME="main"
COMMIT_MESSAGE="Initial clean server-side commit for production deployment"

echo -e "${BLUE}🚀 ReeLoyal Backend GitHub Preparation Script${NC}"
echo -e "${BLUE}===============================================${NC}"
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

# Step 2: Clean up unnecessary files and directories
echo ""
echo -e "${YELLOW}🧹 Step 2: Cleaning up unnecessary files...${NC}"

# Remove test and development files
if [ -f "run_comprehensive_tests.sh" ]; then
    rm -f run_comprehensive_tests.sh
    print_status "Removed test execution script"
fi

if [ -f "TEST_EXECUTION_GUIDE.md" ]; then
    rm -f TEST_EXECUTION_GUIDE.md
    print_status "Removed test execution guide"
fi

# Remove Docker files (not needed for cPanel deployment)
if [ -d "docker" ]; then
    rm -rf docker
    print_status "Removed Docker directory"
fi

if [ -f "sail" ]; then
    rm -f sail
    print_status "Removed Laravel Sail"
fi

# Remove IDE files
rm -rf .idea .vscode .fleet 2>/dev/null
print_status "Removed IDE configuration files"

# Remove temporary files
find . -name "*.tmp" -delete 2>/dev/null
find . -name "*.temp" -delete 2>/dev/null
find . -name "*.bak" -delete 2>/dev/null
find . -name "*.backup" -delete 2>/dev/null
find . -name "*.old" -delete 2>/dev/null
find . -name "*.orig" -delete 2>/dev/null
find . -name "*.swp" -delete 2>/dev/null
find . -name "*.swo" -delete 2>/dev/null
find . -name "*~" -delete 2>/dev/null
print_status "Removed temporary files"

# Remove OS-specific files
find . -name ".DS_Store" -delete 2>/dev/null
find . -name "Thumbs.db" -delete 2>/dev/null
print_status "Removed OS-specific files"

# Step 3: Clean storage and cache directories
echo ""
echo -e "${YELLOW}🗂️  Step 3: Cleaning storage and cache...${NC}"

# Create necessary storage directories if they don't exist
mkdir -p storage/framework/cache
mkdir -p storage/framework/sessions
mkdir -p storage/framework/views
mkdir -p storage/logs
mkdir -p storage/app/public
mkdir -p bootstrap/cache

# Create .gitkeep files to preserve directory structure
touch storage/framework/cache/.gitkeep
touch storage/framework/sessions/.gitkeep
touch storage/framework/views/.gitkeep
touch storage/logs/.gitkeep
touch storage/app/public/.gitkeep
touch bootstrap/cache/.gitkeep

print_status "Storage and cache directories prepared"

# Step 4: Remove vendor and node_modules (will be reinstalled)
echo ""
echo -e "${YELLOW}📦 Step 4: Removing dependencies (will be reinstalled)...${NC}"

if [ -d "vendor" ]; then
    rm -rf vendor
    print_status "Removed vendor directory (will be reinstalled with composer install)"
fi

if [ -d "node_modules" ]; then
    rm -rf node_modules
    print_status "Removed node_modules directory"
fi

if [ -d "public/build" ]; then
    rm -rf public/build
    print_status "Removed public/build directory"
fi

# Step 5: Check Git status
echo ""
echo -e "${YELLOW}🔍 Step 5: Checking Git status...${NC}"

# Check if Git is initialized
if [ ! -d ".git" ]; then
    print_info "Git not initialized. Initializing Git repository..."
    git init
    print_status "Git repository initialized"
fi

# Check if remote is set
if ! git remote get-url origin >/dev/null 2>&1; then
    print_warning "No remote origin found. You'll need to add it manually:"
    echo "   git remote add origin <your-github-repo-url>"
    echo ""
fi

# Step 6: Stage files for commit
echo ""
echo -e "${YELLOW}📝 Step 6: Staging files for commit...${NC}"

# Add essential Laravel files
git add app/
git add bootstrap/
git add config/
git add database/
git add public/
git add resources/
git add routes/
git add storage/
git add artisan
git add composer.json
git add composer.lock
git add package.json
git add phpunit.xml
git add vite.config.js

# Add documentation and deployment files
git add README.md
git add API_DOCUMENTATION.md
git add deploy-to-cpanel.sh
git add DEPLOYMENT_INSTRUCTIONS.md
git add SSH_SETUP.md
git add env-production-template.txt

# Add configuration files
git add .gitignore
git add .editorconfig
git add .gitattributes

print_status "Files staged for commit"

# Step 7: Check what will be committed
echo ""
echo -e "${YELLOW}📋 Step 7: Files to be committed:${NC}"
git status --porcelain | while read line; do
    status=${line:0:2}
    file=${line:3}
    case $status in
        "A ") echo -e "${GREEN}➕ $file${NC}" ;;
        "M ") echo -e "${YELLOW}📝 $file${NC}" ;;
        "D ") echo -e "${RED}🗑️  $file${NC}" ;;
        *) echo -e "${BLUE}❓ $file${NC}" ;;
    esac
done

# Step 8: Create initial commit
echo ""
echo -e "${YELLOW}💾 Step 8: Creating initial commit...${NC}"

# Check if there are changes to commit
if git diff --cached --quiet; then
    print_warning "No changes to commit. Repository might already be up to date."
else
    git commit -m "$COMMIT_MESSAGE"
    print_status "Initial commit created: '$COMMIT_MESSAGE'"
fi

# Step 9: Push to GitHub
echo ""
echo -e "${YELLOW}🚀 Step 9: Pushing to GitHub...${NC}"

# Check if remote exists
if git remote get-url origin >/dev/null 2>&1; then
    # Check if branch exists
    if git show-ref --verify --quiet refs/remotes/origin/$BRANCH_NAME; then
        print_info "Branch $BRANCH_NAME exists on remote. Pulling latest changes..."
        git pull origin $BRANCH_NAME --rebase
    fi
    
    print_info "Pushing to GitHub..."
    git push -u origin $BRANCH_NAME
    
    if [ $? -eq 0 ]; then
        print_status "Successfully pushed to GitHub!"
    else
        print_error "Failed to push to GitHub. Please check your remote configuration."
    fi
else
    print_warning "No remote origin found. To push to GitHub, run:"
    echo "   git remote add origin <your-github-repo-url>"
    echo "   git push -u origin $BRANCH_NAME"
fi

# Step 10: Create deployment summary
echo ""
echo -e "${YELLOW}📊 Step 10: Creating deployment summary...${NC}"

cat > DEPLOYMENT_SUMMARY.md << EOF
# ReeLoyal Backend - Deployment Summary

## Repository Status
- **Repository**: $REPO_NAME
- **Branch**: $BRANCH_NAME
- **Last Commit**: \`$(git log -1 --pretty=format:"%h - %s")\`
- **Commit Date**: \`$(git log -1 --pretty=format:"%cd")\`

## Files Included
- ✅ Laravel application code (app/, routes/, config/, etc.)
- ✅ Database migrations and seeders
- ✅ Public assets and resources
- ✅ Composer dependencies configuration
- ✅ Production deployment scripts
- ✅ Documentation (README.md, API_DOCUMENTATION.md)
- ✅ Environment template (env-production-template.txt)

## Files Excluded
- ❌ Vendor dependencies (will be installed with composer install)
- ❌ Node modules (if any)
- ❌ Environment files (.env, .env.production, etc.)
- ❌ Log files and cache
- ❌ Test execution scripts
- ❌ Docker files (not needed for cPanel)
- ❌ IDE configuration files
- ❌ Temporary and backup files

## Next Steps for Production Deployment

### 1. Clone the Repository
\`\`\`bash
git clone <your-github-repo-url> reeloyal-backend
cd reeloyal-backend
\`\`\`

### 2. Install Dependencies
\`\`\`bash
composer install --optimize-autoloader --no-dev
\`\`\`

### 3. Set Up Environment
\`\`\`bash
cp env-production-template.txt .env
# Edit .env with your production settings
php artisan key:generate
\`\`\`

### 4. Run Migrations
\`\`\`bash
php artisan migrate --force
php artisan storage:link
\`\`\`

### 5. Set Permissions
\`\`\`bash
chmod -R 755 storage bootstrap/cache
\`\`\`

### 6. Clear Caches
\`\`\`bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
\`\`\`

## Important Notes
- Make sure to update the .env file with your actual database credentials
- Generate a JWT secret: \`php artisan tinker --execute="echo Str::random(64);"\`
- Set up your domain to point to the \`public\` directory
- Configure SSL certificate for https://reeloyal.com
- Set up cron job for scheduled tasks

## API Endpoints
- Base URL: https://reeloyal.com/api
- Documentation: https://reeloyal.com/api/documentation
- Health Check: https://reeloyal.com/api/health

Generated on: \`$(date)\`
EOF

print_status "Deployment summary created: DEPLOYMENT_SUMMARY.md"

# Step 11: Final instructions
echo ""
echo -e "${GREEN}🎉 GitHub preparation completed successfully!${NC}"
echo ""
echo -e "${BLUE}📋 Summary:${NC}"
echo "✅ Repository cleaned and optimized for production"
echo "✅ Unnecessary files removed"
echo "✅ Essential files staged and committed"
echo "✅ Deployment documentation updated"
echo ""
echo -e "${YELLOW}📝 Next Steps:${NC}"
echo "1. If you haven't set up the remote yet:"
echo "   git remote add origin <your-github-repo-url>"
echo "   git push -u origin $BRANCH_NAME"
echo ""
echo "2. For production deployment, follow the instructions in:"
echo "   - DEPLOYMENT_INSTRUCTIONS.md"
echo "   - DEPLOYMENT_SUMMARY.md"
echo ""
echo -e "${GREEN}🌐 Your API will be available at: https://reeloyal.com/api${NC}"
echo ""
echo -e "${BLUE}📚 Documentation:${NC}"
echo "- API Documentation: API_DOCUMENTATION.md"
echo "- Deployment Guide: DEPLOYMENT_INSTRUCTIONS.md"
echo "- SSH Setup: SSH_SETUP.md"
echo "- Environment Template: env-production-template.txt" 