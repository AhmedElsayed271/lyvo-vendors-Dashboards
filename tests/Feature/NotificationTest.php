<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use App\Notifications\ProductActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationTest extends TestCase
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

    private function makeVendor(array $permissions = ['read-products', 'create-products', 'update-products'])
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
            'sku'         => 'SKU-' . strtoupper(uniqid()),
            'title'       => 'Product ' . uniqid(),
            'description' => 'A product description',
            'price'       => 99.99,
            'quantity'    => 10,
        ], $attributes));
    }

    public function test_vendor_product_creation_notifies_admins()
    {
        Storage::fake('public');

        $admin = $this->makeAdmin();
        [$vendorUser, $vendor] = $this->makeVendor(['read-products', 'create-products']);

        $this->actingAs($vendorUser, 'user')
            ->post(route('dashboard.products.store'), [
                'sku'      => 'NOTIFY-001',
                'title'    => 'Notified product',
                'price'    => 12,
                'quantity' => 4,
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(0, $vendorUser->notifications()->count());

        $data = $admin->notifications()->first()->data;

        $this->assertSame('created', $data['action']);
        $this->assertSame('Notified product', $data['product_title']);
        $this->assertSame('NOTIFY-001', $data['sku']);
        $this->assertSame($vendor->name, $data['vendor_name']);
        $this->assertSame(1, $admin->unreadNotifications()->count());
    }

    public function test_admin_product_creation_does_not_notify()
    {
        $actor = $this->makeAdmin();
        $otherAdmin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();

        $this->actingAs($actor, 'user')
            ->post(route('dashboard.products.store'), [
                'sku'       => 'ADMIN-001',
                'title'     => 'Admin product',
                'price'     => 12,
                'quantity'  => 4,
                'vendor_id' => $vendor->id,
            ])
            ->assertRedirect(route('dashboard.products.index'));

        $this->assertSame(0, $actor->notifications()->count());
        $this->assertSame(0, $otherAdmin->notifications()->count());
    }

    public function test_vendor_important_update_notifies_admins_once()
    {
        Storage::fake('public');

        $admin = $this->makeAdmin();
        [$vendorUser, $vendor] = $this->makeVendor();
        $product = $this->makeProduct($vendor, [
            'sku'      => 'UPDATE-001',
            'title'    => 'Updated product',
            'price'    => 20,
            'quantity' => 5,
        ]);

        $payload = [
            'sku'         => 'UPDATE-001',
            'title'       => 'Updated product',
            'description' => 'A product description',
            'price'       => 25,
            'quantity'    => 5,
        ];

        $this->actingAs($vendorUser, 'user')
            ->post(route('dashboard.products.update', $product->id), $payload)
            ->assertRedirect(route('dashboard.products.index'));

        $this->assertSame(1, $admin->notifications()->count());

        $data = $admin->notifications()->first()->data;

        $this->assertSame('updated', $data['action']);
        $this->assertSame(['price'], $data['changes']);

        // Saving the same values again must not create another notification.
        $this->actingAs($vendorUser, 'user')
            ->post(route('dashboard.products.update', $product->id), $payload)
            ->assertRedirect(route('dashboard.products.index'));

        $this->assertSame(1, $admin->notifications()->count());
    }

    public function test_vendor_import_sends_a_single_summary_notification()
    {
        $admin = $this->makeAdmin();
        [$vendorUser, $vendor] = $this->makeVendor([
            'read-products',
            'create-products',
            'update-products',
        ]);

        $this->actingAs($vendorUser, 'user')
            ->postJson(route('dashboard.products.import.store'), [
                'rows' => [
                    [
                        'sku'      => 'IMPORT-001',
                        'title'    => 'Imported one',
                        'price'    => 10,
                        'quantity' => 1,
                    ],
                    [
                        'sku'      => 'IMPORT-002',
                        'title'    => 'Imported two',
                        'price'    => 20,
                        'quantity' => 2,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJson([
                'created' => 2,
                'failed'  => 0,
            ]);

        $this->assertSame(1, $admin->notifications()->count());

        $data = $admin->notifications()->first()->data;

        $this->assertSame('imported', $data['action']);
        $this->assertSame(2, $data['count']);
        $this->assertSame($vendor->id, $data['vendor_id']);
    }

    public function test_user_can_read_notifications_and_mark_all_as_read()
    {
        $admin = $this->makeAdmin();
        [, $vendor] = $this->makeVendor();
        $product = $this->makeProduct($vendor);

        $admin->notify(new ProductActivityNotification([
            'action'        => 'created',
            'product_id'    => $product->id,
            'product_title' => $product->title,
            'vendor_name'   => $vendor->name,
        ]));

        $notification = $admin->notifications()->first();

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.notifications.read', $notification->id))
            ->assertRedirect(route('dashboard.products.show', $product->id));

        $this->assertNotNull($notification->fresh()->read_at);

        $admin->notify(new ProductActivityNotification([
            'action'      => 'imported',
            'vendor_id'   => $vendor->id,
            'vendor_name' => $vendor->name,
            'count'       => 3,
        ]));

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.notifications.feed'))
            ->assertOk()
            ->assertJson(['unread' => 1]);

        $this->actingAs($admin, 'user')
            ->from(route('dashboard.notifications.index'))
            ->post(route('dashboard.notifications.readAll'))
            ->assertRedirect(route('dashboard.notifications.index'));

        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_user_cannot_read_another_users_notification()
    {
        $owner = $this->makeAdmin();
        $intruder = $this->makeAdmin();

        $owner->notify(new ProductActivityNotification([
            'action' => 'imported',
            'count'  => 1,
        ]));

        $notification = $owner->notifications()->first();

        $this->actingAs($intruder, 'user')
            ->get(route('dashboard.notifications.read', $notification->id))
            ->assertStatus(404);
    }

    public function test_notifications_page_is_available()
    {
        $admin = $this->makeAdmin();

        $admin->notify(new ProductActivityNotification([
            'action'      => 'imported',
            'vendor_name' => 'Test vendor',
            'count'       => 2,
        ]));

        $this->actingAs($admin, 'user')
            ->get(route('dashboard.notifications.index'))
            ->assertOk()
            ->assertSee(trans('admin.Notifications'));
    }
}
