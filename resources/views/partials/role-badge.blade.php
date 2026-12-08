{{-- Usage: @include('partials.role-badge', ['role' => $user->role]) --}}
@php
    [$color, $icon] = match ($role?->role_code) {
        'hq_admin'      => ['purple', 'shield-fill-check'],
        'store_manager' => ['primary', 'briefcase-fill'],
        'store_staff'   => ['info', 'person-fill'],
        default         => ['secondary', 'question-circle'],
    };
@endphp

<span class="badge-soft badge-soft-{{ $color }}">
    <i class="bi bi-{{ $icon }}"></i>{{ $role?->role_name ?? 'No role' }}
</span>
