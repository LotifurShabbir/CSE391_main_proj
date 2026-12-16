<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /** GET /register — show the registration form with the list of active stores. */
    public function create(): View
    {
        $stores = Store::active()->orderBy('name')->get();

        return view('auth.register', compact('stores'));
    }

    /**
     * POST /register — public sign-up.
     * Always creates an INACTIVE store_staff account; a Store Manager or HQ must activate it.
     * The role is never taken from the form, so nobody can register as a manager or HQ.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'employee_code' => ['nullable', 'string', 'max:50'],
            'store_id' => ['required', Rule::exists('stores', 'id')->where('is_active', true)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'store_id.required' => 'Please select the store you work at.',
            'store_id.exists' => 'Please select a valid, active store.',
        ]);

        $user = User::create([
            ...$data,
            'role_id' => Role::idFor(Role::STORE_STAFF),
            'is_active' => false,
        ]);

        AuditLogger::log('user.registered', storeId: $user->store_id, actor: $user,
            remarks: "{$user->email} registered and is waiting for approval");

        return redirect()->route('login')->with('success',
            'Registration submitted! Your account is awaiting approval by your Store Manager or HQ. '
            .'You can log in once it has been activated.');
    }
}
