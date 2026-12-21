<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RolePermissionsFormTest extends TestCase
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

    private function makeAdmin(): User
    {
        return User::create([
            'name'     => 'Admin',
            'username' => 'admin' . uniqid(),
            'email'    => 'admin' . uniqid() . '@test.local',
            'password' => Hash::make('password'),
            'super'    => 1,
        ]);
    }

    public function test_role_form_has_select_all_for_each_permission_group_and_globally()
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin, 'user')->get(route('dashboard.roles.create'));

        $response->assertOk();
        $response->assertSee('id="select-all-permissions"', false);
        $response->assertSee(trans('admin.Select all permissions'));
        $response->assertSee(trans('admin.Select all'));

        foreach (array_keys(config('global.roles')) as $group) {
            $response->assertSee('id="select-all-' . $group . '"', false);
            $response->assertSee('data-permission-group="' . $group . '"', false);
        }
    }

    public function test_role_edit_form_keeps_saved_permissions_checked()
    {
        $admin = $this->makeAdmin();

        Permission::firstOrCreate(
            ['name' => 'read-users'],
            ['display_name' => 'read users', 'description' => 'read users']
        );

        $role = Role::create([
            'name'         => 'editor',
            'display_name' => 'Editor',
            'description'  => 'Editor role',
        ]);

        $role->permissions()->attach(Permission::where('name', 'read-users')->value('id'));

        $response = $this->actingAs($admin, 'user')->get(route('dashboard.roles.edit', $role->id));

        $response->assertOk();
        $response->assertSee('id="read-users" name="permissions[]" value="read-users" checked', false);
        $response->assertSee('id="select-all-users"', false);
    }

    public function test_role_form_restores_old_permissions_after_validation_error()
    {
        $admin = $this->makeAdmin();

        Permission::firstOrCreate(
            ['name' => 'read-users'],
            ['display_name' => 'read users', 'description' => 'read users']
        );

        $this->actingAs($admin, 'user')
            ->from(route('dashboard.roles.create'))
            ->post(route('dashboard.roles.store'), [
                'name'        => '',
                'description' => '',
                'permissions' => ['read-users'],
            ])
            ->assertSessionHasErrors(['name', 'description']);

        $response = $this->actingAs($admin, 'user')->get(route('dashboard.roles.create'));

        $response->assertOk();
        $response->assertSee('id="read-users" name="permissions[]" value="read-users" checked', false);
    }
}
