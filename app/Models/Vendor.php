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

    public const CODE_START = 1001;

    protected static function booted()
    {
        static::creating(function (Vendor $vendor) {
            if (empty($vendor->code)) {
                $vendor->code = static::nextCode();
            }
        });
    }

    /**
     * Next sequential vendor code, starting at 1001.
     */
    public static function nextCode()
    {
        $max = static::whereNotNull('code')
            ->pluck('code')
            ->reduce(function ($carry, $code) {
                return is_numeric($code) ? max($carry, (int) $code) : $carry;
            }, self::CODE_START - 1);

        return (string) ($max + 1);
    }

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
