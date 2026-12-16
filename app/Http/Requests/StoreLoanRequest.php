<?php

namespace App\Http\Requests;

use App\Models\Asset;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * POST /loans — lend an asset to a staff member.
 *
 * Rules:
 *  - a store manager may only lend assets of their own store (403 otherwise)
 *  - the asset must be "available" with no pending transfer
 *  - the borrower must be an ACTIVE store_staff account of the asset's store
 */
class StoreLoanRequest extends FormRequest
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
            'staff_user_id' => ['required', 'integer', 'exists:users,id'],
            'expected_return_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** Business rules that need the asset and the borrower together. */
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
                    $validator->errors()->add('asset_id', "{$asset->asset_tag} has a pending transfer and can't be loaned.");
                }

                $isEligibleStaff = User::whereKey($this->integer('staff_user_id'))
                    ->where('role_id', Role::idFor(Role::STORE_STAFF))
                    ->where('is_active', true)
                    ->where('store_id', $asset->store_id)
                    ->exists();

                if (! $isEligibleStaff) {
                    $validator->errors()->add('staff_user_id', "Choose an active staff member of {$asset->store->name}.");
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'asset_id' => 'asset',
            'staff_user_id' => 'staff member',
            'expected_return_date' => 'due date',
        ];
    }

    /** The asset named in the form (null if missing or deleted). */
    public function asset(): ?Asset
    {
        return $this->asset ??= Asset::with('store')->find($this->integer('asset_id'));
    }
}
