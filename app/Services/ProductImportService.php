<?php

namespace App\Services;

use App\Models\Collection;
use App\Models\ParentCollection;
use App\Models\Product;
use App\Models\ProductImport;
use App\Models\ProductVideo;
use App\Models\User;
use App\Models\Vendor;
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

    /**
     * Column aliases accepted for the external products sheet.
     */
    private const EXTERNAL_ALIASES = [
        'external_id'        => ['productid', 'product_id', 'external_id'],
        'external_sku'       => ['sku', 'external_sku', 'productsku'],
        'title'              => ['name_en', 'title', 'name', 'productname'],
        'title_ar'           => ['name_ar', 'title_ar'],
        'description'        => ['description_en', 'description'],
        'description_ar'     => ['description_ar'],
        'price'              => ['price'],
        'quantity'           => ['quantity', 'qty'],
        'status'             => ['productavail', 'status', 'availability'],
        'vendor_external_id' => ['vendorproviderid', 'vendor_provider_id', 'vendorid', 'vendor_id'],
        'image_url'          => ['mainimagelink', 'image_url', 'image'],
    ];

    /**
     * Required sheet columns mapped to their internal normalized field.
     */
    private const EXTERNAL_REQUIRED_COLUMNS = [
        'productid'        => 'external_id',
        'sku'              => 'external_sku',
        'name_en'          => 'title',
        'price'            => 'price',
        'quantity'         => 'quantity',
        'productavail'     => 'status',
        'vendorproviderid' => 'vendor_external_id',
    ];

    protected $parentCollectionMapsData;

    protected $ActivityLogsService;

    protected $history;

    public function __construct(ActivityLogsService $ActivityLogsService, ?ProductImportHistoryService $history = null)
    {
        $this->ActivityLogsService = $ActivityLogsService;
        $this->history = $history ?: app(ProductImportHistoryService::class);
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

        $import = ProductImport::create([
            'vendor_id'  => $vendorId,
            'mode'       => ProductImport::MODE_STANDARD,
            'user_id'    => $user->id,
            'token'      => Str::random(48),
            'status'     => ProductImport::STATUS_RUNNING,
            'can_update' => $canUpdate,
            'total_rows' => count($rows),
            'started_at' => now(),
        ]);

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
                'title'       => 'required|string|max:1000',
                'title_ar'    => 'nullable|string|max:1000',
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
            $beforeSnapshot = $isNew ? null : $this->history->snapshotForChange($import->id, $product);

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

            $this->trackChange($import->id, $beforeSnapshot, $product, $rowNumber, $isNew);

            $this->log($product->id, $status, $user->id);
        }

        $import->processed_rows = $summary['created'] + $summary['updated'] + $summary['failed'];
        $import->created_count = $summary['created'];
        $import->updated_count = $summary['updated'];
        $import->failed_count = $summary['failed'];
        $import->warning_count = count($summary['warnings']);
        $import->status = ProductImport::STATUS_COMPLETED;
        $import->finished_at = now();
        $import->save();

        return $summary;
    }

    /**
     * Import a single row and return its outcome.
     *
     * Used by the queued (chunked) import where every row is tracked in
     * product_import_items and processed independently of the others.
     *
     * @param  array  $row
     * @param  int    $rowNumber
     * @param  int    $vendorId
     * @param  User   $user
     * @param  bool   $canUpdate
     * @return array{status:string,title:string,product_id:?int,message:?string,warnings:array}
     */
    public function importRow(array $row, $rowNumber, $vendorId, User $user, $canUpdate = false, $importId = null)
    {
        $result = [
            'status'     => 'failed',
            'title'      => '',
            'product_id' => null,
            'message'    => null,
            'warnings'   => [],
        ];

        $data = $this->normalizeRow($row);
        $result['title'] = (string) ($data['title'] ?? '');

        $validator = Validator::make($data, [
            'sku'         => 'required|string|max:100',
            'title'       => 'required|string|max:1000',
            'title_ar'    => 'nullable|string|max:1000',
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
            $result['message'] = $validator->errors()->first();

            return $result;
        }

        $clean = $validator->validated();
        $skuKey = mb_strtolower($clean['sku'], 'UTF-8');
        $titleKey = mb_strtolower($clean['title'], 'UTF-8');

        $product = Product::where('vendor_id', $vendorId)
            ->whereNotNull('sku')
            ->whereRaw('LOWER(sku) = ?', [$skuKey])
            ->first();

        if (!$product) {
            $product = Product::where('vendor_id', $vendorId)
                ->whereNull('sku')
                ->whereRaw('LOWER(title) = ?', [$titleKey])
                ->first();
        }

        if ($product && !$canUpdate) {
            $result['message'] = trans('admin.You do not have permission to update products');

            return $result;
        }

        $isNew = $product === null;
        $beforeSnapshot = ($importId && !$isNew) ? $this->history->snapshotForChange((int) $importId, $product) : null;

        try {
            $product = $this->saveProduct($product, $clean, $vendorId, $user->id);
        } catch (\Throwable $e) {
            $result['message'] = $e->getMessage();

            return $result;
        }

        $status = $isNew ? 'create' : 'update';
        $summary = ['warnings' => []];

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
                    'message' => trans('admin.Image import failed') . ': ' . $e->getMessage(),
                ];
            }
        }

        $this->trackChange($importId, $beforeSnapshot, $product, $rowNumber, $isNew);

        $this->log($product->id, $status, $user->id);

        $result['status'] = $isNew ? 'created' : 'updated';
        $result['product_id'] = $product->id;
        $result['warnings'] = $summary['warnings'];

        return $result;
    }

    /**
     * Strict preflight validation for the external products sheet.
     *
     * Blocking errors abort the whole sync before the queue starts:
     * missing columns, missing/invalid required values, duplicate productid or
     * sku inside the same file, unknown vendor ids and identifier conflicts
     * with products already linked in Lyvo.
     *
     * Optional data (images, Arabic title/description, price = 0) is allowed.
     *
     * @return array<string, array<int, string>> errors keyed by "file" / "rows.{index}"
     */
    public function validateExternalRows(array $rows)
    {
        $errors = [];
        $rows = array_values($rows);

        if (!$rows) {
            $errors['file'][] = trans('admin.The file contains no rows');

            return $errors;
        }

        // Detect missing required sheet columns from the header keys present in the rows.
        $availableKeys = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            foreach ($row as $key => $value) {
                $cleanKey = preg_replace('/^\xEF\xBB\xBF/', '', (string) $key);
                $availableKeys[trim(mb_strtolower($cleanKey, 'UTF-8'))] = true;
            }
        }

        $missingColumns = [];

        foreach (self::EXTERNAL_REQUIRED_COLUMNS as $columnLabel => $field) {
            $found = false;

            foreach (self::EXTERNAL_ALIASES[$field] as $alias) {
                if (isset($availableKeys[$alias])) {
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                $missingColumns[] = $columnLabel;
            }
        }

        if ($missingColumns) {
            foreach ($missingColumns as $column) {
                $errors['file'][] = trans('admin.Missing required column: :column', ['column' => $column]);
            }

            return $errors;
        }

        $normalizedRows = [];
        $seenExternalIds = [];
        $seenSkus = [];
        $vendorIds = [];

        $addRowError = function ($index, $rowNumber, $message) use (&$errors) {
            $errors['rows.' . $index][] = trans('admin.Row :row', ['row' => $rowNumber]) . ': ' . $message;
        };

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            if (!is_array($row)) {
                $addRowError($index, $rowNumber, trans('admin.Invalid row data'));
                $normalizedRows[$index] = null;
                continue;
            }

            $data = $this->normalizeExternalRow($row);
            $normalizedRows[$index] = $data;

            // external_id (productid)
            $externalId = $data['external_id'] !== null ? trim((string) $data['external_id']) : '';

            if ($externalId === '') {
                $addRowError($index, $rowNumber, trans('admin.:field is required.', ['field' => 'productid']));
            } elseif (mb_strlen($externalId, 'UTF-8') > 100) {
                $addRowError($index, $rowNumber, trans('admin.The :field may not be greater than :max characters.', ['field' => 'productid', 'max' => 100]));
            }

            // external_sku (sku)
            $externalSku = trim((string) $data['external_sku']);

            if ($externalSku === '') {
                $addRowError($index, $rowNumber, trans('admin.:field is required.', ['field' => 'sku']));
            } elseif (mb_strlen($externalSku, 'UTF-8') > 100) {
                $addRowError($index, $rowNumber, trans('admin.The :field may not be greater than :max characters.', ['field' => 'sku', 'max' => 100]));
            }

            // title (name_en)
            $title = trim((string) $data['title']);

            if ($title === '') {
                $addRowError($index, $rowNumber, trans('admin.:field is required.', ['field' => 'name_en']));
            } elseif (mb_strlen($title, 'UTF-8') > 255) {
                $addRowError($index, $rowNumber, trans('admin.The :field may not be greater than :max characters.', ['field' => 'name_en', 'max' => 255]));
            }

            // price
            $rawPrice = $data['raw_price'] ?? null;
            $price = $data['price'];

            if ($rawPrice === null || trim((string) $rawPrice) === '') {
                $addRowError($index, $rowNumber, trans('admin.:field is required.', ['field' => 'price']));
            } elseif (!is_numeric((string) $price) || !is_finite((float) $price) || (float) $price < 0) {
                $addRowError($index, $rowNumber, trans('admin.:field must be a number greater than or equal to 0.', ['field' => 'price']));
            }

            // quantity
            $rawQuantity = $data['raw_quantity'] ?? null;
            $quantity = $data['quantity'];

            if ($rawQuantity === null || trim((string) $rawQuantity) === '') {
                $addRowError($index, $rowNumber, trans('admin.:field is required.', ['field' => 'quantity']));
            } elseif (!is_int($quantity) || $quantity < 0) {
                $addRowError($index, $rowNumber, trans('admin.:field must be a whole number greater than or equal to 0.', ['field' => 'quantity']));
            }

            // status (productavail)
            $rawStatus = $data['raw_status'] ?? null;

            if ($rawStatus === null || trim((string) $rawStatus) === '') {
                $addRowError($index, $rowNumber, trans('admin.:field is required.', ['field' => 'productavail']));
            } elseif ($data['status'] === null) {
                $addRowError($index, $rowNumber, trans('admin.Invalid value for :field: allowed values are Active and Draft.', ['field' => 'productavail']));
            }

            // vendor provider id (vendorproviderid)
            $vendorId = $data['vendor_external_id'] !== null ? trim((string) $data['vendor_external_id']) : '';

            if ($vendorId === '') {
                $addRowError($index, $rowNumber, trans('admin.:field is required.', ['field' => 'vendorproviderid']));
            } elseif (mb_strlen($vendorId, 'UTF-8') > 100) {
                $addRowError($index, $rowNumber, trans('admin.The :field may not be greater than :max characters.', ['field' => 'vendorproviderid', 'max' => 100]));
            } else {
                $vendorIds[$vendorId] = true;
            }

            // Duplicates inside the same file.
            if ($externalId !== '') {
                $key = mb_strtolower($externalId, 'UTF-8');

                if (isset($seenExternalIds[$key])) {
                    $addRowError($index, $rowNumber, trans('admin.Duplicate :field :value (first seen on row :first).', [
                        'field' => 'productid',
                        'value' => $externalId,
                        'first' => $seenExternalIds[$key],
                    ]));
                } else {
                    $seenExternalIds[$key] = $rowNumber;
                }
            }

            if ($externalSku !== '') {
                $key = mb_strtolower($externalSku, 'UTF-8');

                if (isset($seenSkus[$key])) {
                    $addRowError($index, $rowNumber, trans('admin.Duplicate :field :value (first seen on row :first).', [
                        'field' => 'sku',
                        'value' => $externalSku,
                        'first' => $seenSkus[$key],
                    ]));
                } else {
                    $seenSkus[$key] = $rowNumber;
                }
            }
        }

        // Vendors must be synced first.
        if ($vendorIds) {
            $existingVendors = [];

            foreach (array_chunk(array_keys($vendorIds), 500) as $chunk) {
                foreach (Vendor::whereIn('external_id', $chunk)->pluck('external_id')->all() as $id) {
                    $existingVendors[(string) $id] = true;
                }
            }

            foreach ($normalizedRows as $index => $data) {
                if (!$data) {
                    continue;
                }

                $vendorId = $data['vendor_external_id'] !== null ? trim((string) $data['vendor_external_id']) : '';

                if ($vendorId !== '' && !isset($existingVendors[$vendorId])) {
                    $addRowError($index, $index + 2, trans('admin.Vendor not found for vendorproviderid :id', ['id' => $vendorId]));
                }
            }
        }

        // Preload existing products for identifier conflict checks.
        $externalIdKeys = [];
        $skuKeys = [];

        foreach ($normalizedRows as $data) {
            if (!$data) {
                continue;
            }

            if (!empty($data['external_id'])) {
                $externalIdKeys[mb_strtolower((string) $data['external_id'], 'UTF-8')] = (string) $data['external_id'];
            }

            if (!empty($data['external_sku'])) {
                $skuKeys[mb_strtolower((string) $data['external_sku'], 'UTF-8')] = (string) $data['external_sku'];
            }
        }

        $productsById = [];
        $productsBySku = [];
        $matchedProducts = [];

        foreach (array_chunk(array_values($externalIdKeys), 500) as $chunk) {
            foreach (Product::whereIn('external_id', $chunk)->get() as $product) {
                $productsById[mb_strtolower((string) $product->external_id, 'UTF-8')] = $product;
                $matchedProducts[$product->id] = $product;
            }
        }

        foreach (array_chunk(array_keys($skuKeys), 500) as $chunk) {
            $found = Product::where(function ($query) use ($chunk) {
                $query->whereIn(DB::raw('LOWER(external_sku)'), $chunk)
                    ->orWhereIn(DB::raw('LOWER(sku)'), $chunk);
            })->get();

            foreach ($found as $product) {
                $matchedProducts[$product->id] = $product;
            }
        }

        foreach ($matchedProducts as $product) {
            foreach (['external_sku', 'sku'] as $field) {
                $key = mb_strtolower(trim((string) $product->{$field}), 'UTF-8');

                if ($key !== '') {
                    $productsBySku[$key][$product->id] = $product;
                }
            }
        }

        foreach ($normalizedRows as $index => $data) {
            if (!$data) {
                continue;
            }

            $externalId = trim((string) ($data['external_id'] ?? ''));
            $externalSku = trim((string) ($data['external_sku'] ?? ''));

            if ($externalId === '' || $externalSku === '') {
                continue;
            }

            $extKey = mb_strtolower($externalId, 'UTF-8');
            $skuKey = mb_strtolower($externalSku, 'UTF-8');
            $byExternal = $productsById[$extKey] ?? null;
            $matches = $productsBySku[$skuKey] ?? [];

            if ($byExternal) {
                foreach ($matches as $match) {
                    if ((int) $match->id !== (int) $byExternal->id) {
                        $addRowError($index, $index + 2, trans('admin.Product conflict: SKU is linked to another product.'));
                        break;
                    }
                }
            } elseif (count($matches) > 1) {
                $addRowError($index, $index + 2, trans('admin.Product conflict: SKU matches more than one product.'));
            } elseif (count($matches) === 1) {
                $match = reset($matches);

                if (!empty($match->external_id) && mb_strtolower((string) $match->external_id, 'UTF-8') !== $extKey) {
                    $addRowError($index, $index + 2, trans('admin.Product conflict: SKU belongs to a product linked to another external ID.'));
                }
            }
        }

        return $errors;
    }

    /**
     * Import a single row from the external system products sheet.
     *
     * The external system is the source of truth for products: rows are
     * matched by external product id first, then by external SKU / SKU,
     * and any conflict between identifiers fails the row instead of guessing.
     *
     * @param  array  $row
     * @param  int    $rowNumber
     * @param  User   $user
     * @param  bool   $canUpdate
     * @return array{status:string,title:string,product_id:?int,message:?string,warnings:array}
     */
    public function importExternalRow(array $row, $rowNumber, User $user, $canUpdate = false, $importId = null)
    {
        $result = [
            'status'     => 'failed',
            'title'      => '',
            'product_id' => null,
            'message'    => null,
            'warnings'   => [],
        ];

        $data = $this->normalizeExternalRow($row);
        $result['title'] = (string) ($data['title'] ?? '');

        $validator = Validator::make($data, [
            'external_id'        => 'required|string|max:100',
            'external_sku'       => 'required|string|max:100',
            'title'              => 'required|string|max:1000',
            'title_ar'           => 'nullable|string|max:1000',
            'description'        => 'nullable|string',
            'description_ar'     => 'nullable|string',
            'price'              => 'required|numeric|min:0',
            'quantity'           => 'required|integer|min:0',
            'status'             => 'nullable|in:0,1',
            'vendor_external_id' => 'required|string|max:100',
            'image_url'          => 'nullable|string|max:2048',
        ]);

        if ($validator->fails()) {
            $result['message'] = $validator->errors()->first();

            return $result;
        }

        $clean = $validator->validated();

        // Resolve the vendor from the external vendor id (vendors sheet owns it).
        $vendor = Vendor::where('external_id', $clean['vendor_external_id'])->first();

        if (!$vendor) {
            $result['message'] = trans('admin.Vendor not found for vendorproviderid :id', [
                'id' => $clean['vendor_external_id'],
            ]);

            return $result;
        }

        $skuKey = mb_strtolower($clean['external_sku'], 'UTF-8');

        $byExternal = Product::where('external_id', $clean['external_id'])->first();

        if ($byExternal) {
            // Another product must not own the same external SKU / SKU.
            $conflict = Product::where('id', '!=', $byExternal->id)
                ->where(function ($query) use ($skuKey) {
                    $query->whereRaw('LOWER(external_sku) = ?', [$skuKey])
                        ->orWhereRaw('LOWER(sku) = ?', [$skuKey]);
                })
                ->exists();

            if ($conflict) {
                $result['message'] = trans('admin.Product conflict: SKU is linked to another product.');
                $result['product_id'] = $byExternal->id;

                return $result;
            }

            $product = $byExternal;
        } else {
            $matches = Product::where(function ($query) use ($skuKey) {
                $query->whereRaw('LOWER(external_sku) = ?', [$skuKey])
                    ->orWhereRaw('LOWER(sku) = ?', [$skuKey]);
            })->get();

            if ($matches->count() > 1) {
                $result['message'] = trans('admin.Product conflict: SKU matches more than one product.');

                return $result;
            }

            $product = $matches->first();

            if ($product && !empty($product->external_id) && (string) $product->external_id !== (string) $clean['external_id']) {
                $result['message'] = trans('admin.Product conflict: SKU belongs to a product linked to another external ID.');

                return $result;
            }
        }

        if ($product && !$canUpdate) {
            $result['message'] = trans('admin.You do not have permission to update products');

            return $result;
        }

        $isNew = $product === null;
        $beforeSnapshot = ($importId && !$isNew) ? $this->history->snapshotForChange((int) $importId, $product) : null;

        try {
            $product = $this->saveExternalProduct($product, $clean, $vendor->id, $user->id);
        } catch (\Throwable $e) {
            $result['message'] = $e->getMessage();

            return $result;
        }

        $summary = ['warnings' => []];

        if (!empty($clean['image_url'])) {
            try {
                $this->syncImage($product, $clean['image_url']);
            } catch (\Throwable $e) {
                $summary['warnings'][] = [
                    'row'     => $rowNumber,
                    'title'   => $clean['title'],
                    'message' => trans('admin.Image import failed') . ': ' . $e->getMessage(),
                ];
            }
        }

        $this->trackChange($importId, $beforeSnapshot, $product, $rowNumber, $isNew);

        $this->log($product->id, $isNew ? 'create' : 'update', $user->id);

        $result['status'] = $isNew ? 'created' : 'updated';
        $result['product_id'] = $product->id;
        $result['warnings'] = $summary['warnings'];

        return $result;
    }

    /**
     * Normalize a row from the external products export.
     */
    private function normalizeExternalRow(array $row)
    {
        $normalizedKeys = [];

        foreach ($row as $key => $value) {
            $cleanKey = preg_replace('/^\xEF\xBB\xBF/', '', (string) $key);
            $normalizedKeys[trim(mb_strtolower($cleanKey, 'UTF-8'))] = $value;
        }

        $row = $normalizedKeys;

        $aliases = self::EXTERNAL_ALIASES;

        $normalized = [
            'external_id'        => null,
            'external_sku'       => '',
            'title'              => '',
            'title_ar'           => null,
            'description'        => null,
            'description_ar'     => null,
            'price'              => null,
            'quantity'           => 0,
            'status'             => null,
            'vendor_external_id' => null,
            'image_url'          => null,
        ];

        foreach ($aliases as $field => $keys) {
            foreach ($keys as $key) {
                if (array_key_exists($key, $row)) {
                    $normalized[$field] = $row[$key];
                    break;
                }
            }
        }

        $normalized['external_id'] = $this->nullIfBlank($normalized['external_id']);
        $normalized['external_sku'] = mb_strtoupper(trim((string) $normalized['external_sku']), 'UTF-8');
        $normalized['title'] = trim((string) $normalized['title']);
        $normalized['title_ar'] = $this->nullIfBlank($normalized['title_ar']);
        $normalized['description'] = $this->nullIfBlank($normalized['description']);
        $normalized['description_ar'] = $this->nullIfBlank($normalized['description_ar']);
        $normalized['image_url'] = $this->nullIfBlank($normalized['image_url']);
        $normalized['vendor_external_id'] = $this->nullIfBlank($normalized['vendor_external_id']);

        foreach (['title_ar', 'description', 'description_ar', 'image_url', 'vendor_external_id'] as $field) {
            if ($normalized[$field] !== null) {
                $normalized[$field] = trim((string) $normalized[$field]);
            }
        }

        // Keep identifier values as plain strings (ids may be numeric in Excel).
        if ($normalized['external_id'] !== null) {
            $normalized['external_id'] = trim((string) $normalized['external_id']);
        }

        if ($normalized['vendor_external_id'] !== null && is_float($normalized['vendor_external_id']) && floor($normalized['vendor_external_id']) == $normalized['vendor_external_id']) {
            $normalized['vendor_external_id'] = (string) (int) $normalized['vendor_external_id'];
        }

        $normalized['raw_status'] = $normalized['status'] ?? null;
        $normalized['raw_price'] = $normalized['price'] ?? null;
        $normalized['raw_quantity'] = $normalized['quantity'] ?? null;

        $normalized['status'] = $this->normalizeStatus($normalized['status'] ?? null);
        $normalized['price'] = $this->normalizeNumber($normalized['price']);
        $normalized['quantity'] = $this->normalizeNumber($normalized['quantity']);

        if ($normalized['quantity'] !== null && $normalized['quantity'] !== '' && is_numeric($normalized['quantity']) && floor((float) $normalized['quantity']) == (float) $normalized['quantity']) {
            $normalized['quantity'] = (int) $normalized['quantity'];
        }

        return $normalized;
    }

    /**
     * Create or update a product synced from the external source.
     *
     * Lyvo keeps its own product id and SKU for linked products; external
     * identifiers are stored in external_id / external_sku.
     */
    private function saveExternalProduct(?Product $product, array $data, $vendorId, $userId)
    {
        return DB::transaction(function () use ($product, $data, $vendorId, $userId) {
            $attributes = [
                'vendor_id'    => $vendorId,
                'title'        => $data['title'],
                'description'  => $data['description'] ?? null,
                'price'        => $data['price'],
                'quantity'     => (int) $data['quantity'],
                'external_id'  => $data['external_id'],
                'external_sku' => $data['external_sku'],
            ];

            if (($data['status'] ?? null) !== null) {
                $attributes['status'] = (int) $data['status'];
            }

            if ($product) {
                if (trim((string) $product->sku) === '') {
                    $attributes['sku'] = $data['external_sku'];
                }

                $product->fill($attributes)->save();
            } else {
                $product = Product::create($attributes + [
                    'sku'        => $data['external_sku'],
                    'created_by' => $userId,
                ]);
            }

            $this->saveTranslation($product, $data);

            return $product;
        });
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

        if (in_array($status, ['inactive', 'draft', '0', 'غير نشط', 'معطل'], true)) {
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

    /**
     * Save the before/after snapshot of a product touched by an import.
     */
    private function trackChange($importId, ?array $beforeSnapshot, Product $product, $rowNumber, $isNew)
    {
        if (!$importId) {
            return;
        }

        $afterSnapshot = $this->history->snapshotProduct($product);

        $this->history->recordChange(
            (int) $importId,
            $product->id,
            (int) $rowNumber,
            $isNew ? 'created' : 'updated',
            $isNew ? null : $beforeSnapshot,
            $afterSnapshot
        );
    }

    private function log($id, $description, $userId = null)
    {
        $this->ActivityLogsService->insert([
            'subject_id'   => $id,
            'subject_type' => 'App\Models\Product',
            'description'  => $description,
            'causer_id'    => $userId ?: auth('user')->id(),
            'causer_type'  => 'App\Models\User',
            'properties'   => null,
        ]);
    }
}
