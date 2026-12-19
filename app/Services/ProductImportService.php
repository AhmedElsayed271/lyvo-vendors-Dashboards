<?php

namespace App\Services;

use App\Models\Collection;
use App\Models\ParentCollection;
use App\Models\Product;
use App\Models\ProductVideo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProductImportService
{
    /**
     * Maximum number of rows accepted in a single import.
     */
    public const MAX_ROWS = 5000;

    /**
     * Column headers matching the template_lyvo sheet format.
     */
    public const TEMPLATE_HEADERS = [
        'productid', 'sku', 'name_en', 'name_ar', 'name_chin',
        'description_en', 'description_ar', 'description_chin',
        'short_description_en', 'short_description_ar',
        'productavail', 'quantity', 'price', 'sale_price', 'has_sale',
        'measurement_unit', 'minimumproductquant', 'maximumproductquant',
        'maximumproductquantityperday', 'orderedquantity', 'productcashbackvalue',
        'productindex', 'deliverydatetext', 'quantavailtype', 'productshippingfees',
        'cost_price', 'vendorname', 'vendorphone', 'vendorproviderid',
        'productcanrate', 'isrequiredsubscription', 'is_unify_variants_quantity',
        'prodaffpercentprofit', 'lastquantityadded', 'tags',
        'refcollectionid', 'collectionname', 'MainImageLink', 'productsitelink',
    ];

    /**
     * Sample row values matching TEMPLATE_HEADERS order.
     */
    public const TEMPLATE_SAMPLE = [
        '1001', 'SKU-1001', 'Sample product', 'منتج تجريبي', '',
        'Product description', 'وصف المنتج', '',
        'Short description', 'وصف مختصر',
        'Active', '10', '99.99', '0.00', '0',
        '', '0', '30',
        '10000', '0', '0',
        '0', '', 'limit', '',
        '', '', '', '',
        '', '', '',
        '', '', '',
        '12', 'Home Decor', '', 'https://example.com/product/1001',
    ];

    /**
     * Maximum image size in bytes (4 MB) to match the manual upload rule.
     */
    private const MAX_IMAGE_BYTES = 4096 * 1024;

    protected $parentCollectionMapsData;

    protected $ActivityLogsService;

    public function __construct(ActivityLogsService $ActivityLogsService)
    {
        $this->ActivityLogsService = $ActivityLogsService;
    }

    /**
     * Import products for the given vendor.
     *
     * Existing products (same vendor + same SKU) are updated, others are created.
     * Legacy products without a SKU are matched by title and receive the SKU from the file.
     *
     * @param  array  $rows
     * @param  int    $vendorId
     * @param  User   $user
     * @return array
     */
    public function import(array $rows, $vendorId, User $user)
    {
        $summary = [
            'total'    => count($rows),
            'created'  => 0,
            'updated'  => 0,
            'failed'   => 0,
            'errors'   => [],
            'warnings' => [],
        ];

        $canUpdate = $user->has_permission('update-products');

        // Preload vendor products so we can match rows by SKU (or legacy title when SKU is still empty).
        $existingBySku = Product::where('vendor_id', $vendorId)
            ->whereNotNull('sku')
            ->get()
            ->keyBy(function (Product $product) {
                return mb_strtolower($product->sku, 'UTF-8');
            })
            ->all();

        $existingByTitle = Product::where('vendor_id', $vendorId)
            ->whereNull('sku')
            ->get()
            ->keyBy(function (Product $product) {
                return mb_strtolower($product->title, 'UTF-8');
            })
            ->all();

        foreach (array_values($rows) as $index => $row) {
            $rowNumber = $index + 2; // first data row is Excel/CSV row 2 (row 1 is the header)

            if (!is_array($row)) {
                $summary['failed']++;
                $summary['errors'][] = [
                    'row'     => $rowNumber,
                    'title'   => '',
                    'message' => trans('admin.Invalid row data'),
                ];

                continue;
            }

            $data = $this->normalizeRow($row);

            $validator = Validator::make($data, [
                'sku'         => 'required|string|max:100',
                'title'       => 'required|string|max:255',
                'title_ar'    => 'nullable|string|max:255',
                'description' => 'nullable|string',
                'description_ar' => 'nullable|string',
                'price'       => 'required|numeric|min:0',
                'quantity'    => 'required|integer|min:0',
                'status'      => 'nullable|in:0,1',
                'collection_name'   => 'nullable|string|max:255',
                'collection_ref_id' => 'nullable|integer',
                'source_id'         => 'nullable|string|max:100',
                'video_url'         => 'nullable|string|max:2048',
                'image_url'   => 'nullable|string|max:2048',
            ]);

            if ($validator->fails()) {
                $summary['failed']++;
                $summary['errors'][] = [
                    'row'     => $rowNumber,
                    'title'   => $data['title'],
                    'message' => $validator->errors()->first(),
                ];

                continue;
            }

            $clean = $validator->validated();

            $skuKey = mb_strtolower($clean['sku'], 'UTF-8');
            $titleKey = mb_strtolower($clean['title'], 'UTF-8');

            $product = $existingBySku[$skuKey] ?? $existingByTitle[$titleKey] ?? null;

            if ($product && !$canUpdate) {
                $summary['failed']++;
                $summary['errors'][] = [
                    'row'     => $rowNumber,
                    'title'   => $clean['title'],
                    'message' => trans('admin.You do not have permission to update products'),
                ];

                continue;
            }

            $isNew = $product === null;

            try {
                $product = $this->saveProduct($product, $clean, $vendorId, $user->id);
                $status = $isNew ? 'create' : 'update';
            } catch (\Throwable $e) {
                $summary['failed']++;
                $summary['errors'][] = [
                    'row'     => $rowNumber,
                    'title'   => $clean['title'],
                    'message' => $e->getMessage(),
                ];

                continue;
            }

            if ($status === 'create') {
                $summary['created']++;
            } else {
                $summary['updated']++;
            }

            $existingBySku[$skuKey] = $product;
            unset($existingByTitle[$titleKey]);

            $this->attachParentCollection($product, $clean, $rowNumber, $summary);

            if (!empty($clean['video_url'])) {
                $this->attachVideo($product, $clean, $rowNumber, $summary);
            }

            if (!empty($clean['image_url'])) {
                try {
                    $this->syncImage($product, $clean['image_url']);
                } catch (\Throwable $e) {
                    $summary['warnings'][] = [
                        'row'     => $rowNumber,
                        'title'   => $clean['title'],
                        'message' => trans('admin.Image import failed').': '.$e->getMessage(),
                    ];
                }
            }

            $this->log($product->id, $status);
        }

        return $summary;
    }

    /**
     * Create or update a product row inside a transaction.
     */
    private function saveProduct(?Product $product, array $data, $vendorId, $userId)
    {
        return DB::transaction(function () use ($product, $data, $vendorId, $userId) {
            $attributes = [
                'vendor_id'   => $vendorId,
                'sku'         => $data['sku'],
                'title'       => $data['title'],
                'description' => $data['description'] ?? null,
                'price'       => $data['price'],
                'quantity'    => (int) $data['quantity'],
            ];

            // Only overwrite the status when the row actually provides one.
            if (($data['status'] ?? null) !== null) {
                $attributes['status'] = (int) $data['status'];
            }

            if ($product) {
                $product->fill($attributes)->save();
            } else {
                $product = Product::create($attributes + [
                    'created_by' => $userId,
                ]);
            }

            $this->saveTranslation($product, $data);

            return $product;
        });
    }

    /**
     * Save the optional Arabic translation found in the import file.
     *
     * Rows without translation columns never touch an existing translation.
     */
    private function saveTranslation(Product $product, array $data)
    {
        $title = trim((string) ($data['title_ar'] ?? ''));
        $description = trim((string) ($data['description_ar'] ?? ''));

        if ($title === '' && $description === '') {
            return;
        }

        $product->translations()->updateOrCreate(
            ['locale' => 'ar'],
            [
                'title'       => $title !== '' ? $title : null,
                'description' => $description !== '' ? $description : null,
            ]
        );
    }

    /**
     * Normalize the incoming row so Arabic headers / numerals / spacing are supported.
     */
    private function normalizeRow(array $row)
    {
        $normalizedKeys = [];

        foreach ($row as $key => $value) {
            $normalizedKeys[trim(mb_strtolower((string) $key, 'UTF-8'))] = $value;
        }

        $row = $normalizedKeys;

        $aliases = [
            'sku'         => ['sku', 'code', 'product code', 'sku code', 'كود المنتج', 'رمز المنتج', 'الكود', 'كود'],
            'title'       => ['title', 'name', 'product name', 'name_en', 'اسم المنتج', 'العنوان', 'الاسم'],
            'title_ar'    => ['title_ar', 'title ar', 'name_ar', 'name ar', 'arabic title', 'arabic name', 'العنوان بالعربية', 'الاسم بالعربية', 'اسم المنتج بالعربية'],
            'description' => ['description', 'details', 'description_en', 'الوصف', 'الوصف التفصيلي', 'التفاصيل'],
            'description_ar' => ['description_ar', 'description ar', 'arabic description', 'الوصف بالعربية', 'الوصف العربي', 'التفاصيل بالعربية'],
            'price'       => ['price', 'السعر', 'الثمن'],
            'quantity'    => ['quantity', 'qty', 'stock', 'الكمية', 'المخزون'],
            'status'      => ['productavail', 'product_avail', 'availability', 'status', 'الحالة', 'حالة المنتج'],
            'collection_name'   => ['collectionname', 'collection_name', 'collection', 'اسم المجموعة', 'المجموعة'],
            'collection_ref_id' => ['refcollectionid', 'ref_collection_id', 'collection_ref_id', 'collection_id'],
            'source_id'         => ['productid', 'product_id', 'source_id'],
            'video_url'         => ['video_url', 'video', 'youtube_url', 'youtube', 'vimeo_url', 'vimeo', 'رابط الفيديو', 'الفيديو'],
            'image_url'   => ['image_url', 'image url', 'image', 'image link', 'mainimagelink', 'رابط الصورة', 'الصورة'],
        ];

        $normalized = [
            'sku'            => '',
            'title'          => '',
            'title_ar'       => null,
            'description'    => null,
            'description_ar' => null,
            'price'          => null,
            'quantity'       => 0,
            'status'         => null,
            'collection_name'   => null,
            'collection_ref_id' => null,
            'source_id'         => null,
            'video_url'         => null,
            'image_url'      => null,
        ];

        foreach ($aliases as $field => $keys) {
            foreach ($keys as $key) {
                if (array_key_exists($key, $row)) {
                    $normalized[$field] = $row[$key];
                    break;
                }
            }
        }

        $normalized['sku'] = mb_strtoupper(trim((string) $normalized['sku']), 'UTF-8');
        $normalized['title'] = trim((string) $normalized['title']);
        $normalized['title_ar'] = $this->nullIfBlank($normalized['title_ar']);
        $normalized['description'] = $this->nullIfBlank($normalized['description']);
        $normalized['description_ar'] = $this->nullIfBlank($normalized['description_ar']);
        $normalized['image_url'] = $this->nullIfBlank($normalized['image_url']);

        if ($normalized['title_ar'] !== null) {
            $normalized['title_ar'] = trim((string) $normalized['title_ar']);
        }

        if ($normalized['description'] !== null) {
            $normalized['description'] = trim((string) $normalized['description']);
        }

        if ($normalized['description_ar'] !== null) {
            $normalized['description_ar'] = trim((string) $normalized['description_ar']);
        }

        if ($normalized['image_url'] !== null) {
            $normalized['image_url'] = trim((string) $normalized['image_url']);
        }

        $normalized['video_url'] = $this->nullIfBlank($normalized['video_url'] ?? null);

        if ($normalized['video_url'] !== null) {
            $normalized['video_url'] = trim((string) $normalized['video_url']);
        }

        $normalized['status'] = $this->normalizeStatus($normalized['status'] ?? null);
        $normalized['collection_name'] = $this->nullIfBlank($normalized['collection_name'] ?? null);
        $normalized['source_id'] = $this->nullIfBlank($normalized['source_id'] ?? null);

        if ($normalized['collection_name'] !== null) {
            $normalized['collection_name'] = trim((string) $normalized['collection_name']);
        }

        $refId = $normalized['collection_ref_id'] ?? null;
        $normalized['collection_ref_id'] = ($refId !== null && trim((string) $refId) !== '' && is_numeric($refId))
            ? (int) $refId
            : null;

        // Source sheets without a SKU fall back to their product id (P-{id}).
        if ($normalized['sku'] === '' && !empty($normalized['source_id'])) {
            $fallback = preg_replace('/[^A-Za-z0-9\-]+/', '-', (string) $normalized['source_id']) ?? '';

            $normalized['sku'] = 'P-' . mb_strtoupper(trim($fallback, '-'), 'UTF-8');
        }

        $normalized['price'] = $this->normalizeNumber($normalized['price']);
        $normalized['quantity'] = $this->normalizeNumber($normalized['quantity']);

        if ($normalized['quantity'] === null || $normalized['quantity'] === '') {
            $normalized['quantity'] = 0;
        }

        return $normalized;
    }

    /**
     * Map free-text availability values (Active/Inactive, نشط/غير نشط, 1/0) to 1/0.
     */
    private function normalizeStatus($value)
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $status = mb_strtolower(trim((string) $value), 'UTF-8');

        if (in_array($status, ['active', '1', 'نشط', 'مفعّل', 'مفعل'], true)) {
            return Product::STATUS_ACTIVE;
        }

        if (in_array($status, ['inactive', '0', 'غير نشط', 'معطل'], true)) {
            return Product::STATUS_INACTIVE;
        }

        return null;
    }

    /**
     * Link the product to the parent collection referenced by the row
     * (collectionname / refcollectionid columns of source sheets).
     */
    private function attachParentCollection(Product $product, array $clean, $rowNumber, array &$summary)
    {
        if (empty($clean['collection_name']) && empty($clean['collection_ref_id'])) {
            return;
        }

        try {
            $parentId = $this->resolveParentCollectionId($clean);

            if ($parentId) {
                $product->parentCollections()->syncWithoutDetaching([$parentId]);
            }
        } catch (\Throwable $e) {
            $summary['warnings'][] = [
                'row'     => $rowNumber,
                'title'   => $clean['title'],
                'message' => trans('admin.Collection import failed') . ': ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Attach a YouTube/Vimeo video link from the import row to the product.
     * Invalid links become warnings so the product itself still imports.
     */
    private function attachVideo(Product $product, array $clean, $rowNumber, array &$summary)
    {
        try {
            $url = trim((string) $clean['video_url']);
            $parsed = ProductVideo::parse($url);

            if (!$parsed) {
                throw new \RuntimeException(trans('admin.Only YouTube and Vimeo links are supported.'));
            }

            $exists = $product->videos()
                ->where('provider', $parsed['provider'])
                ->where('video_id', $parsed['video_id'])
                ->exists();

            if (!$exists) {
                $product->videos()->create([
                    'url'        => $url,
                    'provider'   => $parsed['provider'],
                    'video_id'   => $parsed['video_id'],
                    'sort_order' => (int) $product->videos()->max('sort_order') + 1,
                ]);
            }
        } catch (\Throwable $e) {
            $summary['warnings'][] = [
                'row'     => $rowNumber,
                'title'   => $clean['title'],
                'message' => trans('admin.Video import failed') . ': ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Resolve a source collection reference to one of our parent collections:
     * exact English name, then keyword mapping, then the reference id, and
     * finally creation under the guessed collection with that explicit id.
     */
    private function resolveParentCollectionId(array $clean)
    {
        $name = trim((string) ($clean['collection_name'] ?? ''));
        $refId = $clean['collection_ref_id'] ?? null;
        $maps = $this->parentCollectionMaps();

        if ($name !== '' && isset($maps['byName'][mb_strtolower($name, 'UTF-8')])) {
            return $maps['byName'][mb_strtolower($name, 'UTF-8')];
        }

        $keywordParents = [
            'mattress' => 'Furniture',
            'chair'    => 'Furniture',
            'table'    => 'Furniture',
            'light'    => 'Lighting',
            'lamp'     => 'Lighting',
            'kitchen'  => 'Cookware',
        ];

        if ($name !== '') {
            $lowerName = mb_strtolower($name, 'UTF-8');

            foreach ($keywordParents as $keyword => $parentName) {
                if (Str::contains($lowerName, $keyword) && isset($maps['byName'][mb_strtolower($parentName, 'UTF-8')])) {
                    return $maps['byName'][mb_strtolower($parentName, 'UTF-8')];
                }
            }
        }

        if ($refId && isset($maps['byId'][(int) $refId])) {
            return (int) $refId;
        }

        if ($refId && $name !== '') {
            $collection = $this->guessCollectionForName($name);

            if ($collection) {
                $created = ParentCollection::create([
                    'id'            => (int) $refId,
                    'collection_id' => $collection->id,
                    'status'        => 1,
                    'en'            => ['name' => $name],
                    'ar'            => ['name' => $name],
                ]);

                $maps = $this->parentCollectionMaps(true);
                $maps['byId'][(int) $refId] = $created->id;
                $maps['byName'][mb_strtolower($name, 'UTF-8')] = $created->id;
                $this->parentCollectionMapsData = $maps;

                return $created->id;
            }
        }

        return null;
    }

    private function parentCollectionMaps($forceRefresh = false)
    {
        if (!$forceRefresh && $this->parentCollectionMapsData !== null) {
            return $this->parentCollectionMapsData;
        }

        $byName = [];
        $byId = [];

        foreach (ParentCollection::withTrashed()->with('translations')->get() as $parentCollection) {
            $byId[$parentCollection->id] = $parentCollection->id;

            if ($parentCollection->deleted_at) {
                continue;
            }

            $englishName = $parentCollection->translate('en')->name ?? null;

            if ($englishName) {
                $byName[mb_strtolower(trim((string) $englishName), 'UTF-8')] = $parentCollection->id;
            }
        }

        return $this->parentCollectionMapsData = ['byName' => $byName, 'byId' => $byId];
    }

    private function guessCollectionForName($name)
    {
        $lowerName = mb_strtolower((string) $name, 'UTF-8');

        $guesses = [
            'kitchen' => 'Kitchen',
        ];

        $collectionName = null;

        foreach ($guesses as $keyword => $candidate) {
            if (Str::contains($lowerName, $keyword)) {
                $collectionName = $candidate;
                break;
            }
        }

        if ($collectionName === null) {
            $collectionName = 'Home Decor';
        }

        return Collection::whereHas('translations', function ($query) use ($collectionName) {
            $query->where('locale', 'en')->where('name', $collectionName);
        })->first();
    }

    private function nullIfBlank($value)
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * Convert Arabic-Indic digits and common separators into a plain number string.
     */
    private function normalizeNumber($value)
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $value = trim((string) $value);

        $value = strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '٫' => '.', '٬' => '', '،' => '',
        ]);

        // Remove thousands separators / spaces, keep dot as the decimal separator.
        $value = str_replace([',', ' '], '', $value);

        return $value;
    }

    /**
     * Download the remote image (if needed) and store it as the primary image.
     */
    private function syncImage(Product $product, $url)
    {
        if (!$this->isSafeImageUrl($url)) {
            throw new \RuntimeException(trans('admin.Invalid or unsafe image URL'));
        }

        $primary = $product->images()->where('is_primary', true)->first();

        if ($primary && $primary->source_url === $url) {
            return; // Already imported from the same URL.
        }

        $response = Http::timeout(20)->get($url);

        if (!$response->successful()) {
            throw new \RuntimeException(trans('admin.Unable to download the image'));
        }

        $effectiveUri = $response->effectiveUri();

        if ($effectiveUri && !$this->isSafeImageUrl((string) $effectiveUri)) {
            throw new \RuntimeException(trans('admin.Invalid or unsafe image URL'));
        }

        $body = $response->body();

        if (strlen($body) > self::MAX_IMAGE_BYTES) {
            throw new \RuntimeException(trans('admin.Image is too large'));
        }

        $info = @getimagesizefromstring($body);

        if (!$info || empty($info[2])) {
            throw new \RuntimeException(trans('admin.Invalid image file'));
        }

        $extensions = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_GIF  => 'gif',
            IMAGETYPE_BMP  => 'bmp',
        ];

        if (defined('IMAGETYPE_WEBP')) {
            $extensions[IMAGETYPE_WEBP] = 'webp';
        }

        if (!isset($extensions[$info[2]])) {
            throw new \RuntimeException(trans('admin.Unsupported image type'));
        }

        $extension = $extensions[$info[2]];
        $path = ProductImageNaming::path($product->sku, $extension, $primary ? $primary->path : null);

        Storage::disk('public')->put($path, $body);

        DB::transaction(function () use ($product, $url, $path, $body, $info) {
            $primary = $product->images()->where('is_primary', true)->first();

            $attributes = [
                'path'          => $path,
                'original_name' => basename((string) parse_url($url, PHP_URL_PATH)) ?: basename($path),
                'mime_type'     => image_type_to_mime_type($info[2]),
                'size'          => strlen($body),
                'is_primary'    => true,
                'source_url'    => $url,
            ];

            if ($primary) {
                if ($primary->path !== $path) {
                    Storage::disk('public')->delete($primary->path);
                }

                $primary->update($attributes);
            } else {
                $product->images()->create($attributes + ['sort_order' => 0]);
            }

            $product->image = $path;
            $product->save();
        });
    }

    /**
     * Only allow public http(s) URLs to reduce SSRF risk.
     */
    private function isSafeImageUrl($url)
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if (in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)) {
            return false;
        }

        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        return (bool) filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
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
