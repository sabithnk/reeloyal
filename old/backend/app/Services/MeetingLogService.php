<?php

namespace App\Services;

use App\Models\User;
use App\Services\Crm\CrmService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class MeetingLogService
{
    protected $crmService;
    protected $googleMapsApiKey;

    public function __construct(CrmService $crmService)
    {
        $this->crmService = $crmService;
        $this->googleMapsApiKey = config('services.google.maps_api_key');
    }

    /**
     * Log a meeting with geo-location
     */
    public function logMeeting(array $data, int $userId): array
    {
        try {
            DB::beginTransaction();

            // Validate required fields
            if (empty($data['contacts']) || empty($data['latitude']) || empty($data['longitude'])) {
                throw new \InvalidArgumentException('Missing required fields: contacts, latitude, or longitude');
            }

            // Get place name from coordinates
            $placeDetails = $this->getPlaceDetails($data['latitude'], $data['longitude']);
            
            // Prepare meeting data
            $meetingData = [
                'title' => $data['title'] ?? 'Meeting',
                'description' => $data['description'] ?? null,
                'date' => $data['date'] ?? now(),
                'duration' => $data['duration'] ?? null,
                'location' => [
                    'name' => $placeDetails['name'] ?? null,
                    'address' => $placeDetails['address'] ?? null,
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'place_id' => $placeDetails['place_id'] ?? null
                ],
                'attendees' => $data['attendees'] ?? [],
                'tags' => $data['tags'] ?? [],
                'follow_up_required' => $data['follow_up_required'] ?? false,
                'follow_up_date' => $data['follow_up_date'] ?? null
            ];

            // Create meeting log for each contact
            $meetingLogs = [];
            foreach ($data['contacts'] as $contactId) {
                $log = $this->crmService->addInteractionLog(
                    $userId,
                    $contactId,
                    'meeting',
                    $meetingData
                );
                $meetingLogs[] = $log;
            }

            // If there are Reeloyal attendees, create meeting logs for them too
            if (!empty($data['attendees'])) {
                foreach ($data['attendees'] as $attendeeId) {
                    if (is_numeric($attendeeId)) {
                        $this->crmService->addInteractionLog(
                            $attendeeId,
                            null,
                            'meeting_attendance',
                            array_merge($meetingData, ['host_user_id' => $userId])
                        );
                    }
                }
            }

            DB::commit();

            return [
                'success' => true,
                'meeting_logs' => $meetingLogs,
                'location' => $placeDetails
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error logging meeting: ' . $e->getMessage(), [
                'data' => $data,
                'user_id' => $userId,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => 'Failed to log meeting: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get place details from coordinates using Google Maps API
     */
    protected function getPlaceDetails(float $latitude, float $longitude): array
    {
        try {
            $response = Http::get('https://maps.googleapis.com/maps/api/geocode/json', [
                'latlng' => $latitude . ',' . $longitude,
                'key' => $this->googleMapsApiKey
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                if ($data['status'] === 'OK' && !empty($data['results'])) {
                    $result = $data['results'][0];
                    
                    return [
                        'name' => $this->extractPlaceName($result),
                        'address' => $result['formatted_address'],
                        'place_id' => $result['place_id'],
                        'types' => $result['types']
                    ];
                }
            }

            return [
                'name' => null,
                'address' => null,
                'place_id' => null,
                'types' => []
            ];

        } catch (\Exception $e) {
            Log::error('Error getting place details: ' . $e->getMessage(), [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'exception' => $e
            ]);

            return [
                'name' => null,
                'address' => null,
                'place_id' => null,
                'types' => []
            ];
        }
    }

    /**
     * Extract place name from Google Maps result
     */
    protected function extractPlaceName(array $result): ?string
    {
        // Try to get the most specific name from address components
        foreach ($result['address_components'] as $component) {
            if (in_array('establishment', $component['types']) || 
                in_array('point_of_interest', $component['types'])) {
                return $component['long_name'];
            }
        }

        // If no specific name found, use the first part of the formatted address
        $parts = explode(',', $result['formatted_address']);
        return trim($parts[0]);
    }

    /**
     * Get meeting history for a contact
     */
    public function getContactMeetingHistory(int $userId, int $contactId, array $filters = []): array
    {
        return $this->crmService->getInteractionLogs(
            $userId,
            $contactId,
            'meeting',
            $filters
        );
    }

    /**
     * Get user's meeting history
     */
    public function getUserMeetingHistory(int $userId, array $filters = []): array
    {
        return $this->crmService->getUserInteractionLogs(
            $userId,
            ['meeting', 'meeting_attendance'],
            $filters
        );
    }
} 