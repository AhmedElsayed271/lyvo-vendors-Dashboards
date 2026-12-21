<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductImport;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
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
        foreach (['users', 'roles', 'vendors', 'products', 'categories', 'settings'] as $module) {
            foreach (['read', 'create', 'update', 'delete'] as $action) {
                Permission::firstOrCreate(
                    ['name' => $action . '-' . $module],
                    [
                        'display_name' => $action . ' ' . $module,
                        'description'  => $action . ' ' . $module,
                    ]
                );
            }
        }
    }

    private function makeUser(array $permissions = [], bool $super = false)
    {
        $this->ensurePermissions();

        $suffix = uniqid();

        $user = User::create([
            'name'     => ($super ? 'Admin ' : 'Staff ') . $suffix,
            'username' => 'user' . $suffix,
            'email'    => 'user' . $suffix . '@test.local',
            'password' => Hash::make('password'),
            'super'    => $super ? 1 : 0,
        ]);

        $user->syncPermissions($permissions);

        return $user;
    }

    private function makeVendor(array $attributes = [])
    {
        $this->ensurePermissions();

        $suffix = uniqid();

        $user = User::create([
            'name'     => 'Vendor User ' . $suffix,
            'username' => 'vendor' . $suffix,
            'email'    => 'vendor' . $suffix . '@test.local',
            'password' => Hash::make('password'),
        ]);

        $vendor = Vendor::create(array_merge([
            'user_id'     => $user->id,
            'name'        => 'Vendor ' . $suffix,
            'phone'       => '01000000000',
            'description' => 'Store description',
            'status'      => Vendor::STATUS_ACTIVE,
        ], $attributes));

        return [$user, $vendor];
    }

    private function makeProduct(Vendor $vendor, int $quantity, float $price = 10, int $status = Product::STATUS_ACTIVE)
    {
        return Product::create([
            'vendor_id'   => $vendor->id,
            'sku'         => 'SKU-' . strtoupper(uniqid()),
            'title'       => 'Product ' . uniqid(),
            'description' => 'Description',
            'price'       => $price,
            'quantity'    => $quantity,
            'status'      => $status,
            'image'       => 'products/test.jpg',
        ]);
    }

    private function makeImport(Vendor $vendor, User $user, array $attributes = [])
    {
        return ProductImport::create(array_merge([
            'vendor_id'      => $vendor->id,
            'user_id'        => $user->id,
            'file_name'      => 'import-' . uniqid() . '.xlsx',
            'token'          => Str::random(40),
            'status'         => ProductImport::STATUS_COMPLETED,
            'total_rows'     => 10,
            'processed_rows' => 10,
            'created_count'  => 8,
            'updated_count'  => 2,
            'failed_count'   => 0,
        ], $attributes));
    }

    /**
     * Act as the given dashboard user.
     */
    private function actingAsUser(User $user)
    {
        return $this->actingAs($user, 'user');
    }

    public function test_admin_dashboard_shows_real_vendor_and_product_stats()
    {
        $admin = $this->makeUser([], true);
        $this->makeUser();

        [$vendorUser, $activeVendor] = $this->makeVendor([
            'name'  => 'Active Vendor',
            'phone' => '01011111111',
        ]);
        $this->makeVendor([
            'name'  => 'Active Without Phone',
            'phone' => null,
        ]);
        $this->makeVendor([
            'name'   => 'Suspended Vendor',
            'phone'  => '01022222222',
            'status' => Vendor::STATUS_SUSPENDED,
        ]);

        $this->makeProduct($activeVendor, 0, 10);
        $this->makeProduct($activeVendor, 2, 20);
        $this->makeProduct($activeVendor, 5, 30, Product::STATUS_INACTIVE);
        $this->makeProduct($activeVendor, 10, 40);
        $this->makeProduct($activeVendor, 11, 50);

        $import = $this->makeImport($activeVendor, $vendorUser, [
            'file_name' => 'dashboard-import.xlsx',
        ]);

        $response = $this->actingAsUser($admin)->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertViewHas('adminDashboard', function (array $data) use ($import) {
            return $data['vendors'] === [
                    'total'      => 3,
                    'active'     => 2,
                    'suspended'  => 1,
                    'with_phone' => 2,
                ]
                && $data['products']['total'] === 5
                && $data['products']['active'] === 4
                && $data['products']['inactive'] === 1
                && $data['products']['out_of_stock'] === 1
                && $data['products']['low_stock'] === 2
                && $data['products']['inventory_value'] === 1140.0
                && $data['products']['low_stock_threshold'] === 5
                && $data['staff_users'] === 1
                && $data['recent_imports']->count() === 1
                && $data['recent_imports']->first()->id === $import->id;
        });

        $response->assertSee(trans('admin.Vendors'));
        $response->assertSee(trans('admin.Products'));
        $response->assertSee(trans('admin.Low stock'));
        $response->assertSee(trans('admin.Inventory value'));
        $response->assertSee(trans('admin.Staff users'));
        $response->assertSee('dashboard-import.xlsx');
        $response->assertSee(route('dashboard.vendors.index', ['status' => Vendor::STATUS_ACTIVE]), false);
        $response->assertSee(route('dashboard.products.index', ['quantity_max' => 0]), false);
        $response->assertSee('quantity_min=1', false);
        $response->assertSee('quantity_max=5', false);

        $response->assertDontSee('New Orders');
        $response->assertDontSee('Bounce Rate');
        $response->assertDontSee('User Registrations');
        $response->assertDontSee('Unique Visitors');
    }

    public function test_admin_dashboard_uses_configured_low_stock_threshold()
    {
        $admin = $this->makeUser([], true);
        [, $vendor] = $this->makeVendor();

        Setting::first()->update(['low_stock_threshold' => 10]);

        $this->makeProduct($vendor, 2);
        $this->makeProduct($vendor, 10);
        $this->makeProduct($vendor, 11);

        $response = $this->actingAsUser($admin)->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertViewHas('adminDashboard', function (array $data) {
            return $data['products']['low_stock'] === 2
                && $data['products']['low_stock_threshold'] === 10;
        });
        $response->assertSee('quantity_max=10', false);
    }

    public function test_staff_with_only_vendors_permission_sees_only_vendor_stats()
    {
        $staff = $this->makeUser(['read-vendors']);
        [, $vendor] = $this->makeVendor();
        $this->makeProduct($vendor, 2);

        $response = $this->actingAsUser($staff)->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertViewHas('adminDashboard', function (array $data) {
            return $data['vendors']['total'] === 1
                && $data['products'] === null
                && $data['staff_users'] === null
                && $data['recent_imports']->isEmpty();
        });

        $response->assertSee(route('dashboard.vendors.index'), false);
        $response->assertDontSee(route('dashboard.products.index'), false);
        $response->assertDontSee(trans('admin.Active products'));
        $response->assertDontSee(trans('admin.Staff users'));
    }

    public function test_staff_with_only_roles_permission_sees_roles_link_without_users_link()
    {
        $staff = $this->makeUser(['read-roles']);

        $response = $this->actingAsUser($staff)->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertSee(route('dashboard.roles.index'), false);
        $response->assertSee(trans('admin.Users Mangement'));
        $response->assertDontSee(route('dashboard.users.index'), false);
        $response->assertDontSee(trans('admin.Staff users'));
    }

    public function test_staff_with_only_users_permission_sees_staff_count_without_roles_link()
    {
        $staff = $this->makeUser(['read-users']);
        $this->makeUser();
        $this->makeVendor();

        $response = $this->actingAsUser($staff)->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertViewHas('adminDashboard', function (array $data) {
            return $data['staff_users'] === 2
                && $data['vendors'] === null
                && $data['products'] === null;
        });

        $response->assertSee(route('dashboard.users.index'), false);
        $response->assertSee(trans('admin.Staff users'));
        $response->assertDontSee(route('dashboard.roles.index'), false);
    }

    public function test_staff_without_permissions_sees_no_stats_and_no_fake_placeholders()
    {
        $staff = $this->makeUser([]);

        $response = $this->actingAsUser($staff)->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertViewHas('adminDashboard', function (array $data) {
            return $data['vendors'] === null
                && $data['products'] === null
                && $data['staff_users'] === null
                && $data['recent_imports']->isEmpty();
        });

        $response->assertDontSee('New Orders');
        $response->assertDontSee('Bounce Rate');
        $response->assertDontSee('User Registrations');
        $response->assertDontSee('Unique Visitors');
        $response->assertDontSee(route('dashboard.vendors.index'), false);
        $response->assertDontSee(route('dashboard.products.index'), false);
        $response->assertDontSee(route('dashboard.users.index'), false);
        $response->assertDontSee(route('dashboard.roles.index'), false);
        $response->assertDontSee(route('dashboard.settings.edit'), false);
    }

    public function test_recent_imports_are_only_loaded_for_product_readers()
    {
        $productReader = $this->makeUser(['read-products']);
        $vendorReader = $this->makeUser(['read-vendors']);

        [$vendorUser, $vendor] = $this->makeVendor();
        $this->makeImport($vendor, $vendorUser, ['file_name' => 'only-for-product-readers.xlsx']);

        $productResponse = $this->actingAsUser($productReader)->get(route('dashboard.home'));
        $productResponse->assertOk();
        $productResponse->assertViewHas('adminDashboard', function (array $data) {
            return $data['products'] !== null
                && $data['recent_imports']->count() === 1;
        });
        $productResponse->assertSee('only-for-product-readers.xlsx');

        $vendorResponse = $this->actingAsUser($vendorReader)->get(route('dashboard.home'));
        $vendorResponse->assertOk();
        $vendorResponse->assertViewHas('adminDashboard', function (array $data) {
            return $data['products'] === null
                && $data['recent_imports']->isEmpty();
        });
        $vendorResponse->assertDontSee('only-for-product-readers.xlsx');
    }
}
