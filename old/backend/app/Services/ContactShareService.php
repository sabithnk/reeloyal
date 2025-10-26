<?php

namespace App\Services;

use App\Models\User;
use App\Models\VCard;
use App\Services\Crm\CrmService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ContactShareService
{
    protected $crmService;

    public function __construct(CrmService $crmService)
    {
        $this->crmService = $crmService;
    }

    /**
     * Process received vCard data and create/update CRM contact
     */
    public function processReceivedContact(array $data, int $recipientUserId): array
    {
        try {
            DB::beginTransaction();

            // Extract contact details from vCard data
            $contactDetails = $this->extractContactDetails($data);

            // Try to find matching Reeloyal user
            $reeloyalUser = $this->findMatchingReeloyalUser($contactDetails);

            // Prepare CRM contact data
            $crmContactData = [
                'first_name' => $contactDetails['name'] ?? null,
                'last_name' => $contactDetails['last_name'] ?? null,
                'email' => $contactDetails['email'] ?? null,
                'phone' => $contactDetails['phone'] ?? null,
                'company' => $contactDetails['company'] ?? null,
                'title' => $contactDetails['title'] ?? null,
                'address' => $contactDetails['address'] ?? null,
                'social_media' => $contactDetails['social_media'] ?? null,
                'source' => 'vcard_share',
                'source_details' => [
                    'vcard_id' => $data['vcard_id'] ?? null,
                    'shared_by_user_id' => $reeloyalUser?->id,
                    'shared_at' => now()->toIso8601String()
                ]
            ];

            // If we found a matching Reeloyal user, link them
            if ($reeloyalUser) {
                $crmContactData['reeloyal_user_id'] = $reeloyalUser->id;
                $crmContactData['is_reeloyal_user'] = true;
            }

            // Create or update contact in CRM
            $crmContact = $this->crmService->createOrUpdateContact(
                $recipientUserId,
                $crmContactData
            );

            // Log the contact share event
            $this->logContactShare($recipientUserId, $crmContact->id, $reeloyalUser?->id);

            DB::commit();

            return [
                'success' => true,
                'contact' => $crmContact,
                'is_reeloyal_user' => (bool)$reeloyalUser,
                'matched_user' => $reeloyalUser ? [
                    'id' => $reeloyalUser->id,
                    'name' => $reeloyalUser->name,
                    'email' => $reeloyalUser->email
                ] : null
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error processing received contact: ' . $e->getMessage(), [
                'data' => $data,
                'recipient_user_id' => $recipientUserId,
                'exception' => $e
            ]);

            return [
                'success' => false,
                'error' => 'Failed to process contact: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Extract contact details from vCard data
     */
    protected function extractContactDetails(array $data): array
    {
        $details = [];

        // Handle direct vCard data
        if (isset($data['vcard_data'])) {
            $vcardData = $data['vcard_data'];
            $details = [
                'name' => $vcardData['name'] ?? null,
                'last_name' => $vcardData['last_name'] ?? null,
                'email' => $vcardData['email'] ?? null,
                'phone' => $vcardData['phone'] ?? null,
                'company' => $vcardData['company'] ?? null,
                'title' => $vcardData['title'] ?? null,
                'address' => $vcardData['address'] ?? null,
                'social_media' => $vcardData['social_media'] ?? null
            ];
        }
        // Handle vCard URL
        elseif (isset($data['vcard_url'])) {
            $vcard = VCard::where('public_url', $data['vcard_url'])->first();
            if ($vcard) {
                $details = [
                    'name' => $vcard->name,
                    'last_name' => $vcard->last_name,
                    'email' => $vcard->email,
                    'phone' => $vcard->phone,
                    'company' => $vcard->company,
                    'title' => $vcard->title,
                    'address' => $vcard->address,
                    'social_media' => $vcard->social_media
                ];
            }
        }

        return array_filter($details);
    }

    /**
     * Find matching Reeloyal user based on contact details
     */
    protected function findMatchingReeloyalUser(array $contactDetails): ?User
    {
        if (empty($contactDetails['email'])) {
            return null;
        }

        // First try exact email match
        $user = User::where('email', $contactDetails['email'])->first();
        if ($user) {
            return $user;
        }

        // Then try phone match
        if (!empty($contactDetails['phone'])) {
            $user = User::where('phone', $contactDetails['phone'])->first();
            if ($user) {
                return $user;
            }
        }

        // Finally try name + company match
        if (!empty($contactDetails['name']) && !empty($contactDetails['company'])) {
            $user = User::where('name', 'like', '%' . $contactDetails['name'] . '%')
                ->whereHas('business', function ($query) use ($contactDetails) {
                    $query->where('name', 'like', '%' . $contactDetails['company'] . '%');
                })
                ->first();
            if ($user) {
                return $user;
            }
        }

        return null;
    }

    /**
     * Log contact share event
     */
    protected function logContactShare(int $recipientUserId, int $contactId, ?int $sharedByUserId): void
    {
        $this->crmService->addInteractionLog(
            $recipientUserId,
            $contactId,
            'contact_share',
            [
                'shared_by_user_id' => $sharedByUserId,
                'shared_at' => now()->toIso8601String()
            ]
        );
    }
} 