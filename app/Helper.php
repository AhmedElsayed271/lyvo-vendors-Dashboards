<?php

use App\Models\Setting;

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

if (!function_exists('getSiteName')) {
    function getSiteName(){
        if(!session('site_name')){
            $setting = Setting::first();
            session(['site_name' => $setting->site_name]);
        }

        return session('site_name');
    }
}

if (!function_exists('getDateFormat')) {
    function getDateFormat(){
        if(!session('date_format')){
            $setting = Setting::first();
            session(['date_format' => $setting->date_format]);
        }

        return session('date_format');
    }
}

if (!function_exists('getTimeZone')) {
    function getTimeZone(){
        if(!session('time_zone')){
            $setting = Setting::first();
            session(['time_zone' => $setting->time_zone]);
        }

        return session('time_zone');
    }
}
