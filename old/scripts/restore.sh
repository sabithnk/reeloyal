#!/bin/bash

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

# Check if backup file is provided
if [ -z "$1" ]; then
    echo -e "${RED}Error: Please provide a backup file${NC}"
    echo "Usage: ./restore.sh <backup_file.tar.gz>"
    exit 1
fi

backup_file=$1

# Check if backup file exists
if [ ! -f "$backup_file" ]; then
    echo -e "${RED}Error: Backup file not found: $backup_file${NC}"
    exit 1
fi

echo -e "${GREEN}Starting Reeloyal eMart Restore...${NC}"

# Create temporary directory
restore_dir="restore_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$restore_dir"

# Extract backup
echo -e "${YELLOW}Extracting backup...${NC}"
tar -xzf "$backup_file" -C "$restore_dir"
if [ $? -ne 0 ]; then
    echo -e "${RED}Failed to extract backup${NC}"
    exit 1
fi

# Function to restore database
restore_database() {
    local component=$1
    local db_name=$2
    local db_user=$3
    local db_pass=$4
    
    echo -e "${YELLOW}Restoring database for $component...${NC}"
    
    # Drop and recreate database
    mysql -u "$db_user" -p"$db_pass" -e "DROP DATABASE IF EXISTS $db_name; CREATE DATABASE $db_name;"
    
    # Restore database
    mysql -u "$db_user" -p"$db_pass" "$db_name" < "$restore_dir/${component}_database.sql"
    
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}Database restore completed for $component${NC}"
    else
        echo -e "${RED}Database restore failed for $component${NC}"
        exit 1
    fi
}

# Function to restore files
restore_files() {
    local component=$1
    local target_dir=$2
    
    echo -e "${YELLOW}Restoring files for $component...${NC}"
    
    # Create target directory if it doesn't exist
    mkdir -p "$target_dir"
    
    # Copy files
    cp -r "$restore_dir/$component"/* "$target_dir/"
    
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}Files restore completed for $component${NC}"
    else
        echo -e "${RED}Files restore failed for $component${NC}"
        exit 1
    fi
}

# Restore Laravel Backend
restore_database "backend" "reeloyal_backend" "root" "your_password"
restore_files "backend" "backend"

# Restore Frontend
restore_files "frontend" "frontend"

# Restore Mobile Apps
restore_files "mobile_apps" "mobile"

# Cleanup
echo -e "${YELLOW}Cleaning up...${NC}"
rm -rf "$restore_dir"

echo -e "${GREEN}Restore completed successfully!${NC}"

# Additional steps after restore
echo -e "${YELLOW}Running post-restore steps...${NC}"

# Update Laravel Backend
cd backend
composer install
php artisan migrate
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Update Frontend
cd ../frontend
npm install
npm run build

# Update Mobile Apps
cd ../mobile
flutter pub get
flutter build apk --release
flutter build ios --release

echo -e "${GREEN}All post-restore steps completed!${NC}" 