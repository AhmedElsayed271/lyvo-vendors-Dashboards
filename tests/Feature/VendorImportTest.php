<?php

namespace Tests\Feature;

use App\Models\Activity_log;
use App\Models\Permission;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VendorImportTest extends TestCase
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
        foreach (['vendors', 'products'] as $module) {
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

    private function makeVendor(array $attributes = [], $password = 'password')
    {
        $this->ensurePermissions();

        $suffix = uniqid();

        $user = User::create([
            'name'     => 'Vendor User ' . $suffix,
            'username' => 'vendor' . $suffix . '@test.local',
            'email'    => 'vendor' . $suffix . '@test.local',
            'password' => Hash::make($password),
        ]);

        $vendor = Vendor::create(array_merge([
            'user_id' => $user->id,
            'name'    => 'Vendor ' . $suffix,
            'phone'   => '01000000000',
            'status'  => Vendor::STATUS_ACTIVE,
        ], $attributes));

        return [$user, $vendor];
    }

    private function makeStaffWithPermissions(array $permissions)
    {
        $this->ensurePermissions();

        $suffix = uniqid();

        $user = User::create([
            'name'     => 'Staff ' . $suffix,
            'username' => 'staff' . $suffix,
            'email'    => 'staff' . $suffix . '@test.local',
            'password' => Hash::make('password'),
        ]);

        $user->syncPermissions($permissions);

        return $user;
    }

    public function test_vendor_codes_start_at_1001_and_are_sequential()
    {
        [$user1, $vendor1] = $this->makeVendor();
        [$user2, $vendor2] = $this->makeVendor();
        [$user3, $vendor3] = $this->makeVendor();

        $this->assertSame('1001', $vendor1->code);
        $this->assertSame('1002', $vendor2->code);
        $this->assertSame('1003', $vendor3->code);
        $this->assertSame('1004', Vendor::nextCode());
    }

    public function test_preview_reports_actions_without_writing_to_database()
    {
        $admin = $this->makeAdmin();
        [$existingUser, $existingVendor] = $this->makeVendor([
            'name' => 'Existing Vendor',
        ]);

        $response = $this->actingAs($admin, 'user')
            ->postJson(route('dashboard.vendors.import.preview'), [
                'rows' => [
                    [
                        'vendorid'   => 20,
                        'vendorname' => 'New Vendor',
                        'phone'      => '01011111111',
                        'email'      => 'newvendor@gmail.com',
                        'address'    => 'Cairo',
                        'Is_visible' => 1,
                    ],
                    [
                        'vendorid'   => 21,
                        'vendorname' => 'Existing Vendor Updated',
                        'phone'      => '01022222222',
                        'email'      => $existingUser->email,
                        'address'    => 'Alexandria',
                        'Is_visible' => 1,
                    ],
                    [
                        'vendorid'   => 22,
                        'vendorname' => '',
                        'phone'      => '',
                        'email'      => 'missing@name.com',
                        'address'    => '',
                        'Is_visible' => 1,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJson([
                'status' => 'success',
                'total'  => 3,
                'create' => 1,
                'update' => 1,
                'failed' => 1,
            ]);

        $previewRows = $response->json('rows');
        $this->assertSame('1002', $previewRows[0]['code']);
        $this->assertSame('create', $previewRows[0]['action']);
        $this->assertSame($existingVendor->code, $previewRows[1]['code']);
        $this->assertSame('update', $previewRows[1]['action']);
        $this->assertSame('error', $previewRows[2]['action']);

        // Nothing was written by the preview.
        $this->assertSame(0, User::where('email', 'newvendor@gmail.com')->count());
        $this->assertDatabaseMissing('vendors', ['name' => 'New Vendor']);
        $this->assertDatabaseHas('vendors', ['id' => $existingVendor->id, 'name' => 'Existing Vendor']);
    }

    public function test_import_creates_vendors_with_sequential_codes_and_random_passwords()
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'user')
            ->postJson(route('dashboard.vendors.import.store'), [
                'rows' => [
                    [
                        'vendorid'   => 13,
                        'vendorname' => 'Auto Best',
                        'phone'      => '01282108040',
                        'email'      => 'Auto_Best@yahoo.com',
                        'address'    => 'Cairo',
                        'Is_visible' => 1,
                    ],
                    [
                        'vendorid'   => 14,
                        'vendorname' => 'Invalid Email Vendor',
                        'phone'      => '01000000000',
                        'email'      => 'No Email Here',
                        'address'    => 'Giza',
                        'Is_visible' => 1,
                    ],
                    [
                        'vendorid'   => 15,
                        'vendorname' => 'Suspended Vendor',
                        'phone'      => '01111111111',
                        'email'      => 'suspended.vendor@gmail.com',
                        'address'    => 'Alexandria',
                        'Is_visible' => 0,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJson([
                'status'  => 'success',
                'total'   => 3,
                'created' => 3,
                'updated' => 0,
                'failed'  => 0,
            ]);

        $credentials = $response->json('credentials');
        $this->assertCount(3, $credentials);
        $this->assertSame(['1001', '1002', '1003'], array_column($credentials, 'code'));

        $vendor1 = Vendor::where('name', 'Auto Best')->firstOrFail();
        $this->assertSame('1001', $vendor1->code);
        $this->assertSame('Cairo', $vendor1->description);
        $this->assertSame(Vendor::STATUS_ACTIVE, $vendor1->status);

        $user1 = $vendor1->user;
        $this->assertSame('auto_best@yahoo.com', $user1->email);
        $this->assertSame('auto_best@yahoo.com', $user1->username);
        $this->assertTrue(Hash::check($credentials[0]['password'], $user1->password));
        $this->assertNotSame($credentials[0]['password'], $credentials[1]['password']);
        $this->assertContains('read-products', $user1->permissions()->pluck('name')->all());

        // Invalid emails stay null and the vendor can log in with the raw username.
        $vendor2 = Vendor::where('name', 'Invalid Email Vendor')->firstOrFail();
        $this->assertNull($vendor2->user->email);
        $this->assertSame('No Email Here', $vendor2->user->username);
        $this->assertTrue(Hash::check($credentials[1]['password'], $vendor2->user->password));
        $this->assertCount(1, $response->json('warnings'));

        // Is_visible = 0 imports as suspended.
        $vendor3 = Vendor::where('name', 'Suspended Vendor')->firstOrFail();
        $this->assertSame(Vendor::STATUS_SUSPENDED, $vendor3->status);

        $this->assertSame(3, Activity_log::where('subject_type', 'App\Models\Vendor')->count());
    }

    public function test_import_updates_existing_vendor_matched_by_email_and_keeps_code_and_password()
    {
        $admin = $this->makeAdmin();
        [$existingUser, $existingVendor] = $this->makeVendor([
            'name'    => 'Old Name',
            'phone'   => '01011111111',
            'status'  => Vendor::STATUS_ACTIVE,
        ], 'old-password');

        $existingCode = $existingVendor->code;
        $oldHash = $existingUser->password;

        $response = $this->actingAs($admin, 'user')
            ->postJson(route('dashboard.vendors.import.store'), [
                'rows' => [
                    [
                        'vendorid'   => 1,
                        'vendorname' => 'Updated Name',
                        'phone'      => '01099999999',
                        'email'      => $existingUser->email,
                        'address'    => 'New Address',
                        'Is_visible' => 1,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJson([
                'created' => 0,
                'updated' => 1,
                'failed'  => 0,
            ]);

        $this->assertCount(0, $response->json('credentials'));

        $existingVendor->refresh();
        $existingUser->refresh();

        $this->assertSame($existingCode, $existingVendor->code);
        $this->assertSame('Updated Name', $existingVendor->name);
        $this->assertSame('01099999999', $existingVendor->phone);
        $this->assertSame('New Address', $existingVendor->description);
        $this->assertSame('Updated Name', $existingUser->name);
        $this->assertSame($oldHash, $existingUser->password);
        $this->assertSame(1, Vendor::count());
    }

    public function test_import_requires_update_permission_to_update_existing_vendors()
    {
        $staff = $this->makeStaffWithPermissions(['read-vendors', 'create-vendors']);
        [$existingUser, $existingVendor] = $this->makeVendor(['name' => 'Existing Name']);

        $response = $this->actingAs($staff, 'user')
            ->postJson(route('dashboard.vendors.import.store'), [
                'rows' => [
                    [
                        'vendorname' => 'Changed Name',
                        'email'      => $existingUser->email,
                        'phone'      => '01000000000',
                        'Is_visible' => 1,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJson([
                'created' => 0,
                'updated' => 0,
                'failed'  => 1,
            ]);

        $this->assertSame('Existing Name', $existingVendor->fresh()->name);
    }

    public function test_import_does_not_hijack_a_non_vendor_account_with_the_same_email()
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'user')
            ->postJson(route('dashboard.vendors.import.store'), [
                'rows' => [
                    [
                        'vendorname' => 'Collision Vendor',
                        'email'      => $admin->email,
                        'phone'      => '01000000000',
                        'Is_visible' => 1,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJson([
                'created' => 0,
                'updated' => 0,
                'failed'  => 1,
            ]);

        $this->assertNull($admin->fresh()->vendor);
        $this->assertDatabaseMissing('vendors', ['name' => 'Collision Vendor']);
    }

    public function test_vendor_code_is_shown_and_searchable_in_the_vendors_list_and_edit_page()
    {
        $admin = $this->makeAdmin();
        [, $vendor1] = $this->makeVendor(['name' => 'First Vendor']);
        [, $vendor2] = $this->makeVendor(['name' => 'Second Vendor']);

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.vendors.index'))
            ->assertOk()
            ->assertSee('name="code"', false)
            ->assertSee("data: 'code'", false);

        $columns = [
            ['data' => 'id', 'name' => 'id', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'code', 'name' => 'code', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'phone', 'name' => 'phone', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'status', 'name' => 'status', 'searchable' => 'false', 'orderable' => 'false', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'products_count', 'name' => 'products_count', 'searchable' => 'false', 'orderable' => 'false', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'created_at', 'name' => 'created_at', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'action', 'name' => 'action', 'searchable' => 'false', 'orderable' => 'false', 'search' => ['value' => '', 'regex' => 'false']],
        ];

        $response = $this->actingAs($admin, 'user')
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('dashboard.vendors.index', [
                'draw'    => 1,
                'start'   => 0,
                'length'  => 10,
                'code'    => $vendor2->code,
                'columns' => $columns,
                'search'  => ['value' => '', 'regex' => 'false'],
            ]));

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('Second Vendor', $data[0]['name']);
        $this->assertSame($vendor2->code, $data[0]['code']);

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.vendors.edit', $vendor1->id))
            ->assertOk()
            ->assertSee($vendor1->code);
    }

    public function test_import_page_and_template_are_available()
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.vendors.import'))
            ->assertOk()
            ->assertSee(trans('admin.Import Vendors'));

        $response = $this->actingAs($admin, 'user')
            ->get(route('dashboard.vendors.import.template'));

        $response->assertOk()
            ->assertDownload('vendors_import_template.xlsx');

        $tmp = tempnam(sys_get_temp_dir(), 'vtpl_');
        file_put_contents($tmp, $response->getContent());

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        foreach (['vendorid', 'vendorname', 'phone', 'email', 'address', 'Is_visible', 'Is_in_filter', 'timestamp'] as $header) {
            $this->assertStringContainsString($header, $sheet);
        }
    }

    public function test_vendors_can_be_exported_as_xlsx_using_the_import_template_columns()
    {
        $admin = $this->makeAdmin();
        [$user1, $vendor1] = $this->makeVendor(['name' => 'Alpha Store', 'phone' => '01011111111', 'description' => 'Cairo'], 'password');
        [$user2, $vendor2] = $this->makeVendor(['name' => 'Beta Store', 'phone' => '01022222222', 'status' => Vendor::STATUS_SUSPENDED], 'password');

        $user1->email = 'alpha@store.test';
        $user1->username = 'alpha@store.test';
        $user1->save();

        $user2->email = null;
        $user2->username = 'beta-login';
        $user2->save();

        $response = $this->actingAs($admin, 'user')
            ->get(route('dashboard.vendors.export'));

        $response->assertOk()
            ->assertDownload('vendors_export.xlsx');

        $tmp = tempnam(sys_get_temp_dir(), 'vexp_');
        file_put_contents($tmp, $response->getContent());

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmp) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        foreach (['vendorid', 'vendorname', 'phone', 'email', 'address', 'Is_visible', 'Is_in_filter', 'timestamp'] as $header) {
            $this->assertStringContainsString($header, $sheet);
        }

        foreach ([
            $vendor1->code, 'Alpha Store', '01011111111', 'alpha@store.test', 'Cairo',
            $vendor2->code, 'Beta Store', '01022222222', 'beta-login',
        ] as $value) {
            $this->assertStringContainsString($value, $sheet);
        }
    }

    public function test_vendors_index_has_export_button()
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.vendors.index'))
            ->assertOk()
            ->assertSee(route('dashboard.vendors.export'));
    }
}
