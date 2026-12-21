<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct()
    {
        $this->middleware('permissionMiddleware:read-settings')->only(['edit']);
        $this->middleware('permissionMiddleware:update-settings')->only(['update']);
    }

    public function edit(){
        $setting = Setting::first();

        return view('Dashboard.settings.edit')->with('data', $setting);
    }

    public function update(Request $request){
        $request->validate([
            'site_name'           => 'nullable|string|max:255',
            'date_format'         => 'nullable|string|max:50',
            'time_zone'           => 'nullable|string|max:100',
            'low_stock_threshold' => 'nullable|integer|min:0|max:1000000',
        ]);

        $setting = Setting::first() ?: new Setting();

        $setting->site_name = $request->site_name;
        $setting->date_format = $request->date_format;
        $setting->time_zone = $request->time_zone;

        if ($request->has('low_stock_threshold')) {
            $setting->low_stock_threshold = $request->filled('low_stock_threshold')
                ? (int) $request->low_stock_threshold
                : 5;
        } elseif ($setting->low_stock_threshold === null) {
            $setting->low_stock_threshold = 5;
        }

        $setting->save();

        //update sessaions
        session(['site_name'    => $setting->site_name]);
        session(['date_format'  => $setting->date_format]);
        session(['time_zone'    => $setting->time_zone]);

        return redirect(route('dashboard.settings.edit'))->with('success', 'success');
    }
}
