<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One row per store holding the last asset tag number used (store_id is the primary key). */
class AssetTagSequence extends Model
{
    protected $primaryKey = 'store_id';

    public $incrementing = false;

    protected $fillable = ['store_id', 'last_number'];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
