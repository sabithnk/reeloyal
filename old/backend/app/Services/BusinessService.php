<?php

namespace App\Services;

use App\Models\Business;
use App\Models\User;
use App\Models\BusinessSettings;
use App\Models\BusinessVerificationDocument;
use App\Models\BusinessOperatingHours;
use App\Models\BusinessLoyaltyRule;
use App\Models\BusinessHierarchy;
use App\Models\BusinessNotification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model;

class BusinessService extends BaseService
{
    public function __construct(Business $model)
    {
        parent::__construct($model);
    }

    public function create(array $data): Business
    {
        try {
            DB::beginTransaction();

            // Handle image uploads
            if (isset($data['logo'])) {
                $data['logo'] = $this->uploadImage($data['logo'], 'businesses/logos');
            }
            if (isset($data['cover_image'])) {
                $data['cover_image'] = $this->uploadImage($data['cover_image'], 'businesses/covers');
            }

            // Create business
            $business = parent::create($data);

            // Handle categories
            if (isset($data['categories'])) {
                $business->categories()->sync($data['categories']);
            }

            // Handle settings
            if (isset($data['settings'])) {
                $business->settings()->update($data['settings']);
            }

            // Handle operating hours
            if (isset($data['operating_hours'])) {
                foreach ($data['operating_hours'] as $day => $hours) {
                    $business->operatingHours()->updateOrCreate(
                        ['day_of_week' => $day],
                        $hours
                    );
                }
            }

            // Handle loyalty rules
            if (isset($data['loyalty_rules'])) {
                foreach ($data['loyalty_rules'] as $rule) {
                    $business->loyaltyRules()->create($rule);
                }
            }

            DB::commit();
            return $business;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create business: ' . $e->getMessage());
            throw $e;
        }
    }

    public function createWithOwner(array $data, User $owner): Business
    {
        $data['owner_id'] = $owner->id;
        return $this->create($data);
    }

    public function update(Model $model, array $data): bool
    {
        try {
            DB::beginTransaction();

            // Handle image uploads
            if (isset($data['logo'])) {
                if ($model->logo) {
                    Storage::delete($model->logo);
                }
                $data['logo'] = $this->uploadImage($data['logo'], 'businesses/logos');
            }
            if (isset($data['cover_image'])) {
                if ($model->cover_image) {
                    Storage::delete($model->cover_image);
                }
                $data['cover_image'] = $this->uploadImage($data['cover_image'], 'businesses/covers');
            }

            // Update business
            $model = parent::update($model, $data);

            // Handle categories
            if (isset($data['categories'])) {
                $model->categories()->sync($data['categories']);
            }

            // Handle settings
            if (isset($data['settings'])) {
                $model->settings()->update($data['settings']);
            }

            // Handle operating hours
            if (isset($data['operating_hours'])) {
                foreach ($data['operating_hours'] as $day => $hours) {
                    $model->operatingHours()->updateOrCreate(
                        ['day_of_week' => $day],
                        $hours
                    );
                }
            }

            // Handle loyalty rules
            if (isset($data['loyalty_rules'])) {
                $model->loyaltyRules()->delete();
                foreach ($data['loyalty_rules'] as $rule) {
                    $model->loyaltyRules()->create($rule);
                }
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update business: ' . $e->getMessage());
            throw $e;
        }
    }

    public function delete(Model $model): bool
    {
        try {
            DB::beginTransaction();

            // Delete logo and cover image
            if ($model->logo) {
                Storage::delete($model->logo);
            }
            if ($model->cover_image) {
                Storage::delete($model->cover_image);
            }

            // Delete verification documents
            foreach ($model->verificationDocuments as $document) {
                Storage::delete($document->file_path);
                $document->delete();
            }

            // Delete business
            $model->delete();

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting business: ' . $e->getMessage());
            throw $e;
        }
    }

    public function verify(Business $business, User $verifier)
    {
        try {
            DB::beginTransaction();

            $business->update([
                'is_verified' => true,
                'verified_at' => now(),
                'verified_by' => $verifier->id
            ]);

            // Update verification documents
            $business->verificationDocuments()->update([
                'is_verified' => true,
                'verified_at' => now(),
                'verified_by' => $verifier->id
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $business->id,
                'type' => 'verification',
                'title' => 'Business Verified',
                'content' => 'Your business has been verified successfully.',
                'priority' => 'high',
                'status' => 'sent',
                'data' => [
                    'verified_by' => $verifier->name,
                    'verified_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $business;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error verifying business: ' . $e->getMessage());
            throw $e;
        }
    }

    public function unverify(Business $business)
    {
        try {
            DB::beginTransaction();

            $business->update([
                'is_verified' => false,
                'verified_at' => null,
                'verified_by' => null
            ]);

            // Update verification documents
            $business->verificationDocuments()->update([
                'is_verified' => false,
                'verified_at' => null,
                'verified_by' => null
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $business->id,
                'type' => 'verification',
                'title' => 'Business Unverified',
                'content' => 'Your business verification has been revoked.',
                'priority' => 'high',
                'status' => 'sent',
                'data' => [
                    'unverified_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $business;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error unverifying business: ' . $e->getMessage());
            throw $e;
        }
    }

    public function uploadVerificationDocument(Business $business, array $data)
    {
        try {
            DB::beginTransaction();

            $document = BusinessVerificationDocument::create([
                'business_id' => $business->id,
                'document_type' => $data['document_type'],
                'document_number' => $data['document_number'] ?? null,
                'file_path' => $this->uploadFile($data['file'], 'businesses/documents'),
                'file_name' => $data['file']->getClientOriginalName(),
                'file_type' => $data['file']->getClientMimeType(),
                'file_size' => $data['file']->getSize(),
                'notes' => $data['notes'] ?? null,
                'is_verified' => false
            ]);

            // Create notification
            BusinessNotification::create([
                'business_id' => $business->id,
                'type' => 'document_upload',
                'title' => 'New Verification Document',
                'content' => 'A new verification document has been uploaded.',
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'document_type' => $data['document_type'],
                    'document_number' => $data['document_number'] ?? null,
                    'uploaded_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $document;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error uploading verification document: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateOperatingHours(Business $business, array $data)
    {
        try {
            DB::beginTransaction();

            $business->operatingHours()->delete();
            foreach ($data as $day => $hours) {
                BusinessOperatingHours::create([
                    'business_id' => $business->id,
                    'day_of_week' => $day,
                    'opening_time' => $hours['opening_time'] ?? null,
                    'closing_time' => $hours['closing_time'] ?? null,
                    'is_closed' => $hours['is_closed'] ?? false,
                    'is_24_hours' => $hours['is_24_hours'] ?? false,
                    'break_times' => $hours['break_times'] ?? null,
                    'special_hours' => $hours['special_hours'] ?? null
                ]);
            }

            // Create notification
            BusinessNotification::create([
                'business_id' => $business->id,
                'type' => 'operating_hours',
                'title' => 'Operating Hours Updated',
                'content' => 'Business operating hours have been updated.',
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'updated_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $business->operatingHours;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating operating hours: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateLoyaltyRules(Business $business, array $data)
    {
        try {
            DB::beginTransaction();

            $business->loyaltyRules()->delete();
            foreach ($data as $rule) {
                BusinessLoyaltyRule::create([
                    'business_id' => $business->id,
                    'name' => $rule['name'],
                    'type' => $rule['type'],
                    'description' => $rule['description'] ?? null,
                    'conditions' => $rule['conditions'] ?? null,
                    'rewards' => $rule['rewards'] ?? null,
                    'points_multiplier' => $rule['points_multiplier'] ?? 1,
                    'minimum_purchase' => $rule['minimum_purchase'] ?? null,
                    'minimum_points' => $rule['minimum_points'] ?? null,
                    'maximum_points' => $rule['maximum_points'] ?? null,
                    'applicable_categories' => $rule['applicable_categories'] ?? null,
                    'excluded_categories' => $rule['excluded_categories'] ?? null,
                    'applicable_products' => $rule['applicable_products'] ?? null,
                    'excluded_products' => $rule['excluded_products'] ?? null,
                    'is_active' => $rule['is_active'] ?? true,
                    'start_date' => $rule['start_date'] ?? null,
                    'end_date' => $rule['end_date'] ?? null
                ]);
            }

            // Create notification
            BusinessNotification::create([
                'business_id' => $business->id,
                'type' => 'loyalty_rules',
                'title' => 'Loyalty Rules Updated',
                'content' => 'Business loyalty rules have been updated.',
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'updated_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $business->loyaltyRules;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating loyalty rules: ' . $e->getMessage());
            throw $e;
        }
    }

    public function createHierarchy(Business $parent, Business $child, array $data)
    {
        try {
            DB::beginTransaction();

            $hierarchy = BusinessHierarchy::create([
                'parent_business_id' => $parent->id,
                'child_business_id' => $child->id,
                'relationship_type' => $data['relationship_type'],
                'status' => 'pending',
                'settings' => $data['settings'] ?? null
            ]);

            // Create notification for parent
            BusinessNotification::create([
                'business_id' => $parent->id,
                'type' => 'hierarchy_request',
                'title' => 'New Hierarchy Request',
                'content' => "A new hierarchy request has been received from {$child->name}.",
                'priority' => 'high',
                'status' => 'sent',
                'data' => [
                    'child_business' => $child->name,
                    'relationship_type' => $data['relationship_type'],
                    'requested_at' => now()->toDateTimeString()
                ]
            ]);

            // Create notification for child
            BusinessNotification::create([
                'business_id' => $child->id,
                'type' => 'hierarchy_request',
                'title' => 'Hierarchy Request Sent',
                'content' => "Your hierarchy request has been sent to {$parent->name}.",
                'priority' => 'medium',
                'status' => 'sent',
                'data' => [
                    'parent_business' => $parent->name,
                    'relationship_type' => $data['relationship_type'],
                    'requested_at' => now()->toDateTimeString()
                ]
            ]);

            DB::commit();
            return $hierarchy;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating hierarchy: ' . $e->getMessage());
            throw $e;
        }
    }

    public function approveHierarchy(BusinessHierarchy $hierarchy, User $approver)
    {
        try {
            DB::beginTransaction();

            $hierarchy->update([
                'status' => 'active',
                'approved_at' => now(),
                'approved_by' => $approver->id
            ]);

            // Create notification for parent
            BusinessNotification::create([
                'business_id' => $hierarchy->parent_business_id,
                'type' => 'hierarchy_approved',
                'title' => 'Hierarchy Request Approved',
                'content' => "Your hierarchy request has been approved by {$approver->name}.",
                'priority' => 'high',
                'status' => 'sent',
                'data' => [
                    'child_business' => $hierarchy->childBusiness->name,
                    'relationship_type' => $hierarchy->relationship_type,
                    'approved_at' => now()->toDateTimeString(),
                    'approved_by' => $approver->name
                ]
            ]);

            // Create notification for child
            BusinessNotification::create([
                'business_id' => $hierarchy->child_business_id,
                'type' => 'hierarchy_approved',
                'title' => 'Hierarchy Request Approved',
                'content' => "Your hierarchy request has been approved by {$approver->name}.",
                'priority' => 'high',
                'status' => 'sent',
                'data' => [
                    'parent_business' => $hierarchy->parentBusiness->name,
                    'relationship_type' => $hierarchy->relationship_type,
                    'approved_at' => now()->toDateTimeString(),
                    'approved_by' => $approver->name
                ]
            ]);

            DB::commit();
            return $hierarchy;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error approving hierarchy: ' . $e->getMessage());
            throw $e;
        }
    }

    public function rejectHierarchy(BusinessHierarchy $hierarchy, string $reason)
    {
        try {
            DB::beginTransaction();

            $hierarchy->update([
                'status' => 'rejected',
                'rejection_reason' => $reason
            ]);

            // Create notification for parent
            BusinessNotification::create([
                'business_id' => $hierarchy->parent_business_id,
                'type' => 'hierarchy_rejected',
                'title' => 'Hierarchy Request Rejected',
                'content' => "Your hierarchy request has been rejected: {$reason}",
                'priority' => 'high',
                'status' => 'sent',
                'data' => [
                    'child_business' => $hierarchy->childBusiness->name,
                    'relationship_type' => $hierarchy->relationship_type,
                    'rejected_at' => now()->toDateTimeString(),
                    'rejection_reason' => $reason
                ]
            ]);

            // Create notification for child
            BusinessNotification::create([
                'business_id' => $hierarchy->child_business_id,
                'type' => 'hierarchy_rejected',
                'title' => 'Hierarchy Request Rejected',
                'content' => "Your hierarchy request has been rejected: {$reason}",
                'priority' => 'high',
                'status' => 'sent',
                'data' => [
                    'parent_business' => $hierarchy->parentBusiness->name,
                    'relationship_type' => $hierarchy->relationship_type,
                    'rejected_at' => now()->toDateTimeString(),
                    'rejection_reason' => $reason
                ]
            ]);

            DB::commit();
            return $hierarchy;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error rejecting hierarchy: ' . $e->getMessage());
            throw $e;
        }
    }

    protected function validateHierarchyTypes(Business $parent, Business $child)
    {
        $validTypes = [
            Business::TYPE_BRAND_HQ => [Business::TYPE_DISTRIBUTOR, Business::TYPE_RETAILER, Business::TYPE_BRANCH],
            Business::TYPE_DISTRIBUTOR => [Business::TYPE_RETAILER, Business::TYPE_BRANCH],
            Business::TYPE_RETAILER => [],
            Business::TYPE_BRANCH => [],
            Business::TYPE_STANDALONE => []
        ];

        if (!isset($validTypes[$parent->business_type]) || 
            !in_array($child->business_type, $validTypes[$parent->business_type])) {
            throw new \InvalidArgumentException('Invalid business hierarchy relationship');
        }
    }

    protected function uploadImage($file, $path)
    {
        return $file->store($path);
    }

    public function activate(Business $business): bool
    {
        return $business->activate();
    }

    public function deactivate(Business $business): bool
    {
        return $business->deactivate();
    }

    public function suspend(Business $business): bool
    {
        return $this->update($business, ['status' => 'suspended']);
    }

    public function changeOwner(Business $business, User $newOwner): bool
    {
        return $this->update($business, ['owner_id' => $newOwner->id]);
    }

    public function addChild(Business $parent, array $childData): Business
    {
        $childData['parent_id'] = $parent->id;
        return $this->create($childData);
    }

    public function removeParent(Business $business): bool
    {
        return $this->update($business, ['parent_id' => null]);
    }

    public function getHierarchy(Business $business): array
    {
        $hierarchy = [
            'business' => $business,
            'parent' => $business->parent,
            'children' => $business->children,
        ];

        return $hierarchy;
    }

    public function getFullHierarchy(Business $business): array
    {
        $hierarchy = [
            'business' => $business,
            'ancestors' => $business->getAllParents(),
            'descendants' => $business->getAllChildren(),
        ];

        return $hierarchy;
    }

    public function getActiveBusinesses()
    {
        return $this->model->active()->get();
    }

    public function getVerifiedBusinesses()
    {
        return $this->model->verified()->get();
    }

    public function getBusinessesByType(string $type)
    {
        return $this->model->byType($type)->get();
    }

    public function getBusinessesByCategory(string $category)
    {
        return $this->model->byCategory($category)->get();
    }

    public function getNearbyBusinesses($latitude, $longitude, $radius = 5000)
    {
        return $this->model->nearby($latitude, $longitude, $radius)->get();
    }

    public function updateSettings(Business $business, array $settings)
    {
        return $business->updateSettings($settings);
    }
} 