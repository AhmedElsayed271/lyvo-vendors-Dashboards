<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\products\createRequest;
use App\Http\Requests\products\editRequest;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\ActivityLogsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    protected $ActivityLogsService;

    public function __construct(ActivityLogsService $ActivityLogsService)
    {
        $this->ActivityLogsService = $ActivityLogsService;

        $this->middleware('permissionMiddleware:read-products')->only(['index', 'show']);
        $this->middleware('permissionMiddleware:create-products')->only(['create', 'store']);
        $this->middleware('permissionMiddleware:update-products')->only(['edit', 'update']);
        $this->middleware('permissionMiddleware:delete-products')->only('destroy');
    }

    public function index(Request $request)
    {
        $user = auth('user')->user();

        $query = Product::with(['vendor', 'images']);

        if ($user->isVendor()) {
            $query->forVendor($user->vendor->id);
        } elseif ($request->vendor_id) {
            $query->where('vendor_id', $request->vendor_id);
        }

        if ($request->title) {
            $query->where('title', 'like', '%' . $request->title . '%');
        }

        if ($request->quantity_min !== null && $request->quantity_min !== '') {
            $query->where('quantity', '>=', (int) $request->quantity_min);
        }

        if ($request->quantity_max !== null && $request->quantity_max !== '') {
            $query->where('quantity', '<=', (int) $request->quantity_max);
        }

        $products = $query->latest()->paginate(12)->withQueryString();

        $vendors = $user->isVendor() ? collect() : Vendor::orderBy('name')->get();

        return view('Dashboard.products.index')->with([
            'products' => $products,
            'vendors'  => $vendors,
        ]);
    }

    public function show($id)
    {
        $product = Product::with(['vendor', 'images'])->findOrFail($id);

        $this->authorizeOwnership($product);

        return view('Dashboard.products.show')->with([
            'data' => $product,
        ]);
    }

    public function create()
    {
        $user = auth('user')->user();

        return view('Dashboard.products.create')->with([
            'vendors' => $user->isVendor() ? collect() : Vendor::orderBy('name')->get(),
        ]);
    }

    public function store(createRequest $request)
    {
        $user = auth('user')->user();
        $vendorId = $user->isVendor() ? $user->vendor->id : $request->vendor_id;

        $product = DB::transaction(function () use ($request, $user, $vendorId) {
            $product = Product::create([
                'vendor_id'   => $vendorId,
                'title'       => $request->title,
                'description' => $request->description,
                'price'       => $request->price,
                'quantity'    => $request->quantity,
                'created_by'  => $user->id,
            ]);

            $this->syncImages($product, $request);

            return $product;
        });

        $this->log($product->id, 'create');

        return redirect(route('dashboard.products.index'))->with('success', trans('admin.success'));
    }

    public function edit($id)
    {
        $product = Product::with('images')->findOrFail($id);

        $this->authorizeOwnership($product);

        $user = auth('user')->user();

        return view('Dashboard.products.edit')->with([
            'data'    => $product,
            'vendors' => $user->isVendor() ? collect() : Vendor::orderBy('name')->get(),
        ]);
    }

    public function update($id, editRequest $request)
    {
        $product = Product::with('images')->findOrFail($id);

        $this->authorizeOwnership($product);

        $user = auth('user')->user();

        DB::transaction(function () use ($product, $request, $user) {
            $product->title       = $request->title;
            $product->description = $request->description;
            $product->price       = $request->price;
            $product->quantity    = $request->quantity;

            if (!$user->isVendor() && $request->filled('vendor_id')) {
                $product->vendor_id = $request->vendor_id;
            }

            $product->save();

            $this->syncImages($product, $request);

            return $product;
        });

        $this->log($product->id, 'update');

        return redirect(route('dashboard.products.index'))->with('success', trans('admin.success'));
    }

    public function destroy($id)
    {
        $product = Product::with('images')->findOrFail($id);

        $this->authorizeOwnership($product);

        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $product->delete();

        $this->log($id, 'delete');

        return redirect()->back()->with('success', trans('admin.success'));
    }

    /**
     * Make sure a vendor can only touch his own products.
     */
    private function authorizeOwnership($product)
    {
        $user = auth('user')->user();

        if ($user->isVendor() && (int) $product->vendor_id !== (int) $user->vendor->id) {
            abort(403);
        }
    }

    /**
     * Persist the uploaded images and reconcile order / primary image.
     */
    private function syncImages(Product $product, Request $request)
    {
        // Remove images explicitly deleted by the user.
        foreach ((array) $request->input('remove_images', []) as $imageId) {
            $image = $product->images()->where('id', $imageId)->first();

            if ($image) {
                Storage::disk('public')->delete($image->path);
                $image->delete();
            }
        }

        $files = $request->file('images', []);

        if ($files instanceof \Illuminate\Http\UploadedFile) {
            $files = [$files];
        }

        $files = array_values((array) $files);
        $order = (array) $request->input('gallery_order', []);
        $primaryKey = $request->input('primary_key');

        $sort = 0;

        if (empty($order)) {
            // Graceful fallback when the uploader javascript is not available.
            foreach ($files as $index => $file) {
                $this->createImage($product, $file, $sort === 0, $sort);
                $sort++;
            }
        } else {
            foreach ($order as $key) {
                if (strpos($key, 'existing:') === 0) {
                    $imageId = (int) substr($key, 9);
                    $image = $product->images()->where('id', $imageId)->first();

                    if (!$image) {
                        continue;
                    }

                    $image->sort_order = $sort++;
                    $image->is_primary = ($key === $primaryKey);
                    $image->save();
                } elseif (strpos($key, 'new:') === 0) {
                    $index = (int) substr($key, 4);

                    if (!isset($files[$index])) {
                        continue;
                    }

                    $this->createImage($product, $files[$index], $key === $primaryKey, $sort);
                    $sort++;
                }
            }
        }

        // Guarantee exactly one primary image.
        if (empty($order) && $product->images()->count() === 0) {
            $product->image = null;
            $product->save();

            return;
        }

        if (!$product->images()->where('is_primary', true)->exists()) {
            $first = $product->images()->orderBy('sort_order')->first();

            if ($first) {
                $first->is_primary = true;
                $first->save();
            }
        }

        $primary = $product->images()->reorder()->orderByDesc('is_primary')->orderBy('sort_order')->first();

        $product->image = $primary ? $primary->path : null;
        $product->save();
    }

    private function createImage(Product $product, $file, $isPrimary, $sort)
    {
        $path = $file->store('products', 'public');

        return $product->images()->create([
            'path'          => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type'     => $file->getMimeType(),
            'size'          => $file->getSize(),
            'is_primary'    => $isPrimary,
            'sort_order'    => $sort,
        ]);
    }

    private function log($id, $description)
    {
        $this->ActivityLogsService->insert([
            'subject_id'   => $id,
            'subject_type' => 'App\Models\Product',
            'description'  => $description,
            'causer_id'    => auth('user')->user()->id,
            'causer_type'  => 'App\Models\User',
            'properties'   => null,
        ]);
    }
}
