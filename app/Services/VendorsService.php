<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VendorsService
{
    const LOGO_PATH = 'uploads/vendors';

    /**
     * Create the vendor together with its login account and product permissions.
     */
    public function insert($request)
    {
        return DB::transaction(function () use ($request) {
            $logo = $request->hasFile('logo') ? $this->uploadLogo($request->file('logo')) : null;

            $user = User::create([
                'name'     => $request->name,
                'username' => $request->email,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
            ]);

            $vendor = Vendor::create([
                'user_id'     => $user->id,
                'name'        => $request->name,
                'phone'       => $request->phone,
                'logo'        => $logo,
                'description' => $request->description,
                'status'      => $request->status,
            ]);

            $this->syncProductPermissions($user, $request);

            return $vendor;
        });
    }

    /**
     * Update the vendor and its linked login account.
     */
    public function update($vendor, $request)
    {
        return DB::transaction(function () use ($vendor, $request) {
            $user = $vendor->user;

            if ($user) {
                $user->name     = $request->name;
                $user->username = $request->email;
                $user->email    = $request->email;

                if ($request->filled('password')) {
                    $user->password = Hash::make($request->password);
                }

                $user->save();

                $this->syncProductPermissions($user, $request);
            }

            if ($request->hasFile('logo')) {
                $this->deleteLogo($vendor);
                $vendor->logo = $this->uploadLogo($request->file('logo'));
            }

            $vendor->name        = $request->name;
            $vendor->phone       = $request->phone;
            $vendor->description = $request->description;
            $vendor->status      = $request->status;
            $vendor->save();

            return $vendor;
        });
    }

    /**
     * Remove the vendor, its products (cascade) and the linked login account.
     */
    public function destroy($vendor)
    {
        return DB::transaction(function () use ($vendor) {
            $this->deleteLogo($vendor);

            // Remove the product gallery files before the cascade deletes the rows.
            foreach ($vendor->products()->with('images')->get() as $product) {
                foreach ($product->images as $image) {
                    Storage::disk('public')->delete($image->path);
                }
            }

            $user = $vendor->user;

            $vendor->delete();

            if ($user) {
                // Release the unique login identifiers so the email can be used
                // again when a new vendor is created, while keeping the soft-deleted
                // user row for the activity history.
                $user->email = null;
                $user->username = 'deleted-vendor-' . $user->id . '-' . Str::lower(Str::random(8));
                $user->save();

                $user->delete();
            }

            return true;
        });
    }

    /**
     * Replace the vendor's product permissions.
     * read-products is always granted, the rest depend on the admin checkboxes.
     */
    public function syncProductPermissions($user, $request)
    {
        $names = ['read-products'];

        if ($request->boolean('can_create_products')) {
            $names[] = 'create-products';
        }

        if ($request->boolean('can_edit_products')) {
            $names[] = 'update-products';
        }

        if ($request->boolean('can_delete_products')) {
            $names[] = 'delete-products';
        }

        if ($request->boolean('can_edit_store')) {
            // The "All" option grants every store section.
            $names[] = 'update-store';
            $names[] = 'update-store-logo';
            $names[] = 'update-store-phone';
            $names[] = 'update-store-description';
        } else {
            if ($request->boolean('can_edit_store_logo')) {
                $names[] = 'update-store-logo';
            }

            if ($request->boolean('can_edit_store_phone')) {
                $names[] = 'update-store-phone';
            }

            if ($request->boolean('can_edit_store_description')) {
                $names[] = 'update-store-description';
            }
        }

        $names = array_values(array_unique($names));

        $existing = Permission::whereIn('name', $names)->pluck('name')->all();

        $user->syncPermissions($existing);
    }

    public function uploadLogo($file)
    {
        File::ensureDirectoryExists(public_path(self::LOGO_PATH));

        $name = Str::random(20) . time() . '.' . $file->getClientOriginalExtension();

        $file->move(public_path(self::LOGO_PATH), $name);

        return $name;
    }

    public function deleteLogo($vendor)
    {
        if (!$vendor->logo) {
            return;
        }

        $path = public_path(self::LOGO_PATH . '/' . $vendor->logo);

        if (File::exists($path)) {
            File::delete($path);
        }

        $vendor->logo = null;
    }
}
