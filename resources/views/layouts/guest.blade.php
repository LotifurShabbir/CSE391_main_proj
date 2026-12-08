<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-container @yield('container-class')">
            <a href="{{ route('login') }}" class="auth-brand">
                <span class="brand-mark"><i class="bi bi-box-seam"></i></span>
                <span>
                    <span class="brand-name d-block">{{ config('app.name') }}</span>
                    <span class="brand-sub">Inventory &amp; Asset Management</span>
                </span>
            </a>

            <div class="card auth-card">
                @include('partials.flash')
                @yield('content')
            </div>

            @yield('below-card')
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
