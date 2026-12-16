<?php

namespace App\Services;

use App\Models\Image;
use App\Models\User;
use App\Traits\Upload;
use Illuminate\Support\Facades\Hash;

class UsersService
{
    use Upload;
    public function insert($request){
        $user = User::create([
            'username'      => $request->username,
            'name'          => $request->name,
            'password'      => Hash::make($request->password),
        ]);

        $user->roles()->attach([$request->role_id]);

        return $user;
    }

    public function update($user, $request){
        $this->applyProfileFields($user, $request);

        // Roles may only be changed by an admin editing a staff account.
        // Vendor accounts must never receive a role through this path.
        if($request->role_id && !$user->isVendor()){
            $user->roles()->detach([$user->getRoleId()]);
            $user->roles()->attach([$request->role_id]);
        }
    }

    /**
     * Self-service profile update: name, username and password only.
     *
     * Never accepts roles (or any other privileged field) from the request,
     * so a vendor or low-privilege user cannot escalate their own account
     * by adding a role_id to the profile form submission.
     */
    public function updateProfile($user, $request){
        $this->applyProfileFields($user, $request);
    }

    private function applyProfileFields($user, $request){
        if($request->password == NULL){
            $password = $user->password;
        } else{
            $password = Hash::make($request->password);
        }

        $user->username       = $request->username;
        $user->name           = $request->name;
        $user->password       = $password;
        $user->save();

        // Keep the storefront name in sync when a vendor edits their own profile.
        if($user->isVendor() && $user->vendor){
            $user->vendor->update(['name' => $user->name]);
        }
    }

    public function update_user_image($user,$image){
        $user->clearMediaCollection(User::profile_image);
        $user->addMedia($image)->toMediaCollection(User::profile_image);
    }
}