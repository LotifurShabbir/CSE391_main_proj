@extends('layouts.app')

@php $isManager = auth()->user()->isManager(); @endphp

@section('title', $isManager ? 'Add Staff' : 'Add User')
@section('page-title', 'User Management')

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('users.index') }}" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left"></i> Back to users</a>
            <h1 class="mt-1">{{ $isManager ? 'Add Staff Member' : 'Add User' }}</h1>
            <p class="text-muted mb-0">
                {{ $isManager ? 'Create a Store-Level Staff account for '.auth()->user()->store->name.'.' : 'Create an account for any role and store.' }}
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('users.store') }}" novalidate>
        @csrf
        @include('users._form')
    </form>
@endsection
