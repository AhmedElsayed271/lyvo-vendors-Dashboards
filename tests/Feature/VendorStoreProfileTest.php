<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VendorStoreProfileTest extends TestCase
{
    use RefreshDatabase;

    private array $filesToClean = [];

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

    protected function tearDown(): void
    {
        foreach ($this->filesToClean as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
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

        foreach (['update-store', 'update-store-logo', 'update-store-phone', 'update-store-description'] as $name) {
            Permission::firstOrCreate(
                ['name' => $name],
                [
                    'display_name' => str_replace('-', ' ', $name),
                    'description'  => str_replace('-', ' ', $name),
                ]
            );
        }
    }

    private function makeVendor(array $attributes = [], array $permissions = ['read-products', 'update-store'])
    {
        $this->ensurePermissions();

        $suffix = uniqid();

        $user = User::create([
            'name'     => 'Vendor User ' . $suffix,
            'username' => 'vendor' . $suffix . '@test.local',
            'email'    => 'vendor' . $suffix . '@test.local',
            'password' => Hash::make('password'),
        ]);

        $user->syncPermissions($permissions);

        $vendor = Vendor::create(array_merge([
            'user_id'     => $user->id,
            'name'        => 'Store ' . $suffix,
            'phone'       => '01000000000',
            'description' => 'Store description',
            'status'      => Vendor::STATUS_ACTIVE,
        ], $attributes));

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

    private function putLogoFile(string $name): string
    {
        $dir = public_path('uploads/vendors');
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $path = $dir . DIRECTORY_SEPARATOR . $name;
        file_put_contents($path, 'fake-image-bytes');
        $this->filesToClean[] = $path;

        return $path;
    }

    public function test_vendor_can_update_own_store_profile_and_logo()
    {
        $this->putLogoFile('old-logo.jpg');
        [$userA, $vendorA] = $this->makeVendor(['logo' => 'old-logo.jpg']);
        [$userB, $vendorB] = $this->makeVendor(['name' => 'Other Store', 'phone' => '01999999999']);

        $originalName = $vendorA->name;
        $originalCode = $vendorA->code;

        $response = $this->actingAs($userA, 'user')->post(route('dashboard.store.update'), [
            'phone'       => '01111111111',
            'description' => 'Updated description',
            'logo'        => UploadedFile::fake()->image('new-logo.jpg', 100, 100),
            // Tampered fields must be ignored.
            'name'        => 'Hacked Store',
            'status'      => Vendor::STATUS_SUSPENDED,
            'vendor_id'   => $vendorB->id,
            'code'        => '9999',
        ]);

        $response->assertRedirect(route('dashboard.store.edit'));
        $response->assertSessionHas('success');

        $vendorA->refresh();
        $vendorB->refresh();

        $this->assertSame('01111111111', $vendorA->phone);
        $this->assertSame('Updated description', $vendorA->description);
        $this->assertSame($originalName, $vendorA->name);
        $this->assertSame($originalCode, $vendorA->code);
        $this->assertSame(Vendor::STATUS_ACTIVE, $vendorA->status);
        $this->assertSame($userA->id, $vendorA->user_id);
        $this->assertNotNull($vendorA->logo);
        $this->assertNotSame('old-logo.jpg', $vendorA->logo);

        $this->filesToClean[] = public_path('uploads/vendors/' . $vendorA->logo);
        $this->assertFileExists(public_path('uploads/vendors/' . $vendorA->logo));
        $this->assertFileDoesNotExist(public_path('uploads/vendors/old-logo.jpg'));

        // Other vendor is untouched.
        $this->assertSame('01999999999', $vendorB->phone);

        $this->assertDatabaseHas('activity_log', [
            'subject_id'   => $vendorA->id,
            'subject_type' => Vendor::class,
            'description'  => 'update',
            'causer_id'    => $userA->id,
        ]);
    }

    public function test_vendor_can_remove_logo_and_clear_phone_and_description()
    {
        $this->putLogoFile('remove-me.png');
        [$user, $vendor] = $this->makeVendor([
            'logo'        => 'remove-me.png',
            'phone'       => '01000000000',
            'description' => 'Old description',
        ]);

        $response = $this->actingAs($user, 'user')->post(route('dashboard.store.update'), [
            'phone'       => '',
            'description' => '',
            'remove_logo' => '1',
        ]);

        $response->assertRedirect(route('dashboard.store.edit'));
        $response->assertSessionHasNoErrors();

        $vendor->refresh();
        $this->assertNull($vendor->logo);
        $this->assertNull($vendor->phone);
        $this->assertNull($vendor->description);
        $this->assertFileDoesNotExist(public_path('uploads/vendors/remove-me.png'));
    }

    public function test_settings_profile_validation_rejects_invalid_logo()
    {
        [$user, $vendor] = $this->makeVendor(['logo' => null]);

        $response = $this->actingAs($user, 'user')->post(route('dashboard.store.update'), [
            'phone' => '01000000000',
            'logo'  => UploadedFile::fake()->create('not-an-image.txt', 10, 'text/plain'),
        ]);

        $response->assertSessionHasErrors('logo');
        $this->assertNull($vendor->fresh()->logo);
    }

    public function test_vendor_without_store_permission_cannot_view_or_update_store_profile()
    {
        [$user, $vendor] = $this->makeVendor([], ['read-products']);

        $this->actingAs($user, 'user')
            ->get(route('dashboard.store.edit'))
            ->assertForbidden();

        $this->actingAs($user, 'user')
            ->post(route('dashboard.store.update'), [
                'phone'       => '01000000000',
                'description' => 'Should not change',
            ])
            ->assertForbidden();

        $this->assertNotSame('Should not change', $vendor->fresh()->description);

        $dashboard = $this->actingAs($user, 'user')->get(route('dashboard.home'));
        $dashboard->assertOk();
        $dashboard->assertDontSee(route('dashboard.store.edit'), false);
        $dashboard->assertDontSee(trans('admin.Edit store'));
    }

    public function test_vendor_with_store_permission_sees_store_link_and_can_edit()
    {
        [$user] = $this->makeVendor([], ['read-products', 'update-store']);

        $dashboard = $this->actingAs($user, 'user')->get(route('dashboard.home'));
        $dashboard->assertOk();
        $dashboard->assertSee(route('dashboard.store.edit'), false);
        $dashboard->assertSee(trans('admin.Edit store'));

        $this->actingAs($user, 'user')
            ->get(route('dashboard.store.edit'))
            ->assertOk();
    }

    public function test_admin_grants_and_revokes_store_permission_from_vendor_form()
    {
        $admin = $this->makeAdmin();
        [$vendorUser, $vendor] = $this->makeVendor([], ['read-products']);

        $storePermissionId = Permission::where('name', 'update-store')->value('id');

        $this->assertDatabaseMissing('permission_user', [
            'user_id'       => $vendorUser->id,
            'permission_id' => $storePermissionId,
        ]);

        $form = $this->actingAs($admin, 'user')->get(route('dashboard.vendors.edit', $vendor->id));
        $form->assertOk();
        $form->assertSee('name="can_edit_store"', false);

        $payload = [
            'name'           => $vendor->name,
            'email'          => $vendorUser->email,
            'password'       => '',
            'phone'          => $vendor->phone,
            'description'    => $vendor->description,
            'status'         => Vendor::STATUS_ACTIVE,
            'can_edit_store' => '1',
        ];

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.vendors.update', $vendor->id), $payload)
            ->assertRedirect(route('dashboard.vendors.index'));

        $this->assertDatabaseHas('permission_user', [
            'user_id'       => $vendorUser->id,
            'permission_id' => $storePermissionId,
        ]);

        unset($payload['can_edit_store']);

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.vendors.update', $vendor->id), $payload)
            ->assertRedirect(route('dashboard.vendors.index'));

        $this->assertDatabaseMissing('permission_user', [
            'user_id'       => $vendorUser->id,
            'permission_id' => $storePermissionId,
        ]);
    }

    public function test_admin_assigns_store_permission_when_creating_a_vendor()
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'user')->post(route('dashboard.vendors.store'), [
            'name'           => 'New Store',
            'email'          => 'new-store-' . uniqid() . '@test.local',
            'password'       => 'secret123',
            'phone'          => '01012345678',
            'description'    => 'New store description',
            'status'         => Vendor::STATUS_ACTIVE,
            'can_edit_store' => '1',
        ])->assertRedirect(route('dashboard.vendors.index'));

        $vendor = Vendor::where('name', 'New Store')->firstOrFail();

        $this->assertDatabaseHas('permission_user', [
            'user_id'       => $vendor->user_id,
            'permission_id' => Permission::where('name', 'update-store')->value('id'),
        ]);
        $this->assertDatabaseHas('permission_user', [
            'user_id'       => $vendor->user_id,
            'permission_id' => Permission::where('name', 'read-products')->value('id'),
        ]);
    }

    public function test_vendor_with_only_phone_permission_can_edit_phone_only()
    {
        $this->putLogoFile('phone-only-logo.png');
        [$user, $vendor] = $this->makeVendor(
            ['logo' => 'phone-only-logo.png', 'description' => 'Original description'],
            ['read-products', 'update-store-phone']
        );

        $form = $this->actingAs($user, 'user')->get(route('dashboard.store.edit'));
        $form->assertOk();
        $form->assertSee('name="phone"', false);
        $form->assertDontSee('name="description"', false);
        $form->assertDontSee('name="logo"', false);
        $form->assertDontSee('name="remove_logo"', false);

        $response = $this->actingAs($user, 'user')->post(route('dashboard.store.update'), [
            'phone'       => '01111111111',
            'description' => 'Hacked description',
            'remove_logo' => '1',
            'logo'        => UploadedFile::fake()->image('hacked.jpg', 100, 100),
        ]);

        $response->assertRedirect(route('dashboard.store.edit'));
        $vendor->refresh();

        $this->assertSame('01111111111', $vendor->phone);
        $this->assertSame('Original description', $vendor->description);
        $this->assertSame('phone-only-logo.png', $vendor->logo);
        $this->assertFileExists(public_path('uploads/vendors/phone-only-logo.png'));
    }

    public function test_vendor_with_only_logo_permission_can_edit_logo_only()
    {
        [$user, $vendor] = $this->makeVendor(
            ['logo' => null, 'phone' => '01000000000', 'description' => 'Original description'],
            ['read-products', 'update-store-logo']
        );

        $form = $this->actingAs($user, 'user')->get(route('dashboard.store.edit'));
        $form->assertOk();
        $form->assertSee('name="logo"', false);
        $form->assertDontSee('name="phone"', false);
        $form->assertDontSee('name="description"', false);

        $response = $this->actingAs($user, 'user')->post(route('dashboard.store.update'), [
            'phone'       => '01999999999',
            'description' => 'Hacked description',
            'logo'        => UploadedFile::fake()->image('logo-only.jpg', 100, 100),
        ]);

        $response->assertRedirect(route('dashboard.store.edit'));
        $vendor->refresh();
        $this->filesToClean[] = public_path('uploads/vendors/' . $vendor->logo);

        $this->assertNotNull($vendor->logo);
        $this->assertSame('01000000000', $vendor->phone);
        $this->assertSame('Original description', $vendor->description);
        $this->assertFileExists(public_path('uploads/vendors/' . $vendor->logo));
    }

    public function test_vendor_with_only_description_permission_can_edit_description_only()
    {
        [$user, $vendor] = $this->makeVendor(
            ['logo' => null, 'phone' => '01000000000', 'description' => 'Original description'],
            ['read-products', 'update-store-description']
        );

        $form = $this->actingAs($user, 'user')->get(route('dashboard.store.edit'));
        $form->assertOk();
        $form->assertSee('name="description"', false);
        $form->assertDontSee('name="phone"', false);
        $form->assertDontSee('name="logo"', false);

        $response = $this->actingAs($user, 'user')->post(route('dashboard.store.update'), [
            'phone'       => '01999999999',
            'description' => 'Updated description',
        ]);

        $response->assertRedirect(route('dashboard.store.edit'));
        $vendor->refresh();

        $this->assertSame('Updated description', $vendor->description);
        $this->assertSame('01000000000', $vendor->phone);
        $this->assertNull($vendor->logo);
    }

    public function test_any_single_store_permission_shows_dashboard_and_sidebar_link()
    {
        [$user] = $this->makeVendor([], ['read-products', 'update-store-phone']);

        $dashboard = $this->actingAs($user, 'user')->get(route('dashboard.home'));
        $dashboard->assertOk();
        $dashboard->assertSee(route('dashboard.store.edit'), false);
        $dashboard->assertSee(trans('admin.Edit store'));

        $this->actingAs($user, 'user')
            ->get(route('dashboard.store.edit'))
            ->assertOk();
    }

    public function test_admin_can_assign_individual_store_permissions_and_all_option()
    {
        $admin = $this->makeAdmin();
        [$vendorUser, $vendor] = $this->makeVendor([], ['read-products']);

        $basePayload = [
            'name'        => $vendor->name,
            'email'       => $vendorUser->email,
            'password'    => '',
            'phone'       => $vendor->phone,
            'description' => $vendor->description,
            'status'      => Vendor::STATUS_ACTIVE,
        ];

        // Grant only the phone section.
        $this->actingAs($admin, 'user')
            ->post(route('dashboard.vendors.update', $vendor->id), array_merge($basePayload, [
                'can_edit_store_phone' => '1',
            ]))
            ->assertRedirect(route('dashboard.vendors.index'));

        $freshUser = $vendorUser->fresh();
        $this->assertTrue($freshUser->has_permission('update-store-phone'));
        $this->assertFalse($freshUser->has_permission('update-store'));
        $this->assertFalse($freshUser->has_permission('update-store-logo'));
        $this->assertFalse($freshUser->has_permission('update-store-description'));

        $form = $this->actingAs($admin, 'user')->get(route('dashboard.vendors.edit', $vendor->id));
        $form->assertOk();
        $form->assertSee('name="can_edit_store_phone"', false);
        $form->assertSee('name="can_edit_store_logo"', false);

        // Grant "All" option.
        $this->actingAs($admin, 'user')
            ->post(route('dashboard.vendors.update', $vendor->id), array_merge($basePayload, [
                'can_edit_store' => '1',
            ]))
            ->assertRedirect(route('dashboard.vendors.index'));

        $freshUser = $vendorUser->fresh();
        $this->assertTrue($freshUser->has_permission('update-store'));
        $this->assertTrue($freshUser->has_permission('update-store-logo'));
        $this->assertTrue($freshUser->has_permission('update-store-phone'));
        $this->assertTrue($freshUser->has_permission('update-store-description'));

        // Revoke all; grant logo and description only.
        $this->actingAs($admin, 'user')
            ->post(route('dashboard.vendors.update', $vendor->id), array_merge($basePayload, [
                'can_edit_store_logo'        => '1',
                'can_edit_store_description' => '1',
            ]))
            ->assertRedirect(route('dashboard.vendors.index'));

        $freshUser = $vendorUser->fresh();
        $this->assertFalse($freshUser->has_permission('update-store'));
        $this->assertFalse($freshUser->has_permission('update-store-phone'));
        $this->assertTrue($freshUser->has_permission('update-store-logo'));
        $this->assertTrue($freshUser->has_permission('update-store-description'));
    }

    public function test_admin_grants_individual_store_permission_when_creating_a_vendor()
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'user')->post(route('dashboard.vendors.store'), [
            'name'                  => 'Granular Store',
            'email'                 => 'granular-' . uniqid() . '@test.local',
            'password'              => 'secret123',
            'phone'                 => '01012345678',
            'description'           => 'Granular description',
            'status'                => Vendor::STATUS_ACTIVE,
            'can_edit_store_phone'  => '1',
        ])->assertRedirect(route('dashboard.vendors.index'));

        $vendor = Vendor::where('name', 'Granular Store')->firstOrFail();
        $createdUser = $vendor->user;

        $this->assertTrue($createdUser->has_permission('update-store-phone'));
        $this->assertFalse($createdUser->has_permission('update-store'));
        $this->assertFalse($createdUser->has_permission('update-store-logo'));
        $this->assertFalse($createdUser->has_permission('update-store-description'));
    }

    public function test_vendor_form_has_select_all_for_product_and_store_permissions()
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'user')->get(route('dashboard.vendors.create'));

        $response->assertOk();
        $response->assertSee('id="select-all-product-permissions"', false);
        $response->assertSee('id="select-all-store-permissions"', false);
        $response->assertSee(trans('admin.Select all'));
        $response->assertSee('name="can_create_products"', false);
        $response->assertSee('name="can_edit_products"', false);
        $response->assertSee('name="can_delete_products"', false);
        $response->assertSee('name="can_edit_store"', false);
    }

    public function test_non_vendor_cannot_access_store_profile_pages()
    {
        $admin = $this->makeAdmin();
        $this->makeVendor();

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.store.edit'))
            ->assertForbidden();

        $this->actingAs($admin, 'user')
            ->post(route('dashboard.store.update'), ['phone' => '01000000000'])
            ->assertForbidden();
    }

    public function test_vendor_dashboard_and_sidebar_link_to_store_profile()
    {
        [$user] = $this->makeVendor();

        $response = $this->actingAs($user, 'user')->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertSee(route('dashboard.store.edit'), false);
        $response->assertSee(trans('admin.Edit store'));
    }

    public function test_vendor_sees_store_profile_form_prefilled()
    {
        [$user, $vendor] = $this->makeVendor([
            'phone'       => '01234567890',
            'description' => 'My current store description',
        ]);

        $response = $this->actingAs($user, 'user')->get(route('dashboard.store.edit'));

        $response->assertOk();
        $response->assertSee('value="01234567890"', false);
        $response->assertSee('My current store description');
        $response->assertSee(route('dashboard.store.update'), false);
        $response->assertSee($vendor->name);
    }
}
