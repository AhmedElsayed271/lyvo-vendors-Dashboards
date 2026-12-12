<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

/**
 * Renames the stored files of a product so they follow the product SKU.
 *
 * Legacy uploads used random file names (Str::random); this service moves them
 * to "SKU.ext", "SKU_1.ext", ... and keeps the database in sync.
 */
class ProductImageRenamer
{
    /**
     * @return array{renamed:int, skipped:int, missing:int, changes:array<int, array{id:int, from:string, to:string}>}
     */
    public function renameProduct(Product $product, bool $dryRun = false): array
    {
        $disk = Storage::disk('public');
        $base = ProductImageNaming::baseName($product->sku ?: $product->title);
        $productImage = $product->image;

        $summary = [
            'renamed' => 0,
            'skipped' => 0,
            'missing' => 0,
            'changes' => [],
        ];

        foreach ($product->images()->orderBy('sort_order')->orderBy('id')->get() as $image) {
            $currentPath = $image->path;
            $currentBase = pathinfo($currentPath, PATHINFO_FILENAME);
            $extension = strtolower((string) pathinfo($currentPath, PATHINFO_EXTENSION)) ?: 'jpg';

            // Already follows the SKU naming convention.
            if ($currentBase === $base || preg_match('/^' . preg_quote($base, '/') . '_\d+$/', $currentBase)) {
                $summary['skipped']++;
                continue;
            }

            if (!$disk->exists($currentPath)) {
                $summary['missing']++;
                continue;
            }

            $newPath = ProductImageNaming::path($product->sku ?: $product->title, $extension, $currentPath);

            if ($newPath === $currentPath) {
                $summary['skipped']++;
                continue;
            }

            $summary['changes'][] = [
                'id'   => $image->id,
                'from' => $currentPath,
                'to'   => $newPath,
            ];
            $summary['renamed']++;

            if ($dryRun) {
                continue;
            }

            // A case-only rename points at the same file on case-insensitive disks.
            $currentReal = realpath($disk->path($currentPath));
            $newReal = realpath($disk->path($newPath));

            if ($currentReal === false || $newReal === false || $currentReal !== $newReal) {
                $disk->move($currentPath, $newPath);
            }

            $image->path = $newPath;
            $image->save();

            if ($productImage === $currentPath) {
                $productImage = $newPath;
            }
        }

        if (!$dryRun && $product->image !== $productImage) {
            $product->image = $productImage;
            $product->save();
        }

        return $summary;
    }
}
