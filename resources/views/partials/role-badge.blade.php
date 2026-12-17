{{-- Usage: @include('partials.role-badge', ['role' => $user->role]) — flat text, HQ in full ink. --}}
<span class="role-label {{ $role?->role_code === 'hq_admin' ? 'is-hq' : '' }}">{{ $role?->role_name ?? 'No role' }}</span>
