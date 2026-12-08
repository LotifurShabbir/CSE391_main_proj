<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validation for creating (POST /users) and editing (PUT /users/{user}) accounts.
 *
 * Managers: the only allowed role is store_staff and the only allowed store is their own.
 * Anything else sent from the browser fails validation, so roles cannot be escalated.
 */
class UserRequest extends FormRequest
{
    /** Checked BEFORE validation: uses UserPolicy (create / update). */
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target
            ? $this->user()->can('update', $target)
            : $this->user()->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        $actor = $this->user();
        $target = $this->route('user');

        $changes = ['is_active' => $this->boolean('is_active')]; // unchecked checkbox = false

        // Editing your own account: your role and active status cannot be changed (no self-lockout).
        if ($target && $actor->is($target)) {
            $changes['role_id'] = $actor->role_id;
            $changes['is_active'] = true;
        }

        // HQ accounts never belong to a store.
        if ((int) ($changes['role_id'] ?? $this->input('role_id')) === Role::idFor(Role::HQ_ADMIN)) {
            $changes['store_id'] = null;
        }

        $this->merge($changes);
    }

    public function rules(): array
    {
        $actor = $this->user();
        $isEdit = $this->route('user') !== null;

        $allowedRoleIds = $actor->isHq()
            ? Role::pluck('id')->all()
            : [Role::idFor(Role::STORE_STAFF)];

        $storeRules = $actor->isHq()
            ? ['nullable', Rule::requiredIf(fn () => (int) $this->input('role_id') !== Role::idFor(Role::HQ_ADMIN)), Rule::exists('stores', 'id')]
            : ['required', Rule::in([$actor->store_id])];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'employee_code' => ['nullable', 'string', 'max:50'],
            'role_id' => ['required', Rule::in($allowedRoleIds)],
            'store_id' => $storeRules,
            'password' => [$isEdit ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'role_id.in' => 'You are not allowed to assign this role.',
            'store_id.in' => 'You can only add users to your own store.',
            'store_id.required' => 'Store managers and staff must be assigned to a store.',
        ];
    }
}
