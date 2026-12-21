<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\vendors\createRequest;
use App\Http\Requests\vendors\editRequest;
use App\Models\Vendor;
use App\Services\ActivityLogsService;
use App\Services\SimpleXlsx;
use App\Services\VendorImportService;
use App\Services\VendorsService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class VendorController extends Controller
{
    protected $VendorsService;
    protected $ActivityLogsService;
    protected $VendorImportService;

    public function __construct(VendorsService $VendorsService, ActivityLogsService $ActivityLogsService, VendorImportService $VendorImportService)
    {
        $this->VendorsService = $VendorsService;
        $this->ActivityLogsService = $ActivityLogsService;
        $this->VendorImportService = $VendorImportService;

        $this->middleware('permissionMiddleware:read-vendors')->only(['index', 'export']);
        $this->middleware('permissionMiddleware:create-vendors')->only(['create', 'store', 'importView', 'importPreview', 'import', 'importTemplate']);
        $this->middleware('permissionMiddleware:update-vendors')->only(['edit', 'update']);
        $this->middleware('permissionMiddleware:delete-vendors')->only('destroy');
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Vendor::withCount('products');

            if ($request->code) {
                $data->where('code', 'like', '%' . $request->code . '%');
            }

            if ($request->name) {
                $data->where('name', 'like', '%' . $request->name . '%');
            }

            if ($request->phone) {
                $data->where('phone', 'like', '%' . $request->phone . '%');
            }

            if ($request->status) {
                $data->where('status', $request->status);
            }

            if ($request->filled('has_phone')) {
                if ((string) $request->has_phone === '1') {
                    $data->whereNotNull('phone')
                        ->whereRaw("TRIM(phone) <> ''");
                } elseif ((string) $request->has_phone === '0') {
                    $data->where(function ($query) {
                        $query->whereNull('phone')
                            ->orWhereRaw("TRIM(phone) = ''");
                    });
                }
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

        $totals = Vendor::query()->selectRaw(
            'COUNT(*) as total, ' .
            'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as visible, ' .
            'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as hidden, ' .
            "COALESCE(SUM(CASE WHEN phone IS NOT NULL AND TRIM(phone) <> '' THEN 1 ELSE 0 END), 0) as with_phone",
            [Vendor::STATUS_ACTIVE, Vendor::STATUS_SUSPENDED]
        )->first();

        return view('Dashboard.vendors.index')->with([
            'stats' => [
                'total'      => (int) $totals->total,
                'visible'    => (int) $totals->visible,
                'hidden'     => (int) $totals->hidden,
                'with_phone' => (int) $totals->with_phone,
            ],
        ]);
    }

    public function importView()
    {
        return view('Dashboard.vendors.import');
    }

    public function importPreview(Request $request)
    {
        $request->validate([
            'rows' => 'required|array|min:1|max:' . VendorImportService::MAX_ROWS,
        ]);

        $user = auth('user')->user();

        $result = $this->VendorImportService->preview(
            (array) $request->input('rows', []),
            $user
        );

        return response()->json(array_merge(['status' => 'success'], $result));
    }

    public function import(Request $request)
    {
        $request->validate([
            'rows' => 'required|array|min:1|max:' . VendorImportService::MAX_ROWS,
        ]);

        $user = auth('user')->user();

        $result = $this->VendorImportService->import(
            (array) $request->input('rows', []),
            $user
        );

        return response()->json(array_merge(['status' => 'success'], $result));
    }

    public function importTemplate()
    {
        $headers = ['vendorid', 'vendorname', 'phone', 'email', 'address', 'Is_visible', 'Is_in_filter', 'timestamp'];
        $sample = ['1', 'Sample vendor', '01000000000', 'vendor@example.com', 'Vendor address', '1', '1', ''];

        $content = SimpleXlsx::build('Worksheet', [$headers, $sample]);

        return response($content, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="vendors_import_template.xlsx"',
            'Content-Length'      => strlen($content),
        ]);
    }

    public function export()
    {
        $headers = ['vendorid', 'vendorname', 'phone', 'email', 'address', 'Is_visible', 'Is_in_filter', 'timestamp'];
        $rows = [$headers];

        foreach (Vendor::with('user')->orderBy('id')->get() as $vendor) {
            $login = $vendor->user;

            $rows[] = [
                $vendor->code ?: $vendor->id,
                $vendor->name,
                $vendor->phone,
                $login ? ($login->email ?: $login->username) : '',
                $vendor->description,
                $vendor->isActive() ? '1' : '0',
                '1',
                $vendor->created_at ? $vendor->created_at->format('Y-m-d H:i:s') : '',
            ];
        }

        $content = SimpleXlsx::build('Worksheet', $rows);

        return response($content, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="vendors_export.xlsx"',
            'Content-Length'      => strlen($content),
        ]);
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
