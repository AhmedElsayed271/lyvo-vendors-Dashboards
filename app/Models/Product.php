<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    public $guarded = [];

    protected $casts = [
        'price'    => 'float',
        'quantity' => 'integer',
    ];

    //relations
    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage()
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    //scopes
    public function scopeForVendor($query, $vendorId)
    {
        return $query->where('vendor_id', $vendorId);
    }

    public function scopeAvailable($query)
    {
        return $query->whereHas('vendor', function ($vendor) {
            $vendor->where('status', Vendor::STATUS_ACTIVE);
        });
    }

    //helpers
    public function getImageUrl()
    {
        $path = $this->image;

        if (!$path) {
            $primary = $this->primaryImage;

            if (!$primary) {
                $primary = $this->images()->first();
            }

            $path = $primary ? $primary->path : null;
        }

        return $path ? asset('storage/' . $path) : null;
    }

    public function quantityBadge()
    {
        if ($this->quantity <= 0) {
            return '<span class="badge badge-danger">' . trans('admin.out of stock') . '</span>';
        }

        if ($this->quantity <= 5) {
            return '<span class="badge badge-warning">' . $this->quantity . ' ' . trans('admin.in stock') . '</span>';
        }

        return '<span class="badge badge-success">' . $this->quantity . ' ' . trans('admin.in stock') . '</span>';
    }
}
