<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductTranslation extends Model
{
    use HasFactory;

    protected $table = 'product_translations';

    public $guarded = [];

    //relations
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
