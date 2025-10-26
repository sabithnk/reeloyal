<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessOperatingHours;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BusinessOperatingHoursService extends BaseService
{
    public function __construct(BusinessOperatingHours $model = null)
    {
        parent::__construct($model ?? new BusinessOperatingHours());
    }

    /**
     * Get business operating hours
     */
    public function getOperatingHours(Business $business): array
    {
        try {
            $hours = $business->operatingHours()
                ->orderBy('day_of_week')
                ->get()
                ->groupBy('day_of_week')
                ->map(function ($dayHours) {
                    return $dayHours->first();
                });

            // Ensure all days are present
            $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
            $result = [];

            foreach ($days as $day) {
                $result[$day] = $hours[$day] ?? [
                    'day_of_week' => $day,
                    'opening_time' => '09:00',
                    'closing_time' => '17:00',
                    'is_closed' => false,
                    'is_24_hours' => false,
                    'break_times' => []
                ];
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('Failed to get operating hours', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update business operating hours
     */
    public function updateOperatingHours(Business $business, array $hours): array
    {
        try {
            DB::beginTransaction();

            // Delete existing hours
            $business->operatingHours()->delete();

            // Create new hours
            foreach ($hours as $hour) {
                $business->operatingHours()->create([
                    'day_of_week' => $hour['day_of_week'],
                    'opening_time' => $hour['opening_time'],
                    'closing_time' => $hour['closing_time'],
                    'is_closed' => $hour['is_closed'] ?? false,
                    'is_24_hours' => $hour['is_24_hours'] ?? false,
                    'break_times' => $hour['break_times'] ?? []
                ]);
            }

            DB::commit();

            return $this->getOperatingHours($business);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update operating hours', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Set special hours for a specific date
     */
    public function setSpecialHours(Business $business, string $date, array $data): array
    {
        try {
            DB::beginTransaction();

            $specialHours = $business->operatingHours()->updateOrCreate(
                [
                    'day_of_week' => 'special',
                    'special_date' => $date
                ],
                [
                    'opening_time' => $data['opening_time'],
                    'closing_time' => $data['closing_time'],
                    'is_closed' => $data['is_closed'] ?? false,
                    'is_24_hours' => $data['is_24_hours'] ?? false,
                    'break_times' => $data['break_times'] ?? [],
                    'reason' => $data['reason'] ?? null
                ]
            );

            DB::commit();

            return $specialHours->toArray();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to set special hours', [
                'business_id' => $business->id,
                'date' => $date,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Check if business is open
     */
    public function isOpen(Business $business, Carbon $datetime): bool
    {
        try {
            $dayOfWeek = strtolower($datetime->format('l'));
            $time = $datetime->format('H:i');

            // Check for special hours first
            $specialHours = $business->operatingHours()
                ->where('day_of_week', 'special')
                ->where('special_date', $datetime->format('Y-m-d'))
                ->first();

            if ($specialHours) {
                if ($specialHours->is_closed) {
                    return false;
                }
                if ($specialHours->is_24_hours) {
                    return true;
                }
                return $this->isTimeInRange($time, $specialHours->opening_time, $specialHours->closing_time) &&
                    !$this->isTimeInBreak($time, $specialHours->break_times);
            }

            // Check regular hours
            $regularHours = $business->operatingHours()
                ->where('day_of_week', $dayOfWeek)
                ->first();

            if (!$regularHours || $regularHours->is_closed) {
                return false;
            }

            if ($regularHours->is_24_hours) {
                return true;
            }

            return $this->isTimeInRange($time, $regularHours->opening_time, $regularHours->closing_time) &&
                !$this->isTimeInBreak($time, $regularHours->break_times);
        } catch (\Exception $e) {
            Log::error('Failed to check if business is open', [
                'business_id' => $business->id,
                'datetime' => $datetime,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get next opening time
     */
    public function getNextOpeningTime(Business $business): ?Carbon
    {
        try {
            $now = now();
            $dayOfWeek = strtolower($now->format('l'));
            $time = $now->format('H:i');

            // Check special hours first
            $specialHours = $business->operatingHours()
                ->where('day_of_week', 'special')
                ->where('special_date', '>=', $now->format('Y-m-d'))
                ->orderBy('special_date')
                ->first();

            if ($specialHours && !$specialHours->is_closed) {
                if ($specialHours->is_24_hours) {
                    return $now;
                }
                if ($time < $specialHours->opening_time) {
                    return Carbon::parse($specialHours->special_date . ' ' . $specialHours->opening_time);
                }
            }

            // Check regular hours
            $regularHours = $business->operatingHours()
                ->where('day_of_week', $dayOfWeek)
                ->first();

            if ($regularHours && !$regularHours->is_closed) {
                if ($regularHours->is_24_hours) {
                    return $now;
                }
                if ($time < $regularHours->opening_time) {
                    return $now->setTimeFromTimeString($regularHours->opening_time);
                }
            }

            // Find next opening day
            $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
            $currentDayIndex = array_search($dayOfWeek, $days);
            $nextDay = null;

            for ($i = 1; $i <= 7; $i++) {
                $nextDayIndex = ($currentDayIndex + $i) % 7;
                $nextDay = $days[$nextDayIndex];
                $nextHours = $business->operatingHours()
                    ->where('day_of_week', $nextDay)
                    ->first();

                if ($nextHours && !$nextHours->is_closed) {
                    $nextDate = $now->copy()->addDays($i);
                    return $nextDate->setTimeFromTimeString($nextHours->opening_time);
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Failed to get next opening time', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get next closing time
     */
    public function getNextClosingTime(Business $business): ?Carbon
    {
        try {
            $now = now();
            $dayOfWeek = strtolower($now->format('l'));
            $time = $now->format('H:i');

            // Check special hours first
            $specialHours = $business->operatingHours()
                ->where('day_of_week', 'special')
                ->where('special_date', $now->format('Y-m-d'))
                ->first();

            if ($specialHours && !$specialHours->is_closed) {
                if ($specialHours->is_24_hours) {
                    return null;
                }
                if ($time < $specialHours->closing_time) {
                    return Carbon::parse($specialHours->special_date . ' ' . $specialHours->closing_time);
                }
            }

            // Check regular hours
            $regularHours = $business->operatingHours()
                ->where('day_of_week', $dayOfWeek)
                ->first();

            if ($regularHours && !$regularHours->is_closed) {
                if ($regularHours->is_24_hours) {
                    return null;
                }
                if ($time < $regularHours->closing_time) {
                    return $now->setTimeFromTimeString($regularHours->closing_time);
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Failed to get next closing time', [
                'business_id' => $business->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get special hours for a date range
     */
    public function getSpecialHours(Business $business, string $startDate, string $endDate): array
    {
        try {
            return $business->operatingHours()
                ->where('day_of_week', 'special')
                ->whereBetween('special_date', [$startDate, $endDate])
                ->get()
                ->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to get special hours', [
                'business_id' => $business->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Delete special hours
     */
    public function deleteSpecialHours(Business $business, string $date): void
    {
        try {
            $business->operatingHours()
                ->where('day_of_week', 'special')
                ->where('special_date', $date)
                ->delete();
        } catch (\Exception $e) {
            Log::error('Failed to delete special hours', [
                'business_id' => $business->id,
                'date' => $date,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Check if time is in range
     */
    protected function isTimeInRange(string $time, string $start, string $end): bool
    {
        return $time >= $start && $time <= $end;
    }

    /**
     * Check if time is in break
     */
    protected function isTimeInBreak(string $time, array $breaks): bool
    {
        foreach ($breaks as $break) {
            if ($this->isTimeInRange($time, $break['start_time'], $break['end_time'])) {
                return true;
            }
        }
        return false;
    }
} 