@php
    $user = auth()->user();
    $initials = collect(explode(' ', $user->name))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->join('');
@endphp

<header class="app-topbar">
    {{-- Opens the sidebar on small screens --}}
    <button class="btn btn-light d-lg-none px-2 py-1" type="button" data-bs-toggle="offcanvas"
            data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Open menu">
        <i class="bi bi-list fs-5"></i>
    </button>

    <h2 class="topbar-title text-truncate">@yield('page-title', 'Dashboard')</h2>

    <div class="ms-auto d-flex align-items-center gap-3">
        <span class="store-pill d-none d-md-inline-flex">
            <i class="bi {{ $user->isHq() ? 'bi-globe2' : 'bi-shop' }}"></i>
            {{ $user->isHq() ? 'All Stores — HQ' : ($user->store?->name ?? 'No store assigned') }}
        </span>

        <div class="d-flex align-items-center gap-2">
            <span class="avatar">{{ strtoupper($initials) }}</span>
            <div class="user-meta d-none d-sm-block">
                <div class="name">{{ $user->name }}</div>
                @include('partials.role-badge', ['role' => $user->role])
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="m-0">
            @csrf
            <button type="submit" class="btn btn-light btn-sm d-flex align-items-center gap-1" title="Log out">
                <i class="bi bi-box-arrow-right"></i>
                <span class="d-none d-md-inline">Logout</span>
            </button>
        </form>
    </div>
</header>
