<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProductImportService
{
    /**
     * Maximum number of rows accepted in a single import.
     */
    public const MAX_ROWS = 5000;

    /**
     * Maximum image size in bytes (4 MB) to match the manual upload rule.
     */
    private const MAX_IMAGE_BYTES = 4096 * 1024;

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
            'title'       => ['title', 'name', 'product name', 'اسم المنتج', 'العنوان', 'الاسم'],
            'title_ar'    => ['title_ar', 'title ar', 'name_ar', 'name ar', 'arabic title', 'arabic name', 'العنوان بالعربية', 'الاسم بالعربية', 'اسم المنتج بالعربية'],
            'description' => ['description', 'details', 'الوصف', 'الوصف التفصيلي', 'التفاصيل'],
            'description_ar' => ['description_ar', 'description ar', 'arabic description', 'الوصف بالعربية', 'الوصف العربي', 'التفاصيل بالعربية'],
            'price'       => ['price', 'السعر', 'الثمن'],
            'quantity'    => ['quantity', 'qty', 'stock', 'الكمية', 'المخزون'],
            'image_url'   => ['image_url', 'image url', 'image', 'image link', 'رابط الصورة', 'الصورة'],
        ];

        $normalized = [
            'sku'            => '',
            'title'          => '',
            'title_ar'       => null,
            'description'    => null,
            'description_ar' => null,
            'price'          => null,
            'quantity'       => 0,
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

        $normalized['price'] = $this->normalizeNumber($normalized['price']);
        $normalized['quantity'] = $this->normalizeNumber($normalized['quantity']);

        if ($normalized['quantity'] === null || $normalized['quantity'] === '') {
            $normalized['quantity'] = 0;
        }

        return $normalized;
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
