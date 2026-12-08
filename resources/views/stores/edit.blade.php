@extends('layouts.app')

@section('title', 'Edit '.$store->name)
@section('page-title', 'Stores')

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('stores.index') }}" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left"></i> Back to stores</a>
            <h1 class="mt-1">Edit {{ $store->name }}</h1>
            <span class="store-code">{{ $store->store_code }}</span>
        </div>
    </div>

    <form method="POST" action="{{ route('stores.update', $store) }}" novalidate>
        @csrf
        @method('PUT')
        @include('stores._form')
    </form>
@endsection
