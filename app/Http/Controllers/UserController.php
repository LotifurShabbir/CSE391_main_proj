<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * User Management.
 *  - Route access:  'role:hq_admin,store_manager' middleware (routes/web.php)
 *  - Record access: UserPolicy (via Gate::authorize and UserRequest::authorize)
 *  - Field rules:   UserRequest
 */
class UserController extends Controller
{
    private const AUDITED_FIELDS = ['name', 'email', 'employee_code', 'role_id', 'store_id', 'is_active'];

    /** GET /users — list with search and filters. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $actor = $request->user();

        $users = User::visibleTo($actor)
            ->with('role', 'store')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->input('search').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('employee_code', 'like', $term));
            })
            ->when($request->filled('role'), fn ($q) => $q->whereRelation('role', 'role_code', $request->input('role')))
            ->when($actor->isHq() && $request->filled('store'), fn ($q) => $q->where('store_id', $request->input('store')))
            ->when($request->input('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->input('status') === 'pending', fn ($q) => $q->where('is_active', false))
            ->orderBy('is_active')   // pending accounts first
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'pendingCount' => User::visibleTo($actor)->where('is_active', false)->count(),
            'roles' => Role::orderBy('id')->get(),
            'stores' => Store::orderBy('name')->get(),
        ]);
    }

    /** GET /users/create */
    public function create(Request $request): View
    {
        Gate::authorize('create', User::class);

        return view('users.create', $this->formOptions($request->user()) + [
            'user' => new User(['is_active' => true]),
        ]);
    }

    /** POST /users — authorization + validation happen in UserRequest. */
    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        AuditLogger::log('user.created',
            storeId: $user->store_id,
            new: $user->only(self::AUDITED_FIELDS),
            remarks: "Created user {$user->email} ({$user->role->role_name})");

        return redirect()->route('users.index')->with('success', "User {$user->name} was created successfully.");
    }

    /** GET /users/{user}/edit */
    public function edit(Request $request, User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.edit', $this->formOptions($request->user()) + ['user' => $user]);
    }

    /** PUT /users/{user} — password is only changed when a new one is typed. */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        [$old, $new] = AuditLogger::changes($user);
        $passwordChanged = $user->wasChanged('password');

        if ($old || $new || $passwordChanged) {
            AuditLogger::log('user.updated',
                storeId: $user->store_id,
                old: $old,
                new: $new,
                remarks: "Updated user {$user->email}".($passwordChanged ? ' (password changed)' : ''));
        }

        return redirect()->route('users.index')->with('success', "User {$user->name} was updated.");
    }

    /** PATCH /users/{user}/toggle-active — approve / activate / deactivate. */
    public function toggleActive(User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        $user->update(['is_active' => ! $user->is_active]);

        AuditLogger::log($user->is_active ? 'user.activated' : 'user.deactivated',
            storeId: $user->store_id,
            old: ['is_active' => ! $user->is_active],
            new: ['is_active' => $user->is_active],
            remarks: ($user->is_active ? 'Activated' : 'Deactivated')." user {$user->email}");

        return back()->with('success', $user->is_active
            ? "{$user->name}'s account is now active — they can sign in."
            : "{$user->name}'s account has been deactivated.");
    }

    /** Roles and stores the current user is allowed to pick in the form. */
    private function formOptions(User $actor): array
    {
        return $actor->isHq()
            ? ['roles' => Role::orderBy('id')->get(), 'stores' => Store::orderBy('name')->get()]
            : ['roles' => Role::where('role_code', Role::STORE_STAFF)->get(), 'stores' => collect([$actor->store])];
    }
}
