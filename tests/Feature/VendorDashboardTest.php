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

class VendorDashboardTest extends TestCase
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
    }

    private function makeVendor(array $permissions = ['read-products'], array $attributes = [])
    {
        $this->ensurePermissions();

        $suffix = uniqid();

        $user = User::create([
            'name'     => 'Vendor User ' . $suffix,
            'username' => 'vendor' . $suffix . '@test.local',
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

        $user->syncPermissions($permissions);

        return [$user, $vendor];
    }

    private function makeProduct(Vendor $vendor, array $attributes = [])
    {
        return Product::create(array_merge([
            'vendor_id'   => $vendor->id,
            'sku'         => 'SKU-' . strtoupper(uniqid()),
            'title'       => 'Product ' . uniqid(),
            'description' => 'A product description',
            'price'       => 99.99,
            'quantity'    => 10,
            'status'      => Product::STATUS_ACTIVE,
            'image'       => 'products/test.jpg',
        ], $attributes));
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

    public function test_vendor_dashboard_shows_only_own_real_product_stats()
    {
        [$userA, $vendorA] = $this->makeVendor();
        [$userB, $vendorB] = $this->makeVendor();

        $this->makeProduct($vendorA, ['quantity' => 10]);
        $this->makeProduct($vendorA, ['quantity' => 0]);
        $this->makeProduct($vendorA, [
            'status'   => Product::STATUS_INACTIVE,
            'quantity' => 3,
        ]);
        $this->makeProduct($vendorB, ['quantity' => 20]);

        $importA = $this->makeImport($vendorA, $userA, ['file_name' => 'vendor-a.xlsx']);
        $this->makeImport($vendorB, $userB, ['file_name' => 'vendor-b.xlsx']);

        $response = $this->actingAs($userA, 'user')->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertViewHas('vendorDashboard', function (array $data) use ($vendorA, $importA) {
            return $data['vendor']->id === $vendorA->id
                && $data['stats']['total'] === 3
                && $data['stats']['active'] === 2
                && $data['stats']['inactive'] === 1
                && $data['stats']['out_of_stock'] === 1
                && $data['stats']['low_stock'] === 1
                && $data['imports']->count() === 1
                && $data['imports']->first()->id === $importA->id;
        });

        $response->assertSee(trans('admin.My products'));
        $response->assertSee(trans('admin.Needs attention'));
        $response->assertSee('vendor-a.xlsx');
        $response->assertDontSee('vendor-b.xlsx');
    }

    public function test_vendor_dashboard_counts_products_that_need_attention()
    {
        [$user, $vendor] = $this->makeVendor();

        $complete = $this->makeProduct($vendor, [
            'sku'      => 'COMPLETE-1',
            'image'    => 'products/ok.jpg',
            'quantity' => 10,
            'price'    => 25,
        ]);
        $complete->translations()->create([
            'locale'      => 'ar',
            'title'       => 'Arabic Title',
            'description' => 'Arabic description',
        ]);

        $this->makeProduct($vendor, [
            'sku'      => null,
            'image'    => null,
            'quantity' => 0,
            'price'    => 0,
        ]);

        $response = $this->actingAs($user, 'user')->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertViewHas('vendorDashboard', function (array $data) {
            return $data['stats']['total'] === 2
                && $data['attention']['out_of_stock'] === 1
                && $data['attention']['low_stock'] === 0
                && $data['attention']['missing_images'] === 1
                && $data['attention']['missing_translations'] === 1
                && $data['attention']['missing_sku'] === 1
                && $data['attention']['zero_price'] === 1;
        });
    }

    public function test_vendor_with_read_only_permission_only_sees_view_products_action()
    {
        [$readOnlyUser] = $this->makeVendor(['read-products']);

        $response = $this->actingAs($readOnlyUser, 'user')->get(route('dashboard.home'));
        $response->assertOk();
        $response->assertSee(route('dashboard.products.index'), false);
        $response->assertDontSee(route('dashboard.products.create'), false);
        $response->assertDontSee(route('dashboard.products.import'), false);
        $response->assertDontSee(route('dashboard.products.images'), false);
    }

    public function test_vendor_with_create_permission_sees_create_import_and_image_actions()
    {
        [$creatorUser] = $this->makeVendor(['read-products', 'create-products']);

        $response = $this->actingAs($creatorUser, 'user')->get(route('dashboard.home'));
        $response->assertOk();
        $response->assertSee(route('dashboard.products.create'), false);
        $response->assertSee(route('dashboard.products.import'), false);
        $response->assertSee(route('dashboard.products.images'), false);
        $response->assertSee(route('dashboard.products.index'), false);
    }

    public function test_vendor_can_filter_products_by_status_and_missing_attributes()
    {
        [$user, $vendor] = $this->makeVendor();

        $complete = $this->makeProduct($vendor, [
            'title'    => 'Alpha Active Complete',
            'status'   => Product::STATUS_ACTIVE,
            'sku'      => 'ALPHA-1',
            'image'    => 'products/alpha.jpg',
            'price'    => 25,
            'quantity' => 10,
        ]);
        $complete->translations()->create([
            'locale'      => 'ar',
            'title'       => 'Alpha Arabic',
            'description' => 'Alpha description',
        ]);

        $this->makeProduct($vendor, [
            'title'    => 'Beta Inactive Incomplete',
            'status'   => Product::STATUS_INACTIVE,
            'sku'      => null,
            'image'    => null,
            'price'    => 0,
            'quantity' => 0,
        ]);

        $index = route('dashboard.products.index');

        $this->actingAs($user, 'user')->get($index . '?status=0')
            ->assertOk()
            ->assertSee('Beta Inactive Incomplete')
            ->assertDontSee('Alpha Active Complete');

        $this->actingAs($user, 'user')->get($index . '?status=1')
            ->assertOk()
            ->assertSee('Alpha Active Complete')
            ->assertDontSee('Beta Inactive Incomplete');

        $this->actingAs($user, 'user')->get($index . '?missing=image')
            ->assertOk()
            ->assertSee('Beta Inactive Incomplete')
            ->assertDontSee('Alpha Active Complete');

        $this->actingAs($user, 'user')->get($index . '?missing=translation')
            ->assertOk()
            ->assertSee('Beta Inactive Incomplete')
            ->assertDontSee('Alpha Active Complete');

        $this->actingAs($user, 'user')->get($index . '?missing=sku')
            ->assertOk()
            ->assertSee('Beta Inactive Incomplete')
            ->assertDontSee('Alpha Active Complete');

        $this->actingAs($user, 'user')->get($index . '?missing=price')
            ->assertOk()
            ->assertSee('Beta Inactive Incomplete')
            ->assertDontSee('Alpha Active Complete');

        $this->actingAs($user, 'user')->get($index . '?quantity_max=0')
            ->assertOk()
            ->assertSee('Beta Inactive Incomplete')
            ->assertDontSee('Alpha Active Complete');
    }

    public function test_vendor_dashboard_reports_store_profile_gaps_and_unread_notifications()
    {
        [$user] = $this->makeVendor(['read-products'], [
            'logo'        => null,
            'phone'       => null,
            'description' => null,
        ]);

        $user->notifications()->create([
            'id'   => (string) Str::uuid(),
            'type' => 'TestNotification',
            'data' => [],
        ]);

        $response = $this->actingAs($user, 'user')->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertSee(trans('admin.Store profile is incomplete'));
        $response->assertViewHas('vendorDashboard', function (array $data) {
            return $data['profile']['missing_logo'] === true
                && $data['profile']['missing_phone'] === true
                && $data['profile']['missing_description'] === true
                && $data['unread_notifications'] === 1;
        });
    }

    public function test_admin_dashboard_does_not_receive_vendor_scoped_stats()
    {
        $this->ensurePermissions();

        $admin = User::create([
            'name'     => 'Admin',
            'username' => 'admin' . uniqid(),
            'email'    => 'admin' . uniqid() . '@test.local',
            'password' => Hash::make('password'),
            'super'    => 1,
        ]);

        $response = $this->actingAs($admin, 'user')->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertViewMissing('vendorDashboard');
        $response->assertViewHas('adminDashboard');
        $response->assertSee(trans('admin.Vendors'));
        $response->assertSee(trans('admin.Products'));
        $response->assertSee(trans('admin.Staff users'));
        $response->assertDontSee(trans('admin.My products'));
        $response->assertDontSee('New Orders');
    }
}
