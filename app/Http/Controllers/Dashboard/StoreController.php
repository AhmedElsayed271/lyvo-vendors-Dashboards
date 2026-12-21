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
    public const PERMISSION_ALL = 'update-store';
    public const PERMISSION_LOGO = 'update-store-logo';
    public const PERMISSION_PHONE = 'update-store-phone';
    public const PERMISSION_DESCRIPTION = 'update-store-description';

    public const PERMISSIONS = [
        self::PERMISSION_ALL,
        self::PERMISSION_LOGO,
        self::PERMISSION_PHONE,
        self::PERMISSION_DESCRIPTION,
    ];

    protected $VendorsService;
    protected $ActivityLogsService;

    public function __construct(VendorsService $VendorsService, ActivityLogsService $ActivityLogsService)
    {
        $this->VendorsService = $VendorsService;
        $this->ActivityLogsService = $ActivityLogsService;

        $this->middleware('permissionMiddleware:' . implode(',', self::PERMISSIONS));
    }

    public function edit()
    {
        $user = auth('user')->user();

        return view('Dashboard.store.edit')->with([
            'data'    => $this->currentVendor(),
            'canEdit' => $this->permissionsFor($user),
        ]);
    }

    public function update(Request $request)
    {
        $user = auth('user')->user();
        $vendor = $this->currentVendor();
        $canEdit = $this->permissionsFor($user);

        $rules = [];

        if ($canEdit['phone']) {
            $rules['phone'] = 'nullable|string|max:50';
        }

        if ($canEdit['description']) {
            $rules['description'] = 'nullable|string|max:5000';
        }

        if ($canEdit['logo']) {
            $rules['logo'] = 'nullable|image|max:4096';
            $rules['remove_logo'] = 'nullable|boolean';
        }

        $request->validate($rules);

        if ($canEdit['logo']) {
            if ($request->hasFile('logo')) {
                $this->VendorsService->deleteLogo($vendor);
                $vendor->logo = $this->VendorsService->uploadLogo($request->file('logo'));
            } elseif ($request->boolean('remove_logo')) {
                $this->VendorsService->deleteLogo($vendor);
            }
        }

        if ($canEdit['phone'] && $request->has('phone')) {
            $vendor->phone = $request->filled('phone') ? $request->input('phone') : null;
        }

        if ($canEdit['description'] && $request->has('description')) {
            $vendor->description = $request->filled('description') ? $request->input('description') : null;
        }

        $vendor->save();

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
     * Resolve which store sections the user may edit.
     */
    private function permissionsFor(User $user): array
    {
        $all = $user->has_permission(self::PERMISSION_ALL);

        return [
            'all'         => $all,
            'logo'        => $all || $user->has_permission(self::PERMISSION_LOGO),
            'phone'       => $all || $user->has_permission(self::PERMISSION_PHONE),
            'description' => $all || $user->has_permission(self::PERMISSION_DESCRIPTION),
        ];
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
