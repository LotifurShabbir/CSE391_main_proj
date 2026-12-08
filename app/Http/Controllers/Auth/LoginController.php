<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** GET /login — show the login form. */
    public function create(): View
    {
        return view('auth.login');
    }

    /** POST /login — check credentials, block inactive accounts, start the session. */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // 1. Wrong email or password?
        if (! Auth::validate($credentials)) {
            return back()
                ->withErrors(['email' => 'These credentials do not match our records.'])
                ->onlyInput('email');
        }

        // 2. Correct password, but the account is pending approval or deactivated?
        $user = User::where('email', $credentials['email'])->first();

        if (! $user->is_active) {
            return back()
                ->with('warning', 'Your account is not active yet. If you registered recently, it is waiting for approval '
                    .'by your Store Manager or HQ. Otherwise, it has been deactivated — please contact HQ.')
                ->onlyInput('email');
        }

        // 3. All good: log in and issue a fresh session id (prevents session fixation).
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', "Welcome back, {$user->name}!");
    }

    /** POST /logout — end the session completely. */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out.');
    }
}
