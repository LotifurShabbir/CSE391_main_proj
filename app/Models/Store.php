<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Store extends Model
{
    protected $fillable = ['store_code', 'name', 'location', 'is_active'];

    /** Every new store automatically gets its asset tag counter (starting at 0). */
    protected static function booted(): void
    {
        static::created(function (Store $store) {
            $store->tagSequence()->firstOrCreate([], ['last_number' => 0]);
        });
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Store codes are always saved in uppercase (dhk -> DHK). */
    protected function storeCode(): Attribute
    {
        return Attribute::make(set: fn (string $value) => strtoupper(trim($value)));
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function tagSequence(): HasOne
    {
        return $this->hasOne(AssetTagSequence::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(AssetLoan::class);
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(AssetTransfer::class, 'from_store_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(AssetTransfer::class, 'to_store_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
