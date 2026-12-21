<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImport;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;

class VendorDashboardService
{
    /**
     * Build the dashboard summary for a single vendor.
     */
    public function summary(Vendor $vendor, User $user): array
    {
        $threshold = $this->lowStockThreshold();

        $products = Product::query()->where('vendor_id', $vendor->id);

        $totals = (clone $products)->selectRaw(
            'COUNT(*) as total, ' .
            'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as active_count, ' .
            'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as inactive_count, ' .
            'COALESCE(SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count, ' .
            'COALESCE(SUM(CASE WHEN quantity > 0 AND quantity <= ? THEN 1 ELSE 0 END), 0) as low_stock_count, ' .
            'COALESCE(SUM(price * quantity), 0) as inventory_value',
            [Product::STATUS_ACTIVE, Product::STATUS_INACTIVE, $threshold]
        )->first();

        $missingImages = (clone $products)
            ->where(function ($query) {
                $query->whereNull('image')->orWhere('image', '');
            })
            ->whereDoesntHave('images')
            ->count();

        $missingTranslations = (clone $products)
            ->whereDoesntHave('translations', function ($query) {
                $query->where('locale', 'ar')
                    ->whereNotNull('title')
                    ->where('title', '<>', '');
            })
            ->count();

        $missingSku = (clone $products)
            ->where(function ($query) {
                $query->whereNull('sku')->orWhere('sku', '');
            })
            ->count();

        $zeroPrice = (clone $products)->where('price', '<=', 0)->count();

        return [
            'vendor'              => $vendor,
            'low_stock_threshold' => $threshold,
            'stats'               => [
                'total'           => (int) $totals->total,
                'active'          => (int) $totals->active_count,
                'inactive'        => (int) $totals->inactive_count,
                'out_of_stock'    => (int) $totals->out_of_stock_count,
                'low_stock'       => (int) $totals->low_stock_count,
                'inventory_value' => (float) $totals->inventory_value,
            ],
            'attention' => [
                'out_of_stock'         => (int) $totals->out_of_stock_count,
                'low_stock'            => (int) $totals->low_stock_count,
                'missing_images'       => $missingImages,
                'missing_translations' => $missingTranslations,
                'missing_sku'          => $missingSku,
                'zero_price'           => $zeroPrice,
            ],
            'imports' => ProductImport::where('vendor_id', $vendor->id)
                ->latest()
                ->limit(5)
                ->get(),
            'unread_notifications' => $user->unreadNotifications()->count(),
            'profile' => [
                'missing_logo'        => blank($vendor->logo),
                'missing_phone'       => blank($vendor->phone),
                'missing_description' => blank($vendor->description),
            ],
        ];
    }

    /**
     * The current low-stock threshold (defaults to 5 when not configured).
     */
    public function lowStockThreshold(): int
    {
        $setting = Setting::first();

        if (!$setting || $setting->low_stock_threshold === null) {
            return 5;
        }

        return max(0, (int) $setting->low_stock_threshold);
    }
}
