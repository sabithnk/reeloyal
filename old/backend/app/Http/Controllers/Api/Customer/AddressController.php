<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AddressController extends BaseController
{
    public function index()
    {
        try {
            $addresses = Auth::user()->addresses;

            return $this->sendResponse(
                AddressResource::collection($addresses),
                'Addresses retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving addresses: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'type' => 'required|in:shipping,billing',
                'address_line1' => 'required|string|max:255',
                'address_line2' => 'nullable|string|max:255',
                'city' => 'required|string|max:100',
                'state' => 'required|string|max:100',
                'postal_code' => 'required|string|max:20',
                'country' => 'required|string|max:100',
                'is_default' => 'boolean',
                'label' => 'nullable|string|max:50',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
                'instructions' => 'nullable|string|max:500',
            ]);

            $user = Auth::user();

            // If this is set as default, unset other default addresses of the same type
            if ($request->is_default) {
                $user->addresses()
                    ->where('type', $request->type)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $address = $user->addresses()->create($request->all());

            return $this->sendResponse(
                new AddressResource($address),
                'Address created successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error creating address: ' . $e->getMessage());
        }
    }

    public function show(Address $address)
    {
        try {
            $this->authorize('view', $address);

            return $this->sendResponse(
                new AddressResource($address),
                'Address retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving address: ' . $e->getMessage());
        }
    }

    public function update(Request $request, Address $address)
    {
        try {
            $this->authorize('update', $address);

            $request->validate([
                'type' => 'required|in:shipping,billing',
                'address_line1' => 'required|string|max:255',
                'address_line2' => 'nullable|string|max:255',
                'city' => 'required|string|max:100',
                'state' => 'required|string|max:100',
                'postal_code' => 'required|string|max:20',
                'country' => 'required|string|max:100',
                'is_default' => 'boolean',
                'label' => 'nullable|string|max:50',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
                'instructions' => 'nullable|string|max:500',
            ]);

            $user = Auth::user();

            // If this is set as default, unset other default addresses of the same type
            if ($request->is_default) {
                $user->addresses()
                    ->where('type', $request->type)
                    ->where('is_default', true)
                    ->where('id', '!=', $address->id)
                    ->update(['is_default' => false]);
            }

            $address->update($request->all());

            return $this->sendResponse(
                new AddressResource($address),
                'Address updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating address: ' . $e->getMessage());
        }
    }

    public function destroy(Address $address)
    {
        try {
            $this->authorize('delete', $address);

            $address->delete();

            return $this->sendResponse(
                null,
                'Address deleted successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error deleting address: ' . $e->getMessage());
        }
    }

    public function setDefault(Address $address)
    {
        try {
            $this->authorize('update', $address);

            $user = Auth::user();

            // Unset other default addresses of the same type
            $user->addresses()
                ->where('type', $address->type)
                ->where('is_default', true)
                ->update(['is_default' => false]);

            $address->update(['is_default' => true]);

            return $this->sendResponse(
                new AddressResource($address),
                'Default address updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error setting default address: ' . $e->getMessage());
        }
    }
} 