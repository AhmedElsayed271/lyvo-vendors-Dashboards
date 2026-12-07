<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    use HasFactory;

    protected $table = 'vendors';

    public $guarded = [];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    public static function statuses(){
        return [
            self::STATUS_ACTIVE    => 'active',
            self::STATUS_SUSPENDED => 'suspended',
        ];
    }

    //relations
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    //scopes
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    //helpers
    public function isSuspended()
    {
        return $this->status === self::STATUS_SUSPENDED;
    }

    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function getLogoUrl()
    {
        if (!$this->logo) {
            return null;
        }

        return asset('uploads/vendors/' . $this->logo);
    }

    public function statusBadge()
    {
        if ($this->isActive()) {
            return '<span class="badge badge-success">' . trans('admin.active') . '</span>';
        }

        return '<span class="badge badge-danger">' . trans('admin.suspended') . '</span>';
    }
}
