<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImportTest extends TestCase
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

    private function makeVendor(array $permissions = ['read-products', 'create-products'])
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

        $user->syncPermissions($permissions);

        return [$user, $vendor];
    }

    private function makeProduct(Vendor $vendor, array $attributes = [])
    {
        return Product::create(array_merge([
            'vendor_id'   => $vendor->id,
            'title'       => 'Product ' . uniqid(),
            'description' => 'A product description',
            'price'       => 99.99,
            'quantity'    => 10,
        ], $attributes));
    }

    public function test_admin_can_import_new_and_update_existing_products()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        // Legacy product without a SKU: it is matched by title and receives the SKU from the file.
        $existing = $this->makeProduct($vendor, [
            'title'    => 'Existing product',
            'price'    => 10,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($admin, 'user')->postJson(route('dashboard.products.import.store'), [
            'vendor_id' => $vendor->id,
            'rows'      => [
                [
                    'sku'         => 'NEW-001',
                    'title'       => 'New product',
                    'description' => 'Fresh description',
                    'price'       => '15.50',
                    'quantity'    => '3',
                    'image_url'   => '',
                ],
                [
                    'sku'         => 'EXIST-001',
                    'title'       => 'Existing product',
                    'description' => 'Updated description',
                    'price'       => '20',
                    'quantity'    => '7',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'status'  => 'success',
                'total'   => 2,
                'created' => 1,
                'updated' => 1,
                'failed'  => 0,
            ]);

        $this->assertDatabaseHas('products', [
            'vendor_id' => $vendor->id,
            'sku'       => 'NEW-001',
            'title'     => 'New product',
            'price'     => 15.5,
            'quantity'  => 3,
            'created_by'=> $admin->id,
        ]);

        $existing->refresh();

        $this->assertSame('EXIST-001', $existing->sku);
        $this->assertSame('Updated description', $existing->description);
        $this->assertEquals(20, $existing->price);
        $this->assertSame(7, $existing->quantity);
    }

    public function test_import_requires_a_sku_per_row()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $response = $this->actingAs($admin, 'user')->postJson(route('dashboard.products.import.store'), [
            'vendor_id' => $vendor->id,
            'rows'      => [
                ['title' => 'No SKU product', 'price' => '10', 'quantity' => '1'],
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'created' => 0,
                'updated' => 0,
                'failed'  => 1,
            ]);

        $this->assertDatabaseMissing('products', [
            'vendor_id' => $vendor->id,
            'title'     => 'No SKU product',
        ]);
    }

    public function test_import_reports_invalid_rows_but_still_imports_valid_ones()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $response = $this->actingAs($admin, 'user')->postJson(route('dashboard.products.import.store'), [
            'vendor_id' => $vendor->id,
            'rows'      => [
                [
                    'sku'      => 'VALID-001',
                    'title'    => 'Valid product',
                    'price'    => '5',
                    'quantity' => '2',
                ],
                [
                    'sku'      => 'BAD-001',
                    'title'    => '',
                    'price'    => '10',
                    'quantity' => '1',
                ],
                [
                    'sku'      => 'BAD-002',
                    'title'    => 'Missing price',
                    'price'    => '',
                    'quantity' => '1',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'status'  => 'success',
                'total'   => 3,
                'created' => 1,
                'failed'  => 2,
            ]);

        $this->assertCount(2, $response->json('errors'));
        $this->assertDatabaseHas('products', [
            'vendor_id' => $vendor->id,
            'sku'       => 'VALID-001',
            'title'     => 'Valid product',
        ]);
    }

    public function test_duplicate_rows_in_the_same_file_are_merged_into_one_product()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $response = $this->actingAs($admin, 'user')->postJson(route('dashboard.products.import.store'), [
            'vendor_id' => $vendor->id,
            'rows'      => [
                ['sku' => 'DUP-001', 'title' => 'Duplicated product', 'price' => 10, 'quantity' => 1],
                ['sku' => 'dup-001', 'title' => 'Duplicated product updated', 'price' => 25, 'quantity' => 8],
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'created' => 1,
                'updated' => 1,
                'failed'  => 0,
            ]);

        $this->assertSame(1, Product::where('vendor_id', $vendor->id)->count());

        $product = Product::where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertSame('DUP-001', $product->sku);
        $this->assertEquals(25, $product->price);
        $this->assertSame(8, $product->quantity);
    }

    public function test_admin_import_requires_a_vendor()
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'user')
            ->postJson(route('dashboard.products.import.store'), [
                'rows' => [
                    ['sku' => 'NO-VENDOR', 'title' => 'No vendor', 'price' => 10, 'quantity' => 1],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('vendor_id');
    }

    public function test_vendor_import_forces_own_vendor_and_cannot_update_without_permission()
    {
        [$user, $vendor] = $this->makeVendor(['read-products', 'create-products']);
        [, $otherVendor] = $this->makeVendor();

        $existing = $this->makeProduct($vendor, ['title' => 'Vendor existing']);

        $response = $this->actingAs($user, 'user')->postJson(route('dashboard.products.import.store'), [
            'vendor_id' => $otherVendor->id,
            'rows'      => [
                ['sku' => 'VNEW-001', 'title' => 'Vendor new', 'price' => 12, 'quantity' => 4],
                ['sku' => 'VEXIST-001', 'title' => 'Vendor existing', 'price' => 50, 'quantity' => 9],
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'created' => 1,
                'updated' => 0,
                'failed'  => 1,
            ]);

        $this->assertDatabaseHas('products', [
            'vendor_id' => $vendor->id,
            'sku'       => 'VNEW-001',
            'title'     => 'Vendor new',
        ]);

        $this->assertDatabaseMissing('products', [
            'vendor_id' => $otherVendor->id,
            'title'     => 'Vendor new',
        ]);

        $existing->refresh();
        $this->assertEquals(99.99, $existing->price);
    }

    public function test_vendor_can_update_existing_product_with_update_permission()
    {
        [$user, $vendor] = $this->makeVendor(['read-products', 'create-products', 'update-products']);
        $existing = $this->makeProduct($vendor, ['title' => 'Updatable product']);

        $this->actingAs($user, 'user')
            ->postJson(route('dashboard.products.import.store'), [
                'rows' => [
                    ['sku' => 'UPD-001', 'title' => 'Updatable product', 'price' => 33, 'quantity' => 6],
                ],
            ])
            ->assertOk()
            ->assertJson([
                'created' => 0,
                'updated' => 1,
                'failed'  => 0,
            ]);

        $existing->refresh();

        $this->assertSame('UPD-001', $existing->sku);
        $this->assertEquals(33, $existing->price);
        $this->assertSame(6, $existing->quantity);
    }

    public function test_image_url_is_downloaded_and_saved_as_primary_image()
    {
        Storage::fake('public');
        Http::fake([
            'http://8.8.8.8/*' => Http::response(
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='),
                200,
                ['Content-Type' => 'image/png']
            ),
        ]);

        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $this->actingAs($admin, 'user')
            ->postJson(route('dashboard.products.import.store'), [
                'vendor_id' => $vendor->id,
                'rows'      => [
                    [
                        'sku'       => 'IMG-001',
                        'title'     => 'Product with image',
                        'price'     => 10,
                        'quantity'  => 1,
                        'image_url' => 'http://8.8.8.8/logo.png',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJson([
                'created'  => 1,
                'failed'   => 0,
            ]);

        $product = Product::where('sku', 'IMG-001')->firstOrFail();
        $primary = $product->images()->where('is_primary', true)->first();

        $this->assertNotNull($primary);
        $this->assertSame('http://8.8.8.8/logo.png', $primary->source_url);
        $this->assertSame('products/IMG-001.png', $primary->path);
        $this->assertSame($primary->path, $product->image);
        Storage::disk('public')->assertExists($primary->path);
    }

    public function test_images_are_attached_to_products_by_sku()
    {
        Storage::fake('public');

        [$user, $vendor] = $this->makeVendor(['read-products', 'create-products']);

        $product = $this->makeProduct($vendor, [
            'sku'   => 'ABC-100',
            'title' => 'SKU product',
        ]);

        $response = $this->actingAs($user, 'user')
            ->post(route('dashboard.products.images.store'), [
                'images' => [
                    UploadedFile::fake()->image('ABC-100.jpg', 20, 20),
                    UploadedFile::fake()->image('abc-100_1.jpg', 20, 20),
                    UploadedFile::fake()->image('ABC-100_2.jpg', 20, 20),
                ],
            ]);

        $response->assertOk()
            ->assertJson([
                'status'   => 'success',
                'total'    => 3,
                'uploaded' => 3,
                'failed'   => 0,
            ]);

        $product->refresh();

        $this->assertSame(3, $product->images()->count());
        $this->assertSame('ABC-100.jpg', $product->images()->first()->original_name);
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
        $this->assertSame(
            ['products/ABC-100.jpg', 'products/ABC-100_1.jpg', 'products/ABC-100_2.jpg'],
            $product->images()->orderBy('sort_order')->pluck('path')->all()
        );

        $primary = $product->images()->where('is_primary', true)->first();
        $this->assertSame($primary->path, $product->image);
        Storage::disk('public')->assertExists($primary->path);
    }

    public function test_image_upload_reports_files_that_do_not_match_a_sku()
    {
        Storage::fake('public');

        [$user, $vendor] = $this->makeVendor(['read-products', 'create-products']);
        $this->makeProduct($vendor, ['sku' => 'REAL-001']);

        $response = $this->actingAs($user, 'user')
            ->post(route('dashboard.products.images.store'), [
                'images' => [
                    UploadedFile::fake()->image('UNKNOWN-001.jpg', 20, 20),
                ],
            ]);

        $response->assertOk()
            ->assertJson([
                'total'    => 1,
                'uploaded' => 0,
                'failed'   => 1,
            ]);
    }

    public function test_image_upload_requires_a_vendor_for_admins()
    {
        Storage::fake('public');

        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'user')
            ->postJson(route('dashboard.products.images.store'), [
                'images' => [
                    UploadedFile::fake()->image('ABC-100.jpg', 20, 20),
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('vendor_id');
    }

    public function test_vendor_without_product_permissions_cannot_upload_images()
    {
        Storage::fake('public');

        [$user] = $this->makeVendor(['read-products']);

        $this->actingAs($user, 'user')
            ->get(route('dashboard.products.images'))
            ->assertStatus(403);
    }

    public function test_image_upload_page_is_available()
    {
        $admin = $this->makeAdmin();
        $this->makeVendor();

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.products.images'))
            ->assertOk()
            ->assertSee(trans('admin.Upload product images'));
    }

    public function test_import_template_is_downloadable()
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.products.import.template'))
            ->assertOk()
            ->assertDownload('products_import_template.csv');
    }

    public function test_import_page_is_available_for_admins()
    {
        $admin = $this->makeAdmin();
        $this->makeVendor();

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.products.import'))
            ->assertOk()
            ->assertSee(trans('admin.Import Products'));
    }
}
