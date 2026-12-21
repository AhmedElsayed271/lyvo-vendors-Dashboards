<?php

namespace App\Http\Controllers\Dashboard;

use App\Helpers\Helper;
use App\Http\Controllers\Controller;
use App\Notifications\testNotification;
use App\Services\VendorDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index(VendorDashboardService $vendorDashboard)
    {
        $user = auth('user')->user();

        if (!$user->isVendor()) {
            return view('Dashboard.home');
        }

        return view('Dashboard.home')->with([
            'vendorDashboard' => $vendorDashboard->summary($user->vendor, $user),
        ]);
    }
}
