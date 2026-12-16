@extends('layouts.app')

@section('title', 'Edit '.$store->name)

@section('content')
    <div class="page-header">
        <div>
            <div class="crumbs">
                <a href="{{ route('dashboard') }}">Overview</a><span class="sep">/</span>
                <a href="{{ route('stores.index') }}">Stores</a><span class="sep">/</span>
                <span class="current">{{ $store->name }}</span>
            </div>
            <h1 class="d-flex align-items-center gap-3">
                <span class="store-code">{{ $store->store_code }}</span>
                {{ $store->name }}
            </h1>
        </div>
    </div>

    <form method="POST" action="{{ route('stores.update', $store) }}" novalidate>
        @csrf
        @method('PUT')
        @include('stores._form')
    </form>
@endsection
