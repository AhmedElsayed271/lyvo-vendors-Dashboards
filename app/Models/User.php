<?php

namespace App\Models;

use App\Traits\helper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Laratrust\Traits\LaratrustUserTrait;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Tymon\JWTAuth\Contracts\JWTSubject;


class User extends Authenticatable implements JWTSubject, HasMedia
{
    use LaratrustUserTrait, InteractsWithMedia;
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;
    use helper;
    
    protected $table = 'users';

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Cached permission names for this user instance.
     *
     * @var array<int, string>|null
     */
    private $lyvoPermissionCache = null;

    public const profile_image = 'profile_image';
    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'verified_at' => 'datetime',
    ];

    //relations
    public function Image()
    {
        return $this->morphOne(Image::class, 'imageable');
    }

    public function Activity_logs()
    {
        return $this->morphMany(Activity_log::class, 'causer');
    }

    //
    public function getImage(){
        if($this->getFirstMediaUrl(User::profile_image)){
            return $this->getFirstMediaUrl(User::profile_image);
        } else {
            return asset('uploads/users/default.jpg');
        }
    }

    public function getRole(){
        if(count($this->roles) > 0){
            return $this->roles[0]->name;
        } else {
            return null;
        }
    }

    public function getRoleId(){
        if(count($this->roles) > 0){
            return $this->roles[0]->id;
        } else {
            return null;
        }
    }

    public function getCreatedAtAttribute(){
        return $this->date_format($this->attributes['created_at']);
    }

    public function vendor()
    {
        return $this->hasOne(Vendor::class);
    }

    public function isVendor(){
        return $this->vendor()->exists();
    }

    public function isSuspended(){
        $vendor = $this->vendor;

        return $vendor && $vendor->status === Vendor::STATUS_SUSPENDED;
    }

    /**
     * Whether the user may edit at least one section of the store profile.
     */
    public function canEditStore()
    {
        return $this->has_any_permissions([
            'update-store',
            'update-store-logo',
            'update-store-phone',
            'update-store-description',
        ]);
    }

    public function AllPermissions(){
        $rolePermissions = $this->roles()->with('permissions')->get()
            ->pluck('permissions.*.name')
            ->flatten()
            ->all();

        $directPermissions = $this->permissions()->pluck('name')->all();

        return array_values(array_unique(array_merge($rolePermissions, $directPermissions)));
    }

    /**
     * Permissions for this user instance, cached per object.
     */
    private function permissionNames()
    {
        if ($this->lyvoPermissionCache === null) {
            $this->lyvoPermissionCache = $this->AllPermissions();
        }

        return $this->lyvoPermissionCache;
    }

    public function has_permission($permission){
        if($this->super == 1)
            return true;

        return in_array($permission, $this->permissionNames());
    }

    public function has_any_permissions($permissions){
        if($this->super == 1)
            return true;

        return (bool) array_intersect($this->permissionNames(), $permissions);
    }

    public function has_all_permissions($permissions){
        if($this->super == 1)
            return true;

        return empty(array_diff($permissions, $this->permissionNames()));
    }


    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [
            'type'       => 'user_api'
        ];
    }
}
