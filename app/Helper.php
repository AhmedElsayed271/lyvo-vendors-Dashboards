<?php

use App\Models\Setting;
use App\Support\Appearance;

if (!function_exists('getPercentage')) {
    function getPercentage($smallNum, $bigNum){
        return ($smallNum / $bigNum) * 100;
    }
}

if (!function_exists('getNumberFomPercentage')) {
    function getNumberFomPercentage($bigNum, $percentage){
        return ($bigNum / 100) * $percentage;
    }
}

if (!function_exists('getSettingRecord')) {
    function getSettingRecord(){
        static $setting = false;
        if ($setting === false) {
            try {
                $setting = Setting::query()->first();
            } catch (\Throwable $e) {
                $setting = null;
            }
        }
        return $setting;
    }
}

if (!function_exists('getSiteName')) {
    function getSiteName(){
        if(!session('site_name')){
            $setting = getSettingRecord();
            $name = $setting && filled($setting->site_name) ? $setting->site_name : 'Lyvo';
            session(['site_name' => $name]);
        }

        return session('site_name');
    }
}

if (!function_exists('getSiteLogoUrl')) {
    function getSiteLogoUrl(){
        $setting = getSettingRecord();
        $logo = $setting ? $setting->logo : null;

        if ($logo) {
            $candidates = [
                'uploads/settings/' . $logo,
                'uploads/' . $logo,
                ltrim($logo, '/'),
            ];
            foreach ($candidates as $candidate) {
                if (is_file(public_path($candidate))) {
                    return asset($candidate);
                }
            }
        }

        return asset('assets/admin/img/lyvo-mark.svg');
    }
}

if (!function_exists('getAppearance')) {
    function getAppearance(){
        return Appearance::settings();
    }
}

if (!function_exists('getDateFormat')) {
    function getDateFormat(){
        if(!session('date_format')){
            $setting = getSettingRecord();
            session(['date_format' => $setting->date_format ?? 'Y-m-d']);
        }

        return session('date_format');
    }
}

if (!function_exists('getTimeZone')) {
    function getTimeZone(){
        if(!session('time_zone')){
            $setting = getSettingRecord();
            session(['time_zone' => $setting->time_zone ?? 'Africa/Cairo']);
        }

        return session('time_zone');
    }
}
