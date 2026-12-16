<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CollectionTranslation extends Model
{
    use HasFactory;

    protected $table = 'collections_translations';

    protected $guarded = [];

    public $timestamps = false;

    //relations
    public function collection()
    {
        return $this->belongsTo(Collection::class);
    }
}
