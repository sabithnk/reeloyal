<?php

namespace App\Services;

use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Collection;

class MatchingEngineService
{
    protected $locationService;

    public function __construct(LocationService $locationService)
    {
        $this->locationService = $locationService;
    }

    public function findIdealReferralPartners(Business $business, array $filters = []): Collection
    {
        $query = Business::query()
            ->with(['category', 'type', 'badges', 'profile'])
            ->where('id', '!=', $business->id)
            ->where('is_reeloyal_member', true);

        // Apply filters
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['business_type_id'])) {
            $query->where('business_type_id', $filters['business_type_id']);
        }

        if (isset($filters['location_lat']) && isset($filters['location_lon']) && isset($filters['radius_km'])) {
            $query->whereRaw($this->locationService->getDistanceQuery(
                $filters['location_lat'],
                $filters['location_lon'],
                'latitude',
                'longitude'
            ) . ' <= ?', [$filters['radius_km']]);
        }

        $potentialPartners = $query->get();

        return $potentialPartners->map(function ($partner) use ($business) {
            $matchScore = $this->calculateReferralPartnerScore($business, $partner);
            $reasons = $this->getMatchReasons($business, $partner);

            return [
                'business_id' => $partner->id,
                'name' => $partner->name,
                'category' => $partner->category ? [
                    'id' => $partner->category->id,
                    'name' => $partner->category->name,
                ] : null,
                'type' => $partner->type ? [
                    'id' => $partner->type->id,
                    'name' => $partner->type->name,
                ] : null,
                'match_score' => $matchScore,
                'reasons' => $reasons,
                'profile_summary' => [
                    'description' => $partner->description,
                    'specialties' => $partner->profile->specialties,
                    'location' => [
                        'latitude' => $partner->latitude,
                        'longitude' => $partner->longitude,
                        'formatted_address' => $partner->formatted_address,
                    ],
                ],
                'quick_actions' => $this->getQuickActions($partner),
            ];
        })->sortByDesc('match_score');
    }

    public function findServiceProviders(string $serviceKeywords, array $filters = []): Collection
    {
        $query = Business::query()
            ->with(['category', 'type', 'services', 'badges'])
            ->where('is_reeloyal_member', true)
            ->where(function ($q) use ($serviceKeywords) {
                $q->whereHas('services', function ($q) use ($serviceKeywords) {
                    $q->where('name', 'like', "%{$serviceKeywords}%")
                        ->orWhere('description', 'like', "%{$serviceKeywords}%");
                });
            });

        // Apply filters
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['min_rating'])) {
            $query->where('rating', '>=', $filters['min_rating']);
        }

        if (isset($filters['location_lat']) && isset($filters['location_lon']) && isset($filters['radius_km'])) {
            $query->whereRaw($this->locationService->getDistanceQuery(
                $filters['location_lat'],
                $filters['location_lon'],
                'latitude',
                'longitude'
            ) . ' <= ?', [$filters['radius_km']]);
        }

        $providers = $query->get();

        return $providers->map(function ($provider) use ($serviceKeywords) {
            $matchScore = $this->calculateServiceProviderScore($provider, $serviceKeywords);
            $distance = isset($filters['location_lat'], $filters['location_lon']) 
                ? $this->locationService->calculateDistance(
                    $filters['location_lat'],
                    $filters['location_lon'],
                    $provider->latitude,
                    $provider->longitude
                )
                : null;

            return [
                'business_id' => $provider->id,
                'name' => $provider->name,
                'rating' => $provider->rating,
                'distance' => $distance,
                'match_score' => $matchScore,
                'services_offered' => $provider->services->map(fn($service) => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => $service->price,
                ]),
                'quick_actions' => $this->getQuickActions($provider),
            ];
        })->sortByDesc('match_score');
    }

    protected function calculateReferralPartnerScore(Business $business, Business $partner): float
    {
        $score = 0;

        // Sector/Subcategory match
        if ($business->category_id === $partner->category_id) {
            $score += 30;
        }

        // "My Asks" keyword match
        $askKeywords = explode(',', $business->profile->my_asks);
        $partnerKeywords = explode(',', $partner->profile->specialties);
        $matchingKeywords = array_intersect($askKeywords, $partnerKeywords);
        $score += count($matchingKeywords) * 10;

        // "Ideal Referral Partner" description match
        if (stripos($partner->profile->ideal_referral_partner, $business->name) !== false) {
            $score += 20;
        }

        // Geographical proximity
        $distance = $this->locationService->calculateDistance(
            $business->latitude,
            $business->longitude,
            $partner->latitude,
            $partner->longitude
        );
        $score += max(0, 20 - ($distance / 10));

        // Badge bonus
        $score += $partner->badges->where('name', 'Top Referrer')->count() * 10;

        return min(100, $score);
    }

    protected function calculateServiceProviderScore(Business $provider, string $serviceKeywords): float
    {
        $score = 0;

        // Service match
        $matchingServices = $provider->services->filter(function ($service) use ($serviceKeywords) {
            return stripos($service->name, $serviceKeywords) !== false
                || stripos($service->description, $serviceKeywords) !== false;
        });
        $score += $matchingServices->count() * 20;

        // Rating bonus
        $score += $provider->rating * 10;

        // Reeloyal member bonus
        if ($provider->is_reeloyal_member) {
            $score += 20;
        }

        return min(100, $score);
    }

    protected function getMatchReasons(Business $business, Business $partner): array
    {
        $reasons = [];

        if ($business->category_id === $partner->category_id) {
            $reasons[] = "Same business category";
        }

        $askKeywords = explode(',', $business->profile->my_asks);
        $partnerKeywords = explode(',', $partner->profile->specialties);
        $matchingKeywords = array_intersect($askKeywords, $partnerKeywords);
        if (!empty($matchingKeywords)) {
            $reasons[] = "Matching specialties: " . implode(', ', $matchingKeywords);
        }

        if (stripos($partner->profile->ideal_referral_partner, $business->name) !== false) {
            $reasons[] = "Listed as ideal referral partner";
        }

        if ($partner->badges->where('name', 'Top Referrer')->isNotEmpty()) {
            $reasons[] = "Has Top Referrer badge";
        }

        return $reasons;
    }

    protected function getQuickActions(Business $business): array
    {
        return [
            [
                'type' => 'view_business',
                'label' => 'View Business',
                'url' => "/businesses/{$business->id}",
            ],
            [
                'type' => 'message',
                'label' => 'Send Message',
                'url' => "/messages/business/{$business->id}",
            ],
        ];
    }
} 