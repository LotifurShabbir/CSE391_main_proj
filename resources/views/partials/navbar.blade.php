@use('App\Models\Asset')
@use('App\Models\AssetTransfer')
@use('App\Models\User')

@php
    $user = auth()->user();
    $initials = collect(explode(' ', $user->name))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->join('');
    $canManage = $user->isHq() || $user->isManager();

    // Module tabs: [label, route name, count, count tone]. Each role only gets the modules it can open.
    $tabs = array_filter([
        ['Home', 'dashboard', null, null],
        [$user->isStaff() ? 'My assets' : 'Assets', 'assets.index', Asset::visibleTo($user)->count(), null],
        [$user->isStaff() ? 'My loans' : 'Loans', 'loans.index', null, null],
        $canManage ? ['Transfers', 'transfers.index', AssetTransfer::awaitingReviewBy($user)->count() ?: null, 'warn'] : null,
        $canManage ? ['Activity', 'audit-logs.index', null, null] : null,
        $user->isHq() ? ['Stores', 'stores.index', null, null] : null,
        $user->isManager() ? ['My store', 'stores.mine', null, null] : null,
        $user->isHq() ? ['Departments', 'departments.index', null, null] : null,
        $canManage ? ['Users', 'users.index', User::visibleTo($user)->where('is_active', false)->count() ?: null, 'warn'] : null,
        $canManage ? ['Import / export', 'imports.index', null, null] : null,
    ]);
@endphp

<header class="app-header">
    {{-- Tier 1: utility bar --}}
    <div class="utility-bar">
        <div class="utility-inner">
            <a href="{{ route('dashboard') }}" class="brand" aria-label="{{ config('app.name') }} home">
                @include('partials.brand-mark')
                <span class="brand-name d-none d-xl-inline">{{ config('app.name') }}</span>
            </a>

            {{-- Which branch this account works in, as a flat breadcrumb --}}
            <span class="scope-sep" aria-hidden="true">/</span>
            <span class="scope" title="{{ $user->role->role_name }}">
                @if ($user->isHq())
                    <span class="scope-name">All branches</span><span class="scope-code">HQ</span>
                @else
                    <span class="scope-name">{{ $user->store?->name ?? 'No store assigned' }}</span>
                    @if ($user->store)<span class="scope-code">{{ $user->store->store_code }}</span>@endif
                @endif
            </span>

            <form method="GET" action="{{ route('assets.index') }}" class="quick-search d-none d-md-flex" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" name="search" data-quick-search
                       value="{{ request()->routeIs('assets.index') ? request('search') : '' }}"
                       placeholder="Search by equipment name" aria-label="Search by tag, serial, or equipment">

            </form>

            <div class="utility-actions">
                <a href="{{ route('assets.index') }}" class="btn btn-ghost btn-icon d-md-none" aria-label="Search assets">
                    <i class="bi bi-search"></i>
                </a>
                @can('create', Asset::class)
                    <a href="{{ route('assets.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-lg"></i><span class="d-none d-sm-inline">New asset</span>
                    </a>
                @endcan
                @include('partials.theme-toggle')

                <div class="dropdown">
                    <button class="user-menu-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                        <span class="avatar avatar-sm">{{ strtoupper($initials) }}</span>
                        <i class="bi bi-chevron-down d-none d-sm-inline" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end user-menu">
                        <div class="user-menu-header">
                            <div class="fw-semibold text-ink">{{ $user->name }}</div>
                            <div class="small text-muted text-truncate">{{ $user->email }}</div>
                            <div class="mt-2">@include('partials.role-badge', ['role' => $user->role])</div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('logout') }}" class="m-0">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tier 2: module tabs (scrolls sideways on narrow screens) --}}
    <nav class="module-bar" aria-label="Modules">
        <div class="module-inner">
            @foreach ($tabs as [$label, $routeName, $count, $tone])
                @continue(! Route::has($routeName))
                {{-- "assets.index" stays active on assets.create / assets.show / assets.edit too --}}
                @php $isActive = request()->routeIs(Str::beforeLast($routeName, '.').'.*') || request()->routeIs($routeName); @endphp
                <a href="{{ route($routeName) }}" class="module-tab {{ $isActive ? 'active' : '' }}" @if ($isActive) aria-current="page" @endif>
                    {{ $label }}
                    @if ($count !== null)
                        <span class="tab-count {{ $tone ? 'tone-'.$tone : '' }} num"
                              @if ($tone) title="{{ $count }} awaiting your approval" @endif>{{ number_format($count) }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </nav>
</header>
