<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\parentcollections\createRequest;
use App\Http\Requests\parentcollections\editRequest;
use App\Models\Category;
use App\Models\ParentCollection;
use App\Services\ActivityLogsService;
use Illuminate\Support\Facades\DB;

class ParentCollectionController extends Controller
{
    protected $ActivityLogsService;

    public function __construct(ActivityLogsService $ActivityLogsService)
    {
        $this->ActivityLogsService = $ActivityLogsService;

        $this->middleware('permissionMiddleware:read-parent-collections')->only('index');
        $this->middleware('permissionMiddleware:create-parent-collections')->only(['create', 'store']);
        $this->middleware('permissionMiddleware:update-parent-collections')->only(['edit', 'update']);
        $this->middleware('permissionMiddleware:delete-parent-collections')->only('destroy');
    }

    public function index()
    {
        $parentCollections = ParentCollection::with(['collection.category'])
            ->withCount('products')
            ->orderBy('id')
            ->get();

        return view('Dashboard.parentcollections.index')->with([
            'parentCollections' => $parentCollections,
        ]);
    }

    public function create()
    {
        return view('Dashboard.parentcollections.create')->with([
            'categories' => $this->taxonomyCategories(),
        ]);
    }

    public function store(createRequest $request)
    {
        try {
            DB::beginTransaction();

            $parentCollection = ParentCollection::create($request->only('collection_id', 'en', 'ar', 'status'));

            DB::commit();

            $this->log($parentCollection->id, 'create');

            return redirect(route('dashboard.parent-collections.index'))->with('success', trans('admin.success'));
        } catch (\Exception $ex) {
            DB::rollBack();

            return redirect(route('dashboard.parent-collections.index'))->with('error', trans('admin.Failed'));
        }
    }

    public function edit($id)
    {
        $data = ParentCollection::findOrFail($id);

        return view('Dashboard.parentcollections.edit')->with([
            'data'       => $data,
            'categories' => $this->taxonomyCategories(),
        ]);
    }

    public function update(editRequest $request, $id)
    {
        try {
            DB::beginTransaction();

            $parentCollection = ParentCollection::findOrFail($id);
            $parentCollection->update($request->only('collection_id', 'en', 'ar', 'status'));

            DB::commit();

            $this->log($parentCollection->id, 'update');

            return redirect(route('dashboard.parent-collections.index'))->with('success', trans('admin.success'));
        } catch (\Exception $ex) {
            DB::rollBack();

            return redirect(route('dashboard.parent-collections.index'))->with('error', trans('admin.Failed'));
        }
    }

    public function destroy($id)
    {
        $parentCollection = ParentCollection::findOrFail($id);
        $parentCollection->delete();

        $this->log($id, 'delete');

        return redirect(route('dashboard.parent-collections.index'))->with('success', trans('admin.success'));
    }

    /**
     * Categories with their collections, used for the grouped collection select.
     */
    private function taxonomyCategories()
    {
        return Category::with('collections')
            ->orderBy('id')
            ->get()
            ->filter(function ($category) {
                return $category->collections->isNotEmpty();
            })
            ->values();
    }

    private function log($id, $description)
    {
        $this->ActivityLogsService->insert([
            'subject_id'   => $id,
            'subject_type' => 'App\Models\ParentCollection',
            'description'  => $description,
            'causer_id'    => auth('user')->user()->id,
            'causer_type'  => 'App\Models\User',
            'properties'   => null,
        ]);
    }
}
