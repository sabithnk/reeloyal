// Business Hierarchy Routes
Route::prefix('hierarchy')->group(function () {
    Route::get('/', [BusinessHierarchyController::class, 'getHierarchy']);
    Route::post('/business', [BusinessHierarchyController::class, 'addBusiness']);
    Route::put('/update', [BusinessHierarchyController::class, 'updateHierarchy']);
    Route::delete('/remove', [BusinessHierarchyController::class, 'removeFromHierarchy']);
    Route::get('/shared-data', [BusinessHierarchyController::class, 'getSharedData']);
    Route::put('/data-sharing-rules', [BusinessHierarchyController::class, 'updateDataSharingRules']);
    Route::get('/performance', [BusinessHierarchyController::class, 'getHierarchyPerformance']);
});

// Business Analytics Routes
Route::prefix('analytics')->group(function () {
    Route::get('/performance', [BusinessAnalyticsController::class, 'getPerformanceMetrics']);
    Route::get('/sales', [BusinessAnalyticsController::class, 'getSalesAnalytics']);
    Route::get('/customers', [BusinessAnalyticsController::class, 'getCustomerAnalytics']);
    Route::get('/products', [BusinessAnalyticsController::class, 'getProductAnalytics']);
    Route::get('/staff', [BusinessAnalyticsController::class, 'getStaffAnalytics']);
    Route::get('/loyalty', [BusinessAnalyticsController::class, 'getLoyaltyAnalytics']);
    Route::get('/inventory', [BusinessAnalyticsController::class, 'getInventoryAnalytics']);
    Route::get('/financial', [BusinessAnalyticsController::class, 'getFinancialAnalytics']);
    Route::post('/export', [BusinessAnalyticsController::class, 'exportReport']);
});

// Product Management Routes
Route::prefix('products')->group(function () {
    Route::get('/', [BusinessProductController::class, 'index']);
    Route::post('/', [BusinessProductController::class, 'store']);
    Route::get('/{productId}', [BusinessProductController::class, 'show']);
    Route::put('/{productId}', [BusinessProductController::class, 'update']);
    Route::delete('/{productId}', [BusinessProductController::class, 'destroy']);
    Route::put('/{productId}/inventory', [BusinessProductController::class, 'updateInventory']);
    Route::put('/{productId}/pricing', [BusinessProductController::class, 'updatePricing']);

    // Product Categories
    Route::get('/categories', [BusinessProductController::class, 'categories']);
    Route::post('/categories', [BusinessProductController::class, 'createCategory']);
    Route::put('/categories/{categoryId}', [BusinessProductController::class, 'updateCategory']);
    Route::delete('/categories/{categoryId}', [BusinessProductController::class, 'deleteCategory']);

    // Product Variants
    Route::get('/{productId}/variants', [BusinessProductController::class, 'variants']);
    Route::post('/{productId}/variants', [BusinessProductController::class, 'createVariant']);
    Route::put('/{productId}/variants/{variantId}', [BusinessProductController::class, 'updateVariant']);
    Route::delete('/{productId}/variants/{variantId}', [BusinessProductController::class, 'deleteVariant']);
});

// Product Bulk Upload Routes
Route::prefix('products/bulk-upload')->group(function () {
    Route::post('/', [ProductBulkUploadController::class, 'upload']);
    Route::get('/history', [ProductBulkUploadController::class, 'history']);
    Route::get('/template', [ProductBulkUploadController::class, 'downloadTemplate']);
    Route::get('/{uploadId}/errors', [ProductBulkUploadController::class, 'errors']);
});

// Order Management Routes
Route::prefix('orders')->group(function () {
    Route::get('/', [BusinessOrderController::class, 'index']);
    Route::get('/{orderId}', [BusinessOrderController::class, 'show']);
    Route::put('/{orderId}/status', [BusinessOrderController::class, 'updateStatus']);
    Route::put('/{orderId}/fulfillment', [BusinessOrderController::class, 'updateFulfillment']);
    Route::post('/{orderId}/cancel', [BusinessOrderController::class, 'cancel']);
    Route::post('/{orderId}/refund', [BusinessOrderController::class, 'refund']);
    Route::get('/statistics', [BusinessOrderController::class, 'statistics']);
    Route::get('/{orderId}/timeline', [BusinessOrderController::class, 'timeline']);
    Route::get('/{orderId}/notes', [BusinessOrderController::class, 'notes']);
    Route::post('/{orderId}/notes', [BusinessOrderController::class, 'addNote']);
    Route::get('/fulfillment-options', [BusinessOrderController::class, 'fulfillmentOptions']);
    Route::get('/{orderId}/shipping-rates', [BusinessOrderController::class, 'shippingRates']);
    Route::put('/{orderId}/shipping', [BusinessOrderController::class, 'updateShipping']);
    Route::get('/{orderId}/payment', [BusinessOrderController::class, 'paymentInfo']);
    Route::post('/{orderId}/payment', [BusinessOrderController::class, 'processPayment']);
});

// Customer Management Routes
Route::prefix('customers')->group(function () {
    Route::get('/', [BusinessCustomerController::class, 'index']);
    Route::get('/{customerId}', [BusinessCustomerController::class, 'show']);
    Route::put('/{customerId}', [BusinessCustomerController::class, 'update']);
    Route::get('/{customerId}/orders', [BusinessCustomerController::class, 'orders']);
    Route::get('/{customerId}/loyalty', [BusinessCustomerController::class, 'loyalty']);
    Route::put('/{customerId}/loyalty', [BusinessCustomerController::class, 'updateLoyalty']);
    Route::get('/{customerId}/loyalty-transactions', [BusinessCustomerController::class, 'loyaltyTransactions']);
    Route::get('/{customerId}/reviews', [BusinessCustomerController::class, 'reviews']);
    Route::get('/{customerId}/statistics', [BusinessCustomerController::class, 'statistics']);
    Route::get('/{customerId}/notes', [BusinessCustomerController::class, 'notes']);
    Route::post('/{customerId}/notes', [BusinessCustomerController::class, 'addNote']);
    Route::get('/{customerId}/tags', [BusinessCustomerController::class, 'tags']);
    Route::post('/{customerId}/tags', [BusinessCustomerController::class, 'addTag']);
    Route::delete('/{customerId}/tags', [BusinessCustomerController::class, 'removeTag']);

    // Customer Segments
    Route::get('/segments', [BusinessCustomerController::class, 'segments']);
    Route::post('/segments', [BusinessCustomerController::class, 'createSegment']);
    Route::put('/segments/{segmentId}', [BusinessCustomerController::class, 'updateSegment']);
    Route::delete('/segments/{segmentId}', [BusinessCustomerController::class, 'deleteSegment']);
});

// Business Settings Routes
Route::prefix('settings')->group(function () {
    // Profile
    Route::get('profile', [BusinessSettingsController::class, 'getProfile']);
    Route::put('profile', [BusinessSettingsController::class, 'updateProfile']);

    // Settings
    Route::get('settings', [BusinessSettingsController::class, 'getSettings']);
    Route::put('settings', [BusinessSettingsController::class, 'updateSettings']);

    // Configuration
    Route::get('configuration', [BusinessSettingsController::class, 'getConfiguration']);
    Route::put('configuration', [BusinessSettingsController::class, 'updateConfiguration']);

    // Integrations
    Route::get('integrations', [BusinessSettingsController::class, 'getIntegrations']);
    Route::put('integrations/{integration}', [BusinessSettingsController::class, 'updateIntegration']);
    Route::post('integrations/{integration}/test', [BusinessSettingsController::class, 'testIntegration']);

    // Notifications
    Route::get('notifications', [BusinessSettingsController::class, 'getNotifications']);
    Route::put('notifications', [BusinessSettingsController::class, 'updateNotifications']);

    // Payment Methods
    Route::get('payment-methods', [BusinessSettingsController::class, 'getPaymentMethods']);
    Route::put('payment-methods/{method}', [BusinessSettingsController::class, 'updatePaymentMethod']);

    // Shipping Methods
    Route::get('shipping-methods', [BusinessSettingsController::class, 'getShippingMethods']);
    Route::put('shipping-methods/{method}', [BusinessSettingsController::class, 'updateShippingMethod']);

    // API Keys
    Route::get('api-keys', [BusinessSettingsController::class, 'getApiKeys']);
    Route::post('api-keys', [BusinessSettingsController::class, 'generateApiKey']);
    Route::delete('api-keys/{keyId}', [BusinessSettingsController::class, 'revokeApiKey']);
});

// Business Complaints
Route::prefix('complaints')->group(function () {
    Route::get('/', [BusinessComplaintController::class, 'index']);
    Route::post('/', [BusinessComplaintController::class, 'store']);
    Route::get('/statistics', [BusinessComplaintController::class, 'statistics']);
    Route::get('/{complaint}', [BusinessComplaintController::class, 'show']);
    Route::put('/{complaint}/status', [BusinessComplaintController::class, 'updateStatus']);
    Route::post('/{complaint}/responses', [BusinessComplaintController::class, 'addResponse']);
    Route::put('/{complaint}/assign', [BusinessComplaintController::class, 'assign']);
});

// Digital Presence Routes
Route::prefix('digital-presence')->group(function () {
    // vCard Routes
    Route::prefix('vcards')->group(function () {
        Route::get('/', [VCardController::class, 'index']);
        Route::post('/', [VCardController::class, 'store']);
        Route::get('/{vcard}', [VCardController::class, 'show']);
        Route::put('/{vcard}', [VCardController::class, 'update']);
        Route::delete('/{vcard}', [VCardController::class, 'destroy']);
        Route::get('/{vcard}/qr-code', [VCardController::class, 'generateQRCode']);
        Route::get('/{vcard}/analytics', [VCardController::class, 'analytics']);
    });

    // Microsite Routes
    Route::prefix('microsites')->group(function () {
        Route::get('/', [MicrositeController::class, 'index']);
        Route::post('/', [MicrositeController::class, 'store']);
        Route::get('/{microsite}', [MicrositeController::class, 'show']);
        Route::put('/{microsite}', [MicrositeController::class, 'update']);
        Route::delete('/{microsite}', [MicrositeController::class, 'destroy']);
        Route::get('/{microsite}/analytics', [MicrositeController::class, 'analytics']);
    });

    // Contact Sharing Routes
    Route::prefix('contacts')->group(function () {
        Route::post('/receive', [ContactShareController::class, 'receiveContact']);
    });

    // Meeting Logging Routes
    Route::prefix('meetings')->group(function () {
        Route::post('/log', [MeetingLogController::class, 'logMeeting']);
        Route::get('/contact/{contactId}', [MeetingLogController::class, 'getContactMeetingHistory']);
        Route::get('/history', [MeetingLogController::class, 'getUserMeetingHistory']);
    });
});

// CRM Routes
Route::prefix('crm')->group(function () {
    // Lead Management
    Route::get('/leads', [CrmController::class, 'getLeads']);
    Route::post('/leads', [CrmController::class, 'createLead']);
    Route::get('/leads/{lead}', [CrmController::class, 'getLead']);
    Route::put('/leads/{lead}', [CrmController::class, 'updateLead']);
    Route::put('/leads/{lead}/status', [CrmController::class, 'updateLeadStatus']);
    Route::post('/leads/{lead}/convert', [CrmController::class, 'convertLead']);

    // Task Management
    Route::post('/leads/{lead}/tasks', [CrmController::class, 'createTask']);
    Route::put('/leads/{lead}/tasks/{task}', [CrmController::class, 'updateTask']);

    // Note Management
    Route::post('/leads/{lead}/notes', [CrmController::class, 'createNote']);

    // Interaction Tracking
    Route::post('/leads/{lead}/interactions', [CrmController::class, 'recordInteraction']);

    // Workflow Management
    Route::get('/workflows', [CrmController::class, 'getWorkflows']);
    Route::get('/workflows/{workflow}/statistics', [CrmController::class, 'getWorkflowStatistics']);

    // Statistics
    Route::get('/statistics', [CrmController::class, 'getStatistics']);
});

// Financial Routes
Route::prefix('financial')->group(function () {
    // Subscription Management
    Route::get('/my-plan', [FinancialController::class, 'getMyPlan']);
    Route::post('/renew-subscription', [FinancialController::class, 'renewSubscription']);
    
    // Invoices
    Route::get('/invoices', [FinancialController::class, 'getInvoices']);
    Route::get('/invoices/{transaction}/download', [FinancialController::class, 'downloadInvoice']);
    
    // Transactions
    Route::get('/transactions', [FinancialController::class, 'getTransactions']);
    Route::get('/summary', [FinancialController::class, 'getFinancialSummary']);
    
    // Commissions & Charges
    Route::get('/commissions', [FinancialController::class, 'getCommissionHistory']);
    Route::get('/axa-charges', [FinancialController::class, 'getAXACharges']);
    Route::get('/wallet-fees', [FinancialController::class, 'getWalletFees']);
});

// Subscription Routes
Route::prefix('subscription')->group(function () {
    // Plan & Features
    Route::get('/my-plan', [SubscriptionController::class, 'getMyPlan']);
    Route::get('/my-features', [SubscriptionController::class, 'getMyFeatures']);
    Route::get('/available-plans', [SubscriptionController::class, 'getAvailablePlans']);
    
    // Subscription Management
    Route::post('/renew', [SubscriptionController::class, 'renew']);
    Route::post('/upgrade-request', [SubscriptionController::class, 'requestUpgrade']);
    Route::post('/downgrade-request', [SubscriptionController::class, 'requestDowngrade']);
    
    // Invoices & Status
    Route::get('/invoices', [SubscriptionController::class, 'getInvoices']);
    Route::get('/status', [SubscriptionController::class, 'getStatus']);
}); 