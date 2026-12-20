<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductImportItem extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_CREATED = 'created';
    public const STATUS_UPDATED = 'updated';
    public const STATUS_FAILED = 'failed';

    protected $table = 'product_import_items';

    public $guarded = [];

    protected $casts = [
        'payload'      => 'array',
        'warnings'     => 'array',
        'row_number'   => 'integer',
        'processed_at' => 'datetime',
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
}
