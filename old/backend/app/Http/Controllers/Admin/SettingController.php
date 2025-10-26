<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    public function index()
    {
        $groups = Setting::select('group')->distinct()->pluck('group');
        $settings = Setting::all()->groupBy('group');
        
        return view('admin.settings.index', compact('groups', 'settings'));
    }

    public function update(Request $request)
    {
        $settings = $request->except('_token');
        
        foreach ($settings as $key => $value) {
            Setting::set($key, $value);
        }

        Cache::forget('settings');
        
        return redirect()->route('admin.settings.index')
            ->with('success', 'Settings updated successfully.');
    }

    public function getSettings()
    {
        $settings = Cache::remember('settings', 3600, function () {
            return Setting::all()->pluck('value', 'key');
        });

        return response()->json($settings);
    }

    public function getPublicSettings()
    {
        $settings = Cache::remember('public_settings', 3600, function () {
            return Setting::getPublicSettings()->pluck('value', 'key');
        });

        return response()->json($settings);
    }
} 