-- Migration Script: Enhance Users Table for Reeloyal Integration
-- Database: n_reeloyal_s
-- Purpose: Add user_type and subscription fields to support multi-panel users

-- Add user_type field to distinguish between admin, store, website, and customer users
ALTER TABLE `users` 
ADD COLUMN `user_type` ENUM('admin', 'store', 'website', 'customer') DEFAULT 'customer' AFTER `role_id`,
ADD COLUMN `isSubscribed` VARCHAR(10) NULL AFTER `user_type`,
ADD COLUMN `subscription_status` VARCHAR(50) NULL AFTER `isSubscribed`,
ADD COLUMN `subscription_expires_at` TIMESTAMP NULL AFTER `subscription_status`;

-- Update existing users to have appropriate user_type
-- Since we only have basic users table, set default to 'customer'
UPDATE `users` SET `user_type` = 'customer' WHERE `user_type` IS NULL;

-- Add index for better performance on user_type queries
CREATE INDEX `idx_users_user_type` ON `users` (`user_type`);
CREATE INDEX `idx_users_subscription_status` ON `users` (`subscription_status`);

-- Add comment for documentation
ALTER TABLE `users` COMMENT = 'Enhanced users table for Reeloyal multi-panel system'; 