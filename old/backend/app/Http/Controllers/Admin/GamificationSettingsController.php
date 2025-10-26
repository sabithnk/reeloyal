<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class GamificationSettingsController extends Controller
{
    /**
     * Show the gamification settings page.
     */
    public function index()
    {
        $settings = Cache::remember('gamification_settings', 3600, function () {
            return [
                // Points settings
                'points_per_referral' => config('gamification.points_per_referral', 100),
                'points_per_purchase' => config('gamification.points_per_purchase', 10),
                'points_per_review' => config('gamification.points_per_review', 50),

                // Badge settings
                'badge_image_size' => config('gamification.badge_image_size', 128),
                'badge_image_types' => config('gamification.badge_image_types', 'png,jpg,jpeg'),
                'max_badge_size' => config('gamification.max_badge_size', 512),

                // Lucky draw settings
                'min_lucky_draw_duration' => config('gamification.min_lucky_draw_duration', 7),
                'max_lucky_draw_duration' => config('gamification.max_lucky_draw_duration', 30),
                'min_ticket_price' => config('gamification.min_ticket_price', 100),
                'max_winners_per_draw' => config('gamification.max_winners_per_draw', 10),

                // Notification settings
                'notify_badge_earned' => config('gamification.notify_badge_earned', true),
                'notify_lucky_draw_win' => config('gamification.notify_lucky_draw_win', true),
                'notify_points_earned' => config('gamification.notify_points_earned', true),
            ];
        });

        return view('admin.gamification.settings', compact('settings'));
    }

    /**
     * Update gamification settings.
     */
    public function update(Request $request)
    {
        $section = $request->input('section');
        $rules = $this->getValidationRules($section);
        
        $validator = Validator::make($request->all(), $rules);
        
        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        $settings = $this->getSettingsFromRequest($request, $section);
        
        foreach ($settings as $key => $value) {
            config(["gamification.{$key}" => $value]);
        }

        // Clear the settings cache
        Cache::forget('gamification_settings');

        return redirect()
            ->back()
            ->with('success', 'Settings updated successfully.');
    }

    /**
     * Get validation rules for the specified section.
     */
    private function getValidationRules(string $section): array
    {
        $rules = [
            'points' => [
                'points_per_referral' => 'required|integer|min:0',
                'points_per_purchase' => 'required|integer|min:0',
                'points_per_review' => 'required|integer|min:0',
            ],
            'badges' => [
                'badge_image_size' => 'required|integer|min:64|max:256',
                'badge_image_types' => 'required|string|regex:/^[a-z,]+$/',
                'max_badge_size' => 'required|integer|min:64|max:2048',
            ],
            'lucky_draws' => [
                'min_lucky_draw_duration' => 'required|integer|min:1',
                'max_lucky_draw_duration' => 'required|integer|min:1',
                'min_ticket_price' => 'required|integer|min:1',
                'max_winners_per_draw' => 'required|integer|min:1',
            ],
            'notifications' => [
                'notify_badge_earned' => 'boolean',
                'notify_lucky_draw_win' => 'boolean',
                'notify_points_earned' => 'boolean',
            ],
        ];

        return $rules[$section] ?? [];
    }

    /**
     * Get settings from request based on section.
     */
    private function getSettingsFromRequest(Request $request, string $section): array
    {
        $settings = [];
        
        switch ($section) {
            case 'points':
                $settings = [
                    'points_per_referral' => $request->input('points_per_referral'),
                    'points_per_purchase' => $request->input('points_per_purchase'),
                    'points_per_review' => $request->input('points_per_review'),
                ];
                break;

            case 'badges':
                $settings = [
                    'badge_image_size' => $request->input('badge_image_size'),
                    'badge_image_types' => $request->input('badge_image_types'),
                    'max_badge_size' => $request->input('max_badge_size'),
                ];
                break;

            case 'lucky_draws':
                $settings = [
                    'min_lucky_draw_duration' => $request->input('min_lucky_draw_duration'),
                    'max_lucky_draw_duration' => $request->input('max_lucky_draw_duration'),
                    'min_ticket_price' => $request->input('min_ticket_price'),
                    'max_winners_per_draw' => $request->input('max_winners_per_draw'),
                ];
                break;

            case 'notifications':
                $settings = [
                    'notify_badge_earned' => $request->boolean('notify_badge_earned'),
                    'notify_lucky_draw_win' => $request->boolean('notify_lucky_draw_win'),
                    'notify_points_earned' => $request->boolean('notify_points_earned'),
                ];
                break;
        }

        return $settings;
    }
} 