@extends('layouts.guest')

@section('title', 'Request an account')
@section('panel-class', 'wide')

@section('top-link')
    <span class="auth-top-link">Have an account? <a href="{{ route('login') }}" class="fw-medium">Sign in</a></span>
@endsection

@section('content')
    <h1>Request access</h1>
    <p class="intro">Store staff account · approved by your manager</p>

    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf

        <div class="row g-3">
            <div class="col-sm-7">
                <label for="name" class="form-label">Full name <span class="req">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name') }}"
                       class="form-control @error('name') is-invalid @enderror" autocomplete="name" required autofocus>
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-sm-5">
                <label for="employee_code" class="form-label">Employee code <span class="hint">Optional</span></label>
                <input type="text" id="employee_code" name="employee_code" value="{{ old('employee_code') }}"
                       class="form-control @error('employee_code') is-invalid @enderror" placeholder="DHK-S07">
                @error('employee_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label for="email" class="form-label">Work email <span class="req">*</span></label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror" placeholder="name@company.com" autocomplete="email" required>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label for="store_id" class="form-label">Store <span class="req">*</span></label>
                <select id="store_id" name="store_id" class="form-select @error('store_id') is-invalid @enderror" required>
                    <option value="" disabled @selected(! old('store_id'))>Select the store you work at</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}" @selected(old('store_id') == $store->id)>{{ $store->store_code }} — {{ $store->name }}</option>
                    @endforeach
                </select>
                @error('store_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-sm-6">
                <label for="password" class="form-label">Password <span class="req">*</span></label>
                <input type="password" id="password" name="password"
                       class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @else
                    <div class="form-text">At least 8 characters.</div>
                @enderror
            </div>

            <div class="col-sm-6">
                <label for="password_confirmation" class="form-label">Confirm password <span class="req">*</span></label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="form-control" autocomplete="new-password" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 mt-4">Submit request</button>
        <p class="form-text text-center mt-2 mb-0">Sign-in opens once the request is approved.</p>
    </form>

@endsection
