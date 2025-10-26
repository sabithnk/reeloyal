<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Http\Resources\PaymentMethodResource;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PaymentMethodController extends BaseController
{
    public function index(Request $request)
    {
        try {
            $paymentMethods = $request->user()->paymentMethods()
                ->orderBy('is_default', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            return $this->sendResponse(
                PaymentMethodResource::collection($paymentMethods),
                'Payment methods retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving payment methods: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'type' => 'required|in:credit_card,debit_card,paypal',
                'card_number' => 'required_if:type,credit_card,debit_card|string|max:19',
                'card_holder_name' => 'required_if:type,credit_card,debit_card|string|max:255',
                'expiry_month' => 'required_if:type,credit_card,debit_card|integer|between:1,12',
                'expiry_year' => 'required_if:type,credit_card,debit_card|integer|min:' . date('Y'),
                'cvv' => 'required_if:type,credit_card,debit_card|string|max:4',
                'is_default' => 'boolean',
            ]);

            $user = $request->user();

            // If this is set as default, unset other default payment methods
            if ($request->is_default) {
                $user->paymentMethods()->update(['is_default' => false]);
            }

            // Create payment method
            $paymentMethod = $user->paymentMethods()->create([
                'type' => $request->type,
                'card_number' => $request->type === 'paypal' ? null : substr($request->card_number, -4),
                'card_holder_name' => $request->type === 'paypal' ? null : $request->card_holder_name,
                'expiry_month' => $request->type === 'paypal' ? null : $request->expiry_month,
                'expiry_year' => $request->type === 'paypal' ? null : $request->expiry_year,
                'is_default' => $request->is_default,
            ]);

            // TODO: Implement payment method validation with payment gateway

            return $this->sendResponse(
                new PaymentMethodResource($paymentMethod),
                'Payment method added successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error adding payment method: ' . $e->getMessage());
        }
    }

    public function show(PaymentMethod $paymentMethod)
    {
        try {
            $this->authorize('view', $paymentMethod);

            return $this->sendResponse(
                new PaymentMethodResource($paymentMethod),
                'Payment method retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving payment method: ' . $e->getMessage());
        }
    }

    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        try {
            $this->authorize('update', $paymentMethod);

            $request->validate([
                'card_holder_name' => 'required_if:type,credit_card,debit_card|string|max:255',
                'expiry_month' => 'required_if:type,credit_card,debit_card|integer|between:1,12',
                'expiry_year' => 'required_if:type,credit_card,debit_card|integer|min:' . date('Y'),
                'is_default' => 'boolean',
            ]);

            // If this is set as default, unset other default payment methods
            if ($request->is_default) {
                $request->user()->paymentMethods()
                    ->where('id', '!=', $paymentMethod->id)
                    ->update(['is_default' => false]);
            }

            $paymentMethod->update([
                'card_holder_name' => $request->card_holder_name,
                'expiry_month' => $request->expiry_month,
                'expiry_year' => $request->expiry_year,
                'is_default' => $request->is_default,
            ]);

            // TODO: Implement payment method update with payment gateway

            return $this->sendResponse(
                new PaymentMethodResource($paymentMethod),
                'Payment method updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error updating payment method: ' . $e->getMessage());
        }
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        try {
            $this->authorize('delete', $paymentMethod);

            // TODO: Implement payment method deletion with payment gateway

            $paymentMethod->delete();

            return $this->sendResponse(
                null,
                'Payment method deleted successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error deleting payment method: ' . $e->getMessage());
        }
    }

    public function setDefault(PaymentMethod $paymentMethod)
    {
        try {
            $this->authorize('update', $paymentMethod);

            // Unset other default payment methods
            $paymentMethod->user->paymentMethods()
                ->where('id', '!=', $paymentMethod->id)
                ->update(['is_default' => false]);

            $paymentMethod->update(['is_default' => true]);

            return $this->sendResponse(
                new PaymentMethodResource($paymentMethod),
                'Default payment method updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error setting default payment method: ' . $e->getMessage());
        }
    }

    public function getDefault(Request $request)
    {
        try {
            $paymentMethod = $request->user()->paymentMethods()
                ->where('is_default', true)
                ->first();

            if (!$paymentMethod) {
                return $this->sendError('No default payment method found.');
            }

            return $this->sendResponse(
                new PaymentMethodResource($paymentMethod),
                'Default payment method retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving default payment method: ' . $e->getMessage());
        }
    }

    public function validateCard(Request $request)
    {
        try {
            $request->validate([
                'card_number' => 'required|string|max:19',
                'expiry_month' => 'required|integer|between:1,12',
                'expiry_year' => 'required|integer|min:' . date('Y'),
                'cvv' => 'required|string|max:4',
            ]);

            // TODO: Implement card validation logic (e.g., using a third-party service)

            return $this->sendResponse(
                null,
                'Card is valid'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error validating card: ' . $e->getMessage());
        }
    }
} 