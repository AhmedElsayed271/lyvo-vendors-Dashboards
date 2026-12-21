<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductFieldsTest extends TestCase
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

        $vendor = Vendor::create([
            'user_id' => $user->id,
            'name'    => 'Vendor ' . $suffix,
            'status'  => Vendor::STATUS_ACTIVE,
        ]);

        return [$user, $vendor];
    }

    public function test_products_page_shows_real_stats_and_toolbar()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        Product::create([
            'vendor_id' => $vendor->id,
            'sku'       => 'STAT-1',
            'title'     => 'Active one',
            'price'     => 10,
            'quantity'  => 1,
            'status'    => Product::STATUS_ACTIVE,
        ]);
        Product::create([
            'vendor_id' => $vendor->id,
            'sku'       => 'STAT-2',
            'title'     => 'Active two',
            'price'     => 10,
            'quantity'  => 1,
            'status'    => Product::STATUS_ACTIVE,
        ]);
        Product::create([
            'vendor_id' => $vendor->id,
            'sku'       => 'STAT-3',
            'title'     => 'Draft one',
            'price'     => 10,
            'quantity'  => 1,
            'status'    => Product::STATUS_INACTIVE,
        ]);

        $response = $this->actingAs($admin, 'user')->get(route('dashboard.products.index'));

        $response->assertOk();
        $response->assertViewHas('stats', function ($stats) {
            return $stats['all'] === 3 && $stats['active'] === 2 && $stats['draft'] === 1;
        });
        $response->assertSee(trans('admin.All Products'));
        $response->assertSee(trans('admin.Active on page'));
        $response->assertSee(trans('admin.Draft on page'));
        $response->assertSee(trans('admin.Chosen Products'));
        $response->assertSee('id="chosen-products-count"', false);
        $response->assertSee('id="toggle-products-filter"', false);
        $response->assertSee('data-product-view="list"', false);
        $response->assertSee('id="product-table-view"', false);
    }

    public function test_vendor_stats_only_count_own_products()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();
        [, $otherVendor] = $this->makeVendor();

        Product::create([
            'vendor_id' => $vendor->id,
            'sku'       => 'OWN-1',
            'title'     => 'Own product',
            'price'     => 10,
            'quantity'  => 1,
            'status'    => Product::STATUS_ACTIVE,
        ]);
        Product::create([
            'vendor_id' => $otherVendor->id,
            'sku'       => 'OTHER-1',
            'title'     => 'Other product',
            'price'     => 10,
            'quantity'  => 1,
            'status'    => Product::STATUS_INACTIVE,
        ]);

        $vendorUser = $vendor->user;
        $vendorUser->syncPermissions(['read-products']);

        $response = $this->actingAs($vendorUser, 'user')->get(route('dashboard.products.index'));

        $response->assertOk();
        $response->assertViewHas('stats', function ($stats) {
            return $stats['all'] === 1 && $stats['active'] === 1 && $stats['draft'] === 0;
        });
    }

    public function test_long_product_titles_are_accepted_from_form_and_import()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $longTitle = str_repeat('A', 300);
        $longTitleAr = str_repeat('ع', 280);

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.products.store'), [
                'vendor_id'  => $vendor->id,
                'sku'        => 'LONG-001',
                'title'      => $longTitle,
                'title_ar'   => $longTitleAr,
                'price'      => '20',
                'quantity'   => '2',
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $product = Product::where('sku', 'LONG-001')->firstOrFail();
        $this->assertSame($longTitle, $product->title);
        $this->assertSame($longTitleAr, $product->translationFor('ar')->title);

        $this->actingAs($admin, 'user')
            ->postJson(route('dashboard.products.import.store'), [
                'vendor_id' => $vendor->id,
                'rows'      => [
                    [
                        'sku'       => 'LONG-002',
                        'title'     => $longTitle,
                        'title_ar'  => $longTitleAr,
                        'price'     => '15',
                        'quantity'  => '1',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJson(['created' => 1, 'failed' => 0]);

        $imported = Product::where('sku', 'LONG-002')->firstOrFail();
        $this->assertSame($longTitleAr, $imported->translationFor('ar')->title);
    }

    public function test_search_in_toolbar_filters_products_by_title()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        Product::create([
            'vendor_id' => $vendor->id,
            'sku'       => 'SEARCH-1',
            'title'     => 'Findable Coffee',
            'price'     => 10,
            'quantity'  => 1,
        ]);
        Product::create([
            'vendor_id' => $vendor->id,
            'sku'       => 'SEARCH-2',
            'title'     => 'Hidden Tea',
            'price'     => 10,
            'quantity'  => 1,
        ]);

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.products.index', ['title' => 'Coffee']))
            ->assertOk()
            ->assertSee('Findable Coffee')
            ->assertDontSee('Hidden Tea')
            ->assertSee('value="Coffee"', false);
    }

    public function test_product_form_shows_the_new_fields()
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'user')->get(route('dashboard.products.create'));

        $response->assertOk();
        foreach (['customer', 'type', 'currency', 'sale_status', 'variants', 'sort_index'] as $field) {
            $response->assertSee('name="' . $field . '"', false);
        }
    }

    public function test_admin_can_create_product_with_the_new_fields()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.products.store'), [
                'vendor_id'   => $vendor->id,
                'sku'         => 'FIELD-001',
                'title'       => 'Product with fields',
                'price'       => '50',
                'quantity'    => '7',
                'customer'    => 'Acme Customer',
                'type'        => 'Physical',
                'currency'    => 'USD',
                'sale_status' => '1',
                'variants'    => '1',
                'sort_index'  => '12',
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $product = Product::where('sku', 'FIELD-001')->firstOrFail();

        $this->assertSame('Acme Customer', $product->customer);
        $this->assertSame('Physical', $product->type);
        $this->assertSame('USD', $product->currency);
        $this->assertSame(1, $product->sale_status);
        $this->assertSame(1, $product->variants);
        $this->assertSame(12, $product->sort_index);
    }

    public function test_admin_can_update_the_new_fields()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $product = Product::create([
            'vendor_id' => $vendor->id,
            'sku'       => 'FIELD-002',
            'title'     => 'Old',
            'price'     => 10,
            'quantity'  => 2,
        ]);

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.products.update', $product->id), [
                'vendor_id'   => $vendor->id,
                'sku'         => 'FIELD-002',
                'title'       => 'Updated',
                'price'       => '15',
                'quantity'    => '3',
                'customer'    => 'New Customer',
                'type'        => 'Digital',
                'currency'    => 'SAR',
                'sale_status' => '1',
                'variants'    => '1',
                'sort_index'  => '5',
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $product->refresh();

        $this->assertSame('New Customer', $product->customer);
        $this->assertSame('Digital', $product->type);
        $this->assertSame('SAR', $product->currency);
        $this->assertSame(1, $product->sale_status);
        $this->assertSame(1, $product->variants);
        $this->assertSame(5, $product->sort_index);
    }

    public function test_product_details_show_the_new_fields()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $product = Product::create([
            'vendor_id'   => $vendor->id,
            'sku'         => 'FIELD-003',
            'title'       => 'Details product',
            'price'       => 25,
            'quantity'    => 4,
            'customer'    => 'Details Customer',
            'type'        => 'Service',
            'currency'    => 'AED',
            'sale_status' => Product::SALE_STATUS_ON_SALE,
            'variants'    => 1,
            'sort_index'  => 9,
        ]);

        $response = $this->actingAs($admin, 'user')->get(route('dashboard.products.show', $product->id));

        $response->assertOk();
        $response->assertSee('Details Customer');
        $response->assertSee('Service');
        $response->assertSee('AED');
        $response->assertSee(trans('admin.On sale'));
        $response->assertSee(trans('admin.Has variants'));
        $response->assertSee('9');
    }
}
