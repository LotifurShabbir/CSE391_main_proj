@extends('layouts.app')

@php $isManager = auth()->user()->isManager(); @endphp

@section('title', $isManager ? 'Add staff member' : 'Add user')

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <a href="{{ route('users.index') }}">{{ $isManager ? 'Staff' : 'Users' }}</a><span class="sep">/</span>
                <span class="current">New</span>
            </div>
            <h1>{{ $isManager ? 'Add staff member' : 'Add user' }}</h1>
            @if ($isManager)
                <div class="page-meta">
                    <span class="chip"><span class="mono">{{ auth()->user()->store->store_code }}</span>{{ auth()->user()->store->name }}</span>
                </div>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('users.store') }}" novalidate>
        @csrf
        @include('users._form')
    </form>
@endsection
