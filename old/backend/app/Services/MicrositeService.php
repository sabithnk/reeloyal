<?php

namespace App\Services;

use App\Models\Microsite;
use App\Models\MicrositeAnalytics;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MicrositeService
{
    protected $subscriptionService;

    public function __construct(SubscriptionService $subscriptionService)
    {
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * Create a new microsite
     */
    public function create(array $data, int $businessId, int $userId): Microsite
    {
        // Check subscription limits
        $this->checkMicrositeLimit($businessId);

        // Handle file uploads
        if (isset($data['logo'])) {
            $data['logo'] = $this->uploadImage($data['logo'], 'logo');
        }
        if (isset($data['cover_image'])) {
            $data['cover_image'] = $this->uploadImage($data['cover_image'], 'cover');
        }

        // Generate slug if not provided
        if (!isset($data['slug'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        // Create microsite
        $microsite = Microsite::create([
            'business_id' => $businessId,
            'user_id' => $userId,
            'title' => $data['title'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'content' => $data['content'] ?? null,
            'template' => $data['template'] ?? 'default',
            'theme' => $data['theme'] ?? 'light',
            'logo' => $data['logo'] ?? null,
            'cover_image' => $data['cover_image'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'settings' => $data['settings'] ?? null,
            'meta_data' => $data['meta_data'] ?? null
        ]);

        return $microsite;
    }

    /**
     * Check if business has reached microsite limit
     */
    protected function checkMicrositeLimit(int $businessId): void
    {
        $subscription = $this->subscriptionService->getActiveSubscription($businessId);
        $currentCount = Microsite::where('business_id', $businessId)->count();
        
        if ($currentCount >= $subscription->plan->max_microsites) {
            throw new \Exception('You have reached the maximum number of microsites allowed for your subscription plan.');
        }
    }

    /**
     * Update an existing microsite
     */
    public function update(Microsite $microsite, array $data): Microsite
    {
        // Handle file uploads
        if (isset($data['logo'])) {
            $this->deleteImage($microsite->logo);
            $data['logo'] = $this->uploadImage($data['logo'], 'logo');
        }
        if (isset($data['cover_image'])) {
            $this->deleteImage($microsite->cover_image);
            $data['cover_image'] = $this->uploadImage($data['cover_image'], 'cover');
        }

        // Generate new slug if title changed
        if (isset($data['title']) && $data['title'] !== $microsite->title) {
            $data['slug'] = Str::slug($data['title']);
        }

        $microsite->update($data);
        return $microsite;
    }

    /**
     * Track microsite page view
     */
    public function trackPageView(Microsite $microsite, array $analyticsData): void
    {
        $microsite->incrementViews();

        MicrositeAnalytics::create([
            'microsite_id' => $microsite->id,
            'event_type' => MicrositeAnalytics::EVENT_PAGE_VIEW,
            'page_path' => $analyticsData['page_path'] ?? '/',
            'ip_address' => $analyticsData['ip_address'] ?? null,
            'user_agent' => $analyticsData['user_agent'] ?? null,
            'referrer' => $analyticsData['referrer'] ?? null,
            'location' => $analyticsData['location'] ?? null,
            'device_type' => $analyticsData['device_type'] ?? null,
            'platform' => $analyticsData['platform'] ?? null,
            'browser' => $analyticsData['browser'] ?? null,
            'metadata' => $analyticsData['metadata'] ?? null
        ]);
    }

    /**
     * Track microsite click
     */
    public function trackClick(Microsite $microsite, array $analyticsData): void
    {
        MicrositeAnalytics::create([
            'microsite_id' => $microsite->id,
            'event_type' => MicrositeAnalytics::EVENT_CLICK,
            'page_path' => $analyticsData['page_path'] ?? null,
            'ip_address' => $analyticsData['ip_address'] ?? null,
            'user_agent' => $analyticsData['user_agent'] ?? null,
            'referrer' => $analyticsData['referrer'] ?? null,
            'location' => $analyticsData['location'] ?? null,
            'device_type' => $analyticsData['device_type'] ?? null,
            'platform' => $analyticsData['platform'] ?? null,
            'browser' => $analyticsData['browser'] ?? null,
            'metadata' => $analyticsData['metadata'] ?? null
        ]);
    }

    /**
     * Track form submission
     */
    public function trackFormSubmission(Microsite $microsite, array $analyticsData): void
    {
        MicrositeAnalytics::create([
            'microsite_id' => $microsite->id,
            'event_type' => MicrositeAnalytics::EVENT_FORM_SUBMIT,
            'page_path' => $analyticsData['page_path'] ?? null,
            'ip_address' => $analyticsData['ip_address'] ?? null,
            'user_agent' => $analyticsData['user_agent'] ?? null,
            'referrer' => $analyticsData['referrer'] ?? null,
            'location' => $analyticsData['location'] ?? null,
            'device_type' => $analyticsData['device_type'] ?? null,
            'platform' => $analyticsData['platform'] ?? null,
            'browser' => $analyticsData['browser'] ?? null,
            'metadata' => $analyticsData['metadata'] ?? null
        ]);
    }

    /**
     * Get microsite analytics
     */
    public function getAnalytics(Microsite $microsite, array $filters = []): array
    {
        $query = $microsite->analytics();

        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }
        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }
        if (isset($filters['event_type'])) {
            $query->where('event_type', $filters['event_type']);
        }
        if (isset($filters['page_path'])) {
            $query->where('page_path', $filters['page_path']);
        }

        $analytics = $query->get();

        return [
            'total_views' => $microsite->views_count,
            'events' => $analytics,
            'by_page' => $this->groupByPage($analytics),
            'by_device' => $this->groupByDevice($analytics),
            'by_location' => $this->groupByLocation($analytics),
            'by_date' => $this->groupByDate($analytics)
        ];
    }

    /**
     * Upload an image
     */
    private function uploadImage($file, string $type): string
    {
        $fileName = Str::random(40) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('public/microsites/' . $type, $fileName);
        return Storage::url($path);
    }

    /**
     * Delete an image
     */
    private function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::delete(str_replace('/storage/', 'public/', $path));
        }
    }

    /**
     * Group analytics by page
     */
    private function groupByPage($analytics): array
    {
        return $analytics->groupBy('page_path')
            ->map(function ($group) {
                return $group->count();
            })
            ->toArray();
    }

    /**
     * Group analytics by device
     */
    private function groupByDevice($analytics): array
    {
        return $analytics->groupBy('device_type')
            ->map(function ($group) {
                return $group->count();
            })
            ->toArray();
    }

    /**
     * Group analytics by location
     */
    private function groupByLocation($analytics): array
    {
        return $analytics->groupBy(function ($item) {
            return $item->location['country'] ?? 'Unknown';
        })
        ->map(function ($group) {
            return $group->count();
        })
        ->toArray();
    }

    /**
     * Group analytics by date
     */
    private function groupByDate($analytics): array
    {
        return $analytics->groupBy(function ($item) {
            return $item->created_at->format('Y-m-d');
        })
        ->map(function ($group) {
            return $group->count();
        })
        ->toArray();
    }
} 