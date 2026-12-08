@extends('layouts.guest')

@section('title', 'Create account')
@section('container-class', 'wide')

@section('content')
    <h1>Create a staff account</h1>
    <p class="text-muted mb-4">
        Register as store-level staff. Your Store Manager or HQ will activate your account before you can sign in.
    </p>

    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf

        <div class="row g-3">
            <div class="col-sm-7">
                <label for="name" class="form-label">Full name <span class="text-danger">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name') }}"
                       class="form-control @error('name') is-invalid @enderror"
                       placeholder="e.g. Nusrat Jahan" autocomplete="name" required autofocus>
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-sm-5">
                <label for="employee_code" class="form-label">Employee code <span class="text-muted fw-normal">(optional)</span></label>
                <input type="text" id="employee_code" name="employee_code" value="{{ old('employee_code') }}"
                       class="form-control @error('employee_code') is-invalid @enderror" placeholder="e.g. DHK-S07">
                @error('employee_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label for="email" class="form-label">Email address <span class="text-danger">*</span></label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror"
                       placeholder="you@inventory.test" autocomplete="email" required>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label for="store_id" class="form-label">Your store <span class="text-danger">*</span></label>
                <select id="store_id" name="store_id" class="form-select @error('store_id') is-invalid @enderror" required>
                    <option value="" disabled @selected(! old('store_id'))>Select the store you work at…</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}" @selected(old('store_id') == $store->id)>
                            {{ $store->store_code }} — {{ $store->name }}
                        </option>
                    @endforeach
                </select>
                @error('store_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-sm-6">
                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                <input type="password" id="password" name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       autocomplete="new-password" required>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @else
                    <div class="form-text">At least 8 characters.</div>
                @enderror
            </div>

            <div class="col-sm-6">
                <label for="password_confirmation" class="form-label">Confirm password <span class="text-danger">*</span></label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="form-control" autocomplete="new-password" required>
            </div>
        </div>

        <div class="alert alert-info mt-4 mb-4 small">
            <i class="bi bi-shield-check"></i>
            <div>New accounts get the <strong>Store-Level Staff</strong> role and stay inactive until approved.</div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-person-plus me-1"></i> Submit registration
        </button>
    </form>

    <div class="auth-footer">
        Already have an account? <a href="{{ route('login') }}" class="fw-semibold">Sign in</a>
    </div>
@endsection
