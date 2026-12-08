@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <h1>Sign in</h1>
    <p class="text-muted mb-4">Welcome back! Please enter your details.</p>

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror"
                       placeholder="you@inventory.test" autocomplete="email" required autofocus>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <div class="input-group has-validation">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" id="password" name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       placeholder="••••••••" autocomplete="current-password" required>
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
            <label class="form-check-label" for="remember">Remember me</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-box-arrow-in-right me-1"></i> Sign in
        </button>
    </form>

    <div class="auth-footer">
        New store staff? <a href="{{ route('register') }}" class="fw-semibold">Create an account</a>
    </div>
@endsection

{{-- Demo logins, only shown on a local/development machine (never in production). --}}
@if (app()->isLocal())
    @section('below-card')
        <div class="card demo-accounts">
            <div class="card-body py-3">
                <div class="fw-semibold mb-2"><i class="bi bi-info-circle me-1"></i>Demo accounts · password <code>password123</code></div>
                <div class="d-flex flex-wrap gap-2">
                    <code>hq@inventory.test</code>
                    <code>manager.dhk@inventory.test</code>
                    <code>staff.dhk@inventory.test</code>
                    <code>pending.staff@inventory.test</code>
                </div>
            </div>
        </div>
    @endsection
@endif
