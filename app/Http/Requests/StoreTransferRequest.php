<?php

namespace App\Http\Requests;

use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * POST /transfers — step 1 of a transfer: the sending side asks to move an asset.
 *
 * Rules:
 *  - a store manager may only send assets of their own store (403 otherwise)
 *  - the asset must be "available" with no other pending transfer
 *  - the destination must be an active store other than the asset's current one
 */
class StoreTransferRequest extends FormRequest
{
    private ?Asset $asset = null;

    public function authorize(): bool
    {
        $user = $this->user();
        $asset = $this->asset();

        if ($user->isManager() && $asset) {
            return $asset->store_id === $user->store_id;
        }

        return $user->isHq() || $user->isManager();
    }

    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', 'exists:assets,id,deleted_at,NULL'],
            'to_store_id' => ['required', 'integer', Rule::exists('stores', 'id')->where('is_active', true)],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $asset = $this->asset();
                if ($validator->errors()->isNotEmpty() || ! $asset) {
                    return;
                }

                if ($asset->status !== Asset::STATUS_AVAILABLE) {
                    $validator->errors()->add('asset_id', "{$asset->asset_tag} is not available (it is ".str_replace('_', ' ', $asset->status).').');
                } elseif ($asset->pendingTransfer()->exists()) {
                    $validator->errors()->add('asset_id', "{$asset->asset_tag} already has a pending transfer.");
                }

                if ($this->integer('to_store_id') === $asset->store_id) {
                    $validator->errors()->add('to_store_id', 'Choose a different store from the one the asset is in.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return ['to_store_id.exists' => 'Choose an active store.'];
    }

    public function attributes(): array
    {
        return ['asset_id' => 'asset', 'to_store_id' => 'destination store'];
    }

    public function asset(): ?Asset
    {
        return $this->asset ??= Asset::find($this->integer('asset_id'));
    }
}
