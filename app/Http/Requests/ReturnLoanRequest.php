<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /loans/{loan}/return — take an asset back.
 * A store manager may only close loans of their own store (403 otherwise).
 */
class ReturnLoanRequest extends FormRequest
{
    /** Condition options shown in the Return form. */
    public const CONDITIONS = ['Good', 'Fair', 'Damaged'];

    public function authorize(): bool
    {
        $user = $this->user();
        $loan = $this->route('loan');

        return $user->isHq()
            || ($user->isManager() && $loan->store_id === $user->store_id);
    }

    public function rules(): array
    {
        return [
            'return_condition' => ['required', Rule::in(self::CONDITIONS)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['return_condition' => 'condition'];
    }
}
