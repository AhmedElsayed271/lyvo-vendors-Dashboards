<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParentCollectionTranslation extends Model
{
    use HasFactory;

    protected $table = 'parent_collections_translations';

    protected $guarded = [];

    public $timestamps = false;

    //relations
    public function parentCollection()
    {
        return $this->belongsTo(ParentCollection::class);
    }
}
