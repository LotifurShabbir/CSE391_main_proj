@php
    $user = auth()->user();

    // Navigation per role: [section => [[label, route name, icon], ...]].
    // A link only appears once its route exists, so menus fill in as features are built.
    $menu = match (true) {
        $user->isHq() => [
            'Overview' => [['Dashboard', 'dashboard', 'grid-1x2']],
            'Inventory' => [
                ['Assets', 'assets.index', 'box-seam'],
                ['Transfers', 'transfers.index', 'arrow-left-right'],
                ['Audit Logs', 'audit-logs.index', 'journal-text'],
            ],
            'Administration' => [
                ['Stores', 'stores.index', 'shop'],
                ['Departments', 'departments.index', 'diagram-3'],
                ['Users', 'users.index', 'people'],
            ],
        ],
        $user->isManager() => [
            'Overview' => [['Dashboard', 'dashboard', 'grid-1x2']],
            'My Store' => [
                ['Assets', 'assets.index', 'box-seam'],
                ['Loans & Returns', 'loans.index', 'person-check'],
                ['Transfers', 'transfers.index', 'arrow-left-right'],
                ['Store Profile', 'stores.mine', 'shop'],
                ['Staff', 'users.index', 'people'],
            ],
        ],
        default => [
            'Overview' => [['Dashboard', 'dashboard', 'grid-1x2']],
            'My Items' => [
                ['My Assets', 'assets.index', 'box-seam'],
                ['Loan History', 'loans.mine', 'clock-history'],
            ],
        ],
    };
@endphp

<aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-label="Main navigation">
    <div class="sidebar-inner">
        <div class="sidebar-brand">
            <span class="brand-mark"><i class="bi bi-box-seam"></i></span>
            <div class="flex-grow-1">
                <div class="brand-name">{{ config('app.name') }}</div>
                <div class="brand-sub">Asset Management</div>
            </div>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas"
                    data-bs-target="#appSidebar" aria-label="Close menu"></button>
        </div>

        <nav class="sidebar-nav">
            @foreach ($menu as $section => $links)
                @php $links = array_filter($links, fn ($link) => Route::has($link[1])); @endphp

                @if (count($links))
                    <div class="sidebar-heading">{{ $section }}</div>
                    @foreach ($links as [$label, $routeName, $icon])
                        {{-- "assets.index" stays highlighted on assets.create / assets.edit too --}}
                        @php $isActive = request()->routeIs(Str::beforeLast($routeName, '.') . '*'); @endphp
                        <a href="{{ route($routeName) }}" class="sidebar-link {{ $isActive ? 'active' : '' }}"
                           @if ($isActive) aria-current="page" @endif>
                            <i class="bi bi-{{ $icon }}"></i>
                            <span>{{ $label }}</span>
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>

        <div class="sidebar-footer">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-shield-lock"></i>
                <span>Signed in as <strong class="text-white">{{ $user->role->role_name }}</strong></span>
            </div>
        </div>
    </div>
</aside>
