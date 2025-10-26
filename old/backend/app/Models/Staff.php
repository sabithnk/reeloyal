<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Staff extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'user_id',
        'name',
        'email',
        'phone',
        'title',
        'bio',
        'profile_image',
        'is_active',
        'working_hours',
        'breaks',
        'time_off',
        'meta_data'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'working_hours' => 'array',
        'breaks' => 'array',
        'time_off' => 'array',
        'meta_data' => 'array'
    ];

    /**
     * Get the business that owns the staff member
     */
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the user associated with the staff member
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the services this staff member can provide
     */
    public function services()
    {
        return $this->belongsToMany(Service::class, 'staff_services')
            ->withPivot(['is_primary'])
            ->withTimestamps();
    }

    /**
     * Get the appointments for this staff member
     */
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Get the staff member's schedule for a specific date
     */
    public function getScheduleForDate($date)
    {
        $dayOfWeek = strtolower(date('l', strtotime($date)));
        return $this->working_hours[$dayOfWeek] ?? null;
    }

    /**
     * Check if the staff member is available at a specific time
     */
    public function isAvailableAt($date, $time)
    {
        // Check if staff is active
        if (!$this->is_active) {
            return false;
        }

        // Check if staff is on time off
        if ($this->isOnTimeOff($date)) {
            return false;
        }

        // Get working hours for the day
        $schedule = $this->getScheduleForDate($date);
        if (!$schedule) {
            return false;
        }

        // Check if time is within working hours
        $time = strtotime($time);
        $startTime = strtotime($schedule['start']);
        $endTime = strtotime($schedule['end']);

        if ($time < $startTime || $time > $endTime) {
            return false;
        }

        // Check if time is during a break
        if ($this->isDuringBreak($date, $time)) {
            return false;
        }

        // Check if staff has any appointments at this time
        if ($this->hasAppointmentAt($date, $time)) {
            return false;
        }

        return true;
    }

    /**
     * Check if the staff member is on time off for a specific date
     */
    public function isOnTimeOff($date)
    {
        if (empty($this->time_off)) {
            return false;
        }

        foreach ($this->time_off as $timeOff) {
            $startDate = strtotime($timeOff['start_date']);
            $endDate = strtotime($timeOff['end_date']);
            $checkDate = strtotime($date);

            if ($checkDate >= $startDate && $checkDate <= $endDate) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if a specific time is during a break
     */
    public function isDuringBreak($date, $time)
    {
        if (empty($this->breaks)) {
            return false;
        }

        $dayOfWeek = strtolower(date('l', strtotime($date)));

        foreach ($this->breaks as $break) {
            if ($break['day'] === $dayOfWeek) {
                $breakStart = strtotime($break['start']);
                $breakEnd = strtotime($break['end']);

                if ($time >= $breakStart && $time <= $breakEnd) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if the staff member has an appointment at a specific time
     */
    public function hasAppointmentAt($date, $time)
    {
        return $this->appointments()
            ->whereDate('start_time', $date)
            ->where(function ($query) use ($time) {
                $query->where('start_time', '<=', date('Y-m-d H:i:s', $time))
                    ->where('end_time', '>', date('Y-m-d H:i:s', $time));
            })
            ->exists();
    }

    /**
     * Get the staff member's available time slots for a specific date and service
     */
    public function getAvailableTimeSlots($date, Service $service)
    {
        $slots = [];
        $schedule = $this->getScheduleForDate($date);

        if (!$schedule) {
            return $slots;
        }

        $startTime = strtotime($schedule['start']);
        $endTime = strtotime($schedule['end']);
        $currentTime = $startTime;

        while ($currentTime + ($service->duration * 60) <= $endTime) {
            if ($this->isAvailableAt($date, date('H:i:s', $currentTime))) {
                $slots[] = date('H:i:s', $currentTime);
            }
            $currentTime += 30 * 60; // 30-minute intervals
        }

        return $slots;
    }
} 