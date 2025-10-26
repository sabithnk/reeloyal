# Migration File 4: Real-Time Events Table

## File Information
**Filename**: `2024_01_15_000004_create_real_time_events_table.php`
**Purpose**: Create real-time events table for WebSocket/SSE support
**Status**: Ready for Implementation

## Migration Details

### Table Purpose
Support WebSocket/SSE for real-time features with MySQL-based solution that provides:
- Event queuing and processing
- Priority-based event handling
- Retry mechanism for failed events
- Event expiration management
- Real-time event broadcasting

### Table Structure

#### Core Fields
- `id` - Primary key (BIGINT UNSIGNED AUTO_INCREMENT)

#### Event Information
- `event_type` - Event type identifier (VARCHAR(100), NOT NULL)
- `event_subtype` - Event subtype (VARCHAR(100), nullable)
- `priority` - Event priority (ENUM: low, medium, high, critical, default medium)

#### Target Information
- `user_id` - Target user (BIGINT UNSIGNED, Foreign Key, nullable)
- `order_id` - Target order (VARCHAR(255), nullable)
- `driver_id` - Target driver (BIGINT UNSIGNED, Foreign Key, nullable)
- `vendor_id` - Target vendor (BIGINT UNSIGNED, Foreign Key, nullable)

#### Event Data
- `event_data` - Event payload (JSON, NOT NULL)
- `metadata` - Additional metadata (JSON, nullable)

#### Processing Status
- `is_processed` - Processing status (BOOLEAN, default FALSE)
- `is_broadcasted` - Broadcasting status (BOOLEAN, default FALSE)
- `retry_count` - Retry attempts (INT UNSIGNED, default 0)
- `max_retries` - Maximum retry attempts (INT UNSIGNED, default 3)

#### Timing
- `scheduled_at` - Scheduled processing time (TIMESTAMP, nullable)
- `processed_at` - Processing completion time (TIMESTAMP, nullable)
- `expires_at` - Event expiration time (TIMESTAMP, nullable)

#### Metadata
- `created_at` - Creation timestamp (TIMESTAMP, default CURRENT_TIMESTAMP)
- `updated_at` - Update timestamp (TIMESTAMP, auto-update)

### Indexes for Performance

#### Primary Indexes
- `PRIMARY KEY` on `id`

#### Performance Indexes
- `idx_event_type` on `(event_type, is_processed)` - For event type queries
- `idx_user_events` on `(user_id, created_at)` - For user-specific events
- `idx_order_events` on `(order_id, created_at)` - For order-specific events
- `idx_processing` on `(is_processed, priority, created_at)` - For processing queue
- `idx_scheduled` on `(scheduled_at, is_processed)` - For scheduled events
- `idx_expires` on `(expires_at, is_processed)` - For expired events

### Foreign Key Constraints
- `user_id` → `users(id)` ON DELETE CASCADE
- `order_id` → `order_tracking(order_id)` ON DELETE CASCADE
- `driver_id` → `users(id)` ON DELETE CASCADE
- `vendor_id` → `vendors(id)` ON DELETE CASCADE

### Event Processing Flow
1. **Event Creation**: System creates event in database
2. **Event Queuing**: Event added to processing queue
3. **Event Processing**: Job processes event and broadcasts
4. **Event Delivery**: Event sent to connected clients
5. **Event Cleanup**: Processed events marked as completed

## Implementation Strategy

### Migration Approach
1. **Create Table**: Create the main table structure
2. **Add Indexes**: Add performance indexes
3. **Add Constraints**: Add foreign key constraints
4. **Test Migration**: Verify migration works correctly
5. **Event Processing**: Implement event processing logic

### Event Processing Strategy
1. **Priority Handling**: Process events by priority
2. **Retry Logic**: Implement exponential backoff retry
3. **Expiration Management**: Clean up expired events
4. **Performance Optimization**: Optimize for high event volume

### Performance Considerations
1. **Index Optimization**: Strategic index placement for event queries
2. **Event Cleanup**: Regular cleanup of processed/expired events
3. **Query Optimization**: Optimize for real-time event processing
4. **Caching**: Cache frequently accessed event data

## Business Logic Integration

### Event Types
- **Order Events**: Order status updates, assignments, completions
- **Driver Events**: Location updates, status changes, assignments
- **User Events**: Notifications, preferences, status changes
- **System Events**: System notifications, maintenance, updates

### Priority Management
- **Critical**: Immediate processing (system alerts, emergencies)
- **High**: Fast processing (order updates, driver assignments)
- **Medium**: Normal processing (notifications, status updates)
- **Low**: Background processing (analytics, cleanup)

### Retry Mechanism
- **Exponential Backoff**: Increase delay between retries
- **Maximum Retries**: Prevent infinite retry loops
- **Error Handling**: Log and handle processing errors
- **Fallback**: Alternative processing methods

### Event Expiration
- **Time-based Expiration**: Events expire after specified time
- **Automatic Cleanup**: Remove expired events
- **Performance Impact**: Reduce table size and query time
- **Data Retention**: Maintain event history as needed

## Testing Strategy

### Unit Testing
- Test table creation and structure
- Test index functionality
- Test foreign key constraints
- Test event processing logic

### Integration Testing
- Test with existing tables
- Test event creation workflows
- Test processing queue functionality
- Test retry and expiration logic

### Performance Testing
- Test event processing performance
- Test high-volume event handling
- Test concurrent event processing
- Test cleanup process performance

## Success Criteria

### Technical Metrics
- **Migration Success**: Table created successfully
- **Event Performance**: Event processing response time < 100ms
- **Data Integrity**: Foreign key constraints working
- **Processing Efficiency**: High event processing success rate

### Business Metrics
- **Event Delivery**: Successful event delivery to clients
- **Real-time Updates**: Fast real-time update delivery
- **System Reliability**: Reliable event processing
- **Performance**: Efficient event handling

## Next Steps

### Immediate Actions
1. Create the migration file
2. Test event creation and processing
3. Verify queue functionality
4. Test retry and expiration logic

### Follow-up Actions
1. Create RealTimeEvent model
2. Implement event processing methods
3. Add queue management logic
4. Create comprehensive tests

This migration file provides the foundation for real-time event processing with MySQL while maintaining all functionality and improving performance through proper indexing and queue management. 