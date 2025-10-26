# Database Design: Firebase to Laravel/MySQL Migration

## Overview
This document outlines the complete database schema design for migrating from Firebase Firestore to MySQL while maintaining all real-time functionality and performance requirements.

## Core Tables Design

### 1. Order Tracking System

#### `order_tracking` Table
**Purpose**: Replace Firebase Firestore for real-time order tracking
**Primary Functions**: Order status management, driver assignment, location tracking

**Key Features**:
- Real-time order status tracking
- Driver assignment management
- Location data storage
- Payment status tracking
- Performance optimization with indexes

**Design Considerations**:
- Spatial indexes for location queries
- Composite indexes for common query patterns
- JSON fields for flexible data storage
- Timestamp tracking for real-time updates

```sql
CREATE TABLE order_tracking (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(255) NOT NULL UNIQUE,
    order_type ENUM('food', 'parcel', 'cab', 'rental', 'ondemand') NOT NULL,
    status ENUM(
        'pending', 'accepted', 'preparing', 'ready', 'assigned', 
        'picked_up', 'in_transit', 'delivered', 'cancelled', 'failed'
    ) NOT NULL DEFAULT 'pending',
    
    -- User Relationships
    customer_id BIGINT UNSIGNED NOT NULL,
    vendor_id BIGINT UNSIGNED NULL,
    driver_id BIGINT UNSIGNED NULL,
    
    -- Location Data
    pickup_latitude DECIMAL(10,8) NULL,
    pickup_longitude DECIMAL(10,8) NULL,
    delivery_latitude DECIMAL(10,8) NULL,
    delivery_longitude DECIMAL(10,8) NULL,
    current_latitude DECIMAL(10,8) NULL,
    current_longitude DECIMAL(10,8) NULL,
    
    -- Timing Information
    estimated_pickup_time TIMESTAMP NULL,
    estimated_delivery_time TIMESTAMP NULL,
    actual_pickup_time TIMESTAMP NULL,
    actual_delivery_time TIMESTAMP NULL,
    
    -- Order Details
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    payment_method VARCHAR(50) NULL,
    
    -- Real-time Features
    last_status_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    
    -- Metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for Performance
    INDEX idx_order_status (order_id, status),
    INDEX idx_customer_orders (customer_id, created_at),
    INDEX idx_vendor_orders (vendor_id, created_at),
    INDEX idx_driver_orders (driver_id, created_at),
    INDEX idx_status_active (status, is_active),
    INDEX idx_location (pickup_latitude, pickup_longitude),
    INDEX idx_timing (estimated_delivery_time, status),
    
    -- Foreign Keys
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE SET NULL,
    FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE SET NULL
);
```

### 2. Driver Location Management

#### `driver_locations` Table
**Purpose**: Replace Firebase for real-time driver location tracking
**Primary Functions**: Driver location updates, nearby driver search, online status

**Key Features**:
- Real-time location tracking
- Online/offline status management
- Service type categorization
- Performance metrics storage
- Spatial query optimization

**Design Considerations**:
- Spatial data types for efficient location queries
- Service type filtering for driver assignment
- Performance metrics for driver evaluation
- Real-time update tracking

```sql
CREATE TABLE driver_locations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_id BIGINT UNSIGNED NOT NULL,
    
    -- Location Data
    latitude DECIMAL(10,8) NOT NULL,
    longitude DECIMAL(10,8) NOT NULL,
    location POINT NOT NULL,
    
    -- Status Information
    is_online BOOLEAN DEFAULT FALSE,
    is_available BOOLEAN DEFAULT TRUE,
    service_type ENUM('delivery', 'parcel', 'cab', 'rental', 'all') NOT NULL DEFAULT 'delivery',
    
    -- Driver Details
    current_order_id VARCHAR(255) NULL,
    vehicle_type VARCHAR(50) NULL,
    vehicle_number VARCHAR(20) NULL,
    
    -- Performance Metrics
    total_orders_completed INT UNSIGNED DEFAULT 0,
    average_rating DECIMAL(3,2) DEFAULT 0.00,
    
    -- Timing
    last_location_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_online_time TIMESTAMP NULL,
    
    -- Metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for Performance
    INDEX idx_driver_online (driver_id, is_online, is_available),
    INDEX idx_service_type (service_type, is_online),
    INDEX idx_location_spatial (location),
    SPATIAL INDEX idx_spatial_location (location),
    INDEX idx_last_update (last_location_update),
    INDEX idx_current_order (current_order_id),
    
    -- Foreign Keys
    FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (current_order_id) REFERENCES order_tracking(order_id) ON DELETE SET NULL
);
```

### 3. Push Notification System

#### `push_tokens` Table
**Purpose**: Manage FCM tokens for push notifications
**Primary Functions**: Token storage, platform management, notification targeting

**Key Features**:
- Multi-platform token management
- Notification preference settings
- Token verification and validation
- Usage tracking and analytics

**Design Considerations**:
- Platform-specific token handling
- User preference management
- Token lifecycle management
- Performance optimization for notifications

```sql
CREATE TABLE push_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    
    -- Token Information
    device_token VARCHAR(255) NOT NULL,
    platform ENUM('android', 'ios', 'web') NOT NULL,
    device_id VARCHAR(255) NULL,
    device_model VARCHAR(100) NULL,
    
    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    is_verified BOOLEAN DEFAULT FALSE,
    
    -- Notification Preferences
    order_notifications BOOLEAN DEFAULT TRUE,
    promotional_notifications BOOLEAN DEFAULT TRUE,
    system_notifications BOOLEAN DEFAULT TRUE,
    
    -- Metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_used_at TIMESTAMP NULL,
    
    -- Indexes
    INDEX idx_user_tokens (user_id, is_active),
    INDEX idx_platform (platform, is_active),
    INDEX idx_device_token (device_token),
    UNIQUE KEY unique_user_token (user_id, device_token),
    
    -- Foreign Keys
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### 4. Real-time Events System

#### `real_time_events` Table
**Purpose**: Support WebSocket/SSE for real-time features
**Primary Functions**: Event queuing, real-time broadcasting, event history

**Key Features**:
- Event queuing and processing
- Priority-based event handling
- Retry mechanism for failed events
- Event expiration management

**Design Considerations**:
- Event type categorization
- Processing status tracking
- Retry logic implementation
- Performance optimization for real-time processing

```sql
CREATE TABLE real_time_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Event Information
    event_type VARCHAR(100) NOT NULL,
    event_subtype VARCHAR(100) NULL,
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    
    -- Target Information
    user_id BIGINT UNSIGNED NULL,
    order_id VARCHAR(255) NULL,
    driver_id BIGINT UNSIGNED NULL,
    vendor_id BIGINT UNSIGNED NULL,
    
    -- Event Data
    event_data JSON NOT NULL,
    metadata JSON NULL,
    
    -- Processing Status
    is_processed BOOLEAN DEFAULT FALSE,
    is_broadcasted BOOLEAN DEFAULT FALSE,
    retry_count INT UNSIGNED DEFAULT 0,
    max_retries INT UNSIGNED DEFAULT 3,
    
    -- Timing
    scheduled_at TIMESTAMP NULL,
    processed_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    
    -- Metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_event_type (event_type, is_processed),
    INDEX idx_user_events (user_id, created_at),
    INDEX idx_order_events (order_id, created_at),
    INDEX idx_processing (is_processed, priority, created_at),
    INDEX idx_scheduled (scheduled_at, is_processed),
    INDEX idx_expires (expires_at, is_processed),
    
    -- Foreign Keys
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES order_tracking(order_id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE
);
```

### 5. Cloud Services Configuration

#### `system_settings` Table
**Purpose**: Manage optional cloud services configuration
**Primary Functions**: Service enable/disable, provider selection, API key management

**Key Features**:
- Service configuration management
- Provider selection options
- API key storage and management
- Fallback configuration support

**Design Considerations**:
- Secure API key storage
- Service dependency management
- Configuration validation
- Admin panel integration

```sql
CREATE TABLE system_settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Setting Information
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    setting_type ENUM('string', 'integer', 'boolean', 'json', 'array') DEFAULT 'string',
    
    -- Service Information
    service_category ENUM('maps', 'push_notifications', 'file_storage', 'real_time') NULL,
    provider_name VARCHAR(50) NULL,
    
    -- Status
    is_enabled BOOLEAN DEFAULT TRUE,
    is_required BOOLEAN DEFAULT FALSE,
    
    -- Configuration
    config_data JSON NULL,
    fallback_value TEXT NULL,
    
    -- Metadata
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_service_category (service_category, is_enabled),
    INDEX idx_provider (provider_name, is_enabled),
    INDEX idx_required (is_required, is_enabled)
);
```

### 6. Notification History

#### `notification_history` Table
**Purpose**: Track notification delivery and engagement
**Primary Functions**: Delivery tracking, analytics, user engagement

**Key Features**:
- Delivery status tracking
- Engagement analytics
- Error handling and retry logic
- Provider-specific tracking

**Design Considerations**:
- Delivery confirmation tracking
- User engagement metrics
- Error analysis and reporting
- Performance optimization

```sql
CREATE TABLE notification_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Notification Information
    notification_type VARCHAR(100) NOT NULL,
    title VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    data JSON NULL,
    
    -- Target Information
    user_id BIGINT UNSIGNED NOT NULL,
    device_token VARCHAR(255) NULL,
    platform ENUM('android', 'ios', 'web') NOT NULL,
    
    -- Delivery Status
    status ENUM('pending', 'sent', 'delivered', 'failed', 'opened') DEFAULT 'pending',
    provider VARCHAR(50) NOT NULL,
    provider_message_id VARCHAR(255) NULL,
    
    -- Engagement Tracking
    sent_at TIMESTAMP NULL,
    delivered_at TIMESTAMP NULL,
    opened_at TIMESTAMP NULL,
    click_count INT UNSIGNED DEFAULT 0,
    
    -- Error Information
    error_message TEXT NULL,
    retry_count INT UNSIGNED DEFAULT 0,
    
    -- Metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_user_notifications (user_id, created_at),
    INDEX idx_status (status, created_at),
    INDEX idx_provider (provider, status),
    INDEX idx_type (notification_type, created_at),
    
    -- Foreign Keys
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

## Performance Optimization Strategy

### 1. Indexing Strategy
**Primary Indexes**:
- Order tracking by status and customer
- Driver locations by online status and service type
- Push tokens by user and platform
- Real-time events by processing status

**Composite Indexes**:
- Order tracking composite (status, is_active, created_at)
- Driver location composite (is_online, service_type, last_update)
- Push token composite (user_id, platform, is_active)

**Spatial Indexes**:
- Driver location spatial index
- Order pickup/delivery location spatial indexes

### 2. Query Optimization
**Common Query Patterns**:
- Nearby driver search with spatial queries
- Order status updates with timestamp filtering
- User notification delivery with platform targeting
- Real-time event processing with priority ordering

**Optimization Techniques**:
- Query result caching
- Database connection pooling
- Read replica usage for analytics
- Partitioning for large datasets

### 3. Caching Strategy
**Cache Levels**:
- Application-level caching for frequently accessed data
- Database query result caching
- Real-time event caching
- User session caching

**Cache Invalidation**:
- Time-based cache expiration
- Event-driven cache invalidation
- Manual cache clearing for critical updates

## Data Migration Approach

### 1. Migration Phases
**Phase 1: Schema Setup**
- Create new MySQL tables
- Set up indexes and constraints
- Configure spatial data types
- Implement data validation

**Phase 2: Data Migration**
- Export Firebase data to JSON format
- Transform data to MySQL schema
- Import data using Laravel seeders
- Verify data integrity and consistency

**Phase 3: Application Integration**
- Update Laravel models and relationships
- Implement new service classes
- Update controllers and API endpoints
- Test functionality with migrated data

**Phase 4: Real-time Features**
- Implement WebSocket/SSE endpoints
- Set up event broadcasting system
- Migrate push notification system
- Test real-time functionality

**Phase 5: Performance Optimization**
- Optimize database queries
- Implement caching strategies
- Set up monitoring and analytics
- Performance testing and tuning

### 2. Data Integrity
**Validation Rules**:
- Foreign key constraints for data consistency
- Check constraints for data validation
- Unique constraints for business rules
- Not null constraints for required fields

**Data Quality**:
- Data cleansing and normalization
- Duplicate detection and removal
- Format standardization
- Historical data preservation

## Backup and Recovery Strategy

### 1. Backup Strategy
**Backup Types**:
- Full database backups (daily)
- Incremental backups (hourly)
- Transaction log backups (real-time)
- Configuration backups (weekly)

**Backup Storage**:
- Local backup storage
- Cloud backup storage
- Offsite backup replication
- Backup verification and testing

### 2. Recovery Strategy
**Recovery Options**:
- Point-in-time recovery
- Full database restore
- Selective table restore
- Configuration restore

**Recovery Testing**:
- Regular recovery drills
- Backup integrity verification
- Recovery time objectives
- Data loss prevention measures

## Monitoring and Analytics

### 1. Performance Monitoring
**Key Metrics**:
- Query response times
- Database connection usage
- Index usage statistics
- Cache hit rates

**Monitoring Tools**:
- Database performance monitoring
- Query analysis tools
- Real-time alerting
- Performance dashboards

### 2. Business Analytics
**Analytics Data**:
- Order completion rates
- Driver performance metrics
- Customer satisfaction scores
- Revenue and cost analytics

**Reporting Tools**:
- Automated report generation
- Real-time analytics dashboards
- Custom report creation
- Data export capabilities

## Security Considerations

### 1. Data Security
**Encryption**:
- Database-level encryption
- API key encryption
- Sensitive data masking
- Transport layer security

**Access Control**:
- Role-based access control
- Database user permissions
- API authentication
- Audit logging

### 2. Compliance
**Data Protection**:
- GDPR compliance measures
- Data retention policies
- Privacy protection controls
- Consent management

**Audit Requirements**:
- Data access logging
- Change tracking
- Compliance reporting
- Security monitoring

This database design provides a comprehensive foundation for migrating from Firebase to MySQL while maintaining all real-time functionality, performance requirements, and business needs. 