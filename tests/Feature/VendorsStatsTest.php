<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VendorsStatsTest extends TestCase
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

    private function makeVendor(array $attributes = [])
    {
        $this->ensurePermissions();

        $suffix = uniqid();

        $user = User::create([
            'name'     => 'Vendor User ' . $suffix,
            'username' => 'vendor' . $suffix . '@test.local',
            'email'    => 'vendor' . $suffix . '@test.local',
            'password' => Hash::make('password'),
        ]);

        return Vendor::create(array_merge([
            'user_id'  => $user->id,
            'name'     => 'Vendor ' . $suffix,
            'phone'    => '01000000000',
            'status'   => Vendor::STATUS_ACTIVE,
        ], $attributes));
    }

    private function dataTableColumns()
    {
        $columns = [];

        foreach (['id', 'code', 'name', 'phone', 'status', 'products_count', 'created_at', 'action'] as $name) {
            $columns[] = [
                'data'       => $name,
                'name'       => $name,
                'searchable' => 'true',
                'orderable'  => 'true',
                'search'     => ['value' => '', 'regex' => 'false'],
            ];
        }

        return $columns;
    }

    private function fetchTable(User $admin, array $filters = [])
    {
        return $this->actingAs($admin, 'user')
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('dashboard.vendors.index', array_merge([
                'draw'    => 1,
                'start'   => 0,
                'length'  => 50,
                'columns' => $this->dataTableColumns(),
                'search'  => ['value' => '', 'regex' => 'false'],
            ], $filters)));
    }

    public function test_vendors_index_shows_accurate_stats_and_filter_links()
    {
        $admin = $this->makeAdmin();

        $this->makeVendor(['name' => 'Active Phone', 'phone' => '01011111111', 'status' => Vendor::STATUS_ACTIVE]);
        $this->makeVendor(['name' => 'Active No Phone', 'phone' => null, 'status' => Vendor::STATUS_ACTIVE]);
        $this->makeVendor(['name' => 'Active Blank Phone', 'phone' => '   ', 'status' => Vendor::STATUS_ACTIVE]);
        $this->makeVendor(['name' => 'Hidden Phone', 'phone' => '01022222222', 'status' => Vendor::STATUS_SUSPENDED]);
        $this->makeVendor(['name' => 'Hidden Empty Phone', 'phone' => '', 'status' => Vendor::STATUS_SUSPENDED]);

        $response = $this->actingAs($admin, 'user')->get(route('dashboard.vendors.index'));

        $response->assertOk();
        $response->assertViewHas('stats', [
            'total'      => 5,
            'visible'    => 3,
            'hidden'     => 2,
            'with_phone' => 2,
        ]);

        $response->assertSee(trans('admin.Vendors'));
        $response->assertSee(trans('admin.Visible'));
        $response->assertSee(trans('admin.Hidden'));
        $response->assertSee(trans('admin.With phone'));

        $response->assertSee(route('dashboard.vendors.index'), false);
        $response->assertSee(route('dashboard.vendors.index', ['status' => 'active']), false);
        $response->assertSee(route('dashboard.vendors.index', ['status' => 'suspended']), false);
        $response->assertSee(route('dashboard.vendors.index', ['has_phone' => 1]), false);
    }

    public function test_vendors_datatable_filters_by_status_and_has_phone()
    {
        $admin = $this->makeAdmin();

        $this->makeVendor(['name' => 'Active Phone', 'phone' => '01011111111', 'status' => Vendor::STATUS_ACTIVE]);
        $this->makeVendor(['name' => 'Active No Phone', 'phone' => null, 'status' => Vendor::STATUS_ACTIVE]);
        $this->makeVendor(['name' => 'Active Blank Phone', 'phone' => '   ', 'status' => Vendor::STATUS_ACTIVE]);
        $this->makeVendor(['name' => 'Hidden Phone', 'phone' => '01022222222', 'status' => Vendor::STATUS_SUSPENDED]);
        $this->makeVendor(['name' => 'Hidden Empty Phone', 'phone' => '', 'status' => Vendor::STATUS_SUSPENDED]);

        $names = function ($response) {
            return collect($response->json('data'))->pluck('name')->sort()->values()->all();
        };

        $visible = $this->fetchTable($admin, ['status' => 'active']);
        $visible->assertOk();
        $this->assertSame(['Active Blank Phone', 'Active No Phone', 'Active Phone'], $names($visible));

        $hidden = $this->fetchTable($admin, ['status' => 'suspended']);
        $hidden->assertOk();
        $this->assertSame(['Hidden Empty Phone', 'Hidden Phone'], $names($hidden));

        $withPhone = $this->fetchTable($admin, ['has_phone' => '1']);
        $withPhone->assertOk();
        $this->assertSame(['Active Phone', 'Hidden Phone'], $names($withPhone));

        $withoutPhone = $this->fetchTable($admin, ['has_phone' => '0']);
        $withoutPhone->assertOk();
        $this->assertSame(['Active Blank Phone', 'Active No Phone', 'Hidden Empty Phone'], $names($withoutPhone));

        $combined = $this->fetchTable($admin, ['status' => 'active', 'has_phone' => '0']);
        $combined->assertOk();
        $this->assertSame(['Active Blank Phone', 'Active No Phone'], $names($combined));
    }

    public function test_vendors_index_wires_phone_filter_and_query_params_into_the_table()
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'user')
            ->get(route('dashboard.vendors.index', ['status' => 'suspended', 'has_phone' => 1]));

        $response->assertOk();
        $response->assertSee("d.has_phone = \$('#has_phone').val();", false);
        $response->assertSee("query.get('status')", false);
        $response->assertSee("query.get('has_phone')", false);
        $response->assertSee("'#code, #name, #phone, #status, #has_phone'", false);
    }
}
