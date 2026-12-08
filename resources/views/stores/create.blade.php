@extends('layouts.app')

@section('title', 'Add Store')
@section('page-title', 'Stores')

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('stores.index') }}" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left"></i> Back to stores</a>
            <h1 class="mt-1">Add Store</h1>
            <p class="text-muted mb-0">Open a new branch. Its asset tag counter starts at 0001 automatically.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('stores.store') }}" novalidate>
        @csrf
        @include('stores._form')
    </form>
@endsection
