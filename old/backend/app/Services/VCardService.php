<?php

namespace App\Services;

use App\Models\VCard;
use App\Models\VCardAnalytics;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class VCardService
{
    protected $subscriptionService;

    public function __construct(SubscriptionService $subscriptionService)
    {
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * Create a new vCard
     */
    public function create(array $data, int $businessId, int $userId): VCard
    {
        // Check subscription limits
        $this->checkVCardLimit($businessId);

        // Handle file uploads
        if (isset($data['profile_image'])) {
            $data['profile_image'] = $this->uploadImage($data['profile_image'], 'profile');
        }
        if (isset($data['logo'])) {
            $data['logo'] = $this->uploadImage($data['logo'], 'logo');
        }

        // Auto-populate from user profile if requested
        if (!empty($data['auto_populate'])) {
            $data = $this->autoPopulateFromProfile($data, $userId);
        }

        // Create vCard
        $vcard = VCard::create([
            'business_id' => $businessId,
            'user_id' => $userId,
            'name' => $data['name'] ?? null,
            'title' => $data['title'] ?? null,
            'company' => $data['company'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'website' => $data['website'] ?? null,
            'address' => $data['address'] ?? null,
            'social_media' => $data['social_media'] ?? null,
            'profile_image' => $data['profile_image'] ?? null,
            'logo' => $data['logo'] ?? null,
            'custom_fields' => $data['custom_fields'] ?? null,
            'settings' => $data['settings'] ?? null,
            'is_active' => $data['is_active'] ?? true
        ]);

        return $vcard;
    }

    /**
     * Check if business has reached vCard limit
     */
    protected function checkVCardLimit(int $businessId): void
    {
        $subscription = $this->subscriptionService->getActiveSubscription($businessId);
        $currentCount = VCard::where('business_id', $businessId)->count();
        
        if ($currentCount >= $subscription->plan->max_vcards) {
            throw new \Exception('You have reached the maximum number of vCards allowed for your subscription plan.');
        }
    }

    /**
     * Auto-populate vCard data from user profile
     */
    protected function autoPopulateFromProfile(array $data, int $userId): array
    {
        $user = \App\Models\User::with(['business'])->findOrFail($userId);
        
        // Only populate fields that are not explicitly set
        $data['name'] = $data['name'] ?? $user->name;
        $data['email'] = $data['email'] ?? $user->email;
        $data['phone'] = $data['phone'] ?? $user->phone;
        
        if ($user->business) {
            $data['company'] = $data['company'] ?? $user->business->name;
            $data['website'] = $data['website'] ?? $user->business->website;
            $data['address'] = $data['address'] ?? $user->business->address;
        }

        // Remove auto_populate flag
        unset($data['auto_populate']);
        
        return $data;
    }

    /**
     * Update an existing vCard
     */
    public function update(VCard $vcard, array $data): VCard
    {
        // Handle file uploads
        if (isset($data['profile_image'])) {
            $this->deleteImage($vcard->profile_image);
            $data['profile_image'] = $this->uploadImage($data['profile_image'], 'profile');
        }
        if (isset($data['logo'])) {
            $this->deleteImage($vcard->logo);
            $data['logo'] = $this->uploadImage($data['logo'], 'logo');
        }

        $vcard->update($data);
        return $vcard;
    }

    /**
     * Generate QR code for a vCard
     */
    public function generateQRCode(VCard $vcard): array
    {
        $url = route('vcard.show', ['id' => $vcard->id]);
        $qrCode = QrCode::format('png')
            ->size(300)
            ->generate($url);

        $fileName = 'qrcodes/vcard_' . $vcard->id . '.png';
        Storage::put('public/' . $fileName, $qrCode);

        return [
            'url' => $url,
            'qr_code_url' => Storage::url($fileName)
        ];
    }

    /**
     * Track vCard view
     */
    public function trackView(VCard $vcard, array $analyticsData): void
    {
        $vcard->incrementViews();

        VCardAnalytics::create([
            'vcard_id' => $vcard->id,
            'event_type' => VCardAnalytics::EVENT_VIEW,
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
     * Track vCard click
     */
    public function trackClick(VCard $vcard, array $analyticsData): void
    {
        $vcard->incrementClicks();

        VCardAnalytics::create([
            'vcard_id' => $vcard->id,
            'event_type' => VCardAnalytics::EVENT_CLICK,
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
     * Get vCard analytics
     */
    public function getAnalytics(VCard $vcard, array $filters = []): array
    {
        $query = $vcard->analytics();

        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }
        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }
        if (isset($filters['event_type'])) {
            $query->where('event_type', $filters['event_type']);
        }

        $analytics = $query->get();

        return [
            'total_views' => $vcard->views_count,
            'total_clicks' => $vcard->clicks_count,
            'events' => $analytics,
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
        $path = $file->storeAs('public/vcards/' . $type, $fileName);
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