<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductImportChange extends Model
{
    use HasFactory;

    protected $table = 'product_import_changes';

    public $guarded = [];

    protected $casts = [
        'before'         => 'array',
        'after'          => 'array',
        'row_number'     => 'integer',
        'product_id'     => 'integer',
        'rolled_back_at' => 'datetime',
    ];

    //relations
    public function import()
    {
        return $this->belongsTo(ProductImport::class, 'product_import_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    //helpers
    public function beforeTitle()
    {
        if (!empty($this->before['product']['title'])) {
            return $this->before['product']['title'];
        }

        if (!empty($this->after['product']['title'])) {
            return $this->after['product']['title'];
        }

        return null;
    }
}
