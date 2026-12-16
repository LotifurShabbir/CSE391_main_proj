{{-- Laravel shows this page automatically whenever abort(403) or a failed policy check happens. --}}
@php
    $message = $exception->getMessage();
    $isGeneric = blank($message) || $message === 'This action is unauthorized.';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @section('title', 'Access denied')
    @include('partials.head')
</head>
<body>
    <main class="error-shell">
        <div class="error-card">
            <div class="error-code mb-3">403 · Forbidden</div>
            <h1 class="h3 fw-bold mb-2">Access denied</h1>
            <p class="text-muted mb-4">
                {{ $isGeneric ? "Your role doesn't include this page or action." : $message }}
                If you need it for your work, ask head office to change your access.
            </p>

            <div class="d-flex flex-wrap gap-2 pt-3 border-top">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary">Back to dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary">Sign in</a>
                @endauth
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-ghost">
                    <i class="bi bi-arrow-left"></i> Go back
                </a>
            </div>
        </div>
    </main>
</body>
</html>
