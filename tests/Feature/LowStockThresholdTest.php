<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use App\Services\VendorDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LowStockThresholdTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
        ]);

        Setting::create([
            'site_name'   => 'Test Dashboard',
            'date_format' => 'Y-m-d',
            'time_zone'   => 'UTC',
        ]);
    }

    private function ensurePermissions()
    {
        foreach (['read', 'create', 'update', 'delete'] as $action) {
            Permission::firstOrCreate(
                ['name' => $action . '-products'],
                [
                    'display_name' => $action . ' products',
                    'description'  => $action . ' products',
                ]
            );
        }

        foreach (['update-store', 'read-settings', 'update-settings'] as $name) {
            Permission::firstOrCreate(
                ['name' => $name],
                [
                    'display_name' => str_replace('-', ' ', $name),
                    'description'  => str_replace('-', ' ', $name),
                ]
            );
        }
    }

    private function makeStaff(array $permissions = [])
    {
        $this->ensurePermissions();

        $user = User::create([
            'name'     => 'Staff ' . uniqid(),
            'username' => 'staff' . uniqid(),
            'email'    => 'staff' . uniqid() . '@test.local',
            'password' => Hash::make('password'),
        ]);

        $user->syncPermissions($permissions);

        return $user;
    }

    private function makeVendor()
    {
        $this->ensurePermissions();

        $suffix = uniqid();

        $user = User::create([
            'name'     => 'Vendor User ' . $suffix,
            'username' => 'vendor' . $suffix . '@test.local',
            'email'    => 'vendor' . $suffix . '@test.local',
            'password' => Hash::make('password'),
        ]);
        $user->syncPermissions(['read-products']);

        $vendor = Vendor::create([
            'user_id'     => $user->id,
            'name'        => 'Store ' . $suffix,
            'phone'       => '01000000000',
            'description' => 'Store description',
            'status'      => Vendor::STATUS_ACTIVE,
        ]);

        return [$user, $vendor];
    }

    private function makeAdmin()
    {
        $this->ensurePermissions();

        return User::create([
            'name'     => 'Admin',
            'username' => 'admin' . uniqid(),
            'email'    => 'admin' . uniqid() . '@test.local',
            'password' => Hash::make('password'),
            'super'    => 1,
        ]);
    }

    private function makeProduct(Vendor $vendor, int $quantity)
    {
        return Product::create([
            'vendor_id'   => $vendor->id,
            'sku'         => 'SKU-' . strtoupper(uniqid()),
            'title'       => 'Product ' . uniqid(),
            'description' => 'Description',
            'price'       => 10,
            'quantity'    => $quantity,
            'status'      => Product::STATUS_ACTIVE,
            'image'       => 'products/test.jpg',
        ]);
    }

    public function test_default_threshold_is_five_and_dashboard_uses_configured_threshold()
    {
        [$user, $vendor] = $this->makeVendor();

        foreach ([0, 2, 5, 10, 11] as $quantity) {
            $this->makeProduct($vendor, $quantity);
        }

        $response = $this->actingAs($user, 'user')->get(route('dashboard.home'));
        $response->assertOk();
        $response->assertViewHas('vendorDashboard', function (array $data) {
            return $data['low_stock_threshold'] === 5
                && $data['stats']['low_stock'] === 2
                && $data['attention']['low_stock'] === 2
                && $data['attention']['out_of_stock'] === 1;
        });

        $admin = $this->makeAdmin();

        $update = $this->actingAs($admin, 'user')->post(route('dashboard.settings.update'), [
            'site_name'           => 'Test Dashboard',
            'date_format'         => 'Y-m-d',
            'time_zone'           => 'UTC',
            'low_stock_threshold' => 10,
        ]);

        $update->assertRedirect(route('dashboard.settings.edit'));
        $this->assertSame(10, (int) Setting::first()->low_stock_threshold);

        $response = $this->actingAs($user, 'user')->get(route('dashboard.home'));
        $response->assertOk();
        $response->assertViewHas('vendorDashboard', function (array $data) {
            return $data['low_stock_threshold'] === 10
                && $data['stats']['low_stock'] === 3
                && $data['attention']['low_stock'] === 3;
        });
        $response->assertSee('quantity_max=10', false);
    }

    public function test_threshold_can_be_set_to_zero_and_is_shown_in_settings_form()
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.settings.edit'))
            ->assertOk()
            ->assertSee('name="low_stock_threshold"', false)
            ->assertSee(trans('admin.Low stock threshold'));

        $this->actingAs($admin, 'user')->post(route('dashboard.settings.update'), [
            'site_name'           => 'Test Dashboard',
            'date_format'         => 'Y-m-d',
            'time_zone'           => 'UTC',
            'low_stock_threshold' => 0,
        ])->assertRedirect(route('dashboard.settings.edit'));

        $this->assertSame(0, (int) Setting::first()->low_stock_threshold);

        [$user, $vendor] = $this->makeVendor();
        $this->makeProduct($vendor, 1);
        $this->makeProduct($vendor, 0);

        $service = new VendorDashboardService();
        $this->assertSame(0, $service->lowStockThreshold());

        $summary = $service->summary($vendor, $user);
        $this->assertSame(0, $summary['stats']['low_stock']);
        $this->assertSame(1, $summary['attention']['out_of_stock']);
    }

    public function test_invalid_threshold_is_rejected()
    {
        $admin = $this->makeAdmin();

        foreach ([-1, 'abc', 1.5] as $invalid) {
            $response = $this->actingAs($admin, 'user')->post(route('dashboard.settings.update'), [
                'site_name'           => 'Test Dashboard',
                'date_format'         => 'Y-m-d',
                'time_zone'           => 'UTC',
                'low_stock_threshold' => $invalid,
            ]);

            $response->assertSessionHasErrors('low_stock_threshold');
            $this->assertSame(5, (int) Setting::first()->low_stock_threshold);
        }
    }

    public function test_vendor_cannot_view_or_update_settings()
    {
        [$user] = $this->makeVendor();

        $this->actingAs($user, 'user')
            ->get(route('dashboard.settings.edit'))
            ->assertForbidden();

        $this->actingAs($user, 'user')
            ->post(route('dashboard.settings.update'), ['low_stock_threshold' => 100])
            ->assertForbidden();

        $this->assertSame(5, (int) Setting::first()->low_stock_threshold);
    }

    public function test_staff_without_settings_permissions_cannot_access_settings()
    {
        $staff = $this->makeStaff([]);

        $this->actingAs($staff, 'user')
            ->get(route('dashboard.settings.edit'))
            ->assertForbidden();

        $this->actingAs($staff, 'user')
            ->post(route('dashboard.settings.update'), ['low_stock_threshold' => 10])
            ->assertForbidden();

        $this->assertSame(5, (int) Setting::first()->low_stock_threshold);
    }

    public function test_staff_with_read_settings_can_view_but_not_update_settings()
    {
        $staff = $this->makeStaff(['read-settings']);

        $this->actingAs($staff, 'user')
            ->get(route('dashboard.settings.edit'))
            ->assertOk()
            ->assertSee('name="low_stock_threshold"', false);

        $this->actingAs($staff, 'user')
            ->post(route('dashboard.settings.update'), [
                'site_name'           => 'Test Dashboard',
                'date_format'         => 'Y-m-d',
                'time_zone'           => 'UTC',
                'low_stock_threshold' => 10,
            ])
            ->assertForbidden();

        $this->assertSame(5, (int) Setting::first()->low_stock_threshold);
    }

    public function test_staff_with_update_settings_can_update_settings()
    {
        $staff = $this->makeStaff(['read-settings', 'update-settings']);

        $this->actingAs($staff, 'user')
            ->post(route('dashboard.settings.update'), [
                'site_name'           => 'Test Dashboard',
                'date_format'         => 'Y-m-d',
                'time_zone'           => 'UTC',
                'low_stock_threshold' => 12,
            ])
            ->assertRedirect(route('dashboard.settings.edit'));

        $this->assertSame(12, (int) Setting::first()->low_stock_threshold);
    }

    public function test_permission_catalog_includes_store_and_settings_modules()
    {
        (new \Database\Seeders\LaratrustSeeder())->run();

        foreach (['update-store', 'read-settings', 'update-settings'] as $name) {
            $this->assertDatabaseHas('permissions', ['name' => $name]);
        }
    }

    public function test_threshold_falls_back_to_five_when_settings_row_missing()
    {
        Setting::query()->delete();

        $service = new VendorDashboardService();
        $this->assertSame(5, $service->lowStockThreshold());
    }
}
