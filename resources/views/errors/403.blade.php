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
    <div class="auth-wrapper">
        <div class="auth-container text-center">
            <div class="card auth-card">
                <div class="error-icon mx-auto mb-3"><i class="bi bi-shield-lock"></i></div>
                <div class="error-code">Error 403</div>
                <h1 class="mb-2">Access denied</h1>
                <p class="text-muted mb-4">
                    {{ $isGeneric ? "You don't have permission to view this page or perform this action." : $message }}
                    <br>If you think this is a mistake, please contact HQ.
                </p>

                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="btn btn-light">
                        <i class="bi bi-arrow-left me-1"></i> Go back
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">
                            <i class="bi bi-grid-1x2 me-1"></i> Back to Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary">Sign in</a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</body>
</html>
