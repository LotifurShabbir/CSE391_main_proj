{{-- Usage: @include('partials.role-badge', ['role' => $user->role]) — neutral chip, HQ slightly emphasised. --}}
@php
    [$class, $icon] = match ($role?->role_code) {
        'hq_admin' => ['chip chip-brand', 'shield-check'],
        'store_manager' => ['chip', 'briefcase'],
        'store_staff' => ['chip', 'person'],
        default => ['chip chip-muted', 'question-circle'],
    };
@endphp

<span class="{{ $class }}"><i class="bi bi-{{ $icon }}"></i>{{ $role?->role_name ?? 'No role' }}</span>
