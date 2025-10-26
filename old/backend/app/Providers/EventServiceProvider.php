<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Services\EventService;
use App\Services\EventNotificationService;
use App\Services\EventAnalyticsService;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],

        // User Verification Events
        'App\Events\UserVerified' => [
            'App\Listeners\HandleUserVerificationEvents@handleBasicVerification',
        ],
        'App\Events\UserFullyVerified' => [
            'App\Listeners\HandleUserVerificationEvents@handleFullVerification',
        ],

        // Transaction Events
        'App\Events\TransactionCompleted' => [
            'App\Listeners\HandleTransactionEvents@handleTransactionCompleted',
        ],

        // Friend Invitation Events
        'App\Events\FriendInvited' => [
            'App\Listeners\HandleFriendInvitationEvents@handleFriendInvited',
        ],
        'App\Events\FriendJoined' => [
            'App\Listeners\HandleFriendInvitationEvents@handleFriendJoined',
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        // Register event observers
        // \App\Models\ChapterEvent::observe(\App\Observers\EventObserver::class);
        // \App\Models\EventResource::observe(\App\Observers\EventResourceObserver::class);
        // \App\Models\EventFeedback::observe(\App\Observers\EventFeedbackObserver::class);
        // \App\Models\EventBudget::observe(\App\Observers\EventBudgetObserver::class);
        // \App\Models\EventLocation::observe(\App\Observers\EventLocationObserver::class);
        // \App\Models\EventTemplate::observe(\App\Observers\EventTemplateObserver::class);

        // Register event listeners
        $this->app['events']->listen(
            'App\Events\EventCreated',
            'App\Listeners\HandleEventCreated'
        );

        $this->app['events']->listen(
            'App\Events\EventUpdated',
            'App\Listeners\HandleEventUpdated'
        );

        $this->app['events']->listen(
            'App\Events\EventDeleted',
            'App\Listeners\HandleEventDeleted'
        );

        $this->app['events']->listen(
            'App\Events\EventPublished',
            'App\Listeners\HandleEventPublished'
        );

        $this->app['events']->listen(
            'App\Events\EventCancelled',
            'App\Listeners\HandleEventCancelled'
        );

        $this->app['events']->listen(
            'App\Events\EventRegistrationCreated',
            'App\Listeners\HandleEventRegistrationCreated'
        );

        $this->app['events']->listen(
            'App\Events\EventRegistrationCancelled',
            'App\Listeners\HandleEventRegistrationCancelled'
        );

        $this->app['events']->listen(
            'App\Events\EventFeedbackSubmitted',
            'App\Listeners\HandleEventFeedbackSubmitted'
        );

        $this->app['events']->listen(
            'App\Events\EventResourceUploaded',
            'App\Listeners\HandleEventResourceUploaded'
        );

        $this->app['events']->listen(
            'App\Events\EventBudgetUpdated',
            'App\Listeners\HandleEventBudgetUpdated'
        );

        $this->app['events']->listen(
            'App\Events\EventLocationUpdated',
            'App\Listeners\HandleEventLocationUpdated'
        );
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }

    public function register()
    {
        $this->app->singleton(EventService::class, function ($app) {
            return new EventService();
        });

        $this->app->singleton(EventNotificationService::class, function ($app) {
            return new EventNotificationService();
        });

        $this->app->singleton(EventAnalyticsService::class, function ($app) {
            return new EventAnalyticsService();
        });
    }
}
