@extends('layouts.app')

@section('title', 'Edit '.$user->name)

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <a href="{{ route('users.index') }}">{{ auth()->user()->isHq() ? 'Users' : 'Staff' }}</a><span class="sep">/</span>
                <span class="current">{{ $user->name }}</span>
            </div>
            <h1 class="d-flex align-items-center gap-3">
                <span class="avatar">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                {{ $user->name }}
            </h1>
            <div class="d-flex align-items-center gap-2 mt-2">
                @include('partials.role-badge', ['role' => $user->role])
                @include('partials.status-badge', ['status' => $user->is_active ? 'account_active' : 'account_pending'])
                <span class="text-faint small">{{ $user->email }}</span>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('users.update', $user) }}" novalidate>
        @csrf
        @method('PUT')
        @include('users._form')
    </form>
@endsection
