<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model;

class CouponService extends BaseService
{
    public function __construct(Coupon $model)
    {
        parent::__construct($model);
    }

    public function create(array $data): Model
    {
        try {
            DB::beginTransaction();

            $data['code'] = $this->generateUniqueCode();
            $data['created_by'] = auth()->id();
            $data['updated_by'] = auth()->id();

            $coupon = parent::create($data);

            DB::commit();
            return $coupon;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create coupon: ' . $e->getMessage());
            throw $e;
        }
    }

    public function update(Model $model, array $data): bool
    {
        try {
            DB::beginTransaction();

            $data['updated_by'] = auth()->id();
            $result = parent::update($model, $data);

            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update coupon: ' . $e->getMessage());
            throw $e;
        }
    }

    public function delete(Model $model): bool
    {
        try {
            DB::beginTransaction();

            $result = parent::delete($model);

            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete coupon: ' . $e->getMessage());
            throw $e;
        }
    }

    public function validate(Coupon $coupon, User $user, $amount = null)
    {
        if (!$coupon->isActive()) {
            return false;
        }

        if ($coupon->user_id && $coupon->user_id !== $user->id) {
            return false;
        }

        if ($coupon->min_amount && $amount < $coupon->min_amount) {
            return false;
        }

        if ($coupon->max_amount && $amount > $coupon->max_amount) {
            return false;
        }

        if ($coupon->usage_limit && $coupon->usage_count >= $coupon->usage_limit) {
            return false;
        }

        if ($coupon->user_usage_limit) {
            $userUsageCount = $coupon->usageHistory()
                ->where('user_id', $user->id)
                ->count();

            if ($userUsageCount >= $coupon->user_usage_limit) {
                return false;
            }
        }

        return true;
    }

    public function apply(Coupon $coupon, User $user, $amount)
    {
        if (!$this->validate($coupon, $user, $amount)) {
            return false;
        }

        try {
            DB::beginTransaction();

            $discount = $this->calculateDiscount($coupon, $amount);
            $coupon->increment('usage_count');

            $coupon->usageHistory()->create([
                'user_id' => $user->id,
                'amount' => $amount,
                'discount' => $discount,
                'created_by' => auth()->id()
            ]);

            DB::commit();
            return $discount;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to apply coupon: ' . $e->getMessage());
            throw $e;
        }
    }

    protected function calculateDiscount(Coupon $coupon, $amount)
    {
        if ($coupon->type === 'percentage') {
            return $amount * ($coupon->amount / 100);
        }

        return $coupon->amount;
    }

    protected function generateUniqueCode()
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (Coupon::where('code', $code)->exists());

        return $code;
    }

    public function getActiveCoupons(User $user = null)
    {
        $query = Coupon::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });

        if ($user) {
            $query->where(function ($q) use ($user) {
                $q->whereNull('user_id')
                    ->orWhere('user_id', $user->id);
            });
        }

        return $query->get();
    }

    public function getUserCoupons(User $user)
    {
        return Coupon::where('user_id', $user->id)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->get();
    }
} 