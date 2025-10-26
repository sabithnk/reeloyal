# Migration File 1: Order Tracking Table

## File Information
**Filename**: `2024_01_15_000001_create_order_tracking_table.php`
**Purpose**: Create the main order tracking table to replace Firebase Firestore
**Status**: Ready for Implementation

## Migration Details

### Table Purpose
Replace Firebase Firestore for real-time order tracking with MySQL-based solution that provides:
- Real-time order status tracking
- Driver assignment management
- Location data storage
- Payment status tracking
- Performance optimization with indexes

### Table Structure

#### Core Fields
- `id` - Primary key (BIGINT UNSIGNED AUTO_INCREMENT)
- `order_id` - Unique order identifier (VARCHAR(255) UNIQUE)
- `order_type` - Type of order (ENUM: food, parcel, cab, rental, ondemand)
- `status` - Order status (ENUM: pending, accepted, preparing, ready, assigned, picked_up, in_transit, delivered, cancelled, failed)

#### User Relationships
- `customer_id` - Customer reference (BIGINT UNSIGNED, Foreign Key)
- `vendor_id` - Vendor reference (BIGINT UNSIGNED, Foreign Key, nullable)
- `driver_id` - Driver reference (BIGINT UNSIGNED, Foreign Key, nullable)

#### Location Data
- `pickup_latitude` - Pickup location latitude (DECIMAL(10,8), nullable)
- `pickup_longitude` - Pickup location longitude (DECIMAL(10,8), nullable)
- `delivery_latitude` - Delivery location latitude (DECIMAL(10,8), nullable)
- `delivery_longitude` - Delivery location longitude (DECIMAL(10,8), nullable)
- `current_latitude` - Current location latitude (DECIMAL(10,8), nullable)
- `current_longitude` - Current location longitude (DECIMAL(10,8), nullable)

#### Timing Information
- `estimated_pickup_time` - Estimated pickup time (TIMESTAMP, nullable)
- `estimated_delivery_time` - Estimated delivery time (TIMESTAMP, nullable)
- `actual_pickup_time` - Actual pickup time (TIMESTAMP, nullable)
- `actual_delivery_time` - Actual delivery time (TIMESTAMP, nullable)

#### Order Details
- `total_amount` - Total order amount (DECIMAL(10,2), default 0.00)
- `delivery_fee` - Delivery fee (DECIMAL(10,2), default 0.00)
- `payment_status` - Payment status (ENUM: pending, paid, failed, refunded, default pending)
- `payment_method` - Payment method (VARCHAR(50), nullable)

#### Real-time Features
- `last_status_update` - Last status update timestamp (TIMESTAMP, auto-update)
- `is_active` - Order active status (BOOLEAN, default TRUE)

#### Metadata
- `created_at` - Creation timestamp (TIMESTAMP, default CURRENT_TIMESTAMP)
- `updated_at` - Update timestamp (TIMESTAMP, auto-update)

### Indexes for Performance

#### Primary Indexes
- `PRIMARY KEY` on `id`
- `UNIQUE KEY` on `order_id`

#### Performance Indexes
- `idx_order_status` on `(order_id, status)` - For order status queries
- `idx_customer_orders` on `(customer_id, created_at)` - For customer order history
- `idx_vendor_orders` on `(vendor_id, created_at)` - For vendor order management
- `idx_driver_orders` on `(driver_id, created_at)` - For driver order history
- `idx_status_active` on `(status, is_active)` - For active order filtering
- `idx_location` on `(pickup_latitude, pickup_longitude)` - For location-based queries
- `idx_timing` on `(estimated_delivery_time, status)` - For delivery time queries

### Foreign Key Constraints
- `customer_id` → `users(id)` ON DELETE CASCADE
- `vendor_id` → `vendors(id)` ON DELETE SET NULL
- `driver_id` → `users(id)` ON DELETE SET NULL

### Spatial Data Support
- Future enhancement: Add spatial columns for advanced location queries
- `pickup_location` POINT - For spatial pickup location queries
- `delivery_location` POINT - For spatial delivery location queries
- `current_location` POINT - For spatial current location queries

## Implementation Strategy

### Migration Approach
1. **Create Table**: Create the main table structure
2. **Add Indexes**: Add performance indexes
3. **Add Constraints**: Add foreign key constraints
4. **Test Migration**: Verify migration works correctly
5. **Rollback Support**: Ensure proper rollback functionality

### Data Migration Strategy
1. **Incremental Migration**: Migrate data in phases
2. **Data Validation**: Validate all migrated data
3. **Performance Testing**: Test query performance
4. **Rollback Plan**: Plan for rollback if needed

### Performance Considerations
1. **Index Optimization**: Strategic index placement for common queries
2. **Query Optimization**: Optimize for real-time operations
3. **Caching Strategy**: Cache frequently accessed data
4. **Monitoring**: Monitor query performance

## Business Logic Integration

### Order Status Management
- Track order status changes in real-time
- Support multiple order types (food, parcel, cab, rental, ondemand)
- Maintain order history and audit trail

### Driver Assignment
- Track driver assignment and changes
- Support driver reassignment scenarios
- Maintain driver order history

### Location Tracking
- Store pickup and delivery locations
- Track current order location
- Support real-time location updates

### Payment Integration
- Track payment status changes
- Support multiple payment methods
- Maintain payment history

## Testing Strategy

### Unit Testing
- Test table creation and structure
- Test index functionality
- Test foreign key constraints
- Test data insertion and retrieval

### Integration Testing
- Test with existing user/vendor/driver tables
- Test order status workflows
- Test location data handling
- Test payment status workflows

### Performance Testing
- Test query performance with large datasets
- Test index effectiveness
- Test concurrent access patterns
- Test real-time update performance

## Success Criteria

### Technical Metrics
- **Migration Success**: Table created successfully
- **Index Performance**: Query response time < 100ms
- **Data Integrity**: Foreign key constraints working
- **Rollback Success**: Migration can be rolled back

### Business Metrics
- **Order Tracking**: Real-time order status updates
- **Driver Assignment**: Efficient driver assignment queries
- **Location Queries**: Fast location-based searches
- **Payment Tracking**: Accurate payment status tracking

## Next Steps

### Immediate Actions
1. Create the migration file
2. Test migration on development environment
3. Verify table structure and indexes
4. Test basic CRUD operations

### Follow-up Actions
1. Create OrderTracking model
2. Implement model relationships
3. Add business logic methods
4. Create comprehensive tests

This migration file provides the foundation for replacing Firebase Firestore with MySQL-based order tracking while maintaining all functionality and improving performance. 