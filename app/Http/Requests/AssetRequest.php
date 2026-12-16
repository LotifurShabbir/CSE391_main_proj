<?php

namespace App\Http\Requests;

use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for creating (POST /assets) and editing (PUT /assets/{asset}).
 *
 * - asset_tag is never accepted from the form (the system generates it).
 * - store_id is only chosen when creating: HQ picks any active store,
 *   a Manager may only use their own store. After that, moving an asset
 *   to another store goes through the transfer workflow (TransferController).
 */
class AssetRequest extends FormRequest
{
    /** Checked before validation, using AssetPolicy. */
    public function authorize(): bool
    {
        $asset = $this->route('asset');

        return $asset
            ? $this->user()->can('update', $asset)
            : $this->user()->can('create', Asset::class);
    }

    public function rules(): array
    {
        $user = $this->user();
        $asset = $this->route('asset');

        $rules = [
            'equipment_name' => ['required', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'model_number' => ['nullable', 'string', 'max:255'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'payment_voucher_number' => ['nullable', 'string', 'max:100'],
            // Active departments only — but an asset may keep the (now inactive) department it already has.
            'department_id' => ['required', Rule::exists('departments', 'id')->where(function ($query) use ($asset) {
                $query->where('is_active', true)
                    ->when($asset, fn ($q) => $q->orWhere('id', $asset->department_id));
            })],
        ];

        if (! $asset) {
            $rules['store_id'] = $user->isHq()
                ? ['required', Rule::exists('stores', 'id')->where('is_active', true)]
                : ['required', Rule::in([$user->store_id])];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'store_id.in' => 'You can only add assets to your own store.',
            'store_id.exists' => 'Please choose an active store.',
            'department_id.exists' => 'Please choose an active department.',
            'purchase_date.before_or_equal' => 'The purchase date cannot be in the future.',
        ];
    }

    public function attributes(): array
    {
        return [
            'department_id' => 'department in charge',
            'store_id' => 'store',
        ];
    }
}
