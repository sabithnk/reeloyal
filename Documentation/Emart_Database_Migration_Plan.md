# Database Migration Plan: Emart to Reeloyal Integration

## Overview
Consolidate all Emart databases (`emart_admin`, `emart_store`, `emart_website`) into Reeloyal's master MySQL database (`n_reeloyal_s`).

## Current State Analysis

### Existing Databases:
1. **emart_admin** - Admin panel with extensive permissions system
2. **emart_store** - Store/vendor management
3. **emart_website** - Website user management
4. **n_reeloyal_s** - Target master database (currently has basic tables)

### Key Tables to Migrate:

#### Admin Panel Tables:
- `users` (Admin users)
- `role` (User roles)
- `permissions` (2300+ permission records)
- `failed_jobs`
- `password_resets`
- `personal_access_tokens`

#### Store Panel Tables:
- `users` (Store users with subscription)
- `vendor_users`

#### Website Panel Tables:
- `users` (Website users)
- `vendor_users`

## Migration Strategy

### Step 1: Schema Consolidation
1. **Merge User Tables:**
   - Combine all `users` tables with role-based differentiation
   - Add `user_type` field: 'admin', 'store', 'website', 'customer'
   - Preserve all existing data and relationships

2. **Permission System:**
   - Migrate entire `permissions` table (2300+ records)
   - Maintain role-based access control
   - Extend for Reeloyal-specific permissions

3. **Vendor Management:**
   - Consolidate `vendor_users` tables
   - Maintain vendor-store relationships

### Step 2: Data Migration Scripts

#### Admin Users Migration:
```sql
-- Migrate admin users
INSERT INTO n_reeloyal_s.users (name, email, password, role_id, user_type, created_at, updated_at)
SELECT name, email, password, role_id, 'admin', created_at, updated_at
FROM emart_admin.users;
```

#### Permissions Migration:
```sql
-- Migrate all permissions
INSERT INTO n_reeloyal_s.permissions (role_id, permission, routes, created_at, updated_at)
SELECT role_id, permission, routes, created_at, updated_at
FROM emart_admin.permissions;
```

#### Store Users Migration:
```sql
-- Migrate store users
INSERT INTO n_reeloyal_s.users (name, email, password, isSubscribed, user_type, created_at, updated_at)
SELECT name, email, password, isSubscribed, 'store', created_at, updated_at
FROM emart_store.users;
```

### Step 3: Schema Updates

#### Enhanced Users Table:
```sql
ALTER TABLE n_reeloyal_s.users 
ADD COLUMN user_type ENUM('admin', 'store', 'website', 'customer') DEFAULT 'customer',
ADD COLUMN isSubscribed VARCHAR(10) NULL,
ADD COLUMN subscription_status VARCHAR(50) NULL,
ADD COLUMN subscription_expires_at TIMESTAMP NULL;
```

#### Vendor Relationships:
```sql
CREATE TABLE n_reeloyal_s.vendor_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(255) NOT NULL,
    uuid VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    vendor_type ENUM('store', 'website') DEFAULT 'store',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

## Implementation Priority

### High Priority (Week 1):
1. ✅ **Database connection configuration** (Already done)
2. **User table consolidation**
3. **Permission system migration**
4. **Basic authentication setup**

### Medium Priority (Week 2):
1. **Vendor management consolidation**
2. **Role-based access control**
3. **Subscription management**

### Low Priority (Week 3):
1. **Advanced permission features**
2. **Audit logging**
3. **Performance optimization**

## Risk Mitigation

### Data Integrity:
- Create backup of all source databases
- Use transaction-based migration
- Implement rollback procedures
- Test with sample data first

### Downtime Minimization:
- Use staging environment for testing
- Plan migration during low-traffic hours
- Implement feature flags for gradual rollout

## Success Metrics

### Technical Metrics:
- ✅ All tables successfully migrated
- ✅ Zero data loss
- ✅ All relationships preserved
- ✅ Authentication working
- ✅ Permissions functioning

### Business Metrics:
- ✅ Admin panel accessible
- ✅ Store panel functional
- ✅ Website panel operational
- ✅ User roles working correctly

## Next Steps

1. **Create migration scripts** for each database
2. **Set up staging environment** for testing
3. **Implement data validation** procedures
4. **Plan rollback strategy**
5. **Execute migration** in phases

## Notes

- **Preserve all existing functionality** during migration
- **Maintain backward compatibility** where possible
- **Document all changes** for future reference
- **Test thoroughly** before production deployment 