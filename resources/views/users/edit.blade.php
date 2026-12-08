@extends('layouts.app')

@section('title', 'Edit '.$user->name)
@section('page-title', 'User Management')

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('users.index') }}" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left"></i> Back to users</a>
            <h1 class="mt-1">Edit {{ $user->name }}</h1>
            <div class="d-flex align-items-center gap-2">
                @include('partials.role-badge', ['role' => $user->role])
                @include('partials.status-badge', ['status' => $user->is_active ? 'account_active' : 'account_pending'])
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('users.update', $user) }}" novalidate>
        @csrf
        @method('PUT')
        @include('users._form')
    </form>
@endsection
