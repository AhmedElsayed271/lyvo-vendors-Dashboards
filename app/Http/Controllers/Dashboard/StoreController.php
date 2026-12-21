<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ActivityLogsService;
use App\Services\VendorsService;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    protected $VendorsService;
    protected $ActivityLogsService;

    public function __construct(VendorsService $VendorsService, ActivityLogsService $ActivityLogsService)
    {
        $this->VendorsService = $VendorsService;
        $this->ActivityLogsService = $ActivityLogsService;

        $this->middleware('permissionMiddleware:update-store');
    }

    public function edit()
    {
        return view('Dashboard.store.edit')->with([
            'data' => $this->currentVendor(),
        ]);
    }

    public function update(Request $request)
    {
        $vendor = $this->currentVendor();

        $validated = $request->validate([
            'phone'       => 'nullable|string|max:50',
            'description' => 'nullable|string|max:5000',
            'logo'        => 'nullable|image|max:4096',
            'remove_logo' => 'nullable|boolean',
        ]);

        if ($request->hasFile('logo')) {
            $this->VendorsService->deleteLogo($vendor);
            $vendor->logo = $this->VendorsService->uploadLogo($request->file('logo'));
        } elseif ($request->boolean('remove_logo')) {
            $this->VendorsService->deleteLogo($vendor);
        }

        $vendor->phone = $request->filled('phone') ? $request->input('phone') : null;
        $vendor->description = $request->filled('description') ? $request->input('description') : null;
        $vendor->save();

        $user = auth('user')->user();

        $this->ActivityLogsService->insert([
            'subject_id'   => $vendor->id,
            'subject_type' => Vendor::class,
            'description'  => 'update',
            'causer_id'    => $user->id,
            'causer_type'  => User::class,
            'properties'   => null,
        ]);

        return redirect(route('dashboard.store.edit'))->with('success', trans('admin.success'));
    }

    /**
     * Only vendors may manage a store; admins use the vendors module instead.
     */
    private function currentVendor(): Vendor
    {
        $user = auth('user')->user();
        $vendor = $user ? $user->vendor()->first() : null;

        if (!$vendor) {
            abort(403);
        }

        return $vendor;
    }
}
