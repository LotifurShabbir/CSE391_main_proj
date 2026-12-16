<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body>
    <div class="auth-split">
        {{-- Photo panel: brand + a short caption, nothing else --}}
        <aside class="auth-visual">
            <a href="{{ route('login') }}" class="brand">
                <span class="brand-mark" aria-hidden="true"></span>
                <span class="brand-name">{{ config('app.name') }}</span>
            </a>
            <div class="auth-caption" aria-hidden="true">
                <div class="label">Internal · Head office + branch stores</div>
                <div class="line">Inventory &amp; asset register</div>
            </div>
        </aside>

        <div class="auth-side">
            <header class="auth-top">
                @yield('top-link')
                @include('partials.theme-toggle')
            </header>

            <main class="auth-main @yield('panel-class')">
                <div class="auth-panel">
                    @include('partials.flash')
                    @yield('content')
                </div>

                <div class="auth-below">
                    @yield('below')
                </div>
            </main>

            <footer class="auth-foot">
                Access problems? Contact your store manager.
            </footer>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
