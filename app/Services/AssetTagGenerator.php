<?php

namespace App\Services;

use App\Models\AssetTagSequence;
use App\Models\Store;
use Illuminate\Support\Facades\DB;

/**
 * Generates branch-unique asset tags such as DHK-0001, DHK-0002, CTG-0001 ...
 *
 * The store's sequence row is locked (SELECT ... FOR UPDATE) while we increment it,
 * so two users creating assets at the same moment can never receive the same number.
 */
class AssetTagGenerator
{
    public static function next(Store $store): string
    {
        return DB::transaction(function () use ($store) {
            $sequence = AssetTagSequence::where('store_id', $store->id)->lockForUpdate()->first()
                ?? AssetTagSequence::create(['store_id' => $store->id, 'last_number' => 0]);

            $sequence->increment('last_number');

            return self::format($store, $sequence->last_number);
        });
    }

    /** The tag the NEXT asset of this store will get (display only — nothing is reserved). */
    public static function preview(Store $store): string
    {
        return self::format($store, ($store->tagSequence?->last_number ?? 0) + 1);
    }

    private static function format(Store $store, int $number): string
    {
        return sprintf('%s-%04d', $store->store_code, $number);
    }
}
