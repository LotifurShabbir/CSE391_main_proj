<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validation for creating / editing a store (HQ only — enforced by the route middleware). */
class StoreRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'store_code' => strtoupper(trim((string) $this->input('store_code'))), // dhk -> DHK
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $store = $this->route('store');

        // The code is the prefix of every asset tag, so it is frozen once the store has assets.
        $codeIsLocked = $store && $store->assets()->withTrashed()->exists();

        return [
            'store_code' => array_filter([
                'required', 'alpha', 'min:2', 'max:10',
                Rule::unique('stores', 'store_code')->ignore($store),
                $codeIsLocked ? Rule::in([$store->store_code]) : null,
            ]),
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'store_code.alpha' => 'The store code may only contain letters (e.g. DHK).',
            'store_code.in' => 'The store code cannot change once the store has assets — it is part of their asset tags.',
        ];
    }
}
