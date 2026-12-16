<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\collections\createRequest;
use App\Http\Requests\collections\editRequest;
use App\Models\Category;
use App\Models\Collection;
use App\Services\ActivityLogsService;
use Illuminate\Support\Facades\DB;

class CollectionController extends Controller
{
    protected $ActivityLogsService;

    public function __construct(ActivityLogsService $ActivityLogsService)
    {
        $this->ActivityLogsService = $ActivityLogsService;

        $this->middleware('permissionMiddleware:read-collections')->only('index');
        $this->middleware('permissionMiddleware:create-collections')->only(['create', 'store']);
        $this->middleware('permissionMiddleware:update-collections')->only(['edit', 'update']);
        $this->middleware('permissionMiddleware:delete-collections')->only('destroy');
    }

    public function index()
    {
        $collections = Collection::with('category')
            ->withCount('parentCollections')
            ->orderBy('id')
            ->get();

        return view('Dashboard.collections.index')->with([
            'collections' => $collections,
        ]);
    }

    public function create()
    {
        return view('Dashboard.collections.create')->with([
            'categories' => Category::orderBy('id')->get(),
        ]);
    }

    public function store(createRequest $request)
    {
        try {
            DB::beginTransaction();

            $collection = Collection::create($request->only('category_id', 'en', 'ar', 'status'));

            DB::commit();

            $this->log($collection->id, 'create');

            return redirect(route('dashboard.collections.index'))->with('success', trans('admin.success'));
        } catch (\Exception $ex) {
            DB::rollBack();

            return redirect(route('dashboard.collections.index'))->with('error', trans('admin.Failed'));
        }
    }

    public function edit($id)
    {
        $data = Collection::findOrFail($id);

        return view('Dashboard.collections.edit')->with([
            'data'       => $data,
            'categories' => Category::orderBy('id')->get(),
        ]);
    }

    public function update(editRequest $request, $id)
    {
        try {
            DB::beginTransaction();

            $collection = Collection::findOrFail($id);
            $collection->update($request->only('category_id', 'en', 'ar', 'status'));

            DB::commit();

            $this->log($collection->id, 'update');

            return redirect(route('dashboard.collections.index'))->with('success', trans('admin.success'));
        } catch (\Exception $ex) {
            DB::rollBack();

            return redirect(route('dashboard.collections.index'))->with('error', trans('admin.Failed'));
        }
    }

    public function destroy($id)
    {
        $collection = Collection::findOrFail($id);
        $collection->delete();

        $this->log($id, 'delete');

        return redirect(route('dashboard.collections.index'))->with('success', trans('admin.success'));
    }

    private function log($id, $description)
    {
        $this->ActivityLogsService->insert([
            'subject_id'   => $id,
            'subject_type' => 'App\Models\Collection',
            'description'  => $description,
            'causer_id'    => auth('user')->user()->id,
            'causer_type'  => 'App\Models\User',
            'properties'   => null,
        ]);
    }
}
