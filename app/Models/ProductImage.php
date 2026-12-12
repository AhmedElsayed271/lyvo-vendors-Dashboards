<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    use HasFactory;

    protected $table = 'product_images';

    public $guarded = [];

    protected $casts = [
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
        'size'       => 'integer',
    ];

    //relations
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    //helpers
    public function getUrl()
    {
        if (!$this->path || !Storage::disk('public')->exists($this->path)) {
            return null;
        }

        return asset('storage/' . $this->path);
    }
}
