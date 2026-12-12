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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultivendorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The locale middleware redirects unprefixed URLs in the test environment;
        // route URLs are generated without a locale prefix here.
        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
        ]);

        // Dashboard layouts read these values from the settings table.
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

    private function makeVendor(array $permissions = ['read-products'], string $status = Vendor::STATUS_ACTIVE, array $attributes = [])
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
            'user_id' => $user->id,
            'name'    => 'Vendor ' . $suffix,
            'status'  => $status,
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
        ], $attributes));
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

    public function test_admin_creating_vendor_creates_working_login()
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'user')->post(route('dashboard.vendors.store'), [
            'name'                => 'New Vendor',
            'email'               => 'newvendor@test.local',
            'password'            => 'secret123',
            'phone'               => '01011111111',
            'status'              => Vendor::STATUS_ACTIVE,
            'can_create_products' => 1,
            'can_edit_products'   => 1,
        ]);

        $response->assertRedirect(route('dashboard.vendors.index'));

        $user = User::where('email', 'newvendor@test.local')->first();

        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertSame('newvendor@test.local', $user->username);

        $vendor = Vendor::where('user_id', $user->id)->first();
        $this->assertNotNull($vendor);
        $this->assertSame('New Vendor', $vendor->name);

        $permissions = $user->permissions()->pluck('name')->all();
        $this->assertContains('read-products', $permissions);
        $this->assertContains('create-products', $permissions);
        $this->assertContains('update-products', $permissions);
        $this->assertNotContains('delete-products', $permissions);

        // The generated credentials can actually authenticate.
        $this->get(route('dashboard.logout'));

        $login = $this->post(route('dashboard.adminlogin'), [
            'username' => 'newvendor@test.local',
            'password' => 'secret123',
        ]);

        $this->assertAuthenticatedAs($user, 'user');
    }

    public function test_vendor_without_create_permission_gets_403()
    {
        [$user] = $this->makeVendor(['read-products']);

        $this->actingAs($user, 'user')
            ->get(route('dashboard.products.create'))
            ->assertStatus(403);
    }

    public function test_vendor_without_update_permission_gets_403()
    {
        [$user, $vendor] = $this->makeVendor(['read-products']);
        $product = $this->makeProduct($vendor);

        $this->actingAs($user, 'user')
            ->get(route('dashboard.products.edit', $product->id))
            ->assertStatus(403);
    }

    public function test_vendor_without_delete_permission_gets_403()
    {
        [$user, $vendor] = $this->makeVendor(['read-products']);
        $product = $this->makeProduct($vendor);

        $this->actingAs($user, 'user')
            ->get(route('dashboard.products.destroy', $product->id))
            ->assertStatus(403);

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_vendor_cannot_view_edit_or_delete_another_vendors_product()
    {
        [$user, $vendor] = $this->makeVendor(['read-products', 'create-products', 'update-products', 'delete-products']);
        [$otherUser, $otherVendor] = $this->makeVendor(['read-products', 'update-products', 'delete-products']);
        $otherProduct = $this->makeProduct($otherVendor);

        $this->actingAs($user, 'user')
            ->get(route('dashboard.products.edit', $otherProduct->id))
            ->assertStatus(403);

        $this->actingAs($user, 'user')
            ->post(route('dashboard.products.update', $otherProduct->id), [
                'sku'      => $otherProduct->sku,
                'title'    => 'Hacked',
                'price'    => 1,
                'quantity' => 1,
            ])
            ->assertStatus(403);

        $this->actingAs($user, 'user')
            ->get(route('dashboard.products.destroy', $otherProduct->id))
            ->assertStatus(403);

        $this->assertDatabaseHas('products', ['id' => $otherProduct->id, 'title' => $otherProduct->title]);
    }

    public function test_vendor_cannot_change_product_vendor_id()
    {
        [$user, $vendor] = $this->makeVendor(['read-products', 'update-products']);
        [$otherUser, $otherVendor] = $this->makeVendor(['read-products']);
        $product = $this->makeProduct($vendor);

        $this->actingAs($user, 'user')
            ->post(route('dashboard.products.update', $product->id), [
                'sku'       => $product->sku,
                'title'     => 'Updated title',
                'price'     => 120,
                'quantity'  => 4,
                'vendor_id' => $otherVendor->id,
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $product->refresh();

        $this->assertSame($vendor->id, $product->vendor_id);
        $this->assertSame('Updated title', $product->title);
    }

    public function test_vendor_creating_product_forces_own_vendor_id()
    {
        [$user, $vendor] = $this->makeVendor(['read-products', 'create-products']);
        [$otherUser, $otherVendor] = $this->makeVendor(['read-products']);

        $this->actingAs($user, 'user')
            ->post(route('dashboard.products.store'), [
                'sku'       => 'FORCED-001',
                'title'     => 'Forced product',
                'price'     => 15,
                'quantity'  => 3,
                'vendor_id' => $otherVendor->id,
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $product = Product::where('title', 'Forced product')->first();

        $this->assertNotNull($product);
        $this->assertSame($vendor->id, $product->vendor_id);
    }

    public function test_selected_primary_image_is_saved_when_creating_product()
    {
        Storage::fake('public');

        [$user, $vendor] = $this->makeVendor(['read-products', 'create-products']);

        $first  = UploadedFile::fake()->image('first.jpg', 20, 20);
        $second = UploadedFile::fake()->image('second.jpg', 20, 20);

        $this->actingAs($user, 'user')
            ->post(route('dashboard.products.store'), [
                'sku'           => 'PRIMARY-001',
                'title'         => 'Primary image product',
                'price'         => 10,
                'quantity'      => 2,
                'images'        => [$first, $second],
                'gallery_order' => ['new:0', 'new:1'],
                'primary_key'   => 'new:1',
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $product = Product::where('title', 'Primary image product')->firstOrFail();
        $primary = $product->images()->where('is_primary', true)->first();

        $this->assertNotNull($primary);
        $this->assertSame('second.jpg', $primary->original_name);
        $this->assertSame(1, $primary->sort_order);
        $this->assertSame($primary->path, $product->image);
        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
        $this->assertEqualsCanonicalizing(
            ['products/PRIMARY-001.jpg', 'products/PRIMARY-001_1.jpg'],
            $product->images()->pluck('path')->all()
        );
        Storage::disk('public')->assertExists($primary->path);
    }

    public function test_vendor_can_only_view_own_product_details()
    {
        [$user, $vendor] = $this->makeVendor(['read-products']);
        $product = $this->makeProduct($vendor);

        $this->actingAs($user, 'user')
            ->get(route('dashboard.products.show', $product->id))
            ->assertOk()
            ->assertSee($product->title);

        [$otherUser, $otherVendor] = $this->makeVendor(['read-products']);
        $otherProduct = $this->makeProduct($otherVendor);

        $this->actingAs($user, 'user')
            ->get(route('dashboard.products.show', $otherProduct->id))
            ->assertStatus(403);
    }

    public function test_vendor_accounts_are_hidden_from_the_users_list()
    {
        $admin = $this->makeAdmin();
        [$vendorUser] = $this->makeVendor();

        $staff = User::create([
            'name'     => 'Staff User',
            'username' => 'staff' . uniqid(),
            'email'    => 'staff' . uniqid() . '@test.local',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($admin, 'user')
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('dashboard.users.index'));

        $response->assertOk();
        $response->assertJsonFragment(['username' => $staff->username]);
        $response->assertJsonMissing(['username' => $vendorUser->username]);
    }

    public function test_vendor_account_cannot_be_edited_or_deleted_from_users_module()
    {
        $admin = $this->makeAdmin();
        [$vendorUser, $vendor] = $this->makeVendor();

        $originalUsername = $vendorUser->username;
        $originalName = $vendorUser->name;
        $error = trans('admin.Vendor accounts are managed from the Vendors page.');

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.users.edit', $vendorUser->id))
            ->assertRedirect(route('dashboard.users.index'))
            ->assertSessionHas('error', $error);

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.users.update', $vendorUser->id), [
                'username' => $originalUsername,
                'name'     => 'Hacked Vendor',
                'password' => 'newpassword',
            ])
            ->assertRedirect(route('dashboard.users.index'))
            ->assertSessionHas('error', $error);

        $vendorUser->refresh();

        $this->assertSame($originalName, $vendorUser->name);
        $this->assertSame($originalUsername, $vendorUser->username);
        $this->assertTrue(Hash::check('password', $vendorUser->password));

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.users.destroy', $vendorUser->id))
            ->assertRedirect(route('dashboard.users.index'))
            ->assertSessionHas('error', $error);

        $this->assertNotNull(User::find($vendorUser->id));
        $this->assertDatabaseHas('vendors', ['id' => $vendor->id]);
    }

    public function test_staff_accounts_can_still_be_managed_from_users_module()
    {
        $admin = $this->makeAdmin();

        $staff = User::create([
            'name'     => 'Staff User',
            'username' => 'staff' . uniqid(),
            'email'    => 'staff' . uniqid() . '@test.local',
            'password' => Hash::make('password'),
        ]);

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.users.update', $staff->id), [
                'username' => $staff->username,
                'name'     => 'Updated Staff',
            ])
            ->assertRedirect(route('dashboard.users.index'));

        $this->assertSame('Updated Staff', $staff->fresh()->name);
    }

    public function test_deleting_a_vendor_releases_its_email_for_a_new_vendor()
    {
        $admin = $this->makeAdmin();
        $email = 'reuse-' . uniqid() . '@test.local';

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.vendors.store'), [
                'name'     => 'Reusable Vendor',
                'email'    => $email,
                'password' => 'secret123',
                'status'   => Vendor::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('dashboard.vendors.index'));

        $vendor = Vendor::where('name', 'Reusable Vendor')->firstOrFail();
        $vendorUserId = $vendor->user_id;

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.vendors.destroy', $vendor->id))
            ->assertRedirect();

        $oldUser = User::withTrashed()->findOrFail($vendorUserId);

        $this->assertNull($oldUser->email);
        $this->assertNotNull($oldUser->deleted_at);
        $this->assertNotSame($email, $oldUser->username);

        // The same email can be used to create a new vendor account.
        $this->actingAs($admin, 'user')
            ->post(route('dashboard.vendors.store'), [
                'name'     => 'Replacement Vendor',
                'email'    => $email,
                'password' => 'secret123',
                'status'   => Vendor::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('dashboard.vendors.index'))
            ->assertSessionHasNoErrors();

        $newUser = User::where('email', $email)->first();

        $this->assertNotNull($newUser);
        $this->assertNotSame($vendorUserId, $newUser->id);
    }

    public function test_suspended_vendor_is_blocked_after_login()
    {
        [$user] = $this->makeVendor(['read-products'], Vendor::STATUS_SUSPENDED);

        $response = $this->post(route('dashboard.adminlogin'), [
            'username' => $user->username,
            'password' => 'password',
        ]);

        $this->assertGuest('user');
        $response->assertRedirect(route('dashboard.adminlogin'));
        $response->assertSessionHas('error', trans('admin.your account is suspended'));
    }

    public function test_suspended_vendor_cannot_access_dashboard()
    {
        [$user] = $this->makeVendor(['read-products'], Vendor::STATUS_SUSPENDED);

        $this->actingAs($user, 'user')
            ->get(route('dashboard.home'))
            ->assertRedirect(route('dashboard.adminlogin'));

        $this->assertGuest('user');
    }
}
