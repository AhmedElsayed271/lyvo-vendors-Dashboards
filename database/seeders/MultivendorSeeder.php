<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MultivendorSeeder extends Seeder
{
    /**
     * Seed vendors with their login accounts, product permissions and products.
     *
     * @return void
     */
    public function run()
    {
        $admins = User::where('super', 1)->pluck('id')->all();

        $vendors = [
            [
                'name'       => 'Nour Electronics',
                'email'      => 'nour@vendor.test',
                'phone'      => '01000000001',
                'status'     => Vendor::STATUS_ACTIVE,
                'permissions'=> ['read-products', 'create-products', 'update-products', 'delete-products'],
            ],
            [
                'name'       => 'Cairo Home',
                'email'      => 'cairo@vendor.test',
                'phone'      => '01000000002',
                'status'     => Vendor::STATUS_ACTIVE,
                'permissions'=> ['read-products', 'create-products'],
            ],
            [
                'name'       => 'Nile Fashion',
                'email'      => 'nile@vendor.test',
                'phone'      => '01000000003',
                'status'     => Vendor::STATUS_ACTIVE,
                'permissions'=> ['read-products', 'update-products'],
            ],
            [
                'name'       => 'Delta Books',
                'email'      => 'delta@vendor.test',
                'phone'      => '01000000004',
                'status'     => Vendor::STATUS_ACTIVE,
                'permissions'=> ['read-products'],
            ],
            [
                'name'       => 'Suspended Store',
                'email'      => 'suspended@vendor.test',
                'phone'      => '01000000005',
                'status'     => Vendor::STATUS_SUSPENDED,
                'permissions'=> ['read-products'],
            ],
        ];

        foreach ($vendors as $index => $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'     => $data['name'],
                    'username' => $data['email'],
                    'password' => Hash::make('password'),
                ]
            );

            $vendor = Vendor::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'name'        => $data['name'],
                    'phone'       => $data['phone'],
                    'description' => $data['name'] . ' vendor account.',
                    'status'      => $data['status'],
                ]
            );

            $permissions = Permission::whereIn('name', $data['permissions'])->pluck('name')->all();
            $user->syncPermissions($permissions);

            for ($i = 1; $i <= 8; $i++) {
                Product::firstOrCreate(
                    [
                        'vendor_id' => $vendor->id,
                        'title'     => $data['name'] . ' Product ' . $i,
                    ],
                    [
                        'description' => 'Sample product number ' . $i . ' for ' . $data['name'] . '.',
                        'price'       => number_format(50 + ($index * 20) + ($i * 7.5), 2, '.', ''),
                        'quantity'    => $i % 4 === 0 ? 0 : ($i % 3 === 0 ? 3 : 20),
                        'created_by'  => $admins ? $admins[0] : null,
                    ]
                );
            }
        }
    }
}
