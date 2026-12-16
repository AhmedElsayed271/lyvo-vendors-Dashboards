<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ParentCollection extends Model implements TranslatableContract
{
    use HasFactory, Translatable, SoftDeletes;

    protected $table = 'parent_collections';

    public $translatedAttributes = ['name'];

    protected $guarded = [];

    //relations
    public function collection()
    {
        return $this->belongsTo(Collection::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'parent_collection_product')->withTimestamps();
    }

    //scopes
    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    //helpers
    public function statusBadge()
    {
        return $this->status
            ? '<span class="badge badge-success">' . trans('admin.Active') . '</span>'
            : '<span class="badge badge-danger">' . trans('admin.Inactive') . '</span>';
    }

    public function getPath()
    {
        $parts = [];
        $collection = $this->relationLoaded('collection') ? $this->collection : $this->collection()->first();

        if ($collection) {
            $category = $collection->relationLoaded('category')
                ? $collection->category
                : $collection->category()->first();

            if ($category) {
                $categoryName = $category->translate(app()->getLocale())->name ?? $category->name;
                if ($categoryName) {
                    $parts[] = $categoryName;
                }
            }

            $collectionName = $collection->translate(app()->getLocale())->name ?? $collection->name;
            if ($collectionName) {
                $parts[] = $collectionName;
            }
        }

        $name = $this->translate(app()->getLocale())->name ?? $this->name;
        if ($name) {
            $parts[] = $name;
        }

        return implode(' / ', $parts);
    }
}
