# Cloud Services Implementation Guide
## eMart V6.3 - Optional Cloud Services with Local Fallbacks

This implementation provides a comprehensive solution for managing optional cloud services with automatic fallbacks to local alternatives. All services can be enabled/disabled from the admin panel.

---

## 🎯 Overview

### What This Implementation Provides

1. **Google Maps Services**
   - Google Maps API (Paid)
   - OpenStreetMap (Free fallback)

2. **Push Notifications**
   - Firebase Cloud Messaging (Free)
   - OneSignal (Free tier)
   - Pusher Beams (Paid)

3. **File Storage**
   - Local Storage (Free)
   - AWS S3 (Paid)
   - DigitalOcean Spaces (Paid)
   - cPanel FTP (Free)

4. **Real-time Features**
   - Pusher (Paid)
   - WebSocket (Free)
   - Server-Sent Events (Free)

---

## 🚀 Installation & Setup

### 1. Database Migration

```bash
# Run the migration
php artisan migrate

# Run the seeder
php artisan db:seed --class=SystemSettingsSeeder
```

### 2. Add Routes to Admin Panel

Add these routes to `routes/web.php`:

```php
// Cloud Services Routes
Route::prefix('cloud-services')->group(function () {
    Route::get('/', [CloudServicesController::class, 'index'])->name('cloud-services.index');
    Route::post('/google-maps', [CloudServicesController::class, 'updateGoogleMaps'])->name('cloud-services.google-maps');
    Route::post('/push-notifications', [CloudServicesController::class, 'updatePushNotifications'])->name('cloud-services.push-notifications');
    Route::post('/file-storage', [CloudServicesController::class, 'updateFileStorage'])->name('cloud-services.file-storage');
    Route::post('/realtime', [CloudServicesController::class, 'updateRealtime'])->name('cloud-services.realtime');
    Route::post('/test-google-maps', [CloudServicesController::class, 'testGoogleMaps'])->name('cloud-services.test-google-maps');
    Route::post('/test-push-notification', [CloudServicesController::class, 'testPushNotification'])->name('cloud-services.test-push-notification');
    Route::post('/test-file-upload', [CloudServicesController::class, 'testFileUpload'])->name('cloud-services.test-file-upload');
    Route::get('/status', [CloudServicesController::class, 'getServiceStatus'])->name('cloud-services.status');
});
```

### 3. Environment Variables

Add these to your `.env` file:

```env
# Google Maps
GOOGLE_MAPS_API_KEY=your_google_maps_api_key

# Push Notifications
FCM_SERVER_KEY=your_fcm_server_key
ONESIGNAL_APP_ID=your_onesignal_app_id
ONESIGNAL_REST_API_KEY=your_onesignal_rest_api_key
PUSHER_BEAMS_INSTANCE_ID=your_pusher_beams_instance_id
PUSHER_BEAMS_SECRET_KEY=your_pusher_beams_secret_key

# File Storage
AWS_ACCESS_KEY_ID=your_aws_access_key
AWS_SECRET_ACCESS_KEY=your_aws_secret_key
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=your_s3_bucket

DIGITALOCEAN_ACCESS_KEY_ID=your_do_access_key
DIGITALOCEAN_SECRET_ACCESS_KEY=your_do_secret_key
DIGITALOCEAN_DEFAULT_REGION=nyc3
DIGITALOCEAN_BUCKET=your_do_bucket
DIGITALOCEAN_ENDPOINT=https://nyc3.digitaloceanspaces.com

CPANEL_HOST=your_domain.com
CPANEL_USERNAME=your_cpanel_username
CPANEL_PASSWORD=your_cpanel_password
CPANEL_PORT=21
CPANEL_ROOT=/public_html

# Real-time
PUSHER_APP_ID=your_pusher_app_id
PUSHER_APP_KEY=your_pusher_app_key
PUSHER_APP_SECRET=your_pusher_app_secret
PUSHER_APP_CLUSTER=us2
```

---

## 📋 Usage Examples

### 1. Google Maps Services

```php
use App\Helpers\CloudServiceHelper;

// Geocode an address
$result = CloudServiceHelper::geocode("123 Main St, New York, NY");
if ($result['success']) {
    echo "Latitude: " . $result['latitude'];
    echo "Longitude: " . $result['longitude'];
    echo "Address: " . $result['formatted_address'];
}

// Reverse geocode coordinates
$result = CloudServiceHelper::reverseGeocode(40.7128, -74.0060);
if ($result['success']) {
    echo "Address: " . $result['address'];
}
```

### 2. Push Notifications

```php
// Send push notification
$tokens = ['device_token_1', 'device_token_2'];
$result = CloudServiceHelper::sendPushNotification(
    $tokens,
    "Order Update",
    "Your order has been delivered",
    ['order_id' => '123', 'type' => 'delivery']
);

if ($result['success']) {
    echo "Notification sent successfully";
}
```

### 3. File Storage

```php
// Upload file
$file = $request->file('image');
$result = CloudServiceHelper::uploadFile($file, 'products');

if ($result['success']) {
    echo "File URL: " . $result['url'];
    echo "File Path: " . $result['path'];
}

// Delete file
$result = CloudServiceHelper::deleteFile('products/image.jpg');
if ($result['success']) {
    echo "File deleted successfully";
}
```

### 4. Real-time Broadcasting

```php
// Broadcast event
$result = CloudServiceHelper::broadcastEvent(
    'order.123',
    'status_updated',
    ['status' => 'delivered', 'timestamp' => now()]
);

if ($result['success']) {
    echo "Event broadcasted successfully";
}
```

---

## 🔧 Admin Panel Configuration

### Accessing Cloud Services Settings

1. Navigate to Admin Panel
2. Go to `Cloud Services` section
3. Configure each service as needed

### Service Configuration Options

#### Google Maps
- **Enable/Disable**: Toggle Google Maps services
- **Provider**: Choose between Google Maps (paid) or OpenStreetMap (free)
- **API Key**: Enter Google Maps API key (required for Google provider)

#### Push Notifications
- **Enable/Disable**: Toggle push notifications
- **Provider**: Choose between FCM (free), OneSignal (free tier), or Pusher Beams (paid)
- **Provider-specific settings**: Configure API keys and credentials

#### File Storage
- **Enable/Disable**: Toggle cloud file storage
- **Provider**: Choose between Local, AWS S3, DigitalOcean Spaces, or cPanel
- **Provider-specific settings**: Configure access keys, regions, and buckets

#### Real-time Features
- **Enable/Disable**: Toggle real-time features
- **Provider**: Choose between Pusher (paid), WebSocket (free), or SSE (free)
- **Provider-specific settings**: Configure Pusher credentials

---

## 💰 Cost Analysis

### Free Tier (Recommended for Startups)

| Service | Provider | Cost | Features |
|---------|----------|------|----------|
| Maps | OpenStreetMap | $0/month | Basic geocoding, limited features |
| Push Notifications | FCM | $0/month | Unlimited notifications |
| File Storage | Local/cPanel | $0/month | Limited by server space |
| Real-time | SSE | $0/month | Basic real-time updates |

**Total Monthly Cost: $0**

### Paid Tier (Recommended for Scale)

| Service | Provider | Cost | Features |
|---------|----------|------|----------|
| Maps | Google Maps | $5-50/month | Advanced features, better accuracy |
| Push Notifications | FCM | $0/month | Unlimited notifications |
| File Storage | AWS S3 | $5-20/month | Scalable, reliable |
| Real-time | Pusher | $20-50/month | Advanced real-time features |

**Total Monthly Cost: $30-120/month**

---

## 🔄 Migration from Firebase

### Step-by-Step Migration Process

#### 1. Database Migration
```sql
-- Create system_settings table
php artisan migrate

-- Seed default settings
php artisan db:seed --class=SystemSettingsSeeder
```

#### 2. Update Existing Code

Replace Firebase calls with CloudServiceHelper:

```php
// OLD: Firebase Firestore
$firestore = firebase.firestore();
$doc = await firestore.collection('orders').doc(orderId).get();

// NEW: Laravel Database
$order = Order::where('order_id', $orderId)->first();
```

```php
// OLD: Firebase Storage
firebase.storage().ref('images').put(file);

// NEW: CloudServiceHelper
$result = CloudServiceHelper::uploadFile($file, 'images');
```

```php
// OLD: Firebase Functions
firebase.functions().httpsCallable('sendNotification')(data);

// NEW: CloudServiceHelper
CloudServiceHelper::sendPushNotification($tokens, $title, $body, $data);
```

#### 3. Update Frontend Code

Replace Firebase JavaScript with Laravel API calls:

```javascript
// OLD: Firebase Real-time
firebase.firestore().collection('orders').onSnapshot(snapshot => {
    // Handle updates
});

// NEW: Server-Sent Events
const eventSource = new EventSource('/api/orders/updates');
eventSource.onmessage = function(event) {
    const data = JSON.parse(event.data);
    // Handle updates
};
```

---

## 🛠️ Advanced Configuration

### Custom Storage Drivers

You can add custom storage drivers by extending the CloudServicesManager:

```php
// app/Services/CustomStorageService.php
class CustomStorageService
{
    public function upload($file, $path)
    {
        // Custom upload logic
    }
    
    public function delete($path)
    {
        // Custom delete logic
    }
}
```

### Custom Push Providers

Add custom push notification providers:

```php
// app/Services/CustomPushService.php
class CustomPushService
{
    public function send($tokens, $title, $body, $data)
    {
        // Custom push logic
    }
}
```

### Custom Maps Providers

Add custom maps providers:

```php
// app/Services/CustomMapsService.php
class CustomMapsService
{
    public function geocode($address)
    {
        // Custom geocoding logic
    }
}
```

---

## 🔍 Testing

### Test Each Service

1. **Google Maps Test**
   - Go to Cloud Services admin panel
   - Click "Test Geocoding"
   - Enter an address and verify coordinates

2. **Push Notification Test**
   - Click "Test Notification"
   - Enter device token and message
   - Verify notification is received

3. **File Upload Test**
   - Click "Test File Upload"
   - Select a file and verify upload
   - Check file is accessible via URL

4. **Real-time Test**
   - Enable real-time features
   - Test broadcasting events
   - Verify frontend receives updates

---

## 📊 Monitoring & Logging

### Service Status Monitoring

```php
// Check service status
$status = CloudServiceHelper::getFrontendSettings();

// Monitor in admin panel
Route::get('/cloud-services/status', [CloudServicesController::class, 'getServiceStatus']);
```

### Error Logging

All cloud service errors are automatically logged:

```php
// Check logs
tail -f storage/logs/laravel.log | grep "CloudServices"
```

---

## 🚨 Troubleshooting

### Common Issues

1. **Google Maps API Key Invalid**
   - Verify API key in Google Cloud Console
   - Check billing is enabled
   - Verify API is enabled

2. **Push Notifications Not Working**
   - Verify FCM server key
   - Check device tokens are valid
   - Test with simple message first

3. **File Upload Failing**
   - Check storage permissions
   - Verify cloud credentials
   - Check disk space

4. **Real-time Not Working**
   - Verify Pusher credentials
   - Check WebSocket server is running
   - Test SSE endpoint

### Debug Mode

Enable debug mode to see detailed error messages:

```php
// In .env
APP_DEBUG=true
LOG_LEVEL=debug
```

---

## 📈 Performance Optimization

### Caching

```php
// Cache service settings
$settings = Cache::remember('cloud_services_settings', 3600, function () {
    return CloudServiceHelper::getFrontendSettings();
});
```

### Queue Jobs

```php
// Queue push notifications
CloudServiceHelper::sendPushNotification($tokens, $title, $body, $data);

// Queue file uploads
CloudServiceHelper::uploadFile($file, $path);
```

### Database Optimization

```sql
-- Add indexes for better performance
ALTER TABLE system_settings ADD INDEX idx_key_active (key, is_active);
ALTER TABLE push_tokens ADD INDEX idx_user_active (user_id, is_active);
```

---

## 🔐 Security Considerations

### API Key Management

- Store API keys in environment variables
- Rotate keys regularly
- Use least privilege principle
- Monitor API usage

### File Upload Security

```php
// Validate file types
$request->validate([
    'file' => 'required|file|mimes:jpg,jpeg,png,gif|max:5120'
]);

// Scan for viruses
$scanner = new VirusScanner();
if (!$scanner->scan($file)) {
    return response()->json(['error' => 'File contains virus'], 400);
}
```

### Rate Limiting

```php
// Rate limit API calls
Route::middleware(['throttle:60,1'])->group(function () {
    Route::post('/cloud-services/test-google-maps', [CloudServicesController::class, 'testGoogleMaps']);
});
```

---

## 📚 Additional Resources

### Documentation Links

- [Google Maps API Documentation](https://developers.google.com/maps/documentation)
- [Firebase Cloud Messaging](https://firebase.google.com/docs/cloud-messaging)
- [OneSignal Documentation](https://documentation.onesignal.com/)
- [AWS S3 Documentation](https://docs.aws.amazon.com/s3/)
- [Pusher Documentation](https://pusher.com/docs)

### Support

For issues and questions:
1. Check the troubleshooting section
2. Review Laravel logs
3. Test individual services
4. Contact support team

---

This implementation provides maximum flexibility while keeping costs minimal. You can start with all free services and upgrade to paid services as your business grows. 