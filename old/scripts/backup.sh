#!/bin/bash

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

echo -e "${GREEN}Starting Reeloyal eMart Backup...${NC}"

# Create backup directory
timestamp=$(date +%Y%m%d_%H%M%S)
backup_dir="reeloyal_backup_$timestamp"
mkdir -p "$backup_dir"

# Function to backup database
backup_database() {
    local component=$1
    local db_name=$2
    local db_user=$3
    local db_pass=$4
    
    echo -e "${YELLOW}Backing up database for $component...${NC}"
    
    # Create database backup
    mysqldump -u "$db_user" -p"$db_pass" "$db_name" > "$backup_dir/${component}_database.sql"
    
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}Database backup completed for $component${NC}"
    else
        echo -e "${RED}Database backup failed for $component${NC}"
        exit 1
    fi
}

# Function to backup files
backup_files() {
    local component=$1
    local source_dir=$2
    
    echo -e "${YELLOW}Backing up files for $component...${NC}"
    
    # Create component directory
    mkdir -p "$backup_dir/$component"
    
    # Copy files
    cp -r "$source_dir"/* "$backup_dir/$component/"
    
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}Files backup completed for $component${NC}"
    else
        echo -e "${RED}Files backup failed for $component${NC}"
        exit 1
    fi
}

# Backup Laravel Backend
backup_database "backend" "reeloyal_backend" "root" "your_password"
backup_files "backend" "backend"

# Backup Frontend
backup_files "frontend" "frontend"

# Backup Mobile Apps
backup_files "mobile_apps" "mobile"

# Create backup archive
echo -e "${YELLOW}Creating backup archive...${NC}"
tar -czf "$backup_dir.tar.gz" "$backup_dir"
rm -rf "$backup_dir"

echo -e "${GREEN}Backup completed successfully!${NC}"
echo -e "${YELLOW}Backup file: $backup_dir.tar.gz${NC}"

# Upload to remote storage (optional)
if [ -n "$BACKUP_REMOTE_PATH" ]; then
    echo -e "${YELLOW}Uploading backup to remote storage...${NC}"
    # Add your remote storage upload command here
    # Example: scp "$backup_dir.tar.gz" "$BACKUP_REMOTE_PATH"
fi 