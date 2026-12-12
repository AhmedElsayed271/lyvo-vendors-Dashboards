<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ProductImageRenamer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductTranslationTest extends TestCase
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

    public function test_english_stays_primary_while_arabic_is_saved_as_a_translation()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.products.store'), [
                'vendor_id'      => $vendor->id,
                'sku'            => 'LANG-001',
                'title'          => 'English title',
                'title_ar'       => 'عنوان عربي',
                'description'    => 'English description',
                'description_ar' => 'وصف عربي',
                'price'          => '15',
                'quantity'       => '4',
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $product = Product::where('sku', 'LANG-001')->firstOrFail();

        $this->assertSame('English title', $product->title);
        $this->assertSame('English description', $product->description);
        $this->assertSame('عنوان عربي', $product->translationFor('ar')->title);
        $this->assertSame('وصف عربي', $product->translationFor('ar')->description);

        $this->assertSame('English title', $product->localizedTitle('en'));
        $this->assertSame('عنوان عربي', $product->localizedTitle('ar'));
        $this->assertSame('English description', $product->localizedDescription('en'));
        $this->assertSame('وصف عربي', $product->localizedDescription('ar'));
    }

    public function test_arabic_translation_can_be_updated_and_removed()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $product = $this->makeProduct($vendor, [
            'sku'   => 'LANG-002',
            'title' => 'English only',
        ]);
        $product->translations()->create([
            'locale'      => 'ar',
            'title'       => 'قديم',
            'description' => 'وصف قديم',
        ]);

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.products.update', $product->id), [
                'vendor_id'      => $vendor->id,
                'sku'            => 'LANG-002',
                'title'          => 'English only',
                'title_ar'       => 'جديد',
                'description'    => 'English description',
                'description_ar' => 'وصف جديد',
                'price'          => '10',
                'quantity'       => '2',
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $product->refresh();
        $this->assertSame('جديد', $product->translationFor('ar')->title);

        // Emptying both Arabic fields removes the translation row and falls back.
        $this->actingAs($admin, 'user')
            ->post(route('dashboard.products.update', $product->id), [
                'vendor_id'   => $vendor->id,
                'sku'         => 'LANG-002',
                'title'       => 'English only',
                'title_ar'    => '',
                'description' => 'English description',
                'price'       => '10',
                'quantity'    => '2',
            ]);

        $this->assertNull($product->fresh()->translationFor('ar'));
        $this->assertSame('English only', $product->fresh()->localizedTitle('ar'));
    }

    public function test_listing_and_search_use_the_arabic_translation()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $coffee = $this->makeProduct($vendor, ['sku' => 'COFFEE-1', 'title' => 'English Coffee']);
        $coffee->translations()->create(['locale' => 'ar', 'title' => 'قهوة عربية']);

        $tea = $this->makeProduct($vendor, ['sku' => 'TEA-1', 'title' => 'English Tea']);

        app()->setLocale('ar');

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.products.index'))
            ->assertOk()
            ->assertSee('قهوة عربية');

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.products.index', ['title' => 'قهوة']))
            ->assertOk()
            ->assertSee('قهوة عربية')
            ->assertDontSee('English Tea');

        $this->assertSame('English Tea', $tea->localizedTitle('en'));
    }

    public function test_import_saves_arabic_translation_columns()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $this->actingAs($admin, 'user')
            ->postJson(route('dashboard.products.import.store'), [
                'vendor_id' => $vendor->id,
                'rows'      => [
                    [
                        'sku'            => 'IMP-AR-1',
                        'title'          => 'Imported English',
                        'title_ar'       => 'مستورد عربي',
                        'description'    => 'Imported description',
                        'description_ar' => 'وصف مستورد',
                        'price'          => '12',
                        'quantity'       => '3',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJson(['created' => 1, 'failed' => 0]);

        $product = Product::where('sku', 'IMP-AR-1')->firstOrFail();

        $this->assertSame('مستورد عربي', $product->translationFor('ar')->title);
        $this->assertSame('وصف مستورد', $product->translationFor('ar')->description);
    }

    public function test_image_files_are_renamed_to_follow_the_sku()
    {
        Storage::fake('public');

        [, $vendor] = $this->makeVendor();
        $product = $this->makeProduct($vendor, ['sku' => 'IMG-SKU-1', 'title' => 'Image product']);

        Storage::disk('public')->put('products/random-a.webp', 'fake');
        Storage::disk('public')->put('products/random-b.webp', 'fake');

        $first = $product->images()->create([
            'path'       => 'products/random-a.webp',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $second = $product->images()->create([
            'path'       => 'products/random-b.webp',
            'is_primary' => false,
            'sort_order' => 1,
        ]);

        $product->image = 'products/random-a.webp';
        $product->save();

        $summary = app(ProductImageRenamer::class)->renameProduct($product);

        $this->assertSame(2, $summary['renamed']);
        $this->assertSame('products/IMG-SKU-1.webp', $first->fresh()->path);
        $this->assertSame('products/IMG-SKU-1_1.webp', $second->fresh()->path);
        $this->assertSame('products/IMG-SKU-1.webp', $product->fresh()->image);

        Storage::disk('public')->assertMissing('products/random-a.webp');
        Storage::disk('public')->assertMissing('products/random-b.webp');
        Storage::disk('public')->assertExists('products/IMG-SKU-1.webp');
        Storage::disk('public')->assertExists('products/IMG-SKU-1_1.webp');
    }

    public function test_dry_run_does_not_move_image_files()
    {
        Storage::fake('public');

        [, $vendor] = $this->makeVendor();
        $product = $this->makeProduct($vendor, ['sku' => 'DRY-SKU-1']);
        $product->translations()->create(['locale' => 'ar', 'title' => 'تجربة']);

        Storage::disk('public')->put('products/random-dry.webp', 'fake');
        $image = $product->images()->create([
            'path'       => 'products/random-dry.webp',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $summary = app(ProductImageRenamer::class)->renameProduct($product, true);

        $this->assertSame(1, $summary['renamed']);
        $this->assertSame('products/random-dry.webp', $image->fresh()->path);
        Storage::disk('public')->assertExists('products/random-dry.webp');
    }

    public function test_changing_the_sku_renames_existing_images()
    {
        Storage::fake('public');

        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $product = $this->makeProduct($vendor, ['sku' => 'OLD-SKU', 'title' => 'Rename me']);

        Storage::disk('public')->put('products/OLD-SKU.webp', 'fake');
        $product->images()->create([
            'path'       => 'products/OLD-SKU.webp',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $product->image = 'products/OLD-SKU.webp';
        $product->save();

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.products.update', $product->id), [
                'vendor_id'   => $vendor->id,
                'sku'         => 'NEW-SKU',
                'title'       => 'Rename me',
                'description' => 'Updated',
                'price'       => '10',
                'quantity'    => '5',
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $product->refresh();

        $this->assertSame('products/NEW-SKU.webp', $product->image);
        $this->assertSame('products/NEW-SKU.webp', $product->images()->first()->path);
        Storage::disk('public')->assertMissing('products/OLD-SKU.webp');
        Storage::disk('public')->assertExists('products/NEW-SKU.webp');
    }

    public function test_case_only_sku_change_keeps_the_same_file()
    {
        Storage::fake('public');

        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $product = $this->makeProduct($vendor, ['sku' => 'abc-lower', 'title' => 'Case rename']);

        Storage::disk('public')->put('products/abc-lower.webp', 'fake');
        $product->images()->create([
            'path'       => 'products/abc-lower.webp',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        $product->image = 'products/abc-lower.webp';
        $product->save();

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.products.update', $product->id), [
                'vendor_id'   => $vendor->id,
                'sku'         => 'ABC-LOWER',
                'title'       => 'Case rename',
                'description' => 'Updated',
                'price'       => '10',
                'quantity'    => '5',
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $product->refresh();

        $this->assertSame('products/ABC-LOWER.webp', $product->image);
        $this->assertSame('products/ABC-LOWER.webp', $product->images()->first()->path);
        $this->assertFalse(Storage::disk('public')->exists('products/ABC-LOWER_1.webp'));
    }

    public function test_rename_command_supports_dry_run()
    {
        Storage::fake('public');

        [, $vendor] = $this->makeVendor();
        $product = $this->makeProduct($vendor, ['sku' => 'CMD-SKU']);

        Storage::disk('public')->put('products/legacy-name.webp', 'fake');
        $product->images()->create([
            'path'       => 'products/legacy-name.webp',
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        $this->artisan('products:images:rename', ['--dry-run' => true])
            ->assertExitCode(0);

        Storage::disk('public')->assertExists('products/legacy-name.webp');
    }
}
