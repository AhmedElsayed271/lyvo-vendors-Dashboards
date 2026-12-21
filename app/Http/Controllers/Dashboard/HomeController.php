<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboardService;
use App\Services\VendorDashboardService;

class HomeController extends Controller
{
    public function index(VendorDashboardService $vendorDashboard, AdminDashboardService $adminDashboard)
    {
        $user = auth('user')->user();

        if ($user->isVendor()) {
            return view('Dashboard.home')->with([
                'vendorDashboard' => $vendorDashboard->summary($user->vendor, $user),
            ]);
        }

        return view('Dashboard.home')->with([
            'adminDashboard' => $adminDashboard->summary($user),
        ]);
    }
}
