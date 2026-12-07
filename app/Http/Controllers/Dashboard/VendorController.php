<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\vendors\createRequest;
use App\Http\Requests\vendors\editRequest;
use App\Models\Vendor;
use App\Services\ActivityLogsService;
use App\Services\VendorsService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class VendorController extends Controller
{
    protected $VendorsService;
    protected $ActivityLogsService;

    public function __construct(VendorsService $VendorsService, ActivityLogsService $ActivityLogsService)
    {
        $this->VendorsService = $VendorsService;
        $this->ActivityLogsService = $ActivityLogsService;

        $this->middleware('permissionMiddleware:read-vendors')->only('index');
        $this->middleware('permissionMiddleware:create-vendors')->only(['create', 'store']);
        $this->middleware('permissionMiddleware:update-vendors')->only(['edit', 'update']);
        $this->middleware('permissionMiddleware:delete-vendors')->only('destroy');
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Vendor::withCount('products');

            if ($request->name) {
                $data->where('name', 'like', '%' . $request->name . '%');
            }

            if ($request->phone) {
                $data->where('phone', 'like', '%' . $request->phone . '%');
            }

            if ($request->status) {
                $data->where('status', $request->status);
            }

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('status', function ($row) {
                    return $row->statusBadge();
                })
                ->addColumn('products_count', function ($row) {
                    return $row->products_count;
                })
                ->addColumn('created_at', function ($row) {
                    return $row->created_at ? $row->created_at->format('Y-m-d') : '';
                })
                ->addColumn('action', function ($row) {
                    $btn = '<div class="dropdown"><button type="button" class="btn btn-icon" data-toggle="dropdown" aria-label="' . trans('admin.Actions') . '"><i class="fas fa-ellipsis-vertical"></i></button><div class="dropdown-menu dropdown-menu-right" role="menu">';
                    if (auth('user')->user()->has_permission('update-vendors')) {
                        $btn .= '<a class="dropdown-item" href="' . route('dashboard.vendors.edit', $row->id) . '"><i class="fas fa-pen"></i> ' . trans('admin.Edit') . '</a>';
                    }

                    if (auth('user')->user()->has_permission('delete-vendors')) {
                        $btn .= '<div class="dropdown-divider"></div>';
                        $btn .= '<a class="dropdown-item dropdown-item-danger delete-popup" href="#" data-toggle="modal" data-target="#modal-default" data-url="' . route('dashboard.vendors.destroy', $row->id) . '"><i class="fas fa-trash"></i> ' . trans('admin.Delete') . '</a>';
                    }

                    $btn .= '</div></div>';

                    return $btn;
                })
                ->rawColumns(['action', 'status'])
                ->make(true);
        }

        return view('Dashboard.vendors.index');
    }

    public function create()
    {
        return view('Dashboard.vendors.create')->with([
            'statuses' => Vendor::statuses(),
        ]);
    }

    public function store(createRequest $request)
    {
        $vendor = $this->VendorsService->insert($request);

        $this->ActivityLogsService->insert([
            'subject_id'   => $vendor->id,
            'subject_type' => 'App\Models\Vendor',
            'description'  => 'create',
            'causer_id'    => auth('user')->user()->id,
            'causer_type'  => 'App\Models\User',
            'properties'   => null,
        ]);

        return redirect(route('dashboard.vendors.index'))->with('success', trans('admin.success'));
    }

    public function edit($id)
    {
        $vendor = Vendor::findOrFail($id);

        return view('Dashboard.vendors.edit')->with([
            'data'     => $vendor,
            'statuses' => Vendor::statuses(),
        ]);
    }

    public function update($id, editRequest $request)
    {
        $vendor = Vendor::findOrFail($id);

        $this->VendorsService->update($vendor, $request);

        $this->ActivityLogsService->insert([
            'subject_id'   => $id,
            'subject_type' => 'App\Models\Vendor',
            'description'  => 'update',
            'causer_id'    => auth('user')->user()->id,
            'causer_type'  => 'App\Models\User',
            'properties'   => null,
        ]);

        return redirect(route('dashboard.vendors.index'))->with('success', trans('admin.success'));
    }

    public function destroy($id)
    {
        $vendor = Vendor::findOrFail($id);

        $this->VendorsService->destroy($vendor);

        $this->ActivityLogsService->insert([
            'subject_id'   => $id,
            'subject_type' => 'App\Models\Vendor',
            'description'  => 'delete',
            'causer_id'    => auth('user')->user()->id,
            'causer_type'  => 'App\Models\User',
            'properties'   => null,
        ]);

        return redirect()->back()->with('success', trans('admin.success'));
    }
}
