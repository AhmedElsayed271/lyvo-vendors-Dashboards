<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImport;
use App\Models\User;
use App\Models\Vendor;

class AdminDashboardService
{
    protected $VendorDashboardService;

    public function __construct(VendorDashboardService $VendorDashboardService)
    {
        $this->VendorDashboardService = $VendorDashboardService;
    }

    /**
     * Build the admin dashboard summary, limited to the modules the user can read.
     */
    public function summary(User $user): array
    {
        $summary = [
            'vendors'        => null,
            'products'       => null,
            'staff_users'    => null,
            'recent_imports' => collect(),
        ];

        if ($user->has_permission('read-vendors')) {
            $summary['vendors'] = $this->vendorStats();
        }

        if ($user->has_permission('read-products')) {
            $summary['products'] = $this->productStats();
            $summary['recent_imports'] = ProductImport::with('vendor')
                ->latest()
                ->limit(5)
                ->get();
        }

        if ($user->has_permission('read-users')) {
            $summary['staff_users'] = User::query()
                ->where('super', '!=', 1)
                ->whereDoesntHave('vendor')
                ->count();
        }

        return $summary;
    }

    private function vendorStats(): array
    {
        $totals = Vendor::query()->selectRaw(
            'COUNT(*) as total, ' .
            'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as active, ' .
            'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as suspended, ' .
            "COALESCE(SUM(CASE WHEN phone IS NOT NULL AND TRIM(phone) <> '' THEN 1 ELSE 0 END), 0) as with_phone",
            [Vendor::STATUS_ACTIVE, Vendor::STATUS_SUSPENDED]
        )->first();

        return [
            'total'      => (int) $totals->total,
            'active'     => (int) $totals->active,
            'suspended'  => (int) $totals->suspended,
            'with_phone' => (int) $totals->with_phone,
        ];
    }

    private function productStats(): array
    {
        $threshold = $this->VendorDashboardService->lowStockThreshold();

        $totals = Product::query()->selectRaw(
            'COUNT(*) as total, ' .
            'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as active, ' .
            'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as inactive, ' .
            'COALESCE(SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock, ' .
            'COALESCE(SUM(CASE WHEN quantity > 0 AND quantity <= ? THEN 1 ELSE 0 END), 0) as low_stock, ' .
            'COALESCE(SUM(price * quantity), 0) as inventory_value',
            [Product::STATUS_ACTIVE, Product::STATUS_INACTIVE, $threshold]
        )->first();

        return [
            'total'               => (int) $totals->total,
            'active'              => (int) $totals->active,
            'inactive'            => (int) $totals->inactive,
            'out_of_stock'        => (int) $totals->out_of_stock,
            'low_stock'           => (int) $totals->low_stock,
            'inventory_value'     => (float) $totals->inventory_value,
            'low_stock_threshold' => $threshold,
        ];
    }
}
