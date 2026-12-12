<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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

    public function translations()
    {
        return $this->hasMany(ProductTranslation::class);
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
    public function translationFor($locale)
    {
        if ($this->relationLoaded('translations')) {
            return $this->translations->firstWhere('locale', $locale);
        }

        return $this->translations()->where('locale', $locale)->first();
    }

    /**
     * Title in the requested locale, falling back to the primary title.
     */
    public function localizedTitle($locale = null)
    {
        $locale = $locale ?: app()->getLocale();

        if ($locale === config('app.fallback_locale', 'en')) {
            return $this->title;
        }

        $translation = $this->translationFor($locale);

        if ($translation && trim((string) $translation->title) !== '') {
            return $translation->title;
        }

        return $this->title;
    }

    /**
     * Description in the requested locale, falling back to the primary description.
     */
    public function localizedDescription($locale = null)
    {
        $locale = $locale ?: app()->getLocale();

        if ($locale === config('app.fallback_locale', 'en')) {
            return $this->description;
        }

        $translation = $this->translationFor($locale);

        if ($translation && trim((string) $translation->description) !== '') {
            return $translation->description;
        }

        return $this->description;
    }

    public function getImageUrl()
    {
        $disk = Storage::disk('public');
        $path = $this->image;

        if (!$path || !$disk->exists($path)) {
            $primary = $this->primaryImage;

            if (!$primary || !$primary->path || !$disk->exists($primary->path)) {
                $primary = $this->images()->get()->first(function ($image) use ($disk) {
                    return $image->path && $disk->exists($image->path);
                });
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
