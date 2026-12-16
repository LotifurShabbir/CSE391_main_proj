@extends('layouts.guest')

@section('title', 'Sign in')

@section('top-link')
    <span class="auth-top-link">New to the team? <a href="{{ route('register') }}" class="fw-medium">Request access</a></span>
@endsection

@section('content')
    <h1>Sign in</h1>
    <p class="intro">Access your branch workspace</p>

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   placeholder="name@company.com" autocomplete="email" required autofocus>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password"
                   class="form-control @error('password') is-invalid @enderror"
                   autocomplete="current-password" required>
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
            <label class="form-check-label small" for="remember">Keep me signed in</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">Sign in</button>
    </form>
@endsection

@section('below')
    {{-- Demo logins: only on a local/development machine, never in production. Click a row to fill the form. --}}
    @if (app()->isLocal())
        <details class="demo-box">
            <summary>
                <span><i class="bi bi-key me-2 text-faint"></i>Demo accounts · local only</span>
                <span class="d-flex align-items-center gap-2 text-faint x-small fw-normal">password123 <i class="bi bi-chevron-down"></i></span>
            </summary>
            @foreach ([
                ['hq@inventory.test', 'HQ admin'],
                ['manager.dhk@inventory.test', 'Store manager · DHK'],
                ['staff.dhk@inventory.test', 'Store staff · DHK'],
                ['pending.staff@inventory.test', 'Pending approval'],
            ] as [$email, $label])
                <button type="button" class="demo-row" data-demo-email="{{ $email }}">
                    <span class="email">{{ $email }}</span>
                    <span class="text-muted x-small">{{ $label }}</span>
                </button>
            @endforeach
        </details>

        @push('scripts')
            <script>
                document.querySelectorAll('[data-demo-email]').forEach((row) => {
                    row.addEventListener('click', () => {
                        document.getElementById('email').value = row.dataset.demoEmail;
                        document.getElementById('password').value = 'password123';
                        document.getElementById('password').focus();
                    });
                });
            </script>
        @endpush
    @endif
@endsection
