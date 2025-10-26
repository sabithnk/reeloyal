# Flutter SDK Integration: Phase 3 Implementation

## Overview
This document outlines the implementation of a Flutter SDK for push notification integration, replacing Firebase Cloud Messaging with a custom Laravel-based solution.

## 1. Flutter Push Notification SDK

### 1.1 Core SDK Class

**File**: `lib/services/push_notification_service.dart`
```dart
import 'dart:convert';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

class PushNotificationService {
  static const MethodChannel _channel = MethodChannel('push_notification');
  static const EventChannel _eventChannel = EventChannel('push_notification_events');
  
  static PushNotificationService? _instance;
  static PushNotificationService get instance => _instance ??= PushNotificationService._();
  
  PushNotificationService._();

  String? _deviceToken;
  String? _userId;
  String _baseUrl = 'https://your-api-domain.com/api';
  bool _isInitialized = false;
  
  // Callbacks
  Function(Map<String, dynamic>)? _onNotificationReceived;
  Function(Map<String, dynamic>)? _onNotificationOpened;
  Function(String)? _onTokenRefresh;

  /// Initialize the push notification service
  Future<bool> initialize({
    required String baseUrl,
    String? userId,
    Function(Map<String, dynamic>)? onNotificationReceived,
    Function(Map<String, dynamic>)? onNotificationOpened,
    Function(String)? onTokenRefresh,
  }) async {
    try {
      _baseUrl = baseUrl;
      _userId = userId;
      _onNotificationReceived = onNotificationReceived;
      _onNotificationOpened = onNotificationOpened;
      _onTokenRefresh = onTokenRefresh;

      // Set up method channel
      _channel.setMethodCallHandler(_handleMethodCall);
      
      // Set up event channel
      _eventChannel.receiveBroadcastStream().listen(_handleEvent);

      // Request notification permissions
      bool hasPermission = await _requestPermissions();
      if (!hasPermission) {
        print('Push notification permissions denied');
        return false;
      }

      // Get or generate device token
      await _getDeviceToken();

      // Register with server
      if (_deviceToken != null) {
        await _registerWithServer();
      }

      _isInitialized = true;
      print('Push notification service initialized successfully');
      return true;

    } catch (e) {
      print('Failed to initialize push notification service: $e');
      return false;
    }
  }

  /// Request notification permissions
  Future<bool> _requestPermissions() async {
    try {
      final bool result = await _channel.invokeMethod('requestPermissions');
      return result;
    } catch (e) {
      print('Error requesting permissions: $e');
      return false;
    }
  }

  /// Get device token
  Future<void> _getDeviceToken() async {
    try {
      _deviceToken = await _channel.invokeMethod('getDeviceToken');
      print('Device token: $_deviceToken');
      
      // Save token locally
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('device_token', _deviceToken ?? '');
      
    } catch (e) {
      print('Error getting device token: $e');
    }
  }

  /// Register device with server
  Future<bool> _registerWithServer() async {
    try {
      if (_deviceToken == null || _userId == null) {
        return false;
      }

      final response = await http.post(
        Uri.parse('$_baseUrl/push/register'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer ${await _getAuthToken()}',
        },
        body: jsonEncode({
          'token': _deviceToken,
          'platform': Platform.isIOS ? 'ios' : 'android',
          'device_info': await _getDeviceInfo(),
        }),
      );

      if (response.statusCode == 200) {
        print('Device registered successfully');
        return true;
      } else {
        print('Failed to register device: ${response.body}');
        return false;
      }

    } catch (e) {
      print('Error registering device: $e');
      return false;
    }
  }

  /// Unregister device from server
  Future<bool> unregister() async {
    try {
      if (_deviceToken == null) {
        return false;
      }

      final response = await http.delete(
        Uri.parse('$_baseUrl/push/unregister'),
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer ${await _getAuthToken()}',
        },
        body: jsonEncode({
          'token': _deviceToken,
        }),
      );

      if (response.statusCode == 200) {
        print('Device unregistered successfully');
        return true;
      } else {
        print('Failed to unregister device: ${response.body}');
        return false;
      }

    } catch (e) {
      print('Error unregistering device: $e');
      return false;
    }
  }

  /// Update user ID
  Future<bool> updateUserId(String userId) async {
    try {
      _userId = userId;
      
      // Re-register with new user ID
      if (_deviceToken != null) {
        return await _registerWithServer();
      }
      
      return true;

    } catch (e) {
      print('Error updating user ID: $e');
      return false;
    }
  }

  /// Get device information
  Future<Map<String, dynamic>> _getDeviceInfo() async {
    return {
      'platform': Platform.isIOS ? 'ios' : 'android',
      'version': Platform.operatingSystemVersion,
      'model': Platform.isIOS ? 'iPhone' : 'Android',
      'app_version': await _getAppVersion(),
    };
  }

  /// Get app version
  Future<String> _getAppVersion() async {
    try {
      final packageInfo = await PackageInfo.fromPlatform();
      return packageInfo.version;
    } catch (e) {
      return '1.0.0';
    }
  }

  /// Get authentication token
  Future<String> _getAuthToken() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString('auth_token') ?? '';
  }

  /// Handle method channel calls
  Future<dynamic> _handleMethodCall(MethodCall call) async {
    switch (call.method) {
      case 'onTokenRefresh':
        _deviceToken = call.arguments as String;
        _onTokenRefresh?.call(_deviceToken!);
        await _registerWithServer();
        break;
        
      case 'onNotificationReceived':
        final data = Map<String, dynamic>.from(call.arguments);
        _onNotificationReceived?.call(data);
        break;
        
      case 'onNotificationOpened':
        final data = Map<String, dynamic>.from(call.arguments);
        _onNotificationOpened?.call(data);
        break;
    }
  }

  /// Handle event channel events
  void _handleEvent(dynamic event) {
    try {
      final data = Map<String, dynamic>.from(event);
      
      switch (data['type']) {
        case 'notification_received':
          _onNotificationReceived?.call(data['payload']);
          break;
          
        case 'notification_opened':
          _onNotificationOpened?.call(data['payload']);
          break;
          
        case 'token_refresh':
          _deviceToken = data['token'];
          _onTokenRefresh?.call(_deviceToken!);
          break;
      }
    } catch (e) {
      print('Error handling event: $e');
    }
  }

  /// Get current device token
  String? get deviceToken => _deviceToken;

  /// Check if service is initialized
  bool get isInitialized => _isInitialized;
}
```

### 1.2 Platform-Specific Implementation

**File**: `android/app/src/main/kotlin/com/emart/app/PushNotificationPlugin.kt`
```kotlin
package com.emart.app

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.os.Build
import androidx.core.app.NotificationCompat
import io.flutter.embedding.engine.plugins.FlutterPlugin
import io.flutter.plugin.common.MethodCall
import io.flutter.plugin.common.MethodChannel
import io.flutter.plugin.common.MethodChannel.MethodCallHandler
import io.flutter.plugin.common.MethodChannel.Result
import com.google.firebase.messaging.FirebaseMessaging

class PushNotificationPlugin: FlutterPlugin, MethodCallHandler {
    private lateinit var channel: MethodChannel
    private lateinit var context: Context
    private lateinit var notificationManager: NotificationManager

    override fun onAttachedToEngine(binding: FlutterPlugin.FlutterPluginBinding) {
        context = binding.applicationContext
        channel = MethodChannel(binding.binaryMessenger, "push_notification")
        channel.setMethodCallHandler(this)
        
        notificationManager = context.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
        createNotificationChannel()
    }

    override fun onDetachedFromEngine(binding: FlutterPlugin.FlutterPluginBinding) {
        channel.setMethodCallHandler(null)
    }

    override fun onMethodCall(call: MethodCall, result: Result) {
        when (call.method) {
            "requestPermissions" -> {
                // Permissions are handled by FCM
                result.success(true)
            }
            "getDeviceToken" -> {
                getDeviceToken(result)
            }
            else -> {
                result.notImplemented()
            }
        }
    }

    private fun getDeviceToken(result: Result) {
        FirebaseMessaging.getInstance().token.addOnCompleteListener { task ->
            if (task.isSuccessful) {
                val token = task.result
                result.success(token)
            } else {
                result.error("TOKEN_ERROR", "Failed to get device token", null)
            }
        }
    }

    private fun createNotificationChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = NotificationChannel(
                "emart_notifications",
                "eMart Notifications",
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "eMart push notifications"
                enableLights(true)
                enableVibration(true)
            }
            notificationManager.createNotificationChannel(channel)
        }
    }
}
```

**File**: `ios/Runner/AppDelegate.swift`
```swift
import UIKit
import Flutter
import UserNotifications

@UIApplicationMain
@objc class AppDelegate: FlutterAppDelegate {
    override func application(
        _ application: UIApplication,
        didFinishLaunchingWithOptions launchOptions: [UIApplication.LaunchOptionsKey: Any]?
    ) -> Bool {
        
        // Set up push notification channel
        let controller = window?.rootViewController as! FlutterViewController
        let pushChannel = FlutterMethodChannel(
            name: "push_notification",
            binaryMessenger: controller.binaryMessenger
        )
        
        pushChannel.setMethodCallHandler { [weak self] (call, result) in
            switch call.method {
            case "requestPermissions":
                self?.requestPermissions(result: result)
            case "getDeviceToken":
                self?.getDeviceToken(result: result)
            default:
                result(FlutterMethodNotImplemented)
            }
        }
        
        GeneratedPluginRegistrant.register(with: self)
        return super.application(application, didFinishLaunchingWithOptions: launchOptions)
    }
    
    private func requestPermissions(result: @escaping FlutterResult) {
        UNUserNotificationCenter.current().requestAuthorization(
            options: [.alert, .badge, .sound]
        ) { granted, error in
            DispatchQueue.main.async {
                result(granted)
            }
        }
    }
    
    private func getDeviceToken(result: @escaping FlutterResult) {
        DispatchQueue.main.async {
            if let token = Messaging.messaging().fcmToken {
                result(token)
            } else {
                result(FlutterError(code: "TOKEN_ERROR", message: "Failed to get device token", details: nil))
            }
        }
    }
    
    // Handle notification when app is in foreground
    override func userNotificationCenter(
        _ center: UNUserNotificationCenter,
        willPresent notification: UNNotification,
        withCompletionHandler completionHandler: @escaping (UNNotificationPresentationOptions) -> Void
    ) {
        let userInfo = notification.request.content.userInfo
        
        // Send to Flutter
        let controller = window?.rootViewController as! FlutterViewController
        let eventChannel = FlutterEventChannel(
            name: "push_notification_events",
            binaryMessenger: controller.binaryMessenger
        )
        
        let eventData: [String: Any] = [
            "type": "notification_received",
            "payload": userInfo
        ]
        
        eventChannel.send(eventData)
        
        completionHandler([.alert, .badge, .sound])
    }
    
    // Handle notification tap
    override func userNotificationCenter(
        _ center: UNUserNotificationCenter,
        didReceive response: UNNotificationResponse,
        withCompletionHandler completionHandler: @escaping () -> Void
    ) {
        let userInfo = response.notification.request.content.userInfo
        
        // Send to Flutter
        let controller = window?.rootViewController as! FlutterViewController
        let eventChannel = FlutterEventChannel(
            name: "push_notification_events",
            binaryMessenger: controller.binaryMessenger
        )
        
        let eventData: [String: Any] = [
            "type": "notification_opened",
            "payload": userInfo
        ]
        
        eventChannel.send(eventData)
        
        completionHandler()
    }
}
```

## 2. Flutter App Integration

### 2.1 Main App Integration

**File**: `lib/main.dart`
```dart
import 'package:flutter/material.dart';
import 'package:emart_app/services/push_notification_service.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  
  // Initialize push notification service
  await PushNotificationService.instance.initialize(
    baseUrl: 'https://your-api-domain.com/api',
    userId: 'user_id_here', // Set after user login
    onNotificationReceived: (data) {
      print('Notification received: $data');
      // Handle notification received
    },
    onNotificationOpened: (data) {
      print('Notification opened: $data');
      // Handle notification opened
      _handleNotificationOpen(data);
    },
    onTokenRefresh: (token) {
      print('Token refreshed: $token');
      // Handle token refresh
    },
  );
  
  runApp(MyApp());
}

void _handleNotificationOpen(Map<String, dynamic> data) {
  // Navigate to appropriate screen based on notification data
  if (data['type'] == 'order_update') {
    // Navigate to order details
    Navigator.pushNamed(context, '/order-details', arguments: data['order_id']);
  } else if (data['type'] == 'promotional') {
    // Navigate to promotional screen
    Navigator.pushNamed(context, '/promotional', arguments: data['offer_id']);
  }
}

class MyApp extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'eMart',
      theme: ThemeData(
        primarySwatch: Colors.blue,
      ),
      home: HomePage(),
    );
  }
}

class HomePage extends StatefulWidget {
  @override
  _HomePageState createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  @override
  void initState() {
    super.initState();
    _updateUserId();
  }

  Future<void> _updateUserId() async {
    // Update user ID after login
    final userId = await _getCurrentUserId();
    if (userId != null) {
      await PushNotificationService.instance.updateUserId(userId);
    }
  }

  Future<String?> _getCurrentUserId() async {
    // Get current user ID from your auth system
    return 'current_user_id';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('eMart'),
      ),
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Text('Push Notification Status:'),
            Text(
              PushNotificationService.instance.isInitialized 
                ? 'Initialized' 
                : 'Not Initialized',
              style: TextStyle(
                color: PushNotificationService.instance.isInitialized 
                  ? Colors.green 
                  : Colors.red,
              ),
            ),
            SizedBox(height: 20),
            Text('Device Token:'),
            Text(
              PushNotificationService.instance.deviceToken ?? 'Not available',
              style: TextStyle(fontSize: 12),
            ),
          ],
        ),
      ),
    );
  }
}
```

## 3. Background Notification Handling

### 3.1 Background Handler

**File**: `lib/services/background_notification_handler.dart`
```dart
import 'dart:convert';
import 'package:flutter_background_service/flutter_background_service.dart';
import 'package:http/http.dart' as http;

class BackgroundNotificationHandler {
  static const String _baseUrl = 'https://your-api-domain.com/api';

  /// Initialize background service
  static Future<void> initialize() async {
    final service = FlutterBackgroundService();
    
    await service.configure(
      androidConfiguration: AndroidConfiguration(
        onStart: onStart,
        autoStart: true,
        isForegroundMode: false,
      ),
      iosConfiguration: IosConfiguration(
        autoStart: true,
        onForeground: onStart,
        onBackground: onIosBackground,
      ),
    );
  }

  /// Background service start callback
  static void onStart(ServiceInstance service) async {
    // Handle background tasks
    service.on('notification_received').listen((event) {
      _handleBackgroundNotification(event);
    });
  }

  /// iOS background callback
  static bool onIosBackground(ServiceInstance service) {
    return true;
  }

  /// Handle background notification
  static Future<void> _handleBackgroundNotification(Map<String, dynamic> event) async {
    try {
      final notificationData = event['data'];
      
      // Process notification data
      await _processNotification(notificationData);
      
      // Send delivery confirmation to server
      await _sendDeliveryConfirmation(notificationData['notification_id']);
      
    } catch (e) {
      print('Error handling background notification: $e');
    }
  }

  /// Process notification data
  static Future<void> _processNotification(Map<String, dynamic> data) async {
    // Handle different notification types
    switch (data['type']) {
      case 'order_update':
        await _handleOrderUpdate(data);
        break;
      case 'promotional':
        await _handlePromotional(data);
        break;
      default:
        print('Unknown notification type: ${data['type']}');
    }
  }

  /// Handle order update notification
  static Future<void> _handleOrderUpdate(Map<String, dynamic> data) async {
    // Update local order data
    // Show local notification if needed
    print('Handling order update: ${data['order_id']}');
  }

  /// Handle promotional notification
  static Future<void> _handlePromotional(Map<String, dynamic> data) async {
    // Process promotional data
    print('Handling promotional: ${data['offer_id']}');
  }

  /// Send delivery confirmation to server
  static Future<void> _sendDeliveryConfirmation(String notificationId) async {
    try {
      final response = await http.post(
        Uri.parse('$_baseUrl/push/delivery-confirmation'),
        headers: {
          'Content-Type': 'application/json',
        },
        body: jsonEncode({
          'notification_id': notificationId,
          'delivered_at': DateTime.now().toIso8601String(),
        }),
      );

      if (response.statusCode != 200) {
        print('Failed to send delivery confirmation: ${response.body}');
      }
    } catch (e) {
      print('Error sending delivery confirmation: $e');
    }
  }
}
```

## 4. Deep Linking

### 4.1 Deep Link Handler

**File**: `lib/services/deep_link_handler.dart`
```dart
import 'package:flutter/material.dart';
import 'package:uni_links/uni_links.dart';

class DeepLinkHandler {
  static DeepLinkHandler? _instance;
  static DeepLinkHandler get instance => _instance ??= DeepLinkHandler._();
  
  DeepLinkHandler._();

  /// Initialize deep link handling
  Future<void> initialize() async {
    // Handle initial link
    try {
      final initialLink = await getInitialLink();
      if (initialLink != null) {
        _handleDeepLink(initialLink);
      }
    } catch (e) {
      print('Error getting initial link: $e');
    }

    // Handle incoming links
    uriLinkStream.listen((Uri? uri) {
      if (uri != null) {
        _handleDeepLink(uri.toString());
      }
    }, onError: (err) {
      print('Error handling deep link: $err');
    });
  }

  /// Handle deep link
  void _handleDeepLink(String link) {
    try {
      final uri = Uri.parse(link);
      
      switch (uri.host) {
        case 'order':
          _handleOrderDeepLink(uri);
          break;
        case 'product':
          _handleProductDeepLink(uri);
          break;
        case 'promotional':
          _handlePromotionalDeepLink(uri);
          break;
        default:
          print('Unknown deep link: $link');
      }
    } catch (e) {
      print('Error parsing deep link: $e');
    }
  }

  /// Handle order deep link
  void _handleOrderDeepLink(Uri uri) {
    final orderId = uri.queryParameters['id'];
    if (orderId != null) {
      // Navigate to order details
      Navigator.pushNamed(
        navigatorKey.currentContext!,
        '/order-details',
        arguments: orderId,
      );
    }
  }

  /// Handle product deep link
  void _handleProductDeepLink(Uri uri) {
    final productId = uri.queryParameters['id'];
    if (productId != null) {
      // Navigate to product details
      Navigator.pushNamed(
        navigatorKey.currentContext!,
        '/product-details',
        arguments: productId,
      );
    }
  }

  /// Handle promotional deep link
  void _handlePromotionalDeepLink(Uri uri) {
    final offerId = uri.queryParameters['id'];
    if (offerId != null) {
      // Navigate to promotional screen
      Navigator.pushNamed(
        navigatorKey.currentContext!,
        '/promotional',
        arguments: offerId,
      );
    }
  }
}

// Global navigator key
final GlobalKey<NavigatorState> navigatorKey = GlobalKey<NavigatorState>();
```

## 5. Configuration

### 5.1 Flutter Configuration

**File**: `pubspec.yaml`
```yaml
dependencies:
  flutter:
    sdk: flutter
  
  # Push notification dependencies
  firebase_messaging: ^14.6.5
  flutter_local_notifications: ^15.1.0+1
  flutter_background_service: ^5.0.5
  
  # HTTP client
  http: ^0.13.5
  
  # Shared preferences
  shared_preferences: ^2.1.1
  
  # Deep linking
  uni_links: ^0.5.1
  
  # Package info
  package_info_plus: ^4.1.0

dev_dependencies:
  flutter_test:
    sdk: flutter
  flutter_lints: ^2.0.0
```

### 5.2 Android Configuration

**File**: `android/app/src/main/AndroidManifest.xml`
```xml
<manifest xmlns:android="http://schemas.android.com/apk/res/android">
    <uses-permission android:name="android.permission.INTERNET" />
    <uses-permission android:name="android.permission.WAKE_LOCK" />
    <uses-permission android:name="android.permission.VIBRATE" />
    <uses-permission android:name="android.permission.RECEIVE_BOOT_COMPLETED" />
    
    <application
        android:label="eMart"
        android:name="${applicationName}"
        android:icon="@mipmap/ic_launcher">
        
        <activity
            android:name=".MainActivity"
            android:exported="true"
            android:launchMode="singleTop"
            android:theme="@style/LaunchTheme"
            android:configChanges="orientation|keyboardHidden|keyboard|screenSize|smallestScreenSize|locale|layoutDirection|fontScale|screenLayout|density|uiMode"
            android:hardwareAccelerated="true"
            android:windowSoftInputMode="adjustResize">
            
            <meta-data
                android:name="io.flutter.embedding.android.NormalTheme"
                android:resource="@style/NormalTheme" />
            
            <intent-filter>
                <action android:name="android.intent.action.MAIN"/>
                <category android:name="android.intent.category.LAUNCHER"/>
            </intent-filter>
            
            <!-- Deep link handling -->
            <intent-filter android:autoVerify="true">
                <action android:name="android.intent.action.VIEW" />
                <category android:name="android.intent.category.DEFAULT" />
                <category android:name="android.intent.category.BROWSABLE" />
                <data android:scheme="emart" />
            </intent-filter>
        </activity>
        
        <!-- Firebase messaging service -->
        <service
            android:name=".MyFirebaseMessagingService"
            android:exported="false">
            <intent-filter>
                <action android:name="com.google.firebase.MESSAGING_EVENT" />
            </intent-filter>
        </service>
        
        <meta-data
            android:name="flutterEmbedding"
            android:value="2" />
    </application>
</manifest>
```

This Flutter SDK integration provides comprehensive push notification support with background handling, deep linking, and proper platform-specific implementations for both iOS and Android. 