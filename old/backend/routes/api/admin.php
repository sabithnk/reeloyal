// Appointment Routes
Route::prefix('appointments')->group(function () {
    Route::get('/', [AdminAppointmentController::class, 'index']);
    Route::get('{appointment}', [AdminAppointmentController::class, 'show']);
    Route::put('{appointment}/status', [AdminAppointmentController::class, 'updateStatus']);
    Route::get('statistics', [AdminAppointmentController::class, 'getStatistics']);
    Route::get('business-statistics', [AdminAppointmentController::class, 'getBusinessStatistics']);
});

// CRM Routes
Route::prefix('crm')->group(function () {
    // Lead Management
    Route::get('/leads', [AdminCrmController::class, 'getAllLeads']);

    // Workflow Management
    Route::get('/workflows', [AdminCrmController::class, 'getAllWorkflows']);
    Route::post('/workflows', [AdminCrmController::class, 'createWorkflow']);
    Route::put('/workflows/{workflow}', [AdminCrmController::class, 'updateWorkflow']);
    Route::delete('/workflows/{workflow}', [AdminCrmController::class, 'deleteWorkflow']);

    // Statistics
    Route::get('/statistics', [AdminCrmController::class, 'getSystemStatistics']);
    Route::get('/businesses/{business}/statistics', [AdminCrmController::class, 'getBusinessStatistics']);
});

// Communication Module Admin Routes
Route::prefix('communication')->group(function () {
    // General Communication Management
    Route::get('conversations', [AdminCommunicationController::class, 'getAllConversations']);
    Route::get('conversations/{conversation}', [AdminCommunicationController::class, 'getConversationDetails']);
    
    // Message Moderation
    Route::get('messages/flagged', [AdminCommunicationController::class, 'getFlaggedMessages']);
    Route::post('messages/{message}/review', [AdminCommunicationController::class, 'reviewFlaggedMessage']);
    
    // Announcement Management
    Route::post('announcements/business/{business}', [AdminCommunicationController::class, 'createBusinessAnnouncement']);
    Route::post('announcements/cleanup', [AdminCommunicationController::class, 'cleanupExpiredAnnouncements']);
    
    // Feedback Management
    Route::get('feedback/business/{business}', [AdminCommunicationController::class, 'getBusinessFeedback']);
    Route::put('feedback/{feedback}/status', [AdminCommunicationController::class, 'updateFeedbackStatus']);
    Route::put('feedback/{feedback}/priority', [AdminCommunicationController::class, 'updateFeedbackPriority']);
    
    // Statistics
    Route::get('statistics/business/{business}', [AdminCommunicationController::class, 'getStatistics']);
});

// Resource Library Routes
Route::prefix('resources')->group(function () {
    // Resources
    Route::get('/', [AdminResourceController::class, 'getResources']);
    Route::post('/', [AdminResourceController::class, 'createResource']);
    Route::get('/{resource}', [AdminResourceController::class, 'getResource']);
    Route::put('/{resource}', [AdminResourceController::class, 'updateResource']);
    Route::delete('/{resource}', [AdminResourceController::class, 'deleteResource']);
    Route::put('/{resource}/status', [AdminResourceController::class, 'updateStatus']);

    // Categories
    Route::get('categories', [AdminResourceController::class, 'getCategories']);
    Route::get('categories/tree', [AdminResourceController::class, 'getCategoryTree']);
    Route::post('categories', [AdminResourceController::class, 'createCategory']);
    Route::put('categories/{category}', [AdminResourceController::class, 'updateCategory']);
    Route::delete('categories/{category}', [AdminResourceController::class, 'deleteCategory']);

    // Suggestions
    Route::get('suggestions', [AdminResourceController::class, 'getSuggestions']);
    Route::get('suggestions/{suggestion}', [AdminResourceController::class, 'getSuggestion']);
    Route::post('suggestions/{suggestion}/approve', [AdminResourceController::class, 'approveSuggestion']);
    Route::post('suggestions/{suggestion}/reject', [AdminResourceController::class, 'rejectSuggestion']);

    // Statistics
    Route::get('statistics', [AdminResourceController::class, 'getStatistics']);

    // User Progress
    Route::get('users/{user}/progress', [AdminResourceController::class, 'getUserProgress']);
    Route::get('users/{user}/statistics/completion', [AdminResourceController::class, 'getUserCompletionStatistics']);
    Route::get('users/{user}/statistics/by-type', [AdminResourceController::class, 'getUserProgressByType']);
    Route::get('users/{user}/statistics/by-category', [AdminResourceController::class, 'getUserProgressByCategory']);
    Route::delete('users/{user}/progress/{resource}', [AdminResourceController::class, 'resetUserProgress']);
});

// Event Management Routes
Route::prefix('events')->group(function () {
    // Event Types
    Route::get('types', [AdminEventController::class, 'getEventTypes']);
    Route::post('types', [AdminEventController::class, 'createEventType']);
    Route::put('types/{type}', [AdminEventController::class, 'updateEventType']);
    Route::delete('types/{type}', [AdminEventController::class, 'deleteEventType']);

    // Event Management
    Route::get('/', [AdminEventController::class, 'index']);
    Route::post('/', [AdminEventController::class, 'store']);
    Route::get('{event}', [AdminEventController::class, 'show']);
    Route::put('{event}', [AdminEventController::class, 'update']);
    Route::post('{event}/publish', [AdminEventController::class, 'publish']);
    Route::post('{event}/cancel', [AdminEventController::class, 'cancel']);

    // Event Registrations
    Route::get('{event}/registrations', [AdminEventController::class, 'getRegistrations']);

    // Event Statistics
    Route::get('{event}/statistics', [AdminEventController::class, 'getStatistics']);
    Route::get('chapter/{chapter}/statistics', [AdminEventController::class, 'getChapterStatistics']);
    Route::get('region/{region}/statistics', [AdminEventController::class, 'getRegionStatistics']);
});

// Event Check-in Routes
Route::prefix('event-checkin')->group(function () {
    // Check-in Interface
    Route::get('{event}/interface', [EventCheckinController::class, 'getCheckInInterface']);
    
    // Check-in Operations
    Route::post('{event}/check-in/qr', [EventCheckinController::class, 'checkInWithQR']);
    Route::post('{event}/check-in/manual', [EventCheckinController::class, 'checkInManually']);
    
    // Attendance Management
    Route::get('{event}/attendance', [EventCheckinController::class, 'getAttendanceList']);
    Route::get('{event}/attendance/statistics', [EventCheckinController::class, 'getAttendanceStatistics']);
    Route::get('{event}/attendance/methods', [EventCheckinController::class, 'getCheckInMethodBreakdown']);
    Route::get('{event}/attendance/hourly', [EventCheckinController::class, 'getHourlyCheckInBreakdown']);
    
    // Chapter Statistics
    Route::get('chapter/{chapter}/attendance', [EventCheckinController::class, 'getChapterAttendanceStatistics']);
});

// Reporting & Analytics Routes
Route::prefix('reports')->group(function () {
    // Report Template Management
    Route::get('/templates', [AdminReportController::class, 'getReportTemplates']);
    Route::post('/templates', [AdminReportController::class, 'createReportTemplate']);
    Route::put('/templates/{template}', [AdminReportController::class, 'updateReportTemplate']);
    Route::delete('/templates/{template}', [AdminReportController::class, 'deleteReportTemplate']);
    
    // Report Generation & Export
    Route::post('/generate', [AdminReportController::class, 'generateReport']);
    Route::get('/exports/{export}', [AdminReportController::class, 'getReportExportStatus']);
    Route::get('/exports/{export}/download', [AdminReportController::class, 'downloadReportExport']);
    
    // Chapter & Regional Reports
    Route::get('/chapter/{chapter}/performance', [AdminReportController::class, 'getChapterPerformanceReport']);
    Route::get('/region/{region}/overview', [AdminReportController::class, 'getRegionalOverviewReport']);
    
    // Metrics Reports
    Route::get('/metrics/engagement', [AdminReportController::class, 'getEngagementMetricsReport']);
    Route::get('/metrics/retention', [AdminReportController::class, 'getRetentionMetricsReport']);
    Route::get('/metrics/growth', [AdminReportController::class, 'getGrowthMetricsReport']);
    Route::get('/metrics/financial', [AdminReportController::class, 'getFinancialMetricsReport']);
    Route::get('/metrics/events', [AdminReportController::class, 'getEventMetricsReport']);
    Route::get('/metrics/resources', [AdminReportController::class, 'getResourceLibraryMetricsReport']);
    Route::get('/metrics/search', [AdminReportController::class, 'getSearchMetricsReport']);
    Route::get('/metrics/system-health', [AdminReportController::class, 'getSystemHealthMetricsReport']);
    
    // System Monitoring
    Route::prefix('monitoring')->group(function () {
        Route::get('/server', [AdminReportController::class, 'getServerMetrics']);
        Route::get('/database', [AdminReportController::class, 'getDatabaseMetrics']);
        Route::get('/queue', [AdminReportController::class, 'getQueueMetrics']);
        Route::get('/api', [AdminReportController::class, 'getApiMetrics']);
        Route::get('/audit-logs', [AdminReportController::class, 'getAuditLogs']);
    });
});

// Financial Management Routes
Route::prefix('financial')->group(function () {
    // Corporate Wallet
    Route::get('/corporate-wallet/summary', [AdminFinancialController::class, 'getCorporateWalletSummary']);
    Route::get('/corporate-wallet/history', [AdminFinancialController::class, 'getCorporateWalletHistory']);
    
    // Membership Billing
    Route::get('/membership-billing', [AdminFinancialController::class, 'getMembershipBilling']);
    Route::post('/membership-billing/{business}/charge', [AdminFinancialController::class, 'manualChargeMembership']);
    
    // Platform Commissions
    Route::get('/platform-commissions', [AdminFinancialController::class, 'getPlatformCommissions']);
    
    // AXA Charges
    Route::get('/axa-charges', [AdminFinancialController::class, 'getAXACharges']);
    
    // Wallet Fees
    Route::get('/wallet-fees', [AdminFinancialController::class, 'getWalletFees']);
    
    // Financial Ledger
    Route::get('/ledger', [AdminFinancialController::class, 'getLedger']);
    Route::post('/ledger/manual-entry', [AdminFinancialController::class, 'createManualLedgerEntry']);
    Route::post('/ledger/{entry}/reverse', [AdminFinancialController::class, 'reverseLedgerEntry']);
});

// Subscription Management Routes
Route::prefix('subscriptions')->group(function () {
    // Plan Management
    Route::get('/plans', [AdminSubscriptionController::class, 'getPlans']);
    Route::post('/plans', [AdminSubscriptionController::class, 'createPlan']);
    Route::put('/plans/{plan}', [AdminSubscriptionController::class, 'updatePlan']);
    Route::delete('/plans/{plan}', [AdminSubscriptionController::class, 'deletePlan']);
    
    // Business Subscription Management
    Route::get('/businesses', [AdminSubscriptionController::class, 'getBusinesses']);
    Route::get('/businesses/{business}/details', [AdminSubscriptionController::class, 'getBusinessDetails']);
    Route::post('/businesses/{business}/assign-plan', [AdminSubscriptionController::class, 'assignPlan']);
    
    // Renewal & Request Management
    Route::get('/renewal-status', [AdminSubscriptionController::class, 'getRenewalStatus']);
    Route::get('/upgrade-downgrade-requests', [AdminSubscriptionController::class, 'getUpgradeDowngradeRequests']);
    
    // Statistics
    Route::get('/statistics', [AdminSubscriptionController::class, 'getStatistics']);
});

// Admin Dashboard & Management Routes
Route::prefix('admin')->group(function () {
    // Dashboard
    Route::get('/dashboard/stats', [AdminController::class, 'getDashboardStats']);
    
    // User Management
    Route::get('/users', [AdminController::class, 'getUsers']);
    Route::get('/users/{user}', [AdminController::class, 'getUserDetails']);
    Route::put('/users/{user}/role', [AdminController::class, 'updateUserRole']);
    Route::put('/users/{user}/status', [AdminController::class, 'updateUserStatus']);
    Route::post('/users/{user}/impersonate', [AdminController::class, 'impersonateUser']);
    
    // Role & Permission Management
    Route::get('/roles', [AdminController::class, 'getRoles']);
    Route::get('/permissions', [AdminController::class, 'getPermissions']);
    Route::post('/roles', [AdminController::class, 'createRole']);
    Route::put('/roles/{role}', [AdminController::class, 'updateRole']);
    Route::delete('/roles/{role}', [AdminController::class, 'deleteRole']);
    
    // Audit Logs
    Route::get('/audit-logs', [AdminController::class, 'getAuditLogs']);
});

// System Settings Routes
Route::prefix('settings')->group(function () {
    // Configuration Management
    Route::get('/configurable-keys', [SystemSettingsController::class, 'getConfigurableKeys']);
    Route::get('/{key}', [SystemSettingsController::class, 'getSetting']);
    Route::put('/{key}', [SystemSettingsController::class, 'updateSetting']);
    Route::delete('/{key}/scope/{scope_type}/{scope_id?}', [SystemSettingsController::class, 'deleteSetting']);
}); 