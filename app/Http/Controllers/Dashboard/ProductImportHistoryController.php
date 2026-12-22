<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImport;
use App\Models\ProductImportChange;
use App\Models\ProductImportItem;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ProductImportRollbackService;
use Illuminate\Http\Request;

class ProductImportHistoryController extends Controller
{
    protected $rollbackService;

    public function __construct(ProductImportRollbackService $rollbackService)
    {
        $this->rollbackService = $rollbackService;

        $this->middleware('permissionMiddleware:read-product-imports')->only(['index', 'show']);
        $this->middleware('permissionMiddleware:rollback-product-imports')->only('rollback');
    }

    public function index(Request $request)
    {
        $user = auth('user')->user();

        $query = ProductImport::query();

        if ($user->isVendor()) {
            $query->where('vendor_id', $user->vendor->id);
        }

        $statsQuery = clone $query;
        $stats = [
            'total'       => (clone $statsQuery)->count(),
            'completed'   => (clone $statsQuery)->where('status', ProductImport::STATUS_COMPLETED)->count(),
            'rolled_back' => (clone $statsQuery)->where('rollback_status', ProductImport::ROLLBACK_ROLLED_BACK)->count(),
            'failed'      => (clone $statsQuery)->where('status', ProductImport::STATUS_FAILED)->count(),
        ];

        $query->with(['vendor', 'user'])
            ->withCount('changes')
            ->orderByDesc('id');

        if (!$user->isVendor() && $request->filled('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('rollback_status')) {
            $query->where('rollback_status', $request->rollback_status);
        }

        if ($request->filled('mode')) {
            $query->where('mode', $request->mode);
        }

        if ($request->filled('search')) {
            $query->where('file_name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $hasFilters = $request->filled('user_id')
            || $request->filled('status')
            || $request->filled('rollback_status')
            || $request->filled('mode')
            || $request->filled('search')
            || $request->filled('date_from')
            || $request->filled('date_to')
            || (!$user->isVendor() && $request->filled('vendor_id'));

        $imports = $query->paginate(20)->withQueryString();

        return view('Dashboard.products.import_history')->with([
            'imports'    => $imports,
            'stats'      => $stats,
            'hasFilters' => $hasFilters,
            'vendors'    => $user->isVendor() ? collect() : Vendor::orderBy('name')->get(),
            'users'      => $user->isVendor() ? collect() : User::orderBy('name')->get(),
        ]);
    }

    public function show($id)
    {
        $user = auth('user')->user();

        $import = ProductImport::with(['vendor', 'user', 'rolledBackBy'])
            ->withCount('changes')
            ->findOrFail($id);

        $this->authorizeImport($import, $user);

        $changes = ProductImportChange::where('product_import_id', $import->id)
            ->orderBy('row_number')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        $issueItems = ProductImportItem::where('product_import_id', $import->id)
            ->where(function ($query) {
                $query->where('status', ProductImportItem::STATUS_FAILED)
                    ->orWhereNotNull('warnings');
            })
            ->orderBy('row_number')
            ->limit(500)
            ->get();

        $hasRollbackPermission = $user->has_permission('rollback-product-imports');
        $preflight = null;

        if ($hasRollbackPermission && $import->canBeRolledBack() && $import->changes_count > 0) {
            $result = $this->rollbackService->preflight($import);
            $preflight = [
                'ok'        => $result['ok'],
                'message'   => $result['message'],
                'conflicts' => $result['conflicts'],
            ];
        }

        $actionCounts = ProductImportChange::where('product_import_id', $import->id)
            ->selectRaw('action, COUNT(*) as aggregate')
            ->groupBy('action')
            ->pluck('aggregate', 'action');

        $conflicts = collect($preflight['conflicts'] ?? [])
            ->merge((array) session('rollback_conflicts', []))
            ->all();

        $productIds = $changes->pluck('product_id')
            ->merge(array_map(function ($conflict) {
                return $conflict['product_id'] ?? null;
            }, $conflicts))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $existingProductIds = count($productIds)
            ? Product::whereIn('id', $productIds)->pluck('id')->map(function ($id) {
                return (int) $id;
            })->all()
            : [];

        return view('Dashboard.products.import_history_show')->with([
            'import'                 => $import,
            'changes'                => $changes,
            'issueItems'             => $issueItems,
            'preflight'              => $preflight,
            'canRollback'            => $hasRollbackPermission && $import->canBeRolledBack(),
            'hasRollbackPermission'  => $hasRollbackPermission,
            'rollbackCounts'         => [
                'updated' => (int) ($actionCounts['updated'] ?? 0),
                'created' => (int) ($actionCounts['created'] ?? 0),
            ],
            'existingProductIds'     => $existingProductIds,
        ]);
    }

    public function rollback(Request $request, $id)
    {
        $user = auth('user')->user();

        $import = ProductImport::findOrFail($id);

        $this->authorizeImport($import, $user);

        $result = $this->rollbackService->rollback($import, $user);

        if ($result['success']) {
            return redirect()
                ->route('dashboard.products.import.history.show', $import->id)
                ->with('success', $result['message']);
        }

        return redirect()
            ->route('dashboard.products.import.history.show', $import->id)
            ->with('error', $result['message'])
            ->with('rollback_conflicts', $result['conflicts']);
    }

    protected function authorizeImport(ProductImport $import, User $user)
    {
        if ($user->isVendor()) {
            if ((int) $import->vendor_id !== (int) $user->vendor->id) {
                abort(403);
            }
        }
    }
}
